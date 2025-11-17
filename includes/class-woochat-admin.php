<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_bar_menu', array($this, 'add_admin_bar_menu'), 100);
    }
    
    /**
     * Admin menüsü ekle
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Woo Chat', 'woo-chat'),
            __('Woo Chat', 'woo-chat'),
            'manage_options',
            'woo-chat',
            array($this, 'render_chat_page'),
            'dashicons-format-chat',
            58
        );
        
        add_submenu_page(
            'woo-chat',
            __('Sohbetler', 'woo-chat'),
            __('Sohbetler', 'woo-chat'),
            'manage_options',
            'woo-chat',
            array($this, 'render_chat_page')
        );
        
        add_submenu_page(
            'woo-chat',
            __('Ayarlar', 'woo-chat'),
            __('Ayarlar', 'woo-chat'),
            'manage_options',
            'woo-chat-settings',
            array($this, 'render_settings_page')
        );
        
        add_submenu_page(
            'woo-chat',
            __('İstatistikler', 'woo-chat'),
            __('İstatistikler', 'woo-chat'),
            'manage_options',
            'woo-chat-stats',
            array($this, 'render_stats_page')
        );
        
        add_submenu_page(
            'woo-chat',
            __('Operatörler', 'woo-chat'),
            __('Operatörler', 'woo-chat'),
            'manage_options',
            'woo-chat-operators',
            array($this, 'render_operators_page')
        );
    }
    
    /**
     * Admin bar menüsü ekle
     */
    public function add_admin_bar_menu($wp_admin_bar) {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $db = woo_chat()->database;
        $unread_count = 0;
        
        // Aktif oturumları al
        $sessions = $db->get_active_sessions();
        foreach ($sessions as $session) {
            $unread_count += $db->get_unread_count($session->session_id, 'operator');
        }
        
        $wp_admin_bar->add_node(array(
            'id' => 'woo-chat',
            'title' => '<span class="ab-icon dashicons-format-chat"></span> Woo Chat <span class="woo-chat-count">' . $unread_count . '</span>',
            'href' => admin_url('admin.php?page=woo-chat')
        ));
    }
    
    /**
     * Admin script ve stil dosyalarını yükle
     */
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'woo-chat') === false) {
            return;
        }
        
        wp_enqueue_style('woo-chat-admin', WOO_CHAT_PLUGIN_URL . 'assets/css/admin.css', array(), WOO_CHAT_VERSION);
        wp_enqueue_script('woo-chat-admin', WOO_CHAT_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), WOO_CHAT_VERSION, true);
        
        wp_localize_script('woo-chat-admin', 'wooChatAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('woo_chat_nonce'),
            'current_user_id' => get_current_user_id(),
            'strings' => array(
                'confirm_end' => __('Bu sohbeti sonlandırmak istediğinize emin misiniz?', 'woo-chat'),
                'typing' => __('yazıyor...', 'woo-chat'),
                'online' => __('Çevrimiçi', 'woo-chat'),
                'offline' => __('Çevrimdışı', 'woo-chat')
            )
        ));
    }
    
    /**
     * Sohbet sayfası
     */
    public function render_chat_page() {
        include WOO_CHAT_PLUGIN_DIR . 'templates/admin/chat.php';
    }
    
    /**
     * Ayarlar sayfası
     */
    public function render_settings_page() {
        if (isset($_POST['woo_chat_save_settings'])) {
            check_admin_referer('woo_chat_settings');
            
            $settings = array(
                'enabled' => isset($_POST['enabled']),
                'offline_message' => sanitize_textarea_field($_POST['offline_message']),
                'welcome_message' => sanitize_textarea_field($_POST['welcome_message']),
                'widget_position' => sanitize_text_field($_POST['widget_position']),
                'widget_color' => sanitize_hex_color($_POST['widget_color']),
                'require_email' => isset($_POST['require_email']),
                'require_name' => isset($_POST['require_name']),
                'save_ip' => isset($_POST['save_ip']),
                'save_page_url' => isset($_POST['save_page_url']),
                'guest_chat_enabled' => isset($_POST['guest_chat_enabled']),
                'sound_notification' => isset($_POST['sound_notification']),
                'operator_limit' => intval($_POST['operator_limit'])
            );
            
            update_option('woo_chat_settings', $settings);
            
            echo '<div class="notice notice-success"><p>' . __('Ayarlar kaydedildi!', 'woo-chat') . '</p></div>';
        }
        
        include WOO_CHAT_PLUGIN_DIR . 'templates/admin/settings.php';
    }
    
    /**
     * İstatistikler sayfası
     */
    public function render_stats_page() {
        include WOO_CHAT_PLUGIN_DIR . 'templates/admin/stats.php';
    }
    
    /**
     * Operatörler sayfası
     */
    public function render_operators_page() {
        include WOO_CHAT_PLUGIN_DIR . 'templates/admin/operators.php';
    }
}
