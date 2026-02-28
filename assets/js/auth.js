/**
 * Authentication Module
 * Handles login, registration, and other authentication-related functionality
 * 
 * @module AuthenticationModule
 */
class AuthenticationModule {
    /**
     * Initialize the authentication module
     */
    constructor() {
        this.initializePasswordToggles();
        this.initializeFormValidation();
        this.initializeRememberMe();
    }

    /**
     * Initialize password toggles
     */
    initializePasswordToggles() {
        const toggleButtons = document.querySelectorAll('.password-toggle');
        
        toggleButtons.forEach(button => {
            button.addEventListener('click', () => {
                const passwordInput = button.closest('.input-group').querySelector('input');
                const icon = button.querySelector('i');
                
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });
    }

    /**
     * Initialize form validation
     */
    initializeFormValidation() {
        // Admin Login Form
        const adminLoginForm = document.querySelector('.admin-login-form');
        if (adminLoginForm) {
            adminLoginForm.addEventListener('submit', (e) => {
                if (!this.validateLoginForm(adminLoginForm)) {
                    e.preventDefault();
                }
            });
        }

        // Admin Register Form
        const adminRegisterForm = document.querySelector('.admin-register-form');
        if (adminRegisterForm) {
            adminRegisterForm.addEventListener('submit', (e) => {
                if (!this.validateRegisterForm(adminRegisterForm)) {
                    e.preventDefault();
                }
            });
        }
    }

    /**
     * Validate login form
     * @param {HTMLFormElement} form - The form to validate
     * @returns {boolean} - Whether the form is valid
     */
    validateLoginForm(form) {
        let isValid = true;
        
        // Identity validation
        const identity = form.querySelector('#identity');
        if (identity.value.trim() === '') {
            this.showInputError(identity, 'Email or username is required');
            isValid = false;
        } else {
            this.clearInputError(identity);
        }
        
        // Password validation
        const password = form.querySelector('#password');
        if (password.value.trim() === '') {
            this.showInputError(password, 'Password is required');
            isValid = false;
        } else {
            this.clearInputError(password);
        }
        
        return isValid;
    }

    /**
     * Validate register form
     * @param {HTMLFormElement} form - The form to validate
     * @returns {boolean} - Whether the form is valid
     */
    validateRegisterForm(form) {
        let isValid = true;
        
        // Username validation
        const username = form.querySelector('#username');
        if (username.value.trim() === '') {
            this.showInputError(username, 'Username is required');
            isValid = false;
        } else if (username.value.trim().length < 4) {
            this.showInputError(username, 'Username must be at least 4 characters');
            isValid = false;
        } else {
            this.clearInputError(username);
        }
        
        // Email validation
        const email = form.querySelector('#email');
        if (email.value.trim() === '') {
            this.showInputError(email, 'Email is required');
            isValid = false;
        } else if (!this.isValidEmail(email.value.trim())) {
            this.showInputError(email, 'Please enter a valid email address');
            isValid = false;
        } else {
            this.clearInputError(email);
        }
        
        // Password validation
        const password = form.querySelector('#password');
        if (password.value.trim() === '') {
            this.showInputError(password, 'Password is required');
            isValid = false;
        } else if (password.value.trim().length < 8) {
            this.showInputError(password, 'Password must be at least 8 characters');
            isValid = false;
        } else {
            this.clearInputError(password);
        }
        
        // Confirm password validation
        const confirmPassword = form.querySelector('#confirm_password');
        if (confirmPassword.value.trim() === '') {
            this.showInputError(confirmPassword, 'Please confirm your password');
            isValid = false;
        } else if (confirmPassword.value.trim() !== password.value.trim()) {
            this.showInputError(confirmPassword, 'Passwords do not match');
            isValid = false;
        } else {
            this.clearInputError(confirmPassword);
        }
        
        // Full name validation
        const fullName = form.querySelector('#full_name');
        if (fullName.value.trim() === '') {
            this.showInputError(fullName, 'Full name is required');
            isValid = false;
        } else {
            this.clearInputError(fullName);
        }
        
        // Position validation
        const position = form.querySelector('#position');
        if (position.value.trim() === '') {
            this.showInputError(position, 'Position is required');
            isValid = false;
        } else {
            this.clearInputError(position);
        }
        
        return isValid;
    }

    /**
     * Show error message for an input
     * @param {HTMLElement} input - The input element
     * @param {string} message - The error message
     */
    showInputError(input, message) {
        const inputGroup = input.closest('.input-group') || input.parentElement;
        const errorElement = inputGroup.querySelector('.invalid-feedback') || document.createElement('div');
        
        // Add error class to input
        input.classList.add('is-invalid');
        
        // Create or update error message
        errorElement.className = 'invalid-feedback';
        errorElement.textContent = message;
        
        // Add error message after input group
        if (!inputGroup.nextElementSibling || !inputGroup.nextElementSibling.classList.contains('invalid-feedback')) {
            inputGroup.parentNode.insertBefore(errorElement, inputGroup.nextElementSibling);
        }
    }

    /**
     * Clear error message for an input
     * @param {HTMLElement} input - The input element
     */
    clearInputError(input) {
        const inputGroup = input.closest('.input-group') || input.parentElement;
        const errorElement = inputGroup.nextElementSibling;
        
        // Remove error class from input
        input.classList.remove('is-invalid');
        
        // Remove error message
        if (errorElement && errorElement.classList.contains('invalid-feedback')) {
            errorElement.remove();
        }
    }

    /**
     * Check if an email is valid
     * @param {string} email - The email to validate
     * @returns {boolean} - Whether the email is valid
     */
    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    /**
     * Initialize remember me functionality
     */
    initializeRememberMe() {
        const rememberCheckbox = document.querySelector('#remember');
        if (rememberCheckbox) {
            // Check if there's a stored preference
            const remembered = localStorage.getItem('remember_me_preference');
            if (remembered === 'true') {
                rememberCheckbox.checked = true;
            }
            
            // Save preference when changed
            rememberCheckbox.addEventListener('change', () => {
                localStorage.setItem('remember_me_preference', rememberCheckbox.checked);
            });
        }
    }
}

// Initialize the authentication module when the DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.authModule = new AuthenticationModule();
});