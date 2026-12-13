<?php
/**
 * ============================================================
 * BTL - Admin Panel Layout (shadcn/ui design)
 * প্রতিটি অ্যাডমিন পেজ admin_header() ও admin_footer() ব্যবহার করে।
 * ------------------------------------------------------------
 * রেসপনসিভ হেডার বার:
 *   • ডেস্কটপ (≥992px): sticky topbar + ফিক্সড সাইডবার নেভিগেশন
 *   • মোবাইল:  burger মেনু → offcanvas sheet, topbar কমপ্যাক্ট
 *   • নোটিফিকেশন বেল (পেন্ডিং রিকোয়েস্ট), ডার্ক মোড টগল,
 *     ইউজার ড্রপডাউন — সব স্ক্রিনে কাজ করে
 * ============================================================
 */
if (!defined('BTL_LAYOUT')) {
    define('BTL_LAYOUT', true);

    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/github.php';

    function admin_nav_items() {
        // সব লিংক admin/ ফোল্ডারের ভেতর থেকে relative —
        // কোনো পেজ থেকেই "/admin/admin/..." ডাবল-প্রিফিক্স হবে না।
        return array(
            'index'           => array('index.php',            'bi-speedometer2',      'ড্যাশবোর্ড'),
            'sites'           => array('sites.php',            'bi-globe2',            'ওয়েবসাইটসমূহ'),
            'licenses'        => array('licenses.php',         'bi-key',               'লাইসেন্স'),
            'requests'        => array('requests.php',         'bi-inbox',             'রিকোয়েস্ট'),
            'themes'          => array('themes.php',           'bi-palette2',          'থিম ম্যানেজার'),
            'plans'           => array('plans.php',            'bi-layers',            'প্ল্যান ম্যানেজার'),
            'template-builder'=> array('template-builder.php', 'bi-braces-asterisk',   'টেমপ্লেট বিল্ডার'),
            'master-prompt'   => array('master-prompt.php',    'bi-magic',             'মাস্টার প্রম্পট'),
            'repo-files'      => array('repo-files.php',       'bi-github',            'Repo ফাইল ম্যানেজার'),
            'images'          => array('images.php',           'bi-images',            'ইমেজ হোস্টিং'),
            'logs'            => array('logs.php',             'bi-clock-history',     'অ্যাক্টিভিটি লগ'),
            'docs'            => array('docs.php',             'bi-book',              'ডকুমেন্টেশন'),
            'playground'      => array('playground.php',       'bi-terminal',          'API প্লেগ্রাউন্ড'),
            'guide'           => array('guide.php',            'bi-lightbulb',         'সহজ গাইড'),
            'settings'        => array('settings.php',         'bi-gear',              'সেটিংস'),
            'status'          => array('../status.php',        'bi-activity',          'স্ট্যাটাস পেজ'),
        );
    }

    function admin_header($title, $active = '') {
        $admin = current_admin();
        if (!$admin) { header('Location: login.php'); exit; }

        $pendingReq = 0; $sitesCount = 0;
        try {
            $pendingReq = (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'pending'");
            $sitesCount = (int)qv('SELECT COUNT(*) FROM sites');
        } catch (Exception $e) {}

        $panelName = defined('PANEL_NAME') ? PANEL_NAME : (function_exists('setting') ? setting('panel_name', 'BTL Panel') : 'BTL Panel');
        // প্যানেলের নিজের অ্যাসেট সবসময় relative — ডোমেইন/পোর্ট বদলালেও প্যানেল ভাঙবে না
        $base = '../';
        $BTL_CSRF = csrf_token();
        $nav = admin_nav_items();
        ?>
<!doctype html>
<html lang="bn" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($title); ?> — <?php echo e($panelName); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?php echo e($base); ?>assets/css/admin.css?v=3.0" rel="stylesheet">
<script>
/* ফ্ল্যাশ ছাড়া ডার্ক মোড (পেজ রেন্ডারের আগেই) */
try { if (localStorage.getItem('btl_theme') === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark'); } catch (e) {}
</script>
</head>
<body>
<div class="btl-wrap">

  <!-- ===== সাইডবার (মোবাইলে offcanvas sheet) ===== -->
  <aside class="btl-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="btlSidebar" aria-label="মেনু">
    <div class="btl-brand">
      <span class="btl-brand-badge"><i class="bi bi-shield-lock-fill"></i></span>
      <span class="btl-brand-text"><?php echo e($panelName); ?></span>
      <button type="button" class="btn-close ms-auto d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#btlSidebar" aria-label="বন্ধ"></button>
    </div>
    <nav class="btl-nav">
      <?php foreach ($nav as $key => $item):
          $url = $item[0]; $icon = $item[1]; $label = $item[2];
          $cls = $key === $active ? ' active' : '';
          $ext = ($key === 'status') ? ' target="_blank" rel="noopener"' : '';
      ?>
      <a href="<?php echo e($url); ?>" class="btl-nav-link<?php echo $cls; ?>"<?php echo $ext; ?>>
        <i class="bi <?php echo e($icon); ?>"></i><span><?php echo e($label); ?></span>
        <?php if ($key === 'requests' && $pendingReq > 0): ?>
          <span class="btl-badge-count"><?php echo $pendingReq; ?></span>
        <?php elseif ($key === 'sites' && $sitesCount > 0): ?>
          <span class="btl-badge-count soft"><?php echo $sitesCount; ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
      <div class="btl-nav-foot">BTL v3.0.1 — প্রোডাকশন<br>MySQL প্রধান + Firebase অপশনাল</div>
    </nav>
  </aside>

  <!-- ===== মূল কন্টেন্ট ===== -->
  <div class="btl-main">
    <header class="btl-topbar">
      <button type="button" class="btl-burger d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#btlSidebar" aria-label="মেনু খুলুন">
        <i class="bi bi-list"></i>
      </button>
      <h1 class="btl-page-title"><?php echo e($title); ?></h1>
      <div class="ms-auto d-flex align-items-center gap-2">
        <?php if ($pendingReq > 0): ?>
        <a href="requests.php" class="btn btn-sm btn-icon position-relative" title="<?php echo $pendingReq; ?>টি পেন্ডিং রিকোয়েস্ট">
          <i class="bi bi-bell"></i>
          <span class="btl-badge-count" style="position:absolute;top:-4px;right:-4px;margin:0"><?php echo $pendingReq > 9 ? '৯+' : $pendingReq; ?></span>
        </a>
        <?php endif; ?>
        <a href="../" target="_blank" rel="noopener" class="btn btn-sm btn-icon d-none d-sm-inline-flex" title="ল্যান্ডিং পেজ"><i class="bi bi-box-arrow-up-right"></i></a>
        <button type="button" class="btn btn-sm btn-icon btl-theme-toggle" title="ডার্ক/লাইট মোড"><i class="bi bi-moon-stars"></i></button>
        <div class="dropdown">
          <button class="btn btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="btl-avatar"><i class="bi bi-person-fill"></i></span>
            <span class="d-none d-md-inline fw-sb" style="font-size:.8125rem"><?php echo e(mb_substr($admin['name'] ?: $admin['username'], 0, 18)); ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><h6 class="dropdown-header"><?php echo e($admin['username']); ?></h6></li>
            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear me-2"></i>সেটিংস</a></li>
            <li><a class="dropdown-item" href="../" target="_blank" rel="noopener"><i class="bi bi-house-door me-2"></i>ল্যান্ডিং পেজ</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="login.php?logout=1"><i class="bi bi-box-arrow-right me-2"></i>লগআউট</a></li>
          </ul>
        </div>
      </div>
    </header>

    <main class="btl-content">
    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="btlToasts" style="z-index:2000"></div>
    <input type="hidden" id="btl_csrf" value="<?php echo e($BTL_CSRF); ?>">
    <?php
    }

    function admin_footer($extraJs = '') {
        $base = '../'; // relative asset path
    ?>
    </main>
    <footer class="btl-footer">BTL — Blogger Template License System v3.0.1 • shadcn/ui ডিজাইন • প্রোডাকশন রেডি</footer>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>window.BTL_BASE = <?php echo json_encode($base); ?>;</script>
<script src="<?php echo e($base); ?>assets/js/admin.js?v=3.0"></script>
<?php echo $extraJs; ?>
</body>
</html>
    <?php
    }
}
