<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\attendance\history.php -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Attendance History</h5>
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
                
                <!-- Results -->
                <?php if (empty($records)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No attendance records found for the selected filters.</p>
                        <p>Try changing your filter criteria or check back after attending more sessions.</p>
                    </div>
                <?php else: ?>
                    <div class="attendance-history">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Course</th>
                                        <th>Session</th>
                                        <th>Time</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($records as $record): ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($record->session_date)) ?></td>
                                            <td>
                                                <span class="fw-medium"><?= $record->course_name ?></span><br>
                                                <small class="text-muted"><?= $record->course_code ?></small>
                                            </td>
                                            <td><?= $record->session_name ?></td>
                                            <td>
                                                <span><?= date('H:i', strtotime($record->attendance_time)) ?></span><br>
                                                <small class="text-muted">
                                                    Session: <?= date('H:i', strtotime($record->start_time)) ?> - <?= date('H:i', strtotime($record->end_time)) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php
                                                $method_badge = '';
                                                switch ($record->attendance_method) {
                                                    case 'qr_code':
                                                        $method_badge = '<span class="badge bg-success"><i class="fas fa-qrcode me-1"></i> QR Code</span>';
                                                        break;
                                                    case 'random_code':
                                                        $method_badge = '<span class="badge bg-info"><i class="fas fa-keyboard me-1"></i> Code Entry</span>';
                                                        break;
                                                    case 'nim_input':
                                                        $method_badge = '<span class="badge bg-warning"><i class="fas fa-user-check me-1"></i> Manual</span>';
                                                        break;
                                                    default:
                                                        $method_badge = '<span class="badge bg-secondary"><i class="fas fa-check me-1"></i> Other</span>';
                                                        break;
                                                }
                                                echo $method_badge;
                                                ?>
                                            </td>
                                            <td>
                                                <?php
                                                // Check if attendance was on time
                                                $attendance_time = strtotime($record->attendance_time);
                                                $start_time = strtotime($record->start_time);
                                                $end_time = strtotime($record->end_time);
                                                $grace_period = 15 * 60; // 15 minutes grace period
                                                
                                                if ($attendance_time <= ($start_time + $grace_period)) {
                                                    echo '<span class="badge bg-success">On Time</span>';
                                                } elseif ($attendance_time <= $end_time) {
                                                    echo '<span class="badge bg-warning">Late</span>';
                                                } else {
                                                    echo '<span class="badge bg-danger">After Class</span>';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($pagination['total_pages'] > 1): ?>
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <div>
                                    <p class="text-muted mb-0">Showing <?= ($pagination['page'] - 1) * $pagination['limit'] + 1 ?> to <?= min($pagination['page'] * $pagination['limit'], $total) ?> of <?= $total ?> records</p>
                                </div>
                                
                                <nav aria-label="Page navigation">
                                    <ul class="pagination">
                                        <!-- Previous page link -->
                                        <?php if ($pagination['page'] > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="<?= site_url('student/attendance/history?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
                                                    <span aria-hidden="true">&laquo;</span>
                                                </a>
                                            </li>
                                        <?php else: ?>
                                            <li class="page-item disabled">
                                                <a class="page-link" href="#" aria-label="Previous">
                                                    <span aria-hidden="true">&laquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <!-- Page number links -->
                                        <?php
                                        $start_page = max(1, $pagination['page'] - 2);
                                        $end_page = min($pagination['total_pages'], $pagination['page'] + 2);
                                        
                                        for ($i = $start_page; $i <= $end_page; $i++):
                                        ?>
                                            <li class="page-item <?= ($i == $pagination['page']) ? 'active' : '' ?>">
                                                <a class="page-link" href="<?= site_url('student/attendance/history?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <!-- Next page link -->
                                        <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="<?= site_url('student/attendance/history?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                        <?php else: ?>
                                            <li class="page-item disabled">
                                                <a class="page-link" href="#" aria-label="Next">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Date filter handling script -->
<?php
$footer_scripts = '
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
});
</script>
';
?>