<?php
/**
 * ============================================================
 * BTL API - /api/ping.php
 * সাইট অটো-রেজিস্ট্রেশন + সাইট ইনফো আপডেট (পাবলিক, CORS)
 * থিম যেকোনো ওয়েবসাইটে ইনস্টল করলে চেকার এখানে ping দেয়
 * এবং সাইটের লিংক/তথ্য অটোমেটিক অ্যাডমিন প্যানেলে জমা হয়ে যায়।
 *
 * POST JSON:
 *   key       (required) checker key
 *   hostname  (required)
 *   url, title, template, version, blog_id, lang, screen, ref, ua
 * ============================================================
 */
require_once __DIR__ . '/../includes/functions.php';

cors_headers();

if (!is_installed()) json_fail('System not installed');

$inp = input_json();
if (!isset($inp['key']) || $inp['key'] === '') $inp = array_merge($inp, $_GET);

$checkerKey = trim((string)(isset($inp['key']) ? $inp['key'] : ''));
$hostname   = norm_hostname(isset($inp['hostname']) ? $inp['hostname'] : '');

if ($checkerKey === '' || !$hostname) json_fail('key ও hostname দরকার');
if (!rate_ok('ping:' . client_ip(), 120, 60)) json_fail('rate limited', array(), 429);

try {
    $theme = qone('SELECT * FROM themes WHERE checker_key = ? LIMIT 1', array($checkerKey));
    if (!$theme) json_fail('invalid checker key');

    $title  = mb_substr(trim((string)(isset($inp['title']) ? $inp['title'] : '')), 0, 190);
    $url    = mb_substr(trim((string)(isset($inp['url']) ? $inp['url'] : '')), 0, 480);
    $blogId = mb_substr(trim((string)(isset($inp['blog_id']) ? $inp['blog_id'] : '')), 0, 58);
    $ver    = mb_substr(trim((string)(isset($inp['ver']) ? $inp['ver'] : '')), 0, 20);
    $lang   = mb_substr(trim((string)(isset($inp['lang']) ? $inp['lang'] : '')), 0, 20);
    $screen = mb_substr(trim((string)(isset($inp['screen']) ? $inp['screen'] : '')), 0, 20);
    $ref    = mb_substr(trim((string)(isset($inp['ref']) ? $inp['ref'] : '')), 0, 380);

    $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
    $t = now();

    if (!$site) {
        if ((int)$theme['auto_register'] !== 1) json_fail('site not registered');
        q('INSERT INTO sites (hostname, site_title, site_url, theme_id, blog_id, template_name, template_version, checker_version, status, first_seen, last_seen, last_ip, user_agent) '
          . 'VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array(
            $hostname, $title, $url, (int)$theme['id'], $blogId, $theme['name'], $theme['version'],
            $ver !== '' ? $ver : '2.0', 'pending', $t, $t, client_ip(), client_ua(),
        ));
        $site = qone('SELECT * FROM sites WHERE hostname = ? LIMIT 1', array($hostname));
        if ($site) log_event((int)$site['id'], $hostname, 'register', 'ping: ' . $theme['name']);
        $registered = true;
    } else {
        $upd = 'UPDATE sites SET last_seen = ?, last_ip = ?, user_agent = ?, template_name = ?, template_version = ?, checker_version = ?';
        $params = array($t, client_ip(), client_ua(), $theme['name'], $theme['version'], $ver !== '' ? $ver : $site['checker_version']);
        if ($title !== '') { $upd .= ', site_title = ?'; $params[] = $title; }
        if ($url !== '')   { $upd .= ', site_url = ?';   $params[] = $url; }
        if ($blogId !== ''){ $upd .= ', blog_id = ?';    $params[] = $blogId; }
        $upd .= ' WHERE id = ?';
        $params[] = (int)$site['id'];
        q($upd, $params);
        $registered = false;
    }

    // সাইট ইনফো JSON সংরক্ষণ (অ্যাডমিন প্যানেলে দেখা যাবে)
    $info = array(
        'hostname' => $hostname, 'url' => $url, 'title' => $title, 'blog_id' => $blogId,
        'template' => $theme['name'], 'version' => $theme['version'], 'checker' => $ver,
        'lang' => $lang, 'screen' => $screen, 'referrer' => $ref,
        'ip' => client_ip(), 'ua' => client_ua(), 'time' => $t,
    );
    if ($site) q('UPDATE sites SET site_info = ? WHERE id = ?', array(json_encode($info, JSON_UNESCAPED_UNICODE), (int)$site['id']));

    json_ok(array(
        'hostname'   => $hostname,
        'registered' => $registered,
        'site_id'    => $site ? (int)$site['id'] : null,
        'status'     => $site ? $site['status'] : 'pending',
    ));
} catch (Exception $ex) {
    json_fail('server error: ' . $ex->getMessage(), array(), 500);
}
