# Quick AdSense characterization tests

Run the dependency-free compatibility suite from the plugin directory:

```sh
php tests/characterization.php
```

It executes the plugin's real settings-control and frontend rendering code with a
minimal WordPress shim. The shim deliberately treats the representative
compatible payload as KSES-safe: this suite characterizes plugin flow and payload
fidelity, not WordPress core sanitization.
HTML, JavaScript, quotes, and backslashes through the header, footer, quicktag,
automatic insertion, and widget paths.

## User-config regression suite (R00)

Twenty realistic site configurations are run through the plugin and compared
with golden-master snapshots taken on v2.9.4:

```sh
composer test:configs   # or: bin/test-user-configs.sh
```

It installs a throwaway WordPress core into `.cache/wp-core/` and never touches
the real site. See [user-configs/README.md](user-configs/README.md) for the
config format, the coverage table and the snapshot policy.

## Upgrade-path regression (R03)

Installs the previous release in a throwaway Playground site, applies each user
config, swaps in a new build and checks that the ad markup (QAFX markers), page
health and stored options are unchanged. Needs Node 22+ and network access.

```sh
bash bin/build-release.sh /tmp/qa-build
node scripts/upgrade-regression.mjs --from 2.11.0 --to /tmp/qa-build/quick-adsense-<version>.zip
# options: --from-zip <old.zip>, --configs 05,12, --keep, --expect-fail
```

The old release is cached in `.cache/upgrade-regression/`. The full run takes
about 12 minutes; `--expect-fail` inverts the exit code (used to prove the check
can fail). Base configs and anonymous visitors only; no variants.

In CI it runs on pull requests that change shipped code (`includes/`, `assets/`,
`quick-adsense.php`, the user configs or this script), split into four parallel
jobs. The **Upgrade-path gate** check passes when they pass or were skipped; make
it a required check for `main`. It does not run on pushes to `main` or on tags.
