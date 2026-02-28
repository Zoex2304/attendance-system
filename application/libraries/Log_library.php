<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Processor\WebProcessor;
use Monolog\Processor\IntrospectionProcessor;

/**
 * Log Library
 * Handles system logging using Monolog
 */
class Log_library {
    
    // CodeIgniter instance
    protected $CI;
    
    // Monolog instance
    protected $logger;
    
    // Log handlers
    protected $handlers = [];
    
    // Log processors
    protected $processors = [];
    
    // Log file path
    protected $log_path;
    
    /**
     * Constructor
     */
    public function __construct() {
        // Get CI instance
        $this->CI =& get_instance();
        
        // Set log path
        $this->log_path = APPPATH . 'logs/';
        
        // Create logger
        $this->logger = new Logger('attendance_system');
        
        // Add handlers
        $this->add_handlers();
        
        // Add processors
        $this->add_processors();
    }
    
    /**
     * Add log handlers
     */
    private function add_handlers() {
        // File handler for all logs
        $all_handler = new RotatingFileHandler(
            $this->log_path . 'attendance.log',
            30, // Keep logs for 30 days
            Logger::DEBUG
        );
        
        // Error handler for errors and above
        $error_handler = new RotatingFileHandler(
            $this->log_path . 'errors.log',
            60, // Keep error logs for 60 days
            Logger::ERROR
        );
        
        // Set formatter
        $formatter = new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n",
            "Y-m-d H:i:s"
        );
        
        $all_handler->setFormatter($formatter);
        $error_handler->setFormatter($formatter);
        
        // Add handlers to logger
        $this->logger->pushHandler($all_handler);
        $this->logger->pushHandler($error_handler);
    }
    
    /**
     * Add log processors
     */
    private function add_processors() {
        // Web processor for request data
        $web_processor = new WebProcessor();
        
        // Introspection processor for call location
        $introspection_processor = new IntrospectionProcessor(
            Logger::DEBUG,
            ['Monolog\\', 'Illuminate\\']
        );
        
        // Add processors to logger
        $this->logger->pushProcessor($web_processor);
        $this->logger->pushProcessor($introspection_processor);
        
        // Add custom processor for user data
        $this->logger->pushProcessor(function ($record) {
            // Add user ID if logged in
            $record['extra']['user_id'] = $this->CI->session->userdata('user_id') ?: null;
            
            return $record;
        });
    }
    
    /**
     * Log debug message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function debug($message, $context = []) {
        $this->logger->debug($message, $context);
        $this->save_to_database('debug', $message, $context);
    }
    
    /**
     * Log info message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function info($message, $context = []) {
        $this->logger->info($message, $context);
        $this->save_to_database('info', $message, $context);
    }
    
    /**
     * Log notice message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function notice($message, $context = []) {
        $this->logger->notice($message, $context);
        $this->save_to_database('notice', $message, $context);
    }
    
    /**
     * Log warning message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function warning($message, $context = []) {
        $this->logger->warning($message, $context);
        $this->save_to_database('warning', $message, $context);
    }
    
    /**
     * Log error message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function error($message, $context = []) {
        $this->logger->error($message, $context);
        $this->save_to_database('error', $message, $context);
    }
    
    /**
     * Log critical message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function critical($message, $context = []) {
        $this->logger->critical($message, $context);
        $this->save_to_database('critical', $message, $context);
    }
    
    /**
     * Log alert message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function alert($message, $context = []) {
        $this->logger->alert($message, $context);
        $this->save_to_database('alert', $message, $context);
    }
    
    /**
     * Log emergency message
     * 
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    public function emergency($message, $context = []) {
        $this->logger->emergency($message, $context);
        $this->save_to_database('emergency', $message, $context);
    }
    
    /**
     * Save log to database
     * 
     * @param string $level Log level
     * @param string $message Log message
     * @param array $context Context data
     * @return void
     */
    private function save_to_database($level, $message, $context = []) {
        // Skip if database not loaded yet
        if (!isset($this->CI->db)) {
            return;
        }
        
        // Parse context to JSON
        $context_json = json_encode($context);
        
        // Get user data
        $user_id = $this->CI->session->userdata('user_id') ?: null;
        $ip_address = $this->CI->input->ip_address();
        $user_agent = $this->CI->input->user_agent();
        
        // Prepare data
        $data = [
            'level' => $level,
            'message' => $message,
            'context' => $context_json,
            'user_id' => $user_id,
            'ip_address' => $ip_address,
            'user_agent' => $user_agent,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Insert log
        $this->CI->db->insert('logs', $data);
    }
}