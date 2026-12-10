<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="quick_adsense_block_bottom" class="quick_adsense_block" style="margin: 30px 0 0;">
	<div class="quick_adsense_block_labels" style="width: auto;">
		<span>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: link to the Widgets screen, with the text "Sidebar Widget". */
					__( 'Adsense Codes - %s', 'quick-adsense' ),
					'<a href="' . esc_url( admin_url( 'widgets.php' ) ) . '">' . esc_html__( 'Sidebar Widget', 'quick-adsense' ) . '</a>'
				),
				[ 'a' => [ 'href' => [] ] ]
			);
			?>
		</span>
	</div>
	<div class="clear"></div>
	<p id="quick_adsense_widget_codes_help"><?php esc_html_e( 'Paste up to 10 Ads codes on Sidebar Widget. Ads codes provided must not be identical, repeated codes may result the Ads not being display correctly. Ads will never displays more than once in a page.', 'quick-adsense' ); ?></p>
</div>

<div id="quick_adsense_widget_controls_wrapper">
	<div id="quick_adsense_widget_global_controls_wrapper" style="visibility: hidden;">
		<p class="quick_adsense_widget_adunits_styling_controls">
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'checkbox',
					'',
					'quick_adsense_settings_widget_enable_global_style',
					'quick_adsense_settings[widget_enable_global_style]',
					quick_adsense_get_value( $quick_adsense_template_args, 'widget_enable_global_style' ),
					null,
					'input',
					'margin: -3px 10px 0 0;'
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<span><label for="quick_adsense_settings_widget_enable_global_style"><?php esc_html_e( 'Use for all', 'quick-adsense' ); ?></label></span>
			<wbr /><label for="quick_adsense_settings_widget_global_alignment"><?php esc_html_e( 'Alignment', 'quick-adsense' ); ?></label>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_widget_global_alignment',
					'quick_adsense_settings[widget_global_alignment]',
					quick_adsense_get_value( $quick_adsense_template_args, 'widget_global_alignment' ),
					quick_adsense_get_value( $quick_adsense_template_args, 'alignment_options' ),
					'input',
					'margin: -6px 20px 0 10px; width: 73px;'
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<wbr /><label for="quick_adsense_settings_widget_global_margin"><?php esc_html_e( 'margin', 'quick-adsense' ); ?></label>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'number',
					'',
					'quick_adsense_settings_widget_global_margin',
					'quick_adsense_settings[widget_global_margin]',
					quick_adsense_get_value( $quick_adsense_template_args, 'widget_global_margin' ),
					null,
					'input',
					'margin: -1px 10px 0 10px; width: 62px;',
					'',
					[ 'describedby' => 'quick_adsense_widget_global_margin_unit' ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<span id="quick_adsense_widget_global_margin_unit">px</span>
		</p>
	</div>

	<div id="quick_adsense_widget_adunits_wrapper">
		<div id="quick_adsense_widget_adunits_initial_wrapper">
			<?php
			for ( $quick_adsense_i = 1; $quick_adsense_i <= 3; $quick_adsense_i++ ) {
				$quick_adsense_template_args['adunit_index'] = $quick_adsense_i;
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
				// Contains a textarea which need to allow output of scripts, iframes etc necessary to output ads and trackers.
				echo quick_adsense_load_file( 'templates/adunit-widget.php', $quick_adsense_template_args );
				// phpcs:enable
			}
			?>
		</div>
		<div id="quick_adsense_widget_adunits_all_wrapper" style="display: none;">
			<?php
			for ( $quick_adsense_i = 4; $quick_adsense_i <= 10; $quick_adsense_i++ ) {
				$quick_adsense_template_args['adunit_index'] = $quick_adsense_i;
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
				// Contains a textarea which need to allow output of scripts, iframes etc necessary to output ads and trackers.
				echo quick_adsense_load_file( 'templates/adunit-widget.php', $quick_adsense_template_args );
				// phpcs:enable
			}
			?>
		</div>
		<button type="button" id="quick_adsense_widget_adunits_showall_button" class="input button-secondary" aria-expanded="false" aria-controls="quick_adsense_widget_adunits_all_wrapper"><span class="dashicons dashicons-arrow-down" aria-hidden="true"></span> <b><?php esc_html_e( 'Show All', 'quick-adsense' ); ?></b></button>
	</div>
</div>
