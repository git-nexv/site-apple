<?php
if (!defined('ABSPATH')) { exit; }

/**
 * قیمتِ بازار برای محصولاتِ بدونِ قیمت (آذر ۱۴۰۵، به خواستِ مالک):
 * فایل‌های seed/prices-*.json = {"اسلاگِ محصول": قیمت به تومان} که از قیمتِ روزِ فروشگاه‌های داخلی درآمده
 * (میانه‌ی چند فروشنده؛ محصولی که قیمتِ مطمئن براش پیدا نشده در فایل نیست و «تماس بگیرید» می‌مونه).
 * هر فایل یک‌بار و دسته‌دسته اعمال می‌شه و فقط روی محصولی که خودش قیمت نداره (قیمتِ پایه صفر و بدونِ قیمتِ متغیر)؛
 * قیمتی که مالک گذاشته هیچ‌وقت عوض نمی‌شه.
 * - «آخرین به‌روزرسانی قیمت» عمداً NEXV_PRICE_SEED_DATE (۶ ماه قبل) ثبت می‌شه: طبقِ «قوانین»، قیمتِ به‌روزنشده یعنی
 *   قیمتِ تأییدنشده و امکانِ لغوِ سفارش از طرفِ فروشگاه؛ مالک هر قیمتی رو که خودش ذخیره کنه تاریخِ همون روز می‌گیره.
 * - فایلی که اسمش «-override» داره (قیمت‌های سایتِ خودِ مالک) قیمتِ seed های قبلی رو هم عوض می‌کنه (نه قیمتِ مالک).
 * - seed/images-*.json = {"اسلاگ": "آدرسِ عکس"}: عکسِ محصولاتی که هیچ عکسی ندارن (از سایتِ خودِ مالک)، دسته‌ای ۸تایی.
 * - هر محصولی که از اینجا قیمت گرفته متای _nexv_price_src (نامِ فایل) داره؛ برای برگردوندن: nexv_price_seed_revert('prices-….json').
 */
define('NEXV_PRICE_SEED_DATE', '2026-06-02');

function nexv_price_seed_files() { return (array) glob(get_template_directory() . '/seed/prices-*.json'); }

/* یک دسته از یک فایل؛ برمی‌گردونه [تعدادِ بررسی‌شده، تعدادِ قیمت‌خورده، تمام شد؟] */
function nexv_price_seed_batch($file, $pos, $n = 250) {
    global $wpdb;
    $map = json_decode((string) file_get_contents($file), true);
    if (!is_array($map)) return [0, 0, true];
    $slugs = array_slice(array_keys($map), $pos, $n);
    $ts = strtotime(NEXV_PRICE_SEED_DATE . ' 12:00:00');
    $override = strpos(basename($file), '-override') !== false;
    $set = 0;
    foreach ($slugs as $slug) {
        $price = (int) $map[$slug];
        if ($price < 10000 || !preg_match('/^[a-z0-9\-]+$/', (string) $slug)) continue;
        $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_status = 'publish' AND post_name = %s LIMIT 1", $slug));
        if (!$pid) continue;
        if ((int) get_post_meta($pid, '_nexv_price', true) > 0) {
            /* فایلِ «-override» (قیمتِ سایتِ خودِ مالک، apple-service.ir) جای قیمتِ تخمینیِ seed های قبلی رو هم می‌گیره؛
               ولی فقط اگه همون قیمتِ seed دست‌نخورده باشه (تاریخش همون تاریخِ seed). قیمتِ مالک هیچ‌وقت عوض نمی‌شه. */
            /* «تاریخِ seed» = حدودِ NEXV_PRICE_SEED_DATE (اختلافِ منطقه‌ی زمانی بینِ اجراها مهم نیست)؛ ذخیره‌ی مالک همیشه تاریخِ همون روز رو می‌گیره */
            $seeded = abs((int) get_post_meta($pid, '_nexv_price_updated', true) - $ts) < 2 * DAY_IN_SECONDS;
            if (!$override || !$seeded) continue;
        }
        if (function_exists('nexv_variant_prices') && nexv_variant_prices($pid)) continue;                     /* قیمتِ متغیرهای مالک */
        update_post_meta($pid, '_nexv_price', $price);
        update_post_meta($pid, '_nexv_price_updated', $ts);
        update_post_meta($pid, '_nexv_price_src', basename($file));
        $set++;
    }
    return [count($slugs), $set, $pos + count($slugs) >= count($map)];
}
function nexv_price_seed_flush() {
    if (function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products']);
    if (function_exists('nexv_hub_flush')) nexv_hub_flush();
    update_option('nexv_lp_mod', time(), false);
}
/* برگردوندنِ قیمت‌های یک فایل (فقط اونایی که بعدش دست نخوردن) */
function nexv_price_seed_revert($basename) {
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_nexv_price_src' AND meta_value = %s", $basename));
    $ts = strtotime(NEXV_PRICE_SEED_DATE . ' 12:00:00');
    $n = 0;
    foreach ($ids as $pid) {
        if ((int) get_post_meta($pid, '_nexv_price_updated', true) !== $ts) { delete_post_meta($pid, '_nexv_price_src'); continue; }   /* مالک بعداً قیمت رو عوض کرده */
        update_post_meta($pid, '_nexv_price', 0);
        delete_post_meta($pid, '_nexv_price_updated'); delete_post_meta($pid, '_nexv_price_src');
        $n++;
    }
    nexv_price_seed_flush();
    return $n;
}
/* اجرا: بعد از جواب‌دادنِ بازدیدها (یا در پیشخوان)، هر بار یک دسته */
add_action('shutdown', function () {
    $done = (array) get_option('nexv_price_seed_done', []);
    $todo = array_values(array_filter(nexv_price_seed_files(), function ($f) use ($done) { return !in_array(basename($f), $done, true); }));
    if (!$todo || get_transient('nexv_price_seed_lock')) return;
    set_transient('nexv_price_seed_lock', 1, 120);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (!is_admin()) { delete_transient('nexv_price_seed_lock'); return; }
    @ignore_user_abort(true); @set_time_limit(120);
    $file = $todo[0];
    $st = (array) get_option('nexv_price_seed_pos', []);
    $pos = ($st['f'] ?? '') === basename($file) ? (int) $st['pos'] : 0;
    [$seen, $set, $end] = nexv_price_seed_batch($file, $pos);
    $total = (int) ($st['set'] ?? 0) * (($st['f'] ?? '') === basename($file) ? 1 : 0) + $set;
    if ($end) {
        $done[] = basename($file);
        update_option('nexv_price_seed_done', $done, false);
        update_option('nexv_price_seed_last', ['f' => basename($file), 'set' => $total, 'at' => time()], false);
        delete_option('nexv_price_seed_pos');
        nexv_price_seed_flush();
    } else {
        update_option('nexv_price_seed_pos', ['f' => basename($file), 'pos' => $pos + $seen, 'set' => $total], false);
    }
    delete_transient('nexv_price_seed_lock');
}, 997);

/* ---------- عکسِ محصولاتِ بی‌عکس از seed/images-*.json ---------- */
function nexv_img_seed_files() { return (array) glob(get_template_directory() . '/seed/images-*.json'); }
function nexv_img_seed_batch($file, $pos, $n = 8) {
    global $wpdb;
    $map = json_decode((string) file_get_contents($file), true);
    if (!is_array($map)) return [0, 0, true];
    $slugs = array_slice(array_keys($map), $pos, $n);
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    $set = 0;
    foreach ($slugs as $slug) {
        $url = (string) $map[$slug];
        if (!preg_match('/^[a-z0-9\-]+$/', (string) $slug) || !preg_match('#^https://(apple-service\.ir/[^\s"]+|(tikotech|gpgsm|iraniparts)\.ir/wp-content/uploads/[A-Za-z0-9_\-./]+|www\.33pol\.net/\d+-medium_default/[A-Za-z0-9_\-]+)\.(jpe?g|png|webp)$#i', $url)) continue;
        $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_status = 'publish' AND post_name = %s LIMIT 1", $slug));
        if (!$pid || get_post_thumbnail_id($pid) || trim((string) get_post_meta($pid, '_nexv_gallery', true)) !== '') continue;   /* عکسِ مالک */
        $att = media_sideload_image($url, $pid, trim(explode('|', get_the_title($pid))[0]), 'id');
        if (is_wp_error($att) || !$att) continue;
        set_post_thumbnail($pid, $att);
        update_post_meta((int) $att, '_wp_attachment_image_alt', trim(explode('|', get_the_title($pid))[0]));
        update_post_meta($pid, '_nexv_img_src', basename($file));
        $set++;
    }
    return [count($slugs), $set, $pos + count($slugs) >= count($map)];
}
add_action('shutdown', function () {
    $done = (array) get_option('nexv_img_seed_done', []);
    $todo = array_values(array_filter(nexv_img_seed_files(), function ($f) use ($done) { return !in_array(basename($f), $done, true); }));
    if (!$todo || get_transient('nexv_img_seed_lock') || get_transient('nexv_price_seed_lock')) return;
    set_transient('nexv_img_seed_lock', 1, 180);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (!is_admin()) { delete_transient('nexv_img_seed_lock'); return; }
    @ignore_user_abort(true); @set_time_limit(180);
    $file = $todo[0];
    $st = (array) get_option('nexv_img_seed_pos', []);
    $pos = ($st['f'] ?? '') === basename($file) ? (int) $st['pos'] : 0;
    [$seen, $set, $end] = nexv_img_seed_batch($file, $pos);
    $total = (($st['f'] ?? '') === basename($file) ? (int) ($st['set'] ?? 0) : 0) + $set;
    if ($end) {
        $done[] = basename($file);
        update_option('nexv_img_seed_done', $done, false);
        update_option('nexv_img_seed_last', ['f' => basename($file), 'set' => $total, 'at' => time()], false);
        delete_option('nexv_img_seed_pos');
    } else {
        update_option('nexv_img_seed_pos', ['f' => basename($file), 'pos' => $pos + $seen, 'set' => $total], false);
    }
    if ($set && function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products']);
    delete_transient('nexv_img_seed_lock');
}, 998);
