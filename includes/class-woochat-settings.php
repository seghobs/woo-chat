<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Settings {
    
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * Ayarları kaydet
     */
    public function register_settings() {
        register_setting('woo_chat_settings', 'woo_chat_settings');
    }
    
    /**
     * Ayarları getir
     */
    public function get_settings() {
        return get_option('woo_chat_settings', array());
    }
    
    /**
     * Tek bir ayarı getir
     */
    public function get($key, $default = null) {
        $settings = $this->get_settings();
        return isset($settings[$key]) ? $settings[$key] : $default;
    }
    
    /**
     * Ayar güncelle
     */
    public function update($key, $value) {
        $settings = $this->get_settings();
        $settings[$key] = $value;
        return update_option('woo_chat_settings', $settings);
    }
    
    /**
     * Chat aktif mi?
     */
    public function is_enabled() {
        return (bool) $this->get('enabled', true);
    }
    
    /**
     * Misafir sohbet aktif mi?
     */
    public function is_guest_chat_enabled() {
        return (bool) $this->get('guest_chat_enabled', true);
    }
    
    /**
     * Email zorunlu mu?
     */
    public function is_email_required() {
        return (bool) $this->get('require_email', true);
    }
    
    /**
     * İsim zorunlu mu?
     */
    public function is_name_required() {
        return (bool) $this->get('require_name', true);
    }
}
