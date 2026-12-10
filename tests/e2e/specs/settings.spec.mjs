import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const SETTINGS = '/wp-admin/admin.php?page=quick-adsense';

test.describe( 'Settings page with JavaScript', () => {
	test( 'tabs use nav-tab styling and move with the arrow keys', async ( { page } ) => {
		await page.goto( SETTINGS );
		const tabs = page.getByRole( 'tab' );
		await expect( tabs ).toHaveCount( 4 );
		await expect( page.locator( '#quick_adsense_settings_tabs' ) ).toBeVisible();
		await expect( page.locator( '#quick_adsense_settings_tabs ul' ).first() ).toHaveClass( /nav-tab-wrapper/ );
		// jQuery UI puts role=tab on the <li>; core's nav-tab class sits on its link.
		const link = tabs.first().locator( 'a' );
		await expect( link ).toHaveClass( /nav-tab/ );

		// nav-tab styling is applied: core pads .nav-tab links.
		const padding = await link.evaluate( ( el ) => parseFloat( getComputedStyle( el ).paddingLeft ) );
		expect( padding ).toBeGreaterThan( 5 );

		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await tabs.nth( 0 ).focus();
		await page.keyboard.press( 'ArrowRight' );
		await expect( tabs.nth( 1 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'aria-selected', 'false' );
		await page.keyboard.press( 'ArrowLeft' );
		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'aria-selected', 'true' );
	} );

	test( 'Backups in the tab row is a link that opens the Tools page', async ( { page } ) => {
		await page.goto( SETTINGS );
		const backups = page.getByRole( 'link', { name: 'Backups', exact: true } );
		await expect( backups ).toHaveClass( /nav-tab/ );
		await expect( page.getByRole( 'tab', { name: 'Backups' } ) ).toHaveCount( 0 );
		// Same row as the tabs.
		const tabBox = await page.getByRole( 'tab' ).first().boundingBox();
		const linkBox = await backups.boundingBox();
		expect( Math.abs( tabBox.y - linkBox.y ) ).toBeLessThan( 4 );
		await backups.click();
		await expect( page ).toHaveURL( /page=quick-adsense-tools#qa-backups$/ );
		await expect( page.locator( '#qa-backups' ) ).toBeVisible();
	} );

	test( 'stats open in a native modal dialog with the chart on a white surface', async ( { page } ) => {
		await page.goto( SETTINGS );
		await page.getByRole( 'tab', { name: 'Ads on Post Body' } ).click();
		const button = page.locator( '.quick_adsense_onpost_ad_show_stats' ).first();
		test.skip( ( await button.count() ) === 0, 'No "View Stats" button on the page (stats are not enabled in this site).' );
		// No jQuery UI theme is loaded any more.
		await expect( page.locator( 'link[href*="jquery-ui"]' ) ).toHaveCount( 0 );

		await button.click();
		const dialog = page.getByRole( 'dialog', { name: /Ad1 Performance Stats/ } );
		await expect( dialog ).toBeVisible();
		expect( await dialog.evaluate( ( el ) => el.tagName === 'DIALOG' && el.matches( ':modal' ) ) ).toBe( true );
		expect( await dialog.evaluate( ( el ) => getComputedStyle( el ).backgroundColor ) ).toBe( 'rgb(255, 255, 255)' );
		await expect( dialog.locator( '#quick_adsense_ad_stats_chart' ) ).toBeVisible();

		await page.keyboard.press( 'Escape' );
		await expect( page.locator( 'dialog.qa-dialog' ) ).toHaveCount( 0 );

		await button.click();
		await expect( dialog ).toBeVisible();
		await dialog.getByRole( 'button', { name: 'Close' } ).click();
		await expect( page.locator( 'dialog.qa-dialog' ) ).toHaveCount( 0 );
	} );
} );

test.describe( 'Settings page accessibility', () => {
	test( 'keyboard only: tabs, help, Show All, change a field and Save', async ( { page } ) => {
		await page.goto( SETTINGS );
		const tabs = page.getByRole( 'tab' );
		await expect( tabs ).toHaveCount( 4 );

		// Tab from the top of the page until the tab list is reached.
		for ( let i = 0; i < 80; i++ ) {
			await page.keyboard.press( 'Tab' );
			if ( await tabs.nth( 0 ).evaluate( ( el ) => el === document.activeElement || el.contains( document.activeElement ) ) ) {
				break;
			}
		}
		// jQuery UI puts the roving tabindex (and focus) on the <li role="tab">.
		await expect( tabs.nth( 0 ) ).toBeFocused();

		// Arrow keys move through all four tabs.
		for ( let i = 1; i < 4; i++ ) {
			await page.keyboard.press( 'ArrowRight' );
			await expect( tabs.nth( i ) ).toHaveAttribute( 'aria-selected', 'true' );
		}
		for ( let i = 2; i >= 1; i-- ) {
			await page.keyboard.press( 'ArrowLeft' );
			await expect( tabs.nth( i ) ).toHaveAttribute( 'aria-selected', 'true' );
		}

		// Tab 2 (Ads on Post Body) is active: Tab onwards to the first "?" help button.
		const panel = page.locator( '#tabs-post-body-ads' );
		const help = panel.locator( '.qa-help-toggle' ).first();
		await expect( help ).toHaveAttribute( 'aria-expanded', 'false' );
		const helpId = await help.getAttribute( 'aria-controls' );
		const helpPanel = page.locator( '#' + helpId );
		await expect( helpPanel ).toBeHidden();
		for ( let i = 0; i < 60; i++ ) {
			await page.keyboard.press( 'Tab' );
			if ( await help.evaluate( ( el ) => el === document.activeElement ) ) {
				break;
			}
		}
		await expect( help ).toBeFocused();
		await page.keyboard.press( 'Enter' );
		await expect( help ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( helpPanel ).toBeVisible();
		await page.keyboard.press( 'Escape' );
		await expect( help ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( helpPanel ).toBeHidden();
		await expect( help ).toBeFocused();

		// "Show All" is a focusable button operated with Space.
		const showAll = page.locator( '#quick_adsense_onpost_content_adunits_showall_button' );
		const hiddenUnits = page.locator( '#quick_adsense_onpost_content_adunits_all_wrapper' );
		await expect( showAll ).toHaveAttribute( 'aria-expanded', 'false' );
		for ( let i = 0; i < 80; i++ ) {
			await page.keyboard.press( 'Tab' );
			if ( await showAll.evaluate( ( el ) => el === document.activeElement ) ) {
				break;
			}
		}
		await expect( showAll ).toBeFocused();
		await page.keyboard.press( 'Space' );
		await expect( showAll ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( hiddenUnits ).toBeVisible();
		await expect( page.locator( '#quick_adsense_settings_onpost_ad_10_content' ) ).toBeVisible();
		await page.keyboard.press( 'Space' );
		await expect( showAll ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( hiddenUnits ).toBeHidden();

		// Change one field with the keyboard (the code of ad 1), Tab on to Save and press Enter.
		const stamp = `<!-- kbd-${ Date.now() } -->`;
		const code = page.locator( '#quick_adsense_settings_onpost_ad_1_content' );
		await code.focus();
		await page.keyboard.type( stamp );
		const save = panel.locator( 'input[type="submit"]' );
		for ( let i = 0; i < 120; i++ ) {
			await page.keyboard.press( 'Tab' );
			if ( await save.evaluate( ( el ) => el === document.activeElement ) ) {
				break;
			}
		}
		await expect( save ).toBeFocused();
		await Promise.all( [ page.waitForNavigation(), page.keyboard.press( 'Enter' ) ] );
		// options.php redirects back to the page with the "Settings saved." notice: no error, value stored.
		await expect( page ).toHaveURL( /page=quick-adsense/ );
		await expect( page.locator( '.notice-success, .updated' ).filter( { hasText: 'Settings saved.' } ) ).toBeVisible();
		await expect( page.locator( '.notice-error, .error' ) ).toHaveCount( 0 );
		await page.reload();
		await page.getByRole( 'tab', { name: 'Ads on Post Body' } ).click();
		await expect( page.locator( '#quick_adsense_settings_onpost_ad_1_content' ) ).toHaveValue( stamp );
	} );

	// Only core's own admin chrome is excluded: never the plugin's markup.
	const axe = ( page ) => new AxeBuilder( { page } ).exclude( '#adminmenumain' ).exclude( '#wpadminbar' ).withTags( [ 'wcag2a', 'wcag2aa' ] );
	const summary = ( v ) => `${ v.id }: ${ v.nodes.slice( 0, 4 ).map( ( n ) => n.target.join( ' ' ) + ' ' + ( n.any[ 0 ]?.message || '' ).slice( 0, 90 ) ).join( ' | ' ) }`;
	// Known, documented exception from WordPress core's bundled jQuery UI Tabs (not Quick Adsense's markup): it makes the
	// <li> the tab (role=tab) and keeps its link inside it with tabindex=-1, which axe reports as "nested-interactive".
	// Removing the link's href breaks jQuery UI's tab activation, so only that rule on those <li> elements is ignored.
	const isJqueryUiTab = ( v ) => 'nested-interactive' === v.id && v.nodes.every( ( n ) => n.target.join( ' ' ).match( /ui-state|ui-tabs|aria-controls|nav-tab-wrapper/ ) );
	const serious = ( results ) => results.violations.filter( ( v ) => ( 'serious' === v.impact || 'critical' === v.impact ) && ! isJqueryUiTab( v ) );

	for ( const [ index, name ] of [ 'Settings', 'Ads on Post Body', 'Sidebar Widget', 'Header / Footer Codes' ].entries() ) {
		test( `axe: no serious violations on the "${ name }" tab`, async ( { page } ) => {
			await page.goto( SETTINGS );
			await page.getByRole( 'tab' ).nth( index ).click();
			await expect( page.getByRole( 'tab' ).nth( index ) ).toHaveAttribute( 'aria-selected', 'true' );
			const results = await axe( page ).analyze();
			expect( serious( results ).map( summary ) ).toEqual( [] );
		} );
	}

	test( 'axe: no serious violations with a help panel open', async ( { page } ) => {
		await page.goto( SETTINGS );
		const help = page.locator( '#tabs-settings .qa-help-toggle' ).first();
		await help.click();
		await expect( help ).toHaveAttribute( 'aria-expanded', 'true' );
		const results = await axe( page ).analyze();
		expect( serious( results ).map( summary ) ).toEqual( [] );
	} );
} );

test.describe( 'Settings page without JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'the form is visible and Save works', async ( { page } ) => {
		await page.goto( SETTINGS );
		await expect( page.locator( '#quick_adsense_settings_tabs' ) ).toBeVisible();
		await expect( page.locator( 'form input[type="submit"]' ).first() ).toBeVisible();
		// Help panels are shown (their toggle buttons are hidden) when scripts are off.
		await expect( page.locator( '#qa-help-positions' ) ).toBeVisible();
		await expect( page.locator( '#tabs-settings .qa-help-toggle' ).first() ).toBeHidden();
		await Promise.all( [
			page.waitForNavigation(),
			page.locator( 'form input[type="submit"]' ).first().click(),
		] );
		await expect( page.locator( '#quick_adsense_settings_tabs' ) ).toBeVisible();
		await expect( page.locator( '.notice-success, .updated' ).filter( { hasText: 'Settings saved.' } ) ).toBeVisible();
		await expect( page.locator( '.notice-error, .error' ) ).toHaveCount( 0 );
	} );
} );
