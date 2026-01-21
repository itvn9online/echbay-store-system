<?php

/**
 * AJAX class - Handle AJAX requests
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ESS_Ajax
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
        // Public AJAX actions (for frontend)
        add_action('wp_ajax_ess_get_wards', [$this, 'get_wards']);
        add_action('wp_ajax_nopriv_ess_get_wards', [$this, 'get_wards']);

        add_action('wp_ajax_ess_get_stores', [$this, 'get_stores']);
        add_action('wp_ajax_nopriv_ess_get_stores', [$this, 'get_stores']);

        // Admin AJAX actions
        add_action('wp_ajax_ess_save_province', [$this, 'save_province']);
        add_action('wp_ajax_ess_save_ward', [$this, 'save_ward']);
        add_action('wp_ajax_ess_save_store', [$this, 'save_store']);
    }

    /**
     * Get wards by province (AJAX)
     */
    public function get_wards()
    {
        $province_id = isset($_GET['province_id']) ? intval($_GET['province_id']) : 0;
        $include_coordinates = isset($_GET['include_coordinates']) ? intval($_GET['include_coordinates']) : 0;

        if ($province_id <= 0) {
            ess_send_json_error('Invalid province ID');
            return;
        }

        $wards = ESS_Database::get_wards(['province_id' => $province_id]);

        // Admin cần tất cả thông tin (bao gồm tọa độ)
        if ($include_coordinates === 1) {
            // Add province coordinates to each ward for map positioning
            $province = ESS_Database::get_province($province_id);
            if ($province && $province->lat && $province->lng) {
                foreach ($wards as $ward) {
                    $ward->province_lat = $province->lat;
                    $ward->province_lng = $province->lng;
                }
            }
        } else {
            // Frontend chỉ cần id, name, status (để tối ưu response size)
            $wards = array_map(function ($ward) {
                return (object) [
                    'id' => $ward->id,
                    'name' => $ward->name,
                    'status' => $ward->status,
                ];
            }, $wards);
        }

        ess_send_json_success($wards);
    }

    /**
     * Get stores by filters (AJAX)
     */
    public function get_stores()
    {
        $province_id = isset($_GET['province_id']) ? intval($_GET['province_id']) : 0;
        $ward_id = isset($_GET['ward_id']) ? intval($_GET['ward_id']) : 0;

        $args = [
            'status' => 1,
        ];

        if ($province_id > 0) {
            $args['province_id'] = $province_id;
        }

        if ($ward_id > 0) {
            $args['ward_id'] = $ward_id;
        }

        $stores = ESS_Database::get_locations_with_details($args);

        ess_send_json_success($stores);
    }

    /**
     * Save province (AJAX)
     */
    public function save_province()
    {
        // Check permissions
        if (!ess_user_can_manage()) {
            ess_send_json_error('Không có quyền thực hiện');
            return;
        }

        // Verify nonce
        if (!check_ajax_referer('ess_admin_nonce', 'nonce', false)) {
            ess_send_json_error('Nonce verification failed');
            return;
        }

        // Get data
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $data = [
            'name' => sanitize_text_field($_POST['name'] ?? ''),
            'slug' => sanitize_text_field($_POST['slug'] ?? ''),
            'ordering' => intval($_POST['ordering'] ?? 0),
            'status' => intval($_POST['status'] ?? 1),
        ];

        // Validate
        if (empty($data['name'])) {
            ess_send_json_error('Vui lòng nhập tên tỉnh/thành phố');
            return;
        }

        // Save
        $result = ESS_Database::save_province($data, $id);

        if ($result) {
            ess_send_json_success(['id' => $result], $id > 0 ? 'Cập nhật thành công' : 'Thêm mới thành công');
        } else {
            ess_send_json_error('Có lỗi xảy ra, vui lòng thử lại');
        }
    }

    /**
     * Save ward (AJAX)
     */
    public function save_ward()
    {
        // Check permissions
        if (!ess_user_can_manage()) {
            ess_send_json_error('Không có quyền thực hiện');
            return;
        }

        // Verify nonce
        if (!check_ajax_referer('ess_admin_nonce', 'nonce', false)) {
            ess_send_json_error('Nonce verification failed');
            return;
        }

        // Get data
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $data = [
            'province_id' => intval($_POST['province_id'] ?? 0),
            'name' => sanitize_text_field($_POST['name'] ?? ''),
            'slug' => sanitize_text_field($_POST['slug'] ?? ''),
            'ordering' => intval($_POST['ordering'] ?? 0),
            'status' => intval($_POST['status'] ?? 1),
        ];

        // Validate
        if (empty($data['name'])) {
            ess_send_json_error('Vui lòng nhập tên xã/phường');
            return;
        }

        if ($data['province_id'] <= 0) {
            ess_send_json_error('Vui lòng chọn tỉnh/thành phố');
            return;
        }

        // Save
        $result = ESS_Database::save_ward($data, $id);

        if ($result) {
            ess_send_json_success(['id' => $result], $id > 0 ? 'Cập nhật thành công' : 'Thêm mới thành công');
        } else {
            ess_send_json_error('Có lỗi xảy ra, vui lòng thử lại');
        }
    }

    /**
     * Save store (AJAX)
     */
    public function save_store()
    {
        // Check permissions
        if (!ess_user_can_manage()) {
            ess_send_json_error('Không có quyền thực hiện');
            return;
        }

        // Verify nonce
        if (!check_ajax_referer('ess_admin_nonce', 'nonce', false)) {
            ess_send_json_error('Nonce verification failed');
            return;
        }

        // Get data
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $data = [
            'province_id' => intval($_POST['province_id'] ?? 0),
            'ward_id' => !empty($_POST['ward_id']) ? intval($_POST['ward_id']) : null,
            'store_name' => sanitize_text_field($_POST['store_name'] ?? ''),
            'address' => sanitize_textarea_field($_POST['address'] ?? ''),
            'phone' => sanitize_text_field($_POST['phone'] ?? ''),
            'email' => sanitize_email($_POST['email'] ?? ''),
            'open_time' => sanitize_text_field($_POST['open_time'] ?? ''),
            'lat' => floatval($_POST['lat'] ?? 0),
            'lng' => floatval($_POST['lng'] ?? 0),
            'description' => wp_kses_post($_POST['description'] ?? ''),
            'image_url' => esc_url_raw($_POST['image_url'] ?? ''),
            'ordering' => intval($_POST['ordering'] ?? 0),
            'status' => intval($_POST['status'] ?? 1),
        ];

        // Validate
        if (empty($data['store_name'])) {
            ess_send_json_error('Vui lòng nhập tên cửa hàng');
            return;
        }

        if ($data['province_id'] <= 0) {
            ess_send_json_error('Vui lòng chọn tỉnh/thành phố');
            return;
        }

        // Save
        $result = ESS_Database::save_location($data, $id);

        if ($result) {
            ess_send_json_success(['id' => $result], $id > 0 ? 'Cập nhật thành công' : 'Thêm mới thành công');
        } else {
            ess_send_json_error('Có lỗi xảy ra, vui lòng thử lại');
        }
    }
}
