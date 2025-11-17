(function($){
  'use strict';

  var state = {
    open: false,
    sessionId: wooChat.session_id || '',
    lastTimestamp: null,
    polling: null,
    unread: 0,
    renderedIds: {} // Mesaj ID'lerini takip et
  };

  function scrollToBottom(){
    var $wrap = $('#woo-chat-messages');
    $wrap.scrollTop($wrap[0].scrollHeight);
  }

  function renderMessage(msg){
    // Duplicate kontrolü - mesaj ID veya mesaj+zaman kombinasyonu
    var msgKey = msg.id || (msg.message + msg.created_at);
    if(state.renderedIds[msgKey]) return; // Zaten render edilmiş
    state.renderedIds[msgKey] = true;
    
    var cls = msg.sender_type === 'user' ? 'user' : 'operator';
    var name = msg.sender_name || (cls === 'user' ? 'Siz' : 'Destek');
    var time = msg.created_at || '';
    var html = ''+
      '<div class="woo-chat-message '+cls+'">'+
        '<div class="woo-chat-message-content">'+
          '<div class="woo-chat-message-sender">'+escapeHtml(name)+'</div>'+
          '<div class="woo-chat-message-text">'+nl2br(escapeHtml(msg.message))+'</div>'+
          '<div class="woo-chat-message-time">'+escapeHtml(time)+'</div>'+
        '</div>'+
      '</div>';
    $('#woo-chat-messages .woo-chat-messages-inner').append(html);
  }

  function escapeHtml(s){
    return (s||'').toString()
      .replace(/&/g,'&amp;')
      .replace(/</g,'&lt;')
      .replace(/>/g,'&gt;')
      .replace(/"/g,'&quot;')
      .replace(/'/g,'&#039;');
  }
  function nl2br(s){
    return (s||'').replace(/\n/g,'<br>');
  }

  function toggleWidget(open){
    state.open = typeof open === 'boolean' ? open : !state.open;
    if(state.open){
      $('#woo-chat-window').show();
      state.unread = 0; updateUnreadBadge();
      setTimeout(scrollToBottom, 50);
      // if no session, ask login for guests
      if(!state.sessionId){
        $('#woo-chat-login-form').show();
      }
    } else {
      $('#woo-chat-window').hide();
    }
  }

  function updateUnreadBadge(){
    var $b = $('.woo-chat-unread-badge');
    if(state.unread>0){
      $b.text(state.unread).show();
    } else {
      $b.text('0').hide();
    }
  }

  function startSession(data, cb){
    $.post(wooChat.ajaxurl, $.extend({
      action: 'woo_chat_start_session',
      nonce: wooChat.nonce
    }, data||{}), function(resp){
      if(resp && resp.success){
        state.sessionId = resp.data.session_id;
        // Start polling
        startPolling();
        if(typeof cb === 'function') cb();
      } else {
        alert((resp && resp.data && resp.data.message) || wooChat.strings.error);
      }
    }).fail(function(){
      alert(wooChat.strings.error);
    });
  }

  function fetchMessages(){
    if(!state.sessionId) return;
    var payload = {
      action: 'woo_chat_get_messages',
      nonce: wooChat.nonce,
      session_id: state.sessionId
    };
    if(state.lastTimestamp){ payload.since = state.lastTimestamp; }

    $.post(wooChat.ajaxurl, payload, function(resp){
      if(resp && resp.success){
        var list = resp.data.messages || [];
        if(list.length){
          list.forEach(function(m){ renderMessage(m); state.lastTimestamp = m.created_at; });
          if(!state.open){ state.unread += list.length; updateUnreadBadge(); }
          scrollToBottom();
        }
      }
    });
  }

  function startPolling(){
    if(state.polling) return;
    fetchMessages();
    state.polling = setInterval(fetchMessages, 3000);
  }

  function stopPolling(){
    if(state.polling){ clearInterval(state.polling); state.polling = null; }
  }

  function sendMessage(text){
    if(!state.sessionId || !text) return;
    $('#woo-chat-send-btn').prop('disabled', true);
    $.post(wooChat.ajaxurl, {
      action: 'woo_chat_send_message',
      nonce: wooChat.nonce,
      session_id: state.sessionId,
      message: text
    }, function(resp){
      $('#woo-chat-send-btn').prop('disabled', false);
      if(resp && resp.success){
        // Mesajı temizle ve hemen sunucudan çek
        $('#woo-chat-message-input').val('');
        fetchMessages();
      } else {
        alert((resp && resp.data && resp.data.message) || wooChat.strings.error);
      }
    }).fail(function(){
      $('#woo-chat-send-btn').prop('disabled', false);
      alert(wooChat.strings.error);
    });
  }

  // Events
  $(document).on('click', '#woo-chat-button', function(){
    toggleWidget(true);
    // auto-start session for logged-in users
    if(!state.sessionId && wooChat.is_user_logged_in){ startSession(); $('#woo-chat-login-form').hide(); }
  });

  $(document).on('click', '#woo-chat-close', function(){ toggleWidget(false); });
  $(document).on('click', '#woo-chat-minimize', function(){ toggleWidget(false); });

  $(document).on('submit', '#woo-chat-start-form', function(e){
    e.preventDefault();
    var name = $('#woo-chat-name').val().trim();
    var email = $('#woo-chat-email').val().trim();
    if(wooChat.settings.require_name && !name){ $('#woo-chat-name').focus(); return; }
    if(wooChat.settings.require_email && !email){ $('#woo-chat-email').focus(); return; }
    startSession({name:name, email:email}, function(){
      $('#woo-chat-login-form').hide();
    });
  });

  // auto-resize text area
  $(document).on('input', '#woo-chat-message-input', function(){
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 100) + 'px';
  });

  // Enter tuşu ile gönder (Shift+Enter ile yeni satır)
  $(document).on('keydown', '#woo-chat-message-input', function(e){
    if(e.key === 'Enter' && !e.shiftKey){
      e.preventDefault();
      $('#woo-chat-message-form').submit();
    }
  });

  $(document).on('submit', '#woo-chat-message-form', function(e){
    e.preventDefault();
    var text = $('#woo-chat-message-input').val().trim();
    if(!text){ return; }
    if(!state.sessionId){
      // for guests ensure session exists
      if($('#woo-chat-login-form').is(':visible')){ return; }
      startSession({}, function(){ sendMessage(text); });
    } else {
      sendMessage(text);
    }
  });

  // If page loads with existing session id, begin polling
  if(state.sessionId){ startPolling(); }

})(jQuery);
