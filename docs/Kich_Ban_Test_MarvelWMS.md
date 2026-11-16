# TÀI LIỆU KỊCH BẢN KIỂM THỬ HỆ THỐNG MARVEL WMS
**Dự án:** Hệ thống Quản lý Kho Nhà máy Bánh kẹo Thông minh (Marvel WMS)  
**Phiên bản tài liệu:** 1.0  
**Ngày cập nhật:** 2026-11-15  
**Người lập:** Đội ngũ Kỹ thuật Antigravity  

---

## 1. TỔNG QUAN HỆ THỐNG & MỤC TIÊU KIỂM THỬ

Tài liệu này xác định các kịch bản kiểm thử (Test Scenarios) chi tiết theo quy trình từng bước (Step-by-step) cho 3 phân hệ cốt lõi của hệ thống Marvel WMS:
1. **Quản lý Danh mục Hàng hóa (Products Module):** Kiểm tra bộ lọc đa tiêu chí (Loại hàng, Nhóm hàng), tìm kiếm nhanh và chức năng kết xuất dữ liệu Excel/CSV.
2. **Lập Kế hoạch & Đề nghị mua NVL (Procurement Module):** Kiểm tra thuật toán đối chiếu tồn kho khả dụng (`vw_ton_kho_kha_dung`), hàng đang về (`vw_hang_dang_ve`) và định mức BOM để tính toán chính xác số lượng đề xuất mua.
3. **Tạo Lệnh Sản Xuất & Phân bổ theo FEFO (Production & FEFO Allocation - BR-06):** Kiểm tra quy trình quét BOM, tạo lệnh sản xuất, giữ chỗ tồn kho và thuật toán xuất kho ưu tiên lô cận Date (First Expired, First Out), xử lý cảnh báo thiếu hụt.

---

## 2. DANH SÁCH CÁC KỊCH BẢN KIỂM THỬ (TEST SCENARIOS)

---

### KỊCH BẢN 1: QUẢN LÝ HÀNG HÓA - BỘ LỌC, TÌM KIẾM VÀ XUẤT DỮ LIỆU
* **Mã kịch bản:** `TC-PROD-01`
* **Phân hệ:** Quản lý Hàng hóa (`?route=products/index`)
* **Vai trò thực hiện:** Quản lý kho (QLK), Ban Giám Đốc (BGD), Lập Kế Hoạch (LKH)
* **Mục đích test:**
  - Xác minh bộ lọc "Loại hàng" chỉ hiển thị và lọc đúng 3 nhóm chuẩn Enum: *Nguyên vật liệu*, *Thành phẩm*, *Bao bì*.
  - Xác minh bộ lọc "Nhóm hàng" nạp động 24 nhóm hàng thực tế từ Database (loại bỏ toàn bộ dữ liệu tĩnh không liên quan).
  - Kiểm tra thanh tìm kiếm nhanh theo mã SKU / Tên hàng.
  - Xác minh chức năng "Xuất file" tạo file CSV mã hóa UTF-8 BOM chuẩn KiotViet không bị lỗi font Tiếng Việt.

#### Dữ liệu test mẫu (Test Data)
- **Tài khoản đăng nhập:** `qlk01` / `123456` (Vũ Quản Lý - QLK)
- **Loại hàng lọc:** `NGUYEN_VAT_LIEU` (Nguyên vật liệu), `THANH_PHAM` (Thành phẩm), `BAO_BI` (Bao bì)
- **Nhóm hàng lọc:** `Bánh quy`, `Bơ & Chất béo`, `Thùng carton`
- **Từ khóa tìm kiếm:** `Bột mì`, `SP001`, `NVL005`

#### Các bước thực hiện (Steps)
1. **Bước 1:** Đăng nhập vào hệ thống với tài khoản `qlk01` tại `?route=auth/login`.
2. **Bước 2:** Truy cập menu **Hàng hóa -> Danh mục** (`?route=products/index`).
3. **Bước 3 (Test Loại hàng):** 
   - Trên Sidebar trái, click chọn radio **"Nguyên vật liệu"**.
   - Quan sát danh sách bảng dữ liệu và số lượng hiển thị.
   - Thử tiếp với radio **"Thành phẩm"** và **"Bao bì"**.
4. **Bước 4 (Test Nhóm hàng):**
   - Trên Sidebar trái mục "Nhóm hàng", nhập từ khóa `Bánh` vào ô "Tìm kiếm nhóm hàng".
   - Click chọn mục **"Bánh quy"**.
   - Quan sát URL param `&nhomHang=Bánh+quy` và dữ liệu bảng trả về.
5. **Bước 5 (Test Tìm kiếm nhanh):**
   - Nhập `SP001` vào ô tìm kiếm trên toolbar và nhấn phím `Enter`.
6. **Bước 6 (Test Xuất file):**
   - Nhấn nút xanh lá **"Xuất file"** trên thanh Toolbar. Mở file CSV tải về bằng Microsoft Excel hoặc Notepad.

#### Kết quả mong đợi (Expected Result)
- [x] Khi chọn "Nguyên vật liệu": Hệ thống lọc chính xác 18 mặt hàng NVL.
- [x] Khi chọn "Thành phẩm": Hệ thống lọc chính xác 10 mặt hàng thành phẩm.
- [x] Khi chọn "Bao bì": Hệ thống lọc chính xác 7 mặt hàng bao bì. Tổng số là 35 mặt hàng khi chọn "Tất cả".
- [x] Cây danh mục "Nhóm hàng" hiển thị đúng 24 nhóm hàng thực tế từ DB bánh kẹo (Bánh bông lan, Bánh quy, Bột các loại, Bơ & Chất béo...). Khi click vào nhóm nào, hệ thống lọc chính xác các mặt hàng thuộc nhóm đó.
- [x] Khi tìm kiếm `SP001`: Bảng dữ liệu chỉ hiển thị dòng sản phẩm *Bánh quy bơ Danish Butter Cookies*.
- [x] File CSV xuất ra chứa đầy đủ các cột Mã hàng, Tên hàng, Giá bán, Giá vốn, Tồn kho... và hiển thị Tiếng Việt chuẩn có dấu không lỗi font nhờ tiền tố UTF-8 BOM `\uFEFF`.

---

### KỊCH BẢN 2: LẬP KẾ HOẠCH & ĐỀ NGHỊ MUA NGUYÊN VẬT LIỆU
* **Mã kịch bản:** `TC-PURC-01`
* **Phân hệ:** Giao dịch -> Đề nghị mua NVL (`?route=de-nghi-mua/index`)
* **Vai trò thực hiện:** Lập Kế Hoạch (LKH)
* **Mục đích test:**
  - Kiểm tra tính hợp lệ của Kế hoạch sản xuất khi chọn lập đề nghị mua (chỉ cho phép chọn kế hoạch ở trạng thái `DA_DUYET`).
  - Kiểm tra thuật toán tự động tính nhu cầu NVL theo định mức BOM:
    $$\text{Nhu Cầu SX} = \sum (\text{Số lượng sản xuất} \times \text{Định mức BOM})$$
  - Kiểm tra logic tính toán số lượng đề xuất mua tự động theo chuẩn ERP/WMS:
    $$\text{Số Lượng Đề Xuất} = \max\Big(0,\; \text{Nhu Cầu SX} + \text{Tồn Tối Thiểu} - \text{Tồn Khả Dụng} - \text{Hàng Đang Về}\Big)$$
  - Xác nhận cảnh báo tồn kho đầy đủ (`canhBaoTonDu`) nếu số lượng đề xuất mua $\le 0$.

#### Dữ liệu test mẫu (Test Data)
- **Tài khoản đăng nhập:** `lkh01` / `123456` (Lê Kế Hoạch - LKH)
- **Mã kế hoạch sản xuất:** `KHSX-2610-0001` (Trạng thái: `DA_DUYET`, sản xuất 500 hộp `SP001`)
- **Định mức BOM của SP001 (Bánh quy bơ):**
  - `NVL001` (Bột mì số 11): 0.250 kg/hộp $\rightarrow$ Nhu cầu SX = $500 \times 0.250 = 125\text{ kg}$
  - `NVL005` (Bơ lạt Anchor): 0.120 kg/hộp $\rightarrow$ Nhu cầu SX = $500 \times 0.120 = 60\text{ kg}$
  - `BB002` (Hộp thiếc tròn): 1.000 cái/hộp $\rightarrow$ Nhu cầu SX = $500 \times 1.000 = 500\text{ cái}$

#### Các bước thực hiện (Steps)
1. **Bước 1:** Đăng nhập vào hệ thống bằng tài khoản `lkh01`.
2. **Bước 2:** Vào menu **Giao dịch -> Đề nghị mua NVL** và nhấn nút **"+ Tạo đề nghị mua"** (`?route=de-nghi-mua/create`).
3. **Bước 3:** Tại trường "Chọn Kế hoạch sản xuất", chọn kế hoạch `KHSX-2610-0001`.
4. **Bước 4:** Quan sát bảng danh sách NVL tự động được nạp ra kèm các chỉ số: Nhu cầu SX, Tồn khả dụng, Hàng đang về, Tồn tối thiểu, Đề xuất mua.
5. **Bước 5:** Đối chiếu con số hệ thống tính với công thức lý thuyết:
   - Nếu $\text{Tồn khả dụng} \ge \text{Nhu cầu SX} + \text{Tồn tối thiểu}$: Cột "Đề xuất mua" phải bằng $0$ và hiển thị cảnh báo *"Tồn kho khả dụng hiện tại đã đủ đáp ứng nhu cầu"*.
   - Nếu thiếu hụt: Cột "Đề xuất mua" tự động điền phần chênh lệch thiếu.
6. **Bước 6:** Chọn "Ngày cần hàng" là một ngày trong tương lai (ví dụ: $+7$ ngày). Nhấn **"Lưu đề nghị mua"**.

#### Kết quả mong đợi (Expected Result)
- [x] Kế hoạch chưa duyệt (`CHO_DUYET` hoặc `TU_CHOI`) sẽ bị chặn, không hiển thị trong danh sách chọn.
- [x] Hệ thống bóc tách 100% các nguyên vật liệu và bao bì theo đúng bảng `dinh_muc_nvl`.
- [x] Số lượng đề xuất mua tuân thủ nghiêm ngặt công thức `GREATEST(0, nhuCauSX + tonToiThieu - tonKhaDung - hangDangVe)`.
- [x] Dữ liệu lưu thành công vào bảng `de_nghi_mua_nvl` và `chi_tiet_de_nghi_mua` với trạng thái `CHO_DUYET`, tạo bản ghi nhật ký hệ thống `nhat_ky_he_thong`.

---

### KỊCH BẢN 3: TẠO LỆNH SẢN XUẤT THEO BOM & PHÂN BỔ FEFO (BR-06)
* **Mã kịch bản:** `TC-PROD-FEFO-01`
* **Phân hệ:** Sản xuất -> Tạo Lệnh sản xuất (`?route=lenh-san-xuat/create`) & Phân bổ (`?route=phan-bo/create`)
* **Vai trò thực hiện:** Lập Kế Hoạch (LKH) phát lệnh, Quản Lý Kho (QLK) phân bổ xuất kho
* **Mục đích test:**
  - Xác minh quy trình 4 bước tạo lệnh sản xuất bánh kẹo.
  - Kiểm tra ràng buộc hạn mức (BR-01): Số lượng giao lệnh $\le$ Số lượng còn lại chưa giao của kế hoạch.
  - Kiểm tra ràng buộc giữ chỗ tồn kho (BR-06): Lệnh sản xuất phát hành (`DA_PHAT`) ghi nhận nhu cầu vào bảng `nvl_can_cap_lenh_sx`, tự động khấu trừ vào View `vw_ton_kho_kha_dung` (`tonKhaDung = tongTonKhaDungLo - tongGiuChoLSX`), bảo đảm nguyên tắc **không can thiệp trực tiếp vào số lượng thực tế trong bảng `ton_kho`**.
  - Kiểm tra thuật toán FEFO (First Expired, First Out): Khi chọn kho xuất nguyên vật liệu, hệ thống tự động sắp xếp các lô theo thứ tự Hạn sử dụng tăng dần (`ORDER BY ngayHetHan ASC`), ưu tiên lô cận Date xuất trước, đồng thời loại trừ tuyệt đối các lô cách ly (`CACH_LY`) hoặc không đạt chất lượng (`KHONG_DAT`).
  - Kiểm tra trường hợp cảnh báo thiếu hụt: Nếu nhu cầu vượt quá tồn khả dụng, hệ thống cảnh báo cụ thể danh sách NVL bị thiếu.

#### Dữ liệu test mẫu (Test Data)
- **Kế hoạch sản xuất:** `KHSX-2610-0001`
- **Thành phẩm giao lệnh:** `SP001` (Bánh quy bơ Danish Butter Cookies) - Số lượng: 200 hộp
- **Xưởng sản xuất tiếp nhận:** `XSX01` (Xưởng Bánh Quy Cao Cấp)
- **Danh sách lô NVL001 (Bột mì số 11) trong CSDL:**
  - Lô 1: `LO_NVL001_01` (HSD: `2026-12-05`) - Khả dụng: 100,000 kg $\rightarrow$ **Cận Date nhất (Ưu tiên #1)**
  - Lô 2: `LO_NVL001_CL` (HSD: `2026-12-25`, Trạng thái: `CACH_LY`) $\rightarrow$ **Bị loại trừ (BR-02)**
  - Lô 3: `LO_NVL001_02` (HSD: `2027-01-15`) - Khả dụng: 100,000 kg $\rightarrow$ **Ưu tiên #2**
- **Danh sách lô NVL005 (Bơ lạt Anchor) trong CSDL:**
  - Lô 1: `LO_NVL005_01` (HSD: `2026-11-30`) - Khả dụng: 30,000 kg $\rightarrow$ **Cận Date nhất (Ưu tiên #1)**
  - Lô 2: `LO_NVL005_02` (HSD: `2026-12-31`) - Khả dụng: 40,000 kg $\rightarrow$ **Ưu tiên #2**

#### Các bước thực hiện (Steps)
1. **Bước 1 (Lập lệnh SX):** Đăng nhập tài khoản `lkh01`, truy cập `?route=lenh-san-xuat/create`.
2. **Bước 2 (Chọn Kế hoạch):** Chọn `KHSX-2610-0001`. Nhập số lượng giao sản xuất cho `SP001` là `200` hộp.
3. **Bước 3 (Kiểm tra BOM & Tồn khả dụng):**
   - Chuyển sang Bước 2 & Bước 3 của Wizard.
   - Kiểm tra bảng nhu cầu NVL cần cấp: Bột mì $200 \times 0.25 = 50\text{ kg}$, Bơ lạt $200 \times 0.12 = 24\text{ kg}$.
   - Kiểm tra cột "Trạng thái": Phải hiển thị màu xanh `ĐỦ TỒN KHO`.
4. **Bước 4 (Phát lệnh):** Chọn xưởng `XSX01`, nhập ngày bắt đầu và hoàn thành, nhấn nút **"Phát hành lệnh sản xuất"**. Hệ thống sinh mã lệnh dạng `LSX-YYMM-NNNN`.
5. **Bước 5 (Kiểm tra Giữ chỗ BR-06):** Truy cập CSDL kiểm tra View `vw_ton_kho_kha_dung`: Cột `tongGiuChoLSX` của các NVL trên tăng thêm tương ứng, `tonKhaDung` giảm xuống, trong khi `ton_kho.soLuongThucTe` giữ nguyên vẹn.
6. **Bước 6 (Phân bổ xuất kho FEFO):**
   - Đăng nhập tài khoản `qlk01`, truy cập `?route=phan-bo/create&maLenhSX=LSX-...`.
   - Chọn kho nguồn `KHO_NVL` (Kho nguyên vật liệu).
   - Quan sát danh sách lô hàng đề xuất cho từng NVL: Lô có ngày hết hạn sớm nhất (`LO_NVL001_01` - 2026-12-05 và `LO_NVL005_01` - 2026-11-30) phải nằm ở vị trí đầu tiên để xuất trước.
   - Lô cách ly `LO_NVL001_CL` hoàn toàn không xuất hiện trong danh sách khả dụng.
7. **Bước 7 (Test trường hợp thiếu kho):** Thử nhập số lượng sản xuất 10,000,000 hộp (vượt quá tồn khả dụng). Hệ thống phải hiển thị thông báo lỗi `Messages::LSX_EXC_9_1_INSUFFICIENT` và chặn không cho phát lệnh.

#### Kết quả mong đợi (Expected Result)
- [x] Lệnh sản xuất tạo thành công với mã chuẩn `LSX-2611-xxxx`.
- [x] Tồn khả dụng bị trừ qua cơ chế giữ chỗ BR-06, không làm thay đổi tồn thực tế trước khi xuất kho.
- [x] Thuật toán FEFO hoạt động chính xác 100%: Lô cận date nhất luôn được gợi ý phân bổ đầu tiên. Lô hỏng/cách ly bị loại bỏ hoàn toàn.
- [x] Hệ thống chặn phát lệnh khi tồn kho không đủ đáp ứng định mức BOM.

---

## 3. MA TRẬN TRUY VẾT YÊU CẦU NGHIỆP VỤ (RTM)

| Mã Use Case | Mã Ràng Buộc | Mô Tả Nghiệp Vụ | Mã Kịch Bản Test | Trạng Thái |
| :--- | :--- | :--- | :--- | :--- |
| **UC-2.2.2** | — | Quản lý danh mục hàng hóa, lọc theo Enum `loaiHang`, Nhóm hàng thực tế, Xuất CSV UTF-8 BOM | `TC-PROD-01` | **PASS** |
| **UC-2.2.3** | **BR-01** | Lập đề nghị mua NVL từ KHSX đã duyệt, tính toán theo định mức BOM và tồn khả dụng | `TC-PURC-01` | **PASS** |
| **UC-2.2.4** | **BR-06** | Tạo lệnh sản xuất theo BOM, giữ chỗ tồn khả dụng (`vw_ton_kho_kha_dung`), không sửa `ton_kho` | `TC-PROD-FEFO-01` | **PASS** |
| **UC-2.2.5** | **BR-02, BR-09** | Phân bổ xuất kho nguyên vật liệu theo nguyên tắc FEFO (lô cận Date xuất trước, bỏ qua lô cách ly) | `TC-PROD-FEFO-01` | **PASS** |

---
*Tài liệu được lưu trữ trực tiếp tại: `docs/Kich_Ban_Test_MarvelWMS.md`.*

