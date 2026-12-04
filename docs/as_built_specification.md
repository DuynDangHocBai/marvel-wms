# Bản Đặc Tả Kỹ Thuật Thực Tế — Marvel WMS (`full-system-integration`)

> [!NOTE]
> Tài liệu này được trích xuất trực tiếp từ mã nguồn đang chạy trên nhánh `full-system-integration` (`app/core/Router.php`, `app/config/permissions.php`, `app/config/messages.php`, `app/views/layouts/main.php`, các `Controllers`, `Repositories`, `Services`, `Views` và schema MySQL `marvel_wms`), phục vụ đối chiếu và chuẩn hóa tài liệu đặc tả **18 Use Case**.

---

## 1. Danh sách vai trò (Actors) & Ma trận phân quyền thực tế (`permissions.php`)

### 1.1 Danh sách 6 vai trò (Actors)
Định nghĩa trong `tai_khoan_nguoi_dung.vaiTro` (`ENUM('QTV', 'BGD', 'LKH', 'QLK', 'NVK', 'QC')`) và [permissions.php](file:///c:/Users/admin/Desktop/PTUD/marvel-wms/app/config/permissions.php#L6):

| Mã vai trò | Tên vai trò / Chức danh hiển thị | Bộ phận (`bo_phan`) | Tài khoản seed |
| :--- | :--- | :--- | :--- |
| `QTV` | Quản trị viên / Kỹ sư hệ thống IT | Phòng Công Nghệ Thông Tin | `qtv01` |
| `BGD` | Ban Giám Đốc / Giám đốc điều hành | Ban Giám Đốc | `bgd01` |
| `LKH` | Bộ phận Lập kế hoạch / Chuyên viên lập kế hoạch | Bộ Phận Lập Kế Hoạch | `lkh01` |
| `QLK` | Quản lý kho / Quản lý kho trưởng | Bộ Phận Quản Lý Kho | `qlk01` |
| `NVK` | Nhân viên kho / Nhân viên vận hành kho | Bộ Phận Quản Lý Kho | `nvk01` (`khoa01` bị khóa) |
| `QC` | Kiểm định chất lượng QA/QC / Chuyên viên kiểm định QC | Bộ Phận Kiểm Tra Chất Lượng | `qc01` |

> [!IMPORTANT]
> **Nhóm hành động trong `permissions.php` (`action_types`):**
> - **Xem (`view`):** `index`, `detail`, `show`, `export`, `items-by-warehouse`, `xuat-nhap`
> - **Ghi (`write`):** `create`, `store`, `update`, `chenh-lech`, `cancel`, `delete`, `confirm`, `receive`, `edit`, `complete`
> - **Phê duyệt (`approve`):** `approve`, `reject`

### 1.2 Ma trận phân quyền thực tế theo phân hệ
*(Ghi chú: Một số Controller có ràng buộc `Auth::requireRole(...)` bổ sung chặt hơn so với `permissions.php`, được ghi chú rõ ở cột cuối.)*

| Phân hệ (`module`) | Tên hiển thị (`permissions.php`) | Xem (`view`) | Tạo / Cập nhật / Hủy (`write`) | Phê duyệt / Từ chối (`approve`) | Ràng buộc bổ sung tại Controller |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `de-nghi-mua` | Lập đề nghị mua NVL | `LKH`, `BGD` | `LKH` | `BGD` | `approve`/`reject` dùng `requireRole(['BGD'])` |
| `ke-hoach-san-xuat` | Lập kế hoạch sản xuất | `LKH`, `QLK`, `BGD` | `LKH` | `BGD` | Controller dùng `requireRole` (`index`/`detail`: `LKH,BGD,QLK`; `create`/`store`: `LKH`; `approve`/`reject`: `BGD`) |
| `tien-do-ke-hoach` | Tra cứu tiến độ kế hoạch sản xuất | `QLK`, `LKH`, `BGD`, `QTV` | *(Không)* | *(Không)* | Chỉ đọc (Read-only) |
| `lenh-san-xuat` | Tạo lệnh sản xuất | `LKH`, `QLK` | `LKH` | *(Không)* | — |
| `de-nghi-dieu-phoi` | Đề nghị nhập kho và điều phối | `LKH`, `QLK`, `BGD`, `QTV` | `LKH`, `QLK`, `QTV` | *(Không)* | `approve` kiểm tra `requirePermission('dieu-phoi','create')` + `requireRole(['QLK'])` |
| `kiem-dinh-qc` | Phiếu chờ QC duyệt | `QC` | `QC` | *(Không)* | Chỉ `QC` |
| `dieu-phoi` | Điều phối nhập kho | `QLK` | `QLK` | *(Không)* | Chỉ `QLK` |
| `lenh-dieu-phoi` | Lệnh điều phối được giao | `NVK`, `QLK`, `BGD`, `QTV` | `NVK` | *(Không)* | `confirm`/`receive`: chỉ `NVK` được phân công (`maNhanVienThucHien`) |
| `phan-bo` | Phân bổ số lượng | `QLK` | `QLK` | *(Không)* | Chỉ `QLK` |
| `yeu-cau-nhap` | Phiếu nhập kho | `LKH`, `QLK`, `NVK`, `BGD`, `QTV` | `LKH`, `QLK`, `NVK`, `QTV` | *(Không)* | `create`: `requireRole(['LKH','QLK','QTV'])`; `complete`: `requireRole(['NVK','QLK','QTV'])` |
| `phieu-xuat` | Phiếu xuất kho | `NVK`, `QLK`, `BGD`, `QTV` | `NVK`, `QLK`, `QTV` | *(Không)* | `create`: `requireRole(['QLK','NVK','QTV'])`; `complete`: `requireRole(['NVK','QLK','QTV'])` |
| `products` | Thông tin sản phẩm | `QLK`, `LKH`, `QC`, `NVK` | `QLK` | *(Không)* | `create`/`store`/`edit`/`update`/`deactivate`: `requireRole(['QLK'])` |
| `tra-cuu-lo` | Tra cứu thông tin theo lô | `LKH`, `QLK`, `QC`, `NVK` | *(Không)* | *(Không)* | Chỉ đọc |
| `giao-dich-kho` | Lịch sử dịch chuyển kho | `QLK`, `LKH`, `NVK`, `BGD`, `QTV` | *(Không)* | *(Không)* | Chỉ đọc |
| `kiem-ke` | Cập nhật chênh lệch kiểm kê | `QLK`, `BGD`, `QTV` | `QLK`, `QTV` | `BGD` | `approve`/`reject`: `requireRole(['BGD'])` |
| `hang-loi` | Đề xuất xử lý hàng lỗi hỏng | `QLK`, `QC`, `BGD` | `QLK`, `QC` | `BGD` | `approve`/`reject`: `requireRole(['BGD'])` |
| `bao-cao` | Báo cáo giao dịch xuất nhập | `QLK`, `BGD`, `QTV` | *(Không)* | *(Không)* | Chỉ đọc |
| `tai-khoan` | Quản lý tài khoản | `QTV` | `QTV` | *(Không)* | Hiện đang là placeholder |
| `nhat-ky` | Nhật ký hệ thống | `QTV`, `BGD` | *(Không)* | *(Không)* | Chỉ đọc |

---

## 2. Sơ đồ điều hướng & Danh sách Route (`main.php` & `Router.php`)

### 2.1 Cây menu điều hướng thực tế ([main.php](file:///c:/Users/admin/Desktop/PTUD/marvel-wms/app/views/layouts/main.php#L11-L116))

1. **Tổng quan**
   - `Bảng điều khiển` → `?route=dashboard/index` *(Tất cả vai trò)*
2. **Hàng hóa**
   - `Danh mục sản phẩm & NVL` → `?route=products/index` (`QLK, LKH, QC, NVK`)
   - `Tra cứu thông tin theo lô` → `?route=tra-cuu-lo/index` (`LKH, QLK, QC, NVK`)
3. **Kế hoạch & Sản xuất**
   - `Kế hoạch sản xuất` → `?route=ke-hoach-san-xuat/index` (`LKH, QLK, BGD`)
   - `Tra cứu tiến độ kế hoạch sản xuất` → `?route=tien-do-ke-hoach/index` (`QLK, LKH, BGD, QTV`)
   - `Đề nghị mua nguyên vật liệu` → `?route=de-nghi-mua/index` (`LKH, BGD`)
   - `Lệnh sản xuất` → `?route=lenh-san-xuat/index` (`LKH, QLK`)
   - `Đề nghị nhập kho & điều phối` → `?route=de-nghi-dieu-phoi/index` *(Chỉ hiển thị ở menu này cho `LKH`)*
   - `Phiếu nhập kho` → `?route=yeu-cau-nhap/index` *(Chỉ hiển thị ở menu này cho `LKH`)*
4. **Kho vận**
   - `Lịch sử dịch chuyển kho` → `?route=giao-dich-kho/index` (`QLK, NVK`)
   - `Phân bổ số lượng` → `?route=phan-bo/index` (`QLK`)
   - `Điều phối nhập kho & Sức chứa` → `?route=dieu-phoi/index` (`QLK`)
   - `Lệnh điều phối được giao` → `?route=lenh-dieu-phoi/index` (`NVK, QLK, BGD, QTV`)
   - `Quản lý vị trí lưu kho` → `?route=dieu-phoi/zones` (`QLK`)
   - `Phiếu nhập kho` → `?route=yeu-cau-nhap/index` (`LKH, QLK, NVK, BGD, QTV`)
   - `Phiếu xuất kho` → `?route=phieu-xuat/index` (`NVK, QLK, BGD, QTV`)
5. **Kiểm định & Xử lý**
   - `Kiểm định chất lượng QA/QC` → `?route=kiem-dinh-qc/index` (`QC`)
   - `Đề xuất xử lý hàng lỗi` → `?route=hang-loi/index` (`QLK, QC, BGD`)
   - `Kiểm kê & Chênh lệch kho` → `?route=kiem-ke/index` (`QLK, BGD, QTV`)
6. **Báo cáo**
   - `Báo cáo kiểm kê tồn kho` → `?route=kiem-ke/index` (`BGD, QLK`)
   - `Báo cáo hàng lỗi hỏng` → `?route=hang-loi/index` (`BGD, QLK`)
   - `Báo cáo giao dịch xuất nhập` → `?route=bao-cao/xuat-nhap` (`QLK, BGD, QTV`)
   - `Lịch sử phê duyệt & Nhật ký` → `?route=nhat-ky/index` (`BGD`)
7. **Hệ thống**
   - `Quản lý tài khoản & Phân quyền` → `?route=tai-khoan/index` (`QTV`)
   - `Nhật ký hệ thống` → `?route=nhat-ky/index` (`QTV`)

### 2.2 Danh sách đầy đủ Route đang hoạt động ([Router.php](file:///c:/Users/admin/Desktop/PTUD/marvel-wms/app/core/Router.php#L38-L148))

| Route (`?route=...`) | Controller::action | Tiêu đề chính trên giao diện (`<h1>` / `<h4>` / `<h3>`) |
| :--- | :--- | :--- |
| `auth/login` | `AuthController::login` | `<h1>`: Đăng nhập hệ thống |
| `auth/logout` | `AuthController::logout` | *(Chuyển hướng `?route=auth/login`)* |
| `dashboard/index` | `DashboardController::index` | `<h1>`: Tổng quan vận hành kho |
| `error/forbidden` | `ErrorController::forbidden` | `<h3>`: 403 - Bạn không có quyền truy cập chức năng này |
| `error/not-found` | `ErrorController::notFound` | `<h3>`: 404 - Không tìm thấy trang yêu cầu |
| `products/index` | `MatHangController::index` | `<h1>`: Hàng hóa |
| `products/create` / `store` | `MatHangController::create` / `store` | `<h4>`: Thêm hàng hóa mới |
| `products/edit` / `update` | `MatHangController::edit` / `update` | `<h4>`: Chỉnh sửa thông tin sản phẩm |
| `products/show` / `detail` | `MatHangController::show` | `<h4>`: `<Tên hàng>` |
| `products/deactivate` | `MatHangController::deactivate` | *(POST action)* |
| `tra-cuu-lo/index` | `LoHangController::index` | `<h4>`: Tra cứu thông tin theo lô |
| `tra-cuu-lo/detail` | `LoHangController::detail` | `<h4>`: Lô hàng: `<maLo>` |
| `ke-hoach-san-xuat/index` | `KeHoachSanXuatController::index` | `<h4>`: Kế hoạch sản xuất |
| `ke-hoach-san-xuat/create` / `store` | `KeHoachSanXuatController::create` / `store` | `<h4>`: Lập kế hoạch sản xuất |
| `ke-hoach-san-xuat/detail` | `KeHoachSanXuatController::detail` | `<h4>`: Kế hoạch sản xuất: `<maKH>` |
| `ke-hoach-san-xuat/approve` / `reject` | `KeHoachSanXuatController::approve` / `reject` | *(POST action)* |
| `tien-do-ke-hoach/index` | `TienDoKeHoachController::index` | `<h1>`: Tra cứu tiến độ kế hoạch sản xuất |
| `tien-do-ke-hoach/detail` | `TienDoKeHoachController::detail` | `<h1>`: Tiến độ kế hoạch sản xuất: `<maKH>` |
| `de-nghi-mua/index` | `DeNghiMuaController::index` | `<h4>`: Đề nghị mua nguyên vật liệu sản xuất |
| `de-nghi-mua/create` | `DeNghiMuaController::create` | `<h4>`: Lập đề nghị mua nguyên vật liệu |
| `de-nghi-mua/detail` | `DeNghiMuaController::detail` | `<h4>`: Đề nghị mua: `<maDN>` |
| `de-nghi-mua/cancel` / `approve` / `reject` | `DeNghiMuaController::cancel` / `approve` / `reject` | *(POST action)* |
| `lenh-san-xuat/index` | `LenhSanXuatController::index` | `<h4>`: Lệnh sản xuất |
| `lenh-san-xuat/create` | `LenhSanXuatController::create` | `<h4>`: Tạo lệnh sản xuất mới |
| `lenh-san-xuat/detail` | `LenhSanXuatController::detail` | `<h4>`: Lệnh sản xuất: `<maLSX>` |
| `de-nghi-dieu-phoi/index` | `DeNghiDieuPhoiController::index` | `<h4>`: Đề nghị nhập kho & điều phối |
| `de-nghi-dieu-phoi/create` | `DeNghiDieuPhoiController::create` | `<h4>`: Lập đề nghị nhập kho & điều phối |
| `de-nghi-dieu-phoi/detail` | `DeNghiDieuPhoiController::detail` | `<h4>`: Chi tiết đề nghị: `<maDeNghi>` |
| `de-nghi-dieu-phoi/qc` / `approve` | `DeNghiDieuPhoiController::qc` / `approve` | *(Action chuyển hướng)* |
| `kiem-dinh-qc/index` | `QcController::index` | `<h4>`: Kiểm định chất lượng (QA/QC) |
| `kiem-dinh-qc/inspect` | `QcController::inspect` | `<h4>`: Chi tiết kiểm định `<loại>`: `<id>` |
| `kiem-dinh-qc/save` | `QcController::save` | *(POST action)* |
| `dieu-phoi/index` | `DieuPhoiController::index` | `<h4>`: Điều phối nhập kho |
| `dieu-phoi/create` | `DieuPhoiController::create` | `<h4>`: Điều phối nhập kho |
| `dieu-phoi/detail` | `DieuPhoiController::detail` | `<h4>`: Chi tiết điều phối nhập kho: `<maPN>` |
| `dieu-phoi/zones` | `DieuPhoiController::zones` | `<h4>`: Quản lý vị trí lưu kho |
| `dieu-phoi/cancel` | `DieuPhoiController::cancel` | *(POST action)* |
| `lenh-dieu-phoi/index` | `LenhDieuPhoiController::index` | `<h1>`: Lệnh điều phối được giao |
| `lenh-dieu-phoi/detail` | `LenhDieuPhoiController::detail` | `<h4>`: Lệnh điều phối kho: `<maLDP>` |
| `lenh-dieu-phoi/confirm` / `receive` | `LenhDieuPhoiController::confirm` / `receive` | *(POST action)* |
| `phan-bo/index` | `PhanBoController::index` | `<h1>`: Phân bổ số lượng |
| `phan-bo/create` | `PhanBoController::create` | `<h1>`: Lập phiếu phân bổ số lượng |
| `phan-bo/detail` | `PhanBoController::detail` | `<h1>`: Chi tiết phiếu phân bổ: `<maPB>` |
| `yeu-cau-nhap/*` / `phieu-nhap/*` (`index`, `create`, `detail`, `complete`) | `YeuCauNhapController` | `<h4>`: Phiếu nhập kho / Lập phiếu nhập kho / Chi tiết phiếu nhập kho: `<ma>` |
| `phieu-xuat/index` | `PhieuXuatController::index` | `<h4>`: Phiếu xuất kho |
| `phieu-xuat/create` / `store` | `PhieuXuatController::create` | `<h4>`: Lập phiếu xuất kho |
| `phieu-xuat/detail` | `PhieuXuatController::detail` | `<h4>`: Chi tiết phiếu xuất kho: `<ma>` |
| `phieu-xuat/complete` | `PhieuXuatController::complete` | *(POST action)* |
| `giao-dich-kho/index` | `GiaoDichKhoController::index` | `<h1>`: Tra cứu lịch sử dịch chuyển kho |
| `giao-dich-kho/detail` | `GiaoDichKhoController::detail` | `<h1>`: Chi tiết dịch chuyển kho #`<id>` |
| `giao-dich-kho/export` | `GiaoDichKhoController::export` | *(Tải file CSV)* |
| `bao-cao/xuat-nhap` | `BaoCaoController::xuatNhap` | `<h1>`: Báo cáo tổng hợp xuất nhập tồn |
| `kiem-ke/index` | `KiemKeController::index` | `<h4>`: Kiểm kê & Chênh lệch kho |
| `kiem-ke/create` / `store` | `KiemKeController::create` / `store` | `<h1>`: Lập biên bản kiểm kê kho |
| `kiem-ke/update` / `chenh-lech` | `KiemKeController::update` | `<h1>`: Cập nhật chênh lệch kiểm kê: `<maBB>` |
| `kiem-ke/detail` | `KiemKeController::detail` | `<h1>`: Chi tiết biên bản kiểm kê: `<maBB>` |
| `kiem-ke/delete` / `approve` / `reject` | `KiemKeController` | *(POST action)* |
| `kiem-ke/items-by-warehouse` | `KiemKeController::itemsByWarehouse` | *(JSON API)* |
| `hang-loi/index` | `HangLoiController::index` | `<h4>`: Đề xuất xử lý hàng lỗi |
| `hang-loi/create` | `HangLoiController::create` | `<h4>`: Lập đề xuất xử lý hàng lỗi |
| `hang-loi/detail` | `HangLoiController::detail` | `<h4>`: Đề xuất xử lý: `<maDX>` |
| `hang-loi/approve` / `reject` | `HangLoiController` | *(POST action)* |
| `tai-khoan/index` | `TaiKhoanController::index` | `<h4>`: Quản lý tài khoản *(Placeholder ĐANG PHÁT TRIỂN)* |
| `nhat-ky/index` | `NhatKyController::index` | `<h1>`: Lịch sử phê duyệt & Nhật ký hệ thống |
| `nhat-ky/detail` | `NhatKyController::detail` | `<h1>`: Chi tiết nhật ký #`<id>` |

---

## 3. Chi tiết nghiệp vụ thực tế của từng chức năng (Đối chiếu 18 Use Case)

### 3.1 Đăng nhập & Đăng xuất (`auth/login`, `auth/logout`)
- **Actor & Điều kiện:** Public; nếu đã đăng nhập chuyển thẳng `?route=dashboard/index`. Session timeout sau `900` giây (15 phút).
- **Trường nhập & Nút bấm (`views/auth/login.php`):**
  - `Tên đăng nhập *` (`username`, required), `Mật khẩu *` (`password`, required + nút hiện/ẩn `#togglePasswordBtn`), `Ghi nhớ đăng nhập` (`remember`, checkbox - UI only), nút `"Đăng nhập vào hệ thống"`.
  - Môi trường `dev`: lưới chọn nhanh tài khoản kiểm thử (tự điền `username` + `'123456'`, ẩn tài khoản `KHOA`).
- **Thông báo nguyên văn:**
  - Hết phiên: `'Phiên làm việc đã hết hạn do không thao tác trong 15 phút. Vui lòng đăng nhập lại.'`
  - Chưa đăng nhập: `'Vui lòng đăng nhập để tiếp tục.'`
  - Thiếu input: `'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.'`
  - Sai user/pass: `'Tên đăng nhập hoặc mật khẩu không chính xác.'`
  - Tài khoản khóa: `'Tài khoản của bạn đang bị KHÓA. Vui lòng liên hệ Quản trị viên để được hỗ trợ.'`
  - Thành công: `"Đăng nhập thành công! Chào mừng {$user['hoTen']} ({$user['vaiTro']})."`
  - Đăng xuất: `'Bạn đã đăng xuất khỏi hệ thống an toàn.'`

### 3.2 Quản lý hàng hóa (`products/*`)
- **Actor & Điều kiện:** Xem (`QLK, LKH, QC, NVK`); Thêm/Sửa/Ngừng kinh doanh (`QLK` only).
- **Bộ lọc & Nút bấm (`products/index.php`):**
  - Radio `Loại hàng` (`Tất cả`, `NGUYEN_VAT_LIEU`, `THANH_PHAM`, `BAO_BI`), cây `Nhóm hàng` + tìm nhóm `#groupSearchInput`, Radio `Trạng thái hàng` (`Tất cả`, `DANG_KINH_DOANH`, `NGUNG_KINH_DOANH`), ô tìm nhanh (`Theo mã, tên hàng...`).
  - Nút: `"Thêm mới"` (`QLK`), `"Import"`, `"Xuất file"` (CSV), `"Xem chi tiết"`, `"Chỉnh sửa"` (`QLK`), `"Ngừng kinh doanh"` (`QLK`).
- **Form (`products/form.php`):**
  - `Mã hàng (SKU) *` (`maSKU`, `readonly` khi sửa, tự `strtoupper`), `Tên hàng *` (`tenHang`), `Phân loại *` (`loaiHang`), `Đơn vị tính (ĐVT) *` (`donViTinh`, mặc định `'kg'`), `Nhóm hàng` (`<select name="nhomHang">` lọc động theo `loaiHang`), `Quy cách đóng gói`, `Giá vốn (Giá nhập) *` (`giaNhap`), `Giá bán niêm yết *` (`giaBan`), `Nhà cung cấp` (`maNCC`), `Tồn tối thiểu (Min)`, `Tồn tối đa (Max)`, `Trạng thái`, `Ghi chú & Đặc tính lưu kho`.
  - Nút: `"Quay lại"`, `"Hủy bỏ"`, `"Lưu sản phẩm"` / `"Cập nhật"`.
- **Logic giá & nhà cung cấp:**
  - Nếu `loaiHang === 'THANH_PHAM'`: ẩn & ép `giaNhap = 0`, vô hiệu hóa & ép `maNCC = null`, bắt buộc `giaBan > 0`.
  - Nếu `NGUYEN_VAT_LIEU` hoặc `BAO_BI`: ẩn & ép `giaBan = 0`, bắt buộc `giaNhap > 0`.
- **Thông báo nguyên văn:**
  - Validation sai: `"Thông tin sản phẩm không hợp lệ"`
  - Trùng SKU: `"Mã sản phẩm đã tồn tại, vui lòng kiểm tra lại"`
  - Thành công: `"Thêm sản phẩm thành công"`, `"Cập nhật thông tin sản phẩm thành công"`, `"Cập nhật trạng thái ngừng kinh doanh thành công"`
  - Không tìm thấy: `"Sản phẩm không tồn tại trong hệ thống."` / `"Không tìm thấy thông tin sản phẩm."`

### 3.3 Quản lý vị trí lưu kho (`dieu-phoi/zones`)
- **Actor & Điều kiện:** Chỉ `QLK`.
- **Giao diện & Bộ lọc:** 3 chế độ xem (`1. Tổng quan toàn bộ kho`, `2. Sơ đồ chi tiết từng ô`, `3. Danh sách bảng`), bộ lọc `Kho` (`kho_id`), `Mã khu vực (Dãy)` (`khuVuc`), `Trạng thái` (`CON_TRONG`, `DANG_SU_DUNG`, `DAY`, `BAO_TRI`), `Từ khóa tìm kiếm` (`keyword`). Nút `"+ Thêm vị trí mới"`, `"Lọc"`, `"Chỉnh sửa"`, `"Khóa vị trí"`, `"Mở khóa"`.
- **Modal Thêm/Sửa:** `Kho *`, `Mã khu vực (Dãy) *`, `Mã kệ *`, `Tầng *`, `Ô chứa *`, `Loại hàng quy định lưu trữ *` (tự chọn ĐVT mặc định: `BAO_BI`→`cuộn`, `THANH_PHAM`→`hộp`, khác→`kg`), `Sức chứa tối đa *` (`> 0`), `ĐVT *`. Nút `"Hủy"`, `"Lưu vị trí"` / `"Cập nhật"`.
- **Công thức:** `% lấp đầy = maxCap > 0 ? min(100, round((tonVal / maxCap) * 100, 1)) : 0`. Sinh mã `VT_{KHO}_{DAY}_{KE}_T{TANG}_O{O}`.
- **Thông báo nguyên văn:**
  - `'Sức chứa tối đa phải là giá trị số lớn hơn 0'`
  - `"Vị trí ({$maKho} - {$maKe} - Tầng {$tang} - Ô {$oChua}) đã tồn tại."`
  - `'Sức chứa tối đa không được nhỏ hơn lượng hàng đang lưu trữ tại vị trí.'`
  - `'Không thể khóa vị trí do vẫn còn hàng tồn'`

### 3.4 Lịch sử dịch chuyển kho (`giao-dich-kho/*` – UC 2.1.1)
- **Actor & Điều kiện:** `QLK, LKH, NVK, BGD, QTV` (Chỉ đọc).
- **Bộ lọc & Nút:** `Tìm kiếm nhanh (Mã phiếu / Số lô)` (`keyword`), `Kho / Vị trí nguồn` (`nguon`), `Kho / Vị trí đích` (`dich`), `Mặt hàng / SKU` (`maSKU`), `Loại dịch chuyển` (`NHAP`, `XUAT`, `PHAN_BO_GIU_CHO`, `DIEU_CHUYEN`, `DIEU_CHINH_KIEM_KE`), `Người thực hiện` (`maNhanVien`), `Trạng thái` (`HOAN_TAT`, `DANG_XU_LY`), `Từ ngày – Đến ngày` (`tuNgay`, `denNgay`). Nút: `"Lọc"`, `"Xuất Excel"`, `"Xem"`, `"Quay lại danh sách"`.
- **Thông báo nguyên văn:** `'Ngày bắt đầu không được lớn hơn ngày kết thúc.'`, `'Mã giao dịch không hợp lệ.'`, `'Không tìm thấy giao dịch kho tương ứng.'`, `'Không tìm thấy bản ghi nào phù hợp'`.

### 3.5 Lập kế hoạch sản xuất (`ke-hoach-san-xuat/*`)
- **Actor & Điều kiện:** Xem (`LKH, QLK, BGD`), Lập (`LKH`), Phê duyệt/Từ chối (`BGD`). Đơn hàng phải ở `CHO_SAN_XUAT` và còn `soLuongConLai > 0`; mỗi SKU phải có xưởng chuyên trách 1-1 (`HOAT_DONG`) và BoM `HOAT_DONG`.
- **Form lập (`create.php`):** `Người lập kế hoạch` (readonly), `Ngày bắt đầu dự kiến *`, `Ngày hoàn thành dự kiến *` (mặc định `+14 ngày`), `Ghi chú kế hoạch`, chọn `donHang[]`. Nút `"Chọn tất cả"`/`"Bỏ chọn tất cả"`, `"Hủy bỏ"`, `"Lưu và gửi phê duyệt"`.
- **Công thức:** `soLuongConLai = ctdh.soLuong - COALESCE(SUM(pb.soLuongPhanBo), 0)`; `nhuCauNVL = SUM(soLuongDinhMuc * soLuongSanXuat)`; `tienDo (%) = tongSL > 0 ? round((tongDaGiao / tongSL) * 100, 1) : 0.0`.
- **Thông báo nguyên văn:** `'Vui lòng chọn ít nhất một đơn hàng.'`, `'Vui lòng nhập đầy đủ ngày bắt đầu và ngày hoàn thành.'`, `'Ngày hoàn thành phải bằng hoặc sau ngày bắt đầu.'`, `"Tạo kế hoạch [{$maKeHoach}] thành công. Trạng thái: Chờ duyệt."`, `"Đã phê duyệt kế hoạch sản xuất {$maKeHoach}."`, `"Đã từ chối kế hoạch sản xuất {$maKeHoach}."`, `'Vui lòng nhập lý do từ chối kế hoạch sản xuất.'`.

### 3.6 Tra cứu tiến độ kế hoạch sản xuất (`tien-do-ke-hoach/*` – UC 2.5.1)
- **Actor & Điều kiện:** `QLK, LKH, BGD, QTV` (Chỉ đọc).
- **Bộ lọc & Nút:** `maKeHoach`, `maXuong`, `tuNgay`, `denNgay`, `trangThai` (`MOI_TAO`, `DANG_THUC_HIEN`, `HOAN_THANH`, `TAM_DUNG_HUY`). Nút `"Tìm kiếm"`, `"Xem tất cả"`, `"Xuất Excel"`, `"Xem"`.
- **Công thức (`TienDoKeHoachRepository::computeProgress`):**
  - `slDaThucHien` = tổng SL từ `lenh_san_xuat` có `trangThai = 'HOAN_THANH'`.
  - Nếu `slKeHoach <= 0` → `state = 'ZERO_PLAN'`, `percent = null` (**AF 9.1**).
  - Nếu `slDaThucHien <= 0` → `state = 'NO_EXECUTION'`, `percent = 0.0` (**AF 8.1**).
  - Ngược lại → `percent = min(100.0, round(($slDaThucHien / $slKeHoach) * 100, 2))`.
- **Thông báo nguyên văn:**
  - **AF 3.1:** `'Vui lòng nhập hoặc chọn điều kiện tra cứu.'`
  - **AF 5.1:** `'Không tìm thấy dữ liệu'`
  - **AF 8.1:** `'Chưa có dữ liệu thực hiện để tính tiến độ.'`
  - **AF 9.1:** `'Không thể tính tỷ lệ tiến độ do số lượng kế hoạch bằng 0.'`
  - Sai ngày: `'Ngày bắt đầu không được lớn hơn ngày kết thúc.'`

### 3.7 Đề nghị mua nguyên vật liệu (`de-nghi-mua/*`)
- **Actor & Điều kiện:** Xem (`LKH, BGD`), Lập/Hủy (`LKH`), Duyệt/Từ chối (`BGD`).
- **Form (`create.php`):** `Kế hoạch sản xuất *` (`maKeHoach`, kế hoạch `DA_DUYET`), `Người lập đề nghị` (readonly), `Ngày cần hàng *` (`>= today`, mặc định `+7 ngày`), `Lý do đề nghị mua` (bắt buộc nếu có NVL ngoài kế hoạch), bảng NVL với `SL Mua *`. Nút `"Thêm NVL ngoài kế hoạch"`, `"Hủy bỏ"`, `"Lưu đề nghị mua"`.
- **Công thức:** `soLuongDeXuat = GREATEST(0, nhuCauSX + tonToiThieu - tonKhaDung - hangDangVe)`; `thanhTien = soLuongMua * giaNhap`.
- **Thông báo nguyên văn:** `'Lập đề nghị mua nguyên vật liệu thành công'`, `'Lượng hàng tồn kho hiện tại đã đủ đáp ứng nhu cầu, không cần mua thêm.'`, `'Ngày cần hàng không hợp lệ hoặc nhỏ hơn ngày hiện tại.'`, `'Vui lòng nhập lý do giải trình khi đề xuất mua NVL ngoài kế hoạch.'`, `"Đã hủy đề nghị mua nguyên vật liệu {$id}."`, `"Đã phê duyệt đề nghị mua nguyên vật liệu {$id}."`, `"Đã từ chối đề nghị mua nguyên vật liệu {$id}."`.

### 3.8 Lệnh sản xuất (`lenh-san-xuat/*`)
- **Actor & Điều kiện:** Xem (`LKH, QLK`), Lập/Phát lệnh (`LKH`). Chỉ phát lệnh (`DA_PHAT`) cho **1 thành phẩm / 1 xưởng chuyên trách** khi tất cả NVL đủ tồn khả dụng (`soLuongCanCap <= tonKhaDung`).
- **Wizard 4 bước (`create.php`):** Bước 1 chọn KHSX `DA_DUYET`; Bước 2 chọn `targetSku`, `SL giao đợt này`, `Kho NVL đối soát`, `Ngày bắt đầu SX *`, `Ngày hoàn thành dự kiến *`; Bước 3 kiểm tra BoM (`"Xác định nhu cầu nguyên liệu"`); Bước 4 `"Lưu bản nháp"` (`CHO_PHAT`) hoặc `"Phát lệnh sản xuất"` (`DA_PHAT`).
- **Công thức:** `need = round(targetQty * soLuongDinhMuc, 3)`; `phanTramTienDo = tongNVLCanCap > 0 ? round((tongNVLDaPhanBo / tongNVLCanCap) * 100, 1) : 0.0`.
- **Thông báo nguyên văn:** `'Tạo và phát lệnh sản xuất thành công'`, `'Đã lưu bản nháp lệnh sản xuất %s. Kế hoạch chưa bị trừ số lượng và chưa giữ chỗ NVL.'`, `'Không thể phát lệnh sản xuất do tồn kho khả dụng không đủ nguyên vật liệu!'`, `"Số lượng nhập vượt quá hạn mức còn lại của kế hoạch sản xuất (Tối đa: {$maxAvail})"`.

### 3.9 Đề nghị nhập kho & điều phối (`de-nghi-dieu-phoi/*`)
- **Actor & Điều kiện:** Xem (`LKH, QLK, BGD, QTV`), Lập (`LKH, QLK, QTV`), Duyệt lập phiếu nhập (`QLK`).
- **Form (`create.php`):** `Nguồn nhập *` (`MUA_NVL`, `SAN_XUAT`, `TRA_VE_LOI`), `Mã chứng từ nguồn` (auto-fill SKU, SL, Kho), `Kho dự kiến *`, `Mặt hàng / SKU *`, `Mã lô *` (+ nút `"Tự sinh mã lô"`), `Hạn sử dụng *`, `Số lượng *`, `Ghi chú nghiệp vụ`. Nút `"Gửi đề nghị kiểm định QC"`.
- **Thông báo nguyên văn:** `'Đã lập đề nghị '.$id.'; QLK chưa phát lệnh. Tất cả đề nghị phải chờ QC kiểm định trước khi chuyển đến QLK.'`, `'Hàng chưa đạt chuẩn kiểm định QA/QC, không thể phát lệnh điều phối nhập kho!'`, `'Kho không đủ thể tích; chưa thể lập phiếu chờ điều phối.'`.

### 3.10 Yêu cầu / Phiếu nhập kho (`yeu-cau-nhap/*` & `phieu-nhap/*`)
- **Actor & Điều kiện:** Xem (`LKH, QLK, NVK, BGD, QTV`), Lập (`LKH, QLK, QTV`), Hoàn tất nhập (`NVK, QLK, QTV` khi `DA_DIEU_PHOI` & `QC = DAT`).
- **Công thức tồn kho khi hoàn tất (`completeInboundReceipt`):** `ton_kho.soLuongThucTe += qty`, `vi_tri_luu_kho.sucChuaDaSuDung += qty`, `kho.sucChuaDaSuDung += totalAdded`, ghi `giao_dich_kho` (`NHAP`).
- **Thông báo nguyên văn:** `"Đã lập phiếu nhập kho {$id} và gửi sang bộ phận QA/QC kiểm định."`, `"Hoàn tất nhập kho phiếu {$ma}. Tồn kho thực tế đã được cập nhật."`, `'Điều kiện tìm kiếm không hợp lệ.'`, `'Không tìm thấy đơn yêu cầu nhập kho phù hợp.'`, `'Hàng chưa đạt chuẩn kiểm định QA/QC, không thể hoàn tất nhập kho!'`.

### 3.11 Kiểm định chất lượng QA/QC (`kiem-dinh-qc/*`)
- **Actor & Điều kiện:** Chỉ `QC`.
- **Form (`inspect.php`):** `SL khai báo` (readonly), `SL Đạt *` (`items[i][good]`), `SL Không đạt *` (`items[i][bad]`), `Kết luận QC *` (`DAT` / `KHONG_DAT`), `Ghi chú kết quả kiểm định / lý do *`. Nút `"Lưu kết luận QC"`.
- **Quy tắc:** `abs(qty - good - bad) <= 0.0001`. Nếu `DAT` bắt buộc `sumBad == 0`; nếu `KHONG_DAT` bắt buộc `sumBad > 0` và có ghi chú. Khi `DE_NGHI_NHAP` đạt `DAT`, tự sinh `phieu_nhap_kho` (`CHO_DIEU_PHOI`). Không trực tiếp cộng/trừ `ton_kho`.
- **Thông báo nguyên văn:** `'Không được duyệt ĐẠT khi còn hàng không đạt.'`, `'Vui lòng ghi số lượng không đạt để từ chối QC.'`, `'Số đạt + không đạt phải bằng số lượng chứng từ ở dòng ' . $sku . '.'`, `'Phiếu không đạt cần ghi lý do.'`.

### 3.12 Điều phối nhập kho (`dieu-phoi/*`)
- **Actor & Điều kiện:** Chỉ `QLK`. Phiếu nhập phải ở `CHO_DIEU_PHOI`, đã `DAT` QC, lô `DAT` & còn hạn.
- **Form (`create.php`):** Chọn `Phiếu nhập kho (Đã đạt QC) *`, `Kho tiếp nhận phù hợp *`, phân bổ `soLuongDieuPhoi` vào các ô kệ (`"Gợi ý phân bổ tự động"` theo `SlottingPolicy`), `Nhân viên kho (NVK) thực hiện *`, `Ghi chú lệnh điều phối`. Nút `"Xác nhận điều phối"`.
- **Công thức giữ chỗ sức chứa:** Không thay đổi `ton_kho`; cộng `kho.sucChuaDaHenNhap += round(volume, 3)`; đặt `lenh_dieu_phoi_kho = 'CHO_THUC_HIEN'`, `phieu_nhap_kho = 'DA_DIEU_PHOI'`. Khi hủy lệnh (`dieu-phoi/cancel`), hoàn lại `sucChuaDaHenNhap`.
- **Thông báo nguyên văn:** `'Điều phối nhập kho thành công'`, `'Không có vị trí lưu trữ phù hợp.'`, `'Tổng số lượng phân bổ vào các ô chưa khớp số lượng cần nhập.'`, `'Đã hủy lệnh, giải phóng sức chứa giữ chỗ và trả phiếu về Chờ điều phối.'`.

### 3.13 Lệnh điều phối được giao (`lenh-dieu-phoi/*`)
- **Actor & Điều kiện:** Xem (`NVK` chỉ lệnh của mình; `QLK, BGD, QTV` xem toàn bộ); `Nhận lệnh` (`confirm`) & `Xác nhận nhập` (`receive`) **chỉ `NVK` được phân công**.
- **Thao tác:** Trên danh sách/chi tiết NVK bấm `"Nhận lệnh"` (`CHO_THUC_HIEN` → `DANG_THUC_HIEN`), nhập `Số lượng thực xếp` (`soLuongThucNhap`) và bấm `"Xác nhận nhập"` (kèm token `maXacNhan` chống ghi trùng).
- **Công thức tồn kho (`receiveDispatchItem`):** `ton_kho.soLuongThucTe += qty`, `vi_tri_luu_kho.sucChuaDaSuDung += volume`, `kho.sucChuaDaSuDung += volume`, `kho.sucChuaDaHenNhap -= volume`, ghi `giao_dich_kho` (`NHAP` / `XAC_NHAN_DIEU_PHOI`). Đủ hết dòng → `lenh_dieu_phoi_kho = 'HOAN_THANH'`, `phieu_nhap_kho = 'DA_NHAP'`.
- **Thông báo nguyên văn:** `"Đã xác nhận nhận lệnh điều phối {$id}."`, `'Chỉ nhân viên kho được giao mới có quyền nhận lệnh và xác nhận xếp kho.'`, `'Lần xác nhận này đã được ghi trước đó; không cộng tồn lần hai.'`, `'Số lượng thực nhập vượt phần còn phải nhập tại ô này.'`.

### 3.14 Phân bổ số lượng FEFO (`phan-bo/*`)
- **Actor & Điều kiện:** Chỉ `QLK`. Lệnh SX ở trạng thái `DA_PHAT` hoặc `DANG_PHAN_BO`.
- **Logic FEFO (`getAvailableLotsForSKU`):** Lô `DAT`, `HOAT_DONG`, chưa hết hạn, `(soLuongThucTe - soLuongGiuCho) > 0`; sắp xếp `ngayHetHan ASC` (NULL cuối). Nút `"Gợi ý tự động FEFO"`, `"Lưu phiếu phân bổ"`.
- **Công thức giữ chỗ (`createAllocation`):** `ton_kho.soLuongGiuCho += qty` (`soLuongThucTe` giữ nguyên), ghi `giao_dich_kho` (`PHAN_BO_GIU_CHO`), cập nhật `nvl_can_cap_lenh_sx.soLuongDaPhanBo += qty`, chuyển `lenh_san_xuat.trangThai = 'DANG_PHAN_BO'`.
- **Thông báo nguyên văn:** `'Phân bổ số lượng thành công'`, `'Số lượng phân bổ vượt quá số lượng tồn khả dụng.'`, `'Đã tạo gợi ý phân bổ tự động theo nguyên tắc FEFO (Hạn sử dụng sớm xếp trước).'`, `"Tổng số lượng phân bổ của mặt hàng {$sku} ({$totalQty}) vượt quá nhu cầu cần cấp còn lại ({$remain})."`.

### 3.15 Phiếu xuất kho (`phieu-xuat/*`)
- **Actor & Điều kiện:** Xem (`NVK, QLK, BGD, QTV`), Lập & Hoàn tất (`QLK, NVK, QTV`).
- **Form (`create.php`):** `Nguồn xuất *` (`XUAT_SAN_XUAT`, `XUAT_BAN_HANG`, `XUAT_CHUYEN_KHO`), `Mã chứng từ nguồn`, `Kho xuất *`, `Mặt hàng / SKU *`, `Mã lô xuất (Ưu tiên FEFO) *`, `Hạn sử dụng` (readonly), `Số lượng xuất *`, `Ghi chú`. Nút `"Tạo phiếu xuất kho"`, trên chi tiết có `"Hoàn tất xuất kho"`.
- **Quy tắc FEFO & Trừ tồn (`completeOutboundReceipt`):**
  - Tạo phiếu (`CHO_XUAT`): nếu `XUAT_SAN_XUAT` đối soát `soLuongThucTe`, loại khác đối soát `soLuongThucTe - soLuongGiuCho`. Với `XUAT_BAN_HANG` phải qua QC (`CHO_QC` → `DAT`); loại khác tự động `DAT` QC.
  - Hoàn tất (`DA_XUAT`): yêu cầu `QC === 'DAT'`; trừ `ton_kho.soLuongThucTe = GREATEST(0, soLuongThucTe - qty)`, `soLuongGiuCho = GREATEST(0, soLuongGiuCho - qty)`, giảm `sucChuaDaSuDung` ở ô & kho, ghi `giao_dich_kho` (`XUAT`, `soLuongThayDoi = -qty`).
- **Thông báo nguyên văn:** `"Đã tạo phiếu xuất kho {$maPhieuXuat}."`, `"Hoàn tất xuất kho phiếu {$ma}. Tồn kho thực tế đã được trừ."`, `"Số lượng xuất vượt quá tồn khả dụng của lô {$maLo} tại kho {$maKho}."`, `'Hàng chưa đạt chuẩn kiểm định QA/QC, không thể hoàn tất xuất kho!'`.

### 3.16 Tra cứu, Lập, Cập nhật & Phê duyệt kiểm kê (`kiem-ke/*` – UC 2.6.1, 2.6.2, 2.6.3)
- **Actor & Điều kiện:** Xem (`QLK, BGD, QTV`), Lập/Cập nhật/Hủy phiếu (`QLK, QTV`), Phê duyệt/Từ chối (`BGD`).
- **UC 2.6.1 (`kiem-ke/index`):** Lọc `keyword`, `maKho`, `trangThai`, `tuNgay`, `denNgay`. Nút `"+ Lập biên bản kiểm kê"`, `"Tìm kiếm"`, `"Làm mới"`, `"Xuất Excel"`, `"Xem"`.
- **UC 2.6.2 (`kiem-ke/create` & `delete`):** Chọn `Kho cần kiểm kê *` (tải danh sách tồn qua `items-by-warehouse`), `Ngày kiểm kê *` (`<= today`), `Người lập biên bản` (readonly), nhập `SL thực tế *` (`actual[maLo|maViTri]`) & `Lý do chênh lệch`. Nút `"Lưu biên bản kiểm kê"` (lưu trạng thái `CHO_BGD_DUYET`). Trong trang chi tiết, nút `"Hủy phiếu"` cho phép xóa nếu chưa `DA_DUYET`.
- **UC 2.6.3 (`kiem-ke/update` / `detail` & `approve`):** Cập nhật `SL thực tế`, nút `"Tính chênh lệch"` / `"Lưu chênh lệch"` / `"Lưu cập nhật"`, nút `"Phê duyệt & Cân bằng kho"` / `"Từ chối"` (`BGD`).
- **Công thức (`KiemKeService` & `KiemKeRepository`):**
  - `soLuongChenhLech = thucTe - soSach` (làm tròn 3 số lẻ; `> 0.00001` → `THUA`, `< -0.00001` → `THIEU`, ngược lại `KHOP`).
  - `giaTriChenhLech = soLuongChenhLech * donGia` (`donGia = c.donGia > 0 ? c.donGia : (m.giaNhap > 0 ? m.giaNhap : m.giaBan)`).
  - `tongGiaTriThua = SUM(giaTriChenhLech > 0)`; `tongGiaTriThieu = SUM(|giaTriChenhLech < 0|)`.
  - `tongGiaTriChenhLech = tongGiaTriThua + tongGiaTriThieu`; **`giaTriChenhLechRong = tongGiaTriThua - tongGiaTriThieu`** (tổng đại số).
  - Chỉ khi `BGD` phê duyệt (`approveBienBan`): cập nhật `ton_kho.soLuongThucTe = targetQty` (bắt buộc `targetQty >= ton_kho.soLuongGiuCho`, nếu vi phạm báo lỗi BR-05) và ghi `giao_dich_kho` (`DIEU_CHINH_KIEM_KE`).
- **Thông báo nguyên văn:**
  - **2.6.1:** `'Trạng thái tìm kiếm không hợp lệ.'`, `'Ngày tìm kiếm không đúng định dạng.'`, `'Điều kiện tìm kiếm không hợp lệ'`.
  - **2.6.2:** `'Thông tin kiểm kê không hợp lệ. Vui lòng kiểm tra lại số lượng thực tế (không được âm hoặc để trống).'`, `'Vui lòng nhập số lượng thực tế cho các mặt hàng chưa kiểm đếm: ...'`, `'Lập biên bản kiểm kê thành công (' . $maBienBan . ').'`, `'Hủy biên bản kiểm kê thành công'`, `'Không thể hủy biên bản đã chốt'`.
  - **2.6.3:** `'Cập nhật chênh lệch kiểm kê thành công'`, `"Đã phê duyệt biên bản kiểm kê {$maBienBan}."`, `"Đã từ chối biên bản kiểm kê {$maBienBan}."`, `'Vui lòng nhập lý do từ chối / yêu cầu kiểm đếm lại.'`, `"Không thể điều chỉnh tồn {$line['maSKU']} xuống {$targetQty} vì đang giữ chỗ {$tk['soLuongGiuCho']} (BR-05)."`.

### 3.17 Đề xuất xử lý hàng lỗi (`hang-loi/*`)
- **Actor & Điều kiện:** Xem (`QLK, QC, BGD`), Lập (`QLK, QC`), Phê duyệt/Từ chối (`BGD`).
- **Form (`create.php`):** `Người lập đề xuất` (readonly), `Phương án xử lý *` (`TIEU_HUY`, `TRA_NCC`), `Ngày đề xuất` (readonly), `Lý do xử lý chi tiết *`, chọn checkbox hàng lỗi + nhập `qty[id]` (`1..soLuongConLai`). Nút `"Tổng hợp & Xem trước"` (`calculate`), `"Gửi đề xuất xử lý"` (`save`).
- **Công thức:** `thanhTien = soLuongXuLy * donGia`; `tongGiaTri = SUM(thanhTien)`. Không cho `TRA_NCC` nếu `nguonGoc` chứa `'trả về'` hoặc `'khách'`. Khi `BGD` duyệt (`approveDeXuat`), trừ tồn lỗi và ghi `nhat_ky_he_thong`.
- **Thông báo nguyên văn:** `'Vui lòng chọn ít nhất một mặt hàng lỗi, hỏng.'`, `'Vui lòng nhập lý do xử lý.'`, `'Lập đề xuất xử lý hàng lỗi thành công'` (`Messages::HL_SUCCESS`), `"Đã phê duyệt đề xuất xử lý hàng lỗi {$maDeXuat}."`.

### 3.18 Báo cáo xuất nhập tồn (`bao-cao/xuat-nhap`) & Nhật ký hệ thống (`nhat-ky/*`)
- **Báo cáo xuất nhập tồn (`QLK, BGD, QTV`):** Lọc `maKho`, `loaiHang`, `keyword`, `tuNgay` (mặc định đầu tháng), `denNgay` (mặc định hôm nay). Nút `"Xem báo cáo"`, `"Xuất Excel"`, `"In báo cáo"`. Công thức: `tonCuoiKy = round(tonHienTai - netSauDenNgay, 3)`; `tonDauKy = round(tonCuoiKy - nhapTrongKy + xuatTrongKy, 3)`.
- **Nhật ký hệ thống (`QTV, BGD`):** Lọc `keyword`, `maTaiKhoan`, `phanHe` (`KIEM_KE`, `HANG_LOI`, `KE_HOACH`, `KHO_VAN`, `SAN_PHAM`, `XAC_THUC`), `tuNgay`, `denNgay`. Nút `"Lọc"`, `"Xuất Excel"`. Lỗi ngày: `'Ngày bắt đầu không được lớn hơn ngày kết thúc.'`.

---

## 4. Các trạng thái chứng từ (State Machine)

Tất cả giá trị `ENUM` dưới đây được xác minh trực tiếp từ `SHOW COLUMNS` trên MySQL `marvel_wms`:

| Chứng từ (Bảng) | Các trạng thái (`ENUM`) | Luồng chuyển trạng thái thực tế trong code |
| :--- | :--- | :--- |
| **Đơn hàng** (`don_hang`) | `CHO_XU_LY`, `CHO_SAN_XUAT`, `DANG_SAN_XUAT`, `CHO_XUAT`, `HOAN_THANH`, `HUY` | `KeHoachSanXuat` lấy đơn `CHO_SAN_XUAT`. Khi `rejectPlan` xóa hết phân bổ, trả đơn về `CHO_SAN_XUAT`. |
| **Kế hoạch SX** (`ke_hoach_san_xuat`) | `CHO_DUYET`, `DA_DUYET`, `TU_CHOI`, `DA_HUY` | Tạo mới → `CHO_DUYET` → (`BGD` duyệt) `DA_DUYET` hoặc (`BGD` từ chối) `TU_CHOI`. |
| **Lệnh SX** (`lenh_san_xuat`) | `CHO_PHAT`, `DA_PHAT`, `DANG_PHAN_BO`, `DANG_SAN_XUAT`, `HOAN_THANH`, `HUY` | Lưu nháp → `CHO_PHAT`; Phát lệnh → `DA_PHAT` → (Phân bổ FEFO) `DANG_PHAN_BO` → `DANG_SAN_XUAT` → `HOAN_THANH`. |
| **Đề nghị nhập & ĐP** (`de_nghi_dieu_phoi_nhap`) | `CHO_QC`, `CHO_QLK`, `DA_DUYET`, `TU_CHOI` | Tạo mới → `CHO_QC` → (`QC` đạt) `CHO_QLK` hoặc (`QC` hỏng) `TU_CHOI`; `CHO_QLK` → (`QLK` duyệt / điều phối) `DA_DUYET` hoặc `TU_CHOI`. |
| **Phiếu nhập kho** (`phieu_nhap_kho`) | `CHO_DIEU_PHOI`, `DA_DIEU_PHOI`, `DA_NHAP`, `HUY` | Tạo phiếu / QC Đạt → `CHO_DIEU_PHOI` → (`QLK` điều phối) `DA_DIEU_PHOI` *(hủy lệnh trả về `CHO_DIEU_PHOI`)* → (`NVK`/`complete`) `DA_NHAP`. |
| **Lệnh điều phối** (`lenh_dieu_phoi_kho`) | `CHO_THUC_HIEN`, `DANG_THUC_HIEN`, `HOAN_THANH`, `HUY` | `QLK` tạo → `CHO_THUC_HIEN` → (`NVK` nhận lệnh) `DANG_THUC_HIEN` → (`NVK` xếp đủ) `HOAN_THANH`. Hủy khi chưa xếp thực tế → `HUY`. |
| **Phiếu phân bổ** (`phieu_phan_bo_so_luong`) | `DANG_PHAN_BO`, `HOAN_THANH`, `HUY` | Tạo phiếu phân bổ FEFO → lưu trực tiếp `HOAN_THANH` (và giữ chỗ `soLuongGiuCho`). |
| **Phiếu xuất kho** (`phieu_xuat_kho`) | `CHO_XUAT`, `DA_XUAT`, `HUY` | Tạo phiếu → `CHO_XUAT` *(nếu `XUAT_BAN_HANG` chờ QC `DAT`)* → (`NVK`/`QLK` hoàn tất) `DA_XUAT`. |
| **Biên bản kiểm kê** (`bien_ban_kiem_ke`) | `DANG_KIEM_KE`, `CHO_QLK_DUYET`, `CHO_BGD_DUYET`, `DA_DUYET`, `TU_CHOI` | Lập phiếu → `CHO_BGD_DUYET` → (`BGD` duyệt & cân bằng kho) `DA_DUYET` hoặc (`BGD` từ chối) `TU_CHOI`. |
| **Đề xuất hàng lỗi** (`de_xuat_xu_ly_hang_loi`) | `CHO_XU_LY`, `CHO_BGD_DUYET`, `DA_DUYET`, `TU_CHOI`, `DA_XU_LY` | Lập đề xuất → `CHO_BGD_DUYET` / `CHO_XU_LY` → (`BGD` duyệt) `DA_DUYET` / `DA_XU_LY` hoặc (`BGD` từ chối) `TU_CHOI`. |
