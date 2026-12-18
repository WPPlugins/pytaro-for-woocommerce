/* SPDX-License-Identifier: GPL-2.0-or-later */
(() => {
  const script = document.currentScript;
  if (!script?.dataset.pytaroWidget) return;

  let frameUrl;
  try {
    frameUrl = new URL(script.dataset.pytaroWidget);
    const serviceOrigins = ['https://app.pytaro.com', 'https://pilot.pytaro.com'];
    if (!serviceOrigins.includes(frameUrl.origin) || frameUrl.username || frameUrl.password ||
      frameUrl.search || frameUrl.hash || !/^\/widget\/[A-Za-z0-9_-]{43}$/.test(frameUrl.pathname)) return;
  } catch {
    return;
  }

  function mount() {
    const token = frameUrl.pathname.slice('/widget/'.length);
    if (document.querySelector('[data-pytaro-embed="' + token + '"]')) return;
    const fallbackId = script.dataset.pytaroFallback;
    const fallback = fallbackId ? document.getElementById(fallbackId) : null;

    const host = document.createElement('div');
    host.dataset.pytaroEmbed = token;
    host.hidden = Boolean(fallback);
    // Storefront themes can hide light DOM div:empty even when the shadow tree has content.
    // rem inside the shadow tree follows the shop theme. Keep the original 16px scale.
    Object.assign(host.style, {
      display: fallback ? 'none' : 'block', position: 'fixed', bottom: '16px', right: '16px', zIndex: '1000',
    });
    const layer = host.attachShadow({ mode: 'open' });

    const launcher = document.createElement('button');
    launcher.type = 'button';
    launcher.textContent = script.dataset.pytaroOpenLabel || 'Ask the shop';
    launcher.setAttribute('aria-expanded', 'false');
    Object.assign(launcher.style, {
      display: 'block', boxSizing: 'border-box', maxWidth: 'min(272px, calc(100vw - 32px))', minHeight: '44px',
      padding: '9.28px 14.4px', border: '1px solid transparent', borderRadius: '11.52px',
      backgroundColor: '#17624f', color: '#ffffff', cursor: 'pointer', textAlign: 'start',
      font: '600 14.4px system-ui, sans-serif', overflowWrap: 'anywhere',
    });

    const panel = document.createElement('section');
    panel.id = 'pytaro-chat-' + token;
    panel.setAttribute('aria-label', script.dataset.pytaroChatLabel || 'Pytaro AI assistant');
    panel.hidden = true;
    Object.assign(panel.style, {
      display: 'none', position: 'absolute', bottom: 'calc(100% + 8px)', right: '0',
      width: 'min(384px, calc(100vw - 32px))', flexDirection: 'column', gap: '4px',
      // Reserve the real launcher height when a long label wraps on a narrow screen.
      maxHeight: window.CSS?.supports?.('height', '100dvh') ? 'calc(100dvh - 100% - 28px)' : 'calc(100vh - 100% - 28px)',
    });
    launcher.setAttribute('aria-controls', panel.id);

    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = script.dataset.pytaroCloseLabel || 'Close chat';
    Object.assign(close.style, {
      alignSelf: 'flex-end', flexShrink: '0', boxSizing: 'border-box', backgroundColor: '#ffffff', color: '#122234', border: '1px solid #a7bfb3',
      borderRadius: '7.2px', minHeight: '36px', padding: '4.8px 9.6px', cursor: 'pointer',
      font: '600 12.8px system-ui, sans-serif',
    });

    const frame = document.createElement('iframe');
    frame.title = panel.getAttribute('aria-label');
    frame.referrerPolicy = 'strict-origin';
    frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox');
    Object.assign(frame.style, {
      display: 'block', width: '100%', minHeight: '0', height: 'min(560px, calc(100vh - 112px))',
      maxHeight: 'calc(100dvh - 112px)', border: '0', borderRadius: '16px',
      boxShadow: '0 8px 22.4px #12223430',
    });

    function setOpen(open) {
      panel.hidden = !open;
      panel.style.display = open ? 'flex' : 'none';
      launcher.setAttribute('aria-expanded', String(open));
      (open ? close : launcher).focus();
    }

    launcher.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));
    layer.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape' || panel.hidden) return;
      event.preventDefault();
      setOpen(false);
    });

    window.addEventListener('message', (event) => {
      if (event.origin !== frameUrl.origin || event.source !== frame.contentWindow) return;
      const settings = event.data;
      if (settings?.type === 'pytaro:close') {
        if (!panel.hidden) setOpen(false);
        return;
      }
      if (settings?.type !== 'pytaro:appearance') return;
      if (settings.uiLanguage === 'pl' || settings.uiLanguage === 'en') {
        close.textContent = settings.uiLanguage === 'pl' ? 'Zamknij czat' : 'Close chat';
      }
      if (typeof settings.launcherLabel === 'string' && settings.launcherLabel.trim()) {
        launcher.textContent = settings.launcherLabel.trim().slice(0, 80);
      }
      if (typeof settings.assistantName === 'string' && settings.assistantName.trim()) {
        frame.title = settings.assistantName.trim().slice(0, 100);
      }
      if (typeof settings.widgetAccent === 'string' && /^#[\da-f]{6}$/i.test(settings.widgetAccent) &&
          ['#000000', '#ffffff'].includes(settings.foreground)) {
        launcher.style.backgroundColor = settings.widgetAccent;
        launcher.style.color = settings.foreground;
      }
      const left = settings.widgetPosition === 'left';
      host.style.left = left ? '16px' : '';
      host.style.right = left ? '' : '16px';
      panel.style.left = left ? '0' : '';
      panel.style.right = left ? '' : '0';
      if (fallback) fallback.hidden = true;
      host.hidden = false;
      host.style.display = 'block';
    });

    panel.append(close, frame);
    layer.append(panel, launcher);
    const locale = script.dataset.pytaroLanguage;
    if (locale === 'en' || locale === 'pl') frameUrl.searchParams.set('storelang', locale);
    frame.src = frameUrl.href;
    document.body.append(host);
  }

  if (document.body) mount();
  else document.addEventListener('DOMContentLoaded', mount, { once: true });
})();
