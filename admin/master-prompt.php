<?php
/**
 * ============================================================
 * BTL - Admin: মাস্টার প্রম্পট জেনারেটর
 * থিম স্টাইল × প্ল্যান × থিম সিলেক্ট করলে সম্পূর্ণ প্রফেশনাল
 * মাস্টার প্রম্পট তৈরি করে — যেটা AI কে দিয়ে বেস টেমপ্লেট থেকে
 * যেকোনো ধরনের কাস্টম থিম বানানো যায়।
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/prompt.php';
require_once __DIR__ . '/../includes/builder.php';
require_admin_page();

$styles = Builder::styles();
$themes = qall('SELECT id, name, slug, version, author, checker_key, is_active FROM themes ORDER BY name ASC');
$plans = qall('SELECT id, name, slug, price, currency, duration_days, license_type, features FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');

/* ---------- AJAX: প্রম্পট তৈরি ---------- */
if (isset($_GET['action']) && $_GET['action'] === 'compose') {
    csrf_check();
    $inp = input_json();
    $style = trim((string)($inp['style'] ?? 'blog'));
    if (!isset($styles[$style])) $style = 'blog';
    $theme = null; $plan = null;
    $themeId = (int)($inp['theme_id'] ?? 0);
    $planId = (int)($inp['plan_id'] ?? 0);
    if ($themeId) $theme = qone('SELECT * FROM themes WHERE id = ?', array($themeId));
    if ($planId) $plan = qone('SELECT * FROM plans WHERE id = ?', array($planId));

    $r = Prompt::compose($style, $theme, $plan, array(
        'title' => (string)($inp['title'] ?? ''),
        'author' => (string)($inp['author'] ?? ''),
        'dark_mode' => !empty($inp['dark_mode']),
        'custom' => (string)($inp['custom'] ?? ''),
    ));
    log_activity('master_prompt_composed', $style . ($theme ? ' / ' . $theme['name'] : ''), current_admin()['id']);
    json_ok(array('prompt' => $r['prompt'], 'notes' => $r['notes_bn'], 'title' => $r['title']));
}

admin_header('মাস্টার প্রম্পট জেনারেটর', 'master-prompt');
?>
<div class="row g-3 mb-1">
  <div class="col-12">
    <div class="alert alert-info d-flex align-items-start gap-2 mb-0">
      <i class="bi bi-magic fs-5 mt-1"></i>
      <div>
        <b>এটা কী?</b> থিম স্টাইল ও প্ল্যান সিলেক্ট করলে এখানে একটি <b>সম্পূর্ণ মাস্টার প্রম্পট</b> তৈরি হবে — এটি কপি করে যেকোনো AI-কে (ChatGPT, Claude, Gemini) দিলে সে আপনার বেস টেমপ্লেট থেকে সম্পূর্ণ কাস্টম, প্রোডাকশন-গ্রেড Blogger থিম বানিয়ে দিবে। আপনার প্যানেলের থিম সিলেক্ট করলে লাইসেন্স চেকার কোডও প্রম্পটে অটো-বসে যাবে।
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-5">
    <!-- কনফিগারেশন -->
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-sliders me-2"></i>কনফিগারেশন</div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label">থিম স্টাইল</label>
          <select class="form-select" id="mpStyle">
            <?php foreach ($styles as $k => $st): ?>
            <option value="<?php echo e($k); ?>"><?php echo e($st['label']); ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text" id="mpStyleDesc"></div>
        </div>
        <div class="mb-3">
          <label class="form-label">প্যানেল থিম (লাইসেন্স চেকার অটো-যুক্ত হবে)</label>
          <select class="form-select" id="mpTheme">
            <option value="0">— ছাড়া —</option>
            <?php foreach ($themes as $t): ?>
            <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?> (v<?php echo e($t['version']); ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">প্ল্যান (প্ল্যানের ফিচার প্রম্পটে যুক্ত হবে)</label>
          <select class="form-select" id="mpPlan">
            <option value="0">— ছাড়া —</option>
            <?php foreach ($plans as $p): ?>
            <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label">থিমের নাম</label>
            <input class="form-control" id="mpTitle" placeholder="যেমন: Nova Magazine">
          </div>
          <div class="col-6">
            <label class="form-label">লেখক / ব্র্যান্ড</label>
            <input class="form-control" id="mpAuthor" placeholder="ব্র্যান্ডের নাম">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">আপনার নিজের চাওয়া (কাস্টম রিকোয়ারমেন্ট)</label>
          <textarea class="form-control" id="mpCustom" rows="3" placeholder="যেমন: হেডারে লোগো বামে থাকবে, প্রাইমারি রঙ সবুজ, পোস্ট কার্ডে বড় থাম্বনেইল…"></textarea>
          <div class="form-text">এই অংশ প্রম্পটে "CUSTOM REQUIREMENTS" হিসেবে যুক্ত হবে — AI সবচেয়ে বেশি গুরুত্ব দিবে।</div>
        </div>
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="mpDark" checked>
            <label class="form-check-label fs-13" for="mpDark">ডার্ক মোড</label>
          </div>
          <button class="btn btn-primary ms-auto" id="mpComposeBtn"><i class="bi bi-magic me-1"></i>মাস্টার প্রম্পট তৈরি করুন</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-question-circle me-2"></i>কিভাবে ব্যবহার করবেন?</div>
      <div class="card-body fs-13" id="mpNotes">
        <span class="text-muted2">প্রম্পট তৈরি করলে এখানে ধাপে ধাপে নির্দেশনা দেখা যাবে।</span>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center">
        <i class="bi bi-terminal me-2"></i><span id="mpOutTitle" class="me-auto">মাস্টার প্রম্পট</span>
        <button class="btn btn-soft btn-sm" id="mpCopy" disabled><i class="bi bi-clipboard me-1"></i>কপি</button>
      </div>
      <div class="card-body">
        <pre class="btl-json prompt-box" id="mpOut" style="white-space:pre-wrap">← বাম দিকের ফর্ম পূরণ করে "মাস্টার প্রম্পট তৈরি করুন" চাপুন</pre>
      </div>
    </div>
  </div>
</div>

<script>
var mpStyles = <?php echo json_encode($styles, JSON_UNESCAPED_UNICODE); ?>;
var CSRF = document.getElementById('btl_csrf').value;
var currentPrompt = '';

document.getElementById('mpStyle').addEventListener('change', function () {
  var s = mpStyles[this.value];
  document.getElementById('mpStyleDesc').textContent = s ? s.desc : '';
});
document.getElementById('mpStyle').dispatchEvent(new Event('change'));

document.getElementById('mpComposeBtn').addEventListener('click', function () {
  var b = this;
  b.disabled = true;
  b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> তৈরি হচ্ছে…';
  BTL.api('?action=compose', {
    style: document.getElementById('mpStyle').value,
    theme_id: document.getElementById('mpTheme').value,
    plan_id: document.getElementById('mpPlan').value,
    title: document.getElementById('mpTitle').value,
    author: document.getElementById('mpAuthor').value,
    dark_mode: document.getElementById('mpDark').checked ? 1 : 0,
    custom: document.getElementById('mpCustom').value
  }).then(function (r) {
    b.disabled = false;
    b.innerHTML = '<i class="bi bi-magic me-1"></i>মাস্টার প্রম্পট তৈরি করুন';
    if (r.ok) {
      currentPrompt = r.prompt;
      document.getElementById('mpOut').textContent = r.prompt;
      document.getElementById('mpOutTitle').textContent = r.title || 'মাস্টার প্রম্পট';
      document.getElementById('mpNotes').textContent = r.notes || '';
      document.getElementById('mpCopy').disabled = false;
      BTL.toast('মাস্টার প্রম্পট তৈরি হয়েছে ✓', 'success');
    } else BTL.toast(r.error || 'ব্যর্থ', 'danger');
  }).catch(function () {
    b.disabled = false;
    b.innerHTML = '<i class="bi bi-magic me-1"></i>মাস্টার প্রম্পট তৈরি করুন';
    BTL.toast('নেটওয়ার্ক সমস্যা', 'danger');
  });
});

document.getElementById('mpCopy').addEventListener('click', function () {
  if (currentPrompt) BTL.copy(currentPrompt, 'মাস্টার প্রম্পট');
});
</script>
<?php admin_footer(); ?>
