# Hướng dẫn cài đặt & sử dụng

## Cài đặt

1. **Upload plugin**
   - Copy thư mục `echbay-store-system` vào `/wp-content/plugins/`
   - Hoặc nén thành file ZIP và upload qua WordPress Admin

2. **Kích hoạt plugin**
   - Vào WordPress Admin → Plugins
   - Tìm "Hệ Thống Cửa Hàng" và click "Activate"
   - Plugin sẽ tự động tạo các bảng database cần thiết

## Sử dụng

### Bước 1: Thêm dữ liệu địa phương

1. **Thêm Tỉnh/Thành phố**
   - Vào menu **Cửa hàng → Tỉnh/Thành phố**
   - Click "Thêm mới"
   - Nhập tên (ví dụ: "Hà Nội", "TP. Hồ Chí Minh")
   - Click "Thêm mới"

2. **Thêm Xã/Phường**
   - Vào menu **Cửa hàng → Xã/Phường**
   - Click "Thêm mới"
   - Chọn Tỉnh/Thành phố
   - Nhập tên (ví dụ: "Phường 1", "Xã Tân Thành")
   - Click "Thêm mới"

### Bước 2: Thêm cửa hàng

1. Vào menu **Cửa hàng → Cửa hàng**
2. Click "Thêm mới"
3. Điền thông tin:
   - Tên cửa hàng \*
   - Chọn Tỉnh/Thành phố \*
   - Chọn Xã/Phường (tùy chọn)
   - Địa chỉ chi tiết
   - Số điện thoại
   - Email
   - Giờ mở cửa
   - **Tọa độ**: Click vào bản đồ để chọn vị trí hoặc nhập tay
   - Mô tả
   - URL hình ảnh
4. Click "Thêm mới"

### Bước 3: Hiển thị trên website

1. Tạo trang mới (ví dụ: "Hệ thống cửa hàng")
2. Thêm shortcode:
   ```
   [store_locator]
   ```
3. Xuất bản trang

**Tùy chọn shortcode:**

```
[store_locator province_id="1" limit="20" map_height="600px"]
```

### Bước 4: Cài đặt (tùy chọn)

Vào menu **Cửa hàng → Cài đặt** để tùy chỉnh:

- Chiều cao bản đồ
- Mức zoom mặc định
- Tọa độ trung tâm
- Bật/tắt marker clustering

## Tính năng chính

✅ Quản lý Tỉnh/Thành phố - Xã/Phường - Cửa hàng  
✅ Bản đồ Leaflet.js + OpenStreetMap (miễn phí)  
✅ Marker clustering (nhóm cửa hàng gần nhau)  
✅ Bộ lọc động theo tỉnh/xã  
✅ Click vào bản đồ để chọn tọa độ  
✅ Responsive, mobile-friendly  
✅ AJAX load nhanh

## Gỡ lỗi

**Bản đồ không hiển thị?**

- Kiểm tra console browser xem có lỗi JavaScript không
- Đảm bảo shortcode được đặt đúng
- Kiểm tra plugin đã được kích hoạt

**Không load được danh sách xã/phường?**

- Kiểm tra AJAX có hoạt động không (F12 → Network tab)
- Đảm bảo đã thêm xã/phường cho tỉnh đó

**Marker không hiển thị?**

- Kiểm tra tọa độ đã được nhập đúng
- Lat: -90 đến 90
- Lng: -180 đến 180
- Thử nhập lại bằng cách click vào bản đồ

## Hỗ trợ

- Email: support@echbay.com
- Website: https://echbay.com

## Version

Current version: 1.0.2
