<?php
/**
 * ============================================================
 * BTL API - /api/payment/webhook.php
 * ownpay পেমেন্ট গেটওয়ে Webhook (ভবিষ্যতের জন্য প্রস্তুত)
 *
 * গেটওয়ে পেমেন্ট সম্পন্ন হলে এখানে POST করবে:
 *   Content-Type: application/json বা form-data
 *   {
 *     "request_id": 12,
 *     "status": "paid",          // paid | failed
 *     "txn_id": "OWN123456",
 *     "sig": "<HMAC-SHA256>"
 *   }
 *
 * sig হিসাব: params (request_id, status, txn_id, app='btl') কে
 * ksort করে http_build_query দিয়ে APP_SECRET দিয়ে HMAC-SHA256।
 * (helper: ownpay_sign() — includes/functions.php)
 *
 * "paid" হলে সংশ্লিষ্ট লাইসেন্স অটোমেটিক অ্যাক্টিভেট হয়।
 * চালু করতে: Admin → Settings → ownpay → Enabled ✓
 * ============================================================
 */
require_once __DIR__ . '/../../includes/functions.php';

cors_headers();
header('Cache-Control: no-store');

if (!is_installed()) json_fail('System not installed');
if (!flag('ownpay_enabled')) json_fail('ownpay gateway disabled', array(), 403);

$inp = array_merge($_GET, input_json());
if (!ownpay_verify($inp)) json_fail('অবৈধ সিগনেচার (signature)', array(), 403);

$reqId   = (int)(isset($inp['request_id']) ? $inp['request_id'] : 0);
$pstatus = strtolower(trim((string)(isset($inp['status']) ? $inp['status'] : '')));
$txnId   = mb_substr(trim((string)(isset($inp['txn_id']) ? $inp['txn_id'] : '')), 0, 118);

if (!$reqId) json_fail('request_id দরকার');
if (!in_array($pstatus, array('paid', 'failed'), true)) json_fail('status অবশ্যই paid বা failed');

try {
    $pay = qone('SELECT * FROM payments WHERE request_id = ? ORDER BY id DESC LIMIT 1', array($reqId));
    if (!$pay) json_fail('পেমেন্ট রেকর্ড পাওয়া যায়নি');
    if ($pay['status'] === 'paid') json_ok(array('status' => 'already_paid'));

    $t = now();
    if ($pstatus === 'failed') {
        q('UPDATE payments SET status = ?, txn_id = ?, payload = ? WHERE id = ?',
          array('failed', $txnId, json_encode($inp, JSON_UNESCAPED_UNICODE), (int)$pay['id']));
        q('UPDATE requests SET status = ?, admin_note = ?, processed_at = ? WHERE id = ?',
          array('rejected', 'Payment failed: ' . $txnId, $t, $reqId));
        log_activity('payment_failed', 'ownpay txn ' . $txnId . ' request #' . $reqId);
        json_ok(array('status' => 'failed'));
    }

    /* ---------- paid: লাইসেন্স অটো-অ্যাক্টিভেট ---------- */
    q('UPDATE payments SET status = ?, txn_id = ?, paid_at = ?, payload = ? WHERE id = ?',
      array('paid', $txnId, $t, json_encode($inp, JSON_UNESCAPED_UNICODE), (int)$pay['id']));

    $hostname = (string)$pay['hostname'];
    $themeId  = (int)$pay['theme_id'];

    // বিদ্যমান লাইসেন্স কী থাকলে সেটি, না হলে নতুন লাইসেন্স তৈরি হয়
    $lic = null;
    if ($pay['license_key']) {
        $lic = qone('SELECT * FROM licenses WHERE license_key = ?', array($pay['license_key']));
    }
    if (!$lic && $themeId) {
        $licKey = gen_license_key();
        while (qv('SELECT COUNT(*) FROM licenses WHERE license_key = ?', array($licKey))) $licKey = gen_license_key();
        $theme = qone('SELECT * FROM themes WHERE id = ?', array($themeId));
        $days = $theme ? max(1, (int)$theme['default_duration_days']) : 365;
        $licType = $days >= 3650 ? 'lifetime' : 'standard';
        q('INSERT INTO licenses (license_key, theme_id, domain, owner_name, owner_email, owner_phone, license_type, duration_days, price, is_active, activated_at, expires_at) '
          . 'VALUES (?,?,?,?,?,?,?,?,?,1,?,?)', array(
            $licKey, $themeId, $hostname, (string)$pay['hostname'], '', '',
            $licType, $days, (float)$pay['amount'], $t,
            $licType === 'lifetime' ? null : date('Y-m-d H:i:s', time() + $days * 86400),
        ));
        $lic = qone('SELECT * FROM licenses WHERE license_key = ?', array($licKey));
    }
    if ($lic) {
        q('UPDATE licenses SET is_active = 1, domain = COALESCE(NULLIF(?, \'\'), domain), activated_at = COALESCE(activated_at, ?), expires_at = ? WHERE id = ?',
          array($hostname, $t,
                $lic['license_type'] === 'lifetime' ? null : date('Y-m-d H:i:s', time() + max(1, (int)$lic['duration_days']) * 86400),
                (int)$lic['id']));
        $lic = qone('SELECT * FROM licenses WHERE id = ?', array((int)$lic['id']));
        sync_license_firebase($lic);
    }

    // সাইট সক্রিয়
    $site = qone('SELECT * FROM sites WHERE hostname = ?', array($hostname));
    if ($site) {
        q('UPDATE sites SET status = ?, license_id = ?, theme_id = COALESCE(?, theme_id) WHERE id = ?',
          array('active', $lic ? (int)$lic['id'] : null, $themeId ?: null, (int)$site['id']));
        log_event((int)$site['id'], $hostname, 'payment_paid', 'ownpay txn ' . $txnId);
    }

    q('UPDATE requests SET status = ?, admin_note = ?, processed_at = ? WHERE id = ?',
      array('accepted', 'ownpay পেমেন্ট সফল: ' . $txnId, $t, $reqId));
    log_activity('payment_paid', 'ownpay txn ' . $txnId . ' → license auto-activated (' . $hostname . ')');

    json_ok(array('status' => 'paid', 'license_key' => $lic ? $lic['license_key'] : null));
} catch (Exception $ex) {
    json_fail('server error: ' . $ex->getMessage(), array(), 500);
}
