/**
 * Upgrade-path regression test (R03 Phase 0, minimal R00 Part B).
 *
 *   node scripts/upgrade-regression.mjs --from 2.11.0 --to build/quick-adsense-2.12.0.zip
 *        [--from-zip <old.zip>] [--configs 05,12] [--keep] [--expect-fail]
 *
 * For every user config in tests/user-configs/, one throwaway WordPress
 * Playground site: install the previous release, apply the config, record the
 * front end and the stored options, swap the plugin files for the build under
 * test (the plugin stays active, like a wordpress.org update), visit wp-admin
 * once, and record again. The ad markup around every QAFX marker, the page
 * health and the stored options must be identical before and after.
 *
 * Scope of this minimal version: base configs only (no variants), anonymous
 * visitors only (no logged-in scenarios). Never touches the dev site or DDEV.
 *
 * --expect-fail inverts the exit code (for proving the check can fail).
 */

import { execFileSync, spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { cpSync, existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = resolve( dirname( fileURLToPath( import.meta.url ) ), '..' );
const CONFIG_DIR = join( ROOT, 'tests', 'user-configs' );
const CACHE_DIR = join( ROOT, '.cache', 'upgrade-regression' );
const SLUG = 'quick-adsense';
const PLUGIN_FILE = `${ SLUG }/${ SLUG }.php`;
const WINDOW = 300;

// Copied from tests/phpunit/includes/class-qa-user-config-runner.php.
const USER_AGENTS = {
	iphone: 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
	ipad: 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
	googlebot: 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
};
const REFERERS = {
	google: 'https://www.google.com/search?q=x',
	bing: 'https://www.bing.com/',
	other: 'https://news.example.net/',
};
const GEO_IPS = { us: '8.8.8.8', in: '1.6.0.1', de: '103.252.88.1', unknown: '192.168.1.1' };

const sleep = ( ms ) => new Promise( ( done ) => setTimeout( done, ms ) );

class InfraError extends Error {}

function parseArgs( argv ) {
	const args = { configs: [], keep: false, expectFail: false };
	for ( let i = 0; i < argv.length; i++ ) {
		const arg = argv[ i ];
		const value = () => argv[ ++i ] ?? usage( `${ arg } needs a value` );
		if ( arg === '--from' ) {
			args.from = value();
		} else if ( arg === '--from-zip' ) {
			args.fromZip = resolve( value() );
		} else if ( arg === '--to' ) {
			args.to = resolve( value() );
		} else if ( arg === '--configs' ) {
			args.configs = value().split( ',' ).map( ( item ) => item.trim() ).filter( Boolean );
		} else if ( arg === '--keep' ) {
			args.keep = true;
		} else if ( arg === '--expect-fail' ) {
			args.expectFail = true;
		} else {
			usage( `unknown argument ${ arg }` );
		}
	}
	if ( ! args.to || ! ( args.from || args.fromZip ) ) {
		usage( '--to and one of --from / --from-zip are required' );
	}
	return args;
}

function usage( message ) {
	console.error( `${ message }\nUsage: node scripts/upgrade-regression.mjs --from <version> | --from-zip <zip> --to <zip> [--configs 05,12] [--keep] [--expect-fail]` );
	process.exit( 2 );
}

function pluginVersionFromZip( zip ) {
	const header = execFileSync( 'unzip', [ '-p', zip, `${ SLUG }/${ SLUG }.php` ], { encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 } );
	return header.match( /^\s*\*\s*Version:\s*([0-9.]+)/m )?.[ 1 ] ?? 'unknown';
}

async function resolveFromZip( args ) {
	if ( args.fromZip ) {
		if ( ! existsSync( args.fromZip ) ) {
			throw new InfraError( `--from-zip not found: ${ args.fromZip }` );
		}
		return args.fromZip;
	}
	if ( ! /^[0-9]+(\.[0-9]+)*$/.test( args.from ) ) {
		usage( `--from must be a version number, got ${ args.from }` );
	}
	const target = join( CACHE_DIR, `${ SLUG }.${ args.from }.zip` );
	if ( existsSync( target ) ) {
		return target;
	}
	mkdirSync( CACHE_DIR, { recursive: true } );
	const url = `https://downloads.wordpress.org/plugin/${ SLUG }.${ args.from }.zip`;
	console.log( `Downloading ${ url }` );
	const response = await fetch( url );
	if ( ! response.ok ) {
		throw new InfraError( `could not download ${ url } (HTTP ${ response.status })` );
	}
	const partial = `${ target }.part`;
	writeFileSync( partial, Buffer.from( await response.arrayBuffer() ) );
	renameSync( partial, target );
	return target;
}

function listConfigs( prefixes ) {
	const all = readdirSync( CONFIG_DIR ).filter( ( file ) => /^[0-9]{2}-[a-z0-9-]+\.php$/.test( file ) ).map( ( file ) => file.slice( 0, -4 ) ).sort();
	if ( ! prefixes.length ) {
		return all;
	}
	const picked = all.filter( ( slug ) => prefixes.some( ( prefix ) => slug.startsWith( prefix ) ) );
	if ( ! picked.length ) {
		throw new InfraError( `no config matches ${ prefixes.join( ',' ) }` );
	}
	return picked;
}

// Replace the contents of the (mounted) plugin directory without replacing the directory itself.
function installPlugin( zip, pluginDir, scratch ) {
	const extract = mkdtempSync( join( scratch, 'unzip-' ) );
	execFileSync( 'unzip', [ '-q', zip, '-d', extract ] );
	for ( const entry of readdirSync( pluginDir ) ) {
		rmSync( join( pluginDir, entry ), { recursive: true, force: true } );
	}
	cpSync( join( extract, SLUG ), pluginDir, { recursive: true } );
	rmSync( extract, { recursive: true, force: true } );
}

function muPlugin( token ) {
	return `<?php
/**
 * Test-only helper generated by scripts/upgrade-regression.mjs. Never shipped.
 */

// Same random sequence on every request, so random ad selection is comparable.
mt_srand( 20261112 );

// Log every PHP error to a file the script reads per request, instead of
// relying on display_errors. Handled here, so nothing is printed into pages.
function qa_upg_log( $type, $message, $file ) {
	$file = preg_replace( '#^.*/wp-content/plugins/#', '', (string) $file );
	file_put_contents( '/qa-log/php.log', $type . "\\t" . str_replace( [ "\\n", "\\t" ], ' ', $message ) . "\\t" . $file . "\\n", FILE_APPEND );
}
set_error_handler(
	function ( $errno, $errstr, $errfile ) {
		qa_upg_log( $errno, $errstr, $errfile );
		return true;
	}
);
register_shutdown_function(
	function () {
		$error = error_get_last();
		if ( $error && in_array( $error['type'], [ E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ], true ) ) {
			qa_upg_log( 'FATAL', $error['message'], $error['file'] );
		}
	}
);

if ( isset( $_SERVER['HTTP_X_QA_REMOTE_ADDR'] ) ) {
	$_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_QA_REMOTE_ADDR'];
}

function qa_upg_reply( $data ) {
	header( 'Content-Type: application/json' );
	echo wp_json_encode( $data );
	exit;
}

function qa_upg_options() {
	global $wpdb;
	$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'quick\\\\_adsense%' OR option_name LIKE '\\\\_transient\\\\_quick\\\\_adsense%' OR option_name LIKE 'widget\\\\_adswidget%'" );
	$names = array_merge( $names, QA_User_Config_Loader::legacy_option_names(), [ 'sidebars_widgets' ] );
	$names = array_unique( $names );
	sort( $names, SORT_STRING );
	$out = [];
	foreach ( $names as $name ) {
		$value = get_option( $name, '__qa_absent__' );
		if ( '__qa_absent__' !== $value ) {
			$out[ $name ] = $value;
		}
	}
	return $out;
}

if ( isset( $_GET['qa_upg'] ) ) {
	if ( ! hash_equals( '${ token }', (string) ( $_GET['t'] ?? '' ) ) ) {
		status_header( 403 );
		exit( 'bad token' );
	}
	$qa_action = (string) $_GET['qa_upg'];
	require_once '/qa-configs/loader.php';

	if ( 'apply' === $qa_action ) {
		add_action(
			'muplugins_loaded',
			function () {
				QA_User_Config_Loader::clear_plugin_options();
				QA_User_Config_Loader::apply( QA_User_Config_Loader::load( (string) $_GET['config'] ) );
				qa_upg_reply( [ 'ok' => true ] );
			},
			0
		);
	} elseif ( 'options' === $qa_action ) {
		add_action(
			'muplugins_loaded',
			function () {
				$file = WP_PLUGIN_DIR . '/quick-adsense/quick-adsense.php';
				$data = get_file_data( $file, [ 'Version' => 'Version' ] );
				qa_upg_reply(
					[
						'version' => $data['Version'],
						'active'  => in_array( 'quick-adsense/quick-adsense.php', (array) get_option( 'active_plugins', [] ), true ),
						'options' => qa_upg_options(),
					]
				);
			},
			0
		);
	} elseif ( 'login' === $qa_action ) {
		add_action(
			'wp_loaded',
			function () {
				wp_set_auth_cookie( 1 );
				qa_upg_reply( [ 'ok' => true ] );
			}
		);
	} elseif ( 'activate' === $qa_action ) {
		add_action(
			'wp_loaded',
			function () {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
				$result = activate_plugin( 'quick-adsense/quick-adsense.php' );
				qa_upg_reply( [ 'ok' => ! is_wp_error( $result ), 'error' => is_wp_error( $result ) ? $result->get_error_message() : '' ] );
			}
		);
	} elseif ( 'setup' === $qa_action ) {
		add_action(
			'wp_loaded',
			function () {
				global $wp_rewrite;
				update_option( 'permalink_structure', '' );
				$cat  = wp_insert_term( 'QAFX Category', 'category' );
				$tag  = wp_insert_term( 'QAFX Tag', 'post_tag' );
				$cat  = is_wp_error( $cat ) ? (int) $cat->get_error_data() : (int) $cat['term_id'];
				$tag  = is_wp_error( $tag ) ? (int) $tag->get_error_data() : (int) $tag['term_id'];
				$tagn = get_term( $tag )->slug;
				$ids  = [];
				$n    = 0;
				foreach ( QA_User_Config_Loader::post_names() as $name ) {
					$n++;
					$id = wp_insert_post(
						[
							'post_title'    => 'QAFX ' . $name,
							'post_name'     => 'qafx-' . $name,
							'post_content'  => QA_User_Config_Loader::post_body( $name, 1000 + $n ),
							'post_status'   => 'publish',
							'post_author'   => 1,
							'post_date'     => '2026-03-' . sprintf( '%02d', 1 + ( $n % 27 ) ) . ' 12:00:00',
							'post_category' => [ $cat ],
							'tags_input'    => [ $tagn ],
						]
					);
					if ( 'more' === $name ) {
						wp_update_post( [ 'ID' => $id, 'post_content' => QA_User_Config_Loader::post_body( $name, $id ) ] );
					}
					$ids[ $name ] = $id;
				}
				$page = wp_insert_post(
					[
						'post_type'    => 'page',
						'post_title'   => 'QAFX page',
						'post_name'    => 'qafx-page',
						'post_content' => QA_User_Config_Loader::post_body( 'long', 1100 ),
						'post_status'  => 'publish',
						'post_author'  => 1,
					]
				);
				qa_upg_reply( [ 'posts' => $ids, 'page' => $page, 'category' => $cat, 'tag' => $tagn ] );
			}
		);
	} else {
		status_header( 400 );
		exit( 'unknown action' );
	}
}

// Sidebars the configs' widgets are assigned to, printed in the footer so any theme shows them.
add_action(
	'widgets_init',
	function () {
		foreach ( [ 'qa-sidebar-1', 'qa-sidebar-2' ] as $id ) {
			register_sidebar(
				[
					'id'            => $id,
					'name'          => $id,
					'before_widget' => '<div class="qa-widget">',
					'after_widget'  => '</div>',
				]
			);
		}
	}
);
add_action(
	'wp_footer',
	function () {
		dynamic_sidebar( 'qa-sidebar-1' );
		dynamic_sidebar( 'qa-sidebar-2' );
	}
);
`;
}

// npx starts the real server as a child; kill the whole process group.
function stopServer( server ) {
	try {
		process.kill( -server.pid, 'SIGKILL' );
	} catch {
		// already gone
	}
}

async function startServer( scratch, token ) {
	const pluginDir = join( scratch, 'plugin' );
	const muDir = join( scratch, 'mu-plugins' );
	const logDir = join( scratch, 'log' );
	mkdirSync( pluginDir, { recursive: true } );
	mkdirSync( muDir, { recursive: true } );
	mkdirSync( logDir, { recursive: true } );
	writeFileSync( join( muDir, 'qa-upgrade-helper.php' ), muPlugin( token ) );

	const port = 9400 + Math.floor( Math.random() * 500 );
	const base = `http://127.0.0.1:${ port }`;
	let log = '';
	const server = spawn(
		'npx',
		[
			'--yes',
			'@wp-playground/cli@3',
			'server',
			`--port=${ port }`,
			'--workers=1',
			`--mount=${ pluginDir }:/wordpress/wp-content/plugins/${ SLUG }`,
			`--mount=${ muDir }:/wordpress/wp-content/mu-plugins`,
			`--mount=${ CONFIG_DIR }:/qa-configs`,
			`--mount=${ logDir }:/qa-log`,
		],
		{ stdio: [ 'ignore', 'pipe', 'pipe' ], detached: true }
	);
	server.stdout.on( 'data', ( chunk ) => ( log += chunk ) );
	server.stderr.on( 'data', ( chunk ) => ( log += chunk ) );
	let exited = false;
	server.on( 'exit', () => ( exited = true ) );
	process.on( 'exit', () => stopServer( server ) );

	const deadline = Date.now() + 8 * 60 * 1000;
	while ( ! log.includes( base ) && ! /Ready|listening/i.test( log ) ) {
		if ( exited || Date.now() > deadline ) {
			throw new InfraError( `Playground server did not start.\n${ log.slice( -2000 ) }` );
		}
		await sleep( 1000 );
	}
	return { base, pluginDir, server, logFile: join( logDir, 'php.log' ) };
}

// PHP errors logged by the helper during one request: "type<TAB>message<TAB>file".
async function withErrors( ctx, request ) {
	writeFileSync( ctx.logFile, '' );
	const response = await request();
	const errors = readFileSync( ctx.logFile, 'utf8' ).split( '\n' ).filter( Boolean );
	return { response, errors };
}

// Follow redirects by hand, carrying cookies. Retries transient network errors.
async function fetchPage( base, path, { headers = {}, jar = new Map(), attempts = 3 } = {} ) {
	let lastError;
	for ( let attempt = 0; attempt < attempts; attempt++ ) {
		try {
			let target = new URL( path, base );
			for ( let hop = 0; hop < 10; hop++ ) {
				const response = await fetch( target, {
					redirect: 'manual',
					signal: AbortSignal.timeout( 180000 ),
					headers: { ...headers, cookie: [ ...jar ].map( ( [ name, value ] ) => `${ name }=${ value }` ).join( '; ' ) },
				} );
				for ( const line of response.headers.getSetCookie() ) {
					const [ pair ] = line.split( ';' );
					const [ name, ...rest ] = pair.split( '=' );
					jar.set( name.trim(), rest.join( '=' ) );
				}
				const location = response.headers.get( 'location' );
				if ( response.status >= 300 && response.status < 400 && location ) {
					target = new URL( location, target );
					continue;
				}
				return { status: response.status, url: target.href, body: await response.text() };
			}
			throw new Error( `too many redirects fetching ${ path }` );
		} catch ( error ) {
			lastError = error;
			await sleep( 2000 );
		}
	}
	throw new InfraError( `could not fetch ${ path }: ${ lastError?.message }` );
}

async function helper( ctx, action, extra = '', jar ) {
	const page = await fetchPage( ctx.base, `/?qa_upg=${ action }&t=${ ctx.token }${ extra }`, { jar } );
	try {
		if ( page.status !== 200 ) {
			throw new Error( `HTTP ${ page.status }` );
		}
		return JSON.parse( page.body );
	} catch ( error ) {
		throw new InfraError( `helper ${ action } failed (${ error.message }): ${ page.body.slice( 0, 500 ) }` );
	}
}

function pageSet( setup ) {
	const pages = [];
	const add = ( id, path, headers = {} ) => pages.push( { id, path, headers } );
	for ( const [ name, postId ] of Object.entries( setup.posts ) ) {
		add( `single:${ name }`, `/?p=${ postId }` );
	}
	add( 'page', `/?page_id=${ setup.page }` );
	add( 'home', '/' );
	add( 'category', `/?cat=${ setup.category }` );
	add( 'tag', `/?tag=${ setup.tag }` );
	add( 'search', '/?s=qatrio' );
	add( 'feed', '/?feed=rss2' );
	const longPath = `/?p=${ setup.posts.long }`;
	for ( const [ name, ua ] of Object.entries( USER_AGENTS ) ) {
		add( `ua-${ name }`, longPath, { 'user-agent': ua } );
	}
	for ( const [ name, referer ] of Object.entries( REFERERS ) ) {
		add( `ref-${ name }`, longPath, { referer } );
	}
	for ( const [ name, ip ] of Object.entries( GEO_IPS ) ) {
		add( `geo-${ name }`, longPath, { 'x-qa-remote-addr': ip } );
	}
	return pages;
}

function normalise( body, base ) {
	const host = new URL( base ).host.replace( /[.]/g, '\\.' );
	return body
		.replace( new RegExp( `https?:(?:\\\\?/){2}${ host }`, 'g' ), 'http://HOST' )
		.replace( /([?&;]|&amp;|&#038;)ver=[^"'&\s<]*/g, '' )
		.replace( /_wpnonce=[^"'&\s<]*/g, '_wpnonce=N' )
		.replace( /"nonce":"[^"]*"/g, '"nonce":"N"' );
}

function markerWindows( body ) {
	const out = [];
	const pattern = /<!--\s*QAFX:[^>]*?-->/g;
	let match;
	while ( ( match = pattern.exec( body ) ) ) {
		out.push( {
			marker: match[ 0 ].replace( /\s+/g, ' ' ),
			window: body.slice( Math.max( 0, match.index - WINDOW ), match.index + match[ 0 ].length + WINDOW ),
		} );
	}
	return out;
}

function lineDiff( a, b ) {
	const x = a.split( '\n' );
	const y = b.split( '\n' );
	const table = Array.from( { length: x.length + 1 }, () => new Array( y.length + 1 ).fill( 0 ) );
	for ( let i = x.length - 1; i >= 0; i-- ) {
		for ( let j = y.length - 1; j >= 0; j-- ) {
			table[ i ][ j ] = x[ i ] === y[ j ] ? table[ i + 1 ][ j + 1 ] + 1 : Math.max( table[ i + 1 ][ j ], table[ i ][ j + 1 ] );
		}
	}
	const lines = [];
	let i = 0;
	let j = 0;
	while ( i < x.length && j < y.length ) {
		if ( x[ i ] === y[ j ] ) {
			i++;
			j++;
		} else if ( table[ i + 1 ][ j ] >= table[ i ][ j + 1 ] ) {
			lines.push( `- ${ x[ i++ ] }` );
		} else {
			lines.push( `+ ${ y[ j++ ] }` );
		}
	}
	while ( i < x.length ) {
		lines.push( `- ${ x[ i++ ] }` );
	}
	while ( j < y.length ) {
		lines.push( `+ ${ y[ j++ ] }` );
	}
	return lines.join( '\n' );
}

const PHP_FATAL = /Fatal error|There has been a critical error/;

// Compared by type and message only: file and line move when code is refactored.
const errorKey = ( line ) => line.split( '\t' ).slice( 0, 2 ).join( ' ' );

async function capture( ctx, pages ) {
	const result = new Map();
	for ( const page of pages ) {
		const { response, errors } = await withErrors( ctx, () => fetchPage( ctx.base, page.path, { headers: page.headers } ) );
		const body = normalise( response.body, ctx.base );
		result.set( page.id, { status: response.status, body, errors, windows: markerWindows( body ) } );
	}
	return result;
}

function comparePages( before, after, failures ) {
	for ( const [ id, was ] of before ) {
		const now = after.get( id );
		for ( const [ phase, snap ] of [ [ 'before', was ], [ 'after', now ] ] ) {
			if ( snap.status !== 200 ) {
				failures.push( `${ id }: HTTP ${ snap.status } (${ phase } the swap)` );
			}
			if ( PHP_FATAL.test( snap.body ) || snap.errors.some( ( line ) => line.startsWith( 'FATAL\t' ) ) ) {
				failures.push( `${ id }: fatal error (${ phase } the swap)` );
			}
		}
		const oldErrors = new Set( was.errors.map( errorKey ) );
		for ( const line of new Set( now.errors ) ) {
			if ( ! oldErrors.has( errorKey( line ) ) ) {
				failures.push( `${ id }: new PHP error after the swap: ${ line.replace( /\t/g, ' | ' ) }` );
			}
		}

		const count = Math.max( was.windows.length, now.windows.length );
		for ( let n = 0; n < count; n++ ) {
			const a = was.windows[ n ];
			const b = now.windows[ n ];
			if ( ! a || ! b || a.marker !== b.marker || a.window !== b.window ) {
				const label = a && b && a.marker !== b.marker ? `${ a.marker } became ${ b.marker }` : ( a ?? b ).marker;
				const detail = ! a ? 'marker only present after the swap' : ! b ? 'marker missing after the swap' : lineDiff( a.window, b.window );
				failures.push( `${ id }: first differing marker #${ n + 1 } ${ label } (before ${ was.windows.length } markers, after ${ now.windows.length })\n${ detail.replace( /^/gm, '      ' ) }` );
				break;
			}
		}
	}
}

function canonical( value ) {
	if ( Array.isArray( value ) ) {
		return value.map( canonical );
	}
	if ( value && typeof value === 'object' ) {
		return Object.fromEntries( Object.keys( value ).sort().map( ( key ) => [ key, canonical( value[ key ] ) ] ) );
	}
	return value;
}

// The plugin's own upgrade routine records the new version and takes one
// "upgrade-from-<old>" settings backup. Those writes are expected; the backup
// must hold the settings exactly as they were before the update.
function optionsDiff( before, after, versions ) {
	const a = canonical( before );
	const b = canonical( after );
	const names = [ ...new Set( [ ...Object.keys( a ), ...Object.keys( b ) ] ) ].sort();
	const backupPattern = new RegExp( `^quick_adsense_settings_backup_\\d+_upgrade-from-${ versions.from.replace( /[.]/g, '\\.' ) }$` );
	const lines = [];
	const upgradeBackups = [];
	for ( const name of names ) {
		// Transients are caches (the admin visit refreshes the ads.txt check); not stored settings.
		if ( name.startsWith( '_transient_' ) ) {
			continue;
		}
		const x = JSON.stringify( a[ name ] );
		const y = JSON.stringify( b[ name ] );
		if ( x === y ) {
			continue;
		}
		if ( versions.from !== versions.to && name === 'quick_adsense_plugin_version' && b[ name ] === versions.to ) {
			continue;
		}
		if ( versions.from !== versions.to && undefined === a[ name ] && backupPattern.test( name ) ) {
			upgradeBackups.push( name );
			const kept = JSON.stringify( b[ name ]?.settings );
			if ( kept !== JSON.stringify( a.quick_adsense_settings ) ) {
				lines.push( `${ name }: the upgrade backup does not hold the pre-update settings: ${ ( kept ?? '(absent)' ).slice( 0, 160 ) }` );
			}
			continue;
		}
		if ( name === 'quick_adsense_settings_backups' ) {
			continue; // Checked below, once the upgrade backups are known.
		}
		lines.push( `${ name }: ${ ( x ?? '(absent)' ).slice( 0, 160 ) } -> ${ ( y ?? '(absent)' ).slice( 0, 160 ) }` );
	}
	if ( upgradeBackups.length > 1 ) {
		lines.push( `the update took ${ upgradeBackups.length } upgrade backups: ${ upgradeBackups.join( ', ' ) }` );
	}
	const index = JSON.stringify( b.quick_adsense_settings_backups );
	const expected = JSON.stringify( upgradeBackups.length ? [ ...( a.quick_adsense_settings_backups ?? [] ), ...upgradeBackups ] : a.quick_adsense_settings_backups );
	if ( index !== expected ) {
		lines.push( `quick_adsense_settings_backups: ${ ( JSON.stringify( a.quick_adsense_settings_backups ) ?? '(absent)' ).slice( 0, 160 ) } -> ${ ( index ?? '(absent)' ).slice( 0, 160 ) }` );
	}
	return lines;
}

async function runConfig( ctx, slug, pages, oldZip, newZip, versions ) {
	const failures = [];
	installPlugin( oldZip, ctx.pluginDir, ctx.scratch );
	await helper( ctx, 'apply', `&config=${ slug }` );
	const was = await capture( ctx, pages );
	const optionsBefore = await helper( ctx, 'options' );

	installPlugin( newZip, ctx.pluginDir, ctx.scratch );
	// A real update is followed by an admin visit, which runs the upgrade routines.
	const jar = new Map();
	await helper( ctx, 'login', '', jar );
	const { response: admin, errors: adminErrors } = await withErrors( ctx, () => fetchPage( ctx.base, '/wp-admin/admin.php?page=quick-adsense', { jar } ) );
	const adminFatal = PHP_FATAL.test( admin.body ) || adminErrors.some( ( line ) => line.startsWith( 'FATAL\t' ) );
	if ( admin.status !== 200 || ! /Quick Adsense/i.test( admin.body ) || adminFatal ) {
		failures.push( `settings page after the swap: HTTP ${ admin.status }, fatal=${ adminFatal }` );
	}
	// No baseline for the admin page, so report its plugin errors for the reviewer without failing.
	for ( const line of new Set( adminErrors ) ) {
		if ( line.split( '\t' )[ 2 ]?.startsWith( `${ SLUG }/` ) ) {
			console.log( `      note: settings page logged ${ line.replace( /\t/g, ' | ' ) }` );
		}
	}
	const optionsAfter = await helper( ctx, 'options' );
	const now = await capture( ctx, pages );

	if ( optionsBefore.version !== versions.from ) {
		throw new InfraError( `before the swap the site runs ${ optionsBefore.version }, expected ${ versions.from } (stale mount?)` );
	}
	if ( optionsAfter.version !== versions.to ) {
		throw new InfraError( `after the swap the site runs ${ optionsAfter.version }, expected ${ versions.to } (stale mount?)` );
	}
	if ( ! optionsBefore.active ) {
		throw new InfraError( 'plugin was not active before the swap' );
	}
	if ( ! optionsAfter.active ) {
		failures.push( 'plugin is no longer active after the swap' );
	}
	for ( const line of optionsDiff( optionsBefore.options, optionsAfter.options, versions ) ) {
		failures.push( `option changed by the update: ${ line }` );
	}
	comparePages( was, now, failures );
	return failures;
}

async function main() {
	const args = parseArgs( process.argv.slice( 2 ) );
	if ( ! existsSync( args.to ) ) {
		throw new InfraError( `--to zip not found: ${ args.to }` );
	}
	const oldZip = await resolveFromZip( args );
	const versions = { from: pluginVersionFromZip( oldZip ), to: pluginVersionFromZip( args.to ) };
	const configs = listConfigs( args.configs );
	const started = Date.now();

	console.log( `Upgrade regression: ${ versions.from } -> ${ versions.to } (${ args.to })` );
	console.log( 'Scope: base configs, anonymous visitors (no logged-in scenarios, no variants).' );

	const scratch = mkdtempSync( join( tmpdir(), 'qa-upgrade-' ) );
	const token = randomBytes( 12 ).toString( 'hex' );
	const { base, pluginDir, server, logFile } = await startServer( scratch, token );
	const ctx = { base, pluginDir, scratch, token, logFile };
	const results = [];
	try {
		installPlugin( oldZip, pluginDir, scratch );
		const setup = await helper( ctx, 'setup' );
		const activation = await helper( ctx, 'activate' );
		if ( ! activation.ok ) {
			throw new InfraError( `could not activate the previous release: ${ activation.error }` );
		}
		const pages = pageSet( setup );
		console.log( `Pages per config: ${ pages.length }; configs: ${ configs.length }\n` );

		for ( const slug of configs ) {
			const t0 = Date.now();
			const failures = await runConfig( ctx, slug, pages, oldZip, args.to, versions );
			results.push( { slug, failures } );
			console.log( `${ failures.length ? 'FAIL' : 'PASS' }  ${ slug }  (${ Math.round( ( Date.now() - t0 ) / 1000 ) } s)` );
			for ( const failure of failures.slice( 0, 6 ) ) {
				console.log( `      ${ failure.replace( /\n/g, '\n      ' ) }` );
			}
			if ( failures.length > 6 ) {
				console.log( `      ... and ${ failures.length - 6 } more` );
			}
		}
	} finally {
		stopServer( server );
		if ( args.keep ) {
			console.log( `\nKept scratch dir: ${ scratch }` );
		} else {
			rmSync( scratch, { recursive: true, force: true } );
		}
	}

	const failed = results.filter( ( result ) => result.failures.length );
	const seconds = Math.round( ( Date.now() - started ) / 1000 );
	console.log( `\n${ results.length - failed.length }/${ results.length } configs passed in ${ seconds } s` );
	if ( args.expectFail ) {
		if ( failed.length ) {
			console.log( `Expected failure detected in: ${ failed.map( ( result ) => result.slug.slice( 0, 2 ) ).join( ', ' ) }` );
			return 0;
		}
		console.log( 'Expected the run to fail, but every config passed.' );
		return 1;
	}
	return failed.length ? 1 : 0;
}

main().then(
	( code ) => process.exit( code ),
	( error ) => {
		console.error( `Upgrade regression error: ${ error.message }` );
		process.exit( 2 );
	}
);
