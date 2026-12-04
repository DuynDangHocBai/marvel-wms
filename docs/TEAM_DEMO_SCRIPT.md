# KỊCH BẢN DEMO & HƯỚNG DẪN VẬN HÀNH HỆ THỐNG — MARVEL WMS

> **Team Demo Playbook · Nhánh `full-system-integration`**  
> Tài liệu dùng chung cho cả 6 thành viên khi chạy thử, tổng duyệt và bảo vệ đồ án trước giảng viên.

---

## 1. Thông tin khởi động & Danh sách 6 tài khoản Demo

- **Đường dẫn đăng nhập chuẩn (Apache XAMPP):**  
  `http://localhost/marvel-wms/public/?route=auth/login`
- **Mật khẩu chung cho cả 6 tài khoản:** `123456` *(Trên màn hình đăng nhập có sẵn lưới chọn nhanh 6 tài khoản dev)*.

| Tài khoản | Vai trò | Chức danh | Chức năng được phép truy cập | Lưu ý tránh lỗi `403 Forbidden` |
| :--- | :--- | :--- | :--- | :--- |
| **`lkh01`** | **LKH** | Chuyên viên lập kế hoạch | Kế hoạch SX, Đề nghị mua NVL, Lệnh SX, Đề nghị nhập kho, Tiến độ KHSX, Hàng hóa (Xem), Lô hàng (Xem) | Không vào Phân bổ, Điều phối, Kiểm kê, Nhật ký |
| **`qlk01`** | **QLK** | Quản lý kho trưởng | Hàng hóa (Thêm/Sửa), Vị trí lưu kho, Phân bổ FEFO, Điều phối nhập kho, Nhập/Xuất kho, Kiểm kê (Lập/Cập nhật), Hàng lỗi (Đề xuất), Báo cáo XNT | Không tự bấm **Phê duyệt** Kiểm kê/Hàng lỗi (của `BGD`); không thấy nút **`Nhận lệnh`**/**`Xác nhận nhập`** (của `NVK`) |
| **`nvk01`** | **NVK** | Nhân viên vận hành kho | Lệnh điều phối được giao (`Nhận lệnh` & `Xác nhận nhập`), Phiếu nhập/xuất kho, Lịch sử dịch chuyển kho, Tra cứu lô | Không vào Lập KHSX, Lập lệnh SX, Kiểm kê, Tài khoản |
| **`qc01`** | **QC** | Chuyên viên kiểm định QA/QC | Kiểm định chất lượng QA/QC (`?route=kiem-dinh-qc/index`), Đề xuất hàng lỗi, Tra cứu lô, Hàng hóa (Xem) | Không điều phối nhập kho, không xuất kho, không kiểm kê |
| **`bgd01`** | **BGD** | Ban Giám Đốc | **Phê duyệt / Từ chối** Kế hoạch SX, Đề nghị mua NVL, Biên bản kiểm kê, Đề xuất xử lý hàng lỗi; xem Báo cáo XNT & Lịch sử phê duyệt / Nhật ký | Chỉ xem và Phê duyệt/Từ chối — không tự tạo phiếu |
| **`qtv01`** | **QTV** | Quản trị viên | Nhật ký hệ thống, Quản lý tài khoản, Tiến độ KHSX, Báo cáo XNT, Giám sát phiếu nhập/xuất/kiểm kê | Không tự phê duyệt thay `BGD` |

---

## 2. Luồng Demo Xuyên Suốt Toàn Hệ Thống (End-to-End · 10–12 phút)

### Chặng 1: Hoạch định & Đề nghị mua (`lkh01` – Lê Kế Hoạch)
1. Đăng nhập **`lkh01`**.
2. Vào **Kế hoạch & Sản xuất → Kế hoạch sản xuất → `+ Lập kế hoạch mới`** (`?route=ke-hoach-san-xuat/create`).
   - Tích chọn đơn hàng đang chờ sản xuất thực tế trong DB: **`DH20261205`** (`SP005`, `400 hộp`) hoặc **`DH20261204`** (`SP003`, `SP004`).
   - Chọn ngày bắt đầu/hoàn thành hợp lệ → bấm **`Lưu và gửi phê duyệt`** (phiếu chuyển trạng thái `Chờ duyệt` / `CHO_DUYET`).
3. Vào **Kế hoạch & Sản xuất → Đề nghị mua nguyên vật liệu → `+ Lập đề nghị mua mới`** (`?route=de-nghi-mua/create`).
   - Chọn kế hoạch đã duyệt **`KHSX-2612-0003`** (`SP002`) → hệ thống tự tính:  
     `Lượng đề xuất = max(0, Nhu cầu SX + Tồn tối thiểu - Tồn khả dụng - Hàng đang về)`.
   - Nhập `Ngày cần hàng` → bấm **`Lưu đề nghị mua`**.
4. **Đăng xuất `lkh01`**.

### Chặng 2: Phê duyệt kế hoạch & Phát lệnh sản xuất (`bgd01` → `lkh01`)
1. Đăng nhập **`bgd01`**, vào **Kế hoạch & Sản xuất → Kế hoạch sản xuất**, mở chi tiết kế hoạch vừa lập → bấm **`Phê duyệt`** (`CHO_DUYET` → `DA_DUYET`). **Đăng xuất `bgd01`**.
2. Đăng nhập lại **`lkh01`**, vào **Kế hoạch & Sản xuất → Lệnh sản xuất → `+ Tạo lệnh sản xuất`** (`?route=lenh-san-xuat/create`).
   - Chọn kế hoạch đã duyệt **`KHSX-2612-0005`** (`SP001` còn `80 hộp`, đủ tồn kho NVL).
   - Hệ thống tự gắn xưởng chuyên trách 1-1 (`XSX001`). Nhập số lượng đợt 1 (vd: `5 hộp`) → bấm **`Xác định nhu cầu nguyên liệu`** → kiểm tra bảng BOM đạt `ĐỦ TỒN` → bấm **`Phát lệnh sản xuất`** (`DA_PHAT`).
   - Mở lại chi tiết `KHSX-2612-0005` chứng minh số lượng còn lại đã trừ lùi chính xác (`80 → 75`). **Đăng xuất `lkh01`**.

### Chặng 3: Phân bổ FEFO & Xuất kho sản xuất (`qlk01` → `nvk01`)
1. Đăng nhập **`qlk01`**, vào **Kho vận → Phân bổ số lượng → `Lập phiếu phân bổ mới`** (`?route=phan-bo/create`).
   - Chọn lệnh sản xuất vừa phát (hoặc **`LSX-2612-0001`**), bấm **`Gợi ý tự động FEFO`**.
   - **Điểm nhấn:** Hệ thống tự ưu tiên lô có `ngayHetHan` gần nhất trước (ví dụ với `NVL001`: ưu tiên **`LO_NVL001_01`** HSD `05/12/2026` trước `LO_NVL001_02` HSD `15/01/2027`).
   - Bấm **`Lưu phiếu phân bổ`** → `ton_kho.soLuongGiuCho` tăng đúng bằng SL phân bổ, `soLuongThucTe` giữ nguyên, LSX chuyển sang `DANG_PHAN_BO`.
2. Vào **Kho vận → Phiếu xuất kho → `Lập phiếu xuất kho`** (`?route=phieu-xuat/create`).
   - Chọn `Nguồn xuất`: **`Xuất NVL cho Lệnh sản xuất`** (`XUAT_SAN_XUAT`), chọn kho & lô FEFO vừa phân bổ → bấm **`Tạo phiếu xuất kho`** (`CHO_XUAT`). **Đăng xuất `qlk01`**.
3. Đăng nhập **`nvk01`**, mở chi tiết phiếu xuất vừa tạo → bấm **`Hoàn tất xuất kho`** (`DA_XUAT`).
   - **Kết quả:** Trừ đồng thời `ton_kho.soLuongThucTe` và giải phóng `soLuongGiuCho`, tự động ghi log `XUAT` trong `giao_dich_kho`. **Đăng xuất `nvk01`**.

### Chặng 4: Nhập kho, Kiểm định QA/QC & Điều phối xếp kệ (`qlk01` → `qc01` → `qlk01` → `nvk01`)
1. Đăng nhập **`qlk01`**, vào **Kho vận → Phiếu nhập kho → `Lập phiếu nhập kho`** (`?route=yeu-cau-nhap/create`).
   - Chọn `Mua nguyên vật liệu / bao bì`, kho **`K_NVL01`**, SKU **`NVL001`**, bấm **`Tự sinh mã lô`**, nhập hạn sử dụng tương lai & `SL = 20` → bấm **`Gửi kiểm định QC`**. **Đăng xuất `qlk01`**.
2. Đăng nhập **`qc01`**, vào **Kiểm định & Xử lý → Kiểm định chất lượng QA/QC** (`?route=kiem-dinh-qc/index`).
   - Chọn phiếu nhập vừa lập → bấm **`Kiểm định`** → nhập `SL Đạt = 20`, `SL Không đạt = 0`, chọn **`ĐẠT`** → bấm **`Lưu kết luận QC`** *(nếu `KHÔNG ĐẠT`, hàng bị cách ly sang kho lỗi `K_LOI`)*.
   - Phiếu nhập kho sẵn sàng ở trạng thái `CHO_DIEU_PHOI`. **Đăng xuất `qc01`**.
3. Đăng nhập **`qlk01`**, vào **Kho vận → Điều phối nhập kho & Sức chứa → `Điều phối`** (`?route=dieu-phoi/create`) cho phiếu vừa đạt QC (hoặc phiếu mẫu **`PNK-2610-0003`** tại `K_NVL04`).
   - Bấm **`Gợi ý phân bổ tự động`** vào ô kệ trống (vd: **`VT_NVL01_K1_K1_T2_O01`**), chọn nhân viên kho **`nvk01` (Ngô Đình Trí)** → bấm **`Xác nhận điều phối`** (`DA_DIEU_PHOI`).
   - Mở thử **Kho vận → Lệnh điều phối được giao** (`?route=lenh-dieu-phoi/index`) dưới quyền `qlk01` → chỉ thấy nút **`Xem`**, hoàn toàn **không** có nút `Nhận lệnh`. **Đăng xuất `qlk01`**.
4. Đăng nhập **`nvk01`**, vào **Kho vận → Lệnh điều phối được giao** (`?route=lenh-dieu-phoi/index`).
   - Bấm **`Nhận lệnh`** (`CHO_THUC_HIEN` → `DANG_THUC_HIEN`), mở **`Xem`** chi tiết lệnh → nhập SL thực xếp → bấm **`Xác nhận nhập`** (`HOAN_THANH`).
   - **Kết quả:** Phiếu nhập chuyển `DA_NHAP`, `ton_kho.soLuongThucTe` và sức chứa ô kệ tăng đúng `20`, ghi nhận giao dịch `NHAP`. **Đăng xuất `nvk01`**.

### Chặng 5: Kiểm kê, Xử lý hàng lỗi & Phê duyệt BGD (`qlk01` → `bgd01`)
1. Đăng nhập **`qlk01`**, vào **Kiểm định & Xử lý → Kiểm kê & Chênh lệch kho → `+ Lập biên bản kiểm kê`** (`?route=kiem-ke/create`).
   - Chọn kho **`K_TP04`** (chỉ có 1 dòng hàng nên thao tác rất nhanh), nhập `SL thực tế` lệch `+2` so với `SL sổ sách` → bấm **`Lưu biên bản kiểm kê`** (`CHO_BGD_DUYET`).
2. Mở chi tiết biên bản vừa lập (hoặc **`BBKK-2612-013`**) → bấm **`Cập nhật`** → kiểm tra `SL chênh lệch`, phân loại `Thừa / Thiếu / Khớp`, `Giá trị chênh lệch`, `Tổng đại số` → bấm **`Lưu chênh lệch`**.
3. Vào **Kiểm định & Xử lý → Đề xuất xử lý hàng lỗi → `Lập đề xuất mới`** (`?route=hang-loi/create`).
   - Tích chọn **`HL001`** (`NVL001`), nhập `SL = 1`, chọn phương án **`Tiêu hủy`** (`TIEU_HUY`), nhập lý do → bấm **`Tổng hợp & Xem trước`** rồi bấm **`Gửi đề xuất xử lý`**. **Đăng xuất `qlk01`**.
4. Đăng nhập **`bgd01`**:
   - Mở chi tiết biên bản kiểm kê vừa lập → bấm **`Phê duyệt & Cân bằng kho`** (`DA_DUYET`, `ton_kho` kho `K_TP04` tự động cân bằng theo số thực tế).
   - Mở chi tiết đề xuất hàng lỗi (vd: đề xuất vừa lập hoặc **`DXLH-2610-0001`**) → bấm **`Phê duyệt`**.

### Chặng 6: Giám sát, Tra cứu & Kiểm toán (`bgd01` / `qlk01` / `qtv01`)
- Mở **Kho vận → Lịch sử dịch chuyển kho** (`?route=giao-dich-kho/index`) → thấy đủ các giao dịch `PHAN_BO_GIU_CHO`, `XUAT`, `NHAP`, `DIEU_CHINH_KIEM_KE`.
- Mở **Hàng hóa → Tra cứu thông tin theo lô** (`?route=tra-cuu-lo/index`) → kiểm tra cột `Hạn sử dụng` (badge `Cận hạn` / `Hết hạn` / `Còn hạn`) và tồn lô mới.
- Mở **Báo cáo → Báo cáo giao dịch xuất nhập** (`?route=bao-cao/xuat-nhap`) → xem đối chiếu Tồn đầu kỳ – Nhập – Xuất – Tồn cuối kỳ.
- Mở **Báo cáo → Lịch sử phê duyệt & Nhật ký** (`?route=nhat-ky/index`, dùng `bgd01` hoặc `qtv01`) → đối chiếu dấu vết phê duyệt BGD vừa thực hiện ở Chặng 5.

---

## 3. Bản đồ Demo nhanh theo từng thành viên (6 Thành viên × 18 Use Case)

| Thành viên | 3 Use Case phụ trách | Tài khoản & Menu thao tác | Nút bấm chính & Điểm ăn tiền khi bảo vệ |
| :--- | :--- | :--- | :--- |
| **1. Nguyễn Thị Mỹ Duyên** | • **UC-01:** Tra cứu lịch sử dịch chuyển kho<br>• **UC-02:** Quản lý vị trí lưu kho<br>• **UC-03:** Tạo lệnh sản xuất | • **`qlk01`** → `Kho vận` → `Lịch sử dịch chuyển kho` (`giao-dich-kho/index`)<br>• **`qlk01`** → `Kho vận` → `Quản lý vị trí lưu kho` (`dieu-phoi/zones`)<br>• **`lkh01`** → `Kế hoạch & Sản xuất` → `Lệnh sản xuất` (`lenh-san-xuat/create`) | • Lọc đa chiều Nguồn/Đích/Lô + Xuất Excel CSV UTF-8 BOM.<br>• 3 chế độ xem Tổng quan / Sơ đồ ô kệ / Bảng; chặn khóa vị trí đang có hàng tồn.<br>• Wizard 4 bước: gắn 1-1 Xưởng chuyên trách, quét BOM giữ chỗ khả dụng (BR-06), cho phép `Lưu bản nháp` khi thiếu NVL. |
| **2. Lý Hán Huy** | • **UC-04:** Báo cáo xuất nhập tồn<br>• **UC-05:** Quản lý thông tin sản phẩm<br>• **UC-06:** Phân bổ số lượng FEFO | • **`qlk01`** → `Báo cáo` → `Báo cáo giao dịch xuất nhập` (`bao-cao/xuat-nhap`)<br>• **`qlk01`** → `Hàng hóa` → `Danh mục sản phẩm & NVL` (`products/index`)<br>• **`qlk01`** → `Kho vận` → `Phân bổ số lượng` (`phan-bo/create`) | • Tự tính lùi `Tồn cuối kỳ` & `Tồn đầu kỳ` chính xác từ `ton_kho` và `giao_dich_kho`.<br>• Form sản phẩm ẩn/hiện thông minh: `Thành phẩm` chỉ nhập Giá bán (ép `giaNhap=0`, khóa NCC); `NVL/Bao bì` chỉ nhập Giá nhập; `<select>` 24 nhóm hàng.<br>• Bấm **`Gợi ý tự động FEFO`** ưu tiên lô cận Date (`LO_NVL001_01`), giữ chỗ vào `soLuongGiuCho`. |
| **3. Thái Mai Kỳ Hướng** | • **UC-07:** Tra cứu thông tin theo lô<br>• **UC-08:** Lập kế hoạch sản xuất<br>• **UC-09:** Lập đề nghị mua NVL | • **`lkh01`** / **`qlk01`** → `Hàng hóa` → `Tra cứu thông tin theo lô` (`tra-cuu-lo/index`)<br>• **`lkh01`** → `Kế hoạch & Sản xuất` → `Kế hoạch sản xuất` (`ke-hoach-san-xuat/create`)<br>• **`lkh01`** → `Kế hoạch & Sản xuất` → `Đề nghị mua NVL` (`de-nghi-mua/create`) | • Bộ lọc 2 hàng gọn + cột `Hạn sử dụng` cảnh báo `Hết hạn` / `Cận hạn` (<=30 ngày).<br>• Gom nhiều đơn hàng `CHO_SAN_XUAT`, tự tổng hợp sản lượng theo SKU & xưởng 1-1.<br>• Công thức `Lượng mua = Nhu cầu SX + Min - Tồn khả dụng - Hàng đang về` + thêm NVL ngoài kế hoạch có giải trình. |
| **4. Cao Xuân Nguyên** | • **UC-10:** Tìm kiếm đơn yêu cầu nhập kho<br>• **UC-11:** Lập phiếu xuất kho<br>• **UC-12:** Đề xuất xử lý hàng lỗi hỏng | • **`qlk01`** → `Kho vận` → `Phiếu nhập kho` (`yeu-cau-nhap/index`)<br>• **`nvk01`** / **`qlk01`** → `Kho vận` → `Phiếu xuất kho` (`phieu-xuat/create`)<br>• **`qlk01`** → `Kiểm định & Xử lý` → `Đề xuất xử lý hàng lỗi` (`hang-loi/create`) | • Validate chặt điều kiện tìm kiếm & xuất CSV.<br>• Chọn chứng từ nguồn tự điền SKU/Kho/Lô FEFO; `XUAT_BAN_HANG` bắt buộc qua QA/QC mới được bấm **`Hoàn tất xuất kho`**.<br>• Chặn trả NCC đối với hàng khách trả về; `BGD` duyệt tự trừ tồn lỗi & ghi nhật ký. |
| **5. Ngô Đình Trí** | • **UC-13:** Tra cứu tiến độ KHSX<br>• **UC-14:** Lập phiếu nhập kho<br>• **UC-15:** Điều phối nhập kho & Lệnh NVK | • **`qlk01`** → `Kế hoạch & Sản xuất` → `Tra cứu tiến độ KHSX` (`tien-do-ke-hoach/index`)<br>• **`qlk01`** → `Kho vận` → `Phiếu nhập kho` (`yeu-cau-nhap/create`)<br>• **`qlk01`** → `Kho vận` → `Điều phối nhập kho` (`dieu-phoi/create`) & **`nvk01`** (`lenh-dieu-phoi/index`) | • Công thức `% = (SL đã thực hiện / SL kế hoạch) × 100`, xử lý an toàn `SL=0` không chia cho 0.<br>• Nhập kho bắt buộc qua QA/QC đạt chuẩn mới được điều phối vị trí.<br>• Thuật toán `SlottingPolicy` gợi ý ô kệ tối ưu; tách bạch quyền `QLK` (điều phối) vs `NVK` (`Nhận lệnh` & `Xác nhận nhập` idempotent). |
| **6. Lê Thảo Uyên** | • **UC-16:** Tra cứu báo cáo kiểm kê<br>• **UC-17:** Lập biên bản kiểm kê kho<br>• **UC-18:** Cập nhật chênh lệch kiểm kê | • **`qlk01`** → `Kiểm định & Xử lý` → `Kiểm kê & Chênh lệch kho` (`kiem-ke/index`)<br>• **`qlk01`** → `+ Lập biên bản kiểm kê` (`kiem-ke/create`)<br>• **`qlk01`** → `Xem` → `Cập nhật` (`kiem-ke/detail`) & **`bgd01`** (`Phê duyệt & Cân bằng kho`) | • Chặn ký tự đặc biệt/sai ngày; tách riêng luồng Lập phiếu (`create`) vs Cập nhật chênh lệch (`detail`).<br>• Chỉ cho phép **`Hủy phiếu`** khi chưa chốt (`CHO_BGD_DUYET`), chặn xóa biên bản `DA_DUYET`.<br>• Tính chính xác `SL chênh lệch`, `Thừa/Thiếu/Khớp`, `Giá trị chênh lệch`, `Chênh lệch ròng` (tổng đại số) và chỉ cân bằng `ton_kho` khi `BGD` duyệt. |

---

## 4. Lưu ý "Vùng an toàn" khi Demo & Cách khôi phục dữ liệu

### Các thao tác làm thay đổi số dư tồn kho & dữ liệu thật
1. **`Hoàn tất xuất kho`** (`phieu-xuat/complete`) → Trừ `ton_kho.soLuongThucTe` & `soLuongGiuCho`.
2. **`Lưu phiếu phân bổ`** (`phan-bo/create`) → Tăng `ton_kho.soLuongGiuCho`.
3. **`Xác nhận nhập`** (`lenh-dieu-phoi/receive`) / **`Hoàn tất nhập kho`** (`yeu-cau-nhap/complete`) → Tăng `ton_kho.soLuongThucTe`.
4. **`Phê duyệt & Cân bằng kho`** (`kiem-ke/approve` bằng `bgd01`) → Ghi đè `ton_kho.soLuongThucTe` bằng số kiểm kê thực tế.
5. **`Phê duyệt` đề xuất hàng lỗi** (`hang-loi/approve` bằng `bgd01`) → Trừ số lượng lỗi còn lại trong `hang_loi_hong`.

> **Mẹo khi tập demo nhiều lần:** Trong các lần tập thử kiểm kê hoặc điều phối, nếu không muốn làm thay đổi tồn kho gốc, có thể dừng ở bước **`Lưu biên bản kiểm kê`** / **`Tính chênh lệch`** hoặc bấm **`Hủy phiếu`** / **`Hủy lệnh`** trước khi bấm `BGD` phê duyệt hoặc `NVK` xác nhận nhập.

### Cách reset CSDL `marvel_wms` về trạng thái sạch ban đầu (chỉ 10 giây)
Sau khi tập demo xong, chỉ cần chạy 1 lệnh (hoặc import trong phpMyAdmin) từ file duy nhất [database/init_marvel_wms.sql](file:///c:/Users/admin/Desktop/PTUD/marvel-wms/database/init_marvel_wms.sql):

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 --default-character-set=utf8mb4 -e "DROP DATABASE IF EXISTS marvel_wms; CREATE DATABASE marvel_wms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 --default-character-set=utf8mb4 marvel_wms < database\init_marvel_wms.sql"
```
