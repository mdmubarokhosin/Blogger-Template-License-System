<?php
/**
 * ============================================================
 * BTL - Admin Authentication
 * সেশন, লগইন, CSRF, প্রথম অ্যাডমিন রেজিস্ট্রেশন
 * ============================================================
 */
if (!defined('BTL_AUTH')) {
    define('BTL_AUTH', true);

    require_once __DIR__ . '/functions.php';

    function admin_session_start() {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        @session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));
        @session_name('BTLSESS');
        @session_start();
        if (empty($_SESSION['btl_csrf'])) {
            $_SESSION['btl_csrf'] = bin2hex(random_bytes(16));
        }
    }

    /** ডাটাবেসে অন্তত একজন অ্যাডমিন আছে কিনা */
    function admin_exists() {
        try { return (int)qv('SELECT COUNT(*) FROM admins') > 0; }
        catch (Exception $e) { return false; }
    }

    /** লগইন; সফল হলে [true, null], ব্যর্থ হলে [false, error] */
    function admin_login($username, $password) {
        if (!rate_ok('login:' . client_ip(), 12, 600)) {
            return array(false, 'অনেকবার চেষ্টা হয়েছে। ১০ মিনিট পরে আবার চেষ্টা করুন।');
        }
        $u = qone('SELECT * FROM admins WHERE username = ? LIMIT 1', array(trim((string)$username)));
        if (!$u || !password_verify((string)$password, $u['password_hash'])) {
            log_activity('login_failed', 'Failed login for: ' . substr(trim((string)$username), 0, 60), null);
            return array(false, 'ভুল ইউজারনেম বা পাসওয়ার্ড');
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            q('UPDATE admins SET password_hash = ? WHERE id = ?', array(password_hash((string)$password, PASSWORD_DEFAULT), $u['id']));
        }
        admin_session_start();
        session_regenerate_id(true);
        $_SESSION['btl_admin'] = (int)$u['id'];
        q('UPDATE admins SET last_login = ?, last_ip = ? WHERE id = ?', array(now(), client_ip(), $u['id']));
        log_activity('login', 'অ্যাডমিন লগইন: ' . $u['username'], $u['id']);
        return array(true, null);
    }

    function admin_logout() {
        admin_session_start();
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            @setcookie(session_name(), '', time() - 42000, '/');
        }
        @session_destroy();
    }

    /** বর্তমান লগইন করা অ্যাডমিন (row) বা null */
    function current_admin() {
        admin_session_start();
        if (empty($_SESSION['btl_admin'])) return null;
        static $cached = false;
        if ($cached !== false) return $cached;
        try {
            $cached = qone('SELECT * FROM admins WHERE id = ? LIMIT 1', array((int)$_SESSION['btl_admin']));
        } catch (Exception $e) {
            $cached = null;
        }
        return $cached;
    }

    /** পেজের জন্য: লগইন না থাকলে login.php তে পাঠায় */
    function require_admin_page() {
        $a = current_admin();
        if (!$a) {
            header('Location: login.php');
            exit;
        }
        return $a;
    }

    /** AJAX/API এর জন্য: লগইন না থাকলে 401 JSON */
    function require_admin_api() {
        $a = current_admin();
        if (!$a) json_fail('অননুমোদিত (Unauthorized)', array(), 401);
        return $a;
    }

    function csrf_token() {
        admin_session_start();
        return $_SESSION['btl_csrf'];
    }

    function csrf_field() {
        return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
    }

    /** AJAX ফর্মের CSRF যাচাই (POST অ্যাকশনে বাধ্যতামূলক) */
    function csrf_check() {
        admin_session_start();
        $t = isset($_POST['csrf']) ? $_POST['csrf'] : '';
        if ($t === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) $t = $_SERVER['HTTP_X_CSRF_TOKEN'];
        if ($t === '' && isset($_GET['csrf'])) $t = $_GET['csrf'];
        if (!hash_equals($_SESSION['btl_csrf'], (string)$t)) {
            json_fail('নিরাপত্তা টোকেন অবৈধ (CSRF)', array(), 403);
        }
    }

    /**
     * প্রথম অ্যাডমিন তৈরি — শুধু তখনই কাজ করে যখন ডাটাবেসে কোনো অ্যাডমিন নেই।
     * এভাবেই Admin Login পেজ অটোমেটিক "প্রথম অ্যাডমিন রেজিস্ট্রেশন" পেজ হয়ে যায়।
     */
    function register_first_admin($username, $email, $password, $name = '') {
        if (admin_exists()) return array(false, 'অ্যাডমিন ইতিমধ্যে তৈরি হয়ে গেছে');
        if (!preg_match('/^[a-zA-Z0-9_.]{3,60}$/', (string)$username)) {
            return array(false, 'ইউজারনেম ৩-৬০ অক্ষরের হতে হবে (a-z, 0-9, _ বা .)');
        }
        if (!filter_var((string)$email, FILTER_VALIDATE_EMAIL)) return array(false, 'ইমেইল সঠিক নয়');
        if (strlen((string)$password) < 8) return array(false, 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে');
        q('INSERT INTO admins (username, email, password_hash, name, role) VALUES (?,?,?,?,?)',
          array(trim($username), trim($email), password_hash((string)$password, PASSWORD_DEFAULT),
                trim((string)$name) !== '' ? trim((string)$name) : trim($username), 'superadmin'));
        log_activity('admin_registered', 'প্রথম অ্যাডমিন তৈরি: ' . $username, null);
        return array(true, null);
    }
}
