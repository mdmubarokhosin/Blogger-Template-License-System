/*!
 * ============================================================
 * BTL Admin Panel JS v2.0
 * Toast, AJAX helper, আইকন পিকার (Bootstrap Icons সার্চ), চার্ট,
 * কপি টু ক্লিপবোর্ড, ডার্ক মোড, AJAX ফর্ম হ্যান্ডলার
 * ============================================================
 */
(function () {
  'use strict';

  var CSRF = (document.getElementById('btl_csrf') || {}).value || '';

  var BTL = {
    /** AJAX POST (JSON) — সব অ্যাডমিন অ্যাকশনে ব্যবহার হয় */
    api: function (url, data) {
      return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify(data || {})
      }).then(function (r) {
        return r.json().catch(function () { return { ok: false, error: 'invalid response' }; });
      });
    },

    toast: function (msg, type) {
      type = type || 'success';
      var cont = document.getElementById('btlToasts');
      if (!cont) { alert(msg); return; }
      var el = document.createElement('div');
      el.className = 'toast align-items-center text-bg-' + type + ' border-0';
      el.setAttribute('role', 'alert');
      el.innerHTML = '<div class="d-flex"><div class="toast-body">' + BTL.esc(msg) + '</div>' +
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
      cont.appendChild(el);
      var t = new bootstrap.Toast(el, { delay: 4200 });
      t.show();
      el.addEventListener('hidden.bs.toast', function () { el.remove(); });
    },

    esc: function (s) {
      var d = document.createElement('div');
      d.textContent = String(s == null ? '' : s);
      return d.innerHTML;
    },

    copy: function (text, label) {
      var done = function () { BTL.toast((label || 'কপি') + ' করা হয়েছে ✓', 'success'); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { BTL.copyFallback(text, done); });
      } else BTL.copyFallback(text, done);
    },
    copyFallback: function (text, done) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { BTL.toast('কপি করা যায়নি', 'danger'); }
      ta.remove();
    },

    confirmAction: function (msg) { return window.confirm(msg); }
  };

  window.BTL = BTL;

  /* ---------------- ক্লিক ডেলিগেশন: [data-copy], [data-confirm] ---------------- */
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]');
    if (c) { e.preventDefault(); BTL.copy(c.getAttribute('data-copy'), c.getAttribute('data-copy-label')); return; }
    var f = e.target.closest('[data-confirm]');
    if (f) {
      if (!BTL.confirmAction(f.getAttribute('data-confirm') || 'নিশ্চিত?')) {
        e.preventDefault(); e.stopImmediatePropagation();
      }
    }
  }, true);

  /* ---------------- AJAX ফর্ম হ্যান্ডলার (form[data-ajax]) ---------------- */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('form[data-ajax]');
    if (!f) return;
    e.preventDefault();
    var btn = f.querySelector('[type="submit"]');
    var btnHtml = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> অপেক্ষা…'; }

    var payload = {};
    f.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (inp) {
      if (inp.type === 'checkbox') { payload[inp.name] = inp.checked ? 1 : 0; }
      else if (inp.type === 'number') { payload[inp.name] = inp.value === '' ? '' : Number(inp.value); }
      else payload[inp.name] = inp.value;
    });
    if (f.querySelector('[name="csrf"]') === null) payload.csrf = CSRF;

    BTL.api(f.getAttribute('data-ajax'), payload).then(function (res) {
      if (res && res.ok) {
        BTL.toast(res.message || 'সফলভাবে সম্পন্ন ✓');
        if (res.close_modal !== false) {
          var modal = f.closest('.modal');
          if (modal) {
            var inst = bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal);
            inst.hide();
          }
        }
        if (res.reload !== false) setTimeout(function () { location.reload(); }, 700);
        else if (typeof f.dataset.after === 'string' && window[f.dataset.after]) window[f.dataset.after](res);
      } else {
        BTL.toast((res && res.error) || 'ব্যর্থ হয়েছে', 'danger');
      }
    }).catch(function () {
      BTL.toast('নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন', 'danger');
    }).finally(function () {
      if (btn) { btn.disabled = false; btn.innerHTML = btnHtml; }
    });
  });

  /* ---------------- ডার্ক মোড টগল ---------------- */
  try {
    var saved = localStorage.getItem('btl_theme');
    if (saved === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark');
  } catch (e) {}
  function syncThemeIcons() {
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    document.querySelectorAll('.btl-theme-toggle i').forEach(function (i) {
      i.className = dark ? 'bi bi-sun' : 'bi bi-moon-stars';
    });
  }
  syncThemeIcons();
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.btl-theme-toggle');
    if (!b) return;
    var html = document.documentElement;
    var dark = html.getAttribute('data-bs-theme') === 'dark';
    html.setAttribute('data-bs-theme', dark ? 'light' : 'dark');
    try { localStorage.setItem('btl_theme', dark ? 'light' : 'dark'); } catch (e2) {}
    syncThemeIcons();
    if (window.BTL_CHARTS) { /* চার্ট কালার রিফ্রেশের জন্য রি-রেন্ডার */ setTimeout(function () { location.reload(); }, 150); }
  });

  /* ============================================================
     আইকন পিকার — Bootstrap Icons সার্চ + সিলেক্ট
     input[data-icon-picker] এ ব্যবহার করা হয়
     ============================================================ */
  var IconPicker = {
    icons: null,
    current: null,
    ensureModal: function () {
      if (document.getElementById('btlIconModal')) return;
      var m = document.createElement('div');
      m.className = 'modal fade';
      m.id = 'btlIconModal';
      m.tabIndex = -1;
      m.innerHTML =
        '<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">' +
        '<div class="modal-header"><h5 class="modal-title"><i class="bi bi-icons me-2"></i>Bootstrap Icons — সার্চ করে বেছে নিন</h5>' +
        '<button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>' +
        '<div class="modal-body"><input class="form-control mb-3" id="btlIconSearch" placeholder="আইকন সার্চ করুন… (যেমন: shield, key, star)">' +
        '<div class="icon-picker-grid" id="btlIconGrid"></div><div class="mini-note mt-2" id="btlIconCount"></div></div>' +
        '</div></div>';
      document.body.appendChild(m);
      var self = this;
      m.addEventListener('shown.bs.modal', function () { m.querySelector('#btlIconSearch').focus(); });
      m.querySelector('#btlIconSearch').addEventListener('input', function () { self.render(this.value); });
      m.querySelector('#btlIconGrid').addEventListener('click', function (e) {
        var cell = e.target.closest('[data-icon]');
        if (!cell) return;
        var name = cell.getAttribute('data-icon');
        if (self.current) {
          self.current.value = 'bi-' + name;
          self.updatePreview(self.current);
        }
        bootstrap.Modal.getInstance(m).hide();
      });
      this.load();
    },
    load: function () {
      if (this.icons) return;
      var self = this;
      try {
        var cached = localStorage.getItem('btl_icons');
        if (cached) { self.icons = JSON.parse(cached); return; }
      } catch (e) {}
      fetch('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.json')
        .then(function (r) { return r.json(); })
        .then(function (j) {
          self.icons = Object.keys(j);
          try { localStorage.setItem('btl_icons', JSON.stringify(self.icons)); } catch (e) {}
          var grid = document.getElementById('btlIconGrid');
          if (grid) self.render(document.getElementById('btlIconSearch').value);
        }).catch(function () {
          var grid = document.getElementById('btlIconGrid');
          if (grid) grid.innerHTML = '<div class="text-danger p-2">আইকন লোড ব্যর্থ — ইন্টারনেট দেখুন</div>';
        });
    },
    render: function (query) {
      var grid = document.getElementById('btlIconGrid');
      if (!grid) return;
      if (!this.icons) { grid.innerHTML = '<div class="text-muted p-2">লোড হচ্ছে…</div>'; this.load(); return; }
      var q = (query || '').toLowerCase().trim();
      var list = q ? this.icons.filter(function (n) { return n.indexOf(q) > -1; }) : this.icons;
      if (list.length > 400) list = list.slice(0, 400);
      var currentVal = this.current ? String(this.current.value || '').replace(/^bi-/, '') : '';
      var html = '';
      list.forEach(function (n) {
        html += '<div class="icon-cell' + (n === currentVal ? ' selected' : '') + '" data-icon="' + BTL.esc(n) + '" title="bi-' + BTL.esc(n) + '"><i class="bi bi-' + BTL.esc(n) + '"></i></div>';
      });
      grid.innerHTML = html || '<div class="text-muted p-2">কিছু পাওয়া যায়নি</div>';
      var cnt = document.getElementById('btlIconCount');
      if (cnt) cnt.textContent = 'মোট: ' + (q ? this.icons.filter(function (n) { return n.indexOf(q) > -1; }).length : this.icons.length) + ' আইকন';
    },
    updatePreview: function (input) {
      var prev = document.getElementById('iconPrev_' + input.name);
      if (prev) prev.className = input.value || 'bi bi-question-circle';
      var ev = document.createEvent('Event');
      ev.initEvent('change', true, true);
      input.dispatchEvent(ev);
    },
    openFor: function (input) {
      this.ensureModal();
      this.current = input;
      var m = new bootstrap.Modal(document.getElementById('btlIconModal'));
      m.show();
      this.render('');
    }
  };
  window.BTLIconPicker = IconPicker;

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-icon-picker-btn]');
    if (btn) {
      e.preventDefault();
      var inp = document.getElementById(btn.getAttribute('data-icon-picker-btn'));
      if (inp) IconPicker.openFor(inp);
    }
    var cellBtn = e.target.closest('.icon-cell.direct');
    if (cellBtn) {
      var target = document.getElementById(cellBtn.getAttribute('data-target'));
      if (target) { target.value = cellBtn.getAttribute('data-set'); IconPicker.updatePreview(target); }
    }
  });

  /* ============================================================
     চার্ট হেল্পার — window.BTL_CHARTS = [{id, type, data, options}]
     ============================================================ */
  window.BTL_renderCharts = function () {
    if (typeof Chart === 'undefined' || !window.BTL_CHARTS) return;
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    var gridColor = dark ? 'rgba(148,163,184,.18)' : 'rgba(100,116,139,.14)';
    var tickColor = dark ? '#94a3b8' : '#64748b';
    window.BTL_CHARTS.forEach(function (cfg) {
      var canvas = document.getElementById(cfg.id);
      if (!canvas) return;
      var opts = cfg.options || {};
      opts.responsive = true;
      opts.maintainAspectRatio = false;
      opts.plugins = opts.plugins || {};
      opts.plugins.legend = opts.plugins.legend || { position: 'bottom', labels: { color: tickColor, font: { family: "'Noto Serif Bengali', serif" } } };
      opts.scales = opts.scales || {};
      Object.keys(opts.scales).forEach(function (k) {
        opts.scales[k].grid = opts.scales[k].grid || { color: gridColor };
        opts.scales[k].ticks = opts.scales[k].ticks || { color: tickColor };
      });
      new Chart(canvas, { type: cfg.type, data: cfg.data, options: opts });
    });
  };
  document.addEventListener('DOMContentLoaded', function () { window.BTL_renderCharts(); });

  /* ---------------- টেবিল দ্রুত সার্চ (data-table-filter) ---------------- */
  document.addEventListener('input', function (e) {
    var f = e.target.closest('[data-table-filter]');
    if (!f) return;
    var q = f.value.toLowerCase();
    var table = document.querySelector(f.getAttribute('data-table-filter'));
    if (!table) return;
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
    });
  });
})();
