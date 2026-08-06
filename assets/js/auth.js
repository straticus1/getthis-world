/**
 * Authentication & Cross-Platform Integration
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Handles login, registration, OAuth, and cross-platform user management
 */

class AuthManager {
    constructor() {
        this.apiBase = '/api/endpoints';
        this.token = this.getStoredToken();
        this.user = this.getStoredUser();
        this.listeners = {};
        
        // Initialize authentication state
        this.init();
    }
    
    async init() {
        // Check if user is already authenticated
        if (this.token) {
            const isValid = await this.validateToken();
            if (!isValid) {
                this.logout();
            }
        }
        
        // Set up OAuth callback handling
        this.handleOAuthCallback();
        
        // Set up periodic token refresh
        this.setupTokenRefresh();
    }
    
    // Event system
    on(event, callback) {
        if (!this.listeners[event]) {
            this.listeners[event] = [];
        }
        this.listeners[event].push(callback);
    }
    
    emit(event, data) {
        if (this.listeners[event]) {
            this.listeners[event].forEach(callback => callback(data));
        }
    }
    
    // Authentication methods
    async login(email, password) {
        try {
            const response = await this.makeRequest('/auth.php?endpoint=login', {
                method: 'POST',
                body: JSON.stringify({ email, password })
            });
            
            if (response.success) {
                this.setAuthData(response.token, response.user);
                this.emit('login', response.user);
                return { success: true, user: response.user };
            }
            
            return { success: false, error: response.error };
            
        } catch (error) {
            console.error('Login failed:', error);
            return { success: false, error: 'Login failed' };
        }
    }
    
    async register(userData) {
        try {
            const response = await this.makeRequest('/auth.php?endpoint=register', {
                method: 'POST',
                body: JSON.stringify(userData)
            });
            
            return response;
            
        } catch (error) {
            console.error('Registration failed:', error);
            return { success: false, error: 'Registration failed' };
        }
    }
    
    async oauthLogin(provider) {
        // Redirect to OAuth provider
        const oauthUrls = {
            google: this.buildGoogleOAuthUrl(),
            github: this.buildGitHubOAuthUrl(),
            facebook: this.buildFacebookOAuthUrl()
        };
        
        if (oauthUrls[provider]) {
            // Store the provider for callback handling
            localStorage.setItem('oauth_provider', provider);
            window.location.href = oauthUrls[provider];
        }
    }
    
    async handleOAuthCallback() {
        const urlParams = new URLSearchParams(window.location.search);
        const code = urlParams.get('code');
        const provider = localStorage.getItem('oauth_provider');
        
        if (code && provider) {
            try {
                const response = await this.makeRequest('/auth.php?endpoint=oauth', {
                    method: 'POST',
                    body: JSON.stringify({ provider, code })
                });
                
                if (response.success) {
                    this.setAuthData(response.token, response.user);
                    this.emit('login', response.user);
                    
                    // Clean up URL and localStorage
                    localStorage.removeItem('oauth_provider');
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
                
            } catch (error) {
                console.error('OAuth callback failed:', error);
            }
        }
    }
    
    async logout(logoutAll = false) {
        try {
            await this.makeRequest('/auth.php?endpoint=logout', {
                method: 'POST',
                body: JSON.stringify({ logout_all: logoutAll })
            });
            
        } catch (error) {
            console.error('Logout request failed:', error);
        } finally {
            this.clearAuthData();
            this.emit('logout');
        }
    }
    
    async validateToken() {
        if (!this.token) return false;
        
        try {
            const response = await this.makeRequest('/auth.php?endpoint=validate', {
                method: 'POST'
            });
            
            if (response.success) {
                this.user = response.user;
                localStorage.setItem('user', JSON.stringify(this.user));
                return true;
            }
            
            return false;
            
        } catch (error) {
            console.error('Token validation failed:', error);
            return false;
        }
    }
    
    async updateProfile(profileData) {
        try {
            const response = await this.makeRequest('/auth.php?endpoint=profile', {
                method: 'PUT',
                body: JSON.stringify(profileData)
            });
            
            if (response.success) {
                // Refresh user data
                await this.getProfile();
                this.emit('profileUpdated', this.user);
            }
            
            return response;
            
        } catch (error) {
            console.error('Profile update failed:', error);
            return { success: false, error: 'Profile update failed' };
        }
    }
    
    async getProfile() {
        try {
            const response = await this.makeRequest('/auth.php?endpoint=profile', {
                method: 'GET'
            });
            
            if (response.success) {
                this.user = response.user;
                localStorage.setItem('user', JSON.stringify(this.user));
                return response.user;
            }
            
            return null;
            
        } catch (error) {
            console.error('Get profile failed:', error);
            return null;
        }
    }
    
    async syncWithGetThisMoney(getThisMoneyId) {
        try {
            const response = await this.makeRequest('/auth.php?endpoint=sync', {
                method: 'POST',
                body: JSON.stringify({ getthis_money_id: getThisMoneyId })
            });
            
            if (response.success) {
                this.emit('userSynced', getThisMoneyId);
            }
            
            return response;
            
        } catch (error) {
            console.error('User sync failed:', error);
            return { success: false, error: 'Sync failed' };
        }
    }
    
    // Cross-platform integration
    async getNotifications(unreadOnly = false) {
        try {
            const url = `/sync.php?endpoint=notifications&unread_only=${unreadOnly}`;
            const response = await this.makeRequest(url, { method: 'GET' });
            return response;
            
        } catch (error) {
            console.error('Get notifications failed:', error);
            return { success: false, error: 'Failed to get notifications' };
        }
    }
    
    async markNotificationRead(notificationId) {
        try {
            const response = await this.makeRequest('/sync.php?endpoint=notifications', {
                method: 'PUT',
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            if (response.success) {
                this.emit('notificationRead', notificationId);
            }
            
            return response;
            
        } catch (error) {
            console.error('Mark notification read failed:', error);
            return { success: false, error: 'Failed to mark notification as read' };
        }
    }
    
    // Utility methods
    isAuthenticated() {
        return !!this.token && !!this.user;
    }
    
    getUser() {
        return this.user;
    }
    
    getToken() {
        return this.token;
    }
    
    hasPermission(permission) {
        if (!this.user) return false;
        
        const permissions = this.user.platform_permissions?.['getthis.world'] || [];
        return permissions.includes(permission);
    }
    
    getSubscriptionTier() {
        return this.user?.subscription_tier || 'free';
    }
    
    // Private methods
    setAuthData(token, user) {
        this.token = token;
        this.user = user;
        
        localStorage.setItem('auth_token', token);
        localStorage.setItem('user', JSON.stringify(user));
    }
    
    clearAuthData() {
        this.token = null;
        this.user = null;
        
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
    }
    
    getStoredToken() {
        return localStorage.getItem('auth_token');
    }
    
    getStoredUser() {
        const userData = localStorage.getItem('user');
        return userData ? JSON.parse(userData) : null;
    }
    
    setupTokenRefresh() {
        // Refresh token every 23 hours (before 24-hour expiry)
        setInterval(() => {
            this.validateToken();
        }, 23 * 60 * 60 * 1000);
    }
    
    async makeRequest(endpoint, options = {}) {
        const url = this.apiBase + endpoint;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };
        
        if (this.token) {
            defaultOptions.headers['Authorization'] = `Bearer ${this.token}`;
        }
        
        const response = await fetch(url, { ...defaultOptions, ...options });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        return await response.json();
    }
    
    // OAuth URL builders
    buildGoogleOAuthUrl() {
        const params = new URLSearchParams({
            client_id: 'YOUR_GOOGLE_CLIENT_ID', // Replace with actual client ID
            redirect_uri: window.location.origin + '/?oauth=google',
            response_type: 'code',
            scope: 'openid profile email',
            access_type: 'offline'
        });
        
        return `https://accounts.google.com/o/oauth2/v2/auth?${params}`;
    }
    
    buildGitHubOAuthUrl() {
        const params = new URLSearchParams({
            client_id: 'YOUR_GITHUB_CLIENT_ID', // Replace with actual client ID
            redirect_uri: window.location.origin + '/?oauth=github',
            scope: 'user:email'
        });
        
        return `https://github.com/login/oauth/authorize?${params}`;
    }
    
    buildFacebookOAuthUrl() {
        const params = new URLSearchParams({
            client_id: 'YOUR_FACEBOOK_CLIENT_ID', // Replace with actual client ID
            redirect_uri: window.location.origin + '/?oauth=facebook',
            response_type: 'code',
            scope: 'email'
        });
        
        return `https://www.facebook.com/v18.0/dialog/oauth?${params}`;
    }
}

// Monetization Manager
class MonetizationManager {
    constructor(authManager) {
        this.auth = authManager;
        this.apiBase = '/api/endpoints';
        this.stripe = null;
        
        // Initialize Stripe if available
        if (window.Stripe) {
            this.stripe = Stripe('YOUR_STRIPE_PUBLISHABLE_KEY'); // Replace with actual key
        }
    }
    
    async getSubscriptionInfo() {
        try {
            const response = await this.makeRequest('/monetization.php?endpoint=subscription', {
                method: 'GET'
            });
            
            return response;
            
        } catch (error) {
            console.error('Get subscription info failed:', error);
            return { success: false, error: 'Failed to get subscription info' };
        }
    }
    
    async subscribe(tier, paymentMethodId) {
        try {
            const response = await this.makeRequest('/monetization.php?endpoint=subscription', {
                method: 'POST',
                body: JSON.stringify({
                    tier,
                    payment_method_id: paymentMethodId
                })
            });
            
            if (response.success) {
                // Update user subscription tier
                if (this.auth.user) {
                    this.auth.user.subscription_tier = tier;
                    localStorage.setItem('user', JSON.stringify(this.auth.user));
                }
            }
            
            return response;
            
        } catch (error) {
            console.error('Subscribe failed:', error);
            return { success: false, error: 'Subscription failed' };
        }
    }
    
    async cancelSubscription(immediate = false) {
        try {
            const response = await this.makeRequest('/monetization.php?endpoint=subscription', {
                method: 'DELETE',
                body: JSON.stringify({ immediate })
            });
            
            return response;
            
        } catch (error) {
            console.error('Cancel subscription failed:', error);
            return { success: false, error: 'Cancellation failed' };
        }
    }
    
    async featureIdea(ideaId, durationDays = 30, paymentMethodId = null) {
        try {
            const response = await this.makeRequest('/monetization.php?endpoint=feature', {
                method: 'POST',
                body: JSON.stringify({
                    idea_id: ideaId,
                    duration_days: durationDays,
                    payment_method_id: paymentMethodId
                })
            });
            
            return response;
            
        } catch (error) {
            console.error('Feature idea failed:', error);
            return { success: false, error: 'Failed to feature idea' };
        }
    }
    
    async checkLimits(action) {
        try {
            const response = await this.makeRequest(`/monetization.php?endpoint=limits&action=${action}`, {
                method: 'GET'
            });
            
            return response;
            
        } catch (error) {
            console.error('Check limits failed:', error);
            return { success: false, error: 'Failed to check limits' };
        }
    }
    
    async getPricing() {
        try {
            const response = await this.makeRequest('/monetization.php?endpoint=pricing', {
                method: 'GET'
            });
            
            return response;
            
        } catch (error) {
            console.error('Get pricing failed:', error);
            return { success: false, error: 'Failed to get pricing' };
        }
    }
    
    async generateAPIKey() {
        try {
            const response = await this.makeRequest('/monetization.php?endpoint=api-key', {
                method: 'POST'
            });
            
            return response;
            
        } catch (error) {
            console.error('Generate API key failed:', error);
            return { success: false, error: 'Failed to generate API key' };
        }
    }
    
    // Stripe payment methods
    async createPaymentMethod(cardElement) {
        if (!this.stripe) {
            throw new Error('Stripe not initialized');
        }
        
        const { error, paymentMethod } = await this.stripe.createPaymentMethod({
            type: 'card',
            card: cardElement
        });
        
        if (error) {
            throw error;
        }
        
        return paymentMethod;
    }
    
    async confirmPayment(clientSecret, paymentMethodId) {
        if (!this.stripe) {
            throw new Error('Stripe not initialized');
        }
        
        const { error, paymentIntent } = await this.stripe.confirmCardPayment(clientSecret, {
            payment_method: paymentMethodId
        });
        
        if (error) {
            throw error;
        }
        
        return paymentIntent;
    }
    
    // Private methods
    async makeRequest(endpoint, options = {}) {
        const url = this.apiBase + endpoint;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };
        
        if (this.auth.token) {
            defaultOptions.headers['Authorization'] = `Bearer ${this.auth.token}`;
        }
        
        const response = await fetch(url, { ...defaultOptions, ...options });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        return await response.json();
    }
}

// Initialize global instances
window.authManager = new AuthManager();
window.monetizationManager = new MonetizationManager(window.authManager);

// Set up global event listeners
window.authManager.on('login', (user) => {
    console.log('User logged in:', user);
    // Update UI to show authenticated state
    updateAuthUI(true);
});

window.authManager.on('logout', () => {
    console.log('User logged out');
    // Update UI to show unauthenticated state
    updateAuthUI(false);
});

function updateAuthUI(isAuthenticated) {
    const authButtons = document.querySelectorAll('.auth-required');
    const guestButtons = document.querySelectorAll('.guest-only');
    
    authButtons.forEach(btn => {
        btn.style.display = isAuthenticated ? 'block' : 'none';
    });
    
    guestButtons.forEach(btn => {
        btn.style.display = isAuthenticated ? 'none' : 'block';
    });
    
    // Update user info display
    const userInfo = document.querySelector('.user-info');
    if (userInfo && isAuthenticated) {
        const user = window.authManager.getUser();
        userInfo.innerHTML = `
            <div class="user-avatar">
                <img src="${user.avatar_url || '/assets/images/default-avatar.png'}" alt="${user.name}">
            </div>
            <div class="user-details">
                <div class="user-name">${user.name}</div>
                <div class="user-tier">${user.subscription_tier}</div>
            </div>
        `;
    }
}

// Initialize UI on page load
document.addEventListener('DOMContentLoaded', () => {
    updateAuthUI(window.authManager.isAuthenticated());
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { AuthManager, MonetizationManager };
}