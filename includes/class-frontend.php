<?php

/**
 * Frontend class - Handle frontend display
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ESS_Frontend
{

    private static $instance = null;
    private $shortcode_used = false;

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
        add_shortcode('store_locator', [$this, 'render_shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
    }

    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets()
    {
        // Only load if shortcode is used
        if (!$this->shortcode_used && !is_admin()) {
            global $post;
            if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'store_locator')) {
                $this->shortcode_used = true;
            }
        }

        if (!$this->shortcode_used) {
            return;
        }

        // Leaflet CSS
        wp_enqueue_style(
            'leaflet-css',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
            [],
            '1.9.4'
        );

        // Leaflet MarkerCluster CSS
        wp_enqueue_style(
            'leaflet-markercluster-css',
            'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css',
            ['leaflet-css'],
            '1.5.3'
        );

        wp_enqueue_style(
            'leaflet-markercluster-default-css',
            'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css',
            ['leaflet-markercluster-css'],
            '1.5.3'
        );

        // Frontend CSS
        wp_enqueue_style(
            'ess-frontend-css',
            ESS_PLUGIN_URL . 'assets/css/frontend.css',
            [],
            ESS_VERSION
        );

        // Leaflet JS
        wp_enqueue_script(
            'leaflet-js',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
            [],
            '1.9.4',
            true
        );

        // Leaflet MarkerCluster JS
        wp_enqueue_script(
            'leaflet-markercluster-js',
            'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js',
            ['leaflet-js'],
            '1.5.3',
            true
        );

        // Frontend JS
        wp_enqueue_script(
            'ess-frontend-js',
            ESS_PLUGIN_URL . 'assets/js/frontend.js',
            ['jquery', 'leaflet-js', 'leaflet-markercluster-js'],
            ESS_VERSION,
            true
        );

        // Localize script
        wp_localize_script('ess-frontend-js', 'essFrontend', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'mapTileUrl' => ess_get_map_tile_url(),
            'mapAttribution' => ess_get_map_attribution(),
            'mapHeight' => get_option('ess_map_height', '600px'),
            'mapZoom' => intval(get_option('ess_map_zoom', 6)),
            'mapCenterLat' => floatval(get_option('ess_map_center_lat', 16.0544068)),
            'mapCenterLng' => floatval(get_option('ess_map_center_lng', 108.2021667)),
            'enableClustering' => intval(get_option('ess_enable_clustering', 1)),
        ]);
    }

    /**
     * Render shortcode
     */
    public function render_shortcode($atts)
    {
        $this->shortcode_used = true;

        // Parse attributes
        $atts = shortcode_atts([
            'province_id' => 0,
            'limit' => 0,
            'map_height' => get_option('ess_map_height', '600px'),
        ], $atts);

        // Get provinces for filter
        $provinces = ESS_Database::get_provinces();

        // Don't load initial stores - let JavaScript handle it
        $stores = [];

        // Start output buffering
        ob_start();

        include ESS_PLUGIN_DIR . 'admin/views/frontend-layout.php';

        return ob_get_clean();
    }
}
