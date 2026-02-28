<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Preference_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Preference Model
 * Handles user preferences-related database operations
 */
class Preference_model extends MY_Model
{
    // Database table
    protected $table = 'preferences';

    // Fillable fields
    protected $fillable = [
        'user_id',
        'theme'
    ];

    // Validation rules
    protected $rules = [
        'user_id' => 'trim|required|is_unique[preferences.user_id]',
        'theme' => 'trim|required|in_list[light,dark,system]'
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
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get preference by user ID
     * 
     * @param int $user_id User ID
     * @return object|null Preference object or null if not found
     */
    public function get_by_user_id($user_id)
    {
        return $this->get_by(['user_id' => $user_id]);
    }

    /**
     * Set or update user preference
     * 
     * @param int $user_id User ID
     * @param array $data Preference data
     * @return bool Success or failure
     */
    public function set_preference($user_id, $data)
    {
        // Check if user already has preferences
        $preference = $this->get_by_user_id($user_id);

        if ($preference) {
            // Update existing preference
            return $this->update($preference->id, $data);
        } else {
            // Create new preference
            $data['user_id'] = $user_id;
            
            // Insert directly to bypass validation issues
            $this->db->insert($this->table, $data);
            return $this->db->affected_rows() > 0;
        }
    }

    /**
     * Set user theme preference
     * 
     * @param int $user_id User ID
     * @param string $theme Theme (light, dark, or system)
     * @return bool Success or failure
     */
    public function set_theme($user_id, $theme)
    {
        // Validate theme
        if (!in_array($theme, ['light', 'dark', 'system'])) {
            return false;
        }

        return $this->set_preference($user_id, ['theme' => $theme]);
    }

    /**
     * Get user theme preference
     * 
     * @param int $user_id User ID
     * @return string Theme (light, dark, or system)
     */
    public function get_theme($user_id)
    {
        $preference = $this->get_by_user_id($user_id);
        
        if ($preference && isset($preference->theme)) {
            return $preference->theme;
        }
        
        // Return default theme if no preference found
        return env('DEFAULT_THEME', 'light');
    }

    /**
     * Create default preferences for a user
     * 
     * @param int $user_id User ID
     * @return bool Success or failure
     */
    public function create_default_preferences($user_id)
    {
        // Check if user already has preferences
        if ($this->get_by_user_id($user_id)) {
            return true; // Already exists
        }

        // Create default preferences
        $data = [
            'user_id' => $user_id,
            'theme' => 'system' // Default theme
        ];

        $this->db->insert($this->table, $data);
        return $this->db->affected_rows() > 0;
    }
}