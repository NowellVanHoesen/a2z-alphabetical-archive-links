<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL as core;

class Test_Helpers extends NVWD_TestCase {

	public function set_up() {
		parent::set_up();

		delete_option( 'a2zaal_post_types' );
		delete_option( 'movie_a2zaal' );
	}

	public function test_a2zaal_post_types_initial_state() {
		$results = core\get_a2zaal_active_post_types();

		$this->assertSame( 0, count( $results ) );
	}

	/**
	 * @dataProvider title_provider
	 */
	public function test_get_post_a2zaal_info( $title, $initial, $sort_title ) {
		$results = core\get_post_a2zaal_info( $title );

		$this->assertSame( $initial, $results['initial'] );
		$this->assertSame( $sort_title, $results['sort_title'] );
	}

	public function test_get_post_a2zaal_info_without_alphanumeric_characters() {
		$this->assertFalse( core\get_post_a2zaal_info( '!!!' ) );
	}

	public function test_sanitize_a2zaal_post_types_keeps_only_registered_post_types() {
		$result = core\sanitize_a2zaal_post_types( [ 'movie', 'Movie', 'not_registered', [ 'book' ], 'book', 'movie' ] );

		$this->assertSame( [ 'movie', 'book' ], $result );
	}

	public function test_sanitize_a2zaal_post_types_returns_empty_array_for_non_arrays() {
		$this->assertSame( [], core\sanitize_a2zaal_post_types( 'movie' ) );
		$this->assertSame( [], core\sanitize_a2zaal_post_types( null ) );
	}

	public function test_get_a2zaal_display_links_handles_missing_inactive_and_unregistered_post_types() {
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$this->assertSame( [ '<li>Post type not selected.</li>' ], core\get_a2zaal_display_links( '', false ) );
		$this->assertSame( [ '<li>No links to display.</li>' ], core\get_a2zaal_display_links( 'movie', false ) );
		$this->assertSame( [ '<li>No links to display.</li>' ], core\get_a2zaal_display_links( 'not_registered', false ) );
	}

	public function test_get_a2zaal_display_links_builds_escaped_links() {
		$this->set_permalink_structure( '/%postname%/' );

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [
			'M' => [ 101 => 'Movie One', 102 => 'Movie Two' ],
			'0' => [ 7 => '7 Samurai' ],
			'Ж' => [ 9 => 'жук' ],
			'Q' => [],
		] );

		add_filter( 'a2zaal_link_title', fn( $title ) => $title . ' "><script>alert(1)</script>' );

		$links = core\get_a2zaal_display_links( 'movie', true );

		remove_all_filters( 'a2zaal_link_title' );

		$this->assertCount( 3, $links, 'Empty groups should not get a link.' );
		$this->assertStringContainsString( 'href="' . home_url( '/movie/' . A2ZAAL_REWRITE_TAG . '/num/' ) . '"', $links[0] );
		$this->assertStringContainsString( '>#<span>1</span></a>', $links[0] );
		$this->assertStringContainsString( 'href="' . home_url( '/movie/' . A2ZAAL_REWRITE_TAG . '/M/' ) . '"', $links[1] );
		$this->assertStringContainsString( 'aria-label="Movies beginning with M', $links[1] );
		$this->assertStringContainsString( ', 2 items"', $links[1] );
		$this->assertStringContainsString( '/movie/' . A2ZAAL_REWRITE_TAG . '/%D0%96/', $links[2] );
		$this->assertStringNotContainsString( '<script>', implode( '', $links ) );
	}

	public function test_get_a2zaal_display_links_uses_query_args_without_pretty_permalinks() {
		$this->set_permalink_structure( '' );

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$links = core\get_a2zaal_display_links( 'movie', false );

		$this->assertStringContainsString( 'post_type=movie&#038;' . A2ZAAL_REWRITE_TAG . '=M', $links[0] );
	}

	public function test_saving_posts_only_indexes_published_posts() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$post_id = self::factory()->post->create( [
			'post_type'   => 'movie',
			'post_title'  => 'Memento',
			'post_status' => 'draft',
		] );

		$this->assertSame( [], get_option( 'movie_a2zaal', [] ), 'Drafts should not be indexed.' );

		wp_publish_post( $post_id );

		$this->assertSame( [ 'M' => [ $post_id => 'Memento' ] ], get_option( 'movie_a2zaal' ) );

		wp_update_post( [ 'ID' => $post_id, 'post_title' => 'Inception' ] );

		$this->assertSame( [ 'I' => [ $post_id => 'Inception' ] ], get_option( 'movie_a2zaal' ), 'Retitled posts should move group.' );

		wp_trash_post( $post_id );

		$this->assertSame( [], get_option( 'movie_a2zaal' ), 'Trashed posts should be removed.' );
	}

	public function test_deleting_posts_removes_them_from_the_index() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$post_id = self::factory()->post->create( [
			'post_type'  => 'movie',
			'post_title' => 'Memento',
		] );

		wp_delete_post( $post_id, true );

		$this->assertSame( [], get_option( 'movie_a2zaal' ) );
	}

	public function test_block_render_uses_block_attributes() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$attributes = [
			'title'            => 'Movie <em>Index</em>',
			'showCounts'       => true,
			'selectedPostType' => 'movie',
		];

		// Core sets this while rendering a block; get_block_wrapper_attributes() returns '' without it.
		\WP_Block_Supports::$block_to_render = [
			'blockName' => 'nvwda2zaal/a2z-links',
			'attrs'     => $attributes,
		];

		ob_start();
		require A2ZAAL_SOURCE_DIR . 'blocks/a2z-links/render.php';
		$output = ob_get_clean();

		\WP_Block_Supports::$block_to_render = null;

		$this->assertStringStartsWith( '<nav ', $output );
		$this->assertStringContainsString( 'aria-label="Movies alphabetical index"', $output );
		$this->assertStringContainsString( '<h2>Movie &lt;em&gt;Index&lt;/em&gt;</h2>', $output );
		$this->assertStringContainsString( '<ul class="counts">', $output );
		$this->assertStringContainsString( '<span>1</span>', $output );
	}
}
