<?php
/**
 * ============================================================
 * BTL - Admin: ওয়েবসাইটসমূহ (রিমোট কন্ট্রোল)
 * থিম ইনস্টল হলে সাইট অটোমেটিক এখানে জমা হয়।
 * এখান থেকে: লাইসেন্স বাইন্ড/অ্যাক্টিভেট, ব্লক/আনব্লক,
 * রিমোট নোটিশ পাঠানো, বিস্তারিত ইভেন্ট দেখা, ডিলিট।
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin_page();

/* ================= AJAX অ্যাকশন ================= */
if (isset($_GET['action'])) {
    csrf_check();
    $inp = input_json();
    $action = $_GET['action'];
    try {
        if ($action === 'detail') {
            $id = (int)($inp['id'] ?? 0);
            $s = qone('SELECT s.*, t.name AS theme_name, l.license_key, l.license_type, l.expires_at, l.is_active AS lic_active
                       FROM sites s LEFT JOIN themes t ON t.id = s.theme_id LEFT JOIN licenses l ON l.id = s.license_id
                       WHERE s.id = ?', array($id));
            if (!$s) json_fail('সাইট পাওয়া যায়নি');
            $events = qall('SELECT * FROM site_events WHERE site_id = ? ORDER BY created_at DESC LIMIT 30', array($id));
            $licenses = qall('SELECT l.id, l.license_key, l.domain, l.is_active, l.expires_at, t.name AS theme_name FROM licenses l JOIN themes t ON t.id = l.theme_id ORDER BY l.is_active DESC, l.id DESC LIMIT 200');
            json_ok(array('site' => $s, 'events' => $events, 'licenses' => $licenses));
        }
        if ($action === 'set_license') {
            $id = (int)($inp['id'] ?? 0);
            $licId = (int)($inp['license_id'] ?? 0);
            $s = qone('SELECT * FROM sites WHERE id = ?', array($id));
            if (!$s) json_fail('সাইট পাওয়া যায়নি');
            if ($licId) {
                $lic = qone('SELECT * FROM licenses WHERE id = ?', array($licId));
                if (!$lic) json_fail('লাইসেন্স পাওয়া যায়নি');
                q('UPDATE licenses SET is_active = 1, domain = ? WHERE id = ?', array($s['hostname'], (int)$lic['id']));
                q('UPDATE sites SET license_id = ?, theme_id = ?, status = ?, last_seen = ? WHERE id = ?',
                  array((int)$lic['id'], (int)$lic['theme_id'], 'active', now(), (int)$s['id']));
                sync_license_firebase(qone('SELECT * FROM licenses WHERE id = ?', array((int)$lic['id'])));
                log_event($id, $s['hostname'], 'panel_activate', 'লাইসেন্স বাইন্ড: ' . $lic['license_key']);
                log_activity('site_license_set', $s['hostname'] . ' ← ' . $lic['license_key'], current_admin()['id']);
                json_ok(array('message' => 'লাইসেন্স বাইন্ড ও সক্রিয় হয়েছে ✓'));
            } else {
                q('UPDATE sites SET license_id = NULL, status = ? WHERE id = ?', array('pending', (int)$s['id']));
                log_activity('site_license_removed', $s['hostname'], current_admin()['id']);
                json_ok(array('message' => 'লাইসেন্স সংযোগ বিচ্ছিন্ন হয়েছে'));
            }
        }
        if ($action === 'block' || $action === 'unblock') {
            $id = (int)($inp['id'] ?? 0);
            $s = qone('SELECT * FROM sites WHERE id = ?', array($id));
            if (!$s) json_fail('সাইট পাওয়া যায়নি');
            $blocked = $action === 'block';
            q('UPDATE sites SET status = ? WHERE id = ?', array($blocked ? 'blocked' : 'pending', (int)$s['id']));
            if (!$blocked) log_event($id, $s['hostname'], 'unblock', 'আনব্লক');
            else log_event($id, $s['hostname'], 'block', 'ব্লক');
            log_activity($blocked ? 'site_blocked' : 'site_unblocked', $s['hostname'], current_admin()['id']);
            json_ok(array('message' => $blocked ? 'সাইট ব্লক করা হয়েছে — ভিজিটরের কাছে ব্লক মেসেজ দেখাবে' : 'ব্লক সরানো হয়েছে'));
        }
        if ($action === 'notice') {
            $id = (int)($inp['id'] ?? 0);
            $text = mb_substr(trim((string)($inp['text'] ?? '')), 0, 300);
            $s = qone('SELECT * FROM sites WHERE id = ?', array($id));
            if (!$s) json_fail('সাইট পাওয়া যায়নি');
            q('UPDATE sites SET remote_notice = ? WHERE id = ?', array($text !== '' ? $text : null, (int)$s['id']));
            if ($text !== '') log_event($id, $s['hostname'], 'notice_sent', mb_substr($text, 0, 100));
            log_activity('site_notice', $s['hostname'] . ': ' . mb_substr($text, 0, 80), current_admin()['id']);
            json_ok(array('message' => $text !== '' ? 'নোটিশ সেট হয়েছে — পরের লোডে সাইটে দেখা যাবে' : 'নোটিশ মুছে ফেলা হয়েছে'));
        }
        if ($action === 'delete') {
            $id = (int)($inp['id'] ?? 0);
            $s = qone('SELECT * FROM sites WHERE id = ?', array($id));
            if (!$s) json_fail('সাইট পাওয়া যায়নি');
            q('DELETE FROM site_events WHERE site_id = ?', array($id));
            q('DELETE FROM sites WHERE id = ?', array($id));
            log_activity('site_deleted', $s['hostname'], current_admin()['id']);
            json_ok(array('message' => 'সাইট মুছে ফেলা হয়েছে'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

/* ================= তালিকা ================= */
$search = trim($_GET['s'] ?? '');
$status = trim($_GET['st'] ?? '');
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 20;
$where = array(); $params = array();
if ($search !== '') { $where[] = '(s.hostname LIKE ? OR s.site_title LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status !== '') { $where[] = 's.status = ?'; $params[] = $status; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = (int)qv('SELECT COUNT(*) FROM sites s' . $whereSql, $params);
$pages = max(1, (int)ceil($total / $per));
$offset = ($page - 1) * $per;
$rows = qall('SELECT s.*, t.name AS theme_name, l.license_key FROM sites s LEFT JOIN themes t ON t.id = s.theme_id LEFT JOIN licenses l ON l.id = s.license_id'
        . $whereSql . " ORDER BY s.last_seen DESC LIMIT $per OFFSET $offset", $params);

admin_header('ওয়েবসাইটসমূহ', 'sites');
?>
<div class="filter-bar">
  <input class="form-control" placeholder="সার্চ: ডোমেইন/টাইটেল…" value="<?php echo e($search); ?>"
         data-table-filter="#sitesTable">
  <form method="get" class="d-flex gap-2">
    <select name="st" class="form-select" onchange="this.form.submit()">
      <option value="">সব স্ট্যাটাস</option>
      <?php foreach (array('active' => 'সক্রিয়', 'pending' => 'অপেক্ষমাণ', 'inactive' => 'নিষ্ক্রিয়', 'blocked' => 'ব্লকড') as $k => $v): ?>
        <option value="<?php echo e($k); ?>" <?php echo $status === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <span class="ms-auto badge bg-primary-subtle text-primary-emphasis"><?php echo $total; ?> সাইট</span>
</div>

<div class="card">
  <div class="card-body table-wrap">
    <table class="table table-hover align-middle" id="sitesTable">
      <thead><tr>
        <th>সাইট</th><th class="d-none d-md-table-cell">থিম</th><th class="d-none d-md-table-cell">লাইসেন্স</th>
        <th>স্ট্যাটাস</th><th class="d-none d-sm-table-cell">পেজভিউ</th><th class="d-none d-sm-table-cell">শেষ দেখা</th><th>অ্যাকশন</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $s): ?>
        <tr data-id="<?php echo (int)$s['id']; ?>">
          <td>
            <a href="<?php echo e(($s['site_url'] ?: '//' . $s['hostname'])); ?>" target="_blank" rel="noopener" class="fw-sb text-decoration-none"><?php echo e($s['hostname']); ?></a>
            <div class="mini-note d-md-none"><?php echo e($s['theme_name'] ?: '—'); ?></div>
            <div class="mini-note"><?php echo e(mb_substr($s['site_title'], 0, 40)); ?></div>
          </td>
          <td class="fs-13 d-none d-md-table-cell"><?php echo e($s['theme_name'] ?: '—'); ?></td>
          <td class="mono fs-13 d-none d-md-table-cell"><?php echo e($s['license_key'] ?: '—'); ?></td>
          <td><span class="badge bg-<?php echo status_badge_class($s['status']); ?>"><?php echo e($s['status']); ?></span></td>
          <td class="fs-13 d-none d-sm-table-cell"><?php echo number_format((int)$s['pageviews']); ?></td>
          <td class="fs-13 d-none d-sm-table-cell"><?php echo time_ago($s['last_seen']); ?></td>
          <td>
            <div class="gap-actions">
              <button class="btn btn-soft btn-sm" data-site-detail="<?php echo (int)$s['id']; ?>" title="বিস্তারিত + রিমোট কন্ট্রোল"><i class="bi bi-sliders2"></i></button>
              <button class="btn btn-outline-danger btn-sm btn-icon" data-site-del="<?php echo (int)$s['id']; ?>" data-confirm="সাইট মুছে ফেলবেন?" title="ডিলিট"><i class="bi bi-trash3"></i></button>
            </div>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted2 py-5">
          <i class="bi bi-globe2 fs-1 d-block mb-2 opacity-50"></i>কোনো সাইট নেই। থিমের চেকার কোড কোনো ব্লগে বসালে সাইট <b>অটোমেটিক</b> এখানে জমা হবে।
        </td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-3"><ul class="pagination pagination-sm">
  <?php for ($i = 1; $i <= $pages; $i++): if (abs($i - $page) > 3 && $i != 1 && $i != $pages) continue; ?>
    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
      <a class="page-link" href="?s=<?php echo e($search); ?>&st=<?php echo e($status); ?>&p=<?php echo $i; ?>"><?php echo $i; ?></a>
    </li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<!-- ===== সাইট ডিটেইল + রিমোট কন্ট্রোল মোডাল ===== -->
<div class="modal fade" id="siteModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-sliders2 me-2"></i><span id="smHostname"></span> — রিমোট কন্ট্রোল</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="smBody">
        <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
      </div>
    </div>
  </div>
</div>

<script>
var smModal = new bootstrap.Modal(document.getElementById('siteModal'));

function siteDetail(id) {
  smModal.show();
  var body = document.getElementById('smBody');
  body.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>';
  BTL.api('?action=detail', { id: id }).then(function (r) {
    if (!r.ok) { BTL.toast(r.error, 'danger'); smModal.hide(); return; }
    var s = r.site, lic = s;
    var infoHtml = '';
    try { infoHtml = JSON.stringify(JSON.parse(s.site_info || '{}'), null, 2); } catch (e) { infoHtml = s.site_info || '{}'; }

    var licOptions = '<option value="0">— লাইসেন্স সংযোগ বিচ্ছিন্ন রাখুন —</option>';
    r.licenses.forEach(function (l) {
      var label = l.license_key + ' (' + l.theme_name + ')' + (l.domain ? ' [' + l.domain + ']' : ' [আনবাউন্ড]') + (l.is_active == 1 ? ' ✓সক্রিয়' : '');
      licOptions += '<option value="' + l.id + '"' + (s.license_id == l.id ? ' selected' : '') + '>' + BTL.esc(label) + '</option>';
    });

    var evHtml = '';
    r.events.forEach(function (ev) {
      evHtml += '<li class="list-group-item py-2 fs-13 d-flex justify-content-between"><span><span class="badge bg-light text-dark me-2">' + BTL.esc(ev.event_type) + '</span>' + BTL.esc(ev.event_data) + '</span><small class="text-muted2 text-nowrap">' + BTL.esc(ev.created_at) + '</small></li>';
    });
    if (!evHtml) evHtml = '<li class="list-group-item fs-13 text-muted2">কোনো ইভেন্ট নেই</li>';

    body.innerHTML =
      '<div class="row g-3">' +
        '<div class="col-md-6"><div class="card"><div class="card-body fs-13">' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">সাইট:</span><b>' + BTL.esc(s.hostname) + '</b></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">টাইটেল:</span><span>' + BTL.esc(s.site_title || '—') + '</span></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">থিম:</span><span>' + BTL.esc(s.theme_name || '—') + '</span></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">লাইসেন্স:</span><span class="mono">' + BTL.esc(s.license_key || '—') + '</span></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">Blog ID:</span><span class="mono">' + BTL.esc(s.blog_id || '—') + '</span></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">চেকার:</span><span>' + BTL.esc(s.checker_version || '—') + '</span></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">IP:</span><span class="mono">' + BTL.esc(s.last_ip || '—') + '</span></div>' +
          '<div class="d-flex justify-content-between mb-1"><span class="text-muted2">পেজভিউ:</span><b>' + (s.pageviews || 0) + '</b></div>' +
          '<div class="d-flex justify-content-between"><span class="text-muted2">প্রথম দেখা:</span><span>' + BTL.esc(s.first_seen || '—') + '</span></div>' +
        '</div></div></div>' +
        '<div class="col-md-6"><div class="card"><div class="card-header py-2">রিমোট কন্ট্রোল</div><div class="card-body">' +
          '<label class="form-label">লাইসেন্স বাইন্ড + সক্রিয় করুন</label>' +
          '<select class="form-select mb-2" id="smLic">' + licOptions + '</select>' +
          '<button class="btn btn-primary btn-sm w-100 mb-3" id="smLicBtn"><i class="bi bi-key me-1"></i>সেভ + সক্রিয়</button>' +
          '<label class="form-label">রিমোট নোটিশ পাঠান (সাইটের ওপরে ব্যানার দেখাবে)</label>' +
          '<input class="form-control mb-2" id="smNotice" value="' + BTL.esc(s.remote_notice || '') + '" placeholder="যেমন: মেয়াদ শেষের কাছাকাছি, রিনিউ করুন">' +
          '<button class="btn btn-soft btn-sm w-100 mb-2" id="smNoticeBtn"><i class="bi bi-megaphone me-1"></i>নোটিশ সেভ</button>' +
          '<div class="d-flex gap-2">' +
            (s.status === 'blocked'
              ? '<button class="btn btn-success btn-sm flex-fill" id="smUnblock"><i class="bi bi-unlock me-1"></i>আনব্লক</button>'
              : '<button class="btn btn-outline-danger btn-sm flex-fill" id="smBlock"><i class="bi bi-slash-circle me-1"></i>ব্লক করুন</button>') +
            '<a class="btn btn-soft btn-sm flex-fill" href="' + BTL.esc('//' + s.hostname) + '" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>সাইট</a>' +
          '</div>' +
        '</div></div></div>' +
        '<div class="col-12"><label class="form-label">অটো-সংগৃহীত সাইট ইনফো (JSON)</label><pre class="btl-json">' + BTL.esc(infoHtml) + '</pre></div>' +
        '<div class="col-12"><label class="form-label">ইভেন্ট হিস্ট্রি</label><ul class="list-group" style="max-height:220px;overflow:auto">' + evHtml + '</ul></div>' +
      '</div>';

    body.querySelector('#smLicBtn').onclick = function () {
      BTL.api('?action=set_license', { id: id, license_id: body.querySelector('#smLic').value }).then(function (r) {
        BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
        if (r.ok) setTimeout(function () { location.reload(); }, 700);
      });
    };
    body.querySelector('#smNoticeBtn').onclick = function () {
      BTL.api('?action=notice', { id: id, text: body.querySelector('#smNotice').value }).then(function (r) {
        BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
      });
    };
    var b1 = body.querySelector('#smBlock'), b2 = body.querySelector('#smUnblock');
    if (b1) b1.onclick = function () {
      if (!confirm('সাইট ব্লক করবেন? ভিজিটর লক স্ক্রিন দেখবে।')) return;
      BTL.api('?action=block', { id: id }).then(function (r) { BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger'); if (r.ok) setTimeout(function () { location.reload(); }, 700); });
    };
    if (b2) b2.onclick = function () {
      BTL.api('?action=unblock', { id: id }).then(function (r) { BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger'); if (r.ok) setTimeout(function () { location.reload(); }, 700); });
    };
  }).catch(function () { BTL.toast('নেটওয়ার্ক সমস্যা', 'danger'); });
}

document.addEventListener('click', function (e) {
  var d = e.target.closest('[data-site-detail]');
  if (d) siteDetail(d.getAttribute('data-site-detail'));
  var del = e.target.closest('[data-site-del]');
  if (del) {
    var id = del.getAttribute('data-site-del');
    if (confirm('এই সাইট মুছে ফেলবেন?')) {
      BTL.api('?action=delete', { id: id }).then(function (r) {
        BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
        if (r.ok) setTimeout(function () { location.reload(); }, 600);
      });
    }
  }
});
</script>
<?php admin_footer(); ?>
