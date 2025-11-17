<?php
if(!defined('ABSPATH')) exit;

global $wpdb;
$db = woo_chat()->database;
$stats = $db->get_stats();
?>

<div class="wrap">
  <h1><?php _e('Woo Chat - İstatistikler', 'woo-chat'); ?></h1>
  
  <div class="woo-chat-stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin:20px 0;">
    
    <div class="woo-chat-stat-card" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);">
      <h3 style="margin:0 0 10px;color:#1d2327;font-size:14px;font-weight:600;"><?php _e('Toplam Oturum', 'woo-chat'); ?></h3>
      <p style="margin:0;font-size:32px;font-weight:600;color:#2271b1;"><?php echo number_format($stats['total_sessions']??0); ?></p>
    </div>
    
    <div class="woo-chat-stat-card" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);">
      <h3 style="margin:0 0 10px;color:#1d2327;font-size:14px;font-weight:600;"><?php _e('Aktif Oturum', 'woo-chat'); ?></h3>
      <p style="margin:0;font-size:32px;font-weight:600;color:#00a32a;"><?php echo number_format($stats['active_sessions']??0); ?></p>
    </div>
    
    <div class="woo-chat-stat-card" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);">
      <h3 style="margin:0 0 10px;color:#1d2327;font-size:14px;font-weight:600;"><?php _e('Toplam Mesaj', 'woo-chat'); ?></h3>
      <p style="margin:0;font-size:32px;font-weight:600;color:#2271b1;"><?php echo number_format($stats['total_messages']??0); ?></p>
    </div>
    
    <div class="woo-chat-stat-card" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;box-shadow:0 1px 1px rgba(0,0,0,.04);">
      <h3 style="margin:0 0 10px;color:#1d2327;font-size:14px;font-weight:600;"><?php _e('Benzersiz Ziyaretçi', 'woo-chat'); ?></h3>
      <p style="margin:0;font-size:32px;font-weight:600;color:#2271b1;"><?php echo number_format($stats['unique_visitors']??0); ?></p>
    </div>
    
  </div>

  <h2><?php _e('Son Oturumlar', 'woo-chat'); ?></h2>
  <table class="wp-list-table widefat fixed striped">
    <thead>
      <tr>
        <th><?php _e('ID', 'woo-chat'); ?></th>
        <th><?php _e('Müşteri', 'woo-chat'); ?></th>
        <th><?php _e('Email', 'woo-chat'); ?></th>
        <th><?php _e('IP Adresi', 'woo-chat'); ?></th>
        <th><?php _e('Durum', 'woo-chat'); ?></th>
        <th><?php _e('Başlangıç', 'woo-chat'); ?></th>
        <th><?php _e('Bitiş', 'woo-chat'); ?></th>
      </tr>
    </thead>
    <tbody>
      <?php
      $recent_sessions = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}woo_chat_sessions ORDER BY started_at DESC LIMIT 50");
      if($recent_sessions):
        foreach($recent_sessions as $session):
      ?>
      <tr>
        <td>
          <a href="<?php echo admin_url('admin.php?page=woo-chat&session=' . $session->session_id); ?>">
            <?php echo esc_html($session->session_id); ?>
          </a>
        </td>
        <td><?php echo esc_html($session->user_name ?: __('Misafir', 'woo-chat')); ?></td>
        <td><?php echo esc_html($session->user_email ?: '-'); ?></td>
        <td><?php echo esc_html($session->user_ip ?: '-'); ?></td>
        <td>
          <?php
          if($session->status == 'active') echo '<span style="color:#00a32a;">●</span> '.__('Aktif', 'woo-chat');
          elseif($session->status == 'ended') echo '<span style="color:#999;">●</span> '.__('Bitti', 'woo-chat');
          else echo '<span style="color:#dba617;">●</span> '.__('Bekliyor', 'woo-chat');
          ?>
        </td>
        <td><?php echo esc_html($session->started_at); ?></td>
        <td><?php echo esc_html($session->ended_at ?: '-'); ?></td>
      </tr>
      <?php
        endforeach;
      else:
      ?>
      <tr>
        <td colspan="7" style="text-align:center;padding:40px;"><?php _e('Henüz oturum kaydı yok.', 'woo-chat'); ?></td>
      </tr>
      <?php endif; ?>
    </tbody>
  </table>

</div>
