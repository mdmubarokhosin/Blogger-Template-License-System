<?php
/**
 * ============================================================
 * BTL - পাবলিক ল্যান্ডিং পেজ (সম্পূর্ণ ডায়নামিক)
 * প্যানেলের নাম, পরিসংখ্যান, লিংক সব DB থেকে — কোনো হার্ডকোড
 * ডোমেইন/ডেমো ডাটা নেই। ডিজাইন: shadcn/ui ডিজাইন সিস্টেম।
 * ============================================================
 */
require_once __DIR__ . '/includes/auth.php';

if (!is_installed()) {
    header('Location: install.php');
    exit;
}

$panelName = (string)setting('panel_name', 'BTL License Panel');
$counts = array('sites' => 0, 'lic' => 0, 'lic_active' => 0, 'themes' => 0, 'requests_pending' => 0);
try {
    $counts['sites'] = (int)qv('SELECT COUNT(*) FROM sites');
    $counts['lic'] = (int)qv('SELECT COUNT(*) FROM licenses');
    $counts['lic_active'] = (int)qv('SELECT COUNT(*) FROM licenses WHERE is_active = 1');
    $counts['themes'] = (int)qv('SELECT COUNT(*) FROM themes');
    $counts['requests_pending'] = (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'pending'");
} catch (Exception $e) {}
$adminExists = admin_exists();
?>
<!doctype html>
<html lang="bn" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($panelName); ?> — Blogger Template License System</title>
<meta name="description" content="Blogger টেমপ্লেট লাইসেন্স ম্যানেজমেন্ট, সাইট অটো-রেজিস্ট্রেশন ও রিমোট কন্ট্রোল প্যানেল">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Serif+Bengali:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/admin.css?v=3.0" rel="stylesheet">
<script>try { if (localStorage.getItem('btl_theme') === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark'); } catch (e) {}</script>
<style>
  .lp-hero { background: radial-gradient(ellipse 70% 60% at 50% -10%, hsl(var(--primary) / .10), transparent), hsl(var(--background)); }
  .lp-hero-badge { display:inline-flex; align-items:center; gap:.4rem; border:1px solid hsl(var(--border)); background:hsl(var(--card)); border-radius:999px; padding:.3rem .9rem; font-size:.8rem; color:hsl(var(--muted-foreground)); }
  .lp-title { font-size: clamp(1.9rem, 5vw, 3.1rem); font-weight:800; letter-spacing:-.03em; line-height:1.15; }
  .lp-feature { display:flex; gap:.9rem; align-items:flex-start; }
  .lp-feature .ic { width:42px; height:42px; border-radius:10px; flex:0 0 42px; display:flex; align-items:center; justify-content:center; font-size:1.15rem; background:hsl(var(--primary) / .08); color:hsl(var(--primary)); }
  .lp-step { position:relative; padding-left:52px; }
  .lp-step .n { position:absolute; left:0; top:-2px; width:36px; height:36px; border-radius:10px; background:hsl(var(--primary)); color:hsl(var(--primary-foreground)); display:flex; align-items:center; justify-content:center; font-weight:700; }
  .lp-faq { border:1px solid hsl(var(--border)); border-radius:var(--card-radius); background:hsl(var(--card)); }
  .lp-faq summary { cursor:pointer; padding:1rem 1.1rem; font-weight:600; font-size:.92rem; list-style:none; display:flex; align-items:center; justify-content:space-between; gap:1rem; }
  .lp-faq summary::-webkit-details-marker { display:none; }
  .lp-faq summary i { transition:transform .2s; color:hsl(var(--muted-foreground)); }
  .lp-faq[open] summary i { transform:rotate(180deg); }
  .lp-faq .bd { padding:0 1.1rem 1rem; color:hsl(var(--muted-foreground)); font-size:.875rem; line-height:1.8; }
  .section-kicker { font-size:.78rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:hsl(var(--primary)); }
  .lp-nav { position:sticky; top:0; z-index:100; backdrop-filter:blur(10px); background:hsl(var(--background) / .85); border-bottom:1px solid hsl(var(--border)); }
</style>
</head>
<body>

<!-- ===== নেভবার ===== -->
<header class="lp-nav">
  <div class="container-xl d-flex align-items-center gap-3" style="height:58px">
    <a href="./" class="d-flex align-items-center gap-2 fw-bold">
      <span class="btl-brand-badge" style="width:30px;height:30px;border-radius:9px"><i class="bi bi-shield-lock-fill"></i></span>
      <span style="font-size:.95rem"><?php echo e($panelName); ?></span>
    </a>
    <nav class="d-none d-md-flex gap-3 ms-3 fs-13 text-muted">
      <a href="#features" class="text-muted">ফিচার</a>
      <a href="#how" class="text-muted">কিভাবে কাজ করে</a>
      <a href="#api" class="text-muted">API</a>
      <a href="#faq" class="text-muted">FAQ</a>
    </nav>
    <div class="ms-auto d-flex gap-2">
      <a href="status.php" class="btn btn-soft btn-sm"><i class="bi bi-activity me-1"></i>স্ট্যাটাস</a>
      <a href="admin/" class="btn btn-primary btn-sm"><i class="bi bi-speedometer2 me-1"></i>অ্যাডমিন প্যানেল</a>
    </div>
  </div>
</header>

<!-- ===== হিরো ===== -->
<section class="lp-hero">
  <div class="container-xl text-center py-5" style="max-width:860px">
    <div class="lp-hero-badge mb-3"><span class="badge bg-success" style="padding:.15rem .5rem">লাইভ</span> Blogger Template License System v3.0</div>
    <h1 class="lp-title mb-3">আপনার Blogger টেমপ্লেট এখন<br><span style="color:hsl(var(--primary))">সম্পূর্ণ সুরক্ষিত ও নিয়ন্ত্রণযোগ্য</span></h1>
    <p class="text-muted2 mb-4" style="font-size:1.02rem">
      যেকোনো ওয়েবসাইটে থিম ইনস্টল হলেই সাইটের লিংক <b>অটোমেটিক অ্যাডমিন প্যানেলে জমা</b> হয়। লাইসেন্স অ্যাক্টিভেট, ব্লক, রিমোট CSS/JS ইনজেকশন, নোটিশ — সব কিছু এক প্যানেল থেকে।
    </p>
    <div class="d-flex gap-2 justify-content-center flex-wrap mb-4">
      <a href="admin/" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i><?php echo $adminExists ? 'প্যানেলে লগইন করুন' : 'প্রথম অ্যাডমিন তৈরি করুন'; ?></a>
      <a href="#api" class="btn btn-outline-secondary btn-lg"><i class="bi bi-braces me-2"></i>API ডকুমেন্টেশন</a>
    </div>
    <div class="d-flex justify-content-center gap-2 flex-wrap">
      <span class="badge bg-light fs-13 px-3 py-2"><i class="bi bi-globe2 me-1 text-primary"></i><?php echo $counts['sites']; ?> সাইট রেজিস্টার্ড</span>
      <span class="badge bg-light fs-13 px-3 py-2"><i class="bi bi-key me-1 text-success"></i><?php echo $counts['lic_active']; ?> সক্রিয় লাইসেন্স</span>
      <span class="badge bg-light fs-13 px-3 py-2"><i class="bi bi-palette2 me-1 text-info"></i><?php echo $counts['themes']; ?> থিম</span>
    </div>
  </div>
</section>

<!-- ===== ফিচার ===== -->
<section id="features" class="py-5">
  <div class="container-xl">
    <div class="text-center mb-5">
      <div class="section-kicker mb-2">Features</div>
      <h2 class="fw-bold mb-2">একটি সিস্টেমেই সব নিয়ন্ত্রণ</h2>
      <p class="text-muted2">টেমপ্লেট সুরক্ষা থেকে পেমেন্ট পর্যন্ত — প্রোডাকশন-গ্রেড সবকিছু</p>
    </div>
    <div class="row g-3">
      <?php
      $features = array(
          array('bi-globe2', 'সাইট অটো-রেজিস্ট্রেশন', 'যেকোনো ব্লগে থিম ইনস্টল হলেই সাইটের হোস্টনেম, টাইটেল, IP — সব অটোমেটিক প্যানেলে চলে আসে। কোনো ম্যানুয়াল এন্ট্রি লাগে না।'),
          array('bi-key', 'লাইসেন্স কন্ট্রোল', 'হোস্টনেম-বাউন্ড লাইসেন্স, মেয়াদ ট্র্যাকিং, এক ক্লিকে অ্যাক্টিভেট/ডিঅ্যাক্টিভেট। isActive false হলে সাইট ভিজিটরের কাছে লুকিয়ে যায়।'),
          array('bi-sliders2', 'রিমোট কন্ট্রোল', 'প্যানেল থেকে সাইট ব্লক/আনব্লক, রিমোট নোটিশ ব্যানার, per-theme রিমোট CSS/JS ইনজেকশন — সাইটে হাত দেয়া ছাড়াই।'),
          array('bi-github', 'GitHub ইমেজ হোস্টিং', 'ছবি সরাসরি GitHub repo-তে আপলোড, jsDelivr CDN দিয়ে সার্ভ। পুরো repo একটি ফাইল ম্যানেজারের মতো ব্রাউজ করুন।'),
          array('bi-lightning-charge', 'Firebase RTDB (অপশনাল)', 'MySQL মূল ডাটাবেস; চাইলে লাইসেন্স স্টেট Firebase-এ মিরর হয় — সার্ভার ডাউনেও ক্লায়েন্ট ভেরিফিকেশন চলতে থাকে।'),
          array('bi-braces-asterisk', 'টেমপ্লেট বিল্ডার', 'স্টাইল × প্ল্যান সিলেক্ট করে সম্পূর্ণ ভ্যালিড Blogger বেস টেমপ্লেট XML ডাউনলোড — চেকার কী এমবেডসহ।'),
          array('bi-magic', 'মাস্টার প্রম্পট জেনারেটর', 'থিম + প্ল্যান সিলেক্ট করলে সম্পূর্ণ মাস্টার প্রম্পট — যেকোনো AI কে দিলে বেস থেকে প্রোডাকশন থিম বানিয়ে দেয়।'),
          array('bi-credit-card', 'ownpay পেমেন্ট প্রি-ওয়্যার্ড', 'পেমেন্ট গেটওয়ে চালু করলেই কাস্টমার নিজেই প্ল্যান কিনে অ্যাক্টিভেট করতে পারবে — HMAC সিগনেচার যাচাইসহ।'),
      );
      foreach ($features as $f): ?>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="card h-100 hover-lift"><div class="card-body">
          <div class="lp-feature">
            <div class="ic"><i class="bi <?php echo $f[0]; ?>"></i></div>
            <div>
              <h6 class="fw-bold mb-1"><?php echo $f[1]; ?></h6>
              <div class="fs-13 text-muted2" style="line-height:1.7"><?php echo $f[2]; ?></div>
            </div>
          </div>
        </div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===== কিভাবে কাজ করে ===== -->
<section id="how" class="py-5" style="background:hsl(var(--muted) / .45)">
  <div class="container-xl">
    <div class="text-center mb-5">
      <div class="section-kicker mb-2">How it works</div>
      <h2 class="fw-bold mb-2">৪টি ধাপে সম্পূর্ণ সুরক্ষা</h2>
      <p class="text-muted2">বাচ্চারাও যেন বুঝতে পারে — সহজ ভাষায়</p>
    </div>
    <div class="row g-4">
      <div class="col-12 col-md-6 col-xl-3">
        <div class="lp-step">
          <div class="n">১</div>
          <h6 class="fw-bold">থিম বানান</h6>
          <div class="fs-13 text-muted2">প্যানেলে থিম + প্ল্যান বানান। টেমপ্লেট বিল্ডার বা আপনার নিজের টেমপ্লেটে চেকার কোড বসান (এমবেড কোড প্যানেল দেয়)।</div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="lp-step">
          <div class="n">২</div>
          <h6 class="fw-bold">কাস্টমার ইনস্টল করে</h6>
          <div class="fs-13 text-muted2">কাস্টমার আপনার থিম তার ব্লগে বসালেই চেকার সার্ভারে সাইটের লিংক পাঠায় — সাইটটি আপনার প্যানেলে অটো জমা হয়।</div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="lp-step">
          <div class="n">৩</div>
          <h6 class="fw-bold">লাইসেন্স যাচাই</h6>
          <div class="fs-13 text-muted2">সাইট লাইসেন্স ছাড়া খুললে লক-স্ক্রিন দেখায় — কী এন্ট্রি, সাপোর্ট ফর্ম বা পেমেন্ট (ownpay) অপশনসহ।</div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="lp-step">
          <div class="n">৪</div>
          <h6 class="fw-bold">আপনি নিয়ন্ত্রণ করেন</h6>
          <div class="fs-13 text-muted2">রিকোয়েস্ট Accept/Reject করুন, লাইসেন্স অ্যাক্টিভেট করুন, চাইলে রিমোট নোটিশ বা CSS/JS পাঠান। মেয়াদ শেষে অটো লক।</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===== API ===== -->
<section id="api" class="py-5">
  <div class="container-xl" style="max-width:920px">
    <div class="text-center mb-4">
      <div class="section-kicker mb-2">API Endpoints</div>
      <h2 class="fw-bold mb-2">সব খোলা, ডকুমেন্টেড</h2>
      <p class="text-muted2">Base URL সম্পূর্ণ ডায়নামিক — <span class="mono"><?php echo e(function_exists('panel_base') ? (panel_base() ?: 'auto-detect') : 'auto-detect'); ?></span></p>
    </div>
    <div class="card"><div class="card-body table-wrap p-0">
      <table class="table align-middle">
        <thead><tr><th>Endpoint</th><th>Method</th><th>কাজ</th></tr></thead>
        <tbody>
          <tr><td class="mono">/api/verify.php</td><td><span class="badge bg-light">GET/POST</span></td><td class="fs-13">লাইসেন্স ভেরিফিকেশন (JSONP সাপোর্ট) — checker এটাই ব্যবহার করে</td></tr>
          <tr><td class="mono">/api/ping.php</td><td><span class="badge bg-light">POST</span></td><td class="fs-13">সাইট অটো-রেজিস্ট্রেশন + হৃদস্পন্দন</td></tr>
          <tr><td class="mono">/api/activate.php</td><td><span class="badge bg-light">POST</span></td><td class="fs-13">লাইসেন্স কী দিয়ে সেলফ-সার্ভিস অ্যাক্টিভেশন</td></tr>
          <tr><td class="mono">/api/request.php</td><td><span class="badge bg-light">POST</span></td><td class="fs-13">সাপোর্ট/পেমেন্ট রিকোয়েস্ট (Accept/Reject ওয়ার্কফ্লো)</td></tr>
          <tr><td class="mono">/api/payment/webhook.php</td><td><span class="badge bg-light">GET/POST</span></td><td class="fs-13">ownpay পেমেন্ট ওয়েবহুক (HMAC ভেরিফাই)</td></tr>
          <tr><td class="mono">/api/status.php</td><td><span class="badge bg-light">GET</span></td><td class="fs-13">সিস্টেম হেলথ JSON</td></tr>
        </tbody>
      </table>
    </div></div>
    <div class="text-center mt-3"><a href="admin/playground.php" class="btn btn-soft btn-sm"><i class="bi bi-terminal me-1"></i>লাইভ প্লেগ্রাউন্ড চালান (অ্যাডমিন)</a></div>
  </div>
</section>

<!-- ===== FAQ ===== -->
<section id="faq" class="py-5" style="background:hsl(var(--muted) / .45)">
  <div class="container-xl" style="max-width:820px">
    <div class="text-center mb-4">
      <div class="section-kicker mb-2">FAQ</div>
      <h2 class="fw-bold">সাধারণ প্রশ্ন</h2>
    </div>
    <?php
    $faqs = array(
        array('লাইসেন্স ছাড়া সাইট খুললে কী হয়?', 'থিমের চেকার সাইটটি পুরোপুরি লুকিয়ে একটি "লাইসেন্স অ্যাক্টিভেশন" পেজ দেখায় — যেখানে লাইসেন্স কী দেয়া, সাপোর্টে মেসেজ পাঠানো বা পেমেন্ট করার অপশন থাকে। আপনি Accept/Reject করলেই সাইট খুলে যায়।'),
        array('কোন সাইটে আমার থিম ইনস্টল হয়েছে জানব কিভাবে?', 'অটোমেটিক। চেকার প্রতিটি সাইট থেকে ping নেয় — ওয়েবসাইটসমূহ পেজে হোস্টনেম, টাইটেল, IP, পেজভিউ, শেষ দেখা সময় সহ সব দেখা যায়।'),
        array('সার্ভার ডাউন হলে কি কাস্টমারের সাইট ভাঙবে?', 'না। failMode চালু থাকলে সুরক্ষিত থাকে; আর Firebase RTDB সিঙ্ক চালু থাকলে ক্লায়েন্ট সরাসরি Firebase থেকে লাইসেন্স পড়ে — প্যানেল ডাউন থাকলেও সাইট চলে।'),
        array('ডোমেইন বদলালে কি সব ভেঙে যাবে?', 'না। সিস্টেমের সব URL ডায়নামিক — প্যানেল যে ডোমেইনে চলে সেখান থেকেই সব লিংক অটো-তৈরি হয়। শুধু পুরনো টেমপ্লেটের এমবেড কোডে apiUrl আপডেট করতে হয়।'),
        array('ownpay পেমেন্ট কি এখনই কাজ করে?', 'আর্কিটেকচার সম্পূর্ণ প্রি-ওয়্যার্ড: প্ল্যান টেবিল, পেমেন্ট টেবিল, HMAC ওয়েবহুক, চেকারে "কিনুন" বাটন — সব আছে। গেটওয়ে চালু হলে Settings এ URL/কী বসালেই ফ্লো চালু হয়ে যাবে।'),
    );
    foreach ($faqs as $f): ?>
    <details class="lp-faq mb-2">
      <summary><?php echo $f[0]; ?><i class="bi bi-chevron-down"></i></summary>
      <div class="bd"><?php echo $f[1]; ?></div>
    </details>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== ফুটার ===== -->
<footer class="border-top py-4">
  <div class="container-xl d-flex flex-wrap gap-3 align-items-center justify-content-between fs-13 text-muted2">
    <div><i class="bi bi-shield-lock me-1"></i><b><?php echo e($panelName); ?></b> — Blogger Template License System v3.0</div>
    <div class="d-flex gap-3">
      <a href="admin/" class="text-muted2">অ্যাডমিন প্যানেল</a>
      <a href="status.php" class="text-muted2">স্ট্যাটাস</a>
      <a href="api/status.php" class="text-muted2">API JSON</a>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.lp-nav a[href^="#"]').forEach(function (a) {
  a.addEventListener('click', function (e) {
    var t = document.querySelector(this.getAttribute('href'));
    if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
});
</script>
</body>
</html>
