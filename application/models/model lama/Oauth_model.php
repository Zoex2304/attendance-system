<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Oauth_model.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * OAuth Model
 * Handles OAuth account-related database operations
 */
class Oauth_model extends MY_Model {
    
    // Database table
    protected $table = 'oauth_accounts';
    
    // Fillable fields
    protected $fillable = ['user_id', 'provider', 'provider_user_id'];
    
    // Validation rules
    protected $rules = [
        'user_id' => 'trim|required|numeric',
        'provider' => 'trim|required|in_list[google,facebook,microsoft]',
        'provider_user_id' => 'trim|required'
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
     * Get OAuth account by provider and provider user ID
     * 
     * @param string $provider OAuth provider
     * @param string $provider_user_id Provider user ID
     * @return object|null OAuth account object or null if not found
     */
    public function get_by_provider_and_id($provider, $provider_user_id) {
        return $this->get_by([
            'provider' => $provider,
            'provider_user_id' => $provider_user_id
        ]);
    }
    
    /**
     * Get OAuth accounts by user ID
     * 
     * @param int $user_id User ID
     * @return array OAuth accounts
     */
    public function get_by_user_id($user_id) {
        return $this->get_many_by(['user_id' => $user_id]);
    }
    
    /**
     * Check if user has linked a specific OAuth provider
     * 
     * @param int $user_id User ID
     * @param string $provider OAuth provider
     * @return bool Has linked or not
     */
    public function has_provider($user_id, $provider) {
        $count = $this->count([
            'user_id' => $user_id,
            'provider' => $provider
        ]);
        
        return $count > 0;
    }
    
    /**
     * Create or update OAuth account
     * 
     * @param array $data OAuth account data
     * @return int|bool OAuth account ID on success, false on failure
     */
    public function create_or_update($data) {
        // Check if account exists
        $existing = $this->get_by_provider_and_id($data['provider'], $data['provider_user_id']);
        
        if ($existing) {
            // Update existing account
            $this->update($existing->id, ['user_id' => $data['user_id']]);
            return $existing->id;
        } else {
            // Create new account - direct DB insert to avoid validation issues
            $this->db->insert($this->table, $data);
            if ($this->db->affected_rows() > 0) {
                return $this->db->insert_id();
            }
            return false;
        }
    }
    
    /**
     * Delete OAuth account
     * 
     * @param int $user_id User ID
     * @param string $provider OAuth provider
     * @return bool Success or failure
     */
    public function delete_by_user_and_provider($user_id, $provider) {
        $this->db->where('user_id', $user_id);
        $this->db->where('provider', $provider);
        $this->db->delete($this->table);
        
        return $this->db->affected_rows() > 0;
    }
}