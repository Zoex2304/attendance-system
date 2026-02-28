<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Debug.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Debug Controller
 * 
 * This controller is for debugging purposes and should be removed in production.
 */
class Debug extends CI_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        // Only allow this controller in development environment
        if (ENVIRONMENT !== 'development') {
            show_error('This debugging controller is only available in development environment.', 403);
        }
    }
    
    /**
     * Index page - show links to debug functions
     */
    public function index() {
        echo '<h1>Debug Tools</h1>';
        echo '<ul>';
        echo '<li><a href="' . site_url('debug/check_database') . '">Check Database</a></li>';
        echo '<li><a href="' . site_url('debug/test_student_creation') . '">Test Student Creation</a></li>';
        echo '<li><a href="' . site_url('debug/test_oauth_user_creation') . '">Test OAuth User Creation</a></li>';
        echo '<li><a href="' . site_url('debug/view_logs') . '">View Logs</a></li>';
        echo '</ul>';
    }
    
    /**
     * Check database tables and constraints
     */
    public function check_database() {
        $this->load->database();
        
        echo '<h1>Database Check</h1>';
        
        // Check if tables exist
        $tables = ['users', 'students', 'programs', 'oauth_accounts', 'preferences'];
        foreach ($tables as $table) {
            echo '<h2>Table: ' . $table . '</h2>';
            if ($this->db->table_exists($table)) {
                echo '<p class="success">Table exists</p>';
                
                // Show table structure
                echo '<h3>Structure:</h3>';
                echo '<pre>';
                $fields = $this->db->field_data($table);
                foreach ($fields as $field) {
                    echo $field->name . ' - ' . $field->type . '(' . $field->max_length . ') ' . 
                         ($field->primary_key ? 'PRIMARY KEY' : '') . 
                         (isset($field->default) ? ' DEFAULT ' . $field->default : '') . 
                         "\n";
                }
                echo '</pre>';
                
                // Show foreign keys
                echo '<h3>Foreign Keys:</h3>';
                echo '<pre>';
                $query = $this->db->query("
                    SELECT 
                        TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
                    FROM 
                        INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                    WHERE 
                        REFERENCED_TABLE_SCHEMA = DATABASE() AND
                        TABLE_NAME = '{$table}'
                ");
                if ($query->num_rows() > 0) {
                    foreach ($query->result() as $row) {
                        echo $row->COLUMN_NAME . ' -> ' . $row->REFERENCED_TABLE_NAME . '.' . $row->REFERENCED_COLUMN_NAME . "\n";
                    }
                } else {
                    echo 'No foreign keys found.';
                }
                echo '</pre>';
                
                // Show record count
                $count = $this->db->count_all($table);
                echo '<p>Records: ' . $count . '</p>';
                
                // Show a few records if any exist
                if ($count > 0) {
                    echo '<h3>Sample Records:</h3>';
                    $query = $this->db->get($table, 5);
                    echo '<pre>';
                    print_r($query->result_array());
                    echo '</pre>';
                }
            } else {
                echo '<p class="error">Table does not exist!</p>';
            }
            echo '<hr>';
        }
        
        // Check for program data
        echo '<h2>Program Records</h2>';
        $query = $this->db->get('programs');
        if ($query->num_rows() > 0) {
            echo '<table border="1" cellpadding="5">';
            echo '<tr><th>ID</th><th>Code</th><th>Name</th><th>Faculty</th></tr>';
            foreach ($query->result() as $row) {
                echo "<tr><td>{$row->id}</td><td>{$row->code}</td><td>{$row->name}</td><td>{$row->faculty}</td></tr>";
            }
            echo '</table>';
        } else {
            echo '<p class="error">No programs found in the database! This might be causing the registration issue.</p>';
            echo '<p>You should add at least one program record.</p>';
        }
    }
    
    /**
     * Test student creation
     */
    public function test_student_creation() {
        $this->load->model('Student_model');
        
        echo '<h1>Test Student Creation</h1>';
        
        // First check if the program and user exist
        $this->load->model('Program_model');
        $programs = $this->Program_model->get_all();
        if (empty($programs)) {
            echo '<p class="error">No programs found in the database! You need to create at least one program first.</p>';
            return;
        }
        
        $this->load->model('User_model');
        $users = $this->User_model->get_all();
        if (empty($users)) {
            echo '<p class="error">No users found in the database! You need to create at least one user first.</p>';
            return;
        }
        
        // Form to test student creation
        echo '<form method="post" action="' . site_url('debug/test_student_create_submit') . '">';
        
        // User selection
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; font-weight: bold;">Select User:</label>';
        echo '<select name="user_id" required>';
        echo '<option value="">-- Select User --</option>';
        foreach ($users as $user) {
            echo '<option value="' . $user->id . '">' . $user->username . ' (' . $user->email . ')</option>';
        }
        echo '</select>';
        echo '</div>';
        
        // Program selection
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; font-weight: bold;">Select Program:</label>';
        echo '<select name="program_id" required>';
        echo '<option value="">-- Select Program --</option>';
        foreach ($programs as $program) {
            echo '<option value="' . $program->id . '">' . $program->name . ' (' . $program->code . ')</option>';
        }
        echo '</select>';
        echo '</div>';
        
        // Other required fields
        $fields = [
            'full_name' => 'Full Name',
            'gender' => 'Gender (male/female/other)',
            'phone_number' => 'Phone Number',
            'previous_school' => 'Previous School',
            'current_school' => 'Current School',
            'enrollment_year' => 'Enrollment Year (e.g., 2023)'
        ];
        
        foreach ($fields as $field => $label) {
            echo '<div style="margin-bottom: 15px;">';
            echo '<label style="display: block; font-weight: bold;">' . $label . ':</label>';
            
            if ($field === 'gender') {
                echo '<select name="gender" required>';
                echo '<option value="">-- Select Gender --</option>';
                echo '<option value="male">Male</option>';
                echo '<option value="female">Female</option>';
                echo '<option value="other">Other</option>';
                echo '</select>';
            } else {
                echo '<input type="text" name="' . $field . '" required>';
            }
            
            echo '</div>';
        }
        
        echo '<button type="submit" style="padding: 8px 15px; background: #4CAF50; color: white; border: none; cursor: pointer;">Test Student Creation</button>';
        echo '</form>';
    }
    
    /**
     * Handle test student creation form submission
     */
    public function test_student_create_submit() {
        $this->load->model('Student_model');
        
        echo '<h1>Test Student Creation Result</h1>';
        
        // Get form data
        $data = [
            'user_id' => $this->input->post('user_id'),
            'program_id' => $this->input->post('program_id'),
            'full_name' => $this->input->post('full_name'),
            'gender' => $this->input->post('gender'),
            'phone_number' => $this->input->post('phone_number'),
            'previous_school' => $this->input->post('previous_school'),
            'current_school' => $this->input->post('current_school'),
            'enrollment_year' => $this->input->post('enrollment_year')
        ];
        
        // Display the data to be inserted
        echo '<h2>Data to be inserted:</h2>';
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        
        // Enable DB debugging
        $this->db->db_debug = TRUE;
        
        // Try to create student
        try {
            $student_id = $this->Student_model->create_student($data);
            
            if ($student_id) {
                echo '<div style="padding: 15px; margin: 15px 0; background-color: #DFF2BF; color: #4F8A10; border: 1px solid #4F8A10;">';
                echo '<h2>Success!</h2>';
                echo '<p>Student created successfully with ID: ' . $student_id . '</p>';
                
                // Try to generate NIM
                $nim_result = $this->Student_model->generate_nim($student_id);
                if ($nim_result) {
                    $student = $this->Student_model->get($student_id);
                    echo '<p>NIM generated: ' . $student->nim . '</p>';
                } else {
                    echo '<p style="color: #D8000C;">Failed to generate NIM!</p>';
                }
                
                echo '</div>';
            } else {
                echo '<div style="padding: 15px; margin: 15px 0; background-color: #FFBABA; color: #D8000C; border: 1px solid #D8000C;">';
                echo '<h2>Failed!</h2>';
                echo '<p>Failed to create student.</p>';
                echo '<p>Validation Errors: ' . validation_errors() . '</p>';
                echo '<p>DB Error: ' . $this->db->error()['message'] . '</p>';
                echo '</div>';
            }
        } catch (Exception $e) {
            echo '<div style="padding: 15px; margin: 15px 0; background-color: #FFBABA; color: #D8000C; border: 1px solid #D8000C;">';
            echo '<h2>Exception!</h2>';
            echo '<p>' . $e->getMessage() . '</p>';
            echo '</div>';
        }
        
        echo '<p><a href="' . site_url('debug/test_student_creation') . '">Back to Student Creation Test</a></p>';
    }
    
    /**
     * Test OAuth user creation
     */
    public function test_oauth_user_creation() {
        $this->load->model('User_model');
        
        echo '<h1>Test OAuth User Creation</h1>';
        
        // Form to test OAuth user creation
        echo '<form method="post" action="' . site_url('debug/test_oauth_user_create_submit') . '">';
        
        // User fields
        $user_fields = [
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'role' => 'Role (admin/student)'
        ];
        
        echo '<h2>User Data</h2>';
        foreach ($user_fields as $field => $label) {
            echo '<div style="margin-bottom: 15px;">';
            echo '<label style="display: block; font-weight: bold;">' . $label . ':</label>';
            
            if ($field === 'role') {
                echo '<select name="role" required>';
                echo '<option value="student">Student</option>';
                echo '<option value="admin">Admin</option>';
                echo '</select>';
            } else {
                $value = ($field === 'username') ? 'test_' . time() : 
                        (($field === 'email') ? 'test_' . time() . '@example.com' : '');
                
                echo '<input type="text" name="' . $field . '" value="' . $value . '" required>';
            }
            
            echo '</div>';
        }
        
        // OAuth fields
        echo '<h2>OAuth Data</h2>';
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; font-weight: bold;">Provider:</label>';
        echo '<select name="provider" required>';
        echo '<option value="google">Google</option>';
        echo '<option value="facebook">Facebook</option>';
        echo '<option value="microsoft">Microsoft</option>';
        echo '</select>';
        echo '</div>';
        
        echo '<div style="margin-bottom: 15px;">';
        echo '<label style="display: block; font-weight: bold;">Provider User ID:</label>';
        echo '<input type="text" name="provider_user_id" value="test_provider_id_' . time() . '" required>';
        echo '</div>';
        
        echo '<button type="submit" style="padding: 8px 15px; background: #4CAF50; color: white; border: none; cursor: pointer;">Test OAuth User Creation</button>';
        echo '</form>';
    }
    
    /**
     * Handle test OAuth user creation form submission
     */
    public function test_oauth_user_create_submit() {
        $this->load->model('User_model');
        
        echo '<h1>Test OAuth User Creation Result</h1>';
        
        // Get user data
        $user_data = [
            'username' => $this->input->post('username'),
            'email' => $this->input->post('email'),
            'password' => $this->input->post('password'),
            'role' => $this->input->post('role'),
            'is_active' => 1,
            'email_verified_at' => date('Y-m-d H:i:s')
        ];
        
        // Get OAuth data
        $oauth_data = [
            'provider' => $this->input->post('provider'),
            'provider_user_id' => $this->input->post('provider_user_id')
        ];
        
        // Display the data to be inserted
        echo '<h2>User data:</h2>';
        echo '<pre>';
        print_r($user_data);
        echo '</pre>';
        
        echo '<h2>OAuth data:</h2>';
        echo '<pre>';
        print_r($oauth_data);
        echo '</pre>';
        
        // Enable DB debugging
        $this->db->db_debug = TRUE;
        
        // Try to create OAuth user
        try {
            $user_id = $this->User_model->create_oauth_user($user_data, $oauth_data);
            
            if ($user_id) {
                echo '<div style="padding: 15px; margin: 15px 0; background-color: #DFF2BF; color: #4F8A10; border: 1px solid #4F8A10;">';
                echo '<h2>Success!</h2>';
                echo '<p>OAuth user created successfully with ID: ' . $user_id . '</p>';
                echo '</div>';
            } else {
                echo '<div style="padding: 15px; margin: 15px 0; background-color: #FFBABA; color: #D8000C; border: 1px solid #D8000C;">';
                echo '<h2>Failed!</h2>';
                echo '<p>Failed to create OAuth user.</p>';
                echo '<p>Validation Errors: ' . validation_errors() . '</p>';
                echo '<p>DB Error: ' . $this->db->error()['message'] . '</p>';
                echo '</div>';
            }
        } catch (Exception $e) {
            echo '<div style="padding: 15px; margin: 15px 0; background-color: #FFBABA; color: #D8000C; border: 1px solid #D8000C;">';
            echo '<h2>Exception!</h2>';
            echo '<p>' . $e->getMessage() . '</p>';
            echo '</div>';
        }
        
        echo '<p><a href="' . site_url('debug/test_oauth_user_creation') . '">Back to OAuth User Creation Test</a></p>';
    }
    
    /**
     * View application logs
     */
    public function view_logs() {
        echo '<h1>Application Logs</h1>';
        
        $log_path = APPPATH . 'logs/';
        $log_files = glob($log_path . 'log-*.php');
        
        // Sort files by modification time (newest first)
        usort($log_files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        // Show dropdown to select log file
        echo '<form method="get">';
        echo '<select name="log_file" onchange="this.form.submit()">';
        foreach ($log_files as $file) {
            $filename = basename($file);
            $selected = ($this->input->get('log_file') === $filename) ? 'selected' : '';
            echo '<option value="' . $filename . '" ' . $selected . '>' . $filename . '</option>';
        }
        echo '</select>';
        echo '</form>';
        
        // Show log file content
        $selected_file = $this->input->get('log_file');
        if ($selected_file && in_array($log_path . $selected_file, $log_files)) {
            $content = file_get_contents($log_path . $selected_file);
            
            // Remove PHP opening tags
            $content = str_replace('<?php defined(\'BASEPATH\') OR exit(\'No direct script access allowed\'); ?>', '', $content);
            
            // Highlight error logs
            $content = preg_replace('/(ERROR.+)/', '<span style="color: red; font-weight: bold;">$1</span>', $content);
            
            // Display the log
            echo '<div style="margin-top: 20px; background: #f5f5f5; padding: 10px; border: 1px solid #ccc; max-height: 600px; overflow-y: auto;">';
            echo '<pre>' . $content . '</pre>';
            echo '</div>';
        }
    }
    
    /**
     * Add a test program
     */
    public function add_test_program() {
        $this->load->model('Program_model');
        
        // Check if there are already programs
        $programs = $this->Program_model->get_all();
        if (!empty($programs)) {
            echo '<h1>Programs already exist</h1>';
            echo '<p>There are already programs in the database. No need to add a test program.</p>';
            echo '<table border="1" cellpadding="5">';
            echo '<tr><th>ID</th><th>Code</th><th>Name</th><th>Faculty</th></tr>';
            foreach ($programs as $program) {
                echo "<tr><td>{$program->id}</td><td>{$program->code}</td><td>{$program->name}</td><td>{$program->faculty}</td></tr>";
            }
            echo '</table>';
            return;
        }
        
        // Insert a test program
        $program_data = [
            'code' => 'CS',
            'name' => 'Computer Science',
            'faculty' => 'Engineering'
        ];
        
        $program_id = $this->Program_model->insert($program_data);
        
        if ($program_id) {
            echo '<h1>Test Program Added</h1>';
            echo '<p>A test program has been added with ID: ' . $program_id . '</p>';
            echo '<table border="1" cellpadding="5">';
            echo '<tr><th>ID</th><th>Code</th><th>Name</th><th>Faculty</th></tr>';
            echo "<tr><td>{$program_id}</td><td>{$program_data['code']}</td><td>{$program_data['name']}</td><td>{$program_data['faculty']}</td></tr>";
            echo '</table>';
        } else {
            echo '<h1>Failed to Add Test Program</h1>';
            echo '<p>There was a problem adding the test program.</p>';
            echo '<p>Error: ' . $this->db->error()['message'] . '</p>';
        }
    }
}