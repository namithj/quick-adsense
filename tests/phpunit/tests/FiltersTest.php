<?php
require_once dirname( __DIR__, 2 ) . '/user-configs/loader.php';

use QuickAdsense\Settings;

/**
 * The F009 filters and actions: identity by default, and each one changes only its target.
 */
class QuickAdsenseFiltersTest extends WP_UnitTestCase {

	/** @var array<string, array{0:string, 1:callable}> Hooks added by the test. */
	private $added = [];

	/** @var int */
	private $post_id;

	public function set_up() {
		parent::set_up();
		remove_all_filters( 'sanitize_option_quick_adsense_settings' );
		QA_User_Config_Loader::clear_plugin_options();
		wp_cache_flush();
		update_option(
			'quick_adsense_settings',
			[
				'max_ads_per_page'                  => '10',
				'enable_on_posts'                   => '1',
				'enable_position_beginning_of_post' => '1',
				'ad_beginning_of_post'              => '1',
				'enable_position_middle_of_post'    => '1',
				'ad_middle_of_post'                 => '2',
				'enable_position_end_of_post'       => '1',
				'ad_end_of_post'                    => '3',
				'onpost_ad_1_content'               => 'AD-ONE',
				'onpost_ad_2_content'               => 'AD-TWO',
				'onpost_ad_3_content'               => 'AD-THREE',
				'onpost_ad_1_alignment'             => '2',
				'onpost_ad_1_margin'                => '10',
				'widget_ad_1_content'               => 'WIDGET-ONE',
				'header_embed_code'                 => '<!--HEADER-CODE-->',
				'footer_embed_code'                 => '<!--FOOTER-CODE-->',
			]
		);
		$this->post_id = self::factory()->post->create( [ 'post_content' => '<p>One</p><p>Two</p><p>Three</p><p>Four</p>' ] );
		$this->go_to( get_permalink( $this->post_id ) );
		$this->reset_engine();
	}

	public function tear_down() {
		foreach ( $this->added as $hook ) {
			remove_all_filters( $hook );
		}
		$this->reset_engine();
		QA_User_Config_Loader::clear_plugin_options();
		parent::tear_down();
	}

	private function reset_engine() {
		$GLOBALS['quick_adsense_ads_displayed'] = 0;
		$GLOBALS['quick_adsense_ads_id']        = [];
		$GLOBALS['quick_adsense_begin_end']     = 0;
	}

	private function hook( $hook, $callback, $args = 1 ) {
		add_filter( $hook, $callback, 10, $args );
		$this->added[] = $hook;
	}

	private function render() {
		$this->reset_engine();
		return quick_adsense_filter_the_content( '<p>One</p><p>Two</p><p>Three</p><p>Four</p>' );
	}

	private function widget() {
		ob_start();
		( new QuickAdsenseAdWidget( 1 ) )->widget(
			[
				'widget_name'   => 'AdsWidget1 (Quick Adsense)',
				'before_widget' => '<div class="w">',
				'after_widget'  => '</div>',
			],
			[]
		);
		return ob_get_clean();
	}

	public function test_identity_defaults() {
		$settings = Settings::get_raw();
		$this->assertSame( $settings, Settings::get() );
		$this->assertSame( $settings, apply_filters( 'quick_adsense_settings', $settings ) );
		$this->assertTrue( apply_filters( 'quick_adsense_show_post_ads', true, $settings, 'x' ) );
		$this->assertTrue( apply_filters( 'quick_adsense_show_ad', true, 1, $settings ) );
		$this->assertSame( '<div>x</div>', apply_filters( 'quick_adsense_ad_html', '<div>x</div>', '1', 'x', '' ) );
		$this->assertSame( 'w', apply_filters( 'quick_adsense_widget_html', 'w', '1' ) );
		$this->assertSame( 'c', apply_filters( 'quick_adsense_header_code', 'c' ) );
		$this->assertSame( 'c', apply_filters( 'quick_adsense_footer_code', 'c' ) );

		$content = $this->render();
		$this->assertSame( 3, substr_count( $content, 'data-index=' ) );
		$this->assertSame( '<!--HEADER-CODE-->', $this->capture( 'wp_head' ) );
		$this->assertSame( '<!--FOOTER-CODE-->', $this->capture( 'wp_footer' ) );
	}

	private function capture( $action ) {
		return QA_Plugin_Hook_Capture::run( $action );
	}

	public function test_show_ad_false_removes_only_that_ad() {
		$this->hook(
			'quick_adsense_show_ad',
			static function ( $show, $index ) {
				return 2 === $index ? false : $show;
			},
			2
		);
		$content = $this->render();
		$this->assertStringContainsString( 'AD-ONE', $content );
		$this->assertStringNotContainsString( 'AD-TWO', $content );
		$this->assertStringContainsString( 'AD-THREE', $content );
	}

	public function test_ad_html_changes_only_the_targeted_ad() {
		$seen = [];
		$this->hook(
			'quick_adsense_ad_html',
			static function ( $html, $index, $code, $style ) use ( &$seen ) {
				$seen[ $index ] = [ $code, $style ];
				return '2' === $index ? '<b>REPLACED</b>' : $html;
			},
			4
		);
		$content = $this->render();
		$this->assertStringContainsString( '<b>REPLACED</b>', $content );
		$this->assertStringNotContainsString( 'AD-TWO', $content );
		$this->assertStringContainsString( 'AD-ONE', $content );
		$this->assertStringContainsString( 'AD-THREE', $content );
		$this->assertSame( [ 'AD-ONE', 'float: none; margin:10px 0 10px 0; text-align:center;' ], $seen['1'] );
	}

	public function test_show_post_ads_false_returns_the_cleaned_content() {
		$this->hook( 'quick_adsense_show_post_ads', '__return_false' );
		$this->reset_engine();
		$this->assertSame( '<p>One</p><p>Two</p><p>Three</p><p>Four</p>', quick_adsense_filter_the_content( '<p>One</p><p>Two</p><p>Three</p><p>Four</p>' ) );
	}

	public function test_widget_html_filter_and_rendered_action() {
		$this->assertSame( '<div class="w">WIDGET-ONE</div>', $this->widget() );

		$fired = [];
		add_action(
			'quick_adsense_ad_rendered',
			static function ( $index, $context ) use ( &$fired ) {
				$fired[] = [ $index, $context ];
			},
			10,
			2
		);
		$this->added[] = 'quick_adsense_ad_rendered';
		$this->hook(
			'quick_adsense_widget_html',
			static function ( $html, $index ) {
				return $html . '+' . $index;
			},
			2
		);
		$this->assertSame( '<div class="w">WIDGET-ONE+1</div>', $this->widget() );
		$this->assertSame( [ [ '1', 'widget' ] ], $fired );
	}

	public function test_header_and_footer_filters() {
		$this->hook(
			'quick_adsense_header_code',
			static function ( $code ) {
				return $code . '+H';
			}
		);
		$this->hook( 'quick_adsense_footer_code', '__return_empty_string' );
		$this->assertSame( '<!--HEADER-CODE-->+H', $this->capture( 'wp_head' ) );
		$this->assertSame( '', $this->capture( 'wp_footer' ) );
	}

	public function test_header_filter_can_supply_code_when_none_is_configured() {
		$settings = Settings::get_raw();
		unset( $settings['header_embed_code'] );
		update_option( 'quick_adsense_settings', $settings );
		$this->assertSame( '', $this->capture( 'wp_head' ) );
		$this->hook(
			'quick_adsense_header_code',
			static function () {
				return 'FROM-FILTER';
			}
		);
		$this->assertSame( 'FROM-FILTER', $this->capture( 'wp_head' ) );
	}

	public function test_ad_rendered_fires_for_each_placed_ad_in_content() {
		$fired = [];
		add_action(
			'quick_adsense_ad_rendered',
			static function ( $index, $context ) use ( &$fired ) {
				$fired[] = [ $index, $context ];
			},
			10,
			2
		);
		$this->added[] = 'quick_adsense_ad_rendered';
		$this->render();
		$this->assertSame( [ [ '1', 'content' ], [ '2', 'content' ], [ '3', 'content' ] ], $fired );
	}

	public function test_settings_filter_affects_rendering_but_never_the_raw_or_written_value() {
		$this->hook(
			'quick_adsense_settings',
			static function ( $settings ) {
				$settings['max_ads_per_page'] = '1';
				$settings['filtered_marker']  = 'yes';
				return $settings;
			}
		);
		$content = $this->render();
		$this->assertSame( 1, substr_count( $content, 'data-index=' ) );

		$raw = Settings::get_raw();
		$this->assertSame( '10', $raw['max_ads_per_page'] );
		$this->assertArrayNotHasKey( 'filtered_marker', $raw );
		$this->assertSame( '1', Settings::get()['max_ads_per_page'] );

		$this->assertTrue( Settings::update_keys( [ 'max_ads_per_page' => '7' ] ) );
		$stored = get_option( 'quick_adsense_settings' );
		$this->assertSame( '7', $stored['max_ads_per_page'] );
		$this->assertArrayNotHasKey( 'filtered_marker', $stored );
		$this->assertSame( 'AD-ONE', $stored['onpost_ad_1_content'] );
	}
}
