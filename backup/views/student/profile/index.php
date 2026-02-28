<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\profile\index.php -->
<div class="row">
    <div class="col-md-4 mb-4">
        <!-- Profile Information Card -->
        <div class="card">
            <div class="card-body text-center">
                <div class="profile-avatar mb-3">
                    <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="Student Profile" class="rounded-circle" style="width: 100px; height: 100px; object-fit: cover; border: 3px solid #eaeaea;">
                </div>
                <style>
                    .profile-avatar img {
                        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                        transition: all 0.3s ease;
                    }
                    .profile-avatar img:hover {
                        transform: scale(1.05);
                    }
                </style>
                <h4><?= $student->full_name ?></h4>
                <p class="text-muted mb-1"><?= $student->nim ?></p>
                <?php 
                // Ambil nama program dengan aman jika program_id tersedia
                $program_name = '';
                if (!empty($student->program_id)) {
                    // Load program model jika diperlukan
                    $CI =& get_instance();
                    if (!isset($CI->Program_model)) {
                        $CI->load->model('Program_model');
                    }
                    $program = $CI->Program_model->get($student->program_id);
                    if ($program) {
                        $program_name = $program->name;
                    }
                }
                ?>
                <p class="text-muted mb-3"><?= $program_name ?></p>
                <div class="d-grid gap-2">
                    <a href="<?= base_url('student/profile/change_password') ?>" class="btn btn-outline-primary">
                        <i class="fas fa-key me-2"></i> Change Password
                    </a>
                    <a href="<?= base_url('student/profile/preferences') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-cog me-2"></i> Preferences
                    </a>
                </div>
            </div>
        </div>

        <!-- User Information Card -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Account Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="small text-muted">Username</label>
                    <div class="fw-semibold"><?= $this->session->userdata('username') ?></div>
                </div>
                <div class="mb-3">
                    <label class="small text-muted">Email</label>
                    <div class="fw-semibold"><?= $this->session->userdata('email') ?></div>
                </div>
                <div class="mb-3">
                    <label class="small text-muted">Account Status</label>
                    <div>
                        <span class="badge bg-success">Active</span>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="small text-muted">Member Since</label>
                    <div class="fw-semibold"><?= isset($user->created_at) ? date('d F Y', strtotime($user->created_at)) : 'N/A' ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <!-- Profile Edit Form Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Edit Profile</h5>
            </div>
            <div class="card-body">
                <?= form_open(current_url(), ['class' => 'needs-validation', 'novalidate' => true]) ?>
                
                <div class="row">
                    <div class="col-lg-12 mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('full_name') ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= set_value('full_name', $student->full_name) ?>" required>
                        <div class="invalid-feedback"><?= form_error('full_name') ?: 'Please enter your full name.' ?></div>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                        <select class="form-select <?= form_error('gender') ? 'is-invalid' : '' ?>" id="gender" name="gender" required>
                            <option value="">-- Select Gender --</option>
                            <option value="male" <?= set_select('gender', 'male', $student->gender === 'male') ?>>Male</option>
                            <option value="female" <?= set_select('gender', 'female', $student->gender === 'female') ?>>Female</option>
                            <option value="other" <?= set_select('gender', 'other', $student->gender === 'other') ?>>Other</option>
                        </select>
                        <div class="invalid-feedback"><?= form_error('gender') ?: 'Please select your gender.' ?></div>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <label for="phone_number" class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('phone_number') ? 'is-invalid' : '' ?>" id="phone_number" name="phone_number" value="<?= set_value('phone_number', $student->phone_number) ?>" required>
                        <div class="invalid-feedback"><?= form_error('phone_number') ?: 'Please enter your phone number.' ?></div>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <label for="current_school" class="form-label">Current School <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('current_school') ? 'is-invalid' : '' ?>" id="current_school" name="current_school" value="<?= set_value('current_school', $student->current_school) ?>" required>
                        <div class="invalid-feedback"><?= form_error('current_school') ?: 'Please enter your current school.' ?></div>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <label for="previous_school" class="form-label">Previous School <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('previous_school') ? 'is-invalid' : '' ?>" id="previous_school" name="previous_school" value="<?= set_value('previous_school', $student->previous_school) ?>" required>
                        <div class="invalid-feedback"><?= form_error('previous_school') ?: 'Please enter your previous school.' ?></div>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <label for="enrollment_year" class="form-label">Enrollment Year</label>
                        <input type="text" class="form-control" id="enrollment_year" value="<?= $student->enrollment_year ?>" readonly>
                        <small class="text-muted">Enrollment year cannot be changed</small>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <label for="program" class="form-label">Program</label>
                        <?php 
                        // Ambil nama program dengan aman jika program_id tersedia
                        $program_name = 'Unknown Program';
                        if (!empty($student->program_id)) {
                            // Load program model jika diperlukan
                            $CI =& get_instance();
                            if (!isset($CI->Program_model)) {
                                $CI->load->model('Program_model');
                            }
                            $program = $CI->Program_model->get($student->program_id);
                            if ($program) {
                                $program_name = $program->name;
                            }
                        }
                        ?>
                        <input type="text" class="form-control" id="program" value="<?= $program_name ?>" readonly>
                        <small class="text-muted">Program cannot be changed</small>
                    </div>
                </div>

                <hr>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>

                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>