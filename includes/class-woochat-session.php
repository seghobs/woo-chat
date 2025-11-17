<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Session {
    
    private $session_id;
    private $cookie_name = 'woo_chat_session';
    private $cookie_expire = 86400; // 24 saat
    
    public function __construct() {
        $this->init_session();
    }
    
    /**
     * Oturumu başlat
     */
    private function init_session() {
        if (isset($_COOKIE[$this->cookie_name])) {
            $this->session_id = sanitize_text_field($_COOKIE[$this->cookie_name]);
        }
    }
    
    /**
     * Yeni oturum oluştur
     */
    public function create_session($user_data = array()) {
        $this->session_id = wp_generate_uuid4();
        
        // Cookie'yi set et
        setcookie(
            $this->cookie_name,
            $this->session_id,
            time() + $this->cookie_expire,
            COOKIEPATH,
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );
        
        // Veritabanına kaydet
        $db = woo_chat()->database;
        
        $session_data = array(
            'session_id' => $this->session_id,
            'user_ip' => $this->get_user_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'current_page' => $this->get_current_page_url(),
            'referrer_page' => isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : ''
        );
        
        $session_data = array_merge($session_data, $user_data);
        
        // Kullanıcı giriş yapmışsa
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $session_data['user_id'] = $user->ID;
            $session_data['user_name'] = $user->display_name;
            $session_data['user_email'] = $user->user_email;
        }
        
        $db->create_session($session_data);
        
        // Ziyaretçi bilgilerini kaydet
        $this->save_visitor_info();
        
        return $this->session_id;
    }
    
    /**
     * Oturum ID'sini getir
     */
    public function get_session_id() {
        return $this->session_id;
    }
    
    /**
     * Oturum var mı kontrol et
     */
    public function has_session() {
        return !empty($this->session_id);
    }
    
    /**
     * Kullanıcı IP'sini al
     */
    private function get_user_ip() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
    
    /**
     * Mevcut sayfa URL'ini al
     */
    private function get_current_page_url() {
        $protocol = is_ssl() ? 'https://' : 'http://';
        return $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    }
    
    /**
     * Ziyaretçi bilgilerini kaydet
     */
    private function save_visitor_info() {
        if (!$this->session_id) {
            return;
        }
        
        $db = woo_chat()->database;
        
        $visitor_data = array(
            'ip_address' => $this->get_user_ip(),
            'browser' => $this->get_browser(),
            'os' => $this->get_os(),
            'device' => $this->get_device_type(),
            'language' => isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : ''
        );
        
        // Kullanıcı ID'sini ekle
        if (is_user_logged_in()) {
            $visitor_data['user_id'] = get_current_user_id();
        }
        
        $db->save_visitor_info($this->session_id, $visitor_data);
    }
    
    /**
     * Tarayıcı bilgisini al
     */
    private function get_browser() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        if (strpos($user_agent, 'Firefox') !== false) return 'Firefox';
        if (strpos($user_agent, 'Chrome') !== false) return 'Chrome';
        if (strpos($user_agent, 'Safari') !== false) return 'Safari';
        if (strpos($user_agent, 'Edge') !== false) return 'Edge';
        if (strpos($user_agent, 'Opera') !== false) return 'Opera';
        
        return 'Unknown';
    }
    
    /**
     * İşletim sistemi bilgisini al
     */
    private function get_os() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        if (strpos($user_agent, 'Windows') !== false) return 'Windows';
        if (strpos($user_agent, 'Mac') !== false) return 'MacOS';
        if (strpos($user_agent, 'Linux') !== false) return 'Linux';
        if (strpos($user_agent, 'Android') !== false) return 'Android';
        if (strpos($user_agent, 'iOS') !== false) return 'iOS';
        
        return 'Unknown';
    }
    
    /**
     * Cihaz tipini al
     */
    private function get_device_type() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', $user_agent)) {
            return 'tablet';
        }
        if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $user_agent)) {
            return 'mobile';
        }
        
        return 'desktop';
    }
    
    /**
     * Oturumu güncelle
     */
    public function update_session($data) {
        if (!$this->session_id) {
            return false;
        }
        
        $db = woo_chat()->database;
        return $db->update_session($this->session_id, $data);
    }
    
    /**
     * Oturumu sonlandır
     */
    public function end_session() {
        if (!$this->session_id) {
            return false;
        }
        
        $db = woo_chat()->database;
        $db->update_session($this->session_id, array(
            'status' => 'ended',
            'ended_at' => current_time('mysql')
        ));
        
        // Cookie'yi sil
        setcookie(
            $this->cookie_name,
            '',
            time() - 3600,
            COOKIEPATH,
            COOKIE_DOMAIN
        );
        
        $this->session_id = null;
        
        return true;
    }
}
