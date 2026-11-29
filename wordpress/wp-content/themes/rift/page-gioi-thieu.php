<?php
get_header();
$shop = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/cua-hang/');
$groups = [
    ['keyboards', 'Bàn phím', 'Chọn bố cục theo diện tích bàn và thói quen nhập số.'],
    ['mice', 'Chuột', 'So sánh kiểu dáng, kết nối và khoảng trống cần để rê chuột.'],
    ['headsets', 'Tai nghe', 'Chọn theo thói quen nghe, họp và chơi game.'],
    ['desk', 'Phụ kiện bàn', 'Tìm webcam, tay cầm và thiết bị hỗ trợ các tác vụ thường dùng.'],
];
?>
<main class="rift-shell page-main about-rift">
    <section class="about-hero"><div class="about-hero-copy">
        <p class="about-label">Về RIFT</p><h1>Thiết bị hợp tay.<br><em>Góc chơi hợp chất.</em></h1>
        <p>RIFT tập hợp thiết bị cho góc làm việc và gaming. Hãy bắt đầu từ diện tích bàn, thói quen sử dụng và các thiết bị bạn đang có.</p>
        <div class="about-actions"><a class="rift-cta" href="<?php echo esc_url($shop); ?>">Khám phá cửa hàng</a><a class="text-link" href="<?php echo esc_url(home_url('/tap-chi/')); ?>">Đọc hướng dẫn chọn thiết bị</a></div>
    </div><?php rift_mint_story_art(); ?></section>
    <section class="about-section"><h2>Chọn theo việc bạn làm mỗi ngày</h2><div class="about-groups">
        <?php foreach ($groups as [$slug, $name, $description]) :
            $term = get_term_by('slug', $slug, 'product_cat');
            $url = $term ? get_term_link($term) : $shop;
            if (is_wp_error($url)) { $url = $shop; }
            ?>
            <a href="<?php echo esc_url($url); ?>"><h3><?php echo esc_html($name); ?></h3><p><?php echo esc_html($description); ?></p><span>Xem danh mục</span></a>
        <?php endforeach; ?>
    </div></section>
    <section class="about-section about-example">
        <div><h2>Đọc một trang sản phẩm RIFT</h2><p>Xem Logitech K380 để thử cách đối chiếu thông số với thói quen của bạn.</p></div>
        <div><ol><li><strong>Bố cục:</strong> Kiểm tra vị trí các phím thường dùng trên bàn phím compact.</li><li><strong>Kết nối:</strong> Xem máy của bạn hỗ trợ ghép Bluetooth hay không.</li><li><strong>Phiên bản:</strong> Chọn bản CJK màu trắng hoặc bản Nhật Bản màu xanh đậm để xem ảnh tương ứng.</li></ol>
        <?php $id = function_exists('wc_get_product_id_by_sku') ? wc_get_product_id_by_sku('KB-K380') : 0; ?>
        <div class="about-actions"><?php if ($id) : ?><a class="text-link" href="<?php echo esc_url(get_permalink($id)); ?>">Xem Logitech K380</a><?php endif; ?><a class="text-link" href="<?php echo esc_url(home_url('/nguon-hinh-anh/')); ?>">Xem nguồn hình ảnh</a></div></div>
    </section>
    <p class="about-project">RIFT là website đồ án thương mại điện tử. Giá, tồn kho và quy trình đặt hàng phục vụ mô phỏng.</p>
</main>
<?php get_footer(); ?>
