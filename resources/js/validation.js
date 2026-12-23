/**
 * Client-Side Validation Feedback
 *
 * Provides real-time validation feedback for forms:
 * - Visual indicators (checkmarks, X marks)
 * - Real-time validation on blur
 * - Password strength meter
 * - Email format validation
 * - Custom validation rules
 */

class FormValidator {
    constructor(formSelector) {
        this.form = document.querySelector(formSelector);
        if (!this.form) return;

        this.init();
    }

    init() {
        // Validate on blur
        this.form.querySelectorAll('input, textarea, select').forEach(field => {
            field.addEventListener('blur', () => this.validateField(field));
            field.addEventListener('input', () => this.clearValidation(field));
        });

        // Form submission validation
        this.form.addEventListener('submit', (e) => this.validateForm(e));
    }

    validateField(field) {
        const value = field.value.trim();
        const isValid = this.checkField(field, value);

        this.showValidationIndicator(field, isValid);

        return isValid;
    }

    checkField(field, value) {
        // Required field
        if (field.hasAttribute('required') && !value) {
            return false;
        }

        // Email validation
        if (field.type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                return false;
            }
        }

        // URL validation
        if (field.type === 'url' && value) {
            try {
                new URL(value);
            } catch {
                return false;
            }
        }

        // Min/Max length
        if (field.minLength > 0 && value.length < field.minLength) {
            return false;
        }

        if (field.maxLength > 0 && value.length > field.maxLength) {
            return false;
        }

        // Pattern validation
        if (field.pattern && value) {
            const regex = new RegExp(field.pattern);
            if (!regex.test(value)) {
                return false;
            }
        }

        return true;
    }

    showValidationIndicator(field, isValid) {
        const container = field.closest('.field-container') || field.parentElement;

        // Remove existing indicators
        const existingIndicator = container.querySelector('.validation-indicator');
        if (existingIndicator) {
            existingIndicator.remove();
        }

        // Remove existing validation classes
        field.classList.remove('border-emerald-500', 'border-rose-500');

        if (!field.value.trim()) {
            return; // Don't show indicator for empty optional fields
        }

        // Add validation class to field
        field.classList.add(isValid ? 'border-emerald-500' : 'border-rose-500');

        // Create indicator
        const indicator = document.createElement('div');
        indicator.className = 'validation-indicator absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none';
        indicator.innerHTML = isValid
            ? '<svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>'
            : '<svg class="w-5 h-5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>';

        // Ensure container is relative for absolute positioning
        if (getComputedStyle(container).position === 'static') {
            container.style.position = 'relative';
        }

        container.appendChild(indicator);
    }

    clearValidation(field) {
        field.classList.remove('border-emerald-500', 'border-rose-500');

        const container = field.closest('.field-container') || field.parentElement;
        const indicator = container.querySelector('.validation-indicator');
        if (indicator) {
            indicator.remove();
        }
    }

    validateForm(e) {
        let isValid = true;

        this.form.querySelectorAll('input, textarea, select').forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });

        if (!isValid) {
            e.preventDefault();
            this.showFormError('Please fix the errors above');
        }
    }

    showFormError(message) {
        let errorContainer = this.form.querySelector('.form-error');

        if (!errorContainer) {
            errorContainer = document.createElement('div');
            errorContainer.className = 'form-error mb-4 p-3 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 text-sm text-rose-700 dark:text-rose-400';
            this.form.insertBefore(errorContainer, this.form.firstChild);
        }

        errorContainer.textContent = message;
        errorContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

/**
 * Password Strength Meter
 */
class PasswordStrengthMeter {
    constructor(inputSelector, meterSelector) {
        this.input = document.querySelector(inputSelector);
        this.meter = document.querySelector(meterSelector);

        if (!this.input || !this.meter) return;

        this.init();
    }

    init() {
        this.input.addEventListener('input', () => this.updateMeter());
    }

    updateMeter() {
        const password = this.input.value;
        const strength = this.calculateStrength(password);

        this.meter.innerHTML = this.renderMeter(strength);
    }

    calculateStrength(password) {
        let score = 0;

        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
        if (/\d/.test(password)) score++;
        if(/[!@#$%^&*(),.?":{}|<>]/.test(password)) score++;

        return score;
    }

    renderMeter(strength) {
        const levels = [
            { label: 'Very Weak', color: 'bg-rose-500', width: '20%' },
            { label: 'Weak', color: 'bg-orange-500', width: '40%' },
            { label: 'Fair', color: 'bg-yellow-500', width: '60%' },
            { label: 'Strong', color: 'bg-emerald-500', width: '80%' },
            { label: 'Very Strong', color: 'bg-emerald-600', width: '100%' },
        ];

        const level = levels[strength] || levels[0];

        return `
            <div class="mt-2">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Password Strength</span>
                    <span class="text-xs font-bold ${level.color.replace('bg-', 'text-')}">${level.label}</span>
                </div>
                <div class="h-2 bg-slate-200 dark:bg-white/10 rounded-full overflow-hidden">
                    <div class="h-full ${level.color} transition-all duration-300" style="width: ${level.width}"></div>
                </div>
            </div>
        `;
    }
}

/**
 * Auto-initialize validators
 */
document.addEventListener('DOMContentLoaded', () => {
    // Auto-initialize forms with data-validate attribute
    document.querySelectorAll('form[data-validate]').forEach(form => {
        new FormValidator(`form[data-validate="${form.dataset.validate}"]`);
    });

    // Auto-initialize password strength meters
    document.querySelectorAll('input[data-password-strength]').forEach(input => {
        const meterId = input.dataset.passwordStrength;
        new PasswordStrengthMeter(`input[data-password-strength="${meterId}"]`, `#${meterId}-meter`);
    });
});

// Export for manual initialization
window.FormValidator = FormValidator;
window.PasswordStrengthMeter = PasswordStrengthMeter;