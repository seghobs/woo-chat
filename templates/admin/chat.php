<?php
if(!defined('ABSPATH')) exit;
$db = woo_chat()->database;
$sessions = $db->get_active_sessions();
$stats = $db->get_stats(7);
?>

<div class="wrap">
  <h1><?php _e('Woo Chat - Aktif Sohbetler', 'woo-chat'); ?></h1>
  
  <div class="woo-chat-admin-stats">
    <div class="woo-stat-card"><strong><?php echo $stats['active_sessions']; ?></strong><span>Aktif</span></div>
    <div class="woo-stat-card"><strong><?php echo $stats['total_sessions']; ?></strong><span>Bu Hafta</span></div>
    <div class="woo-stat-card"><strong><?php echo $stats['total_messages']; ?></strong><span>Mesaj</span></div>
    <div class="woo-stat-card"><strong><?php echo $stats['avg_response_time']; ?>s</strong><span>Ort. Yanıt</span></div>
  </div>

  <div class="woo-chat-admin-container">
    <div class="woo-chat-sessions">
      <h2><?php _e('Aktif Oturumlar', 'woo-chat'); ?></h2>
      <div id="sessions-list">
        <?php if(empty($sessions)): ?>
          <p><em><?php _e('Henüz aktif sohbet yok.', 'woo-chat'); ?></em></p>
        <?php else: foreach($sessions as $s): 
          $unread = $db->get_unread_count($s->session_id, 'operator');
        ?>
        <div class="session-item" data-session="<?php echo esc_attr($s->session_id); ?>">
          <strong><?php echo esc_html($s->user_name ?: 'Misafir'); ?></strong>
          <?php if($unread>0): ?><span class="badge"><?php echo $unread; ?></span><?php endif; ?>
          <small><?php echo esc_html($s->current_page); ?></small>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="woo-chat-conversation">
      <div id="conversation-header" style="display:none;">
        <h3 id="conv-user-name">-</h3>
        <div id="conv-user-info"></div>
      </div>
      <div id="conversation-messages"></div>
      <form id="admin-message-form" style="display:none;">
        <textarea id="admin-message-input" placeholder="Mesaj yazın..." rows="2"></textarea>
        <button type="submit" class="button button-primary"><?php _e('Gönder', 'woo-chat'); ?></button>
      </form>
    </div>
  </div>
</div>

<style>
.woo-chat-admin-stats{display:flex;gap:15px;margin:20px 0;}
.woo-stat-card{background:#fff;border:1px solid #ccc;padding:15px;flex:1;text-align:center;border-radius:4px;}
.woo-stat-card strong{display:block;font-size:24px;color:#007cba;}
.woo-stat-card span{font-size:12px;color:#666;}
.woo-chat-admin-container{display:flex;gap:20px;}
.woo-chat-sessions{width:300px;background:#fff;border:1px solid #ccc;padding:15px;border-radius:4px;}
.session-item{padding:10px;border-bottom:1px solid #eee;cursor:pointer;}
.session-item:hover{background:#f9f9f9;}
.session-item .badge{background:#f00;color:#fff;padding:2px 6px;border-radius:10px;font-size:10px;margin-left:5px;}
.woo-chat-conversation{flex:1;background:#fff;border:1px solid #ccc;padding:15px;border-radius:4px;}
#conversation-messages{max-height:400px;overflow-y:auto;margin:15px 0;border:1px solid #eee;padding:10px;background:#f9f9f9;}
#admin-message-form{display:flex;gap:10px;align-items:flex-end;}
#admin-message-input{flex:1;padding:8px;border:1px solid #ccc;border-radius:4px;}
</style>

<script>
jQuery(function($){
  var currentSession = '';
  
  // URL'den session parametresini oku
  var urlParams = new URLSearchParams(window.location.search);
  var sessionFromUrl = urlParams.get('session');
  
  $(document).on('click', '.session-item', function(){
    currentSession = $(this).data('session');
    $('.session-item').removeClass('active');
    $(this).addClass('active');
    loadConversation(currentSession);
  });
  
  // Eğer URL'de session varsa otomatik aç
  if(sessionFromUrl){
    currentSession = sessionFromUrl;
    $('.session-item[data-session="'+sessionFromUrl+'"]').addClass('active').trigger('click');
  }

  function loadConversation(sid){
    $.post(ajaxurl, {action:'woo_chat_get_messages', nonce:wooChatAdmin.nonce, session_id:sid}, function(r){
      if(r && r.success){
        var html = '';
        (r.data.messages||[]).forEach(function(m){
          var cls = m.sender_type==='user'?'user':'operator';
          html += '<div style="margin:5px 0;text-align:'+(cls==='user'?'left':'right')+'"><strong>'+m.sender_name+':</strong> '+m.message+'</div>';
        });
        $('#conversation-messages').html(html);
        $('#conversation-header, #admin-message-form').show();
      }
    });
  }

  $('#admin-message-form').on('submit', function(e){
    e.preventDefault();
    var text = $('#admin-message-input').val().trim();
    if(!text || !currentSession) return;
    $.post(ajaxurl, {action:'woo_chat_admin_send_message', nonce:wooChatAdmin.nonce, session_id:currentSession, message:text}, function(r){
      if(r && r.success){
        $('#admin-message-input').val('');
        loadConversation(currentSession);
      }
    });
  });

  // Enter tuşu ile gönder (Shift+Enter ile yeni satır)
  $(document).on('keydown', '#admin-message-input', function(e){
    if(e.key === 'Enter' && !e.shiftKey){
      e.preventDefault();
      $('#admin-message-form').submit();
    }
  });

  setInterval(function(){ if(currentSession) loadConversation(currentSession); }, 3000);
});
</script>
