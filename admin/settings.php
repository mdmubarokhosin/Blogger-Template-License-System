<?php
/**
 * ============================================================
 * BTL - Admin: সেটিংস
 * সাধারণ, GitHub ইমেজ হোস্টিং, Firebase RTDB (অপশনাল),
 * ownpay পেমেন্ট গেটওয়ে (ভবিষ্যতের), সাপোর্ট ইনফো।
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/firebase.php';
require_once __DIR__ . '/../includes/github.php';
require_admin_page();

if (isset($_GET['action'])) {
    csrf_check();
    $inp = input_json();
    $action = $_GET['action'];
    $adminId = current_admin()['id'];
    try {
        if ($action === 'save') {
            $keys = array('panel_name', 'panel_url', 'panel_url_force', 'currency', 'support_email', 'support_phone',
                          'github_token', 'github_repo', 'github_branch', 'github_folder',
                          'firebase_enabled', 'firebase_db_url', 'firebase_secret',
                          'ownpay_enabled', 'ownpay_url', 'ownpay_key', 'ownpay_secret');
            $saved = 0;
            foreach ($keys as $k) {
                if (!array_key_exists($k, $inp)) continue;
                $v = is_bool($inp[$k]) ? ($inp[$k] ? '1' : '0') : (string)$inp[$k];
                set_setting($k, $v);
                $saved++;
            }
            if (trim((string)setting('panel_name', '')) === '') set_setting('panel_name', 'BTL License Panel');
            log_activity('settings_saved', $saved . 'টি সেটিংস আপডেট', $adminId);
            json_ok(array('message' => 'সেটিংস সেভ হয়েছে ✓', 'reload' => false));
        }
        if ($action === 'test_github') {
            $r = GH::test();
            json_ok(array('ok' => $r[0], 'message' => $r[0] ? $r[1] : $r[1]));
        }
        if ($action === 'test_firebase') {
            if (!flag('firebase_enabled')) json_fail('আগে Firebase চালু করে সেভ করুন');
            $r = FB::test();
            json_ok(array('ok' => $r[0], 'message' => $r[0] ? $r[1] : $r[1]));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$s = function ($k, $d = '') { return e(setting($k, $d)); };

admin_header('সেটিংস', 'settings');
?>
<div class="row g-3">
  <div class="col-lg-8">

    <!-- সাধারণ -->
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-sliders me-2"></i>সাধারণ</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">প্যানেলের নাম</label><input class="form-control" id="s-panel_name" value="<?php echo $s('panel_name', 'BTL License Panel'); ?>"></div>
          <div class="col-md-12">
            <label class="form-label d-flex align-items-center justify-content-between">প্যানেল URL (খালি রাখলে ১০০% ডায়নামিক অটো-ডিটেক্ট)
              <span class="badge bg-success fs-13"><i class="bi bi-check-circle me-1"></i>বর্তমান ডায়নামিক URL: <span class="mono"><?php echo e(panel_base() ?: 'auto'); ?></span></span>
            </label>
            <input class="form-control mono fs-13" id="s-panel_url" value="<?php echo $s('panel_url'); ?>" placeholder="খালি রাখুন = অটো-ডিটেক্ট (সুপারিশকৃত)">
            <div class="d-flex align-items-center gap-2 mt-1">
              <input type="checkbox" class="form-check-input" id="s-panel_url_force" <?php echo flag('panel_url_force') ? 'checked' : ''; ?> style="margin:0">
              <label class="form-check-label fs-13" for="s-panel_url_force">নির্দিষ্ট URL ব্যবহার করুন (অটো-ডিটেক্ট বন্ধ — শুধু প্যানেল অন্য পাবলিক ডোমেইনের পেছনে থাকলে)</label>
            </div>
            <div class="form-text">ডিফল্টে খালি রাখুন — ডোমেইন/পোর্ট/সাব-ফোল্ডার বদলালেও এমবেড কোড, ওয়েবহুক লিংক সব নিজে থেকেই সঠিক থাকবে।</div>
          </div>
          <div class="col-md-6"><label class="form-label">কারেন্সি</label><input class="form-control" id="s-currency" value="<?php echo $s('currency', 'USD'); ?>"></div>
          <div class="col-md-6"><label class="form-label">সাপোর্ট ইমেইল (অ্যাক্টিভেশন পেজে দেখায়)</label><input type="email" class="form-control" id="s-support_email" value="<?php echo $s('support_email'); ?>"></div>
          <div class="col-md-6"><label class="form-label">সাপোর্ট ফোন / হোয়াটসঅ্যাপ</label><input class="form-control" id="s-support_phone" value="<?php echo $s('support_phone'); ?>"></div>
        </div>
        <button class="btn btn-primary mt-3 sec-save" data-section="general"><i class="bi bi-check-lg me-1"></i>সাধারণ সেভ</button>
      </div>
    </div>

    <!-- GitHub -->
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-github me-2"></i>GitHub ইমেজ হোস্টিং (jsDelivr CDN)</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Personal Access Token</label><input type="password" class="form-control mono fs-13" id="s-github_token" value="<?php echo $s('github_token'); ?>" placeholder="ghp_xxxx...">
            <div class="form-text">Repo-তে <b>Contents: Read & Write</b> পারমিশন দিন (Fine-grained token)</div></div>
          <div class="col-md-6"><label class="form-label">Repo (user/repo)</label><input class="form-control mono fs-13" id="s-github_repo" value="<?php echo $s('github_repo'); ?>" placeholder="myuser/my-images"></div>
          <div class="col-md-6"><label class="form-label">Branch</label><input class="form-control mono fs-13" id="s-github_branch" value="<?php echo $s('github_branch', 'main'); ?>"></div>
          <div class="col-md-6"><label class="form-label">ফোল্ডার</label><input class="form-control mono fs-13" id="s-github_folder" value="<?php echo $s('github_folder', 'images'); ?>"></div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary sec-save" data-section="github"><i class="bi bi-check-lg me-1"></i>GitHub সেভ</button>
          <button class="btn btn-soft" id="testGh"><i class="bi bi-plug me-1"></i>সংযোগ টেস্ট</button>
        </div>
      </div>
    </div>

    <!-- Firebase -->
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-lightning-charge me-2"></i>Firebase RTDB — অপশনাল (ক্লায়েন্ট দ্রুত-যাচাই)</div>
      <div class="card-body">
        <div class="alert alert-info fs-13 py-2">
          <i class="bi bi-info-circle me-1"></i>
          <b>MySQL ই মূল ডাটাবেস।</b> Firebase RTDB শুধু ক্লায়েন্ট চেকারের দ্রুত ভেরিফিকেশনের জন্য মিরর কপি — চালু করলে লাইসেন্স স্টেট <span class="mono">btl/sites/…</span> পাথে সিঙ্ক হয়। জরুরি অবস্থায় (MySQL ডাউন) চেকার RTDB থেকে পড়তে পারে।
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label d-block">সিঙ্ক চালু করুন</label>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="s-firebase_enabled" <?php echo flag('firebase_enabled') ? 'checked' : ''; ?>>
              <label class="form-check-label fs-13" for="s-firebase_enabled">লাইসেন্স পরিবর্তন অটোমেটিক RTDB-তে যাবে</label>
            </div>
          </div>
          <div class="col-md-6"><label class="form-label">Database URL</label><input class="form-control mono fs-13" id="s-firebase_db_url" value="<?php echo $s('firebase_db_url'); ?>" placeholder="https://xxx-default-rtdb.firebaseio.com"></div>
          <div class="col-md-6"><label class="form-label">Database Secret (legacy token — লেখার পারমিশনের জন্য)</label>
            <input type="password" class="form-control mono fs-13" id="s-firebase_secret" value="<?php echo $s('firebase_secret'); ?>">
            <div class="form-text">Project Settings → Service accounts → Database secrets। খালি রাখলে RTDB রুলস পাবলিক-রাইট হতে হবে (নিরাপদ নয়)।</div></div>
          <div class="col-md-6"><label class="form-label">রিড রুলস (Firebase Console-এ বসান)</label>
            <textarea class="form-control mono fs-13" rows="3" readonly>{
  "rules": {
    "btl": { ".read": true, ".write": false }
  }
}</textarea></div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary sec-save" data-section="firebase"><i class="bi bi-check-lg me-1"></i>Firebase সেভ</button>
          <button class="btn btn-soft" id="testFb"><i class="bi bi-plug me-1"></i>সংযোগ টেস্ট</button>
        </div>
      </div>
    </div>

    <!-- ownpay -->
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-credit-card me-2"></i>ownpay পেমেন্ট গেটওয়ে — ভবিষ্যতের জন্য প্রস্তুত</div>
      <div class="card-body">
        <div class="alert alert-secondary fs-13 py-2"><i class="bi bi-hourglass-split me-1"></i>
          আপাতত বন্ধ রাখুন। গেটওয়ে রেডি হলে এখানে চালু করুন — অ্যাক্টিভেশন পেজে সাথে সাথেই "লাইসেন্স কিনুন" সেকশন দেখা যাবে (থিম → দাম → পেমেন্ট → webhook দিয়ে অটো-অ্যাক্টিভেট)।
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label d-block">ownpay চালু</label>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="s-ownpay_enabled" <?php echo flag('ownpay_enabled') ? 'checked' : ''; ?>>
              <label class="form-check-label fs-13" for="s-ownpay_enabled">অ্যাক্টিভেশন পেজে Buy সেকশন দেখাবে</label>
            </div>
          </div>
          <div class="col-md-6"><label class="form-label">গেটওয়ে Checkout URL</label><input class="form-control mono fs-13" id="s-ownpay_url" value="<?php echo $s('ownpay_url'); ?>" placeholder="https://ownpay.example.com/checkout"></div>
          <div class="col-md-6"><label class="form-label">API Key</label><input type="password" class="form-control mono fs-13" id="s-ownpay_key" value="<?php echo $s('ownpay_key'); ?>"></div>
          <div class="col-md-6"><label class="form-label">Webhook URL (ownpay-কে এটি দিন)</label>
            <div class="input-group"><input class="form-control mono fs-13" readonly value="<?php echo e(panel_base() . '/api/payment/webhook.php'); ?>">
              <button class="btn btn-soft" data-copy="<?php echo e(panel_base() . '/api/payment/webhook.php'); ?>" data-copy-label="Webhook URL"><i class="bi bi-clipboard"></i></button></div>
            <div class="form-text">সিগনেচার: HMAC-SHA256 (APP_SECRET দিয়ে) — docs.php তে বিস্তারিত</div></div>
        </div>
        <button class="btn btn-primary mt-3 sec-save" data-section="ownpay"><i class="bi bi-check-lg me-1"></i>ownpay সেভ</button>
      </div>
    </div>
  </div>

  <!-- সিস্টেম ইনফো -->
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-info-circle me-2"></i>সিস্টেম ইনফো</div>
      <div class="card-body fs-13">
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">PHP:</span><b><?php echo e(PHP_VERSION); ?></b></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">DB ড্রাইভার:</span><b><?php echo e(defined('BTL_DB_DRIVER') ? BTL_DB_DRIVER : 'mysql'); ?></b></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">ডাটাবেস ভার্সন:</span><b><?php echo e((defined('BTL_DB_DRIVER') && BTL_DB_DRIVER === 'sqlite') ? 'SQLite ' . (string)qv('SELECT sqlite_version()') : (string)qv('SELECT VERSION()')); ?></b></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">টাইমজোন:</span><b><?php echo e(date_default_timezone_get()); ?></b></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">সার্ভার টাইম:</span><b><?php echo e(now()); ?></b></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">cURL:</span><b><?php echo function_exists('curl_init') ? '✓' : '✗'; ?></b></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">চেকার ফাইল:</span><b><a href="../assets/js/license-checker.js" target="_blank">license-checker.js</a></b></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><i class="bi bi-shield-check me-2"></i>সিকিউরিটি চেক</div>
      <div class="card-body fs-13">
        <?php
        $installLock = is_file(__DIR__ . '/../data/install.lock');
        $configPerm = is_file(__DIR__ . '/config.php') ? substr(sprintf('%o', fileperms(__DIR__ . '/config.php')), -3) : '644';
        ?>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">install.lock:</span><span class="badge bg-<?php echo $installLock ? 'success' : 'danger'; ?>"><?php echo $installLock ? 'ইনস্টল লক আছে ✓' : 'নেই'; ?></span></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">config.php পারমিশন:</span><span class="badge bg-<?php echo $configPerm <= '644' ? 'success' : 'warning text-dark'; ?>"><?php echo e($configPerm); ?></span></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">HTTPS:</span><span class="badge bg-<?php echo (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'success' : 'secondary'; ?>"><?php echo (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'চালু ✓' : 'বন্ধ'; ?></span></div>
        <div class="d-flex justify-content-between py-1"><span class="text-muted2">APP_SECRET:</span><span class="badge bg-secondary"><?php echo app_secret() !== '' && app_secret() !== 'CHANGE-ME-random-64-char-secret' ? 'সেট ✓' : 'পরিবর্তন করুন!'; ?></span></div>
      </div>
    </div>
  </div>
</div>

<script>
var SECTION_KEYS = {
  general:   ['panel_name', 'panel_url', 'panel_url_force', 'currency', 'support_email', 'support_phone'],
  github:    ['github_token', 'github_repo', 'github_branch', 'github_folder'],
  firebase:  ['firebase_enabled', 'firebase_db_url', 'firebase_secret'],
  ownpay:    ['ownpay_enabled', 'ownpay_url', 'ownpay_key', 'ownpay_secret']
};
document.querySelectorAll('.sec-save').forEach(function (btn) {
  btn.onclick = function () {
    var payload = {};
    SECTION_KEYS[btn.getAttribute('data-section')].forEach(function (k) {
      var el = document.getElementById('s-' + k);
      if (!el) return;
      payload[k] = (el.type === 'checkbox') ? (el.checked ? 1 : 0) : el.value;
    });
    BTL.api('?action=save', payload).then(function (r) {
      BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    });
  };
});
document.getElementById('testGh').onclick = function () {
  this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> টেস্ট…';
  BTL.api('?action=test_github', {}).then(function (r) {
    BTL.toast(r.message || r.error, r.ok ? 'success' : 'danger');
    setTimeout(function () { location.reload(); }, 1500);
  });
};
document.getElementById('testFb').onclick = function () {
  this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> টেস্ট…';
  BTL.api('?action=test_firebase', {}).then(function (r) {
    BTL.toast(r.message || r.error, r.ok ? 'success' : 'danger');
    setTimeout(function () { location.reload(); }, 1500);
  });
};
</script>
<?php admin_footer(); ?>
