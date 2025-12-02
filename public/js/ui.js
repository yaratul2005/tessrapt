/**
 * Chatopia - UI Module
 * DOM manipulation and user interface interactions
 */

const UI = (() => {
    // ===== DOM ELEMENTS =====

    const elements = {
        // Authentication
        authSection: document.getElementById('auth-section'),
        anonymousForm: document.getElementById('anonymous-form'),
        registerForm: document.getElementById('register-form'),
        loginForm: document.getElementById('login-form'),
        anonymousTab: document.getElementById('anonymous-tab'),
        registerTab: document.getElementById('register-tab'),
        loginTab: document.getElementById('login-tab'),
        switchToLogin: document.getElementById('switch-to-login'),
        switchToRegister: document.getElementById('switch-to-register'),

        // Chat
        chatSection: document.getElementById('chat-section'),
        chatHeader: document.querySelector('.chat-header'),
        roomsList: document.getElementById('rooms-list'),
        usersList: document.getElementById('users-list'),
        messagesContainer: document.getElementById('messages-container'),
        messageInputArea: document.getElementById('message-input-area'),
        messageInput: document.getElementById('message-input'),
        sendBtn: document.getElementById('send-btn'),
        roomInfo: document.querySelector('.room-info'),

        // Buttons
        logoutBtn: document.getElementById('logout-btn'),
        profileBtn: document.getElementById('profile-btn'),
        themeToggle: document.getElementById('theme-toggle'),
        createRoomBtn: document.getElementById('create-room-btn'),

        // Modals
        createRoomModal: document.getElementById('create-room-modal'),
        reportModal: document.getElementById('report-modal'),
        loadingModal: document.getElementById('loading-modal'),
        createRoomForm: document.getElementById('create-room-form'),
        reportForm: document.getElementById('report-form'),

        // Toast
        toastContainer: document.getElementById('toast-container')
    };

    let currentRoom = null;
    let currentUser = null;
    let userPublicKeys = {}; // Cache for user public keys

    /**
     * Initialize UI
     */
    function init() {
        setupEventListeners();
        loadTheme();
        hideLoading();
    }

    /**
     * Setup all event listeners
     */
    function setupEventListeners() {
        // Authentication tabs
        if (elements.anonymousTab) {
            elements.anonymousTab.addEventListener('click', () => switchTab('anonymous'));
        }
        if (elements.registerTab) {
            elements.registerTab.addEventListener('click', () => switchTab('register'));
        }
        if (elements.loginTab) {
            elements.loginTab.addEventListener('click', () => switchTab('login'));
        }

        if (elements.switchToLogin) {
            elements.switchToLogin.addEventListener('click', () => switchTab('login'));
        }
        if (elements.switchToRegister) {
            elements.switchToRegister.addEventListener('click', () => switchTab('register'));
        }

        // Form submissions
        if (elements.anonymousForm) {
            elements.anonymousForm.addEventListener('submit', (e) => {
                e.preventDefault();
                App.handleAnonymousLogin(new FormData(elements.anonymousForm));
            });
        }

        if (elements.registerForm) {
            elements.registerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                App.handleRegister(new FormData(elements.registerForm));
            });
        }

        if (elements.loginForm) {
            elements.loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                App.handleLogin(new FormData(elements.loginForm));
            });
        }

        if (elements.createRoomForm) {
            elements.createRoomForm.addEventListener('submit', (e) => {
                e.preventDefault();
                App.handleCreateRoom(new FormData(elements.createRoomForm));
            });
        }

        if (elements.reportForm) {
            elements.reportForm.addEventListener('submit', (e) => {
                e.preventDefault();
                App.handleReport(new FormData(elements.reportForm));
            });
        }

        // Chat
        if (elements.sendBtn) {
            elements.sendBtn.addEventListener('click', () => {
                sendMessage();
            });
        }

        if (elements.messageInput) {
            elements.messageInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }

                if (e.key === 'Enter' && e.shiftKey) {
                    // Allow shift+enter for new line
                    return;
                }

                // Send typing indicator
                if (currentRoom) {
                    App.sendTypingIndicator(currentRoom.id);
                }
            });

            elements.messageInput.addEventListener('blur', () => {
                if (currentRoom) {
                    App.stopTypingIndicator(currentRoom.id);
                }
            });
        }

        // Account
        if (elements.logoutBtn) {
            elements.logoutBtn.addEventListener('click', () => {
                App.handleLogout();
            });
        }

        // Theme toggle
        if (elements.themeToggle) {
            elements.themeToggle.addEventListener('click', () => {
                toggleTheme();
            });
        }

        // Modal close buttons
        document.querySelectorAll('.close').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const modal = e.target.closest('.modal');
                if (modal) {
                    closeModal(modal);
                }
            });
        });

        // Click outside modal to close
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeModal(modal);
                }
            });
        });

        // Create room button
        if (elements.createRoomBtn) {
            elements.createRoomBtn.addEventListener('click', () => {
                openModal(elements.createRoomModal);
            });
        }
    }

    /**
     * Switch authentication tab
     * @param {string} tab - Tab name ('anonymous', 'register', 'login')
     */
    function switchTab(tab) {
        // Hide all tabs
        document.querySelectorAll('.auth-tab').forEach(t => {
            t.classList.remove('active');
        });
        document.querySelectorAll('.tab-content').forEach(t => {
            t.classList.add('hidden');
        });

        // Show selected tab
        const tabBtn = document.getElementById(`${tab}-tab`);
        const tabContent = document.getElementById(`${tab}-content`);

        if (tabBtn) tabBtn.classList.add('active');
        if (tabContent) tabContent.classList.remove('hidden');
    }

    /**
     * Send a message
     */
    function sendMessage() {
        if (!currentRoom) {
            showToast('Please select a room first', 'warning');
            return;
        }

        const messageText = elements.messageInput.value.trim();
        if (!messageText) return;

        // Clear input
        elements.messageInput.value = '';
        elements.messageInput.style.height = 'auto';

        // Send through app
        App.sendMessage(messageText, currentRoom.id);
    }

    /**
     * Add message to chat
     * @param {Object} message - Message object
     * @param {boolean} isOwn - Is own message
     */
    function addMessage(message, isOwn = false) {
        if (!elements.messagesContainer) return;

        const messageEl = document.createElement('div');
        messageEl.className = `message ${isOwn ? 'own' : ''}`;

        const initials = (message.author || 'U').substring(0, 2).toUpperCase();

        messageEl.innerHTML = `
            <div class="message-avatar">${initials}</div>
            <div class="message-bubble">
                <div class="message-header">
                    <span class="message-author">${escapeHtml(message.author)}</span>
                    <span class="message-time">${formatTime(new Date(message.timestamp))}</span>
                </div>
                <div class="message-content">${escapeHtml(message.content)}</div>
            </div>
        `;

        elements.messagesContainer.appendChild(messageEl);
        scrollToBottom();
    }

    /**
     * Clear messages
     */
    function clearMessages() {
        if (elements.messagesContainer) {
            elements.messagesContainer.innerHTML = '<div class="messages-empty">No messages yet. Start the conversation!</div>';
        }
    }

    /**
     * Load rooms list
     * @param {Array} rooms - Rooms array
     */
    function loadRooms(rooms) {
        if (!elements.roomsList) return;

        elements.roomsList.innerHTML = '';

        rooms.forEach(room => {
            const roomEl = document.createElement('button');
            roomEl.className = 'room-item';
            roomEl.textContent = room.name;
            roomEl.addEventListener('click', () => {
                selectRoom(room);
                App.selectRoom(room);
            });

            elements.roomsList.appendChild(roomEl);
        });
    }

    /**
     * Select a room in UI
     * @param {Object} room - Room object
     */
    function selectRoom(room) {
        currentRoom = room;

        // Update active state
        document.querySelectorAll('.room-item').forEach(item => {
            item.classList.remove('active');
        });
        event.target.classList.add('active');

        // Update room info
        if (elements.roomInfo) {
            elements.roomInfo.innerHTML = `
                <h2>${escapeHtml(room.name)}</h2>
                <div class="user-count"><span id="room-user-count">0</span> online</div>
            `;
        }

        // Clear messages
        clearMessages();

        // Load room messages
        App.loadRoomMessages(room.id);
    }

    /**
     * Load online users
     * @param {Array} users - Users array
     */
    function loadOnlineUsers(users) {
        if (!elements.usersList) return;

        elements.usersList.innerHTML = '';

        users.forEach(user => {
            const userEl = document.createElement('button');
            userEl.className = 'user-item';
            userEl.textContent = user.username;
            userEl.addEventListener('click', () => {
                App.selectUser(user);
            });

            elements.usersList.appendChild(userEl);
        });
    }

    /**
     * Open modal
     * @param {HTMLElement} modal - Modal element
     */
    function openModal(modal) {
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    /**
     * Close modal
     * @param {HTMLElement} modal - Modal element
     */
    function closeModal(modal) {
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    /**
     * Show loading spinner
     */
    function showLoading() {
        if (elements.loadingModal) {
            elements.loadingModal.classList.remove('hidden');
        }
    }

    /**
     * Hide loading spinner
     */
    function hideLoading() {
        if (elements.loadingModal) {
            elements.loadingModal.classList.add('hidden');
        }
    }

    /**
     * Show/hide authentication section
     * @param {boolean} show - Show or hide
     */
    function showAuthSection(show) {
        if (elements.authSection) {
            elements.authSection.classList.toggle('hidden', !show);
        }
    }

    /**
     * Show/hide chat section
     * @param {boolean} show - Show or hide
     */
    function showChatSection(show) {
        if (elements.chatSection) {
            elements.chatSection.classList.toggle('hidden', !show);
        }
    }

    /**
     * Show toast notification
     * @param {string} message - Message text
     * @param {string} type - Toast type ('info', 'success', 'error', 'warning')
     */
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;

        if (elements.toastContainer) {
            elements.toastContainer.appendChild(toast);

            // Auto remove after 4 seconds
            setTimeout(() => {
                toast.remove();
            }, 4000);
        }
    }

    /**
     * Toggle dark/light theme
     */
    function toggleTheme() {
        const isDark = document.body.classList.toggle('dark-mode');
        localStorage.setItem('chatopia_theme', isDark ? 'dark' : 'light');
    }

    /**
     * Load theme preference
     */
    function loadTheme() {
        const theme = localStorage.getItem('chatopia_theme') || 'light';
        if (theme === 'dark') {
            document.body.classList.add('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
        }
    }

    /**
     * Scroll messages to bottom
     */
    function scrollToBottom() {
        if (elements.messagesContainer) {
            elements.messagesContainer.scrollTop = elements.messagesContainer.scrollHeight;
        }
    }

    /**
     * Escape HTML to prevent XSS
     * @param {string} text - Text to escape
     * @returns {string} Escaped text
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Format timestamp
     * @param {Date} date - Date object
     * @returns {string} Formatted time
     */
    function formatTime(date) {
        const now = new Date();
        const diff = now - date;

        if (diff < 60000) return 'just now';
        if (diff < 3600000) return Math.floor(diff / 60000) + 'm ago';
        if (diff < 86400000) return Math.floor(diff / 3600000) + 'h ago';

        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }

    /**
     * Clear form
     * @param {HTMLFormElement} form - Form element
     */
    function clearForm(form) {
        if (form) {
            form.reset();
        }
    }

    /**
     * Update user info in header
     * @param {Object} user - User object
     */
    function updateUserInfo(user) {
        currentUser = user;
        // Could update header with user info here
    }

    /**
     * Add typing indicator
     * @param {string} username - Username
     */
    function showTypingIndicator(username) {
        const existing = document.querySelector(`[data-typing="${username}"]`);
        if (existing) return;

        const indicator = document.createElement('div');
        indicator.className = 'typing-indicator';
        indicator.setAttribute('data-typing', username);
        indicator.innerHTML = `
            <small>${escapeHtml(username)} is typing</small>
            <span></span><span></span><span></span>
        `;

        if (elements.messagesContainer) {
            elements.messagesContainer.appendChild(indicator);
            scrollToBottom();
        }
    }

    /**
     * Remove typing indicator
     * @param {string} username - Username
     */
    function hideTypingIndicator(username) {
        const indicator = document.querySelector(`[data-typing="${username}"]`);
        if (indicator) {
            indicator.remove();
        }
    }

    // Public API
    return {
        init,
        openModal,
        closeModal,
        showLoading,
        hideLoading,
        showAuthSection,
        showChatSection,
        showToast,
        addMessage,
        clearMessages,
        loadRooms,
        selectRoom,
        loadOnlineUsers,
        scrollToBottom,
        toggleTheme,
        clearForm,
        updateUserInfo,
        showTypingIndicator,
        hideTypingIndicator,
        escapeHtml,
        formatTime,
        elements
    };
})();

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = UI;
}
