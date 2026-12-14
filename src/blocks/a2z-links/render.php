<?php

namespace NVWD\A2ZAAL;

/*
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 *
 * WordPress provides $attributes, $content and $block. The default_a2zaal_style stylesheet is enqueued by block.json.
 */
$a2zaal_attributes = \wp_parse_args(
	(array) ( $attributes ?? [] ),
	[
		'title'            => '',
		'showCounts'       => false,
		'selectedPostType' => '',
	]
);

$a2zaal_show_counts = (bool) $a2zaal_attributes['showCounts'];
$a2zaal_post_type   = is_string( $a2zaal_attributes['selectedPostType'] ) ? $a2zaal_attributes['selectedPostType'] : '';

if ( '' === $a2zaal_post_type ) {
	$a2zaal_active_post_types = get_a2zaal_active_post_types();

	if ( 1 <= count( $a2zaal_active_post_types ) ) {
		$a2zaal_post_type = (string) $a2zaal_active_post_types[0];
	}
}

$a2zaal_title_output = '';

if ( ! empty( $a2zaal_attributes['title'] ) && is_string( $a2zaal_attributes['title'] ) ) {
	$a2zaal_title_output = sprintf( '<h2>%s</h2>', \esc_html( $a2zaal_attributes['title'] ) );
}

printf(
	'<nav %s>%s%s</nav>',
	\wp_kses_data( \get_block_wrapper_attributes( [ 'aria-label' => get_a2zaal_nav_label( $a2zaal_post_type ) ] ) ),
	\wp_kses_post( $a2zaal_title_output ),
	\wp_kses_post( get_a2zaal_links_list( $a2zaal_post_type, $a2zaal_show_counts, $a2zaal_show_counts ? [ 'counts' ] : [] ) )
);
