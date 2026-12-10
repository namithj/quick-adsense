<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$quick_adsense_adunit_index = quick_adsense_get_value( $quick_adsense_template_args, 'adunit_index' );
$quick_adsense_location     = quick_adsense_get_value( $quick_adsense_template_args, 'location' );
$quick_adsense_help_slug    = 'targeting-' . $quick_adsense_location . '-' . $quick_adsense_adunit_index;
?>
<fieldset class="qa-fieldset quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_adunits_device_controls">
	<legend class="qa-help-row"><b><?php esc_html_e( 'Hide by Device Type:', 'quick-adsense' ); ?></b> <?php echo wp_kses( quick_adsense_get_help_toggle( $quick_adsense_help_slug, __( 'Targeting', 'quick-adsense' ) ), quick_adsense_get_allowed_admin_html() ); ?></legend>
	<?php
	echo wp_kses(
		quick_adsense_get_help_panel(
			$quick_adsense_help_slug,
			[
				__( 'Tick a box to hide this ad from those visitors. With nothing ticked the ad shows to everyone.', 'quick-adsense' ),
			],
			[
				__( '<b>Device type</b> is detected from the visitor\'s browser (user agent), so it can be wrong. "Mobile" also covers tablets, and "Desktop" means neither mobile nor tablet.', 'quick-adsense' ),
				__( '<b>Visitor source:</b> "Search Engine" means the visitor came from a known search engine, "Direct" means no referring site, and "Indirect" is any other referrer, including your own pages.', 'quick-adsense' ),
				__( '<b>Visitor type:</b> bots and known or unknown browsers are guessed from the user agent. Guest and Logged-in use the visitor\'s WordPress login.', 'quick-adsense' ),
				__( '<b>Countries:</b> select countries to show the ad only to visitors from them. The country comes from the visitor\'s IP address and the bundled GeoIP database, so it can be wrong or unknown behind proxies or CDNs, and the ad is hidden when the country cannot be found. Leave empty for all countries.', 'quick-adsense' ),
			]
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
	<?php
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Mobile', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_mobile',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_mobile]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_mobile' ),
			null,
			'input',
			'margin: -1px 5px 0 0;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Tablet', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_tablet',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_tablet]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_tablet' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Desktop', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_desktop',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_desktop]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_device_desktop' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
</fieldset>
<fieldset class="qa-fieldset quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_adunits_device_controls">
	<legend><b><?php esc_html_e( 'Hide by Visitor Source:', 'quick-adsense' ); ?></b></legend>
	<?php
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Search Engine', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_searchengine',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_searchengine]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_searchengine' ),
			null,
			'input',
			'margin: -1px 5px 0 0;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Indirect', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_indirect',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_indirect]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_indirect' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Direct', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_direct',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_direct]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_direct' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
</fieldset>
<fieldset class="qa-fieldset quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_adunits_device_controls">
	<legend><b><?php esc_html_e( 'Hide by Visitor Type:', 'quick-adsense' ); ?></b></legend>
	<?php
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Bots', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_bot',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_bot]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_bot' ),
			null,
			'input',
			'margin: -1px 5px 0 0;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Known Browser', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_knownbrowser',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_knownbrowser]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_knownbrowser' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Unknown Browser', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_unknownbrowser',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_unknownbrowser]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_unknownbrowser' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
	<br />
	<?php
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Guest', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_guest',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_guest]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_guest' ),
			null,
			'input',
			'margin: -1px 5px 0 0;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			'Logged-in',
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_loggedin',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_loggedin]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_hide_visitor_loggedin' ),
			null,
			'input',
			'margin: -1px 5px 0 15px;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
</fieldset>
<p class="quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_adunits_device_controls">
	<label for="quick_adsense_settings_<?php echo esc_attr( $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index ); ?>_limit_visitor_country"><b><?php esc_html_e( 'Limit by Visitor Countries:', 'quick-adsense' ); ?></b></label><br />
	<?php
	echo wp_kses(
		quickadsense_get_control(
			'multiselect',
			'',
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_limit_visitor_country',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_limit_visitor_country][]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_limit_visitor_country' ),
			quick_adsense_get_countries()
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
</p>
<p class="quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_adunits_device_controls">
	<b><?php esc_html_e( 'Ad Stats:', 'quick-adsense' ); ?></b><br />
	<?php
	echo wp_kses(
		quickadsense_get_control(
			'checkbox',
			__( 'Enable Stats', 'quick-adsense' ),
			'quick_adsense_settings_' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_enable_stats',
			'quick_adsense_settings[' . $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_enable_stats]',
			quick_adsense_get_value( $quick_adsense_template_args, $quick_adsense_location . '_ad_' . $quick_adsense_adunit_index . '_enable_stats' ),
			null,
			'input',
			'margin: -1px 5px 0 0;'
		),
		quick_adsense_get_allowed_admin_html()
	);
	?>
</p>
<div class="qa-stats-actions">
	<button type="button" class="quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_ad_show_stats qa-btn qa-btn--outlined" data-index="<?php echo esc_attr( $quick_adsense_adunit_index ); ?>"><span class="dashicons dashicons-chart-line" aria-hidden="true"></span><?php esc_html_e( 'View Stats', 'quick-adsense' ); ?></button>
	<button type="button" class="quick_adsense_<?php echo esc_attr( $quick_adsense_location ); ?>_ad_reset_stats qa-btn qa-btn--outlined qa-btn--danger" data-index="<?php echo esc_attr( $quick_adsense_adunit_index ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Reset Stats', 'quick-adsense' ); ?></button>
</div>
