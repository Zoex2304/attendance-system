/**
 * File: assets/js/students-side/TeacherAttendanceList.js
 * ------------------------------------------------------
 * DIPERBARUI: Memperbaiki bug di mana tabel tidak ter-update untuk absensi kedua dan seterusnya.
 */
class TeacherAttendanceList {
    constructor(options = {}) {
        // DOM Elements
        this.elements = {
            tableBody: document.getElementById('attendanceTableBody'),
            searchInput: document.getElementById('attendanceSearch'),
            statusFilter: document.getElementById('attendanceStatus'),
            refreshButton: document.getElementById('refreshAttendanceBtn'),
            attendanceCount: document.getElementById('attendance-count'),
            currentTime: document.getElementById('current-time'),
            scheduleCountdown: document.getElementById('schedule-countdown'),
            errorContainer: document.getElementById('qrErrorContainer'),
            errorMessage: document.getElementById('qrErrorMessage')
        };

        // Dependencies from Initializer
        this.eventManager = options.eventManager || window.attendanceEventManager;
        this.apiService = options.apiService || window.attendanceApiService;

        // Configuration
        this.config = {
            scheduleId: options.scheduleId || this.getScheduleIdFromDom(),
            debug: options.debug || false
        };

        // State
        this.state = {
            attendanceData: [],
            filteredData: [],
            scheduleEndTime: null,
            scheduleEnded: false,
            isLoading: false,
            clockInterval: null,
            countdownInterval: null,
        };
        
        if (this.config.debug) console.log('[TeacherAttendanceList] Component constructed.');

        // Initialize the component
        this.initialize();
    }

    /**
     * Initializes the entire attendance list component.
     */
    initialize() {
        if (this.config.debug) console.log('[TeacherAttendanceList] Initializing with schedule ID:', this.config.scheduleId);

        if (!this.config.scheduleId) {
            this.updateLoadingStatus('Schedule ID not found. Cannot load attendance.', true);
            return;
        }
        
        this.setupEventHandlers();
        this.startClock();
        this.loadInitialData();
        this.initializeRealTimeUpdates();
    }

    /**
     * Retrieves the schedule ID from DOM as a fallback.
     * @returns {string|null} The schedule ID or null if not found.
     */
    getScheduleIdFromDom() {
        const qrSettings = document.getElementById('qrSettings');
        if (qrSettings && qrSettings.dataset.scheduleId) return qrSettings.dataset.scheduleId;
        return null;
    }

    /**
     * Sets up all necessary event listeners for the UI.
     */
    setupEventHandlers() {
        if (this.elements.searchInput) {
            this.elements.searchInput.addEventListener('input', () => {
                this.filterData();
                this.renderTable();
            });
        }

        if (this.elements.statusFilter) {
            this.elements.statusFilter.addEventListener('change', () => {
                this.filterData();
                this.renderTable();
            });
        }

        if (this.elements.refreshButton) {
            this.elements.refreshButton.addEventListener('click', () => {
                if (!this.state.scheduleEnded) {
                    this.loadInitialData();
                } else {
                    this.showMessage('Schedule has ended. List is final.', 'warning');
                }
            });
        }
    }

    /**
     * Initializes the real-time update mechanism using AttendanceEventManager.
     */
    initializeRealTimeUpdates() {
        if (!this.eventManager) {
            if (this.config.debug) console.warn('[TeacherAttendanceList] AttendanceEventManager not available. Real-time updates disabled.');
            return;
        }

        if (this.config.debug) console.log('[TeacherAttendanceList] Setting up real-time event listeners.');

        // Listen for new attendance records
        this.eventManager.onNewAttendance(data => {
            if (this.config.debug) console.log('[TeacherAttendanceList] Event "onNewAttendance" received:', data);
            this.handleNewAttendance(data);
        });

        // Listen for schedule termination events
        this.eventManager.onScheduleEnded(data => {
            if (this.config.debug) console.log('[TeacherAttendanceList] Event "onScheduleEnded" received:', data);
            this.handleScheduleEnded(data.reason || 'The schedule has been terminated.');
        });
    }

    /**
     * Fetches the initial list of students and their attendance status.
     */
    loadInitialData() {
        if (this.state.isLoading) return;
        if (this.state.scheduleEnded) return;

        this.state.isLoading = true;
        this.updateLoadingStatus('Loading attendance data...', false);

        this.apiService.getAttendanceData(this.config.scheduleId)
            .then(data => {
                if (this.config.debug) console.log('[TeacherAttendanceList] API Response:', data);

                if (data.status === 'success') {
                    this.state.attendanceData = data.attendance || [];
                    
                    if (data.schedule && data.schedule.date && data.schedule.end_time) {
                        const endTimeStr = `${data.schedule.date} ${data.schedule.end_time}`;
                        this.state.scheduleEndTime = new Date(endTimeStr.replace(/-/g, '/'));
                        this.startCountdown();
                    }
                    
                    this.filterData();
                    this.renderTable();
                    this.updateAttendanceCount();
                } else {
                    throw new Error(data.message || 'Failed to load data.');
                }
            })
            .catch(error => {
                console.error('[TeacherAttendanceList] Error loading initial data:', error);
                this.updateLoadingStatus(`Error: ${error.message}`, true);
            })
            .finally(() => {
                this.state.isLoading = false;
            });
    }

    /**
     * Handles a new attendance event received from the server.
     * @param {object} data The attendance data for the student.
     */
    handleNewAttendance(data) {
        if (!data || !data.student_id) return;

        if (String(data.schedule_id) !== String(this.config.scheduleId)) {
            return;
        }

        const studentIndex = this.state.attendanceData.findIndex(s => String(s.student_id) === String(data.student_id));

        // Jika mahasiswa ditemukan dalam daftar
        if (studentIndex !== -1) {
            const existingStudent = this.state.attendanceData[studentIndex];

            // **DIPERBARUI**: Hanya proses jika mahasiswa tersebut belum tercatat hadir.
            // Ini mencegah pembaruan ganda yang tidak perlu.
            if (existingStudent.attendance_time) {
                if (this.config.debug) console.log(`[TeacherAttendanceList] Student ${existingStudent.full_name} already marked as present. Ignoring.`);
                return;
            }

            // **DIPERBARUI**: Buat objek baru untuk mahasiswa dengan data yang diperbarui.
            // Ini adalah "immutable update" yang lebih aman.
            const updatedStudent = {
                ...existingStudent, // Salin semua properti lama (nim, full_name, dll.)
                attendance_time: data.attendance_time || new Date().toISOString(),
                attendance_method: data.attendance_method
            };

            // **DIPERBARUI**: Buat array baru dengan mahasiswa yang sudah diperbarui.
            // Ini adalah sinyal yang kuat untuk me-render ulang.
            const newAttendanceData = [...this.state.attendanceData];
            newAttendanceData[studentIndex] = updatedStudent;
            this.state.attendanceData = newAttendanceData;

        } else {
            // Fallback jika mahasiswa tidak ada di daftar awal (seharusnya jarang terjadi)
            if (this.config.debug) console.warn(`[TeacherAttendanceList] Student with ID ${data.student_id} not found in initial list. Adding now.`);
            this.state.attendanceData.push({
                student_id: data.student_id,
                nim: data.nim || 'N/A',
                full_name: data.full_name || 'Unknown Student',
                attendance_time: data.attendance_time || new Date().toISOString(),
                attendance_method: data.attendance_method
            });
        }

        // Jalankan sisa logika untuk memperbarui UI
        this.filterData();
        this.renderTable();
        this.updateAttendanceCount();
        this.highlightStudentRow(data.student_id);
        this.showNotification(data);
    }

    /**
     * Handles the schedule ended event.
     * @param {string} reason The reason why the schedule ended.
     */
    handleScheduleEnded(reason) {
        this.state.scheduleEnded = true;
        this.stopCountdown();
        if(this.elements.scheduleCountdown) this.elements.scheduleCountdown.textContent = 'ENDED';

        this.showMessage(reason, 'warning');
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: 'Schedule Ended', html: reason, icon: 'info', confirmButtonText: 'OK' });
        }
    }

    /**
     * Filters the master attendance data based on current search and status values.
     */
    filterData() {
        const searchTerm = this.elements.searchInput ? this.elements.searchInput.value.toLowerCase() : '';
        const statusValue = this.elements.statusFilter ? this.elements.statusFilter.value : 'all';

        this.state.filteredData = this.state.attendanceData.filter(student => {
            const searchMatch = !searchTerm ||
                (student.nim && student.nim.toLowerCase().includes(searchTerm)) ||
                (student.full_name && student.full_name.toLowerCase().includes(searchTerm));

            let statusMatch = true;
            if (statusValue === 'hadir') statusMatch = !!student.attendance_time;
            else if (statusValue === 'belum') statusMatch = !student.attendance_time;

            return searchMatch && statusMatch;
        });
    }

    /**
     * Renders the filtered data into the HTML table.
     */
    renderTable() {
        if (!this.elements.tableBody) return;

        if (this.state.filteredData.length === 0 && !this.state.isLoading) {
            this.elements.tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-4"><i class="fas fa-info-circle text-muted fa-2x mb-3"></i><p class="mb-0">No matching students found.</p></td></tr>`;
            return;
        }

        const rowsHtml = this.state.filteredData.map((student, index) => {
            const hasAttended = !!student.attendance_time;
            const rowClass = hasAttended ? 'table-success-light' : '';
            
            let methodBadge = '';
            if (hasAttended) {
                let badgeClass = 'bg-secondary', methodText = 'Unknown';
                switch (student.attendance_method) {
                    case 'qr_code': badgeClass = 'bg-success'; methodText = 'QR Code'; break;
                    case 'random_code': badgeClass = 'bg-primary'; methodText = 'Code'; break;
                    case 'nim_input': badgeClass = 'bg-info text-dark'; methodText = 'Manual'; break;
                }
                methodBadge = `<span class="badge ${badgeClass}">${methodText}</span>`;
            } else {
                 methodBadge = `<span class="badge bg-danger">Absent</span>`;
            }

            return `
                <tr class="${rowClass}" id="student-row-${student.student_id}">
                    <td class="text-center">${index + 1}</td>
                    <td>${student.nim || '-'}</td>
                    <td>${student.full_name || 'Unknown'}</td>
                    <td class="text-center">${student.attendance_time ? this.formatTime(student.attendance_time) : '-'}</td>
                    <td class="text-center">${methodBadge}</td>
                </tr>`;
        }).join('');

        this.elements.tableBody.innerHTML = rowsHtml;
    }

    /**
     * Updates the loading/status message row in the table.
     */
    updateLoadingStatus(message, isError = false) {
        if (!this.elements.tableBody) return;
        const icon = isError 
            ? `<i class="fas fa-exclamation-circle text-danger fa-2x mb-3"></i>`
            : `<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>`;
        
        this.elements.tableBody.innerHTML = `
            <tr id="loading-row"><td colspan="5" class="text-center py-4">${icon}<p class="mt-2 mb-0">${message}</p></td></tr>`;
    }

    /**
     * Updates the attendance counter badge.
     */
    updateAttendanceCount() {
        if (!this.elements.attendanceCount) return;
        const attendedCount = this.state.attendanceData.filter(s => !!s.attendance_time).length;
        const totalCount = this.state.attendanceData.length;
        this.elements.attendanceCount.textContent = `${attendedCount} / ${totalCount}`;
    }

    /**
     * Starts/stops the live clock and countdown displays.
     */
    startClock() {
        this.stopClock();
        if (!this.elements.currentTime) return;
        this.clockInterval = setInterval(() => {
            this.elements.currentTime.textContent = new Date().toLocaleTimeString('id-ID');
        }, 1000);
    }

    stopClock() { if (this.clockInterval) clearInterval(this.clockInterval); }

    startCountdown() {
        this.stopCountdown();
        if (!this.elements.scheduleCountdown || !this.state.scheduleEndTime) return;

        this.countdownInterval = setInterval(() => {
            const diff = this.state.scheduleEndTime - new Date();
            if (diff <= 0) {
                this.elements.scheduleCountdown.textContent = '00:00:00';
                this.handleScheduleEnded('Schedule time has expired.');
                return;
            }
            const h = String(Math.floor(diff / 3600000)).padStart(2, '0');
            const m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
            const s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
            this.elements.scheduleCountdown.textContent = `${h}:${m}:${s}`;
            if (diff < 300000) this.elements.scheduleCountdown.classList.add('text-danger', 'fw-bold');
        }, 1000);
    }
    
    stopCountdown() { if (this.countdownInterval) clearInterval(this.countdownInterval); }

    /**
     * Highlights a row and shows a notification.
     */
    highlightStudentRow(studentId) {
        const row = document.getElementById(`student-row-${studentId}`);
        if (!row) return;
        row.classList.add('highlight-row');
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => row.classList.remove('highlight-row'), 3000);
    }

    showNotification(data) {
        // PANGGIL FUNGSI SUARA DI SINI
        this.playNotificationSound();

        if (typeof Swal === 'undefined') return;
        let methodText = 'recorded attendance';
        switch (data.attendance_method) {
            case 'qr_code': methodText = 'scanned the QR code'; break;
            case 'random_code': methodText = 'entered the code'; break;
            case 'nim_input': methodText = 'was added manually'; break;
        }
        Swal.fire({
            toast: true, position: 'top-end', icon: 'success', title: 'New Attendance!',
            html: `<strong>${data.full_name}</strong> has ${methodText}.`,
            showConfirmButton: false, timer: 4000, timerProgressBar: true
        });
    }

    /**
     * BARU: Metode untuk memutar suara notifikasi.
     */
    playNotificationSound() {
        try {
            let audioElement = document.getElementById('notification-sound');

            // Buat elemen audio jika belum ada
            if (!audioElement) {
                audioElement = document.createElement('audio');
                audioElement.id = 'notification-sound';
                // Pastikan path ke file suara benar
                audioElement.src = BASE_URL + 'assets/sounds/notification.mp3';
                audioElement.preload = 'auto';
                document.body.appendChild(audioElement);
            }

            // Putar suara dari awal
            audioElement.currentTime = 0;
            audioElement.play().catch(e => {
                // Browser mungkin memblokir autoplay tanpa interaksi pengguna
                if (this.config.debug) console.warn('Could not play notification sound automatically:', e);
            });
        } catch (e) {
            console.error('Error playing notification sound:', e);
        }
    }

    showMessage(message, type = 'error') {
        if (!this.elements.errorContainer || !this.elements.errorMessage) return;
        const alertDiv = this.elements.errorContainer.querySelector('.alert');
        alertDiv.className = 'alert'; // Reset classes
        if (type === 'warning') alertDiv.classList.add('alert-warning');
        else if (type === 'info') alertDiv.classList.add('alert-info');
        else alertDiv.classList.add('alert-danger');
        this.elements.errorMessage.textContent = message;
        this.elements.errorContainer.style.display = 'block';
    }
    
    formatTime(timeString) {
        try { return new Date(timeString).toLocaleTimeString('id-ID'); } catch (e) { return '-'; }
    }
}

// Add required CSS for row highlighting
(function() {
    const style = document.createElement('style');
    style.textContent = `
        @keyframes highlight-animation {
            from { background-color: #d1e7dd; } to { background-color: transparent; }
        }
        .highlight-row { animation: highlight-animation 2.5s ease-out; }
        .table-success-light { background-color: #f0f9f4 !important; }`;
    document.head.appendChild(style);
})();
