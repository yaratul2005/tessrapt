/**
 * Chatopia - WebSocket Module
 * Real-time bidirectional communication with the server
 * Handles connection, reconnection, and message routing
 */

const WebSocketClient = (() => {
    let ws = null;
    let reconnectAttempts = 0;
    const MAX_RECONNECT_ATTEMPTS = 5;
    const RECONNECT_DELAY = 3000; // 3 seconds
    const HEARTBEAT_INTERVAL = 30000; // 30 seconds
    let heartbeatTimer = null;

    const eventHandlers = {
        onConnect: [],
        onDisconnect: [],
        onError: [],
        onTyping: [],
        onStopTyping: [],
        onUserJoined: [],
        onUserLeft: [],
        onMessage: [],
        onOnlineUsers: [],
        onRoomUsers: []
    };

    /**
     * Connect to WebSocket server
     * @param {string} username - Current username
     * @returns {Promise<void>}
     */
    async function connect(username) {
        return new Promise((resolve, reject) => {
            try {
                // Determine WebSocket URL based on current location
                const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
                const host = window.location.hostname;
                const wsUrl = `${protocol}//${host}:2346`;

                ws = new WebSocket(wsUrl);

                ws.onopen = () => {
                    console.log('WebSocket connected');
                    reconnectAttempts = 0;

                    // Authenticate
                    send('authenticate', {
                        username: username
                    });

                    // Start heartbeat
                    startHeartbeat();

                    // Emit connect event
                    emit('onConnect', { connected: true });

                    resolve();
                };

                ws.onmessage = (event) => {
                    handleMessage(event.data);
                };

                ws.onerror = (error) => {
                    console.error('WebSocket error:', error);
                    emit('onError', { error: error.message });
                    reject(error);
                };

                ws.onclose = () => {
                    console.log('WebSocket disconnected');
                    stopHeartbeat();
                    emit('onDisconnect', { connected: false });
                    attemptReconnect(username);
                };
            } catch (error) {
                console.error('Failed to connect WebSocket:', error);
                reject(error);
            }
        });
    }

    /**
     * Handle incoming WebSocket messages
     * @param {string} data - Message data
     */
    function handleMessage(data) {
        try {
            const message = JSON.parse(data);
            const { action, payload } = message;

            switch (action) {
                case 'authenticate_response':
                    console.log('Authenticated with WebSocket server');
                    break;

                case 'join_room_response':
                    emit('onUserJoined', payload);
                    break;

                case 'leave_room_response':
                    emit('onUserLeft', payload);
                    break;

                case 'send_message_response':
                    emit('onMessage', payload);
                    break;

                case 'typing':
                    emit('onTyping', payload);
                    break;

                case 'stop_typing':
                    emit('onStopTyping', payload);
                    break;

                case 'get_online_users_response':
                    emit('onOnlineUsers', payload);
                    break;

                case 'get_room_users_response':
                    emit('onRoomUsers', payload);
                    break;

                case 'error':
                    console.error('WebSocket server error:', payload.message);
                    emit('onError', payload);
                    break;

                default:
                    console.warn('Unknown WebSocket action:', action);
            }
        } catch (error) {
            console.error('Failed to handle WebSocket message:', error);
        }
    }

    /**
     * Send a message through WebSocket
     * @param {string} action - Action type
     * @param {Object} payload - Message payload
     */
    function send(action, payload = {}) {
        if (!ws || ws.readyState !== WebSocket.OPEN) {
            console.warn('WebSocket not connected');
            return false;
        }

        try {
            const message = {
                action,
                payload
            };
            ws.send(JSON.stringify(message));
            return true;
        } catch (error) {
            console.error('Failed to send WebSocket message:', error);
            return false;
        }
    }

    /**
     * Join a chat room
     * @param {number} roomId - Room ID
     */
    function joinRoom(roomId) {
        send('join_room', { room_id: roomId });
    }

    /**
     * Leave a chat room
     * @param {number} roomId - Room ID
     */
    function leaveRoom(roomId) {
        send('leave_room', { room_id: roomId });
    }

    /**
     * Send a message
     * @param {Object} messageData - Message object with room_id, user_id, message
     */
    function sendMessage(messageData) {
        send('send_message', messageData);
    }

    /**
     * Send typing indicator
     * @param {number} roomId - Room ID
     */
    function sendTyping(roomId) {
        send('typing', { room_id: roomId });
    }

    /**
     * Send stop typing indicator
     * @param {number} roomId - Room ID
     */
    function stopTyping(roomId) {
        send('stop_typing', { room_id: roomId });
    }

    /**
     * Request list of online users
     */
    function getOnlineUsers() {
        send('get_online_users', {});
    }

    /**
     * Request list of users in a room
     * @param {number} roomId - Room ID
     */
    function getRoomUsers(roomId) {
        send('get_room_users', { room_id: roomId });
    }

    /**
     * Register event handler
     * @param {string} event - Event name
     * @param {Function} handler - Handler function
     */
    function on(event, handler) {
        if (eventHandlers[event]) {
            eventHandlers[event].push(handler);
        } else {
            console.warn(`Unknown event: ${event}`);
        }
    }

    /**
     * Unregister event handler
     * @param {string} event - Event name
     * @param {Function} handler - Handler to remove
     */
    function off(event, handler) {
        if (eventHandlers[event]) {
            eventHandlers[event] = eventHandlers[event].filter(h => h !== handler);
        }
    }

    /**
     * Emit event to all registered handlers
     * @param {string} event - Event name
     * @param {Object} data - Event data
     */
    function emit(event, data) {
        if (eventHandlers[event]) {
            eventHandlers[event].forEach(handler => {
                try {
                    handler(data);
                } catch (error) {
                    console.error(`Error in ${event} handler:`, error);
                }
            });
        }
    }

    /**
     * Start heartbeat to keep connection alive
     */
    function startHeartbeat() {
        stopHeartbeat();
        heartbeatTimer = setInterval(() => {
            if (ws && ws.readyState === WebSocket.OPEN) {
                send('ping', {});
            }
        }, HEARTBEAT_INTERVAL);
    }

    /**
     * Stop heartbeat
     */
    function stopHeartbeat() {
        if (heartbeatTimer) {
            clearInterval(heartbeatTimer);
            heartbeatTimer = null;
        }
    }

    /**
     * Attempt to reconnect after disconnection
     * @param {string} username - Username to reconnect with
     */
    function attemptReconnect(username) {
        if (reconnectAttempts < MAX_RECONNECT_ATTEMPTS) {
            reconnectAttempts++;
            const delay = RECONNECT_DELAY * reconnectAttempts;
            console.log(`Attempting to reconnect in ${delay}ms (attempt ${reconnectAttempts}/${MAX_RECONNECT_ATTEMPTS})`);

            setTimeout(() => {
                connect(username).catch(error => {
                    console.error('Reconnection failed:', error);
                });
            }, delay);
        } else {
            console.error('Max reconnection attempts reached');
            emit('onError', {
                error: 'Connection lost. Please refresh the page to reconnect.'
            });
        }
    }

    /**
     * Disconnect from WebSocket
     */
    function disconnect() {
        stopHeartbeat();
        if (ws) {
            ws.close();
            ws = null;
        }
        reconnectAttempts = 0;
    }

    /**
     * Check if connected
     * @returns {boolean} Connection status
     */
    function isConnected() {
        return ws && ws.readyState === WebSocket.OPEN;
    }

    /**
     * Get WebSocket ready state
     * @returns {number} Ready state
     */
    function getReadyState() {
        return ws ? ws.readyState : -1;
    }

    // Public API
    return {
        connect,
        disconnect,
        send,
        joinRoom,
        leaveRoom,
        sendMessage,
        sendTyping,
        stopTyping,
        getOnlineUsers,
        getRoomUsers,
        on,
        off,
        isConnected,
        getReadyState,
        
        // Constants
        READY_STATES: {
            CONNECTING: 0,
            OPEN: 1,
            CLOSING: 2,
            CLOSED: 3
        }
    };
})();

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = WebSocketClient;
}
