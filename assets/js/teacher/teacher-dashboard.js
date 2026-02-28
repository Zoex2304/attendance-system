/**
 * Teacher Dashboard - Main Initialization
 * This file loads all required components and initializes the dashboard
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard
    initTeacherDashboard();
});

/**
 * Initialize the Teacher Dashboard application
 */
function initTeacherDashboard() {
    try {
        console.log('[Dashboard] Initializing teacher dashboard...');
        
        const requiredComponents = [
            'TeacherDashboardConfig',
            'TeacherDashboardState',
            'TeacherDashboardUtils',
            'TeacherDashboardAPI',
            'TeacherDashboardNotification',
            'TeacherDashboardUI',
            'TeacherDashboardSocket',
            'TeacherDashboardController'
        ];
        
        const missingComponents = requiredComponents.filter(component => 
            typeof window[component] === 'undefined'
        );
        
        if (missingComponents.length > 0) {
            console.error('[Dashboard] Missing required components:', missingComponents);
            showErrorMessage(`Failed to initialize dashboard. Missing components: ${missingComponents.join(', ')}`);
            return;
        }
        
        // All components are available, initialize the dashboard
        window.TeacherDashboardController.initialize();
        
        console.log('[Dashboard] Teacher dashboard initialized successfully');
    } catch (error) {
        console.error('[Dashboard] Error initializing dashboard:', error);
        showErrorMessage('Failed to initialize dashboard. Please refresh the page.');
    }
}

/**
 * Show error message when initialization fails
 */
function showErrorMessage(message) {
    // Create alert element
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger alert-dismissible fade show m-3';
    alertDiv.innerHTML = `
        <i class="fas fa-exclamation-triangle me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Add to container
    const container = document.querySelector('.container') || document.body;
    if (container.firstChild) {
        container.insertBefore(alertDiv, container.firstChild);
    } else {
        container.appendChild(alertDiv);
    }
}