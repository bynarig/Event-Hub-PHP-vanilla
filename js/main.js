/**
 * EventHub - Main JavaScript File
 * Client-side form validation and interactivity
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all form validations
    initFormValidation();
    initPasswordMatchValidation();
    initImagePreview();
    initEventSearch();
    initPaginationInput();
    initNavbarToggle();
});

/**
 * Generic form validation with real-time feedback
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[novalidate]');

    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');

        // Real-time validation on blur
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });

            // Clear error on focus
            input.addEventListener('focus', function() {
                clearFieldError(this);
            });

            // Validate on input for fields with errors
            input.addEventListener('input', function() {
                if (this.closest('.form-group')?.classList.contains('has-error')) {
                    validateField(this);
                }
            });
        });

        // Form submit validation
        form.addEventListener('submit', function(e) {
            let isValid = true;

            inputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });

            if (!isValid) {
                e.preventDefault();
                // Scroll to first error
                const firstError = form.querySelector('.form-group.has-error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    });
}

/**
 * Validate a single field
 * @param {HTMLElement} field - The input/select/textarea element
 * @returns {boolean} - Whether the field is valid
 */
function validateField(field) {
    const formGroup = field.closest('.form-group');
    if (!formGroup) return true;

    let isValid = true;
    let errorMessage = '';

    // Check required
    if (field.hasAttribute('required') && !field.value.trim()) {
        isValid = false;
        const label = formGroup.querySelector('label');
        const fieldName = label ? label.textContent.replace('*', '').trim() : 'Toto pole';
        errorMessage = `${fieldName} je povinné`;
    }

    // Check email format
    if (isValid && field.type === 'email' && field.value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(field.value)) {
            isValid = false;
            errorMessage = 'Neplatný formát emailu';
        }
    }

    // Check minlength
    if (isValid && field.hasAttribute('minlength') && field.value) {
        const minLength = parseInt(field.getAttribute('minlength'));
        if (field.value.length < minLength) {
            isValid = false;
            errorMessage = `Minimální délka je ${minLength} znaků`;
        }
    }

    // Check maxlength
    if (isValid && field.hasAttribute('maxlength') && field.value) {
        const maxLength = parseInt(field.getAttribute('maxlength'));
        if (field.value.length > maxLength) {
            isValid = false;
            errorMessage = `Maximální délka je ${maxLength} znaků`;
        }
    }

    // Check pattern
    if (isValid && field.hasAttribute('pattern') && field.value) {
        const pattern = new RegExp('^' + field.getAttribute('pattern') + '$');
        if (!pattern.test(field.value)) {
            isValid = false;
            errorMessage = field.title || 'Neplatný formát';
        }
    }

    // Check date min
    if (isValid && field.type === 'date' && field.hasAttribute('min') && field.value) {
        const minDate = field.getAttribute('min');
        if (minDate && field.value < minDate) {
            isValid = false;
            errorMessage = 'Datum nemůže být v minulosti';
        }
    }

    // Update UI
    if (isValid) {
        clearFieldError(field);
        if (field.value.trim()) {
            formGroup.classList.add('has-success');
        }
    } else {
        showFieldError(field, errorMessage);
    }

    return isValid;
}

/**
 * Show error message for a field
 */
function showFieldError(field, message) {
    const formGroup = field.closest('.form-group');
    if (!formGroup) return;

    formGroup.classList.add('has-error');
    formGroup.classList.remove('has-success');

    // Find or create error element
    let errorElement = formGroup.querySelector('.field-error');
    if (!errorElement) {
        errorElement = document.createElement('span');
        errorElement.className = 'field-error';
        errorElement.id = field.id + '-error';

        // Insert after input or after hint
        const hint = formGroup.querySelector('.form-hint');
        if (hint) {
            hint.after(errorElement);
        } else {
            field.after(errorElement);
        }
    }

    errorElement.textContent = message;
}

/**
 * Clear error message for a field
 */
function clearFieldError(field) {
    const formGroup = field.closest('.form-group');
    if (!formGroup) return;

    formGroup.classList.remove('has-error');

    const errorElement = formGroup.querySelector('.field-error');
    if (errorElement && !errorElement.hasAttribute('data-server-error')) {
        errorElement.remove();
    }
}

/**
 * Password match validation (cross-field validation)
 */
function initPasswordMatchValidation() {
    const password = document.getElementById('password');
    const passwordConfirm = document.getElementById('password_confirm');
    const indicator = document.getElementById('password-match-indicator');

    if (!password || !passwordConfirm) return;

    function validatePasswordMatch() {
        if (!password.value || !passwordConfirm.value) {
            if (indicator) {
                indicator.textContent = '';
                indicator.className = '';
            }
            return;
        }

        if (password.value !== passwordConfirm.value) {
            if (indicator) {
                indicator.textContent = '❌ Hesla se neshodují';
                indicator.className = 'field-error';
            }
            passwordConfirm.setCustomValidity('Hesla se neshodují');
        } else {
            if (indicator) {
                indicator.textContent = '✓ Hesla se shodují';
                indicator.className = 'field-success';
            }
            passwordConfirm.setCustomValidity('');
        }
    }

    password.addEventListener('input', validatePasswordMatch);
    passwordConfirm.addEventListener('input', validatePasswordMatch);
    passwordConfirm.addEventListener('blur', validatePasswordMatch);
}

/**
 * Image preview for file uploads
 */
function initImagePreview() {
    const imageInput = document.getElementById('image');
    const preview = document.getElementById('image-preview');

    if (!imageInput || !preview) return;

    imageInput.addEventListener('change', function() {
        const file = this.files[0];

        if (!file) {
            preview.style.display = 'none';
            preview.src = '';
            return;
        }

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showFieldError(imageInput, 'Povolené formáty: JPG, PNG, GIF, WebP');
            this.value = '';
            preview.style.display = 'none';
            return;
        }

        // Validate file size (5MB)
        const maxSize = 5 * 1024 * 1024;
        if (file.size > maxSize) {
            showFieldError(imageInput, 'Maximální velikost obrázku je 5MB');
            this.value = '';
            preview.style.display = 'none';
            return;
        }

        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            preview.classList.add('visible');
        };
        reader.readAsDataURL(file);

        clearFieldError(imageInput);
    });
}

// AJAX Search functionality for events
function initEventSearch() {
    const searchForm = document.getElementById('event-search-form');
    const searchInput = document.getElementById('event-search');
    const resultsContainer = document.getElementById('search-results');

    if (!searchForm || !searchInput || !resultsContainer) {
        return;
    }

    let searchTimeout = null;

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);

        const query = this.value.trim();

        if (query.length < 2) {
            resultsContainer.innerHTML = '';
            resultsContainer.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(function() {
            performSearch(query);
        }, 300);
    });

    function performSearch(query) {
        fetch('api/search-events.php?q=' + encodeURIComponent(query))
            .then(response => response.json())
            .then(data => {
                displayResults(data);
            })
            .catch(error => {
                console.error('Search error:', error);
                resultsContainer.innerHTML = '<div class="search-no-results">Chyba při vyhledávání</div>';
            });
    }

    function displayResults(results) {
        if (results.length === 0) {
            resultsContainer.innerHTML = '<div class="search-no-results">Žádné výsledky</div>';
            resultsContainer.style.display = 'block';
            return;
        }

        let html = '<div class="search-results-list">';
        results.forEach(event => {
            html += `
                <div class="search-result-item">
                    <a href="pages/event-detail.php?id=${event.id}">
                        <strong>${escapeHtml(event.title)}</strong><br>
                        <small class="text-muted">
                            ${event.date} | ${escapeHtml(event.location)}
                        </small>
                    </a>
                </div>
            `;
        });
        html += '</div>';

        resultsContainer.innerHTML = html;
        resultsContainer.style.display = 'block';
    }

    // Close search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchForm.contains(e.target)) {
            resultsContainer.style.display = 'none';
        }
    });
}

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Initialize pagination input for direct page navigation
 */
function initPaginationInput() {
    const paginationInput = document.getElementById('pagination-input');

    if (!paginationInput) return;

    const baseUrl = paginationInput.dataset.baseUrl;
    const queryString = paginationInput.dataset.queryString || '';
    const maxPage = parseInt(paginationInput.dataset.max, 10);

    // Handle Enter key press
    paginationInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            navigateToPage();
        }
    });

    // Handle blur event (when user clicks away)
    paginationInput.addEventListener('blur', function() {
        // Reset to current page if invalid
        const value = parseInt(this.value, 10);
        if (isNaN(value) || value < 1 || value > maxPage) {
            this.value = this.defaultValue;
        }
    });

    // Handle input validation
    paginationInput.addEventListener('input', function() {
        // Remove non-numeric characters
        this.value = this.value.replace(/[^0-9]/g, '');

        // Limit to valid range
        const value = parseInt(this.value, 10);
        if (value > maxPage) {
            this.value = maxPage;
        }
    });

    function navigateToPage() {
        const value = parseInt(paginationInput.value, 10);

        if (isNaN(value) || value < 1 || value > maxPage) {
            paginationInput.value = paginationInput.defaultValue;
            return;
        }

        // Navigate to the specified page
        window.location.href = baseUrl + value + queryString;
    }
}

/**
 * Initialize mobile navbar toggle (hamburger menu)
 */
function initNavbarToggle() {
    const navbarToggle = document.getElementById('navbar-toggle');
    const navbarCollapse = document.getElementById('navbar-collapse');

    if (!navbarToggle || !navbarCollapse) return;

    // Toggle menu on button click
    navbarToggle.addEventListener('click', function() {
        const isExpanded = this.getAttribute('aria-expanded') === 'true';

        this.setAttribute('aria-expanded', !isExpanded);
        this.classList.toggle('active');
        navbarCollapse.classList.toggle('active');
    });

    // Close menu when clicking on a link (for mobile)
    const navLinks = navbarCollapse.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 992) {
                navbarToggle.classList.remove('active');
                navbarToggle.setAttribute('aria-expanded', 'false');
                navbarCollapse.classList.remove('active');
            }
        });
    });

    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 992) {
            if (!navbarToggle.contains(e.target) && !navbarCollapse.contains(e.target)) {
                navbarToggle.classList.remove('active');
                navbarToggle.setAttribute('aria-expanded', 'false');
                navbarCollapse.classList.remove('active');
            }
        }
    });

    // Handle window resize - reset menu state on larger screens
    window.addEventListener('resize', function() {
        if (window.innerWidth > 992) {
            navbarToggle.classList.remove('active');
            navbarToggle.setAttribute('aria-expanded', 'false');
            navbarCollapse.classList.remove('active');
        }
    });
}

