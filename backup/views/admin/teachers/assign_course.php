<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\teachers\assign_course.php -->
<div class="row">
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Assign Course to Teacher</h5>
                <a href="<?= base_url('admin/teachers/view/' . $teacher->id) ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Teacher
                </a>
            </div>

            <div class="card-body">
                <!-- Teacher Information -->
                <div class="alert alert-info mb-4">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-user-circle fa-3x"></i>
                        </div>
                        <div>
                            <h5 class="alert-heading mb-1"><?= $teacher->full_name ?></h5>
                            <p class="mb-0">
                                <span class="badge bg-primary me-2"><?= $teacher->nig ?></span>
                                <span class="text-muted"><?= $teacher->specialization ?></span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Assign Course Form -->
                <?= form_open('admin/teachers/assign_course/' . $teacher->id, ['class' => 'needs-validation', 'novalidate' => true]) ?>

                <div class="mb-3">
                    <label for="course_id" class="form-label">Course <span class="text-danger">*</span></label>
                    <?= form_dropdown('course_id', $course_options, set_value('course_id'), ['class' => 'form-select' . (form_error('course_id') ? ' is-invalid' : ''), 'id' => 'course_id', 'required' => true]) ?>
                    <div class="invalid-feedback"><?= form_error('course_id') ?: 'Please select a course.' ?></div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="academic_year" class="form-label">Academic Year <span class="text-danger">*</span></label>
                        <?= form_dropdown('academic_year', $academic_years, set_value('academic_year', $current_year), ['class' => 'form-select' . (form_error('academic_year') ? ' is-invalid' : ''), 'id' => 'academic_year', 'required' => true]) ?>
                        <div class="invalid-feedback"><?= form_error('academic_year') ?: 'Please select an academic year.' ?></div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                        <?= form_dropdown('semester', [
                            '' => '-- Select Semester --',
                            '1' => 'First Semester',
                            '2' => 'Second Semester',
                            'summer' => 'Summer Semester'
                        ], set_value('semester', $current_semester), ['class' => 'form-select' . (form_error('semester') ? ' is-invalid' : ''), 'id' => 'semester', 'required' => true]) ?>
                        <div class="invalid-feedback"><?= form_error('semester') ?: 'Please select a semester.' ?></div>
                    </div>
                </div>

                <div class="text-muted mb-4">
                    <small><i class="fas fa-info-circle me-1"></i> Note: You cannot assign the same course to a teacher more than once in the same academic year and semester.</small>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-1"></i> Assign Course
                    </button>
                </div>

                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>

<!-- Form Validation Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Fetch all forms with the 'needs-validation' class
        var forms = document.querySelectorAll('.needs-validation');

        // Loop over them and prevent submission
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                form.classList.add('was-validated');
            }, false);
        });
    });
</script>