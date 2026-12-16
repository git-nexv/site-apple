<?php
if (!defined('ABSPATH')) { exit; }

/**
 * مقاله‌ها (آذر ۱۴۰۵) — مکملِ seo-hubs.php:
 * ۱) «محصولاتِ مرتبط» زیرِ هر مقاله: از متای _nexv_rel ({"models":["iphone-13"],"parts":["battery"]})،
 *    وگرنه از روی عنوان (مدلِ آیفون + نوعِ قطعه) حدس زده می‌شه.
 * ۲) تولیدِ خودکار: برای هر محصول («دستگاه + قطعه») تا چهار مقاله («راهنمای خرید و قیمت»، «علائم خرابی»،
 *    «اورجینال یا کپی؟»، «آموزش تعویض») با داده‌ی واقعی؛ اول تا NEXV_ART_TARGET مقاله پشتِ سرِ هم، بعد روزی
 *    NEXV_ART_DAILY تا (ساعتِ ۱۶ تهران)؛ تکراری ساخته نمی‌شه (_nexv_gen_key). جزئیات: بخشِ «تولیدِ خودکار» همین فایل.
 */

define('NEXV_ART_DAILY', 30);

function nexv_art_display_title($t) { return trim(explode('|', (string) $t)[0]); }
function nexv_art_seo_meta($id, $title, $excerpt, $kw = '') {
    update_post_meta($id, 'rank_math_title', nexv_art_display_title($title) . ' %sep% %sitename%');
    update_post_meta($id, 'rank_math_description', mb_substr(wp_strip_all_tags($excerpt), 0, 158));
    if ($kw !== '') update_post_meta($id, 'rank_math_focus_keyword', $kw);
}

/* ---------- محصولاتِ مرتبط ---------- */
function nexv_art_guess_rel($title) {
    $t = mb_strtolower(str_replace("\u{200C}", ' ', (string) $title));
    $t = strtr($t, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
    $rel = ['models' => [], 'parts' => []];
    $models = nexv_hub_models();
    uasort($models, function ($a, $b) { return mb_strlen($b['fa']) <=> mb_strlen($a['fa']); });   /* «۱۳ پرو مکس» قبل از «۱۳» */
    foreach ($models as $ms => $m) {
        $fa = strtr($m['fa'], ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
        if (mb_strpos($t, $fa) !== false || strpos($t, strtolower($m['en'])) !== false) { $rel['models'][] = $ms; break; }
    }
    $map = ['باتری' => 'battery', 'battery' => 'battery', 'ال سی دی' => 'display', 'صفحه نمایش' => 'display', 'lcd' => 'display', 'تاچ' => 'display', 'گلس فنی' => 'display', 'oled' => 'display',
            'شیشه پشت' => 'back-glass', 'درب پشت' => 'back-glass', 'دوربین جلو' => 'front-camera', 'سنسور مجاورت' => 'front-camera', 'دوربین' => 'rear-camera', 'لنز' => 'rear-camera',
            'فیس آیدی' => 'face-id', 'face id' => 'face-id', 'شارژ' => 'charging-port', 'سوکت' => 'charging-port', 'قاب' => 'housing', 'شاسی' => 'housing', 'برد' => 'motherboard'];
    foreach ($map as $k => $p) if (mb_strpos($t, $k) !== false && !in_array($p, $rel['parts'], true)) { $rel['parts'][] = $p; if (count($rel['parts']) >= 2) break; }
    return $rel;
}
function nexv_art_rel($aid) {
    $r = json_decode((string) get_post_meta($aid, '_nexv_rel', true), true);
    return is_array($r) && $r ? $r : nexv_art_guess_rel(get_the_title($aid));
}
function nexv_art_related_ids($aid, $limit = 8) {
    $key = 'nexv_art_rel_' . (int) $aid . '_' . (int) get_option('nexv_lp_mod', 1);
    $c = get_transient($key);
    if (is_array($c)) return $c;
    $rel = nexv_art_rel($aid);
    /* مقاله‌های نسخه‌ی ۲ شناسه‌ی محصول‌ها رو مستقیم دارن (برای دستگاه‌هایی که در seo-hubs نیستن هم کار می‌کنه) */
    if (!empty($rel['ids'])) {
        $ids = [];
        foreach (array_slice(array_map('intval', (array) $rel['ids']), 0, $limit) as $pid) if (get_post_status($pid) === 'publish') $ids[] = $pid;
        if ($ids) { set_transient($key, $ids, 12 * HOUR_IN_SECONDS); return $ids; }
    }
    $models = !empty($rel['models']) ? (array) $rel['models'] : array_reverse(array_keys(nexv_hub_models()));   /* بدونِ مدل: از جدیدترین مدل‌ها */
    $ids = [];
    foreach ($models as $ms) {
        $items = nexv_hub_products($ms);
        if (!empty($rel['parts'])) { $f = []; foreach ((array) $rel['parts'] as $ps) $f = array_merge($f, nexv_hub_filter_part($items, $ps)); $items = $f; }
        foreach (array_slice($items, 0, !empty($rel['models']) ? $limit : 2) as $it) $ids[$it['id']] = true;
        if (count($ids) >= $limit) break;
    }
    $ids = array_slice(array_keys($ids), 0, $limit);
    set_transient($key, $ids, 12 * HOUR_IN_SECONDS);
    return $ids;
}
function nexv_art_price($pid) {
    $all = [];
    $b = (int) get_post_meta($pid, '_nexv_price', true); if ($b > 0) $all[] = $b;
    if (function_exists('nexv_variant_prices')) foreach ((array) nexv_variant_prices($pid) as $v) if ((int) $v > 0) $all[] = (int) $v;
    return $all ? min($all) : 0;
}
function nexv_art_related_html($aid) {
    $ids = nexv_art_related_ids($aid);
    if (!$ids) return '';
    if (function_exists('nexv_art_related_cards_html')) return nexv_art_related_cards_html($ids);   /* همون کارتِ صفحه‌ی اصلی */
    $h = '<section class="art-rel"><h2>محصولاتِ مرتبط با این مقاله</h2><div class="art-rel-grid">';
    foreach ($ids as $pid) {
        $img = function_exists('nexv_gallery_urls') ? (array) nexv_gallery_urls($pid) : [];
        $img = $img ? $img[0] : get_the_post_thumbnail_url($pid, 'medium');
        $pr = nexv_art_price($pid);
        $h .= '<a class="art-rel-card" href="' . esc_url(get_permalink($pid)) . '">'
            . ($img ? '<img src="' . esc_url($img) . '" alt="" loading="lazy">' : '<span class="ph"></span>')
            . '<b>' . esc_html(nexv_art_display_title(get_the_title($pid))) . '</b>'
            . '<small>' . esc_html($pr > 0 ? nexv_hub_fa_digits(number_format($pr)) . ' تومان' : 'برای قیمت تماس بگیرید') . '</small>'
            . '<i>مشاهده و خرید ←</i></a>';
    }
    return $h . '</div></section>';
}
function nexv_art_more_html($aid) {
    $rel = nexv_art_rel($aid);
    $args = ['post_type' => 'nexv_article', 'post_status' => 'publish', 'numberposts' => 6, 'post__not_in' => [(int) $aid], 'orderby' => 'rand', 'fields' => 'ids'];
    if (!empty($rel['parts'])) $args['meta_query'] = [['key' => '_nexv_rel', 'value' => '"' . $rel['parts'][0] . '"', 'compare' => 'LIKE']];
    $ids = get_posts($args);
    if (count($ids) < 3) { unset($args['meta_query']); $ids = get_posts($args); }
    if (!$ids) return '';
    $h = '<section class="art-more"><h2>مقاله‌های مرتبط</h2><ul>';
    foreach ($ids as $id) $h .= '<li><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(nexv_art_display_title(get_the_title($id)))
        . (time() - (int) get_post_time('U', true, $id) < 48 * HOUR_IN_SECONDS ? ' <span style="display:inline-block;vertical-align:middle;background:#9b30ff;color:#fff;font:800 9.5px/1 system-ui,sans-serif;letter-spacing:.5px;padding:4px 7px;border-radius:999px;margin-inline-start:4px">NEW</span>' : '') . '</a></li>';
    return $h . '</ul></section>';
}
function nexv_art_css() {
    return '.art-rel,.art-more{max-width:720px;margin:22px auto 0}.art-rel h2,.art-more h2{font-size:17px;margin:0 0 12px}'
        . '.art-rel-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}'
        . '.art-rel-card{display:flex;flex-direction:column;gap:4px;background:#fff;border-radius:16px;padding:10px;text-decoration:none;color:#201f2b;box-shadow:0 8px 22px rgba(0,0,0,.06)}'
        . '.art-rel-card img,.art-rel-card .ph{width:100%;aspect-ratio:1;object-fit:contain;border-radius:12px;background:#f3f2f7;display:block}'
        . '.art-rel-card b{font-size:12.5px;line-height:1.7}.art-rel-card small{font-size:12px;color:#9b30ff;font-weight:700}.art-rel-card i{font-style:normal;font-size:11.5px;color:#7a7788}'
        . '.art-more ul{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px}.art-more a{display:block;background:#fff;border-radius:12px;padding:10px 14px;text-decoration:none;color:#201f2b;font-size:13.5px}'
        . 'html[data-theme="dark"] .art-rel-card,html[data-theme="dark"] .art-more a{background:#15141c;color:#ececf4}html[data-theme="dark"] .art-rel-card img,html[data-theme="dark"] .art-rel-card .ph{background:#1f1d28}';
}

/* ---------- تولیدِ خودکار (نسخه‌ی ۲، آذر ۱۴۰۵) ----------
 * برای هر محصول («دستگاه + قطعه»، مثلاً iphone-13 + battery) تا چهار نوع مقاله ساخته می‌شه: راهنمای خرید و قیمت
 * (guide)، علائمِ خرابی (symptoms)، اورجینال یا کپی (original) و آموزشِ تعویض (replace). متن از دانشِ همون قطعه
 * (seo-knowledge.php) و داده‌ی واقعیِ همون محصول و دستگاه (مشخصاتِ مدل، رنگ/حافظه، قیمت) ساخته می‌شه و پرسش‌های
 * پرتکرار + اسکیمای FAQ داره. همه‌ی دستگاه‌ها (آیفون ۴ تا جدیدترین، آیپد، اپل واچ) پوشش داده می‌شن، نه فقط ۲۳ مدلِ seo-hubs.
 * کلید: «دستگاه:قطعه:نوع» (برای مدل‌های seo-hubs همون کلید و نشانیِ قبلی، تا تکراری ساخته نشه).
 * ترتیب: دستگاه‌ها و قطعه‌های پرجستجو اول و به‌صورتِ «قطری». نشانگر نداریم: هر بار کلیدهای ساخته‌شده خونده می‌شه.
 * تا رسیدن به NEXV_ART_TARGET مقاله، دسته‌های ۴۰تایی پشتِ سرِ هم ساخته می‌شن؛ بعدش روزی NEXV_ART_DAILY تا.
 * مقاله‌های کوتاهِ نسخه‌ی ۱ هم با همون نشانی، با متنِ جدید به‌روز می‌شن (_nexv_gen_v).
 */
define('NEXV_ART_TARGET', 1050);
define('NEXV_ART_VER', 2);
function nexv_art_topics() { return ['guide', 'symptoms', 'original', 'replace']; }
function nexv_art_alias($part) { $k = nexv_kx(); return (isset($k[$part]) && $k[$part]['hub'] !== '') ? $k[$part]['hub'] : $part; }
/* نوعِ مقاله برای این قطعه معنی داره؟ */
function nexv_art_topic_ok($part, $topic, $forQueue = true) {
    $k = nexv_kx();
    if (!isset($k[$part])) return false;
    $P = $k[$part];
    if ($topic === 'guide') return true;
    if ($topic === 'symptoms') return !empty($P['sym']) && !empty($P['causes']) && $part !== 'glass-replacement';
    if ($topic === 'original') return $P['q'] !== '' && (!$forQueue || in_array($part, nexv_kx_orig(), true));
    if ($topic === 'replace') return !empty($P['steps']) && $P['time'] !== '';
    return false;
}

/* فهرستِ «دستگاه + قطعه»ها از روی اسلاگِ محصولات: [dev, part, pid, رتبه‌ی دستگاه] */
function nexv_art_combos() {
    $c = get_transient('nexv_art_combos_v2');
    if (is_array($c)) return $c;
    global $wpdb;
    $rows = $wpdb->get_results("SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_status = 'publish' ORDER BY ID ASC");
    $pop = nexv_dev_rank();
    $devKey = []; $out = [];
    foreach ((array) $rows as $r) {
        $slug = (string) $r->post_name; $part = ''; $dev = '';
        foreach (nexv_kx_suffixes() as $s) if (strlen($slug) > strlen($s) + 1 && substr($slug, -strlen($s) - 1) === '-' . $s) { $part = $s; $dev = substr($slug, 0, -strlen($s) - 1); break; }
        if ($part === '' || !preg_match('/^(iphone|ipad|apple-watch)/', $dev)) continue;
        if (!isset($devKey[$dev])) {
            $fam = strpos($dev, 'iphone') === 0 ? 1 : (strpos($dev, 'ipad') === 0 ? 2 : 3);
            $devKey[$dev] = isset($pop[$dev]) ? [0, $pop[$dev], 0] : [$fam, -(int) $r->ID, 0];   /* بقیه: خانواده، بعد جدیدترها اول */
        }
        $out[$dev . ':' . $part] = [$dev, $part, (int) $r->ID, 0];
    }
    uasort($devKey, function ($a, $b) { return $a <=> $b; });
    $seq = array_flip(array_keys($devKey));
    foreach ($out as $k => $row) $out[$k][3] = $seq[$row[0]];
    $out = array_values($out);
    set_transient('nexv_art_combos_v2', $out, DAY_IN_SECONDS);
    return $out;
}
add_action('save_post_nexv_product', function () { delete_transient('nexv_art_combos_v2'); });
/* صفِ ساخت: [اولویت, رتبه‌ی دستگاه, رتبه‌ی قطعه, شماره‌ی نوع, dev, part, pid, topic] */
function nexv_art_queue() {
    $pr = nexv_part_rank();
    $q = [];
    foreach (nexv_art_combos() as $c) {
        $p = $pr[$c[1]] ?? 40;
        foreach (nexv_art_topics() as $ti => $topic) if (nexv_art_topic_ok($c[1], $topic)) $q[] = [$c[3] + $p + $ti * 4, $c[3], $p, $ti, $c[0], $c[1], $c[2], $topic];
    }
    usort($q, function ($a, $b) { return [$a[0], $a[1], $a[2], $a[3]] <=> [$b[0], $b[1], $b[2], $b[3]]; });
    return $q;
}

/* متن و مشخصاتِ یک مقاله؛ null اگه داده کافی نیست */
function nexv_art_build($pid, $topic) {
    if (!function_exists('nexv_sp_info') || !get_post($pid)) return null;
    $i = nexv_sp_info($pid);
    $P = $i['P'];
    if (!$P || $i['dev'] === '' || !nexv_art_topic_ok($i['part'], $topic, false)) return null;
    $e = 'esc_html';
    $alias = nexv_art_alias($i['part']);
    $genKey = $i['dev'] . ':' . $alias . ':' . $topic;
    $v = abs(crc32($genKey)) % 3;
    $full = $i['full']; $pname = $i['pname']; $dev = $i['devFa'] !== '' ? $i['devFa'] : $full; $devEn = $i['devEn'];
    $en = trim(($devEn !== '' ? $devEn . ' ' : '') . $P['en']);
    $price = $i['price'];
    $priceTxt = $price > 0 ? 'قیمتِ ' . $e($full) . ' در ایکس اپل از حدودِ <b>' . $e(nexv_sp_money($price)) . '</b> شروع می‌شه' : 'قیمتِ ' . $e($full) . ' با نرخِ ارز تغییر می‌کنه و تلفنی یا در واتساپ اعلام می‌شه';
    $ul = function ($a) use ($e) { return $a ? '<ul><li>' . implode('</li><li>', array_map($e, $a)) . '</li></ul>' : ''; };
    $ol = function ($a) use ($e) { return $a ? '<ol><li>' . implode('</li><li>', array_map($e, $a)) . '</li></ol>' : ''; };
    /* معرفیِ دستگاه با مشخصاتِ واقعیِ همون مدل */
    $noun = ['iphone' => 'گوشی', 'ipad' => 'تبلت', 'watch' => 'ساعت'][$i['family']] ?? 'دستگاه';
    if ($i['specs']) {
        $s = $i['specs'];
        $devLine = $e($dev) . ($devEn !== '' ? ' (' . $e($devEn) . ')' : '') . ' سالِ ' . $e(nexv_sp_digits($s['year'])) . ' معرفی شد؛ صفحه‌نمایشِ ' . $e($s['display']) . '، پردازنده‌ی ' . $e($s['chip']) . ' و باتریِ حدودِ ' . $e(nexv_sp_num($s['battery'])) . ' میلی‌آمپرساعت داره.';
    } else {
        $devLine = 'این مطلب مخصوصِ ' . $e($dev) . ($devEn !== '' ? ' (' . $e($devEn) . ')' : '') . ' نوشته شده.';
    }
    $devLine .= ' ' . $e($pname) . 'ِ این ' . $noun . ' مخصوصِ همین مدله و با مدل‌های دیگه (حتی هم‌اندازه) جابه‌جا نمی‌شه.';
    $opts = [];
    if ($i['colors']) $opts[] = 'رنگ‌های ' . implode('، ', array_slice($i['colors'], 0, 8));
    if ($i['storages']) $opts[] = 'حافظه‌های ' . implode('، ', array_slice($i['storages'], 0, 6));
    foreach ($i['groups'] as $g) if (!empty($g['label']) && !empty($g['options'])) $opts[] = $g['label'] . ': ' . implode('، ', array_slice((array) $g['options'], 0, 6));
    $optLine = $opts ? 'این محصول با این گزینه‌ها عرضه می‌شه: ' . implode('؛ ', $opts) . '.' : '';
    $hub = in_array($i['part'], ['battery', 'lcd', 'back-glass', 'rear-camera', 'front-camera', 'face-id-flex', 'charging-port-flex', 'housing', 'motherboard'], true) ? nexv_sp_hub_copy($i) : ['intro' => '', 'faq' => []];
    $needsOpen = !in_array($i['part'], ['sim-tray', 'screen-protector', 'camera-lens-protector', 'bottom-screws', 'box'], true);
    /* قطعه‌های دیگه‌ی همین دستگاه */
    $sib = nexv_sp_siblings($i);
    $sibHtml = '';
    if ($sib) {
        $off = abs(crc32($genKey . 's')) % count($sib);
        $pick = array_slice(array_merge(array_slice($sib, $off), array_slice($sib, 0, $off)), 0, 5);
        $sibHtml = '<h2>قطعه‌های دیگرِ ' . $e($dev) . '</h2><ul>';
        foreach ($pick as $s) $sibHtml .= '<li><a href="' . esc_url(get_permalink($s)) . '">' . $e(nexv_sp_digits(trim(explode('|', html_entity_decode($s->post_title, ENT_QUOTES, 'UTF-8'))[0]))) . '</a></li>';
        $sibHtml .= '</ul>';
    }
    $links = '<p>📌 <a href="' . esc_url($i['url']) . '">خرید ' . $e($full) . '</a>';
    if ($i['hubModel'] !== '' && function_exists('nexv_hub_url')) {
        if ($i['hubPart'] !== '') $links .= ' — <a href="' . esc_url(nexv_hub_url($i['hubModel'], $i['hubPart'])) . '">لیست قیمت ' . $e($full) . '</a>';
        $links .= ' — <a href="' . esc_url(nexv_hub_url($i['hubModel'])) . '">قیمت همه‌ی قطعات ' . $e($dev) . '</a>';
    } elseif ($i['cat']) { $cl = get_term_link($i['cat']); if (!is_wp_error($cl)) $links .= ' — <a href="' . esc_url($cl) . '">همه‌ی قطعات ' . $e($dev) . '</a>'; }
    $links .= '</p>';
    $isOrig = in_array($i['part'], nexv_kx_orig(), true);
    $fitA = 'این قطعه فقط به ' . $dev . ($devEn !== '' ? ' (' . $devEn . ')' : '') . ' می‌خوره. مدلِ دقیقِ دستگاه رو از مسیرِ Settings > General > About ببینید و اگه مطمئن نیستید قبل از سفارش با ما هماهنگ کنید.';
    $faq = [];

    if ($topic === 'guide') {
        $title = 'راهنمای خرید و قیمت ' . $full . ' | ' . $en . ' Buying Guide';
        $slug = $i['dev'] . '-' . $alias . '-buying-guide';
        $intro = ["اگه می‌خواید <b>{$e($full)}</b> بخرید، این راهنما کمک می‌کنه نوعِ مناسب رو با قیمتِ درست انتخاب کنید.",
                  "خریدِ <b>{$e($full)}</b> با دونستنِ چند نکته‌ی ساده خیلی مطمئن‌تر می‌شه.",
                  "در این مطلب نکاتِ مهمِ خریدِ <b>{$e($pname)}</b> مخصوصِ <b>{$e($dev)}</b> رو کنارِ هم گذاشتیم."][$v];
        $tips = [$fitA];
        if ($optLine !== '') $tips[] = $optLine;
        if (!empty($P['causes'])) $tips[] = 'اگه قطعه‌ی قبلی زودتر از موعد خراب شده، علتش رو هم برطرف کنید (مثلاً: ' . $P['causes'][0] . ').';
        if ($needsOpen && !empty($P['steps'])) $tips[] = 'قطعه رو قبل از چسب‌کاری و بستنِ کاملِ دستگاه تست کنید. ' . $P['time'] . '.';
        $tips[] = 'از فروشنده‌ای بخرید که امکانِ تست و مشاوره‌ی قبل از خرید می‌ده.';
        $body = '<p>' . $intro . '</p><p>' . $e($P['role']) . '</p><p>' . $devLine . '</p>' . ($hub['intro'] !== '' ? '<p>' . $e($hub['intro']) . '</p>' : '')
            . ($P['q'] !== '' ? '<h2>' . ($isOrig ? 'انواع و کیفیت‌های ' . $e($full) : 'نکته‌ی انتخاب') . '</h2><p>' . $e($P['q']) . '</p>' : '')
            . '<h2>قبل از خرید به چه نکاتی دقت کنیم؟</h2>' . $ul($tips)
            . '<h2>قیمت ' . $e($full) . '</h2><p>' . $priceTxt . '؛ قیمتِ نهایی به نوع و کیفیتِ قطعه بستگی داره.</p>'
            . ($P['when'] !== '' ? '<h2>کی وقتِ تعویضه؟</h2><p>' . $e($P['when']) . '.</p>' : '');
        $excerpt = 'راهنمای خرید ' . $full . ': کارِ قطعه، انواع و کیفیت‌ها، نکات قبل از خرید و قیمت روز.';
        $kw = 'قیمت ' . $full;
        $faq[] = ['قیمت ' . $full . ' چقدر است؟', wp_strip_all_tags($priceTxt) . '.'];
        if ($P['q'] !== '') $faq[] = [$isOrig ? $full . ' اورجینال بخرم یا کپی؟' : 'هنگام خرید ' . $full . ' به چه نکته‌ای دقت کنم؟', $P['q']];
        $faq[] = ['این ' . $pname . ' به کدام مدل می‌خورد؟', $fitA];
        foreach (array_slice($hub['faq'], 0, 1) as $hq) $faq[] = [$hq[0], $hq[1]];
    } elseif ($topic === 'symptoms') {
        $title = 'علائم خرابی ' . $full . ' و زمان تعویض | ' . $en . ' Problems';
        $slug = $i['dev'] . '-' . $alias . '-symptoms';
        $intro = ["چطور بفهمیم <b>{$e($full)}</b> خراب شده؟ این نشانه‌ها رو یکی‌یکی بررسی کنید.",
                  "<b>{$e($pname)}</b> در <b>{$e($dev)}</b> هم مثلِ هر قطعه‌ی دیگه ممکنه خراب بشه؛ با شناختِ علائم، به‌موقع اقدام کنید تا خرابی به قطعه‌های دیگه نرسه.",
                  "اگه به خرابیِ <b>{$e($full)}</b> شک دارید، قبل از هر هزینه‌ای این مطلب رو بخونید."][$v];
        $body = '<p>' . $intro . '</p><p>' . $e($P['role']) . '</p><p>' . $devLine . '</p>'
            . '<h2>علائم خرابی ' . $e($full) . '</h2>' . $ul($P['sym'])
            . '<h2>چرا ' . $e($pname) . ' خراب می‌شود؟</h2>' . $ul($P['causes'])
            . '<h2>زمان تعویض</h2><p>' . $e($P['when']) . '.</p>'
            . ($P['risk'] !== '' ? '<h2>اگه تعویض رو عقب بندازیم چه می‌شه؟</h2><p>' . $e($P['risk']) . '</p>' : '')
            . ($P['care'] ? '<h2>چطور از خرابیِ دوباره جلوگیری کنیم؟</h2>' . $ul($P['care']) : '')
            . '<h2>قطعه‌ی جایگزین</h2><p>' . $priceTxt . '. ' . $e($P['time'] !== '' ? 'زمانِ تعویض: ' . $P['time'] . '.' : '') . '</p>';
        $excerpt = 'علائم خرابی ' . $full . '، علت‌های خرابی، زمان مناسب تعویض و قیمت قطعه‌ی جایگزین.';
        $kw = 'خرابی ' . $full;
        $faq[] = ['علائم خرابی ' . $full . ' چیست؟', implode('؛ ', $P['sym']) . '.'];
        $faq[] = [$full . ' چه زمانی باید عوض شود؟', $P['when'] . '.'];
        if ($P['risk'] !== '') $faq[] = ['اگر ' . $pname . 'ِ خراب را عوض نکنم چه می‌شود؟', $P['risk']];
    } elseif ($topic === 'original') {
        $title = $full . ' اورجینال یا کپی؟ مقایسه و قیمت | ' . $en . ' Original vs Copy';
        $slug = $i['dev'] . '-' . $alias . '-original-vs-copy';
        $intro = ['یکی از سؤال‌های همیشگی موقعِ تعمیرِ ' . $e($dev) . ' اینه که <b>' . $e($pname) . 'ِ اورجینال بخریم یا کپی؟</b>',
                  'تفاوتِ قیمتِ <b>' . $e($full) . '</b> اورجینال و کپی کم نیست؛ ولی آیا این تفاوت ارزشش رو داره؟',
                  'قبل از خریدِ <b>' . $e($full) . '</b> بهتره بدونید نسخه‌ی اورجینال و غیراصلی دقیقاً چه فرقی با هم دارن.'][$v];
        $body = '<p>' . $intro . '</p><p>' . $devLine . '</p>'
            . '<h2>' . ($isOrig ? 'تفاوت‌ها' : 'نکته‌های مهمِ انتخاب') . '</h2><p>' . $e($P['q']) . '</p>'
            . '<h2>کدوم رو انتخاب کنیم؟</h2><p>اگه ' . $noun . ' رو طولانی‌مدت نگه می‌دارید یا قصدِ فروش دارید، قطعه‌ی اورجینال ارزشِ دستگاه رو حفظ می‌کنه؛ برای بودجه‌ی محدود، گزینه‌های باکیفیتِ غیراصلی هم جواب می‌ده، به شرطی که از فروشنده‌ی مطمئن بخرید.</p>'
            . '<h2>چطور قطعه‌ی باکیفیت رو تشخیص بدیم؟</h2>' . $ul(['قطعه رو قبل از نصبِ نهایی روی دستگاه تست کنید', 'ظاهر، کانکتور و وزنِ قطعه رو با قطعه‌ی قبلی مقایسه کنید', 'قیمتِ خیلی پایین‌تر از بازار معمولاً نشونه‌ی کیفیتِ پایینه', 'از فروشنده درباره‌ی شرایطِ تعویض بپرسید'])
            . ($P['care'] ? '<h2>بعد از تعویض</h2>' . $ul($P['care']) : '')
            . '<h2>قیمت</h2><p>' . $priceTxt . '.</p>';
        $excerpt = 'مقایسه‌ی ' . $full . ' اورجینال و کپی: تفاوت کیفیت، دوام، روش تشخیص و قیمت.';
        $kw = $full . ' اورجینال';
        $faq[] = [$full . ' اورجینال بهتر است یا کپی؟', $P['q']];
        $faq[] = ['قیمت ' . $full . ' چقدر است؟', wp_strip_all_tags($priceTxt) . '.'];
        if ($i['family'] === 'iphone' && in_array($i['part'], ['battery', 'lcd', 'rear-camera', 'high-capacity-battery'], true))
            $faq[] = ['بعد از تعویضِ ' . $pname . ' پیامِ «Unknown Part» نمایش داده می‌شود؟', 'در آیفون‌های جدیدتر، بعد از تعویضِ بعضی قطعات مثلِ باتری، صفحه و دوربین، این پیام در تنظیمات دیده می‌شه. این پیام فقط جنبه‌ی اطلاع‌رسانی داره و روی کارکردِ قطعه‌ی سالم اثری نداره.'];
    } else {
        $title = 'آموزش تعویض ' . $full . '؛ مراحل، زمان و هزینه | ' . $en . ' Replacement';
        $slug = $i['dev'] . '-' . $alias . '-replacement';
        $intro = ["تعویضِ <b>{$e($full)}</b> چطور انجام می‌شه و چقدر زمان می‌بره؟ در این مطلب مراحلِ کار رو قدم‌به‌قدم مرور می‌کنیم.",
                  "اگه می‌خواید بدونید تعمیرکار برای تعویضِ <b>{$e($pname)}</b> روی <b>{$e($dev)}</b> چه کارهایی انجام می‌ده، این راهنما برای شماست.",
                  "قبل از سپردنِ <b>{$e($dev)}</b> به تعمیرکار برای تعویضِ <b>{$e($pname)}</b>، بهتره با مراحل و زمانِ کار آشنا باشید."][$v];
        $body = '<p>' . $intro . '</p><p>' . $devLine . '</p>'
            . '<h2>قبل از شروع</h2><p>زمانِ کار: ' . $e($P['time']) . '. ' . ($needsOpen ? 'باز کردنِ دستگاه ابزارِ دقیق و تجربه می‌خواد؛ قبلش از اطلاعات بکاپ بگیرید و اگه تجربه ندارید کار رو به تعمیرکارِ مطمئن بسپارید.' : 'این کار رو می‌تونید خودتون هم انجام بدید.') . '</p>'
            . '<h2>مراحل تعویض ' . $e($full) . '</h2>' . $ol($P['steps'])
            . ($P['care'] ? '<h2>بعد از تعویض</h2>' . $ul($P['care']) : '')
            . '<h2>هزینه‌ی تعویض</h2><p>' . $priceTxt . '.' . ($needsOpen ? ' اجرتِ نصب جدا از قیمتِ قطعه حساب می‌شه و به مدلِ دستگاه و تعمیرگاه بستگی داره.' : '') . '</p>'
            . ($P['when'] !== '' ? '<h2>چه زمانی باید عوض بشه؟</h2><p>' . $e($P['when']) . '.</p>' : '');
        $excerpt = 'آموزش تعویض ' . $full . ': مراحل قدم‌به‌قدم، زمان و سختی کار، نکات بعد از تعویض و هزینه.';
        $kw = 'تعویض ' . $full;
        $faq[] = ['تعویض ' . $full . ' چقدر زمان می‌برد؟', $P['time'] . '.'];
        $faq[] = ['می‌توانم ' . $full . ' را خودم عوض کنم؟', $needsOpen ? 'مراحلِ کلی: ' . implode('؛ ', array_slice($P['steps'], 0, 3)) . ' و ... . این کار ابزارِ دقیق و تجربه می‌خواد؛ اگه مطمئن نیستید به تعمیرکار بسپارید.' : 'بله؛ ' . implode('؛ ', array_slice($P['steps'], 0, 3)) . '.'];
        if ($needsOpen && $i['family'] !== '') $faq[] = ['بعد از تعویض، دستگاه ضدِآب می‌ماند؟', 'با باز شدنِ دستگاه چسبِ آب‌بندیِ کارخانه از بین می‌ره. اگه چسبِ دورِ صفحه با نوعِ نو جایگزین بشه، مقاومت تا حدِ زیادی برمی‌گرده ولی دیگه مثلِ روزِ اول تضمینی نیست.'];
    }
    $body .= '<h2>پرسش‌های پرتکرار</h2>';
    foreach ($faq as $f) $body .= '<h3>' . $e($f[0]) . '</h3><p>' . $e($f[1]) . '</p>';
    $body .= $sibHtml . $links;
    $relIds = [(int) $pid];
    foreach (array_slice($sib, 0, 7) as $sp) $relIds[] = (int) $sp->ID;
    return ['key' => $genKey, 'title' => $title, 'slug' => sanitize_title($slug), 'excerpt' => $excerpt, 'kw' => $kw, 'body' => $body, 'faq' => $faq, 'dev' => $i['dev'], 'alias' => $alias, 'ids' => $relIds];
}
function nexv_art_save_meta($id, $a) {
    update_post_meta($id, '_nexv_gen_key', $a['key']);
    update_post_meta($id, '_nexv_gen_v', NEXV_ART_VER);
    update_post_meta($id, '_nexv_faq', wp_slash(wp_json_encode($a['faq'], JSON_UNESCAPED_UNICODE)));
    /* «محصولاتِ مرتبط» زیرِ مقاله: خودِ همین محصول + چند قطعه‌ی دیگه‌ی همون دستگاه (ids)؛ models/parts برای «مقاله‌های مرتبط» */
    $hubParts = function_exists('nexv_hub_parts') ? nexv_hub_parts() : [];
    update_post_meta($id, '_nexv_rel', wp_json_encode(['models' => [$a['dev']], 'parts' => isset($hubParts[$a['alias']]) ? [$a['alias']] : [], 'ids' => $a['ids']]));
    nexv_art_seo_meta($id, $a['title'], $a['excerpt'], $a['kw']);
}
function nexv_art_generate_one($pid, $topic) {
    $a = nexv_art_build($pid, $topic);
    if (!$a || $a['slug'] === '') return false;
    global $wpdb;
    if ($wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_nexv_gen_key' AND meta_value = %s LIMIT 1", $a['key']))) return false;
    if (get_page_by_path($a['slug'], OBJECT, 'nexv_article')) return false;
    $id = wp_insert_post(['post_type' => 'nexv_article', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => wp_slash($a['body'])]);
    if (!$id || is_wp_error($id)) return false;
    nexv_art_save_meta($id, $a);
    return true;
}
/* مقاله‌های کوتاهِ نسخه‌ی قبل: همون نشانی، متنِ جدید */
function nexv_art_upgrade_batch($n = 40) {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare("SELECT k.post_id, k.meta_value AS gk FROM {$wpdb->postmeta} k
        JOIN {$wpdb->posts} p ON p.ID = k.post_id AND p.post_type = 'nexv_article' AND p.post_status = 'publish'
        LEFT JOIN {$wpdb->postmeta} v ON v.post_id = k.post_id AND v.meta_key = '_nexv_gen_v'
        WHERE k.meta_key = '_nexv_gen_key' AND v.meta_id IS NULL LIMIT %d", $n));
    $done = 0;
    foreach ((array) $rows as $r) {
        $id = (int) $r->post_id;
        update_post_meta($id, '_nexv_gen_v', NEXV_ART_VER);   /* حتی اگه نشه ساخت، دوباره سراغش نمیایم */
        $bits = explode(':', (string) $r->gk);
        if (count($bits) !== 3) continue;
        /* محصولِ همین «دستگاه + قطعه»: اسلاگ = دستگاه-قطعه (نامِ قطعه در seo-hubs ممکنه فرق کنه: display ← lcd) */
        $pid = 0;
        foreach (nexv_kx() as $part => $P) {
            if ($part !== $bits[1] && $P['hub'] !== $bits[1]) continue;
            $p = get_page_by_path($bits[0] . '-' . $part, OBJECT, 'nexv_product');
            if ($p && $p->post_status === 'publish') { $pid = (int) $p->ID; break; }
        }
        $a = $pid ? nexv_art_build($pid, $bits[2]) : null;
        if (!$a || $a['key'] !== $r->gk) continue;
        wp_update_post(['ID' => $id, 'post_name' => get_post_field('post_name', $id), 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => wp_slash($a['body'])]);
        nexv_art_save_meta($id, $a);
        $done++;
    }
    return ['found' => count((array) $rows), 'done' => $done];
}
function nexv_art_count() { return (int) (wp_count_posts('nexv_article')->publish ?? 0); }
function nexv_art_run_batch($n = NEXV_ART_DAILY) {
    if (get_transient('nexv_art_lock')) return 0;
    set_transient('nexv_art_lock', 1, 900);
    @set_time_limit(600);
    global $wpdb;
    $have = array_flip((array) $wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_nexv_gen_key'"));
    $queue = nexv_art_queue();
    $made = 0; $tries = 0;
    foreach ($queue as $c) {
        if ($made >= $n || $tries >= $n * 8) break;
        if (isset($have[$c[4] . ':' . nexv_art_alias($c[5]) . ':' . $c[7]])) continue;
        $tries++;
        if (nexv_art_generate_one($c[6], $c[7])) $made++;
    }
    update_option('nexv_art_last', ['date' => (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d'), 'made' => $made, 'total' => count($queue), 'have' => count($have) + $made, 'count' => nexv_art_count()], false);
    if ($made && function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['articles']);
    delete_transient('nexv_art_lock');
    return $made;
}
function nexv_art_next_16() {
    $d = new DateTime('today 16:00', new DateTimeZone('Asia/Tehran'));
    if ($d->getTimestamp() <= time()) $d->modify('+1 day');
    return $d->getTimestamp();
}
add_action('init', function () { if (!wp_next_scheduled('nexv_art_daily')) wp_schedule_event(nexv_art_next_16(), 'daily', 'nexv_art_daily'); });
add_action('nexv_art_daily', function () { nexv_art_run_batch(); });
add_action('shutdown', function () {
    if (get_transient('nexv_art_lock') || get_transient('nexv_art_tried')) return;
    $now = new DateTime('now', new DateTimeZone('Asia/Tehran'));
    /* ۱) به‌روزرسانیِ مقاله‌های نسخه‌ی قبل  ۲) رسوندنِ تعداد به NEXV_ART_TARGET  ۳) سهمِ روزانه بعد از ساعتِ ۱۶ */
    $upgrade = get_option('nexv_art_upgrade_v2') !== 'done';
    $boost = !$upgrade && get_option('nexv_art_boost_v2') !== 'done';
    if (!$upgrade && !$boost) {
        if ((int) $now->format('G') < 16) return;
        $last = (array) get_option('nexv_art_last', []);
        if (($last['date'] ?? '') === $now->format('Y-m-d')) return;
    }
    set_transient('nexv_art_tried', 1, ($upgrade || $boost) ? 90 : 600);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (!is_admin()) return;
    @ignore_user_abort(true);
    if ($upgrade) {
        @set_time_limit(300);
        $r = nexv_art_upgrade_batch(40);
        if (!$r['found']) update_option('nexv_art_upgrade_v2', 'done', false);
        if (function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['articles']);
    } elseif ($boost) {
        $left = NEXV_ART_TARGET - nexv_art_count();
        if ($left <= 0 || !nexv_art_run_batch(min(40, $left))) update_option('nexv_art_boost_v2', 'done', false);
    } else {
        nexv_art_run_batch();
    }
}, 998);

/* =========================================================================
 * کارتِ محصول دقیقاً مثلِ صفحه‌ی اصلی (برای «محصولاتِ مرتبط» زیرِ مقاله):
 * CSS کارت‌ها (همه‌ی قانون‌های .card/.grid/... حتی داخلِ @media و حالتِ شب) و تابع‌های JS
 * (cardHtml، badgesHtml، icon، fmt و ...) مستقیم از site.html برداشته می‌شن؛ پس هر تغییری
 * در کارتِ صفحه‌ی اصلی، خودکار اینجا هم اعمال می‌شه. داده‌ی محصول‌ها هم همون لیستِ کش‌شده‌ی API.
 * ========================================================================= */
function nexv_css_pick($css, $re) {
    $out = ''; $i = 0; $n = strlen($css);
    while ($i < $n) {
        $o = strpos($css, '{', $i); if ($o === false) break;
        $sel = trim(substr($css, $i, $o - $i));
        $sel = trim(preg_replace('#/\*.*?\*/#s', '', $sel));
        $d = 1; $j = $o + 1;
        while ($j < $n && $d > 0) { if ($css[$j] === '{') $d++; elseif ($css[$j] === '}') $d--; $j++; }
        $body = substr($css, $o + 1, $j - $o - 2);
        if (stripos($sel, '@media') === 0 || stripos($sel, '@supports') === 0) {
            $inner = nexv_css_pick($body, $re);
            if ($inner !== '') $out .= $sel . '{' . $inner . "}\n";
        } elseif ($sel !== '' && $sel[0] !== '@' && preg_match($re, $sel)) {
            $out .= $sel . '{' . $body . "}\n";
        }
        $i = $j;
    }
    return $out;
}
function nexv_js_pick($h, $name) {
    foreach (["\nfunction $name(", "\nconst $name ="] as $k) {
        $a = strpos($h, $k); if ($a === false) continue;
        $a++;
        if (strpos($k, 'function') === 1) {
            $o = strpos($h, '{', $a); $d = 1; $j = $o + 1; $n = strlen($h);
            while ($j < $n && $d > 0) { if ($h[$j] === '{') $d++; elseif ($h[$j] === '}') $d--; $j++; }
            return substr($h, $a, $j - $a) . "\n";
        }
        $eq = strpos($h, '=', $a); $rest = ltrim(substr($h, $eq + 1));
        if ($rest !== '' && $rest[0] === '{') {
            $o = strpos($h, '{', $eq); $d = 1; $j = $o + 1; $n = strlen($h);
            while ($j < $n && $d > 0) { if ($h[$j] === '{') $d++; elseif ($h[$j] === '}') $d--; $j++; }
            return substr($h, $a, $j - $a) . ";\n";
        }
        $e = strpos($h, ";\n", $a);
        return substr($h, $a, $e - $a + 1) . "\n";
    }
    return '';
}
function nexv_home_card_kit() {
    static $kit = null;
    if ($kit !== null) return $kit;
    $f = get_template_directory() . '/site.html';
    $key = 'nexv_card_kit_' . (int) @filemtime($f) . '_' . (int) @filemtime(__FILE__);
    $kit = get_transient($key);
    if (is_array($kit)) return $kit;
    $h = (string) @file_get_contents($f);
    $css = '';
    if (preg_match_all('#<style[^>]*>(.*?)</style>#s', $h, $m)) {
        $css = nexv_css_pick(implode("\n", $m[1]), '/\.(card|grid\b|price|add-btn|cv-row|cv-chip|cv-more|spec\b|reveal|nexv-call-price)/');
    }
    $js = '';
    foreach (['escHtml', 'badgesHtml', 'ICONS', 'icon', 'fmt', 'cardVariantsHtml', 'minVariantPrice', 'priceRange', 'brandCardColor', 'CONTACT_PHONE', 'CALL_PRICE_HTML', 'cardHtml'] as $nm) $js .= nexv_js_pick($h, $nm);
    $kit = ['css' => $css, 'js' => $js];
    set_transient($key, $kit, WEEK_IN_SECONDS);
    return $kit;
}
/* داده‌ی چند محصول با همون شکلِ API، مستقیم از متاها (فقط همین چند تا؛ قبلاً کلِ لیستِ چند هزارتاییِ محصولات
   برای هر مقاله خونده می‌شد) */
function nexv_art_items($ids) {
    if (!$ids) return [];
    $out = [];
    foreach ($ids as $id) {
        $id = (int) $id;
        if (get_post_type($id) !== 'nexv_product' || get_post_status($id) !== 'publish') continue;
        $g = function_exists('nexv_gallery_urls') ? array_values(array_filter((array) nexv_gallery_urls($id))) : [];
        $img = $g ? $g[0] : get_the_post_thumbnail_url($id, 'medium');
        $thumb = function_exists('nexv_card_thumb_url') ? nexv_card_thumb_url($id) : '';
        $badge = (string) get_post_meta($id, '_nexv_badge', true);
        $vp = function_exists('nexv_variant_prices') ? nexv_variant_prices($id) : [];
        $vg = json_decode((string) get_post_meta($id, '_nexv_variant_groups', true), true);
        $csv = function ($k) use ($id) { return array_values(array_filter(array_map('trim', explode(',', (string) get_post_meta($id, $k, true))))); };
        $out[] = ['id' => (string) $id, 'title' => get_the_title($id), 'spec' => (string) get_post_meta($id, '_nexv_spec', true),
            'price' => (int) get_post_meta($id, '_nexv_price', true), 'color' => (string) get_post_meta($id, '_nexv_color', true) ?: '#9b30ff',
            'ic' => get_post_meta($id, '_nexv_icon', true) ?: 'disc',
            'badges' => $badge !== '' ? array_values(array_filter(array_map('trim', explode('|', $badge)), 'strlen')) : [],
            'url' => get_permalink($id), 'image' => $img ?: null, 'thumb' => ($thumb ?: $img) ?: null,
            'variantPrices' => $vp ? $vp : (object) [], 'variantGroups' => is_array($vg) ? $vg : [],
            'colors' => $csv('_nexv_colors'), 'storages' => $csv('_nexv_storages')];
    }
    return $out;
}
function nexv_art_related_cards_html($ids, $title = 'محصولاتِ مرتبط با این مقاله') {
    $items = nexv_art_items($ids);
    if (!$items) return '';
    $kit = nexv_home_card_kit();
    $phone = (string) get_theme_mod('nexv_contact_phone', '');
    /* همون ریستِ پایه‌ی صفحه‌ی اصلی (فقط داخلِ این بخش) تا کارت‌ها دقیقاً یکی بشن */
    $reset = '.art-rel,.art-rel *,.art-rel *::before,.art-rel *::after{box-sizing:border-box;margin:0;padding:0}.art-rel a{color:inherit;text-decoration:none}'
        . '.art-rel button{font-family:inherit;cursor:pointer;border:none}.art-rel img,.art-rel svg{display:block}.art-rel{font-family:Vazirmatn,Tahoma,sans-serif}';
    return '<style>' . $reset . $kit['css'] . '.art-rel{max-width:760px;margin:26px auto 0}.art-rel h2{font-size:17px;margin:0 2px 12px !important;font-weight:800}'
        . '.art-rel .grid{grid-template-columns:repeat(auto-fill,minmax(200px,1fr))}@media (max-width:520px){.art-rel .grid{grid-template-columns:repeat(2,1fr)}}.art-rel .card{cursor:pointer}</style>'
        . '<section class="art-rel"><h2>' . esc_html($title) . '</h2><div class="grid" id="artRelGrid"></div></section>'
        . '<script>(function(){window.NEXV_CONTACT_PHONE=' . wp_json_encode($phone) . ';' . $kit['js']
        . 'var items=' . wp_json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';'
        . 'items=items.map(function(p){p=Object.assign({badges:[],variantPrices:{},variantGroups:[],colors:[],storages:[]},p);p.price=Number(p.price)||0;'
        . 'if(typeof brandCardColor==="function")p.color=brandCardColor(p.color);if(!p.badges.length&&p.badge)p.badges=[p.badge];return p;});'
        . 'var g=document.getElementById("artRelGrid");g.innerHTML=items.map(cardHtml).join("");'
        . 'g.addEventListener("click",function(e){if(e.target.closest("a[href^=\'tel:\']"))return;var c=e.target.closest(".card");if(c&&c.dataset.url)location.href=c.dataset.url;});'
        . '})();</script>';
}
