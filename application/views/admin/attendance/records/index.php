<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<style>
    /* FIX untuk Dropdown DataTables yang dempet */
    div.dataTables_wrapper div.dataTables_length select {
        padding-right: 25px !important;
    }
    /* Style untuk checkbox di header tabel */
    #selectAll {
        cursor: pointer;
    }
</style>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Attendance Records</h1>
        <div>
            <button id="bulkDeleteBtn" class="btn btn-danger shadow-sm me-2" style="display: none;">
                <i class="fas fa-trash fa-sm text-white-50"></i> Delete Selected
            </button>
            <!-- [MODIFIED] Tombol Reload Ditambahkan -->
            <button id="reloadTableBtn" class="btn btn-secondary shadow-sm me-2">
                <i class="fas fa-sync-alt fa-sm"></i> Reload Data
            </button>
            <button id="addRecordBtn" class="btn btn-primary shadow-sm">
                <i class="fas fa-plus fa-sm text-white-50"></i> Add New Record
            </button>
        </div>
    </div>

    <!-- Attendance Records Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Attendance List</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="attendanceTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th style="width: 20px;"><input type="checkbox" id="selectAll"></th>
                            <th>Date</th>
                            <th>Student Name</th>
                            <th>NIM</th>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Status</th>
                            <th>Method</th>
                            <th style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Record Modal -->
<div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="recordForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="recordModalLabel">Add New Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="attendance_id" id="attendance_id">
                    <div id="form-errors" class="alert alert-danger" style="display:none;"></div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="student_id" class="form-label">Student</label>
                            <select class="form-select" id="student_id" name="student_id" required>
                                <option value="">-- Select Student --</option>
                                <?php foreach($students_options as $id => $name): ?>
                                    <option value="<?= htmlspecialchars($id); ?>"><?= htmlspecialchars($name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="schedule_id" class="form-label">Course Schedule</label>
                            <select class="form-select" id="schedule_id" name="schedule_id" required>
                                <option value="">-- Select Schedule --</option>
                                <?php foreach($schedules_options as $id => $name): ?>
                                    <option value="<?= htmlspecialchars($id); ?>"><?= htmlspecialchars($name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="attendance_time" class="form-label">Attendance Time</label>
                            <input type="datetime-local" class="form-control" id="attendance_time" name="attendance_time" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="present">Present</option>
                                <option value="late">Late</option>
                                <option value="absent">Absent</option>
                                <option value="excused">Excused</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="attendance_method" class="form-label">Attendance Method</label>
                        <select class="form-select" id="attendance_method" name="attendance_method" required>
                            <option value="qr_scan">QR Scan</option>
                            <option value="manual_entry">Manual Entry</option>
                            <option value="face_recognition">Face Recognition</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Record Modal -->
<div class="modal fade" id="viewRecordModal" tabindex="-1" aria-labelledby="viewRecordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRecordModalLabel">Attendance Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="view-content">
                    <!-- Details will be loaded here via AJAX -->
                    <div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Loading...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="deleteModalBody">
                Are you sure you want to delete this record? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Load jQuery, Bootstrap, and DataTables -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<script>
$(document).ready(function() {
    // --- DATATABLE INITIALIZATION ---
    var table = $('#attendanceTable').DataTable({
        "processing": true,
        "serverSide": true,
        "order": [],
        "ajax": {
            "url": "<?= base_url('admin/attendancee/get_records_ajax') ?>",
            "type": "POST"
        },
        "columnDefs": [{
            "targets": [0, 8], // Targets the first (checkbox) and last (actions) column
            "orderable": false,
        }],
        "language": {
            "processing": '<i class="fa fa-spinner fa-spin fa-2x fa-fw"></i><span class="sr-only">Loading...</span>'
        }
    });

    // --- [NEW] RELOAD BUTTON LOGIC ---
    $('#reloadTableBtn').on('click', function() {
        table.ajax.reload(null, false); // 'false' preserves the current page
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Data reloaded successfully!',
            showConfirmButton: false,
            timer: 1500
        });
    });

    // --- BULK ACTION & CHECKBOX LOGIC ---
    $('#selectAll').on('click', function() {
        $('.row-checkbox').prop('checked', this.checked);
        toggleBulkDeleteBtn();
    });

    $('#attendanceTable tbody').on('change', '.row-checkbox', function() {
        if ($('.row-checkbox:checked').length == $('.row-checkbox').length) {
            $('#selectAll').prop('checked', true);
        } else {
            $('#selectAll').prop('checked', false);
        }
        toggleBulkDeleteBtn();
    });
    
    table.on('draw', function() {
        // Uncheck "select all" on table redraw
        $('#selectAll').prop('checked', false);
        toggleBulkDeleteBtn();
    });

    function toggleBulkDeleteBtn() {
        if ($('.row-checkbox:checked').length > 0) {
            $('#bulkDeleteBtn').show();
        } else {
            $('#bulkDeleteBtn').hide();
        }
    }

    // --- MODAL & FORM HANDLING ---

    // Show Add Record Modal
    $('#addRecordBtn').on('click', function() {
        $('#recordForm')[0].reset();
        $('#attendance_id').val('');
        $('#recordModalLabel').text('Add New Attendance Record');
        $('#form-errors').hide();
        $('#recordModal').modal('show');
    });

    // Show Edit Record Modal
    $('#attendanceTable tbody').on('click', '.editBtn', function() {
        var record_id = $(this).data('id');
        $('#recordForm')[0].reset();
        $('#form-errors').hide();

        $.ajax({
            url: '<?= base_url('admin/attendancee/get_record_details/') ?>' + record_id,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    var record = response.record;
                    $('#recordModalLabel').text('Edit Attendance Record');
                    $('#attendance_id').val(record.id);
                    $('#student_id').val(record.student_id);
                    $('#schedule_id').val(record.schedule_id);
                    // Format datetime-local correctly (YYYY-MM-DDTHH:mm)
                    $('#attendance_time').val(record.attendance_time.replace(" ", "T"));
                    $('#status').val(record.status);
                    $('#attendance_method').val(record.attendance_method);
                    $('#recordModal').modal('show');
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            }
        });
    });

    // Show View Record Modal
    $('#attendanceTable tbody').on('click', '.viewBtn', function() {
        var record_id = $(this).data('id');
        $('#view-content').html('<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Loading...</div>');
        $('#viewRecordModal').modal('show');

        $.ajax({
            url: '<?= base_url('admin/attendancee/get_view_details/') ?>' + record_id,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    var record = response.record;
                    var detailsHtml = `
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Student:</strong> ${record.student_name} (${record.nim})</p>
                                <p><strong>Course:</strong> ${record.course_name} (${record.course_code})</p>
                                <p><strong>Teacher:</strong> ${record.teacher_name}</p>
                                <p><strong>Schedule:</strong> ${record.day_of_week}, ${record.start_time} - ${record.end_time}</p>
                                <p><strong>Academic Period:</strong> ${record.academic_year} / Semester ${record.semester}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Attendance Time:</strong> ${new Date(record.attendance_time).toLocaleString()}</p>
                                <p><strong>Status:</strong> <span class="badge bg-${getStatusColor(record.attendance_status)}">${record.attendance_status}</span></p>
                                <p><strong>Method:</strong> ${record.attendance_method}</p>
                                <p><strong>Room:</strong> ${record.full_room_location || 'N/A'}</p>
                                <p><strong>Recorded At:</strong> ${new Date(record.attendance_created_at).toLocaleString()}</p>
                            </div>
                        </div>
                    `;
                    $('#view-content').html(detailsHtml);
                } else {
                    $('#view-content').html('<p class="text-danger">Could not load details.</p>');
                    Swal.fire('Error', response.message, 'error');
                }
            }
        });
    });

    function getStatusColor(status) {
        switch(status) {
            case 'present': return 'success';
            case 'late': return 'warning';
            case 'absent': return 'danger';
            case 'excused': return 'info';
            default: return 'secondary';
        }
    }

    // Handle form submission for Add/Edit
    $('#recordForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url('admin/attendancee/save_record') ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#recordModal').modal('hide');
                    table.ajax.reload(null, false); // Reload DataTable without resetting page
                    Swal.fire('Success', response.message, 'success');
                } else {
                    $('#form-errors').html(response.errors || response.message).show();
                }
            },
            error: function() {
                 $('#form-errors').html('An unexpected error occurred.').show();
            }
        });
    });

    // --- DELETE LOGIC ---
    var id_to_delete;
    var ids_to_delete = [];

    // Single Delete
    $('#attendanceTable tbody').on('click', '.deleteBtn', function() {
        id_to_delete = $(this).data('id');
        ids_to_delete = []; // Clear bulk delete array
        $('#deleteModalLabel').text('Confirm Deletion');
        $('#deleteModalBody').text('Are you sure you want to delete this record? This action cannot be undone.');
        $('#deleteModal').modal('show');
    });

    // Bulk Delete
    $('#bulkDeleteBtn').on('click', function() {
        ids_to_delete = [];
        $('.row-checkbox:checked').each(function() {
            ids_to_delete.push($(this).val());
        });
        
        if (ids_to_delete.length > 0) {
            id_to_delete = null; // Clear single delete id
            $('#deleteModalLabel').text('Confirm Bulk Deletion');
            $('#deleteModalBody').text(`Are you sure you want to delete ${ids_to_delete.length} selected records? This action cannot be undone.`);
            $('#deleteModal').modal('show');
        } else {
            Swal.fire('No Selection', 'Please select records to delete.', 'info');
        }
    });

    // Confirm Delete button in Modal
    $('#confirmDeleteBtn').on('click', function() {
        var url, data;
        
        if (ids_to_delete.length > 0) {
            // Bulk delete
            url = '<?= base_url('admin/attendancee/bulk_delete') ?>';
            data = { ids: ids_to_delete };
        } else {
            // Single delete
            url = '<?= base_url('admin/attendancee/delete_record') ?>';
            data = { id: id_to_delete };
        }

        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function(response) {
                $('#deleteModal').modal('hide');
                if (response.status == 'success') {
                    table.ajax.reload(null, false);
                    Swal.fire('Deleted!', response.message, 'success');
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
                // Clear delete arrays
                id_to_delete = null;
                ids_to_delete = [];
                toggleBulkDeleteBtn();
            }
        });
    });
});
</script>
