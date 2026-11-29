<?php
get_header();
if ( ! function_exists('WC') ) { get_footer(); return; }
$shop = wc_get_page_permalink('shop');
$terms = rift_category_terms();
$hero = wc_get_product(wc_get_product_id_by_sku('DS-DUALSENSE'));
$hero_variant = wc_get_product(wc_get_product_id_by_sku('DS-DUALSENSE-2'));
$hero_image = $hero_variant ? $hero_variant->get_image_id() : ($hero ? $hero->get_image_id() : 0);
$hero_link = $hero ? $hero->get_permalink() : $shop;
$best_sellers = array_slice(rift_mint_sales(), 0, 4, true);
?>
<main class="rift-home">
<section class="rift-shell campaign">
    <div class="campaign-copy">
        <p class="campaign-label">RIFT · Thiết bị gaming & góc bàn</p>
        <h1>Vào game.<br>Vào <em>chất riêng.</em></h1>
        <p class="campaign-intro">Từ nhịp gõ đến từng chuyển động.<br>Chọn thiết bị hợp với cách bạn chơi.</p>
        <a class="rift-cta" href="<?php echo esc_url($shop); ?>">Khám phá cửa hàng <span aria-hidden="true">↗</span></a>
        <div class="campaign-foot"><span class="brand-slash" aria-hidden="true"></span><span>Bàn phím / Chuột / Âm thanh / Phụ kiện</span></div>
    </div>
    <a class="campaign-product" href="<?php echo esc_url($hero_link); ?>">
        <div class="product-art">
        <?php echo wp_get_attachment_image($hero_image,'full',false,array('fetchpriority'=>'high','loading'=>'eager','alt'=>'Tay cầm Sony DualSense Midnight Black màu đen')); ?>
        </div><span class="hero-caption">Sony DualSense <small>Midnight Black</small></span>
    </a>
</section>
<section class="rift-shell rift-section">
    <div class="section-heading"><h2>Chọn mảnh ghép của bạn</h2><a class="text-link" href="<?php echo esc_url($shop); ?>">Tất cả thiết bị <span aria-hidden="true">↗</span></a></div>
    <div class="category-grid">
    <?php $photos=array('keyboards'=>'kb-k835.webp','mice'=>'ms-g903.webp','headsets'=>'au-g35.webp','desk'=>'ds-edge.webp');
    foreach($terms as $term): ?>
        <a class="category-card category-<?php echo esc_attr($term->slug); ?>" href="<?php echo esc_url(get_term_link($term)); ?>">
            <div class="category-label"><h3><?php echo esc_html($term->name); ?></h3><span aria-hidden="true">↗</span></div>
            <div class="category-img"><img loading="lazy" src="<?php echo esc_url(get_stylesheet_directory_uri().'/assets/'.$photos[$term->slug]); ?>" alt="<?php echo esc_attr($term->name); ?>" width="640" height="480"></div>
        </a>
    <?php endforeach; ?>
    </div>
</section>
<section class="rift-featured">
    <div class="rift-shell rift-section">
        <div class="section-heading"><h2>Gợi ý theo nhóm thiết bị</h2><a class="text-link" href="<?php echo esc_url($shop); ?>">Xem cửa hàng <span aria-hidden="true">↗</span></a></div>
        <div class="rift-product-grid">
        <?php foreach ($terms as $term):
            $items = wc_get_products(array(
                'category' => array($term->slug), 'status' => 'publish', 'limit' => 12,
                'exclude' => array_keys($best_sellers), 'orderby' => 'menu_order', 'order' => 'ASC',
            ));
            foreach ($items as $item) {
                if ($item->is_visible() && $item->get_image_id()) {
                    rift_mint_card($item);
                    break;
                }
            }
        endforeach; ?>
        </div>
    </div>
</section>
<?php rift_mint_best_section($best_sellers); ?>
<section class="rift-shell rift-story">
    <?php rift_mint_story_art(); ?>
    <div class="story-copy"><h2>Thiết bị hợp tay.<br>Góc chơi hợp chất.</h2><p>Một góc bàn bắt đầu từ những lựa chọn vừa với bạn. RIFT tập hợp thiết bị và hướng dẫn để bạn chọn rõ, dùng lâu.</p><a class="text-link" href="<?php echo esc_url(home_url('/gioi-thieu/')); ?>">Câu chuyện RIFT <span aria-hidden="true">↗</span></a></div>
</section>
<section class="rift-shell rift-section journal-section">
    <div class="section-heading"><h2>Chuyện của góc bàn</h2><a class="text-link" href="<?php echo esc_url(home_url('/tap-chi/')); ?>">Đọc tạp chí <span aria-hidden="true">↗</span></a></div>
    <div class="journal-grid"><?php
    $articles=new WP_Query(array('posts_per_page'=>3,'post_status'=>'publish','ignore_sticky_posts'=>true));
    while($articles->have_posts()):$articles->the_post(); ?>
        <?php rift_mint_journal_card(); ?>
    <?php endwhile;wp_reset_postdata(); ?></div>
</section>
</main>
<?php get_footer(); ?>