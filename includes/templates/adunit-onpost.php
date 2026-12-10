<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$quick_adsense_adunit_index = quick_adsense_get_value( $quick_adsense_template_args, 'adunit_index' );
?>
<div id="quick_adsense_onpost_adunits_control_<?php echo esc_attr( $quick_adsense_adunit_index ); ?>" class="quick_adsense_onpost_adunits_control_wrapper">
	<label class="quick_adsense_onpost_adunits_label" for="quick_adsense_settings_onpost_ad_<?php echo esc_attr( $quick_adsense_adunit_index ); ?>_content">Ads<?php echo esc_attr( $quick_adsense_adunit_index ); ?></label>
	<div class="quick_adsense_onpost_adunits_control">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		// This textarea needs to allow output of scripts, iframes etc necessary to output ads and trackers.
		echo quickadsense_get_control(
			'textarea',
			'',
			'quick_adsense_settings_onpost_ad_' . $quick_adsense_adunit_index . '_content',
			'quick_adsense_settings[onpost_ad_' . $quick_adsense_adunit_index . '_content]',
			quick_adsense_get_value( $quick_adsense_template_args, 'onpost_ad_' . $quick_adsense_adunit_index . '_content' ),
			null,
			'input',
			'display: block; margin: 0 0 10px 0',
			__( 'Enter Code', 'quick-adsense' ),
			[ 'describedby' => 'quick_adsense_onpost_codes_help' ]
		);
		// phpcs:enable
		?>
		<p class="quick_adsense_onpost_adunits_styling_controls">
			<label for="quick_adsense_settings_onpost_ad_<?php echo esc_attr( $quick_adsense_adunit_index ); ?>_alignment"><?php esc_html_e( 'Alignment', 'quick-adsense' ); ?></label>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_onpost_ad_' . $quick_adsense_adunit_index . '_alignment',
					'quick_adsense_settings[onpost_ad_' . $quick_adsense_adunit_index . '_alignment]',
					quick_adsense_get_value( $quick_adsense_template_args, 'onpost_ad_' . $quick_adsense_adunit_index . '_alignment' ),
					quick_adsense_get_value( $quick_adsense_template_args, 'alignment_options' ),
					'input',
					'margin: -2px 20px 0 10px;'
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<wbr /><label for="quick_adsense_settings_onpost_ad_<?php echo esc_attr( $quick_adsense_adunit_index ); ?>_margin"><?php esc_html_e( 'margin', 'quick-adsense' ); ?></label>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'number',
					'',
					'quick_adsense_settings_onpost_ad_' . $quick_adsense_adunit_index . '_margin',
					'quick_adsense_settings[onpost_ad_' . $quick_adsense_adunit_index . '_margin]',
					quick_adsense_get_value( $quick_adsense_template_args, 'onpost_ad_' . $quick_adsense_adunit_index . '_margin' ),
					null,
					'input',
					'margin: -2px 10px 0 10px; width: 52px;',
					'',
					[ 'describedby' => 'quick_adsense_onpost_ad_' . $quick_adsense_adunit_index . '_margin_unit' ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<span id="quick_adsense_onpost_ad_<?php echo esc_attr( $quick_adsense_adunit_index ); ?>_margin_unit">px</span>
		</p>
		<?php
		// Admin-only block: its stats buttons need <button>, which the shared (front-end) list does not allow.
		echo wp_kses( quick_adsense_load_file( 'templates/block-adunit-advanced.php', $quick_adsense_template_args ), quick_adsense_get_allowed_admin_html() );
		?>
	</div>
	<div class="clear"></div>
</div>
