-- Chạy sau 20261123_slotting_zones.sql; KHÔNG chạy lại schema/seed.
-- Chỉ tạo bảng lịch sử xác nhận nhập THỰC TẾ của điều phối (không chuyển đổi chứng từ BA).
USE `marvel_wms`;
CREATE TABLE IF NOT EXISTS `lich_su_thuc_nhap_dieu_phoi` (
 `maXacNhan` CHAR(32) NOT NULL,
 `maCTDieuPhoi` INT NOT NULL,
 `maLenhDieuPhoi` VARCHAR(30) NOT NULL,
 `soLuong` DECIMAL(15,3) NOT NULL,
 `maNhanVien` VARCHAR(20) NOT NULL,
 `maGiaoDich` BIGINT NULL,
 `thoiDiem` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (`maXacNhan`),
 KEY `idx_lsn_ct` (`maCTDieuPhoi`),
 KEY `idx_lsn_lenh` (`maLenhDieuPhoi`),
 CONSTRAINT `chk_lsn_qty` CHECK (`soLuong` > 0),
 CONSTRAINT `fk_lsn_ct` FOREIGN KEY (`maCTDieuPhoi`) REFERENCES `chi_tiet_lenh_dieu_phoi`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT `fk_lsn_lenh` FOREIGN KEY (`maLenhDieuPhoi`) REFERENCES `lenh_dieu_phoi_kho`(`maLenhDieuPhoi`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT `fk_lsn_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien`(`maNhanVien`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT `fk_lsn_gd` FOREIGN KEY (`maGiaoDich`) REFERENCES `giao_dich_kho`(`maGiaoDich`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
