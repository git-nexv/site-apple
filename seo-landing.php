<?php
if (!defined('ABSPATH')) { exit; }

/**
 * صفحه‌های فرودِ سئو (آذر ۱۴۰۵) — مکملِ seo-hubs.php:
 * ۱) کلمه‌های کلیدی/هویتِ برند: /nexv/ (XAPPLE، ایکس اپل)، /iphone-parts/، /apple-parts/،
 *    /original-iphone-parts/، /iphone-parts-tehran/
 * ۲) قیمتِ یک قطعه برای همه‌ی مدل‌ها (مثلاً «قیمت باتری آیفون»): /iphone-<part>-price/
 *    (battery، display، back-glass، rear-camera، front-camera، face-id، charging-port، housing، motherboard)
 *    با جدولِ «مدل ← بازه‌ی قیمت ← لینک به /parts-price/<model>/<part>/»؛ بی‌محصول = ۴۰۴.
 * ۳) سایت‌مپ: /landing-sitemap.xml (خودکار به sitemap_index.xml اضافه می‌شه).
 * ۴) عنوان/توضیحِ صفحه‌ی اصلی و اسم‌های دیگه‌ی برند در اسکیمای Rank Math.
 */

function nexv_lp_money($n) {
    return $n > 0 ? nexv_hub_fa_digits(number_format($n)) . ' تومان' : 'تماس بگیرید';
}

function nexv_lp_compare_parts($models, $part) {
    $specs = nexv_hub_models();
    $html = '<h2>مشخصات و قیمت قطعات</h2>';
    foreach ($models as $slug) {
        $model = $specs[$slug];
        $spec = $part === 'display' ? $model['display'] : nexv_hub_fa_digits($model['battery']) . ' میلی‌آمپرساعت (ظرفیت اسمی تقریبی)';
        $html .= '<h3>' . esc_html($model['fa'] . ' · ' . $spec) . '</h3>';
        $items = nexv_hub_filter_part(nexv_hub_products($slug), $part);
        if (!$items) {
            $html .= '<p>برای بررسی موجودی این مدل تماس بگیرید.</p>';
            continue;
        }
        $html .= '<ul class="grid">';
        foreach ($items as $item) {
            $price = $item['min'] ? 'از ' . nexv_lp_money($item['min']) : 'استعلام قیمت';
            $html .= '<li><a href="' . esc_url($item['url']) . '">' . esc_html($item['title']) . '<small>' . esc_html($price) . '</small></a></li>';
        }
        $html .= '</ul>';
    }
    return $html;
}

function nexv_lp_keyword_pages() {
    $site = 'XAPPLE';
    return [
        'iphone-11-vs-12-display' => [
            'title' => 'مقایسه قیمت نمایشگر آیفون ۱۱ و ۱۲ | ایکس اپل', 'h1' => 'مقایسه قیمت نمایشگر آیفون ۱۱ و ۱۲',
            'desc' => 'هر دو گوشی صفحه ۶٫۱ اینچی دارند، اما آیفون ۱۱ از LCD و آیفون ۱۲ از OLED استفاده می‌کند. موقع مقایسه قیمت، نوع پنل جایگزین را هم بپرسید.', 'kw' => 'مقایسه قیمت نمایشگر آیفون ۱۱ و ۱۲',
            'intro' => ['هر دو گوشی صفحه ۶٫۱ اینچی دارند، اما آیفون ۱۱ از LCD و آیفون ۱۲ از OLED استفاده می‌کند. موقع مقایسه قیمت، نوع پنل جایگزین را هم بپرسید.'],
            'faq' => [['اگر فقط شیشه ترک خورده باشد چه قطعه‌ای لازم است؟', 'اگر تصویر و لمس سالم‌اند، پیش از خرید مجموعه کامل، امکان تعویض شیشه را با تعمیرکار بررسی کنید. هزینه شیشه را با قیمت پنل کامل مقایسه نکنید.']],
            'models' => ['iphone-11', 'iphone-12'], 'part' => 'display',
        ],
        'iphone-13-vs-13-pro-battery' => [
            'title' => 'مقایسه باتری آیفون ۱۳ و ۱۳ پرو | ایکس اپل', 'h1' => 'مقایسه باتری آیفون ۱۳ و ۱۳ پرو',
            'desc' => 'باتری آیفون ۱۳ و ۱۳ پرو را فقط بر اساس اندازه صفحه انتخاب نکنید. هنگام استعلام، مدل دقیق و نوع باتری پیشنهادی را بگویید و شرایط ضمانت هر گزینه را بپرسید.', 'kw' => 'مقایسه باتری آیفون ۱۳ و ۱۳ پرو',
            'intro' => ['باتری آیفون ۱۳ و ۱۳ پرو را فقط بر اساس اندازه صفحه انتخاب نکنید. هنگام استعلام، مدل دقیق و نوع باتری پیشنهادی را بگویید و شرایط ضمانت هر گزینه را بپرسید.'],
            'faq' => [['چطور مدل گوشی را قبل از سفارش پیدا کنم؟', 'در تنظیمات، بخش General و سپس About را باز کنید. عبارت Model Name مشخص می‌کند گوشی آیفون ۱۳ است یا ۱۳ پرو. نیازی به ارسال شماره سریال نیست.']],
            'models' => ['iphone-13', 'iphone-13-pro'], 'part' => 'battery',
        ],
        'xapple' => [
            'title' => 'XAPPLE (ایکس اپل) | فروشگاه اینترنتی قطعات اورجینال اپل',
            'h1'    => 'XAPPLE | ایکس اپل — فروشگاه آنلاین قطعات آیفون، آیپد و اپل واچ',
            'desc'  => 'XAPPLE (ایکس اپل) فروشگاه اینترنتی تخصصی قطعات اورجینال اپل؛ ال سی دی، باتری، دوربین، برد و قاب آیفون، آیپد و اپل واچ با قیمت روز و ارسال به سراسر ایران.',
            'kw'    => 'XAPPLE، ایکس اپل، نکسو، فروشگاه ایکس اپل، xapple.shop',
            'intro' => [
                '<b>XAPPLE</b> (ایکس اپل) یک فروشگاهِ اینترنتیِ تخصصیِ <b>قطعاتِ اپل</b>ه؛ از ال سی دی و باتریِ آیفون تا دوربین، فیس آیدی، برد، قاب و فلت‌ها برای آیفون، آیپد و اپل واچ.',
                'هر قطعه به مدلِ دقیقش وصل شده و برای هر مدلِ آیفون صفحه‌ی <a href="' . esc_url(home_url('/parts-price/iphone-13/')) . '">لیست قیمت قطعات</a> داریم تا قیمتِ روزِ همه‌ی قطعات رو یکجا ببینید.',
                'قطعات قبل از ارسال تست می‌شن و برای تعمیرکارها و مشتری‌های عادی، استعلامِ سریع از طریقِ واتساپ ممکنه.',
            ],
            'faq' => [
                ['XAPPLE چیست؟', 'XAPPLE (ایکس اپل) فروشگاه اینترنتی قطعات اورجینال اپل (آیفون، آیپد و اپل واچ) است.'],
                ['آدرس سایت ایکس اپل چیست؟', 'آدرس رسمی فروشگاه ' . preg_replace('#^https?://#', '', untrailingslashit(home_url('/'))) . ' است.'],
                ['آیا ایکس اپل به شهرستان ارسال دارد؟', 'بله، سفارش‌ها به سراسر ایران ارسال می‌شوند.'],
            ],
        ],
        'x-apple' => [
            'title' => 'X Apple (ایکس اپل) | XAPPLE فروشگاه قطعات و لوازم اپل — xapple.shop',
            'h1'    => 'X Apple یا XAPPLE؟ هر دو همون ایکس اپل‌ان',
            'desc'  => 'X Apple، XAPPLE، ایکس اپل و ایکس‌اپل همه نامِ یک فروشگاه‌ان: xapple.shop؛ فروشگاهِ آنلاینِ قطعات، گوشی و لوازمِ جانبیِ اپل با قیمتِ روز و ارسال به سراسرِ ایران.',
            'kw'    => 'X Apple، ایکس اپل، XAPPLE، ایکس‌اپل، x-apple، xapple.shop',
            'intro' => [
                'اگه دنبالِ <b>X Apple</b> یا <b>ایکس اپل</b> گشتید، درست اومدید: نامِ رسمیِ فروشگاه <b>XAPPLE</b> و آدرسش <b>xapple.shop</b>ه.',
                'در ایکس اپل قطعاتِ آیفون، آیپد، اپل واچ و مک بوک، خودِ گوشی‌های آیفون و لوازمِ جانبیِ سازگار با اپل رو با قیمتِ روز پیدا می‌کنید.',
                'نامِ قبلیِ فروشگاه NEXV (نکس وی) بود؛ همه‌ی آدرس‌های قبلی خودکار به ایکس اپل منتقل می‌شن.',
            ],
            'faq' => [
                ['سایتِ X Apple کدومه؟', 'آدرسِ رسمیِ X Apple (ایکس اپل) xapple.shop است و صفحه‌ی اینستاگرامش instagram.com/xapple.shop.'],
                ['ایکس اپل با NEXV چه ارتباطی داره؟', 'همون فروشگاهه که نامش از NEXV به XAPPLE (ایکس اپل) تغییر کرده.'],
                ['ایکس اپل چه محصولاتی داره؟', 'قطعاتِ آیفون، آیپد، اپل واچ و مک، گوشیِ آیفون، ایرپاد و لوازمِ جانبیِ سازگار با اپل.'],
            ],
        ],
        'xapple-shop' => [
            'title' => 'فروشگاه ایکس اپل | خرید آنلاین از XAPPLE با قیمت روز',
            'h1'    => 'فروشگاه اینترنتی ایکس اپل (XAPPLE)',
            'desc'  => 'فروشگاه اینترنتی ایکس اپل (XAPPLE): خرید آنلاین قطعات آیفون و آیپد، گوشی آیفون، ایرپاد و لوازم جانبی اپل با تست قبل از ارسال، پرداخت امن و ارسال سریع.',
            'kw'    => 'فروشگاه ایکس اپل، فروشگاه XAPPLE، خرید از ایکس اپل، ایکس اپل شاپ',
            'intro' => [
                'خرید از <b>فروشگاهِ ایکس اپل</b> سه مرحله داره: مدلِ دستگاهتون رو انتخاب کنید، قطعه یا کالا رو به سبد اضافه کنید و سفارش رو ثبت کنید.',
                'سفارش‌ها قبل از ارسال تست و بسته‌بندی می‌شن و وضعیتشون از بخشِ «حساب کاربری» قابلِ پیگیریه؛ فاکتورِ رسمیِ ایکس اپل همراهِ هر سفارشه.',
            ],
            'faq' => [
                ['خرید از ایکس اپل امنه؟', 'بله؛ قطعات قبل از ارسال تست می‌شن و هر سفارش فاکتور و پیگیری داره.'],
                ['ایکس اپل حضوری هم فروش داره؟', 'فروشگاه در تهرانه؛ برای هماهنگی از طریقِ تماس یا واتساپ پیام بدید.'],
            ],
        ],
        'xapple-tehran' => [
            'title' => 'ایکس اپل تهران | قطعات و لوازم اپل در تهران — XAPPLE',
            'h1'    => 'ایکس اپل در تهران؛ قطعات آیفون با ارسال همان روز',
            'desc'  => 'ایکس اپل (XAPPLE) تهران: قطعات اورجینال آیفون، آیپد و اپل واچ با ارسالِ همان روز در تهران و ارسالِ سریع به همه‌ی شهرها؛ مناسبِ تعمیرکارها و مشتریانِ عادی.',
            'kw'    => 'ایکس اپل تهران، XAPPLE تهران، قطعات آیفون تهران',
            'intro' => [
                '<b>ایکس اپل</b> فروشگاهیه مستقر در <b>تهران</b>؛ سفارش‌های تهران معمولاً همون روز یا روزِ کاریِ بعد ارسال می‌شن.',
                'تعمیرکارهای تهران می‌تونن موجودی و قیمتِ عمده رو در واتساپ استعلام کنن.',
            ],
            'faq' => [['ایکس اپل به شهرستان هم ارسال داره؟', 'بله؛ به سراسرِ ایران ارسال می‌شه.']],
        ],
        'iphone-parts' => [
            'title' => 'قطعات آیفون | خرید قطعات اورجینال آیفون با قیمت روز | ' . $site,
            'h1'    => 'خرید قطعات آیفون با قیمت روز',
            'desc'  => 'خرید قطعات آیفون ۱۱ تا ۱۶ پرو مکس: ال سی دی، باتری، دوربین، فیس آیدی، شیشه پشت، فلت شارژ، برد و قاب؛ اورجینال با تست قبل از ارسال در ' . $site . '.',
            'kw'    => 'قطعات آیفون، لوازم یدکی آیفون، قطعات اورجینال آیفون',
            'intro' => [
                'در ' . $site . ' <b>قطعاتِ آیفون</b> بر اساسِ مدل دسته‌بندی شدن؛ مدلِ گوشیتون رو انتخاب کنید تا همه‌ی قطعاتِ سازگار با قیمت نمایش داده بشه.',
                'پرتقاضاترین قطعات: <b>ال سی دی</b>، <b>باتری</b>، <b>دوربین پشت و جلو</b>، <b>فیس آیدی</b>، <b>شیشه پشت</b>، <b>سوکت شارژ</b> و <b>برد</b>.',
            ],
            'faq' => [
                ['قطعات آیفون اورجینال است؟', 'نوع هر قطعه (اورجینال، های کپی و ...) در صفحه‌ی محصول مشخص شده است.'],
                ['چطور قطعه مناسب آیفونم را پیدا کنم؟', 'مدل دقیق را از تنظیمات ← General ← About ببینید و از لیست مدل‌ها انتخاب کنید.'],
            ],
        ],
        'apple-parts' => [
            'title' => 'قطعات اپل | قطعات آیفون، آیپد و اپل واچ | ' . $site,
            'h1'    => 'فروشگاه قطعات اپل؛ آیفون، آیپد و اپل واچ',
            'desc'  => 'خرید قطعات اورجینال اپل: قطعات آیفون، آیپد و اپل واچ با قیمت روز، تست قبل از ارسال و ارسال سریع از ' . $site . '.',
            'kw'    => 'قطعات اپل، قطعات آیپد، قطعات اپل واچ، فروشگاه قطعات اپل',
            'intro' => [
                $site . ' روی <b>قطعاتِ اپل</b> تخصص داره؛ قطعاتِ آیفون، <b>آیپد</b> و <b>اپل واچ</b> رو بر اساسِ مدل پیدا کنید.',
                'اگه قطعه‌ای رو پیدا نکردید، مدلِ دستگاه و اسمِ قطعه رو در واتساپ بفرستید تا تأمینش کنیم.',
            ],
            'faq' => [['قطعات آیپد و اپل واچ هم دارید؟', 'بله؛ دسته‌بندی‌های آیپد و اپل واچ در همین صفحه آمده است.']],
        ],
        'original-iphone-parts' => [
            'title' => 'قطعات اورجینال آیفون | تفاوت اورجینال و کپی | ' . $site,
            'h1'    => 'قطعات اورجینال آیفون؛ راهنمای خرید و قیمت',
            'desc'  => 'خرید قطعات اورجینال آیفون و راهنمای تشخیص قطعه اصلی از کپی؛ ال سی دی، باتری و دوربین اورجینال آیفون با قیمت روز در ' . $site . '.',
            'kw'    => 'قطعات اورجینال آیفون، ال سی دی اورجینال آیفون، باتری اورجینال آیفون',
            'intro' => [
                'قطعه‌ی <b>اورجینال</b> همون قطعه‌ی کارخانه‌ست و بیشترین سازگاری، کیفیت و حفظِ ارزشِ گوشی رو داره. در ' . $site . ' نوعِ هر قطعه شفاف نوشته شده.',
                'برای ال سی دی، فرقِ اورجینال، Soft OLED و Incell رو در <a href="' . esc_url(home_url('/blog/')) . '">مقالات آموزشی</a> توضیح دادیم.',
            ],
            'faq' => [['قطعه اورجینال را چطور تشخیص دهیم؟', 'کیفیت رنگ و روشنایی، کدهای روی قطعه و عملکرد True Tone/سلامت باتری از نشانه‌ها هستند؛ از فروشنده‌ی معتبر بخرید.']],
        ],
        'iphone-parts-tehran' => [
            'title' => 'قطعات آیفون در تهران | خرید قطعات موبایل اپل در تهران | ' . $site,
            'h1'    => 'خرید قطعات آیفون در تهران',
            'desc'  => 'دنبال قطعات آیفون در تهران هستید؟ ' . $site . ' قطعات اورجینال آیفون و آیپد را با قیمت روز و ارسال سریع در تهران و سراسر ایران عرضه می‌کند.',
            'kw'    => 'قطعات آیفون تهران، فروشگاه قطعات آیفون در تهران',
            'intro' => [
                'برای خریدِ <b>قطعاتِ آیفون در تهران</b> لازم نیست بازار رو بگردید؛ قطعه رو آنلاین انتخاب کنید و سفارش در تهران سریع ارسال می‌شه.',
                'تعمیرکارهای تهران می‌تونن از طریقِ واتساپ قیمت و موجودی رو استعلام کنن.',
            ],
            'faq' => [['ارسال در تهران چقدر طول می‌کشد؟', 'سفارش‌های تهران معمولاً همان روز یا روز کاری بعد ارسال می‌شوند.']],
        ],
    ];
}

/* قیمتِ یک نوعِ قطعه در همه‌ی مدل‌ها: [[modelSlug, model, min, max, count]] */
function nexv_lp_part_rows($part) {
    $rows = [];
    foreach (nexv_hub_models() as $ms => $m) {
        $sub = nexv_hub_filter_part(nexv_hub_products($ms), $part);
        if (!$sub) continue;
        $mins = array_filter(array_column($sub, 'min')); $maxs = array_filter(array_column($sub, 'max'));
        $rows[] = [$ms, $m, $mins ? min($mins) : 0, $maxs ? max($maxs) : 0, count($sub)];
    }
    return $rows;
}


/* ---------- صفحه‌های برند برای هر دسته: /xapple-<اسلاگِ دسته>/ (۲۹ آذر، به خواستِ مالک برای تقویتِ «ایکس اپل») ---------- */
/* صفحه‌های برند: [اسلاگِ کوتاه => term_id]؛ دسته‌ی قطعاتِ هر مدل ← «<مدل>-parts» (مثلِ iphone-13-parts)، دسته‌های اصلیِ بالا ← همون اسلاگِ تمیز (iphone، airpods، chargers ...) */
function nexv_lp_brand_terms() {
    $key = 'nexv_lp_bt3_' . (int) get_option('nexv_lp_mod', 0);
    $c = get_transient($key);
    if (is_array($c)) return $c;
    $out = [];
    $kw = nexv_lp_keyword_pages();
    $has = function ($tid) { return count(get_posts(['post_type' => 'nexv_product', 'post_status' => 'publish', 'numberposts' => 3, 'fields' => 'ids',
        'tax_query' => [['taxonomy' => 'nexv_cat', 'terms' => (int) $tid, 'include_children' => true]]])) >= 3; };
    foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => false]) as $t) {
        if (!is_object($t) || count(get_ancestors($t->term_id, 'nexv_cat')) > 1 || !preg_match('#^[a-z]+(-[a-z]+)*$#', $t->slug) || preg_match('#(^|-)(series|gen)(-|$)#', $t->slug)) continue;
        if (!isset($kw['xapple-' . $t->slug]) && $has($t->term_id)) $out[$t->slug] = (int) $t->term_id;
    }
    if (function_exists('nexv_hub_models')) foreach (nexv_hub_models() as $ms => $m) {
        $tid = function_exists('nexv_resolve_cat_path') ? (int) nexv_resolve_cat_path($m['cat']) : 0;
        if ($tid && !in_array($tid, $out, true) && $has($tid)) $out["$ms-parts"] = $tid;
    }
    if (function_exists('nexv_hub_dev_map')) foreach (nexv_hub_dev_map()['bycat'] as $tid => $dev) {
        if (!preg_match('#^[a-z0-9-]+$#', $dev) || isset($out["$dev-parts"]) || in_array((int) $tid, $out, true)) continue;
        if ($has($tid)) $out["$dev-parts"] = (int) $tid;
    }
    set_transient($key, $out, 12 * HOUR_IN_SECONDS);
    return $out;
}
function nexv_lp_brand_page($slug) {
    $bt = nexv_lp_brand_terms();
    if (!isset($bt[$slug])) return;
    $t = get_term($bt[$slug], 'nexv_cat');
    if (!$t || is_wp_error($t)) return;
    $label = function_exists('nexv_sp_cat_label') ? nexv_sp_cat_label($t)['label'] : $t->name;
    $ids = get_posts(['post_type' => 'nexv_product', 'post_status' => 'publish', 'numberposts' => 400, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC',
        'tax_query' => [['taxonomy' => 'nexv_cat', 'terms' => $t->term_id, 'include_children' => true]]]);
    $n = count($ids); $rows = []; $min = 0; $max = 0; $priced = 0;
    foreach ($ids as $id) {
        $pr = (int) get_post_meta($id, '_nexv_price', true);
        $vp = function_exists('nexv_variant_prices') ? array_filter(array_map('intval', array_values(nexv_variant_prices($id)))) : [];
        $all = array_filter(array_merge($vp, $pr > 0 ? [$pr] : []));
        $lo = $all ? min($all) : 0;
        if ($lo) { $priced++; $min = $min ? min($min, $lo) : $lo; $max = max($max, max($all)); }
        $title = get_the_title($id);
        $fa = strpos($title, '|') !== false ? trim(substr($title, 0, strpos($title, '|'))) : $title;
        $rows[] = [$fa, get_permalink($id), $lo];
    }
    $D = function ($x) { return function_exists('nexv_hub_fa_digits') ? nexv_hub_fa_digits($x) : $x; };
    $subs = [];
    foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => false, 'parent' => $t->term_id]) as $c) if (is_object($c) && in_array((int) $c->term_id, nexv_lp_brand_terms(), true)) $subs[] = $c;
    $anc = array_reverse(get_ancestors($t->term_id, 'nexv_cat'));
    $crumbs = [['ایکس اپل', home_url('/xapple/')]];
    foreach ($anc as $a) { $at = get_term($a, 'nexv_cat'); $ak = array_search((int) $a, nexv_lp_brand_terms(), true); if ($at && !is_wp_error($at) && $ak !== false) $crumbs[] = [$at->name . ' در ایکس اپل', home_url('/xapple-' . $ak . '/')]; }
    $crumbs[] = [$label . ' در ایکس اپل', home_url("/xapple-$slug/")];
    $range = $min ? ('از ' . nexv_lp_money($min) . ($max > $min ? ' تا ' . nexv_lp_money($max) : '')) : '';
    $sample = array_slice(array_column($rows, 0), 0, 3);
    $intro = [
        'در <b>ایکس اپل (XAPPLE)</b> بخشِ <b>' . esc_html($label) . '</b> ' . $D($n) . ' محصول داره' . ($range ? ' با قیمتِ ' . esc_html($range) : '') . '؛ از جمله ' . esc_html(implode('، ', $sample)) . '.',
        $subs ? 'این بخش شاملِ ' . esc_html(implode('، ', array_map(function ($c) { return $c->name; }, array_slice($subs, 0, 8)))) . ' است؛ برای دیدنِ جزئیات روی هر زیرشاخه بزنید.' : 'همه‌ی کالاهای این بخش رو در جدولِ زیر با قیمتِ روز می‌بینید؛ روی هر کدوم بزنید تا مشخصات و گزینه‌ها رو ببینید.',
        'خرید از ایکس اپل یعنی تستِ قبل از ارسال، فاکتورِ رسمی، پیگیریِ سفارش و ارسالِ سریع به سراسرِ ایران از تهران.',
    ];
    $tbl = '<h2>لیست ' . esc_html($label) . ' در ایکس اپل</h2><table><thead><tr><th>محصول</th><th>قیمت</th></tr></thead><tbody>';
    foreach (array_slice($rows, 0, 80) as $r) $tbl .= '<tr><td><a href="' . esc_url($r[1]) . '">' . esc_html($r[0]) . '</a></td><td class="pr">' . esc_html($r[2] ? 'از ' . nexv_lp_money($r[2]) : 'تماس بگیرید') . '</td></tr>';
    $tbl .= '</tbody></table>';
    if ($n > 80) $tbl .= '<p>و ' . $D($n - 80) . ' محصولِ دیگه در <a href="' . esc_url(get_term_link($t)) . '">صفحه‌ی ' . esc_html($t->name) . '</a>.</p>';
    if ($subs) { $tbl .= '<h2>زیرشاخه‌ها</h2><ul class="grid">'; foreach ($subs as $c) $tbl .= '<li><a href="' . esc_url(home_url('/xapple-' . array_search((int) $c->term_id, nexv_lp_brand_terms(), true) . '/')) . '">' . esc_html($c->name) . '<small>ایکس اپل</small></a></li>'; $tbl .= '</ul>'; }
    $faq = [
        ['قیمت ' . $label . ' در ایکس اپل چقدره؟', $range ? 'قیمتِ ' . $label . ' در ایکس اپل ' . $range . ' است (' . $D($priced) . ' محصول با قیمتِ اعلام‌شده).' : 'قیمت‌ها با تماس یا واتساپ اعلام می‌شن.'],
        ['ایکس اپل چند مدل ' . $label . ' داره؟', 'در حالِ حاضر ' . $D($n) . ' محصول در این بخشِ ایکس اپل (XAPPLE) هست.'],
        ['ارسالِ ' . $label . ' از ایکس اپل چطوره؟', 'سفارش در تهران معمولاً همون روز و به شهرهای دیگه با پست/تیپاکس ارسال می‌شه.'],
    ];
    $tl = get_term_link($t);
    nexv_lp_render(['url' => home_url("/xapple-$slug/"),
        'title' => $label . ' در ایکس اپل | خرید ' . $label . ' از XAPPLE',
        'h1' => $label . ' — ایکس اپل (XAPPLE)',
        'desc' => 'خرید ' . $label . ' از ایکس اپل (XAPPLE): ' . $D($n) . ' محصول' . ($range ? ' ' . $range : '') . '، با تستِ قبل از ارسال و ارسالِ سریع به سراسرِ ایران.',
        'kw' => $label . ' ایکس اپل، ' . $label . ' XAPPLE، خرید ' . $label,
        'intro' => $intro, 'faq' => $faq, 'body' => $tbl,
        'items' => array_map(function ($r) { return [$r[0], $r[1]]; }, $rows),
        'shop' => is_wp_error($tl) ? home_url('/') : $tl, 'shop_label' => 'دیدنِ ' . $t->name . ' در فروشگاه',
        'crumbs' => $crumbs]);
}

function nexv_lp_all_urls() {
    $urls = [];
    foreach (array_keys(nexv_lp_keyword_pages()) as $k) $urls[] = home_url("/$k/");
    foreach (array_keys(nexv_lp_brand_terms()) as $k) $urls[] = home_url("/xapple-$k/");
    foreach (array_keys(nexv_hub_parts()) as $p) if (nexv_lp_part_rows($p)) $urls[] = home_url("/iphone-$p-price/");
    return $urls;
}

function nexv_lp_render($o) {
    $site = get_bloginfo('name') ?: 'XAPPLE';
    $phone = (string) get_theme_mod('nexv_contact_phone', '09104750001');
    $wa = preg_replace('/[^0-9]/', '', (string) get_theme_mod('nexv_contact_whatsapp', '09104750001'));
    if (substr($wa, 0, 1) === '0') $wa = '98' . substr($wa, 1);
    $graph = [];
    $crumbs = array_merge([[$site, home_url('/')]], $o['crumbs']);
    $li = []; $i = 0;
    foreach ($crumbs as $c) $li[] = ['@type' => 'ListItem', 'position' => ++$i, 'name' => wp_strip_all_tags($c[0]), 'item' => $c[1]];
    $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $li];
    if (!empty($o['items'])) {
        $il = []; $i = 0;
        foreach (array_slice($o['items'], 0, 100) as $it) $il[] = ['@type' => 'ListItem', 'position' => ++$i, 'url' => $it[1], 'name' => wp_strip_all_tags($it[0])];
        $graph[] = ['@type' => 'ItemList', 'name' => wp_strip_all_tags($o['h1']), 'itemListElement' => $il];
    }
    if (!empty($o['faq'])) {
        $q = [];
        foreach ($o['faq'] as $f) $q[] = ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => wp_strip_all_tags($f[1])]];
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $q];
    }
    if (!empty($o['org'])) $graph = array_merge($graph, nexv_lp_org_schema());
    status_header(200);
    header('Content-Type: text/html; charset=UTF-8');
    $og = function_exists('nexv_icon_url') ? nexv_icon_url('icon-512.png') : '';
    ?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<script>(function(){try{var t=localStorage.getItem('nexv_theme'); if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();</script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php echo function_exists('nexv_favicon_tags') ? nexv_favicon_tags() : ''; ?>
<title><?php echo esc_html($o['title']); ?></title>
<meta name="description" content="<?php echo esc_attr($o['desc']); ?>">
<?php if (!empty($o['kw'])): ?><meta name="keywords" content="<?php echo esc_attr($o['kw']); ?>"><?php endif; ?>
<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
<link rel="canonical" href="<?php echo esc_url($o['url']); ?>">
<meta property="og:locale" content="fa_IR"><meta property="og:type" content="website"><meta property="og:site_name" content="<?php echo esc_attr($site); ?>">
<meta property="og:title" content="<?php echo esc_attr($o['title']); ?>"><meta property="og:description" content="<?php echo esc_attr($o['desc']); ?>">
<meta property="og:url" content="<?php echo esc_url($o['url']); ?>"><?php if ($og): ?><meta property="og:image" content="<?php echo esc_url($og); ?>"><?php endif; ?>
<script type="application/ld+json"><?php echo wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
<style>
:root{--bg:#f7f6fb;--card:#fff;--text:#201f2b;--dim:#5c5a6c;--line:#eee;--accent:#6a4dff;--soft:#efebff}
html[data-theme="dark"]{--bg:#08080d;--card:#15141c;--text:#ececf4;--dim:#b9b6c9;--line:#26242f;--accent:#a58fff;--soft:#1d1733}
html,body{background:var(--bg)}
body{font-family:'Vazirmatn',Tahoma,sans-serif;margin:0;padding:28px 16px 120px;color:var(--text);line-height:2}
.lp{max-width:900px;margin:0 auto;background:var(--card);border-radius:24px;padding:30px 26px;box-shadow:0 20px 50px rgba(0,0,0,.07)}
.lp nav.bc{font-size:12.5px;color:var(--dim);margin-bottom:10px}.lp nav.bc a{color:var(--dim);text-decoration:none}
.lp h1{font-size:23px;line-height:1.6;margin:0 0 6px}.lp .upd{font-size:12.5px;color:var(--dim);margin:0 0 16px}
.lp h2{font-size:17px;margin:28px 0 10px;padding-top:18px;border-top:1px solid var(--line)}
.lp p{font-size:14.5px;color:var(--dim);margin:0 0 12px}.lp p b{color:var(--text)}
.lp a{color:var(--accent)}
.cta{display:flex;flex-wrap:wrap;gap:10px;margin:16px 0 4px}.cta a{flex:1 1 180px;text-align:center;padding:11px 14px;border-radius:14px;font-weight:700;font-size:14px;text-decoration:none;background:var(--accent);color:#fff}.cta a.alt{background:var(--soft);color:var(--accent)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:8px;padding:0;margin:0;list-style:none}
.grid a{display:block;padding:10px 12px;border:1px solid var(--line);border-radius:12px;text-decoration:none;color:var(--text);font-size:13.5px}.grid a small{display:block;color:var(--dim);font-size:12px}
table{width:100%;border-collapse:collapse;font-size:13.5px}td,th{padding:9px 6px;border-bottom:1px solid var(--line);text-align:right;vertical-align:top}th{color:var(--dim);font-weight:600}td.pr{white-space:nowrap;font-weight:700}
td a{color:var(--text);text-decoration:none}
details{border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0}summary{cursor:pointer;font-weight:700;font-size:14px}details p{margin:8px 0 0}
</style>
</head>
<body>
<main class="lp">
<nav class="bc"><?php $n = count($crumbs); foreach ($crumbs as $k => $c) { echo $k < $n - 1 ? '<a href="' . esc_url($c[1]) . '">' . esc_html($c[0]) . '</a> › ' : esc_html($c[0]); } ?></nav>
<h1><?php echo esc_html($o['h1']); ?></h1>
<?php if (!empty($o['updated'])): ?><p class="upd">آخرین به‌روزرسانیِ قیمت‌ها: <?php echo esc_html($o['updated']); ?></p><?php endif; ?>
<?php foreach ((array) $o['intro'] as $p) echo '<p>' . wp_kses($p, ['b' => [], 'a' => ['href' => []]]) . '</p>'; ?>
<div class="cta"><a href="<?php echo esc_url($o['shop'] ?? home_url('/')); ?>"><?php echo esc_html($o['shop_label'] ?? 'ورود به فروشگاه'); ?></a><?php if ($wa): ?><a class="alt" href="https://wa.me/<?php echo esc_attr($wa); ?>">استعلام در واتساپ</a><?php endif; ?><a class="alt" href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>">تماس: <span dir="ltr"><?php echo esc_html($phone); ?></span></a></div>
<?php echo $o['body']; ?>
<?php if (!empty($o['faq'])): ?><h2>پرسش‌های پرتکرار</h2><?php foreach ($o['faq'] as $f) echo '<details><summary>' . esc_html($f[0]) . '</summary><p>' . esc_html(wp_strip_all_tags($f[1])) . '</p></details>'; endif; ?>
<?php echo nexv_lp_more_links($o['url']); ?>
</main>
<?php echo function_exists('nexv_static_dock_html') ? nexv_static_dock_html() : ''; ?>
</body>
</html><?php
    exit;
}

function nexv_lp_more_links($self) {
    $links = [[home_url('/xapple/'), 'درباره XAPPLE'], [home_url('/x-apple/'), 'X Apple (ایکس اپل)'], [home_url('/xapple-shop/'), 'فروشگاه ایکس اپل'], [home_url('/xapple-tehran/'), 'ایکس اپل تهران'], [home_url('/iphone-parts/'), 'قطعات آیفون'], [home_url('/apple-parts/'), 'قطعات اپل'], [home_url('/original-iphone-parts/'), 'قطعات اورجینال آیفون'], [home_url('/iphone-parts-tehran/'), 'قطعات آیفون در تهران']];
    foreach (nexv_hub_parts() as $ps => $p) $links[] = [home_url("/iphone-$ps-price/"), 'قیمت ' . $p['fa'] . ' آیفون'];
    foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => false, 'parent' => 0]) as $t) if (is_object($t) && ($bk = array_search((int) $t->term_id, nexv_lp_brand_terms(), true)) !== false) $links[] = [home_url('/xapple-' . $bk . '/'), $t->name . ' در ایکس اپل'];
    foreach (nexv_lp_keyword_pages() as $slug => $page) {
        if (isset($page['part'])) $links[] = [home_url("/$slug/"), $page['h1']];
    }
    $h = '<h2>صفحه‌های مرتبط</h2><ul class="grid">';
    foreach ($links as $l) if (untrailingslashit($l[0]) !== untrailingslashit($self)) $h .= '<li><a href="' . esc_url($l[0]) . '">' . esc_html($l[1]) . '</a></li>';
    return $h . '</ul>';
}
function nexv_lp_model_grid() {
    $h = '<ul class="grid">';
    foreach (nexv_hub_models() as $ms => $m) if (nexv_hub_products($ms)) $h .= '<li><a href="' . esc_url(nexv_hub_url($ms)) . '">قیمت قطعات ' . esc_html($m['fa']) . '<small>' . esc_html($m['en']) . '</small></a></li>';
    return $h . '</ul>';
}
function nexv_lp_cat_grid() {
    $h = '<ul class="grid">';
    foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => true, 'parent' => 0]) as $top) {
        if (is_wp_error($top)) continue;
        foreach ((array) get_terms(['taxonomy' => 'nexv_cat', 'hide_empty' => true, 'parent' => $top->term_id]) as $c) {
            if (is_wp_error($c)) continue;
            $l = get_term_link($c);
            if (!is_wp_error($l)) $h .= '<li><a href="' . esc_url($l) . '">' . esc_html($c->name) . '<small>' . esc_html($top->name) . '</small></a></li>';
        }
    }
    return $h . '</ul>';
}
function nexv_lp_org_schema() {
    $alts = ['XAPPLE', 'ایکس‌اپل', 'X Apple', 'X-Apple', 'Xapple', 'xapple.shop', 'فروشگاه ایکس اپل', 'فروشگاه اینترنتی ایکس اپل'];
    $ig = 'https://www.instagram.com/xapple.shop';
    $logo = function_exists('nexv_logo_url') ? nexv_logo_url() : '';
    return [
        ['@type' => 'WebSite', '@id' => home_url('/#website'), 'url' => home_url('/'), 'name' => 'ایکس اپل', 'alternateName' => $alts, 'inLanguage' => 'fa-IR',
         'publisher' => ['@id' => home_url('/#organization')],
         'potentialAction' => ['@type' => 'SearchAction', 'target' => home_url('/?nexv_search={search_term_string}'), 'query-input' => 'required name=search_term_string']],
        ['@type' => ['Organization', 'Store'], '@id' => home_url('/#organization'), 'name' => 'ایکس اپل', 'alternateName' => $alts, 'url' => home_url('/'),
         'logo' => $logo, 'image' => $logo, 'telephone' => (string) get_theme_mod('nexv_contact_phone', '09104750001'),
         'description' => 'فروشگاه اینترنتی قطعات اورجینال اپل؛ قطعات آیفون، آیپد و اپل واچ.',
         'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'تهران', 'addressRegion' => 'تهران', 'addressCountry' => 'IR'],
         'areaServed' => ['@type' => 'Country', 'name' => 'Iran'], 'sameAs' => [$ig]],
    ];
}

add_action('parse_request', function () {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $homePath = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($homePath !== '' && strpos($path, $homePath . '/') === 0) $path = substr($path, strlen($homePath) + 1);
    if ($path === 'nexv') { wp_redirect(home_url('/xapple/'), 301); exit; }   /* برندِ قبلی (۲۶ آذر) */
    if (!preg_match('#^[a-z0-9-]+$#', $path) || !function_exists('nexv_hub_models')) return;
    $kw = nexv_lp_keyword_pages();
    if (isset($kw[$path])) {
        $p = $kw[$path];
        $body = isset($p['part']) ? nexv_lp_compare_parts($p['models'], $p['part'])
            : '<h2>لیست قیمت قطعات بر اساس مدل آیفون</h2>' . nexv_lp_model_grid() . '<h2>دسته‌بندی قطعات</h2>' . nexv_lp_cat_grid();
        if (in_array($path, ['xapple', 'x-apple', 'xapple-shop'], true)) {
            $body .= '<h2>همه‌ی بخش‌های ایکس اپل</h2><ul class="grid">';
            foreach (nexv_lp_brand_terms() as $bs => $bid) { $bt = get_term($bid, 'nexv_cat'); if ($bt && !is_wp_error($bt)) $body .= '<li><a href="' . esc_url(home_url("/xapple-$bs/")) . '">' . esc_html($bt->name) . '<small>ایکس اپل</small></a></li>'; }
            $body .= '</ul>';
        }
        nexv_lp_render(['url' => home_url("/$path/"), 'title' => $p['title'], 'h1' => $p['h1'], 'desc' => $p['desc'], 'kw' => $p['kw'],
            'intro' => $p['intro'], 'faq' => $p['faq'], 'body' => $body, 'crumbs' => [[$p['h1'], home_url("/$path/")]], 'org' => in_array($path, ['xapple', 'x-apple'], true)]);
    }
    if (preg_match('#^xapple-([a-z0-9-]+)$#', $path, $bm)) nexv_lp_brand_page($bm[1]);
    if (!preg_match('#^iphone-([a-z-]+)-price$#', $path, $mm)) return;
    $parts = nexv_hub_parts();
    $ps = $mm[1];
    if (!isset($parts[$ps])) return;
    $rows = nexv_lp_part_rows($ps);
    if (!$rows) return;
    $pf = $parts[$ps]['fa'];
    $short = trim(preg_replace('/\s*\(.+\)\s*/u', '', $pf));
    $tbl = '<h2>جدول قیمت ' . esc_html($short) . ' همه‌ی مدل‌های آیفون</h2><table><thead><tr><th>مدل</th><th>تعداد</th><th>قیمت</th></tr></thead><tbody>';
    $items = []; $gmin = 0; $gmax = 0;
    foreach ($rows as [$ms, $m, $min, $max, $n]) {
        $u = nexv_hub_url($ms, $ps);
        $items[] = [$short . ' ' . $m['fa'], $u];
        if ($min) $gmin = $gmin ? min($gmin, $min) : $min;
        $gmax = max($gmax, $max);
        $range = $min ? ($max > $min ? 'از ' . nexv_lp_money($min) . ' تا ' . nexv_lp_money($max) : nexv_lp_money($min)) : 'تماس بگیرید';
        $tbl .= '<tr><td><a href="' . esc_url($u) . '">' . esc_html($short . ' ' . $m['fa']) . '</a><br><small>' . esc_html($m['en']) . '</small></td><td>' . esc_html(nexv_hub_fa_digits($n)) . '</td><td class="pr">' . esc_html($range) . '</td></tr>';
    }
    $tbl .= '</tbody></table>';
    $copy = function_exists('nexv_hub_part_copy') ? nexv_hub_part_copy($ps, $rows[0][1]) : [];
    $faq = [
        ['قیمت ' . $short . ' آیفون چقدر است؟', $gmin ? ('قیمت ' . $short . ' آیفون بسته به مدل و نوع قطعه از ' . nexv_lp_money($gmin) . ($gmax > $gmin ? ' تا ' . nexv_lp_money($gmax) : '') . ' است؛ قیمت دقیق هر مدل در جدول آمده است.') : 'قیمت بر اساس مدل با تماس اعلام می‌شود.'],
        [$short . ' مدل‌های مختلف آیفون با هم یکی است؟', 'خیر؛ ' . $short . ' هر مدل مخصوص همان مدل است (حتی مدل‌های هم‌اندازه)؛ مدل دقیق را از تنظیمات ← General ← About ببینید.'],
        ['ارسال و گارانتی چگونه است؟', 'قطعات قبل از ارسال تست می‌شوند و به سراسر ایران ارسال می‌شوند.'],
    ];
    nexv_lp_render(['url' => home_url("/iphone-$ps-price/"),
        'title' => 'قیمت ' . $short . ' آیفون | لیست قیمت ' . $short . ' همه‌ی مدل‌ها | XAPPLE',
        'h1' => 'قیمت ' . $pf . ' آیفون؛ همه‌ی مدل‌ها', 'updated' => function_exists('nexv_jalali_pretty') ? nexv_jalali_pretty(current_time('timestamp')) : '',
        'desc' => 'لیست قیمت روز ' . $short . ' آیفون ۱۱ تا ۱۶ پرو مکس' . ($gmin ? ' از ' . nexv_lp_money($gmin) : '') . '؛ مقایسه‌ی قیمت ' . $short . ' همه‌ی مدل‌های آیفون و خرید با تست قبل از ارسال.',
        'kw' => 'قیمت ' . $short . ' آیفون، ' . $short . ' آیفون، خرید ' . $short . ' آیفون',
        'intro' => ['قیمتِ روزِ <b>' . esc_html($pf) . 'ِ همه‌ی مدل‌های آیفون</b> رو در جدولِ زیر یکجا ببینید و روی مدلِ خودتون بزنید تا همه‌ی گزینه‌ها (اورجینال، تقویتی، کپی و ...) با قیمت نمایش داده بشه.',
                    'قبل از خرید، مدلِ دقیقِ گوشی رو بدونید؛ قطعه‌ی هر مدل فقط با همون مدل سازگاره.'],
        'faq' => array_merge($faq, array_slice((array) ($copy['faq'] ?? []), 0, 2)),
        'items' => $items, 'body' => $tbl . '<h2>همه‌ی مدل‌ها</h2>' . nexv_lp_model_grid(), 'crumbs' => [['قیمت ' . $short . ' آیفون', home_url("/iphone-$ps-price/")]]]);
}, 1);

add_filter('rank_math/sitemap/index', function ($xml) {
    return $xml . "\t<sitemap>\n\t\t<loc>" . esc_url(home_url('/landing-sitemap.xml')) . "</loc>\n\t\t<lastmod>" . esc_html(gmdate('c', (int) get_option('nexv_lp_mod', time()))) . "</lastmod>\n\t</sitemap>\n";
}, 21);
add_action('save_post_nexv_product', function () { update_option('nexv_lp_mod', time(), false); });
add_action('wp_loaded', function () {
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (!preg_match('#/landing-sitemap\.xml$#', $path)) return;
    $mod = gmdate('c', (int) get_option('nexv_lp_mod', time()));
    status_header(200);
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (nexv_lp_all_urls() as $u) echo "\t<url>\n\t\t<loc>" . esc_url($u) . "</loc>\n\t\t<lastmod>" . esc_html($mod) . "</lastmod>\n\t</url>\n";
    echo '</urlset>';
    exit;
}, 1);

/* صفحه‌ی اصلی: عنوان/توضیحِ سئو + اسم‌های دیگه‌ی برند در اسکیمای Rank Math */
/* روشِ «تغییر عنوان» اینماد: عنوانِ صفحه‌ی اصلی موقتاً دقیقاً همون کد (تا آخرِ ۹ آذر ۱۴۰۵)، بعد خودکار برمی‌گرده */
function nexv_enamad_title_active() { return defined('NEXV_ENAMAD_CODE') && time() < strtotime('2026-11-30 23:59:59 Asia/Tehran'); }
function nexv_lp_home_title() { return nexv_enamad_title_active() ? NEXV_ENAMAD_CODE : 'ایکس اپل (XAPPLE) | فروشگاه قطعات اورجینال آیفون، آیپد و اپل واچ'; }
function nexv_lp_home_desc() { return 'ایکس اپل (XAPPLE)؛ خرید آنلاین قطعات اورجینال آیفون، آیپد و اپل واچ — ال سی دی، باتری، دوربین، فیس آیدی، برد و قاب — با قیمت روز، تست قبل از ارسال و ارسال سریع.'; }
add_filter('rank_math/frontend/title', function ($t) { return (function_exists('is_front_page') && is_front_page()) ? nexv_lp_home_title() : $t; }, 100);
add_filter('rank_math/frontend/description', function ($d) { return (function_exists('is_front_page') && is_front_page()) ? nexv_lp_home_desc() : $d; }, 100);
add_filter('rank_math/json_ld', function ($data) {
    if (!is_array($data)) return $data;
    $mine = nexv_lp_org_schema();
    // Rank Math can link the storefront to its default Person publisher.
    $person = home_url('/#person');
    $front = is_front_page();
    foreach ($data as $k => $e) {
        if (!is_array($e) || empty($e['@type'])) continue;
        $types = (array) $e['@type'];
        if ($front) {
            foreach (['publisher', 'about'] as $field) {
                if (($e[$field]['@id'] ?? '') === $person) {
                    $data[$k][$field] = ['@id' => $mine[1]['@id']];
                }
            }
        }
        if (in_array('WebSite', $types, true)) {
            $data[$k]['name'] = $mine[0]['name'];
            $data[$k]['alternateName'] = $mine[0]['alternateName'];
        }
        elseif (array_intersect($types, ['Organization', 'Store', 'LocalBusiness', 'ElectronicsStore'])) {
            $data[$k]['name'] = $mine[1]['name'];
            $data[$k]['alternateName'] = $mine[1]['alternateName'];
            $data[$k]['sameAs'] = array_values(array_unique(array_merge((array) ($e['sameAs'] ?? []), $mine[1]['sameAs'])));
        }
    }
    return $data;
}, 99);
