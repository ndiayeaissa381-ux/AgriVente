// ===== CONFIGURATION GLOBALE =====
window.App = {
    config: {
        apiUrl: '/api',
        baseUrl: window.location.origin + '/agrivente/',
        debounceDelay: 300,
        notificationDuration: 5000,
        cartRefreshInterval: 30000,
        maxRetries: 3
    },
    
    state: {
        user: null,
        cart: {
            items: [],
            total: 0,
            count: 0
        },
        notifications: [],
        search: {
            query: '',
            filters: {},
            results: [],
            loading: false
        }
    },
    
    utils: {
        // Utilitaires de formatage
        formatPrice: (price) => {
            return new Intl.NumberFormat('fr-SN', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(price);
        },
        
        formatDate: (date, format = 'short') => {
            const options = {
                short: { day: '2-digit', month: '2-digit', year: 'numeric' },
                long: { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }
            };
            return new Date(date).toLocaleDateString('fr-SN', options[format]);
        },
        
        debounce: (func, delay) => {
            let timeoutId;
            return function (...args) {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(() => func.apply(this, args), delay);
            };
        },
        
        throttle: (func, limit) => {
            let inThrottle;
            return function (...args) {
                if (!inThrottle) {
                    func.apply(this, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },
        
        generateId: () => {
            return 'id_' + Math.random().toString(36).substr(2, 9);
        },
        
        sanitize: (str) => {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        },
        
        validateEmail: (email) => {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        },
        
        validatePhone: (phone) => {
            return /^[\+]?[0-9]{9,15}$/.test(phone.replace(/[\s\-\(\)]/g, ''));
        }
    }
};

// ===== GESTION DES NOTIFICATIONS =====
class NotificationManager {
    constructor() {
        this.container = document.getElementById('notification-container');
        this.notifications = [];
    }
    
    show(message, type = 'info', duration = App.config.notificationDuration) {
        const notification = {
            id: App.utils.generateId(),
            message,
            type,
            timestamp: Date.now()
        };
        
        this.notifications.push(notification);
        this.render(notification);
        
        if (duration > 0) {
            setTimeout(() => this.remove(notification.id), duration);
        }
        
        return notification.id;
    }
    
    render(notification) {
        const element = document.createElement('div');
        element.className = `notification ${notification.type}`;
        element.dataset.id = notification.id;
        element.innerHTML = `
            <div class="notification-content">
                <div class="notification-icon">
                    ${this.getIcon(notification.type)}
                </div>
                <div class="notification-text">${App.utils.sanitize(notification.message)}</div>
                <button class="notification-close" onclick="App.notification.remove('${notification.id}')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        this.container.appendChild(element);
        
        // Animation d'entrée
        requestAnimationFrame(() => {
            element.classList.add('show');
        });
    }
    
    getIcon(type) {
        const icons = {
            success: '<i class="fas fa-check-circle"></i>',
            error: '<i class="fas fa-exclamation-circle"></i>',
            warning: '<i class="fas fa-exclamation-triangle"></i>',
            info: '<i class="fas fa-info-circle"></i>'
        };
        return icons[type] || icons.info;
    }
    
    remove(id) {
        const element = this.container.querySelector(`[data-id="${id}"]`);
        if (element) {
            element.classList.add('hide');
            setTimeout(() => {
                if (element.parentNode) {
                    element.parentNode.removeChild(element);
                }
            }, 300);
        }
        
        this.notifications = this.notifications.filter(n => n.id !== id);
    }
    
    clear() {
        this.notifications.forEach(n => this.remove(n.id));
    }
}

// ===== GESTION DU PANIER =====
class CartManager {
    constructor() {
        this.items = [];
        this.total = 0;
        this.count = 0;
        this.init();
    }
    
    init() {
        this.loadFromStorage();
        this.updateUI();
        this.setupEventListeners();
        
        // Rafraîchissement automatique
        setInterval(() => this.syncWithServer(), App.config.cartRefreshInterval);
    }
    
    setupEventListeners() {
        // Boutons d'ajout au panier
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-add-cart')) {
                const btn = e.target.closest('.btn-add-cart');
                const productId = btn.dataset.productId;
                const quantity = 1;
                this.addItem(productId, quantity);
            }
        });
        
        // Boutons de suppression du panier
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-remove-item')) {
                const btn = e.target.closest('.btn-remove-item');
                const itemId = btn.dataset.itemId;
                this.removeItem(itemId);
            }
        });
        
        // Modification de quantité
        document.addEventListener('change', (e) => {
            if (e.target.matches('.quantity-input')) {
                const input = e.target;
                const itemId = input.dataset.itemId;
                const quantity = parseInt(input.value);
                this.updateQuantity(itemId, quantity);
            }
        });
    }
    
    async addItem(productId, quantity = 1) {
        try {
            const response = await this.apiCall('/cart/add', {
                method: 'POST',
                body: JSON.stringify({ product_id: productId, quantity })
            });
            
            if (response.success) {
                this.loadFromStorage();
                this.updateUI();
                App.notification.show('Produit ajouté au panier', 'success');
            } else {
                App.notification.show(response.message || 'Erreur lors de l\'ajout', 'error');
            }
        } catch (error) {
            App.notification.show('Erreur technique', 'error');
            console.error('Cart add error:', error);
        }
    }
    
    async removeItem(itemId) {
        try {
            const response = await this.apiCall('/cart/remove', {
                method: 'POST',
                body: JSON.stringify({ item_id: itemId })
            });
            
            if (response.success) {
                this.loadFromStorage();
                this.updateUI();
                App.notification.show('Article supprimé du panier', 'info');
            }
        } catch (error) {
            App.notification.show('Erreur technique', 'error');
            console.error('Cart remove error:', error);
        }
    }
    
    async updateQuantity(itemId, quantity) {
        if (quantity <= 0) {
            this.removeItem(itemId);
            return;
        }
        
        try {
            const response = await this.apiCall('/cart/update', {
                method: 'POST',
                body: JSON.stringify({ item_id: itemId, quantity })
            });
            
            if (response.success) {
                this.loadFromStorage();
                this.updateUI();
            } else {
                App.notification.show(response.message || 'Erreur lors de la mise à jour', 'error');
            }
        } catch (error) {
            App.notification.show('Erreur technique', 'error');
            console.error('Cart update error:', error);
        }
    }
    
    async syncWithServer() {
        try {
            const response = await this.apiCall('/cart/sync');
            if (response.success) {
                this.items = response.data.items;
                this.total = response.data.total;
                this.count = response.data.count;
                this.updateUI();
            }
        } catch (error) {
            console.error('Cart sync error:', error);
        }
    }
    
    loadFromStorage() {
        const stored = localStorage.getItem('agrivente_cart');
        if (stored) {
            try {
                const data = JSON.parse(stored);
                this.items = data.items || [];
                this.total = data.total || 0;
                this.count = data.count || 0;
            } catch (error) {
                console.error('Error parsing cart data:', error);
                this.clear();
            }
        }
    }
    
    saveToStorage() {
        const data = {
            items: this.items,
            total: this.total,
            count: this.count,
            timestamp: Date.now()
        };
        localStorage.setItem('agrivente_cart', JSON.stringify(data));
    }
    
    updateUI() {
        // Mise à jour du compteur
        const countElement = document.getElementById('cart-count');
        if (countElement) {
            countElement.textContent = this.count;
            countElement.style.display = this.count > 0 ? 'flex' : 'none';
        }
        
        // Mise à jour du total si sur la page panier
        const totalElement = document.getElementById('cart-total');
        if (totalElement) {
            totalElement.textContent = App.utils.formatPrice(this.total);
        }
        
        this.saveToStorage();
    }
    
    clear() {
        this.items = [];
        this.total = 0;
        this.count = 0;
        this.saveToStorage();
        this.updateUI();
    }
    
    async apiCall(endpoint, options = {}) {
        const url = App.config.apiUrl + endpoint;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        const finalOptions = { ...defaultOptions, ...options };
        
        // Ajout du token CSRF si disponible
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            finalOptions.headers['X-CSRF-Token'] = csrfToken.getAttribute('content');
        }
        
        let retries = 0;
        const maxRetries = App.config.maxRetries;
        
        while (retries < maxRetries) {
            try {
                const response = await fetch(url, finalOptions);
                const data = await response.json();
                
                if (!response.ok) {
                    throw new Error(data.message || `HTTP ${response.status}`);
                }
                
                return data;
            } catch (error) {
                retries++;
                if (retries >= maxRetries) {
                    throw error;
                }
                
                // Attendre avant de réessayer
                await new Promise(resolve => setTimeout(resolve, 1000 * retries));
            }
        }
    }
}

// ===== GESTION DE LA RECHERCHE =====
class SearchManager {
    constructor() {
        this.input = document.getElementById('search-input');
        this.filters = {
            category: document.getElementById('category-filter'),
            price: document.getElementById('price-filter'),
            bio: document.getElementById('bio-filter')
        };
        this.resultsContainer = document.getElementById('products-grid');
        this.loading = false;
        this.init();
    }
    
    init() {
        if (!this.input) return;
        
        // Recherche en temps réel avec debounce
        this.input.addEventListener('input', App.utils.debounce((e) => {
            this.performSearch(e.target.value);
        }, App.config.debounceDelay));
        
        // Filtres
        Object.values(this.filters).forEach(filter => {
            if (filter) {
                filter.addEventListener('change', () => this.performSearch(this.input.value));
            }
        });
        
        // Bouton de réinitialisation
        const resetBtn = document.getElementById('reset-filters');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this.resetFilters());
        }
        
        // Bouton d'effacement de recherche
        const clearBtn = document.getElementById('clear-search');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                this.input.value = '';
                this.performSearch('');
            });
        }
    }
    
    async performSearch(query) {
        if (this.loading) return;
        
        this.loading = true;
        this.showLoading();
        
        try {
            const params = new URLSearchParams({
                q: query,
                category: this.filters.category?.value || '',
                price: this.filters.price?.value || '',
                bio: this.filters.bio?.checked ? '1' : '0'
            });
            
            const response = await fetch(`${App.config.apiUrl}/search?${params}`);
            const data = await response.json();
            
            if (data.success) {
                this.renderResults(data.data.products);
            } else {
                this.showError(data.message || 'Erreur lors de la recherche');
            }
        } catch (error) {
            this.showError('Erreur technique lors de la recherche');
            console.error('Search error:', error);
        } finally {
            this.loading = false;
            this.hideLoading();
        }
    }
    
    renderResults(products) {
        if (!this.resultsContainer) return;
        
        if (products.length === 0) {
            this.resultsContainer.innerHTML = `
                <div class="no-products">
                    <div class="no-products-icon">🔍</div>
                    <h3>Aucun produit trouvé</h3>
                    <p>Essayez avec d'autres critères de recherche</p>
                </div>
            `;
            return;
        }
        
        this.resultsContainer.innerHTML = products.map(product => this.createProductCard(product)).join('');
    }
    
    createProductCard(product) {
        return `
            <div class="product-card" data-category="${product.categorie_nom}" data-price="${product.prix_unitaire}" data-bio="${product.is_bio ? 'true' : 'false'}">
                <div class="product-image">
                    <img src="${product.image_url || '/assets/images/placeholder-product.jpg'}" alt="${product.nom}" loading="lazy">
                    ${product.is_bio ? '<span class="product-badge bio-badge">🌿 Bio</span>' : ''}
                    
                    <div class="product-actions">
                        <button type="button" class="btn-icon btn-favorite" data-product-id="${product.id}">
                            <i class="far fa-heart"></i>
                        </button>
                        <button type="button" class="btn-icon btn-quick-view" data-product-id="${product.id}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="product-content">
                    <div class="product-header">
                        <h3 class="product-title">${product.nom}</h3>
                        <div class="product-farm">
                            <i class="fas fa-map-marker-alt"></i>
                            ${product.nom_ferme}
                        </div>
                    </div>
                    
                    <div class="product-info">
                        <div class="product-price">
                            ${App.utils.formatPrice(product.prix_unitaire)}
                            <span class="price-unit">/ ${product.unite}</span>
                        </div>
                        
                        <div class="product-stock">
                            <i class="fas fa-box"></i>
                            ${product.stock_disponible} ${product.unite}
                        </div>
                    </div>
                    
                    <div class="product-footer">
                        <button type="button" class="btn btn-primary btn-add-cart" data-product-id="${product.id}">
                            <i class="fas fa-cart-plus"></i>
                            Ajouter
                        </button>
                        <button type="button" class="btn btn-outline btn-contact" data-agriculteur-id="${product.agriculteur_id}">
                            <i class="fas fa-comment"></i>
                            Contacter
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
    
    resetFilters() {
        this.input.value = '';
        if (this.filters.category) this.filters.category.value = '';
        if (this.filters.price) this.filters.price.value = '';
        if (this.filters.bio) this.filters.bio.checked = false;
        this.performSearch('');
    }
    
    showLoading() {
        if (this.resultsContainer) {
            this.resultsContainer.innerHTML = `
                <div class="search-loading">
                    <div class="loading-spinner"></div>
                    <p>Recherche en cours...</p>
                </div>
            `;
        }
    }
    
    hideLoading() {
        // Le loading sera remplacé par les résultats
    }
    
    showError(message) {
        if (this.resultsContainer) {
            this.resultsContainer.innerHTML = `
                <div class="search-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>${message}</p>
                </div>
            `;
        }
    }
}

// ===== INITIALISATION =====
document.addEventListener('DOMContentLoaded', () => {
    // Initialisation des gestionnaires
    App.notification = new NotificationManager();
    App.cart = new CartManager();
    App.search = new SearchManager();
    
    // Configuration globale
    window.App = { ...window.App, ...App };
    
    // Animations au scroll
    initScrollAnimations();
    
    // Gestion du thème
    initThemeManager();
    
    // Optimisation des images
    initLazyLoading();
    
    console.log('🌿 AgriVente initialisé avec succès');
});

// ===== ANIMATIONS AU SCROLL =====
function initScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    // Observer les éléments à animer
    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        observer.observe(el);
    });
}

// ===== GESTION DU THÈME =====
function initThemeManager() {
    const themeToggle = document.getElementById('theme-toggle');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');
    
    // Appliquer le thème préféré
    if (prefersDark.matches) {
        document.body.classList.add('dark-theme');
    }
    
    // Écouter les changements de préférence
    prefersDark.addEventListener('change', (e) => {
        document.body.classList.toggle('dark-theme', e.matches);
    });
    
    // Bouton de bascule si présent
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-theme');
            localStorage.setItem('theme', document.body.classList.contains('dark-theme') ? 'dark' : 'light');
        });
    }
}

// ===== LAZY LOADING =====
function initLazyLoading() {
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.remove('lazy');
                imageObserver.unobserve(img);
            }
        });
    });
    
    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
}

// ===== UTILITAIRES GLOBAUX =====
window.App.utils = { ...window.App.utils, ...{
    // Copier dans le presse-papiers
    copyToClipboard: async (text) => {
        try {
            await navigator.clipboard.writeText(text);
            App.notification.show('Copié dans le presse-papiers', 'success');
        } catch (err) {
            // Fallback pour les navigateurs plus anciens
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            App.notification.show('Copié dans le presse-papiers', 'success');
        }
    },
    
    // Partage
    share: async (title, text, url) => {
        if (navigator.share) {
            try {
                await navigator.share({ title, text, url });
            } catch (err) {
                console.log('Share cancelled or failed:', err);
            }
        } else {
            // Fallback
            App.utils.copyToClipboard(url);
        }
    },
    
    // Téléchargement
    download: (url, filename) => {
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
}};
