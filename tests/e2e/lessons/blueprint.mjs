/**
 * Blueprint for the website lesson screenshots: the wp.org demo site (seed.php) with a lessons-specific
 * tidy mu-plugin that keeps the ads.txt notice available on request (?qa_lesson_adstxt=1).
 */
import { createWporgBlueprint } from '../wporg/seed.mjs';

const muPlugin = `<?php
/** Quick Adsense lesson screenshots: tidy chrome. */
add_filter( 'show_admin_bar', '__return_false' );
$qa_adstxt = isset( $_GET['qa_lesson_adstxt'] );
// The ads.txt notice is shown only on request, with the sample publisher ID.
add_filter( 'pre_transient_quick_adsense_adstxt_adsense_autocheck_content', static function () use ( $qa_adstxt ) {
	return $qa_adstxt ? [ 'google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0' ] : 'CHECKED';
} );
add_action( 'admin_head', static function () use ( $qa_adstxt ) {
	if ( $qa_adstxt ) {
		echo '<style>#wpfooter { display:none !important; }</style>';
		return;
	}
	echo '<style>#wpbody-content > .notice, .wrap > .notice:not(.inline), .update-nag, #wpfooter, .notice-info, .notice-warning { display:none !important; }</style>';
} );
add_action( 'admin_init', static function () use ( $qa_adstxt ) {
	if ( $qa_adstxt ) {
		return;
	}
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
}, 99 );
`;

export function createLessonsBlueprint() {
	const blueprint = createWporgBlueprint();
	blueprint.steps = blueprint.steps.map( ( step ) => ( step.step === 'writeFile' && step.path.endsWith( 'qa-wporg-tidy.php' ) ? { ...step, path: step.path.replace( 'qa-wporg-tidy', 'qa-lessons-tidy' ), data: muPlugin } : step ) );
	return blueprint;
}
