<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\User_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * User Model
 * Handles user-related database operations
 */
class User_model extends MY_Model
{

    // Database table
    protected $table = 'users';

    // Fillable fields
    protected $fillable = ['username', 'email', 'password', 'role', 'is_active'];

    // Validation rules
    protected $rules = [
        'username' => 'trim|required|min_length[4]|max_length[50]|is_unique[users.username]',
        'email' => 'trim|required|valid_email|is_unique[users.email]',
        'password' => 'trim|required|min_length[8]',
        'role' => 'trim|required|in_list[admin,student,teacher]'
    ];

    // Relationships
    protected $with = [
        'student' => [
            'model' => 'Student_model',
            'type' => 'has_one',
            'foreign_key' => 'user_id'
        ],
        'admin' => [
            'model' => 'Admin_model',
            'type' => 'has_one',
            'foreign_key' => 'user_id'
        ],
        'teacher' => [
            'model' => 'Teacher_model',
            'type' => 'has_one',
            'foreign_key' => 'user_id'
        ],
        'preferences' => [
            'model' => 'Preference_model',
            'type' => 'has_one',
            'foreign_key' => 'user_id'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load related models to prevent "Undefined property" errors
        $this->load->model('Student_model', 'student_model');
        $this->load->model('Admin_model', 'admin_model');
        $this->load->model('Teacher_model', 'teacher_model');
        $this->load->model('Preference_model', 'preference_model');
    }

    /**
     * Create a new user
     * 
     * @param array $data User data
     * @return int|bool User ID on success, false on failure
     */
    /**
     * Create a new user
     * 
     * @param array $data User data
     * @return int|bool User ID on success, false on failure
     */
    public function create_user($data)
    {
        // Log the data being passed to create_user
        log_message('debug', 'Attempting to insert into users: ' . json_encode($data));

        // Hash password
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        // Generate verification token if not provided
        if (!isset($data['verification_token']) || empty($data['verification_token'])) {
            $data['verification_token'] = $this->generate_token();
            log_message('debug', 'Generated verification token in create_user: ' . substr($data['verification_token'], 0, 8) . '...');
        } else {
            log_message('debug', 'Using provided verification token: ' . substr($data['verification_token'], 0, 8) . '...');
        }

        // Insert user
        $user_id = $this->insert($data);

        if ($user_id) {
            // Double check that verification token was saved
            $user = $this->get($user_id);
            if (empty($user->verification_token)) {
                log_message('error', 'Verification token not saved correctly. Attempting direct update.');
                $this->db->where('id', $user_id);
                $this->db->update('users', ['verification_token' => $data['verification_token']]);
            }
        }

        return $user_id;
    }

    /**
     * Get user by email
     * 
     * @param string $email User email
     * @return object|null User object or null if not found
     */
    public function get_by_email($email)
    {
        return $this->get_by(['email' => $email]);
    }

    /**
     * Get user by username
     * 
     * @param string $username Username
     * @return object|null User object or null if not found
     */
    public function get_by_username($username)
    {
        return $this->get_by(['username' => $username]);
    }

    /**
     * Get user by verification token
     * 
     * @param string $token Verification token
     * @return object|null User object or null if not found
     */
    public function get_by_verification_token($token)
    {
        return $this->get_by(['verification_token' => $token]);
    }

    /**
     * Get user by password reset token
     * 
     * @param string $token Password reset token
     * @return object|null User object or null if not found
     */
    public function get_by_reset_token($token)
    {
        return $this->get_by(['password_reset_token' => $token]);
    }

    /**
     * Verify user email
     * 
     * @param int $user_id User ID
     * @return bool Success or failure
     */
    /**
     * Verify user email
     * 
     * @param int $user_id User ID
     * @return bool Success or failure
     */
    public function verify_email($user_id)
    {
        // Log the verification attempt
        log_message('debug', 'Attempting to verify email for user ID: ' . $user_id);

        // Get current user data to ensure we're updating the correct record
        $user = $this->get($user_id);
        if (!$user) {
            log_message('error', 'Cannot verify non-existent user: ' . $user_id);
            return false;
        }

        // Prepare update data
        $update_data = [
            'is_active' => 1,
            'email_verified_at' => date('Y-m-d H:i:s'),
            'verification_token' => null
        ];

        // Log the update attempt
        log_message('debug', 'Updating user ' . $user_id . ' with verification data: ' . json_encode($update_data));

        // Use direct query for better debugging
        $this->db->where('id', $user_id);
        $result = $this->db->update('users', $update_data);

        // Check if update was successful
        if ($result) {
            log_message('debug', 'Email verification successful for user ID: ' . $user_id);
            return true;
        } else {
            log_message('error', 'Email verification failed for user ID: ' . $user_id . '. Database error: ' . $this->db->error()['message']);
            return false;
        }
    }
    /**
     * Authenticate user
     * 
     * @param string $identity NIM, username or email
     * @param string $password Password
     * @return object|bool User object on success, false on failure
     */
    public function authenticate($identity, $password)
    {
        // Check if identity is email or username or NIM/NIG
        $is_email = filter_var($identity, FILTER_VALIDATE_EMAIL);

        // Log authentication attempt
        log_message('debug', 'Authenticating user with identity: ' . $identity);

        // Get user by email, username, or NIM/NIG
        if ($is_email) {
            log_message('debug', 'Identity is an email');
            $user = $this->get_by_email($identity);
        } else {
            // Check if it's a NIM (try to find in students table)
            $this->load->model('Student_model');
            $student = $this->Student_model->get_by_nim($identity);

            if ($student) {
                log_message('debug', 'Identity is a NIM, found student ID: ' . $student->id);
                // Get user linked to this student
                $user = $this->get($student->user_id);
            } else {
                // Check if it's a NIG (try to find in teachers table)
                $this->load->model('Teacher_model');
                $teacher = $this->Teacher_model->get_by_nig($identity);

                if ($teacher) {
                    log_message('debug', 'Identity is a NIG, found teacher ID: ' . $teacher->id);
                    // Get user linked to this teacher
                    $user = $this->get($teacher->user_id);
                } else {
                    log_message('debug', 'Identity is not a NIM/NIG, trying as username');
                    // Try as username
                    $user = $this->get_by_username($identity);
                }
            }
        }

        // Check if user exists
        if (!$user) {
            log_message('debug', 'No user found with identity: ' . $identity);
            return false;
        }

        // Check if user is active
        if (!$user->is_active) {
            log_message('debug', 'User is not active: ' . $user->id);
            return false;
        }

        // Verify password
        if (!password_verify($password, $user->password)) {
            log_message('debug', 'Password verification failed for user: ' . $user->id);
            return false;
        }

        // Log successful authentication
        log_message('debug', 'Authentication successful for user: ' . $user->id);

        // Return user
        return $user;
    }
    /**
     * Update password
     * 
     * @param int $user_id User ID
     * @param string $password New password
     * @return bool Success or failure
     */
    public function update_password($user_id, $password)
    {
        return $this->update($user_id, [
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'password_reset_token' => null,
            'password_reset_expires' => null
        ]);
    }

    /**
     * Create password reset token
     * 
     * @param int $user_id User ID
     * @return string|bool Reset token on success, false on failure
     */
    public function create_reset_token($user_id)
    {
        // Generate token
        $token = $this->generate_token();

        // Set expiration time (24 hours)
        $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

        // Update user
        $updated = $this->update($user_id, [
            'password_reset_token' => $token,
            'password_reset_expires' => $expires
        ]);

        // Return token on success
        if ($updated) {
            return $token;
        }

        return false;
    }

    /**
     * Check if reset token is valid
     * 
     * @param string $token Reset token
     * @return bool Token is valid or not
     */
    public function is_reset_token_valid($token)
    {
        // Get user by token
        $user = $this->get_by_reset_token($token);

        // Check if user exists
        if (!$user) {
            return false;
        }

        // Check if token has expired
        if (strtotime($user->password_reset_expires) < time()) {
            return false;
        }

        return true;
    }

    /**
     * Generate a random token
     * 
     * @return string Random token
     */
    /**
     * Generate a random token
     * 
     * @return string Random token
     */
    public function generate_token()
    {
        if (function_exists('random_bytes')) {
            $token = bin2hex(random_bytes(32));
        } else {
            $token = bin2hex(openssl_random_pseudo_bytes(32));
        }

        // Log token generation for debugging
        log_message('debug', 'Generated new token: ' . substr($token, 0, 8) . '... (' . strlen($token) . ' characters)');

        return $token;
    }

    /**
     * Get user with additional details
     * 
     * @param int $user_id User ID
     * @return object|null User object with details
     */
    public function get_user_with_details($user_id)
    {
        // Get basic user
        $user = $this->get($user_id);

        // Return null if user not found
        if (!$user) {
            return null;
        }

        // Add role-specific details
        if ($user->role === 'student') {
            $user->student = $this->student_model->get_by_user_id($user_id);
            if ($user->student) {
                $user->details = $user->student;
            }
        } elseif ($user->role === 'admin') {
            $user->admin = $this->admin_model->get_by_user_id($user_id);
            if ($user->admin) {
                $user->details = $user->admin;
            }
        } elseif ($user->role === 'teacher') {
            $user->teacher = $this->teacher_model->get_by_user_id($user_id);
            if ($user->teacher) {
                $user->details = $user->teacher;
            }
        }

        // Add preferences
        $user->preferences = $this->preference_model->get_by_user_id($user_id);

        return $user;
    }

    /**
     * Create OAuth user
     * 
     * @param array $data User data
     * @param array $oauth_data OAuth data
     * @return int|bool User ID on success, false on failure
     */
    public function create_oauth_user($data, $oauth_data)
    {
        // Create user
        $user_id = $this->create_user($data);

        // Create OAuth account
        if ($user_id) {
            $this->load->model('Oauth_model');
            $oauth_data['user_id'] = $user_id;
            $this->Oauth_model->insert($oauth_data);
        }

        return $user_id;
    }

    /**
     * Generate a random password
     * 
     * @param int $length Password length
     * @return string Random password
     */
    public function generate_password($length = 10)
    {
        // Define character sets
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $special = '!@#$%^&*()-_=+';

        // Combine all character sets
        $all = $uppercase . $lowercase . $numbers . $special;

        // Initialize password
        $password = '';

        // Add one character from each set
        $password .= $uppercase[rand(0, strlen($uppercase) - 1)];
        $password .= $lowercase[rand(0, strlen($lowercase) - 1)];
        $password .= $numbers[rand(0, strlen($numbers) - 1)];
        $password .= $special[rand(0, strlen($special) - 1)];

        // Fill the rest with random characters
        for ($i = 4; $i < $length; $i++) {
            $password .= $all[rand(0, strlen($all) - 1)];
        }

        // Shuffle the password
        $password = str_shuffle($password);

        return $password;
    }
    public function get_unlinked_users_dropdown($role)
    {
        if ($role !== 'student' && $role !== 'teacher') {
            return ['' => '-- Invalid Role --'];
        }

        $profile_table = $role . 's'; // 'students' or 'teachers'

        $this->db->select('users.id, users.username, users.email');
        $this->db->from($this->table); // 'users' table
        $this->db->join($profile_table, "{$profile_table}.user_id = users.id", 'left');
        $this->db->where('users.role', $role);
        $this->db->where("{$profile_table}.id IS NULL"); // The key condition: find users with no profile link
        $this->db->where('users.is_active', 1);
        $this->db->order_by('users.username', 'ASC');

        $query = $this->db->get();
        $users = $query->result();

        $options = ['' => '-- Select User Account --'];
        foreach ($users as $user) {
            $options[$user->id] = $user->username . ' (' . $user->email . ')';
        }

        return $options;
    }
}
