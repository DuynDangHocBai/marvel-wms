# 🏭 MARVEL WMS - HỆ THỐNG QUẢN LÝ KHO NHÀ MÁY BÁNH KẸO THÔNG MINH
> **Enterprise Warehouse Management Core · Marvel Sweet Factory**  
> Dự án môn học Phát Triển Ứng Dụng (PTUD) - Đồ án Quản lý Kho Bánh Kẹo theo chuẩn ERP/WMS.

---

## 📌 PHẦN 1: THÔNG TIN & TIẾN ĐỘ DỰ ÁN (PROJECT STATUS)

### 1.1. Giới thiệu tổng quan & Công nghệ sử dụng (Tech Stack)
**Marvel WMS** là giải pháp phần mềm quản lý kho thông minh chuyên biệt cho nhà máy sản xuất bánh kẹo quy mô công nghiệp. Hệ thống bao quát toàn bộ vòng đời lưu kho: từ Quản lý danh mục hàng hóa, Định mức kỹ thuật (BOM), Điều phối vị trí kệ kho (Aisle/Rack/Shelf), Lập kế hoạch & lệnh sản xuất giữ chỗ tồn kho (BR-06), Phân bổ xuất kho theo nguyên tắc **FEFO (First Expired, First Out)**, đến Kiểm kê và xử lý hàng lỗi hỏng.

* **Kiến trúc phần mềm:** Mô hình MVC thuần (Pure PHP MVC) chặt chẽ, không phụ thuộc framework cồng kềnh, tối ưu hiệu năng tối đa.
* **Ngôn ngữ Backend:** PHP 8.2+ (Xử lý hướng đối tượng OOP, Strict Typing, Router Whitelist bảo mật, CSRF Protection, Session Timeout).
* **Cơ sở dữ liệu:** MySQL 8.0 / MariaDB InnoDB (47 bảng dữ liệu chuẩn hóa 3NF, 03 Database Views thông minh tính tồn khả dụng tự động, hỗ trợ Transaction ACID và khóa dòng `FOR UPDATE`).
* **Giao diện Frontend:** HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, Font Roboto/Inter. Thiết kế theo phong cách **ERP KiotViet High-Density** (gọn gàng, độ tập trung dữ liệu cao, bố cục Card viền mỏng mượt mà, tối ưu cho thao tác nghiệp vụ kho).

---

### 1.2. Bảng tổng hợp tiến độ các chức năng lõi

Dưới đây là hiện trạng thực tế của 6 chức năng cốt lõi trong hệ thống:

| STT | Tên chức năng nghiệp vụ | Use Case / Phân hệ | Trạng thái hiện tại | Phân công & Ghi chú |
| :---: | :--- | :---: | :---: | :--- |
| **1** | **Quản lý danh mục hàng hóa** | `UC-2.2.2` (`products`) | ![Done](https://img.shields.io/badge/Status-Hoàn_thành-success?style=flat-square) | **Đã hoàn thiện 100%:** Lọc 3 loại hàng Enum, 24 nhóm hàng động từ DB, tìm kiếm nhanh, xuất CSV UTF-8 BOM, Thêm/Sửa/Chi tiết/Ngừng KD. |
| **2** | **Điều phối nhập kho** | `UC-2.5.3` (`dieu-phoi`) | ![Done](https://img.shields.io/badge/Status-Hoàn_thành-success?style=flat-square) | **Đã hoàn thiện 100%:** Tra cứu yêu cầu nhập kho, điều phối vị trí lưu trữ kệ hàng 3 chiều (Dãy - Kệ - Tầng - Ô), xác nhận lệnh. |
| **3** | **Tạo lệnh sản xuất theo BOM** | `UC-2.2.4` (`lenh-san-xuat`) | ![Done](https://img.shields.io/badge/Status-Hoàn_thành-success?style=flat-square) | **Đã hoàn thiện 100%:** Wizard 4 bước, bóc tách BOM 7 NVL của SP001, cơ chế giữ chỗ tồn kho khả dụng qua View (BR-06), gợi ý xuất kho FEFO. |
| **4** | **Cập nhật chênh lệch kiểm kê** | `UC-2.6.3` (`kiem-ke`) | ![Done](https://img.shields.io/badge/Status-Hoàn_thành-success?style=flat-square) | **Đã hoàn thiện:** Màn hình tra cứu đợt kiểm kê, đối chiếu số liệu sổ sách vs thực tế kiểm đếm, tự động tính giá trị thừa/thiếu và lưu biên bản. |
| **5** | **Lập kế hoạch sản xuất** | `ke-hoach-san-xuat` | ![In Progress](https://img.shields.io/badge/Status-Đang_phát_triển-warning?style=flat-square) | **Task nhóm 1:** Đã có Controller & View mẫu KiotViet (index, create, detail); cần hoàn thiện quy trình duyệt (`CHO_DUYET` $\rightarrow$ `DA_DUYET`). |
| **6** | **Lập phiếu xuất kho chính thức** | `phieu-xuat` | ![Done](https://img.shields.io/badge/Status-Hoàn_thành-success?style=flat-square) | **Cao Xuân Nguyên:** NVK chọn lệnh điều phối xuất (phiếu phân bổ), nhập SL thực xuất (≤ cần xuất, ≤ tồn), kiểm tra rồi lưu; trừ `soLuongThucTe`, giải phóng `soLuongGiuCho`, ghi `giao_dich_kho`. Kèm **Tìm kiếm đơn yêu cầu nhập kho** (`yeu-cau-nhap`, QLK). Dữ liệu demo: `database/seed_nguyen_demo.sql`. |
| **7** | **Khởi tạo đợt kiểm kê mới** | `kiem-ke/create` | ![Pending](https://img.shields.io/badge/Status-Cần_xây_dựng-red?style=flat-square) | **Task nhóm 3:** Form tạo mới đợt kiểm kê: chọn kho, chụp nhanh Snapshot tồn kho sổ sách đẩy vào `chi_tiet_kiem_ke` để công nhân đi kiểm. |

---

### 1.3. Tài khoản thử nghiệm (DEV Accounts)
Mật khẩu mặc định cho toàn bộ tài khoản thử nghiệm: **`123456`**

* **`lkh01`** (Lê Kế Hoạch - Vai trò **LKH**): Lập kế hoạch sản xuất, Tạo lệnh sản xuất, Lập đề nghị mua NVL.
* **`qlk01`** (Vũ Quản Lý - Vai trò **QLK**): Quản lý hàng hóa, Phân bổ số lượng FEFO, Điều phối nhập kho, Cập nhật kiểm kê.
* **`nvk01`** (Ngô Đình Trí - Vai trò **NVK**): Nhân viên kho tiếp nhận lệnh và xác nhận điều phối kệ.
* **`qc01`** (Mai Kiểm Phẩm - Vai trò **QC**): Kiểm tra chất lượng lô hàng, đánh giá đạt chuẩn/cách ly.
* **`bgd01`** (Trần Giám Đốc - Vai trò **BGD**): Ban Giám Đốc phê duyệt kế hoạch, đề nghị mua và kiểm kê hạn mức cao.
* **`qtv01`** (Admin Quản Trị - Vai trò **QTV**): Quản lý tài khoản và xem nhật ký hệ thống.

---

### 1.4. Tài liệu & Script kiểm thử tự động
* 📄 **Tài liệu Kịch bản kiểm thử chi tiết:** [`docs/Kich_Ban_Test_MarvelWMS.md`](docs/Kich_Ban_Test_MarvelWMS.md)
* 🧪 **Script Kiểm thử tự động Logic BOM & FEFO (Unit Test):**  
  👉 Truy cập qua trình duyệt: **`http://localhost/marvel-wms/public/test_fefo_logic.php`**

---

## 🚀 PHẦN 2: QUY ĐỊNH LÀM VIỆC NHÓM TRÊN GITHUB (CONTRIBUTION GUIDELINES)

Để đảm bảo source code của dự án luôn sạch sẽ, ổn định, tránh xung đột (conflict) và code đè lên nhau, **tất cả thành viên trong nhóm bắt buộc phải tuân thủ nghiêm ngặt** quy trình làm việc chuẩn sau đây:

```
[Main mới nhất] ──(pull)──> [Tạo Branch riêng] ──(Code & Test)──> [Commit & Push] ──> [Tạo Pull Request] ──(Leader Review)──> [Merge vào Main]
```

---

### Bước 1: Lấy project về máy (Chỉ làm 1 lần đầu tiên)
Mở **Terminal trong VS Code** hoặc **Git Bash** tại thư mục muốn lưu dự án (ví dụ `C:\xampp\htdocs\`) rồi chạy:

```bash
# 1. Clone repository về máy
git clone <link-repo-marvel-wms>

# 2. Di chuyển vào thư mục dự án
cd marvel-wms
```
> ⚠️ **Lưu ý đặc biệt:** Bắt buộc dùng lệnh `git clone`, tuyệt đối **KHÔNG** tải file ZIP về máy để làm việc vì sẽ mất toàn bộ lịch sử Git và không thể push code.

---

### Bước 2: Trước khi bắt đầu làm task mới
Mỗi khi bắt đầu làm một tính năng hoặc sửa lỗi, luôn đảm bảo bạn đang đứng trên nhánh `main` và lấy code mới nhất về trước khi tách nhánh:

```bash
# 1. Chuyển về nhánh main
git switch main

# 2. Cập nhật code mới nhất từ GitHub về máy
git pull origin main

# 3. Tạo và chuyển ngay sang một nhánh riêng để làm task
# Quy ước đặt tên: feature/ten-chuc-nang hoặc fix/ten-loi
git switch -c feature/ten-task
```

*Ví dụ thực tế:*
- Làm chức năng Lập kế hoạch sản xuất: `git switch -c feature/lap-ke-hoach-sx`
- Làm chức năng Lập phiếu xuất kho: `git switch -c feature/lap-phieu-xuat-kho`
- Làm chức năng Khởi tạo kiểm kê: `git switch -c feature/tao-dot-kiem-ke`

---

### Bước 3: Sau khi code và kiểm thử xong
Sau khi đã viết code xong và kiểm tra chạy tốt trên localhost, chạy lần lượt các lệnh sau:

```bash
# 1. Kiểm tra danh sách các file đã thay đổi hoặc tạo mới
git status

# 2. Đưa toàn bộ thay đổi vào hàng đợi chuẩn bị commit
git add .

# 3. Commit code với thông điệp rõ ràng theo chuẩn Conventional Commits
git commit -m "feat: mô tả ngắn gọn công việc đã làm"

# 4. Đẩy nhánh của bạn lên GitHub (chỉ cần thêm -u ở lần push đầu tiên của nhánh)
git push -u origin feature/ten-task
```
> 💡 **Mẹo viết commit message:**
> - Thêm tính năng mới: `git commit -m "feat: xay dung giao dien va logic lap ke hoach san xuat"`
> - Sửa lỗi giao diện/logic: `git commit -m "fix: sua loi khong hien thi danh sach xuong san xuat"`
> - Cập nhật tài liệu: `git commit -m "docs: bo sung kich ban test xuat kho"`

---

### Bước 4: Tạo Pull Request (PR) để Review code
1. Truy cập vào trang GitHub của Repository dự án.
2. Bạn sẽ thấy thông báo màu vàng gợi ý: **"Compare & pull request"** cho nhánh bạn vừa push $\rightarrow$ Click vào đó.
3. Kiểm tra xem nhánh đích có đúng là `base: main` $\leftarrow$ `compare: feature/ten-task` hay không.
4. Điền tiêu đề và mô tả ngắn gọn các phần đã làm trong PR.
5. Nhấn **"Create pull request"**.
6. **Gửi link Pull Request cho Leader hoặc đồng đội review**. Khi Leader kiểm tra đạt yêu cầu thì mới tiến hành Merge code vào nhánh `main`.

---

### ⛔ Bước 5: 7 Quy tắc vàng của Team (Tuyệt đối tuân thủ)

1. ❌ **KHÔNG code hoặc push trực tiếp lên nhánh `main`**: Nhánh `main` là nhánh sản phẩm chính, chỉ được cập nhật thông qua Pull Request đã qua kiểm duyệt.
2. 🌿 **Mỗi task phải làm trên một branch riêng**: Không gộp nhiều chức năng không liên quan vào cùng một branch.
3. 🔄 **Luôn `git pull origin main` trước khi tạo branch mới**: Đảm bảo bạn luôn xuất phát từ mã nguồn mới nhất của dự án.
4. 📝 **Commit message phải rõ ràng**: Tuyệt đối không commit chung chung như *"update"*, *"fix"*, *"abc"*. Hãy ghi rõ chức năng bạn vừa làm.
5. 🛡️ **Không tự ý merge PR của chính mình**: Phải có sự kiểm tra, review chéo của Leader hoặc thành viên khác để tránh lỗi phát sinh.
6. 🚫 **Không dùng lệnh nguy hiểm**: Nếu gặp xung đột code (conflict) hoặc lỗi Git, hãy trao đổi ngay với nhóm để cùng giải quyết, tuyệt đối **KHÔNG dùng `git push -f` (force push)** làm mất code của thành viên khác.
7. 🔁 **Thuộc lòng luồng làm việc chuẩn:**
   $$\textbf{Pull main} \longrightarrow \textbf{Tạo branch} \longrightarrow \textbf{Code \& Test} \longrightarrow \textbf{Commit} \longrightarrow \textbf{Push} \longrightarrow \textbf{Pull Request} \longrightarrow \textbf{Review} \longrightarrow \textbf{Merge}$$

---
*Chúc cả team phối hợp hiệu quả và hoàn thành xuất sắc đồ án Marvel WMS!* 🚀
