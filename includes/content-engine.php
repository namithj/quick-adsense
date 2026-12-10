<?php
/**
 * The ad insertion engine behind the_content (legacy data contract C-3).
 *
 * Every function here is private to the plugin: names and signatures may change
 * in any release. quick_adsense_filter_the_content() in content.php is the entry
 * point. The order of reads and writes of the three global counters
 * ($quick_adsense_ads_displayed, $quick_adsense_ads_id, $quick_adsense_begin_end)
 * is frozen (C-3.3, C-3.4, C-3.4b).
 *
 * @package quick-adsense
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Work out how many ads the content may show on this page.
 *
 * The configured maximum minus one per active ad widget (unless OffWidget is present).
 *
 * @access private
 *
 * @param array|mixed $settings The settings.
 * @param string      $content  The content.
 *
 * @return int|float|null The number of ads allowed on the page.
 */
function quick_adsense_engine_ads_to_display( $settings, $content ) {
	$quick_adsense_ads_to_display = $settings['max_ads_per_page'] ?? null;
	if ( strpos( $content, '<!--OffWidget-->' ) === false ) {
		for ( $i = 1; $i <= 10; $i++ ) {
			$widget_id                     = sanitize_title( str_replace( [ '(', ')' ], '', sprintf( 'AdsWidget%d (Quick Adsense)', $i ) ) );
			$quick_adsense_ads_to_display -= ( is_active_widget( true, $widget_id ) ) ? 1 : 0;
		}
	}
	return $quick_adsense_ads_to_display;
}

/**
 * Fill the global list of available ad blocks (once per page) and append the 100 sentinel.
 *
 * @access private
 *
 * @param array|mixed $settings The settings.
 */
function quick_adsense_engine_collect_available_ads( $settings ) {
	global $quick_adsense_ads_id;

	if ( ! count( $quick_adsense_ads_id ) ) {
		for ( $i = 1; $i <= 10; $i++ ) {
			if ( isset( $settings[ 'onpost_ad_' . $i . '_content' ] ) && ! empty( $settings[ 'onpost_ad_' . $i . '_content' ] ) ) {
				/**
				 * Filters whether an ad slot may be shown on this request.
				 *
				 * @param bool        $show     Whether the device, visitor and geo rules allow the ad.
				 * @param int         $index    The ad slot, an int from 1 to 10.
				 * @param array|mixed $settings The settings.
				 */
				if ( apply_filters( 'quick_adsense_show_ad', quick_adsense_advanced_postads_isactive( $settings, $i ), $i, $settings ) ) {
					array_push( $quick_adsense_ads_id, (string) $i );
				}
			}
		}
	}
	array_push( $quick_adsense_ads_id, 100 );
}

/**
 * Insert the stand-in comments for every enabled position into the content.
 *
 * @access private
 *
 * @param string      $content  The content.
 * @param array|mixed $settings The settings.
 *
 * @return array {
 *     The content and the values the replacement passes need.
 *
 *     @type string      $content    The content with stand-ins.
 *     @type bool        $offdef     Whether OffDef is present.
 *     @type string|null $cusrnd     The CusRnd tag, null when OffDef is present.
 *     @type array       $ads_id_cus The ad ids assigned to positions, in position order.
 * }
 */
function quick_adsense_engine_insert_standins( $content, $settings ) {
	$content = str_replace( '<p></p>', '##QA-TP1##', $content );
	$content = str_replace( '<p>&nbsp;</p>', '##QA-TP2##', $content );
	$offdef  = ( strpos( $content, '<!--OffDef-->' ) !== false );

	$cusrnd                   = null; // Unset when OffDef is present; '<!---->' is what the undefined variable produced.
	$quick_adsense_ads_id_cus = [];
	if ( ! $offdef ) {
		$cusads = 'CusAds';
		$cusrnd = 'CusRnd';

		$quick_adsense_enable_position_after_more_tag = ( ( isset( $settings['enable_position_after_more_tag'] ) ) ? $settings['enable_position_after_more_tag'] : '' );
		$quick_adsense_ad_after_more_tag              = ( ( isset( $settings['ad_after_more_tag'] ) ) ? $settings['ad_after_more_tag'] : '' );

		$quick_adsense_enable_position_before_last_para = ( ( isset( $settings['enable_position_before_last_para'] ) ) ? $settings['enable_position_before_last_para'] : '' );
		$quick_adsense_ad_before_last_para              = ( ( isset( $settings['ad_before_last_para'] ) ) ? $settings['ad_before_last_para'] : '' );

		$quick_adsense_enable_position_beginning_of_post = ( ( isset( $settings['enable_position_beginning_of_post'] ) ) ? $settings['enable_position_beginning_of_post'] : '' );
		$quick_adsense_ad_beginning_of_post              = ( ( isset( $settings['ad_beginning_of_post'] ) ) ? $settings['ad_beginning_of_post'] : '' );

		$quick_adsense_enable_position_middle_of_post = ( ( isset( $settings['enable_position_middle_of_post'] ) ) ? $settings['enable_position_middle_of_post'] : '' );
		$quick_adsense_ad_middle_of_post              = ( ( isset( $settings['ad_middle_of_post'] ) ) ? $settings['ad_middle_of_post'] : '' );

		$quick_adsense_enable_position_end_of_post = ( ( isset( $settings['enable_position_end_of_post'] ) ) ? $settings['enable_position_end_of_post'] : '' );
		$quick_adsense_ad_end_of_post              = ( ( isset( $settings['ad_end_of_post'] ) ) ? $settings['ad_end_of_post'] : '' );

		for ( $i = 1; $i <= 3; $i++ ) {
			$quick_adsense_enable_position_after_para[ $i ]      = ( ( isset( $settings[ 'enable_position_after_para_option_' . $i ] ) ) ? $settings[ 'enable_position_after_para_option_' . $i ] : '' );
			$quick_adsense_ad_after_para[ $i ]                   = ( ( isset( $settings[ 'ad_after_para_option_' . $i ] ) ) ? $settings[ 'ad_after_para_option_' . $i ] : '' );
			$quick_adsense_position_after_para[ $i ]             = ( ( isset( $settings[ 'position_after_para_option_' . $i ] ) ) ? $settings[ 'position_after_para_option_' . $i ] : '' );
			$quick_adsense_enable_jump_position_after_para[ $i ] = ( ( isset( $settings[ 'enable_jump_position_after_para_option_' . $i ] ) ) ? $settings[ 'enable_jump_position_after_para_option_' . $i ] : '' );
		}

		for ( $i = 1; $i <= 1; $i++ ) {
			$quick_adsense_enable_position_after_image      = ( ( isset( $settings[ 'enable_position_after_image_option_' . $i ] ) ) ? $settings[ 'enable_position_after_image_option_' . $i ] : '' );
			$quick_adsense_ad_after_image                   = ( ( isset( $settings[ 'ad_after_image_option_' . $i ] ) ) ? $settings[ 'ad_after_image_option_' . $i ] : '' );
			$quick_adsense_position_after_image             = ( ( isset( $settings[ 'position_after_image_option_' . $i ] ) ) ? $settings[ 'position_after_image_option_' . $i ] : '' );
			$quick_adsense_enable_jump_position_after_image = ( ( isset( $settings[ 'enable_jump_position_after_image_option_' . $i ] ) ) ? $settings[ 'enable_jump_position_after_image_option_' . $i ] : '' );
		}

		if ( 0 === $quick_adsense_ad_beginning_of_post ) {
			$quick_adsense_ad_beginning_of_post_stand_in = $cusrnd;
		} else {
			$quick_adsense_ad_beginning_of_post_stand_in = $cusads . $quick_adsense_ad_beginning_of_post;
			array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_beginning_of_post );
		}
		if ( 0 === $quick_adsense_ad_after_more_tag ) {
			$quick_adsense_ad_after_more_tag_stand_in = $cusrnd;
		} else {
			$quick_adsense_ad_after_more_tag_stand_in = $cusads . $quick_adsense_ad_after_more_tag;
			array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_after_more_tag );
		}
		if ( 0 === $quick_adsense_ad_middle_of_post ) {
			$quick_adsense_ad_middle_of_post_stand_in = $cusrnd;
		} else {
			$quick_adsense_ad_middle_of_post_stand_in = $cusads . $quick_adsense_ad_middle_of_post;
			array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_middle_of_post );
		}
		if ( 0 === $quick_adsense_ad_before_last_para ) {
			$quick_adsense_ad_before_last_para_stand_in = $cusrnd;
		} else {
			$quick_adsense_ad_before_last_para_stand_in = $cusads . $quick_adsense_ad_before_last_para;
			array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_before_last_para );
		}
		if ( 0 === $quick_adsense_ad_end_of_post ) {
			$quick_adsense_ad_end_of_post_stand_in = $cusrnd;
		} else {
			$quick_adsense_ad_end_of_post_stand_in = $cusads . $quick_adsense_ad_end_of_post;
			array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_end_of_post );
		}
		for ( $i = 1; $i <= 3; $i++ ) {
			if ( 0 === $quick_adsense_ad_after_para[ $i ] ) {
				$quick_adsense_ad_after_para_stand_in[ $i ] = $cusrnd;
			} else {
				$quick_adsense_ad_after_para_stand_in[ $i ] = $cusads . $quick_adsense_ad_after_para[ $i ];
				array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_after_para[ $i ] );
			}
		}
		if ( 0 === $quick_adsense_ad_after_image ) {
			$quick_adsense_ad_after_image_stand_in = $cusrnd;
		} else {
			$quick_adsense_ad_after_image_stand_in = $cusads . $quick_adsense_ad_after_image;
			array_push( $quick_adsense_ads_id_cus, $quick_adsense_ad_after_image );
		}

		if ( $quick_adsense_enable_position_middle_of_post && ( strpos( $content, '<!--OffMiddle-->' ) === false ) ) {
			if ( substr_count( strtolower( $content ), '</p>' ) >= 2 ) {
				$quick_adsense_selected_tag     = '</p>';
				$content                        = str_replace( '</P>', $quick_adsense_selected_tag, $content );
				$quick_adsense_temp_array       = explode( $quick_adsense_selected_tag, $content );
				$j                              = 0;
				$k                              = strlen( $content ) / 2;
				$quick_adsense_temp_array_count = count( $quick_adsense_temp_array );
				for ( $i = 0; $i < $quick_adsense_temp_array_count; $i++ ) {
					$j += strlen( $quick_adsense_temp_array[ $i ] ) + 4;
					if ( $j > $k ) {
						if ( ( $k - ( $j - strlen( $quick_adsense_temp_array[ $i ] ) ) ) > ( $j - $k ) && $i + 1 < count( $quick_adsense_temp_array ) ) {
							$quick_adsense_temp_array[ $i + 1 ] = '<!--' . $quick_adsense_ad_middle_of_post_stand_in . '-->' . $quick_adsense_temp_array[ $i + 1 ];
						} else {
							$quick_adsense_temp_array[ $i ] = '<!--' . $quick_adsense_ad_middle_of_post_stand_in . '-->' . $quick_adsense_temp_array[ $i ];
						}
						break;
					}
					$quick_adsense_temp_array_count = count( $quick_adsense_temp_array );
				}
				$content = implode( $quick_adsense_selected_tag, $quick_adsense_temp_array );
			}
		}
		if ( $quick_adsense_enable_position_after_more_tag && ( strpos( $content, '<!--OffAfMore-->' ) === false ) ) {
			$content = str_replace( '<span id="more-' . get_the_ID() . '"></span>', '<!--' . $quick_adsense_ad_after_more_tag_stand_in . '-->', $content );
		}
		if ( $quick_adsense_enable_position_beginning_of_post && ( strpos( $content, '<!--OffBegin-->' ) === false ) ) {
			$content = '<!--' . $quick_adsense_ad_beginning_of_post_stand_in . '-->' . $content;
		}
		if ( $quick_adsense_enable_position_end_of_post && ( strpos( $content, '<!--OffEnd-->' ) === false ) ) {
			$content = $content . '<!--' . $quick_adsense_ad_end_of_post_stand_in . '-->';
		}
		if ( $quick_adsense_enable_position_before_last_para && ( strpos( $content, '<!--OffBfLastPara-->' ) === false ) ) {
			$quick_adsense_selected_tag = '<p>';
			$content                    = str_replace( '<P>', $quick_adsense_selected_tag, $content );
			$quick_adsense_temp_array   = explode( $quick_adsense_selected_tag, $content );
			if ( count( $quick_adsense_temp_array ) > 2 ) {
				$content = implode( $quick_adsense_selected_tag, array_slice( $quick_adsense_temp_array, 0, count( $quick_adsense_temp_array ) - 1 ) ) . '<!--' . $quick_adsense_ad_before_last_para_stand_in . '-->' . $quick_adsense_selected_tag . $quick_adsense_temp_array[ count( $quick_adsense_temp_array ) - 1 ];
			}
		}
		for ( $i = 1; $i <= 3; $i++ ) {
			if ( $quick_adsense_enable_position_after_para[ $i ] ) {
				$quick_adsense_selected_tag = '</p>';
				$content                    = str_replace( '</P>', $quick_adsense_selected_tag, $content );
				$quick_adsense_temp_array   = explode( $quick_adsense_selected_tag, $content );
				if ( (int) $quick_adsense_position_after_para[ $i ] < count( $quick_adsense_temp_array ) ) {
					$content = implode( $quick_adsense_selected_tag, array_slice( $quick_adsense_temp_array, 0, $quick_adsense_position_after_para[ $i ] ) ) . $quick_adsense_selected_tag . '<!--' . $quick_adsense_ad_after_para_stand_in[ $i ] . '-->' . implode( $quick_adsense_selected_tag, array_slice( $quick_adsense_temp_array, $quick_adsense_position_after_para[ $i ] ) );
				} elseif ( $quick_adsense_enable_jump_position_after_para[ $i ] ) {
					$content = implode( $quick_adsense_selected_tag, $quick_adsense_temp_array ) . '<!--' . $quick_adsense_ad_after_para_stand_in[ $i ] . '-->';
				}
			}
		}
		if ( $quick_adsense_enable_position_after_image ) {
			$quick_adsense_selected_tag = '<img';
			$j                          = '>';
			$k                          = '[/caption]';
			$l                          = '</a>';
			$content                    = str_replace( '<IMG', $quick_adsense_selected_tag, $content );
			$content                    = str_replace( '</A>', $l, $content );
			$quick_adsense_temp_array   = explode( $quick_adsense_selected_tag, $content );
			if ( (int) $quick_adsense_position_after_image < count( $quick_adsense_temp_array ) ) {
				$m = explode( $j, $quick_adsense_temp_array[ $quick_adsense_position_after_image ] );
				if ( count( $m ) > 1 ) {
					$n = explode( $k, $quick_adsense_temp_array[ $quick_adsense_position_after_image ] );
					$o = ( count( $n ) > 1 ) ? ( strpos( strtolower( $n[0] ), '[caption ' ) === false ) : false;
					$p = explode( $l, $quick_adsense_temp_array[ $quick_adsense_position_after_image ] );
					$q = ( count( $p ) > 1 ) ? ( strpos( strtolower( $p[0] ), '<a href' ) === false ) : false;
					if ( $quick_adsense_enable_jump_position_after_image && $o ) {
						$quick_adsense_temp_array[ $quick_adsense_position_after_image ] = implode( $k, array_slice( $n, 0, 1 ) ) . $k . "\r\n" . '<!--' . $quick_adsense_ad_after_image_stand_in . '-->' . "\r\n" . implode( $k, array_slice( $n, 1 ) );
					} elseif ( $q ) {
						$quick_adsense_temp_array[ $quick_adsense_position_after_image ] = implode( $l, array_slice( $p, 0, 1 ) ) . $l . "\r\n" . '<!--' . $quick_adsense_ad_after_image_stand_in . '-->' . "\r\n" . implode( $l, array_slice( $p, 1 ) );
					} else {
						$quick_adsense_temp_array[ $quick_adsense_position_after_image ] = implode( $j, array_slice( $m, 0, 1 ) ) . $j . "\r\n" . '<!--' . $quick_adsense_ad_after_image_stand_in . '-->' . "\r\n" . implode( $j, array_slice( $m, 1 ) );
					}
				}
				$content = implode( $quick_adsense_selected_tag, $quick_adsense_temp_array );
			}
		}
	}

	return [
		'content'    => $content,
		'offdef'     => $offdef,
		'cusrnd'     => $cusrnd,
		'ads_id_cus' => $quick_adsense_ads_id_cus,
	];
}

/**
 * Fire quick_adsense_ad_rendered for an ad placed in the content.
 *
 * Fired once where the replacement passes count an ad toward the maximum, with
 * the id the pass used: a string 1 to 10, or the int 100 sentinel for the empty
 * wrapper (C-3.4b). Nothing is fired for the -1 filler, which inserts no markup.
 *
 * @access private
 *
 * @param string|int $index The ad id.
 */
function quick_adsense_engine_ad_rendered( $index ) {
	if ( -1 === $index ) {
		return;
	}
	/**
	 * Fires after an ad has been placed in the content or in a widget.
	 *
	 * @param string|int $index   The ad id: a string 1 to 10, or the int 100 for the empty sentinel wrapper in content.
	 * @param string     $context 'content' or 'widget'.
	 */
	do_action( 'quick_adsense_ad_rendered', $index, 'content' );
}

/**
 * Replace the position stand-ins that name a specific ad.
 *
 * @access private
 *
 * @param string $content        The content.
 * @param array  $ads_id_cus     The ad ids assigned to positions.
 * @param bool   $showall        Whether all possible ads are shown on list pages.
 * @param bool   $ismany         Whether this is a list page.
 * @param mixed  $ads_to_display The number of ads allowed on the page.
 * @param bool   $done           Set to true when the content is final (already cleaned) and must be returned as is.
 *
 * @return string The content.
 */
function quick_adsense_engine_replace_custom_ads( $content, $ads_id_cus, $showall, $ismany, $ads_to_display, &$done ) {
	global $quick_adsense_ads_displayed;
	global $quick_adsense_ads_id;
	global $quick_adsense_begin_end;
	$cusads                       = 'CusAds';
	$quick_adsense_ads_id_cus     = $ads_id_cus;
	$quick_adsense_ads_to_display = $ads_to_display;
	$done                         = false;

	$quick_adsense_ads_id_cus_count = count( $quick_adsense_ads_id_cus );
	for ( $i = 1; $i <= $quick_adsense_ads_id_cus_count; $i++ ) {
		// Frozen quirk C-3.4: $i is an int, the global may hold what an earlier call stored.
		if ( $showall || ! $ismany || $i !== $quick_adsense_begin_end ) {
			if ( ( ( strpos( $content, '<!--' . $cusads . $quick_adsense_ads_id_cus[ $i - 1 ] . '-->' ) !== false ) || ( strpos( $content, '<!--' . $cusads . $quick_adsense_ads_id_cus[ $i - 1 ] . '-->' ) !== false ) ) && in_array( $quick_adsense_ads_id_cus[ $i - 1 ], $quick_adsense_ads_id, true ) ) {
				$content              = quick_adsense_content_replace_ads( $content, $cusads . $quick_adsense_ads_id_cus[ $i - 1 ], $quick_adsense_ads_id_cus[ $i - 1 ] );
				$content              = quick_adsense_content_replace_ads( $content, $cusads . $quick_adsense_ads_id_cus[ $i - 1 ], $quick_adsense_ads_id_cus[ $i - 1 ] );
				$quick_adsense_ads_id = quick_adsense_content_del_element( $quick_adsense_ads_id, array_search( $quick_adsense_ads_id_cus[ $i - 1 ], $quick_adsense_ads_id, true ) );
				++$quick_adsense_ads_displayed;
				quick_adsense_engine_ad_rendered( $quick_adsense_ads_id_cus[ $i - 1 ] );
				if ( $quick_adsense_ads_displayed >= $quick_adsense_ads_to_display || ! count( $quick_adsense_ads_id ) ) {
					$content = quick_adsense_content_clean_tags( $content );
					$done    = true;
					return $content;
				}
				$quick_adsense_begin_end = $i;
				if ( ! $showall && $ismany ) {
					break;
				}
			}
		}
		$quick_adsense_ads_id_cus_count = count( $quick_adsense_ads_id_cus );
	}

	return $content;
}

/**
 * Replace the Ads1..Ads10 stand-ins in order of the remaining ad list.
 *
 * @access private
 *
 * @param string $content        The content.
 * @param mixed  $ads_to_display The number of ads allowed on the page.
 * @param bool   $done           Set to true when the content is final (already cleaned) and must be returned as is.
 *
 * @return string The content.
 */
function quick_adsense_engine_replace_sequential_ads( $content, $ads_to_display, &$done ) {
	global $quick_adsense_ads_displayed;
	global $quick_adsense_ads_id;
	$quick_adsense_ads_to_display = $ads_to_display;
	$done                         = false;

	$j                          = 0;
	$quick_adsense_ads_id_count = count( $quick_adsense_ads_id );
	for ( $i = 1; $i <= $quick_adsense_ads_id_count; $i++ ) {
		if ( strpos( $content, '<!--Ads' . $quick_adsense_ads_id[ $j ] . '-->' ) !== false ) {
			$index                = $quick_adsense_ads_id[ $j ];
			$content              = quick_adsense_content_replace_ads( $content, 'Ads' . $quick_adsense_ads_id[ $j ], $quick_adsense_ads_id[ $j ] );
			$quick_adsense_ads_id = quick_adsense_content_del_element( $quick_adsense_ads_id, $j );
			++$quick_adsense_ads_displayed;
			quick_adsense_engine_ad_rendered( $index );
			if ( ( $quick_adsense_ads_displayed >= $quick_adsense_ads_to_display ) || ! count( $quick_adsense_ads_id ) ) {
				$content = quick_adsense_content_clean_tags( $content );
				$done    = true;
				return $content;
			}
		} else {
			++$j;
		}
		$quick_adsense_ads_id_count = count( $quick_adsense_ads_id );
	}

	return $content;
}

/**
 * Replace the CusRnd stand-ins with random ads from the remaining ad list.
 *
 * Run twice by the caller: the second run first drops the 100 sentinel (C-3.4b).
 *
 * @access private
 *
 * @param string $content        The content.
 * @param string $cusrnd         The CusRnd tag.
 * @param mixed  $ads_to_display The number of ads allowed on the page.
 * @param bool   $drop_sentinel  Whether to remove the 100 sentinel from the ad list first.
 * @param bool   $done           Set to true when the content is final (already cleaned) and must be returned as is.
 *
 * @return string The content.
 */
function quick_adsense_engine_replace_random_slots( $content, $cusrnd, $ads_to_display, $drop_sentinel, &$done ) {
	global $quick_adsense_ads_displayed;
	global $quick_adsense_ads_id;
	$quick_adsense_ads_to_display = $ads_to_display;
	$done                         = false;

	if ( $drop_sentinel ) {
		$quick_adsense_ads_id = $quick_adsense_ads_id;
		// Frozen quirk C-3.4b: '100' is a string, the sentinel was pushed as an int, so this never matches.
		$key = array_search( '100', $quick_adsense_ads_id, true );
		if ( false !== $key ) {
			unset( $quick_adsense_ads_id[ $key ] );
		}
	}
	$j = substr_count( $content, '<!--' . $cusrnd . '-->' );
	for ( $i = count( $quick_adsense_ads_id ); $i <= $j - 1; $i++ ) {
		array_push( $quick_adsense_ads_id, -1 );
	}
	shuffle( $quick_adsense_ads_id );
	for ( $i = 1; $i <= $j; $i++ ) {
		$index                = $quick_adsense_ads_id[0];
		$content              = quick_adsense_content_replace_ads( $content, $cusrnd, $quick_adsense_ads_id[0] );
		$quick_adsense_ads_id = quick_adsense_content_del_element( $quick_adsense_ads_id, 0 );
		++$quick_adsense_ads_displayed;
		quick_adsense_engine_ad_rendered( $index );
		if ( ( $quick_adsense_ads_displayed >= $quick_adsense_ads_to_display ) || ! count( $quick_adsense_ads_id ) ) {
			$content = quick_adsense_content_clean_tags( $content );
			$done    = true;
			return $content;
		}
	}

	return $content;
}

/**
 * Replace the RndAds stand-ins with random ads.
 *
 * @access private
 *
 * @param string $content        The content.
 * @param mixed  $ads_to_display The number of ads allowed on the page.
 * @param bool   $done           Set to true when the content is final (already cleaned) and must be returned as is.
 *
 * @return string The content.
 */
function quick_adsense_engine_replace_random_ads( $content, $ads_to_display, &$done ) {
	global $quick_adsense_ads_displayed;
	global $quick_adsense_ads_id;
	$quick_adsense_ads_to_display = $ads_to_display;
	$done                         = false;

	$quick_adsense_ads_id_tmp = [];
	shuffle( $quick_adsense_ads_id );
	for ( $i = 1; $i <= ( $quick_adsense_ads_to_display - $quick_adsense_ads_displayed ); $i++ ) {
		if ( $i <= count( $quick_adsense_ads_id ) ) {
			array_push( $quick_adsense_ads_id_tmp, $quick_adsense_ads_id[ $i - 1 ] );
		}
	}
	$j = substr_count( $content, '<!--RndAds-->' );
	for ( $i = count( $quick_adsense_ads_id_tmp ); $i <= $j - 1; $i++ ) {
		array_push( $quick_adsense_ads_id_tmp, -1 );
	}
	shuffle( $quick_adsense_ads_id_tmp );
	for ( $i = 1; $i <= $j; $i++ ) {
		$tmp                      = $quick_adsense_ads_id_tmp[0];
		$content                  = quick_adsense_content_replace_ads( $content, 'RndAds', $quick_adsense_ads_id_tmp[0] );
		$quick_adsense_ads_id_tmp = quick_adsense_content_del_element( $quick_adsense_ads_id_tmp, 0 );
		if ( -1 !== $tmp ) {
			++$quick_adsense_ads_displayed;
			quick_adsense_engine_ad_rendered( $tmp );
		}
		if ( $quick_adsense_ads_displayed >= $quick_adsense_ads_to_display || ! count( $quick_adsense_ads_id_tmp ) ) {
			$content = quick_adsense_content_clean_tags( $content );
			$done    = true;
			return $content;
		}
	}

	return $content;
}
