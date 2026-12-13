<?php
/**
 * ============================================================
 * BTL API - /api/verify.php
 * লাইসেন্স ভেরিফিকেশন (পাবলিক) — JSONP + CORS সাপোর্ট
 *
 * GET/POST params:
 *   key       (required) থিমের checker key
 *   hostname  (required) যে সাইট থেকে কল আসছে
 *   title     (optional) সাইট টাইটেল
 *   theme     (optional) থিম slug
 *   ver       (optional) চেকার ভার্সন
 *   blog_id   (optional) Blogger blog id
 *   callback  (optional) JSONP callback name
 *
 * Response: {ok, status: active|inactive|expired|blocked|not_found,
 *            license, injection, notice, site, payment, support}
 * ============================================================
 */
require_once __DIR__ . '/../includes/functions.php';

cors_headers();

if (!is_installed()) json_fail('System not installed');

$cb = isset($_GET['callback']) ? $_GET['callback'] : null;
$inp = $_GET;
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $inp = array_merge($inp, input_json());
}

$checkerKey = trim((string)(isset($inp['key']) ? $inp['key'] : ''));
$hostname   = norm_hostname(isset($inp['hostname']) ? $inp['hostname'] : '');
$title      = mb_substr(trim((string)(isset($inp['title']) ? $inp['title'] : '')), 0, 190);
$themeSlug  = trim((string)(isset($inp['theme']) ? $inp['theme'] : ''));
$ver        = mb_substr(trim((string)(isset($inp['ver']) ? $inp['ver'] : '')), 0, 20);
$blogId     = mb_substr(trim((string)(isset($inp['blog_id']) ? $inp['blog_id'] : '')), 0, 58);

if ($checkerKey === '') json_fail('checker key missing', array('status' => 'error'), 200, $cb);
if (!$hostname) json_fail('invalid hostname', array('status' => 'error'), 200, $cb);

if (!rate_ok('verify:' . client_ip(), 300, 60)) {
    json_fail('rate limited', array('status' => 'error'), 429, $cb);
}

try {
    $theme = qone('SELECT * FROM themes WHERE checker_key = ? LIMIT 1', array($checkerKey));
    if (!$theme) json_fail('invalid checker key', array('status' => 'invalid_key'), 200, $cb);

    /* ---------- সাইট অটো-রেজিস্ট্রেশন (থিম ইনস্টল হলেই প্যানেলে জমা হয়) ---------- */
    $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
    $isNew = false;
    $t = now();

    if (!$site && (int)$theme['auto_register'] === 1) {
        q('INSERT INTO sites (hostname, site_title, site_url, theme_id, blog_id, template_name, template_version, checker_version, status, first_seen, last_seen, last_ip, user_agent) '
          . 'VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array(
            $hostname, $title, '', (int)$theme['id'], $blogId, $theme['name'], $theme['version'],
            $ver !== '' ? $ver : '2.0', 'pending', $t, $t, client_ip(), client_ua(),
        ));
        $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
        $isNew = true;
        if ($site) log_event((int)$site['id'], $hostname, 'register', 'অটো-রেজিস্টার: ' . $theme['name']);
    } elseif (!$site) {
        json_fail('site not registered', array('status' => 'not_registered'), 200, $cb);
    }

    /* ---------- লাইসেন্স খোঁজা ---------- */
    $lic = qone(
        'SELECT l.*, t.name AS theme_name FROM licenses l JOIN themes t ON t.id = l.theme_id '
        . 'WHERE l.domain = ? AND l.theme_id = ? ORDER BY l.is_active DESC, l.id DESC LIMIT 1',
        array($hostname, (int)$theme['id'])
    );

    $status = 'not_found';
    $licData = null;
    if ($site && $site['status'] === 'blocked') {
        $status = 'blocked';
    } elseif ($lic) {
        $expired = $lic['expires_at'] !== null && strtotime($lic['expires_at']) < time();
        if ((int)$lic['is_active'] === 1 && $expired) {
            $status = 'expired';
        } elseif ((int)$lic['is_active'] === 1) {
            $status = 'active';
        } else {
            $status = 'inactive';
        }
        $licData = array(
            'key'        => $lic['license_key'],
            'type'       => $lic['license_type'],
            'theme'      => $lic['theme_name'],
            'expires_at' => $lic['expires_at'],
            'days_left'  => $lic['expires_at'] ? max(0, (int)floor((strtotime($lic['expires_at']) - time()) / 86400)) : null,
        );
    }

    /* ---------- সাইট স্ট্যাটাস সিঙ্ক + লাস্ট সিন আপডেট ---------- */
    if ($site) {
        $map = array('active' => 'active', 'inactive' => 'inactive', 'expired' => 'inactive', 'not_found' => 'pending', 'blocked' => 'blocked');
        $newStatus = isset($map[$status]) ? $map[$status] : 'pending';
        $newLicenseId = $lic ? (int)$lic['id'] : (($site['license_id'] !== null && $site['license_id'] !== '') ? (int)$site['license_id'] : null);

        $upd = 'UPDATE sites SET last_seen = ?, last_ip = ?, pageviews = pageviews + 1, status = ?, license_id = ?, checker_version = ?';
        $params = array($t, client_ip(), $newStatus, $newLicenseId, $ver !== '' ? $ver : $site['checker_version']);
        if ($title !== '') { $upd .= ', site_title = ?'; $params[] = $title; }
        if ($blogId !== '') { $upd .= ', blog_id = ?'; $params[] = $blogId; }
        $upd .= ' WHERE id = ?';
        $params[] = (int)$site['id'];
        q($upd, $params);

        // থ্রটলড verify ইভেন্ট (ড্যাশবোর্ড চার্টের জন্য) — প্রতি সাইট ১০ মিনিটে একবার
        $recent = qv('SELECT COUNT(*) FROM site_events WHERE hostname = ? AND event_type = ? AND created_at >= ?',
                     array($hostname, 'verify', date('Y-m-d H:i:s', time() - 600)));
        if (!(int)$recent) log_event((int)$site['id'], $hostname, 'verify', 'status=' . $status);
    }

    /* ---------- রিমোট CSS/JS ইনজেকশন (শুধু সক্রিয় লাইসেন্সে) ---------- */
    $inj = array('css_url' => null, 'js_url' => null);
    if ($status === 'active') {
        if ($lic && $lic['css_url']) $inj['css_url'] = $lic['css_url'];
        if ($lic && $lic['js_url'])  $inj['js_url']  = $lic['js_url'];
        if (!$inj['css_url'] && $theme['default_css_url']) $inj['css_url'] = $theme['default_css_url'];
        if (!$inj['js_url'] && $theme['default_js_url'])   $inj['js_url']  = $theme['default_js_url'];
    }

    /* ---------- রিমোট নোটিশ (অ্যাডমিন পাঠায়) ---------- */
    $notice = null;
    if ($site && $status === 'active' && $site['remote_notice']) {
        $notice = array('text' => mb_substr($site['remote_notice'], 0, 300));
    }

    /* ---------- ownpay পেমেন্ট (ভবিষ্যতের জন্য প্রস্তুত) ---------- */
    $plans = array();
    if (flag('ownpay_enabled')) {
        try {
            foreach (qall('SELECT id, name, slug, price, currency, default_duration_days FROM themes WHERE is_active = 1 ORDER BY price ASC') as $tp) {
                $plans[] = array(
                    'theme_id'      => (int)$tp['id'],
                    'name'          => $tp['name'],
                    'slug'          => $tp['slug'],
                    'price'         => (float)$tp['price'],
                    'currency'      => $tp['currency'],
                    'duration_days' => (int)$tp['default_duration_days'],
                );
            }
        } catch (Exception $e2) { /* ignore */ }
    }
    $payment = array(
        'enabled'     => flag('ownpay_enabled'),
        'gateway_url' => (string)setting('ownpay_url', ''),
        'currency'    => (string)setting('currency', 'USD'),
        'plans'       => $plans,
    );

    json_out(array(
        'ok'          => true,
        'v'           => '2',
        'hostname'    => $hostname,
        'status'      => $status,
        'licensed'    => $lic !== null,
        'license'     => $licData,
        'injection'   => $inj,
        'notice'      => $notice,
        'site'        => array('registered' => $site !== null, 'new' => $isNew),
        'payment'     => $payment,
        'support'     => array(
            'email' => (string)setting('support_email', ''),
            'phone' => (string)setting('support_phone', ''),
        ),
        'server_time' => now(),
    ), 200, $cb);
} catch (Exception $ex) {
    json_fail('server error: ' . $ex->getMessage(), array('status' => 'error'), 500, $cb);
}
