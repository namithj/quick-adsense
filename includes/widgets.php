<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Quickadsense widgets.
 */
class QuickAdsenseAdWidget extends WP_Widget {
	/**
	 * The class constructor.
	 *
	 * @param mixed $id The widget id.
	 */
	public function __construct( $id ) {
		parent::__construct( sanitize_title( str_replace( [ '(', ')' ], '', 'AdsWidget' . $id . ' (Quick Adsense)' ) ), 'AdsWidget' . $id . ' (Quick Adsense)', [ 'description' => __( 'Quick Adsense on Sidebar Widget', 'quick-adsense' ) ] );
	}

	/**
	 * The widget output.
	 *
	 * @param array $args Display arguments including 'before_title', 'after_title', 'before_widget', and 'after_widget'.
	 * @param array $instance — The settings for the particular instance of the widget.
	 */
	public function widget( $args, $instance ) {
		$content  = get_the_content();
		$settings = \QuickAdsense\Settings::get();
		if ( ( strpos( $content, '<!--OffAds-->' ) === false ) && ( strpos( $content, '<!--OffWidget-->' ) === false ) && ! ( is_home() && ( $settings['disable_widgets_on_homepage'] ?? null ) ) ) {
			$widget_index = str_replace( [ 'AdsWidget', ' (Quick Adsense)' ], '', $args['widget_name'] );
			if ( isset( $settings[ 'widget_ad_' . $widget_index . '_content' ] ) && ( '' !== $settings[ 'widget_ad_' . $widget_index . '_content' ] ) ) {
				echo wp_kses( $args['before_widget'], quick_adsense_get_allowed_html() );
				ob_start();
				quick_adsense_echo_ad_code( $settings[ 'widget_ad_' . $widget_index . '_content' ] );
				$widget_html = ob_get_clean();
				/**
				 * Filters the markup of a widget ad before it is output.
				 *
				 * @param string     $widget_html  The ad code, as it would be echoed.
				 * @param string|int $widget_index The widget number as a string, 1 to 10.
				 */
				$widget_html = apply_filters( 'quick_adsense_widget_html', $widget_html, $widget_index );
				quick_adsense_echo_ad_code( $widget_html );
				/**
				 * Fires after a widget has output its ad.
				 *
				 * @param string|int $widget_index The widget number as a string, 1 to 10.
				 * @param string     $context      Always 'widget' here.
				 */
				do_action( 'quick_adsense_ad_rendered', $widget_index, 'widget' );
				echo wp_kses( $args['after_widget'], quick_adsense_get_allowed_html() );
			}
		}
	}

	/**
	 * This function should check that $new_instance is set correctly. The newly-calculated value of $instance should be returned. If false is returned, the instance won't be saved/updated.
	 *
	 * @param array $new_instance New settings for this instance as input by the user via WP_Widget::form().
	 * @param array $old_instance — Old settings for this instance.
	 *
	 * @return array — Settings to save or bool false to cancel saving.
	 */
	public function update( $new_instance, $old_instance ) {
		return $new_instance;
	}

	/**
	 * Outputs the settings form.
	 *
	 * @param array $instance — Current settings.
	 *
	 * @return string — Default return is 'noform'.
	 */
	public function form( $instance ) {
		return '<p>' . esc_html__( 'There are no options for this widget.', 'quick-adsense' ) . '</p>';
	}
}

// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed -- The hook callback sits next to the widget class it registers.
/**
 * Register one widget per configured widget ad.
 */
function quick_adsense_register_widgets() {
	$settings = \QuickAdsense\Settings::get_raw();
	for ( $i = 1; $i <= 10; $i++ ) {
		if ( isset( $settings[ 'widget_ad_' . $i . '_content' ] ) && ( '' !== $settings[ 'widget_ad_' . $i . '_content' ] ) ) {
			register_widget( new QuickAdsenseAdWidget( $i ) );
		}
	}
}
add_action( 'widgets_init', 'quick_adsense_register_widgets' );
// phpcs:enable Universal.Files.SeparateFunctionsFromOO.Mixed
