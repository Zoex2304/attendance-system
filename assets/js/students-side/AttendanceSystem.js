/**
 * AttendanceSystem.js
 * Main entry point for the Attendance System
 * Initializes all required components and bootstraps the system
 */

// Global namespace for Attendance System
window.AttendanceSystem = window.AttendanceSystem || {
    /**
     * System components and services references
     */
    Controller: null,
    Components: {},
    Services: {},
    
    /**
     * System state
     */
    State: {
        initialized: false,
        initializing: false
    },
    
    /**
     * UI update methods for attendance lists
     */
    UI: {
        /**
         * Update attendance list with new data
         * @param {Object} attendanceData - Attendance data
         * @returns {boolean} Success status
         */
        updateAttendance: function (attendanceData) {
            // Try to find the attendance list in the DOM
            const attendanceTable = document.getElementById('attendanceTableBody');
            if (!attendanceTable) return false;

            console.log('[AttendanceSystem.UI] Updating attendance:', attendanceData);

            // Find if student already exists in the table
            let existingRow = null;
            const studentId = attendanceData.student_id;
            const rows = attendanceTable.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                if (row.dataset.studentId === String(studentId)) {
                    existingRow = row;
                    break;
                }
            }

            // If student exists, update their attendance
            if (existingRow) {
                // Update time
                const timeCell = existingRow.querySelector('td[data-field="time"]');
                if (timeCell) {
                    const time = new Date(attendanceData.attendance_time);
                    timeCell.textContent = time.toLocaleTimeString();
                }

                // Update status
                const statusCell = existingRow.querySelector('td[data-field="status"]');
                if (statusCell) {
                    const statusBadge = statusCell.querySelector('.badge');
                    if (statusBadge) {
                        statusBadge.classList.remove('bg-danger');
                        statusBadge.classList.add('bg-success');
                        statusBadge.textContent = 'Present';
                    }
                }

                // Highlight the row
                existingRow.classList.add('highlight-row');
                setTimeout(() => {
                    existingRow.classList.remove('highlight-row');
                }, 2000);

                return true;
            }

            // If loading row exists, remove it
            const loadingRow = document.getElementById('loading-row');
            if (loadingRow) {
                loadingRow.remove();
            }

            // If student doesn't exist, add a new row
            const newRow = document.createElement('tr');
            newRow.dataset.studentId = studentId;
            newRow.classList.add('highlight-row');

            // Get row number
            const rowNumber = rows.length + 1;

            // Format time
            const time = new Date(attendanceData.attendance_time);
            const timeFormatted = time.toLocaleTimeString();
            
            // Get method badge
            let methodBadge = '';
            if (attendanceData.attendance_method) {
                let badgeClass = 'bg-secondary';
                let methodText = 'Unknown';

                switch (attendanceData.attendance_method) {
                    case 'qr_code':
                        badgeClass = 'bg-success';
                        methodText = 'QR Code';
                        break;
                    case 'random_code':
                        badgeClass = 'bg-primary';
                        methodText = 'Code Entry';
                        break;
                    case 'nim_input':
                        badgeClass = 'bg-info';
                        methodText = 'Manual';
                        break;
                }

                methodBadge = `<span class="badge ${badgeClass}">${methodText}</span>`;
            }

            // Set row HTML
            newRow.innerHTML = `
                <td>${rowNumber}</td>
                <td>${attendanceData.nim}</td>
                <td>${attendanceData.full_name}</td>
                <td data-field="time">${timeFormatted}</td>
                <td data-field="status">${methodBadge || '<span class="badge bg-success">Present</span>'}</td>
            `;

            // Add to table
            attendanceTable.appendChild(newRow);

            // Update attendance count if element exists
            const countElement = document.getElementById('attendance-count');
            if (countElement) {
                const currentCount = parseInt(countElement.textContent) || 0;
                countElement.textContent = currentCount + 1;
            }
            
            // Play notification sound if available
            this.playNotificationSound();

            // Remove highlight after 2 seconds
            setTimeout(() => {
                newRow.classList.remove('highlight-row');
            }, 2000);

            return true;
        },
        
        /**
         * Play notification sound for new attendance
         */
        playNotificationSound: function() {
            try {
                let audioElement = document.getElementById('notification-sound');

                // Create audio element if it doesn't exist
                if (!audioElement) {
                    audioElement = document.createElement('audio');
                    audioElement.id = 'notification-sound';
                    audioElement.src = BASE_URL + 'assets/sounds/notification.mp3';
                    audioElement.preload = 'auto';
                    document.body.appendChild(audioElement);
                }

                audioElement.currentTime = 0;
                audioElement.play().catch(e => {
                    // Browser might block autoplay without user interaction
                    console.warn('[AttendanceSystem.UI] Could not play notification sound:', e);
                });
            } catch (e) {
                console.error('[AttendanceSystem.UI] Error playing sound:', e);
            }
        },
        
        /**
         * Show a toast notification
         * @param {string} title - Notification title
         * @param {string} message - Notification message
         * @param {string} type - Notification type (success, warning, error, info)
         */
        showToast: function(title, message, type = 'success') {
            AttendanceUtils.showToast(title, message, type);
        }
    },
    
    /**
     * Initialize the Attendance System
     * @returns {Promise} Promise that resolves when initialization is complete
     */
    initialize: async function() {
        // Prevent multiple initializations
        if (this.State.initialized) {
            console.log('[AttendanceSystem] System already initialized');
            return Promise.resolve(this.State);
        }
        
        if (this.State.initializing) {
            console.log('[AttendanceSystem] Initialization already in progress');
            return new Promise((resolve, reject) => {
                const checkInterval = setInterval(() => {
                    if (this.State.initialized) {
                        clearInterval(checkInterval);
                        resolve(this.State);
                    } else if (!this.State.initializing) {
                        clearInterval(checkInterval);
                        reject(new Error('Initialization aborted'));
                    }
                }, 100);
            });
        }
        
        console.log('[AttendanceSystem] Initializing attendance system...');
        this.State.initializing = true;
        
        try {
            // Use AttendanceInitializer if available
            if (window.attendanceInitializer) {
                const initResult = await window.attendanceInitializer.initialize();
                
                // Store references
                this.Controller = window.attendanceController;
                this.Components = initResult.components;
                this.Services = initResult.services;
                
                this.State.initialized = true;
                this.State.initializing = false;
                
                console.log('[AttendanceSystem] Attendance system initialized successfully');
                return this.State;
            } else {
                // Fallback to manual initialization
                if (!window.attendanceController) {
                    window.attendanceController = new AttendanceController();
                }
                
                this.Controller = window.attendanceController;
                this.State.initialized = true;
                this.State.initializing = false;
                
                console.log('[AttendanceSystem] Attendance system initialized with fallback method');
                return this.State;
            }
        } catch (error) {
            this.State.initializing = false;
            console.error('[AttendanceSystem] Initialization failed:', error);
            throw error;
        }
    }
};

// Initialize on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize the system
    AttendanceSystem.initialize().catch(error => {
        console.error('[AttendanceSystem] Failed to initialize:', error);
    });
});