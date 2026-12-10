import { test, expect } from '@playwright/test';
import { createRequire } from 'node:module';
import { existsSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

// Regenerates the 12 website lesson images from the seeded Playground site (see playwright.lessons.config.mjs).
const here = dirname( fileURLToPath( import.meta.url ) );
const out = resolve( here, '../../../.website/public/assets/images/lessons' );
const sharpPath = resolve( here, '../../../.website/node_modules/sharp' );
if ( ! existsSync( sharpPath ) ) {
	throw new Error( 'sharp is missing: run `npm ci --prefix .website` first (it converts the PNG captures to WebP).' );
}
const sharp = createRequire( import.meta.url )( sharpPath );

const ADMIN = '/wp-admin/admin.php?page=quick-adsense';
const TOOLS = '/wp-admin/admin.php?page=quick-adsense-tools';
const POST = '/?name=five-quiet-trails-worth-the-early-start';
const WIDTH = 960;

test.beforeAll( async ( { playwright, baseURL } ) => {
	const api = await playwright.request.newContext( { baseURL } );
	await expect.poll( async () => ( await ( await api.get( POST ) ).text() ).includes( 'Trail Notes' ), { timeout: 150_000, intervals: [ 2000 ] } ).toBe( true );
	await api.dispose();
} );

// Hide the admin menu, bar and footer, as the wp.org screenshots do.
test.beforeEach( async ( { context } ) => {
	await context.addInitScript( ( css ) => {
		document.addEventListener( 'DOMContentLoaded', () => {
			const style = document.createElement( 'style' );
			style.textContent = css;
			document.head.appendChild( style );
		} );
	}, '#adminmenuwrap, #adminmenuback, #adminmenumain, #wpadminbar, #wpadminbar *, #wpfooter { display: none !important; } #wpcontent, #wpfooter { margin-left: 0 !important; } html.wp-toolbar { padding-top: 0 !important; } html { margin-top: 0 !important; } #wpbody-content { padding-bottom: 0 !important; } body.wp-admin { background: #f0f0f1 !important; }' );
} );

test.use( { viewport: { width: WIDTH, height: 1400 }, deviceScaleFactor: 1.5 } );

async function save( name, png ) {
	await sharp( png ).webp( { quality: 85 } ).toFile( resolve( out, `${ name }.webp` ) );
}

async function open( page, url, tab ) {
	await page.setViewportSize( { width: WIDTH, height: 1400 } );
	await page.goto( url );
	await page.waitForLoadState( 'networkidle' );
	if ( tab ) {
		await page.getByRole( 'tab', { name: tab } ).click();
		await page.waitForTimeout( 300 );
	}
}

// Screenshot one element (help panels stay closed, nothing is hidden from the plugin UI).
async function elementShot( page, name, locator, { padding = 0, width } = {} ) {
	await page.evaluate( () => document.activeElement && document.activeElement.blur() );
	await page.mouse.move( 2, 700 );
	await page.waitForTimeout( 200 );
	const el = page.locator( locator ).first();
	await el.scrollIntoViewIfNeeded();
	const box = await el.boundingBox();
	const x = Math.max( 0, box.x - padding );
	const y = Math.max( 0, box.y - padding );
	const png = await page.screenshot( { fullPage: true, clip: { x, y, width: Math.min( WIDTH - x, width || box.width + padding * 2 ), height: box.height + padding * 2 } } );
	await save( name, png );
}

test( 'install', async ( { page } ) => {
	await open( page, '/wp-admin/plugins.php' );
	await elementShot( page, 'install', 'tr[data-slug="quick-adsense"]' );
} );

test( 'first-ad', async ( { page } ) => {
	await open( page, ADMIN, 'Settings' );
	await page.locator( '#quick_adsense_settings_enable_position_beginning_of_post' ).check();
	await page.locator( '#quick_adsense_settings_ad_beginning_of_post' ).selectOption( '1' );
	await elementShot( page, 'first-ad', 'p:has(#quick_adsense_settings_enable_position_beginning_of_post)', { width: 383 } );
} );

test( 'paragraphs', async ( { page } ) => {
	await open( page, ADMIN, 'Settings' );
	await page.locator( '#quick_adsense_settings_enable_position_after_para_option_1' ).check();
	await page.locator( '#quick_adsense_settings_ad_after_para_option_1' ).selectOption( '1' );
	await page.locator( '#quick_adsense_settings_position_after_para_option_1' ).selectOption( '2' );
	await page.locator( '#quick_adsense_settings_enable_jump_position_after_para_option_1' ).check();
	await elementShot( page, 'paragraphs', 'p:has(#quick_adsense_settings_enable_position_after_para_option_1)' );
} );

test( 'troubleshoot', async ( { page } ) => {
	await open( page, ADMIN, 'Settings' );
	await page.locator( '#quick_adsense_settings_max_ads_per_page' ).selectOption( '4' );
	await elementShot( page, 'troubleshoot', '.quick_adsense_block:has(#quick_adsense_settings_max_ads_per_page) .quick_adsense_block_controls', { width: 276 } );
} );

test( 'targeting', async ( { page } ) => {
	await open( page, ADMIN, 'Ads on Post Body' );
	await page.locator( '#quick_adsense_settings_onpost_ad_1_content' ).fill( '<div class="qa-training-ad">Sample ad placement</div>' );
	await page.locator( '#quick_adsense_settings_onpost_ad_1_hide_device_desktop' ).check();
	// The settings column only (textarea down to the stats buttons), without the slot label.
	await page.evaluate( () => document.activeElement && document.activeElement.blur() );
	await page.mouse.move( 2, 700 );
	const area = await page.locator( '#quick_adsense_settings_onpost_ad_1_content' ).boundingBox();
	const stats = await page.locator( '.quick_adsense_onpost_ad_reset_stats[data-index="1"]' ).first().boundingBox();
	await save( 'targeting', await page.screenshot( { fullPage: true, clip: { x: area.x, y: area.y, width: area.width, height: stats.y + stats.height - area.y + 3 } } ) );
} );

test( 'sidebar', async ( { page } ) => {
	await open( page, ADMIN, 'Sidebar Widget' );
	await elementShot( page, 'sidebar', '#quick_adsense_widget_adunits_control_1' );
} );

test( 'auto-ads', async ( { page } ) => {
	await open( page, ADMIN, 'Header / Footer Codes' );
	await page.locator( '#quick_adsense_settings_header_embed_code' ).fill( '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-0000000000000000" crossorigin="anonymous"></script>' );
	await elementShot( page, 'auto-ads', '#quick_adsense_top_sections_wrapper:has(#quick_adsense_settings_header_embed_code)' );
} );

test( 'markers', async ( { page } ) => {
	await page.setViewportSize( { width: 1280, height: 1000 } );
	await page.goto( '/wp-admin/post-new.php' );
	await page.waitForFunction( () => window.wp && wp.data && wp.data.select( 'core/block-editor' ) && wp.blocks.getBlockType( 'core/html' ) );
	await page.evaluate( () => {
		wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false );
		wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'fullscreenMode', false );
		const block = wp.blocks.createBlock( 'core/html', { content: '<!--Ads1-->\n<!--OffDef-->' } );
		wp.data.dispatch( 'core/block-editor' ).insertBlocks( block );
		wp.data.dispatch( 'core/block-editor' ).selectBlock( block.clientId );
	} );
	await page.getByRole( 'dialog' ).getByRole( 'button', { name: /close/i } ).click( { timeout: 2000 } ).catch( () => {} );
	await page.getByRole( 'button', { name: 'Edit code' } ).or( page.getByRole( 'button', { name: 'Edit HTML' } ) ).first().click();
	const modal = page.locator( '.components-modal__frame' );
	await modal.waitFor();
	await expect( modal ).toContainText( 'OffDef' );
	await page.waitForTimeout( 500 );
	await page.evaluate( () => document.activeElement && document.activeElement.blur() );
	await save( 'markers', await modal.screenshot() );
} );

test( 'ads-txt', async ( { page } ) => {
	await open( page, ADMIN + '&qa_lesson_adstxt=1' );
	await elementShot( page, 'ads-txt', '.quick_adsense_adstxt_adsense_notice' );
} );

test( 'stats', async ( { page } ) => {
	await open( page, ADMIN, 'Ads on Post Body' );
	await page.setViewportSize( { width: 1280, height: 1400 } );
	await page.locator( '.quick_adsense_onpost_ad_show_stats[data-index="1"]' ).first().click();
	await page.locator( 'dialog[open] canvas' ).waitFor();
	await page.waitForTimeout( 1500 );
	await page.evaluate( () => document.activeElement && document.activeElement.blur() );
	await page.mouse.move( 2, 2 );
	await save( 'stats', await page.locator( 'dialog[open]' ).screenshot() );
} );

test( 'back-up', async ( { page } ) => {
	await open( page, TOOLS );
	await expect( page.locator( '#qa-backups tbody tr' ) ).toHaveCount( 3 );
	await elementShot( page, 'back-up', '#qa-backups' );
} );

test( 'migrate', async ( { page } ) => {
	await open( page, TOOLS );
	const [ download ] = await Promise.all( [
		page.waitForEvent( 'download' ),
		page.getByRole( 'button', { name: 'Download export file' } ).click(),
	] );
	const data = JSON.parse( readFileSync( await download.path(), 'utf8' ) );
	data.settings.max_ads_per_page = '4';
	await open( page, TOOLS );
	await page.locator( 'input[name="import_file"]' ).setInputFiles( {
		name: 'quick-adsense-export.json',
		mimeType: 'application/json',
		buffer: Buffer.from( JSON.stringify( data ) ),
	} );
	await page.getByRole( 'button', { name: 'Upload and review' } ).click();
	await page.locator( '#qa-import-diff' ).waitFor();
	await elementShot( page, 'migrate', '#qa-import-diff' );
} );
