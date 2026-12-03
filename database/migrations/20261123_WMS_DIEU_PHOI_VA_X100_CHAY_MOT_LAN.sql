-- Marvel WMS: Cài đặt quy hoạch kệ/ô, lịch sử thực nhập, dữ liệu demo x100.
-- CHỈ CHẠY SAU BACKUP. KHÔNG CHẠY TRÊN CSDL KHO THẬT.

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


-- ============ PHẦN 3: DỮ LIỆU MÔ PHỎNG x100 (KHÔNG PHẢI HÀNG THẬT) ============
-- Chỉ áp dụng 1 lần nhờ dấu wms_test_data_scale_runs. Bắt buộc backup trước khi chạy.
-- Các lô cách ly, chưa đạt QC hoặc đã hết hạn KHÔNG được nhân 100.
-- KHÔNG nhân các phiếu nhập, lệnh sản xuất, phân bổ hoặc giao dịch lịch sử.

CREATE TABLE IF NOT EXISTS `wms_test_data_scale_runs` (
    `maDot` VARCHAR(80) NOT NULL PRIMARY KEY,
    `heSo` INT NOT NULL,
    `thoiDiem` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ghiChu` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `wms_test_x100_snapshot_ton_kho` (
    `maDot` VARCHAR(80) NOT NULL, `idTonKho` INT NOT NULL,
    `maLo` VARCHAR(30) NOT NULL, `maViTri` VARCHAR(20) NOT NULL,
    `soLuongTruoc` DECIMAL(15,3) NOT NULL, `giuChoTruoc` DECIMAL(15,3) NOT NULL,
    PRIMARY KEY (`maDot`,`idTonKho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `wms_test_x100_snapshot_kho` (
    `maDot` VARCHAR(80) NOT NULL, `maKho` VARCHAR(20) NOT NULL,
    `toiDaTruoc` DECIMAL(15,3) NOT NULL, `daDungTruoc` DECIMAL(15,3) NOT NULL,
    `henNhapTruoc` DECIMAL(15,3) NOT NULL,
    PRIMARY KEY (`maDot`,`maKho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `wms_test_x100_snapshot_vi_tri` (
    `maDot` VARCHAR(80) NOT NULL, `maViTri` VARCHAR(20) NOT NULL,
    `toiDaTruoc` DECIMAL(15,3) NOT NULL, `daDungTruoc` DECIMAL(15,3) NOT NULL,
    PRIMARY KEY (`maDot`,`maViTri`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
INSERT IGNORE INTO `wms_test_data_scale_runs` (`maDot`,`heSo`,`ghiChu`)
VALUES ('20261123_WMS_NVL_BB_100',100,'Mô phỏng: sức chứa kho + ô x100; tồn khả dụng NVL/bao bì x100, không thay chứng từ');
SET @wms_apply_x100 := ROW_COUNT();
INSERT IGNORE INTO wms_test_x100_snapshot_ton_kho
 (`maDot`,`idTonKho`,`maLo`,`maViTri`,`soLuongTruoc`,`giuChoTruoc`)
SELECT '20261123_WMS_NVL_BB_100',tk.id,tk.maLo,tk.maViTri,tk.soLuongThucTe,tk.soLuongGiuCho
FROM ton_kho tk WHERE @wms_apply_x100=1;
INSERT IGNORE INTO wms_test_x100_snapshot_kho
 (`maDot`,`maKho`,`toiDaTruoc`,`daDungTruoc`,`henNhapTruoc`)
SELECT '20261123_WMS_NVL_BB_100',maKho,sucChuaToiDa,sucChuaDaSuDung,sucChuaDaHenNhap
FROM kho WHERE @wms_apply_x100=1;
INSERT IGNORE INTO wms_test_x100_snapshot_vi_tri
 (`maDot`,`maViTri`,`toiDaTruoc`,`daDungTruoc`)
SELECT '20261123_WMS_NVL_BB_100',maViTri,sucChuaToiDa,sucChuaDaSuDung
FROM vi_tri_luu_kho WHERE @wms_apply_x100=1;

-- x100 sức chứa tối đa của kho VÀ ô. Giữ tỷ lệ đã dùng ở dữ liệu demo hiện tại.
UPDATE kho
SET sucChuaToiDa = ROUND(sucChuaToiDa * 100,3),
    sucChuaDaSuDung = ROUND(sucChuaDaSuDung * 100,3)
WHERE @wms_apply_x100=1;
UPDATE vi_tri_luu_kho
SET sucChuaToiDa = ROUND(sucChuaToiDa * 100,3),
    sucChuaDaSuDung = ROUND(sucChuaDaSuDung * 100,3)
WHERE @wms_apply_x100=1;

-- Nhân x100 tồn THỰC TẾ của NVL và bao bì ĐẠT QC, ĐANG HOẠT ĐỘNG, CÒN HẠN.
-- Không nhân soLuongGiuCho (đã cấp cho các lệnh), tránh tăng giữ chỗ vô lý.
UPDATE ton_kho tk
JOIN lo_hang lh ON lh.maLo=tk.maLo
JOIN mat_hang mh ON mh.maSKU=lh.maSKU
SET tk.soLuongThucTe = ROUND(tk.soLuongThucTe * 100,3)
WHERE @wms_apply_x100=1
  AND mh.loaiHang IN ('NGUYEN_VAT_LIEU','BAO_BI')
  AND lh.trangThaiChatLuong='DAT' AND lh.trangThai='HOAT_DONG'
  AND (lh.ngayHetHan IS NULL OR lh.ngayHetHan >= CURDATE());

-- Mức cảnh báo tối thiểu/tối đa cũng quy mô x100 để dashboard không báo vượt định mức giả.
UPDATE mat_hang
SET tonToiThieu=ROUND(tonToiThieu*100,3),tonToiDa=ROUND(tonToiDa*100,3)
WHERE @wms_apply_x100=1 AND loaiHang IN ('NGUYEN_VAT_LIEU','BAO_BI');

-- Đối soát sức chứa đang hẹn từ CÁC LỆNH CÒN MỞ theo số lượng thực còn chờ và tổng thể tích phiếu.
-- Không lấy soLuongDieuPhoi làm m3. K002 trong dump đang lưu 10.000 thay vì 25 m3.
UPDATE kho k LEFT JOIN (
    SELECT l.maKho,
           SUM(GREATEST(d.soLuongDieuPhoi-d.soLuongThucHien,0) *
               COALESCE((SELECT SUM(ct.tongTheTich)/NULLIF(SUM(ct.soLuong),0)
                          FROM chi_tiet_phieu_nhap_kho ct
                          WHERE ct.maPhieuNhap=l.maPhieuNhap AND ct.maLo=d.maLo
                            AND ct.maSKU=d.maSKU AND ct.soLuong>0),0)) AS henNhapM3
    FROM lenh_dieu_phoi_kho l
    JOIN chi_tiet_lenh_dieu_phoi d ON d.maLenhDieuPhoi=l.maLenhDieuPhoi
    WHERE l.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')
    GROUP BY l.maKho
) h ON h.maKho=k.maKho
SET k.sucChuaDaHenNhap=ROUND(COALESCE(h.henNhapM3,0),3)
WHERE @wms_apply_x100=1;
-- Khắc phục DÒNG CHỜ THỰC HIỆN CỤ THỂ trong dump ngày 23/11/2026:
-- LO_NVL005_02 đang bị gán sang ô chứa LO_NVL005_01. Chuyển về ô hiện đã có
-- CHÍNH LO_NVL005_02; chỉ thực hiện khi mọi điều kiện an toàn vẫn đúng.
-- Không sửa các dòng đã ghi thực nhập hoặc các chứng từ khác.
UPDATE chi_tiet_lenh_dieu_phoi d
JOIN lenh_dieu_phoi_kho l ON l.maLenhDieuPhoi=d.maLenhDieuPhoi
JOIN ton_kho tNguon ON tNguon.maViTri=d.maViTri AND tNguon.maLo='LO_NVL005_01' AND tNguon.soLuongThucTe>0
JOIN ton_kho tDich ON tDich.maViTri='VT_K02_01_02' AND tDich.maLo=d.maLo AND tDich.soLuongThucTe>0
JOIN vi_tri_luu_kho vDich ON vDich.maViTri=tDich.maViTri
SET d.maViTri='VT_K02_01_02'
WHERE @wms_apply_x100=1
  AND d.maLenhDieuPhoi='LDP-261123-0001'
  AND d.maSKU='NVL005' AND d.maLo='LO_NVL005_02'
  AND d.maViTri='VT_K02_01_01'
  AND d.soLuongThucHien=0 AND d.trangThai='CHO_NHAP'
  AND l.maKho='K002' AND l.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')
  AND vDich.maKho='K002' AND vDich.trangThai='HOAT_DONG'
  AND NOT EXISTS (SELECT 1 FROM ton_kho t WHERE t.maViTri='VT_K02_01_02'
                  AND t.maLo<>'LO_NVL005_02' AND t.soLuongThucTe>0)
  AND NOT EXISTS (SELECT 1 FROM chi_tiet_lenh_dieu_phoi d2
                  JOIN lenh_dieu_phoi_kho l2 ON l2.maLenhDieuPhoi=d2.maLenhDieuPhoi
                  WHERE d2.maViTri='VT_K02_01_02' AND d2.maLo<>'LO_NVL005_02'
                    AND d2.soLuongDieuPhoi>d2.soLuongThucHien AND d2.trangThai='CHO_NHAP'
                    AND l2.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN'));
COMMIT;

-- HIỂN THỊ KẾT QUẢ: Khi chạy lần 2, @wms_apply_x100 = 0 => KHÔNG nhân lần nữa.
SELECT @wms_apply_x100 AS daNhan100TrongLanChayNay;
SELECT maKho,tenKho,sucChuaToiDa,sucChuaDaSuDung,sucChuaDaHenNhap,
       (sucChuaToiDa-sucChuaDaSuDung-sucChuaDaHenNhap) AS sucChuaConLaiM3
FROM kho ORDER BY maKho;
SELECT mh.maSKU,mh.tenHang,mh.donViTinh,
       SUM(tk.soLuongThucTe) AS tongTon,
       SUM(tk.soLuongThucTe-tk.soLuongGiuCho) AS khaDungTruGiuCho
FROM mat_hang mh JOIN ton_kho tk ON tk.maSKU=mh.maSKU
WHERE mh.loaiHang IN ('NGUYEN_VAT_LIEU','BAO_BI')
GROUP BY mh.maSKU,mh.tenHang,mh.donViTinh ORDER BY mh.maSKU;
