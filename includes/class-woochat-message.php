<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Message {
    
    /**
     * Mesaj gönder
     */
    public function send_message($session_id, $message, $sender_type, $sender_id = null, $sender_name = null) {
        $db = woo_chat()->database;
        
        $data = array(
            'session_id' => $session_id,
            'sender_type' => $sender_type, // 'user' veya 'operator'
            'sender_id' => $sender_id,
            'sender_name' => $sender_name,
            'message' => sanitize_textarea_field($message)
        );
        
        $message_id = $db->add_message($data);
        
        // Oturum aktivitesini güncelle
        $db->update_session($session_id, array());
        
        return $message_id;
    }
    
    /**
     * Mesajları getir
     */
    public function get_messages($session_id) {
        $db = woo_chat()->database;
        return $db->get_messages($session_id);
    }
    
    /**
     * Yeni mesajları getir
     */
    public function get_new_messages($session_id, $since = null) {
        $db = woo_chat()->database;
        return $db->get_new_messages($session_id, $since);
    }
    
    /**
     * Mesajları okundu işaretle
     */
    public function mark_read($session_id, $sender_type) {
        $db = woo_chat()->database;
        return $db->mark_messages_read($session_id, $sender_type);
    }
    
    /**
     * Hoş geldin mesajı gönder
     */
    public function send_welcome_message($session_id) {
        $settings = get_option('woo_chat_settings');
        $welcome_message = isset($settings['welcome_message']) ? $settings['welcome_message'] : 'Merhaba! Size nasıl yardımcı olabilirim?';
        
        return $this->send_message($session_id, $welcome_message, 'operator', null, 'Destek Ekibi');
    }
    
    /**
     * Çevrimdışı mesajı gönder
     */
    public function send_offline_message($session_id) {
        $settings = get_option('woo_chat_settings');
        $offline_message = isset($settings['offline_message']) ? $settings['offline_message'] : 'Şu anda çevrimdışıyız. Lütfen mesaj bırakın.';
        
        return $this->send_message($session_id, $offline_message, 'operator', null, 'Sistem');
    }
}
