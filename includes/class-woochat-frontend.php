<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Frontend {
    
    public function __construct() {
        add_action('wp_footer', array($this, 'render_chat_widget'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    /**
     * Frontend script ve stil dosyalarını yükle
     */
    public function enqueue_scripts() {
        $settings = woo_chat()->settings;
        
        if (!$settings->is_enabled()) {
            return;
        }
        
        wp_enqueue_style('woo-chat-frontend', WOO_CHAT_PLUGIN_URL . 'assets/css/frontend.css', array(), WOO_CHAT_VERSION);
        wp_enqueue_script('woo-chat-frontend', WOO_CHAT_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), WOO_CHAT_VERSION, true);
        
        // Session bilgisi
        $session = woo_chat()->session;
        $session_id = $session->has_session() ? $session->get_session_id() : '';
        
        wp_localize_script('woo-chat-frontend', 'wooChat', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('woo_chat_nonce'),
            'session_id' => $session_id,
            'is_user_logged_in' => is_user_logged_in(),
            'current_page' => get_permalink(),
            'settings' => array(
                'widget_position' => $settings->get('widget_position', 'bottom-right'),
                'widget_color' => $settings->get('widget_color', '#007cba'),
                'require_email' => $settings->is_email_required(),
                'require_name' => $settings->is_name_required(),
                'sound_notification' => $settings->get('sound_notification', true)
            ),
            'strings' => array(
                'welcome' => __('Merhaba! Size nasıl yardımcı olabiliriz?', 'woo-chat'),
                'name_placeholder' => __('Adınız', 'woo-chat'),
                'email_placeholder' => __('E-posta adresiniz', 'woo-chat'),
                'message_placeholder' => __('Mesajınızı yazın...', 'woo-chat'),
                'send' => __('Gönder', 'woo-chat'),
                'start_chat' => __('Sohbet Başlat', 'woo-chat'),
                'end_chat' => __('Sohbeti Bitir', 'woo-chat'),
                'operator_typing' => __('Temsilci yazıyor...', 'woo-chat'),
                'offline' => __('Şu anda çevrimdışıyız', 'woo-chat'),
                'error' => __('Bir hata oluştu. Lütfen tekrar deneyin.', 'woo-chat')
            )
        ));
    }
    
    /**
     * Chat widget'ını render et
     */
    public function render_chat_widget() {
        $settings = woo_chat()->settings;
        
        if (!$settings->is_enabled()) {
            return;
        }
        
        include WOO_CHAT_PLUGIN_DIR . 'templates/frontend/chat-widget.php';
    }
}
