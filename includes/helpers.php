<?php

/**
 * Helper functions
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sanitize ordering number
 */
function ess_sanitize_ordering($value)
{
    return max(0, intval($value));
}

/**
 * Sanitize status (0 or 1)
 */
function ess_sanitize_status($value)
{
    return in_array($value, [0, 1, '0', '1']) ? intval($value) : 1;
}

/**
 * Sanitize latitude
 */
function ess_sanitize_lat($value)
{
    $lat = floatval($value);
    return ($lat >= -90 && $lat <= 90) ? $lat : null;
}

/**
 * Sanitize longitude
 */
function ess_sanitize_lng($value)
{
    $lng = floatval($value);
    return ($lng >= -180 && $lng <= 180) ? $lng : null;
}

/**
 * Generate slug from string
 */
function ess_generate_slug($string)
{
    // Remove accents
    $string = remove_accents($string);
    // Convert to lowercase
    $string = strtolower($string);
    // Replace spaces with hyphens
    $string = str_replace(' ', '-', $string);
    // Remove special characters
    $string = preg_replace('/[^a-z0-9\-]/', '', $string);
    // Remove multiple hyphens
    $string = preg_replace('/-+/', '-', $string);
    // Trim hyphens from edges
    $string = trim($string, '-');

    return $string;
}

/**
 * Format phone number
 */
function ess_format_phone($phone)
{
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return $phone;
}

/**
 * Get current datetime for database
 */
function ess_current_datetime()
{
    return current_time('mysql');
}

/**
 * Check if user can manage stores
 */
function ess_user_can_manage()
{
    return current_user_can('manage_options');
}

/**
 * Get table name with prefix
 */
function ess_get_table_name($table)
{
    global $wpdb;
    $tables = [
        'provinces' => $wpdb->prefix . 'echbay_store_provinces',
        'wards' => $wpdb->prefix . 'echbay_store_wards',
        'locations' => $wpdb->prefix . 'echbay_store_locations',
    ];

    return isset($tables[$table]) ? $tables[$table] : '';
}

/**
 * Get admin page URL
 */
function ess_get_admin_url($page = '', $params = [])
{
    $base_params = ['page' => 'ess-' . $page];
    $all_params = array_merge($base_params, $params);

    return add_query_arg($all_params, admin_url('admin.php'));
}

/**
 * Display admin notice
 */
function ess_admin_notice($message, $type = 'success')
{
    $class = 'notice notice-' . $type . ' is-dismissible';
    printf('<div class="%s"><p>%s</p></div>', esc_attr($class), esc_html($message));
}

/**
 * Check if request is AJAX
 */
function ess_is_ajax()
{
    return wp_doing_ajax();
}

/**
 * Send JSON response
 */
function ess_send_json($data, $status_code = 200)
{
    status_header($status_code);
    wp_send_json($data);
}

/**
 * Send JSON success response
 */
function ess_send_json_success($data = [], $message = '')
{
    $response = [
        'success' => true,
        'data' => $data,
    ];

    if (!empty($message)) {
        $response['message'] = $message;
    }

    wp_send_json($response);
}

/**
 * Send JSON error response
 */
function ess_send_json_error($message = '', $data = [])
{
    $response = [
        'success' => false,
        'message' => $message,
    ];

    if (!empty($data)) {
        $response['data'] = $data;
    }

    wp_send_json($response);
}

/**
 * Get map tile URL
 */
function ess_get_map_tile_url()
{
    return 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
}

/**
 * Get map attribution
 */
function ess_get_map_attribution()
{
    return '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
}
