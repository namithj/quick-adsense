<?php
require_once dirname( __DIR__ ) . '/includes/class-qa-plugin-hook-capture.php';

/**
 * Every callback the plugin hooks is a named function or method (F009), so
 * other code can unhook it.
 */
class QuickAdsenseHookRegistrationTest extends WP_UnitTestCase {

	/**
	 * Hook, priority and callback count per hook and priority, from the frozen snapshot.
	 *
	 * @return array<string, int> "hook|priority" => number of plugin callbacks.
	 */
	private function expected() {
		$lines    = file( dirname( __DIR__, 2 ) . '/user-configs/snapshots/_global/hooks.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		$expected = [];
		foreach ( $lines as $line ) {
			$this->assertSame( 1, preg_match( '/^(\S+) priority=(\S+) accepted_args=\d+ order=\d+ callback=(.+)$/', $line, $m ), $line );
			$key              = $m[1] . '|' . $m[2];
			$expected[ $key ] = ( $expected[ $key ] ?? 0 ) + 1;
		}
		return $expected;
	}

	public function test_each_hook_has_the_plugin_callbacks_at_the_snapshot_priority() {
		$actual = [];
		foreach ( array_keys( $GLOBALS['wp_filter'] ) as $hook ) {
			foreach ( QA_Plugin_Hook_Capture::callbacks( $hook ) as $entry ) {
				$key            = $hook . '|' . $entry['priority'];
				$actual[ $key ] = ( $actual[ $key ] ?? 0 ) + 1;
			}
		}
		$expected = $this->expected();
		ksort( $expected );
		ksort( $actual );
		$this->assertSame( $expected, $actual );
	}

	public function test_no_plugin_callback_is_a_closure_and_all_are_callable() {
		$checked = 0;
		foreach ( array_keys( $GLOBALS['wp_filter'] ) as $hook ) {
			foreach ( QA_Plugin_Hook_Capture::callbacks( $hook ) as $entry ) {
				$this->assertNotInstanceOf( Closure::class, $entry['function'], $hook . ' has a closure callback.' );
				$this->assertTrue( is_callable( $entry['function'] ), $hook . ' has a callback that is not callable.' );
				if ( is_string( $entry['function'] ) && false === strpos( $entry['function'], '::' ) ) {
					$this->assertTrue( function_exists( $entry['function'] ), $entry['function'] . ' is not a function.' );
					$this->assertSame( 0, strpos( $entry['function'], 'quick_adsense_' ), $entry['function'] . ' lacks the plugin prefix.' );
				}
				++$checked;
			}
		}
		$this->assertGreaterThanOrEqual( 31, $checked );
	}
}
