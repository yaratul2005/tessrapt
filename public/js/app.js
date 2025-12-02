/**
 * Chatopia - Main Application Module
 * Orchestrates all components and manages application state
 */

const App = (() => {
    let currentUser = null;
    let isInitialized = false;

    /**
     * Initialize the application
     */
    async function init() {
        try {
            // Initialize UI
            UI.init();

            // Check if user is already logged in
            const isAuthenticated = await API.isAuthenticated();

            if (isAuthenticated) {
                await loadUserSession();
            } else {
                showAuthScreen();
            }

            isInitialized = true;
        } catch (error) {
            console.error('App initialization failed:', error);
            UI.showToast('Failed to initialize application', 'error');
        }
    }

    /**
     * Load existing user session
     */
    async function loadUserSession() {
        try {
            UI.showLoading();

            // Get current user
            const user = await API.getCurrentUser();
            currentUser = user;

            // Initialize crypto
            const publicKeyJwk = await Crypto.initialize();

            // Upload public key to server (for E2EE)
            // TODO: Send public key to server for storage

            // Initialize chat
            Chat.init(user);

            // Connect to WebSocket
            await WebSocketClient.connect(user.username);

            // Load rooms
            await loadRooms();

            // Show chat screen
            showChatScreen();

            UI.updateUserInfo(user);
            UI.showToast(`Welcome back, ${user.username}!`, 'success');
        } catch (error) {
            console.error('Failed to load session:', error);

            // If session is invalid, show auth screen
            if (error.message.includes('401') || error.message.includes('Unauthorized')) {
                showAuthScreen();
            } else {
                UI.showToast(API.getErrorMessage(error), 'error');
            }
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Handle anonymous login
     * @param {FormData} formData - Form data
     */
    async function handleAnonymousLogin(formData) {
        try {
            UI.showLoading();

            const username = formData.get('username');
            const age = parseInt(formData.get('age'), 10);

            // Validate inputs
            if (!username || username.length < 3 || username.length > 50) {
                UI.showToast('Username must be 3-50 characters', 'error');
                return;
            }

            if (!age || age < 13 || age > 120) {
                UI.showToast('Age must be between 13 and 120', 'error');
                return;
            }

            // Send login request
            const user = await API.anonymousLogin(username, age);
            currentUser = user;

            // Initialize crypto
            const publicKeyJwk = await Crypto.initialize();

            // Initialize chat
            Chat.init(user);

            // Connect to WebSocket
            await WebSocketClient.connect(user.username);

            // Load rooms
            await loadRooms();

            // Show chat screen
            showChatScreen();

            UI.updateUserInfo(user);
            UI.showToast(`Welcome, ${user.username}!`, 'success');
        } catch (error) {
            console.error('Anonymous login failed:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Handle user registration
     * @param {FormData} formData - Form data
     */
    async function handleRegister(formData) {
        try {
            UI.showLoading();

            const email = formData.get('email');
            const username = formData.get('username');
            const password = formData.get('password');
            const passwordConfirm = formData.get('password_confirm');
            const age = parseInt(formData.get('age'), 10);

            // Validate inputs
            if (!email || !email.includes('@')) {
                UI.showToast('Please enter a valid email', 'error');
                return;
            }

            if (!username || username.length < 3 || username.length > 50) {
                UI.showToast('Username must be 3-50 characters', 'error');
                return;
            }

            if (password !== passwordConfirm) {
                UI.showToast('Passwords do not match', 'error');
                return;
            }

            if (!password || password.length < 8) {
                UI.showToast('Password must be at least 8 characters', 'error');
                return;
            }

            if (!age || age < 13 || age > 120) {
                UI.showToast('Age must be between 13 and 120', 'error');
                return;
            }

            // Send registration request
            const user = await API.register({
                email,
                username,
                password,
                age
            });

            currentUser = user;

            // Initialize crypto
            const publicKeyJwk = await Crypto.initialize();

            // Initialize chat
            Chat.init(user);

            // Connect to WebSocket
            await WebSocketClient.connect(user.username);

            // Load rooms
            await loadRooms();

            // Show chat screen
            showChatScreen();

            UI.updateUserInfo(user);
            UI.showToast(`Welcome, ${user.username}! Your account has been created.`, 'success');
        } catch (error) {
            console.error('Registration failed:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Handle login
     * @param {FormData} formData - Form data
     */
    async function handleLogin(formData) {
        try {
            UI.showLoading();

            const email = formData.get('email');
            const password = formData.get('password');

            // Validate inputs
            if (!email || !password) {
                UI.showToast('Please enter email and password', 'error');
                return;
            }

            // Send login request
            const user = await API.login(email, password);
            currentUser = user;

            // Initialize crypto
            const publicKeyJwk = await Crypto.initialize();

            // Initialize chat
            Chat.init(user);

            // Connect to WebSocket
            await WebSocketClient.connect(user.username);

            // Load rooms
            await loadRooms();

            // Show chat screen
            showChatScreen();

            UI.updateUserInfo(user);
            UI.showToast(`Welcome back, ${user.username}!`, 'success');
        } catch (error) {
            console.error('Login failed:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Handle logout
     */
    async function handleLogout() {
        try {
            UI.showLoading();

            // Disconnect WebSocket
            WebSocketClient.disconnect();

            // Clear crypto keys
            Crypto.clearKeys();

            // Send logout request
            await API.logout();

            // Reset state
            currentUser = null;
            Chat.clearMessageHistory();

            // Show auth screen
            showAuthScreen();

            UI.showToast('You have been logged out', 'success');
        } catch (error) {
            console.error('Logout failed:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Load rooms
     */
    async function loadRooms() {
        try {
            const rooms = await API.getRooms(20, 0);
            UI.loadRooms(rooms);

            // Get online users
            WebSocketClient.getOnlineUsers();
        } catch (error) {
            console.error('Failed to load rooms:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        }
    }

    /**
     * Select a room
     * @param {Object} room - Room object
     */
    async function selectRoom(room) {
        try {
            Chat.selectRoom(room.id, room.name);
        } catch (error) {
            console.error('Failed to select room:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        }
    }

    /**
     * Select a user (DM)
     * @param {Object} user - User object
     */
    async function selectUser(user) {
        UI.showToast('Direct messaging coming soon', 'info');
        // TODO: Implement direct messaging
    }

    /**
     * Load room messages
     * @param {number} roomId - Room ID
     */
    async function loadRoomMessages(roomId) {
        try {
            Chat.loadMessages(roomId);
        } catch (error) {
            console.error('Failed to load messages:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        }
    }

    /**
     * Send a message
     * @param {string} messageText - Message text
     * @param {number} roomId - Room ID
     */
    async function sendMessage(messageText, roomId) {
        try {
            Chat.sendMessage(messageText, roomId);
        } catch (error) {
            console.error('Failed to send message:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        }
    }

    /**
     * Send typing indicator
     * @param {number} roomId - Room ID
     */
    function sendTypingIndicator(roomId) {
        Chat.sendTypingIndicator(roomId);
    }

    /**
     * Stop typing indicator
     * @param {number} roomId - Room ID
     */
    function stopTypingIndicator(roomId) {
        Chat.stopTypingIndicator(roomId);
    }

    /**
     * Handle create room
     * @param {FormData} formData - Form data
     */
    async function handleCreateRoom(formData) {
        try {
            UI.showLoading();

            const name = formData.get('room_name');
            const isPrivate = formData.get('is_private') === 'on';

            if (!name || name.length < 3) {
                UI.showToast('Room name must be at least 3 characters', 'error');
                return;
            }

            const room = await API.createRoom({
                name,
                is_private: isPrivate ? 1 : 0
            });

            UI.showToast(`Room "${name}" created successfully`, 'success');
            UI.closeModal(UI.elements.createRoomModal);
            UI.clearForm(UI.elements.createRoomForm);

            // Reload rooms
            await loadRooms();
        } catch (error) {
            console.error('Failed to create room:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Handle report
     * @param {FormData} formData - Form data
     */
    async function handleReport(formData) {
        try {
            UI.showLoading();

            const reportedUserId = formData.get('reported_user_id');
            const category = formData.get('category');
            const description = formData.get('description');

            if (!reportedUserId || !category || !description) {
                UI.showToast('Please fill in all fields', 'error');
                return;
            }

            Chat.reportUser(parseInt(reportedUserId, 10), category, description);
        } catch (error) {
            console.error('Failed to submit report:', error);
            UI.showToast(API.getErrorMessage(error), 'error');
        } finally {
            UI.hideLoading();
        }
    }

    /**
     * Show authentication screen
     */
    function showAuthScreen() {
        UI.showAuthSection(true);
        UI.showChatSection(false);
        UI.switchTab('anonymous');
    }

    /**
     * Show chat screen
     */
    function showChatScreen() {
        UI.showAuthSection(false);
        UI.showChatSection(true);
    }

    /**
     * Get current user
     * @returns {Object} Current user object
     */
    function getCurrentUser() {
        return currentUser;
    }

    /**
     * Check if user is authenticated
     * @returns {boolean} Authentication status
     */
    function isAuthenticated() {
        return currentUser !== null;
    }

    // Public API
    return {
        init,
        handleAnonymousLogin,
        handleRegister,
        handleLogin,
        handleLogout,
        selectRoom,
        selectUser,
        loadRoomMessages,
        sendMessage,
        sendTypingIndicator,
        stopTypingIndicator,
        handleCreateRoom,
        handleReport,
        getCurrentUser,
        isAuthenticated
    };
})();

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        App.init();
    });
} else {
    App.init();
}
