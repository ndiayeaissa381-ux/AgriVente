// ===== COMPOSANTS UI =====

// Navigation mobile
function initMobileNav() {
    const toggle = document.getElementById('nav-toggle');
    const menu = document.getElementById('nav-menu');
    
    if (!toggle || !menu) return;
    
    toggle.addEventListener('click', () => {
        toggle.classList.toggle('active');
        menu.classList.toggle('active');
        document.body.classList.toggle('nav-open');
    });
    
    // Fermer au clic extérieur
    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target) && !toggle.contains(e.target)) {
            toggle.classList.remove('active');
            menu.classList.remove('active');
            document.body.classList.remove('nav-open');
        }
    });
    
    // Fermer à l'échappement
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.classList.contains('active')) {
            toggle.classList.remove('active');
            menu.classList.remove('active');
            document.body.classList.remove('nav-open');
        }
    });
}

// Dropdown menus
function initDropdowns() {
    const dropdowns = document.querySelectorAll('.nav-dropdown');
    
    dropdowns.forEach(dropdown => {
        const toggle = dropdown.querySelector('.dropdown-toggle');
        const menu = dropdown.querySelector('.dropdown-menu');
        
        if (!toggle || !menu) return;
        
        // Au survol (desktop)
        dropdown.addEventListener('mouseenter', () => {
            if (window.innerWidth > 768) {
                menu.style.opacity = '1';
                menu.style.visibility = 'visible';
                menu.style.transform = 'translateY(0)';
            }
        });
        
        dropdown.addEventListener('mouseleave', () => {
            if (window.innerWidth > 768) {
                menu.style.opacity = '0';
                menu.style.visibility = 'hidden';
                menu.style.transform = 'translateY(-10px)';
            }
        });
        
        // Au clic (mobile)
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.innerWidth <= 768) {
                const isOpen = menu.style.opacity === '1';
                menu.style.opacity = isOpen ? '0' : '1';
                menu.style.visibility = isOpen ? 'hidden' : 'visible';
                menu.style.transform = isOpen ? 'translateY(-10px)' : 'translateY(0)';
            }
        });
    });
}

// Flash messages
function initFlashMessages() {
    const messages = document.querySelectorAll('.flash-message');
    
    messages.forEach(message => {
        const closeBtn = message.querySelector('.flash-close');
        
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                message.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => {
                    if (message.parentNode) {
                        message.parentNode.removeChild(message);
                    }
                }, 300);
            });
        }
        
        // Auto-fermeture après 5 secondes
        setTimeout(() => {
            if (message.parentNode) {
                message.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => {
                    if (message.parentNode) {
                        message.parentNode.removeChild(message);
                    }
                }, 300);
            }
        }, 5000);
    });
}

// Modal system
class ModalManager {
    constructor() {
        this.modals = new Map();
        this.activeModal = null;
        this.init();
    }
    
    init() {
        // Boutons d'ouverture
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-modal-target]');
            if (trigger) {
                const targetId = trigger.dataset.modalTarget;
                this.open(targetId);
            }
        });
        
        // Boutons de fermeture
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-modal-close]') || e.target.closest('[data-modal-close]')) {
                this.close();
            }
        });
        
        // Fermeture au clic extérieur
        document.addEventListener('click', (e) => {
            if (e.target.matches('.modal') && this.activeModal) {
                this.close();
            }
        });
        
        // Fermeture à l'échappement
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.activeModal) {
                this.close();
            }
        });
    }
    
    open(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        this.activeModal = modal;
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Focus management
        const focusableElements = modal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (focusableElements.length > 0) {
            focusableElements[0].focus();
        }
        
        // Trap focus
        modal.addEventListener('keydown', this.trapFocus.bind(this));
    }
    
    close() {
        if (!this.activeModal) return;
        
        this.activeModal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Retirer le trap focus
        this.activeModal.removeEventListener('keydown', this.trapFocus);
        
        this.activeModal = null;
    }
    
    trapFocus(e) {
        if (e.key === 'Tab') {
            const focusableElements = this.activeModal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];
            
            if (e.shiftKey) {
                if (document.activeElement === firstElement) {
                    e.preventDefault();
                    lastElement.focus();
                }
            } else {
                if (document.activeElement === lastElement) {
                    e.preventDefault();
                    firstElement.focus();
                }
            }
        }
    }
    
    create(options = {}) {
        const modalId = options.id || 'modal-' + Date.now();
        const modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                ${options.title ? `
                    <div class="modal-header">
                        <h3 class="modal-title">${options.title}</h3>
                        <button type="button" class="modal-close" data-modal-close>
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                ` : ''}
                <div class="modal-body">
                    ${options.content || ''}
                </div>
                ${options.footer ? `
                    <div class="modal-footer">
                        ${options.footer}
                    </div>
                ` : ''}
            </div>
        `;
        
        document.body.appendChild(modal);
        this.modals.set(modalId, modal);
        
        return modalId;
    }
    
    destroy(modalId) {
        const modal = this.modals.get(modalId);
        if (modal) {
            modal.remove();
            this.modals.delete(modalId);
        }
    }
}

// Tabs system
class TabsManager {
    constructor(container) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.tabs = [];
        this.panels = [];
        this.activeIndex = 0;
        this.init();
    }
    
    init() {
        if (!this.container) return;
        
        this.tabs = Array.from(this.container.querySelectorAll('[data-tab]'));
        this.panels = Array.from(this.container.querySelectorAll('[data-tab-panel]'));
        
        this.tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => this.activate(index));
            
            // Navigation au clavier
            tab.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.activate(index);
                }
            });
        });
        
        // Activer le premier onglet
        this.activate(0);
    }
    
    activate(index) {
        if (index < 0 || index >= this.tabs.length) return;
        
        // Désactiver tous les onglets
        this.tabs.forEach(tab => {
            tab.setAttribute('aria-selected', 'false');
            tab.setAttribute('tabindex', '-1');
        });
        
        this.panels.forEach(panel => {
            panel.setAttribute('aria-hidden', 'true');
            panel.style.display = 'none';
        });
        
        // Activer l'onglet sélectionné
        this.tabs[index].setAttribute('aria-selected', 'true');
        this.tabs[index].setAttribute('tabindex', '0');
        this.tabs[index].focus();
        
        this.panels[index].setAttribute('aria-hidden', 'false');
        this.panels[index].style.display = '';
        
        this.activeIndex = index;
        
        // Événement personnalisé
        this.container.dispatchEvent(new CustomEvent('tabchange', {
            detail: { index, tab: this.tabs[index], panel: this.panels[index] }
        }));
    }
    
    next() {
        this.activate((this.activeIndex + 1) % this.tabs.length);
    }
    
    previous() {
        this.activate((this.activeIndex - 1 + this.tabs.length) % this.tabs.length);
    }
}

// Accordion system
class AccordionManager {
    constructor(container) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.items = [];
        this.init();
    }
    
    init() {
        if (!this.container) return;
        
        this.items = Array.from(this.container.querySelectorAll('[data-accordion-item]'));
        
        this.items.forEach(item => {
            const trigger = item.querySelector('[data-accordion-trigger]');
            const content = item.querySelector('[data-accordion-content]');
            
            if (!trigger || !content) return;
            
            // État initial
            const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
            content.style.display = isExpanded ? 'block' : 'none';
            
            trigger.addEventListener('click', () => this.toggle(item));
            
            // Navigation au clavier
            trigger.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.toggle(item);
                }
            });
        });
    }
    
    toggle(item) {
        const trigger = item.querySelector('[data-accordion-trigger]');
        const content = item.querySelector('[data-accordion-content]');
        const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
        
        if (isExpanded) {
            this.close(item);
        } else {
            this.open(item);
        }
    }
    
    open(item) {
        const trigger = item.querySelector('[data-accordion-trigger]');
        const content = item.querySelector('[data-accordion-content]');
        
        trigger.setAttribute('aria-expanded', 'true');
        content.style.display = 'block';
        item.classList.add('accordion-open');
        
        // Animation
        content.style.animation = 'slideDown 0.3s ease-out';
    }
    
    close(item) {
        const trigger = item.querySelector('[data-accordion-trigger]');
        const content = item.querySelector('[data-accordion-content]');
        
        trigger.setAttribute('aria-expanded', 'false');
        content.style.display = 'none';
        item.classList.remove('accordion-open');
        
        // Animation
        content.style.animation = 'slideUp 0.3s ease-out';
    }
    
    openAll() {
        this.items.forEach(item => this.open(item));
    }
    
    closeAll() {
        this.items.forEach(item => this.close(item));
    }
}

// Carousel/Slider
class CarouselManager {
    constructor(container, options = {}) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.options = {
            slidesPerView: 1,
            spaceBetween: 0,
            loop: false,
            autoplay: false,
            autoplayDelay: 3000,
            navigation: true,
            pagination: true,
            ...options
        };
        
        this.currentIndex = 0;
        this.slides = [];
        this.autoplayTimer = null;
        this.init();
    }
    
    init() {
        if (!this.container) return;
        
        this.slides = Array.from(this.container.querySelectorAll('[data-slide]'));
        if (this.slides.length === 0) return;
        
        this.setupStructure();
        this.setupNavigation();
        this.setupPagination();
        this.setupAutoplay();
        this.updateCarousel();
    }
    
    setupStructure() {
        // Créer le conteneur de slides
        const wrapper = document.createElement('div');
        wrapper.className = 'carousel-wrapper';
        
        const slidesContainer = document.createElement('div');
        slidesContainer.className = 'carousel-slides';
        
        this.slides.forEach(slide => {
            slidesContainer.appendChild(slide);
        });
        
        wrapper.appendChild(slidesContainer);
        this.container.appendChild(wrapper);
        
        this.wrapper = wrapper;
        this.slidesContainer = slidesContainer;
    }
    
    setupNavigation() {
        if (!this.options.navigation) return;
        
        const prevBtn = document.createElement('button');
        prevBtn.className = 'carousel-nav carousel-nav-prev';
        prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
        prevBtn.setAttribute('aria-label', 'Précédent');
        
        const nextBtn = document.createElement('button');
        nextBtn.className = 'carousel-nav carousel-nav-next';
        nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
        nextBtn.setAttribute('aria-label', 'Suivant');
        
        prevBtn.addEventListener('click', () => this.prev());
        nextBtn.addEventListener('click', () => this.next());
        
        this.container.appendChild(prevBtn);
        this.container.appendChild(nextBtn);
        
        this.navButtons = { prev: prevBtn, next: nextBtn };
    }
    
    setupPagination() {
        if (!this.options.pagination) return;
        
        const pagination = document.createElement('div');
        pagination.className = 'carousel-pagination';
        
        this.slides.forEach((_, index) => {
            const dot = document.createElement('button');
            dot.className = 'carousel-dot';
            dot.setAttribute('aria-label', `Slide ${index + 1}`);
            if (index === 0) dot.classList.add('active');
            
            dot.addEventListener('click', () => this.goTo(index));
            pagination.appendChild(dot);
        });
        
        this.container.appendChild(pagination);
        this.pagination = pagination;
        this.dots = pagination.querySelectorAll('.carousel-dot');
    }
    
    setupAutoplay() {
        if (!this.options.autoplay) return;
        
        this.startAutoplay();
        
        // Pause au survol
        this.container.addEventListener('mouseenter', () => this.stopAutoplay());
        this.container.addEventListener('mouseleave', () => this.startAutoplay());
    }
    
    startAutoplay() {
        if (!this.options.autoplay) return;
        
        this.stopAutoplay();
        this.autoplayTimer = setInterval(() => this.next(), this.options.autoplayDelay);
    }
    
    stopAutoplay() {
        if (this.autoplayTimer) {
            clearInterval(this.autoplayTimer);
            this.autoplayTimer = null;
        }
    }
    
    updateCarousel() {
        const offset = -this.currentIndex * 100;
        this.slidesContainer.style.transform = `translateX(${offset}%)`;
        
        // Mettre à jour la pagination
        if (this.dots) {
            this.dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === this.currentIndex);
            });
        }
        
        // Mettre à jour la navigation
        if (this.navButtons) {
            const { prev, next } = this.navButtons;
            const hasPrev = this.options.loop || this.currentIndex > 0;
            const hasNext = this.options.loop || this.currentIndex < this.slides.length - 1;
            
            prev.style.display = hasPrev ? 'flex' : 'none';
            next.style.display = hasNext ? 'flex' : 'none';
        }
    }
    
    next() {
        if (this.currentIndex < this.slides.length - 1) {
            this.currentIndex++;
        } else if (this.options.loop) {
            this.currentIndex = 0;
        }
        this.updateCarousel();
    }
    
    prev() {
        if (this.currentIndex > 0) {
            this.currentIndex--;
        } else if (this.options.loop) {
            this.currentIndex = this.slides.length - 1;
        }
        this.updateCarousel();
    }
    
    goTo(index) {
        if (index >= 0 && index < this.slides.length) {
            this.currentIndex = index;
            this.updateCarousel();
        }
    }
}

// Initialisation des composants
document.addEventListener('DOMContentLoaded', () => {
    window.App.components = {
        modal: new ModalManager(),
        
        // Initialiser les carousels
        initCarousels: () => {
            document.querySelectorAll('[data-carousel]').forEach(carousel => {
                new CarouselManager(carousel);
            });
        },
        
        // Initialiser les tabs
        initTabs: () => {
            document.querySelectorAll('[data-tabs]').forEach(tabs => {
                new TabsManager(tabs);
            });
        },
        
        // Initialiser les accordéons
        initAccordions: () => {
            document.querySelectorAll('[data-accordion]').forEach(accordion => {
                new AccordionManager(accordion);
            });
        }
    };
    
    // Auto-initialisation
    App.components.initCarousels();
    App.components.initTabs();
    App.components.initAccordions();
});

// Animations CSS supplémentaires
const style = document.createElement('style');
style.textContent = `
    @keyframes slideDown {
        from { opacity: 0; max-height: 0; }
        to { opacity: 1; max-height: 500px; }
    }
    
    @keyframes slideUp {
        from { opacity: 1; max-height: 500px; }
        to { opacity: 0; max-height: 0; }
    }
    
    @keyframes slideOut {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(100%); }
    }
    
    .carousel-wrapper {
        position: relative;
        overflow: hidden;
    }
    
    .carousel-slides {
        display: flex;
        transition: transform 0.3s ease-out;
    }
    
    .carousel-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255, 255, 255, 0.9);
        border: none;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 10;
        transition: all 0.2s;
    }
    
    .carousel-nav:hover {
        background: rgba(255, 255, 255, 1);
        transform: translateY(-50%) scale(1.1);
    }
    
    .carousel-nav-prev {
        left: 10px;
    }
    
    .carousel-nav-next {
        right: 10px;
    }
    
    .carousel-pagination {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin-top: 16px;
    }
    
    .carousel-dot {
        width: 12px;
        height: 12px;
        border: none;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.3);
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .carousel-dot.active {
        background: var(--primary);
        transform: scale(1.2);
    }
    
    .carousel-dot:hover {
        background: var(--primary-light);
    }
`;
document.head.appendChild(style);
