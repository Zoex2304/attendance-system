<!-- Path: application/views/teacher/attendance/create_session.php -->
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Create Attendance Session</h6>
                    <?php if (!empty($schedule_id)): ?>
                        <span class="badge bg-info">Creating from schedule</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if(validation_errors()): ?>
                    <div class="alert alert-danger">
                        <?php echo validation_errors(); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php echo form_open('teacher/attendance/create_session', ['class' => 'form']); ?>
                    
                    <!-- Hidden Schedule ID if creating from a schedule -->
                    <?php if (!empty($schedule_id)): ?>
                        <input type="hidden" name="schedule_id" value="<?php echo $schedule_id; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group row">
                        <label for="course_id" class="col-sm-3 col-form-label">Course <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <?php echo form_dropdown('course_id', $course_options, set_value('course_id', isset($pre_filled['course_id']) ? $pre_filled['course_id'] : ''), ['class' => 'form-control', 'required' => 'required', (!empty($schedule_id) ? 'readonly' : '')]); ?>
                            <small class="form-text text-muted">Select the course for this attendance session.</small>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="session_name" class="col-sm-3 col-form-label">Session Name <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <?php echo form_input(['name' => 'session_name', 'id' => 'session_name', 'class' => 'form-control', 'placeholder' => 'e.g., Lecture 1, Lab Session 2', 'value' => set_value('session_name', isset($pre_filled['session_name']) ? $pre_filled['session_name'] : ''), 'required' => 'required']); ?>
                            <small class="form-text text-muted">A descriptive name for the session.</small>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="session_date" class="col-sm-3 col-form-label">Session Date <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <?php echo form_input(['type' => 'date', 'name' => 'session_date', 'id' => 'session_date', 'class' => 'form-control', 'value' => set_value('session_date', isset($pre_filled['session_date']) ? $pre_filled['session_date'] : date('Y-m-d')), 'required' => 'required']); ?>
                            <small class="form-text text-muted">The date of the session.</small>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="start_time" class="col-sm-3 col-form-label">Start Time <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <?php echo form_input(['type' => 'time', 'name' => 'start_time', 'id' => 'start_time', 'class' => 'form-control', 'value' => set_value('start_time', isset($pre_filled['start_time']) ? $pre_filled['start_time'] : ''), 'required' => 'required']); ?>
                            <small class="form-text text-muted">The start time of the session.</small>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label for="end_time" class="col-sm-3 col-form-label">End Time <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <?php echo form_input(['type' => 'time', 'name' => 'end_time', 'id' => 'end_time', 'class' => 'form-control', 'value' => set_value('end_time', isset($pre_filled['end_time']) ? $pre_filled['end_time'] : ''), 'required' => 'required']); ?>
                            <small class="form-text text-muted">The end time of the session.</small>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <div class="col-sm-3">Active Status</div>
                        <div class="col-sm-9">
                            <div class="custom-control custom-switch">
                                <?php echo form_checkbox([
                                    'name' => 'is_active', 
                                    'id' => 'is_active', 
                                    'class' => 'custom-control-input', 
                                    'value' => '1', 
                                    'checked' => set_value('is_active', isset($pre_filled['is_active']) ? $pre_filled['is_active'] : 1)
                                ]); ?>
                                <label class="custom-control-label" for="is_active">Activate immediately</label>
                            </div>
                            <small class="form-text text-muted">If active, students can record their attendance for this session.</small>
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <div class="col-sm-9 offset-sm-3">
                            <button type="submit" class="btn btn-primary">Create Session</button>
                            <a href="<?php echo site_url('teacher/attendance'); ?>" class="btn btn-secondary">Cancel</a>
                        </div>
                    </div>
                    
                    <?php echo form_close(); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // If this is a session from a schedule, disable course selection
    <?php if (!empty($schedule_id)): ?>
    document.getElementById('course_id').setAttribute('disabled', 'disabled');
    <?php endif; ?>
});
</script>