<?php
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
if (!function_exists('wc_get_product_id_by_sku')) {
    WP_CLI::error('Hãy kích hoạt WooCommerce trước.');
}
$articles = json_decode(file_get_contents(dirname(__DIR__) . '/editorial.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($articles as $slug => $article) {
    $post = get_page_by_path($slug, OBJECT, 'post');
    $body = preg_replace_callback('/href="RIFT_(PRODUCT|POST|ROUTE)_([^"]+)"/', static function ($match) {
        [,$kind,$value] = $match;
        if ($kind === 'PRODUCT') {
            $id = wc_get_product_id_by_sku($value);
            $url = $id ? get_permalink($id) : wc_get_page_permalink('shop');
        } elseif ($kind === 'POST') {
            $linked = get_page_by_path($value, OBJECT, 'post');
            $url = $linked ? get_permalink($linked) : home_url('/tap-chi/');
        } else {
            $parts = explode('?', $value, 2);
            $url = home_url('/' . $parts[0] . '/');
            if (!empty($parts[1])) {
                parse_str($parts[1], $query);
                if (!empty($query['nhom'])) {
                    $term = get_term_by('slug', $query['nhom'], 'product_cat');
                    $term_url = $term ? get_term_link($term) : false;
                    if ($term_url && !is_wp_error($term_url)) {
                        $url = $term_url;
                    }
                }
            }
        }
        return 'href="' . esc_url($url) . '"';
    }, $article['body']);
    $revision = [
        'post_content' => wp_slash('<!-- wp:html -->' . "\n" . $body . "\n" . '<!-- /wp:html -->'),
        'post_excerpt' => wp_slash($article['excerpt']),
    ];
    if (!$post) {
        WP_CLI::warning('Bỏ qua vì chưa có bài viết: ' . $slug);
        continue;
    }
    $revision['ID'] = $post->ID;
    if ($post->post_content === wp_unslash($revision['post_content']) && $post->post_excerpt === $article['excerpt']) {
        WP_CLI::log('Đã đúng phiên bản: ' . $slug);
        continue;
    }
    $result = wp_update_post($revision, true);
    if (is_wp_error($result)) {
        WP_CLI::error($result->get_error_message());
    }
    WP_CLI::log('Đã cập nhật: ' . $slug);
}
update_option('woocommerce_enable_reviews', 'yes');
update_option('woocommerce_enable_review_rating', 'yes');
update_option('woocommerce_review_rating_required', 'yes');
update_option('woocommerce_review_rating_verification_label', 'yes');
update_option('woocommerce_review_rating_verification_required', 'yes');
WP_CLI::success('Đã áp dụng nội dung và cài đặt đánh giá WooCommerce.');
