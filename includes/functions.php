<?php
/**
 * ============================================================
 * BTL - Core Helper Functions
 * JSON response, CORS, hostname validation, settings,
 * rate limit, logging, Firebase sync, ownpay signature ইত্যাদি
 * ============================================================
 */
if (!defined('BTL_FUNCTIONS')) {
    define('BTL_FUNCTIONS', true);

    require_once __DIR__ . '/db.php';

    @date_default_timezone_set('Asia/Dhaka');

    function now($fmt = 'Y-m-d H:i:s') { return date($fmt); }

    /** HTML escape (XSS প্রতিরোধ) — installer-এর ফলব্যাক e() এর সাথে কনফ্লিক্ট-নিরাপদ */
    if (!function_exists('e')) {
        function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
    }

    /** ইনস্টল হয়েছে কিনা (config + install.lock) */
    function is_installed() {
        if (defined('BTL_INSTALLED') && BTL_INSTALLED) return true;
        return is_file(__DIR__ . '/../data/install.lock');
    }

    /**
     * প্যানেল ইনস্টল হওয়া সাব-ডিরেক্টরি (যেমন /btl) — সম্পূর্ণ ডায়নামিক।
     * DOCUMENT_ROOT তুলনা → SCRIPT_NAME fallback।
     */
    function detect_base_path() {
        static $base = null;
        if ($base !== null) return $base;
        $root = realpath(__DIR__ . '/..');
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        if ($root && $docRoot && strpos($root, $docRoot) === 0) {
            $rel = str_replace('\\', '/', substr($root, strlen($docRoot)));
            $base = rtrim($rel, '/');
            return $base;
        }
        $sn = str_replace('\\', '/', (isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
        $dir = rtrim(dirname($sn), '/');
        if (preg_match('#/(admin|api)$#', $dir)) $dir = preg_replace('#/(admin|api)$#', '', $dir);
        $base = rtrim($dir, '/');
        return $base;
    }

    /** HTTPS শনাক্ত (proxy/CDN সহ: Cloudflare, X-Forwarded-Proto, 443) */
    function request_is_https() {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && stripos($_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') !== false) return true;
        if (isset($_SERVER['HTTP_CF_VISITOR']) && stripos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) return true;
        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) return true;
        return false;
    }

    /**
     * বর্তমান রিকোয়েস্ট থেকে প্যানেলের সম্পূর্ণ URL অটো-ডিটেক্ট।
     * ডোমেইন/পোর্ট/সাব-ফোল্ডার যা-ই হোক — সবসময় সঠিক (সম্পূর্ণ ডায়নামিক)।
     */
    function panel_base_auto() {
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '');
        if ($host === '') {
            // CLI/cron — সংরক্ষিত মানে ফলব্যাক
            try { $u = (string)setting('panel_url', ''); if ($u !== '') return rtrim($u, '/'); } catch (Exception $e) {}
            return '';
        }
        return rtrim((request_is_https() ? 'https' : 'http') . '://' . $host . detect_base_path(), '/');
    }

    /**
     * প্যানেলের বেজ URL — ডিফল্টে ১০০% ডায়নামিক (বর্তমান ডোমেইন থেকে অটো)।
     * Settings-এ "নির্দিষ্ট URL ব্যবহার" চালু করলে সংরক্ষিত panel_url ব্যবহৃত হয়
     * (যেমন প্যানেল অন্য পাবলিক ডোমেইন/CDN-এর পেছনে থাকলে)।
     */
    function panel_base() {
        $forced = false;
        try { $forced = flag('panel_url_force'); } catch (Exception $e) { $forced = false; }
        if ($forced) {
            $u = '';
            try { $u = (string)setting('panel_url', ''); } catch (Exception $e) { $u = ''; }
            if ($u === '' && defined('PANEL_URL')) $u = (string)PANEL_URL;
            if ($u !== '') return rtrim($u, '/');
        }
        $auto = panel_base_auto();
        if ($auto !== '') return $auto;
        if (defined('PANEL_URL') && PANEL_URL !== '') return rtrim((string)PANEL_URL, '/');
        return '';
    }

    function app_secret() { return defined('APP_SECRET') ? (string)APP_SECRET : ''; }

    /* ---------------- JSON / CORS ---------------- */

    function cors_headers() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    /** JSON রেসপনস দেয় এবং exit করে; JSONP callback সাপোর্ট করে */
    function json_out($data, $code = 200, $jsonp = null) {
        if ($code > 0) http_response_code($code);
        if ($jsonp !== null && preg_match('/^[A-Za-z0-9_.]{1,64}$/', (string)$jsonp)) {
            header('Content-Type: application/javascript; charset=utf-8');
            echo $jsonp . '(' . json_encode($data, JSON_UNESCAPED_UNICODE) . ');';
        } else {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    function json_ok($extra = array(), $jsonp = null) {
        json_out(array_merge(array('ok' => true), $extra), 200, $jsonp);
    }

    function json_fail($error, $extra = array(), $code = 200, $jsonp = null) {
        json_out(array_merge(array('ok' => false, 'error' => (string)$error), $extra), $code, $jsonp);
    }

    /** JSON বডি অথবা form POST থেকে ইনপুট নেয় */
    function input_json() {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $j = json_decode($raw, true);
            if (is_array($j)) return $j;
        }
        return $_POST;
    }

    /* ---------------- Hostname / Keys ---------------- */

    /** hostname নরমালাইজ + ভ্যালিডেট; অবৈধ হলে null */
    function norm_hostname($h) {
        $h = strtolower(trim((string)$h));
        $h = preg_replace('#^[a-z][a-z0-9+.\-]*://#', '', $h); // scheme বাদ
        $h = explode('/', $h);
        $h = $h[0];
        $h = explode(':', $h);
        $h = $h[0]; // port বাদ
        $h = preg_replace('/^www\./i', '', $h);
        $h = trim($h);
        if ($h === '' || strlen($h) > 190) return null;
        if ($h === 'localhost' || filter_var($h, FILTER_VALIDATE_IP)) return $h;
        if (!filter_var($h, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) return null;
        if (strpos($h, '.') === false) return null;
        return $h;
    }

    /** অপ্রচলিত অক্ষর বাদ দিয়ে র‍্যান্ডম স্ট্রিং */
    function rand_chars($len, $set = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789') {
        $out = '';
        $max = strlen($set) - 1;
        for ($i = 0; $i < $len; $i++) { $out .= $set[random_int(0, $max)]; }
        return $out;
    }

    function gen_license_key() { return 'BTL-' . rand_chars(4) . '-' . rand_chars(4) . '-' . rand_chars(4); }

    function gen_checker_key() { return 'ck_' . bin2hex(random_bytes(20)); }

    /* ---------------- Client info ---------------- */

    function client_ip() {
        foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR') as $k) {
            if (!empty($_SERVER[$k])) {
                $parts = explode(',', $_SERVER[$k]);
                return substr(trim($parts[0]), 0, 45);
            }
        }
        return '0.0.0.0';
    }

    function client_ua() { return substr((string)(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''), 0, 380); }

    /* ---------------- Rate limiting ---------------- */

    /** নির্দিষ্ট সময়ে সর্বোচ্চ $max রিকোয়েস্ট; না হলে false */
    function rate_ok($bucket, $max, $windowSec) {
        try {
            $bucket = substr((string)$bucket, 0, 80);
            $row = qone('SELECT hits, window_start FROM rate_limits WHERE bucket = ?', array($bucket));
            $t = time();
            if (!$row || (strtotime($row['window_start']) + $windowSec) < $t) {
                q('REPLACE INTO rate_limits (bucket, hits, window_start) VALUES (?, 1, ?)', array($bucket, now()));
                return true;
            }
            if ((int)$row['hits'] >= $max) return false;
            q('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?', array($bucket));
            return true;
        } catch (Exception $e) {
            return true; // রেট-লিমিট ইনফ্রা ব্যর্থ হলে ফেইল-ওপেন
        }
    }

    /* ---------------- Settings ---------------- */

    function settings_all($fresh = false) {
        static $cache = null;
        if ($cache === null || $fresh) {
            $cache = array();
            try {
                foreach (qall('SELECT setting_key, setting_value FROM settings') as $r) {
                    $cache[$r['setting_key']] = $r['setting_value'];
                }
            } catch (Exception $e) { /* ইনস্টলের আগে টেবিল নেই */ }
        }
        return $cache;
    }

    function setting($key, $def = null) {
        $a = settings_all();
        if (array_key_exists($key, $a) && $a[$key] !== '' && $a[$key] !== null) return $a[$key];
        return $def;
    }

    /** বুলিয়ান সেটিং ('1', 'true', 1 → true) */
    function flag($key, $def = false) {
        $v = setting($key, $def ? '1' : '0');
        return $v === '1' || $v === 1 || $v === true || $v === 'true';
    }

    function set_setting($key, $val) {
        if (BTL_DB_DRIVER === 'sqlite') {
            q('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?) '
              . 'ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at',
              array($key, (string)$val, now()));
        } else {
            q('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) '
              . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
              array($key, (string)$val));
        }
        settings_all(true);
    }

    /* ---------------- Logging ---------------- */

    function log_activity($action, $details = '', $admin_id = null) {
        try {
            q('INSERT INTO activity_logs (admin_id, action, details, ip_address) VALUES (?,?,?,?)',
              array($admin_id, substr($action, 0, 80), substr((string)$details, 0, 1000), client_ip()));
        } catch (Exception $e) { /* লগ ব্যর্থ হলেও মূল কাজ চলবে */ }
    }

    function log_event($site_id, $hostname, $type, $data = '') {
        try {
            q('INSERT INTO site_events (site_id, hostname, event_type, event_data, ip_address) VALUES (?,?,?,?,?)',
              array($site_id, substr((string)$hostname, 0, 190), substr((string)$type, 0, 40), substr((string)$data, 0, 380), client_ip()));
        } catch (Exception $e) { /* ignore */ }
    }

    /* ---------------- Firebase RTDB sync (অপশনাল) ---------------- */

    /** Firebase path-এ অনুমোদিত নয় এমন অক্ষর এনকোড (., $, #, [, ], /) */
    function fb_key($s) {
        $map = array('.' => '__dot__', '$' => '__dollar__', '#' => '__hash__', '[' => '__lb__', ']' => '__rb__', '/' => '__slash__');
        return strtr((string)$s, $map);
    }

    function theme_name_by_id($id) {
        try { return (string)qv('SELECT name FROM themes WHERE id = ?', array($id)); }
        catch (Exception $e) { return ''; }
    }

    /** একটি লাইসেন্স + সাইট স্টেট RTDB-তে পুশ করে (ক্লায়েন্ট চেকার দ্রুত পড়তে পারে) */
    function sync_license_firebase($lic) {
        if (!flag('firebase_enabled')) return array(false, 'disabled');
        if (empty($lic['license_key'])) return array(false, 'no key');
        require_once __DIR__ . '/firebase.php';
        $payload = array(
            'license_key' => $lic['license_key'],
            'hostname'    => isset($lic['domain']) ? $lic['domain'] : '',
            'theme'       => theme_name_by_id(isset($lic['theme_id']) ? $lic['theme_id'] : 0),
            'type'        => isset($lic['license_type']) ? $lic['license_type'] : 'standard',
            'active'      => (isset($lic['is_active']) && (int)$lic['is_active'] === 1) ? true : false,
            'expires_at'  => isset($lic['expires_at']) ? $lic['expires_at'] : null,
            'updated_at'  => now(),
        );
        FB::put('btl/keys/' . fb_key($lic['license_key']), $payload);
        if (!empty($lic['domain'])) {
            FB::put('btl/sites/' . fb_key($lic['domain']), $payload);
        }
        return array(true, null);
    }

    function remove_license_firebase($license_key, $hostname = '') {
        if (!flag('firebase_enabled')) return array(false, 'disabled');
        require_once __DIR__ . '/firebase.php';
        FB::del('btl/keys/' . fb_key($license_key));
        if ($hostname) FB::del('btl/sites/' . fb_key($hostname));
        return array(true, null);
    }

    /* ---------------- ownpay (ভবিষ্যতের পেমেন্ট গেটওয়ে) ---------------- */

    /** HMAC-SHA256 সিগনেচার তৈরি (params sorted) */
    function ownpay_sign($params) {
        $params = array_merge($params, array('app' => 'btl'));
        unset($params['sig']);
        ksort($params);
        return hash_hmac('sha256', http_build_query($params), app_secret());
    }

    /** গেটওয়ে থেকে আসা সিগনেচার যাচাই (কন্ট্রাক্ট: request_id, status, txn_id, app='btl') */
    function ownpay_verify($params) {
        $sig = '';
        if (isset($params['sig'])) { $sig = $params['sig']; unset($params['sig']); }
        if (isset($_GET['sig'])) $sig = $_GET['sig'];
        if ($sig === '' || app_secret() === '') return false;
        $signed = array();
        foreach (array('request_id', 'status', 'txn_id') as $k) {
            if (isset($params[$k])) $signed[$k] = $params[$k];
        }
        $signed['app'] = 'btl';
        ksort($signed);
        $calc = hash_hmac('sha256', http_build_query($signed), app_secret());
        return hash_equals($calc, (string)$sig);
    }

    /* ---------------- Misc UI helpers ---------------- */

    function time_ago($dt) {
        if (!$dt) return '—';
        $t = strtotime($dt);
        if (!$t) return '—';
        $d = time() - $t;
        if ($d < 0) $d = 0;
        if ($d < 60) return 'এইমাত্র';
        if ($d < 3600) return floor($d / 60) . ' মিনিট আগে';
        if ($d < 86400) return floor($d / 3600) . ' ঘণ্টা আগে';
        if ($d < 2592000) return floor($d / 86400) . ' দিন আগে';
        return date('d M Y', $t);
    }

    function status_badge_class($status) {
        switch ($status) {
            case 'active':   return 'success';
            case 'pending':  return 'warning';
            case 'blocked':  return 'danger';
            case 'rejected': return 'danger';
            case 'accepted': return 'success';
            case 'paid':     return 'success';
            case 'failed':   return 'danger';
            case 'inactive': case 'expired': return 'secondary';
            default: return 'info';
        }
    }
}
