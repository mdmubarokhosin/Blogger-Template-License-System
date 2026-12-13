<?php
/**
 * ============================================================
 * BTL - Admin: ইমেজ হোস্টিং (GitHub API + jsDelivr CDN)
 * ছবি আপলোড করলে GitHub repo-তে যায়, CDN URL কপি করা যায়।
 * কনফিগ: Settings → GitHub ইমেজ হোস্টিং
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/github.php';
require_admin_page();

if (isset($_GET['action'])) {
    csrf_check();
    $action = $_GET['action'];
    $adminId = current_admin()['id'];
    try {
        if ($action === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!GH::configured()) json_fail('প্রথমে Settings → GitHub ইমেজ হোস্টিং কনফিগার করুন');
            if (empty($_FILES['files'])) json_fail('কোনো ফাইল পাওয়া যায়নি');
            $results = array(); $okCount = 0;
            $files = $_FILES['files'];
            $n = is_array($files['name']) ? count($files['name']) : 0;
            for ($i = 0; $i < $n; $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) { $results[] = array('name' => $files['name'][$i], 'ok' => false, 'error' => 'আপলোড ব্যর্থ (code ' . $files['error'][$i] . ')'); continue; }
                $bytes = file_get_contents($files['tmp_name'][$i]);
                if ($bytes === false) { $results[] = array('name' => $files['name'][$i], 'ok' => false, 'error' => 'ফাইল পড়া যায়নি'); continue; }
                $r = GH::upload($files['name'][$i], $bytes);
                if ($r[0]) {
                    q('INSERT INTO images (filename, github_path, github_sha, cdn_url, size, mime, uploaded_by) VALUES (?,?,?,?,?,?,?)',
                      array(basename($files['name'][$i]), $r[2]['path'], $r[2]['sha'], $r[1], $r[2]['size'],
                            mime_content_type($files['tmp_name'][$i]) ?: '', $adminId));
                    $okCount++;
                    $results[] = array('name' => $files['name'][$i], 'ok' => true, 'cdn' => $r[1]);
                } else {
                    $results[] = array('name' => $files['name'][$i], 'ok' => false, 'error' => $r[1]);
                }
            }
            log_activity('images_uploaded', $okCount . ' টি ছবি GitHub-এ আপলোড', $adminId);
            json_ok(array('results' => $results, 'uploaded' => $okCount,
                          'message' => $okCount . ' টি ছবি আপলোড সফল ✓'));
        }
        if ($action === 'delete') {
            $id = (int)($inp['id'] ?? 0);
            $img = qone('SELECT * FROM images WHERE id = ?', array($id));
            if (!$img) json_fail('ইমেজ পাওয়া যায়নি');
            if (GH::configured()) {
                $r = GH::delete($img['github_path'], $img['github_sha']);
                if (!$r[0]) json_fail('GitHub ডিলিট ব্যর্থ: ' . $r[1]);
            }
            q('DELETE FROM images WHERE id = ?', array($id));
            log_activity('image_deleted', $img['filename'], $adminId);
            json_ok(array('message' => 'ইমেজ মুছে ফেলা হয়েছে'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$images = qall('SELECT * FROM images ORDER BY id DESC LIMIT 300');
$configured = GH::configured();
$ghCfg = GH::cfg();

admin_header('ইমেজ হোস্টিং', 'images');
?>
<?php if (!$configured): ?>
<div class="alert alert-warning d-flex align-items-center gap-2">
  <i class="bi bi-exclamation-triangle fs-5"></i>
  <div>GitHub কনফিগার করা হয়নি। <a href="settings.php" class="fw-bold">Settings → GitHub ইমেজ হোস্টিং</a> এ গিয়ে Personal Access Token, Repo (user/repo), Branch ও Folder দিন। তারপর এখানে ছবি আপলোড করলে jsDelivr CDN URL পাবেন।</div>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="bi bi-cloud-arrow-up me-2"></i>ছবি আপলোড</div>
      <div class="card-body">
        <form id="upForm" enctype="multipart/form-data">
          <div class="mb-3 border border-2 border-dashed rounded-3 p-4 text-center" id="dropZone" style="cursor:pointer">
            <i class="bi bi-images fs-1 d-block mb-2 text-muted2"></i>
            <div class="fs-13 text-muted2">ছবি এখানে ড্র্যাগ করুন অথবা ক্লিক করুন<br><span class="mini-note">JPG, PNG, GIF, WebP, SVG (max 20MB)</span></div>
            <input type="file" id="fileInput" name="files[]" multiple accept="image/*" class="d-none">
          </div>
          <div id="upPreview" class="d-flex flex-wrap gap-2 mb-3"></div>
          <button type="submit" class="btn btn-primary w-100" id="upBtn"><i class="bi bi-cloud-arrow-up me-1"></i>GitHub-এ আপলোড করুন</button>
        </form>
        <hr>
        <div class="mini-note">
          <b>কনফিগ:</b> <?php echo e($configured ? ($ghCfg['repo'] . ' @ ' . $ghCfg['branch'] . ' → ফোল্ডার: ' . $ghCfg['folder']) : 'সেট করা হয়নি'); ?><br>
          আপলোড হওয়ার পর jsDelivr CDN URL সাথে সাথে তৈরি হয়: <span class="mono">cdn.jsdelivr.net/gh/&lt;repo&gt;@&lt;branch&gt;/&lt;path&gt;</span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex align-items-center"><i class="bi bi-images me-2"></i>আপলোড করা ইমেজ
        <input class="form-control form-control-sm ms-auto" style="max-width:220px" placeholder="সার্চ…" data-table-filter="#imgTable"></div>
      <div class="card-body table-wrap">
        <table class="table table-hover align-middle" id="imgTable">
          <thead><tr><th>প্রিভিউ</th><th>ফাইল</th><th class="d-none d-md-table-cell">সাইজ</th><th class="d-none d-sm-table-cell">তারিখ</th><th>অ্যাকশন</th></tr></thead>
          <tbody>
          <?php foreach ($images as $im): ?>
            <tr>
              <td><img src="<?php echo e($im['cdn_url']); ?>" class="thumb-img" loading="lazy" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2252%22 height=%2252%22%3E%3C/svg%3E'"></td>
              <td>
                <div class="fs-13 fw-sb text-break"><?php echo e($im['filename']); ?></div>
                <div class="mini-note mono text-break" style="max-width:340px"><?php echo e($im['cdn_url']); ?></div>
              </td>
              <td class="fs-13 d-none d-md-table-cell"><?php echo round($im['size'] / 1024, 1); ?> KB</td>
              <td class="fs-13 d-none d-sm-table-cell"><?php echo time_ago($im['created_at']); ?></td>
              <td>
                <div class="gap-actions">
                  <button class="btn btn-soft btn-icon btn-sm" data-copy="<?php echo e($im['cdn_url']); ?>" data-copy-label="CDN URL" title="CDN URL কপি"><i class="bi bi-clipboard"></i></button>
                  <a class="btn btn-soft btn-icon btn-sm" href="<?php echo e($im['cdn_url']); ?>" target="_blank" rel="noopener" title="খুলুন"><i class="bi bi-box-arrow-up-right"></i></a>
                  <button class="btn btn-outline-danger btn-icon btn-sm" onclick="imgDelete(<?php echo (int)$im['id']; ?>)" title="ডিলিট (GitHub থেকেও)"><i class="bi bi-trash3"></i></button>
                </div>
              </td>
            </tr>
          <?php endforeach; if (!$images): ?>
            <tr><td colspan="5" class="text-center text-muted2 py-5"><i class="bi bi-images fs-1 d-block mb-2 opacity-50"></i>এখনো কোনো ইমেজ আপলোড হয়নি</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
var drop = document.getElementById('dropZone');
var fileInput = document.getElementById('fileInput');
drop.onclick = function () { fileInput.click(); };
drop.ondragover = function (e) { e.preventDefault(); this.style.background = '#eef2ff'; };
drop.ondragleave = function () { this.style.background = ''; };
drop.ondrop = function (e) { e.preventDefault(); this.style.background = ''; fileInput.files = e.dataTransfer.files; showPreview(); };
fileInput.onchange = showPreview;

function showPreview() {
  var wrap = document.getElementById('upPreview');
  wrap.innerHTML = '';
  for (var i = 0; i < fileInput.files.length; i++) {
    var f = fileInput.files[i];
    var img = document.createElement('img');
    img.className = 'thumb-img';
    img.src = URL.createObjectURL(f);
    wrap.appendChild(img);
  }
}

document.getElementById('upForm').addEventListener('submit', function (e) {
  e.preventDefault();
  if (!fileInput.files.length) { BTL.toast('আগে ছবি বাছুন', 'danger'); return; }
  var btn = document.getElementById('upBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> আপলোড হচ্ছে…';
  var fd = new FormData();
  for (var i = 0; i < fileInput.files.length; i++) fd.append('files[]', fileInput.files[i]);
  fetch('?action=upload', { method: 'POST', headers: { 'X-CSRF-Token': document.getElementById('btl_csrf').value }, body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i>GitHub-এ আপলোড করুন';
      if (res.ok) {
        BTL.toast(res.message + ' ✓');
        (res.results || []).forEach(function (r) {
          if (r.ok) BTL.copy(r.cdn, r.name + ' এর CDN URL');
          else BTL.toast(r.name + ': ' + r.error, 'danger');
        });
        setTimeout(function () { location.reload(); }, 1500);
      } else BTL.toast(res.error || 'ব্যর্থ', 'danger');
    }).catch(function () {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i>GitHub-এ আপলোড করুন';
      BTL.toast('নেটওয়ার্ক সমস্যা', 'danger');
    });
});

function imgDelete(id) {
  if (!confirm('ইমেজ মুছে ফেলবেন? GitHub থেকেও মুছে যাবে।')) return;
  BTL.api('?action=delete', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
</script>
<?php admin_footer(); ?>
