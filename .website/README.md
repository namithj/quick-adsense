# Quick Adsense website

The site uses plain HTML and CSS. The contact form has a small browser script and a TypeScript Worker endpoint. All other public routes are static Workers assets.

## Working on a milestone

At kickoff, review the planned plugin changes against the homepage, lessons, screenshots, and PHP reference links. Include any needed website updates in the same milestone. Teach features that will ship with the release and use the labels readers see in WordPress. Regenerate the lesson screenshots from the seeded WordPress Playground (sample ad code and IDs only) with `npm run lesson-assets --prefix tests/e2e` from the plugin root; it rewrites the WebPs in `public/assets/images/lessons/` (needs `npm ci --prefix .website` for `sharp`). Set the plugin header version to the release first if an image shows it. Keep the written steps complete, and include descriptive alt text, a caption, and a full-size link.

- `public/index.html` is the marketing homepage.
- `public/how-to/index.html` is the course. The build publishes each lesson under `/learn/` and keeps the full course at `/how-to/`. Add lessons to both the outline and the body of the course, and keep existing anchors stable.
- `public/docs/` holds the developer overview and the WordPress hooks guide. phpDocumentor builds the API under `/docs/api/` from the first-party PHP files, excluding bundled libraries and presentation templates.
- `.phpdoc/template/` holds PHP reference templates and the header and footer shared by every page. `public/assets/css/site.css` supplies the visual tokens and `php-reference.css` adapts the API layout.
- `public/changelog/` uses the Changelog section in the plugin's `readme.txt`. The build also generates `sitemap.xml` and `robots.txt` for `quickadsense.com`. Keep `public/privacy/` in sync if hosting or contact data handling changes.
- `public/contact/` and `worker/contact.ts` contain the contact form and its endpoint.

## Local preview

Use Node 22.18 or newer and PHP 8.2 or newer with the DOM, filter, iconv, mbstring, Phar and XML extensions. From the plugin root run:

```sh
npm ci --prefix .website
npm run build --prefix .website
npm test --prefix .website
npm run dev --prefix .website
```

Open the URL printed by Wrangler. Restart after editing static source so the build copies the changes and regenerates the PHP reference. The build downloads a checksum-pinned phpDocumentor PHAR on its first run. The tests verify the built pages, lesson screenshots, and mocked Resend delivery. When reviewing accessibility, check the rendered pages at desktop and 320-pixel widths and use the keyboard to test skip links, lesson controls, API search, and the contact form. Submissions in a local preview require local delivery credentials for real mail.

## DDEV preview

In the Quick Adsense DDEV project, open [quickadsense-website.ddev.site](https://quickadsense-website.ddev.site/). After the hostname is first added, run `ddev restart` from the host project directory. On each project start, DDEV builds the site and starts Wrangler alongside WordPress.

After changing the website or PHP reference source, rebuild and restart the preview by running `ddev exec supervisorctl restart webextradaemons:website-preview` from the host.

## Release setup

The tagged [Release workflow](../.github/workflows/release.yml) deploys the site to Cloudflare Workers after the GitHub plugin release is built, using the same version-synced commit. The Worker is named `quick-adsense-website`. Cloudflare and contact credentials are supplied as GitHub repository secrets.

| Secret | Value |
| --- | --- |
| `CLOUDFLARE_ACCOUNT_ID` | Cloudflare account ID for the Worker. |
| `CLOUDFLARE_API_TOKEN` | Token with Workers Scripts Edit for that account. |
| `RESEND_API_KEY` | Sending key for the domain verified in Resend. |
| `CONTACT_FROM` | Sender address on the verified domain, optionally in `Quick Adsense <address>` format. |
| `CONTACT_TO` | Maintainer inbox that receives contact messages. |

Enable the account's `workers.dev` subdomain before the first deploy. Use the hostname printed by Wrangler to confirm the release, then attach the production hostname as a Workers custom domain when ready. Send a test message on the production hostname and confirm the destination inbox and Reply-To address. For a local delivery test, set the last three values in the ignored `.website/.dev.vars` as `NAME=value` lines.
