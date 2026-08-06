/**
 * GetThis.World Theme Switcher
 * Author: Ryan Coleman <coleman.ryan@gmail.com>
 * 
 * Dynamic theme switching functionality
 */

class ThemeSwitcher {
    constructor() {
        this.themes = {
            'default': {
                name: 'Default Blue',
                icon: 'DF',
                primary: '#3b82f6',
                secondary: '#8b5cf6',
                accent: '#ec4899'
            },
            'ocean': {
                name: 'Ocean Breeze',
                icon: 'OC',
                primary: '#0ea5e9',
                secondary: '#06b6d4',
                accent: '#10b981'
            },
            'sunset': {
                name: 'Sunset Glow',
                icon: 'SU',
                primary: '#f59e0b',
                secondary: '#ec4899',
                accent: '#ef4444'
            },
            'forest': {
                name: 'Forest Green',
                icon: 'FG',
                primary: '#22c55e',
                secondary: '#84cc16',
                accent: '#eab308'
            },
            'purple-rain': {
                name: 'Purple Rain',
                icon: 'PR',
                primary: '#8b5cf6',
                secondary: '#a855f7',
                accent: '#ec4899'
            },
            'midnight': {
                name: 'Midnight Sky',
                icon: 'MS',
                primary: '#06b6d4',
                secondary: '#6366f1',
                accent: '#f472b6'
            },
            'neon': {
                name: 'Neon Cyber',
                icon: 'NC',
                primary: '#00ff88',
                secondary: '#00ccff',
                accent: '#ff0088'
            }
        };
        
        this.currentTheme = this.getCurrentTheme();
        this.init();
    }

    init() {
        this.createThemeSwitcher();
        this.applyTheme(this.currentTheme);
        this.bindEvents();
        console.log('Theme Switcher initialized');
    }

    getCurrentTheme() {
        // Check localStorage first
        const saved = localStorage.getItem('getthis-world-theme');
        if (saved && this.themes[saved]) {
            return saved;
        }
        
        // Check system preference
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'midnight';
        }
        
        // Default theme
        return 'default';
    }

    createThemeSwitcher() {
        // Create floating theme switcher button
        const switcher = document.createElement('div');
        switcher.id = 'theme-switcher';
        switcher.className = 'theme-switcher-container';
        
        switcher.innerHTML = `
            <button class="theme-switcher-btn glass-effect" aria-label="Change Theme">
                <span class="theme-icon">${this.themes[this.currentTheme].icon}</span>
                <span class="theme-text">Theme</span>
            </button>
            <div class="theme-menu glass-effect hidden">
                <div class="theme-menu-header">
                    <h3>Choose Theme</h3>
                </div>
                <div class="theme-options">
                    ${Object.entries(this.themes).map(([key, theme]) => `
                        <button class="theme-option ${key === this.currentTheme ? 'active' : ''}" 
                                data-theme="${key}" 
                                aria-label="Switch to ${theme.name}">
                            <span class="theme-option-icon">${theme.icon}</span>
                            <div class="theme-option-info">
                                <span class="theme-option-name">${theme.name}</span>
                                <div class="theme-option-colors">
                                    <span class="color-dot" style="background: ${theme.primary}"></span>
                                    <span class="color-dot" style="background: ${theme.secondary}"></span>
                                    <span class="color-dot" style="background: ${theme.accent}"></span>
                                </div>
                            </div>
                        </button>
                    `).join('')}
                </div>
            </div>
        `;

        // Add CSS styles
        const styles = document.createElement('style');
        styles.textContent = `
            .theme-switcher-container {
                position: fixed;
                bottom: 20px;
                right: 20px;
                z-index: 1000;
            }
            
            .theme-switcher-btn {
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 12px 16px;
                border: none;
                border-radius: 25px;
                cursor: pointer;
                color: white;
                font-weight: 500;
                transition: all 0.3s ease;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            }
            
            .theme-switcher-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 25px rgba(0, 0, 0, 0.3);
            }
            
            .theme-icon {
                font-size: 20px;
            }
            
            .theme-text {
                font-size: 14px;
            }
            
            .theme-menu {
                position: absolute;
                bottom: 60px;
                right: 0;
                width: 280px;
                border-radius: 16px;
                padding: 20px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                opacity: 0;
                transform: translateY(20px);
                transition: all 0.3s ease;
            }
            
            .theme-menu.show {
                opacity: 1;
                transform: translateY(0);
            }
            
            .theme-menu-header h3 {
                margin: 0 0 16px 0;
                color: white;
                font-size: 16px;
                font-weight: 600;
            }
            
            .theme-options {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            
            .theme-option {
                display: flex;
                align-items: center;
                gap: 12px;
                width: 100%;
                padding: 12px;
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 10px;
                background: rgba(255, 255, 255, 0.05);
                cursor: pointer;
                transition: all 0.2s ease;
            }
            
            .theme-option:hover {
                background: rgba(255, 255, 255, 0.1);
                border-color: rgba(255, 255, 255, 0.2);
                transform: translateY(-1px);
            }
            
            .theme-option.active {
                background: rgba(255, 255, 255, 0.15);
                border-color: var(--color-primary, #3b82f6);
                box-shadow: 0 0 0 2px rgba(var(--color-primary, 59, 130, 246), 0.2);
            }
            
            .theme-option-icon {
                font-size: 20px;
                width: 24px;
                text-align: center;
            }
            
            .theme-option-info {
                flex: 1;
            }
            
            .theme-option-name {
                display: block;
                color: white;
                font-weight: 500;
                font-size: 14px;
                margin-bottom: 4px;
            }
            
            .theme-option-colors {
                display: flex;
                gap: 6px;
            }
            
            .color-dot {
                width: 12px;
                height: 12px;
                border-radius: 50%;
                border: 1px solid rgba(255, 255, 255, 0.3);
            }
            
            @media (max-width: 768px) {
                .theme-switcher-container {
                    bottom: 80px;
                    right: 16px;
                }
                
                .theme-menu {
                    width: 260px;
                    right: -20px;
                }
                
                .theme-text {
                    display: none;
                }
            }
        `;
        
        document.head.appendChild(styles);
        document.body.appendChild(switcher);
    }

    bindEvents() {
        const switcherBtn = document.querySelector('.theme-switcher-btn');
        const themeMenu = document.querySelector('.theme-menu');
        const themeOptions = document.querySelectorAll('.theme-option');

        // Toggle theme menu
        switcherBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            themeMenu.classList.toggle('hidden');
            themeMenu.classList.toggle('show');
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.theme-switcher-container')) {
                themeMenu.classList.add('hidden');
                themeMenu.classList.remove('show');
            }
        });

        // Theme selection
        themeOptions.forEach(option => {
            option.addEventListener('click', (e) => {
                e.stopPropagation();
                const themeKey = option.dataset.theme;
                this.switchTheme(themeKey);
                
                // Update active state
                themeOptions.forEach(opt => opt.classList.remove('active'));
                option.classList.add('active');
                
                // Close menu
                themeMenu.classList.add('hidden');
                themeMenu.classList.remove('show');
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && themeMenu.classList.contains('show')) {
                themeMenu.classList.add('hidden');
                themeMenu.classList.remove('show');
            }
        });

        // Listen for system theme changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!localStorage.getItem('getthis-world-theme')) {
                    // Only auto-switch if user hasn't manually selected a theme
                    this.switchTheme(e.matches ? 'midnight' : 'default');
                }
            });
        }
    }

    switchTheme(themeKey) {
        if (!this.themes[themeKey]) {
            console.warn(`Theme "${themeKey}" not found`);
            return;
        }

        this.currentTheme = themeKey;
        this.applyTheme(themeKey);
        this.saveTheme(themeKey);
        this.updateSwitcherButton(themeKey);
        
        // Emit theme change event
        document.dispatchEvent(new CustomEvent('themeChanged', {
            detail: { theme: themeKey, colors: this.themes[themeKey] }
        }));
        
        console.log(`Theme switched to: ${this.themes[themeKey].name}`);
    }

    applyTheme(themeKey) {
        const body = document.documentElement;
        
        // Remove all theme data attributes
        Object.keys(this.themes).forEach(key => {
            body.removeAttribute(`data-theme`);
        });
        
        // Apply new theme
        if (themeKey !== 'default') {
            body.setAttribute('data-theme', themeKey);
        }
        
        // Add theme class for animations
        body.classList.add('theme-changing');
        setTimeout(() => {
            body.classList.remove('theme-changing');
        }, 300);
    }

    updateSwitcherButton(themeKey) {
        const themeIcon = document.querySelector('.theme-icon');
        if (themeIcon && this.themes[themeKey]) {
            themeIcon.textContent = this.themes[themeKey].icon;
        }
    }

    saveTheme(themeKey) {
        try {
            localStorage.setItem('getthis-world-theme', themeKey);
        } catch (e) {
            console.warn('Failed to save theme preference:', e);
        }
    }

    // Public API methods
    getAvailableThemes() {
        return Object.keys(this.themes);
    }

    getCurrentThemeName() {
        return this.themes[this.currentTheme]?.name || 'Unknown';
    }

    setTheme(themeKey) {
        this.switchTheme(themeKey);
    }

    // Programmatically create custom themes
    addCustomTheme(key, themeConfig) {
        if (this.themes[key]) {
            console.warn(`Theme "${key}" already exists and will be overridden`);
        }
        
        this.themes[key] = {
            name: themeConfig.name || key,
            icon: themeConfig.icon || 'CT',
            primary: themeConfig.primary || '#3b82f6',
            secondary: themeConfig.secondary || '#8b5cf6',
            accent: themeConfig.accent || '#ec4899'
        };
        
        // Refresh the theme switcher UI
        this.refreshThemeSwitcher();
        
        console.log(`Custom theme "${key}" added`);
    }

    refreshThemeSwitcher() {
        const container = document.getElementById('theme-switcher');
        if (container) {
            container.remove();
            this.createThemeSwitcher();
            this.bindEvents();
        }
    }

    // Generate theme from colors
    static generateThemeFromColors(primary, secondary, accent) {
        return {
            primary: primary,
            secondary: secondary,
            accent: accent,
            name: 'Custom Theme',
            icon: 'CT'
        };
    }

    // Get theme colors for external use
    getThemeColors(themeKey = this.currentTheme) {
        return this.themes[themeKey] || null;
    }
}

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.themeSwitcher = new ThemeSwitcher();
});

// Global utility functions
window.setTheme = function(themeKey) {
    if (window.themeSwitcher) {
        window.themeSwitcher.setTheme(themeKey);
    }
};

window.getCurrentTheme = function() {
    return window.themeSwitcher ? window.themeSwitcher.currentTheme : 'default';
};

window.addCustomTheme = function(key, config) {
    if (window.themeSwitcher) {
        window.themeSwitcher.addCustomTheme(key, config);
    }
};

// Export for use in modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ThemeSwitcher;
}
