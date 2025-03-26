<?
require "./src/helpers.php";

use PHPUnit\Framework\TestCase;

class Test_Helpers extends TestCase {
	public function test_get_post_a2zaal_info() {
		$expected_arr = [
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
		];

		foreach ( $expected_arr as $expected ) {
			$results = NVWD\A2ZAAL\get_post_a2zaal_info( $expected['title'] );

			$this->assertSame( $expected['initial'], $results['initial'] );
			$this->assertSame( $expected['sort_title'], $results['sort_title'] );
		}
	}
}