<?php

namespace NVWD\A2ZAAL;

use WP_Widget;

/**
 * A2zaal custom widget class.
 */
class A2zaal_Widget extends WP_Widget {
	// phpcs:disable SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- need to match the signatures of parent methods
	/**
	 * Widget class construct method
	 */
	public function __construct() {
		$opts = [
			'classname'             => 'a2zaal_widget',
			'description'           => __(
				'Display a list of post/cpt title initials that link to a list of posts beginning with that initial.',
				'nvwd-a2zaal'
			),
			'show_instance_in_rest' => true,
		];

		parent::__construct( 'a2zaal_widget', __( 'A2Z Alphabetical Archive Links', 'nvwd-a2zaal' ), $opts );
	}

	/**
	 * Widget instance settings form
	 *
	 * @author nvwd
	 *
	 * @param array $instance {
	 *     Setting values for specific instance of the widget.
	 *
	 *     @type string $title Widget title.
	 *     @type string $selected_post_type Selected post type for the widget.
	 *     @type string $show_counts Whether to show index group counts with the links.
	 * }
	 */
	public function form( $instance ) {
		$instance = $this->parse_instance( $instance );

		$available_posts_types = \get_post_types( [ 'publicly_queryable' => true ], 'objects' );

		$a2zaal_active_post_types = get_a2zaal_active_post_types();

		printf(
			'<p><label for="%1$s">%2$s</label> <input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s" /></p>',
			\esc_attr( $this->get_field_id( 'title' ) ),
			\esc_html__( 'Title:', 'nvwd-a2zaal' ),
			\esc_attr( $this->get_field_name( 'title' ) ),
			\esc_attr( $instance['title'] )
		);
		printf(
			'<p><label for="%1$s">%2$s</label> <select id="%1$s" name="%3$s">',
			\esc_attr( $this->get_field_id( 'selected_post_type' ) ),
			\esc_html__( 'Post Type:', 'nvwd-a2zaal' ),
			\esc_attr( $this->get_field_name( 'selected_post_type' ) )
		);

		foreach ( $available_posts_types as $post_type_obj ) {
			if ( in_array( $post_type_obj->name, $a2zaal_active_post_types, true ) ) {
				printf(
					'<option value="%s" %s>%s</option>',
					\esc_attr( $post_type_obj->name ),
					\selected( $instance['selected_post_type'], $post_type_obj->name, false ),
					\esc_html( $post_type_obj->label )
				);
			}
		}

		print '</select></p>';
		printf(
			'<p><label for="%1$s">%2$s</label> <input id="%1$s" name="%3$s" type="checkbox" %4$s/></p>',
			\esc_attr( $this->get_field_id( 'show_counts' ) ),
			\esc_html__( 'Show Counts:', 'nvwd-a2zaal' ),
			\esc_attr( $this->get_field_name( 'show_counts' ) ),
			\checked( $instance['show_counts'], 'on', false )
		);
	}

	/**
	 * Widget instance update.
	 *
	 * @author nvwd
	 *
	 * @param array $new_instance {
	 *     Updated setting values for specific instance of the widget.
	 *
	 *     @type string $title Widget title.
	 *     @type string $selected_post_type Selected post type for the widget.
	 *     @type string $show_counts Whether to show index group counts with the links.
	 * }
	 *
	 * @param array $old_instance {
	 *     Original setting values for specific instance of the widget.
	 *
	 *     @type string $title Widget title.
	 *     @type string $selected_post_type Selected post type for the widget.
	 *     @type string $show_counts Whether to show index group counts with the links.
	 * }
	 *
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance                       = $old_instance;
		$instance['title']              = \wp_strip_all_tags( $new_instance['title'] );
		$instance['selected_post_type'] = \wp_strip_all_tags( $new_instance['selected_post_type'] );
		$instance['show_counts']        = empty( $new_instance['show_counts'] ) ? '' : 'on';

		return $instance;
	}

	/**
	 * Widget output
	 *
	 * @author nvwd
	 *
	 * @param array $args {
	 *     Arguments for displaying the widget.
	 *
	 *     @type string $before_title Markup output before widget title.
	 *     @type string $after_title Markup output after widget title.
	 *     @type string $before_widget Markup/content output before widget.
	 *     @type string $after_widget Markup/content output after widget.
	 * }
	 *
	 * @param array $instance {
	 *     Setting values for specific instance of the widget.
	 *
	 *     @type string $title Widget title.
	 *     @type string $selected_post_type Selected post type for the widget.
	 *     @type string $show_counts Whether to show index group counts with the links.
	 * }
	 */
	public function widget( $args, $instance ) {
		// TODO: make this dynamic to be able to have custom styles enqueued.
		\wp_enqueue_style( 'default_a2zaal_style' );

		// A newly added widget has no saved settings yet, e.g. when previewed in the block-based widget editor.
		$instance = $this->parse_instance( $instance );

		$selected_post_type = (string) $instance['selected_post_type'];
		$show_counts        = ! empty( $instance['show_counts'] );

		$container_classes = [];

		if ( $show_counts ) {
			$container_classes[] = 'counts';
		}

		$container_classes = (array) \apply_filters( 'a2zaal_container_classes', $container_classes, $instance, $args );

		print \wp_kses_post( $args['before_widget'] );

		if ( '' !== $instance['title'] ) {
			print \wp_kses_post( $args['before_title'] );
			print \esc_html( $instance['title'] );
			print \wp_kses_post( $args['after_title'] );
		}

		printf(
			'<nav aria-label="%s">%s</nav>',
			\esc_attr( get_a2zaal_nav_label( $selected_post_type ) ),
			\wp_kses_post( get_a2zaal_links_list( $selected_post_type, $show_counts, $container_classes ) )
		);
		print \wp_kses_post( $args['after_widget'] );
	}

	/**
	 * Fill in default values for any widget instance settings that are missing.
	 *
	 * @author nvwd
	 *
	 * @param array|null $instance Setting values for specific instance of the widget.
	 *
	 * @return array
	 */
	private function parse_instance( $instance ) {
		$defaults = [
			'selected_post_type' => '',
			'title'              => '',
			'show_counts'        => '',
		];

		return \wp_parse_args( (array) $instance, $defaults );
	}
	// phpcs:enable SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
}
