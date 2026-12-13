<?php
/**
 * ============================================================
 * BTL API - /api/status.php
 * সিস্টেম স্ট্যাটাস (পাবলিক JSON) — status.php পেজ এটি ব্যবহার করে।
 * ============================================================
 */
require_once __DIR__ . '/../includes/functions.php';

cors_headers();
header('Cache-Control: no-store');

if (!is_installed()) json_fail('System not installed', array('installed' => false));

$dbOk = db_ok();
$fbCfg = array('enabled' => false, 'ok' => null);
if (flag('firebase_enabled')) {
    require_once __DIR__ . '/firebase.php';
    $fbCfg['enabled'] = true;
    $r = FB::get('', 'shallow=true');
    $fbCfg['ok'] = (bool)$r[0];
}

$counts = array();
if ($dbOk) {
    try {
        $counts = array(
            'sites'            => (int)qv('SELECT COUNT(*) FROM sites'),
            'sites_active'     => (int)qv("SELECT COUNT(*) FROM sites WHERE status = 'active'"),
            'licenses'         => (int)qv('SELECT COUNT(*) FROM licenses'),
            'licenses_active'  => (int)qv('SELECT COUNT(*) FROM licenses WHERE is_active = 1'),
            'themes'           => (int)qv('SELECT COUNT(*) FROM themes'),
            'requests_pending' => (int)qv("SELECT COUNT(*) FROM requests WHERE status = 'pending'"),
            'images'           => (int)qv('SELECT COUNT(*) FROM images'),
        );
    } catch (Exception $e) { $counts = array(); }
}

json_out(array(
    'ok'        => true,
    'installed' => true,
    'db'        => array('ok' => $dbOk, 'driver' => defined('BTL_DB_DRIVER') ? BTL_DB_DRIVER : 'mysql'),
    'firebase'  => $fbCfg,
    'counts'    => $counts,
    'php'       => PHP_VERSION,
    'time'      => now(),
    'timezone'  => date_default_timezone_get(),
    'version'   => '2.0.0',
));
