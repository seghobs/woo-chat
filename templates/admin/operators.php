<?php
if(!defined('ABSPATH')) exit;

// Operatör kaydetme işlemi
if(isset($_POST['woo_chat_save_operator']) && wp_verify_nonce($_POST['_wpnonce'], 'woo_chat_operator')) {
  $user_id = intval($_POST['user_id']);
  $status = sanitize_text_field($_POST['status']);
  
  global $wpdb;
  $table = $wpdb->prefix . 'woo_chat_sessions';
  
  // Operatör durumunu güncelle (basit örnekleme, daha gelişmiş bir sistem için operators tablosu oluşturulabilir)
  update_user_meta($user_id, 'woo_chat_operator', true);
  update_user_meta($user_id, 'woo_chat_operator_status', $status);
  
  echo '<div class="notice notice-success"><p>'.__('Operatör kaydedildi.', 'woo-chat').'</p></div>';
}

// Operatör silme işlemi
if(isset($_GET['delete_operator']) && wp_verify_nonce($_GET['_wpnonce'], 'woo_chat_delete_operator')) {
  $user_id = intval($_GET['delete_operator']);
  delete_user_meta($user_id, 'woo_chat_operator');
  delete_user_meta($user_id, 'woo_chat_operator_status');
  
  echo '<div class="notice notice-success"><p>'.__('Operatör silindi.', 'woo-chat').'</p></div>';
}

// Tüm operatörleri listele
$operators_query = new WP_User_Query(array(
  'meta_key' => 'woo_chat_operator',
  'meta_value' => true,
  'orderby' => 'display_name'
));
$operators = $operators_query->get_results();

// Tüm yöneticileri listele (operatör olmayan)
$all_admins = get_users(array('role__in' => array('administrator', 'shop_manager')));
?>

<div class="wrap">
  <h1><?php _e('Woo Chat - Operatörler', 'woo-chat'); ?></h1>
  
  <h2><?php _e('Yeni Operatör Ekle', 'woo-chat'); ?></h2>
  <form method="post" action="">
    <?php wp_nonce_field('woo_chat_operator'); ?>
    <table class="form-table">
      <tr>
        <th><?php _e('Kullanıcı Seç', 'woo-chat'); ?></th>
        <td>
          <select name="user_id" required>
            <option value=""><?php _e('-- Seçiniz --', 'woo-chat'); ?></option>
            <?php foreach($all_admins as $admin): ?>
              <option value="<?php echo esc_attr($admin->ID); ?>">
                <?php echo esc_html($admin->display_name . ' (' . $admin->user_email . ')'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </td>
      </tr>
      <tr>
        <th><?php _e('Başlangıç Durumu', 'woo-chat'); ?></th>
        <td>
          <select name="status">
            <option value="online"><?php _e('Çevrimiçi', 'woo-chat'); ?></option>
            <option value="offline"><?php _e('Çevrimdışı', 'woo-chat'); ?></option>
            <option value="away"><?php _e('Uzakta', 'woo-chat'); ?></option>
          </select>
        </td>
      </tr>
    </table>
    <p class="submit">
      <input type="submit" name="woo_chat_save_operator" class="button button-primary" value="<?php _e('Operatör Ekle', 'woo-chat'); ?>">
    </p>
  </form>

  <hr>

  <h2><?php _e('Mevcut Operatörler', 'woo-chat'); ?></h2>
  <table class="wp-list-table widefat fixed striped">
    <thead>
      <tr>
        <th><?php _e('ID', 'woo-chat'); ?></th>
        <th><?php _e('İsim', 'woo-chat'); ?></th>
        <th><?php _e('Email', 'woo-chat'); ?></th>
        <th><?php _e('Durum', 'woo-chat'); ?></th>
        <th><?php _e('İşlemler', 'woo-chat'); ?></th>
      </tr>
    </thead>
    <tbody>
      <?php if($operators): ?>
        <?php foreach($operators as $operator): 
          $status = get_user_meta($operator->ID, 'woo_chat_operator_status', true);
        ?>
        <tr>
          <td><?php echo esc_html($operator->ID); ?></td>
          <td><?php echo esc_html($operator->display_name); ?></td>
          <td><?php echo esc_html($operator->user_email); ?></td>
          <td>
            <?php
            if($status == 'online') echo '<span style="color:#00a32a;">● '.__('Çevrimiçi', 'woo-chat').'</span>';
            elseif($status == 'offline') echo '<span style="color:#999;">● '.__('Çevrimdışı', 'woo-chat').'</span>';
            else echo '<span style="color:#dba617;">● '.__('Uzakta', 'woo-chat').'</span>';
            ?>
          </td>
          <td>
            <a href="<?php echo wp_nonce_url(add_query_arg('delete_operator', $operator->ID), 'woo_chat_delete_operator'); ?>" 
               class="button button-small" 
               onclick="return confirm('<?php _e('Bu operatörü silmek istediğinize emin misiniz?', 'woo-chat'); ?>')">
              <?php _e('Sil', 'woo-chat'); ?>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="5" style="text-align:center;padding:40px;"><?php _e('Henüz operatör eklenmemiş.', 'woo-chat'); ?></td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

</div>
