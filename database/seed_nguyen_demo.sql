-- ====================================================================================================
-- DỮ LIỆU DEMO: Tìm kiếm đơn yêu cầu nhập kho & Lập phiếu xuất kho (Cao Xuân Nguyên)
-- Chạy SAU init_marvel_wms.sql, trên database marvel_wms:
--     mysql -u root marvel_wms < database/seed_nguyen_demo.sql
-- Có thể chạy lại nhiều lần (INSERT IGNORE + gán giá trị giữ chỗ tuyệt đối).
-- ====================================================================================================
SET NAMES utf8mb4;

-- ------------------------------------------------------------------
-- 1. Thêm đơn yêu cầu nhập kho để thử chức năng tìm kiếm
-- ------------------------------------------------------------------
INSERT IGNORE INTO `phieu_nhap_kho`
(`maPhieuNhap`, `maDonMua`, `maKho`, `maNCC`, `ngayLap`, `ngayHenGiao`, `ngayNhap`, `maNhanVienLap`, `tongSoLuong`, `tongTheTich`, `trangThai`, `ghiChu`) VALUES
('YCN26100003', NULL, 'K004',   'NCC0006', '2026-10-30 08:15:00', '2026-11-02', NULL,                  'NV002', 50000.000, 30.000, 'CHO_DIEU_PHOI', 'Nhập hộp thiếc tròn 500g cho đợt sản xuất tháng 11'),
('YCN26110001', NULL, 'K001',   'NCC0002', '2026-11-03 10:00:00', '2026-11-05', '2026-11-05 14:00:00', 'NV002', 30000.000, 45.000, 'DA_NHAP',       'Nhập đường RE bổ sung tồn kho'),
('YCN26110002', NULL, 'K_TP01', NULL,      '2026-11-10 16:30:00', '2026-11-11', NULL,                  'NV001', 12000.000, 18.000, 'DA_DIEU_PHOI',  'Thành phẩm bánh quy bơ từ xưởng nhập kho'),
('YCN26110003', NULL, 'K002',   'NCC0003', '2026-11-15 09:20:00', '2026-11-18', NULL,                  'NV001',  5000.000, 12.500, 'HUY',           'Hủy do nhà cung cấp giao trễ');

INSERT INTO `chi_tiet_phieu_nhap_kho` (`maPhieuNhap`, `maLo`, `maSKU`, `soLuong`, `donGia`, `thanhTien`, `theTichDonVi`, `tongTheTich`)
SELECT * FROM (
    SELECT 'YCN26100003' AS a, 'LO_BB002_02' AS b, 'BB002' AS c, 50000.000 AS d, 16500.00 AS e, 825000000.00 AS f, 0.0006 AS g, 30.000 AS h
    UNION ALL SELECT 'YCN26110001', 'LO_NVL003_04', 'NVL003', 30000.000, 22000.00, 660000000.00, 0.0015, 45.000
    UNION ALL SELECT 'YCN26110002', 'LO_SP001_01',  'SP001',  12000.000, 85000.00, 1020000000.00, 0.0015, 18.000
    UNION ALL SELECT 'YCN26110003', 'LO_NVL005_03', 'NVL005',  5000.000, 145000.00, 725000000.00, 0.0025, 12.500
) x
WHERE NOT EXISTS (SELECT 1 FROM `chi_tiet_phieu_nhap_kho` c WHERE c.maPhieuNhap = x.a);

-- ------------------------------------------------------------------
-- 2. Lệnh điều phối xuất (phiếu phân bổ đã giữ chỗ) để NVK lập phiếu xuất
-- ------------------------------------------------------------------
INSERT IGNORE INTO `phieu_phan_bo_so_luong`
(`maPhieuPhanBo`, `maLenhSX`, `maKhoNguon`, `loaiNoiNhan`, `maNoiNhan`, `ngayPhanBo`, `maNhanVien`, `trangThai`, `ghiChu`) VALUES
('PB-261120-0001', 'LSX2610001', 'K001',   'LENH_SAN_XUAT', 'LSX2610001', '2026-11-20 08:30:00', 'NV002', 'HOAN_THANH', 'Xuất bột mì và đường cho lệnh sản xuất bánh quy bơ'),
('PB-261121-0001', NULL,         'K_TP01', 'DON_HANG',      'KH001',      '2026-11-21 13:45:00', 'NV002', 'HOAN_THANH', 'Xuất bánh quy bơ giao siêu thị WinMart');

INSERT INTO `chi_tiet_phan_bo` (`maPhieuPhanBo`, `maLo`, `maViTri`, `maSKU`, `soLuongPhanBo`)
SELECT * FROM (
    SELECT 'PB-261120-0001' AS a, 'LO_NVL001_01' AS b, 'VT_K01_01_01' AS c, 'NVL001' AS d, 2500.000 AS e
    UNION ALL SELECT 'PB-261120-0001', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 1000.000
    UNION ALL SELECT 'PB-261121-0001', 'LO_SP001_01',  'VT_TP01_01_01', 'SP001', 1200.000
) x
WHERE NOT EXISTS (SELECT 1 FROM `chi_tiet_phan_bo` c WHERE c.maPhieuPhanBo = x.a);

-- Giữ chỗ tồn kho tương ứng (chỉ khi lệnh chưa được lập phiếu xuất)
UPDATE `ton_kho` SET `soLuongGiuCho` = 2500.000
 WHERE maLo = 'LO_NVL001_01' AND maViTri = 'VT_K01_01_01'
   AND NOT EXISTS (SELECT 1 FROM `phieu_xuat_kho` WHERE maChungTuThamChieu = 'PB-261120-0001');
UPDATE `ton_kho` SET `soLuongGiuCho` = 1000.000
 WHERE maLo = 'LO_NVL003_01' AND maViTri = 'VT_K01_03_01'
   AND NOT EXISTS (SELECT 1 FROM `phieu_xuat_kho` WHERE maChungTuThamChieu = 'PB-261120-0001');
UPDATE `ton_kho` SET `soLuongGiuCho` = 1200.000
 WHERE maLo = 'LO_SP001_01' AND maViTri = 'VT_TP01_01_01'
   AND NOT EXISTS (SELECT 1 FROM `phieu_xuat_kho` WHERE maChungTuThamChieu = 'PB-261121-0001');

-- Đồng bộ nhu cầu NVL của lệnh sản xuất với phiếu phân bổ demo
UPDATE `nvl_can_cap_lenh_sx` SET soLuongDaPhanBo = 2500.000, trangThai = 'DA_PHAN_BO_DU'
 WHERE maLenhSX = 'LSX2610001' AND maSKU = 'NVL001' AND soLuongDaPhanBo < 2500;
UPDATE `nvl_can_cap_lenh_sx` SET soLuongDaPhanBo = 1000.000, trangThai = 'DA_PHAN_BO_DU'
 WHERE maLenhSX = 'LSX2610001' AND maSKU = 'NVL003' AND soLuongDaPhanBo < 1000;
UPDATE `lenh_san_xuat` SET trangThai = 'DANG_PHAN_BO'
 WHERE maLenhSX = 'LSX2610001' AND trangThai = 'DA_PHAT';
