<?php
/**
 * XAPPLE backend — بدون نیاز به هیچ افزونه/درایور خاص PHP (نه SQLite، نه MySQL).
 * فقط از فایل‌های JSON ساده برای ذخیره‌سازی استفاده می‌کنه، پس روی هر هاستی کار می‌کنه.
 *
 * - دیتا در data/db.json نگه داشته می‌شه.
 * - بعد از هر تغییر، یک نسخه‌ی پشتیبان در data/backups/ ساخته می‌شه (آخرین ۳۰ نسخه نگه داشته می‌شه).
 * - اگه db.json به هر دلیل نبود (مثلاً بعد از نصب دوباره‌ی قالب)، از آخرین بکاپ بازسازی می‌شه.
 * - پوشه‌ی data بیرون از پوشه‌ی قالب (داخل wp-content/uploads) نگه داشته می‌شه تا با حذف/نصب
 *   دوباره‌ی قالب پاک نشه.
 */

/* سرویس‌ورکرِ اعلان‌ها: از همین فایل (که همیشه مستقیم به PHP می‌رسه) سرو می‌شه؛ فایلِ
   .js در ریشه‌ی سایت روی بعضی هاست‌ها/CDNها اصلاً به وردپرس نمی‌رسید و ثبت نمی‌شد */
if (($_GET['action'] ?? '') === 'sw' && file_exists(__DIR__ . '/push-lib.php')) {
    require_once __DIR__ . '/push-lib.php';
    nexv_pl_serve_sw();
}

header('Content-Type: application/json; charset=utf-8');
/* مسیرِ سریع (آذر ۱۴۰۵): لیستِ عمومیِ محصولات/دسته‌ها/... از فایلِ آماده (و فشرده) خونده می‌شه، بدونِ
   بارگذاریِ وردپرس؛ با ETag، بازدیدِ دوباره فقط «۳۰۴ تغییری نکرده» می‌گیره. با هر تغییرِ محصول/دسته/مقاله
   یا آپدیتِ قالب فایل پاک و دوباره ساخته می‌شه (functions.php ← nexv_pub_cache_clear). */
define('NEXV_PUB_CACHE_DIR', dirname(__DIR__, 2) . '/uploads/nexv-data/cache');
function nexv_pub_cache_store($action, $json) {
    $dir = NEXV_PUB_CACHE_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return;
    $f = $dir . '/' . $action . '.json';
    $tmp = $f . '.' . getmypid() . '.tmp';
    /* اول نسخه‌ی فشرده، بعد خودِ فایل (ETag از خودِ فایل ساخته می‌شه) */
    if (function_exists('gzencode') && ($gz = gzencode($json, 6)) !== false && @file_put_contents($tmp, $gz) !== false) @rename($tmp, $f . '.gz');
    if (@file_put_contents($tmp, $json) !== false) @rename($tmp, $f);
}
/* «کهنه رو بده، پشتِ صحنه تازه کن» (آذر ۱۴۰۵): قبلاً با هر تغییرِ محصول فایلِ کش پاک می‌شد و بازدیدکننده‌ی بعدی
   (و همه‌ی کسانی که همزمان می‌اومدن) باید منتظرِ ساختِ دوباره‌ی کلِ چند هزار محصول می‌موندن؛ نتیجه: محصولات دیر
   یا اصلاً بالا نمی‌اومدن. حالا فایل هیچ‌وقت پاک نمی‌شه: تغییر فقط یک نشانه‌ی «.dirty» می‌ذاره، بازدیدکننده
   همون لحظه نسخه‌ی موجود رو می‌گیره و «بعد از» تموم شدنِ جواب، همین درخواست (فقط یکی، با قفل) فایل رو تازه می‌کنه. */
/* نمونه‌ی کوچیکِ صفحه‌ی اصلی (حدود ۱۲۰ محصول): همراهِ هر ساختِ لیستِ کامل نوشته می‌شه و سایت اول همین رو می‌گیره تا
   صفحه‌ی اصلی بدونِ انتظار برای کلِ چند هزار محصول بالا بیاد. این مسیر هیچ‌وقت وردپرس رو بار نمی‌کنه و خودش چیزی
   نمی‌سازه؛ اگه فایل هنوز نباشه جوابِ خالی می‌ده و سایت مثلِ قبل منتظرِ لیستِ کامل می‌مونه. */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && count($_GET) === 1 && ($_GET['action'] ?? '') === 'products_home') {
    $f = NEXV_PUB_CACHE_DIR . '/products_home.json';
    $mt = @filemtime($f);
    header('Cache-Control: no-cache');
    if (!$mt) { echo '{"success":true,"products":[],"missing":true}'; exit; }
    $etag = '"' . $mt . '-' . (int) @filesize($f) . '"';
    header('ETag: ' . $etag);
    header('Vary: Accept-Encoding');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) { http_response_code(304); exit; }
    while (ob_get_level() > 0) @ob_end_clean();
    if (stripos((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false && is_file($f . '.gz') && !ini_get('zlib.output_compression')) {
        header('Content-Encoding: gzip'); header('Content-Length: ' . filesize($f . '.gz')); readfile($f . '.gz'); exit;
    }
    header('Content-Length: ' . filesize($f)); readfile($f); exit;
}
$nexv_pub_ttl = ['products' => 3600, 'categories' => 3600, 'articles' => 1800];
$NEXV_PUB_BG = false;   /* true = جواب داده شده و این اجرا فقط داره کش رو تازه می‌کنه */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && count($_GET) === 1 && isset($nexv_pub_ttl[$_GET['action'] ?? ''])) {
    $f = NEXV_PUB_CACHE_DIR . '/' . $_GET['action'] . '.json';
    $lock = $f . '.lock';
    $nexv_take_lock = function () use ($lock) {
        $lm = @filemtime($lock);
        if ($lm && time() - $lm > 600) { @unlink($lock); }   /* قفلِ جامونده از اجرای نیمه‌کاره */
        $h = @fopen($lock, 'x');
        if (!$h) return false;
        fclose($h);
        register_shutdown_function(function () use ($lock) { @unlink($lock); });
        return true;
    };
    clearstatcache();
    $mt = @filemtime($f);
    if ($mt) {
        $age = time() - $mt;
        $stale = $age >= 45 && ($age >= $nexv_pub_ttl[$_GET['action']] || is_file($f . '.dirty') || $mt <= (int) @filemtime(__FILE__));
        $rebuild = $stale && $nexv_take_lock();
        $etag = '"' . $mt . '-' . (int) @filesize($f) . '"';
        @ignore_user_abort(true);
        while (ob_get_level() > 0) @ob_end_clean();
        header('ETag: ' . $etag);
        header('Cache-Control: no-cache');
        header('Vary: Accept-Encoding');
        if ($rebuild) header('Connection: close');
        if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            http_response_code(304);
            if ($rebuild) header('Content-Length: 0');
        } elseif (stripos((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false && is_file($f . '.gz') && !ini_get('zlib.output_compression')) {
            header('Content-Encoding: gzip'); header('Content-Length: ' . filesize($f . '.gz')); readfile($f . '.gz');
        } else {
            header('Content-Length: ' . filesize($f)); readfile($f);
        }
        if (!$rebuild) exit;
        /* جواب کامل رفت؛ اتصالِ بازدیدکننده بسته می‌شه و ساختِ دوباره ادامه پیدا می‌کنه */
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
        else @flush();
        $NEXV_PUB_BG = true;
        @unlink($f . '.dirty');   /* تغییری که وسطِ ساخت بیاد دوباره نشانه می‌ذاره و دورِ بعد اعمال می‌شه */
        @set_time_limit(600);
        ob_start(function () { return ''; });   /* خروجیِ ادامه‌ی اسکریپت دور ریخته می‌شه */
    } else {
        /* هنوز هیچ فایلی نیست (اولین بار): فقط یک درخواست می‌سازه؛ بقیه تا ۲۵ ثانیه منتظرِ همون می‌مونن */
        if ($nexv_take_lock()) {
            @unlink($f . '.dirty');
            @set_time_limit(600);
        } else {
            for ($i = 0; $i < 25; $i++) {
                sleep(1); clearstatcache();
                if (is_file($f)) { header('Cache-Control: no-cache'); header('Content-Length: ' . filesize($f)); readfile($f); exit; }
            }
        }
    }
}
/* فشرده‌سازیِ پاسخ‌ها (لیست محصولات چند صد کیلوبایته؛ با gzip چند برابر کوچیک‌تر و سریع‌تر روی موبایل) */
if (!ini_get('zlib.output_compression') && extension_loaded('zlib') && stripos((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false
    && in_array($_GET['action'] ?? '', ['products', 'categories', 'articles', 'list_orders', 'list_customers', 'list_my_orders'], true)) {
    if (!$NEXV_PUB_BG) ob_start('ob_gzhandler');
}
if (!headers_sent()) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

/* =========================================================================
 * محصولات و دسته‌بندیِ درختی از هسته‌ی خودِ وردپرس (نوع‌پست nexv_product و
 * تاکسونومی سلسله‌مراتبی nexv_cat) خونده می‌شن تا مدیر سایت همه چیز رو از
 * پیشخوان وردپرس (محصولات ← دسته‌بندی‌ها) بسازه. برای این کار، هسته‌ی وردپرس
 * همین‌جا بارگذاری می‌شه. ثبت‌نام/ورود/سبد خرید همچنان با همون فایل JSON سبک
 * زیر کار می‌کنن و به این بخش کاری ندارن.
 * ========================================================================= */
/* هسته‌ی وردپرس فقط وقتی بارگذاری می‌شه که واقعاً لازم باشه.
   ورود/ثبت‌نام/پروفایل هیچ نیازی به وردپرس ندارن و با این کار چند صد میلی‌ثانیه
   (روی هاست‌های کند بیشتر) سریع‌تر جواب می‌دن. */
function nexv_boot_wp() {
    static $done = false;
    if ($done || defined('ABSPATH')) { $done = true; return; }
    $wp_load = dirname(__DIR__, 3) . '/wp-load.php';
    if (file_exists($wp_load)) { require_once $wp_load; }
    $done = true;
}

/* ---------------------------------------------------------------------------
   رمزنگاریِ رمز عبور با هزینه‌ی مشخص و ثابت.
   PHP از نسخه‌ی ۸.۴ به بعد PASSWORD_DEFAULT رو روی bcrypt با cost=12 گذاشته؛
   این یعنی هر ورود حدودِ ۴ برابرِ قبل طول می‌کشه (روی هاست‌های معمولی نیم ثانیه
   تا یک ثانیه فقط برای همین یک محاسبه). cost=10 که سال‌ها پیش‌فرضِ PHP و
   حداقلِ توصیه‌شده‌ی OWASP برای bcrypt بوده، همون امنیت عملی رو می‌ده و ورود رو
   محسوس سریع‌تر می‌کنه. هزینه اینجا صریح نوشته شده تا با آپدیتِ PHP دیگه
   بی‌خبر عوض نشه.
--------------------------------------------------------------------------- */
define('NEXV_PW_COST', 10);
function nexv_hash_password($password) {
    return password_hash((string) $password, PASSWORD_BCRYPT, ['cost' => NEXV_PW_COST]);
}
function nexv_password_needs_rehash($hash) {
    return password_needs_rehash((string) $hash, PASSWORD_BCRYPT, ['cost' => NEXV_PW_COST]);
}

/* اکشن‌های سبک: بدون وردپرس اجرا می‌شن */
$NEXV_LIGHT_ACTIONS = [
    'register', 'login', 'logout', 'config', 'google_login',
    'update_profile', 'add_address', 'update_address', 'delete_address', 'list_my_orders',
    'push_subscribe', 'push_unsubscribe', 'push_pull',
];
$nexv_action_early = $_GET['action'] ?? '';
if ($nexv_action_early === '' || !in_array($nexv_action_early, $NEXV_LIGHT_ACTIONS, true)) {
    nexv_boot_wp();
}

function nexv_term_ancestors_slugs($term_id, $taxonomy) {
    $slugs = [];
    $ancestors = get_ancestors($term_id, $taxonomy);
    foreach ($ancestors as $aid) {
        $t = get_term($aid, $taxonomy);
        if ($t && !is_wp_error($t)) { $slugs[] = $t->slug; }
    }
    return $slugs;
}

/* خروجی: رشته‌ی JSON کاملِ جوابِ products (یا null اگه محصولی نیست).
   آذر ۱۴۰۵ — برای چند هزار محصول بازنویسی شد:
   - دیگه توی ترنزینت (دیتابیس) ذخیره نمی‌شه؛ کشِ واقعی همون فایلِ uploads/nexv-data/cache/products.json هست.
   - محصولات دسته‌دسته (۳۰۰ تایی) خونده و همون موقع به JSON تبدیل می‌شن تا حافظه پر نشه.
   - درختِ دسته‌ها با یک Query خونده می‌شه (قبلاً برای هر محصول چند Query می‌رفت). */
function nexv_wp_products_json() {
    if (!function_exists('get_posts')) { return null; }
    global $wpdb;
    @set_time_limit(600);

    $tree = [];   /* term_id => [slug, parent] */
    foreach ((array) $wpdb->get_results("SELECT t.term_id, t.slug, tt.parent FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = 'nexv_cat'") as $r) {
        $tree[(int) $r->term_id] = [(string) $r->slug, (int) $r->parent];
    }
    /* اسلاگِ خودِ ترم و بعد والدهاش (از نزدیک به دور) */
    $chain = function ($id) use (&$tree) {
        $out = []; $n = 0;
        while ($id && isset($tree[$id]) && $n++ < 12) { $out[] = $tree[$id][0]; $id = $tree[$id][1]; }
        return $out;
    };

    $ids = get_posts([
        'post_type' => 'nexv_product', 'posts_per_page' => -1, 'post_status' => 'publish',
        'orderby' => 'menu_order date', 'order' => 'ASC', 'fields' => 'ids',
        'update_post_term_cache' => false, 'update_post_meta_cache' => false,
    ]);
    if (!$ids) return null;

    $rows = [];
    foreach (array_chunk($ids, 300) as $chunk) {
        /* ترتیب رو خودمون از روی $chunk نگه می‌داریم (نه با ORDER BY FIELD با صدها شناسه) */
        $byId = [];
        foreach (get_posts([
            'post_type' => 'nexv_product', 'post_status' => 'publish', 'post__in' => $chunk, 'orderby' => 'ID', 'order' => 'ASC',
            'posts_per_page' => count($chunk), 'update_post_term_cache' => true, 'update_post_meta_cache' => true,
        ]) as $bp) { $byId[(int) $bp->ID] = $bp; }
        foreach ($chunk as $cid) {
            if (!isset($byId[(int) $cid])) continue;
            $p = $byId[(int) $cid];
            $slugs = []; $primary = '';
            $terms = get_the_terms($p->ID, 'nexv_cat');
            if (is_array($terms)) {
                foreach ($terms as $t) {
                    if ($primary === '') { $primary = $t->slug; }
                    foreach ($chain((int) $t->term_id) as $sl) { $slugs[] = $sl; }
                }
            }
            $slugs = array_values(array_unique($slugs));
            $badge = (string) get_post_meta($p->ID, '_nexv_badge', true);
            $img = get_the_post_thumbnail_url($p->ID, 'large');
            $gallery = nexv_gallery_urls($p->ID, $img);
            $vg = json_decode((string) get_post_meta($p->ID, '_nexv_variant_groups', true), true);
            $row = [
                'id'    => (string) $p->ID,
                'title' => get_the_title($p),
                'spec'  => (string) get_post_meta($p->ID, '_nexv_spec', true),
                'price' => (int) get_post_meta($p->ID, '_nexv_price', true),
                /* تاریخِ شمسیِ آخرین ویرایشِ قیمت؛ فقط توی صفحه‌ی خودِ محصول نشون داده می‌شه */
                'priceUpdated' => function_exists('nexv_price_updated_label') ? nexv_price_updated_label($p->ID) : '',
                'ts'    => (int) get_post_time('U', true, $p),   /* لیبلِ NEW تا ۲۴ ساعت (سمتِ مرورگر حساب می‌شه) */
                'color' => get_post_meta($p->ID, '_nexv_color', true) ?: '#6a4dff',
                'ic'    => get_post_meta($p->ID, '_nexv_icon', true) ?: 'disc',
                'badge' => $badge !== '' ? explode('|', $badge)[0] : null,   // سازگاری با نسخه‌های قبلی
                'badges' => $badge !== '' ? array_values(array_filter(array_map('trim', explode('|', $badge)), 'strlen')) : [],
                'cat'   => $primary,
                'cats'  => $slugs,
                'url'   => get_permalink($p),
                'image' => $gallery[0] ?? ($img ?: null),
                'images' => $gallery,
                /* نسخه‌ی کوچیک‌ترِ همون عکس برای کارت‌ها (۷۶۸px به‌جای ۱۰۲۴px)؛ روی گوشی سریع‌تر لود می‌شه */
                'thumb' => function_exists('nexv_card_thumb_url') ? (nexv_card_thumb_url($p->ID) ?: ($gallery[0] ?? ($img ?: null))) : null,
                'shortDesc' => (string) get_post_meta($p->ID, '_nexv_short_desc', true),
                'colors' => array_values(array_filter(array_map('trim', explode(',', (string) get_post_meta($p->ID, '_nexv_colors', true))))),
                'storages' => array_values(array_filter(array_map('trim', explode(',', (string) get_post_meta($p->ID, '_nexv_storages', true))))),
                /* قیمتِ اختصاصیِ هر ترکیبِ متغیر (اگه تعریف شده باشه) */
                'variantPrices' => function_exists('nexv_variant_prices') ? nexv_variant_prices($p->ID) : [],
                'variantGroups' => is_array($vg) ? $vg : [],
                /* توضیحاتِ کامل فقط توی صفحه‌ی خودِ محصول لازمه؛ توی لیست یه خلاصه‌ی کوتاه کافیه */
                'description' => wp_trim_words(wp_strip_all_tags($p->post_content), 40),
            ];
            $enc = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($enc !== false) $rows[] = $enc;
        }
        unset($byId);
        /* کشِ داخلیِ وردپرس (پست/متا/ترمِ همین دسته) خالی می‌شه تا حافظه با تعدادِ محصولات بالا نره */
        if (function_exists('wp_cache_flush_runtime')) wp_cache_flush_runtime();
    }
    if (!$rows) return null;
    /* نمونه‌ی صفحه‌ی اصلی: مثلِ قبل تصادفی از کلِ محصولات (سایت از بینِ همین‌ها ۲۴ تا رو نشون می‌ده) */
    $pick = (array) array_rand($rows, min(120, count($rows)));
    $home = [];
    foreach ($pick as $k) $home[] = $rows[$k];
    $GLOBALS['nexv_products_home_json'] = '{"success":true,"products":[' . implode(',', $home) . '],"source":"wp","partial":true}';
    return '{"success":true,"products":[' . implode(',', $rows) . '],"source":"wp"}';
}

/* با هر تغییر در یه محصول، کشِ لیست محصولات فوراً باطل می‌شه تا کاربر
   همیشه آخرین قیمت/موجودی/تغییرات رو ببینه، نه نسخه‌ی ۱۰ دقیقه‌ی قبل. */
/* (این هوک‌ها فقط وقتی وردپرس لود شده معنی دارن؛ در اکشن‌های سبک مثل ورود،
   وردپرس اصلاً لود نمی‌شه. هوک‌های اصلی در functions.php هم ثبت شدن.) */
if (function_exists('add_action')) {
    add_action('save_post_nexv_product', function () { delete_transient('nexv_products_cache_v2'); });
    add_action('delete_post', function ($post_id) {
        if (get_post_type($post_id) === 'nexv_product') delete_transient('nexv_products_cache_v2');
    });
    add_action('trashed_post', function ($post_id) {
        if (get_post_type($post_id) === 'nexv_product') delete_transient('nexv_products_cache_v2');
    });
}

function nexv_wp_articles() {
    if (!function_exists('get_posts')) { return null; }
    $posts = get_posts([
        'post_type'      => 'nexv_article',
        'posts_per_page' => 40,   /* فقط ۴۰ مقاله‌ی آخر؛ با تولیدِ روزانه تعداد زیاد می‌شه */
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);
    $out = [];
    foreach ($posts as $p) {
        $img = get_the_post_thumbnail_url($p->ID, 'large');
        $out[] = [
            'id'      => (string) $p->ID,
            'title'   => get_the_title($p),
            'excerpt' => (string) ($p->post_excerpt ?: wp_trim_words(wp_strip_all_tags($p->post_content), 30)),
            'content' => apply_filters('the_content', $p->post_content),
            'image'   => $img ?: null,
            'url'     => get_permalink($p->ID),
            'date'    => get_the_date('Y-m-d', $p),
            'ts'      => (int) get_post_time('U', true, $p),
        ];
    }
    return $out;
}

function nexv_wp_category_tree() {
    if (!function_exists('get_terms')) { return null; }
    $cacheKey = 'nexv_categories_cache_v1';
    $cached = get_transient($cacheKey);
    if (is_array($cached)) return $cached;

    $terms = get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => false]);
    if (is_wp_error($terms)) { return []; }
    $out = [];
    foreach ($terms as $t) {
        $link = get_term_link($t);
        $orderMeta = get_term_meta($t->term_id, 'nexv_cat_order', true);
        $out[] = [
            'id'     => $t->term_id,
            'parent' => (int) $t->parent,
            'name'   => $t->name,
            'slug'   => $t->slug,
            'count'  => (int) $t->count,
            'url'    => (!is_wp_error($link)) ? $link : null,
            // اگه ترم از راه درون‌ریزیِ CSV ساخته شده باشه، ترتیبِ ردیف‌های فایل رو داره؛
            // ترم‌های قدیمی‌تر که این متا رو ندارن، بعد از همه (بر اساس شناسه) میان.
            '_order' => ($orderMeta === '' || $orderMeta === false) ? (1000000 + (int) $t->term_id) : (int) $orderMeta,
        ];
    }
    // خروجی رو بر اساسِ همین ترتیب مرتب کن؛ چیدمانِ فیلتر پیشرفته و منوها روی سایت هم از
    // همین آرایه ساخته می‌شه، پس اینجا مرتب بشه دیگه نیازی به مرتب‌سازی توی جاوااسکریپت نیست.
    usort($out, function ($a, $b) { return $a['_order'] <=> $b['_order']; });
    foreach ($out as &$row) { unset($row['_order']); }
    set_transient($cacheKey, $out, 30 * MINUTE_IN_SECONDS);
    return $out;
}
if (function_exists('add_action')) {
    add_action('edited_nexv_cat', function () { delete_transient('nexv_categories_cache_v1'); });
    add_action('created_nexv_cat', function () { delete_transient('nexv_categories_cache_v1'); });
    add_action('delete_nexv_cat', function () { delete_transient('nexv_categories_cache_v1'); });
}

/* =========================================================================
 * پیکربندی ورود با گوگل — Client ID رو که از Google Cloud Console گرفتی اینجا بذار.
 * ========================================================================= */
define('GOOGLE_CLIENT_ID', '532662910524-npfu3mq694j19m3o777vc92ai4tik3bh.apps.googleusercontent.com');

/* =========================================================================
 * مسیر ذخیره‌سازی
 * ========================================================================= */
$DATA_DIR = null;
$DATA_URL = null;
if (function_exists('wp_upload_dir')) {
    $u = wp_upload_dir();
    if (!empty($u['basedir']) && is_writable($u['basedir'])) {
        $DATA_DIR = $u['basedir'] . '/nexv-data';
        $DATA_URL = rtrim($u['baseurl'], '/') . '/nexv-data';
    }
}
if (!$DATA_DIR) {
    $uploadsGuess = dirname(__DIR__, 2) . '/uploads';
    if (is_dir($uploadsGuess) && is_writable($uploadsGuess)) {
        $DATA_DIR = $uploadsGuess . '/nexv-data';
    }
}
if (!$DATA_DIR) {
    $DATA_DIR = __DIR__ . '/data';
}
if (!$DATA_URL) {
    // فایل‌های داخل پوشه‌ی قالب هم به‌صورت پیش‌فرض از وب قابل دسترسن.
    $DATA_URL = rtrim(function_exists('get_template_directory_uri') ? get_template_directory_uri() : '', '/') . '/data';
}
$BACKUP_DIR   = $DATA_DIR . '/backups';
$RECEIPTS_DIR = $DATA_DIR . '/receipts';
$RECEIPTS_URL = $DATA_URL . '/receipts';
$DB_FILE      = $DATA_DIR . '/db.json';
$LATEST_JSON  = $BACKUP_DIR . '/latest.json';
$MAX_BACKUPS  = 30;

if (!is_dir($DATA_DIR))     { @mkdir($DATA_DIR, 0775, true); }
if (file_exists(__DIR__ . '/push-lib.php')) require_once __DIR__ . '/push-lib.php';
if (!is_dir($BACKUP_DIR))   { @mkdir($BACKUP_DIR, 0775, true); }
if (!is_dir($RECEIPTS_DIR)) { @mkdir($RECEIPTS_DIR, 0775, true); }

/* =========================================================================
 * آرشیوِ دائمیِ سفارش‌ها (هیچ‌وقت پاک نمی‌شه)
 * هر سفارش، جدا از db.json، در یک فایلِ مستقل (order-<id>.json) و یک دفترِ فقط‌افزودنی
 * (orders-log.jsonl) هم ذخیره می‌شه. اگه db.json به هر دلیلی خراب/خالی بشه، سفارش‌ها
 * در اولین درخواست از همین آرشیو برمی‌گردن. تاریخِ ثبتِ سفارش هیچ‌وقت عوض نمی‌شه.
 * ========================================================================= */
$ARCHIVE_DIR = $DATA_DIR . '/orders-archive';
if (!is_dir($ARCHIVE_DIR)) { @mkdir($ARCHIVE_DIR, 0775, true); }
if (!file_exists($ARCHIVE_DIR . '/.htaccess')) {
    @file_put_contents($ARCHIVE_DIR . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
}
function nexv_archive_order($dir, $order, $event = 'save') {
    if (!$dir || !is_dir($dir) || empty($order['id'])) return;
    $file = $dir . '/order-' . (int) $order['id'] . '.json';
    if (file_exists($file)) {
        $prev = json_decode((string) @file_get_contents($file), true);
        /* اگه با همین شماره سفارشِ دیگه‌ای (با تاریخِ ثبتِ متفاوت) آرشیو شده، روش نوشته نمی‌شه */
        if (is_array($prev) && !empty($prev['created_at']) && !empty($order['created_at']) && $prev['created_at'] !== $order['created_at']) {
            $file = $dir . '/order-' . (int) $order['id'] . '-' . preg_replace('/\D/', '', $order['created_at']) . '.json';
        } elseif (is_array($prev) && !empty($prev['created_at'])) {
            $order['created_at'] = $prev['created_at'];   // تاریخِ ثبت همیشه همون اولی می‌مونه
        }
    }
    $json = json_encode($order, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $json, LOCK_EX) !== false) { @rename($tmp, $file); }
    @file_put_contents($dir . '/orders-log.jsonl', json_encode(['event' => $event, 'at' => date('c'), 'order' => $order], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}
function nexv_archived_orders($dir) {
    $out = [];
    foreach ((array) glob($dir . '/order-*.json') as $f) {
        $o = json_decode((string) @file_get_contents($f), true);
        if (is_array($o) && !empty($o['id'])) $out[] = $o;
    }
    return $out;
}

/* جلوگیری از دسترسیِ مستقیمِ وب به دیتابیس و بکاپ‌ها (که شاملِ رمزها و آدرس‌ها هستن).
   فایل‌های رسید عکس (png/jpg) هستن و همچنان برای مدیر قابل نمایش می‌مونن. روی هاست‌های
   Apache/LiteSpeed این .htaccess جلوی باز شدنِ db.json/بکاپ‌ها از مرورگر رو می‌گیره.
   (روی Nginx باید همین محدودیت در کانفیگ سرور اعمال بشه.) */
$dataHtaccess = $DATA_DIR . '/.htaccess';
if (!file_exists($dataHtaccess)) {
    @file_put_contents($dataHtaccess,
        "Options -Indexes\n" .
        "<FilesMatch \"\\.(json|bak.*)$\">\n" .
        "  Require all denied\n" .
        "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n" .
        "</FilesMatch>\n"
    );
}

/* تبدیل تاریخ میلادی به شمسی (جلالی) برای نمایش درستِ تاریخ روی فاکتور. */
function nexv_gregorian_to_jalali($gy, $gm, $gd) {
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) { $jy += intdiv($days - 1, 365); $days = ($days - 1) % 365; }
    if ($days < 186) { $jm = 1 + intdiv($days, 31); $jd = 1 + ($days % 31); }
    else { $jm = 7 + intdiv($days - 186, 30); $jd = 1 + (($days - 186) % 30); }
    return [$jy, $jm, $jd];
}

/* کلیدِ سبد («<id>::c:رنگ::s:حجم::x:برچسب=مقدار») رو می‌خونه و اگه اون ترکیب قیمتِ
   اختصاصی داشته باشه برمی‌گردونه. ترتیبِ مقدارها همونیه که سمتِ مرورگر ساخته می‌شه:
   [رنگ، حجم، مقدارِ گروه‌ها به ترتیب]، و با «|~|» به هم می‌چسبن. */
function nexv_variant_price_from_cart_key($cartKey, $variantPrices) {
    if (!is_array($variantPrices) || !$variantPrices) return 0;
    $parts = explode('::', (string) $cartKey);
    array_shift($parts);
    $color = ''; $storage = ''; $extras = [];
    foreach ($parts as $part) {
        if (strpos($part, 'c:') === 0)      { $color   = urldecode(substr($part, 2)); }
        elseif (strpos($part, 's:') === 0)  { $storage = urldecode(substr($part, 2)); }
        elseif (strpos($part, 'x:') === 0) {
            $raw = substr($part, 2);
            $eq  = strpos($raw, '=');
            if ($eq !== false) $extras[] = urldecode(substr($raw, $eq + 1));
        }
    }
    $values = array_merge([$color, $storage], $extras);
    $key = implode('|~|', array_map(function ($v) { return trim((string) $v); }, $values));
    if (isset($variantPrices[$key])) return (int) $variantPrices[$key];
    $n = nexv_norm_variant_key($key);
    foreach ($variantPrices as $k => $v) { if (nexv_norm_variant_key($k) === $n && (int) $v > 0) return (int) $v; }
    return function_exists('nexv_variant_wild_price') ? nexv_variant_wild_price($variantPrices, $key) : 0;
}

/* جواب رو همین الان به مرورگر می‌فرسته و اتصال رو می‌بنده؛ اسکریپت بعدش در پس‌زمینه ادامه می‌ده
   (برای کارهای طولانی مثلِ ارسالِ اعلان به همه؛ مدیر لازم نیست صفحه رو باز نگه داره) */
function nexv_respond_and_continue($json) {
    @ignore_user_abort(true); @set_time_limit(900);
    while (ob_get_level() > 0) @ob_end_clean();
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Connection: close');
        header('Content-Encoding: none');
        header('Content-Length: ' . strlen($json));
    }
    echo $json;
    if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); return; }
    if (function_exists('litespeed_finish_request')) { litespeed_finish_request(); return; }
    @flush();
}
function json_fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function default_products() {
    // قبلاً اینجا چندتا محصول نمونه (آیفون، مک‌بوک و ...) به‌عنوان Placeholder بود.
    // طبق دستور صریح، دیگه هیچ محصول Demo/پیش‌فرضی نباید وجود داشته باشه؛ اگه محصولات
    // واقعی هنوز از پیشخوان وردپرس لود نشده باشن، باید آرایه‌ی خالی برگرده، نه چندتا
    // محصول ساختگی که مشتری فکر کنه این‌ها محصولات واقعی سایت هستن.
    return [];
}

function default_db() {
    return [
        'products' => default_products(),
        'users' => [
            [
                'id' => 1,
                'firstName' => 'مدیر',
                'lastName' => 'سایت',
                'phone' => '09104750001',
                'email' => null,
                'google_id' => null,
                'password_hash' => NEXV_OWNER_PW_HASH_202610,
                'is_admin' => true,
                'is_owner' => true,
                'addresses' => [],
                'created_at' => date('c'),
            ],
        ],
        'next_user_id' => 2,
        'orders' => [],
        'next_order_id' => 1,
        'next_address_id' => 1,
    ];
}

/**
 * خواندن دیتابیس؛ اگه فایل نبود از آخرین بکاپ بازسازی می‌شه، وگرنه از صفر ساخته می‌شه.
 */
function read_db($DB_FILE, $LATEST_JSON) {
    if (file_exists($DB_FILE)) {
        $raw = file_get_contents($DB_FILE);
        $data = json_decode($raw, true);
        if (is_array($data)) return $data;
    }
    if (file_exists($LATEST_JSON)) {
        $raw = file_get_contents($LATEST_JSON);
        $data = json_decode($raw, true);
        if (is_array($data)) {
            write_db_raw($DB_FILE, $data);
            return $data;
        }
    }
    $fresh = default_db();
    write_db_raw($DB_FILE, $fresh);
    return $fresh;
}

function write_db_raw($DB_FILE, $data) {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $fp = fopen($DB_FILE, 'c');
    if ($fp) {
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        fwrite($fp, $json);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $data) {
    write_db_raw($DB_FILE, $data);

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    file_put_contents($LATEST_JSON, $json);
    file_put_contents($BACKUP_DIR . '/backup-' . date('Ymd-His') . '.json', $json);
    /* یک نسخه‌ی روزانه که هیچ‌وقت پاک نمی‌شه (نسخه‌های بالا فقط ۳۰تای آخر نگه داشته می‌شن) */
    $daily = $BACKUP_DIR . '/daily-' . date('Ymd') . '.json';
    file_put_contents($daily, $json);

    $files = glob($BACKUP_DIR . '/backup-*.json');
    if ($files && count($files) > $MAX_BACKUPS) {
        usort($files, function ($a, $b) { return filemtime($a) <=> filemtime($b); });
        $toDelete = array_slice($files, 0, count($files) - $MAX_BACKUPS);
        foreach ($toDelete as $f) { @unlink($f); }
    }
}

function public_user($u) {
    unset($u['admin_tokens']);
    unset($u['password_hash']);
    unset($u['password_plain']);
    if (!empty($u['is_admin'])) { $u['perms'] = nexv_admin_perms($u); $u['is_owner'] = !empty($u['is_owner']); }
    else { unset($u['perms'], $u['is_owner']); }
    return $u;
}

/* ---------------------------------------------------------------------------
   مدیرها: یک «مدیرِ کل» (مالکِ سایت، is_owner) و هر تعداد ادمینِ زیرمجموعه که
   مدیرِ کل برای هرکدوم مشخص می‌کنه به چه بخش‌هایی دسترسی داشته باشه. همه‌ی
   بررسی‌ها سمتِ سرور انجام می‌شه (با توکنِ ۹۰ روزه‌ی هر ادمین).
--------------------------------------------------------------------------- */
function nexv_admin_perm_labels() {
    return [
        'orders'       => 'دیدنِ سفارش‌ها، رسیدها و فاکتورها (+ اعلانِ سفارشِ جدید)',
        'order_status' => 'تغییرِ وضعیتِ سفارش‌ها',
        'customers'    => 'دیدنِ لیستِ مشتری‌ها',
        'notify'       => 'ارسالِ اعلان برای مشتری‌ها',
        'products'     => 'مدیریتِ محصولات، دسته‌ها و مقالات (پیشخوانِ وردپرس)',
    ];
}
function nexv_admin_perms($u) {
    $all = array_keys(nexv_admin_perm_labels());
    if (!empty($u['is_owner'])) return $all;
    if (empty($u['is_admin'])) return [];
    /* ادمین‌های قدیمی (قبل از اضافه‌شدنِ سطحِ دسترسی) همون دسترسیِ کاملِ قبلی رو دارن */
    if (!isset($u['perms']) || !is_array($u['perms'])) return $all;
    return array_values(array_intersect($all, $u['perms']));
}
/* ادمینی که این درخواست رو فرستاده (از روی توکن)، یا null */
function nexv_admin_user() {
    global $db;
    $token = (string) ($_SERVER['HTTP_X_NEXV_ADMIN'] ?? $_GET['t'] ?? '');
    if ($token === '' || !is_array($db) || empty($db['users'])) return null;
    $h = hash('sha256', $token);
    foreach ($db['users'] as $u) {
        if (empty($u['is_admin'])) continue;
        foreach ((array) ($u['admin_tokens'] ?? []) as $t) {
            if (($t['exp'] ?? 0) > time() && hash_equals((string) ($t['h'] ?? ''), $h)) return $u;
        }
    }
    return null;
}
function nexv_admin_token_valid() { return nexv_admin_user() !== null; }
function nexv_owner_user() {
    global $db;
    foreach ((array) ($db['users'] ?? []) as $u) { if (!empty($u['is_owner'])) return $u; }
    return null;
}
function nexv_user_index($id) {
    global $db;
    foreach ($db['users'] as $i => $u) { if ((int) $u['id'] === (int) $id) return $i; }
    return null;
}
function nexv_phone_taken($phone, $exceptId = 0) {
    global $db;
    foreach ($db['users'] as $u) { if (($u['phone'] ?? '') === $phone && (int) $u['id'] !== (int) $exceptId) return true; }
    return false;
}

/* بررسی دسترسی. $perm: null = هر ادمینی، 'owner' = فقط مدیرِ کل، یا یکی از کلیدهای nexv_admin_perm_labels.
   سشنِ واقعیِ مدیرِ وردپرس (manage_options) هم مثلِ مدیرِ کل حساب می‌شه. */
function nexv_require_admin($perm = null) {
    $u = nexv_admin_user();
    if ($u) {
        if ($perm === null) return $u;
        if ($perm === 'owner') { if (!empty($u['is_owner'])) return $u; json_fail('این بخش فقط برای مدیرِ کلِ سایته.', 403); }
        if (in_array($perm, nexv_admin_perms($u), true)) return $u;
        json_fail('شما به این بخش دسترسی ندارید؛ از مدیرِ کلِ سایت بخواهید دسترسی رو براتون فعال کنه.', 403);
    }
    nexv_boot_wp();
    if (function_exists('current_user_can') && current_user_can('manage_options')) {
        return nexv_owner_user() ?: ['id' => 0, 'is_admin' => true, 'is_owner' => true];
    }
    json_fail('دسترسی غیرمجاز. لطفاً یک بار از حساب خارج و دوباره وارد شوید.', 403);
}

/* ---------------------------------------------------------------------------
   توکنِ مدیر: قبلاً دسترسیِ مدیر فقط به سشنِ وردپرس وابسته بود که بعد از ۱۴ روز
   منقضی می‌شد؛ مدیر هنوز در سایت «وارد» دیده می‌شد ولی سفارش‌ها نمیومدن. حالا
   هنگامِ ورودِ مدیر یک توکنِ تصادفیِ ۹۰ روزه ساخته می‌شه (فقط هش‌اش ذخیره می‌شه)
   و مرورگرِ مدیر اون رو همراهِ درخواست‌های مدیریتی می‌فرسته؛ غیرقابل‌جعله.
--------------------------------------------------------------------------- */
function nexv_issue_admin_token(&$db, $userId) {
    $token = bin2hex(random_bytes(24));
    foreach ($db['users'] as &$u) {
        if ((int) $u['id'] !== (int) $userId) continue;
        $list = array_values(array_filter((array) ($u['admin_tokens'] ?? []), function ($t) { return ($t['exp'] ?? 0) > time(); }));
        $list[] = ['h' => hash('sha256', $token), 'exp' => time() + 90 * DAY_SECONDS_NEXV];
        $u['admin_tokens'] = array_slice($list, -10);
        $u['last_login'] = date('c');
        break;
    }
    unset($u);
    return $token;
}
define('DAY_SECONDS_NEXV', 86400);
/* رمزِ مدیرِ کل (فقط هشِ bcrypt نگه داشته می‌شه، نه خودِ رمز) */
define('NEXV_OWNER_PW_HASH_202610', '$2y$12$.G6SmxeskEChRSiGmSm8m.aJgfeecvw6humkomM0gtTYS1L5Hdl7.');
/* رمزِ مدیرِ کل، یکی با سایتِ لوازم یدکی (درخواستِ آبان ۱۴۰۵) */
define('NEXV_OWNER_PW_HASH_202611B', '$2y$12$2JJdq.tG20kXNKpX19msWuaZGqIzSH2/Ss6UlMyZ47x3t/NHtbnH2');

$db = read_db($DB_FILE, $LATEST_JSON);

/* ---------- migrate/repair older db.json files ---------- */
$db_dirty = false;
if (!isset($db['orders']) || !is_array($db['orders'])) { $db['orders'] = []; $db_dirty = true; }
if (!isset($db['next_order_id'])) {
    $maxId = 0;
    foreach ($db['orders'] as $o) { $maxId = max($maxId, (int) ($o['id'] ?? 0)); }
    $db['next_order_id'] = $maxId + 1;
    $db_dirty = true;
}
if (!isset($db['next_address_id'])) { $db['next_address_id'] = 1; $db_dirty = true; }

/* بازیابیِ خودکار: هر سفارشی که در آرشیو هست ولی در db.json نیست، برگردونده می‌شه */
$nexv_arch_files = (array) glob($ARCHIVE_DIR . '/order-*.json');
if (count($nexv_arch_files) > count($db['orders'])) {
    $have = [];
    foreach ($db['orders'] as $o) { $have[(int) $o['id'] . '|' . ($o['created_at'] ?? '')] = true; }
    foreach (nexv_archived_orders($ARCHIVE_DIR) as $ao) {
        if (!isset($have[(int) $ao['id'] . '|' . ($ao['created_at'] ?? '')])) { $db['orders'][] = $ao; $db_dirty = true; }
    }
    usort($db['orders'], function ($a, $b) { return strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? '')) ?: ((int) $a['id'] <=> (int) $b['id']); });
}
$nexv_max_order = 0;
foreach ($db['orders'] as $o) { $nexv_max_order = max($nexv_max_order, (int) ($o['id'] ?? 0)); }
foreach ($nexv_arch_files as $f) { if (preg_match('/order-(\d+)/', basename($f), $m)) $nexv_max_order = max($nexv_max_order, (int) $m[1]); }
if ((int) $db['next_order_id'] <= $nexv_max_order) { $db['next_order_id'] = $nexv_max_order + 1; $db_dirty = true; }
/* سفارش‌هایی که قبل از اضافه‌شدنِ آرشیو ثبت شدن، یک‌بار آرشیو می‌شن */
if (count((array) glob($ARCHIVE_DIR . '/order-*.json')) < count($db['orders'])) {
    foreach ($db['orders'] as $o) {
        if (!file_exists($ARCHIVE_DIR . '/order-' . (int) $o['id'] . '.json')) nexv_archive_order($ARCHIVE_DIR, $o, 'backfill');
    }
}
unset($nexv_arch_files, $nexv_max_order);

foreach ($db['users'] as &$u) {
    if (!isset($u['addresses']) || !is_array($u['addresses'])) {
        $u['addresses'] = [];
        // اگه از نسخه‌ی قبلی، آدرس تخت (province/city/...) روی خودِ کاربر ذخیره شده، به یک آدرس توی لیست جدید تبدیلش کن.
        $legacyAddr = trim((string) ($u['fullAddress'] ?? ''));
        if ($legacyAddr !== '') {
            $u['addresses'][] = [
                'id' => $db['next_address_id']++,
                'label' => 'آدرس اصلی',
                'province' => $u['province'] ?? '', 'city' => $u['city'] ?? '',
                'district' => $u['district'] ?? '', 'plaque' => $u['plaque'] ?? '',
                'unit' => $u['unit'] ?? '', 'postalCode' => $u['postalCode'] ?? '',
                'fullAddress' => $legacyAddr,
            ];
        }
        $db_dirty = true;
    }
}
unset($u);

/* مدیرِ کل (مالکِ سایت): یک‌بار با شماره‌ی 09104750001 مشخص می‌شه و از اون به بعد با
   علامتِ is_owner شناخته می‌شه؛ پس اگه شماره یا رمزش رو از پنل عوض کنه، دیگه هیچ حسابِ
   پیش‌فرضی با شماره‌ی قبلی ساخته نمی‌شه. شماره‌ی مدیرِ قبلی هم دسترسیِ ادمین نداره. */
$ADMIN_PHONE = '09104750001';
$OLD_ADMIN_PHONE = '09999658195';
if (!isset($db['migrations']) || !is_array($db['migrations'])) { $db['migrations'] = []; }
$ownerIdx = null;
foreach ($db['users'] as $i => $u) { if (!empty($u['is_owner'])) { $ownerIdx = $i; break; } }
if ($ownerIdx === null) {
    foreach ($db['users'] as $i => $u) { if (($u['phone'] ?? '') === $ADMIN_PHONE && !empty($u['is_admin'])) { $ownerIdx = $i; break; } }
    if ($ownerIdx === null) foreach ($db['users'] as $i => $u) { if (($u['phone'] ?? '') === $ADMIN_PHONE) { $ownerIdx = $i; break; } }
    if ($ownerIdx !== null) { $db['users'][$ownerIdx]['is_owner'] = true; $db_dirty = true; }
}
if ($ownerIdx === null) {
    $db['users'][] = [
        'id' => $db['next_user_id'],
        'firstName' => 'مدیر',
        'lastName' => 'سایت',
        'phone' => $ADMIN_PHONE,
        'email' => null,
        'google_id' => null,
        'password_hash' => NEXV_OWNER_PW_HASH_202610,
        'is_admin' => true,
        'is_owner' => true,
        'addresses' => [],
        'created_at' => date('c'),
    ];
    $db['next_user_id']++;
    $ownerIdx = count($db['users']) - 1;
    $db['migrations']['owner_pw_202610'] = date('c');
    $db_dirty = true;
}
if (empty($db['users'][$ownerIdx]['is_admin'])) { $db['users'][$ownerIdx]['is_admin'] = true; $db_dirty = true; }
/* رمزِ جدیدِ مدیرِ کل (درخواستِ مهر ۱۴۰۵) — فقط یک‌بار؛ همه‌ی ورودهای قبلیِ مدیر باطل می‌شن */
if (empty($db['migrations']['owner_pw_202610'])) {
    $db['users'][$ownerIdx]['password_hash'] = NEXV_OWNER_PW_HASH_202610;
    $db['users'][$ownerIdx]['admin_tokens'] = [];
    $db['migrations']['owner_pw_202610'] = date('c');
    $db_dirty = true;
}
/* رمزِ مدیرِ کل = همون رمزِ سایتِ لوازم یدکی (آبان ۱۴۰۵) — فقط یک‌بار؛ ورودهای قبلیِ مدیر باطل می‌شن */
if (empty($db['migrations']['owner_pw_202611b'])) {
    $db['users'][$ownerIdx]['password_hash'] = NEXV_OWNER_PW_HASH_202611B;
    $db['users'][$ownerIdx]['admin_tokens'] = [];
    $db['migrations']['owner_pw_202611b'] = date('c');
    $db_dirty = true;
}
/* رمزِ حساب‌های ادمین هیچ‌وقت به‌صورتِ متنِ ساده نگه داشته نمی‌شه */
foreach ($db['users'] as &$u) {
    if (!empty($u['is_admin']) && isset($u['password_plain'])) { unset($u['password_plain']); $db_dirty = true; }
    if (($u['phone'] ?? '') === $OLD_ADMIN_PHONE && empty($u['is_owner']) && !empty($u['is_admin']) && !isset($u['perms'])) { $u['is_admin'] = false; $db_dirty = true; }
}
unset($u, $ownerIdx);
if ($db_dirty) { save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db); }

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?: [];

switch ($action) {

    case 'products': {
        $json = nexv_wp_products_json();
        if ($json) {
            nexv_pub_cache_store('products', $json);
            if (!empty($GLOBALS['nexv_products_home_json'])) nexv_pub_cache_store('products_home', $GLOBALS['nexv_products_home_json']);
            echo $json;
        } else {
            // دیگه هیچ‌وقت محصولات Demo/پیش‌فرض جایگزین نمی‌شن؛ اگه محصولی از پیشخوان
            // وردپرس برنگشت، صادقانه یه آرایه‌ی خالی برمی‌گردونیم تا سمتِ سایت بفهمه
            // واقعاً محصولی نیست (یا مشکلی پیش اومده)، نه اینکه محصولاتِ ساختگی نشون بده.
            echo json_encode(['success' => true, 'products' => [], 'source' => 'empty'], JSON_UNESCAPED_UNICODE);
        }
        break;
    }

    case 'categories': {
        $tree = nexv_wp_category_tree();
        $json = json_encode(['success' => true, 'categories' => $tree ?: []], JSON_UNESCAPED_UNICODE);
        if ($tree) nexv_pub_cache_store('categories', $json);
        echo $json;
        break;
    }

    case 'articles': {
        $articles = nexv_wp_articles();
        $json = json_encode(['success' => true, 'articles' => $articles ?: []], JSON_UNESCAPED_UNICODE);
        if ($articles) nexv_pub_cache_store('articles', $json);
        echo $json;
        break;
    }

    case 'add_product': {
        nexv_require_admin('products');
        $p = $input;
        if (empty($p['title']) || !isset($p['price'])) json_fail('عنوان و قیمت الزامی است.');
        $id = $p['id'] ?? ('p' . substr(md5(uniqid('', true)), 0, 8));
        $db['products'][] = [
            'id' => $id, 'cat' => $p['cat'] ?? 'acc', 'color' => $p['color'] ?? '#6a4dff',
            'ic' => $p['ic'] ?? 'disc', 'title' => $p['title'], 'spec' => $p['spec'] ?? '',
            'price' => (int) $p['price'], 'badge' => $p['badge'] ?? null,
        ];
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'id' => $id], JSON_UNESCAPED_UNICODE);
        break;
    }

    case 'update_product': {
        nexv_require_admin('products');
        $p = $input;
        if (empty($p['id'])) json_fail('شناسه‌ی محصول الزامی است.');
        foreach ($db['products'] as &$row) {
            if ($row['id'] === $p['id']) {
                foreach (['cat','color','ic','title','spec','badge'] as $f) {
                    if (isset($p[$f])) $row[$f] = $p[$f];
                }
                if (isset($p['price'])) $row['price'] = (int) $p['price'];
            }
        }
        unset($row);
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        break;
    }

    case 'delete_product': {
        nexv_require_admin('products');
        $id = $input['id'] ?? $_GET['id'] ?? '';
        if (!$id) json_fail('شناسه‌ی محصول الزامی است.');
        $db['products'] = array_values(array_filter($db['products'], function ($row) use ($id) { return $row['id'] !== $id; }));
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        break;
    }

    case 'register': {
        $phone = preg_replace('/[^0-9]/', '', $input['phone'] ?? '');
        $password = (string) ($input['password'] ?? '');
        $firstName = trim($input['firstName'] ?? '');
        $lastName  = trim($input['lastName'] ?? '');

        if (!preg_match('/^09\d{9}$/', $phone)) json_fail('شماره موبایل معتبر نیست.');
        if ($firstName === '' || $lastName === '') json_fail('نام و نام خانوادگی الزامی است.');
        if (strlen($password) < 6) json_fail('رمز عبور باید حداقل ۶ کاراکتر باشد.');

        foreach ($db['users'] as $u) {
            if ($u['phone'] === $phone) json_fail('کاربری با این شماره موبایل قبلاً ثبت‌نام کرده است. لطفاً وارد شوید.');
        }

        $newUser = [
            'id' => $db['next_user_id'],
            'firstName' => $firstName,
            'lastName' => $lastName,
            'phone' => $phone,
            'email' => null,
            'google_id' => null,
            'password_hash' => nexv_hash_password($password),
            'password_plain' => $password,
            'is_admin' => false,
            'addresses' => [],
            'created_at' => date('c'),
        ];
        $db['users'][] = $newUser;
        $db['next_user_id']++;
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'user' => public_user($newUser)], JSON_UNESCAPED_UNICODE);
        break;
    }

    case 'login': {
        $identifier = trim((string) ($input['identifier'] ?? $input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $found = null;
        if (strpos($identifier, '@') !== false) {
            $emailLower = strtolower($identifier);
            foreach ($db['users'] as $u) {
                if (strtolower((string) ($u['email'] ?? '')) === $emailLower) { $found = $u; break; }
            }
        } else {
            $phoneDigits = preg_replace('/[^0-9]/', '', $identifier);
            foreach ($db['users'] as $u) {
                if ($u['phone'] === $phoneDigits) { $found = $u; break; }
            }
        }
        if (!$found || empty($found['password_hash']) || !password_verify($password, $found['password_hash'])) {
            json_fail('شماره موبایل/ایمیل یا رمز عبور اشتباه است.', 401);
        }
        /* حساب‌هایی که با هزینه‌ی قبلی (cost=12) ساخته شدن، همون یک‌بار بعد از
           ورودِ موفق با هزینه‌ی جدید بازنویسی می‌شن؛ از ورودِ بعدی به بعد سریعه. */
        if (nexv_password_needs_rehash($found['password_hash'])) {
            $newHash = nexv_hash_password($password);
            foreach ($db['users'] as &$uRef) {
                if ((int) $uRef['id'] === (int) $found['id']) { $uRef['password_hash'] = $newHash; break; }
            }
            unset($uRef);
            $found['password_hash'] = $newHash;
            save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        }

        // فقط برای مدیر لازمه سشنِ وردپرس ساخته بشه؛ کاربرِ عادی اصلاً وردپرس رو لود نمی‌کنه
        $adminToken = null;
        if (!empty($found['is_admin'])) {
            $adminToken = nexv_issue_admin_token($db, $found['id']);
            save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
            nexv_boot_wp();
            if (function_exists('nexv_bridge_wp_session')) { nexv_bridge_wp_session($found['phone'], public_user($found)); }
        }
        echo json_encode(['success' => true, 'user' => public_user($found), 'adminToken' => $adminToken], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- خروج: هم حساب XAPPLE (سمت کاربر با جاوااسکریپت) هم سشن واقعی وردپرس (اگه بریج شده بود) پاک بشه ---------- */
    case 'logout': {
        // فقط اگه واقعاً سشنِ وردپرسی وجود داره (یعنی مدیر بوده) وردپرس لود می‌شه
        $hasWpCookie = false;
        foreach (array_keys($_COOKIE) as $ck) { if (strpos($ck, 'wordpress_logged_in') === 0) { $hasWpCookie = true; break; } }
        if ($hasWpCookie) { nexv_boot_wp(); }
        if (function_exists('wp_logout')) { wp_logout(); }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- ورود/ثبت‌نام با گوگل ---------- */
    case 'google_login': {
        $credential = $input['credential'] ?? '';
        if (!$credential) json_fail('توکن گوگل ارسال نشده است.');

        $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($credential);
        $ctx = stream_context_create(['http' => ['timeout' => 15]]);
        $response = @file_get_contents($verifyUrl, false, $ctx);
        if ($response === false) json_fail('اعتبارسنجی توکن گوگل ممکن نشد.', 500);

        $payload = json_decode($response, true);
        if (empty($payload['email']) || empty($payload['sub'])) {
            json_fail('توکن گوگل معتبر نیست.', 400);
        }
        if (GOOGLE_CLIENT_ID !== '' && ($payload['aud'] ?? '') !== GOOGLE_CLIENT_ID) {
            json_fail('توکن گوگل برای این سایت صادر نشده است.', 400);
        }

        $email = strtolower($payload['email']);
        $googleId = $payload['sub'];
        $firstName = $payload['given_name'] ?? ($payload['name'] ?? 'کاربر');
        $lastName  = $payload['family_name'] ?? '';

        $found = null;
        foreach ($db['users'] as &$u) {
            if (($u['email'] ?? null) === $email || ($u['google_id'] ?? null) === $googleId) {
                $u['google_id'] = $googleId;
                $found = $u;
                break;
            }
        }
        unset($u);

        if (!$found) {
            $newUser = [
                'id' => $db['next_user_id'],
                'firstName' => $firstName,
                'lastName' => $lastName,
                'phone' => null,
                'email' => $email,
                'google_id' => $googleId,
                'password_hash' => null,
                'is_admin' => false,
                'created_at' => date('c'),
            ];
            $db['users'][] = $newUser;
            $db['next_user_id']++;
            $found = $newUser;
        }

        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'user' => public_user($found)], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- ویرایش اطلاعات شخصی (نام، نام‌خانوادگی، تماس، ایمیل) ---------- */
    case 'update_profile': {
        $id = (int) ($input['id'] ?? 0);
        if (!$id) json_fail('ابتدا وارد حساب کاربری خود شوید.');

        $firstName = trim((string) ($input['firstName'] ?? ''));
        $lastName  = trim((string) ($input['lastName'] ?? ''));
        $phone     = trim((string) ($input['phone'] ?? ''));
        $email     = trim((string) ($input['email'] ?? ''));
        if ($firstName === '' || $lastName === '' || $phone === '') {
            json_fail('نام، نام‌خانوادگی و شماره تماس الزامی است.');
        }
        if (!preg_match('/^09\d{9}$/', $phone)) json_fail('شماره موبایل باید ۱۱ رقم و به‌صورت 09xxxxxxxxx باشد.');

        /* حسابِ ادمین‌ها فقط با توکنِ خودِ همون ادمین ویرایش می‌شه (کسی نتونه شماره‌ی مدیر رو عوض کنه) */
        $nexv_t = nexv_user_index($id);
        if ($nexv_t !== null && !empty($db['users'][$nexv_t]['is_admin'])) {
            $nexv_me = nexv_admin_user();
            if (!$nexv_me || (int) $nexv_me['id'] !== $id) json_fail('برای ویرایشِ حسابِ ادمین، یک بار خارج و دوباره وارد شوید.', 403);
        }
        if (nexv_phone_taken($phone, $id)) json_fail('این شماره موبایل متعلق به حسابِ دیگری است.');

        $updated = null;
        foreach ($db['users'] as &$u) {
            if ((int) $u['id'] === $id) {
                $u['firstName'] = $firstName;
                $u['lastName']  = $lastName;
                $u['phone']     = $phone;
                if ($email !== '') $u['email'] = $email;
                $updated = $u;
                break;
            }
        }
        unset($u);

        if (!$updated) json_fail('کاربر پیدا نشد.', 404);
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'user' => public_user($updated)], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- افزودن یک آدرس جدید ---------- */
    case 'add_address': {
        $id = (int) ($input['id'] ?? 0);
        if (!$id) json_fail('ابتدا وارد حساب کاربری خود شوید.');

        $addr = [
            'id'          => $db['next_address_id'],
            'label'       => trim((string) ($input['label'] ?? '')) ?: 'آدرس',
            'province'    => trim((string) ($input['province'] ?? '')),
            'city'        => trim((string) ($input['city'] ?? '')),
            'district'    => trim((string) ($input['district'] ?? '')),
            'plaque'      => trim((string) ($input['plaque'] ?? '')),
            'unit'        => trim((string) ($input['unit'] ?? '')),
            'postalCode'  => trim((string) ($input['postalCode'] ?? '')),
            'fullAddress' => trim((string) ($input['fullAddress'] ?? '')),
        ];
        foreach (['province', 'city', 'district', 'plaque', 'unit', 'postalCode', 'fullAddress'] as $f) {
            if ($addr[$f] === '') json_fail('لطفاً همه‌ی فیلدهای آدرس را کامل کنید.');
        }
        if (!preg_match('/^\d{10}$/', $addr['postalCode'])) json_fail('کد پستی باید دقیقاً ۱۰ رقم باشد.');

        $updated = null;
        foreach ($db['users'] as &$u) {
            if ((int) $u['id'] === $id) {
                if (!isset($u['addresses']) || !is_array($u['addresses'])) $u['addresses'] = [];
                $u['addresses'][] = $addr;
                $updated = $u;
                break;
            }
        }
        unset($u);
        if (!$updated) json_fail('کاربر پیدا نشد.', 404);
        $db['next_address_id']++;
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'user' => public_user($updated)], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- ویرایش یک آدرس موجود ---------- */
    case 'update_address': {
        $id = (int) ($input['id'] ?? 0);
        $addressId = (int) ($input['addressId'] ?? 0);
        if (!$id || !$addressId) json_fail('اطلاعات ناقص است.');
        if (isset($input['postalCode']) && !preg_match('/^\d{10}$/', trim((string) $input['postalCode']))) {
            json_fail('کد پستی باید دقیقاً ۱۰ رقم باشد.');
        }

        $updated = null;
        foreach ($db['users'] as &$u) {
            if ((int) $u['id'] === $id) {
                foreach ($u['addresses'] as &$a) {
                    if ((int) $a['id'] === $addressId) {
                        foreach (['label', 'province', 'city', 'district', 'plaque', 'unit', 'postalCode', 'fullAddress'] as $f) {
                            if (isset($input[$f])) $a[$f] = trim((string) $input[$f]);
                        }
                        break;
                    }
                }
                unset($a);
                $updated = $u;
                break;
            }
        }
        unset($u);
        if (!$updated) json_fail('کاربر یا آدرس پیدا نشد.', 404);
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'user' => public_user($updated)], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- حذف یک آدرس ---------- */
    case 'delete_address': {
        $id = (int) ($input['id'] ?? 0);
        $addressId = (int) ($input['addressId'] ?? 0);
        if (!$id || !$addressId) json_fail('اطلاعات ناقص است.');

        $updated = null;
        foreach ($db['users'] as &$u) {
            if ((int) $u['id'] === $id) {
                $u['addresses'] = array_values(array_filter($u['addresses'], function ($a) use ($addressId) { return (int) $a['id'] !== $addressId; }));
                $updated = $u;
                break;
            }
        }
        unset($u);
        if (!$updated) json_fail('کاربر پیدا نشد.', 404);
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'user' => public_user($updated)], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- ثبت سفارش (کارت‌به‌کارت) + بارگذاری تصویر رسید ---------- */
    case 'create_order': {
        $userId = (int) ($input['userId'] ?? 0);
        $addressId = (int) ($input['addressId'] ?? 0);
        $items  = $input['items'] ?? [];
        $shippingMethod = (string) ($input['shippingMethod'] ?? 'post');
        /* هزینه‌ی ارسال هرگز از سمت مرورگر پذیرفته نمی‌شه؛ سمتِ سرور و بر اساسِ
           همون روش‌های ارسالِ تعریف‌شده‌ی سایت محاسبه می‌شه (فقط پست هزینه داره،
           بقیه پس‌کرایه‌ان). مقدارِ پست با همونی که در سایت به مشتری نشون داده می‌شه یکیه. */
        $NEXV_SHIPPING_FEES = ['post' => 190000, 'tipax' => 0, 'mahex' => 0, 'peyk' => 0];
        $shippingFee = $NEXV_SHIPPING_FEES[$shippingMethod] ?? 190000;
        $itemsTotal = 0; // پایین‌تر از روی قیمتِ واقعیِ محصولات (نه ورودیِ کاربر) محاسبه می‌شه
        $receiptData = (string) ($input['receiptImage'] ?? '');

        if (!$userId) json_fail('ابتدا وارد حساب کاربری خود شوید.');
        if (!$addressId) json_fail('لطفاً یک آدرس برای ارسال انتخاب کنید.');
        if (empty($items) || !is_array($items)) json_fail('سبد خرید خالی است.');
        if ($receiptData === '') json_fail('لطفاً تصویر رسید واریزی را ارسال کنید.');

        $user = null;
        foreach ($db['users'] as $u) { if ((int) $u['id'] === $userId) { $user = $u; break; } }
        if (!$user) json_fail('کاربر پیدا نشد.', 404);

        $address = null;
        foreach (($user['addresses'] ?? []) as $a) { if ((int) $a['id'] === $addressId) { $address = $a; break; } }
        if (!$address) json_fail('آدرس انتخاب‌شده پیدا نشد.');

        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/i', $receiptData, $m)) {
            json_fail('فرمت تصویر رسید نامعتبر است.');
        }
        $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $bin = base64_decode($m[2]);
        if ($bin === false || strlen($bin) < 100) json_fail('تصویر رسید قابل خواندن نیست.');
        if (strlen($bin) > 6 * 1024 * 1024) json_fail('حجم تصویر رسید زیاد است (حداکثر ۶ مگابایت).');

        $orderId  = $db['next_order_id'];
        $filename = 'receipt_' . $orderId . '_' . time() . '_' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
        if (@file_put_contents($RECEIPTS_DIR . '/' . $filename, $bin) === false) {
            json_fail('ذخیره‌ی تصویر رسید ممکن نشد.', 500);
        }

        /* قیمتِ هر کالا از قیمتِ واقعیِ همون محصول در پیشخوان وردپرس خونده می‌شه،
           نه از مقداری که مرورگر فرستاده؛ این‌طوری کسی نمی‌تونه با دستکاریِ درخواست،
           محصول رو ارزون‌تر ثبت کنه. کلیدِ سبد ممکنه شاملِ متغیر (رنگ/حجم) باشه، پس
           شناسه‌ی پایه‌ی محصول از قبل از «::» جدا می‌شه. */
        /* فقط همون محصولاتِ داخلِ سبد خونده می‌شن (قبلاً کلِ کاتالوگِ ۵۰۰+ محصولی ساخته
           می‌شد و ثبت سفارش رو چند ثانیه کند می‌کرد). */
        $priceMap = [];
        $variantPriceMap = [];
        foreach ($items as $it) {
            $bid = (int) explode('::', (string) ($it['id'] ?? ''))[0];
            if (!$bid || isset($priceMap[(string) $bid]) || !function_exists('get_post_type') || get_post_type($bid) !== 'nexv_product') continue;
            $priceMap[(string) $bid] = (int) get_post_meta($bid, '_nexv_price', true);
            $variantPriceMap[(string) $bid] = function_exists('nexv_variant_prices') ? nexv_variant_prices($bid) : [];
        }
        $cleanItems = [];
        $computedTotal = 0;
        foreach ($items as $it) {
            $rawId  = (string) ($it['id'] ?? '');
            $baseId = explode('::', $rawId)[0];
            $qty    = max(1, (int) ($it['qty'] ?? 1));
            $price  = isset($priceMap[$baseId]) ? $priceMap[$baseId] : (int) ($it['price'] ?? 0);
            /* اگه این ترکیبِ متغیر قیمتِ اختصاصی داشته باشه، همون قیمت جایگزین می‌شه؛
               کلیدِ ترکیب از خودِ کلیدِ سبد بازخونی می‌شه، نه از عددی که مرورگر فرستاده. */
            $variantPrice = nexv_variant_price_from_cart_key($rawId, $variantPriceMap[$baseId] ?? []);
            if ($variantPrice > 0) $price = $variantPrice;
            $computedTotal += $price * $qty;
            $cleanItems[] = [
                'id'    => $rawId,
                'title' => (string) ($it['title'] ?? ''),
                'qty'   => $qty,
                'price' => $price,
            ];
        }
        $itemsTotal = $computedTotal;

        $order = [
            'id' => $orderId,
            'userId' => $userId,
            'customerName' => trim(($user['firstName'] ?? '') . ' ' . ($user['lastName'] ?? '')),
            'phone' => $user['phone'] ?? '',
            'address' => $address,
            'items' => $cleanItems,
            'itemsTotal' => $itemsTotal,
            'shippingFee' => $shippingFee,
            'shippingMethod' => $shippingMethod,
            'grandTotal' => $itemsTotal + $shippingFee,
            'receiptUrl' => $RECEIPTS_URL . '/' . $filename,
            'status' => 'pending',
            'created_at' => date('c'),
        ];
        $order['statusHistory'] = [['status' => 'pending', 'at' => $order['created_at']]];
        $db['orders'][] = $order;
        $db['next_order_id']++;
        nexv_archive_order($ARCHIVE_DIR, $order, 'created');   // اول آرشیوِ دائمی
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        if (function_exists('nexv_mirror_order_to_wp')) { try { nexv_mirror_order_to_wp($order); } catch (\Throwable $e) {} }   // نسخه‌ی سوم در دیتابیسِ وردپرس
        /* اول جوابِ مشتری فرستاده می‌شه؛ اطلاع‌رسانی به مدیر بعدش و بدون معطل‌کردنِ مشتری */
        echo json_encode(['success' => true, 'order' => $order], JSON_UNESCAPED_UNICODE);
        $nexv_detached = false;
        if (function_exists('fastcgi_finish_request')) { @fastcgi_finish_request(); $nexv_detached = true; }
        elseif (function_exists('litespeed_finish_request')) { @litespeed_finish_request(); $nexv_detached = true; }
        if (function_exists('nexv_notify_new_order')) { @nexv_notify_new_order($order, $nexv_detached); }
        break;
    }

    /* ---------- سفارش‌های خودِ مشتری (قسمت «سفارشات من») ---------- */
    case 'list_my_orders': {
        $userId = (int) ($_GET['userId'] ?? $input['userId'] ?? 0);
        if (!$userId) json_fail('ابتدا وارد حساب کاربری خود شوید.');
        $mine = array_values(array_filter($db['orders'], function ($o) use ($userId) { return (int) $o['userId'] === $userId; }));
        $mine = array_reverse($mine);
        echo json_encode(['success' => true, 'orders' => $mine], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- پیشخوان مدیریت: فهرست سفارش‌ها (فقط ادمین) ---------- */
    case 'list_orders': {
        nexv_require_admin('orders');
        $orders = array_reverse($db['orders']);
        echo json_encode(['success' => true, 'orders' => $orders], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- پیشخوان مدیریت: صفحه‌ی قابل‌چاپِ فاکتور برای یک سفارش (فقط ادمین) ----------
       این اکشن به‌جای JSON، یک صفحه‌ی HTML مستقل و آماده‌ی چاپ (قواره‌ی A5) برمی‌گردونه؛
       ادمین از پیشخوان روش کلیک می‌کنه، توی تب جدید باز می‌شه، و از همون‌جا Ctrl+P یا
       دکمه‌ی چاپِ خودِ صفحه رو می‌زنه (خروجی چاپگر یا PDF، برای چسبوندن روی کارتن). */
    case 'invoice': {
        $nexv_inv_admin = nexv_admin_user();
        if (!($nexv_inv_admin && in_array('orders', nexv_admin_perms($nexv_inv_admin), true)) && !(function_exists('current_user_can') && current_user_can('manage_options'))) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'دسترسی غیرمجاز.'; break; }

        $orderId = (int) ($_GET['order_id'] ?? 0);
        $order = null;
        foreach ($db['orders'] as $o) { if ((int) $o['id'] === $orderId) { $order = $o; break; } }
        if (!$order) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'سفارش پیدا نشد.'; break; }

        /* فاکتورِ A5 سیاه‌وسفید (invoice.php)؛ فرستنده از «درباره ما»، گیرنده از اطلاعاتِ سفارش */
        if (!function_exists('nexv_render_invoice') && defined('ABSPATH')) require_once __DIR__ . '/invoice.php';
        nexv_render_invoice($order);
        break;
    }

    /* ---------- پیشخوان مدیریت: فهرست مشتریان (فقط ادمین) ----------
       شامل رمز عبورِ خواناست (فقط برای این‌که در صورت فراموشی، مدیر بتونه
       به مشتری بگه رمزش چیه)؛ توجه: این یعنی رمزها اینجا به‌صورت متن ساده
       هم نگه داشته می‌شن، پس این فهرست باید فقط دست ادمین باشه. */
    case 'list_customers': {
        nexv_require_admin('customers');
        $customers = [];
        foreach ($db['users'] as $u) {
            if (!empty($u['is_admin'])) continue;
            $customers[] = [
                'id' => $u['id'],
                'firstName' => $u['firstName'] ?? '',
                'lastName' => $u['lastName'] ?? '',
                'phone' => $u['phone'] ?? '',
                'email' => $u['email'] ?? '',
                'password' => $u['password_plain'] ?? '',
                'google' => !empty($u['google_id']),
                'addresses' => $u['addresses'] ?? [],
                'created_at' => $u['created_at'] ?? '',
            ];
        }
        echo json_encode(['success' => true, 'customers' => array_reverse($customers)], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- پیشخوان مدیریت: تغییر وضعیت سفارش (فقط ادمین) ---------- */
    case 'update_order_status': {
        nexv_require_admin('order_status');

        $orderId = (int) ($input['orderId'] ?? 0);
        $status  = (string) ($input['status'] ?? '');
        $validStatuses = ['pending', 'confirmed', 'rejected', 'packing', 'courier', 'shipped'];
        if (!in_array($status, $validStatuses, true)) json_fail('وضعیت نامعتبر است.');

        $found = null;
        foreach ($db['orders'] as &$o) {
            if ((int) $o['id'] === $orderId) {
                $o['status'] = $status;
                $o['statusHistory'] = array_merge((array) ($o['statusHistory'] ?? []), [['status' => $status, 'at' => date('c')]]);
                $found = $o;
                break;
            }
        }
        unset($o);
        if (!$found) json_fail('سفارش پیدا نشد.', 404);
        nexv_archive_order($ARCHIVE_DIR, $found, 'status:' . $status);
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        if (function_exists('nexv_mirror_order_to_wp')) { try { nexv_mirror_order_to_wp($found); } catch (\Throwable $e) {} }
        echo json_encode(['success' => true, 'order' => $found], JSON_UNESCAPED_UNICODE);
        break;
    }

    /* ---------- حذفِ کاملِ یک سفارش (فقط مدیر) ---------- */
    /* ---------- حذفِ سفارش غیرفعاله: سفارش‌ها هیچ‌وقت پاک نمی‌شن (به درخواستِ مدیر سایت) ---------- */
    case 'delete_order': {
        nexv_require_admin('orders');
        json_fail('حذف سفارش غیرفعال است؛ سفارش‌ها برای همیشه نگه داشته می‌شوند. برای کنار گذاشتنِ یک سفارش، وضعیتش را «رد شد» کنید.', 403);
        break;
    }

    /* ---------- اعلان‌ها (Web Push) ---------- */
    /* کلیدِ عمومیِ اعلان (عمومیه و برای ثبتِ هر دستگاه لازمه) */
    case 'push_vapid': {
        nexv_boot_wp();
        $v = function_exists('nexv_vapid') ? nexv_vapid() : null;
        if (!$v) json_fail('ساخت کلید اعلان روی این هاست ممکن نشد (OpenSSL).', 500);
        echo json_encode(['success' => true, 'publicKey' => $v['public']], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* ثبتِ یک دستگاه؛ اگه درخواست با توکنِ معتبرِ مدیر بیاد، دستگاه «مدیر» ثبت می‌شه و اعلانِ سفارشِ جدید هم می‌گیره */
    case 'push_subscribe': {
        $nexv_sub_admin = nexv_admin_user();
        $isAdmin = $nexv_sub_admin && in_array('orders', nexv_admin_perms($nexv_sub_admin), true);
        if (!empty($input['old']) && is_string($input['old'])) nexv_pl_unsubscribe($DATA_DIR, $input['old']);
        $uid = isset($input['userId']) && is_numeric($input['userId']) ? (int) $input['userId'] : null;
        $s = nexv_pl_subscribe($DATA_DIR, (array) ($input['subscription'] ?? []), $isAdmin, (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), $uid);
        if (!$s) json_fail('ثبتِ این دستگاه ممکن نشد.');
        echo json_encode(['success' => true, 'role' => $s['r']], JSON_UNESCAPED_UNICODE);
        break;
    }
    case 'push_unsubscribe': {
        nexv_pl_unsubscribe($DATA_DIR, (string) ($input['endpoint'] ?? ''));
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* سرویس‌ورکر وقتی اعلان بدونِ محتوا رسیده، آخرین پیامِ همون دستگاه رو از اینجا می‌گیره */
    case 'push_pull': {
        $m = nexv_pl_pull($DATA_DIR, (string) ($input['endpoint'] ?? ''));
        echo json_encode(['success' => true, 'message' => $m], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* آمارِ دستگاه‌ها برای صفحه‌ی «اعلان‌ها»ی مدیر */
    case 'push_stats': {
        nexv_require_admin('notify');
        $st = nexv_pl_read($DATA_DIR);
        $c = nexv_pl_counts($DATA_DIR);
        echo json_encode(['success' => true, 'counts' => $c, 'last' => $st['last'] ?? null], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* ارسالِ یک اعلان برای همه‌ی دستگاه‌هایی که اجازه‌ی اعلان دادن (فقط مدیر) */
    case 'push_broadcast': {
        nexv_require_admin('notify'); nexv_boot_wp();
        $title = trim((string) ($input['title'] ?? ''));
        $body  = trim((string) ($input['body'] ?? ''));
        $url   = trim((string) ($input['url'] ?? ''));
        if ($body === '') json_fail('متنِ اعلان رو بنویسید.');
        if ($url !== '' && !preg_match('#^(https?://|/)#i', $url)) $url = '';
        $v = function_exists('nexv_vapid') ? nexv_vapid() : null;
        if (!$v) json_fail('کلیدِ اعلان روی این هاست ساخته نشد (OpenSSL).', 500);
        $pc = nexv_pl_counts($DATA_DIR);
        if (!$pc['total']) json_fail('هنوز هیچ دستگاهی اجازه‌ی اعلان نداده.');
        /* تأییدیه همون لحظه برمی‌گرده؛ ارسال به تک‌تکِ دستگاه‌ها در پس‌زمینه انجام می‌شه و نتیجه‌ش
           در «آخرین ارسال» (push_stats) ثبت می‌شه */
        nexv_respond_and_continue(json_encode(['success' => true, 'queued' => true, 'result' => ['sent' => 0, 'total' => (int) $pc['total'], 'removed' => 0]], JSON_UNESCAPED_UNICODE));
        nexv_pl_send($DATA_DIR, $v, 'all', ['title' => $title !== '' ? $title : 'XAPPLE', 'body' => $body, 'url' => $url, 'tag' => 'nexv-news-' . time()], function_exists('nexv_push_subject') ? nexv_push_subject() : 'mailto:admin@xapple.shop');
        exit;
    }
    case 'push_test': {
        nexv_require_admin('orders'); nexv_boot_wp();
        $v = function_exists('nexv_vapid') ? nexv_vapid() : null;
        if (!$v) json_fail('کلیدِ اعلان روی این هاست ساخته نشد (OpenSSL).', 500);
        $home = function_exists('home_url') ? home_url('/?nexv_admin=orders') : '';
        $r = nexv_pl_send($DATA_DIR, $v, 'admins', ['title' => '🔔 اعلان آزمایشی XAPPLE', 'body' => 'اعلان‌های سفارشِ جدید روی این دستگاه فعاله ✅', 'url' => $home, 'tag' => 'nexv-test'], function_exists('nexv_push_subject') ? nexv_push_subject() : 'mailto:admin@xapple.shop');
        echo json_encode(['success' => $r['sent'] > 0, 'result' => $r, 'error' => $r['sent'] > 0 ? null : ($r['total'] ? 'ارسال به سرورِ اعلان ناموفق بود: ' . implode(' | ', $r['errors']) : 'هنوز هیچ دستگاهی برای مدیر ثبت نشده.')], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* سازگاری با نسخه‌ی قبلیِ سرویس‌ورکر */
    case 'latest_order_brief': {
        nexv_require_admin('orders');
        $last = $db['orders'] ? end($db['orders']) : null;
        $brief = $last ? ['id' => $last['id'], 'customerName' => $last['customerName'] ?? '', 'grandTotal' => $last['grandTotal'] ?? 0,
            'items' => implode('، ', array_map(function ($it) { return ($it['title'] ?? '') . ' ×' . (int) ($it['qty'] ?? 1); }, array_slice((array) ($last['items'] ?? []), 0, 3)))] : null;
        echo json_encode(['success' => true, 'test' => false, 'order' => $brief ?: ['id' => 0, 'customerName' => '', 'grandTotal' => 0]], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* manifestِ نصبِ سایت روی صفحه‌ی گوشی (برای اعلان روی آیفون لازمه) */
    case 'manifest': {
        nexv_boot_wp();
        header('Content-Type: application/manifest+json; charset=utf-8', true);
        header('Cache-Control: public, max-age=3600');
        echo json_encode(function_exists('nexv_manifest_data') ? nexv_manifest_data() : ['name' => 'XAPPLE', 'short_name' => 'XAPPLE', 'start_url' => '/', 'display' => 'standalone'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        break;
    }

    /* =====================================================================
       ادمین‌ها: حسابِ خودِ ادمین (رمز/شماره) + مدیریتِ ادمین‌های زیرمجموعه (فقط مدیرِ کل)
       ===================================================================== */
    case 'admin_me': {
        $me = nexv_require_admin();
        if (empty($me['id'])) json_fail('برای این بخش یک بار از سایت خارج و دوباره وارد شوید.', 403);
        echo json_encode(['success' => true, 'user' => public_user($me), 'labels' => nexv_admin_perm_labels()], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* تغییرِ رمز و/یا شماره‌ی خودِ ادمین؛ رمزِ فعلی همیشه لازمه */
    case 'admin_update_me': {
        $me = nexv_require_admin();
        $i = empty($me['id']) ? null : nexv_user_index($me['id']);
        if ($i === null) json_fail('برای این بخش یک بار از سایت خارج و دوباره وارد شوید.', 403);
        $cur = (string) ($input['currentPassword'] ?? '');
        if ($cur === '' || empty($db['users'][$i]['password_hash']) || !password_verify($cur, $db['users'][$i]['password_hash'])) json_fail('رمزِ فعلی درست نیست.');
        $newPhone = preg_replace('/[^0-9]/', '', (string) ($input['newPhone'] ?? ''));
        $newPass = (string) ($input['newPassword'] ?? '');
        if ($newPhone === '' && $newPass === '') json_fail('شماره یا رمزِ جدید رو وارد کنید.');
        if ($newPhone !== '' && $newPhone !== $db['users'][$i]['phone']) {
            if (!preg_match('/^09\d{9}$/', $newPhone)) json_fail('شماره موبایل باید ۱۱ رقم و به‌صورت 09xxxxxxxxx باشد.');
            if (nexv_phone_taken($newPhone, $me['id'])) json_fail('این شماره متعلق به حسابِ دیگری است.');
            $db['users'][$i]['phone'] = $newPhone;
        }
        $passChanged = false;
        if ($newPass !== '') {
            if (mb_strlen($newPass, 'UTF-8') < 8) json_fail('رمزِ جدید باید حداقل ۸ کاراکتر باشد.');
            $db['users'][$i]['password_hash'] = nexv_hash_password($newPass);
            unset($db['users'][$i]['password_plain']);
            /* بقیه‌ی دستگاه‌هایی که با رمزِ قبلی وارد شده بودن خارج می‌شن؛ همین دستگاه وارد می‌مونه */
            $curH = hash('sha256', (string) ($_SERVER['HTTP_X_NEXV_ADMIN'] ?? ''));
            $db['users'][$i]['admin_tokens'] = array_values(array_filter((array) ($db['users'][$i]['admin_tokens'] ?? []), function ($t) use ($curH) { return hash_equals((string) ($t['h'] ?? ''), $curH); }));
            $passChanged = true;
        }
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        nexv_boot_wp();
        if ($passChanged && function_exists('nexv_wp_admin_logout_others')) nexv_wp_admin_logout_others(public_user($db['users'][$i]));
        /* حسابِ وردپرسیِ مدیرِ کل: نام کاربری = شماره، رمز = همین رمز */
        if (function_exists('nexv_wp_owner_sync')) nexv_wp_owner_sync(public_user($db['users'][$i]), $passChanged ? $newPass : '');
        echo json_encode(['success' => true, 'user' => public_user($db['users'][$i])], JSON_UNESCAPED_UNICODE);
        break;
    }
    case 'admin_list': {
        nexv_require_admin('owner');
        $out = [];
        foreach ($db['users'] as $u) {
            if (empty($u['is_admin'])) continue;
            $out[] = ['id' => $u['id'], 'firstName' => $u['firstName'] ?? '', 'lastName' => $u['lastName'] ?? '', 'phone' => $u['phone'] ?? '',
                'is_owner' => !empty($u['is_owner']), 'perms' => nexv_admin_perms($u), 'last_login' => $u['last_login'] ?? null, 'created_at' => $u['created_at'] ?? null];
        }
        usort($out, function ($a, $b) { return ($b['is_owner'] <=> $a['is_owner']) ?: ((int) $a['id'] <=> (int) $b['id']); });
        echo json_encode(['success' => true, 'admins' => $out, 'labels' => nexv_admin_perm_labels()], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* افزودن/ویرایشِ ادمینِ زیرمجموعه. اگه شماره مالِ یک مشتریِ موجود باشه، همون حساب ادمین می‌شه */
    case 'admin_save': {
        nexv_require_admin('owner');
        $id = (int) ($input['id'] ?? 0);
        $phone = preg_replace('/[^0-9]/', '', (string) ($input['phone'] ?? ''));
        $firstName = trim((string) ($input['firstName'] ?? ''));
        $lastName = trim((string) ($input['lastName'] ?? ''));
        $pass = (string) ($input['password'] ?? '');
        $perms = array_values(array_intersect(array_keys(nexv_admin_perm_labels()), array_map('strval', (array) ($input['perms'] ?? []))));
        if (!$perms) json_fail('حداقل یک دسترسی برای این ادمین انتخاب کنید.');
        if ($pass !== '' && mb_strlen($pass, 'UTF-8') < 8) json_fail('رمزِ ادمین باید حداقل ۸ کاراکتر باشد.');
        if (!preg_match('/^09\d{9}$/', $phone)) json_fail('شماره موبایل باید ۱۱ رقم و به‌صورت 09xxxxxxxxx باشد.');
        if ($id) {
            $i = nexv_user_index($id);
            if ($i === null || empty($db['users'][$i]['is_admin'])) json_fail('این ادمین پیدا نشد.', 404);
            if (!empty($db['users'][$i]['is_owner'])) json_fail('دسترسی‌های مدیرِ کل قابلِ تغییر نیست.');
            if (nexv_phone_taken($phone, $id)) json_fail('این شماره متعلق به حسابِ دیگری است.');
        } else {
            $i = null;
            foreach ($db['users'] as $k => $u) { if (($u['phone'] ?? '') === $phone) { $i = $k; break; } }
            if ($i !== null) {
                if (!empty($db['users'][$i]['is_owner'])) json_fail('این شماره مالِ مدیرِ کله.');
                if (!empty($db['users'][$i]['is_admin'])) json_fail('این شماره از قبل ادمینه؛ از لیست ویرایشش کنید.');
                if ($pass === '' && empty($db['users'][$i]['password_hash'])) json_fail('برای این حساب یک رمز تعیین کنید.');
            } else {
                if ($pass === '') json_fail('برای ادمینِ جدید یک رمز (حداقل ۸ کاراکتر) تعیین کنید.');
                $db['users'][] = ['id' => $db['next_user_id'], 'firstName' => $firstName ?: 'ادمین', 'lastName' => $lastName, 'phone' => $phone,
                    'email' => null, 'google_id' => null, 'password_hash' => '', 'is_admin' => false, 'addresses' => [], 'created_at' => date('c')];
                $db['next_user_id']++;
                $i = count($db['users']) - 1;
            }
        }
        $u = &$db['users'][$i];
        $u['is_admin'] = true; $u['is_owner'] = false; $u['perms'] = $perms; $u['phone'] = $phone;
        if ($firstName !== '') $u['firstName'] = $firstName;
        if ($lastName !== '' || $id) $u['lastName'] = $lastName;
        unset($u['password_plain']);
        if ($pass !== '') { $u['password_hash'] = nexv_hash_password($pass); $u['admin_tokens'] = []; }
        $saved = $u; unset($u);
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        nexv_boot_wp();
        if (function_exists('nexv_wp_admin_sync')) nexv_wp_admin_sync(public_user($saved));
        echo json_encode(['success' => true, 'admin' => public_user($saved)], JSON_UNESCAPED_UNICODE);
        break;
    }
    /* برداشتنِ دسترسیِ ادمین: حساب به یک مشتریِ معمولی برمی‌گرده (سفارش‌ها و اطلاعاتش می‌مونه) */
    case 'admin_remove': {
        nexv_require_admin('owner');
        $i = nexv_user_index((int) ($input['id'] ?? 0));
        if ($i === null || empty($db['users'][$i]['is_admin'])) json_fail('این ادمین پیدا نشد.', 404);
        if (!empty($db['users'][$i]['is_owner'])) json_fail('مدیرِ کل قابلِ حذف نیست.');
        $db['users'][$i]['is_admin'] = false;
        $db['users'][$i]['admin_tokens'] = [];
        unset($db['users'][$i]['perms'], $db['users'][$i]['is_owner']);
        $removed = $db['users'][$i];
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        nexv_boot_wp();
        if (function_exists('nexv_wp_admin_sync')) nexv_wp_admin_sync(public_user($removed));
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        break;
    }

    case 'config':
        echo json_encode(['success' => true, 'googleClientId' => GOOGLE_CLIENT_ID], JSON_UNESCAPED_UNICODE);
        break;

    case 'backup_now':
        nexv_require_admin();
        save_db($DB_FILE, $BACKUP_DIR, $LATEST_JSON, $MAX_BACKUPS, $db);
        echo json_encode(['success' => true, 'message' => 'بکاپ گرفته شد.'], JSON_UNESCAPED_UNICODE);
        break;

    default:
        json_fail('اکشن نامعتبر است.', 404);
}
