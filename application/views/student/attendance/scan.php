<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>
<!-- 
    File: application/views/student/attendance/scan.php
    MODIFIED FOR FULL-SCREEN CAMERA & SLIDE-UP RESULT OVERLAYS (v6)
-->

<!-- 
    CATATAN: Bagian ini seharusnya berada di halaman SEBELUM pengguna masuk ke mode scan.
    Contoh: di halaman detail absensi. ID "main-scan-button" penting untuk di-target oleh JS.
-->
<div class="card">
    <div class="card-body text-center p-4">
        <h5 class="card-title fw-bold">Pindai Kode QR</h5>
        <p class="card-text text-muted mb-3">Arahkan kamera Anda ke Kode QR yang ditampilkan oleh dosen untuk mencatat kehadiran.</p>
        <button id="main-scan-button" class="btn btn-primary btn-lg rounded-pill w-100">
            <i class="bi bi-qr-code-scan me-2"></i> Pindai Sekarang
        </button>
    </div>
</div>


<!-- =================================================================== -->
<!-- ROOT CONTAINER UNTUK SEMUA ELEMEN SCANNER (AWALNYA TERSEMBUNYI) -->
<!-- =================================================================== -->
<div id="scanner-root" style="display: none;">

    <!-- 1. Full-Screen Scanner Container -->
    <div id="qr-reader-wrapper">
        <div id="qr-reader"></div>
        <div id="scan-line-animation"></div>
        
        <!-- Kontrol Kamera akan disisipkan di sini oleh JavaScript -->
        <div id="camera-controls-container"></div>
    </div>

    <!-- Input file tersembunyi untuk unggah gambar -->
    <input type="file" id="qr-file-input" accept="image/*" style="display: none;">

    <!-- 2. Result Overlay (Slide-up) -->
    <div id="result-overlay-container">
        <div class="overlay-content">
            <!-- Konten Sukses (disisipkan oleh JS) -->
            <div id="success-content" class="text-center" style="display: none;">
                <div class="success-animation mb-3">
                    <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                        <circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>
                <h4 class="fw-bold mb-2">Absensi Berhasil!</h4>
                <div class="result-details text-start small p-3 bg-light rounded"></div>
                <button id="overlay-close-btn" class="btn btn-dark w-100 rounded-pill mt-4">Selesai</button>
            </div>

            <!-- Konten Error (disisipkan oleh JS) -->
            <div id="error-content" class="text-center" style="display: none;">
                <div class="error-animation mb-3">
                     <svg class="cross" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                        <circle class="cross__circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="cross__path cross__path--right" fill="none" d="M16,16 l20,20" />
                        <path class="cross__path cross__path--left" fill="none" d="M16,36 l20,-20" />
                    </svg>
                </div>
                <h4 class="fw-bold mb-2 text-danger">Terjadi Kesalahan</h4>
                <p class="error-message small text-muted"></p>
                <button id="overlay-try-again-btn" class="btn btn-primary w-100 rounded-pill mt-4">Coba Lagi</button>
            </div>
        </div>
    </div>
</div>

<!-- =================================================================== -->
<!-- PUSTAKA & VARIABEL GLOBAL -->
<!-- =================================================================== -->
<!-- Libraries -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>

<!-- Global Variables -->
<script>
    var BASE_URL = "<?php echo base_url(); ?>";
    var STUDENT_ID = "<?php echo $this->session->userdata('student_id') ?: ''; ?>";
    var SCHEDULE_ID = "<?php echo isset($schedule_id) ? $schedule_id : ''; ?>";
    const SOCKET_SERVER_URL = <?php echo json_encode($this->config->item('socket_server_url', 'socket_io')); ?>;
</script>

<!-- Script Loader -->
<script src="<?php echo base_url('assets/js/students-side/AttendanceScriptLoader.js'); ?>" defer></script>


<!-- =================================================================== -->
<!-- GAYA CSS KUSTOM UNTUK SCANNER BARU -->
<!-- =================================================================== -->
<style>
    /* Mengatur body saat scanner aktif */
    body.scanner-active {
        overflow: hidden;
    }

    /* Kontainer utama scanner */
    #scanner-root {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1050;
        background: #000;
    }

    /* Wrapper untuk video feed kamera */
    #qr-reader-wrapper {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }

    #qr-reader {
        width: 100%;
        height: 100%;
        overflow: hidden;
    }

    #qr-reader video {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border: none !important;
    }

    #qr-reader > div, #qr-reader span, #qr-reader button, #qr-reader select {
        display: none !important;
    }

    /* Kontrol kamera */
    #camera-controls-container {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none; /* Biarkan klik menembus container */
    }

    .camera-control-btn {
        pointer-events: all; /* Aktifkan klik pada tombol */
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.2s ease, transform 0.2s ease;
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
    }
    .camera-control-btn:hover {
        background: rgba(0, 0, 0, 0.6);
        transform: scale(1.1);
    }
    .camera-control-btn.active {
        background: #0d6efd;
    }
    .camera-control-btn i {
        font-size: 20px;
    }

    /* Posisi grup kontrol */
    .top-left-controls {
        position: absolute;
        top: 20px;
        left: 20px;
    }
    .bottom-center-controls {
        position: absolute;
        bottom: 30px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        gap: 16px;
    }
    
    /* Animasi garis pemindaian */
    @keyframes scan-animation {
        0% { transform: translateY(-10%); }
        100% { transform: translateY(calc(100vh + 10%)); }
    }
    #scan-line-animation {
        position: absolute;
        top: 0;
        left: 10%;
        right: 10%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #0d6efd, transparent);
        box-shadow: 0 0 10px #0d6efd, 0 0 20px #0d6efd;
        border-radius: 5px;
        z-index: 5;
        animation: scan-animation 3s ease-in-out infinite;
        display: none;
    }

    /* Container untuk overlay hasil (slide-up) */
    #result-overlay-container {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        z-index: 1060;
        transform: translateY(100%);
        transition: transform 0.4s ease-in-out;
        pointer-events: none;
    }
    #result-overlay-container.show {
        transform: translateY(0);
        pointer-events: all;
    }

    .overlay-content {
        background: #fff;
        color: #000;
        padding: 24px;
        padding-bottom: calc(24px + env(safe-area-inset-bottom)); /* Untuk iPhone notch */
        border-top-left-radius: 20px;
        border-top-right-radius: 20px;
        box-shadow: 0 -5px 20px rgba(0,0,0,0.1);
        max-height: 80vh;
        overflow-y: auto;
    }

    /* Animasi centang (Success) */
    .success-animation { height: 80px; width: 80px; margin-left: auto; margin-right: auto; }
    .checkmark { width: 80px; height: 80px; border-radius: 50%; display: block; stroke-width: 3; stroke: #4CAF50; stroke-miterlimit: 10; margin: 0 auto; box-shadow: inset 0px 0px 0px #4CAF50; animation: fill_success .4s ease-in-out .4s forwards, scale .3s ease-in-out .9s both; }
    .checkmark__circle { stroke-dasharray: 166; stroke-dashoffset: 166; stroke-width: 3; stroke-miterlimit: 10; stroke: #4CAF50; fill: #fff; animation: stroke_success .6s cubic-bezier(0.65, 0, 0.45, 1) forwards; }
    .checkmark__check { transform-origin: 50% 50%; stroke-dasharray: 48; stroke-dashoffset: 48; animation: stroke_success .3s cubic-bezier(0.65, 0, 0.45, 1) .8s forwards; }
    @keyframes stroke_success { 100% { stroke-dashoffset: 0; } }
    @keyframes scale { 0%, 100% { transform: none; } 50% { transform: scale3d(1.1, 1.1, 1); } }
    @keyframes fill_success { 100% { box-shadow: inset 0px 0px 0px 40px #4CAF50; } }

    /* Animasi silang (Error) */
    .error-animation { height: 80px; width: 80px; margin-left: auto; margin-right: auto; }
    .cross { width: 80px; height: 80px; border-radius: 50%; display: block; stroke-width: 3; stroke: #dc3545; stroke-miterlimit: 10; margin: 0 auto; animation: scale .3s ease-in-out .9s both; }
    .cross__circle { stroke-dasharray: 166; stroke-dashoffset: 166; stroke-width: 3; stroke-miterlimit: 10; stroke: #dc3545; fill: #fff; animation: stroke_error .6s cubic-bezier(0.65, 0, 0.45, 1) forwards; }
    .cross__path { transform-origin: 50% 50%; stroke-dasharray: 48; stroke-dashoffset: 48; animation: stroke_error .3s cubic-bezier(0.65, 0, 0.45, 1) .8s forwards; }
    @keyframes stroke_error { 100% { stroke-dashoffset: 0; } }

</style>
