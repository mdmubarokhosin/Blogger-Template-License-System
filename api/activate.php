<?php
/**
 * ============================================================
 * BTL API - /api/activate.php
 * সেল্ফ-সার্ভিস লাইসেন্স অ্যাক্টিভেশন (পাবলিক, CORS)
 * অ্যাক্টিভেশন পেজে কাস্টমার লাইসেন্স কী দিলে চেকার এখানে কল দেয়।
 *
 * POST JSON:
 *   key          (required) থিমের checker key
 *   license_key  (required) কাস্টমারের লাইসেন্স কী
 *   hostname     (required)
 *   name/email   (optional) মালিকের তথ্য আপডেট
 * ============================================================
 */
require_once __DIR__ . '/../includes/functions.php';

cors_headers();

if (!is_installed()) json_fail('System not installed');

$inp = input_json();
if (!isset($inp['key']) || $inp['key'] === '') $inp = array_merge($inp, $_GET);

$checkerKey = trim((string)(isset($inp['key']) ? $inp['key'] : ''));
$licKey     = strtoupper(trim((string)(isset($inp['license_key']) ? $inp['license_key'] : '')));
$hostname   = norm_hostname(isset($inp['hostname']) ? $inp['hostname'] : '');

if ($checkerKey === '' || $licKey === '' || !$hostname) json_fail('key, license_key ও hostname দরকার');
if (!rate_ok('activate:' . client_ip(), 20, 60)) json_fail('rate limited', array(), 429);

try {
    $theme = qone('SELECT * FROM themes WHERE checker_key = ? LIMIT 1', array($checkerKey));
    if (!$theme) json_fail('invalid checker key');

    $lic = qone('SELECT * FROM licenses WHERE license_key = ? LIMIT 1', array($licKey));
    if (!$lic) {
        // হয়তো সাইট রেজিস্টার করা হয়নি — রেকর্ড করে জানাই
        $site = qone('SELECT * FROM sites WHERE hostname = ?', array($hostname));
        if ($site) log_event((int)$site['id'], $hostname, 'activate_fail', 'key পাওয়া যায়নি: ' . $licKey);
        json_fail('লাইসেন্স কী খুঁজে পাওয়া যায়নি', array('status' => 'not_found'));
    }
    if ((int)$lic['theme_id'] !== (int)$theme['id']) {
        json_fail('এই লাইসেন্স কী অন্য থিমের জন্য ইস্যু করা', array('status' => 'theme_mismatch'));
    }

    /* ---- ডোমেইন বাইন্ডিং রুল ---- */
    $domain = strtolower(trim((string)$lic['domain']));
    if ($domain !== '' && $domain !== $hostname) {
        json_fail('এই লাইসেন্স কী অন্য ডোমেইনে ব্যবহৃত (' . $domain . ')', array('status' => 'key_used_elsewhere'));
    }

    $t = now();
    $expires = null;
    if ($lic['license_type'] !== 'lifetime') {
        $days = max(1, (int)$lic['duration_days']);
        // আগে থেকে সক্রিয় থাকলে বাকি সময় ধরে রাখা হয় (extend)
        $base = ((int)$lic['is_active'] === 1 && $lic['expires_at'] && strtotime($lic['expires_at']) > time())
            ? strtotime($lic['expires_at']) : time();
        $expires = date('Y-m-d H:i:s', $base + $days * 86400);
    }

    q('UPDATE licenses SET is_active = 1, domain = ?, activated_at = COALESCE(activated_at, ?), expires_at = ?, owner_name = COALESCE(NULLIF(?, \'\'), owner_name), owner_email = COALESCE(NULLIF(?, \'\'), owner_email) WHERE id = ?',
      array($hostname, $t, $expires, mb_substr(trim((string)(isset($inp['name']) ? $inp['name'] : '')), 0, 150),
            mb_substr(trim((string)(isset($inp['email']) ? $inp['email'] : '')), 0, 190), (int)$lic['id']));

    $lic = qone('SELECT * FROM licenses WHERE id = ?', array((int)$lic['id']));

    /* ---- সাইট আপডেট ---- */
    $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
    if (!$site) {
        q('INSERT INTO sites (hostname, site_title, theme_id, license_id, template_name, template_version, status, first_seen, last_seen, last_ip, user_agent) '
          . 'VALUES (?,?,?,?,?,?,?,?,?,?,?)', array(
            $hostname, mb_substr(trim((string)(isset($inp['title']) ? $inp['title'] : '')), 0, 190),
            (int)$theme['id'], (int)$lic['id'], $theme['name'], $theme['version'], 'active', $t, $t, client_ip(), client_ua(),
        ));
        $site = qone('SELECT * FROM sites WHERE hostname = ?', array($hostname));
    } else {
        q('UPDATE sites SET status = ?, license_id = ?, theme_id = ?, last_seen = ?, last_ip = ? WHERE id = ?',
          array('active', (int)$lic['id'], (int)$theme['id'], $t, client_ip(), (int)$site['id']));
    }
    if ($site) log_event((int)$site['id'], $hostname, 'activate', 'লাইসেন্স সক্রিয়: ' . $lic['license_key']);

    log_activity('license_activated_api', 'API অ্যাক্টিভেশন: ' . $lic['license_key'] . ' → ' . $hostname);

    /* ---- Firebase RTDB সিঙ্ক (অপশনাল) ---- */
    sync_license_firebase($lic);

    json_ok(array(
        'status'   => 'active',
        'hostname' => $hostname,
        'license'  => array(
            'key'        => $lic['license_key'],
            'type'       => $lic['license_type'],
            'expires_at' => $lic['expires_at'],
            'theme'      => $theme['name'],
        ),
    ));
} catch (Exception $ex) {
    json_fail('server error: ' . $ex->getMessage(), array(), 500);
}
