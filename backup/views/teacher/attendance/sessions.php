<!-- Path: application/views/teacher/attendance/sessions.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Attendance Sessions</h1>
        <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Create New Session
        </a>
    </div>

    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('success'); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('error'); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Sessions</h6>
        </div>
        <div class="card-body">
            <?php echo form_open('teacher/attendance/sessions', ['method' => 'get']); ?>
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="course_id">Course</label>
                    <?php echo form_dropdown('course_id', $course_options, $filters['course_id'] ?? '', ['class' => 'form-control', 'id' => 'course_id']); ?>
                </div>
                <div class="form-group col-md-3">
                    <label for="date_from">From Date</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $filters['date_from'] ?? ''; ?>">
                </div>
                <div class="form-group col-md-3">
                    <label for="date_to">To Date</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $filters['date_to'] ?? ''; ?>">
                </div>
                <div class="form-group col-md-3">
                    <label for="is_active">Status</label>
                    <select class="form-control" id="is_active" name="is_active">
                        <option value="">All Status</option>
                        <option value="1" <?php echo (isset($filters['is_active']) && $filters['is_active'] === '1') ? 'selected' : ''; ?>>Active</option>
                        <option value="0" <?php echo (isset($filters['is_active']) && $filters['is_active'] === '0') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="<?php echo site_url('teacher/attendance/sessions'); ?>" class="btn btn-secondary">Reset</a>
                </div>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>

    <!-- Sessions Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Attendance Sessions</h6>
        </div>
        <div class="card-body">
            <?php if (empty($sessions)): ?>
                <div class="alert alert-info">
                    No attendance sessions found. <a href="<?php echo site_url('teacher/attendance/create_session'); ?>">Create a new session</a>.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Session Name</th>
                                <th>Course</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Attendance</th>
                                <th width="200">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $session): ?>
                                <tr>
                                    <td><?php echo $session->session_name; ?></td>
                                    <td><?php echo $session->course_name; ?> (<?php echo $session->course_code; ?>)</td>
                                    <td><?php echo date('d M Y', strtotime($session->session_date)); ?></td>
                                    <td><?php echo date('H:i', strtotime($session->start_time)); ?> - <?php echo date('H:i', strtotime($session->end_time)); ?></td>
                                    <td>
                                        <?php if ($session->is_active): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?php echo $session->attendance_count; ?> students</span>
                                    </td>
                                    <td>
                                        <a href="<?php echo site_url('teacher/attendance/session_details/' . $session->id); ?>" class="btn btn-info btn-sm" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <?php if ($session->is_active): ?>
                                            <a href="<?php echo site_url('teacher/attendance/toggle_session_status/' . $session->id); ?>" class="btn btn-warning btn-sm" title="Deactivate Session">
                                                <i class="fas fa-times-circle"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?php echo site_url('teacher/attendance/toggle_session_status/' . $session->id); ?>" class="btn btn-success btn-sm" title="Activate Session">
                                                <i class="fas fa-check-circle"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($session->is_active): ?>
                                            <a href="<?php echo site_url('teacher/attendance/generate_qr'); ?>?session_id=<?php echo $session->id; ?>" class="btn btn-primary btn-sm" title="Generate QR Code">
                                                <i class="fas fa-qrcode"></i>
                                            </a>
                                        <?php endif; ?>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-secondary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="<?php echo site_url('teacher/attendance/export_csv/' . $session->id); ?>">
                                                    <i class="fas fa-file-csv fa-fw"></i> Export CSV
                                                </a>
                                                <a class="dropdown-item" href="<?php echo site_url('teacher/attendance/export_pdf/' . $session->id); ?>">
                                                    <i class="fas fa-file-pdf fa-fw"></i> Export PDF
                                                </a>
                                                <a class="dropdown-item" href="<?php echo site_url('teacher/attendance/download_qr/' . $session->id); ?>">
                                                    <i class="fas fa-download fa-fw"></i> Download QR
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <p>Showing <?php echo ($pagination['page'] - 1) * $pagination['limit'] + 1; ?> to
                                <?php echo min($pagination['page'] * $pagination['limit'], $pagination['total_records']); ?> of
                                <?php echo $pagination['total_records']; ?> sessions</p>
                        </div>
                        <div class="col-md-6">
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-end">
                                    <?php if ($pagination['page'] > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="<?php echo site_url('teacher/attendance/sessions?page=1' . '&' . http_build_query(array_filter($filters))); ?>">First</a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="<?php echo site_url('teacher/attendance/sessions?page=' . ($pagination['page'] - 1) . '&' . http_build_query(array_filter($filters))); ?>">Previous</a>
                                        </li>
                                    <?php endif; ?>

                                    <?php for ($i = max(1, $pagination['page'] - 2); $i <= min($pagination['total_pages'], $pagination['page'] + 2); $i++): ?>
                                        <li class="page-item <?php echo ($pagination['page'] == $i) ? 'active' : ''; ?>">
                                            <a class="page-link" href="<?php echo site_url('teacher/attendance/sessions?page=' . $i . '&' . http_build_query(array_filter($filters))); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="<?php echo site_url('teacher/attendance/sessions?page=' . ($pagination['page'] + 1) . '&' . http_build_query(array_filter($filters))); ?>">Next</a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="<?php echo site_url('teacher/attendance/sessions?page=' . $pagination['total_pages'] . '&' . http_build_query(array_filter($filters))); ?>">Last</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>