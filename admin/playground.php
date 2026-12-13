<?php
/**
 * BTL - Admin: API প্লেগ্রাউন্ড
 * রিয়েল এন্ডপয়েন্টে লাইভ টেস্ট করা যায়।
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin_page();

$themes = qall('SELECT id, name, slug, checker_key FROM themes ORDER BY name');
$themesJson = json_encode(array_map(function ($t) {
    return array('id' => (int)$t['id'], 'name' => $t['name'], 'slug' => $t['slug'], 'key' => $t['checker_key']);
}, $themes), JSON_UNESCAPED_UNICODE);
$panelUrl = panel_base();

admin_header('API প্লেগ্রাউন্ড', 'playground');
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="bi bi-terminal me-2"></i>রিকোয়েস্ট বিল্ডার</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">এন্ডপয়েন্ট</label>
            <select class="form-select" id="pgEndpoint">
              <option value="verify">verify.php (GET — লাইসেন্স যাচাই)</option>
              <option value="ping">ping.php (POST — অটো-রেজিস্টার)</option>
              <option value="activate">activate.php (POST — কী দিয়ে অ্যাক্টিভেট)</option>
              <option value="request">request.php (POST — সাপোর্ট/পেমেন্ট রিকোয়েস্ট)</option>
              <option value="status">status.php (GET — সিস্টেম স্ট্যাটাস)</option>
            </select></div>
          <div class="col-md-6"><label class="form-label">থিম (চেকার কী অটো-বসে)</label>
            <select class="form-select" id="pgTheme">
              <option value="">— থিম বাছাই —</option>
              <?php foreach ($themes as $t): ?><option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-md-6"><label class="form-label">Checker Key</label><input class="form-control mono fs-13" id="pgKey"></div>
          <div class="col-md-6"><label class="form-label">Hostname</label><input class="form-control mono fs-13" id="pgHost" placeholder="demo.blogspot.com"></div>
          <div class="col-md-6"><label class="form-label">License Key (activate/request)</label><input class="form-control mono fs-13" id="pgLicKey" placeholder="BTL-XXXX-XXXX-XXXX"></div>
          <div class="col-md-6"><label class="form-label">Request Type (request.php)</label>
            <select class="form-select" id="pgType"><option value="support">support</option><option value="activation">activation</option><option value="payment">payment</option></select></div>
          <div class="col-md-6"><label class="form-label">নাম</label><input class="form-control" id="pgName" value="টেস্ট ইউজার"></div>
          <div class="col-md-6"><label class="form-label">ইমেইল</label><input class="form-control" id="pgEmail" value="test@example.com"></div>
          <div class="col-md-12"><label class="form-label">মেসেজ</label><input class="form-control" id="pgMsg" value="প্লেগ্রাউন্ড থেকে টেস্ট রিকোয়েস্ট"></div>
        </div>
        <div class="d-flex gap-2 mt-3">
          <button class="btn btn-primary flex-fill" id="pgSend"><i class="bi bi-send me-1"></i>রিকোয়েস্ট পাঠান</button>
          <button class="btn btn-light" id="pgClear">ক্লিয়ার</button>
        </div>
        <div class="mini-note mt-2">কাস্টম hostname দিলে সেই নামেই সাইট রেজিস্টার/ভেরিফাই হবে — নিজের ডেমো ব্লগের হোস্টনেম দিয়ে পূর্ণ ফ্লো টেস্ট করতে পারেন।</div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center"><i class="bi bi-braces me-2"></i>রেসপনস
        <span class="ms-auto" id="pgMeta" class="mini-note"></span></div>
      <div class="card-body">
        <pre class="btl-json" id="pgOut" style="min-height:420px">// বাম দিক থেকে "রিকোয়েস্ট পাঠান" চাপলে লাইভ JSON রেসপনস এখানে আসবে</pre>
      </div>
    </div>
  </div>
</div>

<script>
var themesData = <?php echo $themesJson; ?>;
var apiBase = <?php echo json_encode($panelUrl . '/api/'); ?>;

document.getElementById('pgTheme').onchange = function () {
  var t = themesData.filter(function (x) { return x.id == this.value; }.bind(this))[0];
  if (t) document.getElementById('pgKey').value = t.key;
};
function pgPayload() {
  return {
    key: document.getElementById('pgKey').value.trim(),
    hostname: document.getElementById('pgHost').value.trim(),
    license_key: document.getElementById('pgLicKey').value.trim(),
    type: document.getElementById('pgType').value,
    name: document.getElementById('pgName').value,
    email: document.getElementById('pgEmail').value,
    phone: '',
    message: document.getElementById('pgMsg').value,
    title: 'প্লেগ্রাউন্ড টেস্ট', url: 'https://' + document.getElementById('pgHost').value, blog_id: ''
  };
}
function showOut(text, meta) {
  document.getElementById('pgOut').textContent = text;
  document.getElementById('pgMeta').textContent = meta || '';
}
document.getElementById('pgSend').onclick = function () {
  var ep = document.getElementById('pgEndpoint').value;
  var p = pgPayload();
  var t0 = Date.now();
  if (ep === 'status') {
    fetch(apiBase + 'status.php').then(function (r) { return r.json(); })
      .then(function (j) { showOut(JSON.stringify(j, null, 2), 'HTTP 200 • ' + (Date.now() - t0) + 'ms'); })
      .catch(function (e) { showOut('error: ' + e.message); });
    return;
  }
  if (ep === 'verify') {
    var u = apiBase + 'verify.php?key=' + encodeURIComponent(p.key) + '&hostname=' + encodeURIComponent(p.hostname)
      + '&title=' + encodeURIComponent(p.title) + '&t=' + Date.now();
    fetch(u).then(function (r) { return r.json(); })
      .then(function (j) { showOut(JSON.stringify(j, null, 2), 'HTTP 200 • ' + (Date.now() - t0) + 'ms'); })
      .catch(function (e) { showOut('error: ' + e.message); });
    return;
  }
  var url = apiBase + (ep === 'ping' ? 'ping.php' : ep === 'activate' ? 'activate.php' : 'request.php');
  var body = p;
  if (ep === 'ping') body = { key: p.key, hostname: p.hostname, title: p.title, url: p.url, blog_id: '', lang: 'bn', screen: '390x844', ua: navigator.userAgent };
  fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
    .then(function (r) { return r.json(); })
    .then(function (j) { showOut(JSON.stringify(j, null, 2), 'HTTP 200 • ' + (Date.now() - t0) + 'ms'); })
    .catch(function (e) { showOut('error: ' + e.message); });
};
document.getElementById('pgClear').onclick = function () {
  showOut('// ক্লিয়ার হয়েছে'); document.getElementById('pgMeta').textContent = '';
};
</script>
<?php admin_footer(); ?>
