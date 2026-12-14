<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL as core;

class Test_Helpers extends NVWD_TestCase {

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
}