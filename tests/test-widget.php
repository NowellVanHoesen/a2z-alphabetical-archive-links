<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL\A2zaal_Widget;

class Test_Widget extends NVWD_TestCase {

	const WIDGET_ARGS = [
		'before_widget' => '<section class="widget">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	];

	public function set_up() {
		parent::set_up();

		delete_option( 'a2zaal_post_types' );
		delete_option( 'movie_a2zaal' );
	}

	/**
	 * Regression: a newly added widget has no saved settings, which used to cause a TypeError.
	 *
	 * @dataProvider empty_instance_provider
	 */
	public function test_widget_without_settings_shows_post_type_not_selected( $instance ) {
		$output = $this->render_widget( $instance );

		$this->assertStringContainsString( '<li>Post type not selected.</li>', $output );
		$this->assertStringNotContainsString( 'widget-title', $output, 'No title wrapper without a title.' );
	}

	public function empty_instance_provider() {
		return [
			'empty array' => [ [] ],
			'null'        => [ null ],
		];
	}

	public function test_widget_escapes_the_title() {
		$output = $this->render_widget( [ 'title' => '<script>alert(1)</script>' ] );

		$this->assertStringContainsString( '<h2 class="widget-title">&lt;script&gt;alert(1)&lt;/script&gt;</h2>', $output );
		$this->assertStringNotContainsString( '<script>', $output );
	}

	public function test_widget_wraps_the_links_in_a_labelled_nav() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );
		update_option( 'movie_a2zaal', [ 'M' => [ 101 => 'Movie One' ] ] );

		$output = $this->render_widget( [
			'title'              => 'Movies A-Z',
			'selected_post_type' => 'movie',
			'show_counts'        => 'on',
		] );

		$this->assertStringStartsWith( '<section class="widget"><h2 class="widget-title">Movies A-Z</h2>', $output );
		$this->assertStringContainsString( '<nav aria-label="Movies alphabetical index"><ul class="counts"><li>', $output );
		$this->assertStringContainsString( '<span>1</span>', $output );
		$this->assertStringEndsWith( '</ul></nav></section>', $output );
	}

	public function test_widget_list_classes_can_be_filtered() {
		add_filter( 'a2zaal_container_classes', fn( $classes ) => array_merge( $classes, [ 'extra', 'bad"class' ] ) );

		$output = $this->render_widget( [ 'show_counts' => 'on' ] );

		$this->assertStringContainsString( '<ul class="counts extra badclass">', $output );
	}

	public function test_update_strips_tags_and_normalizes_show_counts() {
		$widget = new A2zaal_Widget();

		$instance = $widget->update(
			[
				'title'              => '<b>Movies</b>',
				'selected_post_type' => '<i>movie</i>',
				'show_counts'        => '1',
			],
			[]
		);

		$this->assertSame(
			[
				'title'              => 'Movies',
				'selected_post_type' => 'movie',
				'show_counts'        => 'on',
			],
			$instance
		);

		$instance = $widget->update(
			[
				'title'              => 'Movies',
				'selected_post_type' => 'movie',
			],
			$instance
		);

		$this->assertSame( '', $instance['show_counts'], 'An unchecked checkbox is not submitted.' );
	}

	public function test_form_lists_only_active_post_types_with_labels() {
		update_option( 'a2zaal_post_types', [ 'movie' ] );

		$widget = new A2zaal_Widget();
		$widget->_set( 2 );

		ob_start();
		$widget->form( [ 'selected_post_type' => 'movie' ] );
		$output = ob_get_clean();

		$this->assertStringContainsString( '<option value="movie"  selected=\'selected\'>Movies</option>', $output );
		$this->assertStringNotContainsString( 'value="book"', $output );
		$this->assertStringContainsString( '<label for="' . $widget->get_field_id( 'title' ) . '">Title:</label>', $output );
		$this->assertStringContainsString( '<label for="' . $widget->get_field_id( 'show_counts' ) . '">Show Counts:</label>', $output );
	}

	private function render_widget( $instance ) {
		ob_start();
		( new A2zaal_Widget() )->widget( self::WIDGET_ARGS, $instance );

		return ob_get_clean();
	}
}
