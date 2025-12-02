/**
 * Chatopia - Crypto Module
 * Web Crypto API wrapper for End-to-End Encryption
 * Uses AES-GCM for message encryption and ECDH for key exchange
 */

const Crypto = (() => {
    const ALGORITHM = {
        name: 'ECDH',
        namedCurve: 'P-256'
    };

    const ENCRYPTION_ALGORITHM = {
        name: 'AES-GCM',
        length: 256
    };

    let keyPair = null;
    let publicKeyJwk = null;

    /**
     * Initialize cryptography - generate or retrieve key pair
     * @returns {Promise<Object>} Public key in JWK format
     */
    async function initialize() {
        try {
            // Check if key pair exists in localStorage
            const storedKeyPair = localStorage.getItem('chatopia_keypair');
            
            if (storedKeyPair) {
                const { privateKeyJwk } = JSON.parse(storedKeyPair);
                keyPair = await importPrivateKey(privateKeyJwk);
            } else {
                // Generate new key pair
                keyPair = await window.crypto.subtle.generateKey(
                    ALGORITHM,
                    true, // extractable
                    ['deriveKey', 'deriveBits']
                );
            }

            // Export public key in JWK format
            const publicKeyJwkRaw = await window.crypto.subtle.exportKey('jwk', keyPair.publicKey);
            publicKeyJwk = publicKeyJwkRaw;

            // Store private key in localStorage (for recovery)
            const privateKeyJwk = await window.crypto.subtle.exportKey('jwk', keyPair.privateKey);
            localStorage.setItem('chatopia_keypair', JSON.stringify({
                privateKeyJwk,
                timestamp: new Date().toISOString()
            }));

            return publicKeyJwk;
        } catch (error) {
            console.error('Crypto initialization failed:', error);
            throw new Error('Failed to initialize encryption');
        }
    }

    /**
     * Import a private key from JWK format
     * @param {Object} jwk - Key in JWK format
     * @returns {Promise<CryptoKeyPair>} Imported key pair
     */
    async function importPrivateKey(jwk) {
        try {
            const privateKey = await window.crypto.subtle.importKey(
                'jwk',
                jwk,
                ALGORITHM,
                true,
                ['deriveKey', 'deriveBits']
            );

            // Regenerate public key from private key
            const publicKeyJwk = { ...jwk };
            delete publicKeyJwk.d; // Remove private key component
            publicKeyJwk.key_ops = ['deriveKey', 'deriveBits'];

            const publicKey = await window.crypto.subtle.importKey(
                'jwk',
                publicKeyJwk,
                ALGORITHM,
                true,
                []
            );

            return {
                privateKey,
                publicKey
            };
        } catch (error) {
            console.error('Failed to import private key:', error);
            throw new Error('Failed to import encryption key');
        }
    }

    /**
     * Import a public key from JWK format
     * @param {Object} jwk - Public key in JWK format
     * @returns {Promise<CryptoKey>} Imported public key
     */
    async function importPublicKey(jwk) {
        try {
            return await window.crypto.subtle.importKey(
                'jwk',
                jwk,
                ALGORITHM,
                true,
                []
            );
        } catch (error) {
            console.error('Failed to import public key:', error);
            throw new Error('Failed to import recipient\'s public key');
        }
    }

    /**
     * Derive a shared symmetric key using ECDH
     * @param {CryptoKey} recipientPublicKey - Recipient's public key
     * @returns {Promise<CryptoKey>} Derived shared key for AES-GCM
     */
    async function deriveSharedKey(recipientPublicKey) {
        try {
            return await window.crypto.subtle.deriveKey(
                {
                    name: 'ECDH',
                    public: recipientPublicKey
                },
                keyPair.privateKey,
                ENCRYPTION_ALGORITHM,
                false, // not extractable
                ['encrypt', 'decrypt']
            );
        } catch (error) {
            console.error('Failed to derive shared key:', error);
            throw new Error('Failed to derive encryption key');
        }
    }

    /**
     * Generate a random IV (Initialization Vector) for AES-GCM
     * @returns {Uint8Array} Random IV
     */
    function generateIV() {
        return window.crypto.getRandomValues(new Uint8Array(12));
    }

    /**
     * Encrypt a message for a recipient
     * @param {string} message - Message to encrypt
     * @param {Object} recipientPublicKeyJwk - Recipient's public key in JWK format
     * @returns {Promise<Object>} Encrypted data with IV and ciphertext
     */
    async function encryptMessage(message, recipientPublicKeyJwk) {
        try {
            // Import recipient's public key
            const recipientPublicKey = await importPublicKey(recipientPublicKeyJwk);

            // Derive shared symmetric key
            const sharedKey = await deriveSharedKey(recipientPublicKey);

            // Generate IV
            const iv = generateIV();

            // Encode message
            const encoder = new TextEncoder();
            const data = encoder.encode(message);

            // Encrypt
            const ciphertext = await window.crypto.subtle.encrypt(
                {
                    name: 'AES-GCM',
                    iv: iv
                },
                sharedKey,
                data
            );

            return {
                iv: arrayBufferToBase64(iv),
                ciphertext: arrayBufferToBase64(ciphertext)
            };
        } catch (error) {
            console.error('Message encryption failed:', error);
            throw new Error('Failed to encrypt message');
        }
    }

    /**
     * Decrypt a message from a sender
     * @param {Object} encryptedData - Object with iv and ciphertext (base64 strings)
     * @param {Object} senderPublicKeyJwk - Sender's public key in JWK format
     * @returns {Promise<string>} Decrypted message
     */
    async function decryptMessage(encryptedData, senderPublicKeyJwk) {
        try {
            // Import sender's public key
            const senderPublicKey = await importPublicKey(senderPublicKeyJwk);

            // Derive shared symmetric key
            const sharedKey = await deriveSharedKey(senderPublicKey);

            // Convert base64 to ArrayBuffer
            const iv = base64ToArrayBuffer(encryptedData.iv);
            const ciphertext = base64ToArrayBuffer(encryptedData.ciphertext);

            // Decrypt
            const decrypted = await window.crypto.subtle.decrypt(
                {
                    name: 'AES-GCM',
                    iv: iv
                },
                sharedKey,
                ciphertext
            );

            // Decode
            const decoder = new TextDecoder();
            return decoder.decode(decrypted);
        } catch (error) {
            console.error('Message decryption failed:', error);
            throw new Error('Failed to decrypt message');
        }
    }

    /**
     * Convert ArrayBuffer to Base64 string
     * @param {ArrayBuffer} buffer - Buffer to convert
     * @returns {string} Base64 encoded string
     */
    function arrayBufferToBase64(buffer) {
        let binary = '';
        const bytes = new Uint8Array(buffer);
        for (let i = 0; i < bytes.byteLength; i++) {
            binary += String.fromCharCode(bytes[i]);
        }
        return btoa(binary);
    }

    /**
     * Convert Base64 string to ArrayBuffer
     * @param {string} base64 - Base64 encoded string
     * @returns {ArrayBuffer} Decoded buffer
     */
    function base64ToArrayBuffer(base64) {
        const binary = atob(base64);
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return bytes.buffer;
    }

    /**
     * Hash a string using SHA-256
     * @param {string} text - Text to hash
     * @returns {Promise<string>} Hex-encoded hash
     */
    async function hashSHA256(text) {
        try {
            const encoder = new TextEncoder();
            const data = encoder.encode(text);
            const hashBuffer = await window.crypto.subtle.digest('SHA-256', data);
            return arrayBufferToHex(hashBuffer);
        } catch (error) {
            console.error('SHA-256 hashing failed:', error);
            throw new Error('Failed to hash data');
        }
    }

    /**
     * Convert ArrayBuffer to Hex string
     * @param {ArrayBuffer} buffer - Buffer to convert
     * @returns {string} Hex encoded string
     */
    function arrayBufferToHex(buffer) {
        const bytes = new Uint8Array(buffer);
        let hex = '';
        for (let i = 0; i < bytes.byteLength; i++) {
            hex += bytes[i].toString(16).padStart(2, '0');
        }
        return hex;
    }

    /**
     * Generate a random encryption key for testing
     * Used for temporary symmetric encryption
     * @returns {Promise<CryptoKey>} Random AES-256 key
     */
    async function generateRandomKey() {
        try {
            return await window.crypto.subtle.generateKey(
                ENCRYPTION_ALGORITHM,
                true,
                ['encrypt', 'decrypt']
            );
        } catch (error) {
            console.error('Random key generation failed:', error);
            throw new Error('Failed to generate random key');
        }
    }

    /**
     * Get the current public key in JWK format
     * @returns {Object} Public key JWK
     */
    function getPublicKeyJwk() {
        if (!publicKeyJwk) {
            throw new Error('Crypto not initialized');
        }
        return publicKeyJwk;
    }

    /**
     * Clear all stored cryptographic data
     * WARNING: This will disable message decryption for past messages
     */
    function clearKeys() {
        localStorage.removeItem('chatopia_keypair');
        keyPair = null;
        publicKeyJwk = null;
    }

    // Public API
    return {
        initialize,
        encryptMessage,
        decryptMessage,
        importPublicKey,
        deriveSharedKey,
        hashSHA256,
        generateRandomKey,
        getPublicKeyJwk,
        clearKeys,
        // Utility functions
        arrayBufferToBase64,
        base64ToArrayBuffer,
        arrayBufferToHex
    };
})();

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = Crypto;
}
