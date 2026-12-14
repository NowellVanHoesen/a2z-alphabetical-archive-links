<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL\A2ZAAL_Post_Type_Background_Process;
use ReflectionMethod;

class Test_Background_Process extends NVWD_TestCase {

	const HEARTBEAT_CHECK = [ 'a2zaal_background_processing_check' => 'check' ];

	public function set_up() {
		parent::set_up();

		delete_option( 'a2zaal_post_types' );
		delete_option( 'a2zaal_processing_counts' );
		delete_option( 'movie_a2zaal' );

		// dispatch() sends a loopback request to start processing; don't send it.
		add_filter( 'pre_http_request', [ $this, 'block_http_request' ] );
	}

	public function block_http_request() {
		return [
			'headers'  => [],
			'body'     => '',
			'response' => [ 'code' => 200, 'message' => 'OK' ],
			'cookies'  => [],
		];
	}

	public function test_heartbeat_returns_nothing_to_users_who_cannot_manage_options() {
		update_option( 'a2zaal_processing_counts', [ 'post_type' => [ 'movie' => 2 ] ] );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'subscriber' ] ) );

		$response = ( new A2ZAAL_Post_Type_Background_Process() )->maybe_handle_heartbeat( [], self::HEARTBEAT_CHECK );

		$this->assertSame( [], $response );
	}

	public function test_heartbeat_reports_processing_post_types_to_admins() {
		update_option( 'a2zaal_processing_counts', [ 'post_type' => [ 'movie' => 2, 'book' => 0 ] ] );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$response = ( new A2ZAAL_Post_Type_Background_Process() )->maybe_handle_heartbeat( [], self::HEARTBEAT_CHECK );

		$this->assertSame(
			[
				'a2zaal_background_processing_response' => [ 'post_type' => [ 'movie' ] ],
				'heartbeat_interval'                    => 'fast',
			],
			$response
		);
	}

	public function test_heartbeat_slows_down_when_nothing_is_processing() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$response = ( new A2ZAAL_Post_Type_Background_Process() )->maybe_handle_heartbeat( [], self::HEARTBEAT_CHECK );

		$this->assertSame( [ 'heartbeat_interval' => 'slow' ], $response );
	}

	public function test_heartbeat_ignores_requests_without_the_a2zaal_check() {
		update_option( 'a2zaal_processing_counts', [ 'post_type' => [ 'movie' => 2 ] ] );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$response = ( new A2ZAAL_Post_Type_Background_Process() )->maybe_handle_heartbeat( [ 'other' => 1 ], [] );

		$this->assertSame( [ 'other' => 1 ], $response );
	}

	/**
	 * @dataProvider batch_count_provider
	 */
	public function test_setup_request_queues_one_batch_per_group_of_posts( $post_count, $expected_offsets ) {
		self::factory()->post->create_many( $post_count, [ 'post_type' => 'movie' ] );

		add_filter( 'a2zaal_activation_process_count', fn() => 2 );
		$process = new A2ZAAL_Post_Type_Background_Process();

		$process->process_background_setup_request( [ 'movie' ] );

		$this->assertSame( [ 'post_type' => [ 'movie' => count( $expected_offsets ) ] ], get_option( 'a2zaal_processing_counts' ) );
		$this->assertSame( $expected_offsets, array_column( $this->get_queued_batch( $process ), 'offset' ) );
	}

	public function batch_count_provider() {
		return [
			'partial last batch'                => [ 3, [ 0, 2 ] ],
			'exact multiple of the batch size'  => [ 4, [ 0, 2 ] ],
			'fewer posts than one batch'        => [ 1, [ 0 ] ],
		];
	}

	public function test_setup_request_skips_post_types_without_published_posts() {
		$process = new A2ZAAL_Post_Type_Background_Process();

		$process->process_background_setup_request( [ 'movie' ] );

		$this->assertSame( [], get_option( 'a2zaal_processing_counts' ) );
	}

	public function test_task_indexes_posts_of_an_active_post_type() {
		$post_id = self::factory()->post->create( [
			'post_type'  => 'movie',
			'post_title' => 'Memento',
		] );

		// Activate after creating the post, so only the task can index it.
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'a2zaal_processing_counts', [ 'post_type' => [ 'movie' => 1 ] ] );

		$result = $this->run_task( new A2ZAAL_Post_Type_Background_Process(), 'movie' );

		$this->assertFalse( $result, 'The batch should be removed from the queue.' );
		$this->assertSame( [ 'M' => [ $post_id => 'Memento' ] ], get_option( 'movie_a2zaal' ) );
		$this->assertSame( [ 'post_type' => [] ], get_option( 'a2zaal_processing_counts' ), 'The last batch should clear the count.' );
	}

	public function test_task_skips_batches_of_a_post_type_disabled_after_queueing() {
		self::factory()->post->create( [
			'post_type'  => 'movie',
			'post_title' => 'Memento',
		] );

		update_option( 'a2zaal_processing_counts', [ 'post_type' => [ 'book' => 1 ] ] );

		$result = $this->run_task( new A2ZAAL_Post_Type_Background_Process(), 'movie' );

		$this->assertFalse( $result );
		$this->assertFalse( get_option( 'movie_a2zaal' ), 'Nothing should be indexed for the disabled post type.' );
		$this->assertSame( [ 'post_type' => [ 'book' => 1 ] ], get_option( 'a2zaal_processing_counts' ) );
	}

	public function test_task_runs_when_the_post_type_is_no_longer_counted() {
		$post_id = self::factory()->post->create( [
			'post_type'  => 'movie',
			'post_title' => 'Memento',
		] );

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'a2zaal_processing_counts', [ 'post_type' => [] ] );

		$this->run_task( new A2ZAAL_Post_Type_Background_Process(), 'movie' );

		$this->assertSame( [ 'M' => [ $post_id => 'Memento' ] ], get_option( 'movie_a2zaal' ) );
		$this->assertSame( [ 'post_type' => [] ], get_option( 'a2zaal_processing_counts' ) );
	}

	private function run_task( A2ZAAL_Post_Type_Background_Process $process, string $post_type ) {
		$task = new ReflectionMethod( $process, 'task' );
		$task->setAccessible( true );

		return $task->invoke(
			$process,
			[
				'post_type'      => $post_type,
				'offset'         => 0,
				'num_to_process' => 50,
			]
		);
	}

	private function get_queued_batch( A2ZAAL_Post_Type_Background_Process $process ) {
		$get_batch = new ReflectionMethod( $process, 'get_batch' );
		$get_batch->setAccessible( true );

		return $get_batch->invoke( $process )->data;
	}
}
