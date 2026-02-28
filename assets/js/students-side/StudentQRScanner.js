/**
 * StudentQRScanner v6.1
 * Mengelola fungsionalitas pemindai QR dengan UI overlay modern.
 * Perbaikan: Menghilangkan flicker saat ganti kamera dan penanganan flash yang lebih baik.
 */
class StudentQRScanner extends BaseComponent {
    static isInitialized = false;

    constructor(options = {}) {
        super({ componentId: 'StudentQRScanner', ...options });

        if (StudentQRScanner.isInitialized) {
            this.log('Instance already initialized.', 'warn');
            this.isDummy = true;
            return;
        }

        this.config = {
            ...this.config,
            // ID elemen baru
            mainScanButtonId: 'main-scan-button',
            scannerRootId: 'scanner-root',
            wrapperId: 'qr-reader-wrapper',
            containerId: 'qr-reader',
            controlsContainerId: 'camera-controls-container',
            fileInputId: 'qr-file-input',
            scanLineId: 'scan-line-animation',
            resultOverlayId: 'result-overlay-container',
            successContentId: 'success-content',
            errorContentId: 'error-content',
            resultDetailsSelector: '.result-details',
            errorMessageSelector: '.error-message',
            overlayCloseBtnId: 'overlay-close-btn',
            overlayTryAgainBtnId: 'overlay-try-again-btn',
            throttleTimeout: 3000,
            ...options
        };

        this.state = {
            ...this.state,
            scanner: null,
            currentCamera: 'environment',
            isScanning: false,
            processingQR: false,
            flash: { available: false, on: false }
        };

        // Cache elemen DOM
        this.elements = {
            body: document.body,
            mainScanButton: document.getElementById(this.config.mainScanButtonId),
            root: document.getElementById(this.config.scannerRootId),
            wrapper: document.getElementById(this.config.wrapperId),
            container: document.getElementById(this.config.containerId),
            controlsContainer: document.getElementById(this.config.controlsContainerId),
            fileInput: document.getElementById(this.config.fileInputId),
            scanLine: document.getElementById(this.config.scanLineId),
            resultOverlay: document.getElementById(this.config.resultOverlayId),
            successContent: document.getElementById(this.config.successContentId),
            errorContent: document.getElementById(this.config.errorContentId),
            resultDetails: document.querySelector(this.config.resultDetailsSelector),
            errorMessage: document.querySelector(this.config.errorMessageSelector),
            overlayCloseBtn: document.getElementById(this.config.overlayCloseBtnId),
            overlayTryAgainBtn: document.getElementById(this.config.overlayTryAgainBtnId),
        };
        
        this.originalButtonContent = this.elements.mainScanButton?.innerHTML;

        this._bindMethods();
        this.initialize();
        StudentQRScanner.isInitialized = true;
    }

    _bindMethods() {
        // Metode utama
        this.startScanner = this.startScanner.bind(this);
        this.stopScanner = this.stopScanner.bind(this);
        this.resetScannerUI = this.resetScannerUI.bind(this);
        
        // Handler kamera & file
        this.switchCamera = this.switchCamera.bind(this);
        this.toggleFlash = this.toggleFlash.bind(this);
        this.triggerFileUpload = this.triggerFileUpload.bind(this);
        this.handleFileUpload = this.handleFileUpload.bind(this);
        this.toggleControls = this.toggleControls.bind(this); // Helper baru

        // Handler hasil scan
        this.onScanSuccess = this.onScanSuccess.bind(this);
        this.onScanFailure = this.onScanFailure.bind(this);
        this.processQRCode = this.throttle(this.processQRCode.bind(this), this.config.throttleTimeout);
        
        // Handler UI Overlay
        this.showResultOverlay = this.showResultOverlay.bind(this);
        this.hideResultOverlay = this.hideResultOverlay.bind(this);
    }

    initialize() {
        if (this.isDummy || !this.elements.mainScanButton) return;
        this.log('Initializing Student QR Scanner v6.1');
        super.initialize();
        this.setupEventListeners();
    }

    setupEventListeners() {
        this.elements.mainScanButton.addEventListener('click', this.startScanner);
        this.elements.fileInput?.addEventListener('change', this.handleFileUpload);
        this.elements.overlayCloseBtn?.addEventListener('click', this.resetScannerUI);
        this.elements.overlayTryAgainBtn?.addEventListener('click', () => {
            this.hideResultOverlay();
            // Beri jeda agar user melihat overlay tertutup sebelum scanner aktif lagi
            setTimeout(() => {
                this.state.scanner?.resume();
                this.elements.scanLine.style.display = 'block';
            }, 400);
        });
    }
    
    // --- KONTROL UTAMA SCANNER ---

    async startScanner() {
        if (this.state.isScanning) return;

        // Tampilkan spinner di tombol utama
        this.elements.mainScanButton.disabled = true;
        this.elements.mainScanButton.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Memulai...`;

        // Tampilkan UI scanner
        this.elements.root.style.display = 'block';
        this.elements.body.classList.add('scanner-active');

        this.state.scanner = new Html5Qrcode(this.config.containerId, { verbose: false });

        const config = {
            fps: 10,
            qrbox: (w, h) => ({ width: Math.min(w,h) * 0.7, height: Math.min(w,h) * 0.7 }),
            showTorchButtonIfSupported: false,
            showZoomSliderIfSupported: false,
        };

        try {
            await this.state.scanner.start(
                { facingMode: this.state.currentCamera },
                config,
                this.onScanSuccess,
                this.onScanFailure
            );

            this.log('Scanner started successfully.');
            this.state.isScanning = true;
            this.elements.scanLine.style.display = 'block';
            this.createCameraControls();
            
            // Cek flash setelah jeda singkat
            setTimeout(() => this.checkFlashCapability(), 500);

        } catch (err) {
            this.log(`Error starting scanner: ${err.message}`, 'error');
            alert("Gagal memulai kamera. Pastikan Anda telah memberikan izin kamera pada browser.");
            this.stopScanner(); // Hentikan dan reset jika gagal
        }
    }

    stopScanner() {
        const reset = () => {
            this.state.isScanning = false;
            this.state.scanner = null;
            this.elements.root.style.display = 'none';
            this.elements.body.classList.remove('scanner-active');
            this.elements.controlsContainer.innerHTML = ''; // Hapus tombol kontrol
            this.resetMainButton(); // Perbaiki bug spinner
        };

        if (this.state.scanner && this.state.isScanning) {
            this.state.scanner.stop()
                .then(() => {
                    this.log('Scanner stopped.');
                    reset();
                })
                .catch(err => {
                    this.log(`Error stopping scanner: ${err.message}`, 'warn');
                    reset(); // Tetap reset UI meskipun ada error
                });
        } else {
            reset();
        }
    }
    
    resetScannerUI() {
        this.hideResultOverlay();
        // Beri jeda agar user melihat overlay tertutup sebelum scanner menghilang
        setTimeout(this.stopScanner, 400);
    }
    
    resetMainButton() {
        if (this.elements.mainScanButton) {
            this.elements.mainScanButton.disabled = false;
            this.elements.mainScanButton.innerHTML = this.originalButtonContent;
        }
    }
    
    // --- KONTROL KAMERA & UI ---

    createCameraControls() {
        const container = this.elements.controlsContainer;
        container.innerHTML = ''; // Kosongkan dulu

        // Grup Tombol Kiri Atas
        const topLeft = document.createElement('div');
        topLeft.className = 'top-left-controls';
        topLeft.appendChild(this.createControlButton('bi-x-lg', this.resetScannerUI));
        
        // Grup Tombol Tengah Bawah
        const bottomCenter = document.createElement('div');
        bottomCenter.className = 'bottom-center-controls';
        bottomCenter.appendChild(this.createControlButton('bi-lightning-fill', this.toggleFlash, 'flash'));
        bottomCenter.appendChild(this.createControlButton('bi-image', this.triggerFileUpload));
        bottomCenter.appendChild(this.createControlButton('bi-arrow-repeat', this.switchCamera));

        container.appendChild(topLeft);
        container.appendChild(bottomCenter);
    }

    createControlButton(iconClass, onClickHandler, id = null) {
        const button = document.createElement('button');
        button.className = 'camera-control-btn';
        if (id) button.id = `ctrl-btn-${id}`;
        button.innerHTML = `<i class="bi ${iconClass}"></i>`;
        button.addEventListener('click', onClickHandler);
        return button;
    }

    triggerFileUpload() {
        this.elements.fileInput.click();
    }

    async checkFlashCapability() {
        if (!this.state.scanner || !this.state.isScanning) return;
        try {
            const videoTrack = this.state.scanner.getRunningTrack();
            if (!videoTrack) {
                this.log('Video track not available for flash check.', 'warn');
                return;
            }
            const capabilities = videoTrack.getCapabilities();
            this.state.flash.available = !!capabilities.torch;
            this.log(`Flash capability for ${this.state.currentCamera} camera: ${this.state.flash.available}`);
            const flashBtn = document.getElementById('ctrl-btn-flash');
            if (flashBtn) {
                flashBtn.style.display = this.state.flash.available ? 'flex' : 'none';
                // Reset state jika flash tidak tersedia
                if (!this.state.flash.available) {
                    flashBtn.classList.remove('active');
                    this.state.flash.on = false;
                }
            }
        } catch (err) {
            this.log(`Flash check failed: ${err.message}`, 'error');
            this.state.flash.available = false;
        }
    }

    async toggleFlash() {
        if (!this.state.flash.available) {
            this.log('Flash toggle attempted but not available.', 'warn');
            return;
        }
        const newState = !this.state.flash.on;
        try {
            const track = this.state.scanner.getRunningTrack();
            await track.applyConstraints({ advanced: [{ torch: newState }] });
            
            this.state.flash.on = newState;
            this.log(`Flash toggled ${newState ? 'ON' : 'OFF'}`);
            const flashBtn = document.getElementById('ctrl-btn-flash');
            if (flashBtn) flashBtn.classList.toggle('active', newState);

        } catch (err) {
            this.log(`Failed to toggle flash: ${err.message}`, 'error');
            alert('Tidak dapat mengaktifkan senter pada perangkat ini.');
            // Reset state jika gagal
            const flashBtn = document.getElementById('ctrl-btn-flash');
            if (flashBtn) flashBtn.classList.remove('active');
            this.state.flash.on = false;
        }
    }

    /**
     * [PERBAIKAN] Mengganti kamera tanpa flicker.
     * Logikanya adalah menghentikan stream video dan memulai yang baru,
     * tanpa menghancurkan dan membangun ulang seluruh UI.
     */
    async switchCamera() {
        if (!this.state.isScanning || !this.state.scanner) return;

        this.state.currentCamera = this.state.currentCamera === 'environment' ? 'user' : 'environment';
        this.log(`Switching camera to: ${this.state.currentCamera}`);

        const config = {
            fps: 10,
            qrbox: (w, h) => ({ width: Math.min(w, h) * 0.7, height: Math.min(w, h) * 0.7 }),
        };

        try {
            this.toggleControls(false); // Nonaktifkan tombol sementara
            await this.state.scanner.stop();
            await this.state.scanner.start(
                { facingMode: this.state.currentCamera },
                config,
                this.onScanSuccess,
                this.onScanFailure
            );
            // [PENTING] Cek ulang kemampuan flash untuk kamera yang baru
            await this.checkFlashCapability();
        } catch (err) {
            this.log(`Error switching camera: ${err.message}`, 'error');
            alert('Gagal mengganti kamera.');
            this.stopScanner(); // Reset jika terjadi error parah
        } finally {
            this.toggleControls(true); // Aktifkan kembali tombol
        }
    }
    
    // Helper untuk menonaktifkan/mengaktifkan tombol saat proses async
    toggleControls(enable) {
        const buttons = this.elements.controlsContainer.querySelectorAll('button');
        buttons.forEach(btn => {
            btn.disabled = !enable;
            btn.style.opacity = enable ? '1' : '0.5';
            btn.style.pointerEvents = enable ? 'all' : 'none';
        });
    }

    // --- PEMROSESAN HASIL SCAN ---

    onScanSuccess(decodedText) {
        if (this.state.processingQR) return;
        this.state.processingQR = true;
        
        this.log(`QR detected: ${decodedText}`);
        this.state.scanner.pause(true); // Jeda kamera, jangan distop
        this.elements.scanLine.style.display = 'none';

        this.processQRCode(decodedText);
    }

    onScanFailure(error) { /* Kosongkan agar tidak ada log spam */ }

    handleFileUpload(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        
        // Jeda kamera utama saat memproses file
        this.state.scanner?.pause(true);
        this.elements.scanLine.style.display = 'none';

        Html5Qrcode.getCameras().then(() => {
            const fileScanner = new Html5Qrcode(this.config.containerId);
            fileScanner.scanFile(file, true)
                .then(decodedText => this.processQRCode(decodedText))
                .catch(err => {
                    this.log(`Could not scan QR from file: ${err}`, 'error');
                    this.processQRCode(null, 'Tidak ada Kode QR yang valid ditemukan di gambar.');
                })
                .finally(() => {
                    event.target.value = ''; // Reset input
                    fileScanner.clear();
                });
        });
    }

    processQRCode(qrData, manualError = null) {
        if (manualError) {
            this.showResultOverlay('error', { message: manualError });
            this.state.processingQR = false;
            return;
        }

        this.config.apiService.submitQR(qrData)
            .then(data => {
                this.log('API Response: ' + JSON.stringify(data, null, 2), 'debug');
                if (data.status === 'success') {
                    this.showResultOverlay('success', data);
                    this.emitAttendanceEvent(data);
                } else {
                    this.showResultOverlay('error', { message: data.message || 'Gagal mencatat absensi.' });
                }
            })
            .catch(error => {
                this.log(`Error submitting QR code: ${error.message}`, 'error');
                this.showResultOverlay('error', { message: 'Kesalahan server atau jaringan. Coba lagi.' });
            })
            .finally(() => {
                this.state.processingQR = false;
            });
    }

    // --- KONTROL OVERLAY HASIL ---

    showResultOverlay(type, data) {
        // Sembunyikan kedua konten terlebih dahulu
        this.elements.successContent.style.display = 'none';
        this.elements.errorContent.style.display = 'none';

        if (type === 'success') {
            this.elements.resultDetails.innerHTML = `
                Course: <strong>${data.schedule?.course || 'N/A'}</strong><br>
                Schedule: <strong>${data.schedule?.name || 'N/A'}</strong><br>
                Date: <strong>${data.schedule?.date || 'N/A'}</strong><br>
                Time: <strong>${data.schedule?.time || 'N/A'}</strong>`;
            this.elements.successContent.style.display = 'block';
        } else { // error
            this.elements.errorMessage.textContent = data.message;
            this.elements.errorContent.style.display = 'block';
        }

        // Tampilkan overlay dengan animasi slide-up
        this.elements.resultOverlay.classList.add('show');
    }

    hideResultOverlay() {
        this.elements.resultOverlay.classList.remove('show');
    }

    // --- EMIT EVENT (SAMA SEPERTI KODE LAMA) ---
    emitAttendanceEvent(data) {
        if (!data || !data.student_id) {
            this.log('Invalid data for event emission', 'error');
            return false;
        }
        if (this.config.eventManager) {
            this.log('Emitting attendance event');
            const scheduleId = data.schedule?.id || data.schedule_id;
            if (this.config.eventManager.getScheduleId() != scheduleId) {
                this.config.eventManager.joinSchedule(scheduleId);
            }
            const payload = {
                ...data,
                schedule_id: scheduleId,
                attendance_time: new Date().toISOString(),
                attendance_method: 'qr_code'
            };
            return this.config.eventManager.recordAttendance(payload);
        }
        return false;
    }

    destroy() {
        this.stopScanner();
        this.elements.mainScanButton.removeEventListener('click', this.startScanner);
        // Hapus event listener lainnya jika perlu
        super.destroy();
        StudentQRScanner.isInitialized = false;
    }
}
