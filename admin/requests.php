<?php
/**
 * ============================================================
 * BTL - Admin: রিকোয়েস্ট (Accept / Reject)
 * সাপোর্ট / অ্যাক্টিভেশন / পেমেন্ট রিকোয়েস্ট।
 * Accept করলে অটো-লাইসেন্স তৈরি + সাইট সক্রিয় করার অপশন।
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
        if ($action === 'process') {
            $id = (int)($inp['id'] ?? 0);
            $decision = ($inp['decision'] ?? '') === 'accept' ? 'accepted' : 'rejected';
            $note = mb_substr(trim((string)($inp['note'] ?? '')), 0, 500);
            $autoCreate = !empty($inp['auto_create']);
            $req = qone('SELECT * FROM requests WHERE id = ?', array($id));
            if (!$req) json_fail('রিকোয়েস্ট পাওয়া যায়নি');
            if ($req['status'] !== 'pending') json_fail('ইতিমধ্যে প্রসেস করা হয়েছে');

            $licKey = null;
            if ($decision === 'accepted' && $autoCreate && $req['hostname']) {
                $theme = null;
                if ($req['site_id']) $theme = qone('SELECT * FROM themes WHERE id = (SELECT theme_id FROM sites WHERE id = ?)', array((int)$req['site_id']));
                if (!$theme) $theme = qone('SELECT * FROM themes WHERE is_active = 1 ORDER BY id LIMIT 1');
                if ($theme) {
                    $key = gen_license_key();
                    while (qv('SELECT COUNT(*) FROM licenses WHERE license_key = ?', array($key))) $key = gen_license_key();
                    $days = max(1, (int)($inp['duration_days'] ?? $theme['default_duration_days']));
                    $life = $days >= 3650;
                    q('INSERT INTO licenses (license_key, theme_id, domain, owner_name, owner_email, owner_phone, license_type, duration_days, price, is_active, activated_at, expires_at, notes, created_by) '
                      . 'VALUES (?,?,?,?,?,?,?,?,?,1,?,?,?,?)', array(
                        $key, (int)$theme['id'], $req['hostname'], $req['name'], $req['email'], $req['phone'],
                        $life ? 'lifetime' : 'standard', $days, (float)$theme['price'], now(),
                        $life ? null : date('Y-m-d H:i:s', time() + $days * 86400),
                        'রিকোয়েস্ট #' . $req['id'] . ' থেকে অটো-তৈরি', $adminId,
                      ));
                    $licKey = $key;
                    $licRow = qone('SELECT * FROM licenses WHERE license_key = ?', array($key));
                    sync_license_firebase($licRow);
                }
                q('UPDATE sites SET status = ?, license_id = (SELECT id FROM licenses WHERE license_key = ?) WHERE hostname = ?',
                  array('active', $key, $req['hostname']));
                $site = qone('SELECT * FROM sites WHERE hostname = ?', array($req['hostname']));
                if ($site) log_event((int)$site['id'], $req['hostname'], 'request_accepted', 'লাইসেন্স: ' . $key);
            }

            q('UPDATE requests SET status = ?, admin_note = ?, processed_by = ?, processed_at = ?, license_key = COALESCE(NULLIF(?, \'\'), license_key) WHERE id = ?',
              array($decision, $note, $adminId, now(), $licKey ?: '', $id));
            log_activity('request_' . $decision, 'রিকোয়েস্ট #' . $id . ' (' . $req['hostname'] . ')' . ($licKey ? ' → ' . $licKey : ''), $adminId);
            json_ok(array('message' => $decision === 'accepted' ? ('Accept সম্পন্ন ✓' . ($licKey ? ' নতুন লাইসেন্স: ' . $licKey : '')) : 'Reject সম্পন্ন'));
        }
        if ($action === 'delete') {
            $id = (int)($inp['id'] ?? 0);
            q('DELETE FROM requests WHERE id = ?', array($id));
            log_activity('request_deleted', 'রিকোয়েস্ট #' . $id, $adminId);
            json_ok(array('message' => 'রিকোয়েস্ট মুছে ফেলা হয়েছে'));
        }
        json_fail('অজানা অ্যাকশন');
    } catch (Exception $e) {
        json_fail('server error: ' . $e->getMessage(), array(), 500);
    }
}

$tab = trim($_GET['tab'] ?? 'pending');
if (!in_array($tab, array('pending', 'accepted', 'rejected'), true)) $tab = 'pending';
$rows = qall('SELECT * FROM requests WHERE status = ? ORDER BY id DESC LIMIT 200', array($tab));
$counts = array(
    'pending' => (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'pending'"),
    'accepted' => (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'accepted'"),
    'rejected' => (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'rejected'"),
);

admin_header('রিকোয়েস্ট', 'requests');
?>
<ul class="nav nav-tabs mb-3">
  <?php foreach (array('pending' => 'অপেক্ষমাণ', 'accepted' => 'Accept হয়েছে', 'rejected' => 'Reject হয়েছে') as $k => $v): ?>
    <li class="nav-item">
      <a class="nav-link <?php echo $tab === $k ? 'active fw-bold' : ''; ?>" href="?tab=<?php echo $k; ?>">
        <?php echo $v; ?> <span class="badge bg-secondary"><?php echo $counts[$k]; ?></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<?php foreach ($rows as $r):
    $siteInfo = json_decode($r['site_info'] ?: '{}', true) ?: array();
?>
<div class="req-card">
  <div class="d-flex flex-wrap align-items-start gap-2">
    <div class="flex-fill">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="mono fw-sb"><?php echo e($r['hostname'] ?: '—'); ?></span>
        <span class="badge bg-info-subtle text-info-emphasis"><?php echo e($r['request_type']); ?></span>
        <span class="badge bg-<?php echo status_badge_class($r['status']); ?>"><?php echo e($r['status']); ?></span>
        <small class="req-meta">#<?php echo (int)$r['id']; ?> • <?php echo time_ago($r['created_at']); ?></small>
      </div>
      <div class="fs-13 mt-2"><i class="bi bi-person me-1"></i><b><?php echo e($r['name']); ?></b>
        <?php if ($r['email']): ?> • <i class="bi bi-envelope me-1"></i><a href="mailto:<?php echo e($r['email']); ?>"><?php echo e($r['email']); ?></a><?php endif; ?>
        <?php if ($r['phone']): ?> • <i class="bi bi-telephone me-1"></i><?php echo e($r['phone']); ?><?php endif; ?>
      </div>
      <?php if ($r['message']): ?><div class="fs-13 mt-1 text-muted2"><i class="bi bi-chat-left-text me-1"></i><?php echo e(mb_substr($r['message'], 0, 220)); ?></div><?php endif; ?>
      <?php if ($r['admin_note']): ?><div class="fs-13 mt-1"><span class="badge bg-light text-dark">নোট: <?php echo e($r['admin_note']); ?></span></div><?php endif; ?>
    </div>
    <div class="d-flex gap-2 align-items-center">
      <?php if ($r['status'] === 'pending'): ?>
        <button class="btn btn-success btn-sm" onclick='reqProcess(<?php echo json_encode(array('id' => (int)$r['id'], 'decision' => 'accept'), JSON_HEX_APOS); ?>)'><i class="bi bi-check-lg me-1"></i>Accept</button>
        <button class="btn btn-outline-danger btn-sm" onclick='reqProcess(<?php echo json_encode(array('id' => (int)$r['id'], 'decision' => 'reject'), JSON_HEX_APOS); ?>)'><i class="bi bi-x-lg me-1"></i>Reject</button>
      <?php else: ?>
        <small class="req-meta">প্রসেসড: <?php echo time_ago($r['processed_at']); ?></small>
      <?php endif; ?>
      <button class="btn btn-soft btn-sm btn-icon" data-bs-toggle="collapse" data-bs-target="#reqInfo<?php echo (int)$r['id']; ?>" title="সাইট ইনফো"><i class="bi bi-info-circle"></i></button>
      <button class="btn btn-outline-danger btn-sm btn-icon" onclick='reqDelete(<?php echo (int)$r['id']; ?>)' title="ডিলিট"><i class="bi bi-trash3"></i></button>
    </div>
  </div>
  <div class="collapse mt-2" id="reqInfo<?php echo (int)$r['id']; ?>">
    <pre class="btl-json"><?php echo e(json_encode($siteInfo, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); ?></pre>
  </div>
</div>
<?php endforeach; if (!$rows): ?>
<div class="card"><div class="card-body text-center text-muted2 py-5">
  <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>এই ট্যাবে কোনো রিকোয়েস্ট নেই
</div></div>
<?php endif; ?>

<!-- ===== Accept মোডাল ===== -->
<div class="modal fade" id="reqModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="reqModalTitle">রিকোয়েস্ট প্রসেস</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="form-check mb-2" id="reqAutoWrap">
          <input class="form-check-input" type="checkbox" id="reqAuto" checked>
          <label class="form-check-label fs-13" for="reqAuto">অটো: নতুন লাইসেন্স তৈরি করে সাইট সক্রিয় করুন</label>
        </div>
        <div class="mb-3" id="reqDaysWrap">
          <label class="form-label">লাইসেন্স মেয়াদ (দিন) — ৩৬৫০+ হলে লাইফটাইম</label>
          <input type="number" class="form-control" id="reqDays" value="365" min="1">
        </div>
        <label class="form-label">অ্যাডমিন নোট (ঐচ্ছিক)</label>
        <textarea class="form-control" id="reqNote" rows="2" placeholder="কাস্টমারকে দেখানোর নোট"></textarea>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">বাতিল</button>
        <button class="btn btn-primary" id="reqGo"><i class="bi bi-check-lg me-1"></i>নিশ্চিত করুন</button>
      </div>
    </div>
  </div>
</div>

<script>
var reqData = null;
var reqModalEl = document.getElementById('reqModal');
var reqModal = new bootstrap.Modal(reqModalEl);
function reqProcess(data) {
  reqData = data;
  document.getElementById('reqModalTitle').textContent = data.decision === 'accept' ? 'Accept করুন' : 'Reject করুন';
  var autoWrap = document.getElementById('reqAutoWrap'), daysWrap = document.getElementById('reqDaysWrap');
  var show = data.decision === 'accept';
  autoWrap.style.display = show ? '' : 'none';
  daysWrap.style.display = show ? '' : 'none';
  document.getElementById('reqNote').value = '';
  reqModal.show();
}
document.getElementById('reqGo').onclick = function () {
  var payload = {
    id: reqData.id, decision: reqData.decision,
    note: document.getElementById('reqNote').value,
    auto_create: document.getElementById('reqAuto').checked,
    duration_days: parseInt(document.getElementById('reqDays').value || '365', 10)
  };
  BTL.api('?action=process', payload).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) { reqModal.hide(); setTimeout(function () { location.reload(); }, 800); }
  });
};
function reqDelete(id) {
  if (!confirm('রিকোয়েস্ট মুছে ফেলবেন?')) return;
  BTL.api('?action=delete', { id: id }).then(function (r) {
    BTL.toast(r.ok ? r.message : r.error, r.ok ? 'success' : 'danger');
    if (r.ok) setTimeout(function () { location.reload(); }, 600);
  });
}
</script>
<?php admin_footer(); ?>
