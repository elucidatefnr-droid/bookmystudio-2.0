# BookMyStudio PWA deployment

The PWA files live in the existing PHP application's `public/` directory. This project is a custom PHP application rather than a Laravel installation; no framework or package changes are required.

## Hostinger deployment

1. Deploy the updated application, including `public/manifest.webmanifest`, `public/service-worker.js`, `public/offline.html`, the new files in `public/css`, `public/js`, and `public/images`, plus the updated layouts and `public/.htaccess`.
2. Set `APP_URL=https://bookmystudio.co` in the production environment, with the canonical HTTPS origin and no trailing slash. The site's root `.htaccess` forwards requests to `public/`; keep the domain pointed at this existing project root (or configure the web root to `public/` if that is how the Hostinger site is already deployed).
3. Confirm HTTPS works and that these URLs are served directly: `/manifest.webmanifest` (`application/manifest+json`), `/service-worker.js` (JavaScript), `/offline.html`, and `/images/icon-192.png`, `/images/icon-512.png`, `/images/icon-maskable-512.png`.
4. Open the site in a supported browser and inspect DevTools > Application (or equivalent) for a valid manifest and an active root-scoped service worker. The previous worker was a no-op at the same URL; the browser should update it automatically. If a device still shows stale behavior, unregister the old worker once and reload.
5. After changing the worker's caching rules, increment `VERSION` in `public/service-worker.js`. For the install UI assets, increment the `v=` query value in the shared layouts when deploying a breaking update.

## What the worker stores

- Versioned local and approved CDN CSS, JavaScript, and font assets use cache-first behavior.
- Public images use stale-while-revalidate behavior with a 60-image limit.
- Navigation is network-first and falls back to the static offline page. Navigation HTML itself is never written to Cache Storage because this application renders session and CSRF data into HTML.
- Booking, authentication, user, owner, admin, API, analytics, and other private paths are never placed in Cache Storage. Booking and API requests also remain network-only.
- Push subscriptions and notification sending are not configured.

## Verification limits

The implementation was checked locally for PHP and JavaScript syntax, valid manifest JSON, icon dimensions, and whitespace errors. Browser install prompts, offline navigation on devices, Google sign-in, bookings, Hostinger response headers, and Lighthouse were not run in this workspace; verify these against the live HTTPS deployment before announcing device support.
