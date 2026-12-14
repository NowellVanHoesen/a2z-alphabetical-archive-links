<?php

namespace NVWD\A2ZAAL;

use WP_Post;

add_filter( 'widget_block_dynamic_classname', __NAMESPACE__ . '\add_widget_classname', 10, 2 );

/**
 * Return an array of a2zaal active post types or an empty array when none are active
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @return array
 */
function get_a2zaal_active_post_types() {
	$a2zaal_active_post_types = \get_option( 'a2zaal_post_types', [] );

	if ( ! is_array( $a2zaal_active_post_types ) ) {
		return [];
	}

	return $a2zaal_active_post_types;
}

/**
 * Return an array of a2zaal post types that are currently processing or an empty array
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @return array
 */
function get_a2zaal_processing_post_types() {
	$a2zaal_processing_objects = \get_option( 'a2zaal_processing_objects', [] );

	if ( empty( $a2zaal_processing_objects['post_types'] ) ) {
		return [];
	}

	return $a2zaal_processing_objects['post_types'];
}

/**
 * Sanitize a list of post type names, keeping only post types that exist.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param array|string|null $post_types list of post type names, anything else is treated as an empty list.
 *
 * @return array
 */
function sanitize_a2zaal_post_types( $post_types ) {
	if ( ! is_array( $post_types ) ) {
		return [];
	}

	$post_types = array_map( 'sanitize_key', array_filter( $post_types, 'is_string' ) );

	return array_values( array_unique( array_filter( $post_types, 'post_type_exists' ) ) );
}

/**
 * Uppercase a string, using multibyte functions when they are available.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param string $text text to uppercase.
 *
 * @return string
 */
function a2zaal_strtoupper( string $text ) {
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $text, 'UTF-8' ) : strtoupper( $text );
}

/**
 * Convert a single character into the initial it is grouped under.
 * Numbers are grouped under '0', accented Latin letters under their base letter (É => E),
 * and every other letter under its uppercase form (ж => Ж).
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param string $character single character.
 *
 * @return string
 */
function normalize_a2zaal_initial( string $character ) {
	if ( 1 === preg_match( '/^\p{N}$/u', $character ) ) {
		return '0';
	}

	// remove_accents() can return more than one character, e.g. Æ => AE.
	return a2zaal_strtoupper( mb_substr( \remove_accents( $character ), 0, 1 ) );
}

/**
 * This is where the magic happens, return the first character of the provided title and the string used for sorting
 * leading non-alphanumeric characters (quotes, punctuation, etc.) are ignored
 * if the title begins with one or more 'a', 'an', 'and', and/or 'the', ignore them and goto the next word
 * if the title then begins with a number return '0', otherwise return the first letter, capitalized,
 * with any accent removed.
 * return the adjusted title for proper sorting when the links are retrieved
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param string $post_title Post title being processed for its grouping initial.
 *
 * @return bool|array
 */
function get_post_a2zaal_info( string $post_title ) {
	if ( empty( $post_title ) ) {
		return false;
	}

	// Regex explained: https://regex101.com/r/6UXYwQ/1.
	preg_match( '/^[^\p{L}\p{N}]*(?:(?:the|and|an|a)\s+)?[^\p{L}\p{N}]*(([\p{L}\p{N}]).*)/iu', $post_title, $a2zaal_char );

	if ( empty( $a2zaal_char ) ) {
		return false;
	}

	return [
		'sort_title' => $a2zaal_char[1],
		'initial'    => normalize_a2zaal_initial( $a2zaal_char[2] ),
	];
}

/**
 * Check if the query is an a2z query needing some extra stuff
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @return bool|string
 */
function is_a2zaal_query() {
	if ( ! \is_main_query() || ! \is_post_type_archive() ) {
		return false;
	}

	/* phpcs:ignore SlevomatCodingStandard.ControlStructures.UselessTernaryOperator.UselessTernaryOperator -- returning the results of get_query_var is not reliable due to one of the values being 0, making it false. */
	return false === \get_query_var( A2ZAAL_REWRITE_TAG, false ) ? false : true;
}

/**
 * Add sortable title and post ID to the structure used to order the posts alphabetically
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param \WP_Post $post post being saved.
 */
function add_post_a2zaal_info( WP_Post $post ) {
	$a2zaal_cpt_option = \get_option( $post->post_type . A2ZAAL_POSTS_SUFFIX, [] );
	$post_a2zaal_info  = get_post_a2zaal_info( $post->post_title );

	if ( ! is_array( $a2zaal_cpt_option ) ) {
		$a2zaal_cpt_option = [];
	}

	if ( ! is_array( $post_a2zaal_info ) ) {
		// The title has no letters or numbers, so it can't be grouped.
		remove_post_a2zaal_info( $post );

		return;
	}

	if (
		isset( $a2zaal_cpt_option[ $post_a2zaal_info['initial'] ][ $post->ID ] )
		&& $a2zaal_cpt_option[ $post_a2zaal_info['initial'] ][ $post->ID ] === $post_a2zaal_info['sort_title']
	) {
		return;
	}

	// in the case of an update, the post may already exist in the a2z post info structure.
	// ensure that the post doesn't already exist in the structure.
	remove_prior_post_a2zaal_data( $a2zaal_cpt_option, $post->ID, $post_a2zaal_info['initial'] );

	$a2zaal_cpt_option[ $post_a2zaal_info['initial'] ][ $post->ID ] = $post_a2zaal_info['sort_title'];

	// This option holds every post ID and title of the post type, so it is not autoloaded.
	\update_option( $post->post_type . A2ZAAL_POSTS_SUFFIX, $a2zaal_cpt_option, false );
}

/**
 * Remove a post from the structure used to order the posts alphabetically
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param \WP_Post $post post to remove.
 */
function remove_post_a2zaal_info( WP_Post $post ) {
	$a2zaal_cpt_option = \get_option( $post->post_type . A2ZAAL_POSTS_SUFFIX, [] );

	if ( empty( $a2zaal_cpt_option ) || ! is_array( $a2zaal_cpt_option ) ) {
		return;
	}

	$original_option = $a2zaal_cpt_option;

	remove_prior_post_a2zaal_data( $a2zaal_cpt_option, $post->ID, '' );

	if ( $original_option === $a2zaal_cpt_option ) {
		return;
	}

	\update_option( $post->post_type . A2ZAAL_POSTS_SUFFIX, $a2zaal_cpt_option, false );
}

/**
 * In the case of a post update, check to see if the post already exists within the structure
 * remove it if necessary, along with any group left empty
 *
 * @author nvwd
 *
 * @since 2.0.0
 *
 * @param array  $a2zaal_cpt_option contains the post alphabetical detail for this post type.
 * @param int    $post_id current post ID to possibly remove a previous entry.
 * @param string $post_initial initial of the current post title, '' to remove the post from every group.
 */
function remove_prior_post_a2zaal_data( array &$a2zaal_cpt_option, int $post_id, string $post_initial ) {
	foreach ( $a2zaal_cpt_option as $key => $initial_posts ) {
		if (
			(string) $key === $post_initial
			|| ! is_array( $initial_posts )
			|| ! array_key_exists( $post_id, $initial_posts )
		) {
			continue;
		}

		unset( $a2zaal_cpt_option[ $key ][ $post_id ] );

		if ( ! empty( $a2zaal_cpt_option[ $key ] ) ) {
			continue;
		}

		unset( $a2zaal_cpt_option[ $key ] );
	}
}

/**
 * Returns the accessible name of the navigation landmark wrapping a post type's a2z links.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param string $post_type post type name.
 *
 * @return string
 */
function get_a2zaal_nav_label( string $post_type ) {
	$post_type_obj = '' === $post_type ? null : \get_post_type_object( $post_type );

	if ( null === $post_type_obj ) {
		return \__( 'Alphabetical index', 'nvwd-a2zaal' );
	}

	/* translators: %s: plural post type name */
	return sprintf( \__( '%s alphabetical index', 'nvwd-a2zaal' ), $post_type_obj->labels->name );
}

/**
 * Returns the array of a2z links for the widget/block to display, each one an escaped <li> element.
 *
 * @author nvwd
 *
 * @since 2.1.0
 *
 * @param string $selected_post_type selected post type for the links.
 * @param bool   $show_counts whether to display counts for the initial groups.
 *
 * @return array
 */
function get_a2zaal_display_links( string $selected_post_type, ?bool $show_counts ) {
	if ( empty( $selected_post_type ) ) {
		return [ '<li>' . \esc_html__( 'Post type not selected.', 'nvwd-a2zaal' ) . '</li>' ];
	}

	$post_type_obj           = \get_post_type_object( $selected_post_type );
	$post_type_titles_struct = \get_option( $selected_post_type . A2ZAAL_POSTS_SUFFIX, [] );

	if (
		null === $post_type_obj
		|| ! in_array( $selected_post_type, get_a2zaal_active_post_types(), true )
		|| empty( $post_type_titles_struct )
		|| ! is_array( $post_type_titles_struct )
	) {
		return [ '<li>' . \esc_html__( 'No links to display.', 'nvwd-a2zaal' ) . '</li>' ];
	}

	ksort( $post_type_titles_struct, SORT_NATURAL );

	$display_links = [];

	foreach ( $post_type_titles_struct as $title_initial => $grouped_titles ) {
		$title_initial = (string) $title_initial;

		if ( empty( $grouped_titles ) || ! is_array( $grouped_titles ) ) {
			continue;
		}

		$is_number_group     = '0' === $title_initial;
		$link_text_display   = $is_number_group ? '#' : $title_initial;
		$group_count         = count( $grouped_titles );
		$group_count_display = ! empty( $show_counts )
			? '<span>' . \esc_html( \number_format_i18n( $group_count ) ) . '</span>'
			: '';
		$link_classes        = ! empty( $show_counts ) ? [ 'count' ] : [];
		$link_classes        = implode( ' ', \apply_filters( 'a2zaal_link_css_class', $link_classes, $selected_post_type ) );
		$link_title          = sprintf(
			/* translators: 1: plural post type name 2: initial of the archive grouping */
			\__( '%1$s beginning with %2$s', 'nvwd-a2zaal' ),
			$post_type_obj->labels->name,
			$is_number_group ? \__( 'a number', 'nvwd-a2zaal' ) : $title_initial
		);
		$link_title = trim(
			\apply_filters( 'a2zaal_link_title', $link_title, $selected_post_type, $title_initial )
		);
		$link_label = ! empty( $show_counts )
			? sprintf(
				/* translators: 1: link title, e.g. "Books beginning with B" 2: number of posts */
				\_n( '%1$s, %2$s item', '%1$s, %2$s items', $group_count, 'nvwd-a2zaal' ),
				$link_title,
				\number_format_i18n( $group_count )
			)
			: $link_title;

		$display_links[] = sprintf(
			'<li><a href="%s" class="%s" title="%s" aria-label="%s">%s%s</a></li>',
			\esc_url( get_a2zaal_initial_url( $selected_post_type, $title_initial ) ),
			\esc_attr( $link_classes ),
			\esc_attr( $link_title ),
			\esc_attr( $link_label ),
			\esc_html( $link_text_display ),
			$group_count_display
		);
	}

	if ( empty( $display_links ) ) {
		return [ '<li>' . \esc_html__( 'No links to display.', 'nvwd-a2zaal' ) . '</li>' ];
	}

	return $display_links;
}

/**
 * Returns the escaped a2z links list (<ul>) for the widget/block to display.
 *
 * @author nvwd
 *
 * @since 2.2.0
 *
 * @param string $selected_post_type selected post type for the links.
 * @param bool   $show_counts whether to display counts for the initial groups.
 * @param array  $list_classes css classes for the list element.
 *
 * @return string
 */
function get_a2zaal_links_list( string $selected_post_type, bool $show_counts, array $list_classes ) {
	$list_classes = array_filter( array_map( 'sanitize_html_class', $list_classes ) );
	$class_output = empty( $list_classes ) ? '' : ' class="' . \esc_attr( implode( ' ', $list_classes ) ) . '"';

	$display_links = get_a2zaal_display_links( $selected_post_type, $show_counts );

	return '<ul' . $class_output . '>' . implode( '', $display_links ) . '</ul>';
}

/**
 * Returns adjusted className list for a2z-links widget wrapper.
 *
 * @author nvwd
 *
 * @since 2.1.0
 *
 * @param string $classname list of classnames to be used in the block widget’s container HTML.
 * @param string $block_name name of the block contained by the block widget.
 *
 * @return string
 */
function add_widget_classname( string $classname, string $block_name ) {
	if ( 'nvwda2zaal/a2z-links' !== $block_name ) {
		return $classname;
	}

	// phpcs:ignore SlevomatCodingStandard.Variables.UnusedVariable.UnusedVariable -- unused even though it's part of the return.
	return $classname .= ' a2zaal_widget';
}
