<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_WooCommerce {
    
    private $woo_active = false;
    
    public function __construct() {
        $this->woo_active = class_exists('WooCommerce');
    }
    
    /**
     * WooCommerce aktif mi?
     */
    public function is_active() {
        return $this->woo_active;
    }
    
    /**
     * Kullanıcının sipariş bilgilerini getir
     */
    public function get_customer_orders($user_id) {
        if (!$this->woo_active || !$user_id) {
            return array();
        }
        
        $customer = new WC_Customer($user_id);
        
        return array(
            'order_count' => $customer->get_order_count(),
            'total_spent' => $customer->get_total_spent(),
            'last_order' => $this->get_last_order($user_id)
        );
    }
    
    /**
     * Son siparişi getir
     */
    private function get_last_order($user_id) {
        if (!$this->woo_active) {
            return null;
        }
        
        $orders = wc_get_orders(array(
            'customer_id' => $user_id,
            'limit' => 1,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        if (!empty($orders)) {
            $order = $orders[0];
            return array(
                'id' => $order->get_id(),
                'date' => $order->get_date_created()->date('Y-m-d H:i:s'),
                'total' => $order->get_total(),
                'status' => $order->get_status()
            );
        }
        
        return null;
    }
    
    /**
     * Sepet bilgilerini getir
     */
    public function get_cart_info() {
        if (!$this->woo_active) {
            return null;
        }
        
        $cart = WC()->cart;
        
        if ($cart->is_empty()) {
            return null;
        }
        
        return array(
            'item_count' => $cart->get_cart_contents_count(),
            'total' => $cart->get_cart_total(),
            'subtotal' => $cart->get_cart_subtotal(),
            'items' => $this->get_cart_items()
        );
    }
    
    /**
     * Sepetteki ürünleri getir
     */
    private function get_cart_items() {
        if (!$this->woo_active) {
            return array();
        }
        
        $items = array();
        $cart = WC()->cart;
        
        foreach ($cart->get_cart() as $cart_item) {
            $product = $cart_item['data'];
            $items[] = array(
                'name' => $product->get_name(),
                'quantity' => $cart_item['quantity'],
                'price' => $product->get_price(),
                'total' => $cart_item['line_total']
            );
        }
        
        return $items;
    }
    
    /**
     * Ürün bilgisini getir
     */
    public function get_product_info($product_id) {
        if (!$this->woo_active || !$product_id) {
            return null;
        }
        
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return null;
        }
        
        return array(
            'id' => $product->get_id(),
            'name' => $product->get_name(),
            'price' => $product->get_price(),
            'stock_status' => $product->get_stock_status(),
            'url' => get_permalink($product->get_id())
        );
    }
    
    /**
     * Kullanıcının WooCommerce verilerini kaydet
     */
    public function save_user_woo_data($session_id, $user_id = null) {
        if (!$this->woo_active) {
            return;
        }
        
        $db = woo_chat()->database;
        $data = array();
        
        // Sepet bilgisi
        $cart_info = $this->get_cart_info();
        if ($cart_info) {
            $data['cart_total'] = $cart_info['total'];
        }
        
        // Kullanıcı sipariş bilgileri
        if ($user_id) {
            $orders = $this->get_customer_orders($user_id);
            $data['order_count'] = $orders['order_count'];
            $data['total_spent'] = $orders['total_spent'];
            
            if ($orders['last_order']) {
                $data['last_order_date'] = $orders['last_order']['date'];
            }
        }
        
        // Mevcut ürün sayfası
        if (is_product()) {
            global $post;
            $product = wc_get_product($post->ID);
            if ($product) {
                $data['product_id'] = $product->get_id();
                $data['product_name'] = $product->get_name();
            }
        }
        
        if (!empty($data)) {
            $db->save_woo_data($session_id, $data);
        }
    }
}
