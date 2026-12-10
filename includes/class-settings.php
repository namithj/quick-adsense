<?php
namespace QuickAdsense;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The single reader and writer of the quick_adsense_settings option
 * (legacy data contract C-2.1 to C-2.3).
 */
class Settings {
	/**
	 * Option name.
	 */
	const OPTION = 'quick_adsense_settings';

	/**
	 * Sanitize filter name.
	 */
	const FILTER = 'sanitize_option_quick_adsense_settings';

	/**
	 * Sanitize callback.
	 */
	const CALLBACK = 'quick_adsense_sanitize_settings';

	/**
	 * Read the stored settings. Raw: no normalisation, no memoisation, no filter.
	 *
	 * Use this for every admin, writer, import, export and migration path, so a
	 * value added through the quick_adsense_settings filter is never persisted.
	 *
	 * @param mixed $default Value returned when the option does not exist.
	 * @return mixed
	 */
	public static function get_raw( $default = false ) {
		return get_option( self::OPTION, $default );
	}

	/**
	 * Read the settings for rendering ads on the front end.
	 *
	 * Passes the raw value through the quick_adsense_settings filter. The value
	 * may be a non-array (the raw shape, C-2.1). For rendering only: never write
	 * the result back, use get_raw() for that.
	 *
	 * @param mixed $default Value returned when the option does not exist.
	 * @return mixed
	 */
	public static function get( $default = false ) {
		/**
		 * Filters the settings used to render ads.
		 *
		 * @param mixed $settings The stored settings (an array, or the raw stored value when damaged or missing).
		 */
		return apply_filters( 'quick_adsense_settings', self::get_raw( $default ) );
	}

	/**
	 * Read one stored value.
	 *
	 * @param string $key     Settings key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get_value( $key, $default = '' ) {
		return quick_adsense_get_value( self::get_raw(), $key, $default );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return quick_adsense_get_defaults();
	}

	/**
	 * Save with form semantics: the value goes through the sanitizer, as options.php would.
	 *
	 * @param array $input Submitted settings.
	 * @return bool update_option() result.
	 */
	public static function save( array $input ) {
		$attached = false !== has_filter( self::FILTER, self::CALLBACK );
		if ( ! $attached ) {
			add_filter( self::FILTER, self::CALLBACK );
		}
		try {
			$result = update_option( self::OPTION, $input );
		} finally {
			if ( ! $attached ) {
				remove_filter( self::FILTER, self::CALLBACK );
			}
		}
		return $result;
	}

	/**
	 * Change only the given keys; every other stored byte stays as it is.
	 *
	 * A null value removes a switch (checkbox-pattern keys only). Atomic: any
	 * invalid key writes nothing.
	 *
	 * @param array $changes Key => new value.
	 * @return true|\WP_Error
	 */
	public static function update_keys( array $changes ) {
		$stored = self::get_raw();
		if ( ! is_array( $stored ) ) {
			return new \WP_Error( 'quick_adsense_settings_missing', __( 'The stored settings are missing or damaged, so nothing was changed.', 'quick-adsense' ) );
		}

		$allowed     = quick_adsense_get_allowed_setting_fields();
		$code_fields = quick_adsense_get_ad_code_fields();
		$may_code    = current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
		$set         = [];
		$remove      = [];

		foreach ( $changes as $key => $value ) {
			if ( ! is_string( $key ) || ! isset( $allowed[ $key ] ) ) {
				return self::invalid( $key );
			}
			$is_switch = (bool) preg_match( '/(^enable_|^disable_|_enable_|_hide_)/', $key );

			if ( null === $value ) {
				if ( ! $is_switch ) {
					return self::invalid( $key );
				}
				$remove[] = $key;
				continue;
			}

			if ( in_array( $key, $code_fields, true ) ) {
				if ( ! $may_code || ! is_string( $value ) ) {
					return self::invalid( $key );
				}
				$set[ $key ] = $value;
			} elseif ( preg_match( '/_limit_visitor_country$/', $key ) ) {
				if ( ! is_array( $value ) ) {
					return self::invalid( $key );
				}
				$countries   = array_map(
					static function ( $country ) {
						return strtoupper( sanitize_text_field( $country ) );
					},
					$value
				);
				$set[ $key ] = array_values( array_unique( preg_grep( '/^[A-Z]{2}$/', $countries ) ) );
			} elseif ( $is_switch ) {
				if ( true !== $value && 1 !== $value && '1' !== $value ) {
					return self::invalid( $key );
				}
				$set[ $key ] = '1';
			} elseif ( ! is_scalar( $value ) ) {
				return self::invalid( $key );
			} else {
				$range       = quick_adsense_get_setting_range( $key );
				$set[ $key ] = null !== $range
					? (string) max( $range[0], min( $range[1], absint( $value ) ) )
					: sanitize_text_field( $value );
			}
		}

		foreach ( $set as $key => $value ) {
			$stored[ $key ] = $value;
		}
		foreach ( $remove as $key ) {
			unset( $stored[ $key ] );
		}

		return self::replace( $stored );
	}

	/**
	 * Write the settings exactly as given, bypassing the sanitizer.
	 *
	 * The sanitizer is attached on admin_init (C-2.3.3) and would turn '0'
	 * switches on and drop unknown keys. It is detached for this single write.
	 *
	 * @param array $settings The exact value to store.
	 * @return true|\WP_Error True when the stored value equals $settings afterwards.
	 */
	public static function replace( array $settings ) {
		if ( self::write_raw( $settings ) ) {
			return true;
		}
		return new \WP_Error( 'quick_adsense_settings_write_failed', __( 'The settings could not be written.', 'quick-adsense' ) );
	}

	/**
	 * Write any value unsanitized and byte-compare the result.
	 *
	 * @internal Only for the deprecated Snapshots::write_settings() wrapper,
	 *           which accepted non-arrays. New code uses update_keys() or replace() (C-10.8).
	 *
	 * @param mixed $value The exact value to store.
	 * @return bool True when the stored value equals $value afterwards.
	 */
	public static function write_raw( $value ) {
		$priority = has_filter( self::FILTER, self::CALLBACK );
		if ( false !== $priority ) {
			remove_filter( self::FILTER, self::CALLBACK, $priority );
		}
		try {
			update_option( self::OPTION, $value );
		} finally {
			if ( false !== $priority ) {
				add_filter( self::FILTER, self::CALLBACK, $priority );
			}
		}
		delete_transient( 'quick_adsense_adstxt_adsense_autocheck_content' );

		// update_option() returns false for an unchanged value, so compare instead.
		return serialize( get_option( self::OPTION ) ) === serialize( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Byte comparison of stored values.
	}

	/**
	 * Build the error for a rejected key.
	 *
	 * @param mixed $key Offending key.
	 * @return \WP_Error
	 */
	private static function invalid( $key ) {
		return new \WP_Error(
			'quick_adsense_settings_invalid',
			sprintf(
				/* translators: %s: settings key */
				__( 'The setting "%s" cannot be changed this way, so nothing was changed.', 'quick-adsense' ),
				is_scalar( $key ) ? (string) $key : gettype( $key )
			)
		);
	}
}
