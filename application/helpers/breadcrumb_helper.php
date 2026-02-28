<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Breadcrumb Helper
 * 
 * Helper functions for generating breadcrumb navigation
 */

if (!function_exists('generate_breadcrumbs')) {
    /**
     * Generate breadcrumb data for navigation
     * 
     * @param string $title Current page title
     * @param object $user Current user object
     * @param CI_URI $uri CodeIgniter URI instance
     * @return array Array containing breadcrumb items and current page
     */
    function generate_breadcrumbs($title = '', $user = null, $uri = null) {
        $CI =& get_instance();
        
        // Use provided URI or get from CodeIgniter instance
        $uri = $uri ?: $CI->uri;
        
        // Get current URL segments
        $segments = $uri->segment_array();
        $segment_count = count($segments);
        
        // Define base URL based on role
        $base_url = '';
        $base_label = '';
        
        if (isset($user) && isset($user->role)) {
            $base_url = strtolower($user->role);
            $base_label = ucfirst($user->role);
        }
        
        // Build breadcrumb items
        $breadcrumbs = [];
        
        // Add home
        $breadcrumbs[] = [
            'url' => base_url($base_url),
            'label' => $base_label . ' Home',
            'icon' => 'fa-home'
        ];
        
        // Initialize and track navigation path
        initialize_breadcrumb_history();
        
        // Current full path
        $current_full_path = implode('/', $segments);
        
        // Update history with referrer
        update_breadcrumb_history($current_full_path);
        
        // Add intermediate segments
        $breadcrumbs = add_intermediate_segments($breadcrumbs, $segments, $segment_count, $base_url);
        
        // Add relevant history items
        $breadcrumbs = add_history_segments($breadcrumbs, $current_full_path, $base_url);
        
        // Determine current page title
        $current_page = !empty($title) ? $title : 
            (($segment_count > 0) ? ucwords(str_replace(['_', '-'], ' ', $segments[$segment_count])) : '');
        
        return [
            'breadcrumbs' => $breadcrumbs,
            'current_page' => $current_page
        ];
    }
}

if (!function_exists('initialize_breadcrumb_history')) {
    /**
     * Initialize breadcrumb history in session if it doesn't exist
     */
    function initialize_breadcrumb_history() {
        if (!isset($_SESSION['breadcrumb_history'])) {
            $_SESSION['breadcrumb_history'] = [];
        }
    }
}

if (!function_exists('update_breadcrumb_history')) {
    /**
     * Update breadcrumb history with the referrer page
     * 
     * @param string $current_full_path Current URL path
     */
    function update_breadcrumb_history($current_full_path) {
        $referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        $site_url = site_url();
        
        if (!empty($referrer) && strpos($referrer, $site_url) === 0) {
            $ref_path = substr($referrer, strlen($site_url));
            
            // If referrer is not the current page and not already in history
            if ($ref_path !== $current_full_path && !in_array($ref_path, $_SESSION['breadcrumb_history'])) {
                $_SESSION['breadcrumb_history'][] = $ref_path;
                
                // Keep only the last 5 history items
                if (count($_SESSION['breadcrumb_history']) > 5) {
                    $_SESSION['breadcrumb_history'] = array_slice($_SESSION['breadcrumb_history'], -5);
                }
            }
        }
    }
}

if (!function_exists('add_intermediate_segments')) {
    /**
     * Add intermediate segments to breadcrumb
     * 
     * @param array $breadcrumbs Current breadcrumb items
     * @param array $segments URL segments
     * @param int $segment_count Total segment count
     * @param string $base_url Base URL for the role
     * @return array Updated breadcrumb items
     */
    function add_intermediate_segments($breadcrumbs, $segments, $segment_count, $base_url) {
        $current_url = '';
        
        for ($i = 1; $i < $segment_count; $i++) {
            // Skip the base segment (admin/student/teacher)
            if ($i === 1 && in_array($segments[$i], ['admin', 'student', 'teacher'])) {
                continue;
            }
            
            $current_url .= '/' . $segments[$i];
            $label = ucwords(str_replace(['_', '-'], ' ', $segments[$i]));
            
            // Add this segment
            $breadcrumbs[] = [
                'url' => base_url(trim($base_url . $current_url, '/')),
                'label' => $label,
                'icon' => ''
            ];
        }
        
        return $breadcrumbs;
    }
}

if (!function_exists('add_history_segments')) {
    /**
     * Add relevant history segments to breadcrumb for specific cases
     * 
     * @param array $breadcrumbs Current breadcrumb items
     * @param string $current_full_path Current URL path
     * @param string $base_url Base URL for the role
     * @return array Updated breadcrumb items
     */
    function add_history_segments($breadcrumbs, $current_full_path, $base_url) {
        if (isset($_SESSION['breadcrumb_history']) && !empty($_SESSION['breadcrumb_history'])) {
            foreach ($_SESSION['breadcrumb_history'] as $history_path) {
                // Check if this history path is relevant to current path
                if (strpos($current_full_path, $history_path) === false && 
                    strpos($history_path, $base_url) === 0) {
                    
                    // Special case for the icons page
                    if ($current_full_path === $base_url . '/menu/icons' && 
                        strpos($history_path, $base_url . '/menu/create') !== false) {
                        $breadcrumbs[] = [
                            'url' => site_url($history_path),
                            'label' => 'Create Menu',
                            'icon' => ''
                        ];
                    }
                }
            }
        }
        
        return $breadcrumbs;
    }
}