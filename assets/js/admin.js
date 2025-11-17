jQuery(document).ready(function($) {
  'use strict';

  var currentSessionId = null;
  var pollInterval = null;

  // Oturum listesini yükle
  function loadSessions() {
    $.ajax({
      url: wooChatAdmin.ajax_url,
      type: 'POST',
      data: {
        action: 'wc_get_active_sessions',
        nonce: wooChatAdmin.nonce
      },
      success: function(response) {
        if(response.success && response.data.sessions) {
          updateSessionsList(response.data.sessions);
        }
      }
    });
  }

  // Oturum listesini güncelle
  function updateSessionsList(sessions) {
    var $list = $('.woo-chat-sessions-list');
    if(!$list.length) return;

    var html = '';
    sessions.forEach(function(session) {
      var activeClass = (session.session_id == currentSessionId) ? 'active' : '';
      var unreadBadge = session.unread_count > 0 ? '<span class="woo-chat-unread-badge">' + session.unread_count + '</span>' : '';
      
      html += '<div class="woo-chat-session-item ' + activeClass + '" data-session="' + session.session_id + '">';
      html += '<strong>' + (session.user_name || 'Misafir') + '</strong> ' + unreadBadge;
      html += '<div><small>' + session.current_page + '</small></div>';
      html += '</div>';
    });

    $list.html(html || '<div style="padding:20px;text-align:center;">Aktif oturum yok</div>');
  }

  // Oturum seç
  $(document).on('click', '.woo-chat-session-item', function() {
    currentSessionId = $(this).data('session');
    $('.woo-chat-session-item').removeClass('active');
    $(this).addClass('active');
    
    loadConversation(currentSessionId);
    
    // Polling başlat
    if(pollInterval) clearInterval(pollInterval);
    pollInterval = setInterval(function() {
      loadConversation(currentSessionId);
    }, 3000);
  });

  // Sohbet yükle
  function loadConversation(sessionId) {
    $.ajax({
      url: wooChatAdmin.ajax_url,
      type: 'POST',
      data: {
        action: 'wc_get_session_info',
        nonce: wooChatAdmin.nonce,
        session_id: sessionId
      },
      success: function(response) {
        if(response.success) {
          displayConversation(response.data);
        }
      }
    });
  }

  // Sohbet göster
  function displayConversation(data) {
    var $messages = $('.woo-chat-conversation-messages');
    if(!$messages.length) return;

    var html = '';
    if(data.messages && data.messages.length > 0) {
      data.messages.forEach(function(msg) {
        var msgClass = msg.sender_type === 'customer' ? 'customer' : 'operator';
        html += '<div class="woo-chat-admin-message ' + msgClass + '">';
        html += '<div>' + msg.message + '</div>';
        html += '<small>' + msg.created_at + '</small>';
        html += '</div>';
      });
    } else {
      html = '<div style="text-align:center;color:#999;">Henüz mesaj yok</div>';
    }

    $messages.html(html);
    $messages.scrollTop($messages[0].scrollHeight);
  }

  // Mesaj gönder
  $(document).on('click', '.woo-chat-send-admin', function() {
    var $textarea = $('.woo-chat-admin-textarea');
    var message = $textarea.val().trim();
    
    if(!message || !currentSessionId) return;

    $.ajax({
      url: wooChatAdmin.ajax_url,
      type: 'POST',
      data: {
        action: 'wc_admin_send_message',
        nonce: wooChatAdmin.nonce,
        session_id: currentSessionId,
        message: message
      },
      success: function(response) {
        if(response.success) {
          $textarea.val('');
          loadConversation(currentSessionId);
        }
      }
    });
  });

  // Enter ile gönder (Shift+Enter ile yeni satır)
  $(document).on('keydown', '.woo-chat-admin-textarea', function(e) {
    if(e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      $('.woo-chat-send-admin').click();
    }
  });

  // İlk yükleme
  if($('.woo-chat-admin-wrap').length) {
    loadSessions();
    setInterval(loadSessions, 5000); // Her 5 saniyede bir oturum listesini güncelle
  }
});
