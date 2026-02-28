/**
 * Student JavaScript Functions
 * Contains student-specific functions
 */

/**
 * Student Namespace
 */
const Student = {
    /**
     * Initialize Student Dashboard
     */
    init: function() {
        this.initSidebar();
        this.initQRScanner();
        this.initCodeEntry();
    },
    
    /**
     * Initialize Sidebar Toggle
     */
    initSidebar: function() {
        // Desktop sidebar toggle
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        if (sidebarCollapse) {
            sidebarCollapse.addEventListener('click', function() {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.toggle('collapsed');
                
                // Store sidebar state in session
                const isCollapsed = sidebar.classList.contains('collapsed');
                this.saveSidebarState(isCollapsed);
            }.bind(this));
        }
        
        // Mobile sidebar toggle
        const sidebarCollapseSmall = document.getElementById('sidebarCollapseSmall');
        if (sidebarCollapseSmall) {
            sidebarCollapseSmall.addEventListener('click', function() {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.toggle('active');
                
                // Add overlay
                document.body.classList.toggle('sidebar-open');
                
                // Create overlay if it doesn't exist
                let overlay = document.querySelector('.overlay');
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.className = 'overlay';
                    document.body.appendChild(overlay);
                }
                
                // Toggle overlay active class
                overlay.classList.toggle('active');
                
                // Add click event to overlay
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                    overlay.classList.remove('active');
                });
            });
        }
    },
    
    /**
     * Save Sidebar State
     * 
     * @param {boolean} isCollapsed - Whether sidebar is collapsed
     */
    saveSidebarState: function(isCollapsed) {
        // Save state using AJAX
        fetch(BASE_URL + 'student/profile/save_sidebar_state', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'state=' + (isCollapsed ? 'collapsed' : 'expanded')
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('Failed to save sidebar state');
            }
        })
        .catch(error => {
            console.error('Error saving sidebar state:', error);
        });
    },
    
    /**
     * Initialize QR Code Scanner
     */
    initQRScanner: function() {
        const scannerContainer = document.getElementById('qrScanner');
        const scannerStatus = document.getElementById('scannerStatus');
        const scannerResult = document.getElementById('scannerResult');
        const startScanButton = document.getElementById('startScan');
        const stopScanButton = document.getElementById('stopScan');
        const nimField = document.getElementById('nim');
        
        if (scannerContainer && startScanButton && stopScanButton) {
            let scanner = null;
            
            // Function to start scanner
            const startScanner = function() {
                if (scanner) {
                    return;
                }
                
                // Update status
                if (scannerStatus) {
                    scannerStatus.innerHTML = '<div class="alert alert-info"><i class="fas fa-camera me-2"></i> Scanner is active. Point your camera at a QR code.</div>';
                }
                
                // Initialize scanner
                import('https://unpkg.com/html5-qrcode/html5-qrcode.min.js')
                    .then(() => {
                        scanner = new Html5Qrcode("qrScanner");
                        
                        scanner.start(
                            { facingMode: "environment" },
                            {
                                fps: 10,
                                qrbox: 250
                            },
                            (decodedText) => {
                                // Stop scanner
                                scanner.stop().then(() => {
                                    scanner = null;
                                    
                                    // Update status
                                    if (scannerStatus) {
                                        scannerStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i> QR code detected! Processing...</div>';
                                    }
                                    
                                    // Submit QR code
                                    submitQRCode(decodedText);
                                });
                            },
                            (errorMessage) => {
                                // Ignore errors during scanning
                                console.log(errorMessage);
                            }
                        ).catch(err => {
                            if (scannerStatus) {
                                scannerStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Failed to start scanner: ' + err + '</div>';
                            }
                            console.error("Error starting scanner:", err);
                        });
                    })
                    .catch(err => {
                        if (scannerStatus) {
                            scannerStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Failed to load scanner library: ' + err + '</div>';
                        }
                        console.error("Error loading scanner library:", err);
                    });
            };
            
            // Function to stop scanner
            const stopScanner = function() {
                if (scanner) {
                    scanner.stop().then(() => {
                        scanner = null;
                        
                        // Update status
                        if (scannerStatus) {
                            scannerStatus.innerHTML = '<div class="alert alert-warning"><i class="fas fa-camera-slash me-2"></i> Scanner stopped.</div>';
                        }
                    }).catch(err => {
                        console.error("Error stopping scanner:", err);
                    });
                }
            };
            
            // Function to submit QR code
            const submitQRCode = function(qrData) {
                // Get NIM from field
                const nimValue = nimField ? nimField.value.trim() : '';
                
                if (!nimValue) {
                    if (scannerStatus) {
                        scannerStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Please enter your Student ID (NIM).</div>';
                    }
                    return;
                }
                
                // Update status
                if (scannerStatus) {
                    scannerStatus.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin me-2"></i> Processing QR code...</div>';
                }
                
                // Submit using AJAX
                fetch(BASE_URL + 'student/attendance/record_by_qr', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: 'qr_data=' + encodeURIComponent(qrData) + '&nim=' + encodeURIComponent(nimValue)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Show success message
                        if (scannerStatus) {
                            scannerStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i> ' + data.message + '</div>';
                        }
                        
                        // Show result panel
                        if (scannerResult) {
                            let resultHTML = '<div class="text-center mb-4">';
                            resultHTML += '<i class="fas fa-check-circle text-success fa-5x mb-3"></i>';
                            resultHTML += '<h4>Attendance Recorded Successfully!</h4>';
                            resultHTML += '</div>';
                            
                            resultHTML += '<div class="table-responsive">';
                            resultHTML += '<table class="table table-bordered">';
                            resultHTML += '<tr><th width="30%">Course</th><td>' + data.session.course + '</td></tr>';
                            resultHTML += '<tr><th>Session</th><td>' + data.session.name + '</td></tr>';
                            resultHTML += '<tr><th>Date</th><td>' + data.session.date + '</td></tr>';
                            resultHTML += '<tr><th>Time</th><td>' + data.session.time + '</td></tr>';
                            resultHTML += '</table>';
                            resultHTML += '</div>';
                            
                            resultHTML += '<div class="text-center mt-3">';
                            resultHTML += '<a href="' + BASE_URL + 'student/attendance" class="btn btn-primary"><i class="fas fa-clipboard-check me-2"></i>View My Attendance</a>';
                            resultHTML += '</div>';
                            
                            scannerResult.innerHTML = resultHTML;
                            scannerResult.classList.remove('d-none');
                            
                            // Hide scanner container
                            scannerContainer.classList.add('d-none');
                        }
                    } else {
                        // Show error message
                        if (scannerStatus) {
                            scannerStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> ' + data.message + '</div>';
                        }
                    }
                })
                .catch(error => {
                    if (scannerStatus) {
                        scannerStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Error processing QR code: ' + error + '</div>';
                    }
                    console.error('Error processing QR code:', error);
                });
            };
            
            // Add event listeners
            startScanButton.addEventListener('click', startScanner);
            stopScanButton.addEventListener('click', stopScanner);
        }
    },
    
    /**
     * Initialize Random Code Entry
     */
    initCodeEntry: function() {
        const codeForm = document.getElementById('codeEntryForm');
        const codeStatus = document.getElementById('codeStatus');
        const codeResult = document.getElementById('codeResult');
        
        if (codeForm) {
            codeForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(codeForm);
                const sessionId = formData.get('session_id');
                const code = formData.get('code');
                const nim = formData.get('nim');
                
                // Validate
                if (!sessionId || !code || !nim) {
                    if (codeStatus) {
                        codeStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Please fill in all fields.</div>';
                    }
                    return;
                }
                
                // Update status
                if (codeStatus) {
                    codeStatus.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin me-2"></i> Processing code...</div>';
                }
                
                // Submit using AJAX
                fetch(BASE_URL + 'student/attendance/record_by_code', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: 'session_id=' + encodeURIComponent(sessionId) + 
                          '&code=' + encodeURIComponent(code) + 
                          '&nim=' + encodeURIComponent(nim)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Show success message
                        if (codeStatus) {
                            codeStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i> ' + data.message + '</div>';
                        }
                        
                        // Show result panel
                        if (codeResult) {
                            let resultHTML = '<div class="text-center mb-4">';
                            resultHTML += '<i class="fas fa-check-circle text-success fa-5x mb-3"></i>';
                            resultHTML += '<h4>Attendance Recorded Successfully!</h4>';
                            resultHTML += '</div>';
                            
                            resultHTML += '<div class="text-center mt-3">';
                            resultHTML += '<a href="' + BASE_URL + 'student/attendance" class="btn btn-primary"><i class="fas fa-clipboard-check me-2"></i>View My Attendance</a>';
                            resultHTML += '</div>';
                            
                            codeResult.innerHTML = resultHTML;
                            codeResult.classList.remove('d-none');
                            
                            // Hide form
                            codeForm.classList.add('d-none');
                        }
                    } else {
                        // Show error message
                        if (codeStatus) {
                            codeStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> ' + data.message + '</div>';
                        }
                    }
                })
                .catch(error => {
                    if (codeStatus) {
                        codeStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> Error processing code: ' + error + '</div>';
                    }
                    console.error('Error processing code:', error);
                });
            });
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    Student.init();
});