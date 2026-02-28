<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\admin\Auth.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin Auth Controller
 * Handles admin authentication
 */
class Auth extends CI_Controller {

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load necessary libraries and models
        $this->load->library(['session', 'form_validation']);
        $this->load->helper(['url', 'form', 'security', 'theme']); // Tambahkan 'theme' di sini
        $this->load->model('User_model');
        $this->load->model('Admin_model');
        
        // Load the view template
        $this->template = 'layouts/auth';
    }
    
    /**
     * Render view with the template
     * 
     * @param string $view View to render
     * @param array $data Data to pass to the view
     * @param bool $return Whether to return the view as string
     * @return mixed
     */
    protected function render($view, $data = array(), $return = false) {
        // Set base data
        $base_data = [
            'theme' => $this->session->userdata('theme') ?: 'light',
            // Add flash messages to base data
            'flash_success' => $this->session->flashdata('success'),
            'flash_error' => $this->session->flashdata('error'),
            'flash_warning' => $this->session->flashdata('warning'),
            'flash_info' => $this->session->flashdata('info')
        ];
        
        // Merge view data
        $data = array_merge($base_data, $data);
        
        // Set view content to be used in template
        $data['content'] = $this->load->view($view, $data, true);
        
        // Render the template
        return $this->load->view($this->template, $data, $return);
    }

    /**
     * Admin login page
     */
    public function login() {
        // Check if user is already logged in as admin
        if ($this->session->userdata('user_id') && $this->session->userdata('role') === 'admin') {
            redirect('admin/dashboard');
        }
        
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
            $this->form_validation->set_rules('password', 'Password', 'required|trim');
            
            if ($this->form_validation->run() === TRUE) {
                $email = $this->input->post('email');
                $password = $this->input->post('password');
                $remember = $this->input->post('remember') ? TRUE : FALSE;
                
                // Authenticate admin
                $user = $this->User_model->authenticate($email, $password);
                
                if ($user && $user->role === 'admin') {
                    // Set session data
                    $session_data = [
                        'user_id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role
                    ];
                    
                    $this->session->set_userdata($session_data);
                    
                    // Set remember me cookie if requested
                    if ($remember && method_exists($this, '_set_remember_me')) {
                        $this->_set_remember_me($user->id);
                    }
                    
                    // Log successful login
                    if (class_exists('Log_library')) {
                        $this->log_library->info('Admin logged in successfully', ['user_id' => $user->id]);
                    }
                    
                    // Redirect to dashboard
                    redirect('admin/dashboard');
                } else {
                    // Set error message
                    $this->session->set_flashdata('error', 'Invalid email or password, or you do not have administrator privileges.');
                    redirect('admin/login');
                }
            }
        }
        
        // Set view data
        $data = [
            'title' => 'Admin Login'
        ];
        
        // Render login page
        $this->render('admin/auth/login', $data);
    }
    
    /**
     * Admin logout
     */
    public function logout() {
        // Log the logout
        if ($this->session->userdata('user_id') && class_exists('Log_library')) {
            $this->log_library->info('Admin logged out', ['user_id' => $this->session->userdata('user_id')]);
        }
        
        // Clear session
        $this->session->unset_userdata([
            'user_id',
            'username',
            'email',
            'role',
            'redirect_url'
        ]);
        
        // Clear remember me cookie if exists
        if (function_exists('delete_cookie')) {
            delete_cookie('remember_token');
        }
        
        // Destroy session
        $this->session->sess_destroy();
        
        // Redirect to login page
        redirect('admin/login');
    }
}