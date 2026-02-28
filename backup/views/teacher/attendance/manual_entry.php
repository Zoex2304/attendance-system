<!-- Path: application/views/teacher/attendance/manual_entry.php -->
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Manual Attendance Entry</h6>
                </div>
                <div class="card-body">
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
                    
                    <!-- Course Selection Step -->
                    <?php echo form_open('teacher/attendance/manual_entry', ['method' => 'get', 'class' => 'mb-4']); ?>
                    <div class="form-group row">
                        <label for="course_id" class="col-sm-3 col-form-label">Select Course <span class="text-danger">*</span></label>
                        <div class="col-sm-6">
                            <?php echo form_dropdown('course_id', $course_options, $selected_course, ['class' => 'form-control', 'required' => 'required', 'onchange' => 'this.form.submit()']); ?>
                            <small class="form-text text-muted">First, select a course to view its active sessions.</small>
                        </div>
                        <div class="col-sm-3">
                            <button type="submit" class="btn btn-primary">View Sessions</button>
                        </div>
                    </div>
                    <?php echo form_close(); ?>
                    
                    <?php if ($selected_course): ?>
                        <?php if (!empty($session_options) && count($session_options) > 1): ?>
                            <!-- Student NIM Input Step -->
                            <?php echo form_open('teacher/attendance/manual_entry', ['method' => 'post', 'class' => 'form']); ?>
                            <input type="hidden" name="step" value="2">
                            <input type="hidden" name="course_id" value="<?php echo $selected_course; ?>">
                            
                            <div class="form-group row">
                                <label for="session_id" class="col-sm-3 col-form-label">Select Session <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <?php echo form_dropdown('session_id', $session_options, set_value('session_id'), ['class' => 'form-control', 'required' => 'required']); ?>
                                    <small class="form-text text-muted">Select the active session to record attendance for.</small>
                                </div>
                            </div>
                            
                            <div class="form-group row">
                                <label for="student_nim" class="col-sm-3 col-form-label">Student NIM <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <?php echo form_input(['name' => 'student_nim', 'id' => 'student_nim', 'class' => 'form-control', 'placeholder' => 'Enter student NIM', 'value' => set_value('student_nim'), 'required' => 'required', 'autofocus' => 'autofocus']); ?>
                                    <small class="form-text text-muted">Enter the student's ID number (NIM).</small>
                                </div>
                            </div>
                            
                            <?php if(validation_errors()): ?>
                            <div class="alert alert-danger">
                                <?php echo validation_errors(); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group row">
                                <div class="col-sm-9 offset-sm-3">
                                    <button type="submit" class="btn btn-success">Record Attendance</button>
                                    <a href="<?php echo site_url('teacher/attendance'); ?>" class="btn btn-secondary">Cancel</a>
                                </div>
                            </div>
                            <?php echo form_close(); ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No active sessions found for the selected course. Please activate a session first.
                            </div>
                            <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="btn btn-primary">
                                <i class="fas fa-plus-circle"></i> Create New Session
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-focus the NIM input field if present
    const nimInput = document.getElementById('student_nim');
    if (nimInput) {
        nimInput.focus();
    }
    
    // Optionally, add code to verify NIM before submission
    const form = document.querySelector('form[method="post"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            const nim = document.getElementById('student_nim').value.trim();
            if (nim.length < 5) { // Basic validation, adjust as needed
                e.preventDefault();
                alert('Please enter a valid NIM');
            }
        });
    }
});
</script>