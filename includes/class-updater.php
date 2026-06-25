<?php

/**
 * Plugin updater - GitHub releases via main branch zip
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ESS_Updater
{
    private const GITHUB_USER = 'itvn9online';
    private const GITHUB_REPO = 'echbay-store-system';
    private const PLUGIN_FOLDER = 'echbay-store-system';
    private const CACHE_KEY = 'ess_github_update_info';
    private const CACHE_TTL = 12 * HOUR_IN_SECONDS;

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
        add_filter('pre_set_site_transient_update_plugins', [$this, 'check_for_update']);
        add_filter('plugins_api', [$this, 'plugin_info'], 20, 3);
        add_filter('upgrader_source_selection', [$this, 'fix_source_folder'], 10, 4);
        add_filter('upgrader_post_install', [$this, 'post_install'], 10, 3);
        add_action('upgrader_process_complete', [$this, 'after_update'], 10, 2);
        add_action('in_plugin_update_message-' . ESS_PLUGIN_BASENAME, [$this, 'update_message'], 10, 2);
    }

    /**
     * GitHub zip download URL
     */
    private function get_download_url()
    {
        return sprintf(
            'https://github.com/%s/%s/archive/refs/heads/main.zip',
            self::GITHUB_USER,
            self::GITHUB_REPO
        );
    }

    /**
     * Remote version file URL
     */
    private function get_remote_version_url()
    {
        return sprintf(
            'https://raw.githubusercontent.com/%s/%s/refs/heads/main/version.txt',
            self::GITHUB_USER,
            self::GITHUB_REPO
        );
    }

    /**
     * Plugin info URL on GitHub
     */
    private function get_plugin_home_url()
    {
        return sprintf('https://github.com/%s/%s', self::GITHUB_USER, self::GITHUB_REPO);
    }

    /**
     * Read local version from version.txt, VERSION, or constant
     */
    public static function get_local_version()
    {
        $candidates = ['version.txt', 'VERSION'];

        foreach ($candidates as $filename) {
            $path = ESS_PLUGIN_DIR . $filename;
            if (!is_readable($path)) {
                continue;
            }

            $version = trim((string) file_get_contents($path));
            if ($version !== '') {
                return $version;
            }
        }

        return ESS_VERSION;
    }

    /**
     * Strip trailing -main from folder names
     */
    private function normalize_folder_name($folder_name)
    {
        return preg_replace('/-main$/', '', (string) $folder_name);
    }

    /**
     * Fetch remote version info with transient cache
     */
    private function get_remote_info($force = false)
    {
        if (!$force) {
            $cached = get_transient(self::CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $response = wp_remote_get($this->get_remote_version_url(), [
            'timeout' => 15,
            'headers' => [
                'Accept' => 'text/plain',
            ],
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $version = trim((string) wp_remote_retrieve_body($response));
        if ($version === '') {
            return null;
        }

        $info = [
            'version' => $version,
            'download_url' => $this->get_download_url(),
            'homepage' => $this->get_plugin_home_url(),
        ];

        set_transient(self::CACHE_KEY, $info, self::CACHE_TTL);

        return $info;
    }

    /**
     * Inject update data into WordPress plugin update transient
     */
    public function check_for_update($transient)
    {
        if (!is_object($transient)) {
            return $transient;
        }

        if (empty($transient->checked) || !isset($transient->checked[ESS_PLUGIN_BASENAME])) {
            return $transient;
        }

        $remote = $this->get_remote_info();
        if (!$remote) {
            return $transient;
        }

        $local_version = self::get_local_version();

        if (version_compare($local_version, $remote['version'], '<')) {
            $transient->response[ESS_PLUGIN_BASENAME] = (object) [
                'id' => ESS_PLUGIN_BASENAME,
                'slug' => self::PLUGIN_FOLDER,
                'plugin' => ESS_PLUGIN_BASENAME,
                'new_version' => $remote['version'],
                'url' => $remote['homepage'],
                'package' => $remote['download_url'],
                'tested' => get_bloginfo('version'),
            ];
        } else {
            $transient->no_update[ESS_PLUGIN_BASENAME] = (object) [
                'id' => ESS_PLUGIN_BASENAME,
                'slug' => self::PLUGIN_FOLDER,
                'plugin' => ESS_PLUGIN_BASENAME,
                'new_version' => $remote['version'],
                'url' => $remote['homepage'],
                'package' => $remote['download_url'],
            ];
        }

        return $transient;
    }

    /**
     * Provide plugin details in the update modal
     */
    public function plugin_info($result, $action, $args)
    {
        if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== self::PLUGIN_FOLDER) {
            return $result;
        }

        $remote = $this->get_remote_info();
        if (!$remote) {
            return $result;
        }

        return (object) [
            'name' => 'Hệ Thống Cửa Hàng',
            'slug' => self::PLUGIN_FOLDER,
            'version' => $remote['version'],
            'author' => '<a href="https://echbay.com/">EchBay</a>',
            'homepage' => $remote['homepage'],
            'requires' => '6.0',
            'requires_php' => '8.0',
            'download_link' => $remote['download_url'],
            'sections' => [
                'description' => 'Plugin quản lý và hiển thị hệ thống cửa hàng với bản đồ Leaflet.js.',
                'changelog' => sprintf(
                    'Phiên bản mới nhất: %s. Xem chi tiết trên <a href="%s" target="_blank" rel="noopener noreferrer">GitHub</a>.',
                    esc_html($remote['version']),
                    esc_url($remote['homepage'])
                ),
            ],
        ];
    }

    /**
     * Rename extracted GitHub folder (echbay-store-system-main) to echbay-store-system
     */
    public function fix_source_folder($source, $remote_source, $upgrader, $hook_extra)
    {
        if (!$this->is_our_plugin_update($hook_extra)) {
            return $source;
        }

        global $wp_filesystem;

        if (!$wp_filesystem) {
            return $source;
        }

        $plugins_dir = trailingslashit($wp_filesystem->wp_plugins_dir());
        $target_folder = self::PLUGIN_FOLDER;
        $target_path = $plugins_dir . $target_folder;

        $source_name = basename(untrailingslashit($source));
        $normalized_source = $this->normalize_folder_name($source_name);

        if ($normalized_source !== $target_folder) {
            return $source;
        }

        if ($source_name === $target_folder) {
            return $source;
        }

        if ($wp_filesystem->exists($target_path)) {
            $wp_filesystem->delete($target_path, true);
        }

        $moved = $wp_filesystem->move($source, $target_path, true);
        if ($moved) {
            return $target_path;
        }

        return $source;
    }

    /**
     * Ensure plugin ends up in echbay-store-system after install
     */
    public function post_install($response, $hook_extra, $result)
    {
        if (!$this->is_our_plugin_update($hook_extra) || empty($result['destination'])) {
            return $response;
        }

        global $wp_filesystem;

        if (!$wp_filesystem) {
            return $response;
        }

        $plugins_dir = trailingslashit($wp_filesystem->wp_plugins_dir());
        $target_path = $plugins_dir . self::PLUGIN_FOLDER;
        $destination = untrailingslashit($result['destination']);
        $destination_name = basename($destination);
        $normalized_destination = $this->normalize_folder_name($destination_name);

        if ($normalized_destination === self::PLUGIN_FOLDER && $destination_name !== self::PLUGIN_FOLDER) {
            if ($wp_filesystem->exists($target_path) && $target_path !== $destination) {
                $wp_filesystem->delete($target_path, true);
            }

            if ($destination !== $target_path) {
                $wp_filesystem->move($destination, $target_path, true);
            }

            $result['destination'] = $target_path;
            $response['destination'] = $target_path;
        }

        return $response;
    }

    /**
     * Remove old -main folder and clear update cache after successful update
     */
    public function after_update($upgrader, $hook_extra)
    {
        if (!$this->is_our_plugin_update($hook_extra)) {
            return;
        }

        delete_transient(self::CACHE_KEY);

        global $wp_filesystem;

        if (!$wp_filesystem) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        if (!$wp_filesystem) {
            return;
        }

        $plugins_dir = trailingslashit($wp_filesystem->wp_plugins_dir());
        $old_main_folder = $plugins_dir . self::PLUGIN_FOLDER . '-main';

        if ($wp_filesystem->exists($old_main_folder)) {
            $wp_filesystem->delete($old_main_folder, true);
        }
    }

    /**
     * Custom update notice on plugins page
     */
    public function update_message($plugin_data, $response)
    {
        if (empty($response->package)) {
            return;
        }

        echo ' <em>(' . esc_html__('Cập nhật từ GitHub', 'echbay-store-system') . ')</em>';
    }

    /**
     * Check whether the upgrader is updating this plugin
     */
    private function is_our_plugin_update($hook_extra)
    {
        if (empty($hook_extra['plugin'])) {
            return false;
        }

        $plugin_file = basename((string) $hook_extra['plugin']);
        if ($plugin_file !== basename(ESS_PLUGIN_BASENAME)) {
            return false;
        }

        $plugin_dir = dirname((string) $hook_extra['plugin']);
        $normalized_dir = $this->normalize_folder_name($plugin_dir);

        return $normalized_dir === self::PLUGIN_FOLDER;
    }
}
