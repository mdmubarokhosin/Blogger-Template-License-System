<?php
/**
 * ============================================================
 * BTL - Admin: থিম ম্যানেজার
 * থিম তৈরি/এডিট, চেকার কী, রিমোট CSS/JS ইনজেকশন URL,
 * এমবেড কোড জেনারেটর (ব্লগার টেমপ্লেটে কপি-পেস্ট)।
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
            $name = mb_substr(trim((string)($inp['name'] ?? '')), 0, 150);
            $slug = strtolower(trim((string)($inp['slug'] ?? '')));
            $slug = preg_replace('/[^a-z0-9\-_]/', '', str_replace(' ', '-', $slug));
            if ($name === '') json_fail('থিমের নাম দিন');
            if ($slug === '') $slug = preg_replace('/[^a-z0-9\-_]/', '', str_replace(' ', '-', strtolower($name)));
            if ($slug === '') json_fail('সঠিক slug দিন');

            $icon = trim((string)($inp['icon'] ?? 'bi-shield-lock'));
            if ($icon === '') $icon = 'bi-shield-lock';
            if (strpos($icon, 'bi-') !== 0) $icon = 'bi-' . $icon;

            $key = trim((string)($inp['checker_key'] ?? ''));
            $data = array(
                'name' => $name, 'slug' => $slug,
                'version' => mb_substr(trim((string)($inp['version'] ?? '1.0.0')), 0, 20),
                'description' => mb_substr(trim((string)($inp['description'] ?? '')), 0, 1000),
                'author' => mb_substr(trim((string)($inp['author'] ?? '')), 0, 150),
                'price' => max(0, (float)($inp['price'] ?? 0)),
                'currency' => mb_substr(trim((string)($inp['currency'] ?? 'USD')), 0, 8),
                'default_duration_days' => max(1, (int)($inp['default_duration_days'] ?? 365)),
                'checker_key' => $key,
                'default_css_url' => trim((string)($inp['default_css_url'] ?? '')) ?: null,
                'default_js_url' => trim((string)($inp['default_js_url'] ?? '')) ?: null,
                'auto_register' => !empty($inp['auto_register']) ? 1 : 0,
                'icon' => $icon,
            );
            if ($id) {
                $old = qone('SELECT * FROM themes WHERE id = ?', array($id));
                if (!$old) json_fail('থিম পাওয়া যায়নি');
                if ($data['checker_key'] === '') $data['checker_key'] = $old['checker_key'];
                q('UPDATE themes SET name=?, slug=?, version=?, description=?, author=?, price=?, currency=?, default_duration_days=?, checker_key=?, default_css_url=?, default_js_url=?, auto_register=?, icon=? WHERE id=?',
                  array($data['name'], $data['slug'], $data['version'], $data['description'], $data['author'], $data['price'], $data['currency'], $data['default_duration_days'], $data['checker_key'], $data['default_css_url'], $data['default_js_url'], $data['auto_register'], $data['icon'], $id));
                log_activity('theme_updated', $data['name'], $adminId);
                json_ok(array('message' => 'থিম আপডেট হয়েছে ✓'));
            } else {
                if ($data['checker_key'] === '') $data['checker_key'] = gen_checker_key();
                $dupe = qv('SELECT COUNT(*) FROM themes WHERE slug = ?', array($slug));
                if ($dupe) json_fail('এই slug আগে থেকেই আছে');
                $dupe = qv('SELECT COUNT(*) FROM themes WHERE checker_key = ?', array($data['checker_key']));
                if ($dupe) json_fail('চেকার কী ডুপ্লিকেট — আবার জেনারেট করুন');
                q('INSERT INTO themes (name, slug, version, description, author, price, currency, default_duration_days, checker_key, default_css_url, default_js_url, auto_register, icon) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                  array($data['name'], $data['slug'], $data['version'], $data['description'], $data['author'], $data['price'], $data['currency'], $data['default_duration_days'], $data['checker_key'], $data['default_css_url'], $data['default_js_url'], $data['auto_register'], $data['icon']));
                $newId = last_id(); // INSERT এর সাথে সাথেই — পরের log_activity() এর INSERT এর id যেন ধরা না পড়ে
                log_activity('theme_created', $data['name'], $adminId);
                json_ok(array('message' => 'থিম তৈরি ✓ এখন এমবেড কোড কপি করুন', 'new_id' => $newId));
            }
        }
        if ($action === 'toggle') {
            $id = (int)($inp['id'] ?? 0);
            $t = qone('SELECT * FROM themes WHERE id = ?', array($id));
            if (!$t) json_fail('থিম পাওয়া যায়নি');
            $new = ((int)$t['is_active'] === 1) ? 0 : 1;
            q('UPDATE themes SET is_active = ? WHERE id = ?', array($new, $id));
            log_activity($new ? 'theme_activated' : 'theme_deactivated', $t['name'], $adminId);
            json_ok(array('message' => $new ? 'থিম সক্রিয় ✓' : 'থিম বন্ধ'));
        }
        if ($action === 'regen_key') {
            $id = (int)($inp['id'] ?? 0);
            $t = qone('SELECT * FROM themes WHERE id = ?', array($id));
            if (!$t) json_fail('থিম পাওয়া যায়নি');
            $key = gen_checker_key();
            q('UPDATE themes SET checker_key = ? WHERE id = ?', array($key, $id));
            log_activity('theme_key_regenerated', $t['name'], $adminId);
            json_ok(array('message' => 'নতুন চেকার কী তৈরি ✓ (পুরনো টেমপ্লেট আর কাজ করবে না — নতুন এমবেড কোড বসান)', 'key' => $key));
        }
        if ($action === 'delete') {
            $id = (int)($inp['id'] ?? 0);
            $t = qone('SELECT * FROM themes WHERE id = ?', array($id));
            if (!$t) json_fail('থিম পাওয়া যায়নি');
            q('DELETE FROM themes WHERE id = ?', array($id));
            log_activity('theme_deleted', $t['name'], $adminId);
            json_ok(array('message' => 'থিম মুছে ফেলা হয়েছে (এর লাইসেন্সও মুছে গেছে)'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$themes = qall('SELECT t.*,
    (SELECT COUNT(*) FROM licenses l WHERE l.theme_id = t.id) AS lic_count,
    (SELECT COUNT(*) FROM sites s WHERE s.theme_id = t.id) AS site_count
    FROM themes t ORDER BY t.id DESC');
$panelUrl = panel_base();
$checkerUrl = $panelUrl . '/assets/js/license-checker.js';

admin_header('থিম ম্যানেজার', 'themes');
?>
<div class="d-flex align-items-center mb-3 flex-wrap gap-2">
  <span class="badge bg-primary-subtle text-primary-emphasis"><?php echo count($themes); ?> থিম</span>
  <button class="btn btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#thModal" onclick="thForm(0)"><i class="bi bi-plus-lg me-1"></i>নতুন থিম</button>
</div>

<div class="row g-3">
<?php foreach ($themes as $t): ?>
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-3 mb-2">
          <div class="stat-card m-0" style="width:52px;height:52px;padding:0">
            <div class="sc-icon sc-i1" style="width:50px;height:50px;font-size:24px"><i class="bi <?php echo e($t['icon']); ?>"></i></div>
          </div>
          <div class="flex-fill">
            <h6 class="mb-0 fw-bold"><?php echo e($t['name']); ?></h6>
            <div class="mini-note"><?php echo e($t['slug']); ?> • v<?php echo e($t['version']); ?> • <?php echo e($t['price']); ?> <?php echo e($t['currency']); ?></div>
          </div>
          <span class="badge bg-<?php echo (int)$t['is_active'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int)$t['is_active'] === 1 ? 'সক্রিয়' : 'বন্ধ'; ?></span>
        </div>
        <p class="fs-13 text-muted2 mb-2"><?php echo e(mb_substr($t['description'], 0, 90)); ?></p>
        <div class="mini-note mb-2">
          <i class="bi bi-globe me-1"></i><?php echo (int)$t['site_count']; ?> সাইট • <i class="bi bi-key ms-1 me-1"></i><?php echo (int)$t['lic_count']; ?> লাইসেন্স
          <?php if ($t['default_css_url'] || $t['default_js_url']): ?> • <i class="bi bi-file-earmark-code"></i> ইনজেকশন<?php endif; ?>
        </div>
        <div class="input-group input-group-sm mb-2">
          <input class="form-control mono fs-13" readonly value="<?php echo e($t['checker_key']); ?>">
          <button class="btn btn-soft" data-copy="<?php echo e($t['checker_key']); ?>" data-copy-label="চেকার কী"><i class="bi bi-clipboard"></i></button>
        </div>
        <div class="gap-actions">
          <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#embedModal" onclick="showEmbed(<?php echo (int)$t['id']; ?>, <?php echo json_encode($t['name']); ?>)"><i class="bi bi-code-slash me-1"></i>এমবেড কোড</button>
          <button class="btn btn-soft btn-sm" onclick='thForm(<?php echo json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'><i class="bi bi-pencil me-1"></i>এডিট</button>
          <button class="btn btn-soft btn-sm" onclick='thToggle(<?php echo (int)$t['id']; ?>)'><i class="bi bi-power"></i></button>
          <button class="btn btn-outline-danger btn-sm" onclick='thDelete(<?php echo (int)$t['id']; ?>, <?php echo json_encode($t['name']); ?>)'><i class="bi bi-trash3"></i></button>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; if (!$themes): ?>
  <div class="col-12">
    <div class="card"><div class="card-body text-center text-muted2 py-5">
      <i class="bi bi-palette2 fs-1 d-block mb-2 opacity-50"></i>
      কোনো থিম নেই। <b>নতুন থিম</b> দিয়ে শুরু করুন — তৈরি হলে এমবেড কোড ব্লগার টেমপ্লেটে বসান।
    </div></div>
  </div>
<?php endif; ?>
</div>

<!-- ===== থিম মোডাল ===== -->
<div class="modal fade" id="thModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="thModalTitle">নতুন থিম</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="post" data-ajax="?action=save">
        <div class="modal-body">
          <input type="hidden" name="id" id="th-id" value="0">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">থিমের নাম *</label><input class="form-control" name="name" id="th-name" required placeholder="যেমন: Astra Pro Bangla"></div>
            <div class="col-md-6"><label class="form-label">Slug (ইংরেজি/হাইফেন)</label><input class="form-control" name="slug" id="th-slug" placeholder="astra-pro"></div>
            <div class="col-md-4"><label class="form-label">ভার্সন</label><input class="form-control" name="version" id="th-version" value="1.0.0"></div>
            <div class="col-md-4"><label class="form-label">দাম</label><input type="number" step="0.01" class="form-control" name="price" value="0"></div>
            <div class="col-md-4"><label class="form-label">কারেন্সি</label><input class="form-control" name="currency" value="USD"></div>
            <div class="col-md-4"><label class="form-label">ডিফল্ট মেয়াদ (দিন)</label><input type="number" class="form-control" name="default_duration_days" value="365"></div>
            <div class="col-md-8"><label class="form-label">লেখক</label><input class="form-control" name="author"></div>
            <div class="col-12"><label class="form-label">বর্ণনা</label><textarea class="form-control" name="description" rows="2"></textarea></div>
            <div class="col-md-6"><label class="form-label">চেকার কী (খালি রাখলে অটো)</label>
              <div class="input-group">
                <input class="form-control mono fs-13" name="checker_key" id="th-key">
                <button class="btn btn-soft" type="button" onclick="document.getElementById('th-key').value = '<?php echo e(gen_checker_key()); ?>'" title="রি-জেনারেট"><i class="bi bi-arrow-repeat"></i></button>
              </div>
            </div>
            <div class="col-md-6"><label class="form-label">আইকন (Bootstrap Icons সার্চ)</label>
              <div class="input-group">
                <input class="form-control" name="icon" id="th-icon" value="bi-shield-lock">
                <button class="btn btn-soft" type="button" data-icon-picker-btn="th-icon"><i class="bi bi-search"></i></button>
              </div>
              <div class="mini-note mt-1"><i class="bi" id="iconPrev_icon"></i> প্রিভিউ</div>
            </div>
            <div class="col-md-6"><label class="form-label">রিমোট CSS URL (সব লাইসেন্সে ইনজেক্ট)</label>
              <input class="form-control mono fs-13" name="default_css_url" placeholder="https://cdn.jsdelivr.net/gh/user/repo@main/style.css"></div>
            <div class="col-md-6"><label class="form-label">রিমোট JS URL (সব লাইসেন্সে ইনজেক্ট)</label>
              <input class="form-control mono fs-13" name="default_js_url" placeholder="https://cdn.jsdelivr.net/gh/user/repo@main/script.js"></div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="auto_register" id="th-auto" checked>
                <label class="form-check-label fs-13" for="th-auto">সাইট অটো-রেজিস্ট্রেশন চালু (থিম ইনস্টল হলেই প্যানেলে জমা হবে)</label>
              </div>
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

<!-- ===== এমবেড কোড মোডাল ===== -->
<div class="modal fade" id="embedModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-code-slash me-2"></i><span id="embedTitle"></span> — এমবেড কোড</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="fs-13 text-muted2">এই কোডটি ব্লগার টেমপ্লেটের <code>&lt;/body&gt;</code> এর <b>আগে</b> বসান। বসানোর সাথে সাথেই সাইট অটোমেটিক প্যানেলে রেজিস্টার হবে।</p>
        <pre class="btl-code" id="embedCode"></pre>
        <button class="btn btn-primary btn-sm mt-2" id="embedCopy"><i class="bi bi-clipboard me-1"></i>কোড কপি করুন</button>
      </div>
    </div>
  </div>
</div>

<script>
var themesData = <?php echo json_encode($themes, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
var panelBase = <?php echo json_encode($panelUrl); ?>;
var embedModalEl = document.getElementById('embedModal');

function embedSnippet(t) {
  return '<!-- ===== BTL License Checker ===== -->\n' +
    '<script>window.BTL_CONFIG = {\n' +
    '  apiUrl: "' + panelBase + '/api/",\n' +
    '  checkerKey: "' + t.checker_key + '",\n' +
    '  themeSlug: "' + t.slug + '",\n' +
    '  themeVersion: "' + t.version + '",\n' +
    '  blogId: "<data:blog.blogId/>",\n' +
    '  failMode: "closed"\n' +
    '};<\/script>\n' +
    '<script src="' + panelBase + '/assets/js/license-checker.js"><\/script>\n' +
    '<!-- ===== /BTL License Checker ===== -->';
}
function showEmbed(id, name) {
  var t = themesData.filter(function (x) { return x.id == id; })[0];
  if (!t) return;
  document.getElementById('embedTitle').textContent = name;
  var code = embedSnippet(t);
  document.getElementById('embedCode').textContent = code;
  document.getElementById('embedCopy').onclick = function () { BTL.copy(code, 'এমবেড কোড'); };
}
function thForm(t) {
  t = t || 0;
  document.getElementById('thModalTitle').textContent = t ? ('থিম এডিট — ' + t.name) : 'নতুন থিম';
  document.getElementById('th-id').value = t.id || 0;
  document.getElementById('th-name').value = t.name || '';
  document.getElementById('th-slug').value = t.slug || '';
  document.getElementById('th-version').value = t.version || '1.0.0';
  document.getElementById('th-key').value = t.checker_key || '<?php echo e(gen_checker_key()); ?>';
  var f = document.querySelector('#thModal form');
  f.querySelector('[name=price]').value = t.price != null ? t.price : 0;
  f.querySelector('[name=currency]').value = t.currency || 'USD';
  f.querySelector('[name=default_duration_days]').value = t.default_duration_days || 365;
  f.querySelector('[name=author]').value = t.author || '';
  f.querySelector('[name=description]').value = t.description || '';
  f.querySelector('[name=default_css_url]').value = t.default_css_url || '';
  f.querySelector('[name=default_js_url]').value = t.default_js_url || '';
  f.querySelector('[name=icon]').value = t.icon || 'bi-shield-lock';
  f.querySelector('[name=auto_register]').checked = t.id ? (t.auto_register == 1) : true;
  new bootstrap.Modal(document.getElementById('thModal')).show();
}
function thToggle(id) {
  BTL.api('?action=toggle', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
function thDelete(id, name) {
  if (!confirm('"' + name + '" থিম মুছে ফেলবেন? এর সব লাইসেন্সও মুছে যাবে!')) return;
  BTL.api('?action=delete', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 700);
  });
}
</script>
<?php admin_footer(); ?>
