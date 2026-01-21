<?php

/**
 * Uninstall file - Cleanup when plugin is deleted
 */

// Exit if uninstall not called from WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load plugin file for constants and functions
require_once plugin_dir_path(__FILE__) . 'echbay-store-system.php';

// Delete all plugin options
delete_option('ess_map_height');
delete_option('ess_map_zoom');
delete_option('ess_map_center_lat');
delete_option('ess_map_center_lng');
delete_option('ess_enable_clustering');

// Drop all plugin tables
// Uncomment if you want to delete all data on uninstall
// ESS_Database::drop_tables();
