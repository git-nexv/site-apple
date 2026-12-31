<?php
if (!defined('ABSPATH')) { exit; }

/**
 * سئوی صفحه‌ی تک‌تکِ محصولات (آذر ۱۴۰۵) — همه در لحظه‌ی نمایش ساخته می‌شه، پس بدونِ هیچ تغییری در
 * پایگاه‌داده و بدونِ عوض شدنِ هیچ URL، روی همه‌ی محصولاتِ فعلی و آینده اعمال می‌شه:
 *  ۱) عنوان و توضیحِ سئوی یکتا برای محصولاتی که در Rank Math چیزی ندارن (نوشته‌ی دستیِ مالک دست نمی‌خوره).
 *  ۲) تگ‌های شبکه‌های اجتماعیِ درست (og:type=product، عکس) و یک <title> به‌جای دو تا.
 *  ۳) اسکیما: Product (+ دستگاهِ سازگار، قیمت اگه باشه)، BreadcrumbList و FAQPage.
 *  ۴) محتوای یکتای هر محصول زیرِ توضیحات (هم برای مشتری، هم برای گوگل): جدولِ مشخصات و سازگاری،
 *     کارِ قطعه، علائمِ خرابی، زمانِ تعویض، نگهداری، پرسش‌های پرتکرار و لینک به قطعه‌های دیگه‌ی همون دستگاه،
 *     همین قطعه برای مدل‌های دیگه، مقاله‌های مرتبط و لیستِ قیمت.
 *  ۵) عنوان/توضیحِ بهتر برای صفحه‌های دسته.
 * نوعِ قطعه و دستگاه از اسلاگِ محصول («iphone-13» + «battery») و عنوانش تشخیص داده می‌شه (seo-knowledge.php).
 */

function nexv_sp_digits($s) { return strtr((string) $s, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']); }
/* ارقامِ فارسی برای متن، ولی کدهای چسبیده به حروفِ لاتین (M3، A17، 5G) دست نمی‌خورن */
function nexv_sp_title_digits($s) { return preg_replace_callback('/(?<![A-Za-z])\d+(?![A-Za-z\d])/', function ($m) { return nexv_sp_digits($m[0]); }, (string) $s); }
function nexv_sp_site() { return 'ایکس اپل'; }
function nexv_sp_num($n) { return str_replace(',', '٬', nexv_sp_digits(number_format((int) $n))); }
function nexv_sp_money($n) { return nexv_sp_num($n) . ' تومان'; }
function nexv_sp_price($pid) {
    if (function_exists('nexv_art_price')) return (int) nexv_art_price($pid);
    return (int) get_post_meta($pid, '_nexv_price', true);
}
/* قطعه‌هایی که «اورجینال یا کپی؟» براشون معنی داره */
function nexv_kx_orig() {
    return ['battery', 'lcd', 'back-glass', 'housing', 'rear-camera', 'front-camera', 'charging-port-flex', 'loudspeaker', 'earpiece-speaker', 'taptic-engine',
            'power-volume-flex', 'wireless-charging-flex', 'speaker', 'rear-camera-lens-glass', 'side-button-digital-crown-flex', 'high-capacity-battery'];
}

/* اطلاعاتِ پایه‌ی یک محصول (در هر درخواست یک‌بار حساب می‌شه) */
function nexv_sp_info($pid) {
    static $cache = [];
    $pid = (int) $pid;
    if (isset($cache[$pid])) return $cache[$pid];
    $title = html_entity_decode((string) get_the_title($pid), ENT_QUOTES, 'UTF-8');
    $bits = array_map('trim', explode('|', $title, 2));
    $slug = (string) get_post_field('post_name', $pid);
    $i = ['id' => $pid, 'title' => $title, 'fa' => nexv_sp_title_digits($bits[0]), 'en' => $bits[1] ?? '', 'url' => get_permalink($pid), 'slug' => $slug,
          'part' => '', 'P' => null, 'dev' => '', 'devFa' => '', 'devEn' => '', 'pname' => '', 'family' => '', 'specs' => null, 'cat' => null,
          'price' => nexv_sp_price($pid), 'short' => ''];
    if (function_exists('nexv_kx')) foreach (nexv_kx_suffixes() as $s) {
        if (strlen($slug) > strlen($s) + 1 && substr($slug, -strlen($s) - 1) === '-' . $s) { $i['part'] = $s; $i['P'] = nexv_kx()[$s]; $i['dev'] = substr($slug, 0, -strlen($s) - 1); break; }
    }
    if ($i['P']) {
        /* «باتری آیفون ۱۳» ← قطعه «باتری» + دستگاه «آیفون ۱۳» */
        $pre = $i['P']['pre'];
        usort($pre, function ($a, $b) { return mb_strlen($b) <=> mb_strlen($a); });
        $norm = function ($s) { return str_replace("\u{200C}", ' ', nexv_sp_digits($s)); };
        foreach ($pre as $p) {
            if (mb_strpos($norm($i['fa']), $norm($p) . ' ') === 0) { $i['pname'] = $p; $i['devFa'] = trim(mb_substr($i['fa'], mb_strlen($p))); break; }
        }
        if ($i['pname'] === '') $i['pname'] = $i['P']['fa'];
        /* «iPhone 13 Battery» ← «iPhone 13» */
        $en = $i['en'];
        foreach (array_merge([$i['P']['en']], ['Power Flex', 'Power & Volume Flex', 'Display (LCD)']) as $pe) {
            if ($en !== '' && strlen($en) > strlen($pe) && strcasecmp(substr($en, -strlen($pe)), $pe) === 0) { $i['devEn'] = trim(substr($en, 0, -strlen($pe))); break; }
        }
        $specs = function_exists('nexv_dev_specs') ? nexv_dev_specs() : [];
        if (isset($specs[$i['dev']])) $i['specs'] = $specs[$i['dev']];
    }
    $i['short'] = trim(nexv_sp_clean(wp_strip_all_tags((string) get_post_meta($pid, '_nexv_short_desc', true)), $i));
    $i['family'] = strpos($slug, 'apple-watch') === 0 ? 'watch' : (strpos($slug, 'ipad') === 0 ? 'ipad' : (strpos($slug, 'iphone') === 0 ? 'iphone' : ''));
    $i['full'] = $i['fa'];
    /* عمیق‌ترین دسته */
    $cats = get_the_terms($pid, 'nexv_cat');
    if ($cats && !is_wp_error($cats)) {
        $best = null; $depth = -1;
        foreach ($cats as $c) { $d = count(get_ancestors($c->term_id, 'nexv_cat')); if ($d > $depth) { $depth = $d; $best = $c; } }
        $i['cat'] = $best;
    }
    $split = function ($k) use ($pid) { return array_values(array_filter(array_map('trim', explode(',', (string) get_post_meta($pid, $k, true))))); };
    $i['colors'] = $split('_nexv_colors'); $i['storages'] = $split('_nexv_storages');
    $groups = json_decode((string) get_post_meta($pid, '_nexv_variant_groups', true), true);
    $i['groups'] = is_array($groups) ? $groups : [];
    $i['hubModel'] = ($i['dev'] !== '' && function_exists('nexv_hub_models') && isset(nexv_hub_models()[$i['dev']])) ? $i['dev'] : '';
    $i['hubPart'] = ($i['P'] && $i['P']['hub'] !== '') ? $i['P']['hub'] : '';
    return $cache[$pid] = $i;
}

/* ---------- ۱) عنوان و توضیحِ سئو ---------- */
function nexv_sp_seo_title($pid) {
    if (trim((string) get_post_meta($pid, 'rank_math_title', true)) !== '') return '';
    $i = nexv_sp_info($pid);
    if (preg_match('/^جعبه آیفون/u', $i['full'])) {
        return 'قیمت ' . $i['full'] . ' | خرید کارتن بدون گوشی | ' . nexv_sp_site();
    }
    $t = 'خرید و قیمت ' . $i['full'];
    /* «(iPhone 13)» فقط وقتی خودِ نامِ انگلیسی پرانتز نداره («iPad Air (5th Gen)» دو پرانتزِ تودرتو می‌شد) */
    $withEn = ($i['devEn'] !== '' && strpos($i['devEn'], '(') === false) ? $t . ' (' . $i['devEn'] . ')' : $t;
    return (mb_strlen($withEn) <= 62 ? $withEn : $t) . ' | ' . nexv_sp_site();
}
function nexv_sp_seo_desc($pid) {
    if (trim((string) get_post_meta($pid, 'rank_math_description', true)) !== '') return '';
    $i = nexv_sp_info($pid);
    if (preg_match('/^جعبه آیفون/u', $i['full'])) {
        return 'خرید ' . $i['full'] . ' بدون گوشی. برای استعلام قیمت کارتن، وضعیت ظاهری، وجود لیبل و محتویات داخل جعبه با ایکس اپل تماس بگیرید.';
    }
    $P = $i['P'];
    $d = 'خرید ' . $i['full'] . ($i['devEn'] !== '' ? (strpos($i['devEn'], '(') === false ? ' (' . $i['devEn'] . ')' : '، ' . $i['devEn']) : '');
    if ($P && !empty($P['sym'])) $d .= ' برای رفعِ مشکلِ «' . $P['sym'][0] . '»';
    $d .= $i['price'] > 0 ? '؛ قیمت از ' . nexv_sp_money($i['price']) : '؛ استعلامِ قیمتِ روز';
    $tail = '، تست‌شده، با ارسالِ سریع به سراسرِ ایران و مشاوره‌ی رایگان از ' . nexv_sp_site() . '.';
    if (mb_strlen($d . $tail) > 160) $tail = '، ارسالِ سریع و مشاوره‌ی رایگان از ' . nexv_sp_site() . '.';
    $d .= $tail;
    return mb_strlen($d) > 160 ? mb_substr($d, 0, 157) . '…' : $d;
}
add_filter('rank_math/frontend/title', function ($t) {
    if (function_exists('is_singular') && is_singular('nexv_product')) { $g = nexv_sp_seo_title(get_queried_object_id()); return $g !== '' ? $g : $t; }
    if (function_exists('is_tax') && is_tax('nexv_cat')) { $g = nexv_sp_cat_title(get_queried_object()); return $g !== '' ? $g : $t; }
    return $t;
}, 110);
add_filter('rank_math/frontend/description', function ($d) {
    if (function_exists('is_singular') && is_singular('nexv_product')) { $g = nexv_sp_seo_desc(get_queried_object_id()); return $g !== '' ? $g : $d; }
    if (function_exists('is_tax') && is_tax('nexv_cat') && trim((string) $d) === '') return nexv_sp_cat_desc(get_queried_object());
    return $d;
}, 110);

/* نامِ خوانای یک دسته از روی مسیرش: «آیفون › قطعات آیفون › سری 13 › آیفون 13» ← «قطعات آیفون ۱۳» */
function nexv_sp_cat_label($term) {
    $chain = [];
    foreach (array_reverse(get_ancestors($term->term_id, 'nexv_cat')) as $aid) { $t = get_term($aid, 'nexv_cat'); if ($t && !is_wp_error($t)) $chain[] = $t->name; }
    $chain[] = $term->name;
    $root = $chain[0];
    $pi = -1;
    foreach ($chain as $n => $name) if (mb_strpos($name, 'قطعات') === 0) { $pi = $n; break; }
    if ($pi < 0) return ['label' => nexv_sp_digits($term->name), 'parts' => false, 'root' => $root];
    $rest = array_slice($chain, $pi + 1);
    if (!$rest) return ['label' => nexv_sp_digits($chain[$pi]), 'parts' => true, 'root' => $root, 'top' => true];
    $leaf = end($rest);
    /* برگ اگه خودش نامِ دستگاه رو داره («آیفون 13») کافیه؛ وگرنه «اپل واچ سری 9 ۴۵ میلی‌متر» */
    $joined = implode(' ', $rest);
    $dev = mb_strpos($leaf, $root) !== false ? $leaf : (mb_strpos($joined, $root) !== false ? $joined : trim($root . ' ' . $joined));   /* «آیپد پرو ۱۳ اینچ نسل ۸»، نه «آیپد آیپد پرو …» */
    return ['label' => 'قطعات ' . nexv_sp_digits($dev), 'parts' => true, 'root' => $root];
}
function nexv_sp_cat_title($term) {
    if (!$term || is_wp_error($term)) return '';
    if (trim((string) get_term_meta($term->term_id, 'nexv_seo_title', true)) !== '') return '';
    $l = nexv_sp_cat_label($term);
    return ($l['parts'] ? $l['label'] . ' | قیمت روز باتری، ال سی دی، دوربین و ...' : 'خرید ' . $l['label'] . ' | قیمت روز') . ' | ' . nexv_sp_site();
}
function nexv_sp_cat_desc($term) {
    if (!$term || is_wp_error($term)) return '';
    $own = trim((string) get_term_meta($term->term_id, 'nexv_seo_desc', true)) ?: trim(wp_strip_all_tags((string) $term->description));
    if ($own !== '') return $own;
    $l = nexv_sp_cat_label($term);
    $n = (int) $term->count;
    if ($l['parts']) return 'خرید ' . $l['label'] . ($n > 0 ? ' (' . nexv_sp_digits($n) . ' محصول)' : '') . '؛ باتری، ال سی دی، دوربین، فلت شارژ، اسپیکر، قاب و سایر قطعات با قیمتِ روز، تست‌شده، ارسالِ سریع به سراسرِ ایران و مشاوره‌ی رایگان از ' . nexv_sp_site() . '.';
    return 'خرید ' . $l['label'] . ' از فروشگاهِ ' . nexv_sp_site() . ' با قیمتِ روز، ضمانتِ اصالت، ارسالِ سریع به سراسرِ ایران و مشاوره‌ی رایگانِ قبل از خرید.';
}

/* سرتیتر و مسیرِ راهنمای صفحه‌ی دسته (هم برای مشتری در site.html، هم در HTMLِ خزنده) */
function nexv_sp_cat_head($term) {
    if (!$term || is_wp_error($term)) return null;
    $crumbs = [['name' => 'صفحه اصلی', 'url' => home_url('/')]];
    foreach (array_reverse(get_ancestors($term->term_id, 'nexv_cat')) as $aid) {
        $t = get_term($aid, 'nexv_cat');
        if ($t && !is_wp_error($t)) { $l = get_term_link($t); $crumbs[] = ['name' => $t->name, 'url' => is_wp_error($l) ? '' : $l]; }
    }
    $self = get_term_link($term);
    $crumbs[] = ['name' => $term->name, 'url' => is_wp_error($self) ? '' : $self];
    return ['h1' => nexv_sp_cat_label($term)['label'], 'crumbs' => $crumbs, 'desc' => nexv_sp_cat_desc($term)];
}

/* ---------- ۲) سرِ صفحه: og درست، عکس ---------- */
function nexv_sp_head_fix($head, $pid = 0) {
    if (!$pid) {
        if (function_exists('is_tax') && is_tax('nexv_cat')) $head = preg_replace('#(<meta property="og:type" content=")article(")#', '$1website$2', $head);
        return $head;
    }
    $i = nexv_sp_info($pid);
    $head = preg_replace('#(<meta property="og:type" content=")[^"]*(")#', '$1product$2', $head);
    if (stripos($head, 'og:type') === false) $head .= '<meta property="og:type" content="product">';
    if (stripos($head, 'og:title') === false) $head .= '<meta property="og:title" content="' . esc_attr($i['full']) . '">';
    if (stripos($head, 'og:image') === false) {
        $imgs = function_exists('nexv_gallery_urls') ? array_values(array_filter((array) nexv_gallery_urls($pid))) : [];
        $img = $imgs ? $imgs[0] : (function_exists('nexv_logo_url') ? nexv_logo_url() : '');
        if ($img) {
            $head .= '<meta property="og:image" content="' . esc_url($img) . '"><meta name="twitter:image" content="' . esc_url($img) . '">';
            if (stripos($head, 'twitter:card') === false) $head .= '<meta name="twitter:card" content="' . ($imgs ? 'summary_large_image' : 'summary') . '">';
            elseif (!$imgs) $head = preg_replace('#(<meta name="twitter:card" content=")[^"]*(")#', '$1summary$2', $head);   /* لوگو مربعیه، نه عکسِ بزرگ */
        }
    }
    if ($i['price'] > 0) $head .= '<meta property="product:price:amount" content="' . (int) ($i['price'] * 10) . '"><meta property="product:price:currency" content="IRR"><meta property="product:brand" content="Apple">';
    return $head;
}

/* متنِ اختصاصیِ «مدل + قطعه» از seo-hubs (مثلاً ظرفیتِ باتریِ همون مدل) */
function nexv_sp_hub_copy($i) {
    if ($i['hubModel'] === '' || $i['hubPart'] === '' || !function_exists('nexv_hub_part_copy')) return ['intro' => '', 'faq' => []];
    $c = (array) nexv_hub_part_copy($i['hubPart'], nexv_hub_models()[$i['hubModel']]);
    return ['intro' => (string) ($c['intro'] ?? ''), 'faq' => (array) ($c['faq'] ?? [])];
}

/* ---------- پرسش‌های پرتکرارِ هر محصول ---------- */
function nexv_sp_faq($pid) {
    $i = nexv_sp_info($pid);
    $n = $i['full'];
    $P = $i['P'];
    $faq = [];
    /* فقط برای خودِ قطعه‌ی اصلی (lcd/battery/…)، نه چسب و لوازمِ جانبیِ همون گروه */
    if ($P && in_array($i['part'], ['battery', 'lcd', 'back-glass', 'rear-camera', 'front-camera', 'face-id-flex', 'charging-port-flex', 'housing', 'motherboard'], true))
        foreach (nexv_sp_hub_copy($i)['faq'] as $q) if (!empty($q[0]) && !empty($q[1])) $faq[] = [$q[0], $q[1]];
    if ($P && !empty($P['sym'])) $faq[] = ['علائم خرابی ' . $n . ' چیست؟', 'نشانه‌های رایج: ' . implode('؛ ', $P['sym']) . '.'];
    $hasHub = count($faq) > 0;   /* پرسش‌های seo-hubs خودشون «چه زمانی عوض کنم» رو دارن */
    if ($P && $P['when'] !== '' && !$hasHub) $faq[] = [$n . ' چه زمانی باید عوض شود؟', $P['when'] . '.'];
    if ($P && $P['q'] !== '') $faq[] = [in_array($i['part'], nexv_kx_orig(), true) ? $n . ' اورجینال بخرم یا کپی؟' : 'هنگام خرید ' . $n . ' به چه نکته‌ای دقت کنم؟', $P['q']];
    if ($i['devFa'] !== '') $faq[] = ['این ' . $i['pname'] . ' به کدام مدل می‌خورد؟', 'این قطعه مخصوصِ ' . $i['devFa'] . ($i['devEn'] !== '' ? ' (' . $i['devEn'] . ')' : '') . ' است و با مدل‌های دیگه، حتی هم‌اندازه، جابه‌جا نمی‌شه. مدلِ دقیقِ دستگاه رو از مسیرِ Settings > General > About ببینید؛ اگه مطمئن نیستید، قبل از سفارش با ما هماهنگ کنید.'];
    $faq[] = ['قیمت ' . $n . ' چقدر است؟', $i['price'] > 0
        ? 'قیمتِ ' . $n . ' در ' . nexv_sp_site() . ' از ' . nexv_sp_money($i['price']) . ' شروع می‌شه و بسته به گزینه‌ی انتخابی فرق می‌کنه.'
        : 'قیمتِ قطعات با نرخِ ارز تغییر می‌کنه؛ برای قیمتِ دقیقِ امروزِ ' . $n . ' از طریقِ تماس یا واتساپ استعلام بگیرید.'];
    if ($P && $P['time'] !== '') $faq[] = ['تعویض ' . $n . ' چقدر زمان می‌برد؟', $P['time'] . '.'];
    return array_slice($faq, 0, 8);
}

/* مقاله‌های خودکارِ همین «دستگاه + قطعه» */
function nexv_sp_articles($i, $limit = 6) {
    if ($i['dev'] === '' || $i['part'] === '') return [];
    global $wpdb;
    $alias = $i['hubPart'] !== '' ? $i['hubPart'] : $i['part'];
    $like = $wpdb->esc_like($i['dev'] . ':' . $alias . ':') . '%';
    $ids = $wpdb->get_col($wpdb->prepare("SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
        WHERE m.meta_key = '_nexv_gen_key' AND m.meta_value LIKE %s AND p.post_status = 'publish' LIMIT %d", $like, $limit));
    $out = [];
    foreach ($ids as $id) $out[] = [get_permalink((int) $id), function_exists('nexv_art_display_title') ? nexv_art_display_title(get_the_title((int) $id)) : get_the_title((int) $id)];
    return $out;
}
/* قطعه‌های دیگه‌ی همین دستگاه (از روی اسلاگ: «iphone-13-<قطعه>») */
function nexv_sp_siblings($i, $limit = 40) {
    if ($i['dev'] === '' || !function_exists('nexv_kx')) return [];
    $names = [];
    foreach (array_keys(nexv_kx()) as $s) if ($s !== $i['part']) $names[] = $i['dev'] . '-' . $s;
    return get_posts(['post_type' => 'nexv_product', 'post_status' => 'publish', 'post_name__in' => $names, 'numberposts' => $limit, 'orderby' => 'ID', 'order' => 'ASC',
        'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false]);
}
/* همین قطعه برای مدل‌های نزدیک (همون خانواده) */
function nexv_sp_same_part($i, $limit = 10) {
    if ($i['part'] === '' || $i['family'] === '') return [];
    global $wpdb;
    $prefix = ['iphone' => 'iphone-', 'ipad' => 'ipad-', 'watch' => 'apple-watch-'][$i['family']];
    $rows = $wpdb->get_results($wpdb->prepare("SELECT ID, post_name, post_title FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_status = 'publish'
        AND post_name LIKE %s ORDER BY ID ASC LIMIT 200", $wpdb->esc_like($prefix) . '%' . $wpdb->esc_like('-' . $i['part'])));
    $list = [];
    foreach ((array) $rows as $r) {
        /* «-battery» نباید «-high-capacity-battery» رو هم بگیره */
        $dev = substr($r->post_name, 0, -strlen($i['part']) - 1);
        $other = false;
        foreach (nexv_kx_suffixes() as $s) if (strlen($s) > strlen($i['part']) && substr($r->post_name, -strlen($s) - 1) === '-' . $s) { $other = true; break; }
        if (!$other && $dev !== '') $list[] = $r;
    }
    $pos = 0;
    foreach ($list as $n => $r) if ((int) $r->ID === (int) $i['id']) { $pos = $n; break; }
    $out = [];
    foreach (array_slice($list, max(0, $pos - (int) ($limit / 2)), $limit + 1) as $r) if ((int) $r->ID !== (int) $i['id']) $out[] = $r;
    return array_slice($out, 0, $limit);
}

/* بعضی توضیح‌های قدیمی عنوانِ کاملِ دوزبانه رو وسطِ جمله دارن («مخصوص باتری آیفون ۱۳ | iPhone ۱۳ Battery»)؛ به «مخصوص آیفون ۱۳» درست می‌شه */
function nexv_sp_clean($text, $i) {
    if ($i['en'] === '' || strpos((string) $text, '|') === false) return $text;
    $pat = function ($str) {
        $o = '';
        foreach (preg_split('//u', $str, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $d = strtr($ch, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
            $o .= ctype_digit($d) ? '[' . $d . nexv_sp_digits($d) . ']' : ($ch === ' ' ? '\\s+' : preg_quote($ch, '~'));
        }
        return $o;
    };
    $re = $pat(trim(explode('|', $i['title'], 2)[0])) . '\\s*\\|\\s*' . $pat($i['en']);
    if ($i['devFa'] !== '') $text = preg_replace('~مخصوص\\s+' . $re . '~iu', 'مخصوص ' . $i['devFa'], (string) $text);
    return preg_replace('~' . $re . '~iu', $i['fa'], (string) $text);
}
/* محتوای قبلی بدونِ بلوکِ «مشخصات و سازگاری»ِ نسخه‌ی قدیم (nexv-specs-v1)؛ بلوکِ جدید کامل‌ترِ همونه */
function nexv_sp_content($pid) {
    $c = nexv_sp_clean((string) get_post_field('post_content', $pid), nexv_sp_info($pid));
    $p = strpos($c, '<!--nexv-specs-v1-->');
    if ($p !== false) $c = rtrim(substr($c, 0, $p));
    return apply_filters('the_content', $c);
}

/* ---------- ۴) محتوای یکتای زیرِ توضیحات ---------- */
function nexv_sp_extra_html($pid) {
    static $cache = [];
    $pid = (int) $pid;
    if (isset($cache[$pid])) return $cache[$pid];
    $i = nexv_sp_info($pid);
    $P = $i['P'];
    $e = 'esc_html';
    $rows = [];
    $rows[] = [$P ? 'نام قطعه' : 'نام محصول', $e($i['pname'] !== '' ? $i['pname'] : $i['fa'])];
    if ($i['en'] !== '') $rows[] = ['نام انگلیسی', '<span dir="ltr">' . $e($i['en']) . '</span>'];
    if ($i['devFa'] !== '') $rows[] = ['دستگاهِ سازگار', $e($i['devFa']) . ($i['devEn'] !== '' ? ' <span dir="ltr">(' . $e($i['devEn']) . ')</span>' : '')];
    if ($i['specs']) {
        $s = $i['specs'];
        $rows[] = ['سالِ معرفیِ دستگاه', $e(nexv_sp_digits($s['year']))];
        if (in_array($i['part'], ['lcd', 'glass-replacement', 'display-adhesive', 'screen-protector'], true)) $rows[] = ['صفحه‌نمایشِ دستگاه', $e($s['display'])];
        if (in_array($i['part'], ['battery', 'high-capacity-battery', 'battery-adhesive'], true)) $rows[] = ['ظرفیتِ باتریِ اصلی', $e(nexv_sp_num($s['battery'])) . ' میلی‌آمپرساعت'];
        if (in_array($i['part'], ['motherboard'], true)) $rows[] = ['پردازنده', '<span dir="ltr">' . $e($s['chip']) . '</span>'];
    }
    if ($i['colors']) $rows[] = ['رنگ‌ها', $e(implode('، ', array_slice($i['colors'], 0, 12)))];
    if ($i['storages']) $rows[] = ['حافظه', $e(implode('، ', array_slice($i['storages'], 0, 8)))];
    foreach ($i['groups'] as $g) if (!empty($g['options']) && !empty($g['label'])) $rows[] = [$e($g['label']), $e(implode('، ', array_slice((array) $g['options'], 0, 12)))];
    if ($i['cat']) { $cl = get_term_link($i['cat']); $rows[] = ['دسته', is_wp_error($cl) ? $e($i['cat']->name) : '<a href="' . esc_url($cl) . '">' . $e($i['cat']->name) . '</a>']; }
    $rows[] = ['قیمت', $i['price'] > 0 ? 'از ' . $e(nexv_sp_money($i['price'])) : 'استعلامِ روزانه (تماس یا واتساپ)'];
    $rows[] = ['کد کالا', '<span dir="ltr">NX-' . (int) $pid . '</span>'];

    $h = '<section class="sp-x"><h3>مشخصات و سازگاری ' . $e($i['full']) . '</h3><table class="sp-t"><tbody>';
    foreach ($rows as $r) $h .= '<tr><th scope="row">' . $r[0] . '</th><td>' . $r[1] . '</td></tr>';
    $h .= '</tbody></table>';
    $li = function ($a) use ($e) { return '<ul><li>' . implode('</li><li>', array_map($e, $a)) . '</li></ul>'; };
    if ($P) {
        $hub = in_array($i['part'], ['battery', 'lcd', 'back-glass', 'rear-camera', 'front-camera', 'face-id-flex', 'charging-port-flex', 'housing', 'motherboard'], true) ? nexv_sp_hub_copy($i)['intro'] : '';
        $h .= '<h3>' . $e($i['pname']) . ' چه کاری می‌کند؟</h3><p>' . $e($P['role']) . '</p>' . ($hub !== '' ? '<p>' . $e($hub) . '</p>' : '');
        if ($P['sym']) $h .= '<h3>' . ($i['part'] === 'glass-replacement' ? 'چه زمانی تعویض گلس کافی است؟' : 'علائم خرابی ' . $e($i['full'])) . '</h3>' . $li($P['sym']);
        if ($P['when'] !== '') $h .= '<h3>زمان تعویض</h3><p>' . $e($P['when']) . '.</p>';
        if ($P['causes']) $h .= '<h3>علت‌های رایجِ خرابی</h3>' . $li($P['causes']);
        if ($P['care']) $h .= '<h3>نکات نگهداری</h3>' . $li($P['care']);
    }
    $faq = nexv_sp_faq($pid);
    if ($faq) {
        $h .= '<h3>پرسش‌های پرتکرار درباره‌ی ' . $e($i['full']) . '</h3><div class="sp-faq">';
        foreach ($faq as $q) $h .= '<details><summary>' . $e($q[0]) . '</summary><p>' . $e($q[1]) . '</p></details>';
        $h .= '</div>';
    }
    $links = function ($title, $items) use ($e) {
        if (!$items) return '';
        $o = '<h3>' . $e($title) . '</h3><ul class="sp-links">';
        foreach ($items as $it) $o .= '<li><a href="' . esc_url($it[0]) . '">' . $e($it[1]) . '</a></li>';
        return $o . '</ul>';
    };
    $fa = function ($t) { return nexv_sp_digits(trim(explode('|', html_entity_decode((string) $t, ENT_QUOTES, 'UTF-8'))[0])); };
    $items = [];
    foreach (nexv_sp_siblings($i) as $s) $items[] = [get_permalink($s), $fa($s->post_title)];
    $h .= $links('سایر قطعات ' . ($i['devFa'] !== '' ? $i['devFa'] : 'این دستگاه'), $items);
    $items = [];
    foreach (nexv_sp_same_part($i) as $s) $items[] = [get_permalink((int) $s->ID), $fa($s->post_title)];
    $h .= $links(($i['pname'] !== '' ? $i['pname'] : 'این قطعه') . ' برای مدل‌های دیگر', $items);
    $h .= $links('مقاله‌های مرتبط', nexv_sp_articles($i));
    $more = [];
    if ($i['hubModel'] !== '' && function_exists('nexv_hub_url')) {
        $m = nexv_hub_models()[$i['hubModel']];
        if ($i['hubPart'] !== '') $more[] = [nexv_hub_url($i['hubModel'], $i['hubPart']), 'لیست قیمت ' . trim(preg_replace('/\s*\(.+\)\s*/u', '', nexv_hub_parts()[$i['hubPart']]['fa'])) . ' ' . $m['fa']];
        $more[] = [nexv_hub_url($i['hubModel']), 'لیست قیمت همه‌ی قطعات ' . $m['fa']];
    }
    if ($i['cat']) { $cl = get_term_link($i['cat']); if (!is_wp_error($cl)) $more[] = [$cl, nexv_sp_cat_label($i['cat'])['label']]; }
    $h .= $links('بیشتر ببینید', $more);
    return $cache[$pid] = $h . '</section>';
}
function nexv_sp_css() {
    return '<style>.sp-x h3{font-size:16px;font-weight:800;margin:22px 0 10px;color:var(--text,#201f2b)}.sp-x ul{padding-right:20px;margin:0 0 10px}.sp-x li{margin-bottom:4px}'
        . '.sp-t{width:100%;border-collapse:collapse;font-size:14px;margin-bottom:6px}.sp-t th,.sp-t td{padding:9px 10px;border-bottom:1px solid var(--border,#e6e4ee);text-align:right;vertical-align:top;line-height:1.9}'
        . '.sp-t th{width:34%;font-weight:700;color:var(--text,#201f2b);white-space:nowrap}.sp-t a,.sp-links a{color:var(--accent,#6a4dff);text-decoration:none}'
        . '.sp-faq details{border:1px solid var(--border,#e6e4ee);border-radius:12px;padding:10px 14px;margin-bottom:8px}.sp-faq summary{cursor:pointer;font-weight:700;color:var(--text,#201f2b);line-height:1.9}.sp-faq p{margin:8px 0 2px}'
        . '.sp-links{list-style:none;padding:0!important;display:flex;flex-wrap:wrap;gap:8px}.sp-links li{margin:0}.sp-links a{display:block;border:1px solid var(--border,#e6e4ee);border-radius:999px;padding:5px 12px;font-size:13px;line-height:1.8}'
        . '@media (max-width:560px){.sp-t th{width:40%;white-space:normal}}</style>';
}

/* ---------- ۳) اسکیما ---------- */
function nexv_sp_crumbs($pid) {
    $i = nexv_sp_info($pid);
    $c = [['صفحه اصلی', home_url('/')]];
    if ($i['cat']) {
        foreach (array_reverse(get_ancestors($i['cat']->term_id, 'nexv_cat')) as $aid) {
            $t = get_term($aid, 'nexv_cat');
            if ($t && !is_wp_error($t)) { $l = get_term_link($t); if (!is_wp_error($l)) $c[] = [$t->name, $l]; }
        }
        $l = get_term_link($i['cat']);
        if (!is_wp_error($l)) $c[] = [$i['cat']->name, $l];
    }
    $c[] = [$i['full'], $i['url']];
    return $c;
}
function nexv_sp_schema($pid) {
    $i = nexv_sp_info($pid);
    $imgs = function_exists('nexv_gallery_urls') ? array_values(array_filter((array) nexv_gallery_urls($pid))) : [];
    $desc = $i['short'] !== '' ? $i['short'] : wp_trim_words(wp_strip_all_tags((string) get_post_field('post_content', $pid)), 40, '...');
    $p = ['@type' => 'Product', '@id' => $i['url'] . '#product', 'name' => $i['full'], 'url' => $i['url'], 'description' => $desc, 'sku' => 'NX-' . (int) $pid,
          'brand' => ['@type' => 'Brand', 'name' => 'Apple'], 'inLanguage' => 'fa-IR'];
    if ($i['en'] !== '') $p['alternateName'] = $i['en'];
    if ($i['cat']) $p['category'] = $i['cat']->name;
    if ($imgs) $p['image'] = $imgs;
    if ($i['colors']) $p['color'] = implode(', ', $i['colors']);
    if ($i['devEn'] !== '' && $i['P']) $p['isAccessoryOrSparePartFor'] = ['@type' => 'Product', 'name' => 'Apple ' . $i['devEn'], 'alternateName' => $i['devFa'], 'brand' => ['@type' => 'Brand', 'name' => 'Apple']];
    $vp = function_exists('nexv_variant_prices') ? array_values((array) nexv_variant_prices($pid)) : [];
    $base = (int) get_post_meta($pid, '_nexv_price', true);
    // A listed price alone does not establish stock or condition.
    $all = array_values(array_filter(array_merge($vp, [$base]), static function ($value) {
        return is_numeric($value) && $value > 0;
    }));
    if ($all) {
        $offer = ['priceCurrency' => 'IRR', 'url' => $i['url']];
        if (min($all) == max($all)) {
            $offer += ['@type' => 'Offer', 'price' => min($all) * 10];
        } else {
            $offer += ['@type' => 'AggregateOffer', 'lowPrice' => min($all) * 10, 'highPrice' => max($all) * 10];
        }
        $p['offers'] = $offer;
    }
    $graph = [$p];
    $items = [];
    foreach (nexv_sp_crumbs($pid) as $n => $c) $items[] = ['@type' => 'ListItem', 'position' => $n + 1, 'name' => $c[0], 'item' => $c[1]];
    $graph[] = ['@type' => 'BreadcrumbList', '@id' => $i['url'] . '#breadcrumb', 'itemListElement' => $items];
    $faq = nexv_sp_faq($pid);
    if ($faq) {
        $qa = [];
        foreach ($faq as $q) $qa[] = ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]];
        $graph[] = ['@type' => 'FAQPage', '@id' => $i['url'] . '#faq', 'mainEntity' => $qa];
    }
    return '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

/* نسخه‌ی HTMLِ صفحه‌ی محصول برای خزنده‌ها (همون محتوایی که مشتری بعد از اجرای جاوااسکریپت می‌بینه) */
function nexv_sp_ssr($pid) {
    $i = nexv_sp_info($pid);
    $imgs = function_exists('nexv_gallery_urls') ? array_values(array_filter((array) nexv_gallery_urls($pid))) : [];
    $nav = [];
    $crumbs = nexv_sp_crumbs($pid);
    foreach ($crumbs as $n => $c) $nav[] = $n === count($crumbs) - 1 ? '<span>' . esc_html($c[0]) . '</span>' : '<a href="' . esc_url($c[1]) . '">' . esc_html($c[0]) . '</a>';
    return '<main id="nexvSsr"><nav aria-label="مسیر">' . implode(' › ', $nav) . '</nav><h1>' . esc_html($i['fa']) . '</h1>'
        . ($i['en'] !== '' ? '<p lang="en" dir="ltr">' . esc_html($i['en']) . '</p>' : '')
        . ($imgs ? '<img src="' . esc_url($imgs[0]) . '" alt="' . esc_attr($i['full']) . '" width="600" height="600">' : '')
        . ($i['short'] !== '' ? '<p>' . esc_html($i['short']) . '</p>' : '')
        . '<p>' . ($i['price'] > 0 ? 'قیمت: از ' . esc_html(nexv_sp_money($i['price'])) : 'برای قیمتِ روز تماس بگیرید') . '</p>'
        . '<div>' . nexv_sp_content($pid) . nexv_sp_extra_html($pid) . '</div></main>';
}
