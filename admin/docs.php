<?php
/**
 * BTL - Admin: API ডকুমেন্টেশন (পূর্ণ রেফারেন্স)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_admin_page();

$panelUrl = panel_base();
admin_header('ডকুমেন্টেশন', 'docs');
?>
<div class="row g-3">
<div class="col-lg-10 col-xl-9">

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-info-circle me-2"></i>সিস্টেম কিভাবে কাজ করে</div>
  <div class="card-body fs-13" style="line-height:1.9">
    <p><b>BTL</b> = Blogger Template License System। আপনার ব্লগার টেমপ্লেট চুরি/বিনা অনুমতি ব্যবহার থেকে রক্ষা করে।</p>
    <p class="mb-2"><b>পূর্ণ ফ্লো:</b></p>
    <ol class="mb-2">
      <li>Admin → <b>থিম ম্যানেজার</b> থেকে একটি থিম তৈরি করুন → <b>এমবেড কোড</b> কপি করুন।</li>
      <li>এমবেড কোড ব্লগার টেমপ্লেটের <code>&lt;/body&gt;</code> এর আগে বসান।</li>
      <li>কেউ টেমপ্লেট যে সাইটে ইনস্টল করবে, চেকার সাথে সাথে <span class="mono">verify.php</span> কল করে → সাইট <b>অটোমেটিক প্যানেলে জমা হয়ে যায়</b> (ওয়েবসাইট পেজ)।</li>
      <li>লাইসেন্স সক্রিয় না থাকলে ভিজিটর সাইট দেখবে না — দেখবে <b>অ্যাক্টিভেশন পেজ</b> (লাইসেন্স কী এন্ট্রি + সাপোর্ট ফর্ম + ownpay Buy)।</li>
      <li>আপনি <b>রিকোয়েস্ট</b> পেজ থেকে Accept করলে (অটো লাইসেন্স তৈরি অপশনসহ) সাইট সাথে সাথে খুলে যায়।</li>
      <li>অ্যাক্টিভ সাইটে আপনি <b>রিমোট CSS/JS ইনজেক্ট</b>, <b>নোটিশ</b> পাঠাতে, <b>ব্লক</b> করতে পারেন — সব রিয়েল-টাইম।</li>
    </ol>
    <p class="mb-0"><b>ডাটাবেস:</b> MySQL প্রধান (Hostinger)। Firebase RTDB অপশনাল — চালু করলে ক্লায়েন্ট চেকার দ্রুত পড়তে পারে এবং MySQL ডাউন হলেও ভেরিফাই চলে (জরুরি ফলব্যাক)।</p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-braces-asterisk me-2"></i>টেমপ্লেট বিল্ডার + মাস্টার প্রম্পট (v3.0 নতুন)</div>
  <div class="card-body fs-13" style="line-height:1.9">
    <p><b>টেমপ্লেট বিল্ডার</b> — স্টাইল (blog/magazine/portfolio/shop/landing/documentation) × প্ল্যান সিলেক্ট করে এক ক্লিকে সম্পূর্ণ ভ্যালিড Blogger বেস টেমপ্লেট XML ডাউনলোড করুন। প্যানেলের থিম সিলেক্ট করলে সঠিক <span class="mono">checkerKey</span> সহ লাইসেন্স চেকার অটো-এমবেড হয় — ফলে বিল্ড করা টেমপ্লেট বসানো মাত্রই সাইট প্যানেলে রেজিস্টার হওয়া শুরু করে।</p>
    <p><b>মাস্টার প্রম্পট জেনারেটর</b> — থিম + প্ল্যান + আপনার কাস্টম চাওয়া দিলে একটি সম্পূর্ণ প্রফেশনাল "মাস্টার প্রম্পট" বানিয়ে দেয়। এটি কপি করে ChatGPT/Claude/Gemini কে দিলে সে বেস টেমপ্লেট থেকে প্রোডাকশন-গ্রেড কাস্টম থিম বানিয়ে দিবে (responsive, dark mode, SEO, লাইসেন্স চেকার — সব নির্দেশনা প্রম্পটেই বেক করা থাকে)।</p>
    <p><b>প্ল্যান ম্যানেজার</b> — Free/Basic/Pro/Lifetime জাতীয় প্ল্যান তৈরি করুন (দাম, মেয়াদ, ফিচার তালিকা)। প্ল্যান ব্যবহৃত হয়: লাইসেন্স ইস্যুতে (দাম/মেয়াদ/টাইপ অটো-ইনহেরিট), টেমপ্লেট বিল্ডারে, মাস্টার প্রম্পটে ও ভবিষ্যতের ownpay পেমেন্টে।</p>
    <p class="mb-0"><b>Repo ফাইল ম্যানেজার</b> — GitHub কানেক্টেড থাকলে Settings → GitHub এ Token + Repo দিন। তারপর এই পেজে পুরো repo ব্রাউজ করতে পারবেন — ফোল্ডার নেভিগেশন, ইমেজ/কোড প্রিভিউ, ফাইল আপলোড, ডিলিট, jsDelivr CDN লিংক কপি — সব একসাথে।</p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-plug me-2"></i>API Endpoints — <span class="mono fs-13"><?php echo e($panelUrl); ?>/api/</span></div>
  <div class="card-body table-wrap">
    <table class="table table-sm align-middle">
      <thead><tr><th>Endpoint</th><th>মেথড</th><th>প্যারামিটার</th><th>কাজ</th></tr></thead>
      <tbody>
        <tr><td class="mono">verify.php</td><td><span class="badge bg-success">GET/POST</span></td><td class="fs-13">key, hostname, theme, title, blog_id, callback(JSONP)</td><td class="fs-13">লাইসেন্স যাচাই + সাইট অটো-রেজিস্টার + ইনজেকশন/নোটিশ/প্ল্যান রেসপনস</td></tr>
        <tr><td class="mono">ping.php</td><td><span class="badge bg-info">POST</span></td><td class="fs-13">key, hostname, url, title, blog_id, lang, screen…</td><td class="fs-13">সাইট অটো-রেজিস্ট্রেশন/হৃদস্পন্দন</td></tr>
        <tr><td class="mono">activate.php</td><td><span class="badge bg-info">POST</span></td><td class="fs-13">key, license_key, hostname</td><td class="fs-13">সেল্ফ-সার্ভিস অ্যাক্টিভেশন (কী দিয়ে)</td></tr>
        <tr><td class="mono">request.php</td><td><span class="badge bg-info">POST</span></td><td class="fs-13">type(support/activation/payment), key, hostname, name, email, phone, message</td><td class="fs-13">সাপোর্ট/পেমেন্ট রিকোয়েস্ট জমা</td></tr>
        <tr><td class="mono">status.php</td><td><span class="badge bg-success">GET</span></td><td class="fs-13">—</td><td class="fs-13">সিস্টেম হেলথ JSON</td></tr>
        <tr><td class="mono">payment/webhook.php</td><td><span class="badge bg-warning text-dark">POST</span></td><td class="fs-13">request_id, status(paid/failed), txn_id, sig</td><td class="fs-13">ownpay গেটওয়ে কলব্যাক → অটো-অ্যাক্টিভেট</td></tr>
      </tbody>
    </table>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-code-slash me-2"></i>উদাহরণ</div>
  <div class="card-body">
    <p class="fs-13 fw-sb mb-1">১. ভেরিফাই (JSONP — ব্লগার টেমপ্লেট থেকে):</p>
    <pre class="btl-code">GET <?php echo e($panelUrl); ?>/api/verify.php?key=ck_xxxx&hostname=mysite.blogspot.com&callback=myCb

→ myCb({
  "ok": true, "status": "active",
  "license": { "key": "BTL-AB2C-DE3F-GH4J", "type": "standard", "days_left": 312 },
  "injection": { "css_url": "https://cdn.jsdelivr.net/gh/…/style.css", "js_url": "…" },
  "notice": null, "payment": { "enabled": false, "plans": [] }
});</pre>
    <p class="fs-13 fw-sb mb-1 mt-3">২. লাইসেন্স কী দিয়ে অ্যাক্টিভেট:</p>
    <pre class="btl-code">POST <?php echo e($panelUrl); ?>/api/activate.php
{"key":"ck_xxxx","license_key":"BTL-AB2C-DE3F-GH4J","hostname":"mysite.blogspot.com"}

→ {"ok":true,"status":"active","license":{"key":"BTL-AB2C-DE3F-GH4J","type":"standard",…}}</pre>
    <p class="fs-13 fw-sb mb-1 mt-3">৩. সাপোর্ট রিকোয়েস্ট:</p>
    <pre class="btl-code">POST <?php echo e($panelUrl); ?>/api/request.php
{"type":"support","key":"ck_xxxx","hostname":"mysite.blogspot.com",
 "name":"Karim","email":"karim@mail.com","message":"সাইট সক্রিয় করুন"}

→ {"ok":true,"request_id":7,"message":"আপনার রিকোয়েস্ট সফলভাবে পাঠানো হয়েছে…"}</pre>
    <p class="fs-13 fw-sb mb-1 mt-3">৪. ownpay Webhook (গেটওয়ে চালু হলে):</p>
    <pre class="btl-code">POST <?php echo e($panelUrl); ?>/api/payment/webhook.php
{"request_id":7,"status":"paid","txn_id":"OWN123456",
 "sig":"&lt;HMAC-SHA256(http_build_query({request_id,status,txn_id,app:'btl'}), APP_SECRET)&gt;"}

→ {"ok":true,"status":"paid","license_key":"BTL-…"}   // লাইসেন্স অটো-তৈরি/অটো-অ্যাক্টিভ</pre>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-braces me-2"></i>Firebase RTDB সেটআপ (অপশনাল)</div>
  <div class="card-body fs-13" style="line-height:1.9">
    <p>১. Firebase Console → Realtime Database → ডাটাবেস তৈরি করুন (URL টি Settings-এ দিন)।</p>
    <p>২. Rules ট্যাবে বসান — শুধু পড়া যাবে, লেখা যাবে না (লেখা হয় সিক্রেট টোকেন দিয়ে সার্ভার থেকে):</p>
    <pre class="btl-code">{
  "rules": {
    "btl": { ".read": true, ".write": false }
  }
}</pre>
    <p class="mb-0">৩. Settings → Firebase → Database Secret দিন (Project Settings → Service accounts → Database secrets) → Save → টেস্ট বাটনে দেখুন।</p>
    <p class="mb-0 mt-2 mini-note">চেকারের ফাস্ট-পাথ চালু করতে এমবেড কনফিগে <span class="mono">useFirebase: true</span> + <span class="mono">firebaseConfig.databaseURL</span> দিন। ফাইলনেম এনকোডিং: ডট → <span class="mono">__dot__</span> (যেমন <span class="mono">mysite.blogspot.com</span> → <span class="mono">mysite__dot__blogspot__dot__com</span>)।</p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-question-circle me-2"></i>FAQ</div>
  <div class="card-body fs-13" style="line-height:1.9">
    <p><b>প্রশ্ন: টেমপ্লেট যে সাইটে বসানো হলো তা আমি জানব কিভাবে?</b><br>উত্তর: চেকার বসানোর সাথে সাথেই <span class="mono">ping</span>/<span class="mono">verify</span> কলে সাইটের লিংক, টাইটেল, Blog ID, IP — সব অটোমেটিক <b>ওয়েবসাইটসমূহ</b> পেজে জমা হয়।</p>
    <p><b>প্রশ্ন: কাস্টমার কী ছাড়া সাইট চালু চায়?</b><br>উত্তর: সে অ্যাক্টিভেশন পেজের "সাপোর্টে যোগাযোগ" ফর্ম পাঠাবে (সাইটের সব তথ্য অটো-সংযুক্ত)। আপনি রিকোয়েস্ট পেজে Accept করে অটো-লাইসেন্স তৈরি করতে পারবেন।</p>
    <p><b>প্রশ্ন: সার্ভার ডাউন হলে কি সাইটগুলো বন্ধ হয়ে যাবে?</b><br>উত্তর: failMode "closed" হলে সুরক্ষার জন্য লক থাকে, ৬০ সেকেন্ড পরপর রিট্রাই হয়। Firebase ফাস্ট-পাথ চালু থাকলে RTDB থেকে সাথে সাথে চেক হয়। চাইলে failMode "open" দিন (ডাউন হলে খোলা থাকবে)।</p>
    <p class="mb-0"><b>প্রশ্ন: রিমোট CSS/JS কি সব সাইটে চলে?</b><br>উত্তর: শুধু সক্রিয় (active) লাইসেন্সের সাইটে ইনজেক্ট হয়। থিম-লেভেল ডিফল্ট থাকে থিম এডিটে, প্রতি-লাইসেন্স override আছে লাইসেন্স এডিটে।</p>
  </div>
</div>

</div>
</div>
<?php admin_footer(); ?>
