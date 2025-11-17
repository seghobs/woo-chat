<?php
/**
 * Plugin Name: Woo Chat - Live Chat for WordPress
 * Plugin URI: https://example.com/woo-chat
 * Description: Profesyonel canlı sohbet sistemi - Misafir sohbet, IP takibi, sayfa izleme ve anlık mesajlaşma. WooCommerce ile opsiyonel entegrasyon.
 * Version: 1.0.0
 * Author: seghobs
 * Author URI: https://github.com/seghobs
 * License: GPL v2 or later
 * Text Domain: woo-chat
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.0
 */

// Doğrudan erişimi engelle
if (!defined('ABSPATH')) {
    exit;
}

// Plugin sabitleri
define('WOO_CHAT_VERSION', '1.0.0');
define('WOO_CHAT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WOO_CHAT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WOO_CHAT_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Ana sınıfları yükle
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-database.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-session.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-message.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-admin.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-frontend.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-ajax.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-woocommerce.php';
require_once WOO_CHAT_PLUGIN_DIR . 'includes/class-woochat-settings.php';

/**
 * Ana eklenti sınıfı
 */
class Woo_Chat {
    
    private static $instance = null;
    
    public $database;
    public $session;
    public $message;
    public $admin;
    public $frontend;
    public $ajax;
    public $woocommerce;
    public $settings;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        // Sınıfları başlat
        $this->database = new WooChat_Database();
        $this->session = new WooChat_Session();
        $this->message = new WooChat_Message();
        $this->settings = new WooChat_Settings();
        $this->admin = new WooChat_Admin();
        $this->frontend = new WooChat_Frontend();
        $this->ajax = new WooChat_Ajax();
        $this->woocommerce = new WooChat_WooCommerce();
        
        // Hook'ları kaydet
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('admin_notices', array($this, 'admin_notices'));
        
        // Aktivasyon/Deaktivasyon hook'ları
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Eklenti aktivasyonu
     */
    public function activate() {
        // Veritabanı tablolarını oluştur
        $this->database->create_tables();
        
        // Varsayılan ayarları kaydet
        $default_settings = array(
            'enabled' => true,
            'offline_message' => 'Şu anda çevrimdışıyız. Lütfen mesaj bırakın, en kısa sürede dönüş yapacağız.',
            'welcome_message' => 'Merhaba! Size nasıl yardımcı olabilirim?',
            'widget_position' => 'bottom-right',
            'widget_color' => '#007cba',
            'require_email' => true,
            'require_name' => true,
            'save_ip' => true,
            'save_page_url' => true,
            'guest_chat_enabled' => true,
            'sound_notification' => true,
            'operator_limit' => 5
        );
        
        if (!get_option('woo_chat_settings')) {
            add_option('woo_chat_settings', $default_settings);
        }
        
        // İlk admin kullanıcısını operatör olarak ekle
        $admin_users = get_users(array('role' => 'administrator', 'number' => 1));
        if (!empty($admin_users)) {
            update_user_meta($admin_users[0]->ID, 'woo_chat_operator', true);
            update_user_meta($admin_users[0]->ID, 'woo_chat_operator_status', 'online');
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Eklenti deaktivasyonu
     */
    public function deactivate() {
        // Tüm operatörleri çevrimdışı yap
        $operators = get_users(array(
            'meta_key' => 'woo_chat_operator',
            'meta_value' => true
        ));
        
        foreach ($operators as $operator) {
            update_user_meta($operator->ID, 'woo_chat_operator_status', 'offline');
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Dil dosyalarını yükle
     */
    public function load_textdomain() {
        load_plugin_textdomain('woo-chat', false, dirname(WOO_CHAT_PLUGIN_BASENAME) . '/languages');
    }
    
    /**
     * Admin bildirimleri
     */
    public function admin_notices() {
        // WooCommerce yüklü mü kontrol et (opsiyonel)
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>Woo Chat:</strong> WooCommerce yüklü değil. Eklenti bağımsız olarak çalışacak ancak WooCommerce özellikleri devre dışı olacak.</p>';
            echo '</div>';
        }
    }
}

/**
 * Eklentiyi başlat
 */
function woo_chat() {
    return Woo_Chat::instance();
}

// Eklentiyi çalıştır
woo_chat();
