function appBasePath(){
  const p = window.location.pathname || '';
  const i = p.indexOf('/api/');
  if(i >= 0) return p.slice(0, i);
  const m = p.match(/^(.*)\/(admin|user)\//);
  if(m && m[1]) return m[1];
  return '';
}
function appUrl(path){
  const base = appBasePath().replace(/\/+$/, '');
  const clean = String(path || '').replace(/^\/+/, '');
  return `${base}/${clean}`;
}

class ChatWidget {
  constructor() {
    this.currentUser = null;
    this.currentChatUser = null;
    this.conversations = [];
    this.messages = [];
    this.unreadCount = 0;
    this.isOpen = false;
    this.isInChat = false;
    this.pollingInterval = null;
    this.lastMessageCheck = Date.now();
    this.notificationQueue = [];
    
    this.init();
  }

  init() {
    this.getCurrentUser();
    if (!this.currentUser) {
      console.warn('No current user found, chat widget disabled');
      return;
    }
    this.createWidget();
    this.loadConversations();
    this.startPolling();
  }

  getCurrentUser() {
    const userData = document.body.dataset.user;
    console.log('User data from body:', userData);
    if (userData) {
      try {
        this.currentUser = JSON.parse(userData);
        console.log('Parsed current user:', this.currentUser);
      } catch (e) {
        console.error('Failed to parse user data:', e);
        this.currentUser = null;
      }
    } else {
      console.warn('No user data found on body element');
      this.currentUser = null;
    }
  }

  createWidget() {
    const widget = document.createElement('div');
    widget.className = 'chat-widget';
    widget.innerHTML = `
      <button class="chat-button" id="chatToggle">
        💬
        <span class="badge" id="unreadBadge" style="display: none;">0</span>
      </button>
      <div class="chat-container" id="chatContainer">
        <div class="chat-header">
          <span id="chatTitle">Chat</span>
          <button class="close-btn" id="chatClose">✕</button>
        </div>
        <div class="chat-back" id="chatBack">
          ← Kembali
        </div>
        <div class="chat-body">
          <div class="conversations-list" id="conversationsList"></div>
          <div class="chat-messages" id="chatMessages">
            <div class="messages-list" id="messagesList"></div>
            <div class="chat-input">
              <input type="text" id="messageInput" placeholder="Ketik pesan..." maxlength="500">
              <button id="sendButton">Kirim</button>
            </div>
          </div>
        </div>
      </div>
    `;
    
    document.body.appendChild(widget);
    this.bindEvents();
  }

  bindEvents() {
    document.getElementById('chatToggle').addEventListener('click', () => this.toggleChat());
    document.getElementById('chatClose').addEventListener('click', () => this.closeChat());
    document.getElementById('chatBack').addEventListener('click', () => this.backToConversations());
    document.getElementById('sendButton').addEventListener('click', () => this.sendMessage());
    document.getElementById('messageInput').addEventListener('keypress', (e) => {
      if (e.key === 'Enter') this.sendMessage();
    });
  }

  toggleChat() {
    if (this.isOpen) {
      this.closeChat();
    } else {
      this.openChat();
    }
  }

  openChat() {
    this.isOpen = true;
    document.getElementById('chatContainer').classList.add('open');
    setTimeout(() => {
      this.loadConversations();
    }, 100);
  }

  closeChat() {
    this.isOpen = false;
    this.isInChat = false;
    document.getElementById('chatContainer').classList.remove('open');
    document.getElementById('chatBack').classList.remove('show');
    document.getElementById('conversationsList').style.display = 'block';
    document.getElementById('chatMessages').classList.remove('active');
    this.markAllAsRead();
  }

  backToConversations() {
    this.isInChat = false;
    document.getElementById('chatBack').classList.remove('show');
    document.getElementById('conversationsList').style.display = 'block';
    document.getElementById('chatMessages').classList.remove('active');
    this.currentChatUser = null;
    this.loadConversations();
  }

  async loadConversations() {
    try {
      console.log('Loading conversations for user:', this.currentUser);
      const response = await fetch(appUrl('api/chat.php?action=conversations'));
      const result = await response.json();
      
      console.log('Conversations response:', result);
      
      if (result.success) {
        this.checkForNewMessages(result.data);
        
        this.conversations = result.data;
        this.renderConversations();
        this.updateUnreadCount();
      } else {
        console.error('Failed to load conversations:', result.error);
        const container = document.getElementById('conversationsList');
        container.innerHTML = `
          <div class="loading">
            Error: ${result.error || 'Gagal memuat percakapan'}
          </div>
        `;
      }
    } catch (error) {
      console.error('Error loading conversations:', error);
      const container = document.getElementById('conversationsList');
      container.innerHTML = `
        <div class="loading">
          Gagal memuat percakapan. Silakan refresh halaman.
        </div>
      `;
    }
  }

  checkForNewMessages(newConversations) {
    if (this.conversations.length === 0) return;
    
    const oldConversationsMap = new Map();
    this.conversations.forEach(conv => {
      oldConversationsMap.set(conv.user_id, conv);
    });
    
    newConversations.forEach(newConv => {
      const oldConv = oldConversationsMap.get(newConv.user_id);
      if (oldConv) {
        if (newConv.last_message_time && oldConv.last_message_time) {
          const newTime = new Date(newConv.last_message_time);
          const oldTime = new Date(oldConv.last_message_time);
          
          if (newTime > oldTime && newConv.last_message !== oldConv.last_message) {
            this.showNotification(newConv);
          }
        }
        
        if (newConv.unread_count > (oldConv.unread_count || 0)) {
          this.showNotification(newConv);
        }
      }
    });
  }

  showNotification(conversation) {
    if (this.isInChat && this.currentChatUser && this.currentChatUser.user_id === conversation.user_id) {
      return;
    }
    
    if (this.isOpen && !this.isInChat) {
      return;
    }
    
    const notificationKey = `${conversation.user_id}_${conversation.last_message_time}`;
    if (this.notificationQueue.includes(notificationKey)) {
      return;
    }
    this.notificationQueue.push(notificationKey);
    
    const notification = document.createElement('div');
    notification.className = 'chat-notification';
    notification.innerHTML = `
      <div class="avatar">${conversation.nama.charAt(0).toUpperCase()}</div>
      <div class="content">
        <div class="name">${conversation.nama}</div>
        <div class="message">${conversation.last_message || 'Mengirim pesan...'}</div>
      </div>
      <button class="close">✕</button>
    `;
    
    notification.addEventListener('click', (e) => {
      if (!e.target.classList.contains('close')) {
        this.openChat();
        setTimeout(() => {
          this.openConversation(conversation.user_id);
        }, 100);
      }
    });
    
    notification.querySelector('.close').addEventListener('click', (e) => {
      e.stopPropagation();
      this.hideNotification(notification);
    });
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
      notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
      this.hideNotification(notification);
    }, 5000);
    
    this.playNotificationSound();
  }

  hideNotification(notification) {
    notification.classList.remove('show');
    setTimeout(() => {
      if (notification.parentNode) {
        notification.parentNode.removeChild(notification);
      }
    }, 300);
  }

  async markMessageAsRead(userId) {
    try {
      const response = await fetch(appUrl('api/chat.php?action=mark_read'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ user_id: userId }),
      });
      const result = await response.json();
      if (result.success) {
        console.log(`Messages from user ${userId} marked as read.`);
        const conversation = this.conversations.find(conv => conv.user_id === userId);
        if (conversation) {
          conversation.unread_count = 0;
          this.renderConversations();
          this.updateUnreadCount();
        }
      } else {
        console.error('Failed to mark messages as read:', result.error);
      }
    } catch (error) {
      console.error('Error marking messages as read:', error);
    }
  }

  async sendReminderNotification(userId) {
    try {
      const response = await fetch(appUrl('api/chat.php?action=send_reminders'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ user_id: userId }),
      });
      const result = await response.json();
      if (result.success) {
        console.log(`Reminder notification sent to user ${userId}. Sent ${result.sent_reminders} reminders.`);
        return result.sent_reminders;
      } else {
        console.error('Failed to send reminder:', result.error);
        return 0;
      }
    } catch (error) {
      console.error('Error sending reminder:', error);
      return 0;
    }
  }

  playNotificationSound() {
    try {
      const audioContext = new (window.AudioContext || window.webkitAudioContext)();
      const oscillator = audioContext.createOscillator();
      const gainNode = audioContext.createGain();
      
      oscillator.connect(gainNode);
      gainNode.connect(audioContext.destination);
      
      oscillator.frequency.value = 800;
      oscillator.type = 'sine';
      
      gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
      gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
      
      oscillator.start(audioContext.currentTime);
      oscillator.stop(audioContext.currentTime + 0.1);
    } catch (e) {
    }
  }

  renderConversations() {
    const container = document.getElementById('conversationsList');
    console.log('Rendering conversations:', this.conversations);
    console.log('Container element:', container);
    
    if (!container) {
      console.error('Conversations container not found!');
      return;
    }
    
    if (this.conversations.length === 0) {
      console.log('No conversations to display');
      container.innerHTML = `
        <div class="empty-state">
          <svg viewBox="0 0 24 24" fill="currentColor">
            <path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-7 12h-2v-2h2v2zm0-4h-2V6h2v4z"/>
          </svg>
          <div>Belum ada percakapan</div>
        </div>
      `;
      return;
    }

    console.log('Rendering conversation items...');
    container.innerHTML = this.conversations.map(conv => `
      <div class="conversation-item ${conv.unread_count > 0 ? 'unread' : ''}" data-user-id="${conv.user_id}">
        <div class="avatar">${conv.nama.charAt(0).toUpperCase()}</div>
        <div class="info">
          <div class="name">${conv.nama}</div>
          <div class="last-message">${conv.last_message || 'Belum ada pesan'}</div>
        </div>
        ${conv.unread_count > 0 ? `<div class="unread-badge">${conv.unread_count}</div>` : ''}
      </div>
    `).join('');

    container.querySelectorAll('.conversation-item').forEach(item => {
      item.addEventListener('click', () => {
        const userId = parseInt(item.dataset.userId);
        this.openConversation(userId);
      });
    });
  }

  async openConversation(userId) {
    this.currentChatUser = this.conversations.find(c => c.user_id === userId);
    if (!this.currentChatUser) return;

    this.isInChat = true;
    document.getElementById('chatBack').classList.add('show');
    document.getElementById('conversationsList').style.display = 'none';
    document.getElementById('chatMessages').classList.add('active');
    document.getElementById('chatTitle').textContent = 'Chat';

    await this.markMessageAsRead(userId);

    await this.loadMessages(userId);
    this.scrollToBottom();
  }

  async loadMessages(userId) {
    try {
      const response = await fetch(appUrl(`api/chat.php?action=messages&user_id=${userId}`));
      const result = await response.json();
      
      if (result.success) {
        this.messages = result.data;
        this.renderMessages();
      }
    } catch (error) {
      console.error('Error loading messages:', error);
    }
  }

  renderMessages() {
    const container = document.getElementById('messagesList');
    
    if (this.messages.length === 0) {
      container.innerHTML = `
        <div class="empty-state">
          <div>Belum ada pesan</div>
        </div>
      `;
      return;
    }

    container.innerHTML = this.messages.map(msg => {
      const isSent = msg.sender_id === this.currentUser.user_id;
      const time = new Date(msg.created_at).toLocaleTimeString('id-ID', { 
        hour: '2-digit', 
        minute: '2-digit' 
      });
      
      return `
        <div class="message ${isSent ? 'sent' : 'received'}">
          ${msg.message}
          <span class="time">${time}</span>
        </div>
      `;
    }).join('');
  }

  async sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    
    if (!message || !this.currentChatUser) return;

    const sendButton = document.getElementById('sendButton');
    sendButton.disabled = true;
    sendButton.textContent = 'Mengirim...';

    try {
      const response = await fetch(appUrl('api/chat.php?action=send'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `receiver_id=${this.currentChatUser.user_id}&message=${encodeURIComponent(message)}`
      });

      const result = await response.json();
      
      if (result.success) {
        input.value = '';
        await this.loadMessages(this.currentChatUser.user_id);
        this.scrollToBottom();
        
        await this.markMessageAsRead(this.currentChatUser.user_id);
      } else {
        alert('Gagal mengirim pesan: ' + result.error);
      }
    } catch (error) {
      console.error('Error sending message:', error);
      alert('Gagal mengirim pesan. Silakan coba lagi.');
    } finally {
      sendButton.disabled = false;
      sendButton.textContent = 'Kirim';
    }
  }

  scrollToBottom() {
    const messagesList = document.getElementById('messagesList');
    messagesList.scrollTop = messagesList.scrollHeight;
  }

  updateUnreadCount() {
    const totalUnread = this.conversations.reduce((sum, conv) => sum + (conv.unread_count || 0), 0);
    this.unreadCount = totalUnread;
    
    const badge = document.getElementById('unreadBadge');
    if (totalUnread > 0) {
      badge.textContent = totalUnread > 99 ? '99+' : totalUnread;
      badge.style.display = 'flex';
    } else {
      badge.style.display = 'none';
    }
  }

  async markAllAsRead() {
    if (this.unreadCount === 0) return;
    
    await this.loadConversations();
  }

  startPolling() {
    this.pollingInterval = setInterval(async () => {
      if (this.isOpen && !this.isInChat) {
        await this.loadConversations();
      } else if (this.isInChat && this.currentChatUser) {
        await this.loadMessages(this.currentChatUser.user_id);
        this.scrollToBottom();
      }
    }, 5000);
  }

  destroy() {
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
    }
    const widget = document.querySelector('.chat-widget');
    if (widget) {
      widget.remove();
    }
  }
}

function initChatWidget() {
  const userData = document.body.dataset.user;
  if (userData) {
    console.log('Initializing chat widget...');
    window.chatWidget = new ChatWidget();
  } else {
    console.log('No user data found, chat widget not initialized');
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initChatWidget);
} else {
  initChatWidget();
}

window.addEventListener('beforeunload', () => {
  if (window.chatWidget) {
    window.chatWidget.destroy();
  }
});
