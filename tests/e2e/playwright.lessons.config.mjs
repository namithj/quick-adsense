import { defineConfig } from '@playwright/test';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import { mkdirSync, writeFileSync } from 'node:fs';
import { createLessonsBlueprint } from './lessons/blueprint.mjs';

// Regenerates the website lesson screenshots (.website/public/assets/images/lessons/*.webp).
// Run with `npm run lesson-assets`; reuses the wp.org demo site (tests/e2e/wporg/seed.php).
const here = dirname( fileURLToPath( import.meta.url ) );
const pluginDir = resolve( here, '../..' );
const port = Number( process.env.QA_LESSONS_PORT || 9479 );
const baseURL = `http://127.0.0.1:${ port }`;

const blueprintPath = resolve( here, 'test-results/lessons-blueprint.json' );
mkdirSync( dirname( blueprintPath ), { recursive: true } );
writeFileSync( blueprintPath, JSON.stringify( createLessonsBlueprint(), null, 2 ) );

export default defineConfig( {
	testDir: './lessons',
	testMatch: /\.spec\.mjs$/,
	outputDir: './test-results/lessons',
	timeout: 180_000,
	workers: 1,
	fullyParallel: false,
	reporter: 'list',
	use: { baseURL },
	projects: [ { name: 'chromium', use: { browserName: 'chromium' } } ],
	webServer: {
		command: [
			'npx wp-playground-cli server',
			`--port=${ port }`,
			'--login',
			'--php=8.2',
			`--mount=${ pluginDir }:/wordpress/wp-content/plugins/quick-adsense`,
			`--blueprint=${ blueprintPath }`,
		].join( ' ' ),
		url: `${ baseURL }/wp-includes/images/blank.gif`,
		timeout: 8 * 60_000,
		reuseExistingServer: Boolean( process.env.LESSONS_REUSE ),
		stdout: 'ignore',
		stderr: 'pipe',
	},
} );
