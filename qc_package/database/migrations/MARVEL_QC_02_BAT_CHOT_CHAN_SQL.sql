-- BAT CHOT QC TAI MYSQL: CHI CHAY SAU KHI DA CO GIAO DIEN QC VA XU LY PHP.
-- CHAY SAU MARVEL_QC_01_TAO_BANG.sql. Khong xoa/chinh sua chung tu cu.
-- Sau khi bat, cac lenh NHAP/XUAT/TRAVE moi co the bi CHAN neu chua co QC hoan tat.
-- MariaDB/MySQL: phpMyAdmin SQL tab. Neu dung DELIMITER trong phpMyAdmin, dat delimiters tuong ung.

DELIMITER $$
DROP PROCEDURE IF EXISTS sp_qc_kiem_tra_chung_tu$$
CREATE PROCEDURE sp_qc_kiem_tra_chung_tu(
    IN pLoai VARCHAR(20), IN pMaChungTu VARCHAR(50), IN pBatBuocDat TINYINT
)
BEGIN
    DECLARE vMaQC VARCHAR(40) DEFAULT NULL;
    DECLARE vKetQua VARCHAR(20) DEFAULT NULL;
    DECLARE vNhanVien VARCHAR(20) DEFAULT NULL;
    DECLARE vNgay DATETIME DEFAULT NULL;
    SET vMaQC = (
      SELECT maPhieuQC FROM qc_phieu_kiem_tra
      WHERE loaiNghiepVu=pLoai AND maChungTu=pMaChungTu
      ORDER BY lanKiem DESC LIMIT 1
    );
    IF vMaQC IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Chua co phieu kiem dinh cho chung tu';
    END IF;
    SELECT ketQuaQC,maNhanVienQC,ngayKiemTra
      INTO vKetQua,vNhanVien,vNgay FROM qc_phieu_kiem_tra
      WHERE maPhieuQC=vMaQC;
    IF vKetQua='CHO_KIEM' OR vNhanVien IS NULL OR vNgay IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Phieu chua duoc nhan vien QC ket luan';
    END IF;
    IF pBatBuocDat=1 AND vKetQua<>'DAT' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Khong dat, cam nhap/xuat kho kha dung';
    END IF;
    IF NOT EXISTS(SELECT 1 FROM qc_chi_tiet_kiem_tra d WHERE d.maPhieuQC=vMaQC) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Chua co chi tiet SKU/lo/so luong';
    END IF;
    IF vKetQua='DAT' THEN
      IF EXISTS(
        SELECT 1 FROM qc_chi_tiet_kiem_tra d
        WHERE d.maPhieuQC=vMaQC AND
          (d.ketQua<>'DAT' OR d.soLuongKhongDat>0 OR d.soLuongDat<>d.soLuongKiemTra)
      ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Chi tiet co hang khong dat, khong the duyet DAT';
      END IF;
      IF pLoai='NHAP' THEN
        IF NOT EXISTS(SELECT 1 FROM chi_tiet_phieu_nhap_kho c WHERE c.maPhieuNhap=pMaChungTu) THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Phieu nhap khong co dong hang';
        END IF;
        IF EXISTS(
          SELECT 1 FROM (
            SELECT maSKU,maLo,SUM(soLuong) AS soLuongCan
            FROM chi_tiet_phieu_nhap_kho
            WHERE maPhieuNhap=pMaChungTu GROUP BY maSKU,maLo
          ) c
          WHERE COALESCE((
            SELECT SUM(d.soLuongDat) FROM qc_chi_tiet_kiem_tra d
            WHERE d.maPhieuQC=vMaQC AND d.maSKU=c.maSKU AND d.maLo=c.maLo
          ),0) < c.soLuongCan - 0.0001
        ) THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Chua kiem du so luong tung SKU/lo cua phieu nhap';
        END IF;
      ELSEIF pLoai='XUAT' THEN
        -- Lot da bi cach ly / het han khong duoc xuat, du QC chung tu duoc gan DAT.
        IF EXISTS(
          SELECT 1 FROM qc_chi_tiet_kiem_tra d JOIN lo_hang lh ON lh.maLo=d.maLo
          WHERE d.maPhieuQC=vMaQC AND
          (lh.trangThaiChatLuong<>'DAT' OR lh.trangThai<>'HOAT_DONG'
           OR (lh.ngayHetHan IS NOT NULL AND lh.ngayHetHan<CURDATE()))
        ) THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Lo hang xuat dang bi khoa/cach ly/het han';
        END IF;
        IF NOT EXISTS(SELECT 1 FROM chi_tiet_phieu_xuat_kho c WHERE c.maPhieuXuat=pMaChungTu) THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Phieu xuat khong co dong hang';
        END IF;
        IF EXISTS(
          SELECT 1 FROM (
            SELECT maSKU,maLo,SUM(soLuong) AS soLuongCan
            FROM chi_tiet_phieu_xuat_kho
            WHERE maPhieuXuat=pMaChungTu GROUP BY maSKU,maLo
          ) c
          WHERE COALESCE((
            SELECT SUM(d.soLuongDat) FROM qc_chi_tiet_kiem_tra d
            WHERE d.maPhieuQC=vMaQC AND d.maSKU=c.maSKU AND d.maLo=c.maLo
          ),0) < c.soLuongCan - 0.0001
        ) THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QC: Chua kiem du so luong tung SKU/lo cua phieu xuat';
        END IF;
      END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_qc_truoc_phat_dieu_phoi$$
CREATE TRIGGER trg_qc_truoc_phat_dieu_phoi
BEFORE INSERT ON lenh_dieu_phoi_kho FOR EACH ROW
BEGIN
    CALL sp_qc_kiem_tra_chung_tu('NHAP',NEW.maPhieuNhap,1);
END$$

DROP TRIGGER IF EXISTS trg_qc_truoc_xac_nhan_nhap$$
CREATE TRIGGER trg_qc_truoc_xac_nhan_nhap
BEFORE UPDATE ON phieu_nhap_kho FOR EACH ROW
BEGIN
    IF NEW.trangThai IN('DA_DIEU_PHOI','DA_NHAP') AND NEW.trangThai<>OLD.trangThai THEN
      CALL sp_qc_kiem_tra_chung_tu('NHAP',NEW.maPhieuNhap,1);
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_qc_truoc_xac_nhan_xuat$$
CREATE TRIGGER trg_qc_truoc_xac_nhan_xuat
BEFORE UPDATE ON phieu_xuat_kho FOR EACH ROW
BEGIN
    IF NEW.trangThai='DA_XUAT' AND OLD.trangThai<>'DA_XUAT' THEN
      CALL sp_qc_kiem_tra_chung_tu('XUAT',NEW.maPhieuXuat,1);
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_qc_truoc_xu_ly_tra_ve$$
CREATE TRIGGER trg_qc_truoc_xu_ly_tra_ve
BEFORE UPDATE ON bien_ban_tra_hang FOR EACH ROW
BEGIN
    IF NEW.trangThai='DA_XU_LY' AND OLD.trangThai<>'DA_XU_LY' THEN
      -- Khong dat van duoc dong ho so TRA_VE neu da thuc hien cach ly/xu ly loi.
      -- PHP phai dam bao hang KHONG_DAT KHONG duoc dua vao ton kha dung.
      CALL sp_qc_kiem_tra_chung_tu('TRA_VE',NEW.maBienBanTra,0);
    END IF;
END$$
DELIMITER ;

SHOW TRIGGERS WHERE `Table` IN ('lenh_dieu_phoi_kho','phieu_nhap_kho','phieu_xuat_kho','bien_ban_tra_hang');
