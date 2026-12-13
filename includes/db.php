<?php
/**
 * ============================================================
 * BTL - Database Connection (PDO) + সেলফ-হিলিং স্কিমা
 * প্রধান ডাটাবেস: MySQL (Hostinger/cPanel)
 * ফলব্যাক: SQLite (বিল্ট-ইন ফাইল ডিবি)
 *
 * সেলফ-হিলিং: কোনো টেবিল না থাকলে (SQLSTATE 42S02) কুয়েরি
 * অটোমেটিক ensure_schema() চালিয়ে টেবিল বানিয়ে একবার রিট্রাই
 * করে — "Table 'xxx.admins' doesn't exist" জাতীয় এরর আর দেখা
 * যায় না (install অসম্পূর্ণ হলেও সিস্টেম নিজেই ঠিক হয়ে যায়)।
 * ============================================================
 */
if (!defined('BTL_DB_LOADED')) {
    define('BTL_DB_LOADED', true);

    // config.php অটো-লোড (সরাসরি API/admin ফাইল থেকে include করলেও কাজ করে)
    if (!defined('BTL_DB_DRIVER')) {
        $__cfg = __DIR__ . '/config.php';
        if (is_file($__cfg)) {
            require_once $__cfg;
        }
    }

    function db() {
        static $pdo = null;
        if ($pdo === null) {
            if (!defined('BTL_DB_DRIVER')) {
                throw new RuntimeException('কনফিগ পাওয়া যায়নি — আগে install.php চালান।');
            }
            if (BTL_DB_DRIVER === 'sqlite') {
                $path = defined('DB_SQLITE_PATH') ? DB_SQLITE_PATH : (__DIR__ . '/../data/btl.sqlite');
                $__dir = dirname($path);
                if (!is_dir($__dir)) { @mkdir($__dir, 0755, true); }
                $pdo = new PDO('sqlite:' . $path, null, null, array(
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ));
                $pdo->exec('PRAGMA foreign_keys = ON');
                $pdo->exec('PRAGMA busy_timeout = 5000');
                $pdo->exec('PRAGMA journal_mode = WAL');
            } else {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                $opts = array(
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                );
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
            }
        }
        return $pdo;
    }

    /** ড্রাইভার নির্ধারণ (কনফিগ না থাকলে sqlite) */
    function db_driver() {
        return defined('BTL_DB_DRIVER') ? BTL_DB_DRIVER : 'sqlite';
    }

    /**
     * সেলফ-হিলিং: সব টেবিল CREATE IF NOT EXISTS চালায় (আইডেম্পোটেন্ট)।
     * এক রিকোয়েস্টে সর্বোচ্চ একবার চলে; ব্যর্থ হলে false।
     */
    function ensure_schema() {
        static $done = false;
        if ($done) return true;
        require_once __DIR__ . '/schema.php';
        $ok = true;
        foreach (schema_statements(db_driver()) as $sql) {
            try { db()->exec($sql); }
            catch (Exception $e) { $ok = false; }
        }
        if ($ok) $done = true;
        return $ok;
    }

    /** স্কিমার সব টেবিল আসলেই আছে কিনা যাচাই */
    function schema_verified() {
        try {
            $names = db_driver() === 'mysql' ? array() : array();
            require_once __DIR__ . '/schema.php';
            $want = schema_table_names();
            if (db_driver() === 'mysql') {
                $rows = qall('SHOW TABLES');
                $have = array();
                foreach ($rows as $r) $have[] = strtolower(reset($r));
            } else {
                $rows = qall("SELECT name FROM sqlite_master WHERE type='table'");
                $have = array();
                foreach ($rows as $r) $have[] = strtolower($r['name']);
            }
            foreach ($want as $t) { if (!in_array($t, $have, true)) return false; }
            return true;
        } catch (Exception $e) { return false; }
    }

    /** টেবিল-না-থাকা এরর কিনা (MySQL 42S02 / SQLite no such table) */
    function is_missing_table_error($msg) {
        $msg = (string)$msg;
        return (stripos($msg, '42S02') !== false)
            || (stripos($msg, "doesn't exist") !== false)
            || (stripos($msg, 'no such table') !== false);
    }

    /** কুয়েরি রান করে PDOStatement ফেরত দেয়; টেবিল না থাকলে সেলফ-হিল + রিট্রাই */
    function q($sql, $params = array()) {
        try {
            $st = db()->prepare($sql);
            $st->execute($params);
            return $st;
        } catch (Exception $e) {
            if (is_missing_table_error($e->getMessage())) {
                ensure_schema();
                $st = db()->prepare($sql);
                $st->execute($params);
                return $st;
            }
            throw $e;
        }
    }

    /** সব রো ফেরত দেয় (array of assoc) */
    function qall($sql, $params = array()) {
        return q($sql, $params)->fetchAll();
    }

    /** প্রথম রো ফেরত দেয় (assoc) বা null */
    function qone($sql, $params = array()) {
        $r = q($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    /** একটি মান (প্রথম কলাম) ফেরত দেয় */
    function qv($sql, $params = array()) {
        $v = q($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    function last_id() {
        return (int)db()->lastInsertId();
    }

    /** ডাটাবেস কি ঠিকভাবে সংযুক্ত ও ব্যবহারযোগ্য? */
    function db_ok() {
        try { db(); q('SELECT 1'); return true; } catch (Exception $e) { return false; }
    }
}
