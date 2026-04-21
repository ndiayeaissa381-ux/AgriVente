// ===== API ET APPELS AJAX =====

class ApiManager {
    constructor() {
        this.baseURL = App.config.apiUrl;
        this.headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        this.setupInterceptors();
    }
    
    setupInterceptors() {
        // Ajouter le token CSRF si disponible
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            this.headers['X-CSRF-Token'] = csrfToken.getAttribute('content');
        }
        
        // Intercepteur pour les erreurs globales
        this.interceptors = {
            request: [],
            response: []
        };
    }
    
    async request(endpoint, options = {}) {
        const url = this.baseURL + endpoint;
        const config = {
            headers: { ...this.headers, ...options.headers },
            ...options
        };
        
        // Intercepteurs de requête
        this.interceptors.request.forEach(interceptor => {
            config = interceptor(config);
        });
        
        try {
            const response = await fetch(url, config);
            const data = await response.json();
            
            // Intercepteurs de réponse
            let processedData = data;
            this.interceptors.response.forEach(interceptor => {
                processedData = interceptor(processedData, response);
            });
            
            if (!response.ok) {
                throw new Error(processedData.message || `HTTP ${response.status}`);
            }
            
            return processedData;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
    
    get(endpoint, params = {}) {
        const url = new URL(endpoint, this.baseURL);
        Object.keys(params).forEach(key => {
            if (params[key] !== null && params[key] !== undefined) {
                url.searchParams.append(key, params[key]);
            }
        });
        
        return this.request(url.pathname + url.search);
    }
    
    post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }
    
    put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }
    
    delete(endpoint) {
        return this.request(endpoint, {
            method: 'DELETE'
        });
    }
    
    upload(endpoint, formData) {
        const config = {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
                // Ne pas définir Content-Type pour permettre le boundary automatique
            }
        };
        
        return this.request(endpoint, config);
    }
}

// ===== SERVICES SPÉCIFIQUES =====

class AuthService {
    constructor(api) {
        this.api = api;
    }
    
    async login(credentials) {
        try {
            const response = await this.api.post('/auth/login', credentials);
            
            if (response.success) {
                localStorage.setItem('auth_token', response.data.token);
                localStorage.setItem('user_data', JSON.stringify(response.data.user));
                return { success: true, user: response.data.user };
            }
            
            return { success: false, message: response.message };
        } catch (error) {
            return { success: false, message: error.message };
        }
    }
    
    async register(userData) {
        try {
            const response = await this.api.post('/auth/register', userData);
            return response;
        } catch (error) {
            return { success: false, message: error.message };
        }
    }
    
    async logout() {
        try {
            await this.api.post('/auth/logout');
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user_data');
            return { success: true };
        } catch (error) {
            // Forcer la déconnexion même en cas d'erreur
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user_data');
            return { success: false, message: error.message };
        }
    }
    
    async refreshToken() {
        try {
            const response = await this.api.post('/auth/refresh');
            if (response.success) {
                localStorage.setItem('auth_token', response.data.token);
                return true;
            }
            return false;
        } catch (error) {
            return false;
        }
    }
    
    isAuthenticated() {
        return !!localStorage.getItem('auth_token');
    }
    
    getCurrentUser() {
        const userData = localStorage.getItem('user_data');
        return userData ? JSON.parse(userData) : null;
    }
}

class ProductService {
    constructor(api) {
        this.api = api;
        this.cache = new Map();
        this.cacheTimeout = 5 * 60 * 1000; // 5 minutes
    }
    
    async getProducts(filters = {}) {
        const cacheKey = JSON.stringify(filters);
        const cached = this.cache.get(cacheKey);
        
        if (cached && Date.now() - cached.timestamp < this.cacheTimeout) {
            return cached.data;
        }
        
        try {
            const response = await this.api.get('/products', filters);
            
            if (response.success) {
                this.cache.set(cacheKey, {
                    data: response.data,
                    timestamp: Date.now()
                });
            }
            
            return response;
        } catch (error) {
            throw error;
        }
    }
    
    async getProduct(id) {
        const cacheKey = `product_${id}`;
        const cached = this.cache.get(cacheKey);
        
        if (cached && Date.now() - cached.timestamp < this.cacheTimeout) {
            return cached.data;
        }
        
        try {
            const response = await this.api.get(`/products/${id}`);
            
            if (response.success) {
                this.cache.set(cacheKey, {
                    data: response.data,
                    timestamp: Date.now()
                });
            }
            
            return response;
        } catch (error) {
            throw error;
        }
    }
    
    async searchProducts(query, filters = {}) {
        return this.api.get('/products/search', { q: query, ...filters });
    }
    
    async getCategories() {
        const cacheKey = 'categories';
        const cached = this.cache.get(cacheKey);
        
        if (cached && Date.now() - cached.timestamp < this.cacheTimeout) {
            return cached.data;
        }
        
        try {
            const response = await this.api.get('/categories');
            
            if (response.success) {
                this.cache.set(cacheKey, {
                    data: response.data,
                    timestamp: Date.now()
                });
            }
            
            return response;
        } catch (error) {
            throw error;
        }
    }
    
    async addToFavorites(productId) {
        return this.api.post('/products/favorites', { product_id: productId });
    }
    
    async removeFromFavorites(productId) {
        return this.api.delete(`/products/favorites/${productId}`);
    }
    
    async getFavoriteProducts() {
        return this.api.get('/products/favorites');
    }
    
    clearCache() {
        this.cache.clear();
    }
}

class CartService {
    constructor(api) {
        this.api = api;
    }
    
    async addItem(productId, quantity = 1) {
        return this.api.post('/cart/add', {
            product_id: productId,
            quantity: quantity
        });
    }
    
    async updateItem(itemId, quantity) {
        return this.api.put('/cart/update', {
            item_id: itemId,
            quantity: quantity
        });
    }
    
    async removeItem(itemId) {
        return this.api.delete(`/cart/items/${itemId}`);
    }
    
    async getCart() {
        return this.api.get('/cart');
    }
    
    async clearCart() {
        return this.api.delete('/cart');
    }
    
    async applyPromoCode(code) {
        return this.api.post('/cart/promo', { code });
    }
    
    async getShippingCosts(address) {
        return this.api.post('/cart/shipping', { address });
    }
}

class OrderService {
    constructor(api) {
        this.api = api;
    }
    
    async createOrder(orderData) {
        return this.api.post('/orders', orderData);
    }
    
    async getOrders(filters = {}) {
        return this.api.get('/orders', filters);
    }
    
    async getOrder(id) {
        return this.api.get(`/orders/${id}`);
    }
    
    async updateOrderStatus(id, status) {
        return this.api.put(`/orders/${id}/status`, { status });
    }
    
    async cancelOrder(id, reason) {
        return this.api.post(`/orders/${id}/cancel`, { reason });
    }
    
    async getOrderTracking(id) {
        return this.api.get(`/orders/${id}/tracking`);
    }
}

class MessageService {
    constructor(api) {
        this.api = api;
    }
    
    async getConversations() {
        return this.api.get('/messages/conversations');
    }
    
    async getConversation(userId) {
        return this.api.get(`/messages/conversation/${userId}`);
    }
    
    async sendMessage(userId, message, productId = null) {
        return this.api.post('/messages/send', {
            recipient_id: userId,
            message: message,
            product_id: productId
        });
    }
    
    async markAsRead(messageIds) {
        return this.api.put('/messages/read', { message_ids: messageIds });
    }
    
    async deleteMessage(messageId) {
        return this.api.delete(`/messages/${messageId}`);
    }
    
    async getUnreadCount() {
        return this.api.get('/messages/unread-count');
    }
}

class NotificationService {
    constructor(api) {
        this.api = api;
        this.realtimeEnabled = false;
        this.eventSource = null;
    }
    
    async getNotifications(unreadOnly = false) {
        return this.api.get('/notifications', { unread_only: unreadOnly });
    }
    
    async markAsRead(notificationIds) {
        return this.api.put('/notifications/read', { notification_ids: notificationIds });
    }
    
    async markAllAsRead() {
        return this.api.put('/notifications/read-all');
    }
    
    async deleteNotification(id) {
        return this.api.delete(`/notifications/${id}`);
    }
    
    enableRealtime() {
        if (this.realtimeEnabled || !window.EventSource) {
            return;
        }
        
        this.eventSource = new EventSource(`${this.api.baseURL}/notifications/stream`);
        
        this.eventSource.onmessage = (event) => {
            const data = JSON.parse(event.data);
            this.handleRealtimeNotification(data);
        };
        
        this.eventSource.onerror = (error) => {
            console.error('EventSource error:', error);
            this.disableRealtime();
        };
        
        this.realtimeEnabled = true;
    }
    
    disableRealtime() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
        this.realtimeEnabled = false;
    }
    
    handleRealtimeNotification(notification) {
        // Afficher la notification immédiatement
        App.notification.show(notification.message, notification.type);
        
        // Mettre à jour le compteur de notifications
        this.updateNotificationBadge();
        
        // Émettre un événement personnalisé
        document.dispatchEvent(new CustomEvent('notification', {
            detail: notification
        }));
    }
    
    updateNotificationBadge() {
        const badge = document.querySelector('.notification-dot');
        if (badge) {
            this.getUnreadCount().then(response => {
                if (response.success && response.data.count > 0) {
                    badge.style.display = 'block';
                } else {
                    badge.style.display = 'none';
                }
            });
        }
    }
}

class ReviewService {
    constructor(api) {
        this.api = api;
    }
    
    async getReviews(productId, filters = {}) {
        return this.api.get(`/products/${productId}/reviews`, filters);
    }
    
    async createReview(productId, reviewData) {
        return this.api.post(`/products/${productId}/reviews`, reviewData);
    }
    
    async updateReview(reviewId, reviewData) {
        return this.api.put(`/reviews/${reviewId}`, reviewData);
    }
    
    async deleteReview(reviewId) {
        return this.api.delete(`/reviews/${reviewId}`);
    }
    
    async helpfulReview(reviewId, helpful) {
        return this.api.post(`/reviews/${reviewId}/helpful`, { helpful });
    }
}

// ===== INITIALISATION DES SERVICES =====

document.addEventListener('DOMContentLoaded', () => {
    const api = new ApiManager();
    
    // Créer les services
    window.App.services = {
        api: api,
        auth: new AuthService(api),
        products: new ProductService(api),
        cart: new CartService(api),
        orders: new OrderService(api),
        messages: new MessageService(api),
        notifications: new NotificationService(api),
        reviews: new ReviewService(api)
    };
    
    // Configurer les intercepteurs
    setupApiInterceptors(api);
    
    // Activer les notifications en temps réel si l'utilisateur est connecté
    if (window.App.services.auth.isAuthenticated()) {
        window.App.services.notifications.enableRealtime();
    }
    
    console.log('🚀 Services API initialisés');
});

function setupApiInterceptors(api) {
    // Intercepteur pour ajouter le token d'authentification
    api.interceptors.request.push(config => {
        const token = localStorage.getItem('auth_token');
        if (token) {
            config.headers.Authorization = `Bearer ${token}`;
        }
        return config;
    });
    
    // Intercepteur pour gérer les erreurs d'authentification
    api.interceptors.response.push((data, response) => {
        if (response.status === 401) {
            // Token expiré ou invalide
            handleAuthError();
        }
        return data;
    });
}

function handleAuthError() {
    // Effacer les données d'authentification
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user_data');
    
    // Rediriger vers la page de connexion
    if (!window.location.pathname.includes('/login')) {
        window.location.href = '/login?expired=true';
    }
}

// ===== UTILITAIRES AJAX =====

window.App.utils = {
    ...window.App.utils,
    
    // Gestion des erreurs AJAX
    handleAjaxError: (error, context = '') => {
        console.error(`AJAX Error ${context}:`, error);
        
        let message = 'Une erreur est survenue';
        
        if (error.message) {
            message = error.message;
        } else if (typeof error === 'string') {
            message = error;
        }
        
        App.notification.show(message, 'error');
    },
    
    // Gestion du chargement
    showLoading: (element, text = 'Chargement...') => {
        if (element) {
            element.disabled = true;
            element.dataset.originalText = element.textContent;
            element.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${text}`;
        }
    },
    
    hideLoading: (element) => {
        if (element && element.dataset.originalText) {
            element.disabled = false;
            element.textContent = element.dataset.originalText;
            delete element.dataset.originalText;
        }
    },
    
    // Validation côté client
    validateForm: (formElement, rules) => {
        const errors = {};
        const formData = new FormData(formElement);
        
        Object.keys(rules).forEach(field => {
            const value = formData.get(field);
            const fieldRules = rules[field];
            
            // Validation requise
            if (fieldRules.required && (!value || value.trim() === '')) {
                errors[field] = 'Ce champ est requis';
                return;
            }
            
            // Validation email
            if (fieldRules.type === 'email' && value && !App.utils.validateEmail(value)) {
                errors[field] = 'Veuillez entrer une adresse email valide';
                return;
            }
            
            // Validation téléphone
            if (fieldRules.type === 'phone' && value && !App.utils.validatePhone(value)) {
                errors[field] = 'Veuillez entrer un numéro de téléphone valide';
                return;
            }
            
            // Validation longueur
            if (fieldRules.minLength && value.length < fieldRules.minLength) {
                errors[field] = `Minimum ${fieldRules.minLength} caractères requis`;
                return;
            }
            
            if (fieldRules.maxLength && value.length > fieldRules.maxLength) {
                errors[field] = `Maximum ${fieldRules.maxLength} caractères autorisés`;
                return;
            }
        });
        
        return { isValid: Object.keys(errors).length === 0, errors };
    },
    
    // Upload de fichiers
    uploadFile: async (file, endpoint, onProgress = null) => {
        const formData = new FormData();
        formData.append('file', file);
        
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            
            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable && onProgress) {
                    const percentComplete = (e.loaded / e.total) * 100;
                    onProgress(percentComplete);
                }
            });
            
            xhr.addEventListener('load', () => {
                try {
                    const response = JSON.parse(xhr.responseText);
                    resolve(response);
                } catch (error) {
                    reject(error);
                }
            });
            
            xhr.addEventListener('error', () => {
                reject(new Error('Erreur lors de l\'upload'));
            });
            
            xhr.open('POST', App.config.apiUrl + endpoint);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            
            // Ajouter le token d'authentification
            const token = localStorage.getItem('auth_token');
            if (token) {
                xhr.setRequestHeader('Authorization', `Bearer ${token}`);
            }
            
            xhr.send(formData);
        });
    }
};
