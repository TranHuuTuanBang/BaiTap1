<?php
/**
 * Plugin Name: RIFT – đường dẫn trang hệ thống
 * Description: Chuyển các trang mặc định trùng sang trang WooCommerce đang dùng.
 */
defined('ABSPATH') || exit;
add_action('template_redirect', function () {
    global $wp;
    $routes = array(
        'shop' => 'cua-hang',
        'cart' => 'gio-hang',
        'checkout' => 'thanh-toan',
        'my-account' => 'tai-khoan',
        'refund-request-form' => 'doi-tra',
        'view-order-msg' => 'tai-khoan/orders',
        'sample-page' => 'gioi-thieu',
    );
    $path = trim($wp->request, '/');
    if (isset($routes[$path])) {
        wp_safe_redirect(home_url('/'.$routes[$path].'/'), 301);
        exit;
    }
}, 1);
