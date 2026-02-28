<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Base Controller for Attendance System
 * Extends CI_Controller with additional functionality
 */
class MY_Controller extends CI_Controller
{

    // Common data to be passed to views
    protected $data = array();

    // Default view template
    protected $template = 'layouts/default';

    // Theme settings (light/dark)
    protected $theme = 'light';

    // User data
    protected $user = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load necessary libraries
        $this->load->library(['session', 'form_validation', 'user_agent']);

        // Load necessary helpers
        $this->load->helper(['url', 'form', 'security', 'dotenv', 'theme', 'breadcrumb']);

        // Set default timezone
        date_default_timezone_set('Asia/Jakarta');

        // Check and deactivate expired attendance sessions
        $this->deactivate_expired_sessions();

        // Set user theme preference
        $this->set_theme();

        // Set common view data
        $this->set_common_data();

        // Check authentication if required
        $this->check_auth();

        // Log the page access
        $this->log_page_access();
    }

    /**
     * Deactivate expired attendance sessions
     * This function serves as an alternative to a cron job in local development environment
     */
    private function deactivate_expired_sessions()
    {
        // Check if we need to run the deactivation check
        // Only run once per minute to avoid unnecessary database queries
        $last_check = $this->session->userdata('last_session_cleanup');
        $current_time = time();
        
        // If no previous check or it's been more than 1 minute since last check
        if (!$last_check || ($current_time - $last_check) > 60) {
            // Load attendance session model
            $this->load->model('Attendance_session_model');
            
            // Get current date and time
            $current_date = date('Y-m-d');
            $current_time_str = date('H:i:s');
            
            // Find sessions that have ended
            $this->db->where("(session_date < '$current_date' OR (session_date = '$current_date' AND end_time < '$current_time_str'))");
            $this->db->where('is_active', 1);
            $this->db->update('attendance_sessions', ['is_active' => 0]);
            
            // Also deactivate any QR codes for those sessions
            $this->load->model('Qr_code_model');
            $this->Qr_code_model->cleanup_expired();
            
            // Update last check time
            $this->session->set_userdata('last_session_cleanup', $current_time);
            
            // Log the cleanup
            if ($this->db->affected_rows() > 0) {
                log_message('info', 'Deactivated ' . $this->db->affected_rows() . ' expired attendance sessions');
            }
        }
    }

    /**
     * Set breadcrumb data for views
     * 
     * @param string $title Current page title
     */
    protected function set_breadcrumb_data($title = '')
    {
        // Generate breadcrumb data using helper
        $breadcrumb_data = generate_breadcrumbs($title, $this->user, $this->uri);

        // Add breadcrumb data to view data
        $this->data['breadcrumbs'] = $breadcrumb_data['breadcrumbs'];
        $this->data['current_page'] = $breadcrumb_data['current_page'];
    }

    /**
     * Render view with the template
     * 
     * @param string $view View to render
     * @param array $data Data to pass to the view
     * @param bool $return Whether to return the view as string
     * @return mixed
     */
    protected function render($view, $data = array(), $return = false)
    {
        // Merge view data
        $this->data = array_merge($this->data, $data);

        // Set view content to be used in template
        $this->data['content'] = $this->load->view($view, $this->data, true);

        // Render the template
        return $this->load->view($this->template, $this->data, $return);
    }

    /**
     * Render a JSON response
     * 
     * @param mixed $data Data to encode as JSON
     * @param int $status HTTP status code
     * @return void
     */
    protected function json($data, $status = 200)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_status_header($status)
            ->set_output(json_encode($data));
    }

    /**
     * Set theme based on user preference or system default
     */
    private function set_theme()
    {
        // Check if user is logged in and has a theme preference
        if ($this->session->userdata('user_id')) {
            $this->load->model('Preference_model');
            $preference = $this->Preference_model->get_by_user_id($this->session->userdata('user_id'));

            if ($preference && isset($preference->theme)) {
                $this->theme = $preference->theme;

                // If theme is set to system, detect OS preference
                if ($this->theme === 'system') {
                    $this->theme = $this->detect_os_theme();
                }
            } else {
                // Use default theme from .env
                $this->theme = env('DEFAULT_THEME', 'light');
            }
        } else {
            // Use default theme from .env for non-logged in users
            $this->theme = env('DEFAULT_THEME', 'light');
        }

        // Set theme in session for access in views
        $this->session->set_userdata('theme', $this->theme);
    }

    /**
     * Detect OS theme preference (light/dark)
     * 
     * @return string
     */
    private function detect_os_theme()
    {
        // Get user agent
        $agent = $this->agent->agent_string();

        // Check if user's browser has prefers-color-scheme media feature
        if (isset($_SERVER['HTTP_SEC_CH_PREFERS_COLOR_SCHEME'])) {
            $scheme = $_SERVER['HTTP_SEC_CH_PREFERS_COLOR_SCHEME'];
            return ($scheme === 'dark') ? 'dark' : 'light';
        }

        // Default to light theme if cannot detect
        return 'light';
    }

    /**
     * Set common data to be passed to all views
     */
    private function set_common_data()
    {
        // Set application name and base URL
        $this->data['app_name'] = env('APP_NAME', 'Student Attendance System');
        $this->data['base_url'] = base_url();

        // Set current theme
        $this->data['theme'] = $this->theme;

        // Set current user data if authenticated
        if ($this->session->userdata('user_id')) {
            $this->load->model('User_model');
            $this->user = $this->User_model->get_user_with_details($this->session->userdata('user_id'));

            // Periksa apakah user ditemukan
            if ($this->user) {
                $this->data['user'] = $this->user;

                // Get menus based on user role
                $this->load->model('Menu_model');
                $this->data['menus'] = $this->Menu_model->get_accessible_menus($this->user->role);
            } else {
                // User tidak ditemukan di database meskipun ada di session
                // Hapus session dan redirect ke halaman login
                $this->session->unset_userdata('user_id');
                redirect('auth/login');
                return; // Hentikan eksekusi fungsi
            }
        }

        // Set current controller and method
        $this->data['current_controller'] = $this->router->fetch_class();
        $this->data['current_method'] = $this->router->fetch_method();

        // Generate breadcrumb data
        $this->set_breadcrumb_data(isset($this->data['title']) ? $this->data['title'] : '');

        // Set flash messages if any
        $this->data['flash_message'] = $this->session->flashdata('message');
        $this->data['flash_error'] = $this->session->flashdata('error');
        $this->data['flash_success'] = $this->session->flashdata('success');
        $this->data['flash_warning'] = $this->session->flashdata('warning');
        $this->data['flash_info'] = $this->session->flashdata('info');
    }

    /**
     * Check if user is authenticated
     * Redirect to login page if not authenticated and access to protected area
     */
    protected function check_auth()
    {
        // List of controllers/methods that don't require authentication
        $public_controllers = ['auth', 'login', 'register', 'verify', 'reset_password', 'oauth'];

        // Check if current controller requires authentication
        if (!in_array($this->router->fetch_class(), $public_controllers)) {
            // Check if user is logged in
            if (!$this->session->userdata('user_id')) {
                // Set return URL to redirect back after login
                $this->session->set_userdata('redirect_url', current_url());

                // Redirect to login page
                redirect('auth/login');
            }

            // Check if user account is active
            if ($this->user && !$this->user->is_active) {
                // Destroy session and redirect to login with error message
                $this->session->sess_destroy();
                $this->session->set_flashdata('error', 'Your account is not active. Please contact administrator.');
                redirect('auth/login');
            }

            // Check if user has access to the current controller/method
            if (!$this->check_menu_access()) {
                // Show access denied page
                show_error('You do not have permission to access this page.', 403, 'Access Denied');
            }
        }
    }

    /**
     * Check if user has access to the current menu item
     * 
     * @return bool
     */
    private function check_menu_access()
    {
        // Jika user tidak diatur, tolak akses
        if (!$this->user) {
            return false;
        }

        // Admin has access to everything
        if ($this->user->role === 'admin') {
            return true;
        }

        // Get current controller and method
        $current_controller = $this->router->fetch_class();
        $current_method = $this->router->fetch_method();

        // Special case: Allow direct access to dashboard for each role
        if ($current_controller === 'dashboard' && $current_method === 'index') {
            // Allow dashboard access for all authenticated users
            return true;
        }

        // Special case: Allow students to access all attendance controller methods
        if ($this->user->role === 'student' && $current_controller === 'attendance') {
            return true;
        }

        // Special case: Allow teachers to access all attendance controller methods
        if ($this->user->role === 'teacher' && $current_controller === 'attendance') {
            return true;
        }

        // Special case: Allow students to access profile controller
        if ($this->user->role === 'student' && $current_controller === 'profile') {

            return true;
        }

        // Special case: Allow teachers to access profile controller
        if ($this->user->role === 'teacher' && $current_controller === 'profile') {
            return true;
        }

        // Special case: Allow teachers to access course controller
        if ($this->user->role === 'teacher' && $current_controller === 'course') {
            return true;
        }

        // Get current URL path
        $current_url = $this->router->fetch_class() . '/' . $this->router->fetch_method();

        // If URL is just the controller name (index method), try checking access by controller name
        if ($current_method === 'index') {

            $alt_current_url = $this->router->fetch_class();

            // Log the paths being checked
            log_message('debug', 'Checking menu access for user role: ' . $this->user->role);
            log_message('debug', 'URLs being checked: ' . $current_url . ' and ' . $alt_current_url);

            // Load menu model
            $this->load->model('Menu_model');

            // Check both possible URL formats
            $has_access = $this->Menu_model->check_menu_access($this->user->role, $current_url) ||  $this->Menu_model->check_menu_access($this->user->role, $alt_current_url);

            log_message('debug', 'hass access: ' . $has_access);
            return $has_access;
        }

        // Standard URL check
        // Load menu model
        $this->load->model('Menu_model');

        // Check if user has access to the current menu
        return $this->Menu_model->check_menu_access($this->user->role, $current_url);
    }

    /**
     * Log page access
     */
    private function log_page_access()
    {
        // Create log instance if not already loaded
        if (!class_exists('Log_library')) {
            $this->load->library('Log_library');
        }

        // Log page access
        $this->log_library->info(
            'Page accessed: ' . $this->router->fetch_class() . '/' . $this->router->fetch_method(),
            [
                'user_id' => $this->session->userdata('user_id') ?: null,
                'ip_address' => $this->input->ip_address(),
                'user_agent' => $this->agent->agent_string()
            ]
        );
    }
}

/**
 * Admin Controller
 * Extends MY_Controller for admin-specific functionality
 */
class Admin_Controller extends MY_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Set admin template
        $this->template = 'layouts/admin';

        // Check if user has admin role
        if ($this->user && $this->user->role !== 'admin') {
            // Show access denied page
            show_error('You do not have permission to access the admin area.', 403, 'Access Denied');
        }
    }
}
class Teacher_Controller extends MY_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Set teacher template
        $this->template = 'layouts/teacher';

        // Check if user has teacher role
        if ($this->user && $this->user->role !== 'teacher') {
            // Show access denied page
            show_error('You do not have permission to access the teacher area.', 403, 'Access Denied');
        }

        // Check if teacher profile exists
        if ($this->user && $this->user->role === 'teacher') {
            $this->load->model('Teacher_model');
            $teacher = $this->Teacher_model->get_by_user_id($this->user->id);

            if (!$teacher) {
                // Show error page
                show_error('Teacher profile not found.', 404, 'Profile Not Found');
            }
        }
    }
}
/**
 * Student Controller
 * Extends MY_Controller for student-specific functionality
 */
class Student_Controller extends MY_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Set student template
        $this->template = 'layouts/student';

        // Check if user has student role
        if ($this->user && $this->user->role !== 'student') {
            // Show access denied page
            show_error('You do not have permission to access the student area.', 403, 'Access Denied');
        }
    }
}

/**
 * Public Controller
 * Extends MY_Controller for public-facing pages (no authentication required)
 */
class Public_Controller extends MY_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Set public template
        $this->template = 'layouts/public';

        // Override check_auth to not require authentication
        // This is done by simply not calling parent::check_auth() in the constructor
    }

    /**
     * Override check_auth to prevent authentication check
     */
    protected function check_auth()
    {
        // Do nothing - public pages don't require authentication
    }
}