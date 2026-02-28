<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Base Model for Attendance System
 * Extends CI_Model with CRUD and other common functionality
 */
class MY_Model extends CI_Model
{
    // Database table name
    protected $table = '';

    // Primary key field name
    protected $primary_key = 'id';

    // Fields that can be set during insert/update
    protected $fillable = [];

    // Fields that can't be set (will be filtered out)
    protected $guarded = ['id', 'created_at', 'updated_at'];

    // Fields with default values
    protected $defaults = [];

    // Validation rules
    protected $rules = [];

    // Relationships with other models
    protected $with = [];

    // Soft delete field (if null, hard delete is used)
    protected $soft_delete = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load database
        $this->load->database();

        // Set created_at and updated_at fields if table exists
        if ($this->db->table_exists($this->table)) {
            // Check if created_at and updated_at fields exist
            $fields = $this->db->list_fields($this->table);
            if (in_array('created_at', $fields) && in_array('updated_at', $fields)) {
                // Add created_at and updated_at to guarded fields if they exist
                if (!in_array('created_at', $this->guarded)) {
                    $this->guarded[] = 'created_at';
                }
                if (!in_array('updated_at', $this->guarded)) {
                    $this->guarded[] = 'updated_at';
                }
            }
        }
    }

    /**
     * Get all records
     * 
     * @param array $options Options for the query
     * @return array
     */
    public function get_all($options = [])
    {
        // Apply options
        $this->apply_options($options);

        // Execute query
        $query = $this->db->get($this->table);

        // Return results
        return $this->process_results($query->result(), $options);
    }

    /**
     * Get a single record by ID
     * 
     * @param int $id ID of the record
     * @param array $options Options for the query
     * @return object|null
     */
    public function get($id, $options = [])
    {
        // Apply options
        $this->apply_options($options);

        // Add where clause for ID
        $this->db->where($this->primary_key, $id);

        // Execute query
        $query = $this->db->get($this->table);

        // Return result
        $result = $query->row();

        // Process result
        if ($result && isset($options['with'])) {
            $result = $this->load_relations($result, $options['with']);
        }

        return $result;
    }

    /**
     * Get a single record by a condition
     * 
     * @param array $where Where conditions
     * @param array $options Options for the query
     * @return object|null
     */
    public function get_by($where, $options = [])
    {
        // Apply options
        $this->apply_options($options);

        // Add where clauses
        $this->db->where($where);

        // Execute query
        $query = $this->db->get($this->table);

        // Return result
        $result = $query->row();

        // Process result
        if ($result && isset($options['with'])) {
            $result = $this->load_relations($result, $options['with']);
        }

        return $result;
    }

    /**
     * Get multiple records by a condition
     * 
     * @param array $where Where conditions
     * @param array $options Options for the query
     * @return array
     */
    public function get_many_by($where, $options = [])
    {
        // Apply options
        $this->apply_options($options);

        // Add where clauses
        $this->db->where($where);

        // Execute query
        $query = $this->db->get($this->table);

        // Return results
        return $this->process_results($query->result(), $options);
    }

    /**
     * Insert a new record
     * 
     * @param array $data Data to insert
     * @return int|bool The new ID on success, false on failure
     */
    /**
     * Insert a new record with improved error handling
     * 
     * @param array $data Data to insert
     * @return int|bool The new ID on success, false on failure
     */
    public function insert($data)
    {
        // Log the insertion attempt
        log_message('debug', 'Attempting to insert into ' . $this->table . ': ' . json_encode($data));

        try {
            // Filter data
            $data = $this->filter_data($data);

            // Set default values
            $data = array_merge($this->defaults, $data);

            // Set created_at and updated_at if they exist in the table
            $fields = $this->db->list_fields($this->table);
            if (in_array('created_at', $fields)) {
                $data['created_at'] = date('Y-m-d H:i:s');
            }
            if (in_array('updated_at', $fields)) {
                $data['updated_at'] = date('Y-m-d H:i:s');
            }

            // Validate data
            if (!$this->validate($data)) {
                $validation_errors = validation_errors();
                log_message('error', 'Validation failed for ' . $this->table . ': ' . $validation_errors);
                return false;
            }

            // Insert data
            $this->db->insert($this->table, $data);

            // Check for errors
            if ($this->db->error()['code'] !== 0) {
                log_message('error', 'DB error during insert into ' . $this->table . ': ' . $this->db->error()['message']);
                return false;
            }

            // Return ID on success
            if ($this->db->affected_rows() > 0) {
                $insert_id = $this->db->insert_id();
                log_message('debug', 'Successfully inserted into ' . $this->table . ' with ID: ' . $insert_id);
                return $insert_id;
            }

            log_message('error', 'Insert into ' . $this->table . ' failed, no rows affected');
            return false;
        } catch (Exception $e) {
            log_message('error', 'Exception during insert into ' . $this->table . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update a record
     * 
     * @param int $id ID of the record
     * @param array $data Data to update
     * @return bool Success or failure
     */
    public function update($id, $data)
    {
        // Filter data
        $data = $this->filter_data($data);

        // Set updated_at if it exists in the table
        $fields = $this->db->list_fields($this->table);
        if (in_array('updated_at', $fields)) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        // Validate data
        if (!$this->validate($data, $id)) {
            return false;
        }

        // Update data
        $this->db->where($this->primary_key, $id);
        $this->db->update($this->table, $data);

        // Return success or failure
        return ($this->db->affected_rows() >= 0);
    }

    /**
     * Delete a record
     * 
     * @param int $id ID of the record
     * @return bool Success or failure
     */
    public function delete($id)
    {
        // Check if soft delete is enabled
        if ($this->soft_delete !== null) {
            // Soft delete - update the delete field
            $data = [$this->soft_delete => 1];

            // Set updated_at if it exists in the table
            $fields = $this->db->list_fields($this->table);
            if (in_array('updated_at', $fields)) {
                $data['updated_at'] = date('Y-m-d H:i:s');
            }

            // Update the record
            $this->db->where($this->primary_key, $id);
            $this->db->update($this->table, $data);
        } else {
            // Hard delete - remove the record
            $this->db->where($this->primary_key, $id);
            $this->db->delete($this->table);
        }

        // Return success or failure
        return ($this->db->affected_rows() > 0);
    }

    /**
     * Count records
     * 
     * @param array $where Where conditions
     * @return int
     */
    public function count($where = [])
    {
        // Add where clauses if provided
        if (!empty($where)) {
            $this->db->where($where);
        }

        // Check if soft delete is enabled
        if ($this->soft_delete !== null) {
            $this->db->where($this->soft_delete, 0);
        }

        // Count records
        return $this->db->count_all_results($this->table);
    }

    /**
     * Truncate the table
     * 
     * @return bool Success or failure
     */
    public function truncate()
    {
        return $this->db->truncate($this->table);
    }

    /**
     * Validate data against rules
     * 
     * @param array $data Data to validate
     * @param int|null $id ID of the record (for update validation)
     * @return bool
     */
    protected function validate($data, $id = null)
    {
        // If no rules, return true
        if (empty($this->rules)) {
            return true;
        }

        // Log what we're validating for debugging
        log_message('debug', 'Form_validation class already loaded. Second attempt ignored.');

        // Reset validation
        $this->form_validation->reset_validation();

        // Set validation rules
        foreach ($this->rules as $field => $rule) {
            // Skip rule if field is not in the data (except for 'required')
            if (!isset($data[$field]) && !in_array('required', explode('|', $rule))) {
                continue;
            }

            // For updates, handle is_unique differently (ignore current record)
            if ($id !== null && stripos($rule, 'is_unique') !== FALSE) {
                // Modify is_unique rule to exclude the current record
                $rule = preg_replace('/is_unique\[(\w+)\.(\w+)(\]|.+\])/i', 'is_unique[$1.$2.id.' . $id . '$3', $rule);
            }

            // Set validation rule
            $this->form_validation->set_rules($field, ucwords(str_replace('_', ' ', $field)), $rule);
        }

        // Set the data to validate
        $_POST = $data;

        // Run validation
        $result = $this->form_validation->run();

        // Log validation errors if any
        if (!$result) {
            $errors = $this->form_validation->error_array();
            log_message('error', 'Validation failed for ' . $this->table);
            log_message('error', 'Validation errors: ' . json_encode($errors));
            log_message('error', 'Data being validated: ' . json_encode($data));
        }

        return $result;
    }

    /**
     * Filter data based on fillable and guarded properties
     * 
     * @param array $data Data to filter
     * @return array Filtered data
     */
    protected function filter_data($data)
    {
        // If fillable is specified, keep only those fields
        if (!empty($this->fillable)) {
            $data = array_intersect_key($data, array_flip($this->fillable));
        }

        // If guarded is specified, remove those fields
        if (!empty($this->guarded)) {
            $data = array_diff_key($data, array_flip($this->guarded));
        }

        return $data;
    }

    /**
     * Apply query options
     * 
     * @param array $options Options for the query
     */
    protected function apply_options($options)
    {
        // Select fields
        if (isset($options['select'])) {
            $this->db->select($options['select']);
        }

        // Join tables
        if (isset($options['join'])) {
            foreach ($options['join'] as $join) {
                $this->db->join($join[0], $join[1], isset($join[2]) ? $join[2] : 'inner');
            }
        }

        // Where conditions
        if (isset($options['where'])) {
            $this->db->where($options['where']);
        }

        // Like conditions
        if (isset($options['like'])) {
            foreach ($options['like'] as $field => $value) {
                $this->db->like($field, $value);
            }
        }

        // Group by
        if (isset($options['group_by'])) {
            $this->db->group_by($options['group_by']);
        }

        // Having
        if (isset($options['having'])) {
            $this->db->having($options['having']);
        }

        // Order by
        if (isset($options['order_by'])) {
            foreach ($options['order_by'] as $field => $direction) {
                $this->db->order_by($field, $direction);
            }
        }

        // Limit and offset
        if (isset($options['limit'])) {
            $offset = isset($options['offset']) ? $options['offset'] : 0;
            $this->db->limit($options['limit'], $offset);
        }

        // Check if soft delete is enabled
        if ($this->soft_delete !== null && (!isset($options['with_deleted']) || !$options['with_deleted'])) {
            $this->db->where($this->soft_delete, 0);
        }
    }

    /**
     * Process query results
     * 
     * @param array $results Query results
     * @param array $options Query options
     * @return array Processed results
     */
    protected function process_results($results, $options)
    {
        // Load relations if specified
        if (isset($options['with']) && !empty($results)) {
            foreach ($results as $i => $result) {
                $results[$i] = $this->load_relations($result, $options['with']);
            }
        }

        return $results;
    }

    /**
     * Load related models for a record
     * 
     * @param object $record Record to load relations for
     * @param array $relations Relations to load
     * @return object Record with loaded relations
     */
    /**
     * Load related models for a record
     * 
     * @param object $record Record to load relations for
     * @param array $relations Relations to load
     * @return object Record with loaded relations
     */
    protected function load_relations($record, $relations)
    {
        // Load each relation
        foreach ($relations as $relation) {
            // Check if relation is defined
            if (!isset($this->with[$relation])) {
                continue;
            }

            // Get relation configuration
            $config = $this->with[$relation];

            // Convert model name to variable name
            $model_var = strtolower(basename($config['model']));

            // Check if model is loaded; if not, load it
            if (!isset($this->$model_var)) {
                $this->load->model($config['model']);
            }

            // Get related records
            if ($config['type'] === 'has_one') {
                // Has one relation
                $record->$relation = $this->$model_var->get_by([
                    $config['foreign_key'] => $record->{$this->primary_key}
                ]);
            } elseif ($config['type'] === 'belongs_to') {
                // Belongs to relation
                $record->$relation = $this->$model_var->get(
                    $record->{$config['foreign_key']}
                );
            } elseif ($config['type'] === 'has_many') {
                // Has many relation
                $record->$relation = $this->$model_var->get_many_by([
                    $config['foreign_key'] => $record->{$this->primary_key}
                ]);
            }
        }

        return $record;
    }
}
