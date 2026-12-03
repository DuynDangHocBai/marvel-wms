-- MARVEL WMS - QC CHO NHAP / XUAT / TRA VE / HANG LOI
-- Chay trong phpMyAdmin > Database marvel_wms > SQL.
-- Khong cap nhat ton_kho, khong sua trang thai cac chung tu cu.
-- Duoc thiet ke tren ban xuat marvel_wms.sql ngay 23-11-2026.

CREATE TABLE IF NOT EXISTS qc_phieu_kiem_tra (
    maPhieuQC VARCHAR(40) NOT NULL,
    loaiNghiepVu ENUM('NHAP','XUAT','TRA_VE','HANG_LOI') NOT NULL,
    maChungTu VARCHAR(50) NOT NULL,
    lanKiem INT UNSIGNED NOT NULL DEFAULT 1,
    ketQuaQC ENUM('CHO_KIEM','DAT','KHONG_DAT') NOT NULL DEFAULT 'CHO_KIEM',
    maNhanVienQC VARCHAR(20) DEFAULT NULL,
    ngayYeuCau DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngayKiemTra DATETIME DEFAULT NULL,
    ghiChu TEXT DEFAULT NULL,
    PRIMARY KEY (maPhieuQC),
    UNIQUE KEY uq_qc_chungtu_lan (loaiNghiepVu,maChungTu,lanKiem),
    KEY idx_qc_cho_kiem (ketQuaQC,ngayYeuCau),
    KEY idx_qc_nhanvien (maNhanVienQC),
    CONSTRAINT fk_qc_phieu_nv FOREIGN KEY (maNhanVienQC)
        REFERENCES nhan_vien(maNhanVien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS qc_chi_tiet_kiem_tra (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    maPhieuQC VARCHAR(40) NOT NULL,
    maSKU VARCHAR(30) NOT NULL,
    maLo VARCHAR(30) NOT NULL,
    maViTri VARCHAR(20) DEFAULT NULL,
    soLuongKiemTra DECIMAL(15,3) NOT NULL,
    soLuongDat DECIMAL(15,3) NOT NULL DEFAULT 0,
    soLuongKhongDat DECIMAL(15,3) NOT NULL DEFAULT 0,
    ketQua ENUM('DAT','KHONG_DAT') NOT NULL,
    ghiChu TEXT DEFAULT NULL,
    PRIMARY KEY(id),
    KEY idx_qc_ct_phieu (maPhieuQC,maSKU,maLo),
    CONSTRAINT fk_qc_ct_phieu FOREIGN KEY (maPhieuQC)
        REFERENCES qc_phieu_kiem_tra(maPhieuQC),
    CONSTRAINT fk_qc_ct_sku FOREIGN KEY (maSKU)
        REFERENCES mat_hang(maSKU),
    CONSTRAINT fk_qc_ct_lot FOREIGN KEY (maLo)
        REFERENCES lo_hang(maLo),
    CONSTRAINT chk_qc_ct_sl CHECK (
      soLuongKiemTra > 0 AND soLuongDat >= 0 AND soLuongKhongDat >= 0
      AND soLuongDat + soLuongKhongDat = soLuongKiemTra
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW vw_qc_ket_qua_moi_nhat AS
SELECT q.* FROM qc_phieu_kiem_tra q
JOIN (
    SELECT loaiNghiepVu,maChungTu,MAX(lanKiem) AS lanMoiNhat
    FROM qc_phieu_kiem_tra
    GROUP BY loaiNghiepVu,maChungTu
) lastqc ON lastqc.loaiNghiepVu=q.loaiNghiepVu
        AND lastqc.maChungTu=q.maChungTu
        AND lastqc.lanMoiNhat=q.lanKiem;


-- Danh sach chung tu can QC xu ly, dung chung cho man hinh va thong bao.
CREATE OR REPLACE VIEW vw_qc_cong_viec_cho AS
SELECT 'NHAP' AS loaiNghiepVu, p.maPhieuNhap AS maChungTu
FROM phieu_nhap_kho p LEFT JOIN vw_qc_ket_qua_moi_nhat q
 ON q.loaiNghiepVu='NHAP' AND q.maChungTu=p.maPhieuNhap
WHERE p.trangThai='CHO_DIEU_PHOI' AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
UNION ALL
SELECT 'XUAT',p.maPhieuXuat
FROM phieu_xuat_kho p LEFT JOIN vw_qc_ket_qua_moi_nhat q
 ON q.loaiNghiepVu='XUAT' AND q.maChungTu=p.maPhieuXuat
WHERE p.trangThai='CHO_XUAT' AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
UNION ALL
SELECT 'TRA_VE',p.maBienBanTra
FROM bien_ban_tra_hang p LEFT JOIN vw_qc_ket_qua_moi_nhat q
 ON q.loaiNghiepVu='TRA_VE' AND q.maChungTu=p.maBienBanTra
WHERE p.trangThai='CHO_XU_LY' AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
UNION ALL
SELECT 'HANG_LOI',p.maHangLoi
FROM hang_loi_hong p LEFT JOIN vw_qc_ket_qua_moi_nhat q
 ON q.loaiNghiepVu='HANG_LOI' AND q.maChungTu=p.maHangLoi
WHERE p.trangThai='CHO_XU_LY' AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM');

-- Kiem tra khong sua du lieu:
SELECT 'QC tables ready' AS ketQua;
