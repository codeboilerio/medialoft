<?php
/**
 * Folder logic that needs no database.
 *
 * @package Medialoft
 */

use Medialoft\Folders;
use PHPUnit\Framework\TestCase;

/**
 * Folders.
 */
class FoldersTest extends TestCase {

	protected function tearDown(): void {
		$GLOBALS['medialoft_test_filters'] = array();
	}

	public function test_filter_values() {
		$this->assertNull( Folders::parse_filter( null ) );
		$this->assertNull( Folders::parse_filter( '' ) );
		$this->assertNull( Folders::parse_filter( '0' ) );
		$this->assertNull( Folders::parse_filter( 'abc' ) );
		$this->assertNull( Folders::parse_filter( array( 1 ) ) );
		$this->assertSame( Folders::NONE, Folders::parse_filter( '-1' ) );
		$this->assertSame( Folders::NONE, Folders::parse_filter( -1 ) );
		$this->assertSame( Folders::NONE, Folders::parse_filter( 'none' ) );
		$this->assertSame( 12, Folders::parse_filter( '12' ) );
		$this->assertNull( Folders::parse_filter( '-5' ) );
	}

	public function test_cycles() {
		// 1 > 2 > 3, and 4 at the top.
		$parents = array( 1 => 0, 2 => 1, 3 => 2, 4 => 0 );
		$this->assertTrue( Folders::makes_cycle( 1, 1, $parents ), 'into itself' );
		$this->assertTrue( Folders::makes_cycle( 1, 3, $parents ), 'into its grandchild' );
		$this->assertTrue( Folders::makes_cycle( 2, 3, $parents ), 'into its child' );
		$this->assertFalse( Folders::makes_cycle( 3, 0, $parents ), 'to the top' );
		$this->assertFalse( Folders::makes_cycle( 3, 4, $parents ), 'into a sibling branch' );
		$this->assertFalse( Folders::makes_cycle( 4, 3, $parents ), 'under a deep folder' );
		$this->assertTrue( Folders::makes_cycle( 9, 5, array( 5 => 6, 6 => 5 ) ), 'broken data loops stop' );
	}

	public function test_names() {
		$this->assertSame( 'Holiday 2026', Folders::clean_name( "  Holiday\n 2026 " ) );
		$this->assertSame( 'Logos', Folders::clean_name( '<b>Logos</b>' ) );
		$this->assertSame( '', Folders::clean_name( '   ' ) );
		$this->assertSame( 120, mb_strlen( Folders::clean_name( str_repeat( 'é', 200 ) ) ) );
	}

	public function test_media_is_the_only_free_context() {
		$c = Folders::contexts();
		$this->assertSame( array( 'attachment' ), array_keys( $c ) );
		$this->assertSame( 'medialoft_folder', $c['attachment']['taxonomy'] );
		$this->assertSame( 'upload_files', $c['attachment']['capability'] );
	}

	public function test_contexts_from_addons_are_checked() {
		$GLOBALS['medialoft_test_filters']['medialoft_contexts'] = function ( $c ) {
			$c['page']    = array( 'taxonomy' => 'medialoft_page', 'label' => 'Pages', 'capability' => 'edit_pages' );
			$c['product'] = array( 'taxonomy' => str_repeat( 'x', 33 ) );
			$c['broken']  = 'nope';
			return $c;
		};
		$c = Folders::contexts();
		$this->assertSame( array( 'attachment', 'page' ), array_keys( $c ) );
		$this->assertSame( 'edit_pages', $c['page']['capability'] );
	}

	public function test_statuses() {
		$this->assertSame( array( 'inherit', 'private' ), Folders::statuses( 'attachment' ) );
		$this->assertContains( 'draft', Folders::statuses( 'post' ) );
		$this->assertNotContains( 'trash', Folders::statuses( 'post' ) );
	}
}
