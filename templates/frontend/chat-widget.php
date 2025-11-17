<?php
if (!defined('ABSPATH')) {
    exit;
}

$settings = woo_chat()->settings;
$position = $settings->get('widget_position', 'bottom-right');
$color = $settings->get('widget_color', '#007cba');
?>

<div id="woo-chat-widget" class="woo-chat-widget woo-chat-<?php echo esc_attr($position); ?>" style="--chat-color: <?php echo esc_attr($color); ?>">
    
    <!-- Chat butonu -->
    <div id="woo-chat-button" class="woo-chat-button">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
            <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>
        </svg>
        <span class="woo-chat-unread-badge" style="display: none;">0</span>
    </div>

    <!-- Chat penceresi -->
    <div id="woo-chat-window" class="woo-chat-window" style="display: none;">
        
        <!-- Header -->
        <div class="woo-chat-header">
            <div class="woo-chat-header-info">
                <div class="woo-chat-status-indicator"></div>
                <div>
                    <h3><?php _e('Canlı Destek', 'woo-chat'); ?></h3>
                    <span class="woo-chat-status-text"><?php _e('Çevrimiçi', 'woo-chat'); ?></span>
                </div>
            </div>
            <div class="woo-chat-header-actions">
                <button id="woo-chat-minimize" class="woo-chat-btn-icon" title="<?php _e('Küçült', 'woo-chat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M19 13H5v-2h14v2z"/>
                    </svg>
                </button>
                <button id="woo-chat-close" class="woo-chat-btn-icon" title="<?php _e('Kapat', 'woo-chat'); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Giriş formu (misafirler için) -->
        <div id="woo-chat-login-form" class="woo-chat-login-form" style="display: none;">
            <div class="woo-chat-login-content">
                <h4><?php _e('Sohbet Başlat', 'woo-chat'); ?></h4>
                <p><?php _e('Size daha iyi hizmet verebilmemiz için lütfen bilgilerinizi girin:', 'woo-chat'); ?></p>
                
                <form id="woo-chat-start-form">
                    <div class="woo-chat-form-group">
                        <input type="text" id="woo-chat-name" name="name" placeholder="<?php _e('Adınız', 'woo-chat'); ?>" required>
                    </div>
                    <div class="woo-chat-form-group">
                        <input type="email" id="woo-chat-email" name="email" placeholder="<?php _e('E-posta adresiniz', 'woo-chat'); ?>" required>
                    </div>
                    <button type="submit" class="woo-chat-btn woo-chat-btn-primary">
                        <?php _e('Sohbeti Başlat', 'woo-chat'); ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- Mesaj alanı -->
        <div id="woo-chat-messages" class="woo-chat-messages">
            <div class="woo-chat-messages-inner">
                <!-- Mesajlar buraya eklenecek -->
            </div>
        </div>

        <!-- Yazıyor göstergesi -->
        <div id="woo-chat-typing" class="woo-chat-typing" style="display: none;">
            <span class="woo-chat-typing-dots">
                <span></span>
                <span></span>
                <span></span>
            </span>
            <span class="woo-chat-typing-text"><?php _e('Yazıyor...', 'woo-chat'); ?></span>
        </div>

        <!-- Mesaj input -->
        <div class="woo-chat-input-area">
            <form id="woo-chat-message-form">
                <textarea id="woo-chat-message-input" placeholder="<?php _e('Mesajınızı yazın...', 'woo-chat'); ?>" rows="1"></textarea>
                <button type="submit" id="woo-chat-send-btn" class="woo-chat-btn-send">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                    </svg>
                </button>
            </form>
        </div>

    </div>

</div>
