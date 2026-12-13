<?php
/**
 * BTL - পাবলিক স্ট্যাটাস পেজ (shadcn/ui ডিজাইন)
 * /api/status.php এর JSON থেকে লাইভ হেলথ দেখায় (৩০ সেকেন্ডে রিফ্রেশ)।
 */
require_once __DIR__ . '/includes/auth.php';
$panelName = function_exists('setting') ? setting('panel_name', 'BTL License Panel') : 'BTL License Panel';
?>
<!doctype html>
<html lang="bn" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>স্ট্যাটাস — <?php echo e($panelName); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/admin.css?v=3.0" rel="stylesheet">
<script>try { if (localStorage.getItem('btl_theme') === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark'); } catch (e) {}</script>
<style>
  .st-item { display:flex; align-items:center; gap:14px; padding:14px 16px; border:1px solid hsl(var(--border)); border-radius:var(--card-radius); background:hsl(var(--card)); margin-bottom:10px; box-shadow:var(--shadow-sm); }
  .st-dot { width:12px; height:12px; border-radius:50%; background:hsl(var(--muted-foreground) / .5); flex:0 0 12px; }
  .st-dot.ok { background:hsl(var(--success)); box-shadow:0 0 0 4px hsl(var(--success) / .15); }
  .st-dot.bad { background:hsl(var(--destructive)); box-shadow:0 0 0 4px hsl(var(--destructive) / .15); }
  .st-dot.warn { background:hsl(var(--warning)); box-shadow:0 0 0 4px hsl(var(--warning) / .15); }
  .st-num { font-size:1.7rem; font-weight:700; letter-spacing:-.02em; font-variant-numeric:tabular-nums; }
</style>
</head>
<body class="bg-body">
<div class="container py-5" style="max-width:760px">
  <div class="text-center mb-4">
    <div class="btl-brand-badge mx-auto mb-3" style="width:48px;height:48px;border-radius:13px;font-size:1.3rem"><i class="bi bi-activity"></i></div>
    <h3 class="fw-bold mb-1">সিস্টেম স্ট্যাটাস</h3>
    <p class="text-muted2 fs-13 mb-0"><?php echo e($panelName); ?> — লাইভ হেলথ (৩০ সেকেন্ড পরপর রিফ্রেশ)</p>
  </div>

  <div id="stBody">
    <div class="text-center py-5"><div class="spinner-border"></div><div class="mt-2 fs-13 text-muted2">পরীক্ষা চলছে…</div></div>
  </div>

  <div class="text-center mini-note mt-4">
    BTL v3.0.1 • API: <a href="api/status.php" target="_blank" class="fw-sb">api/status.php</a> • <a href="./">ল্যান্ডিং পেজ</a>
  </div>
</div>
<script>
function esc(s) { var d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }
function row(title, state, sub) {
  var cls = state === true ? 'ok' : (state === false ? 'bad' : 'warn');
  var label = state === true ? 'চালু ✓' : (state === false ? 'সমস্যা ✗' : 'অপশনাল/বন্ধ');
  return '<div class="st-item"><div class="st-dot ' + cls + '"></div>' +
    '<div class="flex-fill"><b>' + title + '</b>' + (sub ? '<div class="mini-note">' + sub + '</div>' : '') + '</div>' +
    '<span class="badge bg-' + (cls === 'ok' ? 'success' : cls === 'bad' ? 'danger' : 'secondary') + '">' + label + '</span></div>';
}
function render(d) {
  var h = '';
  h += row('API সার্ভার', d.ok === true, 'PHP ' + esc(d.php) + ' • ' + esc(d.time || ''));
  h += row('ডাটাবেস (MySQL/SQLite)', !!(d.db && d.db.ok), 'ড্রাইভার: ' + esc(d.db && d.db.driver));
  var fb = d.firebase || {};
  h += row('Firebase RTDB (অপশনাল)', fb.enabled ? (fb.ok === true ? true : fb.ok === false ? false : null) : null,
           fb.enabled ? 'সিঙ্ক চালু — সংযোগ ' + (fb.ok ? 'ঠিক' : 'ব্যর্থ') : 'বন্ধ আছে');
  var c = d.counts || {};
  if (c && Object.keys(c).length) {
    h += '<div class="card mt-3"><div class="card-body"><div class="row text-center g-2">' +
      '<div class="col-6 col-md"><div class="st-num">' + (c.sites || 0) + '</div><div class="mini-note">সাইট</div></div>' +
      '<div class="col-6 col-md"><div class="st-num text-success">' + (c.licenses_active || 0) + '</div><div class="mini-note">সক্রিয় লাইসেন্স</div></div>' +
      '<div class="col-6 col-md"><div class="st-num text-primary">' + (c.themes || 0) + '</div><div class="mini-note">থিম</div></div>' +
      '<div class="col-6 col-md"><div class="st-num text-warning">' + (c.requests_pending || 0) + '</div><div class="mini-note">অপেক্ষমাণ রিকোয়েস্ট</div></div>' +
      '<div class="col-6 col-md"><div class="st-num text-info">' + (c.images || 0) + '</div><div class="mini-note">ইমেজ</div></div>' +
      '</div></div></div>';
  }
  h += '<div class="text-center mini-note mt-3">সর্বশেষ পরীক্ষা: ' + esc(new Date().toLocaleString('bn-BD')) + '</div>';
  document.getElementById('stBody').innerHTML = h;
}
function load() {
  fetch('api/status.php', { cache: 'no-store' }).then(function (r) { return r.json(); })
    .then(render)
    .catch(function (e) {
      document.getElementById('stBody').innerHTML = row('API সার্ভার', false, 'সংযোগ ব্যর্থ: ' + esc(e.message));
    });
}
load();
setInterval(load, 30000);
</script>
</body>
</html>
