<?php
/**
 * Plugin Name: RIFT – sự kiện thương mại điện tử
 * Description: Chuẩn bị dữ liệu GA4 từ WooCommerce. Chỉ gửi Google khi quản trị viên cấu hình RIFT_GA4_ID.
 */
defined('ABSPATH') || exit;
function rift_measure_item($product, $qty = 1) {
    return array('item_id' => (string) $product->get_id(), 'item_name' => $product->get_name(), 'price' => (float) wc_get_price_to_display($product), 'quantity' => (int) $qty);
}
add_action('woocommerce_add_to_cart', function ($key, $id, $qty, $variation) {
    if (!WC()->session) return;
    $p = wc_get_product($variation ?: $id);
    if (!$p) return;
    $pending = WC()->session->get('rift_added', array());
    $pending[] = rift_measure_item($p, $qty);
    WC()->session->set('rift_added', array_slice($pending, -20));
}, 10, 4);
add_action('wp_footer', function () {
    if (!function_exists('WC') || !WC()->session || is_admin()) return;
    $currency = get_woocommerce_currency();
    $events = array();
    $record = function ($name, $items, $extra = array()) use (&$events, $currency) {
        $value = array_sum(array_map(function ($i) { return $i['price'] * $i['quantity']; }, $items));
        $events[] = array('event' => $name, 'ecommerce' => array_merge(array('currency'=>$currency,'value'=>$value,'items'=>$items), $extra));
    };
    $pending = WC()->session->get('rift_added', array());
    if ($pending) {
        foreach ($pending as $item) $record('add_to_cart', array($item));
        WC()->session->__unset('rift_added');
    }
    if (is_product()) {
        $product = wc_get_product(get_queried_object_id());
        if ($product) $record('view_item', array(rift_measure_item($product)));
    }
    if (is_order_received_page()) {
        $id = absint(get_query_var('order-received'));
        $order = wc_get_order($id);
        $key = isset($_GET['key']) && is_string($_GET['key']) ? wc_clean(wp_unslash($_GET['key'])) : '';
        if ($order && $key && hash_equals($order->get_order_key(), $key)) {
            $items = array();
            foreach ($order->get_items() as $line) {
                if (!$line->get_product()) continue;
                $item = rift_measure_item($line->get_product(), $line->get_quantity());
                $item['price'] = (float) $order->get_item_total($line, false);
                $items[] = $item;
            }
            $record('purchase', $items, array('transaction_id'=>(string)$id,'shipping'=>(float)$order->get_shipping_total(),'tax'=>(float)$order->get_total_tax()));
        }
    } elseif ((is_cart() || is_checkout()) && WC()->cart) {
        $items = array();
        foreach (WC()->cart->get_cart() as $line) $items[] = rift_measure_item($line['data'], $line['quantity']);
        if ($items) $record(is_cart() ? 'view_cart' : 'begin_checkout', $items);
    }
    $ga = defined('RIFT_GA4_ID') && preg_match('/^G-[A-Z0-9]+$/D', RIFT_GA4_ID) ? RIFT_GA4_ID : '';
    if ($ga) echo '<script async src="https://www.googletagmanager.com/gtag/js?id='.esc_attr($ga).'"></script>';
    ?>
    <script>
    window.dataLayer = window.dataLayer || [];
    (function(events, measurementId){
        function gtag(){window.dataLayer.push(arguments);}
        if(measurementId){gtag('js',new Date());gtag('config', measurementId);}
        events.forEach(function(row){
            if(row.event==='purchase'){
                const key='rift.purchase.'+row.ecommerce.transaction_id;
                try {if(sessionStorage.getItem(key))return;sessionStorage.setItem(key,'1');}catch(error){}
            }
            window.dataLayer.push({ecommerce:null});
            window.dataLayer.push(row);
            if(measurementId)gtag('event',row.event,row.ecommerce);
        });
    })(<?php echo wp_json_encode($events, JSON_HEX_TAG|JSON_HEX_AMP); ?>,<?php echo wp_json_encode($ga); ?>);
    </script>
    <?php
}, 60);