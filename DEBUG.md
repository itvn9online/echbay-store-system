# Debug Guide - Hướng dẫn gỡ lỗi

## Lỗi: "Không tìm thấy cửa hàng nào"

### Các bước kiểm tra:

#### 1. Kiểm tra dữ liệu đã được thêm chưa

```sql
-- Vào phpMyAdmin hoặc database client và chạy:
SELECT * FROM wp_echbay_store_provinces;
SELECT * FROM wp_echbay_store_wards;
SELECT * FROM wp_echbay_store_locations;
```

Đảm bảo:

- Có ít nhất 1 tỉnh với `status = 1`
- Có ít nhất 1 cửa hàng với `status = 1`
- Cửa hàng có `province_id` hợp lệ
- Tọa độ `lat` và `lng` đã được điền

#### 2. Kiểm tra AJAX response

**Mở trình duyệt:**

1. Nhấn F12 để mở Developer Tools
2. Chọn tab "Network"
3. Chọn tỉnh/thành phố và click "Tìm kiếm"
4. Tìm request có tên `admin-ajax.php?action=ess_get_stores`
5. Click vào request đó và xem tab "Response"

**Response đúng sẽ như này:**

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "store_name": "Cửa hàng ABC",
      "province_id": 1,
      "ward_id": 1,
      "lat": "21.0285",
      "lng": "105.8542",
      ...
    }
  ]
}
```

**Nếu response trống hoặc lỗi:**

- Kiểm tra `status = 1` trong database
- Kiểm tra `province_id` có khớp không
- Kiểm tra có lỗi PHP trong WordPress debug log

#### 3. Bật WordPress Debug Mode

Thêm vào `wp-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Sau đó kiểm tra file `wp-content/debug.log`

#### 4. Kiểm tra JavaScript Console

Mở Console (F12) và xem có lỗi JavaScript không:

- Lỗi Leaflet không load
- Lỗi jQuery conflict
- Lỗi AJAX failed

#### 5. Kiểm tra quyền user

Đảm bảo user có quyền `manage_options` để thêm/sửa dữ liệu.

#### 6. Test AJAX trực tiếp

Mở trình duyệt và truy cập:

```
https://your-site.com/wp-admin/admin-ajax.php?action=ess_get_stores&province_id=1
```

Thay `your-site.com` và `province_id=1` phù hợp.

#### 7. Kiểm tra version

Đảm bảo CSS/JS được load mới nhất:

- Ctrl + F5 để hard refresh
- Xóa cache browser
- Kiểm tra `ESS_VERSION` trong file `echbay-store-system.php`

### Lỗi thường gặp khác:

#### Bản đồ không hiển thị

- Kiểm tra Leaflet.js đã load chưa (xem Network tab)
- Kiểm tra có lỗi CSS không
- Thử reload trang

#### Không load được xã/phường

- Kiểm tra AJAX `ess_get_wards` trong Network tab
- Kiểm tra `province_id` có hợp lệ không

#### Marker không hiển thị

- Kiểm tra `lat` và `lng` có hợp lệ không (-90 đến 90, -180 đến 180)
- Kiểm tra marker clustering có bật không
- Zoom out bản đồ để xem có marker ở xa không

## Test nhanh với data mẫu

```sql
-- Thêm tỉnh
INSERT INTO wp_echbay_store_provinces (name, slug, ordering, status)
VALUES ('Hà Nội', 'ha-noi', 0, 1);

-- Lấy ID tỉnh vừa tạo (giả sử là 1)
INSERT INTO wp_echbay_store_wards (province_id, name, slug, ordering, status)
VALUES (1, 'Hoàn Kiếm', 'hoan-kiem', 0, 1);

-- Thêm cửa hàng (giả sử ward_id là 1)
INSERT INTO wp_echbay_store_locations
(province_id, ward_id, store_name, address, phone, lat, lng, status)
VALUES
(1, 1, 'Cửa hàng Hoàn Kiếm', 'Số 1 Đinh Tiên Hoàng', '0123456789', 21.0285, 105.8542, 1);
```

Sau đó:

1. Reload trang frontend
2. Chọn "Hà Nội" và click "Tìm kiếm"

Nếu vẫn không thấy, kiểm tra lại các bước trên.
