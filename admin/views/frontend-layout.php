<?php

/**
 * Frontend Layout Template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ess-store-locator" data-province-id="<?php echo esc_attr($atts['province_id']); ?>" data-limit="<?php echo esc_attr($atts['limit']); ?>">
    <div class="ess-container">
        <!-- Filter Section -->
        <div class="ess-filter-section">
            <div class="ess-filter-form">
                <!-- Province Filter -->
                <div class="ess-filter-item">
                    <!-- <label for="ess-province-filter">Tỉnh/Thành phố</label> -->
                    <select id="ess-province-filter" class="ess-select">
                        <option value="">-- Chọn Tỉnh/Thành phố --</option>
                        <?php foreach ($provinces as $province): ?>
                            <?php if ($province->status == 1): ?>
                                <option value="<?php echo esc_attr($province->id); ?>"
                                    <?php selected($atts['province_id'], $province->id); ?>>
                                    <?php echo esc_html($province->name); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ward Filter -->
                <div class="ess-filter-item">
                    <!-- <label for="ess-ward-filter">Xã/Phường</label> -->
                    <select id="ess-ward-filter" class="ess-select" disabled>
                        <option value="">-- Chọn Xã/Phường --</option>
                    </select>
                </div>
            </div>

            <!-- Store List -->
            <div class="ess-store-list">
                <div class="ess-store-list-header">
                    <h4>Danh sách cửa hàng <span class="ess-store-count">(0)</span></h4>
                </div>

                <div id="ess-store-items" class="ess-store-items">
                    <div class="ess-no-stores">
                        <p>Đang tải danh sách cửa hàng...</p>
                    </div>
                </div>

                <div id="ess-loading" class="ess-loading" style="display: none;">
                    <span class="spinner is-active"></span> Đang tải...
                </div>
            </div>
        </div>

        <!-- Map Section -->
        <div class="ess-map-section">
            <div id="ess-map" class="ess-map" style="height: <?php echo esc_attr($atts['map_height']); ?>;"></div>
        </div>
    </div>
</div>