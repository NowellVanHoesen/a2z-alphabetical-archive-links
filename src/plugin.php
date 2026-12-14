<?php

namespace NVWD\A2ZAAL;

define( 'A2ZAAL_POSTS_SUFFIX', '_a2zaal' );
define( 'A2ZAAL_SOURCE_DIR', A2ZAAL_PLUGIN_ROOT_DIR . 'src/' );
define( 'A2ZAAL_VIEW_DIR', A2ZAAL_SOURCE_DIR . 'views/' );

// Version of the stored initials/sort titles format. Increase it to re-index the active post types on upgrade.
define( 'A2ZAAL_INDEX_VERSION', 2 );

// Defer the rewrite tag until the theme is loaded, so themes can filter it too.
if ( \did_action( 'after_setup_theme' ) ) {
	define_a2zaal_rewrite_tag();
} else {
	\add_action( 'after_setup_theme', __NAMESPACE__ . '\define_a2zaal_rewrite_tag', 100 );
}

/**
 * Define the query var/URL segment used for the a2z archive pages, filterable by plugins and themes
 *
 * @author nvwd
 *
 * @since 2.2.0
 */
function define_a2zaal_rewrite_tag() {
	if ( defined( 'A2ZAAL_REWRITE_TAG' ) ) {
		return;
	}

	$a2zaal_rewrite_tag = \sanitize_key( \apply_filters( 'nv_a2zaal_rewrite_tag', 'a2z' ) );

	define( 'A2ZAAL_REWRITE_TAG', '' === $a2zaal_rewrite_tag ? 'a2z' : $a2zaal_rewrite_tag );
}

require A2ZAAL_SOURCE_DIR . 'vendor/wp-background-processing/wp-background-processing.php';
require A2ZAAL_SOURCE_DIR . 'classes/class-a2zaal-post-type-background-process.php';

if ( is_admin() ) {
	require A2ZAAL_SOURCE_DIR . 'settings.php';
}

require A2ZAAL_SOURCE_DIR . 'rewrites.php';
require A2ZAAL_SOURCE_DIR . 'helpers.php';
require A2ZAAL_SOURCE_DIR . 'widgets/class-a2zaal-widget.php';

\add_action( 'widgets_init', __NAMESPACE__ . '\maybe_register_archive_link_widget' );

/**
 * Register the a2zaal widget only if there are active post types
 *
 * @author nvwd
 *
 * @since 2.0.0
 */
function maybe_register_archive_link_widget() {
	$a2z_active_post_types = get_a2zaal_active_post_types();

	if ( empty( $a2z_active_post_types ) ) {
		return;
	}

	\register_widget( __NAMESPACE__ . '\a2zaal_widget' );
}

\add_action( 'init', __NAMESPACE__ . '\register_a2zaal_block' );

/**
 * Register the front end style and the a2z links block, which uses the style
 *
 * @author nvwd
 *
 * @since 2.2.0
 */
function register_a2zaal_block() {
	\wp_register_style( 'default_a2zaal_style', A2ZAAL_ROOT_URL . 'css/display.css', [], A2ZAAL_VERSION );

	\register_block_type( A2ZAAL_PLUGIN_ROOT_DIR . 'build/blocks/a2z-links' );
}

add_action( 'save_post', __NAMESPACE__ . '\maybe_add_a2zaal_post' );
/**
 * Add the a2zaal data to the specific structure when an active post type item is published or updated,
 * remove it when the item is no longer published (draft, pending, private, trash, ...)
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param int $post_id ID of the post being saved.
 */
function maybe_add_a2zaal_post( int $post_id ) {
	if ( \wp_is_post_revision( $post_id ) || \wp_is_post_autosave( $post_id ) ) {
		return;
	}

	$a2zaal_post = \get_post( $post_id );

	if ( null === $a2zaal_post || ! in_array( $a2zaal_post->post_type, get_a2zaal_active_post_types(), true ) ) {
		return;
	}

	if ( 'publish' !== $a2zaal_post->post_status ) {
		remove_post_a2zaal_info( $a2zaal_post );

		return;
	}

	add_post_a2zaal_info( $a2zaal_post );
}

add_action( 'before_delete_post', __NAMESPACE__ . '\maybe_remove_a2zaal_post' );
/**
 * Remove the a2zaal data of an active post type item when it is deleted
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param int $post_id ID of the post being deleted.
 */
function maybe_remove_a2zaal_post( int $post_id ) {
	$a2zaal_post = \get_post( $post_id );

	if ( null === $a2zaal_post || ! in_array( $a2zaal_post->post_type, get_a2zaal_active_post_types(), true ) ) {
		return;
	}

	remove_post_a2zaal_info( $a2zaal_post );
}

/**
 * Make the a2zaal list page titles more readable
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param string $archive_title archive page title.
 *
 * @return string
 */
function filter_archive_title( string $archive_title ) {
	if ( ! is_a2zaal_query() ) {
		return $archive_title;
	}

	$post_type_obj       = \get_post_type_object( get_a2zaal_requested_post_type() );
	$group_title_initial = get_a2zaal_requested_initial();

	if ( null === $post_type_obj || '' === $group_title_initial || 'all' === $group_title_initial ) {
		return $archive_title;
	}

	if ( '0' === $group_title_initial ) {
		$group_title_initial = '#';
	}

	/* translators: 1: post type title 2: initial of the archive grouping */
	return sprintf( __( '%1$s: %2$s', 'nvwd-a2zaal' ), $post_type_obj->label, $group_title_initial );
}

/**
 * Customize the a2zaal list page description
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param string $archive_description archive page description.
 *
 * @return string
 */
function filter_archive_description( string $archive_description ) {
	if ( ! is_a2zaal_query() ) {
		return $archive_description;
	}

	$post_type_obj       = \get_post_type_object( get_a2zaal_requested_post_type() );
	$group_title_initial = get_a2zaal_requested_initial();

	if ( null === $post_type_obj || '' === $group_title_initial || 'all' === $group_title_initial ) {
		return $archive_description;
	}

	if ( '0' === $group_title_initial ) {
		$group_title_initial = __( 'a number', 'nvwd-a2zaal' );
	}

	/* translators: 1: post type title 2: initial of the archive grouping */
	return sprintf( __( '%1$s beginning with %2$s.', 'nvwd-a2zaal' ), $post_type_obj->label, $group_title_initial );
}
