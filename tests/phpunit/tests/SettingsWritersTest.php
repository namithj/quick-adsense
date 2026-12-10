<?php
// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Tests compare stored values byte for byte.
require_once dirname( __DIR__, 2 ) . '/user-configs/loader.php';

use QuickAdsense\Settings;

/**
 * The settings repository: replace(), update_keys(), save() and the single-writer rule.
 */
class QuickAdsenseSettingsWritersTest extends WP_UnitTestCase {

	const FILTER   = 'sanitize_option_quick_adsense_settings';
	const CALLBACK = 'quick_adsense_sanitize_settings';

	public function set_up() {
		parent::set_up();
		remove_all_filters( self::FILTER );
		QA_User_Config_Loader::clear_plugin_options();
		wp_cache_flush();
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
	}

	/**
	 * Store a config's settings verbatim and return them.
	 *
	 * @param string $slug Config slug.
	 * @return array
	 */
	private function store_config( $slug ) {
		$config   = QA_User_Config_Loader::load( $slug );
		$settings = $config['options']['quick_adsense_settings'] ?? quick_adsense_get_defaults();
		QA_User_Config_Loader::write_option( 'quick_adsense_settings', $settings );
		return get_option( 'quick_adsense_settings' );
	}

	/**
	 * Fire admin_init as an administrator so the sanitizer is attached.
	 */
	private function fire_admin_init() {
		remove_action( 'admin_init', 'send_frame_options_header' );
		remove_action( 'admin_init', 'wp_admin_headers' );
		$this->setExpectedIncorrectUsage( 'wp_add_privacy_policy_content' );
		add_filter( 'pre_http_request', '__return_true' );
		set_site_transient( 'update_plugins', (object) [ 'last_checked' => time() ] );
		do_action( 'admin_init' );
		remove_filter( 'pre_http_request', '__return_true' );
		$this->assertNotFalse( has_filter( self::FILTER, self::CALLBACK ) );
	}

	public function test_update_keys_changes_only_the_given_key() {
		$before = $this->store_config( '01-fresh-defaults' );
		$this->assertContains( '0', $before, 'config 01 has zero switches' );

		$this->assertTrue( Settings::update_keys( [ 'max_ads_per_page' => '7' ] ) );

		$after                        = get_option( 'quick_adsense_settings' );
		$expected                     = $before;
		$expected['max_ads_per_page'] = '7';
		$this->assertSame( serialize( $expected ), serialize( $after ) );
		$this->assertSame( array_keys( $before ), array_keys( $after ) );
	}

	public function test_update_keys_keeps_unknown_keys_in_corrupt_config() {
		$before = $this->store_config( '19-corrupt-partial' );
		$this->assertTrue( Settings::update_keys( [ 'enable_on_posts' => '1' ] ) );
		$after = get_option( 'quick_adsense_settings' );
		$this->assertSame( serialize( $before ), serialize( $after ) );

		$this->assertTrue( Settings::update_keys( [ 'ad_end_of_post' => '3' ] ) );
		$after2                     = get_option( 'quick_adsense_settings' );
		$expected                   = $before;
		$expected['ad_end_of_post'] = '3';
		$this->assertSame( serialize( $expected ), serialize( $after2 ) );
	}

	public function test_missing_or_non_array_option_is_an_error() {
		delete_option( 'quick_adsense_settings' );
		$result = Settings::update_keys( [ 'max_ads_per_page' => '3' ] );
		$this->assertWPError( $result );
		$this->assertSame( 'quick_adsense_settings_missing', $result->get_error_code() );
		$this->assertFalse( get_option( 'quick_adsense_settings' ) );

		update_option( 'quick_adsense_settings', 'a:0:{' );
		$this->assertWPError( Settings::update_keys( [ 'max_ads_per_page' => '3' ] ) );
		$this->assertSame( 'a:0:{', get_option( 'quick_adsense_settings' ) );
	}

	public function test_same_result_with_and_without_sanitizer_attached() {
		$before  = $this->store_config( '19-corrupt-partial' );
		$changes = [
			'max_ads_per_page'                  => '5',
			'enable_on_pages'                   => null,
			'onpost_ad_1_limit_visitor_country' => [ 'us', 'DE', 'bad' ],
		];
		$this->assertFalse( has_filter( self::FILTER, self::CALLBACK ) );
		$this->assertTrue( Settings::update_keys( $changes ) );
		$plain = serialize( get_option( 'quick_adsense_settings' ) );

		update_option( 'quick_adsense_settings', $before );
		$this->fire_admin_init();
		$this->assertTrue( Settings::update_keys( $changes ) );
		$this->assertSame( $plain, serialize( get_option( 'quick_adsense_settings' ) ) );
		$this->assertNotFalse( has_filter( self::FILTER, self::CALLBACK ) );
	}

	public function test_checkbox_zero_is_refused() {
		$before = $this->store_config( '01-fresh-defaults' );
		$result = Settings::update_keys( [ 'enable_on_posts' => '0' ] );
		$this->assertWPError( $result );
		$this->assertSame( 'quick_adsense_settings_invalid', $result->get_error_code() );
		$this->assertStringContainsString( 'enable_on_posts', $result->get_error_message() );
		$this->assertSame( serialize( $before ), serialize( get_option( 'quick_adsense_settings' ) ) );
	}

	public function test_checkbox_accepts_one_and_null_removes() {
		$this->store_config( '01-fresh-defaults' );
		$this->assertTrue( Settings::update_keys( [ 'enable_on_pages' => 1 ] ) );
		$this->assertSame( '1', get_option( 'quick_adsense_settings' )['enable_on_pages'] );
		$this->assertTrue( Settings::update_keys( [ 'enable_on_pages' => null ] ) );
		$this->assertArrayNotHasKey( 'enable_on_pages', get_option( 'quick_adsense_settings' ) );
	}

	public function test_null_on_a_non_checkbox_key_is_refused() {
		$before = $this->store_config( '01-fresh-defaults' );
		$this->assertWPError( Settings::update_keys( [ 'max_ads_per_page' => null ] ) );
		$this->assertSame( serialize( $before ), serialize( get_option( 'quick_adsense_settings' ) ) );
	}

	public function test_numeric_values_are_clamped() {
		$this->store_config( '01-fresh-defaults' );
		$this->assertTrue(
			Settings::update_keys(
				[
					'max_ads_per_page'      => 99,
					'onpost_ad_1_alignment' => '0',
					'onpost_ad_1_margin'    => '-5',
				]
			)
		);
		$stored = get_option( 'quick_adsense_settings' );
		$this->assertSame( '10', $stored['max_ads_per_page'] );
		$this->assertSame( '1', $stored['onpost_ad_1_alignment'] );
		$this->assertSame( '5', $stored['onpost_ad_1_margin'] );
	}

	public function test_country_list_is_filtered() {
		$this->store_config( '01-fresh-defaults' );
		$this->assertTrue( Settings::update_keys( [ 'onpost_ad_2_limit_visitor_country' => [ 'us', 'US', ' de ', 'xyz', '1a' ] ] ) );
		$this->assertSame( [ 'US', 'DE' ], get_option( 'quick_adsense_settings' )['onpost_ad_2_limit_visitor_country'] );
		$this->assertWPError( Settings::update_keys( [ 'onpost_ad_2_limit_visitor_country' => 'US' ] ) );
	}

	public function test_code_field_is_stored_byte_for_byte_for_a_privileged_user() {
		$this->store_config( '01-fresh-defaults' );
		$code = QA_AD( 'nasty' );
		$this->assertTrue( Settings::update_keys( [ 'onpost_ad_1_content' => $code ] ) );
		$this->assertSame( $code, get_option( 'quick_adsense_settings' )['onpost_ad_1_content'] );
	}

	public function test_code_field_refused_without_unfiltered_html() {
		$before = $this->store_config( '01-fresh-defaults' );
		$user   = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $user );
		$result = Settings::update_keys(
			[
				'max_ads_per_page'    => '4',
				'onpost_ad_1_content' => '<script>x</script>',
			]
		);
		$this->assertWPError( $result );
		$this->assertSame( serialize( $before ), serialize( get_option( 'quick_adsense_settings' ) ) );
	}

	public function test_unknown_key_refused_and_update_is_atomic() {
		$before = $this->store_config( '01-fresh-defaults' );
		$result = Settings::update_keys(
			[
				'max_ads_per_page' => '4',
				'not_a_setting'    => 'x',
			]
		);
		$this->assertWPError( $result );
		$this->assertStringContainsString( 'not_a_setting', $result->get_error_message() );
		$this->assertSame( serialize( $before ), serialize( get_option( 'quick_adsense_settings' ) ) );
	}

	public function test_replace_round_trips_nasty_payload_and_restores_filter() {
		$settings                        = $this->store_config( '01-fresh-defaults' );
		$settings['onpost_ad_1_content'] = QA_AD( 'nasty' );
		$settings['unknown_legacy_key']  = 'keep';
		$settings['enable_on_pages']     = '0';

		add_filter( self::FILTER, self::CALLBACK, 7 );
		$this->assertTrue( Settings::replace( $settings ) );
		$this->assertSame( serialize( $settings ), serialize( get_option( 'quick_adsense_settings' ) ) );
		$this->assertSame( 7, has_filter( self::FILTER, self::CALLBACK ) );
	}

	public function test_save_runs_the_sanitizer_and_restores_filter_state() {
		$this->assertFalse( has_filter( self::FILTER, self::CALLBACK ) );
		$this->assertTrue(
			Settings::save(
				[
					'enable_on_pages'  => '0',
					'bogus_key'        => 'x',
					'max_ads_per_page' => '4',
				]
			)
		);
		$stored = get_option( 'quick_adsense_settings' );
		$this->assertSame( '1', $stored['enable_on_pages'] );
		$this->assertArrayNotHasKey( 'bogus_key', $stored );
		$this->assertFalse( has_filter( self::FILTER, self::CALLBACK ) );

		add_filter( self::FILTER, self::CALLBACK, 9 );
		Settings::save( [ 'max_ads_per_page' => '5' ] );
		$this->assertSame( 9, has_filter( self::FILTER, self::CALLBACK ) );
	}

	public function test_only_the_repository_and_legacy_migration_touch_the_option() {
		$root  = dirname( __DIR__, 3 ) . '/includes';
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
		$bad   = [];
		foreach ( $files as $file ) {
			$path = $file->getPathname();
			if ( 'php' !== $file->getExtension() || false !== strpos( $path, '/vendor/' ) ) {
				continue;
			}
			$name = $file->getFilename();
			$src  = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local source file.
			if ( 'class-settings.php' !== $name && preg_match( '/get_option\(\s*[\'"]quick_adsense_settings[\'"]/', $src ) ) {
				$bad[] = $name . ': get_option';
			}
			if ( ! in_array( $name, [ 'class-settings.php', 'defaults.php' ], true ) && preg_match( '/update_option\(\s*[\'"]quick_adsense_settings[\'"]/', $src ) ) {
				$bad[] = $name . ': update_option';
			}
		}
		$this->assertSame( [], $bad );
	}
}
