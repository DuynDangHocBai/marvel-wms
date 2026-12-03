-- Marvel WMS - Bổ sung quy hoạch kệ/ô cho CSDL đang hoạt động.
-- Sao lưu CSDL trước khi chạy. Có thể chạy lại nếu một số thành phần đã tồn tại.
-- KHÔNG reset bảng dữ liệu và KHÔNG tự gán SKU cho kệ có hàng đang tồn.
USE `marvel_wms`;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
     AND TABLE_NAME='vi_tri_luu_kho' AND COLUMN_NAME='maSKUUuTien')=0,
  'ALTER TABLE vi_tri_luu_kho ADD COLUMN maSKUUuTien VARCHAR(30) NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
     AND TABLE_NAME='vi_tri_luu_kho' AND COLUMN_NAME='khuVucFEFO')=0,
  "ALTER TABLE vi_tri_luu_kho ADD COLUMN khuVucFEFO ENUM('CU_UU_TIEN_XUAT','MOI_DU_TRU','LINH_HOAT','CACH_LY') NOT NULL DEFAULT 'LINH_HOAT'",
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
     AND TABLE_NAME='vi_tri_luu_kho' AND COLUMN_NAME='ghiChuViTri')=0,
  'ALTER TABLE vi_tri_luu_kho ADD COLUMN ghiChuViTri VARCHAR(255) NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS quy_hoach_ke (
  maKho VARCHAR(20) NOT NULL,
  maKe VARCHAR(20) NOT NULL,
  tenKe VARCHAR(150) NOT NULL,
  maSKUUuTien VARCHAR(30) NULL,
  nhomHangUuTien VARCHAR(255) NULL,
  vaiTroKe ENUM('XUAT_TRUOC','DU_TRU','LINH_HOAT','CACH_LY') NOT NULL DEFAULT 'LINH_HOAT',
  moTa VARCHAR(255) NULL,
  trangThai ENUM('HOAT_DONG','KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (maKho,maKe),
  CONSTRAINT fk_qhk_kho FOREIGN KEY (maKho) REFERENCES kho(maKho) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mỗi kệ có một bản ghi; KHÔNG tự động đổi SKU/kệ đang được dùng.
INSERT IGNORE INTO quy_hoach_ke (maKho,maKe,tenKe,vaiTroKe,moTa)
SELECT DISTINCT maKho,maKe,CONCAT('Kệ ',maKe,' - Chờ quy hoạch'),'LINH_HOAT',
 'QLK cần kiểm tra tồn thực tế và chỉ định chức năng kệ'
FROM vi_tri_luu_kho WHERE maKe IS NOT NULL AND maKe<>'';
