<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Auth.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Auth Controller
 * Handles user authentication and registration
 */
class Auth extends Public_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'User_model',
            'Student_model',
            'Admin_model',
            'Program_model',
            'Oauth_model'
        ]);

        // Load libraries
        $this->load->library('form_validation');
        $this->load->library('Jwt_library');
        $this->load->library('Email_library', null, 'Email_library');
        $this->load->helper('cookie');
        // Set template
        $this->template = 'layouts/auth';
    }

    /**
     * Index page - redirect to login
     */
    public function index()
    {
        redirect('auth/login');
    }

    /**
     * Login page
     */
    public function login()
    {
        // Check if user is already logged in
        if ($this->session->userdata('user_id')) {
            redirect($this->session->userdata('role') === 'admin' ? 'admin/dashboard' : 'student/dashboard');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('identity', 'Student ID (NIM) or Email', 'required|trim');
            $this->form_validation->set_rules('password', 'Password', 'required|trim');

            if ($this->form_validation->run() === TRUE) {
                $identity = $this->input->post('identity');
                $password = $this->input->post('password');
                $remember = $this->input->post('remember') ? TRUE : FALSE;

                // Log login attempt
                log_message('debug', 'Login attempt with identity: ' . $identity);

                // Authenticate user
                $user = $this->User_model->authenticate($identity, $password);

                if ($user) {
                    // Set session data
                    $session_data = [
                        'user_id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role
                    ];

                    $this->session->set_userdata($session_data);

                    // Set remember me cookie if requested
                    if ($remember) {
                        $this->_set_remember_me($user->id);
                    }

                    // Log successful login
                    $this->log_library->info('User logged in successfully', ['user_id' => $user->id]);

                    // Redirect to appropriate dashboard
                    redirect($this->session->userdata('redirect_url') ?: ($user->role === 'admin' ? 'admin/dashboard' : 'student/dashboard'));
                } else {
                    // Log failed login attempt
                    $this->log_library->warning('Failed login attempt', ['identity' => $identity]);

                    // Provide more helpful error message
                    $is_email = filter_var($identity, FILTER_VALIDATE_EMAIL);
                    $error_message = 'Invalid credentials. Please verify your ' .
                        ($is_email ? 'email' : 'Student ID (NIM)') .
                        ' and password and try again.';

                    $this->session->set_flashdata('error', $error_message);
                    redirect('auth/login');
                }
            }
        }

        // Get OAuth URLs
        $data = [
            'google_auth_url' => $this->_get_google_auth_url(),
            'title' => 'Login'
        ];

        // Render login page
        $this->render('auth/login', $data);
    }

    /**
     * Register page
     */
    /**
     * Register page
     */
    /**
     * Register page
     */
    public function register()
    {
        // Check if user is already logged in
        if ($this->session->userdata('user_id')) {
            redirect($this->session->userdata('role') === 'admin' ? 'admin/dashboard' : 'student/dashboard');
        }

        // Load school API helper
        $this->load->helper('school_api');

        // Try to load schools, don't fail if API is unavailable
        try {
            $data['schools'] = fetch_schools_from_api();
        } catch (Exception $e) {
            log_message('error', 'Failed to fetch schools from API: ' . $e->getMessage());
            $data['schools'] = [];
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|is_unique[users.email]');
            $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
            $this->form_validation->set_rules('gender', 'Gender', 'required|trim|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim');
            $this->form_validation->set_rules('previous_school', 'Previous School', 'required|trim');
            $this->form_validation->set_rules('current_school', 'Current School', 'required|trim');
            $this->form_validation->set_rules('enrollment_year', 'Enrollment Year', 'required|trim|numeric|exact_length[4]');
            $this->form_validation->set_rules('program_id', 'Program', 'required|trim|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Simpan student_data terlebih dahulu (seperti di oauth_register)
                $student_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'previous_school' => $this->input->post('previous_school'),
                    'current_school' => $this->input->post('current_school'),
                    'enrollment_year' => $this->input->post('enrollment_year'),
                    'program_id' => $this->input->post('program_id')
                ];

                // Log form submission for debugging (seperti di oauth_register)
                log_message('debug', 'Registration form submitted: ' . json_encode($student_data));

                // Generate a username based on email
                $email = $this->input->post('email');
                $username = explode('@', $email)[0] . '_' . substr(md5(time()), 0, 6);

                // Generate verification token first
                $verification_token = $this->User_model->generate_token();
                log_message('debug', 'Pre-generated token: ' . substr($verification_token, 0, 8) . '... (' . strlen($verification_token) . ' characters)');

                // Prepare user data with token included
                $user_data = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $this->User_model->generate_password(), // Generate a random password
                    'role' => 'student',
                    'is_active' => 0, // Inactive until email verification
                    'verification_token' => $verification_token // Include token directly here
                ];

                // Start transaction
                $this->db->trans_start();

                try {
                    // Create user
                    $user_id = $this->User_model->create_user($user_data);
                    log_message('debug', 'User created with ID: ' . $user_id);

                    if ($user_id) {
                        // Add user_id to student data
                        $student_data['user_id'] = $user_id;

                        // Create student with the complete data
                        $student_id = $this->Student_model->create_student($student_data);
                        log_message('debug', 'Student created with ID: ' . $student_id);

                        if ($student_id) {
                            // Get user to confirm verification token
                            $user = $this->User_model->get($user_id);

                            if (!$user) {
                                throw new Exception("Unable to retrieve user after creation");
                            }

                            // Double-check if token is stored correctly
                            if (empty($user->verification_token)) {
                                log_message('error', 'Token not saved in database. Updating directly.');
                                $this->db->where('id', $user_id);
                                $this->db->update('users', ['verification_token' => $verification_token]);

                                // Force refresh user data
                                $user = $this->User_model->get($user_id);
                                if (empty($user->verification_token)) {
                                    throw new Exception("Failed to save verification token in database");
                                }
                            }

                            // Log the token being used
                            log_message('debug', 'Final verification token for email: ' . $user->verification_token);

                            try {
                                // Send verification email
                                $result = $this->Email_library->send_verification(
                                    $user->email,
                                    $student_data['full_name'],
                                    $user->verification_token
                                );
                                log_message('debug', 'Verification email sent result: ' . ($result ? 'success' : 'failed'));
                            } catch (Exception $e) {
                                log_message('error', 'Failed to send verification email: ' . $e->getMessage());
                                // Continue anyway - email failure shouldn't block registration
                            }

                            // Complete transaction
                            $this->db->trans_complete();

                            if ($this->db->trans_status() === FALSE) {
                                // Transaction failed for some reason
                                log_message('error', 'Transaction failed: ' . $this->db->error()['message']);
                                $this->session->set_flashdata('error', 'Failed to complete registration. Database transaction error.');
                                redirect('auth/register');
                            }

                            // Set flash message
                            $this->session->set_flashdata('success', 'Registration successful! Please check your email to verify your account.');

                            // Log registration
                            $this->log_library->info('New student registered', ['user_id' => $user_id, 'email' => $user->email]);

                            // Redirect to login page
                            redirect('auth/login');
                        } else {
                            // Set flash message
                            log_message('error', 'Failed to create student profile');
                            $this->session->set_flashdata('error', 'Failed to create student profile. Please try again or contact support.');

                            // Rollback transaction
                            $this->db->trans_rollback();

                            redirect('auth/register');
                        }
                    } else {
                        // Set flash message
                        log_message('error', 'Failed to create user account');
                        $this->session->set_flashdata('error', 'Failed to create user account. Please try again or contact support.');

                        // Rollback transaction
                        $this->db->trans_rollback();

                        redirect('auth/register');
                    }
                } catch (Exception $e) {
                    // Log the exception
                    log_message('error', 'Exception during registration: ' . $e->getMessage());

                    // Rollback transaction
                    $this->db->trans_rollback();

                    // Set flash message
                    $this->session->set_flashdata('error', 'Registration failed: ' . $e->getMessage());

                    // Redirect back to the form
                    redirect('auth/register');
                }
            }
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options(true);

        // Set view data
        $data = [
            'program_options' => $program_options,
            'google_auth_url' => $this->_get_google_auth_url(),
            'title' => 'Register',
            'schools' => $data['schools'] ?? []
        ];

        // Render register page
        $this->render('auth/register', $data);
    }

    /**
     * Email verification
     * 
     * @param string $token Verification token
     */
    public function verify($token = '')
    {
        // Check if token is provided
        if (empty($token)) {
            log_message('error', 'Verification attempted with empty token');
            $this->session->set_flashdata('error', 'Invalid verification token.');
            redirect('auth/login');
        }

        // Log the token for debugging
        log_message('debug', 'Verifying token: ' . substr($token, 0, 8) . '... (' . strlen($token) . ' characters)');

        // Get user by verification token with direct query for better debugging
        $this->db->where('verification_token', $token);
        $query = $this->db->get('users');
        log_message('debug', 'Token query SQL: ' . $this->db->last_query());

        // Check if we found any users
        if ($query->num_rows() === 0) {
            log_message('error', 'No user found with token: ' . substr($token, 0, 8) . '...');
            $this->session->set_flashdata('error', 'Invalid verification token or account already verified.');
            redirect('auth/login');
        }

        $user = $query->row();
        log_message('debug', 'Found user with ID: ' . $user->id . ' for verification token');

        // Direct verification - more reliable than going through the model
        $update_data = [
            'is_active' => 1,
            'email_verified_at' => date('Y-m-d H:i:s'),
            'verification_token' => null
        ];

        $this->db->where('id', $user->id);
        $verified = $this->db->update('users', $update_data);

        if (!$verified) {
            log_message('error', 'Verification failed. DB error: ' . $this->db->error()['message']);
            $this->session->set_flashdata('error', 'Failed to verify your account. Please try again or contact support.');
            redirect('auth/login');
        }

        log_message('debug', 'User verification successful. User ID: ' . $user->id);

        // Generate new password
        $password = $this->_generate_secure_password();
        log_message('debug', 'Generated new password for user');

        // Update user password directly
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $this->db->where('id', $user->id);
        $password_updated = $this->db->update('users', [
            'password' => $hashed_password
        ]);

        if (!$password_updated) {
            log_message('error', 'Failed to update password. DB error: ' . $this->db->error()['message']);
            $this->session->set_flashdata('success', 'Your account has been verified! Your login credentials have been sent to your email.');
            redirect('auth/login');
        }

        // Handle user verification based on role
        if ($user->role === 'student') {
            // Process student details
            // First check if student profile exists with direct query
            $this->db->where('user_id', $user->id);
            $student_query = $this->db->get('students');

            if ($student_query->num_rows() === 0) {
                log_message('error', 'No student profile found for user ID: ' . $user->id);
                $this->session->set_flashdata('success', 'Your account has been verified! You can now login using your email and the password you created during registration.');
                $this->log_library->info('User email verified but no student profile found', ['user_id' => $user->id]);
                redirect('auth/login');
            }

            $student = $student_query->row();
            log_message('debug', 'Found student profile. Student ID: ' . $student->id);

            // Generate NIM if it doesn't exist
            if (empty($student->nim)) {
                log_message('debug', 'Generating NIM for student ID: ' . $student->id);

                // Get program details
                $this->db->where('id', $student->program_id);
                $program_query = $this->db->get('programs');

                if ($program_query->num_rows() === 0) {
                    log_message('error', 'No program found for ID: ' . $student->program_id);
                    $this->session->set_flashdata('success', 'Your account has been verified! You can now login, but NIM generation failed. Please contact support.');
                    redirect('auth/login');
                }

                $program = $program_query->row();

                // Get enrollment year (last 2 digits)
                $year = substr($student->enrollment_year, -2);

                // Get sequential number (padded to 4 digits)
                $seq_number = str_pad($student->sequential_number, 4, '0', STR_PAD_LEFT);

                // Generate NIM (YY.PP.NNNN)
                $nim = $year . '.' . $program->code . '.' . $seq_number;
                log_message('debug', 'Generated NIM: ' . $nim);

                // Update student with NIM
                $this->db->where('id', $student->id);
                $nim_updated = $this->db->update('students', ['nim' => $nim]);

                if (!$nim_updated) {
                    log_message('error', 'Failed to update student with NIM. DB error: ' . $this->db->error()['message']);
                    $this->session->set_flashdata('success', 'Your account has been verified! You can now login, but NIM generation failed. Please contact support.');
                    redirect('auth/login');
                }

                // Update student object with new NIM
                $student->nim = $nim;
            } else {
                log_message('debug', 'Student already has NIM: ' . $student->nim);
            }

            // Send NIM and password to user
            $email_sent = $this->_send_nim_password_email($user->email, $student->full_name, $student->nim, $password);

            if (!$email_sent) {
                // If email fails, show password but not NIM for security
                $this->session->set_flashdata('success', 'Your account has been verified! We could not send your login details by email. Your temporary password is: ' . $password . ' (Please contact support for your Student ID)');
                $this->log_library->info('User email verified, but failed to send NIM/password email', ['user_id' => $user->id]);
            } else {
                // Email sent successfully - don't show NIM
                $this->session->set_flashdata('success', 'Your account has been verified! Your login credentials have been sent to your email.');
                $this->log_library->info('User verification and NIM/password email sent successfully', ['user_id' => $user->id]);
            }
        } elseif ($user->role === 'teacher') {
            // Process teacher details
            $this->load->model('Teacher_model');
            $teacher = $this->Teacher_model->get_by_user_id($user->id);

            if (!$teacher) {
                log_message('error', 'No teacher profile found for user ID: ' . $user->id);
                $this->session->set_flashdata('success', 'Your account has been verified! You can now login using your email and the password you created during registration.');
                $this->log_library->info('User email verified but no teacher profile found', ['user_id' => $user->id]);
                redirect('auth/login');
            }

            log_message('debug', 'Found teacher profile. Teacher ID: ' . $teacher->id);

            // Start transaction for NIG check/creation
            $this->db->trans_start();

            // Check if NIG exists, and create if it doesn't
            if (empty($teacher->nig)) {
                log_message('warning', 'Teacher has no NIG during verification. Teacher ID: ' . $teacher->id);

                // Get sequential number or set to 1 if not available
                $sequential_number = !empty($teacher->sequential_number) ? $teacher->sequential_number : 1;

                // Generate NIG format: TCH-YYYYSSSS
                $year = date('Y');
                $seq_number = str_pad($sequential_number, 4, '0', STR_PAD_LEFT);
                $nig = 'TCH-' . $year . $seq_number;

                // Update teacher with NIG directly
                $this->db->where('id', $teacher->id);
                $nig_updated = $this->db->update('teachers', ['nig' => $nig]);

                if (!$nig_updated) {
                    // If NIG update fails, rollback and show error
                    $this->db->trans_rollback();
                    log_message('error', 'Failed to create NIG during verification. DB error: ' . $this->db->error()['message']);
                    $this->session->set_flashdata('error', 'Your account has been verified, but there was an issue generating your Teacher ID. Please contact support.');
                    redirect('auth/login');
                }

                // Refresh teacher data
                $teacher = $this->Teacher_model->get($teacher->id);
                log_message('debug', 'Created NIG during verification: ' . $nig);
            }

            // Final check to ensure NIG exists
            if (empty($teacher->nig)) {
                // If still no NIG, rollback and show error
                $this->db->trans_rollback();
                log_message('error', 'NIG still empty after creation attempt during verification');
                $this->session->set_flashdata('error', 'Your account has been verified, but there was an issue generating your Teacher ID. Please contact support.');
                redirect('auth/login');
            }

            // Complete transaction for NIG check/creation
            $this->db->trans_complete();

            // Log teacher data for debugging
            log_message('debug', 'Teacher data for email: ' . json_encode($teacher));

            // Send NIG and password to user
            $email_sent = $this->_send_nig_password_email($user->email, $teacher->full_name, $teacher->nig, $password);
            log_message('debug', 'Email sent result: ' . ($email_sent ? 'success' : 'failed') . ' with NIG: ' . $teacher->nig);

            if (!$email_sent) {
                // If email fails, show password but not NIG for security
                $this->session->set_flashdata('success', 'Your account has been verified! We could not send your login details by email. Your temporary password is: ' . $password . ' (Please contact support for your Teacher ID)');
                $this->log_library->info('User email verified, but failed to send NIG/password email', ['user_id' => $user->id]);
            } else {
                // Email sent successfully - don't show NIG
                $this->session->set_flashdata('success', 'Your account has been verified! Your login credentials have been sent to your email.');
                $this->log_library->info('User verification and NIG/password email sent successfully', ['user_id' => $user->id]);
            }
        } else {
            // Handle other roles (like admin) if needed
            $this->session->set_flashdata('success', 'Your account has been verified! You can now login with your email and the password provided.');
            $this->log_library->info('User verification successful for role: ' . $user->role, ['user_id' => $user->id]);
        }

        redirect('auth/login');
    }


    /**
     * Send NIG and password email directly
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $nig Teacher NIG
     * @param string $password Password
     * @return bool Success or failure
     */
    private function _send_nig_password_email($email, $name, $nig, $password)
    {
        try {
            log_message('debug', 'Attempting to send NIG/password email. Email: ' . $email . ', Name: ' . $name . ', NIG: ' . $nig);

            // Set email data
            $this->Email_library->to($email);
            $this->Email_library->subject('Your Teacher ID and Password - ' . env('APP_NAME', 'Attendance System'));

            // Set template data
            $data = [
                'name' => $name,
                'nig' => !empty($nig) ? $nig : 'Not Available (Please contact administrator)',
                'password' => $password,
                'login_url' => base_url('auth/login'),
                'app_name' => env('APP_NAME', 'Attendance System')
            ];

            log_message('debug', 'Email template data: ' . json_encode($data));

            // Load template
            $this->Email_library->template('nig_password', $data);

            // Send email
            $result = $this->Email_library->send();

            log_message('debug', 'NIG/password email sent result: ' . ($result ? 'success' : 'failed'));
            return $result;
        } catch (Exception $e) {
            log_message('error', 'Exception sending NIG/password email: ' . $e->getMessage());
            return false;
        }
    }
    /**
     * Generate a secure password
     * 
     * @param int $length Password length
     * @return string Random password
     */
    private function _generate_secure_password($length = 10)
    {
        // Define character sets
        $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // Removed confusing characters
        $lowercase = 'abcdefghijkmnopqrstuvwxyz'; // Removed confusing characters
        $numbers = '23456789'; // Removed confusing characters 0, 1
        $special = '!@#$%^&*()-_=+';

        // Combine all character sets
        $all = $uppercase . $lowercase . $numbers . $special;

        // Initialize password
        $password = '';

        // Add one character from each set
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $special[random_int(0, strlen($special) - 1)];

        // Fill the rest with random characters
        for ($i = 4; $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }

        // Shuffle the password
        $password = str_shuffle($password);

        return $password;
    }

    /**
     * Send NIM and password email directly
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $nim Student NIM
     * @param string $password Password
     * @return bool Success or failure
     */
    /**
     * Send NIM and password email directly with better error handling
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $nim Student NIM
     * @param string $password Password
     * @return bool Success or failure
     */
    private function _send_nim_password_email($email, $name, $nim, $password)
    {
        try {
            log_message('debug', 'Attempting to send NIM/password email to: ' . $email);

            // Check if template file exists
            $template_file = APPPATH . 'views/emails/nim_password.php';
            if (!file_exists($template_file)) {
                log_message('error', 'Email template not found: ' . $template_file);

                // Create fallback simple email content
                $message = "
            <html>
            <head>
                <title>Your Student ID and Password</title>
            </head>
            <body>
                <h2>Welcome to " . env('APP_NAME', 'Attendance System') . "</h2>
                <p>Hello " . htmlspecialchars($name) . ",</p>
                <p>Your account has been verified successfully!</p>
                <p>Here are your login details:</p>
                <ul>
                    <li><strong>Student ID (NIM):</strong> " . htmlspecialchars($nim) . "</li>
                    <li><strong>Password:</strong> " . htmlspecialchars($password) . "</li>
                </ul>
                <p>For security reasons, please change your password after your first login.</p>
                <p>You can login at: <a href='" . base_url('auth/login') . "'>" . base_url('auth/login') . "</a></p>
                <p>Thank you!</p>
            </body>
            </html>
            ";

                // Set email data
                $this->Email_library->to($email);
                $this->Email_library->subject('Your Student ID and Password - ' . env('APP_NAME', 'Attendance System'));
                $this->Email_library->message($message);
            } else {
                // Set email data
                $this->Email_library->to($email);
                $this->Email_library->subject('Your Student ID and Password - ' . env('APP_NAME', 'Attendance System'));

                // Set template data
                $data = [
                    'name' => $name,
                    'nim' => $nim,
                    'password' => $password,
                    'login_url' => base_url('auth/login')
                ];

                // Load template
                $this->Email_library->template('nim_password', $data);
            }

            // Send email
            $result = $this->Email_library->send();

            log_message('debug', 'NIM/password email sent result: ' . ($result ? 'success' : 'failed'));
            return $result;
        } catch (Exception $e) {
            log_message('error', 'Exception sending NIM/password email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Forgot password page
     */
    public function forgot_password()
    {
        // Check if user is already logged in
        if ($this->session->userdata('user_id')) {
            redirect($this->session->userdata('role') === 'admin' ? 'admin/dashboard' : 'student/dashboard');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');

            if ($this->form_validation->run() === TRUE) {
                $email = $this->input->post('email');

                // Get user by email
                $user = $this->User_model->get_by_email($email);

                if ($user) {
                    // Create reset token
                    $reset_token = $this->User_model->create_reset_token($user->id);

                    if ($reset_token) {
                        // Get user details
                        $user_details = NULL;
                        $name = '';

                        if ($user->role === 'student') {
                            $user_details = $this->Student_model->get_by_user_id($user->id);
                            $name = $user_details ? $user_details->full_name : '';
                        } else {
                            $user_details = $this->Admin_model->get_by_user_id($user->id);
                            $name = $user_details ? $user_details->full_name : '';
                        }

                        // Send password reset email
                        $this->Email_library->send_password_reset(
                            $user->email,
                            $name,
                            $reset_token
                        );

                        // Set flash message
                        $this->session->set_flashdata('success', 'Password reset instructions have been sent to your email.');

                        // Log password reset request
                        $this->log_library->info('Password reset requested', ['user_id' => $user->id, 'email' => $user->email]);
                    } else {
                        $this->session->set_flashdata('error', 'Failed to create password reset token. Please try again.');
                    }
                } else {
                    // Still show success message for security reasons
                    $this->session->set_flashdata('success', 'If your email exists in our system, password reset instructions have been sent.');
                }

                redirect('auth/login');
            }
        }

        // Render forgot password page
        $this->render('auth/forgot_password', ['title' => 'Forgot Password']);
    }

    /**
     * Reset password page
     * 
     * @param string $token Reset token
     */
    public function reset_password($token = '')
    {
        // Check if token is provided
        if (empty($token)) {
            $this->session->set_flashdata('error', 'Invalid password reset token.');
            redirect('auth/login');
        }

        // Check if token is valid
        if (!$this->User_model->is_reset_token_valid($token)) {
            $this->session->set_flashdata('error', 'Invalid or expired password reset token.');
            redirect('auth/login');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('password', 'Password', 'required|trim|min_length[8]');
            $this->form_validation->set_rules('confirm_password', 'Confirm Password', 'required|trim|matches[password]');

            if ($this->form_validation->run() === TRUE) {
                // Get user by reset token
                $user = $this->User_model->get_by_reset_token($token);

                if ($user) {
                    // Update password
                    $updated = $this->User_model->update_password($user->id, $this->input->post('password'));

                    if ($updated) {
                        // Set flash message
                        $this->session->set_flashdata('success', 'Your password has been reset successfully. You can now login with your new password.');

                        // Log password reset
                        $this->log_library->info('Password reset successful', ['user_id' => $user->id, 'email' => $user->email]);
                    } else {
                        $this->session->set_flashdata('error', 'Failed to reset your password. Please try again.');
                    }
                } else {
                    $this->session->set_flashdata('error', 'Invalid or expired password reset token.');
                }

                redirect('auth/login');
            }
        }

        // Render reset password page
        $this->render('auth/reset_password', ['token' => $token, 'title' => 'Reset Password']);
    }

    /**
     * Logout
     */
    public function logout()
    {
        // Load cookie helper
        $this->load->helper('cookie');

        // Simpan role sebelum menghapus session
        $user_role = $this->session->userdata('role');

        // Log the logout
        if ($this->session->userdata('user_id')) {
            $this->log_library->info('User logged out', ['user_id' => $this->session->userdata('user_id')]);
        }

        // Clear session
        $this->session->unset_userdata([
            'user_id',
            'username',
            'email',
            'role',
            'redirect_url'
        ]);

        // Clear remember me cookie
        delete_cookie('remember_token');

        // Destroy session
        $this->session->sess_destroy();

        // Redirect berdasarkan role
        if ($user_role === 'admin') {
            redirect('admin/login');
        } elseif ($user_role === 'teacher') {
            redirect('teacher/login');
        } else {
            // Default untuk student dan role lainnya
            redirect('login');
        }
    }

    public function oauth_register()
    {
        // Check if OAuth profile exists in session
        $profile = $this->session->userdata('oauth_profile');
        $provider = $this->session->userdata('oauth_provider');

        if (!$profile || !$provider) {
            redirect('auth/login');
        }

        $this->load->helper('school_api');

        // Try to load schools, don't fail if API is unavailable
        try {
            $data['schools'] = fetch_schools_from_api();
        } catch (Exception $e) {
            log_message('error', 'Failed to fetch schools from API: ' . $e->getMessage());
            $data['schools'] = [];
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
            $this->form_validation->set_rules('gender', 'Gender', 'required|trim|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim');
            $this->form_validation->set_rules('previous_school', 'Previous School', 'required|trim');
            $this->form_validation->set_rules('current_school', 'Current School', 'required|trim');
            $this->form_validation->set_rules('enrollment_year', 'Enrollment Year', 'required|trim|numeric|exact_length[4]');
            $this->form_validation->set_rules('program_id', 'Program', 'required|trim|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Get form data - STORE THIS FIRST
                $student_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'previous_school' => $this->input->post('previous_school'),
                    'current_school' => $this->input->post('current_school'),
                    'enrollment_year' => $this->input->post('enrollment_year'),
                    'program_id' => $this->input->post('program_id')
                ];

                // Log form submission for debugging
                log_message('debug', 'OAuth registration form submitted: ' . json_encode($student_data));

                // Generate a username based on email
                $email = $profile['email'];
                $username = explode('@', $email)[0] . '_' . substr(md5(time()), 0, 6);

                // Prepare user data
                $user_data = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $this->User_model->generate_password(), // Generate a random password
                    'role' => 'student',
                    'is_active' => 1, // Active since email is verified via OAuth
                    'email_verified_at' => date('Y-m-d H:i:s')
                ];

                // Prepare OAuth data
                $oauth_data = [
                    'provider' => $provider,
                    'provider_user_id' => isset($profile['sub']) ? $profile['sub'] : (isset($profile['id']) ? $profile['id'] : '')
                ];

                // Start transaction
                $this->db->trans_start();

                try {
                    // Create user with OAuth account
                    $user_id = $this->User_model->create_oauth_user($user_data, $oauth_data);
                    log_message('debug', 'User created with ID: ' . $user_id);

                    if ($user_id) {
                        // Add user_id to student data
                        $student_data['user_id'] = $user_id;

                        // Create student with the complete data
                        $student_id = $this->Student_model->create_student($student_data);
                        log_message('debug', 'Student created with ID: ' . $student_id);

                        if ($student_id) {
                            // Generate NIM
                            $nim_generated = $this->Student_model->generate_nim($student_id);
                            log_message('debug', 'NIM generated: ' . ($nim_generated ? 'true' : 'false'));

                            // Get updated student with NIM
                            $student = $this->Student_model->get($student_id);

                            if (!$student) {
                                throw new Exception("Unable to retrieve student after creation");
                            }

                            // Generate new password
                            $password = $this->User_model->generate_password();

                            // Update user password
                            $pwd_updated = $this->User_model->update_password($user_id, $password);
                            log_message('debug', 'Password updated: ' . ($pwd_updated ? 'true' : 'false'));

                            // Try to send email
                            try {
                                // Send NIM and password to user
                                $this->Email_library->send_nim_and_password(
                                    $user_data['email'],
                                    $student_data['full_name'],
                                    $student->nim,
                                    $password
                                );
                                log_message('debug', 'Email sent to: ' . $user_data['email']);
                            } catch (Exception $e) {
                                log_message('error', 'Failed to send email: ' . $e->getMessage());
                                // Continue anyway - email failure shouldn't block registration
                            }

                            // Complete transaction
                            $this->db->trans_complete();

                            if ($this->db->trans_status() === FALSE) {
                                // Transaction failed for some reason
                                log_message('error', 'Transaction failed: ' . $this->db->error()['message']);
                                $this->session->set_flashdata('error', 'Failed to complete registration. Database transaction error.');
                                redirect('auth/oauth_register');
                            }

                            // Clear OAuth session data
                            $this->session->unset_userdata(['oauth_profile', 'oauth_provider']);

                            // Log registration
                            $this->log_library->info('New student registered via OAuth', ['user_id' => $user_id, 'provider' => $provider]);

                            // Set flash message
                            $this->session->set_flashdata('success', 'Registration successful! Your Student ID (NIM) and password have been sent to your email.');

                            // Login user
                            $user = $this->User_model->get($user_id);
                            $this->_login_user($user);
                        } else {
                            // Set flash message
                            log_message('error', 'Failed to create student profile');
                            $this->session->set_flashdata('error', 'Failed to create student profile. Please try again or contact support.');

                            // Rollback transaction
                            $this->db->trans_rollback();

                            redirect('auth/oauth_register');
                        }
                    } else {
                        // Set flash message
                        log_message('error', 'Failed to create user account');
                        $this->session->set_flashdata('error', 'Failed to create user account. Please try again or contact support.');

                        // Rollback transaction
                        $this->db->trans_rollback();

                        redirect('auth/oauth_register');
                    }
                } catch (Exception $e) {
                    // Log the exception
                    log_message('error', 'Exception during OAuth registration: ' . $e->getMessage());

                    // Rollback transaction
                    $this->db->trans_rollback();

                    // Set flash message
                    $this->session->set_flashdata('error', 'Registration failed: ' . $e->getMessage());

                    // Redirect back to the form
                    redirect('auth/oauth_register');
                }
            }
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options(true);

        // Set view data
        $data = [
            'profile' => $profile,
            'provider' => $provider,
            'program_options' => $program_options,
            'title' => 'Complete Registration',
            'schools' => $data['schools'] ?? []
        ];

        // Render OAuth register page
        $this->render('auth/oauth_register', $data);
    }
    public function oauth_callback()
    {
        // Get provider from query string
        $provider = $this->input->get('provider');

        // Get role from state parameter (state is how we're passing the role)
        $role = $this->input->get('state');

        if ($provider !== 'google') {
            $this->session->set_flashdata('error', 'Unsupported OAuth provider.');
            redirect('auth/login');
        }

        // Get authorization code
        $code = $this->input->get('code');

        if (empty($code)) {
            $this->session->set_flashdata('error', 'OAuth authentication failed.');
            redirect('auth/login');
        }

        try {
            // Exchange authorization code for tokens
            $tokens = $this->_exchange_google_code($code);

            if (!$tokens || !isset($tokens['access_token'])) {
                throw new Exception('Failed to get access token.');
            }

            // Get user profile with access token
            $profile = $this->_get_google_profile($tokens['access_token']);

            if (!$profile || !isset($profile['email'])) {
                throw new Exception('Failed to get user profile.');
            }

            // Check if user exists with this email
            $user = $this->User_model->get_by_email($profile['email']);

            if ($user) {
                // User exists, check if OAuth account is linked
                $oauth_account = $this->Oauth_model->get_by_provider_and_id('google', $profile['id']);

                if (!$oauth_account) {
                    // Link OAuth account to user
                    $this->Oauth_model->insert([
                        'user_id' => $user->id,
                        'provider' => 'google',
                        'provider_user_id' => $profile['id']
                    ]);
                }

                // Login user
                $this->_login_user($user);
            } else {
                // Store profile in session for registration
                $this->session->set_userdata('oauth_profile', $profile);
                $this->session->set_userdata('oauth_provider', 'google');

                // Redirect to the appropriate registration page based on role
                if ($role === 'teacher') {
                    redirect('auth/oauth_register_teacher');
                } else {
                    // Default to student registration
                    redirect('auth/oauth_register');
                }
            }
        } catch (Exception $e) {
            $this->session->set_flashdata('error', 'OAuth authentication error: ' . $e->getMessage());
            redirect('auth/login');
        }
    }
    /**
     * Set remember me cookie
     * 
     * @param int $user_id User ID
     */
    private function _set_remember_me($user_id)
    {
        // Generate token
        $token = bin2hex(random_bytes(32));

        // Set cookie expiration (30 days)
        $expiration = 60 * 60 * 24 * 30;

        // Set cookie
        set_cookie('remember_token', $token, $expiration);

        // Store token in database
        $this->db->insert('refresh_tokens', [
            'user_id' => $user_id,
            'token' => $token,
            'expires_at' => date('Y-m-d H:i:s', time() + $expiration)
        ]);
    }

    /**
     * Check remember me cookie
     */
    public function check_remember_me()
    {
        // Get token from cookie
        $token = get_cookie('remember_token');

        if ($token) {
            // Get token from database
            $this->db->where('token', $token);
            $this->db->where('expires_at >', date('Y-m-d H:i:s'));
            $query = $this->db->get('refresh_tokens');
            $result = $query->row();

            if ($result) {
                // Get user
                $user = $this->User_model->get($result->user_id);

                if ($user && $user->is_active) {
                    // Login user
                    $this->_login_user($user);
                }
            }
        }
    }

    /**
     * Login user
     * 
     * @param object $user User object
     */
    private function _login_user($user)
    {
        // Set session data
        $session_data = [
            'user_id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role
        ];

        $this->session->set_userdata($session_data);

        // Log successful login
        $this->log_library->info('User logged in via OAuth', ['user_id' => $user->id]);

        // Redirect to appropriate dashboard based on role
        if ($this->session->userdata('redirect_url')) {
            redirect($this->session->userdata('redirect_url'));
        } else {
            if ($user->role === 'admin') {
                redirect('admin/dashboard');
            } else if ($user->role === 'teacher') {
                redirect('teacher/dashboard');
            } else {
                redirect('student/dashboard');
            }
        }
    }

    /**
     * Get Google OAuth URL
     * 
     * @return string Google OAuth URL
     */
    private function _get_google_auth_url($role = 'student')
    {
        $client_id = env('OAUTH_CLIENT_ID', '');
        $redirect_uri = env('OAUTH_REDIRECT_URI', '');

        // Build Google OAuth URL
        $url = 'https://accounts.google.com/o/oauth2/v2/auth';
        $params = [
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'scope' => 'email profile',
            'access_type' => 'offline',
            'prompt' => 'select_account',
            'state' => $role // Add this line to pass the role as state parameter
        ];

        return $url . '?' . http_build_query($params);
    }

    /**
     * Exchange Google authorization code for tokens
     * 
     * @param string $code Authorization code
     * @return array|bool Tokens or false on failure
     */
    private function _exchange_google_code($code)
    {
        $client_id = env('OAUTH_CLIENT_ID', '');
        $client_secret = env('OAUTH_CLIENT_SECRET', '');
        $redirect_uri = env('OAUTH_REDIRECT_URI', '');

        // Initialize cURL
        $curl = curl_init();

        // Set cURL options
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://oauth2.googleapis.com/token',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => [
                'code' => $code,
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri' => $redirect_uri,
                'grant_type' => 'authorization_code'
            ]
        ]);

        // Execute cURL request
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            log_message('error', 'cURL error: ' . curl_error($curl));
            curl_close($curl);
            return false;
        }

        // Close cURL
        curl_close($curl);

        // Decode response
        $result = json_decode($response, true);

        // Check for error in response
        if (isset($result['error'])) {
            log_message('error', 'Google OAuth error: ' . $result['error'] . ' - ' . $result['error_description'] ?? '');
            return false;
        }

        return $result;
    }

    /**
     * Get Google user profile
     * 
     * @param string $access_token Access token
     * @return array|bool Profile or false on failure
     */
    private function _get_google_profile($access_token)
    {
        // Initialize cURL
        $curl = curl_init();

        // Set cURL options
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://www.googleapis.com/oauth2/v3/userinfo',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $access_token
            ]
        ]);

        // Execute cURL request
        $response = curl_exec($curl);

        // Check for errors
        if (curl_errno($curl)) {
            log_message('error', 'cURL error: ' . curl_error($curl));
            curl_close($curl);
            return false;
        }

        // Close cURL
        curl_close($curl);

        // Decode response
        $result = json_decode($response, true);

        // Check for error in response
        if (isset($result['error'])) {
            log_message('error', 'Google API error: ' . $result['error'] . ' - ' . $result['error_description'] ?? '');
            return false;
        }

        return $result;
    }
    public function register_teacher()
    {
        // Check if user is already logged in
        if ($this->session->userdata('user_id')) {
            redirect($this->session->userdata('role') === 'admin' ? 'admin/dashboard' : ($this->session->userdata('role') === 'teacher' ? 'teacher/dashboard' : 'student/dashboard'));
        }

        // Load teacher model
        $this->load->model('Teacher_model');

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|is_unique[users.email]');
            $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
            $this->form_validation->set_rules('gender', 'Gender', 'required|trim|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim');
            $this->form_validation->set_rules('qualification', 'Qualification', 'required|trim');
            $this->form_validation->set_rules('specialization', 'Specialization', 'required|trim');
            $this->form_validation->set_rules('experience_years', 'Experience Years', 'required|trim|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Get teacher data
                $teacher_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'qualification' => $this->input->post('qualification'),
                    'specialization' => $this->input->post('specialization'),
                    'experience_years' => $this->input->post('experience_years')
                ];

                // Log form submission for debugging
                log_message('debug', 'Teacher registration form submitted: ' . json_encode($teacher_data));

                // Generate a username based on email
                $email = $this->input->post('email');
                $username = explode('@', $email)[0] . '_' . substr(md5(time()), 0, 6);

                // Generate verification token first
                $verification_token = $this->User_model->generate_token();
                log_message('debug', 'Pre-generated token: ' . substr($verification_token, 0, 8) . '... (' . strlen($verification_token) . ' characters)');

                // Prepare user data with token included
                $user_data = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $this->User_model->generate_password(), // Generate a random password
                    'role' => 'teacher',
                    'is_active' => 0, // Inactive until email verification
                    'verification_token' => $verification_token // Include token directly here
                ];

                // Start transaction
                $this->db->trans_start();

                try {
                    // Create user
                    $user_id = $this->User_model->create_user($user_data);
                    log_message('debug', 'User created with ID: ' . $user_id);

                    if ($user_id) {
                        // Add user_id to teacher data
                        $teacher_data['user_id'] = $user_id;

                        // Create teacher with the complete data
                        $teacher_id = $this->Teacher_model->create_teacher($teacher_data);
                        log_message('debug', 'Teacher created with ID: ' . $teacher_id);

                        if ($teacher_id) {
                            // Get user to confirm verification token
                            $user = $this->User_model->get($user_id);

                            if (!$user) {
                                throw new Exception("Unable to retrieve user after creation");
                            }

                            // Double-check if token is stored correctly
                            if (empty($user->verification_token)) {
                                log_message('error', 'Token not saved in database. Updating directly.');
                                $this->db->where('id', $user_id);
                                $this->db->update('users', ['verification_token' => $verification_token]);

                                // Force refresh user data
                                $user = $this->User_model->get($user_id);
                                if (empty($user->verification_token)) {
                                    throw new Exception("Failed to save verification token in database");
                                }
                            }

                            // Log the token being used
                            log_message('debug', 'Final verification token for email: ' . $user->verification_token);

                            try {
                                // Send verification email
                                $result = $this->Email_library->send_verification(
                                    $user->email,
                                    $teacher_data['full_name'],
                                    $user->verification_token
                                );
                                log_message('debug', 'Verification email sent result: ' . ($result ? 'success' : 'failed'));
                            } catch (Exception $e) {
                                log_message('error', 'Failed to send verification email: ' . $e->getMessage());
                            }

                            // Complete transaction
                            $this->db->trans_complete();

                            if ($this->db->trans_status() === FALSE) {
                                // Transaction failed for some reason
                                log_message('error', 'Transaction failed: ' . $this->db->error()['message']);
                                $this->session->set_flashdata('error', 'Failed to complete registration. Database transaction error.');
                                redirect('auth/register_teacher');
                            }

                            // Set flash message
                            $this->session->set_flashdata('success', 'Registration successful! Please check your email to verify your account.');

                            // Log registration
                            $this->log_library->info('New teacher registered', ['user_id' => $user_id, 'email' => $user->email]);

                            // Redirect to login page
                            redirect('auth/login');
                        } else {
                            // Set flash message
                            log_message('error', 'Failed to create teacher profile');
                            $this->session->set_flashdata('error', 'Failed to create teacher profile. Please try again or contact support.');

                            // Rollback transaction
                            $this->db->trans_rollback();

                            redirect('auth/register_teacher');
                        }
                    } else {
                        // Set flash message
                        log_message('error', 'Failed to create user account');
                        $this->session->set_flashdata('error', 'Failed to create user account. Please try again or contact support.');

                        // Rollback transaction
                        $this->db->trans_rollback();

                        redirect('auth/register_teacher');
                    }
                } catch (Exception $e) {
                    // Log the exception
                    log_message('error', 'Exception during registration: ' . $e->getMessage());

                    // Rollback transaction
                    $this->db->trans_rollback();

                    // Set flash message
                    $this->session->set_flashdata('error', 'Registration failed: ' . $e->getMessage());

                    // Redirect back to the form
                    redirect('auth/register_teacher');
                }
            }
        }

        // Set view data
        $data = [
            'google_auth_url' => $this->_get_google_auth_url('teacher'),
            'title' => 'Teacher Registration'
        ];

        // Render register page
        $this->render('auth/register_teacher', $data);
    }
    /**
     * Admin login page
     */
    public function admin_login()
    {
        // Check if user is already logged in
        if ($this->session->userdata('user_id') && $this->session->userdata('role') === 'admin') {
            redirect('admin/dashboard');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('username', 'Username', 'required|trim');
            $this->form_validation->set_rules('password', 'Password', 'required|trim');

            if ($this->form_validation->run() === TRUE) {
                $username = $this->input->post('username');
                $password = $this->input->post('password');
                $remember = $this->input->post('remember') ? TRUE : FALSE;

                // Log login attempt
                log_message('debug', 'Admin login attempt with username: ' . $username);

                // Authenticate admin
                $user = $this->User_model->get_by_username($username);

                if ($user && $user->role === 'admin' && password_verify($password, $user->password)) {
                    // Set session data
                    $session_data = [
                        'user_id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role
                    ];

                    $this->session->set_userdata($session_data);

                    // Set remember me cookie if requested
                    if ($remember) {
                        $this->_set_remember_me($user->id);
                    }

                    // Log successful login
                    $this->log_library->info('Admin logged in successfully', ['user_id' => $user->id]);

                    // Redirect to admin dashboard
                    redirect('admin/dashboard');
                } else {
                    // Log failed login attempt
                    $this->log_library->warning('Failed admin login attempt', ['username' => $username]);

                    $this->session->set_flashdata('error', 'Invalid credentials. Please verify your username and password and try again.');
                    redirect('auth/admin_login');
                }
            }
        }

        // Render admin login page
        $this->render('auth/admin_login', ['title' => 'Admin Login']);
    }
    /**
     * Teacher login page
     */
    public function teacher_login()
    {
        // Check if user is already logged in
        if ($this->session->userdata('user_id')) {
            if ($this->session->userdata('role') === 'teacher') {
                redirect('teacher/dashboard');
            } else {
                // If logged in as a different role, log them out first
                redirect('auth/logout');
            }
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('identity', 'Teacher ID (NIG) or Email', 'required|trim');
            $this->form_validation->set_rules('password', 'Password', 'required|trim');

            if ($this->form_validation->run() === TRUE) {
                $identity = $this->input->post('identity');
                $password = $this->input->post('password');
                $remember = $this->input->post('remember') ? TRUE : FALSE;

                // Log login attempt
                log_message('debug', 'Teacher login attempt with identity: ' . $identity);

                // Check if identity is email or NIG
                $is_email = filter_var($identity, FILTER_VALIDATE_EMAIL);
                $user = null;

                if ($is_email) {
                    // Get user by email
                    $user = $this->User_model->get_by_email($identity);
                } else {
                    // Check if it's a NIG (try to find in teachers table)
                    $this->load->model('Teacher_model');
                    $teacher = $this->Teacher_model->get_by_nig($identity);

                    if ($teacher) {
                        // Get user linked to this teacher
                        $user = $this->User_model->get($teacher->user_id);
                    } else {
                        // Try as username
                        $user = $this->User_model->get_by_username($identity);
                    }
                }

                // Authenticate teacher
                if ($user && $user->role === 'teacher' && $user->is_active && password_verify($password, $user->password)) {
                    // Set session data
                    $session_data = [
                        'user_id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role
                    ];

                    $this->session->set_userdata($session_data);

                    // Set remember me cookie if requested
                    if ($remember) {
                        $this->_set_remember_me($user->id);
                    }

                    // Log successful login
                    $this->log_library->info('Teacher logged in successfully', ['user_id' => $user->id]);

                    // Redirect to teacher dashboard
                    redirect('teacher/dashboard');
                } else {
                    // Log failed login attempt
                    $this->log_library->warning('Failed teacher login attempt', ['identity' => $identity]);

                    // Provide more helpful error message
                    $error_message = 'Invalid credentials. Please verify your ';
                    $error_message .= $is_email ? 'email' : 'Teacher ID (NIG)';
                    $error_message .= ' and password and try again.';

                    if ($user && !$user->is_active) {
                        $error_message = 'Your account is not yet activated. Please check your email for verification instructions.';
                    }

                    $this->session->set_flashdata('error', $error_message);
                    redirect('auth/teacher_login');
                }
            }
        }

        // Get OAuth URLs
        $data = [
            'google_auth_url' => $this->_get_google_auth_url('teacher'),
            'title' => 'Teacher Login'
        ];
        // Render teacher login page
        $this->render('auth/teacher_login', $data);
    }
    /**
     * OAuth Register Teacher page
     */
    public function oauth_register_teacher()
    {
        // Check if OAuth profile exists in session
        $profile = $this->session->userdata('oauth_profile');
        $provider = $this->session->userdata('oauth_provider');

        if (!$profile || !$provider) {
            redirect('auth/login');
        }

        // Load Teacher model
        $this->load->model('Teacher_model');

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
            $this->form_validation->set_rules('gender', 'Gender', 'required|trim|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim');
            $this->form_validation->set_rules('qualification', 'Qualification', 'required|trim');
            $this->form_validation->set_rules('specialization', 'Specialization', 'required|trim');
            $this->form_validation->set_rules('experience_years', 'Experience Years', 'required|trim|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Get teacher data
                $teacher_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'qualification' => $this->input->post('qualification'),
                    'specialization' => $this->input->post('specialization'),
                    'experience_years' => $this->input->post('experience_years')
                ];

                // Log form submission for debugging
                log_message('debug', 'OAuth teacher registration form submitted: ' . json_encode($teacher_data));

                // Generate a username based on email
                $email = $profile['email'];
                $username = explode('@', $email)[0] . '_' . substr(md5(time()), 0, 6);

                // Prepare user data
                $user_data = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $this->User_model->generate_password(), // Generate a random password
                    'role' => 'teacher',
                    'is_active' => 1, // Active since email is verified via OAuth
                    'email_verified_at' => date('Y-m-d H:i:s')
                ];

                // Prepare OAuth data
                $oauth_data = [
                    'provider' => $provider,
                    'provider_user_id' => isset($profile['sub']) ? $profile['sub'] : (isset($profile['id']) ? $profile['id'] : '')
                ];

                // Start transaction
                $this->db->trans_start();

                try {
                    // Create user with OAuth account
                    $user_id = $this->User_model->create_oauth_user($user_data, $oauth_data);
                    log_message('debug', 'User created with ID: ' . $user_id);

                    if ($user_id) {
                        // Add user_id to teacher data
                        $teacher_data['user_id'] = $user_id;

                        // Create teacher
                        $teacher_id = $this->Teacher_model->create_teacher($teacher_data);
                        log_message('debug', 'Teacher created with ID: ' . $teacher_id);

                        if ($teacher_id) {
                            // Generate NIG
                            $nig_generated = $this->Teacher_model->generate_nig($teacher_id);
                            log_message('debug', 'NIG generated: ' . ($nig_generated ? 'true' : 'false'));

                            // Get updated teacher with NIG
                            $teacher = $this->Teacher_model->get($teacher_id);

                            if (!$teacher) {
                                throw new Exception("Unable to retrieve teacher after creation");
                            }

                            // Generate new password
                            $password = $this->User_model->generate_password();

                            // Update user password
                            $pwd_updated = $this->User_model->update_password($user_id, $password);
                            log_message('debug', 'Password updated: ' . ($pwd_updated ? 'true' : 'false'));

                            // Try to send email
                            try {
                                // Send NIG and password to user
                                $this->_send_nig_password_email(
                                    $user_data['email'],
                                    $teacher_data['full_name'],
                                    $teacher->nig,
                                    $password
                                );
                                log_message('debug', 'Email sent to: ' . $user_data['email']);
                            } catch (Exception $e) {
                                log_message('error', 'Failed to send email: ' . $e->getMessage());
                                // Continue anyway - email failure shouldn't block registration
                            }

                            // Complete transaction
                            $this->db->trans_complete();

                            if ($this->db->trans_status() === FALSE) {
                                // Transaction failed for some reason
                                log_message('error', 'Transaction failed: ' . $this->db->error()['message']);
                                $this->session->set_flashdata('error', 'Failed to complete registration. Database transaction error.');
                                redirect('auth/oauth_register_teacher');
                            }

                            // Clear OAuth session data
                            $this->session->unset_userdata(['oauth_profile', 'oauth_provider']);

                            // Log registration
                            $this->log_library->info('New teacher registered via OAuth', ['user_id' => $user_id, 'provider' => $provider]);

                            // Set flash message
                            $this->session->set_flashdata('success', 'Registration successful! Your Teacher ID (NIG) and password have been sent to your email.');

                            // Login user
                            $user = $this->User_model->get($user_id);
                            $this->_login_user($user);
                        } else {
                            // Set flash message
                            log_message('error', 'Failed to create teacher profile');
                            $this->session->set_flashdata('error', 'Failed to create teacher profile. Please try again or contact support.');

                            // Rollback transaction
                            $this->db->trans_rollback();

                            redirect('auth/oauth_register_teacher');
                        }
                    } else {
                        // Set flash message
                        log_message('error', 'Failed to create user account');
                        $this->session->set_flashdata('error', 'Failed to create user account. Please try again or contact support.');

                        // Rollback transaction
                        $this->db->trans_rollback();

                        redirect('auth/oauth_register_teacher');
                    }
                } catch (Exception $e) {
                    // Log the exception
                    log_message('error', 'Exception during OAuth registration: ' . $e->getMessage());

                    // Rollback transaction
                    $this->db->trans_rollback();

                    // Set flash message
                    $this->session->set_flashdata('error', 'Registration failed: ' . $e->getMessage());

                    // Redirect back to the form
                    redirect('auth/oauth_register_teacher');
                }
            }
        }

        // Set view data
        $data = [
            'profile' => $profile,
            'provider' => $provider,
            'title' => 'Complete Teacher Registration'
        ];

        // Render OAuth register teacher page
        $this->render('auth/oauth_register_teacher', $data);
    }
}
