<style>
    /* * FIX untuk Dropdown DataTables yang dempet di template SB Admin 2.
     * Memberikan padding di sebelah kanan agar ada ruang untuk ikon panah.
     */
    div.dataTables_wrapper div.dataTables_length select {
        padding-right: 25px !important;
    }
    
    /* Styling untuk toggle switch */
    .form-switch .form-check-input {
        cursor: pointer;
        width: 3.5em; /* Membuat toggle lebih lebar */
        height: 1.75em; /* Membuat toggle lebih tinggi */
    }
    
    /* Styling untuk tombol delete di dalam modal */
    .action-cell {
        display: flex;
        align-items: center;
        justify-content: space-around;
    }

    /* Animasi fade-out untuk baris tabel */
    .row-fade-out {
        transition: opacity 0.5s ease-out;
        opacity: 0;
    }
</style>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Teachers</h1>
        <button id="addTeacherBtn" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Add New Teacher
        </button>
    </div>

    <!-- Teachers Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Teachers List</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="teachersTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>NIG</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Specialization</th>
                            <th>Courses</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Teacher Modal -->
<div class="modal fade" id="teacherModal" tabindex="-1" aria-labelledby="teacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="teacherForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="teacherModalLabel">Add New Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="teacher_id" id="teacher_id">
                    <div id="form-errors" class="alert alert-danger" style="display:none;"></div>
                    
                    <div class="mb-3" id="user_id_wrapper">
                        <label for="user_id" class="form-label">User Account</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">-- Select User --</option>
                            <?php foreach($users_options as $id => $username): ?>
                                <option value="<?= $id; ?>"><?= $username; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Select a user account to link to this teacher profile.</small>
                    </div>
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender" required>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="qualification" class="form-label">Qualification</label>
                            <input type="text" class="form-control" id="qualification" name="qualification" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="experience_years" class="form-label">Experience (Years)</label>
                            <input type="number" class="form-control" id="experience_years" name="experience_years" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="specialization" class="form-label">Specialization</label>
                        <input type="text" class="form-control" id="specialization" name="specialization" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Teacher Modal -->
<div class="modal fade" id="viewTeacherModal" tabindex="-1" aria-labelledby="viewTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewTeacherModalLabel">Teacher Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Full Name:</strong> <span id="view_full_name"></span></p>
                        <p><strong>NIG:</strong> <span id="view_nig"></span></p>
                        <p><strong>Email:</strong> <span id="view_email"></span></p>
                        <p><strong>Phone:</strong> <span id="view_phone_number"></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Gender:</strong> <span id="view_gender"></span></p>
                        <p><strong>Qualification:</strong> <span id="view_qualification"></span></p>
                        <p><strong>Experience:</strong> <span id="view_experience_years"></span> years</p>
                        <p><strong>Specialization:</strong> <span id="view_specialization"></span></p>
                        <p><strong>Account Status:</strong> <span id="view_status"></span></p>
                    </div>
                </div>
                <hr>
                <h6 class="font-weight-bold text-primary">Assigned Courses</h6>
                <div id="view_courses_list" class="table-responsive"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Course Modal -->
<div class="modal fade" id="assignCourseModal" tabindex="-1" aria-labelledby="assignCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="assignCourseForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignCourseModalLabel">Assign Course</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="teacher_id" id="assign_teacher_id">
                    <div id="assign-form-errors" class="alert alert-danger" style="display:none;"></div>
                    <p>Assigning course to: <strong id="assign_teacher_name"></strong></p>
                    
                    <div class="mb-3">
                        <label for="assign_course_id" class="form-label">Course</label>
                        <?php echo form_dropdown('course_id', $courses_options, '', 'class="form-select" id="assign_course_id" required'); ?>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="assign_academic_year" class="form-label">Academic Year</label>
                            <select class="form-select" id="assign_academic_year" name="academic_year" required>
                                <option value="<?= $current_academic_year; ?>"><?= $current_academic_year; ?></option>
                                <?php foreach($academic_years as $year): if($year != $current_academic_year): ?>
                                    <option value="<?= $year; ?>"><?= $year; ?></option>
                                <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="assign_semester" class="form-label">Semester</label>
                            <select class="form-select" id="assign_semester" name="semester" required>
                                <option value="1" <?= $current_semester == '1' ? 'selected' : '' ?>>1</option>
                                <option value="2" <?= $current_semester == '2' ? 'selected' : '' ?>>2</option>
                                <option value="summer" <?= $current_semester == 'summer' ? 'selected' : '' ?>>Summer</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Course</button>
                </div>
            </form>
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
            <div class="modal-body">
                Are you sure you want to delete this teacher's profile? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 5 Bundle JS (termasuk Popper.js) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>

<!-- DataTables JS -->
<script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<!-- DataTables Bootstrap 5 JS -->
<script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable
    var table = $('#teachersTable').DataTable({
        "processing": true,
        "serverSide": true,
        "order": [],
        "ajax": {
            "url": "<?= base_url('admin/teachers/get_teachers_ajax') ?>",
            "type": "POST"
        },
        "columnDefs": [{
            "targets": [0, 4, 5, 6],
            "orderable": false,
        }],
        "language": {
            "processing": '<i class="fa fa-spinner fa-spin fa-2x fa-fw"></i><span class="sr-only">Loading...</span>'
        }
    });

    // Show Add Teacher Modal
    $('#addTeacherBtn').on('click', function() {
        $('#teacherForm')[0].reset();
        $('#teacher_id').val('');
        $('#teacherModalLabel').text('Add New Teacher');
        $('#form-errors').hide();
        $('#user_id_wrapper').show();
        $('#teacherModal').modal('show');
    });

    // Handle form submission for Add/Edit
    $('#teacherForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url('admin/teachers/save') ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#teacherModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(response.message);
                } else {
                    $('#form-errors').html(response.errors || response.message).show();
                }
            }
        });
    });

    // Show Edit Teacher Modal
    $('#teachersTable tbody').on('click', '.editBtn', function() {
        var teacher_id = $(this).data('id');
        $('#teacherForm')[0].reset();
        $('#form-errors').hide();
        $('#user_id_wrapper').hide();

        $.ajax({
            url: '<?= base_url('admin/teachers/get_teacher_details/') ?>' + teacher_id,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    var teacher = response.teacher;
                    $('#teacherModalLabel').text('Edit Teacher - ' + teacher.full_name);
                    $('#teacher_id').val(teacher.id);
                    $('#full_name').val(teacher.full_name);
                    $('#gender').val(teacher.gender);
                    $('#phone_number').val(teacher.phone_number);
                    $('#qualification').val(teacher.qualification);
                    $('#experience_years').val(teacher.experience_years);
                    $('#specialization').val(teacher.specialization);
                    $('#teacherModal').modal('show');
                } else {
                    alert(response.message);
                }
            }
        });
    });

    // Show Assign Course Modal
    $('#teachersTable tbody').on('click', '.assignBtn', function() {
        var teacher_id = $(this).data('id');
        var teacher_name = $(this).data('name');
        $('#assignCourseForm')[0].reset();
        $('#assign-form-errors').hide();
        $('#assign_teacher_id').val(teacher_id);
        $('#assign_teacher_name').text(teacher_name);
        $('#assignCourseModalLabel').text('Assign Course to ' + teacher_name);
        $('#assignCourseModal').modal('show');
    });

    // Handle Assign Course Form Submission
    $('#assignCourseForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url('admin/teachers/assign_course') ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#assignCourseModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(response.message);
                } else {
                    // Display detailed error information
                    let errorMsg = response.message;

                    if (response.error_details) {
                        errorMsg += '\n\nError Details:\n';
                        errorMsg += 'Message: ' + (response.error_details.error_message || 'N/A') + '\n';

                        if (response.error_details.database_error && response.error_details.database_error.message) {
                            errorMsg += 'Database Error: ' + response.error_details.database_error.message + '\n';
                        }

                        console.error('Full error details:', response.error_details);
                    }

                    $('#assign-form-errors').html(errorMsg).show();
                }
            },
            error: function(xhr, status, error) {
                let errorMsg = 'AJAX Error: ' + status + ' - ' + error;
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.error_details) {
                        errorMsg += '\n\nServer Error Details:\n';
                        errorMsg += 'Message: ' + (response.error_details.error_message || 'N/A') + '\n';
                        console.error('Full server error:', response.error_details);
                    }
                } catch (e) {
                    console.error('Raw server response:', xhr.responseText);
                }
                $('#assign-form-errors').html(errorMsg).show();
            }
        });
    });

    // Show View Teacher Modal with improved course assignment management
    $('#teachersTable tbody').on('click', '.viewBtn', function() {
        var teacher_id = $(this).data('id');
        $.ajax({
            url: '<?= base_url('admin/teachers/get_teacher_details/') ?>' + teacher_id,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    var teacher = response.teacher;
                    var courses = response.courses;
                    
                    $('#view_full_name').text(teacher.full_name);
                    $('#view_nig').text(teacher.nig || 'Not Set');
                    $('#view_email').text(teacher.user.email);
                    $('#view_phone_number').text(teacher.phone_number || '-');
                    $('#view_gender').text(teacher.gender);
                    $('#view_qualification').text(teacher.qualification);
                    $('#view_experience_years').text(teacher.experience_years);
                    $('#view_specialization').text(teacher.specialization);
                    $('#view_status').html(teacher.user.is_active == 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>');
                    
                    var coursesHtml = '<table class="table table-sm table-striped"><thead><tr><th>Course</th><th>Code</th><th>Year</th><th>Semester</th><th>Status</th><th style="width: 120px;">Action</th></tr></thead><tbody>';
                    if(courses.length > 0) {
                        courses.forEach(function(course) {
                            let is_checked = course.status === 'active' ? 'checked' : '';
                            let status_badge = course.status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';

                            coursesHtml += `<tr data-assignment-row-id="${course.id}">
                                <td>${course.course_name}</td>
                                <td>${course.course_code}</td>
                                <td>${course.academic_year}</td>
                                <td>${course.semester}</td>
                                <td class="status-cell">${status_badge}</td>
                                <td class="action-cell">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input assignmentStatusToggle" type="checkbox" data-assignment-id="${course.id}" ${is_checked}>
                                    </div>
                                    <button class="btn btn-xs btn-danger deleteAssignmentBtn" data-assignment-id="${course.id}" title="Delete Assignment">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>`;
                        });
                    } else {
                        coursesHtml += '<tr><td colspan="6" class="text-center">No courses assigned.</td></tr>';
                    }
                    coursesHtml += '</tbody></table>';
                    $('#view_courses_list').html(coursesHtml);

                    $('#viewTeacherModal').modal('show');
                } else {
                    alert(response.message);
                }
            }
        });
    });

    // Handle Assignment Status Toggle
    $('#view_courses_list').on('change', '.assignmentStatusToggle', function() {
        var checkbox = $(this);
        var assignment_id = checkbox.data('assignment-id');
        var new_status = checkbox.is(':checked') ? 'active' : 'inactive';

        $.ajax({
            url: '<?= base_url('admin/teachers/toggle_assignment_status') ?>',
            type: 'POST',
            data: { assignment_id: assignment_id, status: new_status },
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    // Update the badge in the same row
                    let new_badge = new_status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
                    checkbox.closest('tr').find('.status-cell').html(new_badge);
                } else {
                    alert('Error: ' + response.message);
                    // Revert the checkbox state on failure
                    checkbox.prop('checked', !checkbox.prop('checked'));
                }
            },
            error: function() {
                alert('An unexpected error occurred. Please try again.');
                checkbox.prop('checked', !checkbox.prop('checked'));
            }
        });
    });

    // Handle Assignment Deletion
    $('#view_courses_list').on('click', '.deleteAssignmentBtn', function() {
        var button = $(this);
        var assignment_id = button.data('assignment-id');

        if (confirm('Are you sure you want to permanently delete this course assignment? This cannot be undone.')) {
            $.ajax({
                url: '<?= base_url('admin/teachers/delete_assignment') ?>',
                type: 'POST',
                data: { assignment_id: assignment_id },
                dataType: 'json',
                success: function(response) {
                    if (response.status == 'success') {
                        // Apply fade-out animation and remove the row
                        var row = button.closest('tr');
                        row.addClass('row-fade-out');
                        setTimeout(function() {
                            row.remove();
                            // Reload main table to update course count
                            table.ajax.reload(null, false);
                        }, 500); // 500ms matches the CSS transition time
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('An unexpected error occurred. Please try again.');
                }
            });
        }
    });

    // Handle Delete
    var teacher_id_to_delete, user_id_to_delete;
    $('#teachersTable tbody').on('click', '.deleteBtn', function() {
        teacher_id_to_delete = $(this).data('id');
        user_id_to_delete = $(this).data('user-id');
        $('#deleteModal').modal('show');
    });

    $('#confirmDeleteBtn').on('click', function() {
        $.ajax({
            url: '<?= base_url('admin/teachers/delete') ?>',
            type: 'POST',
            data: {
                id: teacher_id_to_delete,
                user_id: user_id_to_delete
            },
            dataType: 'json',
            success: function(response) {
                $('#deleteModal').modal('hide');
                table.ajax.reload(null, false);
                alert(response.message);
            }
        });
    });
});
</script>