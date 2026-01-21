<?php

/**
 * Admin class - Handle admin interface
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ESS_Admin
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
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('admin_init', [$this, 'handle_admin_actions']);
        add_filter('plugin_action_links_' . ESS_PLUGIN_BASENAME, [$this, 'add_plugin_action_links']);
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        // Main menu
        add_menu_page(
            'Hệ thống cửa hàng',
            'Cửa hàng',
            'manage_options',
            'ess-stores',
            [$this, 'render_stores_page'],
            'dashicons-store',
            30
        );

        // Submenu: Cửa hàng
        add_submenu_page(
            'ess-stores',
            'Quản lý cửa hàng',
            'Cửa hàng',
            'manage_options',
            'ess-stores',
            [$this, 'render_stores_page']
        );

        // Submenu: Tỉnh/Thành phố
        add_submenu_page(
            'ess-stores',
            'Quản lý Tỉnh/Thành phố',
            'Tỉnh/Thành phố',
            'manage_options',
            'ess-provinces',
            [$this, 'render_provinces_page']
        );

        // Submenu: Xã/Phường
        add_submenu_page(
            'ess-stores',
            'Quản lý Xã/Phường',
            'Xã/Phường',
            'manage_options',
            'ess-wards',
            [$this, 'render_wards_page']
        );

        // Submenu: Cài đặt
        add_submenu_page(
            'ess-stores',
            'Cài đặt',
            'Cài đặt',
            'manage_options',
            'ess-settings',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook)
    {
        // Only load on plugin pages
        if (strpos($hook, 'ess-') === false) {
            return;
        }

        // Admin CSS
        wp_enqueue_style(
            'ess-admin-css',
            ESS_PLUGIN_URL . 'assets/css/admin.css',
            [],
            ESS_VERSION
        );

        // Leaflet for map picker
        wp_enqueue_style(
            'leaflet-css',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
            [],
            '1.9.4'
        );

        wp_enqueue_script(
            'leaflet-js',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
            [],
            '1.9.4',
            true
        );

        // Admin JS
        wp_enqueue_script(
            'ess-admin-js',
            ESS_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery', 'leaflet-js'],
            ESS_VERSION,
            true
        );

        // Localize script
        wp_localize_script('ess-admin-js', 'essAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ess_admin_nonce'),
            'mapTileUrl' => ess_get_map_tile_url(),
            'mapAttribution' => ess_get_map_attribution(),
        ]);
    }

    /**
     * Handle admin actions (CRUD operations)
     */
    public function handle_admin_actions()
    {
        if (!isset($_GET['action']) || !isset($_GET['page'])) {
            return;
        }

        if (!ess_user_can_manage()) {
            return;
        }

        $action = sanitize_text_field($_GET['action']);
        $page = sanitize_text_field($_GET['page']);

        // Verify nonce
        if (isset($_GET['_wpnonce'])) {
            if (!wp_verify_nonce($_GET['_wpnonce'], 'ess_' . $action)) {
                wp_die('Nonce verification failed');
            }
        }

        // Handle delete actions
        switch ($page) {
            case 'ess-provinces':
                if ($action === 'delete' && isset($_GET['id'])) {
                    $this->handle_delete_province(intval($_GET['id']));
                }
                break;

            case 'ess-wards':
                if ($action === 'delete' && isset($_GET['id'])) {
                    $this->handle_delete_ward(intval($_GET['id']));
                }
                break;

            case 'ess-stores':
                if ($action === 'delete' && isset($_GET['id'])) {
                    $this->handle_delete_store(intval($_GET['id']));
                }
                break;
        }
    }

    /**
     * Handle delete province
     */
    private function handle_delete_province($id)
    {
        if (ESS_Database::delete_province($id)) {
            wp_redirect(add_query_arg([
                'page' => 'ess-provinces',
                'message' => 'deleted'
            ], admin_url('admin.php')));
            exit;
        }
    }

    /**
     * Handle delete ward
     */
    private function handle_delete_ward($id)
    {
        if (ESS_Database::delete_ward($id)) {
            wp_redirect(add_query_arg([
                'page' => 'ess-wards',
                'message' => 'deleted'
            ], admin_url('admin.php')));
            exit;
        }
    }

    /**
     * Handle delete store
     */
    private function handle_delete_store($id)
    {
        if (ESS_Database::delete_location($id)) {
            wp_redirect(add_query_arg([
                'page' => 'ess-stores',
                'message' => 'deleted'
            ], admin_url('admin.php')));
            exit;
        }
    }

    /**
     * Render provinces page
     */
    public function render_provinces_page()
    {
        require_once ESS_PLUGIN_DIR . 'admin/views/provinces.php';
    }

    /**
     * Render wards page
     */
    public function render_wards_page()
    {
        require_once ESS_PLUGIN_DIR . 'admin/views/wards.php';
    }

    /**
     * Render stores page
     */
    public function render_stores_page()
    {
        require_once ESS_PLUGIN_DIR . 'admin/views/stores.php';
    }

    /**
     * Render settings page
     */
    public function render_settings_page()
    {
        require_once ESS_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * Add action links to plugin page
     */
    public function add_plugin_action_links($links)
    {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=ess-settings'),
            'Cài đặt'
        );

        $stores_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=ess-stores'),
            'Cửa hàng'
        );

        array_unshift($links, $stores_link, $settings_link);

        return $links;
    }
}
