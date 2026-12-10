<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="quick_adsense_block">
	<div class="quick_adsense_block_labels"><span><?php esc_html_e( 'Options', 'quick-adsense' ); ?></span></div>
	<div class="quick_adsense_block_controls">
		<a id="quick_adsense_settings_reset_to_default" href="javascript:;"><?php esc_html_e( 'Reset to Default Settings', 'quick-adsense' ); ?></a>
	</div>
	<div class="clear"></div>
</div>
<?php
echo wp_kses( quick_adsense_load_file( 'templates/block-general-adsense.php', $quick_adsense_template_args ), quick_adsense_get_allowed_admin_html() );
echo wp_kses( quick_adsense_load_file( 'templates/block-general-appearance.php', $quick_adsense_template_args ), quick_adsense_get_allowed_admin_html() );
echo wp_kses( quick_adsense_load_file( 'templates/block-general-assign-position.php', $quick_adsense_template_args ), quick_adsense_get_allowed_admin_html() );
if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'classic-editor/classic-editor.php' ) ) {
	echo wp_kses( quick_adsense_load_file( 'templates/block-general-quicktag.php', $quick_adsense_template_args ), quick_adsense_get_allowed_admin_html() );
}
?>
