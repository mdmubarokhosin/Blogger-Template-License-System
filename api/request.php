<?php
/**
 * ============================================================
 * BTL API - /api/request.php
 * সাপোর্ট / অ্যাক্টিভেশন / পেমেন্ট রিকোয়েস্ট জমা (পাবলিক, CORS)
 * অ্যাক্টিভেশন পেজের "সাপোর্টে যোগাযোগ" ফর্ম এখানে সাবমিট করে।
 * অ্যাডমিন প্যানেল → Requests এ গিয়ে Accept/Reject করতে পারেন।
 *
 * POST JSON:
 *   type       support | activation | payment (default: support)
 *   key        (required) checker key
 *   hostname   (required)
 *   name, email, phone, message
 *   license_key (optional)
 *   plan_theme_id (payment হলে)
 * ============================================================
 */
require_once __DIR__ . '/../includes/functions.php';

cors_headers();

if (!is_installed()) json_fail('System not installed');

$inp = input_json();
if (!isset($inp['key']) || $inp['key'] === '') $inp = array_merge($inp, $_GET);

$checkerKey = trim((string)(isset($inp['key']) ? $inp['key'] : ''));
$hostname   = norm_hostname(isset($inp['hostname']) ? $inp['hostname'] : '');
$type       = strtolower(trim((string)(isset($inp['type']) ? $inp['type'] : 'support')));
if (!in_array($type, array('support', 'activation', 'payment'), true)) $type = 'support';

if ($checkerKey === '' || !$hostname) json_fail('key ও hostname দরকার');
if (!rate_ok('request:' . client_ip(), 12, 3600)) json_fail('অনেকবার রিকোয়েস্ট পাঠানো হয়েছে, পরে আবার চেষ্টা করুন', array(), 429);

try {
    $theme = qone('SELECT * FROM themes WHERE checker_key = ? LIMIT 1', array($checkerKey));
    if (!$theme) json_fail('invalid checker key');

    /* ---- সাইট অটো-রেজিস্টার/আপডেট ---- */
    $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
    $t = now();
    if (!$site && (int)$theme['auto_register'] === 1) {
        q('INSERT INTO sites (hostname, site_title, site_url, theme_id, template_name, template_version, status, first_seen, last_seen, last_ip, user_agent) '
          . 'VALUES (?,?,?,?,?,?,?,?,?,?,?)', array(
            $hostname, mb_substr(trim((string)(isset($inp['title']) ? $inp['title'] : '')), 0, 190),
            '', (int)$theme['id'], $theme['name'], $theme['version'], 'pending', $t, $t, client_ip(), client_ua(),
        ));
        $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
        if ($site) log_event((int)$site['id'], $hostname, 'register', 'request: ' . $theme['name']);
    }

    /* ---- অটো-সংগৃহীত সাইট ইনফো ---- */
    $info = array(
        'hostname' => $hostname,
        'url'      => mb_substr(trim((string)(isset($inp['url']) ? $inp['url'] : '')), 0, 480),
        'title'    => mb_substr(trim((string)(isset($inp['title']) ? $inp['title'] : '')), 0, 190),
        'blog_id'  => mb_substr(trim((string)(isset($inp['blog_id']) ? $inp['blog_id'] : '')), 0, 58),
        'template' => $theme['name'],
        'lang'     => mb_substr(trim((string)(isset($inp['lang']) ? $inp['lang'] : '')), 0, 20),
        'screen'   => mb_substr(trim((string)(isset($inp['screen']) ? $inp['screen'] : '')), 0, 20),
        'referrer' => mb_substr(trim((string)(isset($inp['ref']) ? $inp['ref'] : '')), 0, 380),
        'ip'       => client_ip(),
        'ua'       => client_ua(),
        'time'     => $t,
        'extra'    => isset($inp['extra']) ? $inp['extra'] : null,
    );
    $infoJson = json_encode($info, JSON_UNESCAPED_UNICODE);

    $name  = mb_substr(trim((string)(isset($inp['name']) ? $inp['name'] : '')), 0, 150);
    $email = mb_substr(trim((string)(isset($inp['email']) ? $inp['email'] : '')), 0, 190);
    $phone = mb_substr(trim((string)(isset($inp['phone']) ? $inp['phone'] : '')), 0, 40);
    $msg   = mb_substr(trim((string)(isset($inp['message']) ? $inp['message'] : '')), 0, 2000);
    $licKey = strtoupper(mb_substr(trim((string)(isset($inp['license_key']) ? $inp['license_key'] : '')), 0, 40));

    if ($name === '') json_fail('নাম দিন');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) json_fail('ইমেইল সঠিক নয়');
    if ($msg === '' && $type !== 'payment') json_fail('মেসেজ দিন');

    q('INSERT INTO requests (request_type, site_id, hostname, license_key, name, email, phone, message, site_info, status) '
      . 'VALUES (?,?,?,?,?,?,?,?,?,?)', array(
        $type, $site ? (int)$site['id'] : null, $hostname, $licKey, $name, $email, $phone, $msg, $infoJson, 'pending',
    ));
    $reqId = last_id();
    if ($site) log_event((int)$site['id'], $hostname, 'request', $type . ' #' . $reqId);
    log_activity('request_new', $type . ' রিকোয়েস্ট #' . $reqId . ' (' . $hostname . ')');

    /* ---- ownpay চেকআউট (payment রিকোয়েস্ট, গেটওয়ে চালু থাকলে) ---- */
    $checkoutUrl = null;
    if ($type === 'payment' && flag('ownpay_enabled')) {
        $planId = (int)(isset($inp['plan_theme_id']) ? $inp['plan_theme_id'] : 0);
        $plan = $planId ? qone('SELECT * FROM themes WHERE id = ? AND is_active = 1', array($planId)) : null;
        $amount = $plan ? (float)$plan['price'] : 0.0;
        $currency = $plan ? $plan['currency'] : (string)setting('currency', 'USD');

        q('INSERT INTO payments (request_id, site_id, hostname, theme_id, amount, currency, gateway, status, payload) '
          . 'VALUES (?,?,?,?,?,?,?,?,?)', array(
            $reqId, $site ? (int)$site['id'] : null, $hostname,
            $plan ? (int)$plan['id'] : null, $amount, $currency, 'ownpay', 'pending', $infoJson,
        ));
        $payId = last_id();

        $gw = rtrim((string)setting('ownpay_url', ''), '/');
        if ($gw !== '') {
            $params = array(
                'request_id' => $reqId,
                'payment_id' => $payId,
                'amount'     => $amount,
                'currency'   => $currency,
                'hostname'   => $hostname,
                'description' => $plan ? ('License: ' . $plan['name']) : 'BTL License',
            );
            $params['sig'] = ownpay_sign($params);
            $checkoutUrl = $gw . (strpos($gw, '?') === false ? '?' : '&') . http_build_query($params);
        }
    }

    json_ok(array(
        'request_id'   => $reqId,
        'type'         => $type,
        'checkout_url' => $checkoutUrl,
        'message'      => $type === 'payment'
            ? 'পেমেন্ট রিকোয়েস্ট তৈরি হয়েছে'
            : 'আপনার রিকোয়েস্ট সফলভাবে পাঠানো হয়েছে। অ্যাডমিন দেখে Accept করলে আপনার সাইট সক্রিয় হয়ে যাবে।',
    ));
} catch (Exception $ex) {
    json_fail('server error: ' . $ex->getMessage(), array(), 500);
}
