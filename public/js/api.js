/**
 * Chatopia - API Module
 * HTTP client for communicating with the backend API
 * All endpoints return JSON with format: { success: boolean, message: string, data: any }
 */

const API = (() => {
    const BASE_URL = '/api';
    const TIMEOUT = 30000; // 30 seconds

    /**
     * Make an HTTP request
     * @param {string} endpoint - API endpoint path
     * @param {Object} options - Request options
     * @returns {Promise<Object>} Response data
     */
    async function request(endpoint, options = {}) {
        const {
            method = 'GET',
            body = null,
            headers = {}
        } = options;

        const url = `${BASE_URL}${endpoint}`;
        const config = {
            method,
            headers: {
                'Content-Type': 'application/json',
                ...headers
            },
            credentials: 'include' // Include cookies for session management
        };

        if (body) {
            config.body = JSON.stringify(body);
        }

        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), TIMEOUT);

            const response = await fetch(url, {
                ...config,
                signal: controller.signal
            });

            clearTimeout(timeoutId);

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'API request failed');
            }

            return data.data;
        } catch (error) {
            if (error.name === 'AbortError') {
                throw new Error('Request timeout');
            }
            console.error(`API Error (${method} ${endpoint}):`, error);
            throw error;
        }
    }

    // ===== AUTHENTICATION ENDPOINTS =====

    /**
     * Login as anonymous user
     * @param {string} username - Username (3-50 chars)
     * @param {number} age - User age (13-120)
     * @returns {Promise<Object>} User data
     */
    async function anonymousLogin(username, age) {
        return request('/auth/anonymous-login', {
            method: 'POST',
            body: { username, age }
        });
    }

    /**
     * Register new account
     * @param {Object} data - Registration data
     * @returns {Promise<Object>} User data
     */
    async function register(data) {
        return request('/auth/register', {
            method: 'POST',
            body: data
        });
    }

    /**
     * Login with email and password
     * @param {string} email - User email
     * @param {string} password - User password
     * @returns {Promise<Object>} User data
     */
    async function login(email, password) {
        return request('/auth/login', {
            method: 'POST',
            body: { email, password }
        });
    }

    /**
     * Logout current user
     * @returns {Promise<Object>} Logout confirmation
     */
    async function logout() {
        return request('/auth/logout', {
            method: 'POST'
        });
    }

    /**
     * Get current user data
     * @returns {Promise<Object>} User data
     */
    async function getCurrentUser() {
        return request('/auth/user', {
            method: 'GET'
        });
    }

    // ===== CHAT ENDPOINTS =====

    /**
     * Get list of chat rooms
     * @param {number} limit - Number of rooms to fetch
     * @param {number} offset - Number of rooms to skip
     * @returns {Promise<Array>} List of rooms
     */
    async function getRooms(limit = 20, offset = 0) {
        return request(`/chat/rooms?limit=${limit}&offset=${offset}`, {
            method: 'GET'
        });
    }

    /**
     * Create a new chat room
     * @param {Object} data - Room data
     * @returns {Promise<Object>} Created room
     */
    async function createRoom(data) {
        return request('/chat/create', {
            method: 'POST',
            body: data
        });
    }

    /**
     * Get messages from a room
     * @param {number} roomId - Room ID
     * @param {number} limit - Number of messages
     * @param {number} offset - Skip count
     * @returns {Promise<Array>} Messages array
     */
    async function getRoomMessages(roomId, limit = 50, offset = 0) {
        return request(`/chat/messages?room_id=${roomId}&limit=${limit}&offset=${offset}`, {
            method: 'GET'
        });
    }

    /**
     * Send message to a room
     * @param {number} roomId - Room ID
     * @param {string} message - Message text (encrypted)
     * @returns {Promise<Object>} Sent message
     */
    async function sendRoomMessage(roomId, message) {
        return request('/chat/send', {
            method: 'POST',
            body: { room_id: roomId, message }
        });
    }

    /**
     * Send private message
     * @param {number} recipientId - Recipient user ID
     * @param {string} message - Message text (encrypted)
     * @returns {Promise<Object>} Sent message
     */
    async function sendPrivateMessage(recipientId, message) {
        return request('/chat/private/send', {
            method: 'POST',
            body: { recipient_id: recipientId, message }
        });
    }

    /**
     * Report a user
     * @param {Object} reportData - Report data
     * @returns {Promise<Object>} Report confirmation
     */
    async function reportUser(reportData) {
        return request('/chat/report', {
            method: 'POST',
            body: reportData
        });
    }

    // ===== PROFILE ENDPOINTS =====

    /**
     * Get user profile
     * @param {number} userId - User ID
     * @returns {Promise<Object>} User profile data
     */
    async function getProfile(userId) {
        return request(`/profile?user_id=${userId}`, {
            method: 'GET'
        });
    }

    /**
     * Update user profile
     * @param {Object} data - Profile data to update
     * @returns {Promise<Object>} Updated profile
     */
    async function updateProfile(data) {
        return request('/profile', {
            method: 'PUT',
            body: data
        });
    }

    /**
     * Upload profile picture
     * @param {File} file - Image file
     * @returns {Promise<Object>} Upload result
     */
    async function uploadProfilePicture(file) {
        const formData = new FormData();
        formData.append('picture', file);

        try {
            const response = await fetch(`${BASE_URL}/profile/picture`, {
                method: 'POST',
                body: formData,
                credentials: 'include'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Upload failed');
            }

            return data.data;
        } catch (error) {
            console.error('Profile picture upload failed:', error);
            throw error;
        }
    }

    /**
     * Search users
     * @param {string} query - Search query
     * @param {number} limit - Result limit
     * @returns {Promise<Array>} Search results
     */
    async function searchUsers(query, limit = 20) {
        return request(`/profile/search?q=${encodeURIComponent(query)}&limit=${limit}`, {
            method: 'GET'
        });
    }

    // ===== ADMIN ENDPOINTS =====

    /**
     * Get admin dashboard stats
     * @returns {Promise<Object>} Dashboard data
     */
    async function getDashboardStats() {
        return request('/admin/dashboard', {
            method: 'GET'
        });
    }

    /**
     * Get all users (admin only)
     * @param {number} limit - Result limit
     * @param {number} offset - Skip count
     * @returns {Promise<Array>} Users list
     */
    async function getUsers(limit = 50, offset = 0) {
        return request(`/admin/users?limit=${limit}&offset=${offset}`, {
            method: 'GET'
        });
    }

    /**
     * Ban a user (admin only)
     * @param {number} userId - User ID to ban
     * @param {Object} data - Ban data (reason, duration)
     * @returns {Promise<Object>} Ban confirmation
     */
    async function banUser(userId, data) {
        return request(`/admin/ban?user_id=${userId}`, {
            method: 'POST',
            body: data
        });
    }

    /**
     * Unban a user (admin only)
     * @param {number} userId - User ID to unban
     * @returns {Promise<Object>} Unban confirmation
     */
    async function unbanUser(userId) {
        return request(`/admin/unban?user_id=${userId}`, {
            method: 'POST'
        });
    }

    /**
     * Get pending reports (admin only)
     * @param {number} limit - Result limit
     * @param {number} offset - Skip count
     * @returns {Promise<Array>} Reports list
     */
    async function getPendingReports(limit = 50, offset = 0) {
        return request(`/admin/reports?limit=${limit}&offset=${offset}`, {
            method: 'GET'
        });
    }

    /**
     * Update report status (admin only)
     * @param {number} reportId - Report ID
     * @param {string} status - New status
     * @param {string} notes - Admin notes
     * @returns {Promise<Object>} Update confirmation
     */
    async function updateReportStatus(reportId, status, notes) {
        return request(`/admin/reports?report_id=${reportId}`, {
            method: 'PUT',
            body: { status, notes }
        });
    }

    /**
     * Add filtered word (admin only)
     * @param {Object} data - Word data
     * @returns {Promise<Object>} Confirmation
     */
    async function addFilteredWord(data) {
        return request('/admin/filter', {
            method: 'POST',
            body: data
        });
    }

    /**
     * Remove filtered word (admin only)
     * @param {number} wordId - Word ID
     * @returns {Promise<Object>} Confirmation
     */
    async function removeFilteredWord(wordId) {
        return request(`/admin/filter?word_id=${wordId}`, {
            method: 'DELETE'
        });
    }

    /**
     * Get site settings (admin only)
     * @returns {Promise<Object>} Settings
     */
    async function getSettings() {
        return request('/admin/settings', {
            method: 'GET'
        });
    }

    /**
     * Update site settings (admin only)
     * @param {Object} settings - Settings to update
     * @returns {Promise<Object>} Updated settings
     */
    async function updateSettings(settings) {
        return request('/admin/settings', {
            method: 'PUT',
            body: settings
        });
    }

    /**
     * Get available themes (admin only)
     * @returns {Promise<Array>} Themes list
     */
    async function getThemes() {
        return request('/admin/themes', {
            method: 'GET'
        });
    }

    /**
     * Set active theme (admin only)
     * @param {number} themeId - Theme ID
     * @returns {Promise<Object>} Confirmation
     */
    async function setActiveTheme(themeId) {
        return request('/admin/themes', {
            method: 'PUT',
            body: { theme_id: themeId }
        });
    }

    // ===== UTILITY FUNCTIONS =====

    /**
     * Check if user is authenticated
     * @returns {Promise<boolean>} Authentication status
     */
    async function isAuthenticated() {
        try {
            await getCurrentUser();
            return true;
        } catch {
            return false;
        }
    }

    /**
     * Handle API errors and show user-friendly messages
     * @param {Error} error - Error object
     * @returns {string} Error message
     */
    function getErrorMessage(error) {
        if (error.message.includes('HTTP 401')) {
            return 'Session expired. Please log in again.';
        }
        if (error.message.includes('HTTP 403')) {
            return 'You do not have permission to perform this action.';
        }
        if (error.message.includes('HTTP 404')) {
            return 'The requested resource was not found.';
        }
        if (error.message.includes('timeout')) {
            return 'Request timed out. Please check your connection.';
        }
        return error.message || 'An error occurred. Please try again.';
    }

    // Public API
    return {
        // Authentication
        anonymousLogin,
        register,
        login,
        logout,
        getCurrentUser,
        isAuthenticated,
        
        // Chat
        getRooms,
        createRoom,
        getRoomMessages,
        sendRoomMessage,
        sendPrivateMessage,
        reportUser,
        
        // Profile
        getProfile,
        updateProfile,
        uploadProfilePicture,
        searchUsers,
        
        // Admin
        getDashboardStats,
        getUsers,
        banUser,
        unbanUser,
        getPendingReports,
        updateReportStatus,
        addFilteredWord,
        removeFilteredWord,
        getSettings,
        updateSettings,
        getThemes,
        setActiveTheme,
        
        // Utilities
        getErrorMessage
    };
})();

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
}
