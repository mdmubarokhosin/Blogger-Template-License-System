<?php
/**
 * ============================================================
 * BTL - ইনস্টলেশন উইজার্ড (install.php) v3.0
 *
 * ধাপ: ১) রিকোয়ারমেন্ট  ২) ডাটাবেস (MySQL প্রধান / SQLite ফলব্যাক)
 *      ৩) প্রথম অ্যাডমিন  ৪) সেটিংস + Firebase (অপশনাল)  ৫) সম্পন্ন
 *
 * বৈশিষ্ট্য:
 *  • স্কিমা এক-একটি স্টেটমেন্ট করে চালায় — কোন টেবিলে সমস্যা
 *    সেটা সরাসরি দেখায়; ইনস্টলের পরে সব টেবিল আছে কিনা যাচাই করে।
 *  • রিপেয়ার মোড: config.php আছে কিন্তু টেবিল নেই
 *    ("SQLSTATE[42S02] admins doesn't exist" জাতীয় অবস্থা) —
 *    এক ক্লিকে টেবিল তৈরি হয়ে যায়, কনফিগ নষ্ট হয় না।
 *  • প্যানেল URL সম্পূর্ণ ডায়নামিক অটো-ডিটেক্ট (সাব-ফোল্ডার, HTTPS,
 *    proxy সহ) — পরে ডোমেইন বদলালেও সিস্টেম ঠিক থাকে।
 * ============================================================
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

session_name('BTLINSTALL');
session_start();
if (empty($_SESSION['btl_csrf'])) $_SESSION['btl_csrf'] = bin2hex(random_bytes(16));

if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

$lockFile = __DIR__ . '/data/install.lock';
$configFile = __DIR__ . '/includes/config.php';
$hasConfig = is_file($configFile);
$hasLock = is_file($lockFile);
$installed = $hasLock && $hasConfig;

/* ---------- ডায়নামিক URL অটো-ডিটেক্ট (স্ট্যান্ডঅ্যালোন) ---------- */
function inst_https() {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && stripos($_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') !== false) return true;
    if (isset($_SERVER['HTTP_CF_VISITOR']) && stripos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) return true;
    return false;
}
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if (preg_match('#/(install\.php)$#i', $dir)) $dir = preg_replace('#/install\.php$#i', '', $dir);
$autoUrl = (inst_https() ? 'https' : 'http') . '://' . $host . rtrim($dir, '/');

/* ---------- ইনস্টল হয়ে গেলে ---------- */
if ($installed) {
    http_response_code(403);
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;600&display=swap" rel="stylesheet"></head><body style="font-family:\'Noto Serif Bengali\',serif;background:#f8fafc"><div class="container py-5"><div class="card mx-auto p-4 text-center shadow-sm" style="max-width:520px;border-radius:16px;border:1px solid #e5e7eb"><i class="bi bi-lock-fill text-success" style="font-size:44px"></i><h4 class="mt-3 fw-bold">সিস্টেম ইনস্টল হয়ে গেছে</h4><p class="text-muted">নিরাপত্তার জন্য installer বন্ধ। আবার ইনস্টল করতে হলে <code>data/install.lock</code> মুছে দিন।</p><a href="admin/" class="btn btn-dark">অ্যাডমিন প্যানেল</a></div></div></body></html>';
    exit;
}

/* ============================================================
   AJAX অ্যাকশন
   ============================================================ */
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $ajax = $_GET['ajax'];
    $inp = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    if (!hash_equals($_SESSION['btl_csrf'], (string)($inp['csrf'] ?? ''))) {
        echo json_encode(array('ok' => false, 'error' => 'CSRF টোকেন অবৈধ')); exit;
    }

    function iout($data) { echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

    try {
        /* ---------- ডাটাবেস টেস্ট ---------- */
        if ($ajax === 'test_db') {
            $driver = (isset($inp['driver']) && $inp['driver'] === 'sqlite') ? 'sqlite' : 'mysql';
            if ($driver === 'sqlite') {
                @mkdir(__DIR__ . '/data', 0755, true);
                $path = __DIR__ . '/data/install-test.sqlite';
                $pdo = new PDO('sqlite:' . $path);
                $pdo->exec('CREATE TABLE IF NOT EXISTS _t(a)');
                $pdo->exec('DROP TABLE _t');
                iout(array('ok' => true, 'msg' => 'SQLite বিল্ট-ইন ফাইল ডিবি ব্যবহারযোগ্য ✓ (data/ ফোল্ডার লেখাযোগ্য)'));
            }
            $dsn = 'mysql:host=' . (isset($inp['host']) ? $inp['host'] : 'localhost') . ';dbname=' . (isset($inp['name']) ? $inp['name'] : '') . ';charset=utf8mb4';
            $pdo = new PDO($dsn, (string)(isset($inp['user']) ? $inp['user'] : ''), (string)(isset($inp['pass']) ? $inp['pass'] : ''), array(PDO::ATTR_TIMEOUT => 8, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
            $ver = $pdo->query('SELECT VERSION()')->fetchColumn();
            iout(array('ok' => true, 'msg' => 'MySQL সংযোগ সফল ✓ (ভার্সন ' . $ver . ')'));
        }

        /* ---------- রিপেয়ার: config আছে, টেবিল নেই ---------- */
        if ($ajax === 'repair') {
            if (!$hasConfig) iout(array('ok' => false, 'error' => 'includes/config.php নেই — স্বাভাবিক ইনস্টল চালান'));
            require_once __DIR__ . '/includes/db.php';
            require_once __DIR__ . '/includes/schema.php';
            $stmts = 0; $errs = array();
            foreach (schema_statements(db_driver()) as $sql) {
                try { db()->exec($sql); $stmts++; }
                catch (Exception $ex) { $errs[] = $ex->getMessage(); }
            }
            $missing = array();
            foreach (schema_table_names() as $t) {
                try { q('SELECT 1 FROM `' . $t . '` LIMIT 1'); }
                catch (Exception $ex) { $missing[] = $t; }
            }
            if ($missing) iout(array('ok' => false, 'error' => 'এই টেবিলগুলো তৈরি হয়নি: ' . implode(', ', $missing) . ($errs ? ' | এরর: ' . implode(' ; ', array_slice($errs, 0, 3)) : '')));
            log_activity_if_possible();
            iout(array('ok' => true, 'msg' => 'রিপেয়ার সফল ✓ — ' . $stmts . 'টি স্টেটমেন্ট চলেছে, সব ' . count(schema_table_names()) . 'টি টেবিল এখন আছে। এখন ধাপ ৩ (অ্যাডমিন) থেকে চালিয়ে যান।'));
        }

        /* ---------- ডাটাবেস ইনস্টল: config + schema ---------- */
        if ($ajax === 'install_db') {
            $driver = (isset($inp['driver']) && $inp['driver'] === 'sqlite') ? 'sqlite' : 'mysql';
            @mkdir(__DIR__ . '/data', 0755, true);

            $secret = bin2hex(random_bytes(32));
            $panelName = trim((string)(isset($inp['panel_name']) ? $inp['panel_name'] : '')) ?: 'BTL License Panel';
            $panelUrl = rtrim(trim((string)(isset($inp['panel_url']) ? $inp['panel_url'] : '')), '/');

            /* config.php তৈরি */
            $cfg = "<?php\n/**\n * BTL কনফিগ — install.php দ্বারা অটো-জেনারেট " . date('Y-m-d H:i:s') . "\n * ম্যানুয়ালি এডিট করলে সাবধানে করুন।\n */\n\n";
            $cfg .= "define('BTL_DB_DRIVER', '" . $driver . "');\n\n";
            if ($driver === 'mysql') {
                $cfg .= "// ---------- MySQL (Hostinger/cPanel) ----------\n";
                $cfg .= "define('DB_HOST', " . var_export((string)$inp['host'], true) . ");\n";
                $cfg .= "define('DB_NAME', " . var_export((string)$inp['name'], true) . ");\n";
                $cfg .= "define('DB_USER', " . var_export((string)$inp['user'], true) . ");\n";
                $cfg .= "define('DB_PASS', " . var_export((string)$inp['pass'], true) . ");\n\n";
            }
            $cfg .= "// ---------- SQLite (ফলব্যাক) ----------\n";
            $cfg .= "define('DB_SQLITE_PATH', " . var_export(__DIR__ . '/data/btl.sqlite', true) . ");\n\n";
            $cfg .= "// ---------- প্যানেল ----------\n";
            $cfg .= "define('PANEL_NAME', " . var_export($panelName, true) . ");\n";
            $cfg .= "define('PANEL_URL', " . var_export($panelUrl, true) . "); // খালি = সম্পূর্ণ ডায়নামিক অটো-ডিটেক্ট\n";
            $cfg .= "define('APP_SECRET', " . var_export($secret, true) . ");\n";

            if (@file_put_contents($configFile, $cfg) === false) {
                iout(array('ok' => false, 'error' => 'includes/config.php লেখা যায়নি — includes/ ফোল্ডার পারমিশন চেক করুন (755)'));
            }
            @chmod($configFile, 0644);

            /* স্কিমা ইমপোর্ট (canonical schema.php থেকে) — এক-একটি স্টেটমেন্ট */
            require_once __DIR__ . '/includes/db.php';
            require_once __DIR__ . '/includes/schema.php';
            $stmts = 0; $errs = array();
            foreach (schema_statements($driver) as $sql) {
                try { db()->exec($sql); $stmts++; }
                catch (Exception $ex) { $errs[] = $ex->getMessage(); }
            }

            /* সব টেবিল আছে কিনা যাচাই */
            $missing = array();
            foreach (schema_table_names() as $t) {
                try { q('SELECT 1 FROM `' . $t . '` LIMIT 1'); }
                catch (Exception $ex) { $missing[] = $t; }
            }
            if ($missing) {
                iout(array('ok' => false, 'error' => 'স্কিমা অসম্পূর্ণ — এই টেবিলগুলো তৈরি হয়নি: ' . implode(', ', $missing)
                    . ($errs ? ' | প্রথম এরর: ' . $errs[0] : '')));
            }

            /* সুরক্ষা .htaccess */
            if (!is_file(__DIR__ . '/includes/.htaccess')) {
                @file_put_contents(__DIR__ . '/includes/.htaccess', "Require all denied\nDeny from all\n");
            }
            if (!is_file(__DIR__ . '/database/.htaccess')) {
                @file_put_contents(__DIR__ . '/database/.htaccess', "Require all denied\nDeny from all\n");
            }
            if (!is_file(__DIR__ . '/data/.htaccess')) {
                @file_put_contents(__DIR__ . '/data/.htaccess', "Require all denied\nDeny from all\n");
            }

            $_SESSION['btl_db_done'] = true;
            iout(array('ok' => true, 'msg' => 'ডাটাবেস ইনস্টল সম্পন্ন ✓ — ' . $stmts . 'টি স্টেটমেন্ট, সব ' . count(schema_table_names()) . 'টি টেবিল যাচাইকৃত'));
        }

        /* ---------- প্রথম অ্যাডমিন ---------- */
        if ($ajax === 'create_admin') {
            if (empty($_SESSION['btl_db_done']) && !$hasConfig) iout(array('ok' => false, 'error' => 'আগে ডাটাবেস ধাপ সম্পন্ন করুন'));
            require_once __DIR__ . '/includes/db.php';
            require_once __DIR__ . '/includes/functions.php';
            require_once __DIR__ . '/includes/auth.php';
            /* সেলফ-হিলিং: টেবিল না থাকলে বানিয়ে নেয় */
            ensure_schema();
            $u = trim((string)(isset($inp['username']) ? $inp['username'] : ''));
            $em = trim((string)(isset($inp['email']) ? $inp['email'] : ''));
            $p = (string)(isset($inp['password']) ? $inp['password'] : '');
            $n = trim((string)(isset($inp['name']) ? $inp['name'] : ''));
            $r = register_first_admin($u, $em, $p, $n);
            iout($r[0] ? array('ok' => true, 'msg' => 'অ্যাডমিন তৈরি ✓') : array('ok' => false, 'error' => $r[1]));
        }

        /* ---------- সেটিংস (অপশনাল) ---------- */
        if ($ajax === 'save_settings') {
            if (empty($_SESSION['btl_db_done']) && !$hasConfig) iout(array('ok' => false, 'error' => 'আগে ডাটাবেস ধাপ সম্পন্ন করুন'));
            require_once __DIR__ . '/includes/db.php';
            require_once __DIR__ . '/includes/functions.php';
            ensure_schema();

            set_setting('panel_name', trim((string)(isset($inp['panel_name']) ? $inp['panel_name'] : '')) ?: 'BTL License Panel');
            /* panel_url খালি রাখলে সম্পূর্ণ ডায়নামিক (সুপারিশকৃত) */
            set_setting('panel_url', rtrim(trim((string)(isset($inp['panel_url']) ? $inp['panel_url'] : '')), '/'));
            set_setting('panel_url_force', !empty($inp['panel_url_force']) ? '1' : '0');
            set_setting('currency', trim((string)(isset($inp['currency']) ? $inp['currency'] : '')) ?: 'USD');
            set_setting('support_email', trim((string)(isset($inp['support_email']) ? $inp['support_email'] : '')));
            set_setting('support_phone', trim((string)(isset($inp['support_phone']) ? $inp['support_phone'] : '')));

            $fbOn = !empty($inp['firebase_enabled']);
            set_setting('firebase_enabled', $fbOn ? '1' : '0');
            if ($fbOn || trim((string)(isset($inp['firebase_db_url']) ? $inp['firebase_db_url'] : '')) !== '') {
                set_setting('firebase_db_url', rtrim(trim((string)(isset($inp['firebase_db_url']) ? $inp['firebase_db_url'] : '')), '/'));
                set_setting('firebase_secret', trim((string)(isset($inp['firebase_secret']) ? $inp['firebase_secret'] : '')));
            }
            iout(array('ok' => true, 'msg' => 'সেটিংস সেভ ✓' . ($fbOn ? ' (Firebase সিঙ্ক চালু)' : '')));
        }

        /* ---------- সম্পন্ন: লক ফাইল ---------- */
        if ($ajax === 'finish') {
            if (empty($_SESSION['btl_db_done']) && !$hasConfig) iout(array('ok' => false, 'error' => 'ডাটাবেস ধাপ অসম্পন্ন'));
            require_once __DIR__ . '/includes/db.php';
            require_once __DIR__ . '/includes/functions.php';
            require_once __DIR__ . '/includes/auth.php';
            ensure_schema();
            if (!admin_exists()) {
                iout(array('ok' => false, 'error' => 'প্রথম অ্যাডমিন এখনো তৈরি হয়নি — ধাপ ৩ সম্পন্ন করুন'));
            }
            @mkdir(__DIR__ . '/data', 0755, true);
            if (@file_put_contents($lockFile, 'installed at ' . date('Y-m-d H:i:s')) === false) {
                iout(array('ok' => false, 'error' => 'data/install.lock লেখা যায়নি'));
            }
            unset($_SESSION['btl_db_done']);
            iout(array('ok' => true, 'msg' => 'ইনস্টলেশন সম্পন্ন ✓'));
        }

        iout(array('ok' => false, 'error' => 'অজানা অ্যাকশন'));
    } catch (Exception $e) {
        iout(array('ok' => false, 'error' => $e->getMessage()));
    }
}

function log_activity_if_possible() {
    try {
        require_once __DIR__ . '/includes/functions.php';
        log_activity('schema_repaired', 'installer repair mode: tables recreated');
    } catch (Exception $e) {}
}

/* ============================================================
   রিকোয়ারমেন্ট চেক
   ============================================================ */
$reqs = array(
    'PHP 7.4+'              => version_compare(PHP_VERSION, '7.4.0', '>='),
    'PDO এক্সটেনশন'         => extension_loaded('pdo'),
    'MySQL ড্রাইভার (pdo_mysql)' => extension_loaded('pdo_mysql'),
    'SQLite ড্রাইভার (ফলব্যাক)'  => extension_loaded('pdo_sqlite'),
    'cURL (GitHub/Firebase)'    => function_exists('curl_init'),
    'mbstring'                  => function_exists('mb_substr'),
    'includes/ লেখাযোগ্য'       => is_writable(__DIR__ . '/includes'),
    'data/ লেখাযোগ্য (ইনস্টলার নিজে বানাবে)' => is_writable(__DIR__) || @mkdir(__DIR__ . '/data', 0755, true),
);
$allOk = !in_array(false, $reqs, true);
?>
<!doctype html>
<html lang="bn" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ইনস্টলার — BTL License System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/admin.css?v=3.0" rel="stylesheet">
<script>try { if (localStorage.getItem('btl_theme') === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark'); } catch (e) {}</script>
<style>
  body { padding: 24px 12px; background:
    radial-gradient(ellipse 70% 50% at 50% -10%, hsl(var(--primary) / .10), transparent), hsl(var(--background)); }
  .step-dot { width:32px; height:32px; border-radius:50%; background:hsl(var(--muted)); color:hsl(var(--muted-foreground)); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:13px; }
  .step-dot.active { background:hsl(var(--primary)); color:hsl(var(--primary-foreground)); }
  .step-dot.done { background:hsl(var(--success)); color:hsl(var(--success-foreground)); }
  .step-link { color:hsl(var(--muted-foreground)); font-size:12px; text-decoration:none; }
  .step-link.active { color:hsl(var(--primary)); font-weight:600; }
  .req-ok { color:hsl(var(--success)); } .req-bad { color:hsl(var(--destructive)); }
</style>
</head>
<body>
<div class="container" style="max-width:780px">
  <div class="card p-4 p-md-5">
    <div class="text-center mb-4">
      <div class="btl-brand-badge mx-auto mb-2" style="width:54px;height:54px;border-radius:14px;font-size:1.5rem"><i class="bi bi-shield-lock-fill"></i></div>
      <h4 class="fw-bold mb-1">BTL ইনস্টলেশন উইজার্ড</h4>
      <p class="text-muted2 fs-13">Blogger Template License System v3.0 — MySQL প্রধান, Firebase অপশনাল, shadcn/ui ডিজাইন</p>
      <?php if ($hasConfig && !$hasLock): ?>
      <div class="alert alert-warning fs-13 text-start py-2 mt-3">
        <i class="bi bi-tools me-1"></i>
        <b>রিপেয়ার মোড:</b> আপনার <code>includes/config.php</code> আগে থেকেই আছে কিন্তু ডাটাবেস টেবিল অসম্পূর্ণ মনে হচ্ছে
        (যেমন: <span class="mono">SQLSTATE[42S02] admins doesn't exist</span>)। নিচের <b>ধাপ ১</b> এ শুধু
        <b>টেবিল রিপেয়ার</b> বাটন চাপলে টেবিলগুলো তৈরি হয়ে যাবে — কনফিগ নষ্ট হবে না।
      </div>
      <?php endif; ?>
    </div>

    <!-- ধাপ নেভিগেশন -->
    <div class="d-flex justify-content-between mb-4 px-1" id="stepNav">
      <?php foreach (array('রিকোয়ারমেন্ট', 'ডাটাবেস', 'অ্যাডমিন', 'সেটিংস', 'সম্পন্ন') as $i => $s): ?>
      <a href="#" class="text-center flex-fill step-link" data-step="<?php echo $i + 1; ?>" onclick="goStep(<?php echo $i + 1; ?>); return false;">
        <div class="step-dot mx-auto" data-dot="<?php echo $i + 1; ?>"><?php echo $i + 1; ?></div>
        <div class="mt-1"><?php echo $s; ?></div>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- ধাপ ১: রিকোয়ারমেন্ট -->
    <div class="step-pane" id="step1">
      <h5 class="fw-bold mb-3"><i class="bi bi-check2-square me-2 text-primary"></i>সার্ভার রিকোয়ারমেন্ট</h5>
      <div class="list-group mb-3">
        <?php foreach ($reqs as $k => $v): ?>
        <div class="list-group-item d-flex justify-content-between align-items-center fs-13">
          <?php echo $k; ?>
          <span class="fw-bold <?php echo $v ? 'req-ok' : 'req-bad'; ?>"><?php echo $v ? '✓ আছে' : '✗ নেই'; ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($hasConfig && !$hasLock): ?>
      <button class="btn btn-warning mb-2" id="repairBtn"><i class="bi bi-tools me-1"></i>টেবিল রিপেয়ার (config রেখে টেবিল বানাও)</button>
      <div id="repairMsg" class="mb-2"></div>
      <?php endif; ?>
      <?php if ($allOk): ?>
      <button class="btn btn-primary" onclick="goStep(2)">পরবর্তী ধাপ: ডাটাবেস <i class="bi bi-arrow-right ms-1"></i></button>
      <?php else: ?>
      <div class="alert alert-danger fs-13 mb-2">কিছু রিকোয়ারমেন্ট মেটেনি — হোস্টিং কন্ট্রোল প্যানেল থেকে PHP ভার্সন/এক্সটেনশন চালু করুন। (MySQL না থাকলে SQLite ফলব্যাক দিয়েও চালানো যাবে।)</div>
      <button class="btn btn-primary" onclick="goStep(2)">তবুও চালিয়ে যান <i class="bi bi-arrow-right ms-1"></i></button>
      <?php endif; ?>
    </div>

    <!-- ধাপ ২: ডাটাবেস -->
    <div class="step-pane d-none" id="step2">
      <h5 class="fw-bold mb-3"><i class="bi bi-database me-2 text-primary"></i>ডাটাবেস কনফিগারেশন</h5>
      <div class="alert alert-info fs-13 py-2"><i class="bi bi-info-circle me-1"></i>
        <b>MySQL (প্রোডাকশন, সুপারিশকৃত):</b> Hostinger → Databases → MySQL তৈরি করে নিচে তথ্য দিন।
        <b>SQLite (ফলব্যাক):</b> হোস্টিং MySQL না থাকলে বিল্ট-ইন ফাইল ডিবি।
      </div>
      <div class="mb-3">
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="radio" name="driver" id="drvMysql" value="mysql" checked onchange="drvChange()">
          <label class="form-check-label fs-13 fw-bold" for="drvMysql">MySQL (প্রধান)</label>
        </div>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="radio" name="driver" id="drvSqlite" value="sqlite" onchange="drvChange()">
          <label class="form-check-label fs-13" for="drvSqlite">SQLite (ফলব্যাক)</label>
        </div>
      </div>
      <div class="row g-3" id="mysqlFields">
        <div class="col-md-6"><label class="form-label">DB Host</label><input class="form-control mono" id="dbHost" value="localhost"></div>
        <div class="col-md-6"><label class="form-label">DB Name</label><input class="form-control mono" id="dbName" placeholder="u123456789_btl"></div>
        <div class="col-md-6"><label class="form-label">DB User</label><input class="form-control mono" id="dbUser" placeholder="u123456789_admin"></div>
        <div class="col-md-6"><label class="form-label">DB Password</label><input type="password" class="form-control" id="dbPass"></div>
      </div>
      <div class="row g-3 mt-0">
        <div class="col-md-6"><label class="form-label">প্যানেলের নাম</label><input class="form-control" id="panelName" value="BTL License Panel"></div>
        <div class="col-md-6">
          <label class="form-label">প্যানেল URL (অটো-ডিটেক্ট — খালি রাখলে ১০০% ডায়নামিক)</label>
          <div class="input-group">
            <input class="form-control mono fs-13" id="panelUrl" value="" placeholder="খালি রাখুন = অটো-ডিটেক্ট">
            <button class="btn btn-soft" type="button" onclick="document.getElementById('panelUrl').value='<?php echo e($autoUrl); ?>'" title="বর্তমান URL বসান"><i class="bi bi-magic"></i></button>
          </div>
          <div class="form-text">ডিফল্টে খালি রাখুন — ডোমেইন/পোর্ট/সাব-ফোল্ডার বদলালেও সিস্টেম নিজেই সঠিক URL ব্যবহার করবে।</div>
        </div>
      </div>
      <div class="d-flex gap-2 mt-4 flex-wrap">
        <button class="btn btn-light" onclick="goStep(1)"><i class="bi bi-arrow-left me-1"></i>পিছনে</button>
        <button class="btn btn-soft" id="testDbBtn"><i class="bi bi-plug me-1"></i>সংযোগ টেস্ট</button>
        <button class="btn btn-primary" id="installDbBtn"><i class="bi bi-download me-1"></i>ডাটাবেস ইনস্টল</button>
      </div>
      <div class="mt-3" id="dbMsg"></div>
    </div>

    <!-- ধাপ ৩: অ্যাডমিন -->
    <div class="step-pane d-none" id="step3">
      <h5 class="fw-bold mb-3"><i class="bi bi-person-plus me-2 text-primary"></i>প্রথম অ্যাডমিন অ্যাকাউন্ট</h5>
      <p class="fs-13 text-muted2">এই অ্যাকাউন্ট দিয়েই আপনি প্যানেলে লগইন করবেন। (পরে লগইন পেজ থেকেও প্রথম অ্যাডমিন তৈরি করা যায়।)</p>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">পুরো নাম</label><input class="form-control" id="adName"></div>
        <div class="col-md-6"><label class="form-label">ইমেইল</label><input type="email" class="form-control" id="adEmail"></div>
        <div class="col-md-6"><label class="form-label">ইউজারনেম *</label><input class="form-control mono" id="adUser" placeholder="admin"></div>
        <div class="col-md-6"><label class="form-label">পাসওয়ার্ড * (৮+ অক্ষর)</label><input type="password" class="form-control" id="adPass"></div>
      </div>
      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-light" onclick="goStep(2)"><i class="bi bi-arrow-left me-1"></i>পিছনে</button>
        <button class="btn btn-primary" id="adBtn"><i class="bi bi-person-plus me-1"></i>অ্যাডমিন তৈরি</button>
      </div>
      <div class="mt-3" id="adMsg"></div>
    </div>

    <!-- ধাপ ৪: সেটিংস -->
    <div class="step-pane d-none" id="step4">
      <h5 class="fw-bold mb-3"><i class="bi bi-lightning-charge me-2 text-primary"></i>সেটিংস + Firebase RTDB (অপশনাল)</h5>
      <div class="alert alert-info fs-13 py-2"><i class="bi bi-info-circle me-1"></i>
        <b>MySQL ই মূল ডাটাবেস।</b> Firebase RTDB চালু করলে লাইসেন্স স্টেট মিরর হয় — ক্লায়েন্ট চেকার দ্রুত পড়ে এবং জরুরি অবস্থায় (MySQL ডাউন) ভেরিফাই চলতে থাকে। না চালু করলেও সব কাজ করবে।
      </div>
      <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" role="switch" id="fbOn">
        <label class="form-check-label fs-13 fw-bold" for="fbOn">Firebase RTDB সিঙ্ক চালু করুন</label>
      </div>
      <div id="fbFields" style="display:none">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Database URL</label>
            <input class="form-control mono fs-13" id="fbUrl" value="https://blogger-template-licences-default-rtdb.firebaseio.com"></div>
          <div class="col-12"><label class="form-label">Database Secret (লেখার অনুমতি — Firebase Console → Project Settings → Service accounts → Database secrets)</label>
            <input type="password" class="form-control mono fs-13" id="fbSecret">
            <div class="form-text">RTDB Rules-এ বসান: <code>{"rules":{"btl":{".read":true,".write":false}}}</code></div></div>
        </div>
      </div>
      <hr>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">কারেন্সি</label><input class="form-control" id="stCurrency" value="USD"></div>
        <div class="col-md-4"><label class="form-label">সাপোর্ট ইমেইল</label><input type="email" class="form-control" id="stEmail"></div>
        <div class="col-md-4"><label class="form-label">সাপোর্ট ফোন</label><input class="form-control" id="stPhone"></div>
      </div>
      <div class="d-flex gap-2 mt-4 flex-wrap">
        <button class="btn btn-light" onclick="goStep(3)"><i class="bi bi-arrow-left me-1"></i>পিছনে</button>
        <button class="btn btn-soft" onclick="goStep(5)">এগুলো পরে দেব (স্কিপ)</button>
        <button class="btn btn-primary" id="setBtn"><i class="bi bi-check-lg me-1"></i>সেভ করে এগোন</button>
      </div>
      <div class="mt-3" id="setMsg"></div>
    </div>

    <!-- ধাপ ৫: সম্পন্ন -->
    <div class="step-pane d-none" id="step5">
      <div class="text-center py-3">
        <i class="bi bi-check-circle text-success" style="font-size:52px"></i>
        <h4 class="fw-bold mt-3">প্রায় শেষ!</h4>
        <p class="text-muted2 fs-13">"সম্পন্ন করুন" চাপলে installer স্থায়ীভাবে লক হবে (data/install.lock তৈরি হবে)।</p>
        <button class="btn btn-success btn-lg px-4" id="finishBtn"><i class="bi bi-check2-all me-1"></i>সম্পন্ন করুন</button>
        <div class="mt-3" id="finMsg"></div>
        <div class="d-none mt-4" id="finLinks">
          <a href="admin/" class="btn btn-primary"><i class="bi bi-speedometer2 me-1"></i>অ্যাডমিন প্যানেল খুলুন</a>
          <a href="admin/template-builder.php" class="btn btn-soft ms-2"><i class="bi bi-braces-asterisk me-1"></i>টেমপ্লেট বিল্ডার</a>
          <a href="admin/guide.php" class="btn btn-soft ms-2"><i class="bi bi-lightbulb me-1"></i>সহজ গাইড</a>
        </div>
      </div>
    </div>
  </div>
  <p class="text-center text-secondary fs-13 mt-3">BTL v3.0.1 — প্রোডাকশন রেডি • shadcn/ui ডিজাইন • MySQL প্রধান + Firebase RTDB অপশনাল</p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
var CSRF = '<?php echo e($_SESSION['btl_csrf']); ?>';
var current = 1;

function goStep(n) {
  current = n;
  document.querySelectorAll('.step-pane').forEach(function (p) { p.classList.add('d-none'); });
  document.getElementById('step' + n).classList.remove('d-none');
  document.querySelectorAll('[data-dot]').forEach(function (d) {
    var i = +d.getAttribute('data-dot');
    d.classList.toggle('active', i === n);
    d.classList.toggle('done', i < n);
    if (i < n) d.innerHTML = '<i class="bi bi-check-lg"></i>'; else d.textContent = i;
  });
  document.querySelectorAll('.step-link').forEach(function (l) {
    l.classList.toggle('active', +l.getAttribute('data-step') === n);
  });
  window.scrollTo(0, 0);
}
function api(action, data) {
  data = data || {};
  data.csrf = CSRF;
  return fetch('?ajax=' + action, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) })
    .then(function (r) { return r.json(); });
}
function msg(id, ok, text) {
  document.getElementById(id).innerHTML = '<div class="alert alert-' + (ok ? 'success' : 'danger') + ' py-2 fs-13 mb-0"><i class="bi bi-' + (ok ? 'check-circle' : 'exclamation-triangle') + ' me-1"></i>' + text + '</div>';
}
function dbPayload() {
  return {
    driver: document.querySelector('input[name=driver]:checked').value,
    host: document.getElementById('dbHost').value,
    name: document.getElementById('dbName').value,
    user: document.getElementById('dbUser').value,
    pass: document.getElementById('dbPass').value,
    panel_name: document.getElementById('panelName').value,
    panel_url: document.getElementById('panelUrl').value
  };
}
function drvChange() {
  var sqlite = document.querySelector('input[name=driver]:checked').value === 'sqlite';
  document.getElementById('mysqlFields').style.display = sqlite ? 'none' : '';
}

var repairBtn = document.getElementById('repairBtn');
if (repairBtn) repairBtn.onclick = function () {
  var b = this; b.disabled = true;
  b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> রিপেয়ার চলছে…';
  api('repair', {}).then(function (r) {
    b.disabled = false;
    b.innerHTML = '<i class="bi bi-tools me-1"></i>টেবিল রিপেয়ার';
    msg('repairMsg', r.ok, r.ok ? r.msg : r.error);
    if (r.ok) setTimeout(function () { goStep(3); }, 900);
  }).catch(function (e) { b.disabled = false; b.innerHTML = '<i class="bi bi-tools me-1"></i>টেবিল রিপেয়ার'; msg('repairMsg', false, 'নেটওয়ার্ক সমস্যা'); });
};
document.getElementById('testDbBtn').onclick = function () {
  var b = this; b.disabled = true;
  api('test_db', dbPayload()).then(function (r) {
    b.disabled = false;
    msg('dbMsg', r.ok, r.ok ? r.msg : r.error);
  }).catch(function (e) { b.disabled = false; msg('dbMsg', false, 'নেটওয়ার্ক সমস্যা: ' + e.message); });
};
document.getElementById('installDbBtn').onclick = function () {
  var b = this; b.disabled = true;
  b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> ইনস্টল হচ্ছে…';
  api('install_db', dbPayload()).then(function (r) {
    b.disabled = false;
    b.innerHTML = '<i class="bi bi-download me-1"></i>ডাটাবেস ইনস্টল';
    msg('dbMsg', r.ok, r.ok ? r.msg : r.error);
    if (r.ok) setTimeout(function () { goStep(3); }, 900);
  }).catch(function (e) { b.disabled = false; b.innerHTML = '<i class="bi bi-download me-1"></i>ডাটাবেস ইনস্টল'; msg('dbMsg', false, 'নেটওয়ার্ক সমস্যা: ' + e.message); });
};
document.getElementById('fbOn').onchange = function () {
  document.getElementById('fbFields').style.display = this.checked ? '' : 'none';
};
document.getElementById('adBtn').onclick = function () {
  var b = this; b.disabled = true;
  api('create_admin', {
    name: document.getElementById('adName').value,
    email: document.getElementById('adEmail').value,
    username: document.getElementById('adUser').value,
    password: document.getElementById('adPass').value
  }).then(function (r) {
    b.disabled = false;
    msg('adMsg', r.ok, r.ok ? r.msg : r.error);
    if (r.ok) setTimeout(function () { goStep(4); }, 800);
  }).catch(function (e) { b.disabled = false; msg('adMsg', false, 'নেটওয়ার্ক সমস্যা'); });
};
document.getElementById('setBtn').onclick = function () {
  var b = this; b.disabled = true;
  api('save_settings', {
    panel_name: document.getElementById('panelName').value,
    panel_url: document.getElementById('panelUrl').value,
    panel_url_force: document.getElementById('panelUrl').value.trim() !== '' ? 1 : 0,
    currency: document.getElementById('stCurrency').value,
    support_email: document.getElementById('stEmail').value,
    support_phone: document.getElementById('stPhone').value,
    firebase_enabled: document.getElementById('fbOn').checked,
    firebase_db_url: document.getElementById('fbUrl').value,
    firebase_secret: document.getElementById('fbSecret').value
  }).then(function (r) {
    b.disabled = false;
    msg('setMsg', r.ok, r.ok ? r.msg : r.error);
    if (r.ok) setTimeout(function () { goStep(5); }, 800);
  }).catch(function (e) { b.disabled = false; msg('setMsg', false, 'নেটওয়ার্ক সমস্যা'); });
};
document.getElementById('finishBtn').onclick = function () {
  var b = this; b.disabled = true;
  api('finish', {}).then(function (r) {
    msg('finMsg', r.ok, r.ok ? r.msg : r.error);
    if (r.ok) {
      b.classList.add('d-none');
      document.getElementById('finLinks').classList.remove('d-none');
    } else b.disabled = false;
  }).catch(function (e) { b.disabled = false; msg('finMsg', false, 'নেটওয়ার্ক সমস্যা'); });
};
goStep(1);
</script>
</body>
</html>
