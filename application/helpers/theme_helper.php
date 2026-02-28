<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Theme Helper
 * Helper functions for theme management
 */

if (!function_exists('get_theme_class')) {
    /**
     * Get CSS class based on current theme
     * 
     * @return string CSS class for the theme
     */
    function get_theme_class() {
        $CI =& get_instance();
        $theme = $CI->session->userdata('theme') ?? 'light';
        
        return 'theme-' . $theme;
    }
}

if (!function_exists('get_theme_colors')) {
    /**
     * Get color palette for the current theme
     * 
     * @return array Array of colors for the theme
     */
    function get_theme_colors() {
        $CI =& get_instance();
        $theme = $CI->session->userdata('theme') ?? 'light';
        
        // Define color palettes for different themes
        $color_palettes = [
            'light' => [
                'primary' => '#4F46E5',
                'secondary' => '#7C3AED',
                'success' => '#10B981',
                'danger' => '#EF4444',
                'warning' => '#F59E0B',
                'info' => '#3B82F6',
                'light' => '#F3F4F6',
                'dark' => '#1F2937',
                'text-primary' => '#111827',
                'text-secondary' => '#6B7280',
                'body-bg' => '#FFFFFF',
                'sidebar-bg' => '#F9FAFB',
                'card-bg' => '#FFFFFF',
                'input-bg' => '#F9FAFB',
                'border-color' => '#E5E7EB',
                'shadow-color' => 'rgba(0, 0, 0, 0.1)'
            ],
            'dark' => [
                'primary' => '#818CF8',
                'secondary' => '#A78BFA',
                'success' => '#34D399',
                'danger' => '#F87171',
                'warning' => '#FBBF24',
                'info' => '#60A5FA',
                'light' => '#374151',
                'dark' => '#F9FAFB',
                'text-primary' => '#F9FAFB',
                'text-secondary' => '#D1D5DB',
                'body-bg' => '#111827',
                'sidebar-bg' => '#1F2937',
                'card-bg' => '#1F2937',
                'input-bg' => '#374151',
                'border-color' => '#374151',
                'shadow-color' => 'rgba(0, 0, 0, 0.5)'
            ]
        ];
        
        return $color_palettes[$theme] ?? $color_palettes['light'];
    }
}

if (!function_exists('theme_css_variables')) {
    /**
     * Generate CSS variables for theme colors
     * 
     * @return string CSS variables for the theme
     */
    function theme_css_variables() {
        $colors = get_theme_colors();
        $variables = [];
        
        foreach ($colors as $key => $value) {
            $variables[] = "--color-{$key}: {$value};";
        }
        
        return implode("\n    ", $variables);
    }
}

if (!function_exists('is_theme_active')) {
    /**
     * Check if a theme is currently active
     * 
     * @param string $theme Theme to check
     * @return bool Whether the theme is active
     */
    function is_theme_active($theme) {
        $CI =& get_instance();
        $current_theme = $CI->session->userdata('theme') ?? 'light';
        
        return $current_theme === $theme;
    }
}

if (!function_exists('get_theme_icon')) {
    /**
     * Get icon for theme toggles
     * 
     * @param string $theme Theme to get icon for
     * @return string Icon class
     */
    function get_theme_icon($theme) {
        $icons = [
            'light' => 'fa-sun',
            'dark' => 'fa-moon',
            'system' => 'fa-laptop'
        ];
        
        return $icons[$theme] ?? 'fa-sun';
    }
}
