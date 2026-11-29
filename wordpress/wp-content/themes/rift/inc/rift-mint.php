<?php
defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', static function () {
    $file = get_stylesheet_directory() . '/assets/mint.css';
    wp_enqueue_style('rift-mint', get_stylesheet_directory_uri() . '/assets/mint.css', ['rift-store'], (string) filemtime($file));
}, 40);

function rift_mint_group($product) {
    foreach (['keyboards', 'mice', 'headsets', 'desk', 'dich-vu'] as $slug) {
        if (has_term($slug, 'product_cat', $product->get_id())) {
            return get_term_by('slug', $slug, 'product_cat');
        }
    }
    return false;
}

function rift_mint_image($product, $group) {
    $sku = $product->get_sku();
    $treatments = [
        'KB-K835' => 'clean', 'MS-G903' => 'clean', 'AU-G35' => 'clean',
        'AU-ADX5000' => 'clean', 'DS-EDGE' => 'clean', 'AU-XM3' => 'upright',
        'MS-DA-V2' => 'upright', 'DS-YETI' => 'upright', 'AU-M70X' => 'cutout',
    ];
    $treatment = $treatments[$sku] ?? ($group === 'keyboards' ? 'wide' : 'context');
    $image = $product->get_image('full', ['alt' => $product->get_name()]);
    if ($sku === 'AU-M70X') {
        $image = '<img loading="lazy" src="' . esc_url(get_stylesheet_directory_uri() . '/assets/ath-m70x-preview.webp') . '" alt="' . esc_attr($product->get_name() . ' — ảnh minh họa đã chỉnh bằng AI') . '">';
    }
    $keyboard = $group === 'keyboards' ? ' data-keyboard="' . esc_attr($sku) . '"' : '';
    printf('<div class="product-stage rift-archive-media" data-category="%s" data-treatment="%s"%s>', esc_attr($group), esc_attr($treatment), $keyboard);
    echo $keyboard ? '<div class="keyboard-photo">' . wp_kses_post($image) . '</div>' : wp_kses_post($image);
    echo '</div>';
}

function rift_mint_rating($product) {
    if (!wc_review_ratings_enabled() || $product->is_type('external')) {
        return;
    }
    $count = $product->get_rating_count();
    if (!$count) {
        echo '<span class="rating-line rating-empty">Chưa có đánh giá</span>';
        return;
    }
    $rating = (float) $product->get_average_rating();
    echo '<span class="rating-line">' . wp_kses_post(wc_get_rating_html($rating, $count));
    printf('<strong>%s/5</strong><span>· %s đánh giá</span></span>', esc_html(number_format_i18n($rating, 1)), esc_html(number_format_i18n($count)));
}

function rift_mint_card($product, $sales = null) {
    $term = rift_mint_group($product);
    echo '<a class="rift-product product-tile" href="' . esc_url($product->get_permalink()) . '">';
    rift_mint_image($product, $term ? $term->slug : '');
    echo '<div class="product-card-body"><small class="product-card-category">' . esc_html($term ? $term->name : 'Thiết bị') . '</small>';
    echo '<h3>' . esc_html($product->get_name()) . '</h3>';
    rift_mint_rating($product);
    if ($product->is_type('variable')) {
        echo '<span class="product-trait">Có nhiều phiên bản</span>';
    }
    echo '<div class="product-card-foot"><div>';
    if ($sales !== null) {
        echo '<span class="card-sales">' . esc_html(number_format_i18n($sales)) . ' đã bán</span>';
    }
    echo '<p class="product-card-price">' . wp_kses_post($product->get_price_html()) . '</p></div><span class="product-card-next" aria-hidden="true">↗</span></div></div></a>';
}

function rift_mint_sales() {
    $cached = get_transient('rift_mint_sales_30d');
    if (is_array($cached)) {
        return $cached;
    }
    $totals = [];
    $page = 1;
    do {
        $result = wc_get_orders([
            'status' => 'completed', 'date_completed' => '>' . (time() - 30 * DAY_IN_SECONDS),
            'limit' => 100, 'paged' => $page, 'paginate' => true,
        ]);
        foreach ($result->orders as $order) {
            foreach ($order->get_items() as $item_id => $item) {
                $id = $item->get_product_id();
                $qty = max(0, $item->get_quantity() + $order->get_qty_refunded_for_item($item_id));
                $totals[$id] = ($totals[$id] ?? 0) + $qty;
            }
        }
        $page++;
    } while ($page <= $result->max_num_pages);
    $totals = array_filter($totals, static function ($qty, $id) {
        $product = wc_get_product($id);
        return $qty > 0 && $product && $product->is_visible() && !$product->is_type('external');
    }, ARRAY_FILTER_USE_BOTH);
    arsort($totals, SORT_NUMERIC);
    set_transient('rift_mint_sales_30d', $totals, 5 * MINUTE_IN_SECONDS);
    return $totals;
}

function rift_mint_flush_sales() {
    delete_transient('rift_mint_sales_30d');
}
add_action('woocommerce_order_status_changed', 'rift_mint_flush_sales');
add_action('woocommerce_order_refunded', 'rift_mint_flush_sales');
add_action('woocommerce_refund_deleted', 'rift_mint_flush_sales');

function rift_mint_best_section($top) {
    if (!$top) {
        return;
    }
    echo '<section class="rift-featured best-sellers"><div class="rift-shell rift-section"><div class="section-heading"><div><h2>Sản phẩm bán chạy</h2><p class="sample-caption">Số lượng bán ròng trong 30 ngày' . (wp_get_environment_type() === 'local' ? ' · dữ liệu kiểm thử' : '') . '</p></div><a class="text-link" href="' . esc_url(add_query_arg('orderby', 'rift-best', wc_get_page_permalink('shop'))) . '">Xem tất cả</a></div><div class="rift-product-grid">';
    foreach ($top as $id => $qty) {
        if ($product = wc_get_product($id)) {
            rift_mint_card($product, $qty);
        }
    }
    echo '</div></div></section>';
}

add_filter('woocommerce_catalog_orderby', static function ($options) {
    $options['rift-best'] = 'Bán chạy trong 30 ngày';
    return $options;
});

add_action('woocommerce_product_query', static function ($query) {
    $ordering = isset($_GET['orderby']) && is_string($_GET['orderby']) ? sanitize_key(wp_unslash($_GET['orderby'])) : '';
    if ($ordering === 'rift-best') {
        $query->set('rift_mint_best', true);
    }
});

add_filter('posts_orderby', static function ($sql, $query) {
    if (!$query->get('rift_mint_best')) {
        return $sql;
    }
    $ids = array_keys(rift_mint_sales());
    if (!$ids) {
        return $sql;
    }
    global $wpdb;
    $cases = [];
    foreach ($ids as $rank => $id) {
        $cases[] = 'WHEN ' . absint($id) . ' THEN ' . $rank;
    }
    return 'CASE ' . $wpdb->posts . '.ID ' . implode(' ', $cases) . ' ELSE ' . count($ids) . ' END ASC, ' . ($sql ?: $wpdb->posts . '.ID ASC');
}, 20, 2);

add_action('init', static function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
    add_action('woocommerce_before_shop_loop_item_title', static function () {
        global $product;
        if ($product instanceof WC_Product) {
            $term = rift_mint_group($product);
            rift_mint_image($product, $term ? $term->slug : '');
        }
    }, 10);
    remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
    add_action('woocommerce_after_shop_loop_item_title', static function () {
        global $product;
        if ($product instanceof WC_Product) {
            echo '<div class="rift-archive-rating">';
            rift_mint_rating($product);
            echo '</div>';
        }
    }, 5);
}, 20);

function rift_mint_story_art() {
    echo '<figure><img loading="lazy" src="' . esc_url(get_stylesheet_directory_uri() . '/assets/hero-photo.webp') . '" alt="Bàn phím và chuột trên góc bàn"><figcaption><a href="https://commons.wikimedia.org/wiki/File:Keyboard%27s_macro.jpg" rel="noopener">Sergiy Galyonkin</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a></figcaption></figure>';
}

function rift_mint_journal_image($landscape = false) {
    if (get_post_field('post_name') === 'sap-xep-goc-ban-gon-hon') {
        return '<img loading="lazy" src="' . esc_url(get_stylesheet_directory_uri() . '/assets/journal-desk.webp') . '" alt="Toàn cảnh góc bàn gọn với màn hình, bàn phím và chuột">';
    }
    return get_the_post_thumbnail(null, $landscape ? 'large' : 'medium_large');
}

function rift_mint_journal_card() {
    echo '<a class="journal-card" href="' . esc_url(get_permalink()) . '">' . wp_kses_post(rift_mint_journal_image());
    echo '<div class="journal-card-copy"><h3>' . esc_html(get_the_title()) . '</h3><p>' . esc_html(get_the_excerpt()) . '</p><span class="text-link">Đọc bài viết ↗</span></div></a>';
}
function rift_mint_journal_cover() {
    $image = rift_mint_journal_image(true);
    if ($image) {
        echo '<figure class="journal-detail-cover">' . wp_kses_post($image);
        if (get_post_field('post_name') === 'sap-xep-goc-ban-gon-hon') {
            echo '<figcaption>Ảnh minh họa tạo bằng AI</figcaption>';
        }
        echo '</figure>';
    }
}
