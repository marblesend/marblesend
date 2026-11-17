# alpine.min.js (vendored)

Alpine.js 3.14.9, official CDN build (`cdn.min.js` — includes the core bundle
plus `x-data`/`x-show`/etc. via auto-registered directives, no separate
plugin build step needed).

Source: https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js

Fetched once and committed here — not loaded from a CDN at runtime
(no new runtime dependency beyond PHPMailer + Alpine +
pre-built Tailwind; also keeps the app fully self-hosted, no third-party
script load on every page view).

To upgrade: download the new tagged version's `dist/cdn.min.js`, replace
`alpine.min.js`, update the version number above.
