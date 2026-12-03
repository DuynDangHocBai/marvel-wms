# MARVEL WMS – RÀ SOÁT ACTOR ĐIỀU PHỐI KHO & DỮ LIỆU DEMO x100

Nguồn: `marvel-wms_fix.tar` + `marvel_wms.sql` xuất phpMyAdmin/MariaDB 10.11.16 ngày 23/11/2026. Không kết nối được tới MySQL của máy người dùng trong môi trường kiểm thử này.

## 1. Luồng xử lý sau cài đặt

1. **QLK** đăng nhập → `dieu-phoi/index` → chọn yêu cầu nhập (trong thiết kế MySQL hiện tại dùng `phieu_nhap_kho` trước điều phối). Chỉ các phiếu `CHO_DIEU_PHOI` được phát lệnh.
2. **QLK** kiểm tra chứng từ, tất cả SKU/lô, QC `DAT`, lô `HOAT_DONG` và còn hạn; kho thuộc loại tương thích, không tự đổi kho trên phiếu.
3. **Hệ thống** gợi ý kệ/tầng/ô dựa vào bảng `quy_hoach_ke`, vị trí hoạt động, ưu tiên SKU/nhóm, không lẫn SKU/lô và sức chứa khả dụng m³; gợi ý cho nhiều dòng một phiếu.
4. **QLK** xác nhận phương án, chọn NVK → phát lệnh. Trong transaction: kiểm tra phiếu nguồn, ngăn lệnh hiệu lực trùng phiếu, kiểm tra sức chứa lại và tạo `lenh_dieu_phoi_kho` / `chi_tiet_lenh_dieu_phoi`, cập nhật `sucChuaDaHenNhap` và trạng thái phiếu.
5. **NVK** chỉ thấy lệnh được giao; xác nhận nhận lệnh: `CHO_THUC_HIEN → DANG_THUC_HIEN`.
6. **NVK** kiểm đếm, xếp vào ô được giao, ghi số thực nhập theo dòng; một lần nhập tối đa còn phải nhập. Trong transaction: xác thực lệnh và người, chính sách ô/kho, mã lô/QC/hạn, chống xác nhận lặp, tăng `ton_kho`, cập nhật lượng đã thực hiện, sức chứa đã dùng/đã hẹn, `giao_dich_kho`, `lich_su_thuc_nhap_dieu_phoi`.
7. Hết lượng chưa nhập ở mọi dòng: `lenh_dieu_phoi_kho → HOAN_THANH`, `phieu_nhap_kho → DA_NHAP`.
8. QLK được hủy lệnh chưa thực nhập để giải phóng đặt chỗ; lệnh đã nhập một phần phải đối soát, không được hủy thẳng.
9. **QC / BGD** xem theo quyền; không được phát/nhận lệnh nếu không thuộc vai trò tương ứng.

## 2. Lỗi quan trọng trong file trước cập nhật

| Vấn đề | Bằng chứng | Xử lý |
|---|---|---|
| SQL dump thiếu `quy_hoach_ke` và các cột `maSKUUuTien`,`khuVucFEFO`,`ghiChuViTri` | Kiểm tra `CREATE TABLE vi_tri_luu_kho` trong `marvel_wms.sql` | Bộ SQL thêm đầy đủ migration hiện có |
| SQL dump thiếu `lich_su_thuc_nhap_dieu_phoi` | Không có CREATE TABLE trong dump | Bộ SQL tạo bảng + FK với chi tiết lệnh / giao dịch |
| Sức chứa giữ chỗ kho K002 đang là 10.000, trong khi phiếu có tổng 25 m³ | Dữ liệu `kho` và `chi_tiet_phieu_nhap_kho` trong dump | Bộ SQL đối soát đặt chỗ từ các dòng điều phối còn lại và thể tích nguồn |
| Phiếu nhập bơ NVL005 `theTichDonVi=0.003`, `soLuong=10.000`, `tongTheTich=25` (không khớp) | Dump `chi_tiet_phieu_nhap_kho` | Code sử dụng `SUM(tongTheTich)/SUM(soLuong)` cho chứng từ này; thêm truy vấn phát hiện lệch, không tự sửa chứng từ lịch sử |
| Chọn quy hoạch theo nhóm hàng không hoạt động | `getInboundRequest()` không trả về `mh.nhomHang` trong khi `binMatches` xét `nhomHangKe` | Thêm `mh.nhomHang` |
| Xác nhận thực nhập chưa kiểm tra đồng thời loại hàng/kho/ô và nhóm hàng kệ | `receiveDispatchItem` | Bổ sung kiểm tra loại hàng, kho, ô, nhóm hàng trước khi cập nhật tồn |
| Chi tiết lệnh cho NVK chỉ có mã kệ | `getDispatchDetail`, view NVK | Hiển thị tên/chức năng kệ và vùng ô |
| Số lượng POST có thể có độ chính xác vượt 3 chữ số | `validateDispatchPlan` | Chặn phân bổ thập phân quá 3 chữ số |
| Lệnh đang mở `LDP-261123-0001` chỉ định lô `LO_NVL005_02` vào ô `VT_K02_01_01` đang chứa `LO_NVL005_01` | Dữ liệu `chi_tiet_lenh_dieu_phoi` so với `ton_kho` trong dump | SQL chỉ sửa dòng chưa nhập, gán về ô `VT_K02_01_02` đang chứa đúng lô, nếu vẫn đủ điều kiện |
| Trang kiểm thử FEFO tại `public/test_fefo_logic.php` có thể đọc dữ liệu từ web | Dự án TAR | Chỉ cho phép chạy CLI |

## 3. Quy mô dữ liệu demo x100

- Sức chứa tối đa kho và từng ô: `sucChuaToiDa × 100` (đơn vị cũ, hệ thống coi là m³).
- Chỉ số đã sử dụng kho/ô **trong dữ liệu demo**: `sucChuaDaSuDung × 100` để giữ tỷ lệ chiếm dụng cũ. Những con số cũ không được xác minh bằng thể tích vật lý thực tế.
- Số lượng tồn thực tế của mặt hàng loại `NGUYEN_VAT_LIEU` và `BAO_BI`, lô **DAT + HOAT_DONG + chưa hết hạn**: `soLuongThucTe × 100`.
- `soLuongGiuCho` không thay đổi do lệnh sản xuất/chứng từ giữ chỗ gốc không thay đổi.
- Mức `tonToiThieu` và `tonToiDa` của NVL/bao bì tăng 100 tương ứng để cảnh báo định mức không sai lệch quá mức do dữ liệu thử.
- Lô `CACH_LY`, `KHONG_DAT`, `CHO_KIEM`, `TAM_KHOA`, `HET_HAN` không được nhân 100, không đổi trạng thái chất lượng.
- Phiếu nhập, giá vốn, đơn hàng, BOM và lịch sử giao dịch đã phát sinh **không nhân 100**. Vì đây là dữ liệu **demo giả lập**, số lượng tồn mới không phải chứng từ nhập kho hợp lệ cho kiểm toán.
- Có dấu `wms_test_data_scale_runs` chống chạy x100 lặp; các bảng `wms_test_x100_snapshot_*` lưu ảnh chụp trước nâng cấp.

## 4. File đã thay đổi

- `app/repositories/DieuPhoiRepository.php`: đầy đủ nhóm hàng, thông tin kệ/ô ở chi tiết lệnh, kiểm tra đúng loại kho/ô và quy hoạch trước khi ghi nhận.
- `app/services/DieuPhoiService.php`: kiểm tra chính xác số lượng phân bổ (tối đa 3 số lẻ).
- `app/views/lenh_dieu_phoi/detail_modal.php`: bổ sung cột Công dụng kệ / ô.
- `public/test_fefo_logic.php`: chỉ dùng qua CLI.
- `database/migrations/20261123_WMS_DIEU_PHOI_VA_X100_CHAY_MOT_LAN.sql`: SQL một lần gồm hai migration nghiệp vụ và scale demo x100.
- `database/migrations/20261123_WMS_RAO_SOAT_CHI_DOC.sql`: truy vấn đối soát chỉ đọc.
- `tests/test_dieu_phoi_rasoat_20261123.php`: 18 kiểm thử logic offline.

## 5. Kết quả test

- `php -l`: kiểm tra cú pháp tất cả file PHP trong thư mục app, public và tests.
- `php tests/test_dieu_phoi_rasoat_20261123.php`: **18/18 đạt** ở môi trường mô phỏng không có MySQL.
- **CHƯA kiểm thử** SQL migration trên MariaDB của XAMPP máy người dùng, chưa chạy end-to-end actor/HTML trực tiếp. Không thể cam kết 'không còn lỗi' cho môi trường chưa kết nối.

## 6. Việc còn cần lưu ý sau patch

- **Khác mô hình BA báo cáo Tuần 8**: schema hiện tại dùng `phieu_nhap_kho → lenh_dieu_phoi_kho`, không phải `yeu_cau_kho → lenh_dieu_phoi_kho → phieu_nhap_kho` như thiết kế tham khảo. Chuyển mô hình toàn hệ thống cần migration dữ liệu/chứng từ riêng, không thể an toàn gộp vào bản vá tăng tồn.
- Lịch sử kho `sucChuaDaSuDung` đang lưu số liệu demo có thể không đại diện m³ thật. Mã gợi ý dùng giá trị lớn hơn giữa số đã lưu và thể tích xác định từ tồn để tránh đánh giá thiếu chiếm dụng; SKU thiếu quy cách thể tích cần QLK nhập số đo thật để quản lý công suất chính xác.
- Phân bổ NVL **cho sản xuất** (`phan-bo/create`) là nghiệp vụ khác; tính một kho nguồn mỗi phiếu. Không sửa thành nhiều kho ngầm, tránh sai chứng từ.
- Nếu đã có phiếu nhập/thực nhận sau ngày dump hoặc điều chỉnh riêng trên server, PHẢI lấy bản sao DB mới trước khi chạy migration và kiểm tra số dư.
- Không chạy lại `schema.sql`, `seed.sql` hoặc `init_marvel_wms.sql` trên database có dữ liệu.

## 7. Cài đặt an toàn

1. Sao lưu cả thư mục `C:\xampp\htdocs\marvel-wms\` và **Export** `marvel_wms.sql` mới từ phpMyAdmin.
2. Giải nén bản vá; chép các thư mục `app`, `public`, `tests`, `database`, `docs` vào dự án (chỉ ghi đè file đã có tên trong bảng trên). Không thay `config/config.php`.
3. Chọn database `marvel_wms` trong phpMyAdmin → **Import** một file duy nhất `database/migrations/20261123_WMS_DIEU_PHOI_VA_X100_CHAY_MOT_LAN.sql`. **Không import đồng thời hai migration con**, vì file tổng đã chứa chúng.
4. Chạy `database/migrations/20261123_WMS_RAO_SOAT_CHI_DOC.sql` để đối soát kết quả (chỉ SELECT).
5. Chạy `C:\xampp\php\php.exe tests\test_dieu_phoi_rasoat_20261123.php` trong thư mục dự án.
6. Thử 2 luồng ở bản sao DB: QLK phát lệnh và NVK nhận/thực nhập từng phần, xem số kho/ô/tồn/nhật ký; sau đó thử hủy một lệnh chưa thực nhập và kiểm tra dung lượng được trả lại.

**Dữ liệu tồn đọng cần đối soát thủ công:** lệnh cũ `LDP2610001` có dòng đã ghi `soLuongThucHien=10000` tại `VT_K01_01_01` cho `LO_NVL001_02`, nhưng `ton_kho` ở vị trí đó lại ghi `LO_NVL001_01`. Bản vá **không tự sửa hàng đã ghi thực nhập**; truy vấn đối soát SQL sẽ liệt kê để QLK kiểm kê và truy vết chứng từ.
