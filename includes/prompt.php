<?php
/**
 * ============================================================
 * BTL - Master Prompt Generator
 * ------------------------------------------------------------
 * থিম স্টাইল × প্ল্যান সিলেক্ট করলে সম্পূর্ণ প্রফেশনাল
 * "মাস্টার প্রম্পট" তৈরি করে — যেটা যেকোনো AI (ChatGPT/Claude/
 * Gemini) কে দিলে সে বেস টেমপ্লেট থেকে সম্পূর্ণ, কাস্টমাইজড,
 * প্রোডাকশন-গ্রেড Blogger থিম বানিয়ে দিবে।
 * ============================================================
 */
if (!defined('BTL_PROMPT')) {
    define('BTL_PROMPT', true);

    class Prompt {

        /** স্টাইলভিত্তিক ডিজাইন ডিরেকশন (মাস্টার প্রম্পটের মূল সিদ্ধান্তগুলো) */
        public static function styleDirections() {
            return array(
                'blog' => "A clean, content-first blog design. Serif Bengali typography (Noto Serif Bengali) for body text, generous line-height (1.8), max-width 720px reading column, right sidebar with search/popular posts/labels/archives, subtle card borders, blue primary color, minimal decorative elements.",
                'magazine' => "A high-density magazine/news design. Breaking-news top bar, featured hero post, category grid blocks, thumbnail-heavy post cards in responsive auto-fill grid, red primary accent for urgency, compact meta rows, sticky sidebar with popular/trending widgets.",
                'portfolio' => "A minimal, gallery-driven portfolio. Full-width hero with large headline, masonry/auto-fill project grid with big images, generous whitespace, monochrome palette with one warm accent (amber), uppercase micro-labels, subtle hover zoom effects, no sidebar.",
                'shop' => "An e-commerce focused layout. Product grid cards with price/CTA buttons, promo banner strip, featured product carousel, green primary color for trust, large rounded corners, sticky add-to-cart style header CTA, trust badges section, no sidebar.",
                'landing' => "A single-page conversion landing layout. Centered hero with gradient background and strong CTA button, feature three-column row, testimonial cards, pricing-style plan cards, FAQ accordion pattern, cyan/indigo gradient accents, generous section spacing, no sidebar.",
                'documentation' => "A technical documentation layout. Left sidebar navigation (collapsible on mobile), code-block styling with dark background, table-of-contents styling, breadcrumbs, teal primary color, monospace for code, search-first header, strong heading hierarchy.",
            );
        }

        /** প্রম্পট তৈরি
         * @return array{title, prompt, notes_bn}
         */
        public static function compose($style, $theme, $plan, $o = array()) {
            $o = array_merge(array(
                'title' => '', 'author' => '', 'language' => 'bn', 'dark_mode' => true,
                'seo' => true, 'perf' => true, 'a11y' => true, 'custom' => '',
            ), $o);

            $dirs = self::styleDirections();
            $dir = isset($dirs[$style]) ? $dirs[$style] : $dirs['blog'];

            $title = trim((string)$o['title']) ?: ($theme ? $theme['name'] : 'My Custom Theme');
            $author = trim((string)$o['author']) ?: ($theme && $theme['author'] ? $theme['author'] : '');

            /* ---- প্ল্যান ফিচার ---- */
            $featLines = '';
            if ($plan) {
                $feats = array_filter(array_map('trim', explode("\n", (string)$plan['features'])));
                if ($feats) {
                    $featLines = "\n\n## PLAN FEATURES (must implement all)\n";
                    foreach ($feats as $i => $f) $featLines .= ($i + 1) . '. ' . $f . "\n";
                } else {
                    $featLines = "\n\n## PLAN: " . $plan['name'] . " — standard quality level\n";
                }
            }

            /* ---- থিম/চেকার তথ্য ---- */
            $checker = '';
            if ($theme) {
                $api = function_exists('panel_base') ? panel_base() : 'https://PANEL-URL';
                $checker = "\n\n## LICENSE PROTECTION (MANDATORY)\n"
                    . "This theme is protected by the BTL licensing system. You MUST include the following block exactly as-is, immediately before </body> in the final XML:\n\n"
                    . "```xml\n"
                    . "<!-- ===== BTL License Checker (do not remove) ===== -->\n"
                    . "<script>//<![CDATA[\n"
                    . "window.BTL_CONFIG = {\n"
                    . "  apiUrl: \"" . $api . "/api/\",\n"
                    . "  checkerKey: \"" . $theme['checker_key'] . "\",\n"
                    . "  themeSlug: \"" . $theme['slug'] . "\",\n"
                    . "  themeVersion: \"" . $theme['version'] . "\",\n"
                    . "  blogId: \"<data:blog.blogId/>\",\n"
                    . "  failMode: \"closed\"\n"
                    . "};\n"
                    . "//]]></script>\n"
                    . "<script src=\"" . $api . "/assets/js/license-checker.js\" async=\"async\"></script>\n"
                    . "<!-- ===== /BTL License Checker ===== -->\n"
                    . "```\n"
                    . "Never remove, minify, or alter this block. The checker locks the site when no valid license exists — that is intended behavior.\n";
            }

            /* ---- ইংরেজি মাস্টার প্রম্পট ---- */
            $p = "# MASTER PROMPT — Production Blogger Theme ({$title})\n\n";
            $p .= "You are an expert Blogger (Blogspot) theme engineer and UI designer with 10+ years of experience building production XML themes. Build a COMPLETE, production-ready Blogger template following every rule below. Output ONLY one complete valid XML file — no explanations outside the code.\n\n";
            $p .= "## OBJECTIVE\nCreate a custom theme named \"{$title}\"" . ($author ? " by {$author}" : "") . ", evolved from a base template using the design direction below. The result must be directly uploadable to Blogger via Theme > Restore/Upload without any manual fixing.\n\n";
            $p .= "## DESIGN DIRECTION (style: {$style})\n{$dir}\n\n";
            $p .= "## HARD TECHNICAL RULES (Blogger XML)\n"
                . "- First line: `<?xml version=\"1.0\" encoding=\"UTF-8\" ?>` followed by `<!DOCTYPE html>`.\n"
                . "- Root: `<html b:css='false' b:defaultwidgetversion='2' b:layoutsVersion='3' b:responsive='true' b:version='2' ...>` with xmlns:b, xmlns:data, xmlns:expr namespaces.\n"
                . "- All CSS lives inside `<b:skin><![CDATA[ ... ]]></b:skin>` in `<head>`. Do NOT use external CSS frameworks (no Bootstrap/Tailwind CDN).\n"
                . "- The document must be VALID XML: escape every `&` as `&amp;`, close every tag, quote every attribute. Scripts that contain `<` or `&` must be wrapped in `//<![CDATA[ ... //]]>`.\n"
                . "- Required widgets: `Header1` (type Header) in a `header` section and `Blog1` (type Blog) in a `main` section. Use `<b:section>` blocks for every customizable area.\n"
                . "- Use Blogger data tags correctly: `<data:blog.pageTitle/>`, `<data:post.url/>`, `<data:post.title/>`, `<data:post.body/>`, `<data:post.thumbnailUrl/>`, `<data:blog.blogId/>`, `expr:` attributes for dynamic values.\n"
                . "- Use `<b:if cond='data:view.isMultipleItems'>` / `isSingleItem` / `isHomepage` to switch between list and item views.\n"
                . "- No JavaScript libraries except vanilla JS. Keep JS under ~50 lines, wrapped in CDATA, only for: mobile menu toggle, back-to-top, lazy loading fallback.\n";
            $p .= "\n## MANDATORY QUALITY BAR\n"
                . "1. FULLY RESPONSIVE: mobile-first CSS, fluid grid, breakpoint at 900px and 600px, tap targets >= 40px. Test-visualize for 360px, 768px, 1200px widths.\n";
            if ($o['dark_mode']) $p .= "2. DARK MODE: automatic via `prefers-color-scheme` media query using CSS custom properties (`:root` + `@media (prefers-color-scheme: dark)`), all colors as variables.\n";
            if ($o['seo']) $p .= "3. SEO: semantic HTML5 (article, header, nav, footer), single h1 per page, meta description via all-head-content, schema-friendly heading order, image alt support.\n";
            if ($o['perf']) $p .= "4. PERFORMANCE: no render-blocking external fonts beyond Google Fonts (preconnect), lazy-loaded images (`loading='lazy'`), CSS under ~500 lines, zero unused selectors.\n";
            if ($o['a11y']) $p .= "5. ACCESSIBILITY: WCAG AA contrast, visible focus outlines, aria-labels on icon-only buttons, keyboard navigable menu.\n";
            $p .= "6. BENGALI-FIRST: the UI language is Bengali; use 'Noto Serif Bengali' in the font stack with 'Inter' fallback for Latin text.\n";
            $p .= $featLines;
            $p .= $checker;
            if (trim((string)$o['custom']) !== '') {
                $p .= "\n## CUSTOM REQUIREMENTS (from the theme owner — highest priority)\n" . trim((string)$o['custom']) . "\n";
            }
            $p .= "\n## DELIVERABLE\nOne complete `.xml` file. Before finalizing, silently verify this checklist and fix any failure:\n"
                . "[ ] XML well-formed (no unescaped & or <)  [ ] b:skin CDATA present  [ ] Header1 + Blog1 widgets present  [ ] license checker block intact before </body>  [ ] mobile menu works without JS errors  [ ] all colors from CSS variables  [ ] no external CSS framework  [ ] Bengali font loaded via Google Fonts\n"
                . "If any check fails, fix it and output the corrected file. Output the XML inside one code block.\n";

            /* ---- বাংলা ব্যবহার নির্দেশনা ---- */
            $bn = "এই মাস্টার প্রম্পটটি সম্পূর্ণ কপি করে ChatGPT / Claude / Gemini — যেকোনো AI-কে পাঠান। ";
            $bn .= "AI আপনাকে একটি সম্পূর্ণ Blogger থিমের XML ফাইল দিবে। ";
            $bn .= "ফাইলটি \"নাম.xml\" নামে সেভ করে Blogger → Theme → ⋮ → Restore দিয়ে আপলোড করুন। ";
            $bn .= "প্রম্পটের শেষে \"CUSTOM REQUIREMENTS\" অংশে আপনার নিজের চাওয়া (যেমন: রঙ, হেডার স্টাইল, নির্দিষ্ট উইজেট) লিখে দিলে AI সেই অনুযায়ী থিম বানিয়ে দিবে। ";
            if ($theme) $bn .= "প্রম্পটে আপনার থিমের চেকার কী আগে থেকেই বসানো আছে — তাই বানানো থিমে লাইসেন্স সুরক্ষা অটোমেটিক চালু থাকবে। ";
            $bn .= "কাস্টমাইজেশনের জন্য প্রম্পটে বললেই হবে: \"change the primary color to #XXXXXX\" জাতীয় ছোট নির্দেশ একই চ্যাটে দিলে AI থিম আপডেট করে দিবে।";

            return array(
                'title' => 'মাস্টার প্রম্পট — ' . $title . ' (' . $style . ')',
                'prompt' => $p,
                'notes_bn' => $bn,
            );
        }
    }
}
