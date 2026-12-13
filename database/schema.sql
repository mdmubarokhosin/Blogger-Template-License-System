-- =====================================================================
-- BTL - Blogger Template License System v3.0
-- mysql schema (canonical source: includes/schema.php)
-- ইনস্টলার (install.php) অটোমেটিক import করে; ম্যানুয়াল ইমপোর্টেও ব্যবহারযোগ্য।
-- টেবিল: admins, settings, themes, plans, licenses, sites, requests,
--        payments, images, activity_logs, site_events, rate_limits, template_builds
-- =====================================================================

CREATE TABLE IF NOT EXISTS admins (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(60) NOT NULL UNIQUE,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                name VARCHAR(120) DEFAULT '',
                role VARCHAR(20) NOT NULL DEFAULT 'superadmin',
                last_login DATETIME NULL,
                last_ip VARCHAR(45) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
                setting_value LONGTEXT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS themes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(150) NOT NULL UNIQUE,
                version VARCHAR(20) DEFAULT '1.0.0',
                description TEXT NULL,
                author VARCHAR(150) DEFAULT '',
                price DECIMAL(10,2) DEFAULT 0.00,
                currency VARCHAR(8) DEFAULT 'USD',
                default_duration_days INT NOT NULL DEFAULT 365,
                checker_key VARCHAR(80) NOT NULL UNIQUE,
                default_css_url TEXT NULL,
                default_js_url TEXT NULL,
                auto_register TINYINT(1) NOT NULL DEFAULT 1,
                icon VARCHAR(80) DEFAULT 'bi-shield-lock',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                slug VARCHAR(120) NOT NULL UNIQUE,
                price DECIMAL(10,2) DEFAULT 0.00,
                currency VARCHAR(8) DEFAULT 'USD',
                duration_days INT NOT NULL DEFAULT 365,
                license_type VARCHAR(20) NOT NULL DEFAULT 'standard',
                features TEXT NULL,
                theme_style VARCHAR(40) NOT NULL DEFAULT 'blog',
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licenses (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                license_key VARCHAR(40) NOT NULL UNIQUE,
                theme_id INT UNSIGNED NOT NULL,
                plan_id INT UNSIGNED NULL,
                domain VARCHAR(190) NULL,
                owner_name VARCHAR(150) DEFAULT '',
                owner_email VARCHAR(190) DEFAULT '',
                owner_phone VARCHAR(40) DEFAULT '',
                license_type VARCHAR(20) NOT NULL DEFAULT 'standard',
                duration_days INT NOT NULL DEFAULT 365,
                price DECIMAL(10,2) DEFAULT 0.00,
                is_active TINYINT(1) NOT NULL DEFAULT 0,
                activated_at DATETIME NULL,
                expires_at DATETIME NULL,
                css_url TEXT NULL,
                js_url TEXT NULL,
                notes TEXT NULL,
                created_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_lic_domain (domain),
                INDEX idx_lic_theme (theme_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sites (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                hostname VARCHAR(190) NOT NULL UNIQUE,
                site_title VARCHAR(200) DEFAULT '',
                site_url VARCHAR(500) DEFAULT '',
                theme_id INT UNSIGNED NULL,
                license_id INT UNSIGNED NULL,
                blog_id VARCHAR(60) DEFAULT '',
                template_name VARCHAR(150) DEFAULT '',
                template_version VARCHAR(20) DEFAULT '',
                checker_version VARCHAR(20) DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                remote_notice TEXT NULL,
                site_info LONGTEXT NULL,
                first_seen DATETIME NULL,
                last_seen DATETIME NULL,
                last_ip VARCHAR(45) DEFAULT '',
                user_agent VARCHAR(400) DEFAULT '',
                pageviews INT UNSIGNED NOT NULL DEFAULT 0,
                notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_site_status (status),
                INDEX idx_site_theme (theme_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS requests (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                request_type VARCHAR(20) NOT NULL DEFAULT 'support',
                site_id INT UNSIGNED NULL,
                hostname VARCHAR(190) DEFAULT '',
                license_key VARCHAR(40) DEFAULT '',
                name VARCHAR(150) DEFAULT '',
                email VARCHAR(190) DEFAULT '',
                phone VARCHAR(40) DEFAULT '',
                message TEXT NULL,
                site_info LONGTEXT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                admin_note TEXT NULL,
                processed_by INT UNSIGNED NULL,
                processed_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_req_status (status),
                INDEX idx_req_host (hostname)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                request_id INT UNSIGNED NULL,
                site_id INT UNSIGNED NULL,
                license_key VARCHAR(40) DEFAULT '',
                hostname VARCHAR(190) DEFAULT '',
                theme_id INT UNSIGNED NULL,
                plan_id INT UNSIGNED NULL,
                amount DECIMAL(10,2) DEFAULT 0.00,
                currency VARCHAR(8) DEFAULT 'USD',
                gateway VARCHAR(40) DEFAULT 'ownpay',
                txn_id VARCHAR(120) DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                payload LONGTEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                paid_at DATETIME NULL,
                INDEX idx_pay_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS images (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                filename VARCHAR(200) DEFAULT '',
                github_path VARCHAR(400) DEFAULT '',
                github_sha VARCHAR(80) DEFAULT '',
                cdn_url VARCHAR(500) DEFAULT '',
                size INT UNSIGNED DEFAULT 0,
                mime VARCHAR(100) DEFAULT '',
                uploaded_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                admin_id INT UNSIGNED NULL,
                action VARCHAR(80) DEFAULT '',
                details TEXT NULL,
                ip_address VARCHAR(45) DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_log_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_events (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                site_id INT UNSIGNED NULL,
                hostname VARCHAR(190) DEFAULT '',
                event_type VARCHAR(40) DEFAULT '',
                event_data VARCHAR(400) DEFAULT '',
                ip_address VARCHAR(45) DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ev_site_time (site_id, created_at),
                INDEX idx_ev_type_time (event_type, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                bucket VARCHAR(80) NOT NULL UNIQUE,
                hits INT UNSIGNED NOT NULL DEFAULT 1,
                window_start DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS template_builds (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                theme_id INT UNSIGNED NULL,
                plan_id INT UNSIGNED NULL,
                style VARCHAR(40) DEFAULT '',
                title VARCHAR(190) DEFAULT '',
                author VARCHAR(150) DEFAULT '',
                file_name VARCHAR(190) DEFAULT '',
                file_size INT UNSIGNED DEFAULT 0,
                build_kind VARCHAR(20) NOT NULL DEFAULT 'base',
                created_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_tb_time (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

