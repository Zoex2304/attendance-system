/**
 * Session Controller
 * Handles session management functions for the teacher attendance system
 */
document.addEventListener('DOMContentLoaded', function() {
    // Make function available globally
    window.confirmTerminateSession = confirmTerminateSession;
    
    // Initialize session controller
    initializeSessionController();
});

/**
 * Initialize session controller
 */
function initializeSessionController() {
    // Get session ID
    const sessionId = getSessionId();
    
    // Add event listeners for session actions if relevant elements exist
    const terminateButtons = document.querySelectorAll('[data-action="terminate-session"]');
    terminateButtons.forEach(button => {
        button.addEventListener('click', function() {
            const action = this.dataset.terminateAction || 'deactivate';
            confirmTerminateSession(action);
        });
    });
}

/**
 * Get session ID from various sources
 * @returns {string|null} Session ID or null if not found
 */
function getSessionId() {
    // Try to get from global variable
    if (typeof SESSION_ID !== 'undefined' && SESSION_ID) {
        return SESSION_ID;
    }
    
    // Try to get from qrSettings element
    const qrSettings = document.getElementById('qrSettings');
    if (qrSettings && qrSettings.dataset.sessionId) {
        return qrSettings.dataset.sessionId;
    }
    
    // Try to get from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('session_id')) {
        return urlParams.get('session_id');
    }
    
    // Return null if not found
    return null;
}

/**
 * Function to confirm session termination
 * @param {string} action - Action to perform (deactivate or delete)
 */
function confirmTerminateSession(action) {
    const modal = document.getElementById('terminateSessionModal');
    const modalTitle = document.getElementById('terminateSessionModalLabel');
    const modalMessage = document.getElementById('terminateSessionMessage');
    const modalWarning = document.getElementById('terminateSessionWarning');
    const confirmBtn = document.getElementById('confirmTerminateBtn');
    
    if (!modal || !modalTitle || !modalMessage || !modalWarning || !confirmBtn) {
        console.error('Session termination modal elements not found');
        return;
    }

    if (action === 'deactivate') {
        modalTitle.textContent = 'Deactivate Session';
        modalMessage.textContent = 'Are you sure you want to deactivate this session?';
        modalWarning.textContent = 'Students will no longer be able to record attendance for this session.';
        confirmBtn.textContent = 'Deactivate';
        confirmBtn.classList.remove('btn-danger');
        confirmBtn.classList.add('btn-warning');
    } else {
        modalTitle.textContent = 'Delete Session';
        modalMessage.textContent = 'Are you sure you want to delete this session?';
        modalWarning.textContent = 'This will permanently delete this session and all attendance records. This action cannot be undone.';
        confirmBtn.textContent = 'Delete';
        confirmBtn.classList.remove('btn-warning');
        confirmBtn.classList.add('btn-danger');
    }

    // Set the correct URL for session termination
    const sessionId = getSessionId();
    confirmBtn.href = BASE_URL + 'teacher/attendance/terminate_session/' + 
        sessionId + '/' + 
        action +
        '?redirect=generate_qr_code';

    // Show the modal
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}