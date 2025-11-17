<?php
if(!defined('ABSPATH')) exit;
$settings = get_option('woo_chat_settings', array());
?>

<div class="wrap">
  <h1><?php _e('Woo Chat - Ayarlar', 'woo-chat'); ?></h1>

  <form method="post" action="">
    <?php wp_nonce_field('woo_chat_settings'); ?>
    
    <table class="form-table">
      <tr>
        <th><?php _e('Sohbet Etkin', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="enabled" <?php checked(isset($settings['enabled']) && $settings['enabled']); ?>> <?php _e('Canlı sohbet\'i aktif et', 'woo-chat'); ?></label>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Hoş Geldin Mesajı', 'woo-chat'); ?></th>
        <td>
          <textarea name="welcome_message" rows="2" style="width:100%;max-width:500px;"><?php echo esc_textarea($settings['welcome_message']??''); ?></textarea>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Çevrimdışı Mesajı', 'woo-chat'); ?></th>
        <td>
          <textarea name="offline_message" rows="2" style="width:100%;max-width:500px;"><?php echo esc_textarea($settings['offline_message']??''); ?></textarea>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Widget Pozisyonu', 'woo-chat'); ?></th>
        <td>
          <select name="widget_position">
            <option value="bottom-right" <?php selected($settings['widget_position']??'', 'bottom-right'); ?>>Sağ Alt</option>
            <option value="bottom-left" <?php selected($settings['widget_position']??'', 'bottom-left'); ?>>Sol Alt</option>
            <option value="top-right" <?php selected($settings['widget_position']??'', 'top-right'); ?>>Sağ Üst</option>
            <option value="top-left" <?php selected($settings['widget_position']??'', 'top-left'); ?>>Sol Üst</option>
          </select>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Widget Rengi', 'woo-chat'); ?></th>
        <td>
          <input type="color" name="widget_color" value="<?php echo esc_attr($settings['widget_color']??'#007cba'); ?>">
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Misafir Sohbet', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="guest_chat_enabled" <?php checked(isset($settings['guest_chat_enabled']) && $settings['guest_chat_enabled']); ?>> <?php _e('Misafirlerin sohbet başlatmasına izin ver', 'woo-chat'); ?></label>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Email Zorunlu', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="require_email" <?php checked(isset($settings['require_email']) && $settings['require_email']); ?>> <?php _e('Misafirler için email zorunlu', 'woo-chat'); ?></label>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('İsim Zorunlu', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="require_name" <?php checked(isset($settings['require_name']) && $settings['require_name']); ?>> <?php _e('Misafirler için isim zorunlu', 'woo-chat'); ?></label>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('IP Kaydet', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="save_ip" <?php checked(isset($settings['save_ip']) && $settings['save_ip']); ?>> <?php _e('Kullanıcı IP adresini kaydet', 'woo-chat'); ?></label>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Sayfa URL Kaydet', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="save_page_url" <?php checked(isset($settings['save_page_url']) && $settings['save_page_url']); ?>> <?php _e('Kullanıcının bulunduğu sayfayı kaydet', 'woo-chat'); ?></label>
        </td>
      </tr>
      
      <tr>
        <th><?php _e('Ses Bildirimi', 'woo-chat'); ?></th>
        <td>
          <label><input type="checkbox" name="sound_notification" <?php checked(isset($settings['sound_notification']) && $settings['sound_notification']); ?>> <?php _e('Yeni mesajda ses bildirimi', 'woo-chat'); ?></label>
        </td>
      </tr>
    </table>
    
    <p class="submit">
      <input type="submit" name="woo_chat_save_settings" class="button button-primary" value="<?php _e('Ayarları Kaydet', 'woo-chat'); ?>">
    </p>
  </form>
</div>
