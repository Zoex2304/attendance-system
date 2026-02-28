<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<!-- Custom CSS for a more beautiful dashboard -->
<style>
    body {
        background-color: #f4f7fc;
    }
    .stats-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        overflow: hidden;
        background-color: #fff;
    }
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    .stats-card .card-body {
        display: flex;
        align-items: center;
        padding: 25px;
    }
    .stats-icon {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 24px;
        margin-right: 20px;
        flex-shrink: 0;
    }
    .stats-info .stats-number {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0;
        line-height: 1;
        color: #343a40;
    }
    .stats-info .stats-text {
        font-size: 0.9rem;
        color: #6c757d;
        margin-bottom: 0;
    }
    .card-title {
        font-weight: 600;
        color: #343a40;
    }
    .list-group-item {
        border: none;
        padding: 15px 20px;
        border-bottom: 1px solid #f0f0f0;
        background-color: transparent;
    }
    .list-group-item:last-child {
        border-bottom: none;
    }
    .list-item-title {
        font-weight: 600;
        color: #495057;
        margin-bottom: 2px;
    }
    .list-item-subtitle {
        font-size: 0.85rem;
        color: #6c757d;
    }
    .no-data-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        min-height: 200px;
        text-align: center;
        color: #adb5bd;
    }
    .no-data-placeholder i {
        font-size: 3rem;
        margin-bottom: 1rem;
    }
    .badge-level-CRITICAL { background-color: #dc3545 !important; color: white !important; }
    .badge-level-WARNING { background-color: #ffc107 !important; color: #000 !important; }
    .badge-level-FREQUENT_LATE { background-color: #fd7e14 !important; color: white !important; }

    /* [MODIFIED] Live Session Item Styles */
    .live-session-item {
        background: linear-gradient(45deg, #1e3c72, #2a5298);
        color: white;
        border-radius: 10px !important;
        margin-bottom: 10px;
        padding: 15px 20px !important;
        border: none !important;
        box-shadow: 0 4px 15px rgba(42, 82, 152, 0.3);
    }
    .live-session-item .list-item-title {
        color: #fff;
    }
    .live-session-item .list-item-subtitle {
        color: rgba(255,255,255,0.7);
    }
    .live-session-item .countdown-timer {
        font-family: 'Courier New', Courier, monospace;
        font-weight: bold;
        color: #00ff89;
    }
    .wave-icon {
        display: inline-block;
        width: 12px;
        height: 12px;
        background-color: #00ff89;
        border-radius: 50%;
        position: relative;
        vertical-align: middle;
        margin-right: 8px;
    }
    .wave-icon::before, .wave-icon::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background-color: #00ff89;
        animation: wave 2s infinite ease-out;
    }
    .wave-icon::after {
        animation-delay: -1s;
    }
    @keyframes wave {
        0% { transform: scale(1); opacity: 0.6; }
        100% { transform: scale(3.5); opacity: 0; }
    }
</style>

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    <span class="d-none d-sm-inline-block text-muted"><?= date('l, d F Y') ?></span>
</div>

<!-- Stats Cards Row -->
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-primary"><i class="fas fa-user-graduate"></i></div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['total_students']) ?></h5>
                    <p class="stats-text">Total Mahasiswa</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-success"><i class="fas fa-user-check"></i></div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['attendance_today']) ?></h5>
                    <p class="stats-text">Kehadiran Hari Ini</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-info"><i class="fas fa-chalkboard-teacher"></i></div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['classes_today']) ?></h5>
                    <p class="stats-text">Kelas Hari Ini</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-danger"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['problematic_students_count']) ?></h5>
                    <p class="stats-text">Mahasiswa Bermasalah</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Attendance Chart (Main Column) -->
    <div class="col-xl-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Grafik Kehadiran (7 Hari Terakhir)</h6>
            </div>
            <div class="card-body">
                <div class="chart-area" style="height: 350px;">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Sessions (Side Column) -->
    <div class="col-xl-4 mb-4">
        <!-- [MODIFIED] Card wrapper kembali normal -->
        <div class="card shadow-sm h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-broadcast-tower text-danger me-2"></i>Kelas Sedang Berlangsung (<?= $stats['active_sessions_now_count'] ?>)
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($stats['active_sessions_now'])): ?>
                    <div class="no-data-placeholder">
                        <i class="fas fa-couch"></i>
                        <p class="mb-0">Tidak ada kelas yang sedang berlangsung.</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach ($stats['active_sessions_now'] as $session):
                            $end_datetime = date('Y-m-d') . ' ' . $session->end_time;
                        ?>
                            <!-- [MODIFIED] Item list dengan style gradient -->
                            <li class="list-group-item live-session-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <div class="list-item-title"><?= htmlspecialchars($session->course_name) ?></div>
                                        <div class="list-item-subtitle">
                                            <i class="fas fa-user-tie me-1"></i><?= htmlspecialchars($session->teacher_name) ?>
                                        </div>
                                        <div class="list-item-subtitle mt-1">
                                            <!-- [MODIFIED] Menampilkan nama ruangan dan gedung -->
                                            <!-- Catatan: Pastikan Course_schedule_model->get_currently_active() sudah di-JOIN dengan tabel rooms & buildings -->
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?= (isset($session->room_name) && $session->room_name) ? htmlspecialchars($session->room_name) : 'Ruang TBD' ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="countdown-timer" data-end-time="<?= $end_datetime ?>">
                                            <i class="far fa-hourglass me-1"></i> Menghitung...
                                        </div>
                                        <div class="list-item-subtitle mt-1">
                                            Berakhir: <?= date('H:i', strtotime($session->end_time)) ?>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Problematic Students -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-danger">Mahasiswa Perlu Perhatian</h6>
                <!-- [MODIFIED] Tombol dinonaktifkan jika tidak ada data -->
                <a href="<?= base_url('admin/reports/problematic') ?>" class="btn btn-sm btn-outline-danger <?= empty($problematic_students) ? 'disabled' : '' ?>">Lihat Semua</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($problematic_students)): ?>
                    <div class="no-data-placeholder">
                        <i class="fas fa-award"></i>
                        <p class="mb-0">Tidak ada mahasiswa bermasalah ditemukan.</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($problematic_students as $student): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="list-item-title"><?= htmlspecialchars($student->student_name) ?></div>
                                    <div class="list-item-subtitle"><?= htmlspecialchars($student->nim) ?> | <?= htmlspecialchars($student->course_name) ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="badge badge-level-<?= $student->problem_level ?>"><?= $student->problem_level ?></span>
                                    <div class="list-item-subtitle mt-1">Hadir: <?= number_format($student->attendance_rate, 1) ?>%</div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Course Performance -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Performa Kehadiran per Mata Kuliah</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-success mb-3">Top 5 Terbaik</h6>
                        <?php if (empty($course_performance['top'])): ?>
                            <p class="text-muted small">Data tidak cukup.</p>
                        <?php else: ?>
                            <?php foreach ($course_performance['top'] as $course): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span class="small"><?= htmlspecialchars($course->course_name) ?></span>
                                        <span class="small fw-bold"><?= number_format($course->class_attendance_rate, 1) ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $course->class_attendance_rate ?>%;" aria-valuenow="<?= $course->class_attendance_rate ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-danger mb-3">Top 5 Terendah</h6>
                        <?php if (empty($course_performance['bottom'])): ?>
                            <p class="text-muted small">Data tidak cukup.</p>
                        <?php else: ?>
                            <?php foreach ($course_performance['bottom'] as $course): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span class="small"><?= htmlspecialchars($course->course_name) ?></span>
                                        <span class="small fw-bold"><?= number_format($course->class_attendance_rate, 1) ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $course->class_attendance_rate ?>%;" aria-valuenow="<?= $course->class_attendance_rate ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Data dari PHP
    const attendanceData = <?= json_encode($attendance_chart_data) ?>;

    // --- Countdown Timer Logic ---
    function updateCountdowns() {
        const countdownElements = document.querySelectorAll('.countdown-timer');
        countdownElements.forEach(el => {
            const endTime = new Date(el.dataset.endTime).getTime();
            const now = new Date().getTime();
            const distance = endTime - now;

            if (distance < 0) {
                el.innerHTML = '<i class="far fa-check-circle me-1"></i> Selesai';
                el.classList.remove('text-warning');
                el.classList.add('text-success');
                return;
            }

            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            const fHours = hours.toString().padStart(2, '0');
            const fMinutes = minutes.toString().padStart(2, '0');
            const fSeconds = seconds.toString().padStart(2, '0');

            el.innerHTML = `<i class="far fa-hourglass me-1"></i> ${fHours}:${fMinutes}:${fSeconds}`;
        });
    }
    // Jalankan countdown setiap detik
    if (document.querySelectorAll('.countdown-timer').length > 0) {
        setInterval(updateCountdowns, 1000);
        updateCountdowns(); // Panggil sekali saat load
    }


    // --- Attendance Chart (Stacked Bar) ---
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    
    if (Object.keys(attendanceData).length > 0) {
        const labels = Object.keys(attendanceData);
        const presentData = labels.map(label => attendanceData[label].present);
        const lateData = labels.map(label => attendanceData[label].late);
        const absentData = labels.map(label => attendanceData[label].absent);
        const excusedData = labels.map(label => attendanceData[label].excused);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Hadir',
                    data: presentData,
                    backgroundColor: 'rgba(25, 135, 84, 0.7)',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    borderWidth: 1
                }, {
                    label: 'Telat',
                    data: lateData,
                    backgroundColor: 'rgba(255, 193, 7, 0.7)',
                    borderColor: 'rgba(255, 193, 7, 1)',
                    borderWidth: 1
                }, {
                    label: 'Absen',
                    data: absentData,
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1
                }, {
                    label: 'Izin',
                    data: excusedData,
                    backgroundColor: 'rgba(13, 202, 240, 0.7)',
                    borderColor: 'rgba(13, 202, 240, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    },
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    } else {
        // Tampilkan pesan jika tidak ada data
        ctx.font = "16px Arial";
        ctx.fillStyle = "#adb5bd";
        ctx.textAlign = "center";
        ctx.fillText("Tidak ada data kehadiran untuk ditampilkan.", ctx.canvas.width / 2, ctx.canvas.height / 2);
    }
});
</script>
