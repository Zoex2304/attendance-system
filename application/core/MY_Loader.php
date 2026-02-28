<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Extended loader class for Attendance System
 * Extends CI_Loader with module loading and dotenv support
 */
class MY_Loader extends CI_Loader {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load Dotenv
        if (file_exists(FCPATH . '.env')) {
            $this->_load_dotenv();
        }
    }
    
    /**
     * Load dotenv configuration
     * 
     * @return void
     */
    private function _load_dotenv() {
        // Check if helper is loaded
        if (!function_exists('load_dotenv')) {
            // Load dotenv helper
            $this->helper('dotenv');
        }
        
        // Load dotenv configuration
        load_dotenv();
    }
    
    /**
     * Load module view
     * 
     * @param string $view View to load
     * @param array $vars Variables to pass to the view
     * @param bool $return Whether to return the view as string
     * @return mixed
     */
    public function module_view($view, $vars = array(), $return = FALSE) {
        // Extract module name from view path
        list($module, $view_path) = $this->_extract_module_view($view);
        
        // Set view path for module
        $this->_ci_view_paths = array_merge($this->_ci_view_paths, [
            APPPATH . 'modules/' . $module . '/views/' => TRUE
        ]);
        
        // Load the view
        return $this->view($view_path, $vars, $return);
    }
    
    /**
     * Load module model
     * 
     * @param string $model Model to load
     * @param string $name Object name to assign the model to
     * @param bool $db_conn Whether to use database connection
     * @return object
     */
    public function module_model($model, $name = '', $db_conn = FALSE) {
        // Extract module name from model path
        list($module, $model_path) = $this->_extract_module_model($model);
        
        // Set model path for module
        $this->_ci_model_paths = array_merge($this->_ci_model_paths, [
            APPPATH . 'modules/' . $module . '/models/' => TRUE
        ]);
        
        // Load the model
        return $this->model($model_path, $name, $db_conn);
    }
    
    /**
     * Load module library
     * 
     * @param string $library Library to load
     * @param array $params Parameters to pass to the library
     * @param string $object_name Object name to assign the library to
     * @return object
     */
    public function module_library($library, $params = NULL, $object_name = NULL) {
        // Extract module name from library path
        list($module, $library_path) = $this->_extract_module_library($library);
        
        // Set library path for module
        $this->_ci_library_paths = array_merge($this->_ci_library_paths, [
            APPPATH . 'modules/' . $module . '/libraries/' => TRUE
        ]);
        
        // Load the library
        return $this->library($library_path, $params, $object_name);
    }
    
    /**
     * Load module helper
     * 
     * @param string $helper Helper to load
     * @return object
     */
    public function module_helper($helper) {
        // Extract module name from helper path
        list($module, $helper_path) = $this->_extract_module_helper($helper);
        
        // Set helper path for module
        $this->_ci_helper_paths = array_merge($this->_ci_helper_paths, [
            APPPATH . 'modules/' . $module . '/helpers/' => TRUE
        ]);
        
        // Load the helper
        return $this->helper($helper_path);
    }
    
    /**
     * Extract module and view path from full path
     * 
     * @param string $view View path
     * @return array [module, view_path]
     */
    private function _extract_module_view($view) {
        $segments = explode('/', $view);
        $module = $segments[0];
        $view_path = implode('/', array_slice($segments, 1));
        
        return [$module, $view_path];
    }
    
    /**
     * Extract module and model path from full path
     * 
     * @param string $model Model path
     * @return array [module, model_path]
     */
    private function _extract_module_model($model) {
        $segments = explode('/', $model);
        $module = $segments[0];
        $model_path = implode('/', array_slice($segments, 1));
        
        return [$module, $model_path];
    }
    
    /**
     * Extract module and library path from full path
     * 
     * @param string $library Library path
     * @return array [module, library_path]
     */
    private function _extract_module_library($library) {
        $segments = explode('/', $library);
        $module = $segments[0];
        $library_path = implode('/', array_slice($segments, 1));
        
        return [$module, $library_path];
    }
    
    /**
     * Extract module and helper path from full path
     * 
     * @param string $helper Helper path
     * @return array [module, helper_path]
     */
    private function _extract_module_helper($helper) {
        $segments = explode('/', $helper);
        $module = $segments[0];
        $helper_path = implode('/', array_slice($segments, 1));
        
        return [$module, $helper_path];
    }
}