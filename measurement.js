/* SPDX-License-Identifier: GPL-2.0-or-later */
(() => {
  'use strict';
  const script = document.currentScript;
  const installation = script?.dataset.pytaroInstallation;
  const validToken = value => typeof value === 'string' && /^[A-Za-z0-9_-]{43}$/.test(value);
  if (!validToken(installation) || location.protocol !== 'https:' || window.pytaroCommerceReady) return;
  window.pytaroCommerceReady = true;
  window.pytaroWooEventsLoaded = true;

  const app = 'https://app.pytaro.com';
  const storageKey = 'pytaro.sales.v1';
  const flag = '__Host-pytaro_measure';
  const maxAge = 24 * 60 * 60 * 1000;
  const frames = new Set();
  let timer, cartThisTurn = false, receiptChecked = false;

  // This determines whether the widget can offer an opt-in. It never grants one.
  function privacyPermission() {
    try {
      if (navigator.globalPrivacyControl === true || navigator.doNotTrack === '1') return false;
      if (window.waitfor_consent_hook && typeof window.wp_consent_type === 'undefined') return null;
      return typeof window.wp_has_consent !== 'function' || window.wp_has_consent('statistics') === true;
    } catch {
      return null;
    }
  }

  // PHP only needs to know whether to skip collecting local purchase data.
  // No identifier goes in this cookie and the original deadline never moves.
  function markConsent(expires = 0) {
    const seconds = Math.max(0, Math.floor(Math.min(maxAge, expires - Date.now()) / 1000));
    try {
      const present = document.cookie.split(';').some(c => c.trim() === flag + '=1');
      if (seconds || present) {
        document.cookie = flag + '=' + (seconds ? '1' : '') +
          '; Max-Age=' + seconds + '; Path=/; Secure; SameSite=Lax';
      }
    } catch { /* The chat remains available when cookies are disabled. */ }
  }

  function readGrant() {
    try {
      const entry = JSON.parse(localStorage.getItem(storageKey) || 'null');
      if (!entry || entry.token !== installation) return null;
      const now = Date.now();
      if (validToken(entry.ticket) && Number.isSafeInteger(entry.since) && entry.since > 0 &&
          entry.since <= now + 60000 && Number.isSafeInteger(entry.expires) &&
          entry.expires > now && entry.expires - entry.since <= maxAge + 60000) return entry;
      localStorage.removeItem(storageKey);
    } catch { /* Storage denied or unavailable. */ }
    return null;
  }

  function send(entry, type, fields = {}) {
    try {
      fetch(app + '/widget/' + installation + '/chat', {
        method: 'POST', mode: 'no-cors', credentials: 'omit', referrerPolicy: 'strict-origin', keepalive: true,
        body: JSON.stringify({ action: 'storefront-event', platform: 'woo', ticket: entry.ticket, type, ...fields }),
      }).catch(() => {});
    } catch { /* Measurement must not interfere with checkout. */ }
  }

  function clearGrant() {
    try { localStorage.removeItem(storageKey); } catch { /* no usable storage */ }
    markConsent();
  }

  function currentGrant() {
    const allowed = privacyPermission();
    const entry = readGrant();
    if (entry && allowed === false) {
      clearGrant();
      send(entry, 'revoke');
    }
    return allowed === true ? entry : null;
  }

  function frameMatches(source) {
    const host = document.querySelector('[data-pytaro-embed="' + installation + '"]');
    const frame = host?.shadowRoot?.querySelector('iframe');
    const fallback = document.querySelector('#pytaro-woocommerce-widget-fallback iframe');
    const expected = app + '/widget/' + installation;
    return [frame, fallback].some(item => item && item.contentWindow === source &&
      [expected, expected + '?storelang=pl', expected + '?storelang=en'].includes(item.src));
  }

  function cartAdded() {
    // Several Blocks bridges may translate the same jQuery success synchronously.
    if (cartThisTurn) return;
    const entry = currentGrant();
    if (!entry || typeof window.crypto?.randomUUID !== 'function') return;
    cartThisTurn = true;
    setTimeout(() => { cartThisTurn = false; }, 0);
    send(entry, 'cart', { eventId: window.crypto.randomUUID() });
  }

  function receipt(entry) {
    if (receiptChecked) return;
    receiptChecked = true;
    const data = script.dataset;
    const inWindow = ms => Number.isSafeInteger(ms) && ms > 0 && ms + 999 >= entry.since && ms <= Date.now() + 60000;
    if (inWindow(Number(data.pytaroCart))) cartAdded();
    if (!inWindow(Number(data.pytaroCreated))) return;
    const { pytaroOrder: orderKey, pytaroAmount: amount, pytaroCurrency: currency } = data;
    if (/^[a-f0-9]{64}$/.test(orderKey || '') && /^(0|[1-9][0-9]{0,8})\.[0-9]{2,3}$/.test(amount || '')
        && /^[A-Z]{3}$/.test(currency || '')) {
      send(entry, 'purchase', { orderKey, amount, currency });
    }
  }

  function refresh() {
    const entry = currentGrant();
    clearTimeout(timer);
    if (entry) {
      markConsent(entry.expires);
      timer = setTimeout(refresh, Math.max(1, entry.expires - Date.now() + 5));
      if (!entry.wooReady) {
        send(entry, 'ready');
        try {
          if (readGrant()?.ticket === entry.ticket) {
            localStorage.setItem(storageKey, JSON.stringify({ ...entry, wooReady: true }));
          }
        } catch { /* Server also deduplicates ready signals. */ }
      }
      receipt(entry);
    } else if (!readGrant()) {
      markConsent();
    }
    for (const frame of frames) {
      if (!frameMatches(frame)) {
        frames.delete(frame);
        continue;
      }
      frame.postMessage({
        type: 'pytaro:sales-status', allowed: privacyPermission() === true,
        active: entry?.ticket || null, expires: entry?.expires || 0,
      }, app);
    }
  }

  window.addEventListener('message', event => {
    const data = event.data;
    if (event.origin !== app || data?.widget !== installation || !event.source || !frameMatches(event.source)) return;
    if (data.type === 'pytaro:sales-init') {
      frames.add(event.source);
      refresh();
      return;
    }
    if (!frames.has(event.source) || !validToken(data.ticket)) return;
    if (data.type === 'pytaro:sales-stop') {
      // The widget also sends the authenticated revocation to Pytaro.
      if (readGrant()?.ticket === data.ticket) clearGrant();
      refresh();
      return;
    }
    const now = Date.now();
    if (data.type !== 'pytaro:sales-start' || !Number.isSafeInteger(data.expires) ||
        data.expires <= now || data.expires > now + maxAge + 60000) return;
    const entry = { token: installation, ticket: data.ticket, since: now, expires: Math.min(data.expires, now + maxAge) };
    if (privacyPermission() === true) {
      try { localStorage.setItem(storageKey, JSON.stringify(entry)); } catch { /* fail closed */ }
    }
    if (readGrant()?.ticket !== entry.ticket) send(entry, 'revoke');
    refresh();
  });
  window.addEventListener('storage', event => {
    if (event.key === storageKey || event.key === null) refresh();
  });
  window.addEventListener('pageshow', refresh);
  document.addEventListener('wp_consent_type_defined', refresh);
  document.addEventListener('wp_listen_for_consent_change', refresh);
  document.body.addEventListener('wc-blocks_added_to_cart', cartAdded);
  if (typeof window.jQuery === 'function') window.jQuery(document.body).on('added_to_cart.pytaroSales', cartAdded);
  refresh();
})();
