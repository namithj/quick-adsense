<?php
/**
 * Accessibility arguments of quickadsense_get_control() and the admin kses list.
 */

class QuickAdsenseControlsAccessibilityTest extends WP_UnitTestCase {
	public function test_output_without_the_new_argument_is_unchanged() {
		$this->assertSame(
			'<input type="checkbox" id="c" name="n" value="1" class="input"  style="margin: 1px;" /><label for="c">Lbl</label>',
			quickadsense_get_control( 'checkbox', 'Lbl', 'c', 'n', '', null, 'input', 'margin: 1px;' )
		);
		$this->assertSame(
			'<input type="checkbox" id="c" name="n" value="1" class="input"  checked=\'checked\' style="" />',
			quickadsense_get_control( 'checkbox', '', 'c', 'n', 1, null, 'input', '' )
		);
		$this->assertSame(
			'<select id="s" name="sn" class="input" style="" ><option value="a"  selected=\'selected\'>A</option><option value="b" >B</option></select>',
			quickadsense_get_control(
				'select',
				'',
				's',
				'sn',
				'a',
				[
					[
						'text'  => 'A',
						'value' => 'a',
					],
					[
						'text'  => 'B',
						'value' => 'b',
					],
				],
				'input'
			)
		);
		$this->assertSame(
			'<input type="number" id="m" name="mn" value="5" class="multilanguage-input input" style="" placeholder="" />',
			quickadsense_get_control( 'number', '', 'm', 'mn', '5', null, 'input' )
		);
		$this->assertSame(
			'<label for="t">Code</label><br /><textarea id="t" name="tn" class="multilanguage-input input" style="height: 100px; " placeholder="Enter">x</textarea>',
			quickadsense_get_control( 'textarea', 'Code', 't', 'tn', 'x', null, 'input', '', 'Enter' )
		);
	}

	public function test_aria_label_and_describedby_are_added_when_passed() {
		$args = [
			'aria_label'  => 'Maximum "ads"',
			'describedby' => 'help-id',
		];
		$this->assertStringContainsString(
			' style="" aria-label="Maximum &quot;ads&quot;" aria-describedby="help-id" />',
			quickadsense_get_control( 'checkbox', '', 'c', 'n', '', null, 'input', '', '', $args )
		);
		$this->assertStringContainsString(
			' aria-label="Maximum &quot;ads&quot;" aria-describedby="help-id" >',
			quickadsense_get_control( 'select', '', 's', 'sn', '', [], 'input', '', '', $args )
		);
		$this->assertStringContainsString(
			' aria-describedby="help-id">x</textarea>',
			quickadsense_get_control( 'textarea', '', 't', 'tn', 'x', null, 'input', '', '', [ 'describedby' => 'help-id' ] )
		);
	}

	public function test_admin_list_keeps_accessibility_attributes_and_the_shared_list_does_not() {
		$html = '<fieldset class="x"><legend>L</legend><button type="button" aria-expanded="false" aria-controls="p">?</button><div id="p" hidden role="group" aria-labelledby="l"></div></fieldset>';
		// WordPress 7.2's wp_kses() writes attributes in alphabetical order, so compare them order-independently.
		$this->assertSame( self::sort_attributes( $html ), self::sort_attributes( wp_kses( $html, quick_adsense_get_allowed_admin_html() ) ) );
		$shared = wp_kses( $html, quick_adsense_get_allowed_html() );
		$this->assertStringNotContainsString( 'aria-', $shared );
		$this->assertStringNotContainsString( '<button', $shared );
		$this->assertStringNotContainsString( 'fieldset', $shared );
	}

	/**
	 * Sort the attributes of every tag, so markup compares the same whatever attribute order kses used.
	 *
	 * @param string $html Markup.
	 * @return string
	 */
	private static function sort_attributes( $html ) {
		return preg_replace_callback(
			'/<([a-z]+)((?:\s+[a-z-]+(?:="[^"]*")?)*)\s*>/',
			static function ( $m ) {
				preg_match_all( '/[a-z-]+(?:="[^"]*")?/', $m[2], $found );
				sort( $found[0] );
				return '<' . $m[1] . ( $found[0] ? ' ' . implode( ' ', $found[0] ) : '' ) . '>';
			},
			$html
		);
	}

	public function test_help_disclosure_markup() {
		$html = quick_adsense_get_help( 'demo', 'Demo', [ 'One <code>x</code><script>bad()</script>' ], [ 'Item' ] );
		$this->assertStringContainsString( 'aria-expanded="false" aria-controls="qa-help-demo"', $html );
		$this->assertStringContainsString( '<div id="qa-help-demo" class="qa-help">', $html );
		$this->assertStringContainsString( 'Help: Demo', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( '<li>Item</li>', $html );
	}
}
