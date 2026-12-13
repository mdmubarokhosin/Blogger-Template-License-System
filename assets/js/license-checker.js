/*!
 * ============================================================
 * BTL License Checker v2.0 (Production)
 * Blogger Template Protection — ক্লায়েন্ট সাইড লাইসেন্স চেকার
 *
 * ব্লগার টেমপ্লেটের </body> এর আগে বসান:
 *
 *   <script>window.BTL_CONFIG = {
 *     apiUrl: "https://your-panel.com/api/",   // প্যানেল API URL
 *     checkerKey: "ck_xxxxxx...",              // Admin → Themes থেকে
 *     themeSlug: "your-theme-slug",
 *     useFirebase: false,                      // দ্রুত RTDB ভেরিফিকেশন (অপশনাল)
 *     firebaseConfig: { databaseURL: "https://....firebaseio.com" },
 *     failMode: "closed",                      // "closed" = সার্ভার ডাউন হলে সাইট লক থাকবে (নিরাপদ)
 *     blogId: ""                               // ব্লগার হলে data:blog.blogId দিন
 *   };</script>
 *   <script src="https://your-panel.com/assets/js/license-checker.js"></script>
 *
 * ফ্লো: hostname নিয়ে লাইসেন্স যাচাই → সক্রিয় না হলে সাইট লুকিয়ে
 * অ্যাক্টিভেশন পেজ দেখায় (কী এন্ট্রি / সাপোর্ট ফর্ম / ownpay পেমেন্ট)।
 * ============================================================
 */
(function () {
  'use strict';

  var CFG = window.BTL_CONFIG || {};
  var API = String(CFG.apiUrl || '').replace(/\/+$/, '') + '/';
  var CK  = String(CFG.checkerKey || '');
  var VER = '2.1.0';
  var FAIL_OPEN = String(CFG.failMode || 'closed') === 'open';
  var RTDB = (CFG.firebaseConfig && CFG.firebaseConfig.databaseURL) ? String(CFG.firebaseConfig.databaseURL).replace(/\/+$/, '') : '';
  var USE_FB = !!CFG.useFirebase && !!RTDB;

  function log() {
    if (!CFG.debug) return;
    try { console.log.apply(console, ['[BTL]'].concat([].slice.call(arguments))); } catch (e) {}
  }

  /* ---------------- সাইট তৎক্ষণাৎ লক (কনটেন্ট ফ্ল্যাশ আটকায়) ---------------- */
  var lockStyle = document.createElement('style');
  lockStyle.setAttribute('data-btl', 'lock');
  lockStyle.textContent = 'html.btl-lock{background:#eef1f8!important}html.btl-lock body>*:not(#btl-root){display:none!important;visibility:hidden!important}html.btl-lock body{margin:0!important;overflow:hidden!important;height:100vh!important}';
  (document.head || document.documentElement).appendChild(lockStyle);
  document.documentElement.classList.add('btl-lock');
  if (document.readyState !== 'loading') document.body && document.body.classList.add('btl-lock');
  else document.addEventListener('DOMContentLoaded', function () { document.body.classList.add('btl-lock'); });

  function hostname() {
    return String(location.hostname || '').toLowerCase().replace(/^www\./, '');
  }

  /* ---------------- JSONP (GET) — CORS ছাড়াই সব ব্রাউজারে চলে ---------------- */
  function jsonp(url, timeoutMs) {
    return new Promise(function (resolve, reject) {
      var cb = 'btlcb_' + Date.now() + '_' + Math.floor(Math.random() * 100000);
      var s = document.createElement('script');
      var done = false;
      var timer = setTimeout(function () { if (!done) { done = true; cleanup(); reject(new Error('timeout')); } }, timeoutMs || 15000);
      function cleanup() {
        clearTimeout(timer);
        try { delete window[cb]; } catch (e) { window[cb] = undefined; }
        if (s.parentNode) s.parentNode.removeChild(s);
      }
      window[cb] = function (data) { if (!done) { done = true; cleanup(); resolve(data); } };
      s.onerror = function () { if (!done) { done = true; cleanup(); reject(new Error('network')); } };
      s.src = url + (url.indexOf('?') > -1 ? '&' : '?') + 'callback=' + cb;
      (document.head || document.documentElement).appendChild(s);
    });
  }

  /* ---------------- POST (fetch → XHR fallback) ---------------- */
  function post(path, data) {
    var url = API + path;
    var body = JSON.stringify(data || {});
    function parse(xhr) {
      try { return JSON.parse(xhr.responseText); } catch (e) { return { ok: false, error: 'invalid response' }; }
    }
    return new Promise(function (resolve, reject) {
      if (typeof fetch === 'function') {
        fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body })
          .then(function (r) { return r.json(); })
          .then(resolve, reject);
      } else {
        var x = new XMLHttpRequest();
        x.open('POST', url, true);
        x.setRequestHeader('Content-Type', 'application/json');
        x.timeout = 15000;
        x.onload = function () { resolve(parse(x)); };
        x.onerror = function () { reject(new Error('network')); };
        x.ontimeout = function () { reject(new Error('timeout')); };
        x.send(body);
      }
    });
  }

  /* ---------------- সাইট ইনফো অটো-সংগ্রহ ---------------- */
  function siteInfo() {
    return {
      key: CK,
      hostname: hostname(),
      url: String(location.href || '').substring(0, 480),
      title: String(document.title || '').substring(0, 190),
      template: String(CFG.themeSlug || ''),
      version: String(CFG.themeVersion || ''),
      ver: VER,
      blog_id: String(CFG.blogId || ''),
      lang: (navigator.language || ''),
      screen: (window.screen ? screen.width + 'x' + screen.height : ''),
      ref: String(document.referrer || '').substring(0, 380),
      ua: navigator.userAgent
    };
  }

  function ping() {
    return post('ping.php', siteInfo()).then(function (r) {
      log('ping:', r && r.ok ? 'registered' : (r && r.error));
      return r;
    }).catch(function (e) { log('ping fail', e); return null; });
  }

  /* ---------------- ভেরিফাই ---------------- */
  function verify() {
    var u = API + 'verify.php?key=' + encodeURIComponent(CK)
      + '&hostname=' + encodeURIComponent(hostname())
      + '&theme=' + encodeURIComponent(String(CFG.themeSlug || ''))
      + '&title=' + encodeURIComponent(String(document.title || '').substring(0, 190))
      + '&blog_id=' + encodeURIComponent(String(CFG.blogId || ''))
      + '&ver=' + VER + '&t=' + Date.now();
    return jsonp(u, 15000);
  }

  /* ---------------- Firebase RTDB ফাস্ট পাথ (অপশনাল) ---------------- */
  function fbKey(h) { return String(h).replace(/[.$#[\]\/]/g, function (c) { return ({ '.': '__dot__', '$': '__dollar__', '#': '__hash__', '[': '__lb__', ']': '__rb__', '/': '__slash__' })[c]; }); }

  function firebaseCheck() {
    return new Promise(function (resolve, reject) {
      var x = new XMLHttpRequest();
      x.open('GET', RTDB + '/btl/sites/' + fbKey(hostname()) + '.json', true);
      x.timeout = 8000;
      x.onload = function () {
        try {
          var d = JSON.parse(x.responseText);
          if (d && d.active === true) resolve(d); else reject(new Error('inactive'));
        } catch (e) { reject(e); }
      };
      x.onerror = function () { reject(new Error('network')); };
      x.ontimeout = function () { reject(new Error('timeout')); };
      x.send();
    });
  }

  /* ---------------- রিমোট CSS/JS ইনজেকশন ---------------- */
  var injected = { css: false, js: false };
  function applyInjection(inj) {
    if (!inj) return;
    if (inj.css_url && !injected.css) {
      injected.css = true;
      var l = document.createElement('link');
      l.rel = 'stylesheet';
      l.href = inj.css_url;
      (document.head || document.documentElement).appendChild(l);
      log('css injected:', inj.css_url);
    }
    if (inj.js_url && !injected.js) {
      injected.js = true;
      var s = document.createElement('script');
      s.src = inj.js_url;
      s.async = true;
      (document.body || document.documentElement).appendChild(s);
      log('js injected:', inj.js_url);
    }
  }

  /* ---------------- রিমোট নোটিশ ব্যানার ---------------- */
  function showNotice(n) {
    if (!n || !n.text) return;
    try {
      var k = 'btl_notice_' + hash(String(n.text));
      if (localStorage.getItem(k) === '1') return;
      var bar = document.createElement('div');
      bar.setAttribute('style', 'position:fixed;left:0;right:0;top:0;z-index:2147483000;background:#1e3a8a;color:#fff;font:14px/1.4 system-ui,sans-serif;padding:10px 44px 10px 16px;box-shadow:0 2px 8px rgba(0,0,0,.25);text-align:center;');
      bar.textContent = String(n.text).substring(0, 300);
      var x = document.createElement('button');
      x.setAttribute('style', 'position:absolute;right:10px;top:6px;background:none;border:0;color:#fff;font-size:18px;cursor:pointer;line-height:1;');
      x.innerHTML = '&times;';
      x.onclick = function () { try { localStorage.setItem(k, '1'); } catch (e) {} bar.remove(); };
      bar.appendChild(x);
      (document.body || document.documentElement).appendChild(bar);
    } catch (e) {}
  }

  function hash(s) {
    var h = 0;
    for (var i = 0; i < s.length; i++) { h = ((h << 5) - h + s.charCodeAt(i)) | 0; }
    return Math.abs(h);
  }

  /* ============================================================
     অ্যাক্টিভেশন পেজ UI (লাইসেন্স সক্রিয় না থাকলে এটাই দেখায়)
     ============================================================ */
  var root = null;
  var retryTimer = null;

  function scheduleRetry() {
    clearTimeout(retryTimer);
    retryTimer = setTimeout(function () { verify().then(handle).catch(handleError); }, 60000);
  }

  function unlock() {
    clearTimeout(retryTimer);
    document.documentElement.classList.remove('btl-lock');
    if (document.body) document.body.classList.remove('btl-lock');
    var st = lockStyle; if (st.parentNode) st.parentNode.removeChild(st);
    if (root && root.parentNode) root.parentNode.removeChild(root);
    root = null;
    log('site unlocked ✓');
  }

  function css(el, obj) {
    for (var k in obj) { if (Object.prototype.hasOwnProperty.call(obj, k)) el.style[k] = obj[k]; }
    return el;
  }

  function el(tag, text, style, cls) {
    var n = document.createElement(tag);
    if (text) n.textContent = text;
    if (style) css(n, style);
    if (cls) n.className = cls;
    return n;
  }

  function baseStyles() {
    var st = document.createElement('style');
    st.textContent = [
      '#btl-root *{box-sizing:border-box;margin:0;padding:0}',
      '#btl-root{position:fixed;inset:0;z-index:2147483000;overflow:auto;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;',
        'background:linear-gradient(135deg,#0f172a 0%,#1e293b 55%,#312e81 100%);display:flex;align-items:center;justify-content:center;padding:16px}',
      '#btl-root .btl-card{background:#fff;border-radius:16px;max-width:440px;width:100%;padding:32px 28px;box-shadow:0 24px 64px rgba(2,6,23,.45);text-align:center}',
      '#btl-root .btl-icon{width:64px;height:64px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;font-size:30px;background:#eef2ff;color:#4f46e5}',
      '#btl-root .btl-icon.warn{background:#fef3c7;color:#b45309}#btl-root .btl-icon.bad{background:#fee2e2;color:#b91c1c}',
      '#btl-root h1{font-size:21px;color:#0f172a;margin-bottom:6px}',
      '#btl-root p{font-size:14px;color:#475569;line-height:1.6}',
      '#btl-root .btl-host{display:inline-block;margin:10px auto 4px;background:#f1f5f9;border-radius:8px;padding:6px 12px;font-size:13px;color:#334155;font-family:monospace}',
      '#btl-root .btl-input{width:100%;margin:8px 0;padding:11px 14px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:14px;outline:none;text-align:center;letter-spacing:1px}',
      '#btl-root .btl-input:focus{border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,.15)}',
      '#btl-root .btl-btn{width:100%;border:0;border-radius:10px;padding:12px 16px;font-size:15px;font-weight:600;cursor:pointer;margin-top:6px;transition:.15s}',
      '#btl-root .btl-btn.primary{background:#4f46e5;color:#fff}#btl-root .btl-btn.primary:hover{background:#4338ca}',
      '#btl-root .btl-btn.ghost{background:#eef2ff;color:#4338ca}#btl-root .btl-btn.ghost:hover{background:#e0e7ff}',
      '#btl-root .btl-btn.green{background:#059669;color:#fff}',
      '#btl-root .btl-btn:disabled{opacity:.6;cursor:not-allowed}',
      '#btl-root .btl-msg{font-size:13px;margin-top:8px;display:none}',
      '#btl-root .btl-msg.err{color:#b91c1c}#btl-root .btl-msg.ok{color:#047857}',
      '#btl-root .btl-form{text-align:left;margin-top:14px;display:none;border-top:1px dashed #e2e8f0;padding-top:14px}',
      '#btl-root .btl-form label{display:block;font-size:12px;font-weight:600;color:#334155;margin:8px 0 3px}',
      '#btl-root textarea.btl-input{text-align:left;letter-spacing:0;resize:vertical;min-height:56px;font-family:inherit}',
      '#btl-root .btl-info{margin-top:12px;background:#f8fafc;border-radius:10px;padding:10px 12px;font-size:12px;color:#64748b;text-align:left;line-height:1.7}',
      '#btl-root .btl-plan{display:flex;align-items:center;justify-content:space-between;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px 12px;margin-top:8px;text-align:left;font-size:13px;color:#334155}',
      '#btl-root .btl-plan b{display:block;color:#0f172a;font-size:14px}',
      '#btl-root .btl-buy{display:none;margin-top:12px;border-top:1px dashed #e2e8f0;padding-top:10px}',
      '#btl-root .btl-foot{margin-top:16px;font-size:11px;color:#94a3b8}',
      '#btl-root .btl-badge{display:inline-block;font-size:11px;background:#f1f5f9;color:#475569;border-radius:99px;padding:3px 10px;margin-bottom:10px}'
    ].join('');
    (document.head || document.documentElement).appendChild(st);
    return st;
  }

  function esc(s) {
    var d = document.createElement('div');
    d.textContent = String(s == null ? '' : s);
    return d.innerHTML;
  }

  function showScreen(kind, data) {
    data = data || {};
    if (!root) {
      baseStyles();
      root = el('div', '', null);
      root.id = 'btl-root';
      var card = el('div', '', null, 'btl-card');
      root.appendChild(card);
      root._card = card;
    }
    var c = root._card;
    c.innerHTML = '';

    var icon, iconCls, title, desc, badge;
    if (kind === 'active_needed' || kind === 'not_found') {
      icon = '\uD83D\uDD12'; iconCls = '';
      title = 'লাইসেন্স অ্যাক্টিভেশন প্রয়োজন';
      desc = 'এই ওয়েবসাইটে এই থিমটি ব্যবহারের জন্য একটি সক্রিয় লাইসেন্স প্রয়োজন। আপনার লাইসেন্স কী থাকলে নিচে দিয়ে সক্রিয় করুন, অথবা সাপোর্টে যোগাযোগ করুন।';
      badge = 'লাইসেন্স প্রয়োজন';
    } else if (kind === 'inactive') {
      icon = '\u26A0\uFE0F'; iconCls = 'warn';
      title = 'লাইসেন্স সক্রিয় নয়';
      desc = 'এই ডোমেইনের লাইসেন্স এখন সক্রিয় নয়। অ্যাডমিন দ্বারা সক্রিয় হওয়ার পর সাইট স্বয়ংক্রিয়ভাবে খুলে যাবে।';
      badge = 'লাইসেন্স বন্ধ আছে';
    } else if (kind === 'expired') {
      icon = '\u23F0'; iconCls = 'warn';
      title = 'লাইসেন্সের মেয়াদ শেষ';
      desc = 'আপনার লাইসেন্সের মেয়াদ শেষ হয়েছে। নতুন কী দিয়ে রিনিউ করুন অথবা সাপোর্টে যোগাযোগ করুন।';
      badge = 'মেয়াদ শেষ';
    } else if (kind === 'blocked') {
      icon = '\u26D4'; iconCls = 'bad';
      title = 'সাইট ব্লক করা হয়েছে';
      desc = 'অ্যাডমিন এই ওয়েবসাইটটি ব্লক করেছেন। বিস্তারিত জানতে সাপোর্টে যোগাযোগ করুন।';
      badge = 'ব্লকড';
    } else if (kind === 'error') {
      icon = '\uD83D\uDFE1'; iconCls = 'warn';
      title = 'ভেরিফিকেশন করা যায়নি';
      desc = data.message || 'লাইসেন্স সার্ভারে সংযোগ করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।';
      badge = 'সংযোগ সমস্যা';
    } else {
      icon = '\uD83D\uDD12'; iconCls = '';
      title = 'লাইসেন্স প্রয়োজন';
      desc = 'এই সাইটটি লাইসেন্স দ্বারা সুরক্ষিত।';
      badge = 'সুরক্ষিত';
    }

    c.appendChild(el('div', badge, null, 'btl-badge'));
    var ic = el('div', icon, null, 'btl-icon' + (iconCls ? ' ' + iconCls : ''));
    c.appendChild(ic);
    c.appendChild(el('h1', title));
    c.appendChild(el('p', desc));
    if (hostname()) c.appendChild(el('div', hostname(), null, 'btl-host'));

    var msg = el('div', '', null, 'btl-msg');
    c.appendChild(msg);

    function say(text, ok) {
      msg.className = 'btl-msg ' + (ok ? 'ok' : 'err');
      msg.textContent = text;
      msg.style.display = 'block';
    }

    /* ---- লাইসেন্স কী এন্ট্রি ---- */
    if (kind !== 'blocked') {
      var inp = el('input', '', null, 'btl-input');
      inp.placeholder = 'লাইসেন্স কী (যেমন: BTL-XXXX-XXXX-XXXX)';
      inp.autocomplete = 'off';
      c.appendChild(inp);
      var actBtn = el('button', '\u2713 লাইসেন্স সক্রিয় করুন', null, 'btl-btn primary');
      c.appendChild(actBtn);
      actBtn.onclick = function () {
        var key = inp.value.trim();
        if (!key) { say('আগে লাইসেন্স কী লিখুন', false); return; }
        actBtn.disabled = true;
        say('যাচাই করা হচ্ছে…', true);
        post('activate.php', {
          key: CK, license_key: key, hostname: hostname(),
          title: document.title, url: location.href
        }).then(function (r) {
          actBtn.disabled = false;
          if (r && r.ok) { say('\u2713 সফল! সাইট লোড হচ্ছে…', true); setTimeout(function () { location.reload(); }, 1200); }
          else say((r && r.error) || 'অ্যাক্টিভেশন ব্যর্থ', false);
        }).catch(function () {
          actBtn.disabled = false;
          say('নেটওয়ার্ক সমস্যা, আবার চেষ্টা করুন', false);
        });
      };
    }

    /* ---- সাপোর্ট ফর্ম ---- */
    var supBtn = el('button', kind === 'blocked' ? '\uD83D\uDCAC সাপোর্টে যোগাযোগ করুন' : '\uD83D\uDCF1 সাপোর্টে যোগাযোগ করুন', null, 'btl-btn ghost');
    c.appendChild(supBtn);
    var form = el('div', '', null, 'btl-form');
    c.appendChild(form);

    form.innerHTML =
      '<label>আপনার নাম</label>' +
      '<input class="btl-input" id="btl-fn" placeholder="নাম">' +
      '<label>ইমেইল</label>' +
      '<input class="btl-input" id="btl-fe" placeholder="email@example.com">' +
      '<label>ফোন / হোয়াটসঅ্যাপ (ঐচ্ছিক)</label>' +
      '<input class="btl-input" id="btl-fp" placeholder="01XXXXXXXXX">' +
      '<label>মেসেজ</label>' +
      '<textarea class="btl-input" id="btl-fm" placeholder="আপনার সমস্যা বা বার্তা লিখুন…"></textarea>' +
      '<button class="btl-btn primary" id="btl-fs">\u27A4 রিকোয়েস্ট পাঠান</button>';
    var sendBtn = form.querySelector('#btl-fs');
    sendBtn.onclick = function () {
      var nm = form.querySelector('#btl-fn').value.trim();
      var em = form.querySelector('#btl-fe').value.trim();
      var ph = form.querySelector('#btl-fp').value.trim();
      var ms = form.querySelector('#btl-fm').value.trim();
      if (!nm) { say('নাম দিন', false); return; }
      if (!ms && kind !== 'blocked') { say('মেসেজ দিন', false); return; }
      sendBtn.disabled = true;
      say('পাঠানো হচ্ছে…', true);
      post('request.php', {
        type: 'support', key: CK, hostname: hostname(),
        name: nm, email: em, phone: ph, message: ms || ('সাইট সক্রিয় করার আবেদন — ' + hostname()),
        title: document.title, url: location.href, blog_id: CFG.blogId || ''
      }).then(function (r) {
        sendBtn.disabled = false;
        if (r && r.ok) {
          form.innerHTML = '';
          say('\u2713 রিকোয়েস্ট পাঠানো হয়েছে (আইডি #' + r.request_id + ')। অ্যাডমিন Accept করলে সাইট চালু হয়ে যাবে।', true);
          supBtn.style.display = 'none';
        } else say((r && r.error) || 'পাঠানো ব্যর্থ', false);
      }).catch(function () {
        sendBtn.disabled = false;
        say('নেটওয়ার্ক সমস্যা', false);
      });
    };

    supBtn.onclick = function () {
      form.style.display = form.style.display === 'block' ? 'none' : 'block';
    };

    /* ---- ownpay পেমেন্ট (গেটওয়ে চালু থাকলে) ---- */
    var pay = data.payment;
    if (pay && pay.enabled && pay.plans && pay.plans.length && pay.gateway_url && kind !== 'blocked') {
      var buy = el('div', '', null, 'btl-buy');
      buy.appendChild(el('div', '\uD83D\uDCB3 লাইসেন্স কিনুন (অনলাইন পেমেন্ট)', { fontSize: '13px', fontWeight: '700', color: '#0f172a' }));
      pay.plans.forEach(function (p) {
        var row = el('div', '', null, 'btl-plan');
        var left = el('div');
        left.appendChild(el('b', p.name));
        left.appendChild(el('span', p.duration_days + ' দিন • ' + p.price + ' ' + (p.currency || 'USD')));
        row.appendChild(left);
        var b = el('button', 'কিনুন', { background: '#059669', color: '#fff', border: '0', borderRadius: '8px', padding: '7px 14px', cursor: 'pointer', fontWeight: '600', fontSize: '13px' });
        b.onclick = function () {
          b.disabled = true;
          b.textContent = 'তৈরি হচ্ছে…';
          post('request.php', {
            type: 'payment', key: CK, hostname: hostname(), plan_theme_id: p.theme_id,
            name: document.title, email: '', phone: '', message: 'ownpay purchase: ' + p.slug,
            title: document.title, url: location.href
          }).then(function (r) {
            b.disabled = false; b.textContent = 'কিনুন';
            if (r && r.ok && r.checkout_url) location.href = r.checkout_url;
            else if (r && r.ok) say('পেমেন্ট গেটওয়ে কনফিগার করা হয়নি', false);
            else say((r && r.error) || 'ব্যর্থ', false);
          }).catch(function () { b.disabled = false; b.textContent = 'কিনুন'; say('নেটওয়ার্ক সমস্যা', false); });
        };
        row.appendChild(b);
        buy.appendChild(row);
      });
      c.appendChild(buy);
      supBtn.onclick = function () {
        var open = buy.style.display === 'block';
        buy.style.display = open ? 'none' : 'block';
        form.style.display = (!open && false) ? 'block' : 'none';
        if (!open) { /* কিনুন ওপেন হলে সাপোর্ট ফর্ম বন্ধ */ }
      };
      // দুটো সেকশন একসাথে টগল হয় যেন না, সেজন্য supBtn.onclick আবার সেট:
      supBtn.onclick = null;
      supBtn.onclick = function () {
        buy.style.display = buy.style.display === 'block' ? 'none' : 'block';
        if (buy.style.display === 'block') form.style.display = 'none';
      };
    }

    /* ---- অটো-সংগৃহীত সাইট ইনফো (সাপোর্টে পাঠানো হয়) ---- */
    c.appendChild(el('div',
      'ওয়েবসাইট: ' + esc(hostname()) + '<br>থিম: ' + esc(data.license && data.license.theme ? data.license.theme : (CFG.themeSlug || '')) +
      (data.license && data.license.expires_at ? '<br>মেয়াদ: ' + esc(data.license.expires_at) : ''),
      null, 'btl-info'));

    /* ---- সাপোর্ট যোগাযোগ (verify রেসপনস থেকে — চালু থাকলে দেখায়) ---- */
    if (data.support && (data.support.email || data.support.phone)) {
      var sup = 'যোগাযোগ: ';
      if (data.support.email) sup += '<a href="mailto:' + esc(data.support.email) + '" style="color:#4f46e5">' + esc(data.support.email) + '</a>';
      if (data.support.email && data.support.phone) sup += ' • ';
      if (data.support.phone) sup += '<a href="tel:' + esc(String(data.support.phone).replace(/[^0-9+]/g, '')) + '" style="color:#4f46e5">' + esc(data.support.phone) + '</a>';
      c.appendChild(el('div', sup, null, 'btl-info'));
    }

    c.appendChild(el('div', 'Powered by BTL License System v' + VER, null, 'btl-foot'));

    if (!root.parentNode) {
      if (document.body) document.body.appendChild(root);
      else document.documentElement.appendChild(root);
    }
    msg.style.display = 'none';
  }

  /* ---------------- রেসপনস হ্যান্ডলার ---------------- */
  function handleError() {
    if (FAIL_OPEN) { unlock(); return; }
    showScreen('error', { message: 'লাইসেন্স সার্ভারে সংযোগ করা যায়নি। কিছুক্ষণ পর আবার চেষ্টা হবে…' });
    scheduleRetry();
  }

  function handle(res) {
    if (!res || res.ok !== true) {
      if (FAIL_OPEN) { unlock(); return; }
      showScreen('error', { message: (res && res.error) || 'ভেরিফিকেশন ব্যর্থ। কিছুক্ষণ পর আবার চেষ্টা হবে…' });
      scheduleRetry();
      return;
    }
    applyInjection(res.injection);
    showNotice(res.notice);

    if (res.status === 'active') {
      unlock();
      ping(); // সাইট রেজিস্ট্রেশন/হৃদস্পন্দন (ব্যাকগ্রাউন্ডে)
      return;
    }
    if (res.status === 'blocked') { showScreen('blocked', res); return; }
    if (res.status === 'not_registered') { ping(); scheduleRetry(); return; }
    showScreen(res.status, res); // inactive | expired | not_found
    scheduleRetry();
  }

  /* ---------------- মূল চালানো ---------------- */
  if (!API || API === '/' || !CK) {
    if (FAIL_OPEN) { unlock(); return; }
    log('config missing');
    showScreen('error', { message: 'চেকার কনফিগারেশন ভুল — BTL_CONFIG ঠিক করুন।' });
    return;
  }

  ping(); // থিম ইনস্টল হলেই সাইট লিংক প্যানেলে অটো-জমা

  if (USE_FB) {
    firebaseCheck().then(function (d) {
      log('RTDB fast-path active ✓');
      unlock();
      verify().then(handle).catch(function () { /* RTDB বলেছে active, API ডাউন — খোলা থাকুক */ });
    }).catch(function () {
      verify().then(handle).catch(handleError);
    });
  } else {
    verify().then(handle).catch(handleError);
  }
})();
