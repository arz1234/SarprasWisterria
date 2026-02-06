/**
 * Advanced Search & Filter Component
 * SarprasONE - TIER 2 Feature
 */

class AdvancedSearch {
    constructor(options = {}) {
        this.searchInput = options.searchInput;
        this.filterPanel = options.filterPanel;
        this.resultsContainer = options.resultsContainer;
        this.apiEndpoint = options.apiEndpoint;
        this.debounceDelay = options.debounceDelay || 300;
        this.minChars = options.minChars || 2;

        this.filters = {};
        this.sortBy = 'name_asc';
        this.currentPage = 1;
        this.debounceTimer = null;

        this.init();
    }

    init() {
        if (this.searchInput) {
            this.setupSearch();
        }
        this.loadPreferences();
        this.setupEventListeners();
    }

    setupSearch() {
        // Search input with debounce
        this.searchInput.addEventListener('input', (e) => {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => {
                this.performSearch(e.target.value);
            }, this.debounceDelay);
        });

        // Auto-complete
        this.searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                this.navigateAutocomplete(e.key);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                this.selectAutocomplete();
            }
        });
    }

    setupEventListeners() {
        // Filter changes
        document.querySelectorAll('.filter-input').forEach(input => {
            input.addEventListener('change', () => {
                this.updateFilters();
                this.performSearch();
            });
        });

        // Sort change
        const sortSelect = document.getElementById('sortBy');
        if (sortSelect) {
            sortSelect.addEventListener('change', (e) => {
                this.sortBy = e.target.value;
                this.performSearch();
            });
        }

        // Clear filters
        const clearBtn = document.getElementById('clearFilters');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                this.clearFilters();
            });
        }

        // Save preferences
        const saveBtn = document.getElementById('savePreferences');
        if (saveBtn) {
            saveBtn.addEventListener('click', () => {
                this.savePreferences();
            });
        }
    }

    updateFilters() {
        this.filters = {};

        // Category filter
        const category = document.getElementById('filterCategory')?.value;
        if (category) this.filters.category = category;

        // Condition filters (checkboxes)
        const conditions = [];
        document.querySelectorAll('input[name="condition[]"]:checked').forEach(cb => {
            conditions.push(cb.value);
        });
        if (conditions.length > 0) this.filters.condition = conditions;

        // Stock range
        const stockMin = document.getElementById('stockMin')?.value;
        const stockMax = document.getElementById('stockMax')?.value;
        if (stockMin) this.filters.stock_min = stockMin;
        if (stockMax) this.filters.stock_max = stockMax;

        // Date range
        const dateFrom = document.getElementById('dateFrom')?.value;
        const dateTo = document.getElementById('dateTo')?.value;
        if (dateFrom) this.filters.date_from = dateFrom;
        if (dateTo) this.filters.date_to = dateTo;

        // Status filter (for borrowings)
        const status = document.getElementById('filterStatus')?.value;
        if (status) this.filters.status = status;
    }

    async performSearch(query = '') {
        const searchQuery = query || this.searchInput?.value || '';

        // Show loading
        this.showLoading();

        try {
            const params = new URLSearchParams({
                q: searchQuery,
                sort: this.sortBy,
                page: this.currentPage,
                ...this.filters
            });

            const response = await fetch(`${this.apiEndpoint}?${params}`);
            const data = await response.json();

            if (data.success) {
                this.displayResults(data.results, data.total);

                // Show auto-complete if query length >= minChars
                if (searchQuery.length >= this.minChars && data.suggestions) {
                    this.showAutocomplete(data.suggestions);
                } else {
                    this.hideAutocomplete();
                }
            } else {
                this.showError(data.message || 'Search failed');
            }
        } catch (error) {
            console.error('Search error:', error);
            this.showError('An error occurred during search');
        } finally {
            this.hideLoading();
        }
    }

    displayResults(results, total) {
        if (!this.resultsContainer) return;

        // Update results count
        const countEl = document.getElementById('resultsCount');
        if (countEl) {
            countEl.textContent = `Showing ${results.length} of ${total} results`;
        }

        // Clear and populate results
        this.resultsContainer.innerHTML = '';

        if (results.length === 0) {
            this.resultsContainer.innerHTML = `
                <div class="empty-state">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">🔍</div>
                    <p>No results found</p>
                    <button class="btn btn-outline-primary" onclick="advancedSearch.clearFilters()">
                        Clear Filters
                    </button>
                </div>
            `;
            return;
        }

        results.forEach(item => {
            const resultEl = this.createResultElement(item);
            this.resultsContainer.appendChild(resultEl);
        });
    }

    createResultElement(item) {
        // This will be overridden based on the type of search
        const div = document.createElement('div');
        div.className = 'search-result-item';
        div.innerHTML = `
            <h4>${item.name || item.title}</h4>
            <p>${item.description || ''}</p>
        `;
        return div;
    }

    showAutocomplete(suggestions) {
        let autocompleteEl = document.getElementById('autocomplete');

        if (!autocompleteEl) {
            autocompleteEl = document.createElement('div');
            autocompleteEl.id = 'autocomplete';
            autocompleteEl.className = 'autocomplete-dropdown';
            this.searchInput.parentElement.appendChild(autocompleteEl);
        }

        autocompleteEl.innerHTML = suggestions.map((suggestion, index) => `
            <div class="autocomplete-item" data-index="${index}" data-value="${suggestion.value}">
                <strong>${this.highlightMatch(suggestion.label, this.searchInput.value)}</strong>
                ${suggestion.meta ? `<small>${suggestion.meta}</small>` : ''}
            </div>
        `).join('');

        autocompleteEl.style.display = 'block';

        // Add click handlers
        autocompleteEl.querySelectorAll('.autocomplete-item').forEach(item => {
            item.addEventListener('click', () => {
                this.searchInput.value = item.dataset.value;
                this.hideAutocomplete();
                this.performSearch();
            });
        });
    }

    hideAutocomplete() {
        const autocompleteEl = document.getElementById('autocomplete');
        if (autocompleteEl) {
            autocompleteEl.style.display = 'none';
        }
    }

    navigateAutocomplete(direction) {
        const autocompleteEl = document.getElementById('autocomplete');
        if (!autocompleteEl || autocompleteEl.style.display === 'none') return;

        const items = autocompleteEl.querySelectorAll('.autocomplete-item');
        const current = autocompleteEl.querySelector('.autocomplete-item.active');
        let index = current ? parseInt(current.dataset.index) : -1;

        if (direction === 'ArrowDown') {
            index = (index + 1) % items.length;
        } else {
            index = index <= 0 ? items.length - 1 : index - 1;
        }

        items.forEach(item => item.classList.remove('active'));
        items[index].classList.add('active');
    }

    selectAutocomplete() {
        const autocompleteEl = document.getElementById('autocomplete');
        if (!autocompleteEl) return;

        const active = autocompleteEl.querySelector('.autocomplete-item.active');
        if (active) {
            this.searchInput.value = active.dataset.value;
            this.hideAutocomplete();
            this.performSearch();
        }
    }

    highlightMatch(text, query) {
        if (!query) return text;
        const regex = new RegExp(`(${query})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }

    clearFilters() {
        // Reset all filter inputs
        document.querySelectorAll('.filter-input').forEach(input => {
            if (input.type === 'checkbox') {
                input.checked = false;
            } else {
                input.value = '';
            }
        });

        // Reset search input
        if (this.searchInput) {
            this.searchInput.value = '';
        }

        // Reset filters object
        this.filters = {};
        this.sortBy = 'name_asc';

        // Perform search with cleared filters
        this.performSearch();
    }

    savePreferences() {
        const preferences = {
            filters: this.filters,
            sortBy: this.sortBy,
            timestamp: Date.now()
        };

        localStorage.setItem('search_preferences', JSON.stringify(preferences));

        // Show success message
        this.showMessage('Search preferences saved!', 'success');
    }

    loadPreferences() {
        const saved = localStorage.getItem('search_preferences');
        if (!saved) return;

        try {
            const preferences = JSON.parse(saved);

            // Apply saved filters
            if (preferences.filters) {
                this.filters = preferences.filters;
                this.applyFiltersToUI();
            }

            // Apply saved sort
            if (preferences.sortBy) {
                this.sortBy = preferences.sortBy;
                const sortSelect = document.getElementById('sortBy');
                if (sortSelect) {
                    sortSelect.value = this.sortBy;
                }
            }
        } catch (error) {
            console.error('Error loading preferences:', error);
        }
    }

    applyFiltersToUI() {
        // Apply category
        if (this.filters.category) {
            const categorySelect = document.getElementById('filterCategory');
            if (categorySelect) categorySelect.value = this.filters.category;
        }

        // Apply conditions
        if (this.filters.condition) {
            this.filters.condition.forEach(cond => {
                const checkbox = document.querySelector(`input[name="condition[]"][value="${cond}"]`);
                if (checkbox) checkbox.checked = true;
            });
        }

        // Apply stock range
        if (this.filters.stock_min) {
            const stockMin = document.getElementById('stockMin');
            if (stockMin) stockMin.value = this.filters.stock_min;
        }
        if (this.filters.stock_max) {
            const stockMax = document.getElementById('stockMax');
            if (stockMax) stockMax.value = this.filters.stock_max;
        }

        // Apply date range
        if (this.filters.date_from) {
            const dateFrom = document.getElementById('dateFrom');
            if (dateFrom) dateFrom.value = this.filters.date_from;
        }
        if (this.filters.date_to) {
            const dateTo = document.getElementById('dateTo');
            if (dateTo) dateTo.value = this.filters.date_to;
        }
    }

    showLoading() {
        const loader = document.getElementById('searchLoader');
        if (loader) loader.style.display = 'block';
    }

    hideLoading() {
        const loader = document.getElementById('searchLoader');
        if (loader) loader.style.display = 'none';
    }

    showError(message) {
        const errorEl = document.getElementById('searchError');
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.style.display = 'block';
            setTimeout(() => {
                errorEl.style.display = 'none';
            }, 5000);
        }
    }

    showMessage(message, type = 'info') {
        // Create toast notification
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            background: var(--${type === 'success' ? 'success' : 'info'});
            color: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            z-index: 10000;
            animation: slideInRight 0.3s ease;
        `;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
}

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AdvancedSearch;
}
