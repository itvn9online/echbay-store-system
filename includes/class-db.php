<?php

/**
 * Database class - Handle database operations
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class ESS_Database
{

    /**
     * Create plugin tables
     */
    public static function create_tables()
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        // Provinces table
        $table_provinces = ess_get_table_name('provinces');
        $sql_provinces = "CREATE TABLE IF NOT EXISTS $table_provinces (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            slug varchar(255) NOT NULL,
            lat decimal(10,7) NULL,
            lng decimal(10,7) NULL,
            ordering int(11) DEFAULT 0,
            status tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY status (status),
            KEY ordering (ordering),
            KEY lat_lng (lat, lng)
        ) $charset_collate;";

        dbDelta($sql_provinces);

        // Wards table
        $table_wards = ess_get_table_name('wards');
        $sql_wards = "CREATE TABLE IF NOT EXISTS $table_wards (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            province_id bigint(20) UNSIGNED NOT NULL,
            name varchar(255) NOT NULL,
            slug varchar(255) NOT NULL,
            lat decimal(10,7) NULL,
            lng decimal(10,7) NULL,
            ordering int(11) DEFAULT 0,
            status tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY province_id (province_id),
            KEY slug (slug),
            KEY status (status),
            KEY ordering (ordering),
            KEY lat_lng (lat, lng)
        ) $charset_collate;";

        dbDelta($sql_wards);

        // Locations table
        $table_locations = ess_get_table_name('locations');
        $sql_locations = "CREATE TABLE IF NOT EXISTS $table_locations (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            province_id bigint(20) UNSIGNED NOT NULL,
            ward_id bigint(20) UNSIGNED NULL,
            store_name varchar(255) NOT NULL,
            address text,
            phone varchar(20),
            email varchar(100),
            open_time varchar(255),
            lat decimal(10,7),
            lng decimal(10,7),
            description text,
            image_url varchar(500),
            ordering int(11) DEFAULT 0,
            status tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY province_id (province_id),
            KEY ward_id (ward_id),
            KEY status (status),
            KEY ordering (ordering),
            KEY lat_lng (lat, lng)
        ) $charset_collate;";

        dbDelta($sql_locations);

        // Update existing tables if columns don't exist
        self::update_schema();
    }

    /**
     * Update existing table schema
     */
    private static function update_schema()
    {
        global $wpdb;

        $table_provinces = ess_get_table_name('provinces');
        $table_wards = ess_get_table_name('wards');

        // Check and add lat/lng to provinces table
        $province_columns = $wpdb->get_col("DESCRIBE {$table_provinces}", 0);
        if (!in_array('lat', $province_columns)) {
            $wpdb->query("ALTER TABLE {$table_provinces} ADD COLUMN lat decimal(10,7) NULL AFTER slug");
        }
        if (!in_array('lng', $province_columns)) {
            $wpdb->query("ALTER TABLE {$table_provinces} ADD COLUMN lng decimal(10,7) NULL AFTER lat");
        }

        // Check and add lat/lng to wards table
        $ward_columns = $wpdb->get_col("DESCRIBE {$table_wards}", 0);
        if (!in_array('lat', $ward_columns)) {
            $wpdb->query("ALTER TABLE {$table_wards} ADD COLUMN lat decimal(10,7) NULL AFTER slug");
        }
        if (!in_array('lng', $ward_columns)) {
            $wpdb->query("ALTER TABLE {$table_wards} ADD COLUMN lng decimal(10,7) NULL AFTER lat");
        }
    }

    /**
     * Drop plugin tables
     */
    public static function drop_tables()
    {
        global $wpdb;

        $tables = [
            ess_get_table_name('locations'),
            ess_get_table_name('wards'),
            ess_get_table_name('provinces'),
        ];

        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
    }

    /**
     * Get provinces
     */
    public static function get_provinces($args = [])
    {
        global $wpdb;

        $defaults = [
            'status' => 1,
            'orderby' => 'ordering',
            'order' => 'DESC',
        ];

        $args = wp_parse_args($args, $defaults);
        $table = ess_get_table_name('provinces');

        $where = '';
        if ($args['status'] !== 'all') {
            $where = $wpdb->prepare(' WHERE status = %d', $args['status']);
        }

        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);

        $sql = "SELECT * FROM $table $where ORDER BY $orderby";

        return $wpdb->get_results($sql);
    }

    /**
     * Get province by ID
     */
    public static function get_province($id)
    {
        global $wpdb;

        $table = ess_get_table_name('provinces');

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $id
        ));
    }

    /**
     * Insert or update province
     */
    public static function save_province($data, $id = 0)
    {
        global $wpdb;

        $table = ess_get_table_name('provinces');

        $province_data = [
            'name' => sanitize_text_field($data['name']),
            'slug' => !empty($data['slug']) ? ess_generate_slug($data['slug']) : ess_generate_slug($data['name']),
            'lat' => !empty($data['lat']) ? floatval($data['lat']) : null,
            'lng' => !empty($data['lng']) ? floatval($data['lng']) : null,
            'ordering' => ess_sanitize_ordering($data['ordering'] ?? 0),
            'status' => ess_sanitize_status($data['status'] ?? 1),
        ];

        if ($id > 0) {
            // Update
            $province_data['updated_at'] = ess_current_datetime();
            $result = $wpdb->update($table, $province_data, ['id' => $id]);
            return $result !== false ? $id : false;
        } else {
            // Insert
            $province_data['created_at'] = ess_current_datetime();
            $result = $wpdb->insert($table, $province_data);
            return $result ? $wpdb->insert_id : false;
        }
    }

    /**
     * Delete province
     */
    public static function delete_province($id)
    {
        global $wpdb;

        $table = ess_get_table_name('provinces');

        // Delete associated wards and locations first
        self::delete_wards_by_province($id);

        $result = $wpdb->delete($table, ['id' => $id]);
        return $result !== false;
    }

    /**
     * Get wards
     */
    public static function get_wards($args = [])
    {
        global $wpdb;

        $defaults = [
            'province_id' => 0,
            'status' => 1,
            'orderby' => 'ordering',
            'order' => 'DESC',
        ];

        $args = wp_parse_args($args, $defaults);
        $table = ess_get_table_name('wards');

        $where = [];
        if ($args['province_id'] > 0) {
            $where[] = $wpdb->prepare('province_id = %d', $args['province_id']);
        }
        if ($args['status'] !== 'all') {
            $where[] = $wpdb->prepare('status = %d', $args['status']);
        }

        $where_sql = !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);

        $sql = "SELECT * FROM $table $where_sql ORDER BY $orderby";

        return $wpdb->get_results($sql);
    }

    /**
     * Get ward by ID
     */
    public static function get_ward($id)
    {
        global $wpdb;

        $table = ess_get_table_name('wards');

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $id
        ));
    }

    /**
     * Insert or update ward
     */
    public static function save_ward($data, $id = 0)
    {
        global $wpdb;

        $table = ess_get_table_name('wards');

        $ward_data = [
            'province_id' => intval($data['province_id']),
            'name' => sanitize_text_field($data['name']),
            'slug' => !empty($data['slug']) ? ess_generate_slug($data['slug']) : ess_generate_slug($data['name']),
            'lat' => !empty($data['lat']) ? floatval($data['lat']) : null,
            'lng' => !empty($data['lng']) ? floatval($data['lng']) : null,
            'ordering' => ess_sanitize_ordering($data['ordering'] ?? 0),
            'status' => ess_sanitize_status($data['status'] ?? 1),
        ];

        if ($id > 0) {
            // Update
            $ward_data['updated_at'] = ess_current_datetime();
            $result = $wpdb->update($table, $ward_data, ['id' => $id]);
            return $result !== false ? $id : false;
        } else {
            // Insert
            $ward_data['created_at'] = ess_current_datetime();
            $result = $wpdb->insert($table, $ward_data);
            return $result ? $wpdb->insert_id : false;
        }
    }

    /**
     * Delete ward
     */
    public static function delete_ward($id)
    {
        global $wpdb;

        $table = ess_get_table_name('wards');

        // Delete associated locations first
        self::delete_locations_by_ward($id);

        $result = $wpdb->delete($table, ['id' => $id]);
        return $result !== false;
    }

    /**
     * Delete wards by province
     */
    public static function delete_wards_by_province($province_id)
    {
        global $wpdb;

        $table = ess_get_table_name('wards');

        // Delete associated locations first
        $wards = self::get_wards(['province_id' => $province_id, 'status' => 'all']);
        foreach ($wards as $ward) {
            self::delete_locations_by_ward($ward->id);
        }

        // Delete wards
        $wpdb->delete($table, ['province_id' => $province_id]);
    }

    /**
     * Get locations (stores)
     */
    public static function get_locations($args = [])
    {
        global $wpdb;

        $defaults = [
            'province_id' => 0,
            'ward_id' => 0,
            'status' => 1,
            'orderby' => 'ordering',
            'order' => 'DESC',
            'limit' => 0,
        ];

        $args = wp_parse_args($args, $defaults);
        $table = ess_get_table_name('locations');

        $where = [];
        if ($args['province_id'] > 0) {
            $where[] = $wpdb->prepare('province_id = %d', $args['province_id']);
        }
        if ($args['ward_id'] > 0) {
            $where[] = $wpdb->prepare('ward_id = %d', $args['ward_id']);
        }
        if ($args['status'] !== 'all') {
            $where[] = $wpdb->prepare('status = %d', $args['status']);
        }

        $where_sql = !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        $limit_sql = $args['limit'] > 0 ? $wpdb->prepare(' LIMIT %d', $args['limit']) : '';

        $sql = "SELECT * FROM $table $where_sql ORDER BY $orderby $limit_sql";

        return $wpdb->get_results($sql);
    }

    /**
     * Get location by ID
     */
    public static function get_location($id)
    {
        global $wpdb;

        $table = ess_get_table_name('locations');

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $id
        ));
    }

    /**
     * Insert or update location
     */
    public static function save_location($data, $id = 0)
    {
        global $wpdb;

        $table = ess_get_table_name('locations');

        $location_data = [
            'province_id' => intval($data['province_id']),
            'ward_id' => !empty($data['ward_id']) ? intval($data['ward_id']) : null,
            'store_name' => sanitize_text_field($data['store_name']),
            'address' => sanitize_textarea_field($data['address'] ?? ''),
            'phone' => ess_format_phone($data['phone'] ?? ''),
            'email' => sanitize_email($data['email'] ?? ''),
            'open_time' => sanitize_text_field($data['open_time'] ?? ''),
            'lat' => ess_sanitize_lat($data['lat'] ?? 0),
            'lng' => ess_sanitize_lng($data['lng'] ?? 0),
            'description' => wp_kses_post($data['description'] ?? ''),
            'image_url' => esc_url_raw($data['image_url'] ?? ''),
            'ordering' => ess_sanitize_ordering($data['ordering'] ?? 0),
            'status' => ess_sanitize_status($data['status'] ?? 1),
        ];

        if ($id > 0) {
            // Update
            $location_data['updated_at'] = ess_current_datetime();
            $result = $wpdb->update($table, $location_data, ['id' => $id]);
            return $result !== false ? $id : false;
        } else {
            // Insert
            $location_data['created_at'] = ess_current_datetime();
            $result = $wpdb->insert($table, $location_data);
            return $result ? $wpdb->insert_id : false;
        }
    }

    /**
     * Delete location
     */
    public static function delete_location($id)
    {
        global $wpdb;

        $table = ess_get_table_name('locations');

        $result = $wpdb->delete($table, ['id' => $id]);
        return $result !== false;
    }

    /**
     * Delete locations by ward
     */
    public static function delete_locations_by_ward($ward_id)
    {
        global $wpdb;

        $table = ess_get_table_name('locations');
        $wpdb->delete($table, ['ward_id' => $ward_id]);
    }

    /**
     * Get locations with details (joined with provinces and wards)
     */
    public static function get_locations_with_details($args = [])
    {
        global $wpdb;

        $defaults = [
            'province_id' => 0,
            'ward_id' => 0,
            'status' => 1,
            'orderby' => 'l.ordering',
            'order' => 'ASC',
            'limit' => 0,
        ];

        $args = wp_parse_args($args, $defaults);

        $table_locations = ess_get_table_name('locations');
        $table_provinces = ess_get_table_name('provinces');
        $table_wards = ess_get_table_name('wards');

        $where = [];
        if ($args['province_id'] > 0) {
            $where[] = $wpdb->prepare('l.province_id = %d', $args['province_id']);
        }
        if ($args['ward_id'] > 0) {
            $where[] = $wpdb->prepare('l.ward_id = %d', $args['ward_id']);
        }
        if ($args['status'] !== 'all') {
            $where[] = $wpdb->prepare('l.status = %d', $args['status']);
        }

        $where_sql = !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        // $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        $orderby = $args['orderby'] . ' ' . $args['order'];
        $limit_sql = $args['limit'] > 0 ? $wpdb->prepare(' LIMIT %d', $args['limit']) : '';

        $sql = "SELECT l.*, p.name as province_name, w.name as ward_name
                FROM $table_locations l
                LEFT JOIN $table_provinces p ON l.province_id = p.id
                LEFT JOIN $table_wards w ON l.ward_id = w.id
                $where_sql
                ORDER BY $orderby
                $limit_sql";
        // die($sql);

        return $wpdb->get_results($sql);
    }
}
