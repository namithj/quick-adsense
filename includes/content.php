<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$quick_adsense_ads_displayed = 0;
$quick_adsense_ads_id        = [];
$quick_adsense_begin_end     = 0;

/**
 * Hook into the header to embed the Header tracking or ad code.
 */
function quick_adsense_output_header_code() {
	$settings = \QuickAdsense\Settings::get();
	$code     = ( isset( $settings['header_embed_code'] ) && ( '' !== $settings['header_embed_code'] ) ) ? $settings['header_embed_code'] : '';
	/**
	 * Filters the header code before it is output.
	 *
	 * @param string $code The configured header code, or an empty string.
	 */
	$code = apply_filters( 'quick_adsense_header_code', $code );
	if ( is_string( $code ) && '' !== $code ) {
		quick_adsense_echo_ad_code( $code );
	}
}
add_action( 'wp_head', 'quick_adsense_output_header_code' );

/**
 * Hook into the footer to embed the Footer tracking or ad code.
 */
function quick_adsense_output_footer_code() {
	$settings = \QuickAdsense\Settings::get();
	$code     = ( isset( $settings['footer_embed_code'] ) && ( '' !== $settings['footer_embed_code'] ) ) ? $settings['footer_embed_code'] : '';
	/**
	 * Filters the footer code before it is output.
	 *
	 * @param string $code The configured footer code, or an empty string.
	 */
	$code = apply_filters( 'quick_adsense_footer_code', $code );
	if ( is_string( $code ) && '' !== $code ) {
		quick_adsense_echo_ad_code( $code );
	}
}
add_action( 'wp_footer', 'quick_adsense_output_footer_code' );

/**
 * Filter the post content to embed ads.
 *
 * Orchestrates the phases of the engine in content-engine.php: the max-ads gate,
 * the available-ads list, the position stand-ins and the replacement passes.
 *
 * @param string $content The post content.
 *
 * @return string The content with the ads embedded.
 */
function quick_adsense_filter_the_content( $content ) {
	global $quick_adsense_ads_displayed;
	global $quick_adsense_ads_id;
	global $quick_adsense_begin_end;
	$settings = \QuickAdsense\Settings::get();

	/**
	 * Filters whether ads are shown in this content.
	 *
	 * @param bool        $show     Whether the page type, quicktags and visitor rules allow ads.
	 * @param array|mixed $settings The settings.
	 * @param string      $content  The content.
	 */
	if ( ! apply_filters( 'quick_adsense_show_post_ads', quick_adsense_postads_isactive( $settings, $content ), $settings, $content ) ) {
		$content = quick_adsense_content_clean_tags( $content );
		return $content;
	}
	/* Begin Enforce Max Ads Per Page Rule */
	$quick_adsense_ads_to_display = quick_adsense_engine_ads_to_display( $settings, $content );
	if ( $quick_adsense_ads_displayed >= $quick_adsense_ads_to_display ) {
		$content = quick_adsense_content_clean_tags( $content );
		return $content;
	}
	/* End Enforce Max Ads Per Page Rule */

	/* Begin Check for Available Ad Blocks */
	quick_adsense_engine_collect_available_ads( $settings );

	if ( ! count( $quick_adsense_ads_id ) ) {
		$content = quick_adsense_content_clean_tags( $content );
		return $content;
	}
	/* End Check for Available Ad Blocks */

	/* Begin Insert StandIns for all Ad Blocks */
	$standins                 = quick_adsense_engine_insert_standins( $content, $settings );
	$content                  = $standins['content'];
	$offdef                   = $standins['offdef'];
	$cusrnd                   = $standins['cusrnd'];
	$quick_adsense_ads_id_cus = $standins['ads_id_cus'];
	/* End Insert StandIns for all Ad Blocks */

	/* Begin Replace StandIns for all Ad Blocks */
	$content = '<!--EmptyClear-->' . $content . "\n" . '<div style="font-size: 0px; height: 0px; line-height: 0px; margin: 0; padding: 0; clear: both;"></div>';
	$content = quick_adsense_content_clean_tags( $content, true );
	$ismany  = ( ! is_single() && ! is_page() );
	$showall = ( ( isset( $settings['enable_all_possible_ads'] ) ) ? $settings['enable_all_possible_ads'] : '' );
	$done    = false;

	if ( ! $offdef ) {
		$content = quick_adsense_engine_replace_custom_ads( $content, $quick_adsense_ads_id_cus, $showall, $ismany, $quick_adsense_ads_to_display, $done );
		if ( $done ) {
			return $content;
		}
	}

	if ( $showall || ! $ismany ) {
		$content = quick_adsense_engine_replace_sequential_ads( $content, $quick_adsense_ads_to_display, $done );
		if ( $done ) {
			return $content;
		}
	}

	if ( ( strpos( $content, '<!--' . $cusrnd . '-->' ) !== false ) && ( $showall || ! $ismany ) ) {
		$content = quick_adsense_engine_replace_random_slots( $content, $cusrnd, $quick_adsense_ads_to_display, false, $done );
		if ( $done ) {
			return $content;
		}
	}
	if ( ( strpos( $content, '<!--' . $cusrnd . '-->' ) !== false ) && ( $showall || ! $ismany ) ) {
		$content = quick_adsense_engine_replace_random_slots( $content, $cusrnd, $quick_adsense_ads_to_display, true, $done );
		if ( $done ) {
			return $content;
		}
	}

	if ( strpos( $content, '<!--RndAds-->' ) !== false && ( $showall || ! $ismany ) ) {
		$content = quick_adsense_engine_replace_random_ads( $content, $quick_adsense_ads_to_display, $done );
		if ( $done ) {
			return $content;
		}
	}
	/* End Replace StandIns for all Ad Blocks */

	$content = quick_adsense_content_clean_tags( $content );
	return $content;
}
add_filter( 'the_content', 'quick_adsense_filter_the_content' );

/**
 * This function checks whether the ads are active on a post.
 *
 * @param array  $settings The user settings.
 * @param string $content The content.
 *
 * @return boolean true on success, false on faliure.
 */
function quick_adsense_postads_isactive( $settings, $content ) {
	if ( is_feed() ) {
		return false;
	} elseif ( strpos( $content, '<!--NoAds-->' ) !== false ) {
		return false;
	} elseif ( strpos( $content, '<!--OffAds-->' ) !== false ) {
		return false;
	} elseif ( is_single() && ! ( isset( $settings['enable_on_posts'] ) ) ) {
		return false;
	} elseif ( is_page() && ! ( isset( $settings['enable_on_pages'] ) ) ) {
		return false;
	} elseif ( is_home() && ! ( isset( $settings['enable_on_homepage'] ) ) ) {
		return false;
	} elseif ( is_category() && ! ( isset( $settings['enable_on_categories'] ) ) ) {
		return false;
	} elseif ( is_archive() && ! ( isset( $settings['enable_on_archives'] ) ) ) {
		return false;
	} elseif ( is_tag() && ! ( isset( $settings['enable_on_tags'] ) ) ) {
		return false;
	} elseif ( is_user_logged_in() && ( isset( $settings['disable_for_loggedin_users'] ) ) ) {
		return false;
	} else {
		return true;
	}
}

/**
 * This function removes the quicktags from the content.
 *
 * @param string  $content The content.
 * @param boolean $trimonly Just trim (remove p tags around the quicktag) or completly remove the quicktag.
 *
 * @return string The processed content.
 */
function quick_adsense_content_clean_tags( $content, $trimonly = false ) {
	global $quick_adsense_ads_displayed;
	global $quick_adsense_ads_id;
	global $quick_adsense_begin_end;
	$quicktags = [
		'EmptyClear',
		'RndAds',
		'NoAds',
		'OffDef',
		'OffAds',
		'OffWidget',
		'OffBegin',
		'OffMiddle',
		'OffEnd',
		'OffBfMore',
		'OffAfLastPara',
		'CusRnd',
	];
	for ( $i = 1; $i <= 10; $i++ ) {
		array_push( $quicktags, 'CusAds' . $i );
		array_push( $quicktags, 'Ads' . $i );
	}
	foreach ( $quicktags as $quicktag ) {
		if ( ( strpos( $content, '<!--' . $quicktag . '-->' ) !== false ) || ( 'EmptyClear' === $quicktag ) ) {
			if ( $trimonly ) {
				$content = str_replace( '<p><!--' . $quicktag . '--></p>', '<!--' . $quicktag . '-->', $content );
			} else {
				$content = str_replace( [ '<p><!--' . $quicktag . '--></p>', '<!--' . $quicktag . '-->' ], '', $content );
				$content = str_replace( '##QA-TP1##', '<p></p>', $content );
				$content = str_replace( '##QA-TP2##', '<p>&nbsp;</p>', $content );
			}
		}
	}
	if ( ! $trimonly && ( is_single() || is_page() ) ) {
		$quick_adsense_ads_displayed = 0;
		$quick_adsense_ads_id        = [];
		$quick_adsense_begin_end     = 0;
	}
	return $content;
}

/**
 * This function replaces the quicktag with the actual ad.
 *
 * @param string  $content The content.
 * @param string  $quicktag The quicktag.
 * @param integer $ad_index The array index.
 *
 * @return string The processed content.
 */
function quick_adsense_content_replace_ads( $content, $quicktag, $ad_index ) {
	if ( strpos( $content, '<!--' . $quicktag . '-->' ) === false ) {
		return $content;
	}
	$settings         = \QuickAdsense\Settings::get();
	$onpost_ad_styles = [
		'',
		'float: left; margin: %1$dpx %1$dpx %1$dpx 0;',
		'float: none; margin:%1$dpx 0 %1$dpx 0; text-align:center;',
		'float: right; margin:%1$dpx 0 %1$dpx %1$dpx;',
		'float: none; margin:0px;',
	];

	if ( ( -1 !== $ad_index ) ) {
		$onpost_ad_alignment = ( ( isset( $settings[ 'onpost_ad_' . $ad_index . '_alignment' ] ) ) ? $settings[ 'onpost_ad_' . $ad_index . '_alignment' ] : '' );
		$onpost_ad_margin    = ( ( isset( $settings[ 'onpost_ad_' . $ad_index . '_margin' ] ) ) ? $settings[ 'onpost_ad_' . $ad_index . '_margin' ] : '' );
		$onpost_ad_style     = sprintf( $onpost_ad_styles[ (int) $onpost_ad_alignment ] ?? '', $onpost_ad_margin );
		$onpost_ad_code      = ( ( isset( $settings[ 'onpost_ad_' . $ad_index . '_content' ] ) ) ? $settings[ 'onpost_ad_' . $ad_index . '_content' ] : '' );
		$onpost_ad_html      = '<div class="' . md5( get_bloginfo( 'url' ) ) . '" data-index="' . $ad_index . '" style="' . $onpost_ad_style . '">' . "\n" . $onpost_ad_code . "\n" . '</div>' . "\n";
		/**
		 * Filters the markup of one ad (the wrapper div and the ad code) before it is put into the content.
		 *
		 * The index is a string 1 to 10, or the int 100 for the empty sentinel wrapper.
		 *
		 * @param string     $html  The wrapper and ad code.
		 * @param string|int $index The ad id.
		 * @param string     $code  The configured ad code, without the wrapper.
		 * @param string     $style The inline style of the wrapper.
		 */
		$onpost_ad_code = apply_filters( 'quick_adsense_ad_html', $onpost_ad_html, $ad_index, $onpost_ad_code, $onpost_ad_style );
	} else {
		$onpost_ad_code = '';
	}
	$content = explode( '<!--' . $quicktag . '-->', $content, 2 );
	return $content[0] . $onpost_ad_code . $content[1];
}

/**
 * Delete the selected item from the array by index.
 *
 * @param array   $quick_adsense_temp_array The input array.
 * @param integer $index The array index.
 *
 * @return array The processed array.
 */
function quick_adsense_content_del_element( $quick_adsense_temp_array, $index ) {
	$copy = [];
	if ( function_exists( 'quick_adsense_postads_update_impressions' ) ) {
		quick_adsense_postads_update_impressions( $quick_adsense_temp_array[ $index ] );
	}
	$quick_adsense_temp_array_count = count( $quick_adsense_temp_array );
	for ( $i = 0; $i < $quick_adsense_temp_array_count; $i++ ) {
		if ( $index !== $i ) {
			array_push( $copy, $quick_adsense_temp_array[ $i ] );
			$quick_adsense_temp_array_count = count( $quick_adsense_temp_array );
		}
	}
	return $copy;
}

/**
 * This function checks if the selected ad is active basedon the user settings.
 *
 * @param array   $settings The user settings.
 * @param integer $index The ad index.
 *
 * @return boolean true on success, false on faliure.
 */
function quick_adsense_advanced_postads_isactive( $settings, $index ) {
	$mobile_detect = new Mobile_Detect();
	// Begin Device Type.
	if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_device_mobile' ] ) && $mobile_detect->isMobile() ) {
		return false;
	}
	if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_device_tablet' ] ) && $mobile_detect->isTablet() ) {
		return false;
	}
	if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_device_desktop' ] ) && ! $mobile_detect->isMobile() && ! $mobile_detect->isTablet() ) {
		return false;
	}
	// End Device Type.
	// Begin Visitor Source.
	$referer = quick_adsense_get_value( $_SERVER, 'HTTP_REFERER' );
	if ( '' === $referer ) {
		if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_direct' ] ) ) {
			return false;
		}
	} elseif ( preg_match( '/www\.google.*|search\.msn.*|search\.yahoo.*|www\.bing.*|msxml\.excite\.com|search.lycos\.com|www\.alltheweb\.com|search\.aol\.com|ask\.com|www\.hotbot\.com|www\.metacrawler\.com|search\.netscape\.com|go\.google\.com|dpxml\.webcrawler\.com|search\.earthlink\.net|www\.ask\.co\.uk/i', $referer ) ) {
		if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_searchengine' ] ) ) {
			return false;
		}
	} elseif ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_indirect' ] ) ) {
			return false;
	}
	// End Visitor Source.
	// Begin Visitor Type.
	if ( is_user_logged_in() ) {
		if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_loggedin' ] ) ) {
			return false;
		}
	} elseif ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_guest' ] ) ) {
			return false;
	}
	if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_bot' ] ) && $mobile_detect->is( 'Bot' ) ) {
		return false;
	}
	if (
		isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_knownbrowser' ] ) ||
		isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_unknownbrowser' ] )
	) {
		if (
			$mobile_detect->match( '/msie|firefox|safari|chrome|edge|opera|netscape|maxthon|konqueror|mobile/i' )
		) {
			if ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_knownbrowser' ] ) ) {
				return false;
			}
		} elseif ( isset( $settings[ 'onpost_ad_' . $index . '_hide_visitor_unknownbrowser' ] ) ) {
				return false;
		}
	}
	// End Visitor Type.
	// Begin Geotargeting.
	if ( isset( $settings[ 'onpost_ad_' . $index . '_limit_visitor_country' ] ) && ( is_array( $settings[ 'onpost_ad_' . $index . '_limit_visitor_country' ] ) ) && ( count( $settings[ 'onpost_ad_' . $index . '_limit_visitor_country' ] ) > 0 ) ) {
		$user_ip = quick_adsense_get_value( $_SERVER, 'REMOTE_ADDR' );
		if ( '' !== $user_ip ) {
			$geo_ip       = new \iriven\GeoIPCountry();
			$country_code = $geo_ip->resolve( $user_ip );
			if ( ! in_array( $country_code, $settings[ 'onpost_ad_' . $index . '_limit_visitor_country' ], true ) ) {
				return false;
			}
		}
	}
	// End Geotargeting.
	return true;
}

/**
 * This function increments the ad impressions for the ad at the selected index.
 *
 * @param integer $index The array index.
 */
function quick_adsense_postads_update_impressions( $index ) {
	$settings = \QuickAdsense\Settings::get_raw();
	if ( isset( $settings ) && isset( $settings[ 'onpost_ad_' . $index . '_enable_stats' ] ) ) {
		$stats = get_option( 'quick_adsense_onpost_ad_' . $index . '_stats' );
		if ( isset( $stats ) && is_array( $stats ) ) {
			if ( isset( $stats[ gmdate( 'dmY' ) ] ) ) {
				$stats[ gmdate( 'dmY' ) ]['i'] += 1;
			} else {
				$stats[ gmdate( 'dmY' ) ] = [
					'i' => 1,
					'c' => 0,
				];
				$stats_count              = count( $stats );
				while ( $stats_count > 30 ) {
					array_shift( $stats );
					$stats_count = count( $stats );
				}
			}
		} else {
			$stats = [
				gmdate( 'dmY' ) => [
					'i' => 1,
					'c' => 0,
				],
			];
		}
		update_option( 'quick_adsense_onpost_ad_' . $index . '_stats', $stats );
	}
}

/**
 * Add inline script to frontend to record ad stats.
 */
function quick_adsense_enqueue_frontend_stats() {
	wp_enqueue_script( 'jquery' );
	wp_add_inline_script(
		'jquery',
		quick_adsense_load_file(
			'templates/js/script-frontend-stats.php',
			[
				'target'   => md5( get_bloginfo( 'url' ) ),
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'quick-adsense-stats' ),
			]
		)
	);
}
add_action( 'wp_enqueue_scripts', 'quick_adsense_enqueue_frontend_stats' );


add_action( 'wp_ajax_quick_adsense_onpost_ad_click', 'quick_adsense_onpost_ad_click' );
add_action( 'wp_ajax_nopriv_quick_adsense_onpost_ad_click', 'quick_adsense_onpost_ad_click' );

/**
 * Validate an ad slot before using it in a settings or statistics option key.
 *
 * @param mixed $value Candidate ad index.
 * @return int|false An index from 1 through 10, or false.
 */
function quick_adsense_validate_ad_index( $value ) {
	if ( ! is_scalar( $value ) ) {
		return false;
	}

	return filter_var(
		$value,
		FILTER_VALIDATE_INT,
		[
			'options' => [
				'min_range' => 1,
				'max_range' => 10,
			],
		]
	);
}

/**
 * Ajax handler for "quick_adsense_onpost_ad_click" action which updates the ad click stats.
 */
function quick_adsense_onpost_ad_click() {
	if ( isset( $_POST['quick_adsense_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['quick_adsense_nonce'] ), 'quick-adsense-stats' ) ) {
		if ( isset( $_POST['quick_adsense_onpost_ad_index'] ) ) {
			$index    = quick_adsense_validate_ad_index( sanitize_text_field( wp_unslash( $_POST['quick_adsense_onpost_ad_index'] ) ) );
			$settings = \QuickAdsense\Settings::get_raw();
			if ( false !== $index && isset( $settings ) && isset( $settings[ 'onpost_ad_' . $index . '_enable_stats' ] ) ) {
				$stats = get_option( 'quick_adsense_onpost_ad_' . $index . '_stats' );
				if ( isset( $stats ) && is_array( $stats ) ) {
					if ( isset( $stats[ gmdate( 'dmY' ) ] ) ) {
						$stats[ gmdate( 'dmY' ) ]['c'] += 1;
					} else {
						$stats[ gmdate( 'dmY' ) ] = [
							'i' => 0,
							'c' => 1,
						];
						$stats_count              = count( $stats );
						while ( $stats_count > 30 ) {
							array_shift( $stats );
							$stats_count = count( $stats );
						}
					}
				} else {
					$stats = [
						gmdate( 'dmY' ) => [
							'i' => 0,
							'c' => 1,
						],
					];
				}
				update_option( 'quick_adsense_onpost_ad_' . $index . '_stats', $stats );
				wp_send_json_success();
			}
		}
	}
	wp_send_json_error();
}
