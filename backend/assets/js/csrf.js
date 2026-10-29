/**
 * CSRF token bridge for the server-rendered PHP pages.
 *
 * The SPA has its own interceptor (src/api/client.ts). The legacy pages have
 * ~250 inline fetch() calls and ~100 plain POST forms, all written before the
 * API required a token. Editing every call site would be a large, risky sweep,
 * so the token is attached once, here:
 *
 *   - window.GIRA_CSRF_TOKEN is printed by includes/header.php or the page head;
 *   - fetch() and XMLHttpRequest get X-CSRF-Token on same-origin writes;
 *   - POST forms get a hidden _csrf field, including forms created later, via
 *     a capture-phase submit listener.
 *
 * Pages that do not load this file keep working for reads; only their writes
 * are refused by the server, which is the intended failure mode.
 */
(function () {
  'use strict';

  var MUTATING = ['POST', 'PUT', 'PATCH', 'DELETE'];
  var FIELD = '_csrf';
  var HEADER = 'X-CSRF-Token';

  function token() {
    if (typeof window.GIRA_CSRF_TOKEN === 'string' && window.GIRA_CSRF_TOKEN) {
      return window.GIRA_CSRF_TOKEN;
    }
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function sameOrigin(url) {
    if (!url) return true;
    if (url.charAt(0) === '/') return url.charAt(1) !== '/';
    try {
      return new URL(url, window.location.href).origin === window.location.origin;
    } catch (e) {
      return false;
    }
  }

  function needsToken(url, method) {
    return MUTATING.indexOf(String(method || 'GET').toUpperCase()) !== -1 && sameOrigin(url);
  }

  function withHeader(headers, value) {
    if (headers instanceof Headers) {
      headers.set(HEADER, value);
      return headers;
    }
    if (Array.isArray(headers)) {
      headers.push([HEADER, value]);
      return headers;
    }
    var out = Object.assign({}, headers || {});
    out[HEADER] = value;
    return out;
  }

  // --- fetch ---------------------------------------------------------------
  if (typeof window.fetch === 'function') {
    var nativeFetch = window.fetch.bind(window);

    window.fetch = function (input, init) {
      var url = typeof input === 'string' ? input : (input && input.url) || '';
      var method = (init && init.method) || (input && input.method) || 'GET';
      var value = token();

      if (value && needsToken(url, method)) {
        init = Object.assign({}, init || {});
        init.headers = withHeader(init.headers || (input instanceof Request ? input.headers : undefined), value);
      }

      return nativeFetch(input, init);
    };
  }

  // --- XMLHttpRequest ------------------------------------------------------
  if (window.XMLHttpRequest && XMLHttpRequest.prototype) {
    var open = XMLHttpRequest.prototype.open;
    var send = XMLHttpRequest.prototype.send;

    XMLHttpRequest.prototype.open = function (method, url) {
      this.__giraMethod = method;
      this.__giraUrl = url;
      return open.apply(this, arguments);
    };

    XMLHttpRequest.prototype.send = function () {
      var value = token();
      if (value && needsToken(this.__giraUrl, this.__giraMethod)) {
        try {
          this.setRequestHeader(HEADER, value);
        } catch (e) {
          // Already sent or forbidden header; the server will answer 403.
        }
      }
      return send.apply(this, arguments);
    };
  }

  // --- forms ---------------------------------------------------------------
  function inject(form) {
    if (!form || form.tagName !== 'FORM') return;
    if (String(form.getAttribute('method') || 'GET').toUpperCase() !== 'POST') return;
    if (form.querySelector('input[name="' + FIELD + '"], input[name="csrf_token"]')) return;

    var value = token();
    if (!value) return;

    var field = document.createElement('input');
    field.type = 'hidden';
    field.name = FIELD;
    field.value = value;
    form.appendChild(field);
  }

  function injectAll() {
    var forms = document.querySelectorAll('form');
    for (var i = 0; i < forms.length; i++) inject(forms[i]);
  }

  // Capture phase: catches forms added by scripts after load, too.
  document.addEventListener('submit', function (event) {
    inject(event.target);
  }, true);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', injectAll);
  } else {
    injectAll();
  }
}());
