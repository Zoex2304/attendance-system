<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\auth\oauth_register_teacher.php -->
    <div class="card-body">
        <h4 class="card-title text-center mb-4">Complete Teacher Registration</h4>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> You're signing up with your <?= $provider ?> account (<?= $profile['email'] ?>). Please complete your teacher profile below.
        </div>

        <?php echo form_open('auth/oauth_register_teacher', ['class' => 'auth-form']); ?>
        
        <div class="mb-3">
            <label for="full_name" class="form-label">Full Name</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= set_value('full_name', isset($profile['name']) ? $profile['name'] : '') ?>" placeholder="Enter your full name" required>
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
            <label for="qualification" class="form-label">Highest Qualification</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
                <select class="form-select" id="qualification" name="qualification" required>
                    <option value="" <?= set_select('qualification', '') ?>>Select Qualification</option>
                    <option value="Diploma" <?= set_select('qualification', 'Diploma') ?>>Diploma</option>
                    <option value="Bachelor's Degree" <?= set_select('qualification', "Bachelor's Degree") ?>>Bachelor's Degree</option>
                    <option value="Master's Degree" <?= set_select('qualification', "Master's Degree") ?>>Master's Degree</option>
                    <option value="Doctorate" <?= set_select('qualification', 'Doctorate') ?>>Doctorate</option>
                    <option value="Other" <?= set_select('qualification', 'Other') ?>>Other</option>
                </select>
            </div>
            <?php echo form_error('qualification', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <label for="specialization" class="form-label">Specialization</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-book"></i></span>
                <input type="text" class="form-control" id="specialization" name="specialization" value="<?= set_value('specialization') ?>" placeholder="Enter your specialization" required>
            </div>
            <?php echo form_error('specialization', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <label for="experience_years" class="form-label">Years of Experience</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                <input type="number" class="form-control" id="experience_years" name="experience_years" value="<?= set_value('experience_years') ?>" placeholder="Enter years of experience" required min="0" max="50">
            </div>
            <?php echo form_error('experience_years', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <div class="form-text text-muted mb-2">
                <i class="fas fa-info-circle me-1"></i> After registration, you'll receive your Teacher ID (NIG) and password by email, then admin will assign courses to you.
            </div>
        </div>

        <div class="d-grid gap-2 mb-3">
            <button type="submit" class="btn btn-teacher-primary">
                <i class="fas fa-user-plus me-2"></i> Complete Registration
            </button>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>