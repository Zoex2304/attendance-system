<?php
// Location: application/helpers/menu_helper.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu Helper
 * Contains helper functions for menu management
 */

if (!function_exists('get_menu_areas_dropdown')) {
    function get_menu_areas_dropdown($selected_id = null)
    {
        $CI = &get_instance();
        $areas = [];

        if ($CI->db->table_exists('menu_areas')) {
            try {
                $CI->db->select('id, name');
                $CI->db->from('menu_areas');
                $CI->db->where('is_active', 1);
                $CI->db->order_by('order_position', 'ASC');
                $query = $CI->db->get();
                $areas = $query->result();
            } catch (Exception $e) {
                log_message('error', 'Error getting menu areas: ' . $e->getMessage());
            }
        }

        $html = '<select class="form-select" id="area_id" name="area_id">';
        $html .= '<option value="">-- None --</option>';

        foreach ($areas as $area) {
            $selected = ($selected_id == $area->id) ? 'selected' : '';
            $html .= '<option value="' . $area->id . '" ' . $selected . '>' . $area->name . '</option>';
        }

        $html .= '</select>';
        return $html;
    }
}

if (!function_exists('get_area_name')) {
    function get_area_name($area_id)
    {
        if (!$area_id) return 'None';

        $CI = &get_instance();
        if (!$CI->db->table_exists('menu_areas')) return 'Unknown';

        try {
            $CI->db->select('name');
            $CI->db->from('menu_areas');
            $CI->db->where('id', $area_id);
            $query = $CI->db->get();

            if ($query->num_rows() > 0) return $query->row()->name;
        } catch (Exception $e) {
            log_message('error', 'Error getting area name: ' . $e->getMessage());
        }

        return 'Unknown';
    }
}

if (!function_exists('get_container_name')) {
    function get_container_name($container_id)
    {
        if (!$container_id) return null;

        $CI = &get_instance();
        try {
            $CI->db->select('name');
            $CI->db->from('menu_containers');
            $CI->db->where('id', $container_id);
            $query = $CI->db->get();

            if ($query->num_rows() > 0) return $query->row()->name;
        } catch (Exception $e) {
            log_message('error', 'Error getting container name: ' . $e->getMessage());
        }

        return 'Unknown';
    }
}

if (!function_exists('is_theme_active')) {
    function is_theme_active($theme)
    {
        $CI = &get_instance();
        $current_theme = $CI->session->userdata('theme') ?? 'light';
        return ($current_theme === $theme);
    }
}

if (!function_exists('get_accessible_menus')) {
    function get_accessible_menus()
    {
        $CI = &get_instance();
        if (!isset($CI->Menu_model)) $CI->load->model('Menu_model');

        $role = $CI->session->userdata('role') ?: 'admin';
        return $CI->Menu_model->get_accessible_menus($role);
    }
}

if (!function_exists('render_sidebar_menu')) {
    function render_sidebar_menu($menu_tree = null)
    {
        if ($menu_tree === null) {
            $menu_tree = get_accessible_menus();
        }

        $html = '<ul class="sidebar-menu">';
        foreach ($menu_tree as $item) {
            $is_active = isset($item->is_active_menu) && $item->is_active_menu ? 'active' : '';
            $has_children = isset($item->children) && is_array($item->children) && count($item->children) > 0;

            if ($has_children) {
                // Treat as container with submenu
                $html .= '<li class="menu-container ' . ($item->has_active ?? false ? 'has-active' : '') . '">';
                $html .= '<a href="#"><i class="' . htmlspecialchars($item->icon) . '"></i> ' . htmlspecialchars($item->name) . '</a>';
                $html .= '<ul class="submenu">';
                foreach ($item->children as $child) {
                    $child_active = isset($child->is_active_menu) && $child->is_active_menu ? 'active' : '';
                    $html .= '<li class="' . $child_active . '"><a href="' . site_url($child->url) . '">' . htmlspecialchars($child->name) . '</a></li>';
                }
                $html .= '</ul>';
                $html .= '</li>';
            } else {
                // Independent menu item
                $html .= '<li class="' . $is_active . '">';
                $html .= '<a href="' . site_url($item->url) . '"><i class="' . htmlspecialchars($item->icon) . '"></i> ' . htmlspecialchars($item->name) . '</a>';
                $html .= '</li>';
            }
        }
        $html .= '</ul>';
        return $html;
    }
}
