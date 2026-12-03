-- Các kiểm tra sau nâng cấp, chỉ SELECT, không sửa dữ liệu
USE marvel_wms;
SELECT maKho,sucChuaToiDa,sucChuaDaSuDung,sucChuaDaHenNhap,
 sucChuaToiDa-sucChuaDaSuDung-sucChuaDaHenNhap AS conLaiM3 FROM kho;
SELECT l.maLenhDieuPhoi,l.maPhieuNhap,l.maKho,l.trangThai,
 d.id,d.maSKU,d.maLo,d.maViTri,d.soLuongDieuPhoi,d.soLuongThucHien,
 d.soLuongDieuPhoi-d.soLuongThucHien AS conNhap FROM lenh_dieu_phoi_kho l
 JOIN chi_tiet_lenh_dieu_phoi d ON d.maLenhDieuPhoi=l.maLenhDieuPhoi ORDER BY l.maLenhDieuPhoi,d.id;
SELECT COUNT(*) AS soKeDaQuyHoach FROM quy_hoach_ke;
SELECT COUNT(*) AS soLanNhanThuc FROM lich_su_thuc_nhap_dieu_phoi;
SELECT maDot,heSo,thoiDiem FROM wms_test_data_scale_runs;
-- Đối soát tỷ lệ thể tích trong dữ liệu demo gốc (có thể đã làm tròn sai):
SELECT maPhieuNhap,maSKU,maLo,soLuong,theTichDonVi,tongTheTich,
 ROUND(soLuong*theTichDonVi,3) AS theTichTinhTuDonVi,
 ROUND(tongTheTich-soLuong*theTichDonVi,3) AS chenhLech
FROM chi_tiet_phieu_nhap_kho
WHERE ABS(tongTheTich-soLuong*theTichDonVi)>0.0001;

-- Dòng đang chờ nằm ở ô chứa lô KHÁC: phải xử lý trước khi NVK nhập thực tế
SELECT d.maLenhDieuPhoi,d.id AS idDong,d.maSKU,d.maLo AS loDuocGiao,
       d.maViTri,d.soLuongDieuPhoi-d.soLuongThucHien AS conPhaiNhap,
       tk.maLo AS loDangTonTrongO
FROM chi_tiet_lenh_dieu_phoi d
JOIN lenh_dieu_phoi_kho l ON l.maLenhDieuPhoi=d.maLenhDieuPhoi
JOIN ton_kho tk ON tk.maViTri=d.maViTri AND tk.maLo<>d.maLo AND tk.soLuongThucTe>0
WHERE d.soLuongDieuPhoi>d.soLuongThucHien
  AND l.trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN');

-- Dòng đã báo DA_NHAP nhưng chưa có đúng lô tương ứng ở ô:
SELECT d.id,d.maLenhDieuPhoi,d.maLo,d.maViTri,d.soLuongThucHien
FROM chi_tiet_lenh_dieu_phoi d
LEFT JOIN ton_kho tk ON tk.maLo=d.maLo AND tk.maViTri=d.maViTri
WHERE d.soLuongThucHien>0 AND (tk.id IS NULL OR tk.soLuongThucTe<d.soLuongThucHien);
