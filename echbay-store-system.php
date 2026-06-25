<?php

/**
 * Plugin Name: Hệ Thống Cửa Hàng
 * Plugin URI: https://echbay.com/
 * Description: Plugin quản lý và hiển thị hệ thống cửa hàng với bản đồ Leaflet.js - Độc lập với theme
 * Version: 1.1.8
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: EchBay
 * Author URI: https://echbay.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: echbay-store-system
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('ESS_VERSION', '1.1.8');
define('ESS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ESS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ESS_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once ESS_PLUGIN_DIR . 'includes/helpers.php';
require_once ESS_PLUGIN_DIR . 'includes/class-db.php';
require_once ESS_PLUGIN_DIR . 'includes/class-admin.php';
require_once ESS_PLUGIN_DIR . 'includes/class-ajax.php';
require_once ESS_PLUGIN_DIR . 'includes/class-frontend.php';
require_once ESS_PLUGIN_DIR . 'includes/class-updater.php';

/**
 * Main plugin class
 */
class EchBay_Store_System
{

    private static $instance = null;

    /**
     * Get singleton instance
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        // Activation/Deactivation hooks
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);

        // Initialize components
        add_action('plugins_loaded', [$this, 'init']);
        add_action('init', [$this, 'load_textdomain']);
    }

    /**
     * Plugin activation
     */
    public function activate()
    {
        // Create database tables
        ESS_Database::create_tables();

        // Flush rewrite rules if needed
        flush_rewrite_rules();

        // Set default options
        $this->set_default_options();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate()
    {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Set default plugin options
     */
    private function set_default_options()
    {
        $defaults = [
            'map_height' => '600px',
            'map_zoom' => 6,
            'map_center_lat' => 16.0544068,  // Vietnam center
            'map_center_lng' => 108.2021667,
            'enable_clustering' => 1,
        ];

        foreach ($defaults as $key => $value) {
            $option_key = 'ess_' . $key;
            if (get_option($option_key) === false) {
                add_option($option_key, $value);
            }
        }
    }

    /**
     * Initialize plugin components
     */
    public function init()
    {
        // GitHub update checker
        ESS_Updater::get_instance();

        // Initialize admin
        if (is_admin()) {
            ESS_Admin::get_instance();
        }

        // Initialize AJAX handlers
        ESS_Ajax::get_instance();

        // Initialize frontend
        ESS_Frontend::get_instance();
    }

    /**
     * Load plugin text domain for translations
     */
    public function load_textdomain()
    {
        load_plugin_textdomain(
            'echbay-store-system',
            false,
            dirname(ESS_PLUGIN_BASENAME) . '/languages'
        );
    }
}

/**
 * Initialize plugin
 */
function ess_init()
{
    return EchBay_Store_System::get_instance();
}

// Start the plugin
ess_init();
