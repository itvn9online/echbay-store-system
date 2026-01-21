<?php

/**
 * Admin View: Stores Management  
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ess_save_store'])) {
    check_admin_referer('ess_save_store');

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $data = [
        'province_id' => intval($_POST['province_id']),
        'ward_id' => !empty($_POST['ward_id']) ? intval($_POST['ward_id']) : null,
        'store_name' => sanitize_text_field($_POST['store_name']),
        'address' => sanitize_textarea_field($_POST['address']),
        'phone' => sanitize_text_field($_POST['phone']),
        'email' => sanitize_email($_POST['email']),
        'open_time' => sanitize_text_field($_POST['open_time']),
        'lat' => floatval($_POST['lat']),
        'lng' => floatval($_POST['lng']),
        'description' => wp_kses_post($_POST['description']),
        'image_url' => esc_url_raw($_POST['image_url']),
        'ordering' => intval($_POST['ordering']),
        'status' => isset($_POST['status']) ? 1 : 0,
    ];

    if (ESS_Database::save_location($data, $id)) {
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
    $edit_item = ESS_Database::get_location($edit_id);
}

// Get all provinces for dropdown
$provinces = ESS_Database::get_provinces();

// Get stores
$stores_args = ['status' => 'all', 'orderby' => 'ordering', 'order' => 'ASC'];
if ($filter_province_id > 0) {
    $stores_args['province_id'] = $filter_province_id;
}
$stores = ESS_Database::get_locations_with_details($stores_args);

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
    <h1 class="wp-heading-inline">Quản lý Cửa hàng</h1>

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
                <input type="hidden" name="page" value="ess-stores">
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
                    <th>Tên cửa hàng</th>
                    <th style="width: 150px">Tỉnh/Thành</th>
                    <th style="width: 150px">Xã/Phường</th>
                    <th style="width: 180px">Tọa độ (Lat, Lng)</th>
                    <th style="width: 120px">Điện thoại</th>
                    <th style="width: 100px">Trạng thái</th>
                    <th style="width: 150px">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stores)): ?>
                    <?php foreach ($stores as $item): ?>
                        <tr>
                            <td><?php echo esc_html($item->id); ?></td>
                            <td>
                                <strong><?php echo esc_html($item->store_name); ?></strong><br>
                                <small><?php echo esc_html($item->address); ?></small>
                            </td>
                            <td><?php echo esc_html($item->province_name); ?></td>
                            <td><?php echo esc_html($item->ward_name ?: '—'); ?></td>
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
                            <td><?php echo esc_html($item->phone); ?></td>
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
        <div style="max-width: 1000px; margin-top: 20px;">
            <form method="post" action="" id="ess-store-form">
                <?php wp_nonce_field('ess_save_store'); ?>
                <input type="hidden" name="id" value="<?php echo esc_attr($edit_id); ?>">

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="store_name">Tên cửa hàng <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="text" id="store_name" name="store_name" class="regular-text"
                                value="<?php echo esc_attr($edit_item->store_name ?? ''); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="province_id">Tỉnh/Thành phố <span class="required">*</span></label>
                        </th>
                        <td>
                            <select id="province_id" name="province_id" class="ess-province-select" required>
                                <option value="">-- Chọn Tỉnh/Thành phố --</option>
                                <?php foreach ($provinces as $province): ?>
                                    <option value="<?php echo esc_attr($province->id); ?>"
                                        <?php selected($edit_item->province_id ?? 0, $province->id); ?>
                                        data-lat="<?php echo esc_attr($province->lat ?? ''); ?>"
                                        data-lng="<?php echo esc_attr($province->lng ?? ''); ?>">
                                        <?php echo esc_html($province->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="ward_id">Xã/Phường</label>
                        </th>
                        <td>
                            <select id="ward_id" name="ward_id" class="ess-ward-select">
                                <option value="">-- Chọn Xã/Phường --</option>
                                <?php
                                if ($edit_item && $edit_item->province_id) {
                                    $wards = ESS_Database::get_wards(['province_id' => $edit_item->province_id]);
                                    // Get province coordinates for fallback
                                    $province = ESS_Database::get_province($edit_item->province_id);

                                    foreach ($wards as $ward) {
                                        $data_attrs = '';
                                        if ($ward->lat && $ward->lng) {
                                            $data_attrs .= sprintf(' data-lat="%s" data-lng="%s"', esc_attr($ward->lat), esc_attr($ward->lng));
                                        }
                                        if ($province && $province->lat && $province->lng) {
                                            $data_attrs .= sprintf(' data-province-lat="%s" data-province-lng="%s"', esc_attr($province->lat), esc_attr($province->lng));
                                        }

                                        printf(
                                            '<option value="%d"%s%s>%s</option>',
                                            $ward->id,
                                            selected($edit_item->ward_id, $ward->id, false),
                                            $data_attrs,
                                            esc_html($ward->name)
                                        );
                                    }
                                }
                                ?>
                            </select>
                            <p class="description">Chọn Tỉnh/Thành phố trước</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="address">Địa chỉ <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="text" id="address" name="address" class="large-text"
                                value="<?php echo esc_attr($edit_item->address ?? ''); ?>"
                                pattern=".*,.*"
                                title="Địa chỉ phải có ít nhất 1 dấu phẩy (,) để phân cách số nhà, ngõ/ngách hoặc thôn/xóm"
                                required>
                            <p class="description">Bắt buộc. Phải có ít nhất 1 dấu phẩy để phân cách (ví dụ: Số 123, Ngõ 45, Đường ABC)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="phone">Số điện thoại</label>
                        </th>
                        <td>
                            <input type="tel" id="phone" name="phone" class="regular-text"
                                value="<?php echo esc_attr($edit_item->phone ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="email">Email</label>
                        </th>
                        <td>
                            <input type="email" id="email" name="email" class="regular-text"
                                value="<?php echo esc_attr($edit_item->email ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="open_time">Giờ mở cửa</label>
                        </th>
                        <td>
                            <input type="text" id="open_time" name="open_time" class="regular-text"
                                value="<?php echo esc_attr($edit_item->open_time ?? ''); ?>"
                                placeholder="Ví dụ: 8:00 - 21:00">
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
                                <button type="button" id="ess-find-coords-from-ward" class="button">
                                    <span class="dashicons dashicons-search"></span> Tìm tọa độ
                                </button>
                            </div>
                            <p class="description">Bắt buộc. Chọn Xã/Phường trước rồi click [Tìm tọa độ] để lấy tọa độ, hoặc click vào bản đồ bên dưới để chọn vị trí cụ thể</p>

                            <!-- Map Picker -->
                            <div id="ess-map-picker" style="height: 400px; margin-top: 10px; border: 1px solid #ddd;"></div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="description">Mô tả</label>
                        </th>
                        <td>
                            <?php
                            wp_editor(
                                $edit_item->description ?? '',
                                'description',
                                [
                                    'textarea_rows' => 5,
                                    'media_buttons' => false,
                                    'teeny' => true,
                                ]
                            );
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="image_url">URL hình ảnh</label>
                        </th>
                        <td>
                            <input type="url" id="image_url" name="image_url" class="large-text"
                                value="<?php echo esc_attr($edit_item->image_url ?? ''); ?>">
                            <p class="description">URL của hình ảnh cửa hàng</p>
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
                    <button type="submit" name="ess_save_store" class="button button-primary button-large">
                        <?php echo $edit_id > 0 ? 'Cập nhật' : 'Thêm mới'; ?>
                    </button>
                    <a href="<?php echo esc_url(remove_query_arg(['action', 'id'])); ?>" class="button button-large">Hủy</a>
                </p>
            </form>
        </div>
    <?php endif; ?>
</div>