</div>
<footer class="rift-footer">
    <div class="rift-shell footer-inner">
        <div class="footer-brand">
            <a class="rift-logo" href="<?php echo esc_url(home_url('/')); ?>"><?php rift_logo(); ?></a>
            <p>Thiết bị cho nhịp chơi riêng.</p>
            <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Tài khoản của bạn ↗</a>
        </div>
        <?php
        $groups=array(
            'Khám phá'=>array('cua-hang'=>'Tất cả thiết bị','dich-vu'=>'Dịch vụ thiết bị','gioi-thieu'=>'Về RIFT','tap-chi'=>'Tạp chí góc bàn'),
            'Mua hàng'=>array('huong-dan-mua-hang'=>'Hướng dẫn mua hàng','phuong-thuc-thanh-toan'=>'Thanh toán','giao-hang'=>'Giao hàng','theo-doi-don-hang'=>'Theo dõi đơn'),
            'Hỗ trợ'=>array('chinh-sach'=>'Trung tâm chính sách','lien-he'=>'Liên hệ','bao-hanh'=>'Bảo hành','chinh-sach-doi-tra'=>'Chính sách đổi trả','doi-tra'=>'Gửi yêu cầu đổi trả','cau-hoi-thuong-gap'=>'Câu hỏi thường gặp'),
            'Cùng RIFT'=>array('thanh-vien'=>'Hạng & điểm thành viên','chinh-sach-thanh-vien'=>'Chính sách thành viên','bao-mat-thong-tin'=>'Bảo mật thông tin','dieu-kien-giao-dich'=>'Điều kiện giao dịch','nguon-hinh-anh'=>'Nguồn hình ảnh')
        );
        foreach($groups as $title=>$links): ?>
        <div><h2><?php echo esc_html($title); ?></h2>
            <?php foreach($links as $slug=>$label): ?>
            <a href="<?php echo esc_url(home_url('/'.$slug.'/')); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="rift-shell footer-note"><span>© <?php echo esc_html(wp_date('Y')); ?> RIFT</span><span>Website thực hành thương mại điện tử · Đơn hàng mô phỏng</span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>