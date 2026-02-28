<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Building_model extends MY_Model
{
    // Database table
    protected $table = 'buildings';

    // Fillable fields
    protected $fillable = [
        'name',
        'code',
        'address',
        'is_active'
    ];

    // Validation rules
    protected $rules = [
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[20]|is_unique[buildings.code]',
        'is_active' => 'in_list[0,1]'
    ];

    // Relationships
    protected $with = [
        'rooms' => [
            'model' => 'Room_model',
            'type' => 'has_many',
            'foreign_key' => 'building_id'
        ]
    ];

    /**
     * Get dropdown options
     * 
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options($include_empty = false)
    {
        $this->db->where('is_active', 1);
        $this->db->order_by('name', 'ASC');
        $buildings = $this->db->get($this->table)->result();
        
        $options = $include_empty ? ['' => '-- Select Building --'] : [];
        
        foreach ($buildings as $building) {
            $options[$building->id] = $building->name . ' (' . $building->code . ')';
        }
        
        return $options;
    }

    /**
     * Get buildings with room count
     */
    public function get_with_room_count($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            buildings.*,
            (
                SELECT COUNT(*) FROM rooms
                WHERE rooms.building_id = buildings.id
            ) as rooms_count
        ');
        $this->db->from($this->table);
        
        // Apply filters
        if (!empty($filters['name'])) {
            $this->db->like('name', $filters['name']);
        }
        
        if (!empty($filters['code'])) {
            $this->db->like('code', $filters['code']);
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('is_active', $filters['is_active']);
        }
        
        // Count total records before applying limit
        $total = $this->db->count_all_results('', false);
        
        // Order by
        $this->db->order_by('name', 'ASC');
        
        // Apply limit
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        $records = $this->db->get()->result();
        
        return [
            'records' => $records,
            'total' => $total
        ];
    }
}