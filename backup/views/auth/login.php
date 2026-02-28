<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\auth\login.php -->

<div class="card auth-card">
    <div class="card-body">
        <h4 class="card-title text-center mb-4">Login to Your Account</h4>
        
        <?php echo form_open('auth/login', ['class' => 'auth-form']); ?>
            <div class="mb-3">
                <label for="identity" class="form-label">Student ID (NIM) or Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                    <input type="text" class="form-control" id="identity" name="identity" value="<?= set_value('identity') ?>" placeholder="Enter your NIM or email" required>
                </div>
                <?php echo form_error('identity', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                    <button class="btn btn-outline-secondary toggle-password" type="button">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php echo form_error('password', '<div class="text-danger small mt-1">', '</div>'); ?>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            
            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt me-2"></i> Login
                </button>
            </div>
            
            <div class="text-center mb-3">
                <a href="<?= base_url('auth/forgot_password') ?>" class="text-decoration-none">Forgot your password?</a>
            </div>
        <?php echo form_close(); ?>
        
        <div class="divider">
            <span>OR</span>
        </div>
        
        <div class="social-login">
            <a href="<?= $google_auth_url ?>" class="btn btn-google btn-block">
                <i class="fab fa-google me-2"></i> Login with Google
            </a>
        </div>
        
        <div class="mt-4 text-center">
            <p>Don't have an account? <a href="<?= base_url('auth/register') ?>" class="text-decoration-none">Register now</a></p>
        </div>
    </div>
</div>