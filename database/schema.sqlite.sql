-- =====================================================================
-- BTL - Blogger Template License System v3.0
-- sqlite schema (canonical source: includes/schema.php)
-- ইনস্টলার (install.php) অটোমেটিক import করে; ম্যানুয়াল ইমপোর্টেও ব্যবহারযোগ্য।
-- টেবিল: admins, settings, themes, plans, licenses, sites, requests,
--        payments, images, activity_logs, site_events, rate_limits, template_builds
-- =====================================================================

CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                name TEXT DEFAULT '',
                role TEXT NOT NULL DEFAULT 'superadmin',
                last_login TEXT NULL,
                last_ip TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS settings (
                setting_key TEXT NOT NULL PRIMARY KEY,
                setting_value TEXT NULL,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS themes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                version TEXT DEFAULT '1.0.0',
                description TEXT NULL,
                author TEXT DEFAULT '',
                price REAL DEFAULT 0,
                currency TEXT DEFAULT 'USD',
                default_duration_days INTEGER NOT NULL DEFAULT 365,
                checker_key TEXT NOT NULL UNIQUE,
                default_css_url TEXT NULL,
                default_js_url TEXT NULL,
                auto_register INTEGER NOT NULL DEFAULT 1,
                icon TEXT DEFAULT 'bi-shield-lock',
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS plans (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                price REAL DEFAULT 0,
                currency TEXT DEFAULT 'USD',
                duration_days INTEGER NOT NULL DEFAULT 365,
                license_type TEXT NOT NULL DEFAULT 'standard',
                features TEXT NULL,
                theme_style TEXT NOT NULL DEFAULT 'blog',
                sort_order INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS licenses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                license_key TEXT NOT NULL UNIQUE,
                theme_id INTEGER NOT NULL,
                plan_id INTEGER NULL,
                domain TEXT NULL,
                owner_name TEXT DEFAULT '',
                owner_email TEXT DEFAULT '',
                owner_phone TEXT DEFAULT '',
                license_type TEXT NOT NULL DEFAULT 'standard',
                duration_days INTEGER NOT NULL DEFAULT 365,
                price REAL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 0,
                activated_at TEXT NULL,
                expires_at TEXT NULL,
                css_url TEXT NULL,
                js_url TEXT NULL,
                notes TEXT NULL,
                created_by INTEGER NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS sites (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                hostname TEXT NOT NULL UNIQUE,
                site_title TEXT DEFAULT '',
                site_url TEXT DEFAULT '',
                theme_id INTEGER NULL,
                license_id INTEGER NULL,
                blog_id TEXT DEFAULT '',
                template_name TEXT DEFAULT '',
                template_version TEXT DEFAULT '',
                checker_version TEXT DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                remote_notice TEXT NULL,
                site_info TEXT NULL,
                first_seen TEXT NULL,
                last_seen TEXT NULL,
                last_ip TEXT DEFAULT '',
                user_agent TEXT DEFAULT '',
                pageviews INTEGER NOT NULL DEFAULT 0,
                notes TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                request_type TEXT NOT NULL DEFAULT 'support',
                site_id INTEGER NULL,
                hostname TEXT DEFAULT '',
                license_key TEXT DEFAULT '',
                name TEXT DEFAULT '',
                email TEXT DEFAULT '',
                phone TEXT DEFAULT '',
                message TEXT NULL,
                site_info TEXT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                admin_note TEXT NULL,
                processed_by INTEGER NULL,
                processed_at TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                request_id INTEGER NULL,
                site_id INTEGER NULL,
                license_key TEXT DEFAULT '',
                hostname TEXT DEFAULT '',
                theme_id INTEGER NULL,
                plan_id INTEGER NULL,
                amount REAL DEFAULT 0,
                currency TEXT DEFAULT 'USD',
                gateway TEXT DEFAULT 'ownpay',
                txn_id TEXT DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                payload TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                paid_at TEXT NULL
            );

CREATE TABLE IF NOT EXISTS images (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                filename TEXT DEFAULT '',
                github_path TEXT DEFAULT '',
                github_sha TEXT DEFAULT '',
                cdn_url TEXT DEFAULT '',
                size INTEGER DEFAULT 0,
                mime TEXT DEFAULT '',
                uploaded_by INTEGER NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS activity_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_id INTEGER NULL,
                action TEXT DEFAULT '',
                details TEXT NULL,
                ip_address TEXT DEFAULT '',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS site_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                site_id INTEGER NULL,
                hostname TEXT DEFAULT '',
                event_type TEXT DEFAULT '',
                event_data TEXT DEFAULT '',
                ip_address TEXT DEFAULT '',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

CREATE TABLE IF NOT EXISTS rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                bucket TEXT NOT NULL UNIQUE,
                hits INTEGER NOT NULL DEFAULT 1,
                window_start TEXT NOT NULL
            );

CREATE TABLE IF NOT EXISTS template_builds (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                theme_id INTEGER NULL,
                plan_id INTEGER NULL,
                style TEXT DEFAULT '',
                title TEXT DEFAULT '',
                author TEXT DEFAULT '',
                file_name TEXT DEFAULT '',
                file_size INTEGER DEFAULT 0,
                build_kind TEXT NOT NULL DEFAULT 'base',
                created_by INTEGER NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

