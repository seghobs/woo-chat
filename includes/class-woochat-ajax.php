<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Ajax {
    
    public function __construct() {
        // Frontend AJAX aksiyonları (hem kullanıcı hem misafir)
        add_action('wp_ajax_woo_chat_start_session', array($this, 'start_session'));
        add_action('wp_ajax_nopriv_woo_chat_start_session', array($this, 'start_session'));
        
        add_action('wp_ajax_woo_chat_send_message', array($this, 'send_message'));
        add_action('wp_ajax_nopriv_woo_chat_send_message', array($this, 'send_message'));
        
        add_action('wp_ajax_woo_chat_get_messages', array($this, 'get_messages'));
        add_action('wp_ajax_nopriv_woo_chat_get_messages', array($this, 'get_messages'));
        
        add_action('wp_ajax_woo_chat_end_session', array($this, 'end_session'));
        add_action('wp_ajax_nopriv_woo_chat_end_session', array($this, 'end_session'));
        
        // Admin AJAX aksiyonları
        add_action('wp_ajax_woo_chat_admin_send_message', array($this, 'admin_send_message'));
        add_action('wp_ajax_woo_chat_get_active_sessions', array($this, 'get_active_sessions'));
        add_action('wp_ajax_woo_chat_get_session_info', array($this, 'get_session_info'));
        add_action('wp_ajax_woo_chat_update_operator_status', array($this, 'update_operator_status'));
    }
    
    /**
     * Oturum başlat
     */
    public function start_session() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        $session = woo_chat()->session;
        
        // Zaten oturum var mı?
        if ($session->has_session()) {
            $session_id = $session->get_session_id();
        } else {
            // Yeni oturum oluştur
            $user_data = array();
            
            // Misafir için isim ve email
            if (!is_user_logged_in()) {
                $user_data['user_name'] = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
                $user_data['user_email'] = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
            }
            
            $session_id = $session->create_session($user_data);
            
            // WooCommerce verisini kaydet
            if (is_user_logged_in()) {
                woo_chat()->woocommerce->save_user_woo_data($session_id, get_current_user_id());
            }
            
            // Hoş geldin mesajı gönder
            woo_chat()->message->send_welcome_message($session_id);
        }
        
        wp_send_json_success(array(
            'session_id' => $session_id,
            'message' => __('Sohbet başlatıldı', 'woo-chat')
        ));
    }
    
    /**
     * Mesaj gönder (kullanıcıdan)
     */
    public function send_message() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
        
        if (empty($session_id) || empty($message)) {
            wp_send_json_error(array('message' => __('Eksik bilgi', 'woo-chat')));
        }
        
        $sender_id = is_user_logged_in() ? get_current_user_id() : null;
        $sender_name = is_user_logged_in() ? wp_get_current_user()->display_name : null;
        
        // Misafir için session'dan ismi al
        if (!$sender_name) {
            $db = woo_chat()->database;
            $session_info = $db->get_session($session_id);
            $sender_name = $session_info ? $session_info->user_name : 'Misafir';
        }
        
        $message_id = woo_chat()->message->send_message(
            $session_id,
            $message,
            'user',
            $sender_id,
            $sender_name
        );
        
        wp_send_json_success(array(
            'message_id' => $message_id,
            'message' => __('Mesaj gönderildi', 'woo-chat')
        ));
    }
    
    /**
     * Mesajları getir
     */
    public function get_messages() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : '';
        $since = isset($_POST['since']) ? sanitize_text_field($_POST['since']) : null;
        
        if (empty($session_id)) {
            wp_send_json_error(array('message' => __('Geçersiz oturum', 'woo-chat')));
        }
        
        $messages = woo_chat()->message->get_new_messages($session_id, $since);
        
        // Mesajları okundu olarak işaretle
        woo_chat()->message->mark_read($session_id, 'user');
        
        // Mesajları formatla
        $formatted_messages = array();
        foreach ($messages as $msg) {
            $formatted_messages[] = array(
                'id' => $msg->id,
                'sender_type' => $msg->sender_type,
                'sender_name' => $msg->sender_name,
                'message' => $msg->message,
                'created_at' => $msg->created_at,
                'is_read' => $msg->is_read
            );
        }
        
        wp_send_json_success(array(
            'messages' => $formatted_messages
        ));
    }
    
    /**
     * Oturumu sonlandır
     */
    public function end_session() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        $session = woo_chat()->session;
        $session->end_session();
        
        wp_send_json_success(array(
            'message' => __('Sohbet sonlandırıldı', 'woo-chat')
        ));
    }
    
    /**
     * Admin mesaj gönder
     */
    public function admin_send_message() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Yetkiniz yok', 'woo-chat')));
        }
        
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
        
        if (empty($session_id) || empty($message)) {
            wp_send_json_error(array('message' => __('Eksik bilgi', 'woo-chat')));
        }
        
        $user = wp_get_current_user();
        
        $message_id = woo_chat()->message->send_message(
            $session_id,
            $message,
            'operator',
            $user->ID,
            $user->display_name
        );
        
        // Oturuma operatör ata
        $db = woo_chat()->database;
        $db->update_session($session_id, array('operator_id' => $user->ID));
        
        wp_send_json_success(array(
            'message_id' => $message_id,
            'message' => __('Mesaj gönderildi', 'woo-chat')
        ));
    }
    
    /**
     * Aktif oturumları getir
     */
    public function get_active_sessions() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Yetkiniz yok', 'woo-chat')));
        }
        
        $db = woo_chat()->database;
        $sessions = $db->get_active_sessions();
        
        $formatted_sessions = array();
        foreach ($sessions as $session) {
            $unread_count = $db->get_unread_count($session->session_id, 'operator');
            
            $formatted_sessions[] = array(
                'session_id' => $session->session_id,
                'user_name' => $session->user_name,
                'user_email' => $session->user_email,
                'current_page' => $session->current_page,
                'started_at' => $session->started_at,
                'last_activity' => $session->last_activity,
                'unread_count' => $unread_count
            );
        }
        
        wp_send_json_success(array(
            'sessions' => $formatted_sessions
        ));
    }
    
    /**
     * Oturum bilgisini getir (admin için)
     */
    public function get_session_info() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Yetkiniz yok', 'woo-chat')));
        }
        
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : '';
        
        if (empty($session_id)) {
            wp_send_json_error(array('message' => __('Geçersiz oturum', 'woo-chat')));
        }
        
        $db = woo_chat()->database;
        
        // Oturum bilgisi
        $session = $db->get_session($session_id);
        
        // Ziyaretçi bilgisi
        $visitor = $db->get_visitor_info($session_id);
        
        // WooCommerce bilgisi
        $woo_data = $db->get_woo_data($session_id);
        
        wp_send_json_success(array(
            'session' => $session,
            'visitor' => $visitor,
            'woo_data' => $woo_data
        ));
    }
    
    /**
     * Operatör durumunu güncelle
     */
    public function update_operator_status() {
        check_ajax_referer('woo_chat_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Yetkiniz yok', 'woo-chat')));
        }
        
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : 'online';
        
        update_user_meta(get_current_user_id(), 'woo_chat_operator_status', $status);
        
        wp_send_json_success(array(
            'message' => __('Durum güncellendi', 'woo-chat'),
            'status' => $status
        ));
    }
}
