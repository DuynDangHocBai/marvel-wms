-- Kiem tra sau khi cai SQL va giao dien QC.
SELECT loaiNghiepVu,ketQuaQC,COUNT(*) AS soPhieu
FROM vw_qc_ket_qua_moi_nhat GROUP BY loaiNghiepVu,ketQuaQC;
SELECT maPhieuNhap,trangThai FROM phieu_nhap_kho ORDER BY ngayLap DESC LIMIT 20;
SELECT maPhieuXuat,trangThai FROM phieu_xuat_kho ORDER BY ngayLap DESC LIMIT 20;
SELECT maBienBanTra,trangThai FROM bien_ban_tra_hang ORDER BY ngayTra DESC LIMIT 20;
