<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL as core;
use WP;
use WP_Query;

class Test_Rewrites extends NVWD_TestCase {

	const QUERY_ALTERING_HOOKS = [
		[ 'posts_where', 'NVWD\A2ZAAL\filter_a2zaal_where_clause' ],
		[ 'posts_orderby', 'NVWD\A2ZAAL\filter_a2zaal_orderby_clause' ],
		[ 'pre_get_posts', 'NVWD\A2ZAAL\kill_pagination' ],
		[ 'get_the_archive_title', 'NVWD\A2ZAAL\filter_archive_title' ],
		[ 'get_the_archive_description', 'NVWD\A2ZAAL\filter_archive_description' ],
	];

	public function set_up() {
		parent::set_up();

		foreach ( self::QUERY_ALTERING_HOOKS as [ $hook, $callback ] ) {
			remove_filter( $hook, $callback );
		}

		delete_option( 'a2zaal_post_types' );
		delete_option( 'movie_a2zaal' );
	}

	public function test_maybe_modify_rewrite_rules_array_returns_untouched_when_no_active_post_types() {
		update_option( 'a2zaal_post_types', [] );

		$original_rules = [ 'foo/bar' => 'index.php?foo=bar' ];

		$result = core\maybe_modify_rewrite_rules_array( $original_rules );

		$this->assertSame( $original_rules, $result );
	}

	public function test_maybe_modify_rewrite_rules_array_prepends_rules_for_each_active_post_type() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$original_rules = [ 'foo/bar' => 'index.php?foo=bar' ];

		$result = core\maybe_modify_rewrite_rules_array( $original_rules );

		$tag      = A2ZAAL_REWRITE_TAG;
		$initial  = core\get_a2zaal_initial_rewrite_regex();
		$expected = [
			"movie/$tag/?$"                                 => "index.php?post_type=movie&$tag=all",
			"movie/$tag/page/?([0-9]{1,})/?$"                => "index.php?post_type=movie&$tag=all&paged=\$matches[1]",
			"movie/$tag/num/?$"                              => "index.php?post_type=movie&$tag=0",
			"movie/$tag/num/page/?([0-9]{1,})/?$"            => "index.php?post_type=movie&$tag=0&paged=\$matches[1]",
			"movie/$tag/$initial/?$"                         => "index.php?post_type=movie&$tag=\$matches[1]",
			"movie/$tag/$initial/page/?([0-9]{1,})/?$"       => "index.php?post_type=movie&$tag=\$matches[1]&paged=\$matches[2]",
			'foo/bar'                                        => 'index.php?foo=bar',
		];

		$this->assertSame( $expected, $result );
	}

	public function test_maybe_modify_rewrite_rules_array_skips_unregistered_post_types() {
		// Simulate a stored post type whose plugin was removed; the settings sanitizer would not let it be saved.
		add_filter( 'pre_option_a2zaal_post_types', fn() => [ 'not_registered' ] );

		$result = core\maybe_modify_rewrite_rules_array( [] );

		remove_all_filters( 'pre_option_a2zaal_post_types' );

		$this->assertSame( [], $result );
	}

	/**
	 * @dataProvider initial_url_provider
	 */
	public function test_initial_rewrite_regex_matches_one_initial( $url_initial, $expected_match ) {
		$matched = preg_match( '#^' . core\get_a2zaal_initial_rewrite_regex() . '/?$#', $url_initial, $matches );

		if ( false === $expected_match ) {
			$this->assertSame( 0, $matched );

			return;
		}

		$this->assertSame( 1, $matched );
		$this->assertSame( $expected_match, $matches[1] );
	}

	public function initial_url_provider() {
		return [
			'ascii letter'      => [ 'b', 'b' ],
			'cyrillic letter'   => [ 'Ж', 'Ж' ],
			'cjk character'     => [ '東', '東' ],
			'two ascii letters' => [ 'ab', false ],
			'digit'             => [ '1', false ],
		];
	}

	public function test_add_a2zaal_rewrite_tag_registers_tag_and_public_query_var() {
		global $wp_rewrite, $wp;

		core\add_a2zaal_rewrite_tag();

		$tag      = '%' . A2ZAAL_REWRITE_TAG . '%';
		$position = array_search( $tag, $wp_rewrite->rewritecode, true );

		$this->assertNotFalse( $position, 'Rewrite tag was not registered with WP_Rewrite.' );
		$this->assertSame( '([^/]*)', $wp_rewrite->rewritereplace[ $position ] );
		$this->assertSame( A2ZAAL_REWRITE_TAG . '=', $wp_rewrite->queryreplace[ $position ] );
		$this->assertContains( A2ZAAL_REWRITE_TAG, $wp->public_query_vars );
	}

	public function test_kill_pagination_disables_pagination_and_found_rows_count() {
		$query                   = new WP_Query();
		$GLOBALS['wp_the_query'] = $query;

		core\kill_pagination( $query );

		$this->assertSame( -1, $query->get( 'posts_per_page' ) );
		$this->assertTrue( $query->get( 'no_found_rows' ) );
	}

	public function test_kill_pagination_leaves_secondary_queries_alone() {
		$query = new WP_Query();

		core\kill_pagination( $query );

		$this->assertSame( '', $query->get( 'posts_per_page' ) );
		$this->assertSame( '', $query->get( 'no_found_rows' ) );
	}

	public function test_maybe_alter_query_for_a2zaal_adds_query_hooks_when_rewrite_tag_present() {
		$wp             = new WP();
		$wp->query_vars = [ A2ZAAL_REWRITE_TAG => 'all' ];

		core\maybe_alter_query_for_a2zaal( $wp );

		foreach ( self::QUERY_ALTERING_HOOKS as [ $hook, $callback ] ) {
			$this->assertNotFalse( has_filter( $hook, $callback ), "Expected $callback to be hooked onto $hook." );
		}
	}

	public function test_maybe_alter_query_for_a2zaal_adds_no_hooks_when_rewrite_tag_absent() {
		$wp             = new WP();
		$wp->query_vars = [];

		core\maybe_alter_query_for_a2zaal( $wp );

		foreach ( self::QUERY_ALTERING_HOOKS as [ $hook, $callback ] ) {
			$this->assertFalse( has_filter( $hook, $callback ), "Did not expect $callback to be hooked onto $hook." );
		}
	}

	public function test_filter_a2zaal_where_clause_returns_no_posts_when_no_a2zaal_data() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		$result = core\filter_a2zaal_where_clause( ' BASE_WHERE' );

		$this->assertSame( ' BASE_WHERE AND 1=0', $result );
	}

	/**
	 * @dataProvider invalid_request_provider
	 */
	public function test_filter_a2zaal_where_clause_returns_no_posts_for_invalid_requests( $post_type, $initial ) {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$this->set_main_query_vars( [
			'post_type'         => $post_type,
			A2ZAAL_REWRITE_TAG => $initial,
		] );

		$result = core\filter_a2zaal_where_clause( ' BASE_WHERE' );

		$this->assertSame( ' BASE_WHERE AND 1=0', $result );
	}

	public function invalid_request_provider() {
		return [
			'unknown initial'       => [ 'movie', 'zzz' ],
			'initial with no posts' => [ 'movie', 'Q' ],
			'array initial'         => [ 'movie', [ 'M' ] ],
			'inactive post type'    => [ 'book', 'M' ],
			'array post type'       => [ [ 'movie' ], 'M' ],
		];
	}

	public function test_filter_a2zaal_where_clause_leaves_secondary_queries_alone() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		$result = core\filter_a2zaal_where_clause( ' BASE_WHERE', new WP_Query() );

		$this->assertSame( ' BASE_WHERE', $result );
	}

	public function test_filter_a2zaal_where_clause_includes_every_group_for_all() {
		global $wpdb;

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [
			'M' => [ 101 => 'Movie One' ],
			'0' => [ 7 => '7 Samurai' ],
		] );

		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'all',
		] );

		$result = core\filter_a2zaal_where_clause( ' BASE_WHERE' );

		$this->assertSame( " BASE_WHERE AND ( $wpdb->posts.ID IN (7,101) )", $result );
	}

	public function test_filter_a2zaal_where_clause_matches_lowercase_and_accented_initials() {
		global $wpdb;

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'E' => [ 12 => 'Éclair' ] ] );

		foreach ( [ 'e', 'é', 'E' ] as $initial ) {
			$this->set_main_query_vars( [
				'post_type'         => 'movie',
				A2ZAAL_REWRITE_TAG => $initial,
			] );

			$this->assertSame(
				" BASE_WHERE AND ( $wpdb->posts.ID IN (12) )",
				core\filter_a2zaal_where_clause( ' BASE_WHERE' ),
				"Initial '$initial' should match the E group."
			);
		}
	}

	public function test_filter_a2zaal_where_clause_only_uses_integer_ids() {
		global $wpdb;

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [
			'M' => [
				101           => 'Movie One',
				'1) OR (1=1' => 'Injected',
			],
		] );

		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		$result = core\filter_a2zaal_where_clause( ' BASE_WHERE' );

		$this->assertSame( " BASE_WHERE AND ( $wpdb->posts.ID IN (1,101) )", $result );
	}

	public function test_filter_a2zaal_where_clause_appends_id_in_clause_when_a2zaal_data_present() {
		global $wpdb;

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [
			'M' => [
				101 => 'Movie One',
				205 => 'Movie Two',
			],
		] );

		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		$result = core\filter_a2zaal_where_clause( ' BASE_WHERE' );

		$this->assertSame( " BASE_WHERE AND ( $wpdb->posts.ID IN (101,205) )", $result );
	}

	public function test_filter_a2zaal_orderby_clause_returns_unmodified_clause_when_no_a2zaal_data() {
		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		$result = core\filter_a2zaal_orderby_clause( 'BASE_ORDERBY' );

		$this->assertSame( 'BASE_ORDERBY', $result );
	}

	public function test_filter_a2zaal_orderby_clause_orders_ids_by_natural_sort_of_titles() {
		global $wpdb;

		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [
			'M' => [
				3 => 'Movie 10',
				1 => 'Movie 2',
			],
		] );

		$this->set_main_query_vars( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		$result = core\filter_a2zaal_orderby_clause( 'BASE_ORDERBY' );

		$this->assertSame( "field( $wpdb->posts.ID, 1,3 )", $result );
	}

	public function test_check_a2zaal_404_sets_404_when_initial_not_in_structure() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'Z',
		] );

		core\check_a2zaal_404( $query );

		$this->assertTrue( $query->is_404() );
	}

	public function test_check_a2zaal_404_does_not_set_404_when_initial_in_structure() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		core\check_a2zaal_404( $query );

		$this->assertFalse( $query->is_404() );
	}

	public function test_check_a2zaal_404_does_not_set_404_when_requesting_all() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'all',
		] );

		core\check_a2zaal_404( $query );

		$this->assertFalse( $query->is_404() );
	}

	public function test_check_a2zaal_404_does_not_set_404_when_requesting_all_before_any_posts_are_indexed() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'all',
		] );

		core\check_a2zaal_404( $query );

		$this->assertFalse( $query->is_404() );
	}

	public function test_check_a2zaal_404_sets_404_when_post_type_not_active() {
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		core\check_a2zaal_404( $query );

		$this->assertTrue( $query->is_404() );
	}

	public function test_check_a2zaal_404_sets_404_without_error_for_array_post_type() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => [ 'movie' ],
			A2ZAAL_REWRITE_TAG => 'M',
		] );

		core\check_a2zaal_404( $query );

		$this->assertTrue( $query->is_404() );
	}

	public function test_check_a2zaal_404_does_not_set_404_in_admin_context() {
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$query = $this->build_a2zaal_archive_query( [
			'post_type'         => 'movie',
			A2ZAAL_REWRITE_TAG => 'Z',
		] );

		set_current_screen( 'dashboard' );

		core\check_a2zaal_404( $query );

		$this->assertFalse( $query->is_404() );
	}

	private function set_main_query_vars( array $query_vars ) {
		global $wp_query, $wp_the_query;

		$wp_query->query_vars = $query_vars;
		$wp_the_query          = $wp_query;
	}

	private function build_a2zaal_archive_query( array $query_vars ) {
		global $wp_query, $wp_the_query;

		$wp_query->query_vars           = $query_vars;
		$wp_query->is_post_type_archive = true;
		$wp_the_query                   = $wp_query;

		return $wp_query;
	}
}
