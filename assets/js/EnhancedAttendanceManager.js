/**
 * Enhanced Attendance Manager for Teacher Interface
 * Manages attendance data, display, and real-time updates with improved Socket.IO integration
 */
class EnhancedAttendanceManager {
    /**
     * Initialize the attendance manager
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Configuration
        this.config = {
            sessionId: null,
            autoRefresh: false, // Disable auto-refresh in favor of real-time updates
            refreshInterval: 60 * 1000, // Only used as fallback
            tableBodyId: 'attendanceTableBody',
            searchInputId: 'attendanceSearch',
            statusFilterId: 'attendanceStatus',
            refreshButtonId: 'refreshAttendanceBtn',
            attendanceCountId: 'attendance-count',
            currentTimeId: 'current-time',
            sessionCountdownId: 'session-countdown',
            nextRefreshTimeId: 'next-refresh-time',
            errorContainerId: 'qrErrorContainer',
            errorMessageId: 'qrErrorMessage',
            debug: true,
            socketManager: window.socketManager,
            eventManager: window.attendanceEventManager,
            ...options
        };
        
        // Find DOM elements
        this.elements = {
            tableBody: document.getElementById(this.config.tableBodyId),
            searchInput: document.getElementById(this.config.searchInputId),
            statusFilter: document.getElementById(this.config.statusFilterId),
            refreshButton: document.getElementById(this.config.refreshButtonId),
            attendanceCount: document.getElementById(this.config.attendanceCountId),
            currentTime: document.getElementById(this.config.currentTimeId),
            sessionCountdown: document.getElementById(this.config.sessionCountdownId),
            nextRefreshTime: document.getElementById(this.config.nextRefreshTimeId),
            errorContainer: document.getElementById(this.config.errorContainerId),
            errorMessage: document.getElementById(this.config.errorMessageId)
        };
        
        // State
        this.state = {
            attendanceData: [],
            filteredData: [],
            refreshTimer: null,
            refreshCountdown: Math.floor(this.config.refreshInterval / 1000),
            sessionEndTime: null,
            lastRefreshTime: null,
            socketConnected: false,
            sessionEnded: false,
            isLoading: false
        };
        
        // Initialize manager
        this.initialize();
    }
    
    /**
     * Initialize the attendance manager
     */
    initialize() {
        this.log('Initializing Enhanced Attendance Manager');
        
        // Check if we're on the attendance page
        if (!this.elements.tableBody) {
            this.log('No attendance table found, minimal initialization mode');
            return;
        }
        
        // Setup event manager
        this.setupEventManager();
        
        // Load initial attendance data
        this.loadAttendanceData();
        
        // Set up event handlers
        this.setupEventHandlers();
        
        // Start clock
        this.updateClock();
        setInterval(() => this.updateClock(), 1000);
    }
    
    /**
     * Setup event manager for real-time updates
     */
    setupEventManager() {
        // Initialize event manager if available
        if (this.config.eventManager) {
            this.config.eventManager.setRole('teacher');
            
            // Register session ID if available
            if (this.config.sessionId) {
                this.config.eventManager.joinSession(this.config.sessionId);
                this.log('Joined session room: ' + this.config.sessionId);
            }
            
            // Handle new attendance events
            this.config.eventManager.onNewAttendance(data => {
                this.log('New attendance event received', data);
                this.handleNewAttendance(data);
            });
            
            // Handle attendance recorded events
            this.config.eventManager.onAttendanceRecorded(data => {
                this.log('Attendance recorded event received', data);
                this.handleNewAttendance(data);
            });
            
            // Handle session ended events
            this.config.eventManager.onSessionEnded(data => {
                this.log('Session ended event received', data);
                this.handleSessionEnded(data.reason || 'Session has ended');
            });
            
            // Handle session status changed events
            this.config.eventManager.onSessionStatusChanged(data => {
                this.log('Session status changed event received', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleSessionEnded(data.message || `Session ${data.status}`);
                }
            });
        } else if (this.config.socketManager) {
            // Fallback to direct socket manager
            const socketManager = this.config.socketManager;
            
            // Handle connection
            if (!socketManager.isConnected()) {
                socketManager.initialize();
            }
            
            // Join session room
            if (this.config.sessionId) {
                socketManager.joinSession(this.config.sessionId);
                this.log('Joined session room: ' + this.config.sessionId);
            }
            
            // Handle attendance events
            socketManager.on('new-attendance', data => {
                this.log('New attendance event received', data);
                this.handleNewAttendance(data);
            });
            
            socketManager.on('attendance-recorded', data => {
                this.log('Attendance recorded event received', data);
                this.handleNewAttendance(data);
            });
            
            // Handle session events
            socketManager.on('session-ended', data => {
                this.log('Session ended event received', data);
                this.handleSessionEnded('Session has ended');
            });
            
            socketManager.on('session-status-changed', data => {
                this.log('Session status changed event received', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleSessionEnded(`Session ${data.status}`);
                }
            });
        } else {
            this.log('No event manager or socket manager available, real-time updates disabled', 'warn');
        }
    }
    
    /**
     * Load attendance data from server
     */
    loadAttendanceData() {
        if (!this.config.sessionId) {
            this.log('No session ID provided for attendance list', 'warn');
            this.updateLoadingStatus('No session data available', true);
            return;
        }
        
        // Don't refresh if session has ended
        if (this.state.sessionEnded) {
            this.log('Session has ended, skipping data refresh');
            return;
        }
        
        // Prevent multiple simultaneous loads
        if (this.state.isLoading) {
            this.log('Already loading data, ignoring request');
            return;
        }
        
        this.log('Loading attendance data for session: ' + this.config.sessionId);
        
        // Show loading indicator
        this.updateLoadingStatus('Loading attendance data...', false);
        this.state.isLoading = true;
        
        // Record refresh time
        this.state.lastRefreshTime = new Date();
        
        // Make API request
        fetch(BASE_URL + 'teacher/attendance/get_attendance_data', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'session_id=' + this.config.sessionId
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            this.log('API Response:', data);
            this.state.isLoading = false;
            
            if (data.status === 'success') {
                // Store data
                this.state.attendanceData = data.attendance || [];
                
                // Store session end time
                if (data.session && data.session.date && data.session.end_time) {
                    const endTimeStr = `${data.session.date} ${data.session.end_time}`;
                    this.state.sessionEndTime = new Date(endTimeStr.replace(/-/g, '/'));
                    this.log('Session end time:', this.state.sessionEndTime);
                    
                    // Check if session has already ended
                    const now = new Date();
                    if (now >= this.state.sessionEndTime) {
                        this.state.sessionEnded = true;
                        this.stopRefreshTimer();
                        this.log('Session has already ended');
                    }
                }
                
                // Apply filter
                this.filterData();
                
                // Update UI
                this.renderTable();
                this.updateAttendanceCount();
                
                // Reset refresh countdown if auto-refresh is enabled
                if (this.config.autoRefresh) {
                    this.state.refreshCountdown = Math.floor(this.config.refreshInterval / 1000);
                }
            } else {
                console.error('Error loading attendance data:', data.message);
                this.updateLoadingStatus('Error: ' + data.message, true);
            }
        })
        .catch(error => {
            this.state.isLoading = false;
            console.error('Error fetching attendance data:', error);
            this.updateLoadingStatus('Connection error. Please refresh the page.', true);
        });
    }
    
    /**
     * Update loading status in the table
     * @param {string} message - Status message
     * @param {boolean} isError - Whether this is an error message
     */
    updateLoadingStatus(message, isError) {
        if (!this.elements.tableBody) return;
        
        this.elements.tableBody.innerHTML = `
            <tr id="loading-row">
                <td colspan="5" class="text-center py-4">
                    ${isError ?
                `<i class="fas fa-exclamation-circle text-danger fa-2x mb-3"></i>` :
                `<div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>`
            }
                    <p class="mt-2 mb-0">${message}</p>
                </td>
            </tr>
        `;
    }
    
    /**
     * Filter attendance data based on search and status filter
     */
    filterData() {
        if (!this.state.attendanceData || !Array.isArray(this.state.attendanceData)) {
            this.state.filteredData = [];
            return;
        }
        
        const searchTerm = this.elements.searchInput ? this.elements.searchInput.value.toLowerCase() : '';
        const statusFilter = this.elements.statusFilter ? this.elements.statusFilter.value : 'all';
        
        this.state.filteredData = this.state.attendanceData.filter(student => {
            // Apply search filter
            const matchesSearch = !searchTerm ||
                (student.nim && student.nim.toLowerCase().includes(searchTerm)) ||
                (student.full_name && student.full_name.toLowerCase().includes(searchTerm));
            
            // Apply status filter
            let matchesStatus = true;
            if (statusFilter === 'hadir') {
                matchesStatus = !!student.attendance_time;
            } else if (statusFilter === 'belum') {
                matchesStatus = !student.attendance_time;
            }
            
            return matchesSearch && matchesStatus;
        });
    }
    
    /**
     * Render attendance table with filtered data
     */
    renderTable() {
        if (!this.elements.tableBody || !this.state.filteredData) return;
        
        if (this.state.filteredData.length === 0) {
            this.elements.tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4">
                        <i class="fas fa-info-circle text-muted fa-2x mb-3"></i>
                        <p class="mb-0">No attendance records found</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        // Create table rows
        let html = '';
        this.state.filteredData.forEach((student, index) => {
            const hasAttended = !!student.attendance_time;
            const rowClass = hasAttended ? '' : 'table-danger';
            
            let methodBadge = '';
            if (student.attendance_method) {
                let badgeClass = 'bg-secondary';
                let methodText = 'Unknown';
                
                switch (student.attendance_method) {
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
            
            html += `
                <tr class="${rowClass}" data-student-id="${student.student_id}" id="student-row-${student.student_id}">
                    <td class="text-center">${index + 1}</td>
                    <td>${student.nim || '-'}</td>
                    <td>${student.full_name || 'Unknown Student'}</td>
                    <td>${student.attendance_time ? this.formatTime(student.attendance_time) : '-'}</td>
                    <td>${hasAttended ? methodBadge : '<span class="badge bg-danger">Absent</span>'}</td>
                </tr>
            `;
        });
        
        this.elements.tableBody.innerHTML = html;
    }
    
    /**
     * Update attendance count display
     */
    updateAttendanceCount() {
        if (!this.elements.attendanceCount) return;
        
        const attendedCount = this.state.attendanceData.filter(student => !!student.attendance_time).length;
        const totalCount = this.state.attendanceData.length;
        
        this.elements.attendanceCount.textContent = `${attendedCount} / ${totalCount}`;
        this.elements.attendanceCount.title = `Attendance Rate: ${totalCount > 0 ? Math.round((attendedCount / totalCount) * 100) : 0}%`;
    }
    
    /**
     * Format time from ISO string to readable format
     * @param {string} timeString - ISO time string
     * @returns {string} Formatted time string
     */
    formatTime(timeString) {
        if (!timeString) return '-';
        
        try {
            const date = new Date(timeString);
            if (isNaN(date.getTime())) return timeString;
            
            return date.toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        } catch (e) {
            return timeString;
        }
    }
    
    /**
     * Update clock and countdown displays
     */
    updateClock() {
        // Update current time
        if (this.elements.currentTime) {
            const now = new Date();
            this.elements.currentTime.textContent = now.toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        }
        
        // Update session countdown
        if (this.elements.sessionCountdown && this.state.sessionEndTime) {
            const now = new Date();
            const difference = this.state.sessionEndTime - now;
            
            if (difference <= 0) {
                this.elements.sessionCountdown.textContent = '00:00:00';
                this.elements.sessionCountdown.classList.add('text-danger');
                
                // Mark session as ended if not already marked
                if (!this.state.sessionEnded) {
                    this.state.sessionEnded = true;
                    this.stopRefreshTimer();
                    this.log('Session has ended based on countdown');
                    
                    // Update UI to show session has ended
                    this.showError('Session has ended. Attendance list is no longer being updated.');
                }
            } else {
                const hours = Math.floor(difference / 3600000);
                const minutes = Math.floor((difference % 3600000) / 60000);
                const seconds = Math.floor((difference % 60000) / 1000);
                
                const formattedTime =
                    String(hours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0');
                
                this.elements.sessionCountdown.textContent = formattedTime;
                
                // Highlight when less than 5 minutes remain
                if (difference < 300000) {
                    this.elements.sessionCountdown.classList.add('text-danger');
                } else {
                    this.elements.sessionCountdown.classList.remove('text-danger');
                }
            }
        }
        
        // Update next refresh countdown only if session is active and auto-refresh is enabled
        if (!this.state.sessionEnded && this.config.autoRefresh && this.elements.nextRefreshTime && this.state.refreshCountdown >= 0) {
            this.elements.nextRefreshTime.textContent = this.state.refreshCountdown;
            this.state.refreshCountdown -= 1;
            
            if (this.state.refreshCountdown < 0) {
                this.state.refreshCountdown = Math.floor(this.config.refreshInterval / 1000);
            }
        } else if (this.state.sessionEnded && this.elements.nextRefreshTime) {
            // If session ended, stop showing countdown
            this.elements.nextRefreshTime.textContent = '--';
        }
    }
    
    /**
     * Set up event handlers for UI elements
     */
    setupEventHandlers() {
        // Search input
        if (this.elements.searchInput) {
            this.elements.searchInput.addEventListener('input', () => {
                this.filterData();
                this.renderTable();
            });
        }
        
        // Status filter
        if (this.elements.statusFilter) {
            this.elements.statusFilter.addEventListener('change', () => {
                this.filterData();
                this.renderTable();
            });
        }
        
        // Refresh button
        if (this.elements.refreshButton) {
            this.elements.refreshButton.addEventListener('click', () => {
                // Only refresh if session is still active
                if (!this.state.sessionEnded) {
                    this.loadAttendanceData();
                    this.state.refreshCountdown = Math.floor(this.config.refreshInterval / 1000);
                } else {
                    // Notify that session has ended
                    this.showError('Session has ended. Attendance list is no longer being updated.');
                }
            });
        }
    }
    
    /**
     * Start auto-refresh timer
     */
    startRefreshTimer() {
        if (this.state.refreshTimer) {
            clearInterval(this.state.refreshTimer);
        }
        
        if (!this.config.autoRefresh || this.state.sessionEnded) return;
        
        this.state.refreshTimer = setInterval(() => {
            // Only refresh if session is still active
            if (!this.state.sessionEnded) {
                this.loadAttendanceData();
                this.state.refreshCountdown = Math.floor(this.config.refreshInterval / 1000);
            } else {
                // Stop timer if session has ended
                this.stopRefreshTimer();
            }
        }, this.config.refreshInterval);
    }
    
    /**
     * Stop refresh timer
     */
    stopRefreshTimer() {
        if (this.state.refreshTimer) {
            clearInterval(this.state.refreshTimer);
            this.state.refreshTimer = null;
            this.log('Refresh timer stopped');
        }
    }
    
    /**
     * Handle new attendance event from Socket.IO
     * @param {Object} data - Attendance data
     */
    handleNewAttendance(data) {
        this.log('Processing new attendance:', data);
        
        if (!data || !data.student_id) {
            this.log('Invalid attendance data received');
            return;
        }
        
        // Check if this is for our session
        if (this.config.sessionId && data.session_id != this.config.sessionId) {
            this.log('Attendance is for a different session, ignoring');
            return;
        }
        
        // Check if we have attendance data to update
        if (!this.state.attendanceData || !Array.isArray(this.state.attendanceData)) {
            this.log('No attendance data available to update');
            return;
        }
        
        // Find the student in our data
        const existingIndex = this.state.attendanceData.findIndex(s => String(s.student_id) === String(data.student_id));
        
        if (existingIndex !== -1) {
            // Update existing student
            this.state.attendanceData[existingIndex].attendance_time = data.attendance_time || new Date().toISOString();
            this.state.attendanceData[existingIndex].attendance_method = data.attendance_method;
            
            this.log('Updated existing student record:', this.state.attendanceData[existingIndex]);
        } else {
            // Add new student
            const newStudent = {
                student_id: data.student_id,
                nim: data.nim || 'Unknown',
                full_name: data.full_name || 'Unknown Student',
                attendance_time: data.attendance_time || new Date().toISOString(),
                attendance_method: data.attendance_method || 'unknown'
            };
            
            this.state.attendanceData.push(newStudent);
            this.log('Added new student record:', newStudent);
        }
        
        // Re-filter and update UI
        this.filterData();
        this.renderTable();
        this.updateAttendanceCount();
        
        // Highlight the updated row
        this.highlightStudentRow(data.student_id);
        
        // Show notification
        this.showAttendanceNotification(data);
    }
    
    /**
     * Handle session ended event
     * @param {string} reason - Reason for session ending
     */
    handleSessionEnded(reason) {
        this.state.sessionEnded = true;
        this.stopRefreshTimer();
        
        // Show notification
        this.showError(reason || 'Session has ended. Attendance list is no longer being updated.');
        
        this.log('Session ended: ' + reason);
        
        // Show SweetAlert if available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Session Ended',
                html: reason || 'This attendance session has ended.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }
    }
    
    /**
     * Highlight a student row in the table
     * @param {string|number} studentId - Student ID to highlight
     */
    highlightStudentRow(studentId) {
        if (!this.elements.tableBody) return;
        
        const row = document.getElementById(`student-row-${studentId}`);
        if (!row) {
            this.log('Row not found for student: ' + studentId);
            return;
        }
        
        // Add highlight class
        row.classList.add('highlight-row');
        
        // Scroll to the row if it's not visible
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Remove highlight after animation completes
        setTimeout(() => {
            row.classList.remove('highlight-row');
        }, 3000);
    }
    
    /**
     * Show notification for new attendance
     * @param {Object} data - Student attendance data
     */
    showAttendanceNotification(data) {
        // Play notification sound
        this.playNotificationSound();
        
        // Use SweetAlert if available
        if (typeof Swal !== 'undefined') {
            let methodText = 'recorded attendance';
            
            switch (data.attendance_method) {
                case 'qr_code':
                    methodText = 'scanned QR code';
                    break;
                case 'random_code':
                    methodText = 'entered attendance code';
                    break;
                case 'nim_input':
                    methodText = 'was manually recorded';
                    break;
            }
            
            Swal.fire({
                title: 'New Attendance!',
                html: `<strong>${data.full_name}</strong> (${data.nim || 'No NIM'}) has ${methodText}.`,
                icon: 'success',
                timer: 5000,
                timerProgressBar: true,
                toast: true,
                position: 'top-end',
                showConfirmButton: false
            });
        }
    }
    
    /**
     * Play notification sound
     */
    playNotificationSound() {
        try {
            const audioElement = document.getElementById('notification-sound');
            if (audioElement) {
                audioElement.currentTime = 0;
                audioElement.play().catch(e => {
                    // Browser might block autoplay without user interaction
                    this.log('Could not play notification sound: ' + e.message, 'warn');
                });
            } else {
                // Create audio element if it doesn't exist
                const newAudio = document.createElement('audio');
                newAudio.id = 'notification-sound';
                newAudio.src = BASE_URL + 'assets/sounds/notification.mp3';
                newAudio.preload = 'auto';
                document.body.appendChild(newAudio);
                
                // Try to play
                newAudio.play().catch(e => {
                    this.log('Could not play notification sound: ' + e.message, 'warn');
                });
            }
        } catch (e) {
            this.log('Error playing sound: ' + e.message, 'error');
        }
    }
    
    /**
     * Show error in error container
     * @param {string} message - Error message
     */
    showError(message) {
        if (this.elements.errorContainer && this.elements.errorMessage) {
            this.elements.errorMessage.textContent = message;
            this.elements.errorContainer.style.display = 'block';
        }
    }
    
    /**
     * Log helper (only if debug is enabled)
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     */
    log(message, level = 'log') {
        if (!this.config.debug) return;
        
        const prefix = '[Attendance Manager]';
        
        switch (level) {
            case 'warn':
                console.warn(prefix, message);
                break;
            case 'error':
                console.error(prefix, message);
                break;
            default:
                console.log(prefix, message);
        }
    }
}

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', function() {
    // Create or update global instance
    if (document.getElementById('attendanceTableBody')) {
        // Get session ID
        const getSessionId = function() {
            // Check if it's defined globally
            if (typeof window.SESSION_ID !== 'undefined') {
                return window.SESSION_ID;
            }
            
            // Try to get it from a data attribute on the page
            const sessionElement = document.getElementById('qrSettings');
            if (sessionElement && sessionElement.dataset.sessionId) {
                return sessionElement.dataset.sessionId;
            }
            
            // Try to get it from the URL
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('session_id')) {
                return urlParams.get('session_id');
            }
            
            // Default to null if not found
            console.warn('No session ID found for attendance manager');
            return null;
        };
        
        // Initialize with session ID
        window.attendanceManager = new EnhancedAttendanceManager({
            sessionId: getSessionId(),
            debug: true
        });
    }
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = EnhancedAttendanceManager;
}