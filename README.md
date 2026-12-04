# MARVEL WMS — Hệ thống Quản lý Kho Nhà máy Bánh Kẹo

> **Enterprise Warehouse Management & Production Core · Marvel Sweet Factory**  
> Hệ thống Quản lý Kho & Điều phối Sản xuất theo mô hình **Pure PHP 8.2+ MVC**, **MySQL / MariaDB InnoDB** và giao diện **KiotViet ERP High-Density** (Bootstrap 5.3).

---

## 1. Giới thiệu tổng quan

**Marvel WMS** quản lý khép kín toàn bộ vòng đời vật tư và thành phẩm trong nhà máy bánh kẹo:
- **Hoạch định & Sản xuất:** Lập kế hoạch sản xuất từ đơn hàng, theo dõi tiến độ kế hoạch, đề nghị mua NVL, phát hành lệnh sản xuất theo định mức BOM và giữ chỗ vật tư khả dụng.
- **Kho vận & FEFO:** Phân bổ nguyên vật liệu theo hạn sử dụng gần nhất (**FEFO**), kiểm định chất lượng **QA/QC**, điều phối vị trí lưu trữ 5 cấp (`Kho – Dãy – Kệ – Tầng – Ô`), giao nhận lệnh điều phối cho nhân viên kho (`NVK`), nhập/xuất kho và tra cứu lịch sử dịch chuyển kho.
- **Kiểm kê & Báo cáo:** Lập biên bản kiểm kê, cập nhật chênh lệch, phê duyệt cân bằng kho (`BGD`), đề xuất xử lý hàng lỗi hỏng, báo cáo xuất – nhập – tồn và nhật ký hệ thống.

---

## 2. Cấu trúc thư mục MVC

```text
marvel-wms/
├── app/
│   ├── config/          # Cấu hình phân quyền (permissions.php) & thông báo chuẩn (messages.php)
│   ├── controllers/     # Tiếp nhận request, kiểm tra RBAC/CSRF, gọi Service/Repository
│   ├── core/            # Router whitelist, Database PDO, Auth, Controller, Csrf, Flash, View
│   ├── helpers/         # PaginationHelper, định dạng số/tiền tệ
│   ├── repositories/    # Truy vấn SQL chuẩn PDO Prepared Statements & Transaction
│   ├── services/        # Xử lý nghiệp vụ (SlottingPolicy, BOM, FEFO, Kiểm kê, Nhật ký)
│   └── views/           # Giao diện tách theo phân hệ + layouts/ & partials/
├── config/              # config.php / config.example.php (cấu hình DB & app_env)
├── database/            # init_marvel_wms.sql, seed.sql & migrations/
├── docs/                # Tài liệu đặc tả & kịch bản kiểm thử
├── public/              # Front controller (index.php) & assets (CSS/JS)
└── tests/               # Bộ kiểm thử tích hợp & nghiệp vụ
```

---

## 3. Hướng dẫn cài đặt (XAMPP / MySQL)

1. **Sao chép mã nguồn** vào thư mục web root của XAMPP (ví dụ `C:\xampp\htdocs\marvel-wms` hoặc chạy trực tiếp qua PHP built-in server).
2. **Cấu hình cơ sở dữ liệu:**
   - Tạo database `marvel_wms` (charset `utf8mb4_unicode_ci`) trong MySQL/phpMyAdmin.
   - Import **duy nhất** file `database/init_marvel_wms.sql` (đã bao gồm đầy đủ cấu trúc 59 bảng/view mới nhất và toàn bộ dữ liệu mẫu).
   - Kiểm tra cấu hình kết nối trong `config/config.php` (hoặc sao chép từ `config/config.example.php`).
3. **Khởi chạy hệ thống:**
   - Mở XAMPP (Apache + MySQL) và truy cập `http://localhost/marvel-wms/public/`, hoặc chạy lệnh:
     ```bash
     php -S 127.0.0.1:8080 -t public
     ```

---

## 4. Danh sách 6 tài khoản mẫu (Mật khẩu mặc định: `123456`)

| Tên đăng nhập | Vai trò | Chức năng chính |
| :--- | :--- | :--- |
| `qtv01` | **QTV** (Quản trị viên) | Quản trị hệ thống, nhật ký hệ thống, tra cứu tiến độ & báo cáo |
| `bgd01` | **BGD** (Ban Giám Đốc) | Phê duyệt kế hoạch SX, đề nghị mua NVL, kiểm kê cân bằng kho & xử lý hàng lỗi |
| `lkh01` | **LKH** (Lập kế hoạch) | Lập kế hoạch SX, đề nghị mua NVL, tạo lệnh SX theo BOM, lập đề nghị nhập kho |
| `qlk01` | **QLK** (Quản lý kho) | Quản lý sản phẩm, vị trí lưu kho, phân bổ FEFO, điều phối nhập kho, kiểm kê, hàng lỗi |
| `nvk01` | **NVK** (Nhân viên kho) | Nhận lệnh điều phối & xác nhận xếp kệ, lập/hoàn tất phiếu nhập & xuất kho |
| `qc01` | **QC** (Kiểm định QA/QC) | Kiểm định chất lượng phiếu nhập/xuất, hàng trả về & ghi nhận hàng lỗi |

---

## 5. Ánh xạ Use Case & Phân hệ

| Nhóm Use Case | Route chính (`?route=...`) | Controller |
| :--- | :--- | :--- |
| **UC 1.1 – 1.2:** Đăng nhập / Đăng xuất | `auth/login`, `auth/logout` | `AuthController` |
| **UC 2.1.1:** Lịch sử dịch chuyển kho | `giao-dich-kho/index`, `detail`, `export` | `GiaoDichKhoController` |
| **UC 2.1.2:** Quản lý vị trí lưu kho | `dieu-phoi/zones` | `DieuPhoiController` |
| **UC 2.1.3:** Lệnh sản xuất theo BOM | `lenh-san-xuat/index`, `create`, `detail` | `LenhSanXuatController` |
| **UC 2.2.1 – 2.2.2:** Quản lý hàng hóa | `products/index`, `create`, `edit`, `show`, `deactivate` | `MatHangController` |
| **UC 2.2.3:** Phân bổ số lượng FEFO | `phan-bo/index`, `create`, `detail` | `PhanBoController` |
| **UC 2.3.x:** Đề nghị mua NVL & Nhập kho | `de-nghi-mua/*`, `de-nghi-dieu-phoi/*`, `yeu-cau-nhap/*` | `DeNghiMuaController`, `DeNghiDieuPhoiController`, `YeuCauNhapController` |
| **UC 2.3.4 / QC:** Kiểm định QA/QC | `kiem-dinh-qc/index`, `inspect`, `save` | `QcController` |
| **UC 2.4.2:** Phiếu xuất kho FEFO | `phieu-xuat/index`, `create`, `detail`, `complete` | `PhieuXuatController` |
| **UC 2.4.3:** Đề xuất xử lý hàng lỗi | `hang-loi/index`, `create`, `detail`, `approve`, `reject` | `HangLoiController` |
| **UC 2.5.1:** Tiến độ kế hoạch SX | `tien-do-ke-hoach/index`, `detail` | `TienDoKeHoachController` |
| **UC 2.5.3:** Điều phối & Lệnh NVK | `dieu-phoi/*`, `lenh-dieu-phoi/*` | `DieuPhoiController`, `LenhDieuPhoiController` |
| **UC 2.6.1 – 2.6.3:** Kiểm kê kho | `kiem-ke/index`, `create`, `update`, `detail`, `delete`, `approve`, `reject` | `KiemKeController` |
| **Báo cáo & Hệ thống:** | `bao-cao/xuat-nhap`, `nhat-ky/index`, `tai-khoan/index` | `BaoCaoController`, `NhatKyController`, `TaiKhoanController` |
