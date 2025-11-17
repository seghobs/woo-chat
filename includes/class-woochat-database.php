<?php

if (!defined('ABSPATH')) {
    exit;
}

class WooChat_Database {
    
    /**
     * Veritabanı tablolarını oluştur
     */
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Sohbet oturumları tablosu
        $table_sessions = $wpdb->prefix . 'woo_chat_sessions';
        $sql_sessions = "CREATE TABLE IF NOT EXISTS $table_sessions (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id varchar(100) NOT NULL,
            user_id bigint(20) DEFAULT NULL,
            user_name varchar(255) DEFAULT NULL,
            user_email varchar(255) DEFAULT NULL,
            user_ip varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            current_page varchar(500) DEFAULT NULL,
            referrer_page varchar(500) DEFAULT NULL,
            operator_id bigint(20) DEFAULT NULL,
            status varchar(20) DEFAULT 'active',
            started_at datetime NOT NULL,
            last_activity datetime NOT NULL,
            ended_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY session_id (session_id),
            KEY user_id (user_id),
            KEY operator_id (operator_id),
            KEY status (status)
        ) $charset_collate;";
        
        // Mesajlar tablosu
        $table_messages = $wpdb->prefix . 'woo_chat_messages';
        $sql_messages = "CREATE TABLE IF NOT EXISTS $table_messages (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id varchar(100) NOT NULL,
            sender_type varchar(20) NOT NULL,
            sender_id bigint(20) DEFAULT NULL,
            sender_name varchar(255) DEFAULT NULL,
            message text NOT NULL,
            attachment_url varchar(500) DEFAULT NULL,
            is_read tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY sender_id (sender_id),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Ziyaretçi bilgileri tablosu
        $table_visitors = $wpdb->prefix . 'woo_chat_visitors';
        $sql_visitors = "CREATE TABLE IF NOT EXISTS $table_visitors (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id varchar(100) NOT NULL,
            user_id bigint(20) DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            country varchar(100) DEFAULT NULL,
            city varchar(100) DEFAULT NULL,
            browser varchar(100) DEFAULT NULL,
            os varchar(100) DEFAULT NULL,
            device varchar(50) DEFAULT NULL,
            screen_resolution varchar(20) DEFAULT NULL,
            language varchar(10) DEFAULT NULL,
            visited_pages text DEFAULT NULL,
            time_on_site int(11) DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY user_id (user_id),
            KEY ip_address (ip_address)
        ) $charset_collate;";
        
        // WooCommerce entegrasyon verileri tablosu
        $table_woo_data = $wpdb->prefix . 'woo_chat_woo_data';
        $sql_woo_data = "CREATE TABLE IF NOT EXISTS $table_woo_data (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id varchar(100) NOT NULL,
            product_id bigint(20) DEFAULT NULL,
            product_name varchar(255) DEFAULT NULL,
            cart_total decimal(10,2) DEFAULT 0.00,
            order_count int(11) DEFAULT 0,
            last_order_date datetime DEFAULT NULL,
            total_spent decimal(10,2) DEFAULT 0.00,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY product_id (product_id)
        ) $charset_collate;";
        
        // Tabloları oluştur
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_sessions);
        dbDelta($sql_messages);
        dbDelta($sql_visitors);
        dbDelta($sql_woo_data);
        
        // Veritabanı versiyonunu kaydet
        add_option('woo_chat_db_version', WOO_CHAT_VERSION);
    }
    
    /**
     * Yeni oturum oluştur
     */
    public function create_session($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_sessions';
        
        $defaults = array(
            'session_id' => wp_generate_uuid4(),
            'started_at' => current_time('mysql'),
            'last_activity' => current_time('mysql'),
            'status' => 'active'
        );
        
        $data = wp_parse_args($data, $defaults);
        
        $wpdb->insert($table, $data);
        
        return $wpdb->insert_id;
    }
    
    /**
     * Oturumu güncelle
     */
    public function update_session($session_id, $data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_sessions';
        
        $data['last_activity'] = current_time('mysql');
        
        return $wpdb->update(
            $table,
            $data,
            array('session_id' => $session_id)
        );
    }
    
    /**
     * Oturum bilgisini getir
     */
    public function get_session($session_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_sessions';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE session_id = %s",
            $session_id
        ));
    }
    
    /**
     * Mesaj ekle
     */
    public function add_message($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_messages';
        
        $defaults = array(
            'created_at' => current_time('mysql'),
            'is_read' => 0
        );
        
        $data = wp_parse_args($data, $defaults);
        
        $wpdb->insert($table, $data);
        
        return $wpdb->insert_id;
    }
    
    /**
     * Oturumun mesajlarını getir
     */
    public function get_messages($session_id, $limit = 100, $offset = 0) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_messages';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
            WHERE session_id = %s 
            ORDER BY created_at ASC 
            LIMIT %d OFFSET %d",
            $session_id,
            $limit,
            $offset
        ));
    }
    
    /**
     * Yeni mesajları getir (son tarihten sonra)
     */
    public function get_new_messages($session_id, $since = null) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_messages';
        
        if ($since) {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table 
                WHERE session_id = %s 
                AND created_at > %s
                ORDER BY created_at ASC",
                $session_id,
                $since
            ));
        } else {
            return $this->get_messages($session_id);
        }
    }
    
    /**
     * Mesajları okundu olarak işaretle
     */
    public function mark_messages_read($session_id, $sender_type) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_messages';
        
        return $wpdb->query($wpdb->prepare(
            "UPDATE $table 
            SET is_read = 1 
            WHERE session_id = %s 
            AND sender_type != %s
            AND is_read = 0",
            $session_id,
            $sender_type
        ));
    }
    
    /**
     * Aktif oturumları getir
     */
    public function get_active_sessions($operator_id = null) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_sessions';
        
        if ($operator_id) {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table 
                WHERE status = 'active' 
                AND operator_id = %d
                ORDER BY last_activity DESC",
                $operator_id
            ));
        } else {
            return $wpdb->get_results(
                "SELECT * FROM $table 
                WHERE status = 'active' 
                ORDER BY last_activity DESC"
            );
        }
    }
    
    /**
     * Okunmamış mesaj sayısı
     */
    public function get_unread_count($session_id, $for_type = 'operator') {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_messages';
        
        $sender_type = $for_type === 'operator' ? 'user' : 'operator';
        
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table 
            WHERE session_id = %s 
            AND sender_type = %s
            AND is_read = 0",
            $session_id,
            $sender_type
        ));
    }
    
    /**
     * Ziyaretçi bilgisi ekle/güncelle
     */
    public function save_visitor_info($session_id, $data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_visitors';
        
        // Mevcut kayıt var mı kontrol et
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE session_id = %s",
            $session_id
        ));
        
        $data['updated_at'] = current_time('mysql');
        
        if ($exists) {
            return $wpdb->update(
                $table,
                $data,
                array('session_id' => $session_id)
            );
        } else {
            $data['session_id'] = $session_id;
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    /**
     * Ziyaretçi bilgisini getir
     */
    public function get_visitor_info($session_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_visitors';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE session_id = %s",
            $session_id
        ));
    }
    
    /**
     * WooCommerce verisini kaydet
     */
    public function save_woo_data($session_id, $data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_woo_data';
        
        // Mevcut kayıt var mı kontrol et
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE session_id = %s",
            $session_id
        ));
        
        if ($exists) {
            return $wpdb->update(
                $table,
                $data,
                array('session_id' => $session_id)
            );
        } else {
            $data['session_id'] = $session_id;
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    /**
     * WooCommerce verisini getir
     */
    public function get_woo_data($session_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'woo_chat_woo_data';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE session_id = %s",
            $session_id
        ));
    }
    
    /**
     * İstatistikler
     */
    public function get_stats($days = 30) {
        global $wpdb;
        
        $sessions_table = $wpdb->prefix . 'woo_chat_sessions';
        $messages_table = $wpdb->prefix . 'woo_chat_messages';
        
        $since = date('Y-m-d H:i:s', strtotime("-$days days"));
        
        $stats = array();
        
        // Toplam oturum sayısı
        $stats['total_sessions'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $sessions_table WHERE started_at >= %s",
            $since
        ));
        
        // Toplam mesaj sayısı
        $stats['total_messages'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $messages_table WHERE created_at >= %s",
            $since
        ));
        
        // Aktif oturum sayısı
        $stats['active_sessions'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $sessions_table WHERE status = 'active'"
        );
        
        // Ortalama yanıt süresi (saniye)
        $stats['avg_response_time'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(TIMESTAMPDIFF(SECOND, m1.created_at, m2.created_at))
            FROM $messages_table m1
            INNER JOIN $messages_table m2 ON m1.session_id = m2.session_id
            WHERE m1.sender_type = 'user'
            AND m2.sender_type = 'operator'
            AND m2.created_at > m1.created_at
            AND m1.created_at >= %s",
            $since
        ));
        
        return $stats;
    }
}
