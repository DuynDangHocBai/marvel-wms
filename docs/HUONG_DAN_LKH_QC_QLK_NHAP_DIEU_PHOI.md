# MARVEL WMS – LKH lập đề nghị, QC kiểm hàng trả, QLK quyết định điều phối

## 1. Đúng phạm vi nghiệp vụ

Bộ vá này là **mở rộng an toàn trên MySQL hiện hành**, không tự ý thay thế toàn bộ cấu trúc chứng từ theo báo cáo BA. Trong bản hiện tại `phieu_nhap_kho` tồn tại trước `lenh_dieu_phoi_kho`, vì vậy đề nghị từ LKH chỉ là bản nháp nghiệp vụ. **QLK duyệt mới sinh phiếu nhập `CHO_DIEU_PHOI`**, sau đó **QLK** mới lập/phát lệnh kho/kệ/ô theo module đã có.

- **LKH:** Lập đề nghị nhập (một SKU/mã lô mỗi đề nghị), chọn kho phù hợp, chứng từ nguồn, số lượng và thể tích, **không** phát lệnh.
- **QC:** Độc lập ghi biên bản kiểm hàng lỗi trả về. Đạt mới chuyển `CHO_QLK`. Không đạt thì `TU_CHOI`, lô `CACH_LY`, tuyệt đối không ghi tồn khả dụng.
- **QLK:** Chỉ QLK có quyền phê duyệt/từ chối. Duyệt tạo phiếu nhập `CHO_DIEU_PHOI`, *không* tăng tồn. QLK sau đó xem gợi ý ô/kệ và phát lệnh.
- **NVK:** Nhận lệnh đã được QLK phát, xác nhận thực nhập theo từng ô. Chỉ đến bước này tồn kho mới tăng và chứng từ hoàn thành.
- **BGD:** Chỉ xem, không ghi.

**Không gộp trực tiếp hành động “QC đạt” và “QLK duyệt” thành một nút**, vì quyền hai bên phải tách.

## 2. Trường hợp hàng lỗi trả về

1. LKH chọn nguồn `TRA_VE_LOI`, điền số chứng từ trả, SKU, **mã lô trả về mới chưa tồn tại**, hạn dùng, lượng, thể tích, kho NVL/TP phù hợp. Một biên bản trả được tạo ở trạng thái `CHO_XU_LY`; mã lô riêng được tạo ở `CHO_KIEM`, chưa có tồn.
2. QC kiểm tra, chọn `DAT` hoặc `KHONG_DAT` và nhập nhận xét. Hệ thống ghi `bien_ban_kiem_tra_chat_luong` cho riêng lô này. Không cho QC đổi chất lượng của lô đã có hàng.
3. QC `DAT` → lô mới `DAT`, đề nghị `CHO_QLK` → QLK có thể duyệt, sau đó chọn kho/kệ/ô và phát lệnh.
4. QC `KHONG_DAT` → lô mới `CACH_LY`, đề nghị `TU_CHOI`. **Không tạo phiếu nhập khả dụng, không phát lệnh vào kho thường**. Hàng không đạt cần theo quy trình kho cách ly / xử lý hàng lỗi riêng; bộ vá này chưa thực hiện luồng cách ly bằng chứng từ di chuyển riêng.
5. Khi NVK xác nhận đủ các dòng điều phối, phiếu nhập `DA_NHAP`; biên bản trả chuyển `DA_XU_LY`.

Hàng không phải trả về (`MUA_NVL`, `SAN_XUAT`) hiện **chỉ nhận mã lô có sẵn đã được QA/QC đánh dấu `DAT`**. Bộ vá không tự đánh dấu đạt cho lô mới.

## 3. Các file cập nhật

- `app/config/permissions.php`: Thêm module đề nghị, quyền ghi chỉ LKH, quyền phát điều phối vẫn chỉ QLK.
- `app/core/Router.php`: Thêm 4 route danh sách/tạo, QC, QLK duyệt.
- `app/controllers/DeNghiDieuPhoiController.php` (**mới**): kiểm tra quyền server-side, chống CSRF, xử lý thao tác.
- `app/repositories/DeNghiDieuPhoiRepository.php` (**mới**): transaction, phiếu nhập, biên bản QC/biên bản trả, kiểm tra kho/lô.
- `app/views/de_nghi_dieu_phoi/index.php`, `create.php` (**mới**): giao diện theo vai trò.
- `app/views/dieu_phoi/index.php`: Nút sang phần đề nghị.
- `app/views/layouts/main.php`: Menu phân hệ Kế hoạch / Giao dịch.
- `app/services/WorkflowNotificationService.php`: QLK nhận cảnh báo đề nghị chờ duyệt; QC nhận cảnh báo trả hàng chờ kiểm.
- `app/repositories/DieuPhoiRepository.php`: Đảm bảo lấy nhóm hàng để gợi ý kệ đúng; khi lệnh hoàn tất, cập nhật trạng thái biên bản trả đã xử lý (nếu có bảng mở rộng).
- `database/migrations/20261123_de_nghi_dieu_phoi_qlk_qc.sql` (**mới**): bảng đề nghị và quan hệ khóa ngoại; không đụng tồn kho hiện hữu.
- `tests/test_de_nghi_dieu_phoi_workflow.php` (**mới**): test quyền, phân loại kho và cấu trúc (không kết nối MySQL).

## 4. Cài đặt trên XAMPP

1. Sao lưu nguyên thư mục `C:\xampp\htdocs\marvel-wms\` và Export `marvel_wms` từ phpMyAdmin trước khi thay thế.
2. Dùng `CAI_NHANH.bat` trong thư mục ZIP, hoặc chép các file PHP đã sửa/thêm vào **đúng đường dẫn tương đối** (không xóa code khác).
3. Trong phpMyAdmin, chọn database `marvel_wms`, import **một lần** `database/migrations/20261123_de_nghi_dieu_phoi_qlk_qc.sql`.
4. Nếu hệ thống chưa có migration quy hoạch kệ/ô hoặc thực nhập từ các bản vá trước, **cài những migration đó trước khi thử phát/nhận lệnh**, không chạy lại `schema.sql`, `seed.sql` hay file x100.
5. Đăng nhập LKH → `http://localhost/marvel-wms/?route=de-nghi-dieu-phoi/index` → tạo đề nghị.
6. Hàng trả về: đăng nhập QC → `?route=de-nghi-dieu-phoi/index`, ghi kết quả QC.
7. Đăng nhập QLK → `?route=de-nghi-dieu-phoi/index`, chọn duyệt/từ chối. Nếu duyệt, hệ thống tự chuyển sang Wizard `dieu-phoi/create` của **phiếu nhập mới**; QLK kiểm tra và phát lệnh.
8. Đăng nhập NVK → `?route=lenh-dieu-phoi/index` → xác nhận nhận lệnh/nhập thực tế → kiểm tra trạng thái và tồn kho.

Để chạy test offline:

```bat
cd /d C:\xampp\htdocs\marvel-wms
C:\xampp\php\php.exe tests\test_de_nghi_dieu_phoi_workflow.php
```

## 5. Các ca nghiệm thu cần kiểm tra với MySQL thực tế

| Ca | Kết quả mong đợi |
|---|---|
| LKH tạo đề nghị thường | `CHO_QLK`, **không** có lệnh và không cộng tồn |
| LKH gọi trực tiếp URL `dieu-phoi/create` | 403 do không có quyền phát lệnh |
| LKH tạo đề nghị trả về bằng mã lô cũ | Chặn tránh trộn lô |
| LKH tạo trả về mã lô mới | `CHO_QC`, có biên bản trả |
| QLK duyệt khi chưa QC | Chặn; không tạo phiếu nhập |
| QC chọn không đạt | `TU_CHOI`, lô `CACH_LY`, không sinh phiếu nhập |
| QC chọn đạt | Có biên bản QC; đề nghị chuyển `CHO_QLK` |
| QLK duyệt đạt | Một phiếu nhập `CHO_DIEU_PHOI`; không thay tồn |
| QLK duyệt trùng cùng đề nghị | Chặn, không sinh phiếu thứ hai |
| NVK xác nhận nhập | Cộng tồn đúng lô/ô, ghi giao dịch; hoàn tất thì đánh dấu biên bản trả xử lý |

**Giới hạn kiểm thử:** môi trường tạo bản vá không có MariaDB/MySQL để chạy end-to-end. Kết quả test PHP offline và kiểm tra cú pháp **không thay thế nghiệm thu trên XAMPP**. Không dùng bộ vá này để tự động giải phóng hàng lỗi chưa có QC đạt.
