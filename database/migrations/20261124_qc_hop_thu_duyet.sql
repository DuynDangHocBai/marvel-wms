-- MARVEL WMS | Hop thu phieu cho QA/QC duyet
-- YEU CAU: Da cai SQL 1 (qc_phieu_kiem_tra, qc_chi_tiet_kiem_tra va VIEW ket qua).
-- Sao luu CSDL truoc khi chay. Khong cap nhat so luong ton kho.
-- Them loai QC cua de nghi LKH de duyet truoc khi QLK tao phieu nhap.
ALTER TABLE qc_phieu_kiem_tra
  MODIFY COLUMN loaiNghiepVu ENUM('NHAP','XUAT','TRA_VE','HANG_LOI','DE_NGHI_NHAP') NOT NULL;

-- Dung chung cho HOP THU QC, dem chuong va KPI tren Dashboard.
-- Phieu da co ket qua DAT/KHONG_DAT khong con trong danh sach CHO DUYET.
CREATE OR REPLACE VIEW vw_qc_cong_viec_cho AS
SELECT 'DE_NGHI_NHAP' AS loaiNghiepVu, d.maDeNghi AS maChungTu
FROM de_nghi_dieu_phoi_nhap d
LEFT JOIN vw_qc_ket_qua_moi_nhat q
  ON q.loaiNghiepVu='DE_NGHI_NHAP' AND q.maChungTu=d.maDeNghi
WHERE (d.trangThai='CHO_QC' OR (d.trangThai='CHO_QLK' AND d.ketQuaQC='KHONG_AP_DUNG'))
  AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
UNION ALL
SELECT 'NHAP', p.maPhieuNhap
FROM phieu_nhap_kho p
LEFT JOIN vw_qc_ket_qua_moi_nhat q
  ON q.loaiNghiepVu='NHAP' AND q.maChungTu=p.maPhieuNhap
WHERE p.trangThai='CHO_DIEU_PHOI'
  AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
UNION ALL
SELECT 'XUAT',p.maPhieuXuat
FROM phieu_xuat_kho p
LEFT JOIN vw_qc_ket_qua_moi_nhat q
  ON q.loaiNghiepVu='XUAT' AND q.maChungTu=p.maPhieuXuat
WHERE p.trangThai='CHO_XUAT'
  AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
UNION ALL
SELECT 'TRA_VE',p.maBienBanTra
FROM bien_ban_tra_hang p
LEFT JOIN vw_qc_ket_qua_moi_nhat q
  ON q.loaiNghiepVu='TRA_VE' AND q.maChungTu=p.maBienBanTra
WHERE p.trangThai='CHO_XU_LY'
  AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM')
  -- Hàng trả do LKH khai báo đã được QC cùng SKU/lô/lượng trên DE_NGHI_NHAP,
  -- không tạo hai phiếu phải duyệt độc lập cho cùng một nguồn.
  AND NOT EXISTS (SELECT 1 FROM de_nghi_dieu_phoi_nhap d WHERE d.maBienBanTra=p.maBienBanTra)
UNION ALL
SELECT 'HANG_LOI',p.maHangLoi
FROM hang_loi_hong p
LEFT JOIN vw_qc_ket_qua_moi_nhat q
  ON q.loaiNghiepVu='HANG_LOI' AND q.maChungTu=p.maHangLoi
WHERE p.trangThai IN('CHO_XU_LY','DANG_XU_LY')
  AND (q.maPhieuQC IS NULL OR q.ketQuaQC='CHO_KIEM');

SELECT loaiNghiepVu,COUNT(*) AS soPhieuChoQC
FROM vw_qc_cong_viec_cho GROUP BY loaiNghiepVu;
