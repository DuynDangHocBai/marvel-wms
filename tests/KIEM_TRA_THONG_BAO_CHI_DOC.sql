-- MARVEL WMS: CHI DOC, KHONG SUA DU LIEU.
-- Sau khi chay, doi chieu so 'chuaHoanTat' voi badge De nghi nhap kho & dieu phoi.
SELECT
  d.maDeNghi,
  d.trangThai AS trangThaiDeNghi,
  d.ketQuaQC AS ketQuaQCDeNghi,
  d.maPhieuNhap,
  p.trangThai AS trangThaiPhieuNhap,
  CASE
    WHEN d.trangThai IN ('CHO_QC', 'CHO_QLK') THEN 1
    WHEN d.trangThai = 'DA_DUYET'
      AND (p.maPhieuNhap IS NULL OR p.trangThai NOT IN ('DA_NHAP','HUY')) THEN 1
    ELSE 0
  END AS chuaHoanTat
FROM de_nghi_dieu_phoi_nhap d
LEFT JOIN phieu_nhap_kho p ON p.maPhieuNhap = d.maPhieuNhap
ORDER BY d.ngayDeNghi DESC;

-- So de nghi chua xong (ket qua mong doi voi 2 phieu hien trong anh: 2).
SELECT COUNT(*) AS soDeNghiChuaHoanTat
FROM de_nghi_dieu_phoi_nhap d
LEFT JOIN phieu_nhap_kho p ON p.maPhieuNhap = d.maPhieuNhap
WHERE d.trangThai IN ('CHO_QC','CHO_QLK')
   OR (d.trangThai = 'DA_DUYET'
       AND (p.maPhieuNhap IS NULL OR p.trangThai NOT IN ('DA_NHAP','HUY')));

-- So phieu nhap chua ket thuc (cho phat hoac da phat nhung NVK chua nhap xong).
SELECT COUNT(*) AS soPhieuNhapChuaXong
FROM phieu_nhap_kho
WHERE trangThai IN ('CHO_DIEU_PHOI','DA_DIEU_PHOI');

-- So chung tu dang cho QC, CHUNG DU LIEU VOI HOP THU QC.
SELECT COUNT(*) AS soPhieuChoQC FROM vw_qc_cong_viec_cho;

-- Danh sach phan bo dang cho van do PhanBoRepository::getPendingOrders() tinh.
SELECT l.maLenhSX, SUM(n.soLuongCanCap - n.soLuongDaPhanBo) AS conThieu
FROM lenh_san_xuat l
JOIN nvl_can_cap_lenh_sx n ON n.maLenhSX = l.maLenhSX
JOIN ke_hoach_san_xuat k ON k.maKeHoach = l.maKeHoach
WHERE l.trangThai IN ('DA_PHAT','DANG_PHAN_BO')
GROUP BY l.maLenhSX HAVING conThieu > 0;
