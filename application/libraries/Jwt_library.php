<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * JWT Library
 * Handles JWT token generation and validation
 */
class Jwt_library {
    
    // CodeIgniter instance
    protected $CI;
    
    // JWT config
    protected $secret;
    protected $expiration;
    protected $refresh_expiration;
    protected $algorithm = 'HS256';
    
    /**
     * Constructor
     */
    public function __construct() {
        // Get CI instance
        $this->CI =& get_instance();
        
        // Load helpers
        $this->CI->load->helper('dotenv');
        
        // Set JWT config from environment variables
        $this->secret = env('JWT_SECRET', 'default_secret_key');
        $this->expiration = (int) env('JWT_EXPIRATION', 86400); // 24 hours
        $this->refresh_expiration = (int) env('JWT_REFRESH_EXPIRATION', 2592000); // 30 days
    }
    
    /**
     * Generate JWT token
     * 
     * @param array $payload Data to encode in the token
     * @param int|null $expiration Token expiration time in seconds
     * @return string JWT token
     */
    public function generate_token($payload, $expiration = null) {
        // Set expiration time
        $exp = time() + ($expiration ?? $this->expiration);
        
        // Set common claims
        $token_payload = array_merge($payload, [
            'iat' => time(), // Issued at
            'exp' => $exp,   // Expiration time
            'jti' => $this->generate_jti() // JWT ID
        ]);
        
        // Generate token
        return JWT::encode($token_payload, $this->secret, $this->algorithm);
    }
    
    /**
     * Generate refresh token
     * 
     * @param array $payload Data to encode in the token
     * @return string Refresh token
     */
    public function generate_refresh_token($payload) {
        return $this->generate_token($payload, $this->refresh_expiration);
    }
    
    /**
     * Validate JWT token
     * 
     * @param string $token JWT token to validate
     * @return array|bool Decoded token payload on success, false on failure
     */
    public function validate_token($token) {
        try {
            // Decode token
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));
            
            // Convert object to array
            return json_decode(json_encode($decoded), true);
        } catch (Exception $e) {
            // Log error
            log_message('error', 'JWT validation error: ' . $e->getMessage());
            
            return false;
        }
    }
    
    /**
     * Generate JWT ID
     * 
     * @return string Random JWT ID
     */
    private function generate_jti() {
        if (function_exists('random_bytes')) {
            $jti = bin2hex(random_bytes(16));
        } else {
            $jti = bin2hex(openssl_random_pseudo_bytes(16));
        }
        
        return $jti;
    }
    
    /**
     * Get token from authorization header
     * 
     * @return string|null Token or null if not found
     */
    public function get_token_from_header() {
        $header = $this->CI->input->get_request_header('Authorization');
        
        if (!$header) {
            return null;
        }
        
        // Check if token is in correct format
        if (preg_match('/Bearer\s(\S+)/', $header, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Set token in authorization header
     * 
     * @param string $token JWT token
     * @return void
     */
    public function set_token_header($token) {
        $this->CI->output->set_header('Authorization: Bearer ' . $token);
    }
}