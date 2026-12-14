<?php
namespace NVWD\A2ZAAL\Tests;

abstract class NVWD_TestCase extends \WP_UnitTestCase {

	const PLUGIN_PATH = 'a2z-alphabetical-archive-links/a2z-alphabetical-archive-links.php';

	public static function set_up_before_class() {
		set_current_screen( 'dashboard' );
		activate_plugin( static::PLUGIN_PATH );

		self::register_book_post_type();
		self::register_movie_post_type();
	}

	public static function tear_down_after_class() {
		deactivate_plugins( static::PLUGIN_PATH );
	}

	private static function register_book_post_type() {
		register_post_type( 'book', [
			'label' => 'Books',
			'labels' => [
				'name' => 'Books',
				'singular_name' => 'Book',
				'menu_name' => 'Books',
				'add_new_item' => 'Add New Book',
				'edit_item' => 'Edit Book',
				'view_item' => 'View Books',
				'search_items' => 'Search Books',
				'not_found' => 'No Books',
			],
			'description' => 'books CPT',
			'public' => true,
			'show_in_rest' => true,
			'menu_icon' => 'dashicons-book',
			'supports' => [
				'title',
				'editor',
				'revisions',
			],
			'has_archive' => true,
			'rewrite' => [
				'with_front' => false
			],
		] );
	}

	private static function register_movie_post_type() {
		register_post_type( 'movie', [
			'label' => 'Movies',
			'labels' => [
				'name' => 'Movies',
				'singular_name' => 'Movie',
				'menu_name' => 'Movies',
				'add_new_item' => 'Add New Movie',
				'edit_item' => 'Edit Movie',
				'view_item' => 'View Movies',
				'search_items' => 'Search Movies',
				'not_found' => 'No Movies',
			],
			'description' => 'Movies CPT',
			'public' => true,
			'show_in_rest' => true,
			'menu_icon' => 'dashicons-video-alt',
			'supports' => [
				'title',
				'editor',
				'revisions',
			],
			'has_archive' => true,
			'rewrite' => [
				'with_front' => false
			],
		] );
	}

	public function title_provider() {
		return [
			[
				'title' => 'Ted 2',
				'initial' => 'T',
				'sort_title' => 'Ted 2',
			],
			[
				'title' => 'The 15:17 to Paris',
				'initial' => '0',
				'sort_title' => '15:17 to Paris',
			],
			[
				'title' => '10 Cloverfield Lane',
				'initial' => '0',
				'sort_title' => '10 Cloverfield Lane',
			],
			[
				'title' => 'A Bad Moms Christmas',
				'initial' => 'B',
				'sort_title' => 'Bad Moms Christmas',
			],
			[
				'title' => 'Bad Santa 2',
				'initial' => 'B',
				'sort_title' => 'Bad Santa 2',
			],
			[
				'title' => "National Lampoon's European Vacation",
				'initial' => 'N',
				'sort_title' => "National Lampoon's European Vacation",
			],
			[
				'title' => 'A-Team',
				'initial' => 'A',
				'sort_title' => 'A-Team',
			],
			[
				'title' => 'A Quiet Place',
				'initial' => 'Q',
				'sort_title' => 'Quiet Place',
			],
			[
				'title' => 'An American Tail',
				'initial' => 'A',
				'sort_title' => 'American Tail',
			],
			[
				'title' => '"Weird Al" Yankovic',
				'initial' => 'W',
				'sort_title' => 'Weird Al" Yankovic',
			],
			[
				'title' => '...And Justice for All',
				'initial' => 'J',
				'sort_title' => 'Justice for All',
			],
			[
				'title' => '(500) Days of Summer',
				'initial' => '0',
				'sort_title' => '500) Days of Summer',
			],
			[
				'title' => '¡Three Amigos!',
				'initial' => 'T',
				'sort_title' => 'Three Amigos!',
			],
			[
				'title' => "The 'Burbs",
				'initial' => 'B',
				'sort_title' => 'Burbs',
			],
			[
				'title' => 'Éclair Factory',
				'initial' => 'E',
				'sort_title' => 'Éclair Factory',
			],
			[
				'title' => 'Ørsted',
				'initial' => 'O',
				'sort_title' => 'Ørsted',
			],
			[
				'title' => 'жук',
				'initial' => 'Ж',
				'sort_title' => 'жук',
			],
			[
				'title' => '東京物語',
				'initial' => '東',
				'sort_title' => '東京物語',
			],
		];
	}
}