/**
 * GetThis.World Main JavaScript
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Core functionality for the global business ideas platform
 */

class GetThisWorld {
    constructor() {
        this.init();
        this.bindEvents();
        this.initIntersectionObserver();
    }

    init() {
        console.log('🌍 GetThis.World initialized');
        
        // Initialize mobile menu
        this.initMobileMenu();
        
        // Initialize form handlers
        this.initForms();
        
        // Initialize tooltips
        this.initTooltips();
        
        // Initialize lazy loading
        this.initLazyLoading();
        
        // Initialize smooth scrolling
        this.initSmoothScrolling();
    }

    bindEvents() {
        // Global click handler
        document.addEventListener('click', (e) => this.handleGlobalClick(e));
        
        // Global form submission
        document.addEventListener('submit', (e) => this.handleGlobalSubmit(e));
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => this.handleKeyboard(e));
        
        // Window resize handler
        window.addEventListener('resize', this.debounce(() => {
            this.handleResize();
        }, 250));
        
        // Scroll handler for animations
        window.addEventListener('scroll', this.throttle(() => {
            this.handleScroll();
        }, 16));
    }

    initMobileMenu() {
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        
        if (mobileMenuButton && mobileMenu) {
            mobileMenuButton.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
                
                // Update button icon
                const icon = mobileMenuButton.querySelector('svg');
                if (mobileMenu.classList.contains('hidden')) {
                    icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>';
                } else {
                    icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>';
                }
            });
        }
    }

    initForms() {
        // Search form handling
        const searchForms = document.querySelectorAll('[data-search-form]');
        searchForms.forEach(form => {
            const input = form.querySelector('input[type="search"], input[type="text"]');
            if (input) {
                input.addEventListener('input', this.debounce((e) => {
                    this.handleSearch(e.target.value);
                }, 300));
            }
        });

        // Filter forms
        const filterForms = document.querySelectorAll('[data-filter-form]');
        filterForms.forEach(form => {
            form.addEventListener('change', (e) => {
                this.handleFilterChange(e);
            });
        });

        // Interest buttons
        const interestButtons = document.querySelectorAll('[data-interest-btn]');
        interestButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.handleInterestClick(btn);
            });
        });
    }

    initTooltips() {
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                this.showTooltip(e);
            });
            element.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    }

    initLazyLoading() {
        const lazyImages = document.querySelectorAll('img[data-src]');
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

        lazyImages.forEach(img => imageObserver.observe(img));
    }

    initSmoothScrolling() {
        const smoothScrollLinks = document.querySelectorAll('a[href^="#"]');
        smoothScrollLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = link.getAttribute('href').substring(1);
                const target = document.getElementById(targetId);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }

    initIntersectionObserver() {
        // Animate elements when they come into view
        const animateElements = document.querySelectorAll('[data-animate]');
        const animationObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const element = entry.target;
                    const animationType = element.dataset.animate;
                    element.classList.add(`animate-${animationType}`);
                    animationObserver.unobserve(element);
                }
            });
        }, { threshold: 0.1 });

        animateElements.forEach(element => animationObserver.observe(element));
    }

    handleGlobalClick(e) {
        // Handle modal close clicks
        if (e.target.classList.contains('modal-overlay')) {
            this.closeModal();
        }

        // Handle collaboration request clicks
        if (e.target.closest('[data-collaborate-btn]')) {
            e.preventDefault();
            const ideaId = e.target.closest('[data-collaborate-btn]').dataset.ideaId;
            this.openCollaborationModal(ideaId);
        }

        // Handle idea card clicks
        if (e.target.closest('[data-idea-card]')) {
            const card = e.target.closest('[data-idea-card]');
            const ideaId = card.dataset.ideaId;
            if (ideaId && !e.target.closest('button, a')) {
                window.location.href = `?page=showcase&id=${ideaId}`;
            }
        }
    }

    handleGlobalSubmit(e) {
        const form = e.target;
        
        // Handle collaboration form
        if (form.dataset.collaborationForm !== undefined) {
            e.preventDefault();
            this.submitCollaborationForm(form);
        }
        
        // Handle search forms
        if (form.dataset.searchForm !== undefined) {
            e.preventDefault();
            const query = form.querySelector('input').value;
            this.performSearch(query);
        }
    }

    handleKeyboard(e) {
        // Escape key closes modals
        if (e.key === 'Escape') {
            this.closeModal();
        }
        
        // Enter key on search inputs
        if (e.key === 'Enter' && e.target.type === 'search') {
            this.performSearch(e.target.value);
        }
    }

    handleResize() {
        // Close mobile menu on desktop
        if (window.innerWidth >= 768) {
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.add('hidden');
            }
        }
    }

    handleScroll() {
        const scrollTop = window.pageYOffset;
        
        // Update navigation on scroll
        const nav = document.querySelector('nav');
        if (nav) {
            if (scrollTop > 100) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        }
        
        // Parallax effect for hero elements
        const parallaxElements = document.querySelectorAll('[data-parallax]');
        parallaxElements.forEach(element => {
            const speed = element.dataset.parallax || 0.5;
            const yPos = -(scrollTop * speed);
            element.style.transform = `translate3d(0, ${yPos}px, 0)`;
        });
    }

    handleSearch(query) {
        if (query.length < 2) return;
        
        // Show search suggestions
        this.showSearchSuggestions(query);
    }

    handleFilterChange(e) {
        const form = e.target.form;
        const formData = new FormData(form);
        const params = new URLSearchParams();
        
        for (const [key, value] of formData.entries()) {
            if (value) params.set(key, value);
        }
        
        // Update URL and reload results
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        window.location.href = newUrl;
    }

    handleInterestClick(button) {
        const ideaId = button.dataset.ideaId;
        if (!ideaId) return;
        
        button.classList.add('loading');
        
        fetch(`/?ajax=record_interest&idea_id=${ideaId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                button.classList.add('interested');
                button.innerHTML = '❤️ Interested';
                
                // Update counter if exists
                const counter = button.closest('.idea-card').querySelector('.interest-count');
                if (counter) {
                    const current = parseInt(counter.textContent) || 0;
                    counter.textContent = current + 1;
                }
                
                this.showToast('Interest recorded!', 'success');
            } else {
                this.showToast(data.error || 'Failed to record interest', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            this.showToast('Network error occurred', 'error');
        })
        .finally(() => {
            button.classList.remove('loading');
        });
    }

    showSearchSuggestions(query) {
        // Implementation for search suggestions
        // This would typically fetch from an API endpoint
        console.log('Searching for:', query);
    }

    performSearch(query) {
        if (!query.trim()) return;
        
        const params = new URLSearchParams();
        params.set('page', 'showcase');
        params.set('search', query);
        
        window.location.href = `?${params.toString()}`;
    }

    openCollaborationModal(ideaId) {
        const modal = this.createCollaborationModal(ideaId);
        document.body.appendChild(modal);
        
        // Animate in
        requestAnimationFrame(() => {
            modal.classList.add('active');
        });
    }

    createCollaborationModal(ideaId) {
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Request Collaboration</h3>
                    <button class="modal-close" type="button">&times;</button>
                </div>
                <form data-collaboration-form data-idea-id="${ideaId}">
                    <div class="form-group">
                        <label class="form-label">Collaboration Type</label>
                        <select name="collaboration_type" class="form-select" required>
                            <option value="">Select type...</option>
                            <option value="cofounder">Co-founder</option>
                            <option value="partner">Business Partner</option>
                            <option value="investor">Investor</option>
                            <option value="advisor">Advisor</option>
                            <option value="employee">Employee</option>
                            <option value="freelancer">Freelancer</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Your Message</label>
                        <textarea name="message" class="form-textarea" rows="4" required 
                                  placeholder="Tell us about your interest and what you can bring to this idea..."></textarea>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label">Time Commitment (Optional)</label>
                            <select name="time_commitment" class="form-select">
                                <option value="">Select...</option>
                                <option value="part-time">Part-time</option>
                                <option value="full-time">Full-time</option>
                                <option value="weekends">Weekends</option>
                                <option value="flexible">Flexible</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Location Preference</label>
                            <select name="location_preference" class="form-select">
                                <option value="any">Any</option>
                                <option value="remote">Remote</option>
                                <option value="local">Local</option>
                                <option value="hybrid">Hybrid</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex gap-4 mt-6">
                        <button type="submit" class="btn btn-primary flex-1">
                            Send Request
                        </button>
                        <button type="button" class="btn btn-secondary modal-close">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        `;
        
        return modal;
    }

    submitCollaborationForm(form) {
        const submitBtn = form.querySelector('button[type="submit"]');
        const ideaId = form.dataset.ideaId;
        
        submitBtn.classList.add('loading');
        
        const formData = new FormData(form);
        formData.append('business_idea_id', ideaId);
        formData.append('requester_id', this.getCurrentUserId() || 'guest');
        
        fetch('/', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showToast('Collaboration request sent!', 'success');
                this.closeModal();
            } else {
                this.showToast(data.error || 'Failed to send request', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            this.showToast('Network error occurred', 'error');
        })
        .finally(() => {
            submitBtn.classList.remove('loading');
        });
    }

    closeModal() {
        const modals = document.querySelectorAll('.modal-overlay');
        modals.forEach(modal => {
            modal.classList.remove('active');
            setTimeout(() => {
                modal.remove();
            }, 300);
        });
    }

    showTooltip(e) {
        const element = e.target;
        const text = element.dataset.tooltip;
        if (!text) return;
        
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        tooltip.style.cssText = `
            position: absolute;
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
            z-index: 1000;
            pointer-events: none;
        `;
        
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.left = `${rect.left + rect.width / 2 - tooltip.offsetWidth / 2}px`;
        tooltip.style.top = `${rect.top - tooltip.offsetHeight - 8}px`;
        
        this.currentTooltip = tooltip;
    }

    hideTooltip() {
        if (this.currentTooltip) {
            this.currentTooltip.remove();
            this.currentTooltip = null;
        }
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        
        document.body.appendChild(toast);
        
        // Animate in
        requestAnimationFrame(() => {
            toast.classList.add('show');
        });
        
        // Auto remove after 4 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 4000);
    }

    getCurrentUserId() {
        // This would typically check for authentication
        // For now, return null for guest users
        return null;
    }

    // Utility functions
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    formatNumber(num) {
        if (num >= 1000000000) {
            return (num / 1000000000).toFixed(1) + 'B';
        }
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        }
        if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toString();
    }

    copyToClipboard(text) {
        if (navigator.clipboard) {
            return navigator.clipboard.writeText(text);
        } else {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            return Promise.resolve();
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.getThisWorld = new GetThisWorld();
});

// Global utility functions
window.formatCurrency = function(amount, currency = 'USD') {
    if (!amount) return 'N/A';
    
    const formatter = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
    
    return formatter.format(amount);
};

window.timeAgo = function(date) {
    const now = new Date();
    const past = new Date(date);
    const diffInSeconds = Math.floor((now - past) / 1000);
    
    const units = [
        { name: 'year', seconds: 31536000 },
        { name: 'month', seconds: 2592000 },
        { name: 'week', seconds: 604800 },
        { name: 'day', seconds: 86400 },
        { name: 'hour', seconds: 3600 },
        { name: 'minute', seconds: 60 },
        { name: 'second', seconds: 1 }
    ];
    
    for (const unit of units) {
        const count = Math.floor(diffInSeconds / unit.seconds);
        if (count >= 1) {
            return `${count} ${unit.name}${count !== 1 ? 's' : ''} ago`;
        }
    }
    
    return 'just now';
};
