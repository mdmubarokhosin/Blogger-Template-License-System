<?php
/**
 * ============================================================
 * BTL - Admin: লাইসেন্স ম্যানেজার
 * লাইসেন্স তৈরি/এডিট, কী জেনারেট, ডোমেইন বাইন্ড,
 * অ্যাক্টিভেট/ডিঅ্যাক্টিভেট, মেয়াদ বাড়ানো, ডিলিট।
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin_page();

if (isset($_GET['action'])) {
    csrf_check();
    $inp = input_json();
    $action = $_GET['action'];
    $adminId = current_admin()['id'];
    try {
        if ($action === 'save') {
            $id = (int)($inp['id'] ?? 0);
            $themeId = (int)($inp['theme_id'] ?? 0);
            $theme = qone('SELECT * FROM themes WHERE id = ?', array($themeId));
            if (!$theme) json_fail('থিম বাছাই করুন');
            /* প্ল্যান সিলেক্ট করলে দাম/মেয়াদ/টাইপ প্ল্যান থেকে অটো-ইনহেরিট */
            $planId = (int)($inp['plan_id'] ?? 0);
            $plan = $planId ? qone('SELECT * FROM plans WHERE id = ?', array($planId)) : null;
            if ($plan) {
                if (!isset($inp['license_type']) || trim((string)$inp['license_type']) === '') $inp['license_type'] = $plan['license_type'];
                if (!isset($inp['duration_days']) || (int)$inp['duration_days'] <= 0) $inp['duration_days'] = (int)$plan['duration_days'];
                if (!isset($inp['price']) || (float)$inp['price'] <= 0) $inp['price'] = (float)$plan['price'];
            }
            $key = strtoupper(trim((string)($inp['license_key'] ?? '')));
            if ($key === '') {
                $key = gen_license_key();
                while (qv('SELECT COUNT(*) FROM licenses WHERE license_key = ?', array($key))) $key = gen_license_key();
            } elseif (!preg_match('/^BTL-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $key) && $id === 0) {
                json_fail('কী ফরম্যাট: BTL-XXXX-XXXX-XXXX (খালি রাখলে অটো-জেনারেট)');
            }
            $type = (string)($inp['license_type'] ?? 'standard');
            if (!in_array($type, array('trial', 'standard', 'extended', 'lifetime'), true)) $type = 'standard';
            $duration = max(1, (int)($inp['duration_days'] ?? $theme['default_duration_days']));
            if ($type === 'lifetime') $duration = 3650;
            $domain = norm_hostname($inp['domain'] ?? '');
            $data = array(
                'license_key' => $key, 'theme_id' => $themeId, 'domain' => $domain,
                'owner_name' => mb_substr(trim((string)($inp['owner_name'] ?? '')), 0, 150),
                'owner_email' => mb_substr(trim((string)($inp['owner_email'] ?? '')), 0, 190),
                'owner_phone' => mb_substr(trim((string)($inp['owner_phone'] ?? '')), 0, 40),
                'license_type' => $type, 'duration_days' => $duration,
                'price' => max(0, (float)($inp['price'] ?? 0)),
                'css_url' => trim((string)($inp['css_url'] ?? '')) ?: null,
                'js_url' => trim((string)($inp['js_url'] ?? '')) ?: null,
                'notes' => mb_substr(trim((string)($inp['notes'] ?? '')), 0, 1000),
            );
            if ($id) {
                $old = qone('SELECT * FROM licenses WHERE id = ?', array($id));
                if (!$old) json_fail('লাইসেন্স পাওয়া যায়নি');
                q('UPDATE licenses SET license_key=?, theme_id=?, domain=?, owner_name=?, owner_email=?, owner_phone=?, license_type=?, duration_days=?, price=?, css_url=?, js_url=?, notes=? WHERE id=?',
                  array($key, $themeId, $domain, $data['owner_name'], $data['owner_email'], $data['owner_phone'], $type, $duration, $data['price'], $data['css_url'], $data['js_url'], $data['notes'], $id));
                if ((int)$old['is_active'] === 1) sync_license_firebase(qone('SELECT * FROM licenses WHERE id = ?', array($id)));
                log_activity('license_updated', $key . ' (' . $old['license_key'] . ')', $adminId);
                json_ok(array('message' => 'লাইসেন্স আপডেট হয়েছে ✓'));
            } else {
                $dupe = qv('SELECT COUNT(*) FROM licenses WHERE license_key = ?', array($key));
                if ($dupe) json_fail('এই কী আগে থেকেই আছে');
                q('INSERT INTO licenses (license_key, theme_id, plan_id, domain, owner_name, owner_email, owner_phone, license_type, duration_days, price, css_url, js_url, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                  array($key, $themeId, $planId ?: null, $domain, $data['owner_name'], $data['owner_email'], $data['owner_phone'], $type, $duration, $data['price'], $data['css_url'], $data['js_url'], $data['notes'], $adminId));
                log_activity('license_created', $key . ' → ' . $theme['name'], $adminId);
                json_ok(array('message' => 'লাইসেন্স তৈরি ✓ কী: ' . $key, 'license_key' => $key));
            }
        }
        if ($action === 'toggle') {
            $id = (int)($inp['id'] ?? 0);
            $lic = qone('SELECT * FROM licenses WHERE id = ?', array($id));
            if (!$lic) json_fail('লাইসেন্স পাওয়া যায়নি');
            $new = ((int)$lic['is_active'] === 1) ? 0 : 1;
            if ($new === 1 && $lic['expires_at'] && strtotime($lic['expires_at']) < time()) {
                // মেয়াদ শেষ হলে রিনিউ করে চালু
                $days = max(1, (int)$lic['duration_days']);
                q('UPDATE licenses SET is_active = 1, activated_at = ?, expires_at = ? WHERE id = ?',
                  array(now(), date('Y-m-d H:i:s', time() + $days * 86400), $id));
            } else {
                q('UPDATE licenses SET is_active = ? WHERE id = ?', array($new, $id));
            }
            $lic = qone('SELECT * FROM licenses WHERE id = ?', array($id));
            sync_license_firebase($lic);
            if ($lic['domain']) {
                $sid = qv('SELECT id FROM sites WHERE hostname = ?', array($lic['domain']));
                if ($sid) q('UPDATE sites SET status = ? WHERE id = ?', array($new === 1 ? 'active' : 'inactive', (int)$sid));
            }
            log_activity($new === 1 ? 'license_activated' : 'license_deactivated', $lic['license_key'], $adminId);
            json_ok(array('message' => $new === 1 ? 'লাইসেন্স সক্রিয় হয়েছে ✓' : 'লাইসেন্স বন্ধ হয়েছে'));
        }
        if ($action === 'extend') {
            $id = (int)($inp['id'] ?? 0);
            $days = max(1, (int)($inp['days'] ?? 30));
            $lic = qone('SELECT * FROM licenses WHERE id = ?', array($id));
            if (!$lic) json_fail('লাইসেন্স পাওয়া যায়নি');
            if ($lic['license_type'] === 'lifetime') json_ok(array('message' => 'লাইফটাইম লাইসেন্সের মেয়াদ বাড়ানোর দরকার নেই'));
            $base = ($lic['expires_at'] && strtotime($lic['expires_at']) > time()) ? strtotime($lic['expires_at']) : time();
            q('UPDATE licenses SET expires_at = ? WHERE id = ?', array(date('Y-m-d H:i:s', $base + $days * 86400), $id));
            sync_license_firebase(qone('SELECT * FROM licenses WHERE id = ?', array($id)));
            log_activity('license_extended', $lic['license_key'] . ' +' . $days . 'd', $adminId);
            json_ok(array('message' => '+' . $days . ' দিন যোগ হয়েছে ✓'));
        }
        if ($action === 'delete') {
            $id = (int)($inp['id'] ?? 0);
            $lic = qone('SELECT * FROM licenses WHERE id = ?', array($id));
            if (!$lic) json_fail('লাইসেন্স পাওয়া যায়নি');
            remove_license_firebase($lic['license_key'], $lic['domain']);
            q('DELETE FROM licenses WHERE id = ?', array($id));
            log_activity('license_deleted', $lic['license_key'], $adminId);
            json_ok(array('message' => 'লাইসেন্স মুছে ফেলা হয়েছে'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$themes = qall('SELECT * FROM themes ORDER BY name');
$search = trim($_GET['s'] ?? '');
$status = trim($_GET['st'] ?? '');
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 20;
$where = array(); $params = array();
if ($search !== '') { $where[] = '(l.license_key LIKE ? OR l.domain LIKE ? OR l.owner_name LIKE ? OR l.owner_email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status === 'active') { $where[] = '(l.is_active = 1 AND (l.expires_at IS NULL OR l.expires_at >= ?))'; $params[] = now(); }
if ($status === 'expired') { $where[] = 'l.expires_at IS NOT NULL AND l.expires_at < ?'; $params[] = now(); }
if ($status === 'inactive') { $where[] = 'l.is_active = 0'; }
if ($status === 'unbound') { $where[] = '(l.domain IS NULL OR l.domain = "")'; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = (int)qv('SELECT COUNT(*) FROM licenses l' . $whereSql, $params);
$pages = max(1, (int)ceil($total / $per));
$offset = ($page - 1) * $per;
$rows = qall('SELECT l.*, t.name AS theme_name FROM licenses l JOIN themes t ON t.id = l.theme_id' . $whereSql . " ORDER BY l.id DESC LIMIT $per OFFSET $offset", $params);

admin_header('লাইসেন্স', 'licenses');
?>
<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
  <input class="form-control" style="max-width:280px" placeholder="সার্চ: কী/ডোমেইন/মালিক…" value="<?php echo e($search); ?>" data-table-filter="#licTable">
  <form method="get" class="d-flex gap-2">
    <select name="st" class="form-select" onchange="this.form.submit()">
      <option value="">সব</option>
      <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>সক্রিয়</option>
      <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>নিষ্ক্রিয়</option>
      <option value="expired" <?php echo $status === 'expired' ? 'selected' : ''; ?>>মেয়াদোত্তীর্ণ</option>
      <option value="unbound" <?php echo $status === 'unbound' ? 'selected' : ''; ?>>ডোমেইন ছাড়া</option>
    </select>
  </form>
  <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo $total; ?> লাইসেন্স</span>
  <button class="btn btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#licModal" onclick="licForm(0)"><i class="bi bi-plus-lg me-1"></i>নতুন লাইসেন্স</button>
</div>

<div class="card">
  <div class="card-body table-wrap">
    <table class="table table-hover align-middle" id="licTable">
      <thead><tr><th>লাইসেন্স কী</th><th class="d-none d-md-table-cell">থিম</th><th>ডোমেইন</th><th class="d-none d-lg-table-cell">ধরন</th><th>মেয়াদ</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $l):
        $expired = $l['expires_at'] && strtotime($l['expires_at']) < time();
        $active = (int)$l['is_active'] === 1 && !$expired;
      ?>
        <tr>
          <td>
            <span class="mono fw-sb"><?php echo e($l['license_key']); ?></span>
            <button class="btn btn-soft btn-icon btn-sm ms-1" data-copy="<?php echo e($l['license_key']); ?>" data-copy-label="কী" title="কপি"><i class="bi bi-clipboard"></i></button>
            <div class="mini-note"><?php echo e($l['owner_name'] ?: $l['owner_email'] ?: '—'); ?></div>
          </td>
          <td class="fs-13 d-none d-md-table-cell"><?php echo e($l['theme_name']); ?></td>
          <td class="fs-13"><?php echo ($l['domain'] !== null && $l['domain'] !== '') ? e($l['domain']) : '<span class="badge bg-secondary">আনবাউন্ড</span>'; ?></td>
          <td class="d-none d-lg-table-cell"><span class="badge bg-info-subtle text-info-emphasis"><?php echo e($l['license_type']); ?></span></td>
          <td class="fs-13">
            <?php if ($l['expires_at']): echo date('d M Y', strtotime($l['expires_at']));
              if (!$expired && (int)$l['is_active'] === 1) { $dl = (int)floor((strtotime($l['expires_at']) - time()) / 86400); echo '<div class="mini-note">' . $dl . ' দিন বাকি</div>'; }
            ?>
            <?php else: ?><span class="badge bg-dark">লাইফটাইম</span><?php endif; ?>
          </td>
          <td>
            <?php if ($active): ?><span class="badge bg-success">সক্রিয়</span>
            <?php elseif ((int)$l['is_active'] === 1 && $expired): ?><span class="badge bg-warning text-dark">মেয়াদ শেষ</span>
            <?php else: ?><span class="badge bg-secondary">নিষ্ক্রিয়</span><?php endif; ?>
          </td>
          <td>
            <div class="gap-actions">
              <button class="btn btn-soft btn-icon btn-sm" onclick='licForm(<?php echo json_encode($l, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)' title="এডিট"><i class="bi bi-pencil"></i></button>
              <button class="btn btn-soft btn-icon btn-sm" onclick='licToggle(<?php echo (int)$l['id']; ?>)' title="চালু/বন্ধ"><i class="bi bi-power"></i></button>
              <button class="btn btn-soft btn-icon btn-sm" onclick='licExtend(<?php echo (int)$l['id']; ?>)' title="+৩০ দিন"><i class="bi bi-plus-circle"></i></button>
              <button class="btn btn-outline-danger btn-icon btn-sm" onclick='licDelete(<?php echo (int)$l['id']; ?>)' title="ডিলিট"><i class="bi bi-trash3"></i></button>
            </div>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted2 py-5"><i class="bi bi-key fs-1 d-block mb-2 opacity-50"></i>কোনো লাইসেন্স নেই — <b>নতুন লাইসেন্স</b> বাটনে ক্লিক করুন</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-3"><ul class="pagination pagination-sm">
  <?php for ($i = 1; $i <= $pages; $i++): if (abs($i - $page) > 3 && $i != 1 && $i != $pages) continue; ?>
    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>"><a class="page-link" href="?s=<?php echo e($search); ?>&st=<?php echo e($status); ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<!-- ===== লাইসেন্স মোডাল ===== -->
<div class="modal fade" id="licModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="licModalTitle">নতুন লাইসেন্স</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post" data-ajax="?action=save">
        <div class="modal-body">
          <input type="hidden" name="id" id="lic-id" value="0">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">থিম *</label>
              <select class="form-select" name="theme_id" id="lic-theme" required>
                <option value="">— থিম বাছাই —</option>
                <?php foreach ($themes as $t): ?><option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?></option><?php endforeach; ?>
              </select></div>
            <div class="col-md-6"><label class="form-label">প্ল্যান (দাম/মেয়াদ/টাইপ অটো-ইনহেরিট)</label>
              <select class="form-select" name="plan_id" id="lic-plan">
                <option value="0">— ছাড়া —</option>
                <?php foreach (qall('SELECT id, name, price, currency, duration_days, license_type FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, id ASC') as $p): ?><option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['name']); ?> — <?php echo (float)$p['price'] > 0 ? e(number_format((float)$p['price'], 2)) . ' ' . e($p['currency']) : 'ফ্রি'; ?></option><?php endforeach; ?>
              </select></div>
            <div class="col-md-6"><label class="form-label">লাইসেন্স কী</label>
              <input class="form-control mono" name="license_key" id="lic-key" placeholder="খালি রাখলে অটো-জেনারেট হবে"></div>
            <div class="col-md-6"><label class="form-label">ডোমেইন বাইন্ড (ঐচ্ছিক)</label>
              <input class="form-control" name="domain" id="lic-domain" placeholder="customer-blog.blogspot.com"></div>
            <div class="col-md-6"><label class="form-label">ধরন</label>
              <select class="form-select" name="license_type" id="lic-type">
                <option value="standard">Standard</option><option value="trial">Trial</option>
                <option value="extended">Extended</option><option value="lifetime">Lifetime</option>
              </select></div>
            <div class="col-md-4"><label class="form-label">মেয়াদ (দিন)</label>
              <input type="number" class="form-control" name="duration_days" id="lic-duration" min="1" value="365"></div>
            <div class="col-md-4"><label class="form-label">দাম</label>
              <input type="number" step="0.01" class="form-control" name="price" value="0"></div>
            <div class="col-md-4"><label class="form-label">মালিকের নাম</label>
              <input class="form-control" name="owner_name" id="lic-owner"></div>
            <div class="col-md-6"><label class="form-label">মালিকের ইমেইল</label>
              <input type="email" class="form-control" name="owner_email"></div>
            <div class="col-md-6"><label class="form-label">ফোন</label>
              <input class="form-control" name="owner_phone"></div>
            <div class="col-md-6"><label class="form-label">রিমোট CSS URL (এই লাইসেন্সের জন্য)</label>
              <input class="form-control" name="css_url" placeholder="https://cdn.jsdelivr.net/gh/.../style.css"></div>
            <div class="col-md-6"><label class="form-label">রিমোট JS URL (এই লাইসেন্সের জন্য)</label>
              <input class="form-control" name="js_url" placeholder="https://cdn.jsdelivr.net/gh/.../script.js"></div>
            <div class="col-12"><label class="form-label">নোট</label>
              <textarea class="form-control" name="notes" rows="2"></textarea></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">বাতিল</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>সেভ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
var licModalEl = document.getElementById('licModal');
var licPlans = <?php echo json_encode(qall('SELECT id, name, price, currency, duration_days, license_type FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
/* প্ল্যান সিলেক্ট করলে দাম/মেয়াদ/টাইপ অটো-ইনহেরিট */
licModalEl.addEventListener('change', function (e) {
  if (e.target.id !== 'lic-plan') return;
  var pid = parseInt(e.target.value, 10);
  if (!pid) return;
  var p = licPlans.filter(function (x) { return x.id === pid; })[0];
  if (!p) return;
  document.getElementById('lic-type').value = p.license_type || 'standard';
  document.getElementById('lic-duration').value = p.duration_days || 365;
  licModalEl.querySelector('[name=price]').value = p.price != null ? p.price : 0;
  BTL.toast('প্ল্যান থেকে দাম/মেয়াদ/টাইপ বসানো হয়েছে ✓', 'success');
});
function licForm(data) {
  data = data || 0;
  document.getElementById('licModalTitle').textContent = data ? ('লাইসেন্স এডিট — ' + data.license_key) : 'নতুন লাইসেন্স';
  document.getElementById('lic-id').value = data.id || 0;
  document.getElementById('lic-key').value = data.license_key || '';
  document.getElementById('lic-theme').value = data.theme_id || '';
  document.getElementById('lic-domain').value = data.domain || '';
  document.getElementById('lic-plan').value = data.plan_id || 0;
  document.getElementById('lic-type').value = data.license_type || 'standard';
  document.getElementById('lic-duration').value = data.duration_days || 365;
  document.getElementById('lic-owner').value = data.owner_name || '';
  var f = licModalEl.querySelector('form');
  f.querySelector('[name=price]').value = data.price != null ? data.price : 0;
  f.querySelector('[name=owner_email]').value = data.owner_email || '';
  f.querySelector('[name=owner_phone]').value = data.owner_phone || '';
  f.querySelector('[name=css_url]').value = data.css_url || '';
  f.querySelector('[name=js_url]').value = data.js_url || '';
  f.querySelector('[name=notes]').value = data.notes || '';
  new bootstrap.Modal(licModalEl).show();
}
function licToggle(id) {
  BTL.api('?action=toggle', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
function licExtend(id) {
  var d = prompt('কত দিন যোগ করবেন?', '30');
  if (!d) return;
  BTL.api('?action=extend', { id: id, days: parseInt(d, 10) }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
function licDelete(id) {
  if (!confirm('লাইসেন্স মুছে ফেলবেন? সংশ্লিষ্ট সাইট নিষ্ক্রিয় হয়ে যাবে।')) return;
  BTL.api('?action=delete', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
document.getElementById('lic-type').addEventListener('change', function () {
  var dur = document.getElementById('lic-duration');
  if (this.value === 'lifetime') { dur.value = 3650; dur.disabled = true; } else { dur.disabled = false; }
});
</script>
<?php admin_footer(); ?>
