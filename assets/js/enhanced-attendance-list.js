/**
 * Enhanced Attendance List
 * Real-time attendance list display for teacher interface
 * Updated to work with course_schedules instead of attendance_sessions
 */
document.addEventListener('DOMContentLoaded', function () {
    // DOM elements
    const attendanceTableBody = document.getElementById('attendanceTableBody');
    const searchInput = document.getElementById('attendanceSearch');
    const statusFilter = document.getElementById('attendanceStatus');
    const refreshButton = document.getElementById('refreshAttendanceBtn');
    const attendanceCount = document.getElementById('attendance-count');
    const currentTimeElement = document.getElementById('current-time');
    const scheduleCountdown = document.getElementById('schedule-countdown');

    // Configuration
    const config = {
        scheduleId: getScheduleId(),
        useRealtime: true,
        debug: true
    };

    // State
    let attendanceData = [];
    let filteredData = [];
    let scheduleEndTime = null;
    let scheduleEnded = false;
    let isLoading = false;

    // Initialize
    initializeAttendanceList();

    // Create a namespace for attendance system
    window.AttendanceSystem = window.AttendanceSystem || {};
    window.AttendanceSystem.UI = {
        // Public method to handle new attendance updates from any source
        updateAttendance: function(data) {
            console.log('[AttendanceSystem.UI] External update attendance request:', data);
            handleNewAttendance(data);
        }
    };

    /**
     * Initialize the attendance list
     */
    function initializeAttendanceList() {
        console.log('[Attendance List] Initializing with schedule ID:', config.scheduleId);

        // Load initial data
        loadAttendanceData();

        // Set up event listeners
        setupEventHandlers();

        // Start clock
        updateClock();
        setInterval(updateClock, 1000);

        // Initialize real-time updates if available
        if (config.useRealtime) {
            initializeRealTimeUpdates();
        }
    }

    /**
     * Get schedule ID from various sources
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
        console.warn('No schedule ID found for attendance list');
        return null;
    }

    /**
     * Set up event handlers
     */
    function setupEventHandlers() {
        // Search input
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                filterData();
                renderTable();
            });
        }

        // Status filter
        if (statusFilter) {
            statusFilter.addEventListener('change', function () {
                filterData();
                renderTable();
            });
        }

        // Refresh button
        if (refreshButton) {
            refreshButton.addEventListener('click', function () {
                if (!scheduleEnded) {
                    loadAttendanceData();
                } else {
                    showMessage('Schedule has ended. Attendance list is no longer being updated.', 'error');
                }
            });
        }
    }

    /**
     * Listen for new attendance events - both 'new-attendance' and 'attendance-recorded'
     */
    function initializeRealTimeUpdates() {
        // Try to use AttendanceEventManager if available
        if (window.attendanceEventManager) {
            console.log('[Attendance List] Using AttendanceEventManager for real-time updates');

            // Set role to teacher
            window.attendanceEventManager.setRole('teacher');

            // Join schedule room
            if (config.scheduleId) {
                window.attendanceEventManager.joinSchedule(config.scheduleId);
            }

            // Listen for new attendance events
            window.attendanceEventManager.onNewAttendance(function (data) {
                console.log('[Attendance List] New attendance event received:', data);
                handleNewAttendance(data);
            });

            // Listen for attendance recorded events - important for manual entry!
            window.attendanceEventManager.onAttendanceRecorded(function (data) {
                console.log('[Attendance List] Attendance recorded event received:', data);
                handleNewAttendance(data);
            });

            // Listen for schedule ended events
            window.attendanceEventManager.onScheduleEnded(function (data) {
                console.log('[Attendance List] Schedule ended event received:', data);
                handleScheduleEnded(data.reason || 'Schedule has ended');
            });
        }
        // Try to use SocketManager directly as fallback
        else if (window.socketManager) {
            console.log('[Attendance List] Using SocketManager for real-time updates');

            // Join schedule room
            if (config.scheduleId) {
                window.socketManager.joinSchedule(config.scheduleId);
            }

            // Listen for attendance events
            window.socketManager.on('new-attendance', function (data) {
                console.log('[Attendance List] New attendance event received:', data);
                handleNewAttendance(data);
            });

            window.socketManager.on('attendance-recorded', function (data) {
                console.log('[Attendance List] Attendance recorded event received:', data);
                handleNewAttendance(data);
            });

            // Listen for schedule events
            window.socketManager.on('schedule-ended', function (data) {
                console.log('[Attendance List] Schedule ended event received:', data);
                handleScheduleEnded(data.reason || 'Schedule has ended');
            });
        } else {
            console.warn('[Attendance List] No real-time manager available');
        }
    }

    /**
     * Load attendance data from API
     */
    function loadAttendanceData() {
        if (!config.scheduleId) {
            console.warn('No schedule ID provided for attendance list');
            updateLoadingStatus('No schedule data available', true);
            return;
        }

        // Don't refresh if schedule has ended
        if (scheduleEnded) {
            console.log('Schedule has ended, skipping data refresh');
            return;
        }

        // Prevent multiple simultaneous loads
        if (isLoading) {
            console.log('Already loading data, ignoring request');
            return;
        }

        console.log('Loading attendance data for schedule:', config.scheduleId);

        // Show loading indicator
        updateLoadingStatus('Loading attendance data...', false);
        isLoading = true;

        // Make API request to the new API endpoint
        fetch(BASE_URL + 'api/api_attendance/get_attendance_data', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'schedule_id=' + config.scheduleId
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('API Response:', data);
                isLoading = false;

                if (data.status === 'success') {
                    // Store data
                    attendanceData = data.attendance || [];

                    // Store schedule end time
                    if (data.schedule && data.schedule.date && data.schedule.end_time) {
                        const endTimeStr = `${data.schedule.date} ${data.schedule.end_time}`;
                        scheduleEndTime = new Date(endTimeStr.replace(/-/g, '/'));
                        console.log('Schedule end time:', scheduleEndTime);

                        // Check if schedule has already ended
                        const now = new Date();
                        if (now >= scheduleEndTime) {
                            scheduleEnded = true;
                            console.log('Schedule has already ended');
                        }
                    }

                    // Apply filter
                    filterData();

                    // Update UI
                    renderTable();
                    updateAttendanceCount();
                } else {
                    console.error('Error loading attendance data:', data.message);
                    updateLoadingStatus('Error: ' + data.message, true);
                }
            })
            .catch(error => {
                isLoading = false;
                console.error('Error fetching attendance data:', error);
                updateLoadingStatus('Connection error. Please refresh the page.', true);
            });
    }

    /**
     * Update loading status in the table
     */
    function updateLoadingStatus(message, isError) {
        if (!attendanceTableBody) return;

        attendanceTableBody.innerHTML = `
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
    function filterData() {
        if (!attendanceData || !Array.isArray(attendanceData)) {
            filteredData = [];
            return;
        }

        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        const statusValue = statusFilter ? statusFilter.value : 'all';

        filteredData = attendanceData.filter(student => {
            // Apply search filter
            const matchesSearch = !searchTerm ||
                (student.nim && student.nim.toLowerCase().includes(searchTerm)) ||
                (student.full_name && student.full_name.toLowerCase().includes(searchTerm));

            // Apply status filter
            let matchesStatus = true;
            if (statusValue === 'hadir') {
                matchesStatus = !!student.attendance_time;
            } else if (statusValue === 'belum') {
                matchesStatus = !student.attendance_time;
            }

            return matchesSearch && matchesStatus;
        });
    }

    /**
     * Render attendance table
     */
    function renderTable() {
        if (!attendanceTableBody) return;

        if (!filteredData || filteredData.length === 0) {
            attendanceTableBody.innerHTML = `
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
        filteredData.forEach((student, index) => {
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
                    <td>${student.attendance_time ? formatTime(student.attendance_time) : '-'}</td>
                    <td>${hasAttended ? methodBadge : '<span class="badge bg-danger">Absent</span>'}</td>
                </tr>
            `;
        });

        attendanceTableBody.innerHTML = html;
    }

    /**
     * Update attendance count display
     */
    function updateAttendanceCount() {
        if (!attendanceCount) return;

        const attendedCount = attendanceData.filter(student => !!student.attendance_time).length;
        const totalCount = attendanceData.length;

        attendanceCount.textContent = `${attendedCount} / ${totalCount}`;
        attendanceCount.title = `Attendance Rate: ${totalCount > 0 ? Math.round((attendedCount / totalCount) * 100) : 0}%`;
    }

    /**
     * Format time from ISO string to readable format
     */
    function formatTime(timeString) {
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
    function updateClock() {
        // Update current time
        if (currentTimeElement) {
            const now = new Date();
            currentTimeElement.textContent = now.toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        }

        // Update schedule countdown
        if (scheduleCountdown && scheduleEndTime) {
            const now = new Date();
            const difference = scheduleEndTime - now;

            if (difference <= 0) {
                scheduleCountdown.textContent = '00:00:00';
                scheduleCountdown.classList.add('text-danger');

                // Mark schedule as ended if not already marked
                if (!scheduleEnded) {
                    scheduleEnded = true;
                    console.log('Schedule has ended based on countdown');

                    // Show message
                    showMessage('Schedule has ended. Attendance list is no longer being updated.', 'warning');
                }
            } else {
                const hours = Math.floor(difference / 3600000);
                const minutes = Math.floor((difference % 3600000) / 60000);
                const seconds = Math.floor((difference % 60000) / 1000);

                const formattedTime =
                    String(hours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0');

                scheduleCountdown.textContent = formattedTime;

                // Highlight when less than 5 minutes remain
                if (difference < 300000) {
                    scheduleCountdown.classList.add('text-danger');
                } else {
                    scheduleCountdown.classList.remove('text-danger');
                }
            }
        }
    }

    /**
     * Handle new attendance event
     * @param {Object} data - Event data
     */
    function handleNewAttendance(data) {
        console.log('[Attendance List] Processing new attendance:', data);

        if (!data || !data.student_id) {
            console.warn('[Attendance List] Invalid attendance data received');
            return;
        }

        // Check if this is for our schedule
        if (config.scheduleId && data.schedule_id != config.scheduleId) {
            console.log('[Attendance List] Attendance is for a different schedule, ignoring');
            return;
        }

        // Check if we have attendance data to update
        if (!attendanceData || !Array.isArray(attendanceData)) {
            console.log('[Attendance List] No attendance data available to update, loading data...');
            loadAttendanceData();
            return;
        }

        // Find the student in our data
        const existingIndex = attendanceData.findIndex(s => String(s.student_id) === String(data.student_id));

        if (existingIndex !== -1) {
            // Update existing student
            attendanceData[existingIndex].attendance_time = data.attendance_time || new Date().toISOString();
            attendanceData[existingIndex].attendance_method = data.attendance_method;

            console.log('[Attendance List] Updated existing student record:', attendanceData[existingIndex]);
        } else {
            // Add new student
            const newStudent = {
                student_id: data.student_id,
                nim: data.nim || 'Unknown',
                full_name: data.full_name || 'Unknown Student',
                attendance_time: data.attendance_time || new Date().toISOString(),
                attendance_method: data.attendance_method || 'unknown'
            };

            attendanceData.push(newStudent);
            console.log('[Attendance List] Added new student record:', newStudent);
        }

        // Re-filter and update UI
        filterData();
        renderTable();
        updateAttendanceCount();

        // Highlight the updated row
        highlightStudentRow(data.student_id);

        // Show notification
        showAttendanceNotification(data);
    }

    /**
     * Handle schedule ended event
     */
    function handleScheduleEnded(reason) {
        scheduleEnded = true;

        console.log('Schedule ended:', reason);

        // Show notification
        showMessage(reason || 'Schedule has ended. Attendance list is no longer being updated.', 'warning');

        // Show SweetAlert if available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Schedule Ended',
                html: reason || 'This attendance schedule has ended.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }
    }

    /**
     * Highlight a student row in the table
     */
    function highlightStudentRow(studentId) {
        const row = document.getElementById(`student-row-${studentId}`);
        if (!row) {
            console.log('Row not found for student:', studentId);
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
     * Show attendance notification
     */
    function showAttendanceNotification(data) {
        // Play notification sound
        playNotificationSound();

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
    function playNotificationSound() {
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
                console.warn('Could not play notification sound:', e);
            });
        } catch (e) {
            console.error('Error playing sound:', e);
        }
    }

    /**
     * Show message in error container
     */
    function showMessage(message, type = 'error') {
        const errorContainer = document.getElementById('qrErrorContainer');
        const errorMessage = document.getElementById('qrErrorMessage');

        if (errorContainer && errorMessage) {
            errorMessage.textContent = message;
            errorContainer.style.display = 'block';

            // Update class based on type
            if (type === 'warning') {
                errorContainer.querySelector('.alert').classList.remove('alert-danger');
                errorContainer.querySelector('.alert').classList.add('alert-warning');
            } else {
                errorContainer.querySelector('.alert').classList.remove('alert-warning');
                errorContainer.querySelector('.alert').classList.add('alert-danger');
            }
        } else {
            // Fallback to alert if error container not found
            alert(message);
        }
    }
});

// Add animation CSS for highlighting new rows
(function () {
    // Create style element
    const style = document.createElement('style');
    style.textContent = `
        @keyframes highlight-animation {
            from { background-color: rgba(255, 255, 0, 0.5); }
            to { background-color: transparent; }
        }
        
        .highlight-row {
            animation: highlight-animation 2s ease-out;
        }
    `;
    document.head.appendChild(style);
})();