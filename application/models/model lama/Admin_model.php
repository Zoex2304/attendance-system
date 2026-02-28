<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Admin_model.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin Model
 * Handles admin-related database operations
 */
class Admin_model extends MY_Model {
    
    // Database table
    protected $table = 'admins';
    
    // Fillable fields
    protected $fillable = ['user_id', 'full_name', 'position'];
    
    // Validation rules
    protected $rules = [
        'user_id' => 'trim|required|is_unique[admins.user_id]',
        'full_name' => 'trim|required|min_length[3]|max_length[100]',
        'position' => 'trim|required|max_length[100]'
    ];
    
    // Relationships
    protected $with = [
        'user' => [
            'model' => 'User_model',
            'type' => 'belongs_to',
            'foreign_key' => 'user_id'
        ]
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Create admin
     * 
     * @param array $data Admin data
     * @return int|bool Admin ID on success, false on failure
     */
    public function create_admin($data) {
        try {
            // Verify user_id exists
            $this->load->model('User_model');
            $user = $this->User_model->get($data['user_id']);
            if (!$user) {
                log_message('error', 'User ID does not exist: ' . $data['user_id']);
                return false;
            }
            
            // Check if user_id is already in use
            $existing = $this->get_by(['user_id' => $data['user_id']]);
            if ($existing) {
                log_message('error', 'User ID is already linked to an admin profile: ' . $data['user_id']);
                return false;
            }
            
            // Insert admin
            $admin_id = parent::insert($data);
            
            if (!$admin_id) {
                log_message('error', 'Failed to insert admin: ' . $this->db->error()['message']);
                return false;
            }
            
            log_message('debug', 'Admin created successfully with ID: ' . $admin_id);
            return $admin_id;
            
        } catch (Exception $e) {
            log_message('error', 'Exception in create_admin: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get admin by user ID
     * 
     * @param int $user_id User ID
     * @return object|null Admin object or null if not found
     */
    public function get_by_user_id($user_id) {
        return $this->get_by(['user_id' => $user_id]);
    }
    
     /**
     * Get admin with details
     * 
     * @param int $admin_id Admin ID
     * @return object|null Admin with details or null if not found
     */
    public function get_with_details($admin_id) {
        return $this->get($admin_id, ['with' => ['user']]);
    }
    
    /**
     * Get admins with search filters
     * 
     * @param array $filters Search filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Admins
     */
    public function get_admins_with_filters($filters = [], $limit = 10, $offset = 0) {
        // Build query
        $this->db->select('admins.*, users.username, users.email, users.is_active');
        $this->db->join('users', 'users.id = admins.user_id');
        
        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('admins.full_name', $filters['search']);
            $this->db->or_like('admins.position', $filters['search']);
            $this->db->or_like('users.email', $filters['search']);
            $this->db->group_end();
        }
        
        if (isset($filters['position']) && $filters['position']) {
            $this->db->where('admins.position', $filters['position']);
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('users.is_active', $filters['is_active']);
        }
        
        // Order by
        $this->db->order_by('admins.id', 'DESC');
        
        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        // Execute query
        $query = $this->db->get($this->table);
        
        // Return results
        return $query->result();
    }
    
    /**
     * Count admins with search filters
     * 
     * @param array $filters Search filters
     * @return int Count
     */
    public function count_admins_with_filters($filters = []) {
        // Build query
        $this->db->select('admins.id');
        $this->db->join('users', 'users.id = admins.user_id');
        
        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('admins.full_name', $filters['search']);
            $this->db->or_like('admins.position', $filters['search']);
            $this->db->or_like('users.email', $filters['search']);
            $this->db->group_end();
        }
        
        if (isset($filters['position']) && $filters['position']) {
            $this->db->where('admins.position', $filters['position']);
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('users.is_active', $filters['is_active']);
        }
        
        // Count results
        return $this->db->count_all_results($this->table);
    }
      /**
     * Check if admin exists by email
     * 
     * @param string $email Email to check
     * @return bool True if exists, false otherwise
     */
    public function exists_by_email($email) {
        $this->db->select('admins.*');
        $this->db->from($this->table);
        $this->db->join('users', 'users.id = admins.user_id');
        $this->db->where('users.email', $email);
        
        return ($this->db->count_all_results() > 0);
    }
    /**
     * Create default admin if no admin exists
     * 
     * @param string $email Admin email
     * @param string $password Admin password
     * @param string $full_name Admin full name
     * @return int|bool Admin ID on success, false on failure
     */
    public function create_default_admin($email, $password, $full_name = 'System Administrator') {
        // Check if any admin exists
        $admin_count = $this->db->count_all($this->table);
        
        if ($admin_count > 0) {
            // Admins already exist
            return false;
        }
        
        // Check if email already exists
        $this->load->model('User_model');
        $existing_user = $this->User_model->get_by_email($email);
        
        if ($existing_user) {
            // Email already taken
            return false;
        }
        
        // Start transaction
        $this->db->trans_start();
        
        // Create user
        $user_data = [
            'username' => 'admin_' . substr(md5(time()), 0, 8),
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'is_active' => 1,
            'email_verified_at' => date('Y-m-d H:i:s')
        ];
        
        $user_id = $this->User_model->insert($user_data);
        
        if (!$user_id) {
            // Failed to create user
            $this->db->trans_rollback();
            return false;
        }
        
        // Create admin
        $admin_data = [
            'user_id' => $user_id,
            'full_name' => $full_name,
            'position' => 'System Administrator'
        ];
        
        $admin_id = $this->insert($admin_data);
        
        if (!$admin_id) {
            // Failed to create admin
            $this->db->trans_rollback();
            return false;
        }
        
        // Complete transaction
        $this->db->trans_complete();
        
        if ($this->db->trans_status() === FALSE) {
            return false;
        }
        
        return $admin_id;
    }
}