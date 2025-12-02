/**
 * Chatopia - Chat Module
 * Core chat functionality and message handling
 */

const Chat = (() => {
    let currentRoom = null;
    let currentUser = null;
    let messageHistory = {};
    let typingUsers = new Set();

    /**
     * Initialize chat module
     * @param {Object} user - Current user
     */
    function init(user) {
        currentUser = user;
        messageHistory = {};
        setupWebSocketListeners();
    }

    /**
     * Setup WebSocket event listeners
     */
    function setupWebSocketListeners() {
        WebSocketClient.on('onMessage', handleIncomingMessage);
        WebSocketClient.on('onTyping', handleTypingIndicator);
        WebSocketClient.on('onStopTyping', handleStopTypingIndicator);
        WebSocketClient.on('onUserJoined', handleUserJoined);
        WebSocketClient.on('onUserLeft', handleUserLeft);
        WebSocketClient.on('onRoomUsers', handleRoomUsers);
    }

    /**
     * Select a room
     * @param {number} roomId - Room ID
     * @param {string} roomName - Room name
     */
    async function selectRoom(roomId, roomName) {
        // Leave previous room
        if (currentRoom) {
            WebSocketClient.leaveRoom(currentRoom.id);
        }

        currentRoom = { id: roomId, name: roomName };

        // Join new room
        WebSocketClient.joinRoom(roomId);

        // Load message history
        await loadMessages(roomId);

        // Get room users
        WebSocketClient.getRoomUsers(roomId);
    }

    /**
     * Load messages from a room
     * @param {number} roomId - Room ID
     */
    async function loadMessages(roomId) {
        try {
            UI.showLoading();
            const messages = await API.getRoomMessages(roomId, 50, 0);

            // Store in history
            messageHistory[roomId] = messages;

            // Clear and display
            UI.clearMessages();
            messages.forEach(msg => {
                displayMessage(msg);
            });

            UI.scrollToBottom();
        } catch (error) {
            console.error('Failed to load messages:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Send a message
     * @param {string} messageText - Message text
     * @param {number} roomId - Room ID
     */
    async function sendMessage(messageText, roomId) {
        if (!messageText.trim()) return;

        try {
            // Encrypt message
            let encryptedMessage = messageText;

            // For now, send unencrypted (E2EE to be implemented)
            // TODO: Implement E2EE encryption once key exchange is complete
            // const recipientKey = await getRecipientPublicKey();
            // const encrypted = await Crypto.encryptMessage(messageText, recipientKey);
            // encryptedMessage = JSON.stringify(encrypted);

            // Send through API
            const result = await API.sendRoomMessage(roomId, encryptedMessage);

            // Send through WebSocket for real-time delivery
            WebSocketClient.sendMessage({
                room_id: roomId,
                user_id: currentUser.id,
                message: encryptedMessage,
                timestamp: new Date().toISOString()
            });

            // Stop typing indicator
            WebSocketClient.stopTyping(roomId);
        } catch (error) {
            console.error('Failed to send message:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        }
    }

    /**
     * Handle incoming message from WebSocket
     * @param {Object} data - Message data
     */
    function handleIncomingMessage(data) {
        const message = data.message;

        // Decrypt if needed
        // TODO: Decrypt encrypted messages
        // const decrypted = await Crypto.decryptMessage(JSON.parse(message), senderPublicKey);

        const displayData = {
            author: message.author || message.username || 'Unknown',
            content: message.message,
            timestamp: message.timestamp || new Date().toISOString(),
            id: message.id
        };

        displayMessage(displayData);

        // Add to history
        if (currentRoom && messageHistory[currentRoom.id]) {
            messageHistory[currentRoom.id].push(displayData);
        }

        UI.scrollToBottom();
    }

    /**
     * Display a message in the UI
     * @param {Object} message - Message object
     */
    function displayMessage(message) {
        const isOwn = message.author === currentUser.username;
        UI.addMessage(message, isOwn);
    }

    /**
     * Handle typing indicator
     * @param {Object} data - Typing data with username
     */
    function handleTypingIndicator(data) {
        const { username } = data;

        if (username !== currentUser.username && !typingUsers.has(username)) {
            typingUsers.add(username);
            UI.showTypingIndicator(username);
        }
    }

    /**
     * Handle stop typing indicator
     * @param {Object} data - Stop typing data with username
     */
    function handleStopTypingIndicator(data) {
        const { username } = data;
        typingUsers.delete(username);
        UI.hideTypingIndicator(username);
    }

    /**
     * Handle user joined room
     * @param {Object} data - Join data
     */
    function handleUserJoined(data) {
        const { username } = data;
        if (username !== currentUser.username) {
            UI.showToast(`${username} joined the room`, 'info');
        }
    }

    /**
     * Handle user left room
     * @param {Object} data - Leave data
     */
    function handleUserLeft(data) {
        const { username } = data;
        if (username !== currentUser.username) {
            UI.showToast(`${username} left the room`, 'info');
        }
    }

    /**
     * Handle room users list
     * @param {Object} data - Users data
     */
    function handleRoomUsers(data) {
        const { users, room_id } = data;
        if (room_id === currentRoom?.id) {
            const userCount = document.getElementById('room-user-count');
            if (userCount) {
                userCount.textContent = users.length;
            }
        }
    }

    /**
     * Send typing indicator
     * @param {number} roomId - Room ID
     */
    function sendTypingIndicator(roomId) {
        WebSocketClient.sendTyping(roomId);
    }

    /**
     * Stop typing indicator
     * @param {number} roomId - Room ID
     */
    function stopTypingIndicator(roomId) {
        WebSocketClient.stopTyping(roomId);
    }

    /**
     * Report a user
     * @param {number} reportedUserId - Reported user ID
     * @param {string} category - Report category
     * @param {string} description - Report description
     */
    async function reportUser(reportedUserId, category, description) {
        try {
            await API.reportUser({
                reported_user_id: reportedUserId,
                category,
                description
            });

            UI.showToast('User reported successfully', 'success');
            UI.closeModal(UI.elements.reportModal);
            UI.clearForm(UI.elements.reportForm);
        } catch (error) {
            console.error('Failed to report user:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        }
    }

    /**
     * Get message history for room
     * @param {number} roomId - Room ID
     * @returns {Array} Messages array
     */
    function getMessageHistory(roomId) {
        return messageHistory[roomId] || [];
    }

    /**
     * Clear message history
     * @param {number} roomId - Room ID (optional - clears all if not provided)
     */
    function clearMessageHistory(roomId) {
        if (roomId) {
            delete messageHistory[roomId];
        } else {
            messageHistory = {};
        }
    }

    /**
     * Get current room
     * @returns {Object} Current room object
     */
    function getCurrentRoom() {
        return currentRoom;
    }

    /**
     * Get current user
     * @returns {Object} Current user object
     */
    function getCurrentUser() {
        return currentUser;
    }

    // Public API
    return {
        init,
        selectRoom,
        loadMessages,
        sendMessage,
        sendTypingIndicator,
        stopTypingIndicator,
        reportUser,
        getMessageHistory,
        clearMessageHistory,
        getCurrentRoom,
        getCurrentUser,
        displayMessage
    };
})();

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = Chat;
}
