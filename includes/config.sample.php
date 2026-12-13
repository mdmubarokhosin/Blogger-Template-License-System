<?php
/**
 * ============================================================
 * BTL - Blogger Template License System
 * কনফিগ স্যাম্পল — এই ফাইলের নাম করে "config.php" দিন
 * অথবা install.php চালালে অটোমেটিক তৈরি হয়ে যাবে।
 * ============================================================
 */

// ---------- ডাটাবেস ড্রাইভার: 'mysql' (প্রোডাকশন) বা 'sqlite' (বিল্ট-ইন ফাইল ডিবি) ----------
define('BTL_DB_DRIVER', 'mysql');

// ---------- MySQL (Hostinger/cPanel) ----------
define('DB_HOST', 'localhost');            // Hostinger-এ সাধারণত 'localhost'
define('DB_NAME', 'u123456789_btl');       // আপনার ডাটাবেসের নাম
define('DB_USER', 'u123456789_admin');     // ডাটাবেস ইউজার
define('DB_PASS', 'YOUR_DB_PASSWORD');     // ডাটাবেস পাসওয়ার্ড

// ---------- SQLite (ফলব্যাক অপশন) ----------
define('DB_SQLITE_PATH', __DIR__ . '/../data/btl.sqlite');

// ---------- প্যানেল ----------
define('PANEL_NAME', 'BTL License Panel'); // প্যানেলের নাম
define('PANEL_URL', '');                   // যেমন: https://yourpanel.com  (খালি রাখলে অটো ডিটেক্ট)

// ---------- সিকিউরিটি ----------
define('APP_SECRET', 'CHANGE-ME-random-64-char-secret'); // webhook সিগনেচার যাচাইয়ের জন্য
