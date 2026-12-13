<?php
/**
 * ============================================================
 * BTL - Admin: প্ল্যান ম্যানেজার
 * লাইসেন্স প্ল্যান (Free/Basic/Pro/Lifetime ইত্যাদি) তৈরি/এডিট।
 * প্ল্যান ব্যবহৃত হয়: টেমপ্লেট বিল্ডার, মাস্টার প্রম্পট,
 * লাইসেন্স ইস্যু ও ownpay পেমেন্ট (ভবিষ্যৎ)।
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
            $name = mb_substr(trim((string)($inp['name'] ?? '')), 0, 120);
            $slug = strtolower(trim((string)($inp['slug'] ?? '')));
            $slug = preg_replace('/[^a-z0-9\-_]/', '', str_replace(' ', '-', $slug));
            if ($name === '') json_fail('প্ল্যানের নাম দিন');
            if ($slug === '') $slug = preg_replace('/[^a-z0-9\-_]/', '', str_replace(' ', '-', strtolower($name)));
            if ($slug === '') json_fail('সঠিক slug দিন');

            $type = trim((string)($inp['license_type'] ?? 'standard'));
            if (!in_array($type, array('trial', 'standard', 'extended', 'lifetime'), true)) $type = 'standard';

            $data = array(
                'name' => $name,
                'slug' => $slug,
                'price' => max(0, (float)($inp['price'] ?? 0)),
                'currency' => mb_substr(trim((string)($inp['currency'] ?? 'USD')), 0, 8),
                'duration_days' => max(1, (int)($inp['duration_days'] ?? 365)),
                'license_type' => $type,
                'features' => mb_substr(trim((string)($inp['features'] ?? '')), 0, 2000),
                'theme_style' => mb_substr(trim((string)($inp['theme_style'] ?? 'blog')), 0, 40),
                'sort_order' => (int)($inp['sort_order'] ?? 0),
            );
            if ($id) {
                $old = qone('SELECT * FROM plans WHERE id = ?', array($id));
                if (!$old) json_fail('প্ল্যান পাওয়া যায়নি');
                q('UPDATE plans SET name=?, slug=?, price=?, currency=?, duration_days=?, license_type=?, features=?, theme_style=?, sort_order=? WHERE id=?',
                  array($data['name'], $data['slug'], $data['price'], $data['currency'], $data['duration_days'], $data['license_type'], $data['features'], $data['theme_style'], $data['sort_order'], $id));
                log_activity('plan_updated', $data['name'], $adminId);
                json_ok(array('message' => 'প্ল্যান আপডেট হয়েছে ✓'));
            } else {
                $dupe = (int)qv('SELECT COUNT(*) FROM plans WHERE slug = ?', array($slug));
                if ($dupe) json_fail('এই slug আগে থেকেই আছে');
                q('INSERT INTO plans (name, slug, price, currency, duration_days, license_type, features, theme_style, sort_order) VALUES (?,?,?,?,?,?,?,?,?)',
                  array($data['name'], $data['slug'], $data['price'], $data['currency'], $data['duration_days'], $data['license_type'], $data['features'], $data['theme_style'], $data['sort_order']));
                log_activity('plan_created', $data['name'], $adminId);
                json_ok(array('message' => 'প্ল্যান তৈরি হয়েছে ✓'));
            }
        }
        if ($action === 'toggle') {
            $id = (int)($inp['id'] ?? 0);
            $p = qone('SELECT * FROM plans WHERE id = ?', array($id));
            if (!$p) json_fail('প্ল্যান পাওয়া যায়নি');
            $new = ((int)$p['is_active'] === 1) ? 0 : 1;
            q('UPDATE plans SET is_active = ? WHERE id = ?', array($new, $id));
            log_activity($new ? 'plan_activated' : 'plan_deactivated', $p['name'], $adminId);
            json_ok(array('message' => $new ? 'প্ল্যান সক্রিয় ✓' : 'প্ল্যান বন্ধ'));
        }
        if ($action === 'delete') {
            $id = (int)($inp['id'] ?? 0);
            $p = qone('SELECT * FROM plans WHERE id = ?', array($id));
            if (!$p) json_fail('প্ল্যান পাওয়া যায়নি');
            q('DELETE FROM plans WHERE id = ?', array($id));
            log_activity('plan_deleted', $p['name'], $adminId);
            json_ok(array('message' => 'প্ল্যান মুছে ফেলা হয়েছে'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$plans = qall('SELECT p.*,
    (SELECT COUNT(*) FROM licenses l WHERE l.plan_id = p.id) AS lic_count
    FROM plans p ORDER BY p.sort_order ASC, p.id ASC');
$styles = array(
    'blog' => 'Blog (সাধারণ ব্লগ)',
    'magazine' => 'Magazine (ম্যাগাজিন/নিউজ)',
    'portfolio' => 'Portfolio (পোর্টফোলিও)',
    'shop' => 'Shop / E-commerce',
    'landing' => 'Landing Page',
    'documentation' => 'Documentation',
);
$types = array('trial' => 'Trial (পরীক্ষামূলক)', 'standard' => 'Standard', 'extended' => 'Extended', 'lifetime' => 'Lifetime (আজীবন)');

admin_header('প্ল্যান ম্যানেজার', 'plans');
?>
<div class="d-flex align-items-center mb-3 flex-wrap gap-2">
  <div>
    <h5 class="mb-1 fw-bold">লাইসেন্স প্ল্যান</h5>
    <div class="mini-note">থিম × প্ল্যান কম্বিনেশনেই টেমপ্লেট বিল্ডার ও মাস্টার প্রম্পট কাজ করে। এখানে আপনার নিজের প্ল্যান বানান।</div>
  </div>
  <button class="btn btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#plModal" onclick="plForm(0)"><i class="bi bi-plus-lg me-1"></i>নতুন প্ল্যান</button>
</div>

<div class="row g-3">
<?php foreach ($plans as $p): ?>
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100 plan-card">
      <div class="plan-check"><i class="bi bi-check-lg"></i></div>
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between mb-2">
          <div>
            <h6 class="mb-1 fw-bold"><?php echo e($p['name']); ?></h6>
            <div class="mini-note mono"><?php echo e($p['slug']); ?></div>
          </div>
          <div class="text-end">
            <div class="fw-bold"><?php echo $p['price'] > 0 ? e(number_format((float)$p['price'], 2)) . ' ' . e($p['currency']) : 'ফ্রি'; ?></div>
            <span class="badge bg-<?php echo (int)$p['is_active'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int)$p['is_active'] === 1 ? 'সক্রিয়' : 'বন্ধ'; ?></span>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-1 mb-2">
          <span class="badge bg-light"><?php echo e(isset($types[$p['license_type']]) ? $types[$p['license_type']] : $p['license_type']); ?></span>
          <span class="badge bg-light"><i class="bi bi-calendar3 me-1"></i><?php echo $p['license_type'] === 'lifetime' ? 'আজীবন' : ((int)$p['duration_days']) . ' দিন'; ?></span>
          <span class="badge bg-light"><i class="bi bi-palette me-1"></i><?php echo e($p['theme_style']); ?></span>
          <span class="badge bg-light"><i class="bi bi-key me-1"></i><?php echo (int)$p['lic_count']; ?> লাইসেন্স</span>
        </div>
        <?php if ($p['features']): ?>
        <div class="fs-13 text-muted2">
          <?php foreach (array_slice(array_filter(array_map('trim', explode("\n", (string)$p['features']))), 0, 4) as $f): ?>
            <div><i class="bi bi-check2 text-success me-1"></i><?php echo e($f); ?></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="gap-actions mt-3">
          <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#plModal" onclick='plForm(<?php echo json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'><i class="bi bi-pencil me-1"></i>এডিট</button>
          <button class="btn btn-soft btn-sm" onclick='plToggle(<?php echo (int)$p['id']; ?>)'><i class="bi bi-power"></i></button>
          <button class="btn btn-outline-danger btn-sm" onclick='plDelete(<?php echo (int)$p['id']; ?>, <?php echo json_encode($p['name']); ?>)'><i class="bi bi-trash3"></i></button>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; if (!$plans): ?>
  <div class="col-12">
    <div class="card"><div class="card-body empty-state">
      <i class="bi bi-layers"></i>
      কোনো প্ল্যান নেই। <b>নতুন প্ল্যান</b> দিয়ে শুরু করুন — যেমন: Free Trial, Basic, Pro, Lifetime।
    </div></div>
  </div>
<?php endif; ?>
</div>

<!-- ===== প্ল্যান মোডাল ===== -->
<div class="modal fade" id="plModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="plModalTitle">নতুন প্ল্যান</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post" data-ajax="?action=save">
        <div class="modal-body">
          <input type="hidden" name="id" id="pl-id" value="0">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">প্ল্যানের নাম *</label><input class="form-control" name="name" id="pl-name" required placeholder="যেমন: Pro Lifetime"></div>
            <div class="col-md-6"><label class="form-label">Slug (ইংরেজি/হাইফেন)</label><input class="form-control mono" name="slug" id="pl-slug" placeholder="pro-lifetime"></div>
            <div class="col-md-4"><label class="form-label">দাম</label><input type="number" step="0.01" min="0" class="form-control" name="price" id="pl-price" value="0"></div>
            <div class="col-md-4"><label class="form-label">কারেন্সি</label><input class="form-control" name="currency" id="pl-currency" value="USD"></div>
            <div class="col-md-4"><label class="form-label">মেয়াদ (দিন)</label><input type="number" min="1" class="form-control" name="duration_days" id="pl-duration" value="365"></div>
            <div class="col-md-4">
              <label class="form-label">লাইসেন্স টাইপ</label>
              <select class="form-select" name="license_type" id="pl-type">
                <?php foreach ($types as $k => $v): ?><option value="<?php echo e($k); ?>"><?php echo e($v); ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">ডিফল্ট থিম স্টাইল</label>
              <select class="form-select" name="theme_style" id="pl-style">
                <?php foreach ($styles as $k => $v): ?><option value="<?php echo e($k); ?>"><?php echo e($v); ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label class="form-label">সর্ট অর্ডার</label><input type="number" class="form-control" name="sort_order" id="pl-sort" value="0"></div>
            <div class="col-12">
              <label class="form-label">ফিচারসমূহ (প্রতি লাইনে একটি — মাস্টার প্রম্পট ও বিল্ডারে ব্যবহৃত হয়)</label>
              <textarea class="form-control" name="features" id="pl-features" rows="4" placeholder="Responsive design&#10;Dark mode support&#10;SEO optimized&#10;Premium widgets"></textarea>
            </div>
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
var planStyles = <?php echo json_encode($styles, JSON_UNESCAPED_UNICODE); ?>;
var planTypes = <?php echo json_encode($types, JSON_UNESCAPED_UNICODE); ?>;
function plForm(p) {
  p = p || 0;
  document.getElementById('plModalTitle').textContent = p ? ('প্ল্যান এডিট — ' + p.name) : 'নতুন প্ল্যান';
  document.getElementById('pl-id').value = p.id || 0;
  document.getElementById('pl-name').value = p.name || '';
  document.getElementById('pl-slug').value = p.slug || '';
  document.getElementById('pl-price').value = p.price != null ? p.price : 0;
  document.getElementById('pl-currency').value = p.currency || 'USD';
  document.getElementById('pl-duration').value = p.duration_days || 365;
  document.getElementById('pl-type').value = p.license_type || 'standard';
  document.getElementById('pl-style').value = p.theme_style || 'blog';
  document.getElementById('pl-sort').value = p.sort_order || 0;
  document.getElementById('pl-features').value = p.features || '';
  new bootstrap.Modal(document.getElementById('plModal')).show();
}
function plToggle(id) {
  BTL.api('?action=toggle', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
function plDelete(id, name) {
  if (!confirm('"' + name + '" প্ল্যান মুছে ফেলবেন?')) return;
  BTL.api('?action=delete', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
</script>
<?php admin_footer(); ?>
