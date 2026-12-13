<?php
/**
 * ============================================================
 * BTL - Admin Dashboard
 * স্ট্যাট কার্ড + Chart.js চার্ট + সাম্প্রতিক অ্যাক্টিভিটি
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin_page();

$stats = array('sites' => 0, 'sites_active' => 0, 'sites_pending' => 0, 'sites_blocked' => 0,
               'lic' => 0, 'lic_active' => 0, 'lic_expired' => 0, 'req_pending' => 0,
               'themes' => 0, 'images' => 0, 'pv_total' => 0, 'pv_today' => 0);
$recentSites = array(); $recentReq = array(); $recentLogs = array();
$chartLine = array('labels' => array(), 'data' => array());
$chartDough = array('labels' => array(), 'data' => array());
$chartBar = array('labels' => array(), 'data' => array());

try {
    $stats['sites']        = (int)qv('SELECT COUNT(*) FROM sites');
    $stats['sites_active'] = (int)qv("SELECT COUNT(*) FROM sites WHERE status = 'active'");
    $stats['sites_pending']= (int)qv("SELECT COUNT(*) FROM sites WHERE status = 'pending'");
    $stats['sites_blocked']= (int)qv("SELECT COUNT(*) FROM sites WHERE status = 'blocked'");
    $stats['lic']          = (int)qv('SELECT COUNT(*) FROM licenses');
    $stats['lic_active']   = (int)qv('SELECT COUNT(*) FROM licenses WHERE is_active = 1 AND (expires_at IS NULL OR expires_at >= ?)', array(now()));
    $stats['lic_expired']  = (int)qv('SELECT COUNT(*) FROM licenses WHERE expires_at IS NOT NULL AND expires_at < ?', array(now()));
    $stats['req_pending']  = (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'pending'");
    $stats['themes']       = (int)qv('SELECT COUNT(*) FROM themes');
    $stats['images']       = (int)qv('SELECT COUNT(*) FROM images');
    $stats['pv_total']     = (int)qv('SELECT COALESCE(SUM(pageviews),0) FROM sites');
    $stats['pv_today']     = (int)qv("SELECT COUNT(*) FROM site_events WHERE event_type = 'verify' AND created_at >= ?", array(date('Y-m-d 00:00:00')));

    $recentSites = qall('SELECT s.*, t.name AS theme_name FROM sites s LEFT JOIN themes t ON t.id = s.theme_id ORDER BY s.last_seen DESC LIMIT 8');
    $recentReq   = qall('SELECT * FROM requests ORDER BY created_at DESC LIMIT 6');
    $recentLogs  = qall('SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 8');

    // ১৪ দিনের ভেরিফাই অ্যাক্টিভিটি
    $evRows = qall("SELECT DATE(created_at) d, COUNT(*) c FROM site_events WHERE event_type = 'verify' AND created_at >= ? GROUP BY DATE(created_at)", array(date('Y-m-d 00:00:00', time() - 13 * 86400)));
    $evMap = array();
    foreach ($evRows as $r) $evMap[$r['d']] = (int)$r['c'];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', time() - $i * 86400);
        $chartLine['labels'][] = date('d M', strtotime($d));
        $chartLine['data'][] = isset($evMap[$d]) ? $evMap[$d] : 0;
    }

    // লাইসেন্স স্ট্যাটাস ডিস্ট্রিবিউশন
    $chartDough['labels'] = array('সক্রিয়', 'নিষ্ক্রিয়', 'মেয়াদোত্তীর্ণ', 'সাইট অপেক্ষমাণ');
    $chartDough['data'] = array($stats['lic_active'], max(0, $stats['lic'] - $stats['lic_active'] - $stats['lic_expired']), $stats['lic_expired'], $stats['sites_pending']);

    // টপ ৫ সাইট (পেজভিউ)
    $top = qall('SELECT hostname, pageviews FROM sites ORDER BY pageviews DESC LIMIT 5');
    foreach ($top as $r) { $chartBar['labels'][] = $r['hostname']; $chartBar['data'][] = (int)$r['pageviews']; }
} catch (Exception $e) { $dbError = $e->getMessage(); }

admin_header('ড্যাশবোর্ড', 'index');
?>

<?php if (!$stats['themes']): ?>
<div class="alert alert-info d-flex align-items-center gap-2">
  <i class="bi bi-info-circle fs-5"></i>
  <div>
    <b>শুরু করুন:</b> প্রথমে একটি <a href="themes.php">থিম তৈরি</a> করুন → চাইলে <a href="template-builder.php">টেমপ্লেট বিল্ডার</a> দিয়ে বেস টেমপ্লেট ডাউনলোড করুন (চেকার কোড অটো-এমবেড) → ব্লগে ইনস্টল হলেই সাইট অটোমেটিক এখানে জমা হবে!
  </div>
</div>
<?php endif; ?>

<div class="row g-3 mb-1">
  <div class="col-6 col-lg-3 col-md-4">
    <div class="stat-card"><div class="sc-row"><div class="sc-icon sc-i1"><i class="bi bi-globe2"></i></div>
      <div><div class="sc-num"><?php echo $stats['sites']; ?></div><div class="sc-label">মোট ওয়েবসাইট</div></div></div>
      <div class="sc-sub"><span class="badge bg-success"><?php echo $stats['sites_active']; ?> সক্রিয়</span> <span class="badge bg-warning text-dark"><?php echo $stats['sites_pending']; ?> অপেক্ষমাণ</span> <span class="badge bg-danger"><?php echo $stats['sites_blocked']; ?> ব্লকড</span></div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-md-4">
    <div class="stat-card"><div class="sc-row"><div class="sc-icon sc-i2"><i class="bi bi-key"></i></div>
      <div><div class="sc-num"><?php echo $stats['lic_active']; ?></div><div class="sc-label">সক্রিয় লাইসেন্স</div></div></div>
      <div class="sc-sub">মোট <?php echo $stats['lic']; ?> • মেয়াদোত্তীর্ণ <?php echo $stats['lic_expired']; ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-md-4">
    <div class="stat-card"><div class="sc-row"><div class="sc-icon sc-i3"><i class="bi bi-inbox"></i></div>
      <div><div class="sc-num"><?php echo $stats['req_pending']; ?></div><div class="sc-label">অপেক্ষমাণ রিকোয়েস্ট</div></div></div>
      <div class="sc-sub"><a href="requests.php">Accept / Reject করুন →</a></div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-md-4">
    <div class="stat-card"><div class="sc-row"><div class="sc-icon sc-i5"><i class="bi bi-graph-up-arrow"></i></div>
      <div><div class="sc-num"><?php echo $stats['pv_today']; ?></div><div class="sc-label">আজকের ভেরিফাই</div></div></div>
      <div class="sc-sub">সর্বমোট পেজভিউ: <?php echo $stats['pv_total']; ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-md-4">
    <div class="stat-card"><div class="sc-row"><div class="sc-icon sc-i6"><i class="bi bi-palette2"></i></div>
      <div><div class="sc-num"><?php echo $stats['themes']; ?></div><div class="sc-label">থিম</div></div></div>
      <div class="sc-sub"><a href="themes.php">ম্যানেজ করুন →</a></div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-md-4">
    <div class="stat-card"><div class="sc-row"><div class="sc-icon sc-i4"><i class="bi bi-images"></i></div>
      <div><div class="sc-num"><?php echo $stats['images']; ?></div><div class="sc-label">হোস্ট করা ইমেজ</div></div></div>
      <div class="sc-sub">GitHub + jsDelivr CDN</div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1 mb-1">
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-activity me-2"></i>লাইসেন্স ভেরিফাই — শেষ ১৪ দিন</div>
      <div class="card-body"><div class="chart-box"><canvas id="chLine"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-pie-chart me-2"></i>লাইসেন্স স্ট্যাটাস</div>
      <div class="card-body"><div class="chart-box"><canvas id="chDough"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><i class="bi bi-bar-chart me-2"></i>টপ সাইট (পেজভিউ)</div>
      <div class="card-body"><div class="chart-box"><canvas id="chBar"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><i class="bi bi-globe2 me-2"></i>সাম্প্রতিক ওয়েবসাইট (অটো-রেজিস্টার)</div>
      <div class="card-body table-wrap">
        <table class="table table-hover align-middle">
          <thead><tr><th>সাইট</th><th>থিম</th><th>স্ট্যাটাস</th><th>শেষ দেখা</th></tr></thead>
          <tbody>
          <?php foreach ($recentSites as $s): ?>
            <tr>
              <td><a href="sites.php?s=<?php echo e($s['hostname']); ?>" class="fw-sb text-decoration-none"><?php echo e($s['hostname']); ?></a>
                <div class="mini-note"><?php echo e($s['site_title'] ?: '—'); ?></div></td>
              <td class="fs-13"><?php echo e($s['theme_name'] ?: '—'); ?></td>
              <td><span class="badge bg-<?php echo status_badge_class($s['status']); ?>"><?php echo e($s['status']); ?></span></td>
              <td class="fs-13"><?php echo time_ago($s['last_seen']); ?></td>
            </tr>
          <?php endforeach; if (!$recentSites): ?>
            <tr><td colspan="4" class="text-center text-muted2 py-4">এখনো কোনো সাইট রেজিস্টার হয়নি — থিমে চেকার বসিয়ে টেস্ট করলেই এখানে দেখা যাবে</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header"><i class="bi bi-inbox me-2"></i>সাম্প্রতিক রিকোয়েস্ট</div>
      <div class="card-body table-wrap">
        <table class="table table-hover align-middle">
          <thead><tr><th>সাইট</th><th>ধরন</th><th>নাম</th><th>স্ট্যাটাস</th><th>সময়</th></tr></thead>
          <tbody>
          <?php foreach ($recentReq as $r): ?>
            <tr>
              <td class="fs-13 mono"><?php echo e($r['hostname'] ?: '—'); ?></td>
              <td><span class="badge bg-info-subtle text-info-emphasis"><?php echo e($r['request_type']); ?></span></td>
              <td class="fs-13"><?php echo e($r['name']); ?></td>
              <td><span class="badge bg-<?php echo status_badge_class($r['status']); ?>"><?php echo e($r['status']); ?></span></td>
              <td class="fs-13"><?php echo time_ago($r['created_at']); ?></td>
            </tr>
          <?php endforeach; if (!$recentReq): ?>
            <tr><td colspan="5" class="text-center text-muted2 py-4">কোনো রিকোয়েস্ট নেই</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><i class="bi bi-clock-history me-2"></i>অ্যাক্টিভিটি</div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush">
        <?php foreach ($recentLogs as $l): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center fs-13 py-2">
            <span><span class="badge bg-secondary-subtle text-secondary-emphasis me-2"><?php echo e($l['action']); ?></span><?php echo e(mb_substr($l['details'], 0, 60)); ?></span>
            <small class="text-muted2 text-nowrap"><?php echo time_ago($l['created_at']); ?></small>
          </li>
        <?php endforeach; if (!$recentLogs): ?>
          <li class="list-group-item text-center text-muted2 py-4 fs-13">কোনো অ্যাক্টিভিটি নেই</li>
        <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
window.BTL_CHARTS = [
  { id: 'chLine', type: 'line', data: {
      labels: <?php echo json_encode($chartLine['labels']); ?>,
      datasets: [{ label: 'ভেরিফাই', data: <?php echo json_encode($chartLine['data']); ?>, borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .35, pointRadius: 2 }] },
    options: { scales: { y: { beginAtZero: true, precision: 0 } } } },
  { id: 'chDough', type: 'doughnut', data: {
      labels: <?php echo json_encode($chartDough['labels']); ?>,
      datasets: [{ data: <?php echo json_encode($chartDough['data']); ?>, backgroundColor: ['#16a34a', '#94a3b8', '#b45309', '#eab308'], borderWidth: 0 }] },
    options: { cutout: '62%' } },
  { id: 'chBar', type: 'bar', data: {
      labels: <?php echo json_encode($chartBar['labels']); ?>,
      datasets: [{ label: 'পেজভিউ', data: <?php echo json_encode($chartBar['data']); ?>, backgroundColor: '#6366f1', borderRadius: 6, maxBarThickness: 34 }] },
    options: { scales: { y: { beginAtZero: true, precision: 0 }, x: { ticks: { font: { size: 10 } } } } } }
];
</script>
<?php admin_footer(); ?>
