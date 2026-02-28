<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\teachers\create.php -->
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Create New Teacher</h5>
                <a href="<?= base_url('admin/teachers') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Teachers
                </a>
            </div>
            
            <div class="card-body">
                <div class="alert alert-info mb-4">
                    <div class="d-flex">
                        <i class="fas fa-info-circle fa-lg me-3 mt-1"></i>
                        <div>
                            <p class="mb-0">Create a new teacher account. The system will automatically generate a Teacher ID (NIG) and password, which will be sent to the provided email address.</p>
                        </div>
                    </div>
                </div>
                
                <?= form_open('admin/teachers/create', ['class' => 'needs-validation', 'novalidate' => true]) ?>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= form_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= set_value('email') ?>" required>
                        <div class="invalid-feedback"><?= form_error('email') ?: 'Please enter a valid email address.' ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('full_name') ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= set_value('full_name') ?>" required>
                        <div class="invalid-feedback"><?= form_error('full_name') ?: 'Please enter the full name.' ?></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                            <select class="form-select <?= form_error('gender') ? 'is-invalid' : '' ?>" id="gender" name="gender" required>
                                <option value="" <?= set_select('gender', '') ?>>-- Select Gender --</option>
                                <option value="male" <?= set_select('gender', 'male') ?>>Male</option>
                                <option value="female" <?= set_select('gender', 'female') ?>>Female</option>
                                <option value="other" <?= set_select('gender', 'other') ?>>Other</option>
                            </select>
                            <div class="invalid-feedback"><?= form_error('gender') ?: 'Please select the gender.' ?></div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="phone_number" class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control <?= form_error('phone_number') ? 'is-invalid' : '' ?>" id="phone_number" name="phone_number" value="<?= set_value('phone_number') ?>" required>
                            <div class="invalid-feedback"><?= form_error('phone_number') ?: 'Please enter a valid phone number.' ?></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="qualification" class="form-label">Qualification <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('qualification') ? 'is-invalid' : '' ?>" id="qualification" name="qualification" value="<?= set_value('qualification') ?>" placeholder="e.g., Ph.D. in Computer Science" required>
                        <div class="invalid-feedback"><?= form_error('qualification') ?: 'Please enter the qualification.' ?></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="specialization" class="form-label">Specialization <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= form_error('specialization') ? 'is-invalid' : '' ?>" id="specialization" name="specialization" value="<?= set_value('specialization') ?>" placeholder="e.g., Machine Learning" required>
                            <div class="invalid-feedback"><?= form_error('specialization') ?: 'Please enter the specialization.' ?></div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="experience_years" class="form-label">Years of Experience <span class="text-danger">*</span></label>
                            <input type="number" class="form-control <?= form_error('experience_years') ? 'is-invalid' : '' ?>" id="experience_years" name="experience_years" value="<?= set_value('experience_years') ?>" min="0" required>
                            <div class="invalid-feedback"><?= form_error('experience_years') ?: 'Please enter the years of experience.' ?></div>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Create Teacher
                        </button>
                        <a href="<?= base_url('admin/teachers') ?>" class="btn btn-outline-secondary">
                            Cancel
                        </a>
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