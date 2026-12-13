<?php
/**
 * ============================================================
 * BTL - Admin: টেমপ্লেট বিল্ডার
 * থিম স্টাইল × প্ল্যান সিলেক্ট করে সম্পূর্ণ ভ্যালিড Blogger
 * বেস টেমপ্লেট (.xml) তৈরি ও ডাউনলোড — লাইসেন্স চেকার
 * এমবেডসহ। বেস টেমপ্লেট কাস্টমাইজ করে যেকোনো থিম বানানো যায়।
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/builder.php';
require_admin_page();

if (isset($_GET['action']) && $_GET['action'] === 'download') {
    csrf_check();
    $inp = input_json();
    $style = trim((string)($inp['style'] ?? 'blog'));
    $themeId = (int)($inp['theme_id'] ?? 0);
    $planId = (int)($inp['plan_id'] ?? 0);
    $title = mb_substr(trim((string)($inp['title'] ?? '')), 0, 150);
    $author = mb_substr(trim((string)($inp['author'] ?? '')), 0, 150);
    $includeChecker = !empty($inp['include_checker']);

    $theme = null; $plan = null;
    if ($themeId) {
        $theme = qone('SELECT * FROM themes WHERE id = ?', array($themeId));
        if ($theme && $title === '') $title = $theme['name'];
    }
    if ($planId) $plan = qone('SELECT * FROM plans WHERE id = ?', array($planId));
    if ($title === '') $title = 'BTL Base Template';

    $r = Builder::build(array(
        'title' => $title, 'author' => $author, 'style' => $style,
        'theme' => $theme, 'plan' => $plan, 'include_checker' => $includeChecker,
    ));
    if (!$r[0]) json_fail($r[1]);

    /* বিল্ড হিস্ট্রি সেভ */
    try {
        q('INSERT INTO template_builds (theme_id, plan_id, style, title, author, file_name, file_size, build_kind, created_by) VALUES (?,?,?,?,?,?,?,?,?)',
          array($themeId ?: null, $planId ?: null, $style, $title, $author, $r[2], (int)$r[3], 'base', current_admin()['id']));
        log_activity('template_built', $style . ' — ' . $title, current_admin()['id']);
    } catch (Exception $e) { /* হিস্ট্রি ব্যর্থ হলেও ডাউনলোড চলবে */ }

    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $r[2] . '"');
    header('Content-Length: ' . strlen($r[1]));
    echo $r[1];
    exit;
}

$styles = Builder::styles();
$themes = qall('SELECT id, name, slug, version, checker_key, is_active FROM themes ORDER BY name ASC');
$plans = qall('SELECT id, name, slug, price, currency, duration_days, license_type, theme_style, features FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
$builds = qall('SELECT b.*, t.name AS theme_name FROM template_builds b LEFT JOIN themes t ON t.id = b.theme_id ORDER BY b.created_at DESC LIMIT 8');

admin_header('টেমপ্লেট বিল্ডার', 'template-builder');
?>
<div class="row g-3 mb-1">
  <div class="col-12">
    <div class="alert alert-info d-flex align-items-start gap-2 mb-0">
      <i class="bi bi-info-circle fs-5 mt-1"></i>
      <div>
        <b>কিভাবে কাজ করে:</b> ১) একটি <b>স্টাইল</b> বেছে নিন → ২) চাইলে প্যানেলের কোনো <b>থিম</b> ও <b>প্ল্যান</b> যুক্ত করুন (চেকার কী অটো-এমবেড হবে) → ৩) <b>বেস টেমপ্লেট ডাউনলোড</b> করুন → Blogger → Theme → Upload করুন। এরপর বেসটি কাস্টমাইজ করে যেকোনো ধরনের থিম বানাতে পারবেন।
      </div>
    </div>
  </div>
</div>

<form id="builderForm" method="post" onsubmit="return doBuild(event)">
  <div class="row g-3 mt-1">
    <div class="col-lg-8">

      <!-- স্টাইল সিলেকশন -->
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-brush me-2"></i>ধাপ ১ — থিম স্টাইল বেছে নিন</div>
        <div class="card-body">
          <div class="row g-2">
            <?php foreach ($styles as $key => $st): ?>
            <div class="col-12 col-md-6">
              <label class="d-block pointer">
                <input type="radio" name="style" value="<?php echo e($key); ?>" class="d-none" <?php echo $key === 'blog' ? 'checked' : ''; ?>>
                <div class="card plan-card style-card h-100 m-0">
                  <div class="plan-check"><i class="bi bi-check-lg"></i></div>
                  <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <i class="bi <?php echo e($st['icon']); ?> fs-5 text-primary"></i>
                      <b class="fs-13"><?php echo e($st['label']); ?></b>
                    </div>
                    <div class="mini-note"><?php echo e($st['desc']); ?></div>
                  </div>
                </div>
              </label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- থিম + প্ল্যান -->
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-sliders me-2"></i>ধাপ ২ — প্যানেল থিম ও প্ল্যান (ঐচ্ছিক কিন্তু সুপারিশকৃত)</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">প্যানেল থিম (চেকার কী অটো-এমবেড হবে)</label>
              <select class="form-select" id="themeSel" name="theme_id">
                <option value="0">— ছাড়া (চেকার কী পরে বসাব) —</option>
                <?php foreach ($themes as $t): ?>
                <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?> (v<?php echo e($t['version']); ?>)<?php echo (int)$t['is_active'] !== 1 ? ' — বন্ধ' : ''; ?></option>
                <?php endforeach; ?>
              </select>
              <div class="form-text">থিম সিলেক্ট করলে টেমপ্লেটে সঠিক checkerKey সহ সুরক্ষা কোড বসে যাবে।</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">লাইসেন্স প্ল্যান (প্ল্যানের ফিচার কমেন্ট হিসেবে যুক্ত হবে)</label>
              <select class="form-select" id="planSel" name="plan_id">
                <option value="0">— ছাড়া —</option>
                <?php foreach ($plans as $p): ?>
                <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['name']); ?> — <?php echo $p['price'] > 0 ? e(number_format((float)$p['price'], 2)) . ' ' . e($p['currency']) : 'ফ্রি'; ?></option>
                <?php endforeach; ?>
              </select>
              <div class="form-text" id="planHint"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">টেমপ্লেটের নাম</label>
              <input class="form-control" id="buildTitle" name="title" placeholder="যেমন: Nova Magazine Base">
            </div>
            <div class="col-md-6">
              <label class="form-label">লেখক / ব্র্যান্ড</label>
              <input class="form-control" id="buildAuthor" name="author" placeholder="আপনার ব্র্যান্ডের নাম">
            </div>
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="incChecker" name="include_checker" checked>
                <label class="form-check-label fs-13" for="incChecker">লাইসেন্স চেকার এমবেড করুন (সুরক্ষার জন্য সুপারিশকৃত)</label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" id="buildBtn"><i class="bi bi-download me-2"></i>বেস টেমপ্লেট তৈরি করে ডাউনলোড</button>
    </div>

    <div class="col-lg-4">
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-clock-history me-2"></i>সাম্প্রতিক বিল্ড</div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
          <?php foreach ($builds as $b): ?>
            <li class="list-group-item fs-13 d-flex justify-content-between align-items-center py-2">
              <span class="text-truncate me-2" title="<?php echo e($b['file_name']); ?>"><span class="badge bg-secondary-subtle text-secondary-emphasis me-1"><?php echo e($b['style']); ?></span><?php echo e($b['title']); ?></span>
              <small class="text-muted2 nowrap"><?php echo time_ago($b['created_at']); ?></small>
            </li>
          <?php endforeach; if (!$builds): ?>
            <li class="list-group-item text-center text-muted2 py-4 fs-13">এখনো কোনো বিল্ড নেই</li>
          <?php endif; ?>
          </ul>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><i class="bi bi-magic me-2"></i>পরবর্তী ধাপ</div>
        <div class="card-body fs-13">
          <div class="mb-2"><i class="bi bi-1-circle me-2 text-primary"></i>বেস টেমপ্লেট ডাউনলোড করুন</div>
          <div class="mb-2"><i class="bi bi-2-circle me-2 text-primary"></i><a href="master-prompt.php">মাস্টার প্রম্পট</a> তৈরি করে AI দিয়ে কাস্টমাইজ করুন</div>
          <div class="mb-2"><i class="bi bi-3-circle me-2 text-primary"></i>Blogger → Theme → Upload</div>
          <div><i class="bi bi-4-circle me-2 text-primary"></i>সাইট ইনস্টল হলেই <a href="sites.php">ওয়েবসাইটসমূহ</a>-এ অটো-জমা হবে</div>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
var CSRF = document.getElementById('btl_csrf').value;
var planData = <?php echo json_encode($plans, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

/* স্টাইল কার্ড ভিজুয়াল সিলেকশন */
document.querySelectorAll('.style-card').forEach(function (card) {
  card.closest('label').addEventListener('click', function () {
    document.querySelectorAll('.style-card').forEach(function (c) { c.classList.remove('selected'); });
    card.classList.add('selected');
  });
});
/* প্রাথমিক সিলেক্টেড */
var firstStyle = document.querySelector('input[name="style"]:checked');
if (firstStyle) firstStyle.closest('label').querySelector('.style-card').classList.add('selected');

/* প্ল্যান হিন্ট */
document.getElementById('planSel').addEventListener('change', function () {
  var p = planData.filter(function (x) { return x.id == this.value; }.bind(this))[0];
  var hint = document.getElementById('planHint');
  if (!p) { hint.textContent = ''; return; }
  var feats = (p.features || '').split('\n').filter(function (s) { return s.trim(); });
  hint.textContent = feats.length ? ('ফিচার: ' + feats.slice(0, 3).join(', ')) : '';
});

function doBuild(e) {
  e.preventDefault();
  var f = document.getElementById('builderForm');
  var payload = {
    csrf: CSRF,
    style: (f.querySelector('input[name=style]:checked') || {}).value || 'blog',
    theme_id: f.querySelector('[name=theme_id]').value,
    plan_id: f.querySelector('[name=plan_id]').value,
    title: f.querySelector('[name=title]').value,
    author: f.querySelector('[name=author]').value,
    include_checker: f.querySelector('[name=include_checker]').checked ? 1 : 0
  };
  var b = document.getElementById('buildBtn');
  b.disabled = true;
  b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> তৈরি হচ্ছে…';
  fetch('?action=download', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  }).then(function (r) {
    if (!r.ok) throw new Error('HTTP ' + r.status);
    var cd = r.headers.get('Content-Disposition') || '';
    var m = cd.match(/filename="([^"]+)"/);
    return r.blob().then(function (bl) { return { blob: bl, name: m ? m[1] : 'btl-base-template.xml' }; });
  }).then(function (x) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(x.blob);
    a.download = x.name;
    document.body.appendChild(a); a.click(); a.remove();
    BTL.toast('বেস টেমপ্লেট তৈরি ✓ (' + x.name + ')', 'success');
    setTimeout(function () { location.reload(); }, 900);
  }).catch(function (e2) {
    BTL.toast('বিল্ড ব্যর্থ: ' + e2.message, 'danger');
    b.disabled = false;
    b.innerHTML = '<i class="bi bi-download me-2"></i>বেস টেমপ্লেট তৈরি করে ডাউনলোড';
  });
  return false;
}
</script>
<?php admin_footer(); ?>
