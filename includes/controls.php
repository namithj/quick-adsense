<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Function to return the markup to display an HTML user input element.
 *
 * @param string $type The element type.
 * @param string $label The element label.
 * @param string $id The element id.
 * @param string $name The element name.
 * @param string $value The element value.
 * @param array  $data The element data.  Eg for options in a select.
 * @param string $class The element classes.
 * @param string $style The element styles.
 * @param string $placeholder The element placeholder.
 * @param array  $args Optional accessibility arguments: 'aria_label' (accessible name for a control without visible text) and 'describedby' (id of the element that describes it). Output is unchanged when empty.
 *
 * @return string the markup for the HTML element.
 */
function quickadsense_get_control( $type, $label, $id, $name, $value = '', $data = null, $class = 'input widefat', $style = '', $placeholder = '', $args = [] ) {
	$output = '';
	$extra  = '';
	if ( is_array( $args ) ) {
		if ( ! empty( $args['aria_label'] ) ) {
			$extra .= ' aria-label="' . esc_attr( $args['aria_label'] ) . '"';
		}
		if ( ! empty( $args['describedby'] ) ) {
			$extra .= ' aria-describedby="' . esc_attr( $args['describedby'] ) . '"';
		}
	}
	$label_html = wp_kses(
		$label,
		[
			'b' => [
				'id' => [],
			],
		]
	);
	switch ( $type ) {
		case 'hidden':
			$output .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" style="display: none;" />';
			break;
		case 'text':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
			}
			$output .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="multilanguage-input ' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $extra . ' />';
			break;
		case 'password':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
			}
			$output .= '<input type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="multilanguage-input ' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $extra . ' />';
			break;
		case 'number':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
			}
			$output .= '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="multilanguage-input ' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $extra . ' />';
			break;
		case 'checkbox':
			$output .= '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" class="input" ' . checked( $value, 1, false ) . ' style="' . esc_attr( $style ) . '"' . $extra . ' />';
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
			}
			break;
		case 'textarea':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label><br />';
			}
			$output .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="multilanguage-input ' . esc_attr( $class ) . '" style="height: 100px; ' . esc_attr( $style ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $extra . '>' . esc_textarea( $value ) . '</textarea>';
			break;
		case 'textarea-big':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label><br />';
			}
			$output .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="multilanguage-input ' . esc_attr( $class ) . '" style="height: 300px; ' . esc_attr( $style ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $extra . '>' . esc_textarea( $value ) . '</textarea>';
			break;
		case 'select':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label>';
			}
			$output .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '"' . $extra . ' >';
			if ( $data ) {
				foreach ( $data as $option ) {
					$metadata = '';
					if ( isset( $option['metadata'] ) && is_array( $option['metadata'] ) ) {
						foreach ( $option['metadata'] as $key => $metavalue ) {
							$metadata .= ' data-' . esc_attr( $key ) . '="' . esc_attr( $metavalue ) . '"';
						}
					}
					$output .= '<option' . $metadata . ' value="' . esc_attr( $option['value'] ) . '" ' . selected( $value, $option['value'], false ) . '>' . esc_html( $option['text'] ) . '</option>';
				}
			}
			$output .= '</select>';
			break;
		case 'upload':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label><br />';
			}
			$output .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="' . esc_attr( $class ) . '" style="width: 74%; ' . esc_attr( $style ) . '"' . $extra . ' />';
			$output .= '<input type="button" value="Upload Image" class="quick_adsense_uploader_button" id="upload_image_button" style="width: 25%;" />';
			break;
		case 'multiselect':
			if ( '' !== $label ) {
				$output .= '<label for="' . esc_attr( $id ) . '">' . $label_html . '</label><br />';
			}
			$output .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="' . esc_attr( $class ) . '" multiple="multiple" style="height: 120px; ' . esc_attr( $style ) . '"' . $extra . ' >';
			if ( $data ) {
				foreach ( $data as $option ) {
					if ( is_array( $value ) && in_array( $option['value'], $value, true ) ) {
						$output .= '<option value="' . esc_attr( $option['value'] ) . '" selected="selected">' . esc_html( $option['text'] ) . '</option>';
					} else {
						$output .= '<option value="' . esc_attr( $option['value'] ) . '">' . esc_html( $option['text'] ) . '</option>';
					}
				}
			}
			$output .= '</select>';
			break;
	}
	return $output;
}

/**
 * Check for null and empty and returns the value or the default
 *
 * @param array  $data The data.
 * @param string $field_name The name of field/key for data.
 * @param string $default The default value to send if the selected data value if empty or not set.
 */
function quick_adsense_get_value( $data, $field_name, $default = '' ) {
	if ( isset( $data ) && is_array( $data ) && isset( $data[ $field_name ] ) && ( '' !== $data[ $field_name ] ) ) {
		return $data[ $field_name ];
	}
	return $default;
}

/**
 * Output an administrator-authorized ad snippet without changing its bytes.
 *
 * Ad snippets are executable by design and are protected at the settings-save
 * capability boundary. Escaping or KSES filtering here would corrupt valid
 * provider HTML and JavaScript.
 *
 * @param mixed $code Stored ad code.
 */
function quick_adsense_echo_ad_code( $code ) {
	if ( is_string( $code ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Opaque administrator-authorized ad code; see function contract.
		echo $code;
	}
}

/**
 * Allowed HTML attributes and tags for the wp_kses function.
 */
function quick_adsense_get_allowed_html() {
	$common_html_attributes = [
		'id'             => [],
		'name'           => [],
		'class'          => [],
		'for'            => [],
		'href'           => [],
		'target'         => [],
		'rel'            => [],
		'title'          => [],
		'datetime'       => [],
		'style'          => [],
		'alt'            => [],
		'height'         => [],
		'src'            => [],
		'srcset'         => [],
		'width'          => [],
		'type'           => [],
		'value'          => [],
		'checked'        => [],
		'selected'       => [],
		'multiple'       => [],
		'data-index'     => [],
		'onclick'        => [],
		'async'          => [],
		'crossorigin'    => [],
		'action'         => [],
		'method'         => [],
		'content'        => [],
		'property'       => [],
		'data-ad-client' => [],
		'data-ad-slot'   => [],
	];
	$common_html_tags       = [
		'a'          => $common_html_attributes,
		'abbr'       => $common_html_attributes,
		'b'          => $common_html_attributes,
		'br'         => $common_html_attributes,
		'blockquote' => $common_html_attributes,
		'cite'       => $common_html_attributes,
		'code'       => $common_html_attributes,
		'del'        => $common_html_attributes,
		'dd'         => $common_html_attributes,
		'div'        => $common_html_attributes,
		'dl'         => $common_html_attributes,
		'dt'         => $common_html_attributes,
		'em'         => $common_html_attributes,
		'form'       => $common_html_attributes,
		'h1'         => $common_html_attributes,
		'h2'         => $common_html_attributes,
		'h3'         => $common_html_attributes,
		'h4'         => $common_html_attributes,
		'h5'         => $common_html_attributes,
		'h6'         => $common_html_attributes,
		'hr'         => $common_html_attributes,
		'i'          => $common_html_attributes,
		'img'        => $common_html_attributes,
		'ins'        => $common_html_attributes,
		'label'      => $common_html_attributes,
		'link'       => $common_html_attributes,
		'li'         => $common_html_attributes,
		'meta'       => $common_html_attributes,
		'ol'         => $common_html_attributes,
		'ul'         => $common_html_attributes,
		'p'          => $common_html_attributes,
		'q'          => $common_html_attributes,
		'span'       => $common_html_attributes,
		'strike'     => $common_html_attributes,
		'strong'     => $common_html_attributes,
		'script'     => $common_html_attributes,
		'noscript'   => $common_html_attributes,
		'style'      => $common_html_attributes,
		'input'      => $common_html_attributes,
		'textarea'   => $common_html_attributes,
		'title'      => $common_html_attributes,
		'select'     => $common_html_attributes,
		'option'     => $common_html_attributes,
	];
	return $common_html_tags;
}

/**
 * Allowed HTML for admin-only templates: the shared list plus buttons and
 * hidden icons. Never use it for front-end output (widget wrappers use the
 * shared list, which must not change; see the data contract).
 *
 * @return array Allowed tags and attributes.
 */
function quick_adsense_get_allowed_admin_html() {
	$allowed                        = quick_adsense_get_allowed_html();
	$allowed['button']              = $allowed['input'];
	$allowed['fieldset']            = $allowed['div'];
	$allowed['legend']              = $allowed['div'];
	$allowed['span']['aria-hidden'] = [];
	$accessibility                  = [
		'aria-label'       => [],
		'aria-labelledby'  => [],
		'aria-describedby' => [],
		'aria-expanded'    => [],
		'aria-controls'    => [],
		'role'             => [],
		'hidden'           => [],
	];
	foreach ( $allowed as $tag => $attributes ) {
		if ( ! empty( $attributes ) ) {
			$allowed[ $tag ] = array_merge( $attributes, $accessibility );
		}
	}
	return $allowed;
}

/**
 * Escape a translated string that may contain simple inline markup.
 *
 * @param string $html Translated string.
 * @return string String limited to basic inline tags.
 */
function quick_adsense_kses_inline( $html ) {
	return wp_kses(
		$html,
		[
			'a'    => [
				'href'   => [],
				'target' => [],
				'rel'    => [],
			],
			'b'    => [],
			'i'    => [],
			'br'   => [],
			'wbr'  => [],
			'code' => [],
		]
	);
}

/**
 * Build an inline "?" help disclosure: a toggle button and the panel it controls.
 *
 * Without JavaScript the panel stays visible (the script hides it on load) and the button is hidden.
 * Admin-only; output passes through quick_adsense_get_allowed_admin_html().
 *
 * @param string $slug       Unique id suffix for the panel.
 * @param string $title      Short help topic, used in the button's accessible name.
 * @param array  $paragraphs Translated paragraphs (simple inline markup allowed).
 * @param array  $items      Optional translated list items (simple inline markup allowed).
 * @return string Markup for the button and the panel.
 */
function quick_adsense_get_help( $slug, $title, $paragraphs, $items = [] ) {
	return quick_adsense_get_help_toggle( $slug, $title ) . quick_adsense_get_help_panel( $slug, $paragraphs, $items );
}

/**
 * The "?" button of a help disclosure, for placing inline next to a label (for example in a legend).
 *
 * @param string $slug  Unique id suffix of the panel it controls.
 * @param string $title Short help topic, used in the button's accessible name.
 * @return string Markup for the button.
 */
function quick_adsense_get_help_toggle( $slug, $title ) {
	return '<button type="button" class="qa-help-toggle" aria-expanded="false" aria-controls="' . esc_attr( 'qa-help-' . sanitize_html_class( $slug ) ) . '"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html(
		/* translators: %s: help topic, for example "Positions". */
		sprintf( __( 'Help: %s', 'quick-adsense' ), $title )
	) . '</span></button>';
}

/**
 * The panel of a help disclosure, shown and hidden by its "?" button.
 *
 * @param string $slug       Unique id suffix for the panel.
 * @param array  $paragraphs Translated paragraphs (simple inline markup allowed).
 * @param array  $items      Optional translated list items (simple inline markup allowed).
 * @return string Markup for the panel.
 */
function quick_adsense_get_help_panel( $slug, $paragraphs, $items = [] ) {
	$body = '';
	foreach ( $paragraphs as $paragraph ) {
		$body .= '<p>' . quick_adsense_kses_inline( $paragraph ) . '</p>';
	}
	if ( $items ) {
		$body .= '<ul>';
		foreach ( $items as $item ) {
			$body .= '<li>' . quick_adsense_kses_inline( $item ) . '</li>';
		}
		$body .= '</ul>';
	}
	return '<div id="' . esc_attr( 'qa-help-' . sanitize_html_class( $slug ) ) . '" class="qa-help">' . $body . '</div>';
}

/**
 * "?" help for the post markers (quicktags), shared by the settings blocks that show it.
 *
 * @return string Markup for the button and the panel.
 */
function quick_adsense_get_markers_help() {
	return quick_adsense_get_help(
		'markers',
		__( 'Quicktag markers', 'quick-adsense' ),
		[
			__( 'Markers are HTML comments that you type into a post to control ads for that post only. Add them in the Code editor, or in a Classic block or Custom HTML block of the block editor. Visitors do not see them.', 'quick-adsense' ),
		],
		[
			__( '<code>&lt;!--Ads1--&gt;</code> to <code>&lt;!--Ads10--&gt;</code>: show that ad at this spot.', 'quick-adsense' ),
			__( '<code>&lt;!--RndAds--&gt;</code>: show a random ad at this spot.', 'quick-adsense' ),
			__( '<code>&lt;!--NoAds--&gt;</code>: no ads in this post (widget ads are not affected).', 'quick-adsense' ),
			__( '<code>&lt;!--OffAds--&gt;</code>: no ads in this post, including the widget ads.', 'quick-adsense' ),
			__( '<code>&lt;!--OffDef--&gt;</code>: turn off the positions chosen in the settings, so that only your markers place ads.', 'quick-adsense' ),
			__( '<code>&lt;!--OffWidget--&gt;</code>: hide the widget ads on this post.', 'quick-adsense' ),
			__( '<code>&lt;!--OffBegin--&gt;</code>, <code>&lt;!--OffMiddle--&gt;</code>, <code>&lt;!--OffEnd--&gt;</code>: turn off the beginning, middle or end position.', 'quick-adsense' ),
			__( '<code>&lt;!--OffAfMore--&gt;</code>, <code>&lt;!--OffBfLastPara--&gt;</code>: turn off the position after the more tag, or before the last paragraph.', 'quick-adsense' ),
		]
	);
}
