<?php
/**
 * ============================================================
 * BTL - Admin Login / প্রথম অ্যাডমিন রেজিস্ট্রেশন
 * ডাটাবেসে কোনো অ্যাডমিন না থাকলে এই পেজ অটোমেটিক
 * "প্রথম অ্যাডমিন রেজিস্ট্রেশন" ফর্ম দেখায়। (shadcn/ui ডিজাইন)
 * ============================================================
 */
require_once __DIR__ . '/../includes/auth.php';

admin_session_start();

/* ---------- ইনস্টল হয়নি হলে ইনস্টলারে ---------- */
if (!is_installed()) {
    header('Location: ../install.php');
    exit;
}

/* ---------- সেলফ-হিলিং: টেবিল না থাকলে তৈরি ---------- */
try { ensure_schema(); } catch (Exception $e) { /* ডাটাবেস ডাউন — নিচে এরর দেখাবে */ }

/* ---------- লগআউট ---------- */
if (isset($_GET['logout'])) {
    admin_logout();
    header('Location: login.php');
    exit;
}

$already = admin_exists();
$error = '';
$dbError = '';

/* ---------- লগইন / রেজিস্ট্রেশন ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($already) {
        list($ok, $err) = admin_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''));
        if ($ok) { header('Location: index.php'); exit; }
        $error = $err;
    } else {
        list($ok, $err) = register_first_admin(
            trim((string)($_POST['username'] ?? '')),
            trim((string)($_POST['email'] ?? '')),
            (string)($_POST['password'] ?? ''),
            trim((string)($_POST['name'] ?? ''))
        );
        if ($ok) {
            admin_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''));
            header('Location: index.php');
            exit;
        }
        $error = $err;
    }
}

if (current_admin()) { header('Location: index.php'); exit; }
try { db(); } catch (Exception $e) { $dbError = $e->getMessage(); }
$panelName = defined('PANEL_NAME') ? PANEL_NAME : (function_exists('setting') ? setting('panel_name', 'BTL License Panel') : 'BTL License Panel');
?>
<!doctype html>
<html lang="bn" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $already ? 'লগইন' : 'প্রথম অ্যাডমিন তৈরি'; ?> — <?php echo e($panelName); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="../assets/css/admin.css?v=3.0" rel="stylesheet">
<script>try { if (localStorage.getItem('btl_theme') === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark'); } catch (e) {}</script>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo"><i class="bi bi-shield-lock-fill"></i></div>
    <h4 class="text-center fw-bold mb-1"><?php echo $already ? 'অ্যাডমিন লগইন' : 'প্রথম অ্যাডমিন তৈরি করুন'; ?></h4>
    <p class="text-center text-muted2 fs-13 mb-4">
      <?php echo e($panelName); ?><br>
      <?php if (!$already): ?>
        <span class="badge bg-warning mt-2"><i class="bi bi-stars me-1"></i>সিস্টেম নতুন — আপনি প্রথম অ্যাডমিন হবেন</span>
      <?php endif; ?>
    </p>

    <?php if ($dbError): ?>
      <div class="alert alert-danger py-2 fs-13">
        <i class="bi bi-database-exclamation me-1"></i>
        <b>ডাটাবেস সংযোগ সমস্যা:</b> <?php echo e($dbError); ?>
        <div class="mt-2 mini-note">Hostinger → Databases চেক করুন অথবা <a href="../install.php">install.php</a> আবার চালান। টেবিল না থাকলে installer এখন রিপেয়ার করতে পারবে।</div>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2 fs-13"><i class="bi bi-exclamation-triangle me-1"></i><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <?php if (!$already): ?>
      <div class="mb-3">
        <label class="form-label">পুরো নাম</label>
        <input type="text" name="name" class="form-control" placeholder="আপনার নাম" required>
      </div>
      <div class="mb-3">
        <label class="form-label">ইমেইল</label>
        <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
      </div>
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label">ইউজারনেম</label>
        <input type="text" name="username" class="form-control" placeholder="admin" required>
      </div>
      <div class="mb-4">
        <label class="form-label">পাসওয়ার্ড</label>
        <div class="input-group">
          <input type="password" name="password" id="pw" class="form-control" placeholder="কমপক্ষে ৮ অক্ষর" required minlength="8">
          <button type="button" class="btn btn-soft" id="pwToggle" tabindex="-1"><i class="bi bi-eye"></i></button>
        </div>
        <?php if (!$already): ?><div class="form-text">সহজ পাসওয়ার্ড দিলে সুরক্ষা দুর্বল হবে — শক্তিশালী পাসওয়ার্ড দিন।</div><?php endif; ?>
      </div>
      <button type="submit" class="btn btn-primary w-100 py-2">
        <i class="bi bi-<?php echo $already ? 'box-arrow-in-right' : 'person-plus'; ?> me-1"></i>
        <?php echo $already ? 'লগইন করুন' : 'অ্যাডমিন তৈরি করে লগইন'; ?>
      </button>
    </form>

    <div class="text-center mini-note mt-4">
      <a href="../" class="text-muted2"><i class="bi bi-arrow-left me-1"></i>ল্যান্ডিং পেজ</a>
      <span class="mx-2">•</span>BTL v3.0.1
    </div>
  </div>
</div>
<script>
  document.getElementById('pwToggle').onclick = function () {
    var p = document.getElementById('pw');
    var isPw = p.type === 'password';
    p.type = isPw ? 'text' : 'password';
    this.innerHTML = '<i class="bi bi-eye' + (isPw ? '-slash' : '') + '"></i>';
  };
</script>
</body>
</html>
