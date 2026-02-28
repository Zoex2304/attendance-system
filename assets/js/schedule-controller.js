/**
 * Schedule Controller
 * Handles schedule management functions for the teacher attendance system
 * Updated from session-controller.js to work with course_schedules instead of attendance_sessions
 */
document.addEventListener('DOMContentLoaded', function() {
    // Make function available globally
    window.confirmTerminateSchedule = confirmTerminateSchedule;
    
    // Initialize schedule controller
    initializeScheduleController();
});

/**
 * Initialize schedule controller
 */
function initializeScheduleController() {
    // Get schedule ID
    const scheduleId = getScheduleId();
    
    // Add event listeners for schedule actions if relevant elements exist
    const terminateButtons = document.querySelectorAll('[data-action="terminate-schedule"]');
    terminateButtons.forEach(button => {
        button.addEventListener('click', function() {
            const action = this.dataset.terminateAction || 'deactivate';
            confirmTerminateSchedule(action);
        });
    });
}

/**
 * Get schedule ID from various sources
 * @returns {string|null} Schedule ID or null if not found
 */
function getScheduleId() {
    // Try to get from global variable
    if (typeof SCHEDULE_ID !== 'undefined' && SCHEDULE_ID) {
        return SCHEDULE_ID;
    }
    
    // Try to get from qrSettings element
    const qrSettings = document.getElementById('qrSettings');
    if (qrSettings && qrSettings.dataset.scheduleId) {
        return qrSettings.dataset.scheduleId;
    }
    
    // Try to get from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('schedule_id')) {
        return urlParams.get('schedule_id');
    }
    
    // Return null if not found
    return null;
}

/**
 * Function to confirm schedule termination
 * @param {string} action - Action to perform (deactivate or delete)
 */
function confirmTerminateSchedule(action) {
    const modal = document.getElementById('terminateScheduleModal');
    const modalTitle = document.getElementById('terminateScheduleModalLabel');
    const modalMessage = document.getElementById('terminateScheduleMessage');
    const modalWarning = document.getElementById('terminateScheduleWarning');
    const confirmBtn = document.getElementById('confirmTerminateBtn');
    
    if (!modal || !modalTitle || !modalMessage || !modalWarning || !confirmBtn) {
        console.error('Schedule termination modal elements not found');
        return;
    }

    if (action === 'deactivate') {
        modalTitle.textContent = 'Deactivate Schedule';
        modalMessage.textContent = 'Are you sure you want to deactivate this schedule?';
        modalWarning.textContent = 'Students will no longer be able to record attendance for this schedule.';
        confirmBtn.textContent = 'Deactivate';
        confirmBtn.classList.remove('btn-danger');
        confirmBtn.classList.add('btn-warning');
    } else {
        modalTitle.textContent = 'Delete Schedule';
        modalMessage.textContent = 'Are you sure you want to delete this schedule?';
        modalWarning.textContent = 'This will permanently delete this schedule and all attendance records. This action cannot be undone.';
        confirmBtn.textContent = 'Delete';
        confirmBtn.classList.remove('btn-warning');
        confirmBtn.classList.add('btn-danger');
    }

    // Set the correct URL for schedule termination
    const scheduleId = getScheduleId();
    confirmBtn.href = BASE_URL + 'teacher/schedules/terminate/' + 
        scheduleId + '/' + 
        action +
        '?redirect=generate_qr_code';

    // Show the modal
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}