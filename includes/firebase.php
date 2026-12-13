<?php
/**
 * ============================================================
 * BTL - Firebase Realtime Database (অপশনাল)
 * ক্লায়েন্ট চেকার দ্রুত পড়ার জন্য লাইসেন্স স্টেট RTDB-তে মিরর হয়।
 * REST API ব্যবহার করে (SDK লাগে না)।
 *
 * ডাটা স্ট্রাকচার:
 *   btl/sites/{hostname-এনকোডেড}  → {active, license_key, theme, type, expires_at, ...}
 *   btl/keys/{license_key-এনকোডেড} → একই পেলোড
 * ============================================================
 */
if (!defined('BTL_FB')) {
    define('BTL_FB', true);

    class FB {
        public static function cfg() {
            return array(
                'enabled' => function_exists('flag') ? flag('firebase_enabled') : false,
                'url'     => rtrim((string)(function_exists('setting') ? setting('firebase_db_url', '') : ''), '/'),
                'secret'  => (string)(function_exists('setting') ? setting('firebase_secret', '') : ''),
            );
        }

        /** REST রিকোয়েস্ট: [ok(bool), data|error_message] */
        public static function request($method, $path, $data = null, $query = '') {
            $c = self::cfg();
            if ($c['url'] === '') return array(false, 'Firebase Database URL সেট করা হয়নি (Settings → Firebase)');
            $url = $c['url'] . '/' . ltrim((string)$path, '/') . '.json';
            if ($query !== '') $url .= ($query[0] === '?' ? '' : '?') . $query;
            if ($c['secret'] !== '') $url .= ($query === '' ? '?' : '&') . 'auth=' . urlencode($c['secret']);

            $ch = curl_init($url);
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST  => $method,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => true,
            );
            if ($data !== null) {
                $opts[CURLOPT_POSTFIELDS]   = json_encode($data, JSON_UNESCAPED_UNICODE);
                $opts[CURLOPT_HTTPHEADER]   = array('Content-Type: application/json');
            }
            curl_setopt_array($ch, $opts);
            $res  = curl_exec($ch);
            $err  = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res === false) return array(false, 'cURL error: ' . $err);
            $j = json_decode($res, true);
            if ($code >= 400) {
                $msg = 'HTTP ' . $code;
                if (is_array($j) && isset($j['error'])) {
                    $msg .= ': ' . (is_string($j['error']) ? $j['error'] : json_encode($j['error']));
                }
                return array(false, $msg);
            }
            return array(true, $j);
        }

        public static function put($path, $data)   { return self::request('PUT', $path, $data); }
        public static function patch($path, $data) { return self::request('PATCH', $path, $data); }
        public static function get($path, $query = '') { return self::request('GET', $path, null, $query); }
        public static function del($path)          { return self::request('DELETE', $path); }

        /** সংযোগ টেস্ট (শেষ admin সেটিংস থেকে) */
        public static function test() {
            $r = self::get('', 'shallow=true');
            if (!$r[0]) return $r;
            return array(true, 'সংযোগ সফল ✓ (RTDB reachable)');
        }
    }
}
