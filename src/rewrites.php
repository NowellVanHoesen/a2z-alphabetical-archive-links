<?php

namespace NVWD\A2ZAAL;

use WP;
use WP_Query;

\add_filter( 'rewrite_rules_array', __NAMESPACE__ . '\maybe_modify_rewrite_rules_array' );

/**
 * Add rewrite rules for each a2z active post type
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param array $rewrite_rules the rewrite structure passed in.
 *
 * @return array
 */
function maybe_modify_rewrite_rules_array( array $rewrite_rules ) {
	$a2zaal_active_post_types = get_a2zaal_active_post_types();

	if ( empty( $a2zaal_active_post_types ) ) {
		return $rewrite_rules;
	}

	$new_rules = [];
	$initial   = get_a2zaal_initial_rewrite_regex();

	foreach ( $a2zaal_active_post_types as $active_post_type ) {
		$archive_path = get_a2zaal_archive_path( $active_post_type );

		// Skip post types that are no longer registered.
		if ( '' === $archive_path ) {
			continue;
		}

		$base  = preg_quote( $archive_path, '#' ) . '/' . A2ZAAL_REWRITE_TAG;
		$query = 'index.php?post_type=' . $active_post_type . '&' . A2ZAAL_REWRITE_TAG . '=';

		$new_rules[ $base . '/?$' ]                                    = $query . 'all';
		$new_rules[ $base . '/page/?([0-9]{1,})/?$' ]                  = $query . 'all&paged=$matches[1]';
		$new_rules[ $base . '/num/?$' ]                                = $query . '0';
		$new_rules[ $base . '/num/page/?([0-9]{1,})/?$' ]              = $query . '0&paged=$matches[1]';
		$new_rules[ $base . '/' . $initial . '/?$' ]                   = $query . '$matches[1]';
		$new_rules[ $base . '/' . $initial . '/page/?([0-9]{1,})/?$' ] = $query . '$matches[1]&paged=$matches[2]';
	}

	return array_merge( $new_rules, $rewrite_rules );
}

\add_action( 'init', __NAMESPACE__ . '\add_a2zaal_rewrite_tag' );

/**
 * Add the query tag being used for holding the specific initial
 *
 * @author nvwd
 *
 * @since 2.0.0
 */
function add_a2zaal_rewrite_tag() {
	\add_rewrite_tag( '%' . A2ZAAL_REWRITE_TAG . '%', '([^/]*)' );
}

\add_action( 'parse_request', __NAMESPACE__ . '\maybe_alter_query_for_a2zaal' );

/**
 * Add hooks to modify the query if the a2z rewrite tag exists
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param \WP $query WordPress environment instance.
 */
function maybe_alter_query_for_a2zaal( WP $query ) {
	if ( ! isset( $query->query_vars[ A2ZAAL_REWRITE_TAG ] ) ) {
		return;
	}

	\add_filter( 'posts_where', __NAMESPACE__ . '\filter_a2zaal_where_clause' );
	\add_filter( 'posts_orderby', __NAMESPACE__ . '\filter_a2zaal_orderby_clause' );
	\add_action( 'pre_get_posts', __NAMESPACE__ . '\kill_pagination' );
	\add_filter( 'get_the_archive_title', __NAMESPACE__ . '\filter_archive_title' );
	\add_filter( 'get_the_archive_description', __NAMESPACE__ . '\filter_archive_description' );
}

/**
 * Pull all posts until I can build in pagination, then make pagination optional
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param \WP_Query $query query about to run.
 */
function kill_pagination( WP_Query $query ) {
	// Leave secondary queries on the page (widgets, menus, related posts) alone.
	if ( ! $query->is_main_query() ) {
		return;
	}

	$query->set( 'posts_per_page', -1 );
	$query->set( 'no_found_rows', true );
}

/**
 * Add IN clause providing a list of post IDs to be retrieved by the query
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param string         $posts_where query where clause.
 * @param \WP_Query|null $query query being filtered, defaults to the main query.
 *
 * @return string
 */
function filter_a2zaal_where_clause( string $posts_where, ?WP_Query $query = null ) {
	global $wpdb, $wp_query;

	$query ??= $wp_query;

	if ( ! $query->is_main_query() ) {
		return $posts_where;
	}

	$requested_posts = get_a2zaal_requested_posts( $query );

	// An invalid post type or initial, or an initial with no posts: return nothing rather than every post.
	if ( empty( $requested_posts ) ) {
		return $posts_where . ' AND 1=0';
	}

	$specific_post_ids = implode( ',', array_map( 'absint', array_keys( $requested_posts ) ) );

	$posts_where .= " AND ( $wpdb->posts.ID IN (" . $specific_post_ids . ') )';

	return $posts_where;
}

/**
 * Set the sort order using the naturally sorted object titles
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param string         $posts_orderby orderby clause.
 * @param \WP_Query|null $query query being filtered, defaults to the main query.
 *
 * @return string
 */
function filter_a2zaal_orderby_clause( string $posts_orderby, ?WP_Query $query = null ) {
	global $wpdb, $wp_query;

	$query ??= $wp_query;

	if ( ! $query->is_main_query() ) {
		return $posts_orderby;
	}

	$requested_posts = get_a2zaal_requested_posts( $query );

	if ( empty( $requested_posts ) ) {
		return $posts_orderby;
	}

	$specific_post_ids = implode( ',', array_map( 'absint', array_keys( $requested_posts ) ) );

	$posts_orderby = "field( $wpdb->posts.ID, $specific_post_ids )";

	return $posts_orderby;
}

\add_action( 'parse_query', __NAMESPACE__ . '\check_a2zaal_404' );

/**
 * Set a 404 unless the request is for an a2zaal active post type and either 'all' or an initial that has posts
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param \WP_Query $query query to check to see if it's a 404.
 */
function check_a2zaal_404( WP_Query &$query ) {
	if ( ! is_a2zaal_query() || \is_admin() ) {
		return;
	}

	$is_active_post_type = '' !== get_a2zaal_requested_post_type( $query );

	if ( $is_active_post_type && 'all' === get_a2zaal_requested_initial( $query ) ) {
		return;
	}

	if ( $is_active_post_type && ! empty( get_a2zaal_requested_posts( $query ) ) ) {
		return;
	}

	$query->set_404();
}

/**
 * Regular expression, used in the rewrite rules, that matches a single initial in a URL.
 * Rewrite rules are matched without the unicode modifier, so a non-ASCII initial is matched as its 2-4 UTF-8 bytes.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @return string
 */
function get_a2zaal_initial_rewrite_regex() {
	return '([a-zA-Z]|[\xC2-\xF4][\x80-\xBF]{1,3})';
}

/**
 * Return the requested post type when it is a single, a2zaal active post type, otherwise an empty string.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param \WP_Query|null $query query to read, defaults to the main query.
 *
 * @return string
 */
function get_a2zaal_requested_post_type( ?WP_Query $query = null ) {
	global $wp_query;

	$query   ??= $wp_query;
	$post_type = $query->get( 'post_type' );

	if ( ! is_string( $post_type ) || ! in_array( $post_type, get_a2zaal_active_post_types(), true ) ) {
		return '';
	}

	return $post_type;
}

/**
 * Return the requested initial: 'all', '0' for numbers, a single uppercase letter, or an empty string when invalid.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param \WP_Query|null $query query to read, defaults to the main query.
 *
 * @return string
 */
function get_a2zaal_requested_initial( ?WP_Query $query = null ) {
	global $wp_query;

	$query ??= $wp_query;
	$initial = $query->get( A2ZAAL_REWRITE_TAG );

	if ( is_int( $initial ) ) {
		$initial = (string) $initial;
	}

	if ( ! is_string( $initial ) ) {
		return '';
	}

	if ( 'all' === $initial || '0' === $initial ) {
		return $initial;
	}

	if ( 1 !== preg_match( '/^\p{L}$/u', $initial ) ) {
		return '';
	}

	return normalize_a2zaal_initial( $initial );
}

/**
 * Return the requested posts as post ID => sort title, naturally sorted by the sort title.
 * Returns an empty array when the post type is not active or the initial has no posts.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param \WP_Query|null $query query to read, defaults to the main query.
 *
 * @return array
 */
function get_a2zaal_requested_posts( ?WP_Query $query = null ) {
	$post_type = get_a2zaal_requested_post_type( $query );
	$initial   = get_a2zaal_requested_initial( $query );

	if ( '' === $post_type || '' === $initial ) {
		return [];
	}

	$post_type_a2zaal_struct = \get_option( $post_type . A2ZAAL_POSTS_SUFFIX, [] );

	if ( ! is_array( $post_type_a2zaal_struct ) ) {
		return [];
	}

	$sort_titles = [];

	foreach ( $post_type_a2zaal_struct as $group_initial => $group_titles ) {
		if ( ! is_array( $group_titles ) || ( 'all' !== $initial && (string) $group_initial !== $initial ) ) {
			continue;
		}

		foreach ( $group_titles as $post_id => $sort_title ) {
			$post_id = \absint( $post_id );

			if ( 0 === $post_id ) {
				continue;
			}

			$sort_titles[ $post_id ] = (string) $sort_title;
		}
	}

	natsort( $sort_titles );

	return $sort_titles;
}

/**
 * Return the URL path of a post type archive, without leading or trailing slashes, e.g. 'books' or 'blog/books'.
 * Returns an empty string when the post type does not exist.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param string $post_type post type name.
 *
 * @return string
 */
function get_a2zaal_archive_path( string $post_type ) {
	global $wp_rewrite;

	$post_type_obj = \get_post_type_object( $post_type );

	if ( null === $post_type_obj ) {
		return '';
	}

	$rewrite = is_array( $post_type_obj->rewrite ) ? $post_type_obj->rewrite : [];
	$path    = is_string( $post_type_obj->has_archive ) ? $post_type_obj->has_archive : ( $rewrite['slug'] ?? $post_type );
	$prefix  = empty( $rewrite['with_front'] ) ? $wp_rewrite->root : $wp_rewrite->front;

	return trim( $prefix . $path, '/' );
}

/**
 * Return the URL of the archive page listing a post type's posts beginning with an initial.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param string $post_type post type name.
 * @param string $initial group initial, '0' for numbers.
 *
 * @return string
 */
function get_a2zaal_initial_url( string $post_type, string $initial ) {
	if ( ! \get_option( 'permalink_structure' ) ) {
		return \add_query_arg(
			[
				'post_type'        => $post_type,
				A2ZAAL_REWRITE_TAG => rawurlencode( $initial ),
			],
			\home_url( '/' )
		);
	}

	$url_initial = '0' === $initial ? 'num' : rawurlencode( $initial );
	$path        = get_a2zaal_archive_path( $post_type ) . '/' . A2ZAAL_REWRITE_TAG . '/' . $url_initial;

	return \home_url( \user_trailingslashit( '/' . ltrim( $path, '/' ) ) );
}
