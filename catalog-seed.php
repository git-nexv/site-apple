<?php
/* =========================================================================
 * کاتالوگِ کاملِ apple-service.ir (سایتِ دومِ مالک) — آذر ۱۴۰۵، به خواستِ مالک
 * seed/catalog-*.json = فهرستی از محصول‌ها:
 *   slug, title («فارسی | English»), cats ([[نام، اسلاگ], ...] از ریشه تا برگ), short, desc (HTML),
 *   price, groups ([{label, options}]), vprices ({«رنگ|~|حجم|~|گروه۱…»: قیمت}), colors[], storages[], badges, images (آدرس‌ها؛ اولی عکسِ اصلی),
 *   seo {t, d, k}, src (صفحه‌ی منبع)
 * محصولِ جدید ساخته می‌شه؛ اگه همین اسلاگ از قبل باشه (mode=merge)، فقط جاهای خالی پر می‌شه:
 * عکس اگه نداشت، قیمت اگه نداشت یا هنوز قیمتِ seed بود، متغیرِ کیفیت اگه متغیری نداشت، و لیبل‌ها.
 * عنوان، نشانی، متن و قیمتِ مالک هیچ‌وقت عوض نمی‌شن.
 * دسته‌دسته (۱۲ تا) در shutdown بعد از جواب‌دادنِ بازدیدها؛ جایگاه: nexv_cat_seed_pos، تموم‌شده‌ها: nexv_cat_seed_done.
 * نشانه روی محصول: _nexv_cat_src = نامِ فایل.
 * ========================================================================= */
if (!defined('ABSPATH')) exit;

function nexv_cat_seed_files() { return (array) glob(get_template_directory() . '/seed/catalog-*.json'); }

/* دسته‌ی مسیر رو پیدا کن یا بساز (اول با اسلاگ، بعد با نام زیرِ همون والد) */
function nexv_cat_seed_term($path) {
    $parent = 0; $tid = 0;
    foreach ((array) $path as $lvl) {
        $name = trim((string) ($lvl[0] ?? '')); $slug = sanitize_title((string) ($lvl[1] ?? ''));
        if ($name === '') return $tid;
        $t = $slug !== '' ? get_term_by('slug', $slug, 'nexv_cat') : false;
        if (!$t) {
            foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'parent' => $parent, 'hide_empty' => false]) as $c) {
                if (!is_wp_error($c) && trim($c->name) === $name) { $t = $c; break; }
            }
        }
        if (!$t) {
            $r = wp_insert_term($name, 'nexv_cat', ['parent' => $parent, 'slug' => $slug ?: null]);
            if (is_wp_error($r)) {
                $ex = $r->get_error_data('term_exists');
                if (!$ex) return $tid;
                $tid = (int) $ex;
            } else $tid = (int) $r['term_id'];
        } else $tid = (int) $t->term_id;
        $parent = $tid;
    }
    return $tid;
}

/* یک عکس ← پیوستِ محصول؛ «theme:seed/img/…» از داخلِ قالب کپی می‌شه */
function nexv_cat_seed_sideload($u, $pid, $alt) {
    if (strpos($u, 'theme:') === 0) {
        $src = get_template_directory() . '/' . substr($u, 6);
        if (!is_file($src)) return new WP_Error('nofile', 'no file');
        $tmp = wp_tempnam(basename($src));
        if (!$tmp || !@copy($src, $tmp)) return new WP_Error('copy', 'copy failed');
        $id = media_handle_sideload(['name' => basename($src), 'tmp_name' => $tmp], $pid, $alt);
        if (is_wp_error($id)) @unlink($tmp);
        return $id;
    }
    return media_sideload_image($u, $pid, $alt, 'id');
}
/* عکسِ اصلی دانلود و پیوستِ محصول می‌شه؛ بقیه‌ی گالری آدرسِ مستقیم (سایتِ خودِ مالک) */
function nexv_cat_seed_images($pid, $imgs, $alt) {
    $own = '#^https://apple-service\.ir/\d+-large_default/[A-Za-z0-9_\-]+\.(jpe?g|png|webp)$#i';
    /* به اجازه‌ی مالک، با چشم بررسی‌شده: tikotech و عکس‌های رسمیِ خودِ اپل (cdsassets) — همیشه دانلود می‌شن */
    $other = '#^https://(tikotech\.ir/wp-content/uploads|cdsassets\.apple\.com/live)/[A-Za-z0-9_\-./]+\.(jpe?g|png|webp)$#i';
    $local = '#^theme:seed/img/[a-z0-9\-]+\.(jpe?g|png|webp)$#';                  /* فایلِ آماده‌شده داخلِ خودِ قالب */
    $imgs = array_values(array_filter((array) $imgs, function ($u) use ($own, $other, $local) {
        return is_string($u) && (preg_match($own, $u) || preg_match($other, $u) || preg_match($local, $u));
    }));
    if (!$imgs) return false;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    $att = nexv_cat_seed_sideload($imgs[0], $pid, $alt);
    if (is_wp_error($att) || !$att) return false;
    set_post_thumbnail($pid, $att);
    update_post_meta((int) $att, '_wp_attachment_image_alt', $alt);
    $gal = [(string) (int) $att];
    foreach (array_slice($imgs, 1, 5) as $u) {
        if (preg_match($own, $u)) { $gal[] = rawurlencode($u); continue; }   /* سایتِ خودِ مالک: آدرسِ مستقیم */
        $a2 = nexv_cat_seed_sideload($u, $pid, $alt);                       /* فروشگاهِ دیگه / فایلِ قالب: دانلود، نه لینکِ مستقیم */
        if (!is_wp_error($a2) && $a2) { update_post_meta((int) $a2, '_wp_attachment_image_alt', $alt); $gal[] = (string) (int) $a2; }
    }
    update_post_meta($pid, '_nexv_gallery', implode(',', $gal));
    return true;
}

/* مقاله (type=article): slug، title، excerpt، content، kw، faq [[پرسش، پاسخ]]، rel (اسلاگِ محصول‌ها)، models */
function nexv_cat_seed_article($it, $file) {
    global $wpdb;
    $slug = sanitize_title((string) ($it['slug'] ?? '')); $title = sanitize_text_field((string) ($it['title'] ?? ''));
    if ($slug === '' || $title === '' || !preg_match('/^[a-z0-9\-]+$/', $slug)) return 0;
    if ($wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nexv_article' AND post_name = %s LIMIT 1", $slug))) return 0;
    $id = wp_insert_post(['post_type' => 'nexv_article', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title,
        'post_excerpt' => sanitize_textarea_field((string) ($it['excerpt'] ?? '')), 'post_content' => wp_kses_post((string) ($it['content'] ?? ''))]);
    if (is_wp_error($id) || !$id) return 0;
    if (get_post_field('post_name', $id) !== $slug) { wp_delete_post($id, true); return 0; }
    $ids = [];
    foreach ((array) ($it['rel'] ?? []) as $ps) {
        $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_status = 'publish' AND post_name = %s LIMIT 1", sanitize_title($ps)));
        if ($pid) $ids[] = $pid;
    }
    update_post_meta($id, '_nexv_rel', wp_json_encode(['models' => array_values((array) ($it['models'] ?? [])), 'parts' => [], 'ids' => $ids]));
    if (!empty($it['faq'])) update_post_meta($id, '_nexv_faq', wp_slash(wp_json_encode($it['faq'], JSON_UNESCAPED_UNICODE)));
    update_post_meta($id, 'rank_math_title', $title . ' %sep% %sitename%');
    update_post_meta($id, 'rank_math_description', mb_substr(wp_strip_all_tags((string) ($it['excerpt'] ?? '')), 0, 158));
    if (!empty($it['kw'])) update_post_meta($id, 'rank_math_focus_keyword', sanitize_text_field($it['kw']));
    update_post_meta($id, '_nexv_cat_src', basename($file));
    if (function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['articles']);
    return 1;
}

/* فهرستِ اسلاگ‌هایی که مالک نمی‌خواد (۲۴ آذر: گیمینگ، ساعت/مچ‌بندِ هوشمندِ غیرِ اپل، مودم، و کالاهای غیرِ اپلیِ غیرِ اکسسوری) */
function nexv_cat_seed_skip() {
    static $s = null;
    if ($s === null) { $s = []; foreach ((array) glob(get_template_directory() . '/seed/catalog-skip*.json') as $f) $s += array_flip((array) json_decode((string) file_get_contents($f), true)); }
    return $s;
}
function nexv_cat_seed_one($it, $file) {
    global $wpdb;
    if (isset(nexv_cat_seed_skip()[sanitize_title((string) ($it['slug'] ?? ''))]) && ($it['type'] ?? '') !== 'article') return 0;
    if (($it['type'] ?? '') === 'article') return nexv_cat_seed_article($it, $file);
    $slug = sanitize_title((string) ($it['slug'] ?? ''));
    $title = sanitize_text_field((string) ($it['title'] ?? ''));
    if ($slug === '' || $title === '' || !preg_match('/^[a-z0-9\-]+$/', $slug)) return 0;
    $ts = defined('NEXV_PRICE_SEED_DATE') ? strtotime(NEXV_PRICE_SEED_DATE . ' 12:00:00') : time();
    if (!empty($it['fresh'])) $ts = time();   /* قیمتی که خودِ مالک داده = به‌روز، نه «تأییدنشده» */
    $alt = trim(explode('|', $title)[0]);
    $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_name = %s AND post_status IN ('publish','draft','pending','private','future') LIMIT 1", $slug));
    $groups = array_values(array_filter((array) ($it['groups'] ?? []), function ($g) { return !empty($g['label']) && !empty($g['options']); }));
    $vprices = array_filter(array_map('intval', (array) ($it['vprices'] ?? [])), function ($v) { return $v >= 10000; });
    $price = (int) ($it['price'] ?? 0);
    $badges = array_values(array_filter(array_map('trim', (array) ($it['badges'] ?? [])), 'strlen'));

    if (!$pid) {
        /* ---------- محصولِ جدید ---------- */
        $tid = nexv_cat_seed_term($it['cats'] ?? []);
        if (!$tid) return 0;
        $pid = wp_insert_post(['post_type' => 'nexv_product', 'post_status' => 'publish', 'post_title' => $title,
            'post_name' => $slug, 'post_content' => wp_kses_post((string) ($it['desc'] ?? ''))]);
        if (is_wp_error($pid) || !$pid) return 0;
        $pid = (int) $pid;
        if (get_post_field('post_name', $pid) !== $slug) { wp_delete_post($pid, true); return 0; }   /* نشانیِ -2 نساز */
        wp_set_object_terms($pid, [$tid], 'nexv_cat');
        update_post_meta($pid, '_nexv_short_desc', sanitize_textarea_field((string) ($it['short'] ?? '')));
        if (!empty($it['spec'])) update_post_meta($pid, '_nexv_spec', sanitize_text_field($it['spec']));
        if (!empty($it['colors'])) update_post_meta($pid, '_nexv_colors', sanitize_text_field(implode(',', (array) $it['colors'])));   /* با «,» */
        if (!empty($it['storages'])) update_post_meta($pid, '_nexv_storages', sanitize_text_field(implode(',', (array) $it['storages'])));
        if ($groups) update_post_meta($pid, '_nexv_variant_groups', wp_json_encode($groups, JSON_UNESCAPED_UNICODE));
        if ($vprices) update_post_meta($pid, '_nexv_variant_prices', wp_json_encode($vprices, JSON_UNESCAPED_UNICODE));
        if ($badges) update_post_meta($pid, '_nexv_badge', implode('|', $badges));
        if ($price > 0 || $vprices) {
            /* base0: قیمتِ پایه صفر می‌مونه تا ترکیبِ بی‌قیمت «تماس بگیرید» نشون بده (نه قیمتِ یک ترکیبِ دیگه) */
            update_post_meta($pid, '_nexv_price', $price > 0 ? $price : (!empty($it['base0']) ? 0 : min($vprices)));
            update_post_meta($pid, '_nexv_price_updated', $ts);
            update_post_meta($pid, '_nexv_price_src', basename($file));
        } else update_post_meta($pid, '_nexv_price', 0);
        $seo = (array) ($it['seo'] ?? []);
        if (!empty($seo['t'])) update_post_meta($pid, 'rank_math_title', sanitize_text_field($seo['t']));
        if (!empty($seo['d'])) update_post_meta($pid, 'rank_math_description', sanitize_text_field($seo['d']));
        if (!empty($seo['k'])) update_post_meta($pid, 'rank_math_focus_keyword', sanitize_text_field($seo['k']));
        update_post_meta($pid, '_nexv_cat_src', basename($file));
        nexv_cat_seed_images($pid, $it['images'] ?? [], $alt);
        return 1;
    }

    /* ---------- محصولِ موجود: فقط جاهای خالی ---------- */
    $changed = 0;
    if (!get_post_thumbnail_id($pid) && trim((string) get_post_meta($pid, '_nexv_gallery', true)) === '') {
        if (nexv_cat_seed_images($pid, $it['images'] ?? [], $alt)) { update_post_meta($pid, '_nexv_img_src', basename($file)); $changed = 1; }
    }
    $ownerVar = function_exists('nexv_variant_prices') && nexv_variant_prices($pid);
    $curPrice = (int) get_post_meta($pid, '_nexv_price', true);
    $seeded = $curPrice <= 0 || abs((int) get_post_meta($pid, '_nexv_price_updated', true) - $ts) < 2 * DAY_IN_SECONDS;
    $hasGroups = trim((string) get_post_meta($pid, '_nexv_variant_groups', true)) !== '' && get_post_meta($pid, '_nexv_variant_groups', true) !== '[]';
    if ($groups && $vprices && !$ownerVar && !$hasGroups && $seeded) {
        update_post_meta($pid, '_nexv_variant_groups', wp_json_encode($groups, JSON_UNESCAPED_UNICODE));
        update_post_meta($pid, '_nexv_variant_prices', wp_json_encode($vprices, JSON_UNESCAPED_UNICODE));
        update_post_meta($pid, '_nexv_price', min($vprices));
        update_post_meta($pid, '_nexv_price_updated', $ts);
        update_post_meta($pid, '_nexv_price_src', basename($file));
        $changed = 1;
    } elseif ($price > 0 && !$ownerVar && $curPrice <= 0) {
        update_post_meta($pid, '_nexv_price', $price);
        update_post_meta($pid, '_nexv_price_updated', $ts);
        update_post_meta($pid, '_nexv_price_src', basename($file));
        $changed = 1;
    }
    if ($badges) {
        $cur = array_values(array_filter(array_map('trim', explode('|', (string) get_post_meta($pid, '_nexv_badge', true))), 'strlen'));
        $add = array_values(array_diff($badges, $cur));
        if ($add) { update_post_meta($pid, '_nexv_badge', implode('|', array_merge($cur, $add))); $changed = 1; }
    }
    return $changed;
}

add_action('shutdown', function () {
    $done = (array) get_option('nexv_cat_seed_done', []);
    $todo = array_values(array_filter(nexv_cat_seed_files(), function ($f) use ($done) { return !in_array(basename($f), $done, true); }));
    if (!$todo || get_transient('nexv_cat_seed_lock') || get_transient('nexv_img_seed_lock') || get_transient('nexv_price_seed_lock')) return;
    if (function_exists('fastcgi_finish_request')) { set_transient('nexv_cat_seed_lock', 1, 200); @fastcgi_finish_request(); }
    elseif (function_exists('litespeed_finish_request')) { set_transient('nexv_cat_seed_lock', 1, 200); @litespeed_finish_request(); }
    elseif (!is_admin()) return;
    else set_transient('nexv_cat_seed_lock', 1, 200);
    @ignore_user_abort(true); @set_time_limit(200);
    $file = $todo[0];
    $list = json_decode((string) file_get_contents($file), true);
    if (!is_array($list)) { $done[] = basename($file); update_option('nexv_cat_seed_done', $done, false); delete_transient('nexv_cat_seed_lock'); return; }
    $st = (array) get_option('nexv_cat_seed_pos', []);
    $pos = ($st['f'] ?? '') === basename($file) ? (int) $st['pos'] : 0;
    $started = microtime(true); $n = 0; $set = 0;
    wp_defer_term_counting(true);
    while ($pos < count($list) && $n < 12 && microtime(true) - $started < 120) {
        /* جایگاه قبل از هر ردیف ذخیره می‌شه: اگه دانلودی گیر کنه و PHP وسطش قطع بشه، دفعه‌ی بعد همون ردیف دوباره امتحان نمی‌شه و صف قفل نمی‌مونه */
        update_option('nexv_cat_seed_pos', ['f' => basename($file), 'pos' => $pos + 1], false);
        try { $set += nexv_cat_seed_one((array) $list[$pos], $file); } catch (\Throwable $e) { /* یک محصولِ خراب کلِ کار رو نگه نداره */ }
        $pos++; $n++;
    }
    wp_defer_term_counting(false);
    if ($pos >= count($list)) {
        $done[] = basename($file);
        update_option('nexv_cat_seed_done', $done, false);
        update_option('nexv_cat_seed_last', ['f' => basename($file), 'n' => count($list), 'at' => time()], false);
        delete_option('nexv_cat_seed_pos');
    } else update_option('nexv_cat_seed_pos', ['f' => basename($file), 'pos' => $pos], false);
    if ($set) {
        if (function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products', 'categories']);
        if (function_exists('nexv_hub_flush')) nexv_hub_flush();
        update_option('nexv_lp_mod', time(), false);
    }
    delete_transient('nexv_cat_seed_lock');
}, 996);

/* به خواستِ مالک (۲۱ آذر ۱۴۰۵): فعلاً گوشی‌های فروشی (catalog-2026-12-11-iphones.json) عکس نداشته باشن.
   یک‌بار: عکسِ شاخص (و فایلش در کتابخانه‌ی رسانه) و گالری‌شون پاک می‌شه. */
add_action('init', function () {
    if (get_option('nexv_phone_img_clear_v1')) return;
    global $wpdb;
    $ids = $wpdb->get_col("SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
        WHERE m.meta_key = '_nexv_cat_src' AND m.meta_value = 'catalog-2026-12-11-iphones.json' AND p.post_type = 'nexv_product'");
    foreach ($ids as $pid) {
        $pid = (int) $pid;
        $att = (int) get_post_thumbnail_id($pid);
        delete_post_thumbnail($pid);
        delete_post_meta($pid, '_nexv_gallery');
        /* فایل فقط وقتی پاک می‌شه که پیوستِ خودِ همین محصول باشه (عکسی که مالک جای دیگه استفاده کرده دست نمی‌خوره) */
        if ($att && (int) get_post_field('post_parent', $att) === $pid) wp_delete_attachment($att, true);
    }
    update_option('nexv_phone_img_clear_v1', count($ids), false);
    if ($ids && function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products']);
}, 30);

/* به خواستِ مالک (۲۳ آذر): «عکسِ مشترک» — محصولِ قطعه‌ی بی‌عکس، عکسِ همون نوعِ قطعه از نزدیک‌ترین مدلِ همون خانواده
   (آیفون/آیپد/اپل واچ) رو می‌گیره؛ فقط به پیوستِ موجود اشاره می‌کنه (فایلِ تازه ساخته نمی‌شه). نشانه: _nexv_img_shared = شناسه‌ی محصولِ منبع. یک‌بار. */
function nexv_img_share_key($slug) {
    static $suf = null;
    if ($suf === null) {
        $suf = explode(' ', 'battery-adhesive display-adhesive high-capacity-battery camera-lens-protector rear-camera-lens-glass screen-protector glass-replacement wireless-charging-flex charging-port-flex power-volume-flex proximity-sensor-flex face-id-flex rear-camera front-camera earpiece-speaker loudspeaker taptic-engine vibration-motor internal-screw-set bottom-screws shield-set side-button-digital-crown-flex back-glass sim-tray motherboard housing battery speaker lcd box');
        usort($suf, function ($a, $b) { return strlen($b) - strlen($a); });
    }
    $fam = strpos($slug, 'apple-watch') === 0 ? 'apple-watch' : (strpos($slug, 'ipad') === 0 ? 'ipad' : (strpos($slug, 'iphone') === 0 ? 'iphone' : ''));
    if ($fam === '') return null;
    foreach ($suf as $p) if (substr($slug, -strlen($p) - 1) === '-' . $p) return [$fam, $p, substr($slug, 0, -strlen($p) - 1)];
    return null;
}
add_action('shutdown', function () {
    if (get_option('nexv_img_share_v1') || get_transient('nexv_img_share_lock')) return;
    if (function_exists('fastcgi_finish_request')) { set_transient('nexv_img_share_lock', 1, 300); @fastcgi_finish_request(); }
    elseif (function_exists('litespeed_finish_request')) { set_transient('nexv_img_share_lock', 1, 300); @litespeed_finish_request(); }
    elseif (!is_admin()) return;
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, p.post_name, (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_thumbnail_id' LIMIT 1) AS thumb
        FROM {$wpdb->posts} p WHERE p.post_type = 'nexv_product' AND p.post_status = 'publish'");
    $donors = []; $need = [];
    foreach ($rows as $r) {
        $k = nexv_img_share_key($r->post_name);
        if (!$k) continue;
        $gal = trim((string) get_post_meta($r->ID, '_nexv_gallery', true));
        if ((int) $r->thumb > 0) $donors[$k[0] . '|' . $k[1]][] = [$k[2], (int) $r->thumb, (int) $r->ID];
        elseif ($gal === '') $need[] = [$r->ID, $k];
    }
    $n = 0;
    foreach ($need as [$pid, $k]) {
        $list = $donors[$k[0] . '|' . $k[1]] ?? [];
        if (!$list) continue;
        /* نزدیک‌ترین مدل: بیشترین پیشوندِ مشترک با نامِ دستگاه (اپل واچ: همون سایز اول) */
        $best = null; $bs = PHP_INT_MIN;
        $sub = function ($x) { return preg_match('/-(mini|air|pro|plus|max|se|ultra)\b/', $x, $m) ? $m[1] : ''; };
        $num = function ($x) { return preg_match('/(\d+)(?:st|nd|rd|th)?(?:-|$)/', preg_replace('/\d\dmm$/', '', $x), $m) ? (int) $m[1] : 0; };
        foreach ($list as $d) {
            $a = $k[2]; $b = $d[0];
            $l = 0;
            if ($sub($a) === $sub($b)) $l += 1000;                                            /* همون زیرخانواده (مینی/ایر/پرو/…) */
            if (preg_match('/(\d\dmm)$/', $a, $x) && substr($b, -4) === $x[1]) $l += 500;   /* اپل واچ: همون سایز */
            $l -= abs($num($a) - $num($b)) * 10;                                             /* نزدیک‌ترین نسل/سری */
            if ($l > $bs) { $bs = $l; $best = $d; }
        }
        if (!$best) continue;
        /* قطعه‌هایی که شکلشون بینِ نسل‌ها خیلی فرق داره: فقط از همون زیرخانواده (وگرنه بی‌عکس بمونه بهتره) */
        if (in_array($k[1], ['housing', 'back-glass', 'rear-camera', 'front-camera', 'lcd', 'motherboard', 'glass-replacement'], true) && $sub($k[2]) !== $sub($best[0])) continue;
        set_post_thumbnail($pid, $best[1]);
        update_post_meta($pid, '_nexv_img_shared', $best[2]);
        $n++;
    }
    update_option('nexv_img_share_v1', $n, false);
    if ($n && function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products']);
    delete_transient('nexv_img_share_lock');
}, 995);

/* عکس‌های مشترکی که خودِ مالک فرستاد (۲۳ آذر): seed/img/shared-<نوع>.jpg روی همه‌ی محصولاتِ بی‌عکسِ همون نوعِ قطعه
   (همه‌ی خانواده‌ها). هر عکس فقط یک‌بار در کتابخانه‌ی رسانه ساخته می‌شه. نشانه: _nexv_img_owner_shared. یک‌بار. */
add_action('shutdown', function () {
    if (get_option('nexv_img_owner_v1') || get_transient('nexv_img_owner_lock')) return;
    if (function_exists('fastcgi_finish_request')) { set_transient('nexv_img_owner_lock', 1, 300); @fastcgi_finish_request(); }
    elseif (function_exists('litespeed_finish_request')) { set_transient('nexv_img_owner_lock', 1, 300); @litespeed_finish_request(); }
    elseif (!is_admin()) return;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    global $wpdb;
    $map = ['internal-screw-set' => 'shared-screw-set', 'bottom-screws' => 'shared-screw-set', 'shield-set' => 'shared-shield-set', 'box' => 'shared-box',
            'battery-adhesive' => 'shared-battery-adhesive', 'display-adhesive' => 'shared-display-adhesive', 'glass-replacement' => 'shared-glass-replacement'];
    $atts = (array) get_option('nexv_img_owner_atts', []);
    $n = 0;
    foreach ($map as $suf => $file) {
        $ids = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type = 'nexv_product' AND p.post_status = 'publish' AND p.post_name LIKE %s
            AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = '_thumbnail_id')", '%-' . $wpdb->esc_like($suf)));
        $ids = array_filter($ids, function ($id) { return trim((string) get_post_meta($id, '_nexv_gallery', true)) === ''; });
        if (!$ids) continue;
        if (empty($atts[$file]) || !get_post($atts[$file])) {
            $a = nexv_cat_seed_sideload('theme:seed/img/' . $file . '.jpg', 0, $file);
            if (is_wp_error($a) || !$a) continue;
            $atts[$file] = (int) $a;
            update_option('nexv_img_owner_atts', $atts, false);
        }
        foreach ($ids as $pid) { set_post_thumbnail($pid, $atts[$file]); update_post_meta($pid, '_nexv_img_owner_shared', $file); $n++; }
    }
    update_option('nexv_img_owner_v1', $n, false);
    if ($n && function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products']);
    delete_transient('nexv_img_owner_lock');
}, 994);

/* دورِ دوم (۲۳ آذر): عکس‌های مالک برای بدنه/مادربرد/بلندگوی آیپد + گوشی‌های قدیمیِ بی‌عکس عکسِ آیفون ۸ رو می‌گیرن. یک‌بار. */
add_action('shutdown', function () {
    if (get_option('nexv_img_owner_v2') || get_transient('nexv_img_owner_lock')) return;
    if (function_exists('fastcgi_finish_request')) { set_transient('nexv_img_owner_lock', 1, 300); @fastcgi_finish_request(); }
    elseif (function_exists('litespeed_finish_request')) { set_transient('nexv_img_owner_lock', 1, 300); @litespeed_finish_request(); }
    elseif (!is_admin()) return;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    global $wpdb;
    $noThumb = "NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = '_thumbnail_id')";
    $atts = (array) get_option('nexv_img_owner_atts', []);
    $n = 0;
    foreach (['loudspeaker', 'motherboard', 'housing'] as $suf) {
        $file = 'shared-ipad-' . $suf;
        $ids = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type = 'nexv_product' AND p.post_status = 'publish' AND p.post_name LIKE %s AND p.post_name LIKE %s AND $noThumb", 'ipad-%', '%-' . $suf));
        $ids = array_filter($ids, function ($id) { return trim((string) get_post_meta($id, '_nexv_gallery', true)) === ''; });
        if (!$ids) continue;
        if (empty($atts[$file]) || !get_post($atts[$file])) {
            $a = nexv_cat_seed_sideload('theme:seed/img/' . $file . '.jpg', 0, $file);
            if (is_wp_error($a) || !$a) continue;
            $atts[$file] = (int) $a; update_option('nexv_img_owner_atts', $atts, false);
        }
        foreach ($ids as $pid) { set_post_thumbnail($pid, $atts[$file]); update_post_meta($pid, '_nexv_img_owner_shared', $file); $n++; }
    }
    /* گوشی‌های قدیمیِ فروشی: عکسِ آیفون ۸ */
    $src = get_page_by_path('iphone-8', OBJECT, 'nexv_product');
    $att = $src ? (int) get_post_thumbnail_id($src->ID) : 0;
    if ($att) foreach (['iphone-4', 'iphone-4s', 'iphone-5', 'iphone-5c', 'iphone-5s', 'iphone-6', 'iphone-6-plus', 'iphone-6s', 'iphone-6s-plus', 'iphone-se-1st-gen'] as $s) {
        $p = get_page_by_path($s, OBJECT, 'nexv_product');
        if ($p && !get_post_thumbnail_id($p->ID)) { set_post_thumbnail($p->ID, $att); update_post_meta($p->ID, '_nexv_img_owner_shared', 'iphone-8'); $n++; }
    }
    update_option('nexv_img_owner_v2', $n, false);
    if ($n && function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products']);
    delete_transient('nexv_img_owner_lock');
}, 993);

/* یک‌بار (۲۴ آذر): محصولاتِ واردشده‌ای که در catalog-skip.json هستن به زباله‌دان می‌رن (قابلِ برگشت) و دسته‌های خالی‌شده پاک می‌شن */
add_action('shutdown', function () {
    if (get_option('nexv_cat_skip_v1') || get_transient('nexv_cat_skip_lock')) return;
    if (function_exists('fastcgi_finish_request')) { set_transient('nexv_cat_skip_lock', 1, 300); @fastcgi_finish_request(); }
    elseif (function_exists('litespeed_finish_request')) { set_transient('nexv_cat_skip_lock', 1, 300); @litespeed_finish_request(); }
    elseif (!is_admin()) return;
    global $wpdb; $n = 0;
    foreach (array_keys(nexv_cat_seed_skip()) as $slug) {
        $ids = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_nexv_cat_src'
            WHERE p.post_type = 'nexv_product' AND p.post_status = 'publish' AND p.post_name = %s", $slug));
        foreach ($ids as $id) { wp_trash_post((int) $id); $n++; }
    }
    foreach (['gaming', 'smart-watches', 'portable-modems'] as $ts) {
        $t = get_term_by('slug', $ts, 'nexv_cat');
        if ($t && !get_posts(['post_type' => 'nexv_product', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'nexv_cat', 'terms' => $t->term_id]]])) wp_delete_term($t->term_id, 'nexv_cat');
    }
    update_option('nexv_cat_skip_v1', $n, false);
    if (function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products', 'categories']);
    delete_transient('nexv_cat_skip_lock');
}, 992);

/* یک‌بار (۲۹ آذر): لوازمِ جانبیِ برندهای دیگه که به هیچ محصولِ اپل ربط ندارن (اسپیکر، هدفون، هولدر، فلش و ...؛ seed/catalog-skip-2026-12-19-offbrand.json) به زباله‌دان (قابلِ برگشت) */
add_action('shutdown', function () {
    if (get_option('nexv_cat_skip_v2') || get_transient('nexv_cat_skip2_lock')) return;
    if (function_exists('fastcgi_finish_request')) { set_transient('nexv_cat_skip2_lock', 1, 300); @fastcgi_finish_request(); }
    elseif (function_exists('litespeed_finish_request')) { set_transient('nexv_cat_skip2_lock', 1, 300); @litespeed_finish_request(); }
    elseif (!is_admin()) return;
    global $wpdb; $n = 0;
    $f = get_template_directory() . '/seed/catalog-skip-2026-12-19-offbrand.json';
    foreach ((array) json_decode((string) @file_get_contents($f), true) as $slug) {
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nexv_product' AND post_status = 'publish' AND post_name = %s", (string) $slug));
        foreach ($ids as $id) { if (get_post_meta((int) $id, '_nexv_cat_src', true) === '') continue; wp_trash_post((int) $id); update_post_meta((int) $id, '_nexv_offbrand', 1); $n++; }
    }
    foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => false]) as $t) {
        if (is_wp_error($t) || !is_object($t)) continue;
        if (get_term_children($t->term_id, 'nexv_cat')) continue;
        $root = get_ancestors($t->term_id, 'nexv_cat'); $root = $root ? get_term(end($root), 'nexv_cat') : null;
        if (!$root || is_wp_error($root) || $root->name !== 'لوازم جانبی') continue;
        if (!get_posts(['post_type' => 'nexv_product', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'nexv_cat', 'terms' => $t->term_id]]])) wp_delete_term($t->term_id, 'nexv_cat');
    }
    update_option('nexv_cat_skip_v2', $n, false);
    if (function_exists('nexv_pub_cache_clear')) nexv_pub_cache_clear(['products', 'categories']);
    delete_transient('nexv_cat_skip2_lock');
}, 994);
