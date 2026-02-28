<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\auth\oauth_register.php -->
<div class="card auth-card">
    <div class="card-body">
        <h4 class="card-title text-center mb-4">Complete Registration with <?= ucfirst($provider) ?></h4>
        
        <?php echo form_open('auth/oauth_register', ['class' => 'auth-form']); ?>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="email" value="<?= $profile['email'] ?>" readonly>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?= set_value('full_name', $profile['name'] ?? '') ?>" placeholder="Enter your full name" required>
                </div>
                <?php echo form_error('full_name', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="gender" class="form-label">Gender</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-venus-mars"></i></span>
                    <select class="form-select" id="gender" name="gender" required>
                        <option value="" <?= set_select('gender', '') ?>>Select Gender</option>
                        <option value="male" <?= set_select('gender', 'male') ?>>Male</option>
                        <option value="female" <?= set_select('gender', 'female') ?>>Female</option>
                        <option value="other" <?= set_select('gender', 'other') ?>>Other</option>
                    </select>
                </div>
                <?php echo form_error('gender', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="phone_number" class="form-label">Phone Number</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?= set_value('phone_number') ?>" placeholder="Enter your phone number" required>
                </div>
                <?php echo form_error('phone_number', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="previous_school" class="form-label">Previous School</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-school"></i></span>
                    <select name="previous_school" class="form-select" id="previous_school" required>
                        <option value="">-- Select Previous School --</option>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?= $school['sekolah'] ?>" <?= set_select('previous_school', $school['sekolah']) ?>><?= $school['sekolah'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php echo form_error('previous_school', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="current_school" class="form-label">Current School</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-school"></i></span>
                    <input type="text" class="form-control" id="current_school" name="current_school" value="<?= set_value('current_school') ?>" placeholder="Enter your current school" required>
                </div>
                <?php echo form_error('current_school', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="enrollment_year" class="form-label">Enrollment Year</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                    <select class="form-select" id="enrollment_year" name="enrollment_year" required>
                        <option value="" <?= set_select('enrollment_year', '') ?>>Select Year</option>
                        <?php 
                        $current_year = date('Y');
                        for ($year = $current_year; $year >= $current_year - 6; $year--) {
                            echo '<option value="' . $year . '" ' . set_select('enrollment_year', $year, ($year == date('Y'))) . '>' . $year . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <?php echo form_error('enrollment_year', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="program_id" class="form-label">Program/Major</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
                    <select class="form-select" id="program_id" name="program_id" required>
                        <option value="" <?= set_select('program_id', '') ?>>Select Program</option>
                        <?php foreach ($program_options as $key => $value): ?>
                            <?php if ($key !== ''): ?>
                                <option value="<?= $key ?>" <?= set_select('program_id', $key) ?>><?= $value ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php echo form_error('program_id', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <div class="form-text text-muted mb-2">
                    <i class="fas fa-info-circle me-1"></i> After registration, you'll receive your Student ID (NIM) and password by email.
                </div>
            </div>
            
            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus me-2"></i> Complete Registration
                </button>
            </div>
        <?php echo form_close(); ?>
        
        <div class="mt-4 text-center">
            <p>Already have an account? <a href="<?= base_url('login') ?>" class="text-decoration-none">Login now</a></p>
        </div>
    </div>
</div>