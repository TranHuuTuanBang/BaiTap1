<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
    $dir = get_stylesheet_directory();
    $uri = get_stylesheet_directory_uri();
    wp_enqueue_style( 'rift-store', $uri . '/assets/main.css', array( 'astra-theme-css' ), filemtime( $dir . '/assets/main.css' ) );
    wp_enqueue_script( 'rift-navigation', $uri . '/assets/main.js', array(), filemtime( $dir . '/assets/main.js' ), true );
}, 30 );

add_filter( 'astra_page_layout', function () { return 'no-sidebar'; } );
add_filter( 'loop_shop_per_page', function () { return 12; } );

function rift_brand_catalog_url( $slug ) {
    return add_query_arg( 'filter_thuong-hieu', $slug, wc_get_page_permalink( 'shop' ) );
}

add_filter( 'woocommerce_display_product_attributes', function ( $attributes, $product ) {
    $key = 'attribute_pa_thuong-hieu';
    if ( ! isset( $attributes[$key] ) ) {
        return $attributes;
    }
    $terms = wc_get_product_terms( $product->get_id(), 'pa_thuong-hieu', array( 'fields' => 'all' ) );
    if ( $terms && ! is_wp_error( $terms ) ) {
        $links = array_map( static function ( $term ) {
            return '<a href="' . esc_url( rift_brand_catalog_url( $term->slug ) ) . '">' . esc_html( $term->name ) . '</a>';
        }, $terms );
        $attributes[$key]['value'] = wpautop( implode( ', ', $links ) );
    }
    return $attributes;
}, 10, 2 );

add_action( 'template_redirect', function () {
    global $wp;
    if ( ! function_exists( 'WC' ) || ! preg_match( '~^thuong-hieu/([^/]+)$~', trim( $wp->request, '/' ), $matches ) ) {
        return;
    }
    $term = get_term_by( 'slug', sanitize_title( $matches[1] ), 'pa_thuong-hieu' );
    if ( $term ) {
        wp_safe_redirect( rift_brand_catalog_url( $term->slug ), 301 );
        exit;
    }
}, 2 );

add_filter( 'woocommerce_related_products', function ( $ids, $product_id, $args ) {
    $product = wc_get_product( $product_id );
    $group = $product ? rift_mint_group( $product ) : false;
    if ( ! $group ) {
        return $ids;
    }
    $limit = $args['limit'];
    return array_values( array_filter( array_map( static function ( $candidate ) {
        return $candidate->is_visible() ? $candidate->get_id() : null;
    }, wc_get_products( array(
        'status' => 'publish',
        'category' => array( $group->slug ),
        'exclude' => $args['excluded_ids'],
        'limit' => $limit === -1 ? -1 : $limit + 10,
        'orderby' => 'menu_order',
    ) ) ) ) );
}, 10, 3 );

add_action( 'wp_print_footer_scripts', function () {
    // The RIFT About template has no Elementor markup and does not print its runtime config.
    if ( is_page( 'gioi-thieu' ) && ! is_preview() &&
        locate_template( 'page-gioi-thieu.php' ) === get_stylesheet_directory() . '/page-gioi-thieu.php' &&
        ! wp_scripts()->get_data( 'elementor-frontend', 'before' ) &&
        ! wp_scripts()->get_data( 'elementor-frontend', 'data' ) ) {
        wp_dequeue_script( 'elementor-frontend' );
        wp_dequeue_script( 'elementor-frontend-modules' );
    }
}, 1 );
function rift_catalog_tools() {
    $shop = wc_get_page_permalink( 'shop' );
    $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0 ) );
    echo '<nav class="category-tabs" aria-label="Loại thiết bị"><a '.(!is_product_category() ? 'aria-current="page" ' : '').'href="' . esc_url( $shop ) . '">Tất cả thiết bị</a>';
    if ( ! is_wp_error( $terms ) ) foreach ( $terms as $term ) {
        echo '<a '.(is_product_category($term->slug) ? 'aria-current="page" ' : '').'href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
    }
    echo '</nav><form class="shop-filter" method="get" action="' . esc_url( is_product_category() ? get_term_link( get_queried_object() ) : $shop ) . '">';
    foreach ( array( 'min_price' => 'Giá từ (₫)', 'max_price' => 'Đến (₫)' ) as $key => $label ) {
        $value = isset( $_GET[$key] ) && is_scalar( $_GET[$key] ) ? absint( $_GET[$key] ) : '';
        echo '<label>' . esc_html( $label ) . '<input type="number" name="' . esc_attr( $key ) . '" min="0" value="' . esc_attr( $value ) . '"></label>';
    }
    $category_filters = array(
        'keyboards' => array('kich-thuoc-ban-phim'=>'Kích thước bàn phím','co-che-phim'=>'Cơ chế phím'),
        'mice' => array('cam-bien'=>'Cảm biến','kieu-dang-chuot'=>'Kiểu dáng chuột'),
        'headsets' => array('loai-tai-nghe'=>'Loại tai nghe','anc'=>'Chống ồn chủ động','cau-truc-tai-nghe'=>'Cấu trúc tai nghe'),
        'desk' => array('loai-phu-kien'=>'Loại phụ kiện','do-phan-giai-video'=>'Độ phân giải video'),
        'webcam' => array('loai-phu-kien'=>'Loại phụ kiện','do-phan-giai-video'=>'Độ phân giải video'),
    );
    $taxonomy_filters = array('thuong-hieu'=>'Thương hiệu','ket-noi'=>'Kết nối');
    $category_slug = '';
    if ( is_product_category() ) {
        $category = get_queried_object();
        $category_slug = $category->slug ?? '';
        if ( empty($category_filters[$category_slug]) && ! empty($category->parent) ) {
            $parent = get_term((int)$category->parent, 'product_cat');
            if ( $parent && ! is_wp_error($parent) ) $category_slug = $parent->slug;
        }
    }
    $filter_product_ids = $category_slug ? wc_get_products(array('status'=>'publish','limit'=>-1,'category'=>array($category_slug),'return'=>'ids')) : array();
    $taxonomy_filters = array_merge($taxonomy_filters, $category_filters[$category_slug] ?? array());
    foreach ($taxonomy_filters as $slug=>$label) {
        $taxonomy = 'pa_'.$slug;
        $term_args = array('taxonomy'=>$taxonomy,'hide_empty'=>true);
        if ( $filter_product_ids ) $term_args['object_ids'] = $filter_product_ids;
        $options = get_terms($term_args);
        if(is_wp_error($options) || !$options) continue;
        $key='filter_'.$slug;
        $chosen=isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_title(wp_unslash($_GET[$key])) : '';
        echo '<label>'.esc_html($label).'<select name="'.esc_attr($key).'"><option value="">Tất cả</option>';
        foreach($options as $option) echo '<option value="'.esc_attr($option->slug).'" '.selected($chosen,$option->slug,false).'>'.esc_html($option->name).'</option>';
        echo '</select></label>';
    }
    foreach(array('s','orderby') as $key) {
        if(isset($_GET[$key]) && is_string($_GET[$key])) echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr(sanitize_text_field(wp_unslash($_GET[$key]))).'">';
    }
    echo '<button>Lọc sản phẩm</button><a class="text-link" href="'.esc_url($shop).'">Xóa bộ lọc</a></form>';
}
add_action('woocommerce_before_shop_loop','rift_catalog_tools',12);
add_action('woocommerce_no_products_found','rift_catalog_tools',5);

add_action( 'woocommerce_single_product_summary', function () {
    echo '<p class="product-support"><a href="' . esc_url( home_url('/chinh-sach/') ) . '">Xem điều kiện bảo hành và đổi trả</a></p>';
}, 32 );

add_action( 'woocommerce_before_cart_totals', function () {
    $zones = WC_Shipping_Zones::get_zones();
    foreach ( $zones as $zone ) foreach ( $zone['shipping_methods'] as $method ) {
        if ( 'free_shipping' !== $method->id || 'yes' !== $method->enabled || 'min_amount' !== $method->requires ) continue;
        $subtotal = WC()->cart->get_displayed_subtotal();
        if ( 'yes' !== $method->ignore_discounts ) $subtotal -= WC()->cart->get_discount_total();
        $left = (float) $method->min_amount - $subtotal;
        echo '<p class="shipping-progress">' . ( $left > 0 ? 'Còn ' . wp_kses_post( wc_price( $left ) ) . ' để được miễn phí giao hàng.' : 'Đơn hàng đã đạt mức miễn phí giao hàng.' ) . '</p>';
        return;
    }
} );

add_filter( 'woocommerce_checkout_coupon_message', function () {
    return 'Có mã ưu đãi? <a href="#" role="button" aria-expanded="false" class="showcoupon">Nhập mã tại đây</a>';
} );

function rift_icon( $name ) {
    $paths = array(
        'bag' => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'search' => '<circle cx="10" cy="10" r="6.5"/><path d="m15 15 6 6"/>',
        'menu' => '<path d="M3 7h18M3 12h18M3 17h18"/>',
    );
    return '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">' . ( $paths[$name] ?? '' ) . '</svg>';
}
function rift_logo() {
    echo '<span class="brand-slash" aria-hidden="true"></span>RIFT';
}
function rift_category_terms() {
    $out = array();
    foreach ( array('keyboards','mice','headsets','desk') as $slug ) {
        $term = get_term_by('slug', $slug, 'product_cat');
        if ($term) $out[] = $term;
    }
    return $out;
}
function rift_category_product($term) {
    $items = wc_get_products(array('category' => array($term->slug), 'status' => 'publish', 'limit' => 6, 'orderby'=>'menu_order','order'=>'ASC'));
    foreach ($items as $product) if ($product->get_image_id()) return $product;
    return null;
}
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
    $fragments['span.cart-count'] = '<span class="cart-count">' . absint( WC()->cart->get_cart_contents_count() ) . '</span>';
    return $fragments;
} );
add_filter( 'single_product_archive_thumbnail_size', function () { return 'medium_large'; } );

add_filter('wc_get_price_thousand_separator', function () { return '.'; });
add_filter('wc_get_price_decimal_separator', function () { return ','; });
add_filter('woocommerce_currency_symbol', function($symbol, $currency) { return $currency === 'VND' ? '₫' : $symbol; }, 10, 2);

add_action('template_redirect', function () {
    if (!is_product() || headers_sent()) return;
    $ids = isset($_COOKIE['rift_recently_viewed']) ? array_filter(array_map('absint', explode('|', wp_unslash($_COOKIE['rift_recently_viewed'])))) : array();
    $id = get_queried_object_id();
    $ids = array_values(array_diff($ids, array($id)));
    array_unshift($ids, $id);
    wc_setcookie('rift_recently_viewed', implode('|', array_slice($ids,0,6)), time()+DAY_IN_SECONDS, is_ssl(), true);
});
add_action('woocommerce_after_single_product_summary', function () {
    $ids = isset($_COOKIE['rift_recently_viewed']) ? array_filter(array_map('absint', explode('|', wp_unslash($_COOKIE['rift_recently_viewed'])))) : array();
    $ids = array_values(array_diff($ids, array(get_the_ID())));
    if (!$ids) return;
    echo '<section class="rift-recently-viewed"><h2>Sản phẩm vừa xem</h2>';
    echo do_shortcode('[products ids="'.implode(',',array_slice($ids,0,4)).'" columns="4" orderby="post__in"]');
    echo '</section>';
}, 22);

add_action('init', function () {
    foreach(array('min_price','max_price','filter_thuong-hieu','filter_ket-noi') as $key) {
        if(isset($_GET[$key]) && is_string($_GET[$key]) && trim($_GET[$key]) === '') unset($_GET[$key]);
    }
}, 1);
add_filter('loop_shop_columns', function () { return 3; });
add_action('woocommerce_before_shop_loop', function () {
    echo '<div class="rift-shop-layout"><div class="rift-shop-results">';
}, 1);
add_action('woocommerce_after_shop_loop', function () {
    echo '</div><aside class="rift-shop-sidebar" aria-label="Hỗ trợ chọn thiết bị">';
    echo '<section class="rift-sidebar-categories"><h2>Nhóm thiết bị</h2><ul>';
    wp_list_categories(array('taxonomy'=>'product_cat','title_li'=>'','show_count'=>false,'hide_empty'=>true,'hierarchical'=>true,'exclude'=>array(get_option('default_product_cat'))));
    echo '</ul></section>';
    echo do_shortcode('[rift_best_selling]');
    echo '<div class="rift-sidebar-help"><h2>Cần thêm thông tin?</h2><a href="'.esc_url(home_url('/huong-dan-mua-hang/')).'">Hướng dẫn mua hàng ↗</a><a href="'.esc_url(home_url('/dich-vu/')).'">Dịch vụ thiết bị ↗</a><a href="'.esc_url(home_url('/lien-he/')).'">Liên hệ RIFT ↗</a></div>';
    echo '</aside></div>';
}, 50);

require_once get_stylesheet_directory() . '/inc/rift-mint.php';
