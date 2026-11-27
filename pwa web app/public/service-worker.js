/* BookMyStudio PWA worker. User and transaction responses are never cached. */
'use strict';

const VERSION = 'bms-pwa-v1';
const SHELL_CACHE = `${VERSION}-shell`;
const ASSET_CACHE = `${VERSION}-assets`;
const IMAGE_CACHE = `${VERSION}-images`;
const OFFLINE_URL = '/offline.html';
const SHELL_URLS = [OFFLINE_URL, '/images/bookmystudio-logo-auth-original-colors.png'];
const MAX_IMAGES = 60;
const PRIVATE_PATH = /^\/(?:login|logout|register|forgot-password|auth|user|owner|admin|booking|api|analytics|wishlist|favorites|profile|account|cart|checkout|payment)(?:\/|$)/i;

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(SHELL_CACHE).then((cache) => cache.addAll(SHELL_URLS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('bms-pwa-') && ![SHELL_CACHE, ASSET_CACHE, IMAGE_CACHE].includes(key)).map((key) => caches.delete(key)))).then(() => self.clients.claim()));
});

async function trimImages(cache) {
  const keys = await cache.keys();
  await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_IMAGES)).map((key) => cache.delete(key)));
}

function safeResponse(response) {
  if (!response || !response.ok || response.type === 'opaque') return false;
  const cacheControl = response.headers.get('Cache-Control') || '';
  return !/private|no-store/i.test(cacheControl) && !response.headers.has('Set-Cookie');
}

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET' || request.headers.has('Authorization')) return;
  const url = new URL(request.url);
  const localRequest = url.origin === self.location.origin;
  const trustedAssetHost = ['fonts.googleapis.com', 'fonts.gstatic.com', 'cdn.jsdelivr.net'].includes(url.hostname);
  if (!localRequest && !trustedAssetHost) return;

  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(async () => (await caches.match(OFFLINE_URL)) || Response.error()));
    return;
  }
  if (PRIVATE_PATH.test(url.pathname) || /\.(?:php)(?:\/|$)/i.test(url.pathname)) return;

  if (request.destination === 'image' && (/\/images\//.test(url.pathname) || /\/uploads\//.test(url.pathname))) {
    event.respondWith((async () => {
      const cache = await caches.open(IMAGE_CACHE);
      const cached = await cache.match(request) || await (await caches.open(SHELL_CACHE)).match(request);
      const update = fetch(request).then(async (response) => { if (safeResponse(response)) { await cache.put(request, response.clone()); await trimImages(cache); } return response; });
      if (cached) { event.waitUntil(update.catch(() => {})); return cached; }
      try { return await update; } catch (_) { return Response.error(); }
    })());
    return;
  }

  if (request.destination === 'style' || request.destination === 'script' || request.destination === 'font') {
    event.respondWith((async () => {
      const cache = await caches.open(ASSET_CACHE);
      const cached = await cache.match(request);
      if (cached) return cached;
      const response = await fetch(request);
      if (safeResponse(response)) await cache.put(request, response.clone());
      return response;
    })());
  }
});
