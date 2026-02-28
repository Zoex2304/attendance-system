<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\auth\register_teacher.php -->
    <div class="card-body">
        <h4 class="card-title text-center mb-4">Teacher Registration</h4>

        <?php echo form_open('auth/register_teacher', ['class' => 'auth-form']); ?>
        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                <input type="email" class="form-control" id="email" name="email" value="<?= set_value('email') ?>" placeholder="Enter your email address" required>
            </div>
            <?php echo form_error('email', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <label for="full_name" class="form-label">Full Name</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= set_value('full_name') ?>" placeholder="Enter your full name" required>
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
            <label for="qualification" class="form-label">Qualification</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-graduation-cap"></i></span>
                <input type="text" class="form-control" id="qualification" name="qualification" value="<?= set_value('qualification') ?>" placeholder="Enter your highest qualification" required>
            </div>
            <?php echo form_error('qualification', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <label for="specialization" class="form-label">Specialization</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-chalkboard-teacher"></i></span>
                <input type="text" class="form-control" id="specialization" name="specialization" value="<?= set_value('specialization') ?>" placeholder="Enter your specialization" required>
            </div>
            <?php echo form_error('specialization', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <label for="experience_years" class="form-label">Years of Experience</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-briefcase"></i></span>
                <input type="number" class="form-control" id="experience_years" name="experience_years" value="<?= set_value('experience_years') ?>" placeholder="Enter years of teaching experience" min="0" required>
            </div>
            <?php echo form_error('experience_years', '<div class="text-danger small mt-1">', '</div>'); ?>
        </div>

        <div class="mb-3">
            <div class="form-text text-muted mb-2">
                <i class="fas fa-info-circle me-1"></i> After registration, you'll receive your Teacher ID (NIG) and password by email once your account is verified.
            </div>
        </div>

        <div class="d-grid gap-2 mb-3">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-user-plus me-2"></i> Register
            </button>
        </div>
        <?php echo form_close(); ?>

        <div class="divider">
            <span>OR</span>
        </div>

        <div class="social-login">
            <a href="<?= $google_auth_url ?>" class="btn btn-google btn-block">
                <i class="fab fa-google me-2"></i> Register with Google
            </a>
        </div>

        <div class="mt-4 text-center">
            <p>Already have an account? <a href="<?= base_url('login') ?>" class="text-decoration-none">Login now</a></p>
        </div>
    </div>
</div>