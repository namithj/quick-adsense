<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="quick_adsense_block">
	<div class="quick_adsense_block_labels"><?php esc_html_e( 'Adsense', 'quick-adsense' ); ?></div>
	<div class="quick_adsense_block_controls">
		<?php esc_html_e( 'Place up to', 'quick-adsense' ); ?>
		<?php
		$quick_adsense_max_ads_count = [];
		for ( $quick_adsense_i = 0; $quick_adsense_i <= 10; $quick_adsense_i++ ) {
			$quick_adsense_max_ads_count[] = [
				'text'  => $quick_adsense_i,
				'value' => $quick_adsense_i,
			];
		}
		echo wp_kses(
			quickadsense_get_control(
				'select',
				'',
				'quick_adsense_settings_max_ads_per_page',
				'quick_adsense_settings[max_ads_per_page]',
				quick_adsense_get_value( $quick_adsense_template_args, 'max_ads_per_page' ),
				$quick_adsense_max_ads_count,
				'input',
				'margin: -2px 10px 0 40px;',
				'',
				[ 'aria_label' => __( 'Maximum number of ads on a page', 'quick-adsense' ) ]
			),
			quick_adsense_get_allowed_admin_html()
		);
		?>
		<?php esc_html_e( 'Ads on a page', 'quick-adsense' ); ?>
		<?php
		echo wp_kses(
			quick_adsense_get_help(
				'max-ads',
				__( 'Max ads per page', 'quick-adsense' ),
				[
					__( 'This is the most in-content ads Quick Adsense will show on one page. On pages that list several posts, such as the homepage or an archive, every in-content ad of every post counts toward the same limit.', 'quick-adsense' ),
					__( 'Widget ads are not counted.', 'quick-adsense' ),
					__( 'Google no longer sets a fixed limit of three ads per page. AdSense policy now only requires that ads do not outweigh your content, so choose the number that fits your layout. Zero shows no in-content ads.', 'quick-adsense' ),
				]
			),
			quick_adsense_get_allowed_admin_html()
		);
		?>
	</div>
	<div class="clear"></div>
</div>
