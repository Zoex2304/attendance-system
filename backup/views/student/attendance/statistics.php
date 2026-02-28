<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\attendance\statistics.php -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Attendance Statistics</h5>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <?= form_open('', ['method' => 'get', 'class' => 'mb-4']) ?>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="course_id" class="form-label">Course</label>
                            <?= form_dropdown('course_id', $course_options, $filters['course_id'], ['class' => 'form-select', 'id' => 'course_id']) ?>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="date_from" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" value="<?= $filters['date_from'] ?>">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="date_to" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?= $filters['date_to'] ?>">
                        </div>
                        
                        <div class="col-md-2 mb-3 d-flex align-items-end">
                            <div class="d-grid gap-2 w-100">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                            </div>
                        </div>
                    </div>
                <?= form_close() ?>
                
                <!-- Overall Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-3 text-muted">Overall Attendance</h6>
                                
                                <div class="d-flex justify-content-between mb-4">
                                    <div class="attendance-stat">
                                        <h2 class="mb-0"><?= $statistics['attendance_rate'] ?>%</h2>
                                        <p class="text-muted mb-0">Attendance Rate</p>
                                    </div>
                                    
                                    <div class="attendance-stat text-end">
                                        <h2 class="mb-0"><?= $statistics['attended_sessions'] ?> / <?= $statistics['total_sessions'] ?></h2>
                                        <p class="text-muted mb-0">Sessions Attended</p>
                                    </div>
                                </div>
                                
                                <div class="progress">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $statistics['attendance_rate'] ?>%" aria-valuenow="<?= $statistics['attendance_rate'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-3 text-muted">Attendance Methods</h6>
                                
                                <div class="row">
                                    <div class="col-4 text-center">
                                        <div class="attendance-method">
                                            <div class="method-icon bg-success mx-auto mb-2">
                                                <i class="fas fa-qrcode"></i>
                                            </div>
                                            <h3 class="mb-0"><?= $statistics['by_method']['qr_code'] ?></h3>
                                            <p class="text-muted mb-0">QR Scans</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-4 text-center">
                                        <div class="attendance-method">
                                            <div class="method-icon bg-info mx-auto mb-2">
                                                <i class="fas fa-keyboard"></i>
                                            </div>
                                            <h3 class="mb-0"><?= $statistics['by_method']['random_code'] ?></h3>
                                            <p class="text-muted mb-0">Code Entries</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-4 text-center">
                                        <div class="attendance-method">
                                            <div class="method-icon bg-warning mx-auto mb-2">
                                                <i class="fas fa-user-check"></i>
                                            </div>
                                            <h3 class="mb-0"><?= $statistics['by_method']['nim_input'] ?></h3>
                                            <p class="text-muted mb-0">Manual</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Course Statistics -->
                <h6 class="text-uppercase text-muted mb-3">Attendance by Course</h6>
                
                <?php if (empty($course_stats)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> No course statistics available for the selected period.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Attendance</th>
                                    <th class="text-center">Sessions</th>
                                    <th class="text-center">Rate</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($course_stats as $course): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="course-icon mr-2">
                                                    <span class="badge bg-primary"><?= $course->code ?></span>
                                                </div>
                                                <div class="ms-2">
                                                    <h6 class="mb-0"><?= $course->name ?></h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center"><?= $course->attended_count ?> / <?= $course->total_sessions ?></td>
                                        <td class="text-center"><?= $course->total_sessions ?></td>
                                        <td class="text-center">
                                            <?php
                                            $badge_class = 'bg-danger';
                                            if ($course->percentage >= 90) {
                                                $badge_class = 'bg-success';
                                            } elseif ($course->percentage >= 75) {
                                                $badge_class = 'bg-primary';
                                            } elseif ($course->percentage >= 50) {
                                                $badge_class = 'bg-warning';
                                            }
                                            ?>
                                            <span class="badge <?= $badge_class ?>"><?= number_format($course->percentage, 1) ?>%</span>
                                        </td>
                                        <td>
                                            <div class="progress">
                                                <div class="progress-bar <?= str_replace('bg-', 'bg-', $badge_class) ?>" role="progressbar" style="width: <?= $course->percentage ?>%" aria-valuenow="<?= $course->percentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                
                <!-- Attendance Chart -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-subtitle mb-0">Attendance Visualization</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="attendanceChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart scripts -->
<?php
// Prepare chart data
$chart_labels = [];
$chart_attendance = [];
$chart_total = [];
$chart_percentage = [];

foreach ($course_stats as $course) {
    $chart_labels[] = $course->code;
    $chart_attendance[] = $course->attended_count;
    $chart_total[] = $course->total_sessions;
    $chart_percentage[] = $course->percentage;
}

$footer_scripts = '
<script src="' . base_url('assets/plugins/chart.js/chart.min.js') . '"></script>
<script>
$(document).ready(function() {
    // Set default date range if not set
    if (!$("#date_from").val() && !$("#date_to").val()) {
        // Default to current month
        var today = new Date();
        var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        var lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        
        // Format dates for input
        var formatDate = function(date) {
            var d = date,
                month = "" + (d.getMonth() + 1),
                day = "" + d.getDate(),
                year = d.getFullYear();
            
            if (month.length < 2) month = "0" + month;
            if (day.length < 2) day = "0" + day;
            
            return [year, month, day].join("-");
        };
        
        // Set default date range
        // Only set if both are empty to avoid overriding user selection
        if (!$("#date_from").val() && !$("#date_to").val()) {
            $("#date_from").val(formatDate(firstDay));
            $("#date_to").val(formatDate(lastDay));
        }
    }
    
    // Create attendance chart
    var ctx = document.getElementById("attendanceChart").getContext("2d");
    var attendanceChart = new Chart(ctx, {
        type: "bar",
        data: {
            labels: ' . json_encode($chart_labels) . ',
            datasets: [
                {
                    label: "Attended",
                    data: ' . json_encode($chart_attendance) . ',
                    backgroundColor: "rgba(75, 192, 192, 0.7)",
                    borderColor: "rgba(75, 192, 192, 1)",
                    borderWidth: 1
                },
                {
                    label: "Total Sessions",
                    data: ' . json_encode($chart_total) . ',
                    backgroundColor: "rgba(54, 162, 235, 0.5)",
                    borderColor: "rgba(54, 162, 235, 1)",
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
});
</script>
';
?>

<!-- Custom CSS -->
<style>
.method-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.attendance-method {
    padding: 15px;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.attendance-method:hover {
    background-color: rgba(0, 0, 0, 0.03);
}
</style>