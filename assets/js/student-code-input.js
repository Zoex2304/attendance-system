/**
 * Enhanced Attendance Code Input Handler
 * Improved with better UX and error handling
 */
document.addEventListener('DOMContentLoaded', function() {
    // DOM elements
    const codeInput = document.getElementById('code');
    const attendanceForm = document.getElementById('attendance-code-form');
    const submitButton = document.getElementById('submit-code-btn');
    const resultContainer = document.getElementById('result-container');
    const errorContainer = document.getElementById('error-container');
    const resultDetails = document.querySelector('.result-details');
    const errorMessage = document.querySelector('.error-message');
    const sessionSelect = document.getElementById('session_id');
    
    // Initialize UI
    if (resultContainer) resultContainer.classList.add('d-none');
    if (errorContainer) errorContainer.classList.add('d-none');
    
    // Apply formatting to code input
    if (codeInput) {
        // For better mobile UX, show numeric keyboard
        codeInput.setAttribute('inputmode', 'numeric');
        codeInput.setAttribute('pattern', '[0-9]*');
        
        // Style the code input as it's typed
        codeInput.addEventListener('input', function(e) {
            // Filter non-numeric characters
            let value = this.value.replace(/[^0-9]/g, "");
            
            // Limit to 6 digits
            if (value.length > 6) {
                value = value.substring(0, 6);
            }
            
            // Update value
            this.value = value;
            
            // Visual feedback
            if (value.length === 6) {
                this.classList.add('is-valid');
                this.classList.remove('is-invalid');
                
                // Auto submit after a brief delay (to show the complete code)
                if (attendanceForm) {
                    setTimeout(function() {
                        submitButton.click();
                    }, 500);
                }
            } else if (value.length > 0) {
                this.classList.remove('is-valid');
                this.classList.remove('is-invalid');
            }
        });
        
        // Give focus to the input field when page loads
        setTimeout(() => codeInput.focus(), 500);
    }
    
    // Handle form submission
    if (attendanceForm) {
        attendanceForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Hide previous messages
            if (resultContainer) resultContainer.classList.add('d-none');
            if (errorContainer) errorContainer.classList.add('d-none');
            
            // Get form data
            const code = codeInput.value;
            
            // Validate input
            let isValid = true;
            
            if (!code || code.length !== 6) {
                codeInput.classList.add('is-invalid');
                isValid = false;
            } else {
                codeInput.classList.remove('is-invalid');
            }
            
            // If session select exists, validate it
            if (sessionSelect && sessionSelect.required) {
                if (!sessionSelect.value) {
                    sessionSelect.classList.add('is-invalid');
                    isValid = false;
                } else {
                    sessionSelect.classList.remove('is-invalid');
                }
            }
            
            if (!isValid) {
                return false;
            }
            
            // Disable submit button and show loading
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
            
            // Prepare form data
            const formData = new FormData();
            formData.append('code', code);
            
            // Add session ID if available
            if (sessionSelect && sessionSelect.value) {
                formData.append('session_id', sessionSelect.value);
            }
            
            // Build URL parameters
            const params = new URLSearchParams();
            for (const pair of formData) {
                params.append(pair[0], pair[1]);
            }
            
            // Submit data via Fetch API
            fetch(BASE_URL + "student/attendance/submit_code", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: params.toString()
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.status === "success") {
                    // Show success message
                    resultContainer.classList.remove('d-none');
                    resultDetails.innerHTML = 
                        `Course: <strong>${data.session.course}</strong><br>` +
                        `Session: <strong>${data.session.name}</strong><br>` +
                        `Date: <strong>${data.session.date}</strong><br>` +
                        `Time: <strong>${data.session.time}</strong>`;
                    
                    // Hide the form for cleaner UX
                    attendanceForm.classList.add('d-none');
                    
                    // Add confetti effect for visual reward
                    if (typeof confetti !== 'undefined') {
                        confetti({
                            particleCount: 100,
                            spread: 70,
                            origin: { y: 0.6 }
                        });
                    }
                } else if (data.status === "warning") {
                    // For non-critical issues like already attended
                    errorContainer.classList.remove('d-none');
                    
                    // Change to warning style
                    const alertBox = errorContainer.querySelector('.alert');
                    if (alertBox) {
                        alertBox.classList.remove('alert-danger');
                        alertBox.classList.add('alert-warning');
                    }
                    
                    // Change icon
                    const icon = errorContainer.querySelector('i');
                    if (icon) {
                        icon.classList.remove('fa-exclamation-circle');
                        icon.classList.add('fa-exclamation-triangle');
                    }
                    
                    errorMessage.textContent = data.message;
                    
                    // Re-enable submit button
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-check-circle me-1"></i> Submit Attendance';
                } else {
                    // Show error message
                    errorContainer.classList.remove('d-none');
                    
                    // Ensure error styling
                    const alertBox = errorContainer.querySelector('.alert');
                    if (alertBox) {
                        alertBox.classList.remove('alert-warning');
                        alertBox.classList.add('alert-danger');
                    }
                    
                    // Ensure error icon
                    const icon = errorContainer.querySelector('i');
                    if (icon) {
                        icon.classList.remove('fa-exclamation-triangle');
                        icon.classList.add('fa-exclamation-circle');
                    }
                    
                    errorMessage.textContent = data.message;
                    
                    // Re-enable submit button
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-check-circle me-1"></i> Submit Attendance';
                    
                    // Clear and focus the input for retry
                    codeInput.value = '';
                    codeInput.focus();
                }
            })
            .catch(error => {
                console.error("AJAX Error:", error);
                
                // Show error message
                errorContainer.classList.remove('d-none');
                errorMessage.textContent = "Failed to connect to server. Please check your internet connection.";
                
                // Re-enable submit button
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-check-circle me-1"></i> Submit Attendance';
            });
        });
    }
    
    // If we have a session select dropdown, make it more user-friendly
    if (sessionSelect) {
        // Handle session selection change
        sessionSelect.addEventListener('change', function() {
            if (this.value) {
                this.classList.add('is-valid');
                this.classList.remove('is-invalid');
            } else {
                this.classList.remove('is-valid');
            }
        });
        
        // If there's only one session, auto-select it
        if (sessionSelect.options.length === 2) { // First is placeholder, second is the only option
            sessionSelect.selectedIndex = 1;
            sessionSelect.dispatchEvent(new Event('change'));
        }
    }
});