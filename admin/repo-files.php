<?php
/**
 * ============================================================
 * BTL - Admin: GitHub Repo ফাইল ম্যানেজার
 * GitHub কানেক্টেড থাকলে repo-র সব ফাইল/ফোল্ডার এখান থেকে
 * ব্রাউজ করা যায় — ফোল্ডার নেভিগেশন, ফাইল প্রিভিউ (টেক্সট/ইমেজ),
 * আপলোড, ডিলিট, র লিংক/CDN লিংক কপি।
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/github.php';
require_admin_page();

if (!GH::configured()) {
    admin_header('Repo ফাইল ম্যানেজার', 'repo-files');
    echo '<div class="card"><div class="card-body empty-state">'
       . '<i class="bi bi-github"></i>'
       . '<b>GitHub এখনো কানেক্টেড নয়</b><br>Settings → GitHub ইমেজ হোস্টিং থেকে Personal Access Token ও Repo সেট করুন — তারপর এখানে পুরো repo ফাইল ম্যানেজার হিসেবে খুলবে।'
       . '<div class="mt-3"><a href="settings.php" class="btn btn-primary"><i class="bi bi-gear me-1"></i>সেটিংসে যান</a></div>'
       . '</div></div>';
    admin_footer();
    exit;
}

/* ================= AJAX অ্যাকশন ================= */
if (isset($_GET['action'])) {
    csrf_check();
    $inp = input_json();
    $action = $_GET['action'];
    try {
        if ($action === 'list') {
            $path = trim((string)($inp['path'] ?? ''), '/');
            $r = GH::contents($path);
            if (!$r[0]) json_fail($r[1]);
            $cdnBase = 'https://cdn.jsdelivr.net/gh/' . GH::cfg()['repo'] . '@' . GH::cfg()['branch'] . '/';
            json_ok(array('items' => $r[2], 'cdn_base' => $cdnBase));
        }
        if ($action === 'preview') {
            $path = trim((string)($inp['path'] ?? ''), '/');
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $imgExt = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'avif', 'bmp');
            if (in_array($ext, $imgExt, true)) {
                $c = GH::cfg();
                $cdn = 'https://cdn.jsdelivr.net/gh/' . $c['repo'] . '@' . $c['branch'] . '/' . $path;
                json_ok(array('kind' => 'image', 'url' => $cdn));
            }
            $r = GH::file_content($path);
            if (!$r[0]) json_fail($r[1]);
            $content = (string)$r[2];
            if (strlen($content) > 120000) $content = mb_substr($content, 0, 120000) . "\n\n… (প্রিভিউ কাটা হয়েছে — সম্পূর্ণ ফাইল ডাউনলোড লিংক ব্যবহার করুন)";
            json_ok(array('kind' => in_array($ext, array('css', 'js', 'json', 'xml', 'html', 'txt', 'md', 'php', 'py', 'yml', 'yaml', 'ts', 'svg')) ? 'code' : 'text', 'content' => $content));
        }
        if ($action === 'upload') {
            $dir = trim((string)(isset($_GET['path']) ? $_GET['path'] : (isset($inp['dir']) ? $inp['dir'] : '')), '/');
            if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) json_fail('ফাইল সিলেক্ট করুন');
            if ($_FILES['file']['size'] > 20 * 1024 * 1024) json_fail('ফাইল খুব বড় (সর্বোচ্চ 20MB)');
            $name = preg_replace('/[^A-Za-z0-9._\-]/', '_', basename($_FILES['file']['name']));
            if ($name === '' || $name === '.' || $name === '..') json_fail('ফাইলের নাম সঠিক নয়');
            $path = ($dir !== '' ? $dir . '/' : '') . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 6) . '-' . $name;
            $bytes = file_get_contents($_FILES['file']['tmp_name']);
            $r = GH::put_file($path, $bytes, 'BTL panel upload: ' . $name);
            if (!$r[0]) json_fail($r[1]);
            log_activity('repo_file_uploaded', $path, current_admin()['id']);
            json_ok(array('message' => 'আপলোড সফল ✓', 'path' => $path));
        }
        if ($action === 'delete') {
            $path = trim((string)($inp['path'] ?? ''), '/');
            $sha = (string)($inp['sha'] ?? '');
            if ($path === '' || $sha === '') json_fail('path ও sha দরকার');
            $r = GH::delete($path, $sha);
            if (!$r[0]) json_fail($r[1]);
            log_activity('repo_file_deleted', $path, current_admin()['id']);
            json_ok(array('message' => 'ফাইল ডিলিট হয়েছে'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$c = GH::cfg();
admin_header('Repo ফাইল ম্যানেজার', 'repo-files');
?>
<div class="d-flex align-items-center mb-3 flex-wrap gap-2">
  <div>
    <h5 class="mb-1 fw-bold"><i class="bi bi-github me-2"></i><?php echo e($c['repo']); ?></h5>
    <div class="mini-note">Branch: <span class="mono"><?php echo e($c['branch']); ?></span> • ফোল্ডার সেটিং: <span class="mono"><?php echo e($c['folder']); ?></span> • jsDelivr CDN সহ</div>
  </div>
  <div class="ms-auto d-flex gap-2">
    <button class="btn btn-soft btn-sm" id="rfRefresh"><i class="bi bi-arrow-repeat me-1"></i>রিফ্রেশ</button>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#rfUpModal"><i class="bi bi-upload me-1"></i>ফাইল আপলোড</button>
  </div>
</div>

<!-- ব্রেডক্রাম্ব -->
<nav class="mb-2 fs-13" id="rfCrumbs" aria-label="পাথ"></nav>

<div class="card">
  <div class="card-body table-wrap" style="min-height:320px" id="rfTableWrap">
    <div class="text-center py-5"><div class="spinner-border"></div></div>
  </div>
</div>

<!-- ===== প্রিভিউ মোডাল ===== -->
<div class="modal fade" id="rfViewModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-truncate" id="rfViewTitle">ফাইল</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="text-center py-4" id="rfViewLoading"><div class="spinner-border"></div></div>
        <div class="d-none" id="rfViewImg"><img id="rfViewImgEl" src="" alt="preview" style="max-width:100%;max-height:70vh;border-radius:8px;border:1px solid hsl(var(--border))"></div>
        <pre class="btl-json d-none" id="rfViewCode" style="max-height:65vh"></pre>
        <div class="mt-3 d-flex gap-2" id="rfViewActions"></div>
      </div>
    </div>
  </div>
</div>

<!-- ===== আপলোড মোডাল ===== -->
<div class="modal fade" id="rfUpModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-upload me-2"></i>ফাইল আপলোড</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="alert alert-info fs-13 py-2">আপলোড হবে এই ফোল্ডারে: <span class="mono" id="rfUpDir">/</span></div>
        <input type="file" class="form-control" id="rfUpFile">
        <div class="mini-note mt-2">যেকোনো ফরম্যাট (ইমেজ, CSS, JS, ZIP ইত্যাদি) — সর্বোচ্চ 20MB। jsDelivr CDN URL পরে কপি করা যাবে।</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">বাতিল</button>
        <button type="button" class="btn btn-primary" id="rfUpBtn"><i class="bi bi-cloud-arrow-up me-1"></i>আপলোড</button>
      </div>
    </div>
  </div>
</div>

<script>
var CSRF = document.getElementById('btl_csrf').value;
var currentPath = '';
var currentItems = [];
var cdnBase = '';
var rfViewModal = new bootstrap.Modal(document.getElementById('rfViewModal'));
var rfUpModal = new bootstrap.Modal(document.getElementById('rfUpModal'));

function crumbs(path) {
  var html = '<a href="#" data-path="" class="fw-sb"><i class="bi bi-house-door me-1"></i>root</a>';
  var parts = path ? path.split('/') : [];
  var acc = '';
  parts.forEach(function (p) {
    acc += (acc ? '/' : '') + p;
    html += ' <i class="bi bi-chevron-right text-muted2" style="font-size:.65rem"></i> <a href="#" data-path="' + BTL.esc(acc) + '">' + BTL.esc(p) + '</a>';
  });
  var el = document.getElementById('rfCrumbs');
  el.innerHTML = html;
  el.querySelectorAll('[data-path]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); load(a.getAttribute('data-path')); });
  });
}

function fmtSize(b) {
  if (!b) return '';
  if (b < 1024) return b + ' B';
  if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
  return (b / 1048576).toFixed(1) + ' MB';
}

function load(path) {
  currentPath = path || '';
  document.getElementById('rfTableWrap').innerHTML = '<div class="text-center py-5"><div class="spinner-border"></div></div>';
  crumbs(currentPath);
  document.getElementById('rfUpDir').textContent = '/' + currentPath;
  BTL.api('?action=list', { path: currentPath }).then(function (r) {
    if (!r.ok) {
      document.getElementById('rfTableWrap').innerHTML = '<div class="empty-state"><i class="bi bi-exclamation-triangle"></i>' + BTL.esc(r.error) + '</div>';
      return;
    }
    currentItems = r.items;
    cdnBase = r.cdn_base;
    var html = '<table class="table table-hover align-middle"><thead><tr><th>নাম</th><th>সাইজ</th><th class="d-none d-md-table-cell">লিংক</th><th style="width:120px">অ্যাকশন</th></tr></thead><tbody>';
    if (currentPath) html += '<tr><td colspan="4"><a href="#" data-path="' + BTL.esc(currentPath.split('/').slice(0, -1).join('/')) + '" class="fw-sb"><i class="bi bi-arrow-left me-1"></i>.. উপরে যান</a></td></tr>';
    r.items.forEach(function (it) {
      var icon = it.type === 'dir' ? 'bi-folder-fill text-warning' : (/\.(jpg|jpeg|png|gif|webp|svg|ico|avif)$/i.test(it.name) ? 'bi-file-earmark-image text-info' : (/\.(css|js|json|xml|html)$/i.test(it.name) ? 'bi-file-earmark-code text-primary' : 'bi-file-earmark text-muted2'));
      html += '<tr>'
        + '<td><a href="#" data-open="' + BTL.esc(it.path) + '" data-type="' + it.type + '" class="d-flex align-items-center gap-2"><i class="bi ' + icon + '"></i>' + BTL.esc(it.name) + '</a></td>'
        + '<td class="fs-13 text-muted2">' + (it.type === 'dir' ? '—' : fmtSize(it.size)) + '</td>'
        + '<td class="d-none d-md-table-cell">'
        + (it.type === 'file' ? '<button class="btn btn-soft btn-sm" data-copy="' + BTL.esc(cdnBase + it.path) + '" data-copy-label="CDN URL"><i class="bi bi-clipboard me-1"></i>CDN</button>' : '')
        + '</td>'
        + '<td><div class="gap-actions">'
        + (it.type === 'file' ? '<button class="btn btn-soft btn-sm" data-view="' + BTL.esc(it.path) + '" title="প্রিভিউ"><i class="bi bi-eye"></i></button>' : '')
        + (it.type === 'file' ? '<button class="btn btn-outline-danger btn-sm" data-del="' + BTL.esc(it.path) + '" data-sha="' + BTL.esc(it.sha) + '" title="ডিলিট"><i class="bi bi-trash3"></i></button>' : '')
        + '</div></td></tr>';
    });
    if (!r.items.length && !currentPath) html += '<tr><td colspan="4" class="empty-state">Repo খালি</td></tr>';
    html += '</tbody></table>';
    var wrap = document.getElementById('rfTableWrap');
    wrap.innerHTML = html;
    wrap.querySelectorAll('[data-path]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); load(a.getAttribute('data-path')); }); });
    wrap.querySelectorAll('[data-open]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        if (a.getAttribute('data-type') === 'dir') load(a.getAttribute('data-open'));
        else preview(a.getAttribute('data-open'));
      });
    });
    wrap.querySelectorAll('[data-view]').forEach(function (b) { b.addEventListener('click', function () { preview(b.getAttribute('data-view')); }); });
    wrap.querySelectorAll('[data-del]').forEach(function (b) {
      b.addEventListener('click', function () {
        if (!confirm('"' + b.getAttribute('data-del') + '" ডিলিট করবেন? GitHub-এ স্থায়ীভাবে মুছে যাবে।')) return;
        BTL.api('?action=delete', { path: b.getAttribute('data-del'), sha: b.getAttribute('data-sha') }).then(function (r) {
          BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
          if (r.ok) load(currentPath);
        });
      });
    });
  }).catch(function () {
    document.getElementById('rfTableWrap').innerHTML = '<div class="empty-state"><i class="bi bi-wifi-off"></i>নেটওয়ার্ক সমস্যা</div>';
  });
}

function preview(path) {
  document.getElementById('rfViewTitle').textContent = path;
  document.getElementById('rfViewLoading').classList.remove('d-none');
  document.getElementById('rfViewImg').classList.add('d-none');
  document.getElementById('rfViewCode').classList.add('d-none');
  document.getElementById('rfViewActions').innerHTML = '';
  rfViewModal.show();
  BTL.api('?action=preview', { path: path }).then(function (r) {
    document.getElementById('rfViewLoading').classList.add('d-none');
    if (!r.ok) { document.getElementById('rfViewCode').classList.remove('d-none'); document.getElementById('rfViewCode').textContent = r.error; return; }
    if (r.kind === 'image') {
      document.getElementById('rfViewImg').classList.remove('d-none');
      document.getElementById('rfViewImgEl').src = r.url;
    } else {
      document.getElementById('rfViewCode').classList.remove('d-none');
      document.getElementById('rfViewCode').textContent = r.content;
    }
    document.getElementById('rfViewActions').innerHTML =
      '<button class="btn btn-soft btn-sm" data-copy="' + BTL.esc(cdnBase + path) + '" data-copy-label="CDN URL"><i class="bi bi-clipboard me-1"></i>CDN URL কপি</button>'
      + '<a class="btn btn-soft btn-sm" href="' + BTL.esc(cdnBase + path) + '" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>সরাসরি খুলুন</a>';
  });
}

document.getElementById('rfRefresh').addEventListener('click', function () { load(currentPath); });
document.getElementById('rfUpBtn').addEventListener('click', function () {
  var inp = document.getElementById('rfUpFile');
  if (!inp.files.length) { BTL.toast('ফাইল সিলেক্ট করুন', 'danger'); return; }
  var b = this;
  b.disabled = true;
  b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> আপলোড হচ্ছে…';
  var fd = new FormData();
  fd.append('file', inp.files[0]);
  fd.append('csrf', CSRF);
  fetch('?action=upload&path=' + encodeURIComponent(currentPath), { method: 'POST', body: fd, headers: { 'X-CSRF-Token': CSRF } })
    .then(function (r) { return r.json(); })
    .then(function (r) {
      b.disabled = false;
      b.innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i>আপলোড';
      if (r.ok) { BTL.toast(r.message, 'success'); rfUpModal.hide(); inp.value = ''; load(currentPath); }
      else BTL.toast(r.error, 'danger');
    }).catch(function () {
      b.disabled = false;
      b.innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i>আপলোড';
      BTL.toast('নেটওয়ার্ক সমস্যা', 'danger');
    });
});

load('');
</script>
<?php admin_footer(); ?>
