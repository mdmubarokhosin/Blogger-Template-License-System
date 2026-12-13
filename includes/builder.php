<?php
/**
 * ============================================================
 * BTL - Base Blogger Template Builder Engine
 * ------------------------------------------------------------
 * থিম স্টাইল (blog/magazine/portfolio/shop/landing/documentation)
 * + প্ল্যান সিলেক্ট করলে সম্পূর্ণ ভ্যালিড Blogger বেস টেমপ্লেট
 * XML তৈরি করে — লাইসেন্স চেকার এমবেডসহ, যা Blogger-এ সরাসরি
 * আপলোড করা যায়।
 *
 * ব্যবহার: admin/template-builder.php
 * ভবিষ্যৎ এডিটের জন্য এই ফাইলের প্রিসেটগুলোই ডিজাইন সোর্স।
 * ============================================================
 */
if (!defined('BTL_BUILDER')) {
    define('BTL_BUILDER', true);

    class Builder {

        /** সব থিম স্টাইল প্রিসেট — ভবিষ্যতে এখানে নতুন স্টাইল যোগ করুন */
        public static function styles() {
            return array(
                'blog' => array(
                    'label' => 'Blog — সাধারণ ব্লগ',
                    'icon' => 'bi-journal-text',
                    'desc' => 'ক্লাসিক পোস্ট + সাইডবার লেআউট, পড়ার জন্য অপ্টিমাইজড টাইপোগ্রাফি।',
                    'colors' => array('primary' => '#2563eb', 'accent' => '#7c3aed', 'bg' => '#ffffff', 'fg' => '#111827', 'muted' => '#6b7280', 'border' => '#e5e7eb', 'radius' => '12px'),
                    'font' => "'Noto Serif Bengali', Georgia, serif",
                    'sidebar' => 'right',
                    'sections' => array('header', 'main', 'sidebar', 'footer'),
                    'widgets' => array('sidebar' => array('BlogSearch', 'PopularPosts', 'Label', 'BlogArchive')),
                ),
                'magazine' => array(
                    'label' => 'Magazine — ম্যাগাজিন / নিউজ',
                    'icon' => 'bi-newspaper',
                    'desc' => 'গ্রিড-ভিত্তিক ফিচার্ড লেআউট, ক্যাটাগরি ব্লক, ব্রেকিং নিউজ বার।',
                    'colors' => array('primary' => '#dc2626', 'accent' => '#0f172a', 'bg' => '#fafafa', 'fg' => '#0f172a', 'muted' => '#64748b', 'border' => '#e2e8f0', 'radius' => '10px'),
                    'font' => "'Noto Serif Bengali', system-ui, sans-serif",
                    'sidebar' => 'right',
                    'sections' => array('header', 'trending', 'main', 'sidebar', 'footer'),
                    'widgets' => array('sidebar' => array('BlogSearch', 'PopularPosts', 'PageList')),
                ),
                'portfolio' => array(
                    'label' => 'Portfolio — পোর্টফোলিও',
                    'icon' => 'bi-grid-1x2',
                    'desc' => 'মিনিমাল ফুল-উইডথ গ্যালারি লেআউট, বড় হিরো, প্রজেক্ট গ্রিড।',
                    'colors' => array('primary' => '#111827', 'accent' => '#f59e0b', 'bg' => '#ffffff', 'fg' => '#111827', 'muted' => '#6b7280', 'border' => '#e5e7eb', 'radius' => '4px'),
                    'font' => "'Inter', 'Noto Serif Bengali', sans-serif",
                    'sidebar' => 'none',
                    'sections' => array('header', 'main', 'footer'),
                    'widgets' => array(),
                ),
                'shop' => array(
                    'label' => 'Shop — ই-কমার্স',
                    'icon' => 'bi-bag',
                    'desc' => 'প্রোডাক্ট গ্রিড, প্রমো ব্যানার, কনভার্সন-ফোকাসড লেআউট।',
                    'colors' => array('primary' => '#059669', 'accent' => '#111827', 'bg' => '#ffffff', 'fg' => '#111827', 'muted' => '#6b7280', 'border' => '#e5e7eb', 'radius' => '14px'),
                    'font' => "'Inter', 'Noto Serif Bengali', sans-serif",
                    'sidebar' => 'none',
                    'sections' => array('header', 'main', 'footer'),
                    'widgets' => array(),
                ),
                'landing' => array(
                    'label' => 'Landing Page',
                    'icon' => 'bi-rocket-takeoff',
                    'desc' => 'সিঙ্গেল-পেজ কনভার্সন লেআউট — হিরো, ফিচার, CTA, ফুটার।',
                    'colors' => array('primary' => '#4f46e5', 'accent' => '#06b6d4', 'bg' => '#f8fafc', 'fg' => '#0f172a', 'muted' => '#64748b', 'border' => '#e2e8f0', 'radius' => '16px'),
                    'font' => "'Inter', 'Noto Serif Bengali', sans-serif",
                    'sidebar' => 'none',
                    'sections' => array('header', 'main', 'footer'),
                    'widgets' => array(),
                ),
                'documentation' => array(
                    'label' => 'Documentation — ডকুমেন্ট',
                    'icon' => 'bi-book',
                    'desc' => 'ডকুমেন্টেশন লেআউট — বাম সাইডবার নেভ, কোড ব্লক স্টাইল।',
                    'colors' => array('primary' => '#0891b2', 'accent' => '#111827', 'bg' => '#ffffff', 'fg' => '#1e293b', 'muted' => '#64748b', 'border' => '#e2e8f0', 'radius' => '8px'),
                    'font' => "'Inter', 'Noto Serif Bengali', sans-serif",
                    'sidebar' => 'left',
                    'sections' => array('header', 'sidebar', 'main', 'footer'),
                    'widgets' => array('sidebar' => array('PageList', 'Label')),
                ),
            );
        }

        /** লাইসেন্স টাইপ অনুযায়ী হেডার ব্যাজ টেক্সট */
        public static function licenseBadge($plan) {
            if (!$plan) return 'STANDARD LICENSE';
            $type = isset($plan['license_type']) ? strtoupper($plan['license_type']) : 'STANDARD';
            return $type . ' LICENSE — ' . $plan['name'];
        }

        /**
         * বেস টেমপ্লেট XML তৈরি করে।
         * @param array $o title, author, style, theme(row|null), plan(row|null), include_checker(bool)
         * @return array [ok, xml|error, filename, size]
         */
        public static function build($o) {
            $styles = self::styles();
            $styleKey = isset($o['style']) && isset($styles[$o['style']]) ? $o['style'] : 'blog';
            $st = $styles[$styleKey];
            $title = trim((string)(isset($o['title']) ? $o['title'] : '')) ?: 'BTL Base Template';
            $author = trim((string)(isset($o['author']) ? $o['author'] : ''));
            $theme = isset($o['theme']) && is_array($o['theme']) ? $o['theme'] : null;
            $plan = isset($o['plan']) && is_array($o['plan']) ? $o['plan'] : null;
            $includeChecker = !isset($o['include_checker']) || !empty($o['include_checker']);
            $ver = $theme ? $theme['version'] : '1.0.0';

            /* ---------- চেকার এমবেড ---------- */
            $checkerBlock = '';
            if ($includeChecker) {
                $ck = $theme ? $theme['checker_key'] : 'PASTE-YOUR-CHECKER-KEY-HERE';
                $slug = $theme ? $theme['slug'] : strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
                $api = function_exists('panel_base') ? panel_base() : '';
                $checkerBlock =
                    "\n  <!-- ===== BTL License Checker (থিম সুরক্ষা — মুছবেন না) ===== -->\n" .
                    "  <script>//<![CDATA[\n" .
                    "    window.BTL_CONFIG = {\n" .
                    "      apiUrl: " . var_export(($api ? $api : 'PASTE-PANEL-URL') . '/api/', true) . ",\n" .
                    "      checkerKey: " . var_export($ck, true) . ",\n" .
                    "      themeSlug: " . var_export($slug, true) . ",\n" .
                    "      themeVersion: " . var_export($ver, true) . ",\n" .
                    "      blogId: \"<data:blog.blogId/>\",\n" .
                    "      failMode: \"closed\"\n" .
                    "    };\n" .
                    "  //]]></script>\n" .
                    "  <script src=\"" . ($api ? $api : 'PASTE-PANEL-URL') . "/assets/js/license-checker.js\" async=\"async\"></script>\n" .
                    "  <!-- ===== /BTL License Checker ===== -->\n";
            }

            /* ---------- CSS তৈরি (প্রিসেট → বেস স্টাইল) ---------- */
            $css = self::css($st, $styleKey);

            /* ---------- সেকশন/উইজেট ---------- */
            $sectionsPhp = self::sections($st, $styleKey);

            /* ---------- প্ল্যান ফিচার মার্কার ---------- */
            $planComment = '';
            if ($plan) {
                $feats = array_filter(array_map('trim', explode("\n", (string)(isset($plan['features']) ? $plan['features'] : ''))));
                $planComment = "\n  <!--\n  ===== প্ল্যান: " . htmlspecialchars($plan['name'], ENT_QUOTES) . " (" . htmlspecialchars($plan['slug'], ENT_QUOTES) . ") =====\n";
                if ($feats) {
                    $planComment .= "  এই প্ল্যানের ফিচার (কাস্টমাইজের সময় এগুলো যুক্ত করুন):\n";
                    foreach ($feats as $f) $planComment .= "    - " . htmlspecialchars($f, ENT_QUOTES) . "\n";
                }
                $planComment .= "  মেয়াদ: " . ($plan['license_type'] === 'lifetime' ? 'Lifetime' : ((int)$plan['duration_days']) . ' দিন') . "\n  -->";
            }

            $xml = '';
            $xml .= "<?xml version=\"1.0\" encoding=\"UTF-8\" ?>\n";
            $xml .= "<!--\n  ============================================================\n  BTL Base Template — " . htmlspecialchars($title, ENT_NOQUOTES) . "\n  স্টাইল: {$st['label']}\n";
            if ($theme) $xml .= "  প্যানেল থিম: " . htmlspecialchars($theme['name'], ENT_NOQUOTES) . " (slug: " . htmlspecialchars($theme['slug'], ENT_NOQUOTES) . ", checker key এমবেড করা আছে)\n";
            $xml .= "  " . self::licenseBadge($plan) . "\n";
            if ($author) $xml .= "  লেখক: " . htmlspecialchars($author, ENT_NOQUOTES) . "\n";
            $xml .= "  তৈরি: " . date('Y-m-d H:i') . " • BTL Template Builder v3.0\n";
            $xml .= "  Blogger → Theme → Restore/Upload দিয়ে ইনস্টল করুন।\n  ============================================================\n-->\n";
            $xml .= "<!DOCTYPE html>\n";
            $xml .= "<html b:css='false' b:defaultwidgetversion='2' b:layoutsVersion='3' b:responsive='true' b:version='2' class='v2' expr:dir='data:blog.languageDirection' xmlns='http://www.w3.org/1999/xhtml' xmlns:b='http://www.google.com/2005/gml/b' xmlns:data='http://www.google.com/2005/gml/data' xmlns:expr='http://www.google.com/2005/gml/expr'>\n";
            $xml .= "<head>\n";
            $xml .= "  <meta charset='UTF-8'/>\n";
            $xml .= "  <meta content='width=device-width, initial-scale=1' name='viewport'/>\n";
            $xml .= "  <title><data:blog.pageTitle/></title>\n";
            $xml .= "  <b:include data='blog' name='all-head-content'/>\n";
            $xml .= "  <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Noto+Serif+Bengali:wght@400;500;600;700&amp;display=swap' rel='stylesheet'/>\n";
            $xml .= "  <b:skin><![CDATA[/*\n  BTL Base — {$st['label']}\n  রঙ বদলাতে নিচের :root ভেরিয়েবলগুলো এডিট করুন\n*/\n{$css}]]></b:skin>\n";
            $xml .= "</head>\n";
            $xml .= "<body>\n";
            $xml .= "  <div class='btl-site'>\n";
            $xml .= $sectionsPhp;
            $xml .= "  </div>\n";
            $xml .= $planComment;
            $xml .= $checkerBlock;
            $xml .= "</body>\n";
            $xml .= "</html>\n";

            $fname = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $title));
            $fname = trim($fname, '-') ?: 'btl-base-template';
            return array(true, $xml, $fname . '-' . $styleKey . '-v' . $ver . '.xml', strlen($xml));
        }

        /** প্রিসেট থেকে বেস CSS */
        private static function css($st, $styleKey) {
            $c = $st['colors'];
            $sidebar = $st['sidebar'];
            $outer = $sidebar === 'left' ? "grid-template-columns: 240px 1fr;" : ($sidebar === 'right' ? "grid-template-columns: 1fr 300px;" : "grid-template-columns: 1fr;");
            $sideOrder = $sidebar === 'left' ? ".btl-body { display: grid; {$outer} gap: 28px; }\n.btl-sidebar { order: -1; }"
                : ".btl-body { display: grid; {$outer} gap: 28px; }";
            if ($sidebar === 'none') {
                $sideOrder = ".btl-body { max-width: 1080px; margin: 0 auto; }";
            }
            $grid = in_array($styleKey, array('magazine', 'shop', 'portfolio'), true)
                ? ".post-outer { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }"
                : ".post-outer { display: block; }";

            return <<<CSS
:root {
  --bt-primary: {$c['primary']};
  --bt-accent: {$c['accent']};
  --bt-bg: {$c['bg']};
  --bt-fg: {$c['fg']};
  --bt-muted: {$c['muted']};
  --bt-border: {$c['border']};
  --bt-radius: {$c['radius']};
  --bt-font: {$st['font']};
  --bt-max: 1200px;
}
* { box-sizing: border-box; }
body { margin: 0; background: var(--bt-bg); color: var(--bt-fg); font-family: var(--bt-font); line-height: 1.75; font-size: 16px; -webkit-font-smoothing: antialiased; }
a { color: var(--bt-primary); text-decoration: none; }
a:hover { text-decoration: underline; }
img { max-width: 100%; height: auto; }
.btl-site { min-height: 100vh; display: flex; flex-direction: column; }
.btl-container { width: 100%; max-width: var(--bt-max); margin: 0 auto; padding: 0 20px; }

/* Header */
.btl-header { border-bottom: 1px solid var(--bt-border); background: var(--bt-bg); position: sticky; top: 0; z-index: 50; }
.btl-header .widget { padding: 14px 0; }
.btl-header h1, .btl-header .title { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -.02em; }
.btl-header .Header .description { margin: 2px 0 0; font-size: 13px; color: var(--bt-muted); }
.btl-nav { display: flex; flex-wrap: wrap; gap: 4px 18px; padding: 0 0 12px; font-size: 14px; }
.btl-nav a { color: var(--bt-muted); font-weight: 500; }

/* Body grid */
.btl-main-area { flex: 1; padding: 28px 0 40px; }
{$sideOrder}

/* Posts */
.btl-posts h2, .post-title { font-weight: 700; letter-spacing: -.015em; }
.post { margin: 0 0 28px; padding: 24px; background: #fff; border: 1px solid var(--bt-border); border-radius: var(--bt-radius); }
{$grid}
.post-title { margin: 0 0 8px; font-size: 22px; line-height: 1.4; }
.post-title a { color: var(--bt-fg); }
.post-body { font-size: 16px; }
.post-outer-container { margin-bottom: 16px; }
.post-meta { font-size: 13px; color: var(--bt-muted); margin-bottom: 10px; }
.jump-link a { display: inline-block; padding: 8px 16px; border: 1px solid var(--bt-border); border-radius: var(--bt-radius); font-size: 14px; font-weight: 600; }

/* Sidebar */
.btl-sidebar .widget { margin-bottom: 22px; padding: 18px; background: #fff; border: 1px solid var(--bt-border); border-radius: var(--bt-radius); }
.btl-sidebar h2, .btl-sidebar .title { font-size: 15px; font-weight: 700; margin: 0 0 12px; }
.btl-sidebar ul { list-style: none; margin: 0; padding: 0; }
.btl-sidebar li { padding: 6px 0; border-bottom: 1px dashed var(--bt-border); font-size: 14px; }
.btl-sidebar li:last-child { border-bottom: 0; }

/* Trending bar (magazine) */
.btl-trending { border-bottom: 1px solid var(--bt-border); background: color-mix(in srgb, var(--bt-primary) 5%, transparent); }
.btl-trending .widget { padding: 10px 0; font-size: 13px; color: var(--bt-muted); }

/* Footer */
.btl-footer { border-top: 1px solid var(--bt-border); padding: 26px 0; margin-top: auto; }
.btl-footer .widget { font-size: 13px; color: var(--bt-muted); }
.btl-footer .Attribution { text-align: center; margin-top: 14px; font-size: 12px; color: var(--bt-muted); }

/* Pager + comments */
.blog-pager { display: flex; justify-content: center; gap: 10px; padding: 22px 0 0; }
.blog-pager a { padding: 9px 18px; border: 1px solid var(--bt-border); border-radius: var(--bt-radius); font-size: 14px; font-weight: 600; }
.comments { margin-top: 26px; }

/* Responsive */
@media (max-width: 900px) {
  .btl-body { grid-template-columns: 1fr !important; }
  .btl-sidebar { order: 0 !important; }
  .post { padding: 18px; }
}
CSS;
        }

        /** Blogger সেকশন/উইজেট মার্কআপ */
        private static function sections($st, $styleKey) {
            $out = '';
            $out .= "    <!-- Header -->\n";
            $out .= "    <header class='btl-header'>\n      <div class='btl-container'>\n";
            $out .= "        <b:section class='header' id='header' maxwidgets='2' name='Header' showaddelement='yes'>\n";
            $out .= "          <b:widget id='Header1' locked='true' title='" . ($styleKey === 'blog' ? 'Blog Title' : 'Site Title') . "' type='Header' version='2' visible='true'/>\n";
            $out .= "        </b:section>\n";
            $out .= "      </div>\n    </header>\n";

            if ($styleKey === 'magazine') {
                $out .= "    <!-- Trending bar -->\n    <div class='btl-trending'>\n      <div class='btl-container'>\n";
                $out .= "        <b:section class='trending' id='trending' maxwidgets='1' name='Trending' showaddelement='yes'>\n";
                $out .= "          <b:widget id='HTML90' locked='false' title='আজকের সেরা' type='HTML' version='2' visible='true'/>\n";
                $out .= "        </b:section>\n      </div>\n    </div>\n";
            }

            $out .= "    <!-- Main -->\n    <main class='btl-main-area'>\n      <div class='btl-container'>\n        <div class='btl-body'>\n";

            if ($st['sidebar'] === 'left') {
                $out .= self::sidebarSection($st);
            }
            $out .= "          <div class='btl-posts'>\n";
            $out .= "            <b:section class='main' id='main' name='Main Posts' showaddelement='no'>\n";
            $out .= "              <b:widget id='Blog1' locked='true' title='Blog Posts' type='Blog' version='2' visible='true'/>\n";
            if ($styleKey === 'shop') {
                $out .= "              <b:widget id='FeaturedPost1' locked='false' title='ফিচার্ড প্রোডাক্ট' type='FeaturedPost' version='2' visible='true'/>\n";
            }
            if ($styleKey === 'landing') {
                $out .= "              <b:widget id='HTML80' locked='false' title='Hero / CTA' type='HTML' version='2' visible='true'/>\n";
            }
            $out .= "            </b:section>\n          </div>\n";
            if ($st['sidebar'] === 'right') {
                $out .= self::sidebarSection($st);
            }
            $out .= "        </div>\n      </div>\n    </main>\n";

            $out .= "    <!-- Footer -->\n    <footer class='btl-footer'>\n      <div class='btl-container'>\n";
            $out .= "        <b:section class='footer' id='footer' name='Footer' showaddelement='yes'>\n";
            $out .= "          <b:widget id='Text90' locked='false' title='সম্পর্কে' type='Text' version='2' visible='true'/>\n";
            $out .= "          <b:widget id='Attribution1' locked='true' title='' type='Attribution' version='2' visible='true'/>\n";
            $out .= "        </b:section>\n      </div>\n    </footer>\n";
            return $out;
        }

        private static function sidebarSection($st) {
            $out = "          <aside class='btl-sidebar'>\n";
            $out .= "            <b:section class='sidebar' id='sidebar' name='Sidebar' showaddelement='yes'>\n";
            $i = 1;
            $widgets = isset($st['widgets']['sidebar']) ? $st['widgets']['sidebar'] : array();
            $types = array('BlogSearch' => 'BlogSearch', 'PopularPosts' => 'PopularPosts', 'Label' => 'Label', 'BlogArchive' => 'BlogArchive', 'PageList' => 'PageList');
            foreach ($widgets as $w) {
                if (!isset($types[$w])) continue;
                $id = $w . $i++;
                $title = $w === 'BlogSearch' ? 'সার্চ' : ($w === 'PopularPosts' ? 'জনপ্রিয় পোস্ট' : ($w === 'Label' ? 'ক্যাটাগরি' : ($w === 'BlogArchive' ? 'আর্কাইভ' : 'পেজ')));
                $out .= "              <b:widget id='{$id}' locked='false' title='{$title}' type='{$w}' version='2' visible='true'/>\n";
            }
            $out .= "            </b:section>\n          </aside>\n";
            return $out;
        }
    }
}
