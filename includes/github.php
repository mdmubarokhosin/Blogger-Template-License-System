<?php
/**
 * ============================================================
 * BTL - GitHub Repo API Image Hosting
 * ছবি GitHub repo-তে আপলোড হয় (Contents API) এবং
 * jsDelivr CDN URL ফেরত দেয়।
 * সেটিংস: github_token, github_repo (user/repo), github_branch, github_folder
 * ============================================================
 */
if (!defined('BTL_GH')) {
    define('BTL_GH', true);

    class GH {
        public static function cfg() {
            return array(
                'token'  => (string)(function_exists('setting') ? setting('github_token', '') : ''),
                'repo'   => trim((string)(function_exists('setting') ? setting('github_repo', '') : '')),
                'branch' => trim((string)(function_exists('setting') ? setting('github_branch', 'main') : 'main')) ?: 'main',
                'folder' => trim((string)(function_exists('setting') ? setting('github_folder', 'images') : 'images'), "/ \t\n\r") ?: 'images',
            );
        }

        public static function configured() {
            $c = self::cfg();
            return $c['token'] !== '' && $c['repo'] !== '';
        }

        /** GitHub API কল: [ok, error, json] */
        public static function api($method, $url, $body = null) {
            $c = self::cfg();
            $ch = curl_init('https://api.github.com' . $url);
            $headers = array(
                'Accept: application/vnd.github+json',
                'Authorization: Bearer ' . $c['token'],
                'User-Agent: BTL-Panel',
                'X-GitHub-Api-Version: 2022-11-28',
                'Content-Type: application/json',
            );
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST  => $method,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => 30,
            );
            if ($body !== null) $opts[CURLOPT_POSTFIELDS] = json_encode($body);
            curl_setopt_array($ch, $opts);
            $res  = curl_exec($ch);
            $err  = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res === false) return array(false, 'cURL error: ' . $err, null);
            $j = json_decode($res, true);
            $ok = $code < 300;
            $error = $ok ? null : ('HTTP ' . $code . (is_array($j) && isset($j['message']) ? ': ' . $j['message'] : ''));
            return array($ok, $error, $j);
        }

        /**
         * ছবি আপলোড → jsDelivr CDN URL
         * @return [ok, cdnUrl|error, meta|null]
         */
        public static function upload($filename, $bytes) {
            if (!self::configured()) {
                return array(false, 'GitHub কনফিগার করা হয়নি — Settings → GitHub ইমেজ হোস্টিং', null);
            }
            $c = self::cfg();
            $ext = strtolower(pathinfo((string)$filename, PATHINFO_EXTENSION));
            $allow = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'avif');
            if (!in_array($ext, $allow, true)) {
                return array(false, 'অনুমোদিত ফরম্যাট নয় (অনুমোদিত: ' . implode(', ', $allow) . ')', null);
            }
            if ($bytes === '' || $bytes === false || $bytes === null) return array(false, 'ফাইল খালি', null);
            if (strlen($bytes) > 20 * 1024 * 1024) return array(false, 'ফাইল খুব বড় (সর্বোচ্চ 20MB)', null);

            $safe = preg_replace('/[^A-Za-z0-9._\-]/', '_', basename((string)$filename));
            if ($safe === '' || $safe === '.' || $safe === '..') $safe = 'image.' . $ext;
            $name = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '-' . $safe;
            $path = $c['folder'] . '/' . $name;

            $r = self::api('PUT', '/repos/' . $c['repo'] . '/contents/' . $path, array(
                'message' => 'BTL image upload: ' . $name,
                'content' => base64_encode($bytes),
                'branch'  => $c['branch'],
            ));
            if (!$r[0]) return array($r[0], $r[1], null);

            $sha = (is_array($r[2]) && isset($r[2]['content']['sha'])) ? $r[2]['content']['sha'] : '';
            $cdn = 'https://cdn.jsdelivr.net/gh/' . $c['repo'] . '@' . $c['branch'] . '/' . $path;
            return array(true, $cdn, array('path' => $path, 'sha' => $sha, 'size' => strlen($bytes)));
        }

        /** GitHub থেকে ফাইল ডিলিট */
        public static function delete($path, $sha) {
            if (!self::configured()) return array(false, 'GitHub কনফিগার করা হয়নি');
            $c = self::cfg();
            $r = self::api('DELETE', '/repos/' . $c['repo'] . '/contents/' . $path, array(
                'message' => 'BTL image delete: ' . $path,
                'sha'     => (string)$sha,
                'branch'  => $c['branch'],
            ));
            return array($r[0], $r[1]);
        }

        /** সংযোগ টেস্ট */
        public static function test() {
            if (!self::configured()) return array(false, 'Token বা Repo সেট করা হয়নি');
            $r = self::api('GET', '/repos/' . self::cfg()['repo']);
            if ($r[0]) return array(true, 'সংযোগ সফল ✓ (' . self::cfg()['repo'] . ')');
            return array(false, $r[1]);
        }

        /**
         * Repo-র নির্দিষ্ট ফোল্ডারের সব ফাইল (Contents API)।
         * @param string $path '' মানে repo root
         * @return [ok, error|null, items|null] items: name,path,type,size,sha,download_url
         */
        public static function contents($path = '') {
            if (!self::configured()) return array(false, 'GitHub কনফিগার করা হয়নি — Settings → GitHub', null);
            $c = self::cfg();
            $path = trim((string)$path, '/');
            $url = '/repos/' . $c['repo'] . '/contents' . ($path !== '' ? '/' . $path : '') . '?ref=' . rawurlencode($c['branch']);
            $r = self::api('GET', $url);
            if (!$r[0]) return array(false, $r[1], null);
            $items = is_array($r[2]) ? $r[2] : array();
            if (isset($items['path'])) $items = array($items); // একক ফাইল রেসপনস
            $out = array();
            foreach ($items as $it) {
                if (!isset($it['name'])) continue;
                $out[] = array(
                    'name' => $it['name'],
                    'path' => isset($it['path']) ? $it['path'] : '',
                    'type' => isset($it['type']) ? $it['type'] : 'file',
                    'size' => isset($it['size']) ? (int)$it['size'] : 0,
                    'sha' => isset($it['sha']) ? $it['sha'] : '',
                    'url' => isset($it['html_url']) ? $it['html_url'] : '',
                    'download' => isset($it['download_url']) ? $it['download_url'] : '',
                );
            }
            /* ফোল্ডার আগে, তারপর নাম অনুযায়ী */
            usort($out, function ($a, $b) {
                if ($a['type'] !== $b['type']) return $a['type'] === 'dir' ? -1 : 1;
                return strcasecmp($a['name'], $b['name']);
            });
            return array(true, null, $out);
        }

        /** ফাইলের কনটেন্ট পড়া (Base64 decode, সর্বোচ্চ 1MB) */
        public static function file_content($path) {
            if (!self::configured()) return array(false, 'GitHub কনফিগার করা হয়নি', null);
            $c = self::cfg();
            $path = trim((string)$path, '/');
            $r = self::api('GET', '/repos/' . $c['repo'] . '/contents/' . $path . '?ref=' . rawurlencode($c['branch']));
            if (!$r[0]) return array(false, $r[1], null);
            $j = $r[2];
            if (!isset($j['content'])) return array(false, 'কনটেন্ট পাওয়া যায়নি', null);
            $content = base64_decode(preg_replace('/\s+/', '', $j['content']));
            return array(true, null, $content);
        }

        /** জেনেরিক ফাইল আপলোড (যেকোনো টেক্সট/বাইনারি, যেকোনো পাথ) */
        public static function put_file($path, $bytes, $message = '') {
            if (!self::configured()) return array(false, 'GitHub কনফিগার করা হয়নি', null);
            $c = self::cfg();
            $path = trim((string)$path, '/');
            if ($path === '') return array(false, 'পাথ খালি', null);
            /* ফাইল আগে থাকলে sha দরকার (আপডেট) */
            $exist = self::api('GET', '/repos/' . $c['repo'] . '/contents/' . $path . '?ref=' . rawurlencode($c['branch']));
            $body = array(
                'message' => $message !== '' ? $message : 'BTL panel upload: ' . $path,
                'content' => base64_encode((string)$bytes),
                'branch'  => $c['branch'],
            );
            if ($exist[0] && isset($exist[2]['sha'])) $body['sha'] = $exist[2]['sha'];
            $r = self::api('PUT', '/repos/' . $c['repo'] . '/contents/' . $path, $body);
            if (!$r[0]) return array(false, $r[1], null);
            $sha = (is_array($r[2]) && isset($r[2]['content']['sha'])) ? $r[2]['content']['sha'] : '';
            return array(true, null, array('sha' => $sha));
        }
    }
}
