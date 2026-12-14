<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL as core;
use WPDieException;

class Test_Settings extends NVWD_TestCase {

	public function set_up() {
		parent::set_up();

		delete_option( 'a2zaal_post_types' );
		delete_option( 'movie_a2zaal' );
		delete_option( 'book_a2zaal' );

		// Enabling a post type dispatches the background process with a loopback request; don't send it.
		add_filter( 'pre_http_request', [ $this, 'block_http_request' ] );
	}

	public function tear_down() {
		unset( $_POST['_wpnonce'], $_REQUEST['_wpnonce'], $_POST['a2zaal_enabled_post_type'] );

		parent::tear_down();
	}

	public function block_http_request() {
		return [
			'headers'  => [],
			'body'     => '',
			'response' => [ 'code' => 200, 'message' => 'OK' ],
			'cookies'  => [],
		];
	}

	public function test_add_settings_menu_link() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		core\add_settings_menu_link();

		$this->assertNotEmpty( menu_page_url( 'a2zaal-options', false ) );
	}

	public function test_process_options_submission_rejects_a_missing_nonce() {
		$this->log_in_as( 'administrator' );
		$_POST['a2zaal_enabled_post_type'] = [ 'movie' ];

		$this->expectException( WPDieException::class );

		try {
			core\process_options_submission( [] );
		} finally {
			$this->assertSame( [], core\get_a2zaal_active_post_types(), 'Nothing should be saved.' );
		}
	}

	public function test_process_options_submission_rejects_users_who_cannot_manage_options() {
		$this->log_in_as( 'editor' );
		$this->submit_settings_form( [ 'movie' ] );

		$this->expectException( WPDieException::class );

		try {
			core\process_options_submission( [] );
		} finally {
			$this->assertSame( [], core\get_a2zaal_active_post_types(), 'Nothing should be saved.' );
		}
	}

	public function test_process_options_submission_only_saves_registered_post_types() {
		$this->log_in_as( 'administrator' );
		$this->submit_settings_form( [ 'movie', 'not_registered', '<script>book</script>' ] );

		core\process_options_submission( [] );

		$this->assertSame( [ 'movie' ], get_option( 'a2zaal_post_types' ) );
	}

	public function test_process_options_submission_ignores_a_non_array_submission() {
		$this->log_in_as( 'administrator' );
		$this->submit_settings_form( 'movie' );

		core\process_options_submission( [] );

		$this->assertSame( [], get_option( 'a2zaal_post_types' ) );
	}

	public function test_process_options_submission_deletes_the_data_of_disabled_post_types() {
		update_option( 'a2zaal_post_types', [ 'movie', 'book' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );
		update_option( 'book_a2zaal', [ 'B' => [ 201 => 'Book One' ] ] );

		$this->log_in_as( 'administrator' );
		$this->submit_settings_form( [ 'book' ] );

		core\process_options_submission( [ 'movie', 'book' ] );

		$this->assertSame( [ 'book' ], get_option( 'a2zaal_post_types' ) );
		$this->assertFalse( get_option( 'movie_a2zaal' ), 'Disabled post type data should be deleted.' );
		$this->assertSame( [ 'B' => [ 201 => 'Book One' ] ], get_option( 'book_a2zaal' ) );
	}

	public function test_process_options_submission_disables_every_post_type_when_none_are_checked() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$this->log_in_as( 'administrator' );
		$this->submit_settings_form( null );

		core\process_options_submission( [ 'movie' ] );

		$this->assertSame( [], get_option( 'a2zaal_post_types' ) );
		$this->assertFalse( get_option( 'movie_a2zaal' ) );
	}

	public function test_process_options_submission_rebuilds_rewrite_rules_when_post_types_change() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->log_in_as( 'administrator' );
		$this->submit_settings_form( [ 'movie' ] );

		$rebuilds = did_action( 'generate_rewrite_rules' );

		core\process_options_submission( [] );

		$this->assertSame( $rebuilds + 1, did_action( 'generate_rewrite_rules' ) );
		$this->assertArrayHasKey( 'movie/' . A2ZAAL_REWRITE_TAG . '/?$', get_option( 'rewrite_rules' ) );
	}

	public function test_process_options_submission_does_not_rebuild_rewrite_rules_when_nothing_changes() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$this->log_in_as( 'administrator' );
		$this->submit_settings_form( [ 'movie' ] );

		$rebuilds = did_action( 'generate_rewrite_rules' );

		core\process_options_submission( [ 'movie' ] );

		$this->assertSame( $rebuilds, did_action( 'generate_rewrite_rules' ) );
	}

	public function test_maybe_remove_current_processing_removes_only_the_disabled_post_type() {
		update_option( 'a2zaal_processing_counts', [ 'post_type' => [ 'movie' => 2, 'book' => 1 ] ] );

		core\maybe_remove_current_processing( 'movie' );

		$this->assertSame( [ 'post_type' => [ 'book' => 1 ] ], get_option( 'a2zaal_processing_counts' ) );

		core\maybe_remove_current_processing( 'movie' );

		$this->assertSame( [ 'post_type' => [ 'book' => 1 ] ], get_option( 'a2zaal_processing_counts' ) );
	}

	private function log_in_as( string $role ) {
		wp_set_current_user( self::factory()->user->create( [ 'role' => $role ] ) );
	}

	/**
	 * Fill $_POST as the settings form does, with a valid nonce for the current user.
	 *
	 * @param mixed $post_types value of the post type checkboxes, null when none are checked.
	 */
	private function submit_settings_form( $post_types ) {
		$_POST['_wpnonce']    = wp_create_nonce( 'a2zaal-options' );
		$_REQUEST['_wpnonce'] = $_POST['_wpnonce'];

		if ( null === $post_types ) {
			unset( $_POST['a2zaal_enabled_post_type'] );

			return;
		}

		$_POST['a2zaal_enabled_post_type'] = $post_types;
	}
}
