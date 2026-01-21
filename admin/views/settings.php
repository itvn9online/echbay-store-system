<?php

/**
 * Admin View: Settings
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ess_save_settings'])) {
    check_admin_referer('ess_save_settings');

    $errors = [];

    // Validate map_height
    $map_height = sanitize_text_field($_POST['map_height']);
    $map_height = trim($map_height); // Remove whitespace

    if (empty($map_height)) {
        $errors[] = 'Chiều cao bản đồ không được để trống';
    } else {
        // If numeric, auto-append 'px'
        if (is_numeric($map_height)) {
            $map_height = $map_height . 'px';
        } else {
            // Remove all whitespace from string before validation
            $map_height = preg_replace('/\s+/', '', $map_height);

            // Validate format
            if (!preg_match('/^\d+(\.\d+)?(px|vh|%|em|rem)$/', $map_height)) {
                $errors[] = 'Chiều cao bản đồ không hợp lệ (ví dụ: 500px, 50vh, 600px, hoặc chỉ nhập số như 500)';
            }
        }
    }

    // Validate map_zoom
    $map_zoom = intval($_POST['map_zoom']);
    if ($map_zoom < 1 || $map_zoom > 18) {
        $errors[] = 'Mức zoom phải từ 1 đến 18';
    }

    // Validate map_center_lat
    $map_center_lat = floatval($_POST['map_center_lat']);
    if ($map_center_lat < -90 || $map_center_lat > 90) {
        $errors[] = 'Latitude phải từ -90 đến 90';
    }

    // Validate map_center_lng
    $map_center_lng = floatval($_POST['map_center_lng']);
    if ($map_center_lng < -180 || $map_center_lng > 180) {
        $errors[] = 'Longitude phải từ -180 đến 180';
    }

    if (empty($errors)) {
        update_option('ess_map_height', $map_height);
        update_option('ess_map_zoom', $map_zoom);
        update_option('ess_map_center_lat', $map_center_lat);
        update_option('ess_map_center_lng', $map_center_lng);
        update_option('ess_enable_clustering', isset($_POST['enable_clustering']) ? 1 : 0);

        $message = 'Lưu cài đặt thành công!';
    } else {
        $error = implode('<br>', $errors);
    }
}

// Get current settings
$map_height = get_option('ess_map_height', '600px');
$map_zoom = get_option('ess_map_zoom', 6);
$map_center_lat = get_option('ess_map_center_lat', 16.0544068);
$map_center_lng = get_option('ess_map_center_lng', 108.2021667);
$enable_clustering = get_option('ess_enable_clustering', 1);

if (!empty($message)) {
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
}
if (!empty($error)) {
    echo '<div class="notice notice-error is-dismissible"><p>' . $error . '</p></div>';
}
?>

<div class="wrap">
    <h1>Cài đặt Hệ thống cửa hàng</h1>

    <form method="post" action="">
        <?php wp_nonce_field('ess_save_settings'); ?>

        <h2 class="title">Cài đặt bản đồ</h2>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="map_height">Chiều cao bản đồ <span class="required">*</span></label>
                </th>
                <td>
                    <input type="text" id="map_height" name="map_height"
                        value="<?php echo esc_attr($map_height); ?>" class="regular-text" required>
                    <p class="description">Ví dụ: 500px, 50vh, 600px, hoặc chỉ nhập số như 500 (tự động thêm px)</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="map_zoom">Mức zoom mặc định</label>
                </th>
                <td>
                    <input type="number" id="map_zoom" name="map_zoom" min="1" max="18"
                        value="<?php echo esc_attr($map_zoom); ?>">
                    <p class="description">Từ 1 (xa nhất) đến 18 (gần nhất). Khuyến nghị: 6-7 cho Việt Nam</p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>Tọa độ trung tâm mặc định</label>
                </th>
                <td>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" id="map_center_lat" name="map_center_lat"
                            value="<?php echo esc_attr($map_center_lat); ?>" placeholder="Latitude" style="width: 150px;">
                        <input type="text" id="map_center_lng" name="map_center_lng"
                            value="<?php echo esc_attr($map_center_lng); ?>" placeholder="Longitude" style="width: 150px;">
                    </div>
                    <p class="description">Vị trí trung tâm khi load bản đồ lần đầu (mặc định: trung tâm Việt Nam)</p>
                </td>
            </tr>
            <tr>
                <th scope="row">Marker Clustering</th>
                <td>
                    <label>
                        <input type="checkbox" name="enable_clustering" value="1"
                            <?php checked($enable_clustering, 1); ?>>
                        Bật nhóm marker khi nhiều cửa hàng gần nhau
                    </label>
                    <p class="description">Giúp bản đồ gọn gàng hơn khi có nhiều cửa hàng</p>
                </td>
            </tr>
        </table>

        <h2 class="title">Shortcode</h2>
        <table class="form-table">
            <tr>
                <th scope="row">Sử dụng</th>
                <td>
                    <p>Thêm shortcode sau vào trang/bài viết để hiển thị hệ thống cửa hàng:</p>
                    <div>
                        <input type="text" readonly value="[store_locator]" style="width: 88%; max-width: 555px;"
                            onclick="this.select();"
                            title="Click để sao chép shortcode vào clipboard" />
                    </div>

                    <p style="margin-top: 15px;"><strong>Tham số tùy chọn:</strong></p>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <li><code>province_id</code> - Hiển thị chỉ cửa hàng của tỉnh cụ thể</li>
                        <li><code>limit</code> - Giới hạn số lượng cửa hàng hiển thị</li>
                        <li><code>map_height</code> - Chiều cao bản đồ (ghi đè cài đặt)</li>
                    </ul>

                    <p style="margin-top: 10px;"><strong>Ví dụ:</strong></p>
                    <div>
                        <textarea readonly style="width: 88%; max-width: 555px;" rows="1"
                            onclick="this.select();"
                            title="Click để sao chép ví dụ shortcode vào clipboard">[store_locator province_id="1" limit="20" map_height="800px"]</textarea>
                    </div>
                </td>
            </tr>
        </table>

        <p class="submit">
            <button type="submit" name="ess_save_settings" class="button button-primary button-large">
                Lưu cài đặt
            </button>
        </p>
    </form>
</div>