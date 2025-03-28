<?php

namespace NVWD\A2ZAAL\Tests;

use NVWD\A2ZAAL as core;

//require './src/settings.php';

class Test_Settings extends NVWD_TestCase {

	public function test_add_settings_menu_link() {
		core\add_settings_menu_link();

		$this->assertNotEmpty( menu_page_url( 'a2zaal-options' ) );
	}
}