/**
 * Advanced QR Code Generator for Attendance System
 * This script handles the QR code generation, refresh, and lifecycle management
 * with improved error handling and user experience
 */
document.addEventListener('DOMContentLoaded', function() {
    // Get DOM elements
    const generateQrBtn = document.getElementById('generateQrBtn');
    const qrContainer = document.getElementById('qrContainer');
    const qrImage = document.getElementById('qrImage');
    const randomCode = document.getElementById('randomCode');
    const expiryTime = document.getElementById('expiryTime');
    const downloadQrBtn = document.getElementById('downloadQrBtn');
    const qrErrorContainer = document.getElementById('qrErrorContainer');
    const qrErrorMessage = document.getElementById('qrErrorMessage');
    
    // State management
    let countdownInterval;
    let autoRefreshInterval;
    let sessionEndTime;
    let sessionEndTimeReached = false;
    let consecutiveErrors = 0;
    const MAX_CONSECUTIVE_ERRORS = 3; // Stop after 3 consecutive errors
    
    // Check if we have QR settings
    const qrSettings = document.getElementById('qrSettings');
    const autoRefresh = qrSettings && qrSettings.getAttribute('data-auto-refresh') === 'true';
    const refreshInterval = qrSettings ? parseInt(qrSettings.getAttribute('data-refresh-interval') || '20') : 20;
    
    // Parse session end time if available
    if (qrSettings && qrSettings.getAttribute('data-session-end')) {
        sessionEndTime = new Date(qrSettings.getAttribute('data-session-end'));
        console.log("Session end time:", sessionEndTime);
        
        // Check if session has already ended
        if (new Date() > sessionEndTime) {
            sessionEndTimeReached = true;
            if (generateQrBtn) {
                generateQrBtn.disabled = true;
                generateQrBtn.innerHTML = '<i class="fas fa-clock"></i> Session Ended';
            }
            showError('This session has already ended. QR code generation is not available.');
        }
    }
    
    // Initialize UI state
    if (qrErrorContainer) qrErrorContainer.style.display = 'none';
    
    // Check if we have the generate button
    if (generateQrBtn) {
        // Add click handler to generate button
        generateQrBtn.addEventListener('click', function() {
            const sessionId = this.getAttribute('data-session-id');
            if (sessionId) {
                generateQR(sessionId);
            } else {
                showError('No session ID found. Please select an active session.');
            }
        });
        
        // Auto-generate QR code on page load if auto_refresh is enabled
        if (autoRefresh && !sessionEndTimeReached) {
            const sessionId = generateQrBtn.getAttribute('data-session-id');
            if (sessionId) {
                console.log("Auto-generating QR code...");
                generateQR(sessionId);
                
                // Set up auto-refresh interval
                setupAutoRefresh(sessionId);
                
                // Check if session has ended every 15 seconds
                const endTimeCheckInterval = setInterval(function() {
                    if (checkSessionEndTime() || sessionEndTimeReached || consecutiveErrors >= MAX_CONSECUTIVE_ERRORS) {
                        clearInterval(endTimeCheckInterval);
                    }
                }, 15000);
            }
        }
    }
    
    /**
     * Set up auto-refresh for QR code
     * @param {string} sessionId The session ID
     */
    function setupAutoRefresh(sessionId) {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
        }
        
        autoRefreshInterval = setInterval(function() {
            // Only refresh if session hasn't ended and we're not having repeated errors
            if (!sessionEndTimeReached && consecutiveErrors < MAX_CONSECUTIVE_ERRORS) {
                console.log("Auto-refreshing QR code...");
                generateQR(sessionId);
            } else {
                // Stop the refresh interval
                stopAllIntervals();
            }
        }, refreshInterval * 1000);
    }
    
    /**
     * Stop all active intervals
     */
    function stopAllIntervals() {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
            autoRefreshInterval = null;
        }
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
    }
    
    /**
     * Check if session has ended
     * @returns {boolean} True if session has ended
     */
    function checkSessionEndTime() {
        if (sessionEndTime) {
            const now = new Date();
            if (now >= sessionEndTime) {
                stopAllIntervals();
                sessionEndTimeReached = true;
                hideElement(qrContainer);
                showError('Session has ended. QR code generation is no longer available.');
                
                // Disable generate button
                if (generateQrBtn) {
                    generateQrBtn.disabled = true;
                    generateQrBtn.innerHTML = '<i class="fas fa-clock"></i> Session Ended';
                }
                
                return true;
            }
        }
        return false;
    }
    
    /**
     * Handle session end
     */
    function handleSessionEnd() {
        stopAllIntervals();
        sessionEndTimeReached = true;
        hideElement(qrContainer);
        
        // Disable generate button
        if (generateQrBtn) {
            generateQrBtn.disabled = true;
            generateQrBtn.innerHTML = '<i class="fas fa-clock"></i> Session Ended';
        }
    }
    
    /**
     * Generate QR code for the given session
     * @param {string} sessionId The session ID
     */
    function generateQR(sessionId) {
        // Don't try to generate if session has ended or too many errors
        if (sessionEndTimeReached || consecutiveErrors >= MAX_CONSECUTIVE_ERRORS) {
            stopAllIntervals();
            return;
        }
        
        // Clear previous countdown
        if (countdownInterval) {
            clearInterval(countdownInterval);
        }
        
        // Show loading state
        if (generateQrBtn) {
            generateQrBtn.disabled = true;
            generateQrBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Generating...';
        }
        
        // Hide previous errors
        hideElement(qrErrorContainer);
        
        // Make AJAX request to generate QR code
        fetch(BASE_URL + 'teacher/attendance/ajax_generate_qr', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'session_id=' + sessionId
        })
        .then(response => {
            if (!response.ok) {
                consecutiveErrors++; // Increment error counter
                
                // If we get a 400 or 404 response, the session likely ended
                if (response.status === 400 || response.status === 404) {
                    handleSessionEnd();
                    showError('Session has ended or is no longer available.');
                }
                
                // If too many consecutive errors, stop trying
                if (consecutiveErrors >= MAX_CONSECUTIVE_ERRORS) {
                    stopAllIntervals();
                    showError('Stopped refreshing due to repeated errors. Please reload the page if needed.');
                }
                
                throw new Error('Network response was not ok: ' + response.status);
            }
            
            // Reset error counter on success
            consecutiveErrors = 0;
            return response.json();
        })
        .then(data => {
            // Re-enable generate button
            if (generateQrBtn) {
                generateQrBtn.disabled = false;
                generateQrBtn.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
            }
            
            // Check if session has ended
            if (data.status === 'error') {
                if (data.session_ended || data.message.toLowerCase().includes('session has ended')) {
                    handleSessionEnd();
                }
                
                // Show error message
                hideElement(qrContainer);
                showError(data.message);
                
                return;
            }
            
            if (data.status === 'success') {
                // Store session end time for checking
                if (data.session && data.session.end_time) {
                    const endTimeParts = data.session.end_time.split(':');
                    const now = new Date();
                    const endTime = new Date();
                    endTime.setHours(parseInt(endTimeParts[0]), parseInt(endTimeParts[1]), 0);
                    
                    // If current time is past end time, stop refreshing
                    if (now > endTime) {
                        handleSessionEnd();
                        showError('Session has ended. QR code generation is no longer available.');
                        return;
                    }
                    
                    sessionEndTime = endTime;
                }
                
                // Display QR code
                qrImage.src = data.qr_code.qr_image;
                qrImage.alt = "QR Code for session " + data.session.name;
                
                // Display random code
                if (randomCode) {
                    randomCode.textContent = data.qr_code.random_code;
                }
                
                // Set the download link
                if (downloadQrBtn) {
                    downloadQrBtn.href = data.qr_code.qr_image;
                    downloadQrBtn.download = "attendance_qr_" + data.session.name.replace(/[^a-z0-9]/gi, '_').toLowerCase() + ".png";
                }
                
                // Show QR container
                showElement(qrContainer);
                
                // Start countdown
                let timeLeft = Math.floor(data.qr_code.expiry_time);
                
                // Use refresh interval if auto-refresh is enabled
                if (autoRefresh) {
                    timeLeft = refreshInterval;
                }
                
                if (expiryTime) {
                    expiryTime.textContent = timeLeft;
                }
                
                countdownInterval = setInterval(function() {
                    timeLeft--;
                    
                    if (expiryTime) {
                        expiryTime.textContent = timeLeft;
                        
                        // Visual indication when time is running low
                        if (timeLeft <= 5) {
                            expiryTime.classList.add('text-danger', 'fw-bold');
                        } else {
                            expiryTime.classList.remove('text-danger', 'fw-bold');
                        }
                    }
                    
                    if (timeLeft <= 0) {
                        clearInterval(countdownInterval);
                        // If not auto-refresh, hide the QR code when expired
                        if (!autoRefresh) {
                            hideElement(qrContainer);
                            showError('QR code has expired. Generate a new one.');
                        }
                    }
                }, 1000);
            } else {
                showError(data.message || 'Failed to generate QR code.');
            }
        })
        .catch(error => {
            console.error('Error fetching QR code:', error);
            
            // Only update UI if not already handled by the response.ok check
            if (consecutiveErrors < MAX_CONSECUTIVE_ERRORS) {
                if (generateQrBtn) {
                    generateQrBtn.disabled = false;
                    generateQrBtn.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                }
            }
        });
    }
    
    /**
     * Show error message
     * @param {string} message Error message to display
     */
    function showError(message) {
        if (qrErrorContainer && qrErrorMessage) {
            qrErrorMessage.textContent = message;
            showElement(qrErrorContainer);
        }
    }
    
    /**
     * Show an element
     * @param {HTMLElement} element Element to show
     */
    function showElement(element) {
        if (element) element.style.display = 'block';
    }
    
    /**
     * Hide an element
     * @param {HTMLElement} element Element to hide
     */
    function hideElement(element) {
        if (element) element.style.display = 'none';
    }
    
    // Clean up intervals when leaving the page
    window.addEventListener('beforeunload', function() {
        stopAllIntervals();
    });
});