/**
 * Theme Management - Dark/Light Mode
 * SarprasONE
 */

(function () {
    'use strict';

    const THEME_KEY = 'sarpras-theme';
    const THEME_DARK = 'dark';
    const THEME_LIGHT = 'light';

    class ThemeManager {
        constructor() {
            this.currentTheme = this.getStoredTheme() || this.getSystemTheme();
            this.init();
        }

        init() {
            this.applyTheme(this.currentTheme);
            this.setupToggleButton();
            this.watchSystemTheme();
        }

        getStoredTheme() {
            return localStorage.getItem(THEME_KEY);
        }

        getSystemTheme() {
            return window.matchMedia('(prefers-color-scheme: dark)').matches
                ? THEME_DARK
                : THEME_LIGHT;
        }

        applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            this.currentTheme = theme;
            localStorage.setItem(THEME_KEY, theme);
            this.updateToggleButton();
        }

        toggleTheme() {
            const newTheme = this.currentTheme === THEME_DARK ? THEME_LIGHT : THEME_DARK;
            this.applyTheme(newTheme);

            // Add smooth transition
            document.documentElement.style.transition = 'background 0.3s ease, color 0.3s ease';
            setTimeout(() => {
                document.documentElement.style.transition = '';
            }, 300);
        }

        setupToggleButton() {
            // Find the toggle button in sidebar
            const button = document.getElementById('theme-toggle');
            if (button) {
                button.addEventListener('click', () => this.toggleTheme());
                this.toggleButton = button;
                this.updateToggleButton();
            }
        }

        updateToggleButton() {
            if (this.toggleButton) {
                const icon = this.toggleButton.querySelector('.theme-icon');
                const text = this.toggleButton.querySelector('.theme-text');

                if (this.currentTheme === THEME_DARK) {
                    if (icon) icon.textContent = '☀️';
                    if (text) text.textContent = 'Light Mode';
                } else {
                    if (icon) icon.textContent = '🌙';
                    if (text) text.textContent = 'Dark Mode';
                }
            }
        }

        watchSystemTheme() {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!this.getStoredTheme()) {
                    this.applyTheme(e.matches ? THEME_DARK : THEME_LIGHT);
                }
            });
        }
    }

    // Initialize theme manager when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => new ThemeManager());
    } else {
        new ThemeManager();
    }
})();

