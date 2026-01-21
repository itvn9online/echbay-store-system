<?php

/**
 * Admin View: Wards Management
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ess_save_ward'])) {
    check_admin_referer('ess_save_ward');

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $data = [
        'province_id' => intval($_POST['province_id']),
        'name' => sanitize_text_field($_POST['name']),
        'slug' => sanitize_text_field($_POST['slug']),
        'lat' => floatval($_POST['lat']),
        'lng' => floatval($_POST['lng']),
        'ordering' => intval($_POST['ordering']),
        'status' => isset($_POST['status']) ? 1 : 0,
    ];

    if (ESS_Database::save_ward($data, $id)) {
        $message = $id > 0 ? 'Cập nhật thành công!' : 'Thêm mới thành công!';
    } else {
        $message = 'Có lỗi xảy ra!';
    }
}

// Get action
$action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
$edit_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$filter_province_id = isset($_GET['province_id']) ? intval($_GET['province_id']) : 0;

// Get item for editing
$edit_item = null;
if ($action === 'edit' && $edit_id > 0) {
    $edit_item = ESS_Database::get_ward($edit_id);
}

// Get all provinces for dropdown
$provinces = ESS_Database::get_provinces();

// Get wards
$wards_args = ['status' => 'all', 'orderby' => 'ordering', 'order' => 'ASC'];
if ($filter_province_id > 0) {
    $wards_args['province_id'] = $filter_province_id;
}
$wards = ESS_Database::get_wards($wards_args);

// Display messages
if (isset($_GET['message'])) {
    $msg = sanitize_text_field($_GET['message']);
    if ($msg === 'deleted') {
        echo '<div class="notice notice-success is-dismissible"><p>Xóa thành công!</p></div>';
    }
}
if (!empty($message)) {
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline">Quản lý Xã/Phường</h1>

    <?php if ($action === 'list'): ?>
        <a href="<?php echo esc_url(add_query_arg('action', 'add')); ?>" class="page-title-action">Thêm mới</a>
    <?php else: ?>
        <a href="<?php echo esc_url(remove_query_arg(['action', 'id'])); ?>" class="page-title-action">Quay lại danh sách</a>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php if ($action === 'list'): ?>
        <!-- Filter -->
        <div style="margin: 15px 0;">
            <form method="get" action="">
                <input type="hidden" name="page" value="ess-wards">
                <label>Lọc theo Tỉnh/Thành phố:</label>
                <select name="province_id" onchange="this.form.submit()">
                    <option value="0">-- Tất cả --</option>
                    <?php foreach ($provinces as $province): ?>
                        <option value="<?php echo esc_attr($province->id); ?>"
                            <?php selected($filter_province_id, $province->id); ?>>
                            <?php echo esc_html($province->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <!-- List View -->
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 50px">ID</th>
                    <th style="width: 200px">Tỉnh/Thành phố</th>
                    <th>Tên</th>
                    <th>Slug</th>
                    <th style="width: 180px">Tọa độ (Lat, Lng)</th>
                    <th style="width: 100px">Thứ tự</th>
                    <th style="width: 100px">Trạng thái</th>
                    <th style="width: 150px">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($wards)): ?>
                    <?php
                    // Create province lookup
                    $province_lookup = [];
                    foreach ($provinces as $p) {
                        $province_lookup[$p->id] = $p->name;
                    }

                    foreach ($wards as $item):
                        $province_name = $province_lookup[$item->province_id] ?? '';
                    ?>
                        <tr>
                            <td><?php echo esc_html($item->id); ?></td>
                            <td><?php echo esc_html($province_name); ?></td>
                            <td><strong><?php echo esc_html($item->name); ?></strong></td>
                            <td><?php echo esc_html($item->slug); ?></td>
                            <td>
                                <?php if ($item->lat && $item->lng): ?>
                                    <?php echo esc_html($item->lat); ?>, <?php echo esc_html($item->lng); ?><br>
                                    <a href="https://www.google.com/maps?q=<?php echo esc_attr($item->lat); ?>,<?php echo esc_attr($item->lng); ?>" target="_blank" class="button button-small" style="margin-top: 5px;">
                                        <span class="dashicons dashicons-location" style="vertical-align: middle;"></span> Xem bản đồ
                                    </a>
                                <?php else: ?>
                                    <span style="color: #999;">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($item->ordering); ?></td>
                            <td>
                                <?php if ($item->status == 1): ?>
                                    <span class="dashicons dashicons-yes-alt" style="color: green"></span> Bật
                                <?php else: ?>
                                    <span class="dashicons dashicons-dismiss" style="color: red"></span> Tắt
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo esc_url(add_query_arg(['action' => 'edit', 'id' => $item->id])); ?>" class="button button-small">Sửa</a>
                                <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'delete', 'id' => $item->id]), 'ess_delete')); ?>" class="button button-small" onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 20px;">Chưa có dữ liệu</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

    <?php else: ?>
        <!-- Add/Edit Form -->
        <div style="max-width: 800px; margin-top: 20px;">
            <form method="post" action="">
                <?php wp_nonce_field('ess_save_ward'); ?>
                <input type="hidden" name="id" value="<?php echo esc_attr($edit_id); ?>">

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="province_id">Tỉnh/Thành phố <span class="required">*</span></label>
                        </th>
                        <td>
                            <select id="province_id" name="province_id" class="ess-province-select" required>
                                <option value="">-- Chọn Tỉnh/Thành phố --</option>
                                <?php foreach ($provinces as $province): ?>
                                    <option value="<?php echo esc_attr($province->id); ?>"
                                        <?php selected($edit_item->province_id ?? 0, $province->id); ?>>
                                        <?php echo esc_html($province->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="name">Tên Xã/Phường <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="text" id="name" name="name" class="regular-text"
                                value="<?php echo esc_attr($edit_item->name ?? ''); ?>" required>
                            <p class="description">Ví dụ: Phường 1, Xã Tân Thành, Thị trấn Long Thành</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="slug">Slug</label>
                        </th>
                        <td>
                            <input type="text" id="slug" name="slug" class="regular-text"
                                value="<?php echo esc_attr($edit_item->slug ?? ''); ?>">
                            <p class="description">Để trống để tự động tạo từ tên</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label>Tọa độ (Lat, Lng) <span class="required">*</span></label>
                        </th>
                        <td>
                            <div style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                                <input type="text" id="lat" name="lat" placeholder="Latitude"
                                    value="<?php echo esc_attr($edit_item->lat ?? ''); ?>" style="width: 150px;" required>
                                <input type="text" id="lng" name="lng" placeholder="Longitude"
                                    value="<?php echo esc_attr($edit_item->lng ?? ''); ?>" style="width: 150px;" required>
                                <button type="button" id="ess-find-coords" class="button">
                                    <span class="dashicons dashicons-search"></span> Tìm tọa độ
                                </button>
                            </div>
                            <p class="description">Bắt buộc. Click [Tìm tọa độ] để tự động tìm theo tên, hoặc click vào bản đồ bên dưới để chọn vị trí</p>

                            <!-- Map Picker -->
                            <div id="ess-map-picker" style="height: 400px; margin-top: 10px; border: 1px solid #ddd;"></div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="ordering">Thứ tự</label>
                        </th>
                        <td>
                            <input type="number" id="ordering" name="ordering" min="0"
                                value="<?php echo esc_attr($edit_item->ordering ?? 0); ?>">
                            <p class="description">Số càng to sẽ hiển thị trước</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Trạng thái</th>
                        <td>
                            <label>
                                <input type="checkbox" name="status" value="1"
                                    <?php checked($edit_item->status ?? 1, 1); ?>>
                                Bật hiển thị
                            </label>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" name="ess_save_ward" class="button button-primary button-large">
                        <?php echo $edit_id > 0 ? 'Cập nhật' : 'Thêm mới'; ?>
                    </button>
                    <a href="<?php echo esc_url(remove_query_arg(['action', 'id'])); ?>" class="button button-large">Hủy</a>
                </p>
            </form>
        </div>
    <?php endif; ?>
</div>