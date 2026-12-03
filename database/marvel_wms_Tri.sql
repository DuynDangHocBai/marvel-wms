-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2026 at 05:28 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `marvel_wms`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_qc_kiem_tra_chung_tu` (IN `pLoai` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `pMaChungTu` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `pBatBuocDat` TINYINT)   BEGIN
    DECLARE vMaQC VARCHAR(40)
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci DEFAULT NULL;

    DECLARE vKetQua VARCHAR(20)
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci DEFAULT NULL;

    DECLARE vNhanVien VARCHAR(20)
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci DEFAULT NULL;

    DECLARE vNgay DATETIME DEFAULT NULL;

    SET vMaQC = (
        SELECT maPhieuQC
        FROM qc_phieu_kiem_tra
        WHERE loaiNghiepVu COLLATE utf8mb4_unicode_ci = pLoai
          AND maChungTu COLLATE utf8mb4_unicode_ci = pMaChungTu
        ORDER BY lanKiem DESC
        LIMIT 1
    );

    IF vMaQC IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'QC: Chua co phieu kiem dinh cho chung tu';
    END IF;

    SELECT
        ketQuaQC,
        maNhanVienQC,
        ngayKiemTra
    INTO
        vKetQua,
        vNhanVien,
        vNgay
    FROM qc_phieu_kiem_tra
    WHERE maPhieuQC COLLATE utf8mb4_unicode_ci = vMaQC;

    IF vKetQua = 'CHO_KIEM'
       OR vNhanVien IS NULL
       OR vNgay IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'QC: Phieu chua duoc nhan vien QC ket luan';
    END IF;

    IF pBatBuocDat = 1 AND vKetQua <> 'DAT' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'QC: Khong dat, cam nhap/xuat kho kha dung';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM qc_chi_tiet_kiem_tra d
        WHERE d.maPhieuQC COLLATE utf8mb4_unicode_ci = vMaQC
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'QC: Chua co chi tiet SKU/lo/so luong';
    END IF;

    IF vKetQua = 'DAT' THEN

        IF EXISTS (
            SELECT 1
            FROM qc_chi_tiet_kiem_tra d
            WHERE d.maPhieuQC COLLATE utf8mb4_unicode_ci = vMaQC
              AND (
                  d.ketQua <> 'DAT'
                  OR d.soLuongKhongDat > 0
                  OR d.soLuongDat <> d.soLuongKiemTra
              )
        ) THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'QC: Chi tiet co hang khong dat, khong the duyet DAT';
        END IF;

        IF pLoai = 'NHAP' THEN

            IF NOT EXISTS (
                SELECT 1
                FROM chi_tiet_phieu_nhap_kho c
                WHERE c.maPhieuNhap COLLATE utf8mb4_unicode_ci = pMaChungTu
            ) THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'QC: Phieu nhap khong co dong hang';
            END IF;

            IF EXISTS (
                SELECT 1
                FROM (
                    SELECT
                        maSKU,
                        maLo,
                        SUM(soLuong) AS soLuongCan
                    FROM chi_tiet_phieu_nhap_kho
                    WHERE maPhieuNhap COLLATE utf8mb4_unicode_ci = pMaChungTu
                    GROUP BY maSKU, maLo
                ) c
                WHERE COALESCE((
                    SELECT SUM(d.soLuongDat)
                    FROM qc_chi_tiet_kiem_tra d
                    WHERE d.maPhieuQC COLLATE utf8mb4_unicode_ci = vMaQC
                      AND d.maSKU COLLATE utf8mb4_unicode_ci =
                          c.maSKU COLLATE utf8mb4_unicode_ci
                      AND d.maLo COLLATE utf8mb4_unicode_ci =
                          c.maLo COLLATE utf8mb4_unicode_ci
                ), 0) < c.soLuongCan - 0.0001
            ) THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'QC: Chua kiem du so luong tung SKU/lo cua phieu nhap';
            END IF;

        ELSEIF pLoai = 'XUAT' THEN

            IF EXISTS (
                SELECT 1
                FROM qc_chi_tiet_kiem_tra d
                JOIN lo_hang lh
                  ON lh.maLo COLLATE utf8mb4_unicode_ci =
                     d.maLo COLLATE utf8mb4_unicode_ci
                WHERE d.maPhieuQC COLLATE utf8mb4_unicode_ci = vMaQC
                  AND (
                      lh.trangThaiChatLuong <> 'DAT'
                      OR lh.trangThai <> 'HOAT_DONG'
                      OR (
                          lh.ngayHetHan IS NOT NULL
                          AND lh.ngayHetHan < CURDATE()
                      )
                  )
            ) THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'QC: Lo hang xuat dang bi khoa/cach ly/het han';
            END IF;

            IF NOT EXISTS (
                SELECT 1
                FROM chi_tiet_phieu_xuat_kho c
                WHERE c.maPhieuXuat COLLATE utf8mb4_unicode_ci = pMaChungTu
            ) THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'QC: Phieu xuat khong co dong hang';
            END IF;

            IF EXISTS (
                SELECT 1
                FROM (
                    SELECT
                        maSKU,
                        maLo,
                        SUM(soLuong) AS soLuongCan
                    FROM chi_tiet_phieu_xuat_kho
                    WHERE maPhieuXuat COLLATE utf8mb4_unicode_ci = pMaChungTu
                    GROUP BY maSKU, maLo
                ) c
                WHERE COALESCE((
                    SELECT SUM(d.soLuongDat)
                    FROM qc_chi_tiet_kiem_tra d
                    WHERE d.maPhieuQC COLLATE utf8mb4_unicode_ci = vMaQC
                      AND d.maSKU COLLATE utf8mb4_unicode_ci =
                          c.maSKU COLLATE utf8mb4_unicode_ci
                      AND d.maLo COLLATE utf8mb4_unicode_ci =
                          c.maLo COLLATE utf8mb4_unicode_ci
                ), 0) < c.soLuongCan - 0.0001
            ) THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'QC: Chua kiem du so luong tung SKU/lo cua phieu xuat';
            END IF;

        END IF;
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ban_giam_doc`
--

CREATE TABLE `ban_giam_doc` (
  `maThanhVien` varchar(20) NOT NULL,
  `maNhanVien` varchar(20) NOT NULL,
  `chucVu` varchar(100) NOT NULL,
  `phamViPheDuyet` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ban_giam_doc`
--

INSERT INTO `ban_giam_doc` (`maThanhVien`, `maNhanVien`, `chucVu`, `phamViPheDuyet`) VALUES
('BGD01', 'NV005', 'Giám Đốc Điều Hành', 'Toàn quyền phê duyệt kế hoạch sản xuất, mua hàng và biên bản kiểm kê');

-- --------------------------------------------------------

--
-- Table structure for table `bien_ban_kiem_ke`
--

CREATE TABLE `bien_ban_kiem_ke` (
  `maBienBan` varchar(32) NOT NULL,
  `ngayKiemKe` date NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `trangThai` enum('DANG_KIEM_KE','CHO_QLK_DUYET','CHO_BGD_DUYET','DA_DUYET','TU_CHOI') NOT NULL DEFAULT 'DANG_KIEM_KE',
  `ngayCapNhat` datetime DEFAULT NULL,
  `maNhanVienCapNhat` varchar(20) DEFAULT NULL,
  `tongGiaTriThua` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tongGiaTriThieu` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tongGiaTriChenhLech` decimal(18,2) NOT NULL DEFAULT 0.00,
  `giaTriChenhLechRong` decimal(18,2) NOT NULL DEFAULT 0.00,
  `lyDoChenhLech` text DEFAULT NULL,
  `yKienPheDuyet` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bien_ban_kiem_ke`
--

INSERT INTO `bien_ban_kiem_ke` (`maBienBan`, `ngayKiemKe`, `maKho`, `maNhanVienLap`, `trangThai`, `ngayCapNhat`, `maNhanVienCapNhat`, `tongGiaTriThua`, `tongGiaTriThieu`, `tongGiaTriChenhLech`, `giaTriChenhLechRong`, `lyDoChenhLech`, `yKienPheDuyet`) VALUES
('BBKK-2026-001', '2026-10-28', 'K001', 'NV002', 'CHO_QLK_DUYET', NULL, NULL, 128000.00, 66000.00, 194000.00, 62000.00, 'Chênh lệch hao hụt tự nhiên do độ ẩm không khí', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `bien_ban_kiem_tra_chat_luong`
--

CREATE TABLE `bien_ban_kiem_tra_chat_luong` (
  `maBienBanQC` varchar(32) NOT NULL,
  `maPhieuNhap` varchar(30) DEFAULT NULL,
  `maLo` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `ngayKiemTra` date NOT NULL,
  `maNhanVienQC` varchar(20) NOT NULL,
  `soLuongKiemTra` decimal(15,3) NOT NULL,
  `soLuongDat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongKhongDat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ketLuan` enum('DAT','KHONG_DAT','CACH_LY') NOT NULL,
  `ghiChu` text DEFAULT NULL
) ;

--
-- Dumping data for table `bien_ban_kiem_tra_chat_luong`
--

INSERT INTO `bien_ban_kiem_tra_chat_luong` (`maBienBanQC`, `maPhieuNhap`, `maLo`, `maSKU`, `ngayKiemTra`, `maNhanVienQC`, `soLuongKiemTra`, `soLuongDat`, `soLuongKhongDat`, `ketLuan`, `ghiChu`) VALUES
('BBQC-FAA69CCDEF56', 'YCNDP-261124-9A20F208C4', 'LO_BB002_01', 'BB002', '2026-11-24', 'NV004', 100.000, 100.000, 0.000, 'DAT', 'QC đề nghị DNDP-261124-DD2E325CA5 / QC-261124-DC526C03A2: đạt');

-- --------------------------------------------------------

--
-- Table structure for table `bien_ban_tra_hang`
--

CREATE TABLE `bien_ban_tra_hang` (
  `maBienBanTra` varchar(32) NOT NULL,
  `maKhachHang` varchar(20) DEFAULT NULL,
  `ngayTra` date NOT NULL,
  `maNhanVienTiepNhan` varchar(20) NOT NULL,
  `lyDoTra` text NOT NULL,
  `trangThai` enum('CHO_XU_LY','DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `bien_ban_tra_hang`
--
DELIMITER $$
CREATE TRIGGER `trg_qc_truoc_xu_ly_tra_ve` BEFORE UPDATE ON `bien_ban_tra_hang` FOR EACH ROW BEGIN
    IF NEW.trangThai = 'DA_XU_LY'
       AND OLD.trangThai <> 'DA_XU_LY' THEN

        CALL sp_qc_kiem_tra_chung_tu(
            'TRA_VE',
            NEW.maBienBanTra,
            0
        );

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `bo_phan`
--

CREATE TABLE `bo_phan` (
  `maBoPhan` varchar(20) NOT NULL,
  `tenBoPhan` varchar(100) NOT NULL,
  `moTa` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bo_phan`
--

INSERT INTO `bo_phan` (`maBoPhan`, `tenBoPhan`, `moTa`) VALUES
('BP_BGD', 'Ban Giám Đốc', 'Điều hành doanh nghiệp, phê duyệt kế hoạch, hạn mức và kiểm kê'),
('BP_IT', 'Phòng Công Nghệ Thông Tin', 'Quản trị hệ thống, hạ tầng mạng và phần mềm WMS'),
('BP_KCS', 'Bộ Phận Kiểm Tra Chất Lượng', 'Kiểm tra chất lượng (QA/QC) NVL nhập kho và đề xuất hàng lỗi hỏng'),
('BP_KHO', 'Bộ Phận Quản Lý Kho', 'Quản lý kho nguyên vật liệu, thành phẩm, điều phối và kiểm kê'),
('BP_LKH', 'Bộ Phận Lập Kế Hoạch', 'Lập kế hoạch sản xuất, tính toán định mức và lập đề nghị mua NVL'),
('BP_SX', 'Khối Xưởng Sản Xuất', 'Vận hành dây chuyền sản xuất bánh kẹo theo lệnh');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_de_nghi_mua_nvl`
--

CREATE TABLE `chi_tiet_de_nghi_mua_nvl` (
  `id` int(11) NOT NULL,
  `maDeNghi` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `nhuCauSX` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonKhaDung` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonToiThieu` decimal(15,3) NOT NULL DEFAULT 0.000,
  `hangDangVe` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongDeXuat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongMua` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ngoaiKeHoach` tinyint(1) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `chi_tiet_de_nghi_mua_nvl`
--

INSERT INTO `chi_tiet_de_nghi_mua_nvl` (`id`, `maDeNghi`, `maSKU`, `nhuCauSX`, `tonKhaDung`, `tonToiThieu`, `hangDangVe`, `soLuongDeXuat`, `soLuongMua`, `ngoaiKeHoach`) VALUES
(1, 'DNM-20261028-0001', 'NVL005', 6000.000, 150000.000, 30000.000, 0.000, 20000.000, 20000.000, 0),
(2, 'DNM-20261028-0001', 'NVL001', 12500.000, 500000.000, 50000.000, 0.000, 50000.000, 50000.000, 0),
(3, 'DNM-20261123-0001', 'NVL007', 2700.000, 50000.000, 15000.000, 0.000, 0.000, 10.000, 0);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_de_xuat_xu_ly`
--

CREATE TABLE `chi_tiet_de_xuat_xu_ly` (
  `id` int(11) NOT NULL,
  `deXuatId` int(11) NOT NULL,
  `maHangLoi` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLo` varchar(40) NOT NULL,
  `ngayHetHan` date NOT NULL,
  `soLuongXuLy` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00
) ;

--
-- Dumping data for table `chi_tiet_de_xuat_xu_ly`
--

INSERT INTO `chi_tiet_de_xuat_xu_ly` (`id`, `deXuatId`, `maHangLoi`, `maSKU`, `soLo`, `ngayHetHan`, `soLuongXuLy`, `donGia`, `thanhTien`) VALUES
(1, 1, 'HL001', 'NVL001', 'BM8-2609-CL', '2026-12-25', 2.000, 18000.00, 36000.00),
(2, 1, 'HL002', 'NVL005', 'BO-2609-CL', '2027-01-15', 3.000, 145000.00, 435000.00);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_don_hang`
--

CREATE TABLE `chi_tiet_don_hang` (
  `id` int(11) NOT NULL,
  `maDonHang` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_don_mua_hang`
--

CREATE TABLE `chi_tiet_don_mua_hang` (
  `id` int(11) NOT NULL,
  `maDonMua` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongDat` decimal(15,3) NOT NULL,
  `soLuongDaNhan` decimal(15,3) NOT NULL DEFAULT 0.000,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_ke_hoach_san_xuat`
--

CREATE TABLE `chi_tiet_ke_hoach_san_xuat` (
  `id` int(11) NOT NULL,
  `maKeHoach` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongSanXuat` decimal(15,3) NOT NULL,
  `soLuongDaGiaoLenh` decimal(15,3) NOT NULL DEFAULT 0.000
) ;

--
-- Dumping data for table `chi_tiet_ke_hoach_san_xuat`
--

INSERT INTO `chi_tiet_ke_hoach_san_xuat` (`id`, `maKeHoach`, `maSKU`, `soLuongSanXuat`, `soLuongDaGiaoLenh`) VALUES
(1, 'KHSX001', 'SP001', 50000.000, 10010.000),
(2, 'KHSX002', 'SP002', 80000.000, 20000.000),
(3, 'KHSX003', 'SP003', 30000.000, 30000.000),
(4, 'KHSX004', 'SP001', 20000.000, 0.000);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_kiem_ke`
--

CREATE TABLE `chi_tiet_kiem_ke` (
  `id` int(11) NOT NULL,
  `maBienBan` varchar(32) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maLo` varchar(30) DEFAULT NULL,
  `maViTri` varchar(20) DEFAULT NULL,
  `soLuongSoSach` decimal(15,3) DEFAULT NULL,
  `soLuongThucTe` decimal(15,3) DEFAULT NULL,
  `donGia` decimal(18,2) DEFAULT NULL,
  `soLuongChenhLech` decimal(15,3) DEFAULT NULL,
  `phanLoai` varchar(32) DEFAULT NULL,
  `giaTriChenhLech` decimal(18,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_kiem_ke`
--

INSERT INTO `chi_tiet_kiem_ke` (`id`, `maBienBan`, `maSKU`, `maLo`, `maViTri`, `soLuongSoSach`, `soLuongThucTe`, `donGia`, `soLuongChenhLech`, `phanLoai`, `giaTriChenhLech`) VALUES
(1, 'BBKK-2026-001', 'NVL001', 'LO_NVL001_01', 'VT_K01_01_01', 100000.000, 100007.111, 18000.00, 7.111, 'THUA', 128000.00),
(2, 'BBKK-2026-001', 'NVL003', 'LO_NVL003_01', 'VT_K01_03_01', 80000.000, 79997.000, 22000.00, -3.000, 'THIEU', 66000.00);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_lenh_dieu_phoi`
--

CREATE TABLE `chi_tiet_lenh_dieu_phoi` (
  `id` int(11) NOT NULL,
  `maLenhDieuPhoi` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maViTri` varchar(20) NOT NULL,
  `soLuongDieuPhoi` decimal(15,3) NOT NULL,
  `soLuongThucHien` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('CHO_NHAP','DA_NHAP','LOI') NOT NULL DEFAULT 'CHO_NHAP'
) ;

--
-- Dumping data for table `chi_tiet_lenh_dieu_phoi`
--

INSERT INTO `chi_tiet_lenh_dieu_phoi` (`id`, `maLenhDieuPhoi`, `maLo`, `maSKU`, `maViTri`, `soLuongDieuPhoi`, `soLuongThucHien`, `trangThai`) VALUES
(1, 'LDP2610001', 'LO_NVL001_02', 'NVL001', 'VT_K01_01_01', 10000.000, 10000.000, 'DA_NHAP'),
(2, 'LDP2610001', 'LO_NVL001_02', 'NVL001', 'VT_K01_01_02', 10000.000, 0.000, 'CHO_NHAP'),
(3, 'LDP-261123-0001', 'LO_NVL005_02', 'NVL005', 'VT_K02_01_01', 10000.000, 0.000, 'CHO_NHAP'),
(4, 'LDP-261124-0001', 'LO_BB004_01', 'BB004', 'VT_K04_04_01', 100.000, 0.000, 'CHO_NHAP'),
(5, 'LDP-261124-0002', 'LO_BB002_01', 'BB002', 'VT_K04_01_03', 100.000, 0.000, 'CHO_NHAP');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_lenh_san_xuat`
--

CREATE TABLE `chi_tiet_lenh_san_xuat` (
  `id` int(11) NOT NULL,
  `maLenhSX` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongGiao` decimal(15,3) NOT NULL
) ;

--
-- Dumping data for table `chi_tiet_lenh_san_xuat`
--

INSERT INTO `chi_tiet_lenh_san_xuat` (`id`, `maLenhSX`, `maSKU`, `soLuongGiao`) VALUES
(1, 'LSX2610001', 'SP001', 10000.000),
(2, 'LSX-2611-0001', 'SP001', 10.000),
(3, 'LSX-2611-0002', 'SP003', 30000.000);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phan_bo`
--

CREATE TABLE `chi_tiet_phan_bo` (
  `id` int(11) NOT NULL,
  `maPhieuPhanBo` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongPhanBo` decimal(15,3) NOT NULL
) ;

--
-- Dumping data for table `chi_tiet_phan_bo`
--

INSERT INTO `chi_tiet_phan_bo` (`id`, `maPhieuPhanBo`, `maLo`, `maViTri`, `maSKU`, `soLuongPhanBo`) VALUES
(1, 'PB-261123-0001', 'LO_BB002_01', 'VT_K04_02_01', 'BB002', 10.000),
(2, 'PB-261123-0001', 'LO_BB006_01', 'VT_K04_04_03', 'BB006', 10.000),
(3, 'PB-261123-0002', 'LO_NVL001_01', 'VT_K01_01_01', 'NVL001', 2.500),
(4, 'PB-261123-0002', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 1.000),
(5, 'PB-261123-0003', 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 1.200),
(6, 'PB-261123-0003', 'LO_NVL006_01', 'VT_K02_02_01', 'NVL006', 0.400),
(7, 'PB-261123-0004', 'LO_NVL011_TEST_01', 'VT_K03_03_03', 'NVL011', 0.020),
(8, 'PB-261123-0005', 'LO_NVL002_01', 'VT_K01_02_01', 'NVL002', 4500.000),
(9, 'PB-261123-0005', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 2400.000),
(10, 'PB-261123-0006', 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 1200.000),
(11, 'PB-261123-0006', 'LO_NVL007_01', 'VT_K02_03_01', 'NVL007', 2700.000),
(12, 'PB-261123-0007', 'LO_BB005_01', 'VT_K04_04_02', 'BB005', 30000.000),
(13, 'PB-261124-0001', 'LO_NVL001_01', 'VT_K01_01_01', 'NVL001', 2500.000),
(14, 'PB-261124-0001', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 1000.000),
(15, 'PB-261124-0002', 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 1200.000),
(16, 'PB-261124-0003', 'LO_BB002_01', 'VT_K04_02_01', 'BB002', 10000.000);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_nhap_kho`
--

CREATE TABLE `chi_tiet_phieu_nhap_kho` (
  `id` int(11) NOT NULL,
  `maPhieuNhap` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `theTichDonVi` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tongTheTich` decimal(15,3) NOT NULL DEFAULT 0.000
) ;

--
-- Dumping data for table `chi_tiet_phieu_nhap_kho`
--

INSERT INTO `chi_tiet_phieu_nhap_kho` (`id`, `maPhieuNhap`, `maLo`, `maSKU`, `soLuong`, `donGia`, `thanhTien`, `theTichDonVi`, `tongTheTich`) VALUES
(1, 'YCN26100001', 'LO_NVL001_02', 'NVL001', 20000.000, 18000.00, 360000000.00, 0.002, 40.000),
(2, 'YCN26100002', 'LO_NVL005_02', 'NVL005', 10000.000, 145000.00, 1450000000.00, 0.003, 25.000),
(3, 'YCNDP-261123-915F3440CF', 'LO_BB004_01', 'BB004', 100.000, 0.00, 0.00, 0.060, 6.000),
(4, 'YCNDP-261124-9A20F208C4', 'LO_BB002_01', 'BB002', 100.000, 0.00, 0.00, 0.600, 60.000);

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_phieu_xuat_kho`
--

CREATE TABLE `chi_tiet_phieu_xuat_kho` (
  `id` int(11) NOT NULL,
  `maPhieuXuat` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `de_nghi_dieu_phoi_nhap`
--

CREATE TABLE `de_nghi_dieu_phoi_nhap` (
  `maDeNghi` varchar(30) NOT NULL,
  `loaiNguon` enum('MUA_NVL','SAN_XUAT','TRA_VE_LOI') NOT NULL,
  `maChungTuNguon` varchar(100) DEFAULT NULL,
  `maBienBanTra` varchar(32) DEFAULT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `theTichDonVi` decimal(15,3) NOT NULL,
  `tongTheTich` decimal(15,3) NOT NULL,
  `maNhanVienDeNghi` varchar(20) NOT NULL,
  `ngayDeNghi` datetime NOT NULL DEFAULT current_timestamp(),
  `ketQuaQC` enum('KHONG_AP_DUNG','CHO_QC','DAT','KHONG_DAT') NOT NULL DEFAULT 'KHONG_AP_DUNG',
  `maNhanVienQC` varchar(20) DEFAULT NULL,
  `maBienBanQC` varchar(32) DEFAULT NULL,
  `ngayQC` datetime DEFAULT NULL,
  `yKienQC` text DEFAULT NULL,
  `trangThai` enum('CHO_QC','CHO_QLK','DA_DUYET','TU_CHOI') NOT NULL,
  `maNhanVienQLK` varchar(20) DEFAULT NULL,
  `ngayDuyet` datetime DEFAULT NULL,
  `yKienQLK` text DEFAULT NULL,
  `maPhieuNhap` varchar(30) DEFAULT NULL,
  `ghiChu` text DEFAULT NULL
) ;

--
-- Dumping data for table `de_nghi_dieu_phoi_nhap`
--

INSERT INTO `de_nghi_dieu_phoi_nhap` (`maDeNghi`, `loaiNguon`, `maChungTuNguon`, `maBienBanTra`, `maSKU`, `maLo`, `maKho`, `soLuong`, `theTichDonVi`, `tongTheTich`, `maNhanVienDeNghi`, `ngayDeNghi`, `ketQuaQC`, `maNhanVienQC`, `maBienBanQC`, `ngayQC`, `yKienQC`, `trangThai`, `maNhanVienQLK`, `ngayDuyet`, `yKienQLK`, `maPhieuNhap`, `ghiChu`) VALUES
('DNDP-261123-C44FAAC070', 'MUA_NVL', 'DM-BB004-001', NULL, 'BB004', 'LO_BB004_01', 'K004', 100.000, 0.060, 6.000, 'NV001', '2026-11-23 23:42:12', 'KHONG_AP_DUNG', NULL, NULL, NULL, NULL, 'DA_DUYET', 'NV002', '2026-11-23 23:42:33', '', 'YCNDP-261123-915F3440CF', 'Nhập bổ sung 100 túi zip bạc BB004, đề nghị QA/QC kiểm tra và QLK phê duyệt điều phối vào kho K004.'),
('DNDP-261124-DD2E325CA5', 'MUA_NVL', NULL, NULL, 'BB002', 'LO_BB002_01', 'K004', 100.000, 0.600, 60.000, 'NV001', '2026-11-24 00:35:15', 'DAT', 'NV004', 'BBQC-FAA69CCDEF56', '2026-11-24 01:26:18', 'đạt', 'DA_DUYET', 'NV002', '2026-11-24 01:53:35', '', 'YCNDP-261124-9A20F208C4', '');

-- --------------------------------------------------------

--
-- Table structure for table `de_nghi_mua_nvl`
--

CREATE TABLE `de_nghi_mua_nvl` (
  `maDeNghi` varchar(50) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `maKeHoach` varchar(30) DEFAULT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayCanHang` date DEFAULT NULL,
  `trangThai` enum('CHO_DUYET','DA_DUYET','TU_CHOI','DA_HUY','DANG_MUA','HOAN_THANH') NOT NULL DEFAULT 'CHO_DUYET',
  `tongTienDuKien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `lyDo` text DEFAULT NULL
) ;

--
-- Dumping data for table `de_nghi_mua_nvl`
--

INSERT INTO `de_nghi_mua_nvl` (`maDeNghi`, `maNhanVienLap`, `maKeHoach`, `ngayLap`, `ngayCanHang`, `trangThai`, `tongTienDuKien`, `lyDo`) VALUES
('DNM-20261028-0001', 'NV001', 'KHSX001', '2026-10-28 10:00:00', '2026-11-05', 'CHO_DUYET', 450000000.00, 'Mua bổ sung Bơ lạt và Bột mì phục vụ cao điểm sản xuất Tết'),
('DNM-20261123-0001', 'NV001', 'KHSX003', '2026-11-23 16:23:56', '2026-11-30', 'CHO_DUYET', 420000.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `de_xuat_xu_ly_hang_loi`
--

CREATE TABLE `de_xuat_xu_ly_hang_loi` (
  `id` int(11) NOT NULL,
  `maDeXuat` varchar(32) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `maNhanVienLap` varchar(20) NOT NULL,
  `phuongAn` enum('TIEU_HUY','TRA_NCC') NOT NULL,
  `lyDo` text NOT NULL,
  `trangThai` enum('CHO_XU_LY','CHO_BGD_DUYET','DA_DUYET','TU_CHOI','DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  `tongGiaTri` decimal(18,2) NOT NULL DEFAULT 0.00
) ;

--
-- Dumping data for table `de_xuat_xu_ly_hang_loi`
--

INSERT INTO `de_xuat_xu_ly_hang_loi` (`id`, `maDeXuat`, `ngayLap`, `maNhanVienLap`, `phuongAn`, `lyDo`, `trangThai`, `tongGiaTri`) VALUES
(1, 'DXLH-20261028-0001', '2026-10-28 15:30:00', 'NV002', 'TIEU_HUY', 'Tiêu hủy theo quy định vệ sinh an toàn thực phẩm', 'CHO_XU_LY', 471000.00);

-- --------------------------------------------------------

--
-- Table structure for table `dinh_muc_nvl`
--

CREATE TABLE `dinh_muc_nvl` (
  `id` int(11) NOT NULL,
  `maThanhPham` varchar(30) NOT NULL,
  `maNVL` varchar(30) NOT NULL,
  `soLuongDinhMuc` decimal(15,3) NOT NULL,
  `donViTinh` varchar(30) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGUNG') NOT NULL DEFAULT 'HOAT_DONG'
) ;

--
-- Dumping data for table `dinh_muc_nvl`
--

INSERT INTO `dinh_muc_nvl` (`id`, `maThanhPham`, `maNVL`, `soLuongDinhMuc`, `donViTinh`, `trangThai`) VALUES
(1, 'SP001', 'NVL001', 0.250, 'kg', 'HOAT_DONG'),
(2, 'SP001', 'NVL005', 0.120, 'kg', 'HOAT_DONG'),
(3, 'SP001', 'NVL003', 0.100, 'kg', 'HOAT_DONG'),
(4, 'SP001', 'NVL006', 0.040, 'kg', 'HOAT_DONG'),
(5, 'SP001', 'NVL011', 0.002, 'lít', 'HOAT_DONG'),
(6, 'SP001', 'BB002', 1.000, 'cái', 'HOAT_DONG'),
(7, 'SP001', 'BB006', 1.000, 'cái', 'HOAT_DONG'),
(8, 'SP002', 'NVL003', 0.120, 'kg', 'HOAT_DONG'),
(9, 'SP002', 'NVL008', 0.050, 'kg', 'HOAT_DONG'),
(10, 'SP002', 'NVL015', 0.060, 'kg', 'HOAT_DONG'),
(11, 'SP002', 'NVL013', 0.003, 'lít', 'HOAT_DONG'),
(12, 'SP002', 'BB001', 1.000, 'cái', 'HOAT_DONG'),
(13, 'SP003', 'NVL002', 0.150, 'kg', 'HOAT_DONG'),
(14, 'SP003', 'NVL007', 0.090, 'kg', 'HOAT_DONG'),
(15, 'SP003', 'NVL003', 0.080, 'kg', 'HOAT_DONG'),
(16, 'SP003', 'NVL005', 0.040, 'kg', 'HOAT_DONG'),
(17, 'SP003', 'BB005', 1.000, 'cái', 'HOAT_DONG'),
(18, 'SP004', 'NVL009', 0.070, 'kg', 'HOAT_DONG'),
(19, 'SP004', 'NVL005', 0.050, 'kg', 'HOAT_DONG'),
(20, 'SP004', 'NVL004', 0.040, 'kg', 'HOAT_DONG'),
(21, 'SP004', 'NVL014', 0.040, 'kg', 'HOAT_DONG'),
(22, 'SP005', 'NVL010', 0.150, 'kg', 'HOAT_DONG'),
(23, 'SP005', 'NVL003', 0.080, 'kg', 'HOAT_DONG'),
(24, 'SP005', 'NVL006', 0.050, 'kg', 'HOAT_DONG'),
(25, 'SP005', 'NVL017', 0.020, 'lít', 'HOAT_DONG'),
(26, 'SP005', 'BB004', 1.000, 'cái', 'HOAT_DONG');

-- --------------------------------------------------------

--
-- Table structure for table `don_hang`
--

CREATE TABLE `don_hang` (
  `maDonHang` varchar(30) NOT NULL,
  `maKhachHang` varchar(20) NOT NULL,
  `ngayDat` date NOT NULL,
  `ngayGiaoDuKien` date NOT NULL,
  `trangThai` enum('CHO_XU_LY','CHO_SAN_XUAT','DANG_SAN_XUAT','CHO_XUAT','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_XU_LY',
  `tongTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ghiChu` text DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `don_mua_hang`
--

CREATE TABLE `don_mua_hang` (
  `maDonMua` varchar(30) NOT NULL,
  `maDeNghi` varchar(50) DEFAULT NULL,
  `maNCC` varchar(20) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `ngayDat` date NOT NULL,
  `ngayGiaoDuKien` date DEFAULT NULL,
  `trangThai` enum('CHO_DUYET','DA_DUYET','DANG_GIAO','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `tongTien` decimal(18,2) NOT NULL DEFAULT 0.00
) ;

-- --------------------------------------------------------

--
-- Table structure for table `giao_dich_kho`
--

CREATE TABLE `giao_dich_kho` (
  `maGiaoDich` bigint(20) NOT NULL,
  `loaiGiaoDich` enum('NHAP','XUAT','DIEU_CHUYEN','PHAN_BO_GIU_CHO','DIEU_CHINH_KIEM_KE') NOT NULL,
  `maChungTu` varchar(50) NOT NULL,
  `loaiChungTu` varchar(50) NOT NULL,
  `ngayGiaoDich` datetime NOT NULL DEFAULT current_timestamp(),
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongThayDoi` decimal(15,3) NOT NULL,
  `tonTruocGiaoDich` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonSauGiaoDich` decimal(15,3) NOT NULL DEFAULT 0.000,
  `maNhanVien` varchar(20) NOT NULL,
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `giao_dich_kho`
--

INSERT INTO `giao_dich_kho` (`maGiaoDich`, `loaiGiaoDich`, `maChungTu`, `loaiChungTu`, `ngayGiaoDich`, `maLo`, `maViTri`, `maSKU`, `soLuongThayDoi`, `tonTruocGiaoDich`, `tonSauGiaoDich`, `maNhanVien`, `ghiChu`) VALUES
(1, 'PHAN_BO_GIU_CHO', 'PB-261123-0001', 'PHIEU_PHAN_BO', '2026-11-23 19:57:05', 'LO_BB002_01', 'VT_K04_02_01', 'BB002', 10.000, 0.000, 10.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(2, 'PHAN_BO_GIU_CHO', 'PB-261123-0001', 'PHIEU_PHAN_BO', '2026-11-23 19:57:05', 'LO_BB006_01', 'VT_K04_04_03', 'BB006', 10.000, 0.000, 10.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(3, 'PHAN_BO_GIU_CHO', 'PB-261123-0002', 'PHIEU_PHAN_BO', '2026-11-23 20:57:43', 'LO_NVL001_01', 'VT_K01_01_01', 'NVL001', 2.500, 0.000, 2.500, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(4, 'PHAN_BO_GIU_CHO', 'PB-261123-0002', 'PHIEU_PHAN_BO', '2026-11-23 20:57:43', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 1.000, 0.000, 1.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(5, 'PHAN_BO_GIU_CHO', 'PB-261123-0003', 'PHIEU_PHAN_BO', '2026-11-23 20:57:43', 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 1.200, 0.000, 1.200, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(6, 'PHAN_BO_GIU_CHO', 'PB-261123-0003', 'PHIEU_PHAN_BO', '2026-11-23 20:57:43', 'LO_NVL006_01', 'VT_K02_02_01', 'NVL006', 0.400, 0.000, 0.400, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(7, 'PHAN_BO_GIU_CHO', 'PB-261123-0004', 'PHIEU_PHAN_BO', '2026-11-23 20:57:43', 'LO_NVL011_TEST_01', 'VT_K03_03_03', 'NVL011', 0.020, 0.000, 0.020, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),
(8, 'PHAN_BO_GIU_CHO', 'PB-261123-0005', 'PHIEU_PHAN_BO', '2026-11-23 21:16:03', 'LO_NVL002_01', 'VT_K01_02_01', 'NVL002', 4500.000, 0.000, 4500.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),
(9, 'PHAN_BO_GIU_CHO', 'PB-261123-0005', 'PHIEU_PHAN_BO', '2026-11-23 21:16:03', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 2400.000, 1.000, 2401.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),
(10, 'PHAN_BO_GIU_CHO', 'PB-261123-0006', 'PHIEU_PHAN_BO', '2026-11-23 21:16:03', 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 1200.000, 1.200, 1201.200, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),
(11, 'PHAN_BO_GIU_CHO', 'PB-261123-0006', 'PHIEU_PHAN_BO', '2026-11-23 21:16:03', 'LO_NVL007_01', 'VT_K02_03_01', 'NVL007', 2700.000, 0.000, 2700.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),
(12, 'PHAN_BO_GIU_CHO', 'PB-261123-0007', 'PHIEU_PHAN_BO', '2026-11-23 21:16:03', 'LO_BB005_01', 'VT_K04_04_02', 'BB005', 30000.000, 0.000, 30000.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),
(13, 'PHAN_BO_GIU_CHO', 'PB-261124-0001', 'PHIEU_PHAN_BO', '2026-11-24 00:38:39', 'LO_NVL001_01', 'VT_K01_01_01', 'NVL001', 2500.000, 2.500, 2502.500, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX2610001'),
(14, 'PHAN_BO_GIU_CHO', 'PB-261124-0001', 'PHIEU_PHAN_BO', '2026-11-24 00:38:39', 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 1000.000, 2401.000, 3401.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX2610001'),
(15, 'PHAN_BO_GIU_CHO', 'PB-261124-0002', 'PHIEU_PHAN_BO', '2026-11-24 00:38:39', 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 1200.000, 1201.200, 2401.200, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX2610001'),
(16, 'PHAN_BO_GIU_CHO', 'PB-261124-0003', 'PHIEU_PHAN_BO', '2026-11-24 00:38:39', 'LO_BB002_01', 'VT_K04_02_01', 'BB002', 10000.000, 10.000, 10010.000, 'NV002', 'Phân bổ giữ chỗ cho lệnh LSX2610001');

-- --------------------------------------------------------

--
-- Table structure for table `hang_loi_hong`
--

CREATE TABLE `hang_loi_hong` (
  `maHangLoi` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maLo` varchar(30) DEFAULT NULL,
  `maKho` varchar(20) NOT NULL,
  `nguonGoc` varchar(150) NOT NULL,
  `maChungTuNguon` varchar(40) NOT NULL,
  `ngayGhiNhan` date NOT NULL,
  `nguyenNhan` varchar(500) NOT NULL,
  `soLuongLoiHong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `trangThai` enum('CHO_XU_LY','DANG_XU_LY','DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY'
) ;

--
-- Dumping data for table `hang_loi_hong`
--

INSERT INTO `hang_loi_hong` (`maHangLoi`, `maSKU`, `maLo`, `maKho`, `nguonGoc`, `maChungTuNguon`, `ngayGhiNhan`, `nguyenNhan`, `soLuongLoiHong`, `donGia`, `trangThai`) VALUES
('HL001', 'NVL001', 'LO_NVL001_CL', 'K_LOI', 'Nhập kho từ NCC An Phát', 'YCN26100005', '2026-10-20', 'Rách bao bì do va chạm xe nâng trong quá trình bốc dỡ', 18.000, 18000.00, 'CHO_XU_LY'),
('HL002', 'NVL005', 'LO_NVL005_CL', 'K_LOI', 'Kho lạnh phát hiện', 'BBQC-2610-02', '2026-10-22', 'Móp thùng carton biến dạng nhiệt', 25.000, 145000.00, 'CHO_XU_LY');

-- --------------------------------------------------------

--
-- Table structure for table `ke_hoach_san_xuat`
--

CREATE TABLE `ke_hoach_san_xuat` (
  `maKeHoach` varchar(30) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `maXuong` varchar(20) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayBatDau` date NOT NULL,
  `ngayHoanThanh` date NOT NULL,
  `trangThai` enum('CHO_DUYET','DA_DUYET','TU_CHOI','DA_HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ke_hoach_san_xuat`
--

INSERT INTO `ke_hoach_san_xuat` (`maKeHoach`, `maNhanVienLap`, `maXuong`, `ngayLap`, `ngayBatDau`, `ngayHoanThanh`, `trangThai`, `ghiChu`) VALUES
('KHSX001', 'NV001', 'XSX001', '2026-10-15 08:30:00', '2026-11-01', '2026-11-15', 'DA_DUYET', 'Kế hoạch sản xuất Bánh quy bơ hộp thiếc phục vụ dịp Tết 2027'),
('KHSX002', 'NV001', 'XSX002', '2026-10-16 09:00:00', '2026-11-05', '2026-11-20', 'DA_DUYET', 'Kế hoạch sản xuất Kẹo dẻo dâu tây cung ứng hệ thống siêu thị'),
('KHSX003', 'NV001', 'XSX003', '2026-10-20 10:15:00', '2026-11-10', '2026-11-25', 'DA_DUYET', 'Kế hoạch sản xuất Bánh bông lan trứng tươi theo đơn WinMart'),
('KHSX004', 'NV001', 'XSX001', '2026-10-25 14:00:00', '2026-11-15', '2026-11-30', 'CHO_DUYET', 'Kế hoạch bổ sung bánh quy dự phòng thiếu hụt');

-- --------------------------------------------------------

--
-- Table structure for table `khach_hang`
--

CREATE TABLE `khach_hang` (
  `maKhachHang` varchar(20) NOT NULL,
  `tenKhachHang` varchar(200) NOT NULL,
  `diaChi` varchar(255) DEFAULT NULL,
  `soDienThoai` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGUNG') NOT NULL DEFAULT 'HOAT_DONG'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `khach_hang`
--

INSERT INTO `khach_hang` (`maKhachHang`, `tenKhachHang`, `diaChi`, `soDienThoai`, `email`, `trangThai`) VALUES
('KH001', 'Hệ thống Siêu thị WinMart Toàn Quốc', 'Thảo Điền, TP. Thủ Đức, TP.HCM', '0912345678', 'purchasing@winmart.vn', 'HOAT_DONG'),
('KH002', 'Chuỗi Cửa hàng Tiện lợi Circle K', 'Quận 4, TP.HCM', '0913456789', 'order@circlek.com.vn', 'HOAT_DONG'),
('KH003', 'Đại lý Phân phối Bánh kẹo Miền Nam', 'Bình Chánh, TP.HCM', '0914567890', 'miennam@distributor.vn', 'HOAT_DONG'),
('KH004', 'Công ty Bách Hóa Xanh Toàn Quốc', 'Quận 7, TP.HCM', '0915678901', 'supply@bachhoaxanh.com', 'HOAT_DONG'),
('KH005', 'Siêu thị Lotte Mart Nam Sài Gòn', 'Quận 7, TP.HCM', '0916789012', 'lotte@mart.vn', 'HOAT_DONG'),
('KH006', 'Công ty Xuất Nhập Khẩu Bánh Kẹo Asia', 'Quận 1, TP.HCM', '0917890123', 'export@asiafood.com', 'HOAT_DONG');

-- --------------------------------------------------------

--
-- Table structure for table `kho`
--

CREATE TABLE `kho` (
  `maKho` varchar(20) NOT NULL,
  `tenKho` varchar(150) NOT NULL,
  `loaiKho` varchar(50) NOT NULL DEFAULT 'KHO_NVL',
  `diaDiem` varchar(255) DEFAULT NULL,
  `sucChuaToiDa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaSuDung` decimal(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaHenNhap` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('HOAT_DONG','BAO_TRI','NGUNG') NOT NULL DEFAULT 'HOAT_DONG'
) ;

--
-- Dumping data for table `kho`
--

INSERT INTO `kho` (`maKho`, `tenKho`, `loaiKho`, `diaDiem`, `sucChuaToiDa`, `sucChuaDaSuDung`, `sucChuaDaHenNhap`, `trangThai`) VALUES
('K_LOI', 'Kho Cách Ly Hàng Lỗi Hỏng Chờ Xử Lý', 'KHO_CACH_LY', 'Khu Cô Lập An Toàn Sinh Học E', 1000000.000, 80000.000, 0.000, 'HOAT_DONG'),
('K_TP01', 'Kho Thành Phẩm Bánh Quy Cao Cấp', 'KHO_THANH_PHAM', 'Khu C - Tầng 1 Kho Trung Tâm', 3000000.000, 850000.000, 0.000, 'HOAT_DONG'),
('K_TP02', 'Kho Thành Phẩm Kẹo Dẻo & Kẹo Mềm', 'KHO_THANH_PHAM', 'Khu C - Tầng 2 Kho Trung Tâm', 2500000.000, 620000.000, 0.000, 'HOAT_DONG'),
('K_TP03', 'Kho Thành Phẩm Bánh Bông Lan Tươi', 'KHO_THANH_PHAM', 'Khu C - Tầng 3 Kho Trung Tâm', 2000000.000, 400000.000, 0.000, 'HOAT_DONG'),
('K_TP04', 'Kho Trung Chuyển & Phân Phối Nam', 'KHO_THANH_PHAM', 'Khu D - Sảnh Xuất Hàng Nhanh', 4000000.000, 1100000.000, 0.000, 'HOAT_DONG'),
('K_TP05', 'Kho Đóng Container Hàng Xuất Khẩu', 'KHO_THANH_PHAM', 'Khu D - Cầu Cảng Khô Quốc Tế', 3500000.000, 950000.000, 0.000, 'HOAT_DONG'),
('K001', 'Kho Tổng NVL Khô (Bột & Đường)', 'KHO_NVL', 'Khu A - Tòa Nhà Kho NVL 01', 5000000.000, 1250000.000, 0.000, 'HOAT_DONG'),
('K002', 'Kho Lạnh NVL (Bơ, Sữa, Trứng)', 'KHO_NVL', 'Khu A - Hầm Lạnh Tiêu Chuẩn', 2000000.000, 450000.000, 10000.000, 'HOAT_DONG'),
('K003', 'Kho Hương Liệu & Phụ Gia Bánh Kẹo', 'KHO_NVL', 'Khu A - Phòng Độc Lập Khí Lọc', 1000000.000, 220000.000, 0.000, 'HOAT_DONG'),
('K004', 'Kho Bao Bì, Hộp Thiếc & Carton', 'KHO_BAO_BI', 'Khu B - Nhà Kho Phụ Số 01', 4000000.000, 1600000.000, 66.000, 'HOAT_DONG'),
('K005', 'Kho Dự Phòng & NVL Chờ Kiểm Định', 'KHO_NVL', 'Khu B - Sảnh Đệm Logistics', 2000000.000, 300000.000, 0.000, 'HOAT_DONG');

-- --------------------------------------------------------

--
-- Table structure for table `lenh_dieu_phoi_kho`
--

CREATE TABLE `lenh_dieu_phoi_kho` (
  `maLenhDieuPhoi` varchar(30) NOT NULL,
  `maPhieuNhap` varchar(30) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `ngayPhatLenh` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayHoanThanh` datetime DEFAULT NULL,
  `maNhanVienPhatLenh` varchar(20) NOT NULL,
  `maNhanVienThucHien` varchar(20) NOT NULL,
  `trangThai` enum('CHO_THUC_HIEN','DANG_THUC_HIEN','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_THUC_HIEN',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lenh_dieu_phoi_kho`
--

INSERT INTO `lenh_dieu_phoi_kho` (`maLenhDieuPhoi`, `maPhieuNhap`, `maKho`, `ngayPhatLenh`, `ngayHoanThanh`, `maNhanVienPhatLenh`, `maNhanVienThucHien`, `trangThai`, `ghiChu`) VALUES
('LDP-261123-0001', 'YCN26100002', 'K002', '2026-11-23 14:07:49', NULL, 'NV002', 'NV003', 'DANG_THUC_HIEN', ''),
('LDP-261124-0001', 'YCNDP-261123-915F3440CF', 'K004', '2026-11-24 01:43:19', NULL, 'NV002', 'NV003', 'CHO_THUC_HIEN', ''),
('LDP-261124-0002', 'YCNDP-261124-9A20F208C4', 'K004', '2026-11-24 01:53:43', NULL, 'NV002', 'NV003', 'CHO_THUC_HIEN', ''),
('LDP2610001', 'YCN26100001', 'K001', '2026-10-28 09:45:00', NULL, 'NV002', 'NV003', 'DANG_THUC_HIEN', 'Giao cho NVK Đình Trí thực hiện xếp kho');

--
-- Triggers `lenh_dieu_phoi_kho`
--
DELIMITER $$
CREATE TRIGGER `trg_qc_truoc_phat_dieu_phoi` BEFORE INSERT ON `lenh_dieu_phoi_kho` FOR EACH ROW BEGIN
    CALL sp_qc_kiem_tra_chung_tu(
        'NHAP',
        NEW.maPhieuNhap,
        1
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `lenh_san_xuat`
--

CREATE TABLE `lenh_san_xuat` (
  `maLenhSX` varchar(30) NOT NULL,
  `maKeHoach` varchar(30) NOT NULL,
  `maXuong` varchar(20) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayBatDau` date NOT NULL,
  `ngayHoanThanh` date NOT NULL,
  `trangThai` enum('CHO_PHAT','DA_PHAT','DANG_PHAN_BO','DANG_SAN_XUAT','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_PHAT',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lenh_san_xuat`
--

INSERT INTO `lenh_san_xuat` (`maLenhSX`, `maKeHoach`, `maXuong`, `maNhanVienLap`, `ngayLap`, `ngayBatDau`, `ngayHoanThanh`, `trangThai`, `ghiChu`) VALUES
('LSX-2611-0001', 'KHSX001', 'XSX001', 'NV001', '2026-11-23 16:35:17', '2026-11-23', '2026-11-26', 'DANG_PHAN_BO', ''),
('LSX-2611-0002', 'KHSX003', 'XSX003', 'NV001', '2026-11-23 16:35:37', '2026-11-23', '2026-11-26', 'DANG_PHAN_BO', ''),
('LSX2610001', 'KHSX001', 'XSX001', 'NV001', '2026-10-28 14:00:00', '2026-11-01', '2026-11-05', 'DANG_PHAN_BO', 'Lệnh đợt 1 sản xuất 10,000 hộp Bánh quy bơ');

-- --------------------------------------------------------

--
-- Table structure for table `lo_hang`
--

CREATE TABLE `lo_hang` (
  `maLo` varchar(30) NOT NULL,
  `soLo` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `ngaySanXuat` date DEFAULT NULL,
  `ngayNhap` date NOT NULL DEFAULT curdate(),
  `ngayHetHan` date DEFAULT NULL,
  `trangThaiChatLuong` enum('CHO_KIEM','DAT','KHONG_DAT','CACH_LY') NOT NULL DEFAULT 'CHO_KIEM',
  `trangThai` enum('HOAT_DONG','TAM_KHOA','DA_XUAT_HET','HUY') NOT NULL DEFAULT 'HOAT_DONG'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lo_hang`
--

INSERT INTO `lo_hang` (`maLo`, `soLo`, `maSKU`, `ngaySanXuat`, `ngayNhap`, `ngayHetHan`, `trangThaiChatLuong`, `trangThai`) VALUES
('LO_BB001_01', 'BB1-2608-01', 'BB001', '2026-08-01', '2026-08-10', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB001_02', 'BB1-2610-02', 'BB001', '2026-10-01', '2026-10-12', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB002_01', 'BB2-2608-01', 'BB002', '2026-08-15', '2026-08-25', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB002_02', 'BB2-2610-02', 'BB002', '2026-10-05', '2026-10-15', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB003_01', 'BB3-2609-01', 'BB003', '2026-09-01', '2026-09-10', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB003_02', 'BB3-2610-02', 'BB003', '2026-10-15', '2026-10-25', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB004_01', 'BB4-2609-01', 'BB004', '2026-09-10', '2026-09-20', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB005_01', 'BB5-2609-01', 'BB005', '2026-09-15', '2026-09-25', NULL, 'DAT', 'HOAT_DONG'),
('LO_BB006_01', 'BB6-2609-01', 'BB006', '2026-09-20', '2026-09-30', NULL, 'DAT', 'HOAT_DONG'),
('LO_NVL001_01', 'BM8-2609-01', 'NVL001', '2026-08-20', '2026-09-01', '2026-12-05', 'DAT', 'HOAT_DONG'),
('LO_NVL001_02', 'BM8-2609-02', 'NVL001', '2026-09-10', '2026-09-20', '2027-01-15', 'DAT', 'HOAT_DONG'),
('LO_NVL001_03', 'BM8-2610-03', 'NVL001', '2026-10-01', '2026-10-10', '2027-04-30', 'DAT', 'HOAT_DONG'),
('LO_NVL001_04', 'BM8-2610-04', 'NVL001', '2026-10-15', '2026-10-25', '2027-10-31', 'DAT', 'HOAT_DONG'),
('LO_NVL001_05', 'BM8-2611-05', 'NVL001', '2026-11-01', '2026-11-08', '2028-05-30', 'DAT', 'HOAT_DONG'),
('LO_NVL001_CL', 'BM8-2609-CL', 'NVL001', '2026-08-15', '2026-08-25', '2026-12-25', 'CACH_LY', 'HOAT_DONG'),
('LO_NVL002_01', 'BM11-2609-01', 'NVL002', '2026-08-15', '2026-08-25', '2026-12-20', 'DAT', 'HOAT_DONG'),
('LO_NVL002_02', 'BM11-2610-02', 'NVL002', '2026-09-15', '2026-09-25', '2027-03-31', 'DAT', 'HOAT_DONG'),
('LO_NVL002_03', 'BM11-2610-03', 'NVL002', '2026-10-10', '2026-10-18', '2027-09-30', 'DAT', 'HOAT_DONG'),
('LO_NVL002_04', 'BM11-2611-04', 'NVL002', '2026-10-28', '2026-11-05', '2028-02-28', 'DAT', 'HOAT_DONG'),
('LO_NVL003_01', 'DRE-2608-01', 'NVL003', '2026-07-15', '2026-07-25', '2026-12-10', 'DAT', 'HOAT_DONG'),
('LO_NVL003_02', 'DRE-2609-02', 'NVL003', '2026-08-20', '2026-09-01', '2027-02-28', 'DAT', 'HOAT_DONG'),
('LO_NVL003_03', 'DRE-2610-03', 'NVL003', '2026-09-25', '2026-10-05', '2027-08-31', 'DAT', 'HOAT_DONG'),
('LO_NVL003_04', 'DRE-2610-04', 'NVL003', '2026-10-15', '2026-10-22', '2028-04-30', 'DAT', 'HOAT_DONG'),
('LO_NVL003_05', 'DRE-2611-05', 'NVL003', '2026-11-01', '2026-11-10', '2028-12-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_01', 'BO-2608-01', 'NVL005', '2026-07-20', '2026-08-05', '2026-11-30', 'DAT', 'HOAT_DONG'),
('LO_NVL005_02', 'BO-2609-02', 'NVL005', '2026-08-25', '2026-09-10', '2026-12-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_03', 'BO-2610-03', 'NVL005', '2026-09-20', '2026-10-02', '2027-03-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_04', 'BO-2610-04', 'NVL005', '2026-10-15', '2026-10-26', '2027-08-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_CL', 'BO-2609-CL', 'NVL005', '2026-08-10', '2026-08-20', '2027-01-15', 'CACH_LY', 'HOAT_DONG'),
('LO_NVL006_01', 'SB-2608-01', 'NVL006', '2026-07-10', '2026-07-25', '2027-01-20', 'DAT', 'HOAT_DONG'),
('LO_NVL006_02', 'SB-2609-02', 'NVL006', '2026-08-20', '2026-09-05', '2027-06-30', 'DAT', 'HOAT_DONG'),
('LO_NVL006_03', 'SB-2610-03', 'NVL006', '2026-09-25', '2026-10-08', '2027-12-31', 'DAT', 'HOAT_DONG'),
('LO_NVL006_04', 'SB-2611-04', 'NVL006', '2026-10-20', '2026-11-02', '2028-06-30', 'DAT', 'HOAT_DONG'),
('LO_NVL007_01', 'TG-2610-01', 'NVL007', '2026-10-20', '2026-10-22', '2026-11-28', 'DAT', 'HOAT_DONG'),
('LO_NVL007_02', 'TG-2610-02', 'NVL007', '2026-10-28', '2026-10-30', '2026-12-10', 'DAT', 'HOAT_DONG'),
('LO_NVL007_03', 'TG-2611-03', 'NVL007', '2026-11-05', '2026-11-07', '2026-12-25', 'DAT', 'HOAT_DONG'),
('LO_NVL008_01', 'GL-2608-01', 'NVL008', '2026-07-15', '2026-08-01', '2027-03-31', 'DAT', 'HOAT_DONG'),
('LO_NVL008_02', 'GL-2610-02', 'NVL008', '2026-09-20', '2026-10-05', '2028-01-31', 'DAT', 'HOAT_DONG'),
('LO_NVL009_01', 'CC-2608-01', 'NVL009', '2026-08-01', '2026-08-15', '2027-04-30', 'DAT', 'HOAT_DONG'),
('LO_NVL009_02', 'CC-2610-02', 'NVL009', '2026-10-01', '2026-10-15', '2028-05-30', 'DAT', 'HOAT_DONG'),
('LO_NVL010_01', 'ND-2609-01', 'NVL010', '2026-08-25', '2026-09-05', '2027-02-28', 'DAT', 'HOAT_DONG'),
('LO_NVL010_02', 'ND-2610-02', 'NVL010', '2026-10-10', '2026-10-20', '2027-08-31', 'DAT', 'HOAT_DONG'),
('LO_NVL011_TEST_01', 'VANI-TEST-01', 'NVL011', NULL, '2026-11-23', '2027-12-31', 'DAT', 'HOAT_DONG'),
('LO_SP001_01', 'BQ-2609-01', 'SP001', '2026-09-15', '2026-09-16', '2027-03-15', 'DAT', 'HOAT_DONG'),
('LO_SP001_02', 'BQ-2610-02', 'SP001', '2026-10-10', '2026-10-11', '2027-06-10', 'DAT', 'HOAT_DONG'),
('LO_SP001_03', 'BQ-2611-03', 'SP001', '2026-11-01', '2026-11-02', '2027-11-01', 'DAT', 'HOAT_DONG'),
('LO_SP002_01', 'KD-2609-01', 'SP002', '2026-09-20', '2026-09-21', '2027-05-20', 'DAT', 'HOAT_DONG'),
('LO_SP002_02', 'KD-2610-02', 'SP002', '2026-10-15', '2026-10-16', '2027-09-15', 'DAT', 'HOAT_DONG'),
('LO_SP003_01', 'BL-2610-01', 'SP003', '2026-10-15', '2026-10-16', '2026-12-15', 'DAT', 'HOAT_DONG'),
('LO_SP003_02', 'BL-2610-02', 'SP003', '2026-10-28', '2026-10-29', '2026-12-28', 'DAT', 'HOAT_DONG'),
('LO_SP004_01', 'SC-2609-01', 'SP004', '2026-09-10', '2026-09-11', '2027-07-10', 'DAT', 'HOAT_DONG'),
('LO_SP005_01', 'DU-2609-01', 'SP005', '2026-09-18', '2026-09-19', '2027-06-18', 'DAT', 'HOAT_DONG');

-- --------------------------------------------------------

--
-- Table structure for table `mat_hang`
--

CREATE TABLE `mat_hang` (
  `maSKU` varchar(30) NOT NULL,
  `tenHang` varchar(200) NOT NULL,
  `loaiHang` enum('NGUYEN_VAT_LIEU','THANH_PHAM','BAO_BI') NOT NULL,
  `nhomHang` varchar(100) DEFAULT NULL,
  `donViTinh` varchar(30) NOT NULL,
  `quyCachDongGoi` varchar(100) DEFAULT NULL,
  `giaNhap` decimal(18,2) NOT NULL DEFAULT 0.00,
  `giaBan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tonToiThieu` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonToiDa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `coHanSuDung` tinyint(1) NOT NULL DEFAULT 1,
  `soNgayCanhBaoHetHan` int(11) NOT NULL DEFAULT 30,
  `moTa` text DEFAULT NULL,
  `maNCC` varchar(20) DEFAULT NULL,
  `trangThai` varchar(30) NOT NULL DEFAULT 'DANG_KINH_DOANH'
) ;

--
-- Dumping data for table `mat_hang`
--

INSERT INTO `mat_hang` (`maSKU`, `tenHang`, `loaiHang`, `nhomHang`, `donViTinh`, `quyCachDongGoi`, `giaNhap`, `giaBan`, `tonToiThieu`, `tonToiDa`, `coHanSuDung`, `soNgayCanhBaoHetHan`, `moTa`, `maNCC`, `trangThai`) VALUES
('BB001', 'Màng nhôm phức hợp in màu 250g', 'BAO_BI', 'Bao bì mềm', 'cái', 'Cuộn 5000 cái', 1200.00, 0.00, 100000.000, 3000000.000, 0, 0, 'Màng túi nhôm cản ẩm kẹo dẻo', NULL, 'DANG_KINH_DOANH'),
('BB002', 'Hộp thiếc tròn cao cấp 500g', 'BAO_BI', 'Bao bì kim loại', 'cái', 'Kiện 100 cái', 16500.00, 0.00, 50000.000, 1500000.000, 0, 0, 'Hộp thiếc dập nổi hoa văn Marvel', NULL, 'DANG_KINH_DOANH'),
('BB003', 'Thùng carton sóng 5 lớp chịu lực', 'BAO_BI', 'Thùng carton', 'cái', 'Bó 50 cái', 12500.00, 0.00, 30000.000, 1000000.000, 0, 0, 'Thùng đóng hàng xuất xưởng tiêu chuẩn', NULL, 'DANG_KINH_DOANH'),
('BB004', 'Túi zip bạc đáy đứng 300g', 'BAO_BI', 'Bao bì mềm', 'cái', 'Kiện 1000 cái', 2200.00, 0.00, 50000.000, 1500000.000, 0, 0, 'Túi zip bảo quản kẹo dừa sấy giòn', NULL, 'DANG_KINH_DOANH'),
('BB005', 'Hộp giấy Ivory in offset 360g', 'BAO_BI', 'Hộp giấy', 'cái', 'Kiện 200 cái', 4500.00, 0.00, 40000.000, 1000000.000, 0, 0, 'Hộp giấy đựng bánh bông lan trứng tươi', NULL, 'DANG_KINH_DOANH'),
('BB006', 'Khay nhựa định hình PET', 'BAO_BI', 'Khay nhựa', 'cái', 'Kiện 500 cái', 800.00, 0.00, 80000.000, 2000000.000, 0, 0, 'Khay giữ bánh quy bơ định hình', NULL, 'DANG_KINH_DOANH'),
('BB007', 'Cuộn màng co nhiệt POF 19 micron', 'BAO_BI', 'Màng co', 'cuộn', 'Cuộn 1000m', 450000.00, 0.00, 1000.000, 30000.000, 0, 0, 'Màng co bọc ngoài bảo vệ hộp thiếc', NULL, 'DANG_KINH_DOANH'),
('NVL001', 'Bột mì số 8 thượng hạng', 'NGUYEN_VAT_LIEU', 'Bột các loại', 'kg', 'Bao 25kg', 18000.00, 0.00, 50000.000, 1000000.000, 1, 45, 'Bột mì chuyên dụng làm bánh quy bơ giòn xốp', NULL, 'DANG_KINH_DOANH'),
('NVL002', 'Bột mì đa dụng số 11', 'NGUYEN_VAT_LIEU', 'Bột các loại', 'kg', 'Bao 25kg', 19500.00, 0.00, 40000.000, 800000.000, 1, 45, 'Bột mì làm bánh bông lan xốp mềm', NULL, 'DANG_KINH_DOANH'),
('NVL003', 'Đường tinh luyện RE cao cấp', 'NGUYEN_VAT_LIEU', 'Chất tạo ngọt', 'kg', 'Bao 50kg', 22000.00, 0.00, 60000.000, 1200000.000, 1, 60, 'Đường RE tinh khiết độ ngọt chuẩn', NULL, 'DANG_KINH_DOANH'),
('NVL004', 'Đường bột làm bánh (Icing)', 'NGUYEN_VAT_LIEU', 'Chất tạo ngọt', 'kg', 'Bao 20kg', 26000.00, 0.00, 20000.000, 400000.000, 1, 60, 'Đường xay mịn có 3% tinh bột bắp', NULL, 'DANG_KINH_DOANH'),
('NVL005', 'Bơ lạt Anchor New Zealand', 'NGUYEN_VAT_LIEU', 'Bơ & Chất béo', 'kg', 'Thùng 25kg', 145000.00, 0.00, 30000.000, 500000.000, 1, 30, 'Bơ lạt tự nhiên độ béo 82.9%', NULL, 'DANG_KINH_DOANH'),
('NVL006', 'Sữa bột nguyên kem NZ', 'NGUYEN_VAT_LIEU', 'Sữa & Béo', 'kg', 'Bao 25kg', 95000.00, 0.00, 25000.000, 400000.000, 1, 60, 'Sữa bột sấy phun thơm béo tự nhiên', NULL, 'DANG_KINH_DOANH'),
('NVL007', 'Trứng gà thanh trùng', 'NGUYEN_VAT_LIEU', 'Trứng tươi', 'kg', 'Can 20kg', 42000.00, 0.00, 15000.000, 200000.000, 1, 15, 'Trứng gà tươi xử lý thanh trùng UHT', NULL, 'DANG_KINH_DOANH'),
('NVL008', 'Gelatin lá thực phẩm 200 Bloom', 'NGUYEN_VAT_LIEU', 'Phụ gia kẹo', 'kg', 'Thùng 20kg', 185000.00, 0.00, 10000.000, 200000.000, 1, 90, 'Gelatin lá tạo độ dai dẻo chuẩn cho kẹo', NULL, 'DANG_KINH_DOANH'),
('NVL009', 'Bột Cacao Puratos hảo hạng', 'NGUYEN_VAT_LIEU', 'Hương & Vị', 'kg', 'Thùng 25kg', 135000.00, 0.00, 10000.000, 250000.000, 1, 90, 'Bột cacao kiềm hóa màu nâu sẫm', NULL, 'DANG_KINH_DOANH'),
('NVL010', 'Nước cốt dừa đậm đặc Bến Tre', 'NGUYEN_VAT_LIEU', 'Hương & Vị', 'kg', 'Thùng 20kg', 48000.00, 0.00, 12000.000, 250000.000, 1, 30, 'Nước cốt dừa nguyên chất tiệt trùng', NULL, 'DANG_KINH_DOANH'),
('NVL011', 'Tinh dầu vani tự nhiên Pháp', 'NGUYEN_VAT_LIEU', 'Hương liệu', 'lít', 'Chai 5 lít', 320000.00, 0.00, 2000.000, 50000.000, 1, 90, 'Tinh dầu vani chiết xuất tự nhiên', NULL, 'DANG_KINH_DOANH'),
('NVL012', 'Muối tinh sấy thực phẩm', 'NGUYEN_VAT_LIEU', 'Gia vị', 'kg', 'Bao 50kg', 6000.00, 0.00, 10000.000, 100000.000, 1, 120, 'Muối sấy tinh khiết NaCl 99.5%', NULL, 'DANG_KINH_DOANH'),
('NVL013', 'Hương dâu tây tự nhiên', 'NGUYEN_VAT_LIEU', 'Hương liệu', 'lít', 'Can 10 lít', 280000.00, 0.00, 1500.000, 30000.000, 1, 90, 'Hương dâu tự nhiên thực phẩm', NULL, 'DANG_KINH_DOANH'),
('NVL014', 'Hạt hạnh nhân lát nướng', 'NGUYEN_VAT_LIEU', 'Hạt dinh dưỡng', 'kg', 'Thùng 10kg', 210000.00, 0.00, 5000.000, 80000.000, 1, 60, 'Hạnh nhân nướng giòn lát mỏng', NULL, 'DANG_KINH_DOANH'),
('NVL015', 'Mạch nha Maltose dẻo', 'NGUYEN_VAT_LIEU', 'Chất tạo ngọt', 'kg', 'Thùng 25kg', 28000.00, 0.00, 20000.000, 300000.000, 1, 90, 'Mạch nha tạo độ bóng dẻo cho kẹo', NULL, 'DANG_KINH_DOANH'),
('NVL016', 'Bột nở Baking Powder Đức', 'NGUYEN_VAT_LIEU', 'Phụ gia', 'kg', 'Thùng 25kg', 52000.00, 0.00, 3000.000, 50000.000, 1, 90, 'Bột nở tạo độ xốp cho bánh quy', NULL, 'DANG_KINH_DOANH'),
('NVL017', 'Dầu dừa tinh luyện nguyên chất', 'NGUYEN_VAT_LIEU', 'Chất béo', 'lít', 'Can 20 lít', 65000.00, 0.00, 5000.000, 100000.000, 1, 90, 'Dầu dừa tinh khiết làm mềm kẹo dừa', NULL, 'DANG_KINH_DOANH'),
('NVL018', 'Màu thực phẩm tự nhiên Cam Xoài', 'NGUYEN_VAT_LIEU', 'Phụ gia', 'kg', 'Chai 1kg', 350000.00, 0.00, 1000.000, 20000.000, 1, 120, 'Màu tự nhiên chiết xuất cà rốt', NULL, 'DANG_KINH_DOANH'),
('SP001', 'Bánh quy bơ Marvel Classic 500g', 'THANH_PHAM', 'Bánh quy', 'hộp', 'Thùng 12 hộp', 0.00, 85000.00, 10000.000, 500000.000, 1, 45, 'Bánh quy bơ hộp thiếc truyền thống', NULL, 'DANG_KINH_DOANH'),
('SP002', 'Kẹo dẻo dâu tây Jelly Berry 250g', 'THANH_PHAM', 'Kẹo dẻo', 'gói', 'Thùng 24 gói', 0.00, 32000.00, 20000.000, 800000.000, 1, 60, 'Kẹo dẻo hương dâu tự nhiên ngọt thanh', NULL, 'DANG_KINH_DOANH'),
('SP003', 'Bánh bông lan trứng tươi 360g', 'THANH_PHAM', 'Bánh bông lan', 'hộp', 'Thùng 16 hộp', 0.00, 48000.00, 15000.000, 600000.000, 1, 20, 'Bánh bông lan xốp mềm đượm vị trứng', NULL, 'DANG_KINH_DOANH'),
('SP004', 'Kẹo sô-cô-la hạnh nhân 200g', 'THANH_PHAM', 'Kẹo sô-cô-la', 'hộp', 'Thùng 20 hộp', 0.00, 68000.00, 10000.000, 400000.000, 1, 60, 'Sô-cô-la đen bọc hạt hạnh nhân nướng', NULL, 'DANG_KINH_DOANH'),
('SP005', 'Kẹo dừa sữa sấy giòn 300g', 'THANH_PHAM', 'Kẹo dừa', 'gói', 'Thùng 24 gói', 0.00, 38000.00, 12000.000, 500000.000, 1, 60, 'Kẹo dừa sữa sấy giòn béo ngậy', NULL, 'DANG_KINH_DOANH'),
('SP006', 'Bánh quy Sô-cô-la Chip 400g', 'THANH_PHAM', 'Bánh quy', 'hộp', 'Thùng 12 hộp', 0.00, 75000.00, 8000.000, 400000.000, 1, 45, 'Bánh quy bơ giòn rụm hạt sô-cô-la chip', NULL, 'DANG_KINH_DOANH'),
('SP007', 'Kẹo dẻo cam xoài Fruity 250g', 'THANH_PHAM', 'Kẹo dẻo', 'gói', 'Thùng 24 gói', 0.00, 32000.00, 15000.000, 600000.000, 1, 60, 'Kẹo dẻo vị cam xoài tươi mát', NULL, 'DANG_KINH_DOANH'),
('SP008', 'Bánh bông lan cuộn kem dâu 300g', 'THANH_PHAM', 'Bánh bông lan', 'hộp', 'Thùng 16 hộp', 0.00, 45000.00, 10000.000, 400000.000, 1, 20, 'Bánh cuộn mềm cuộn kem dâu tây', NULL, 'DANG_KINH_DOANH'),
('SP009', 'Kẹo mềm sữa dừa Caramel 200g', 'THANH_PHAM', 'Kẹo dừa', 'gói', 'Thùng 24 gói', 0.00, 28000.00, 10000.000, 500000.000, 1, 60, 'Kẹo mềm caramel sữa dừa thơm béo', NULL, 'DANG_KINH_DOANH'),
('SP010', 'Hộp quà Tết Thập Cẩm Marvel 1kg', 'THANH_PHAM', 'Hộp quà tặng', 'hộp', 'Thùng 6 hộp', 0.00, 195000.00, 5000.000, 200000.000, 1, 60, 'Hộp quà tết cao cấp kết hợp bánh và kẹo', NULL, 'DANG_KINH_DOANH');

-- --------------------------------------------------------

--
-- Table structure for table `nguyen_vat_lieu`
--

CREATE TABLE `nguyen_vat_lieu` (
  `maSKU` varchar(30) NOT NULL,
  `tonToiThieu` decimal(15,3) NOT NULL DEFAULT 0.000
) ;

--
-- Dumping data for table `nguyen_vat_lieu`
--

INSERT INTO `nguyen_vat_lieu` (`maSKU`, `tonToiThieu`) VALUES
('BB001', 100000.000),
('BB002', 50000.000),
('BB003', 30000.000),
('BB004', 50000.000),
('BB005', 40000.000),
('BB006', 80000.000),
('BB007', 1000.000),
('NVL001', 50000.000),
('NVL002', 40000.000),
('NVL003', 60000.000),
('NVL004', 20000.000),
('NVL005', 30000.000),
('NVL006', 25000.000),
('NVL007', 15000.000),
('NVL008', 10000.000),
('NVL009', 10000.000),
('NVL010', 12000.000),
('NVL011', 2000.000),
('NVL012', 10000.000),
('NVL013', 1500.000),
('NVL014', 5000.000),
('NVL015', 20000.000),
('NVL016', 3000.000),
('NVL017', 5000.000),
('NVL018', 1000.000);

-- --------------------------------------------------------

--
-- Table structure for table `nhan_vien`
--

CREATE TABLE `nhan_vien` (
  `maNhanVien` varchar(20) NOT NULL,
  `hoTen` varchar(100) NOT NULL,
  `chucDanh` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `soDienThoai` varchar(20) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGHI_VIEC') NOT NULL DEFAULT 'HOAT_DONG',
  `maBoPhan` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhan_vien`
--

INSERT INTO `nhan_vien` (`maNhanVien`, `hoTen`, `chucDanh`, `email`, `soDienThoai`, `trangThai`, `maBoPhan`) VALUES
('NV000', 'Quản Trị Viên', 'Kỹ sư hệ thống IT', 'admin@marvelsweet.vn', '0901000000', 'HOAT_DONG', 'BP_IT'),
('NV0001', 'Nguyễn Văn Kho 1', 'Nhân viên bốc xếp kho', 'nvk1@marvelsweet.vn', '0901000011', 'HOAT_DONG', 'BP_KHO'),
('NV0002', 'Trần Văn Kho 2', 'Nhân viên xe nâng', 'nvk2@marvelsweet.vn', '0901000012', 'HOAT_DONG', 'BP_KHO'),
('NV0003', 'Lê Thị Kiểm Đếm', 'Nhân viên kiểm đếm', 'nvk3@marvelsweet.vn', '0901000013', 'HOAT_DONG', 'BP_KHO'),
('NV001', 'Lê Kế Hoạch', 'Chuyên viên lập kế hoạch', 'kehoach@marvelsweet.vn', '0901000001', 'HOAT_DONG', 'BP_LKH'),
('NV002', 'Quách Quản Kho', 'Quản lý kho trưởng', 'quankho@marvelsweet.vn', '0901000002', 'HOAT_DONG', 'BP_KHO'),
('NV003', 'Ngô Đình Trí', 'Nhân viên vận hành kho', 'dinh.tri@marvelsweet.vn', '0901000003', 'HOAT_DONG', 'BP_KHO'),
('NV004', 'Mai Kiểm Phẩm', 'Chuyên viên kiểm định QC', 'qc@marvelsweet.vn', '0901000004', 'HOAT_DONG', 'BP_KCS'),
('NV005', 'Trần Giám Đốc', 'Giám đốc điều hành', 'giamdoc@marvelsweet.vn', '0901000005', 'HOAT_DONG', 'BP_BGD');

-- --------------------------------------------------------

--
-- Table structure for table `nhat_ky_he_thong`
--

CREATE TABLE `nhat_ky_he_thong` (
  `maNhatKy` bigint(20) NOT NULL,
  `maTaiKhoan` varchar(20) DEFAULT NULL,
  `chucNang` varchar(100) NOT NULL,
  `hanhDong` varchar(50) NOT NULL,
  `noiDungThayDoi` text DEFAULT NULL,
  `giaTriCu` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`giaTriCu`)),
  `giaTriMoi` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`giaTriMoi`)),
  `thoiGianThucHien` datetime NOT NULL DEFAULT current_timestamp(),
  `diaChiIP` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nhat_ky_he_thong`
--

INSERT INTO `nhat_ky_he_thong` (`maNhatKy`, `maTaiKhoan`, `chucNang`, `hanhDong`, `noiDungThayDoi`, `giaTriCu`, `giaTriMoi`, `thoiGianThucHien`, `diaChiIP`) VALUES
(1, 'TK000', 'Xác thực', 'DANG_NHAP_THAT_BAI', 'Nhập sai mật khẩu cho tài khoản: qtv01', NULL, NULL, '2026-11-22 22:25:18', '::1'),
(2, 'TK000', 'Xác thực', 'DANG_NHAP_THAT_BAI', 'Nhập sai mật khẩu cho tài khoản: qtv01', NULL, NULL, '2026-11-22 22:27:50', '::1'),
(3, 'TK000', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QTV', NULL, NULL, '2026-11-22 22:27:57', '::1'),
(4, 'TK000', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-22 22:28:27', '::1'),
(5, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-22 22:28:58', '::1'),
(6, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-22 22:29:07', '::1'),
(7, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-22 22:33:01', '::1'),
(8, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-22 22:33:45', '::1'),
(9, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-22 22:33:53', '::1'),
(10, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-22 22:51:41', '::1'),
(11, 'TK000', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QTV', NULL, NULL, '2026-11-23 13:59:04', '::1'),
(12, 'TK000', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 13:59:17', '::1'),
(13, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 13:59:25', '::1'),
(14, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:03:28', '::1'),
(15, 'TK000', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QTV', NULL, NULL, '2026-11-23 14:03:31', '::1'),
(16, 'TK000', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:03:47', '::1'),
(17, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 14:03:51', '::1'),
(18, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:04:24', '::1'),
(19, 'TK005', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò BGD', NULL, NULL, '2026-11-23 14:04:32', '::1'),
(20, 'TK005', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:04:40', '::1'),
(21, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 14:04:46', '::1'),
(22, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 14:30:42', '::1'),
(23, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 14:30:43', '::1'),
(24, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:30:47', '::1'),
(25, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 14:30:53', '::1'),
(26, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:31:28', '::1'),
(27, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 14:32:49', '::1'),
(28, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:34:00', '::1'),
(29, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 14:34:05', '::1'),
(30, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:36:28', '::1'),
(31, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 14:36:38', '::1'),
(32, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 14:36:44', '::1'),
(33, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 14:36:50', '::1'),
(34, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 15:01:07', '::1'),
(35, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 15:01:09', '::1'),
(36, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 15:02:46', '::1'),
(37, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 15:02:50', '::1'),
(38, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 15:03:52', '::1'),
(39, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 15:03:53', '::1'),
(40, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 15:03:58', '::1'),
(41, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 15:04:01', '::1'),
(42, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 15:12:44', '::1'),
(43, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 15:12:53', '::1'),
(44, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 15:13:10', '::1'),
(45, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 15:13:18', '::1'),
(46, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 15:13:30', '::1'),
(47, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 15:20:07', '::1'),
(48, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 16:20:40', '::1'),
(49, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 16:20:45', '::1'),
(50, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:21:19', '::1'),
(51, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 16:21:30', '::1'),
(52, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:22:27', '::1'),
(53, 'TK005', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò BGD', NULL, NULL, '2026-11-23 16:22:37', '::1'),
(54, 'TK005', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:23:01', '::1'),
(55, 'TK005', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò BGD', NULL, NULL, '2026-11-23 16:23:06', '::1'),
(56, 'TK005', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:23:16', '::1'),
(57, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 16:23:20', '::1'),
(58, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:24:04', '::1'),
(59, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 16:24:10', '::1'),
(60, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:24:19', '::1'),
(61, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 16:24:23', '::1'),
(62, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:24:33', '::1'),
(63, 'TK000', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QTV', NULL, NULL, '2026-11-23 16:24:51', '::1'),
(64, 'TK000', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:24:56', '::1'),
(65, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 16:25:00', '::1'),
(66, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:25:30', '::1'),
(67, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 16:25:35', '::1'),
(68, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:25:47', '::1'),
(69, 'TK005', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò BGD', NULL, NULL, '2026-11-23 16:25:57', '::1'),
(70, 'TK005', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:26:16', '::1'),
(71, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 16:26:35', '::1'),
(72, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:26:46', '::1'),
(73, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 16:26:52', '::1'),
(74, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:26:57', '::1'),
(75, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 16:27:00', '::1'),
(76, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:27:18', '::1'),
(77, 'TK005', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò BGD', NULL, NULL, '2026-11-23 16:27:27', '::1'),
(78, 'TK005', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:27:40', '::1'),
(79, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 16:28:17', '::1'),
(80, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:28:28', '::1'),
(81, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 16:28:45', '::1'),
(82, 'TK001', 'lenh-san-xuat', 'PHAT_LENH', 'Tạo lệnh sản xuất LSX-2611-0001 cho kế hoạch KHSX001 trạng thái DA_PHAT.', NULL, '{\"maKeHoach\":\"KHSX001\",\"maXuong\":\"XSX001\",\"ngayBatDau\":\"2026-11-23\",\"ngayHoanThanh\":\"2026-11-26\",\"ghiChu\":\"\",\"items\":[{\"maSKU\":\"SP001\",\"soLuongGiao\":10}]}', '2026-11-23 16:35:17', '::1'),
(83, 'TK001', 'lenh-san-xuat', 'PHAT_LENH', 'Tạo lệnh sản xuất LSX-2611-0002 cho kế hoạch KHSX003 trạng thái DA_PHAT.', NULL, '{\"maKeHoach\":\"KHSX003\",\"maXuong\":\"XSX003\",\"ngayBatDau\":\"2026-11-23\",\"ngayHoanThanh\":\"2026-11-26\",\"ghiChu\":\"\",\"items\":[{\"maSKU\":\"SP003\",\"soLuongGiao\":30000}]}', '2026-11-23 16:35:37', '::1'),
(84, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:35:45', '::1'),
(85, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 16:35:48', '::1'),
(86, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:36:12', '::1'),
(87, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 16:36:20', '::1'),
(88, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:36:37', '::1'),
(89, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 16:36:44', '::1'),
(90, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:36:57', '::1'),
(91, 'TK005', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò BGD', NULL, NULL, '2026-11-23 16:38:46', '::1'),
(92, 'TK005', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:39:03', '::1'),
(93, 'TK006', 'Xác thực', 'DANG_NHAP_THAT_BAI', 'Thử đăng nhập vào tài khoản đã bị khóa: khoa01', NULL, NULL, '2026-11-23 16:39:10', '::1'),
(94, 'TK000', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QTV', NULL, NULL, '2026-11-23 16:39:13', '::1'),
(95, 'TK000', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 16:39:37', '::1'),
(96, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 19:38:44', '::1'),
(97, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 19:49:28', '::1'),
(98, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 19:49:32', '::1'),
(99, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 19:49:47', '::1'),
(100, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 19:49:52', '::1'),
(101, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 19:49:53', '::1'),
(102, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 19:49:57', '::1'),
(103, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 20:56:57', '::1'),
(104, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 20:57:01', '::1'),
(105, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 20:57:05', '::1'),
(106, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 20:57:09', '::1'),
(107, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 21:41:41', '::1'),
(108, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 21:41:45', '::1'),
(109, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 22:06:35', '::1'),
(110, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 22:06:38', '::1'),
(111, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 22:21:54', '::1'),
(112, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 22:21:59', '::1'),
(113, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 22:51:26', '::1'),
(114, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 22:52:45', '::1'),
(115, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 23:10:43', '::1'),
(116, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-23 23:10:44', '::1'),
(117, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:10:47', '::1'),
(118, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 23:10:51', '::1'),
(119, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:11:05', '::1'),
(120, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 23:11:08', '::1'),
(121, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:11:58', '::1'),
(122, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 23:12:02', '::1'),
(123, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:12:12', '::1'),
(124, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 23:12:34', '::1'),
(125, 'TK002', 'Xác thực', 'HET_PHIEN', 'Hết phiên làm việc do không thao tác sau 15 phút', NULL, NULL, '2026-11-23 23:36:39', '::1'),
(126, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 23:36:43', '::1'),
(127, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:36:51', '::1'),
(128, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 23:36:54', '::1'),
(129, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:37:21', '::1'),
(130, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 23:37:25', '::1'),
(131, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:39:13', '::1'),
(132, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-23 23:39:16', '::1'),
(133, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:39:33', '::1'),
(134, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-23 23:39:37', '::1'),
(135, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-23 23:42:18', '::1'),
(136, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-23 23:42:22', '::1'),
(137, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:00:34', '::1'),
(138, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:00:41', '::1'),
(139, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:01:25', '::1'),
(140, 'TK003', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò NVK', NULL, NULL, '2026-11-24 00:01:28', '::1'),
(141, 'TK003', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:01:40', '::1'),
(142, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:01:43', '::1'),
(143, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:02:34', '::1'),
(144, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:02:37', '::1'),
(145, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:07:17', '::1'),
(146, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:07:21', '::1'),
(147, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:11:46', '::1'),
(148, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:11:51', '::1'),
(149, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:12:57', '::1'),
(150, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:13:00', '::1'),
(151, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:14:01', '::1'),
(152, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:14:04', '::1'),
(153, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:14:31', '::1'),
(154, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-24 00:14:34', '::1'),
(155, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:15:33', '::1'),
(156, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:15:58', '::1'),
(157, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:32:05', '::1'),
(158, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:32:08', '::1'),
(159, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:32:22', '::1'),
(160, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:32:26', '::1'),
(161, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:33:15', '::1'),
(162, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:33:18', '::1'),
(163, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:33:57', '::1'),
(164, 'TK001', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò LKH', NULL, NULL, '2026-11-24 00:34:00', '::1'),
(165, 'TK001', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:35:18', '::1'),
(166, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:35:22', '::1'),
(167, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:37:21', '::1'),
(168, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:37:23', '::1'),
(169, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:45:14', '::1'),
(170, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 00:50:37', '::1'),
(171, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 00:57:32', '::1'),
(172, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 00:57:35', '::1'),
(173, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:02:47', '::1'),
(174, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 01:02:50', '::1'),
(175, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:11:08', '::1'),
(176, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 01:11:11', '::1'),
(177, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:14:44', '::1'),
(178, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 01:14:47', '::1'),
(179, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:23:30', '::1'),
(180, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 01:23:34', '::1'),
(181, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:25:58', '::1'),
(182, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 01:26:04', '::1'),
(183, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:26:25', '::1'),
(184, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 01:26:28', '::1'),
(185, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:27:18', '::1'),
(186, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 01:35:28', '::1'),
(187, 'TK002', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:49:02', '::1'),
(188, 'TK004', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QC', NULL, NULL, '2026-11-24 01:52:59', '::1'),
(189, 'TK004', 'Xác thực', 'DANG_XUAT', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2026-11-24 01:53:12', '::1'),
(190, 'TK002', 'Xác thực', 'DANG_NHAP_THANH_CONG', 'Đăng nhập hệ thống thành công với vai trò QLK', NULL, NULL, '2026-11-24 01:53:15', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `nha_cung_cap`
--

CREATE TABLE `nha_cung_cap` (
  `maNCC` varchar(20) NOT NULL,
  `tenNCC` varchar(200) NOT NULL,
  `diaChi` varchar(255) DEFAULT NULL,
  `soDienThoai` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGUNG_HOP_TAC') NOT NULL DEFAULT 'HOAT_DONG'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nha_cung_cap`
--

INSERT INTO `nha_cung_cap` (`maNCC`, `tenNCC`, `diaChi`, `soDienThoai`, `email`, `trangThai`) VALUES
('NCC0001', 'Công ty Bột mì An Phát', 'KCN Tân Bình, TP.HCM', '02838112233', 'anphat@flour.vn', 'HOAT_DONG'),
('NCC0002', 'Công ty Đường Biên Hòa Thành Công', 'KCN Biên Hòa 1, Đồng Nai', '02513889900', 'thanhcong@sugar.vn', 'HOAT_DONG'),
('NCC0003', 'Công ty Bơ sữa New Zealand Anchor', 'Quận 1, TP.HCM', '02839100112', 'anchor@dairy.nz', 'HOAT_DONG'),
('NCC0004', 'Tập đoàn Cacao & Phụ gia Puratos', 'KCN VSIP 1, Bình Dương', '02743778899', 'puratos@ingredients.vn', 'HOAT_DONG'),
('NCC0005', 'Công ty Bao bì Màng phức hợp Á Châu', 'KCN Đức Hòa, Long An', '02723899123', 'achau@pack.vn', 'HOAT_DONG'),
('NCC0006', 'Nhà máy Hộp thiếc VinaCan Hải Phòng', 'Hải An, Hải Phòng', '02253778899', 'vinacan@tinbox.vn', 'HOAT_DONG'),
('NCC0007', 'Công ty Thùng carton Tân Long', 'Bình Tân, TP.HCM', '02837556677', 'tanlong@carton.vn', 'HOAT_DONG'),
('NCC0008', 'Công ty Nông sản Dừa Bến Tre', 'Châu Thành, Bến Tre', '02753887766', 'bentre@coconut.vn', 'HOAT_DONG');

-- --------------------------------------------------------

--
-- Table structure for table `nhu_cau_nvl`
--

CREATE TABLE `nhu_cau_nvl` (
  `id` int(11) NOT NULL,
  `maKeHoach` varchar(30) NOT NULL,
  `maNVL` varchar(30) NOT NULL,
  `soLuongCan` decimal(15,3) NOT NULL
) ;

--
-- Dumping data for table `nhu_cau_nvl`
--

INSERT INTO `nhu_cau_nvl` (`id`, `maKeHoach`, `maNVL`, `soLuongCan`) VALUES
(1, 'KHSX001', 'NVL001', 12500.000),
(2, 'KHSX001', 'NVL005', 6000.000),
(3, 'KHSX001', 'NVL003', 5000.000),
(4, 'KHSX001', 'NVL006', 2000.000),
(5, 'KHSX001', 'BB002', 50000.000);

-- --------------------------------------------------------

--
-- Table structure for table `nvl_can_cap_lenh_sx`
--

CREATE TABLE `nvl_can_cap_lenh_sx` (
  `id` int(11) NOT NULL,
  `maLenhSX` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongCanCap` decimal(15,3) NOT NULL,
  `soLuongDaPhanBo` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('CHO_PHAN_BO','DANG_PHAN_BO','DA_PHAN_BO_DU') NOT NULL DEFAULT 'CHO_PHAN_BO'
) ;

--
-- Dumping data for table `nvl_can_cap_lenh_sx`
--

INSERT INTO `nvl_can_cap_lenh_sx` (`id`, `maLenhSX`, `maSKU`, `soLuongCanCap`, `soLuongDaPhanBo`, `trangThai`) VALUES
(1, 'LSX2610001', 'NVL001', 2500.000, 2500.000, 'DA_PHAN_BO_DU'),
(2, 'LSX2610001', 'NVL005', 1200.000, 1200.000, 'DA_PHAN_BO_DU'),
(3, 'LSX2610001', 'NVL003', 1000.000, 1000.000, 'DA_PHAN_BO_DU'),
(4, 'LSX2610001', 'BB002', 10000.000, 10000.000, 'DA_PHAN_BO_DU'),
(5, 'LSX-2611-0001', 'BB002', 10.000, 10.000, 'DA_PHAN_BO_DU'),
(6, 'LSX-2611-0001', 'BB006', 10.000, 10.000, 'DA_PHAN_BO_DU'),
(7, 'LSX-2611-0001', 'NVL001', 2.500, 2.500, 'DA_PHAN_BO_DU'),
(8, 'LSX-2611-0001', 'NVL003', 1.000, 1.000, 'DA_PHAN_BO_DU'),
(9, 'LSX-2611-0001', 'NVL005', 1.200, 1.200, 'DA_PHAN_BO_DU'),
(10, 'LSX-2611-0001', 'NVL006', 0.400, 0.400, 'DA_PHAN_BO_DU'),
(11, 'LSX-2611-0001', 'NVL011', 0.020, 0.020, 'DA_PHAN_BO_DU'),
(12, 'LSX-2611-0002', 'BB005', 30000.000, 30000.000, 'DA_PHAN_BO_DU'),
(13, 'LSX-2611-0002', 'NVL002', 4500.000, 4500.000, 'DA_PHAN_BO_DU'),
(14, 'LSX-2611-0002', 'NVL003', 2400.000, 2400.000, 'DA_PHAN_BO_DU'),
(15, 'LSX-2611-0002', 'NVL005', 1200.000, 1200.000, 'DA_PHAN_BO_DU'),
(16, 'LSX-2611-0002', 'NVL007', 2700.000, 2700.000, 'DA_PHAN_BO_DU');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_dieu_chuyen_noi_bo`
--

CREATE TABLE `phieu_dieu_chuyen_noi_bo` (
  `maPhieuDieuChuyen` varchar(30) NOT NULL,
  `maKhoXuat` varchar(20) NOT NULL,
  `maKhoNhap` varchar(20) NOT NULL,
  `ngayDieuChuyen` datetime NOT NULL DEFAULT current_timestamp(),
  `maNhanVienLap` varchar(20) NOT NULL,
  `trangThai` enum('CHO_CHUYEN','DANG_CHUYEN','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_CHUYEN',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phieu_nhap_kho`
--

CREATE TABLE `phieu_nhap_kho` (
  `maPhieuNhap` varchar(30) NOT NULL,
  `maDonMua` varchar(30) DEFAULT NULL,
  `maKho` varchar(20) NOT NULL,
  `maNCC` varchar(20) DEFAULT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayHenGiao` date DEFAULT NULL,
  `ngayNhap` datetime DEFAULT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `tongSoLuong` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tongTheTich` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('CHO_DIEU_PHOI','DA_DIEU_PHOI','DA_NHAP','HUY') NOT NULL DEFAULT 'CHO_DIEU_PHOI',
  `ghiChu` text DEFAULT NULL
) ;

--
-- Dumping data for table `phieu_nhap_kho`
--

INSERT INTO `phieu_nhap_kho` (`maPhieuNhap`, `maDonMua`, `maKho`, `maNCC`, `ngayLap`, `ngayHenGiao`, `ngayNhap`, `maNhanVienLap`, `tongSoLuong`, `tongTheTich`, `trangThai`, `ghiChu`) VALUES
('YCN26100001', NULL, 'K001', 'NCC0001', '2026-10-27 09:00:00', '2026-10-28', '2026-10-28 09:30:00', 'NV002', 20000.000, 40.000, 'DA_DIEU_PHOI', 'Nhập 20 tấn bột mì đã điều phối 2 vị trí'),
('YCN26100002', NULL, 'K002', 'NCC0003', '2026-10-28 11:00:00', '2026-10-29', NULL, 'NV002', 10000.000, 25.000, 'DA_DIEU_PHOI', 'Chờ Quản lý kho điều phối vị trí kho lạnh'),
('YCNDP-261123-915F3440CF', NULL, 'K004', NULL, '2026-11-23 23:42:33', NULL, NULL, 'NV002', 100.000, 6.000, 'DA_DIEU_PHOI', '[Đề nghị DNDP-261123-C44FAAC070] Loại: MUA_NVL; nguồn: DM-BB004-001; Nhập bổ sung 100 túi zip bạc BB004, đề nghị QA/QC kiểm tra và QLK phê duyệt điều phối vào kho K004.'),
('YCNDP-261124-9A20F208C4', NULL, 'K004', NULL, '2026-11-24 01:53:35', NULL, NULL, 'NV002', 100.000, 60.000, 'DA_DIEU_PHOI', '[Đề nghị DNDP-261124-DD2E325CA5] Loại: MUA_NVL; nguồn: -; ');

--
-- Triggers `phieu_nhap_kho`
--
DELIMITER $$
CREATE TRIGGER `trg_qc_truoc_xac_nhan_nhap` BEFORE UPDATE ON `phieu_nhap_kho` FOR EACH ROW BEGIN
    IF NEW.trangThai IN (
        'DA_DIEU_PHOI',
        'DA_NHAP'
    )
    AND NEW.trangThai <> OLD.trangThai THEN

        CALL sp_qc_kiem_tra_chung_tu(
            'NHAP',
            NEW.maPhieuNhap,
            1
        );

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `phieu_phan_bo_so_luong`
--

CREATE TABLE `phieu_phan_bo_so_luong` (
  `maPhieuPhanBo` varchar(30) NOT NULL,
  `maLenhSX` varchar(30) DEFAULT NULL,
  `maKhoNguon` varchar(20) NOT NULL,
  `loaiNoiNhan` enum('LENH_SAN_XUAT','DON_HANG','KHO') NOT NULL,
  `maNoiNhan` varchar(50) DEFAULT NULL,
  `ngayPhanBo` datetime NOT NULL DEFAULT current_timestamp(),
  `maNhanVien` varchar(20) NOT NULL,
  `trangThai` enum('DANG_PHAN_BO','HOAN_THANH','HUY') NOT NULL DEFAULT 'HOAN_THANH',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_phan_bo_so_luong`
--

INSERT INTO `phieu_phan_bo_so_luong` (`maPhieuPhanBo`, `maLenhSX`, `maKhoNguon`, `loaiNoiNhan`, `maNoiNhan`, `ngayPhanBo`, `maNhanVien`, `trangThai`, `ghiChu`) VALUES
('PB-261123-0001', 'LSX-2611-0001', 'K004', 'LENH_SAN_XUAT', 'LSX-2611-0001', '2026-11-23 19:57:05', 'NV002', 'HOAN_THANH', ''),
('PB-261123-0002', 'LSX-2611-0001', 'K001', 'LENH_SAN_XUAT', 'LSX-2611-0001', '2026-11-23 20:57:43', 'NV002', 'HOAN_THANH', ''),
('PB-261123-0003', 'LSX-2611-0001', 'K002', 'LENH_SAN_XUAT', 'LSX-2611-0001', '2026-11-23 20:57:43', 'NV002', 'HOAN_THANH', ''),
('PB-261123-0004', 'LSX-2611-0001', 'K003', 'LENH_SAN_XUAT', 'LSX-2611-0001', '2026-11-23 20:57:43', 'NV002', 'HOAN_THANH', ''),
('PB-261123-0005', 'LSX-2611-0002', 'K001', 'LENH_SAN_XUAT', 'LSX-2611-0002', '2026-11-23 21:16:03', 'NV002', 'HOAN_THANH', ''),
('PB-261123-0006', 'LSX-2611-0002', 'K002', 'LENH_SAN_XUAT', 'LSX-2611-0002', '2026-11-23 21:16:03', 'NV002', 'HOAN_THANH', ''),
('PB-261123-0007', 'LSX-2611-0002', 'K004', 'LENH_SAN_XUAT', 'LSX-2611-0002', '2026-11-23 21:16:03', 'NV002', 'HOAN_THANH', ''),
('PB-261124-0001', 'LSX2610001', 'K001', 'LENH_SAN_XUAT', 'LSX2610001', '2026-11-24 00:38:39', 'NV002', 'HOAN_THANH', ''),
('PB-261124-0002', 'LSX2610001', 'K002', 'LENH_SAN_XUAT', 'LSX2610001', '2026-11-24 00:38:39', 'NV002', 'HOAN_THANH', ''),
('PB-261124-0003', 'LSX2610001', 'K004', 'LENH_SAN_XUAT', 'LSX2610001', '2026-11-24 00:38:39', 'NV002', 'HOAN_THANH', '');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_xuat_kho`
--

CREATE TABLE `phieu_xuat_kho` (
  `maPhieuXuat` varchar(30) NOT NULL,
  `loaiXuat` enum('XUAT_SAN_XUAT','XUAT_BAN_HANG','XUAT_CHUYEN_KHO','XUAT_HUY','XUAT_TRA_NCC') NOT NULL,
  `maChungTuThamChieu` varchar(50) DEFAULT NULL,
  `maKho` varchar(20) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayXuat` datetime DEFAULT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `maNhanVienXuat` varchar(20) DEFAULT NULL,
  `trangThai` enum('CHO_XUAT','DA_XUAT','HUY') NOT NULL DEFAULT 'CHO_XUAT',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `phieu_xuat_kho`
--
DELIMITER $$
CREATE TRIGGER `trg_qc_truoc_xac_nhan_xuat` BEFORE UPDATE ON `phieu_xuat_kho` FOR EACH ROW BEGIN
    IF NEW.trangThai = 'DA_XUAT'
       AND OLD.trangThai <> 'DA_XUAT' THEN

        CALL sp_qc_kiem_tra_chung_tu(
            'XUAT',
            NEW.maPhieuXuat,
            1
        );

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `qc_chi_tiet_kiem_tra`
--

CREATE TABLE `qc_chi_tiet_kiem_tra` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `maPhieuQC` varchar(40) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(20) DEFAULT NULL,
  `soLuongKiemTra` decimal(15,3) NOT NULL,
  `soLuongDat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongKhongDat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ketQua` enum('DAT','KHONG_DAT') NOT NULL,
  `ghiChu` text DEFAULT NULL
) ;

--
-- Dumping data for table `qc_chi_tiet_kiem_tra`
--

INSERT INTO `qc_chi_tiet_kiem_tra` (`id`, `maPhieuQC`, `maSKU`, `maLo`, `maViTri`, `soLuongKiemTra`, `soLuongDat`, `soLuongKhongDat`, `ketQua`, `ghiChu`) VALUES
(1, 'QC-N-YCNDP-261123-915F3440CF', 'BB004', 'LO_BB004_01', NULL, 100.000, 100.000, 0.000, 'DAT', NULL),
(2, 'QC-261124-DC526C03A2', 'BB002', 'LO_BB002_01', NULL, 100.000, 100.000, 0.000, 'DAT', NULL),
(3, 'QC-261124-1C5F2A1C7C', 'NVL005', 'LO_NVL005_CL', NULL, 25.000, 25.000, 0.000, 'DAT', NULL),
(4, 'QC-N-11DC2E5A83AB', 'BB002', 'LO_BB002_01', NULL, 100.000, 100.000, 0.000, 'DAT', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `qc_phieu_kiem_tra`
--

CREATE TABLE `qc_phieu_kiem_tra` (
  `maPhieuQC` varchar(40) NOT NULL,
  `loaiNghiepVu` enum('NHAP','XUAT','TRA_VE','HANG_LOI','DE_NGHI_NHAP') NOT NULL,
  `maChungTu` varchar(50) NOT NULL,
  `lanKiem` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `ketQuaQC` enum('CHO_KIEM','DAT','KHONG_DAT') NOT NULL DEFAULT 'CHO_KIEM',
  `maNhanVienQC` varchar(20) DEFAULT NULL,
  `ngayYeuCau` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayKiemTra` datetime DEFAULT NULL,
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `qc_phieu_kiem_tra`
--

INSERT INTO `qc_phieu_kiem_tra` (`maPhieuQC`, `loaiNghiepVu`, `maChungTu`, `lanKiem`, `ketQuaQC`, `maNhanVienQC`, `ngayYeuCau`, `ngayKiemTra`, `ghiChu`) VALUES
('QC-261124-1C5F2A1C7C', 'HANG_LOI', 'HL002', 1, 'DAT', 'NV004', '2026-11-24 01:53:10', '2026-11-24 01:53:10', 'đạt'),
('QC-261124-DC526C03A2', 'DE_NGHI_NHAP', 'DNDP-261124-DD2E325CA5', 1, 'DAT', 'NV004', '2026-11-24 01:26:18', '2026-11-24 01:26:18', 'đạt'),
('QC-N-11DC2E5A83AB', 'NHAP', 'YCNDP-261124-9A20F208C4', 1, 'DAT', 'NV004', '2026-11-24 01:53:35', '2026-11-24 01:26:18', 'Kế thừa QC đề nghị DNDP-261124-DD2E325CA5 / QC-261124-DC526C03A2'),
('QC-N-YCNDP-261123-915F3440CF', 'NHAP', 'YCNDP-261123-915F3440CF', 1, 'DAT', 'NV004', '2026-11-24 00:06:17', '2026-11-24 01:23:19', 'đạt');

-- --------------------------------------------------------

--
-- Table structure for table `quy_hoach_ke`
--

CREATE TABLE `quy_hoach_ke` (
  `maKho` varchar(20) NOT NULL,
  `maKe` varchar(20) NOT NULL,
  `tenKe` varchar(150) NOT NULL,
  `maSKUUuTien` varchar(30) DEFAULT NULL,
  `nhomHangUuTien` varchar(255) DEFAULT NULL,
  `vaiTroKe` enum('XUAT_TRUOC','DU_TRU','LINH_HOAT','CACH_LY') NOT NULL DEFAULT 'LINH_HOAT',
  `moTa` varchar(255) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','KHOA') NOT NULL DEFAULT 'HOAT_DONG'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quy_hoach_ke`
--

INSERT INTO `quy_hoach_ke` (`maKho`, `maKe`, `tenKe`, `maSKUUuTien`, `nhomHangUuTien`, `vaiTroKe`, `moTa`, `trangThai`) VALUES
('K_LOI', 'CL1', 'Kệ CL1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_LOI', 'CL2', 'Kệ CL2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_LOI', 'CL3', 'Kệ CL3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP01', 'T1', 'Kệ T1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP01', 'T2', 'Kệ T2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP01', 'T3', 'Kệ T3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP01', 'T4', 'Kệ T4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP02', 'T1', 'Kệ T1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP02', 'T2', 'Kệ T2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP02', 'T3', 'Kệ T3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP02', 'T4', 'Kệ T4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP03', 'T1', 'Kệ T1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP03', 'T2', 'Kệ T2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP03', 'T3', 'Kệ T3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP03', 'T4', 'Kệ T4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP04', 'T1', 'Kệ T1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP04', 'T2', 'Kệ T2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP04', 'T3', 'Kệ T3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP04', 'T4', 'Kệ T4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP05', 'T1', 'Kệ T1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP05', 'T2', 'Kệ T2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP05', 'T3', 'Kệ T3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K_TP05', 'T4', 'Kệ T4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K001', 'K1', 'Kệ K1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K001', 'K2', 'Kệ K2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K001', 'K3', 'Kệ K3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K001', 'K4', 'Kệ K4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K002', 'L1', 'Kệ L1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K002', 'L2', 'Kệ L2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K002', 'L3', 'Kệ L3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K002', 'L4', 'Kệ L4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K003', 'H1', 'Kệ H1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K003', 'H2', 'Kệ H2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K003', 'H3', 'Kệ H3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K004', 'B1', 'Kệ B1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K004', 'B2', 'Kệ B2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K004', 'B3', 'Kệ B3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K004', 'B4', 'Kệ B4 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K005', 'D1', 'Kệ D1 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K005', 'D2', 'Kệ D2 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG'),
('K005', 'D3', 'Kệ D3 - Chờ quy hoạch', NULL, NULL, 'LINH_HOAT', 'Quản lý kho cần xác nhận công dụng kệ', 'HOAT_DONG');

-- --------------------------------------------------------

--
-- Table structure for table `tai_khoan_nguoi_dung`
--

CREATE TABLE `tai_khoan_nguoi_dung` (
  `maTaiKhoan` varchar(20) NOT NULL,
  `tenDangNhap` varchar(50) NOT NULL,
  `matKhau` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `soDienThoai` varchar(20) DEFAULT NULL,
  `vaiTro` enum('QTV','BGD','LKH','QLK','NVK','QC') NOT NULL,
  `trangThai` enum('HOAT_DONG','KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `maNhanVien` varchar(20) DEFAULT NULL,
  `ngayTao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tai_khoan_nguoi_dung`
--

INSERT INTO `tai_khoan_nguoi_dung` (`maTaiKhoan`, `tenDangNhap`, `matKhau`, `email`, `soDienThoai`, `vaiTro`, `trangThai`, `maNhanVien`, `ngayTao`) VALUES
('TK000', 'qtv01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'qtv01@marvelsweet.vn', '0901000000', 'QTV', 'HOAT_DONG', 'NV000', '2026-11-22 22:22:36'),
('TK001', 'lkh01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'lkh01@marvelsweet.vn', '0901000001', 'LKH', 'HOAT_DONG', 'NV001', '2026-11-22 22:22:36'),
('TK002', 'qlk01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'qlk01@marvelsweet.vn', '0901000002', 'QLK', 'HOAT_DONG', 'NV002', '2026-11-22 22:22:36'),
('TK003', 'nvk01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'nvk01@marvelsweet.vn', '0901000003', 'NVK', 'HOAT_DONG', 'NV003', '2026-11-22 22:22:36'),
('TK004', 'qc01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'qc01@marvelsweet.vn', '0901000004', 'QC', 'HOAT_DONG', 'NV004', '2026-11-22 22:22:36'),
('TK005', 'bgd01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'bgd01@marvelsweet.vn', '0901000005', 'BGD', 'HOAT_DONG', 'NV005', '2026-11-22 22:22:36'),
('TK006', 'khoa01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'khoa01@marvelsweet.vn', '0901000006', 'NVK', 'KHOA', NULL, '2026-11-22 22:22:36');

-- --------------------------------------------------------

--
-- Table structure for table `thanh_pham`
--

CREATE TABLE `thanh_pham` (
  `maSKU` varchar(30) NOT NULL,
  `quyCachDongGoi` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `thanh_pham`
--

INSERT INTO `thanh_pham` (`maSKU`, `quyCachDongGoi`) VALUES
('SP001', 'Hộp thiếc 500g (12 hộp/thùng)'),
('SP002', 'Gói nhôm 250g (24 gói/thùng)'),
('SP003', 'Hộp giấy 360g (16 hộp/thùng)'),
('SP004', 'Hộp nhựa 200g (20 hộp/thùng)'),
('SP005', 'Túi zip 300g (24 gói/thùng)'),
('SP006', 'Hộp thiếc 400g (12 hộp/thùng)'),
('SP007', 'Gói nhôm 250g (24 gói/thùng)'),
('SP008', 'Hộp giấy 300g (16 hộp/thùng)'),
('SP009', 'Gói zip 200g (24 gói/thùng)'),
('SP010', 'Hộp quà sơn mài 1kg (6 hộp/thùng)');

-- --------------------------------------------------------

--
-- Table structure for table `thanh_vien_kiem_ke`
--

CREATE TABLE `thanh_vien_kiem_ke` (
  `id` int(11) NOT NULL,
  `maBienBan` varchar(32) NOT NULL,
  `maNhanVien` varchar(20) NOT NULL,
  `vaiTroKiemKe` varchar(50) NOT NULL DEFAULT 'THANH_VIEN'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ton_kho`
--

CREATE TABLE `ton_kho` (
  `id` int(11) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongThucTe` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongGiuCho` decimal(15,3) NOT NULL DEFAULT 0.000
) ;

--
-- Dumping data for table `ton_kho`
--

INSERT INTO `ton_kho` (`id`, `maLo`, `maViTri`, `maSKU`, `soLuongThucTe`, `soLuongGiuCho`) VALUES
(1, 'LO_NVL001_01', 'VT_K01_01_01', 'NVL001', 100000.000, 2502.500),
(2, 'LO_NVL001_02', 'VT_K01_01_02', 'NVL001', 100000.000, 0.000),
(3, 'LO_NVL001_03', 'VT_K01_01_03', 'NVL001', 100000.000, 0.000),
(4, 'LO_NVL001_04', 'VT_K01_01_04', 'NVL001', 100000.000, 0.000),
(5, 'LO_NVL001_05', 'VT_K01_01_05', 'NVL001', 100000.000, 0.000),
(6, 'LO_NVL001_CL', 'VT_LOI_01_01', 'NVL001', 20000.000, 0.000),
(7, 'LO_NVL002_01', 'VT_K01_02_01', 'NVL002', 100000.000, 4500.000),
(8, 'LO_NVL002_02', 'VT_K01_02_02', 'NVL002', 100000.000, 0.000),
(9, 'LO_NVL002_03', 'VT_K01_02_03', 'NVL002', 100000.000, 0.000),
(10, 'LO_NVL003_01', 'VT_K01_03_01', 'NVL003', 80000.000, 3401.000),
(11, 'LO_NVL003_02', 'VT_K01_03_02', 'NVL003', 100000.000, 0.000),
(12, 'LO_NVL003_03', 'VT_K01_03_03', 'NVL003', 100000.000, 0.000),
(13, 'LO_NVL003_04', 'VT_K01_03_04', 'NVL003', 120000.000, 0.000),
(14, 'LO_NVL005_01', 'VT_K02_01_01', 'NVL005', 30000.000, 2401.200),
(15, 'LO_NVL005_02', 'VT_K02_01_02', 'NVL005', 40000.000, 0.000),
(16, 'LO_NVL005_03', 'VT_K02_01_03', 'NVL005', 40000.000, 0.000),
(17, 'LO_NVL005_04', 'VT_K02_01_04', 'NVL005', 40000.000, 0.000),
(18, 'LO_NVL005_CL', 'VT_LOI_01_02', 'NVL005', 8000.000, 0.000),
(19, 'LO_NVL006_01', 'VT_K02_02_01', 'NVL006', 40000.000, 0.400),
(20, 'LO_NVL006_02', 'VT_K02_02_02', 'NVL006', 40000.000, 0.000),
(21, 'LO_NVL006_03', 'VT_K02_02_03', 'NVL006', 40000.000, 0.000),
(22, 'LO_NVL007_01', 'VT_K02_03_01', 'NVL007', 20000.000, 2700.000),
(23, 'LO_NVL007_02', 'VT_K02_03_02', 'NVL007', 30000.000, 0.000),
(24, 'LO_NVL008_01', 'VT_K03_01_01', 'NVL008', 25000.000, 0.000),
(25, 'LO_NVL008_02', 'VT_K03_01_02', 'NVL008', 25000.000, 0.000),
(26, 'LO_NVL009_01', 'VT_K03_02_01', 'NVL009', 30000.000, 0.000),
(27, 'LO_NVL009_02', 'VT_K03_02_02', 'NVL009', 30000.000, 0.000),
(28, 'LO_NVL010_01', 'VT_K03_03_01', 'NVL010', 35000.000, 0.000),
(29, 'LO_NVL010_02', 'VT_K03_03_02', 'NVL010', 35000.000, 0.000),
(30, 'LO_BB001_01', 'VT_K04_01_01', 'BB001', 800000.000, 0.000),
(31, 'LO_BB001_02', 'VT_K04_01_02', 'BB001', 700000.000, 0.000),
(32, 'LO_BB002_01', 'VT_K04_02_01', 'BB002', 500000.000, 10010.000),
(33, 'LO_BB002_02', 'VT_K04_02_02', 'BB002', 500000.000, 0.000),
(34, 'LO_BB003_01', 'VT_K04_03_01', 'BB003', 300000.000, 0.000),
(35, 'LO_BB003_02', 'VT_K04_03_02', 'BB003', 200000.000, 0.000),
(36, 'LO_BB004_01', 'VT_K04_04_01', 'BB004', 300000.000, 0.000),
(37, 'LO_BB005_01', 'VT_K04_04_02', 'BB005', 250000.000, 30000.000),
(38, 'LO_SP001_01', 'VT_TP01_01_01', 'SP001', 50000.000, 0.000),
(39, 'LO_SP001_02', 'VT_TP01_01_02', 'SP001', 60000.000, 0.000),
(40, 'LO_SP001_03', 'VT_TP01_01_03', 'SP001', 70000.000, 0.000),
(41, 'LO_SP002_01', 'VT_TP02_01_01', 'SP002', 80000.000, 0.000),
(42, 'LO_SP002_02', 'VT_TP02_01_02', 'SP002', 100000.000, 0.000),
(43, 'LO_SP003_01', 'VT_TP03_01_01', 'SP003', 40000.000, 0.000),
(44, 'LO_SP003_02', 'VT_TP03_01_02', 'SP003', 40000.000, 0.000),
(45, 'LO_SP004_01', 'VT_TP04_01_01', 'SP004', 50000.000, 0.000),
(46, 'LO_SP005_01', 'VT_TP05_01_01', 'SP005', 60000.000, 0.000),
(47, 'LO_BB006_01', 'VT_K04_04_03', 'BB006', 1000.000, 10.000),
(48, 'LO_NVL011_TEST_01', 'VT_K03_03_03', 'NVL011', 10.000, 0.020);

-- --------------------------------------------------------

--
-- Table structure for table `vai_tro`
--

CREATE TABLE `vai_tro` (
  `maVaiTro` varchar(20) NOT NULL,
  `tenVaiTro` varchar(100) NOT NULL,
  `moTa` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vai_tro`
--

INSERT INTO `vai_tro` (`maVaiTro`, `tenVaiTro`, `moTa`) VALUES
('BGD', 'Ban Giám Đốc', 'Xem toàn bộ dữ liệu, phê duyệt các hạn mức cao (> 10 triệu)'),
('LKH', 'Bộ Phận Lập Kế Hoạch', 'Lập kế hoạch sản xuất, lập đề nghị mua NVL, tạo lệnh sản xuất'),
('NVK', 'Nhân Viên Kho', 'Vận hành thực địa, bốc xếp, tiếp nhận và xác nhận lệnh điều phối'),
('QC', 'Kiểm Định Chất Lượng', 'Kiểm tra chất lượng NVL/thành phẩm, theo dõi đề xuất hàng lỗi'),
('QLK', 'Quản Lý Kho', 'Toàn quyền nghiệp vụ kho: phân bổ NVL, điều phối nhập, kiểm kê, hàng lỗi'),
('QTV', 'Quản Trị Viên', 'Toàn quyền quản trị tài khoản và truy vết nhật ký hệ thống');

-- --------------------------------------------------------

--
-- Table structure for table `vi_tri_luu_kho`
--

CREATE TABLE `vi_tri_luu_kho` (
  `maViTri` varchar(20) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `maKe` varchar(20) DEFAULT NULL,
  `tang` int(11) DEFAULT NULL,
  `oChua` varchar(20) DEFAULT NULL,
  `loaiHangLuuTru` varchar(50) DEFAULT NULL,
  `sucChuaToiDa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaSuDung` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('HOAT_DONG','BAO_TRI','DAY','KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `maSKUUuTien` varchar(30) DEFAULT NULL,
  `khuVucFEFO` enum('CU_UU_TIEN_XUAT','MOI_DU_TRU','LINH_HOAT','CACH_LY') NOT NULL DEFAULT 'LINH_HOAT',
  `ghiChuViTri` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `vi_tri_luu_kho`
--

INSERT INTO `vi_tri_luu_kho` (`maViTri`, `maKho`, `maKe`, `tang`, `oChua`, `loaiHangLuuTru`, `sucChuaToiDa`, `sucChuaDaSuDung`, `trangThai`, `maSKUUuTien`, `khuVucFEFO`, `ghiChuViTri`) VALUES
('VT_K01_01_01', 'K001', 'K1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_01_02', 'K001', 'K1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_01_03', 'K001', 'K1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_01_04', 'K001', 'K1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_01_05', 'K001', 'K1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_02_01', 'K001', 'K2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_02_02', 'K001', 'K2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_02_03', 'K001', 'K2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_02_04', 'K001', 'K2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_02_05', 'K001', 'K2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_03_01', 'K001', 'K3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_03_02', 'K001', 'K3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_03_03', 'K001', 'K3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_03_04', 'K001', 'K3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_03_05', 'K001', 'K3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_04_01', 'K001', 'K4', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_04_02', 'K001', 'K4', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_04_03', 'K001', 'K4', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_04_04', 'K001', 'K4', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K01_04_05', 'K001', 'K4', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_01_01', 'K002', 'L1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_01_02', 'K002', 'L1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_01_03', 'K002', 'L1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_01_04', 'K002', 'L1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_01_05', 'K002', 'L1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_02_01', 'K002', 'L2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_02_02', 'K002', 'L2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_02_03', 'K002', 'L2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_02_04', 'K002', 'L2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_02_05', 'K002', 'L2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_03_01', 'K002', 'L3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_03_02', 'K002', 'L3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_03_03', 'K002', 'L3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_03_04', 'K002', 'L3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_03_05', 'K002', 'L3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_04_01', 'K002', 'L4', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_04_02', 'K002', 'L4', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_04_03', 'K002', 'L4', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_04_04', 'K002', 'L4', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K02_04_05', 'K002', 'L4', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_01_01', 'K003', 'H1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_01_02', 'K003', 'H1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_01_03', 'K003', 'H1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_01_04', 'K003', 'H1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_01_05', 'K003', 'H1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_02_01', 'K003', 'H2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_02_02', 'K003', 'H2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_02_03', 'K003', 'H2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_02_04', 'K003', 'H2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_02_05', 'K003', 'H2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_03_01', 'K003', 'H3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_03_02', 'K003', 'H3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_03_03', 'K003', 'H3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_03_04', 'K003', 'H3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K03_03_05', 'K003', 'H3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_01_01', 'K004', 'B1', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_01_02', 'K004', 'B1', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_01_03', 'K004', 'B1', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_01_04', 'K004', 'B1', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_01_05', 'K004', 'B1', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_02_01', 'K004', 'B2', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_02_02', 'K004', 'B2', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_02_03', 'K004', 'B2', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_02_04', 'K004', 'B2', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_02_05', 'K004', 'B2', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_03_01', 'K004', 'B3', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_03_02', 'K004', 'B3', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_03_03', 'K004', 'B3', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_03_04', 'K004', 'B3', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_03_05', 'K004', 'B3', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_04_01', 'K004', 'B4', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_04_02', 'K004', 'B4', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_04_03', 'K004', 'B4', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_04_04', 'K004', 'B4', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K04_04_05', 'K004', 'B4', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_01_01', 'K005', 'D1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_01_02', 'K005', 'D1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_01_03', 'K005', 'D1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_01_04', 'K005', 'D1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_01_05', 'K005', 'D1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_02_01', 'K005', 'D2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_02_02', 'K005', 'D2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_02_03', 'K005', 'D2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_02_04', 'K005', 'D2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_02_05', 'K005', 'D2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_03_01', 'K005', 'D3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_03_02', 'K005', 'D3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_03_03', 'K005', 'D3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_03_04', 'K005', 'D3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_K05_03_05', 'K005', 'D3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_01_01', 'K_LOI', 'CL1', 1, 'O-01', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_01_02', 'K_LOI', 'CL1', 2, 'O-02', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_01_03', 'K_LOI', 'CL1', 3, 'O-03', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_01_04', 'K_LOI', 'CL1', 4, 'O-04', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_01_05', 'K_LOI', 'CL1', 5, 'O-05', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_02_01', 'K_LOI', 'CL2', 1, 'O-01', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_02_02', 'K_LOI', 'CL2', 2, 'O-02', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_02_03', 'K_LOI', 'CL2', 3, 'O-03', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_02_04', 'K_LOI', 'CL2', 4, 'O-04', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_02_05', 'K_LOI', 'CL2', 5, 'O-05', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_03_01', 'K_LOI', 'CL3', 1, 'O-01', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_03_02', 'K_LOI', 'CL3', 2, 'O-02', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_03_03', 'K_LOI', 'CL3', 3, 'O-03', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_03_04', 'K_LOI', 'CL3', 4, 'O-04', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_LOI_03_05', 'K_LOI', 'CL3', 5, 'O-05', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_01_01', 'K_TP01', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_01_02', 'K_TP01', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_01_03', 'K_TP01', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_01_04', 'K_TP01', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_01_05', 'K_TP01', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_02_01', 'K_TP01', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_02_02', 'K_TP01', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_02_03', 'K_TP01', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_02_04', 'K_TP01', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_02_05', 'K_TP01', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_03_01', 'K_TP01', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_03_02', 'K_TP01', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_03_03', 'K_TP01', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_03_04', 'K_TP01', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_03_05', 'K_TP01', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_04_01', 'K_TP01', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_04_02', 'K_TP01', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_04_03', 'K_TP01', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_04_04', 'K_TP01', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP01_04_05', 'K_TP01', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_01_01', 'K_TP02', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_01_02', 'K_TP02', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_01_03', 'K_TP02', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_01_04', 'K_TP02', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_01_05', 'K_TP02', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_02_01', 'K_TP02', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_02_02', 'K_TP02', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_02_03', 'K_TP02', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_02_04', 'K_TP02', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_02_05', 'K_TP02', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_03_01', 'K_TP02', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_03_02', 'K_TP02', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_03_03', 'K_TP02', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_03_04', 'K_TP02', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_03_05', 'K_TP02', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_04_01', 'K_TP02', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_04_02', 'K_TP02', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_04_03', 'K_TP02', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_04_04', 'K_TP02', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP02_04_05', 'K_TP02', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_01_01', 'K_TP03', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_01_02', 'K_TP03', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_01_03', 'K_TP03', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_01_04', 'K_TP03', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_01_05', 'K_TP03', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_02_01', 'K_TP03', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_02_02', 'K_TP03', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_02_03', 'K_TP03', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_02_04', 'K_TP03', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_02_05', 'K_TP03', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_03_01', 'K_TP03', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_03_02', 'K_TP03', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_03_03', 'K_TP03', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_03_04', 'K_TP03', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_03_05', 'K_TP03', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_04_01', 'K_TP03', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_04_02', 'K_TP03', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_04_03', 'K_TP03', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_04_04', 'K_TP03', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP03_04_05', 'K_TP03', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_01_01', 'K_TP04', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_01_02', 'K_TP04', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_01_03', 'K_TP04', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_01_04', 'K_TP04', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_01_05', 'K_TP04', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_02_01', 'K_TP04', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_02_02', 'K_TP04', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_02_03', 'K_TP04', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_02_04', 'K_TP04', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_02_05', 'K_TP04', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_03_01', 'K_TP04', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_03_02', 'K_TP04', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_03_03', 'K_TP04', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_03_04', 'K_TP04', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_03_05', 'K_TP04', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_04_01', 'K_TP04', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_04_02', 'K_TP04', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_04_03', 'K_TP04', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_04_04', 'K_TP04', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP04_04_05', 'K_TP04', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_01_01', 'K_TP05', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_01_02', 'K_TP05', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_01_03', 'K_TP05', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_01_04', 'K_TP05', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_01_05', 'K_TP05', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_02_01', 'K_TP05', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_02_02', 'K_TP05', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_02_03', 'K_TP05', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_02_04', 'K_TP05', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_02_05', 'K_TP05', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_03_01', 'K_TP05', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_03_02', 'K_TP05', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_03_03', 'K_TP05', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_03_04', 'K_TP05', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_03_05', 'K_TP05', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_04_01', 'K_TP05', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_04_02', 'K_TP05', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_04_03', 'K_TP05', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_04_04', 'K_TP05', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL),
('VT_TP05_04_05', 'K_TP05', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG', NULL, 'LINH_HOAT', NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_hang_dang_ve`
-- (See below for the actual view)
--
CREATE TABLE `vw_hang_dang_ve` (
`maSKU` varchar(30)
,`tenHang` varchar(200)
,`donViTinh` varchar(30)
,`hangDangVe` decimal(38,3)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_qc_cong_viec_cho`
-- (See below for the actual view)
--
CREATE TABLE `vw_qc_cong_viec_cho` (
`loaiNghiepVu` varchar(12)
,`maChungTu` varchar(32)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_qc_ket_qua_moi_nhat`
-- (See below for the actual view)
--
CREATE TABLE `vw_qc_ket_qua_moi_nhat` (
`maPhieuQC` varchar(40)
,`loaiNghiepVu` enum('NHAP','XUAT','TRA_VE','HANG_LOI','DE_NGHI_NHAP')
,`maChungTu` varchar(50)
,`lanKiem` int(10) unsigned
,`ketQuaQC` enum('CHO_KIEM','DAT','KHONG_DAT')
,`maNhanVienQC` varchar(20)
,`ngayYeuCau` datetime
,`ngayKiemTra` datetime
,`ghiChu` text
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_ton_kho_kha_dung`
-- (See below for the actual view)
--
CREATE TABLE `vw_ton_kho_kha_dung` (
`maSKU` varchar(30)
,`tenHang` varchar(200)
,`loaiHang` enum('NGUYEN_VAT_LIEU','THANH_PHAM','BAO_BI')
,`donViTinh` varchar(30)
,`tonToiThieu` decimal(15,3)
,`tongTonKhaDungLo` decimal(38,3)
,`tongGiuChoLSX` decimal(38,3)
,`tonKhaDung` decimal(39,3)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_ton_kho_lo`
-- (See below for the actual view)
--
CREATE TABLE `vw_ton_kho_lo` (
`maLo` varchar(30)
,`maViTri` varchar(20)
,`maSKU` varchar(30)
,`tenHang` varchar(200)
,`donViTinh` varchar(30)
,`maKho` varchar(20)
,`tenKho` varchar(150)
,`ngaySanXuat` date
,`ngayHetHan` date
,`trangThaiChatLuong` enum('CHO_KIEM','DAT','KHONG_DAT','CACH_LY')
,`soLuongThucTe` decimal(15,3)
,`soLuongGiuCho` decimal(15,3)
,`tonKhaDungLo` decimal(16,3)
);

-- --------------------------------------------------------

--
-- Table structure for table `xuong_san_xuat`
--

CREATE TABLE `xuong_san_xuat` (
  `maXuong` varchar(20) NOT NULL,
  `tenXuong` varchar(150) NOT NULL,
  `viTri` varchar(255) DEFAULT NULL,
  `congSuat` decimal(15,3) DEFAULT NULL,
  `maKhoNVL` varchar(20) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','BAO_TRI','NGUNG') NOT NULL DEFAULT 'HOAT_DONG'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `xuong_san_xuat`
--

INSERT INTO `xuong_san_xuat` (`maXuong`, `tenXuong`, `viTri`, `congSuat`, `maKhoNVL`, `trangThai`) VALUES
('XSX001', 'Xưởng Sản Xuất Bánh Quy Bơ', 'Nhà máy Khu B - Tầng 1', 50000.000, 'K001', 'HOAT_DONG'),
('XSX002', 'Xưởng Sản Xuất Kẹo Dẻo Trái Cây', 'Nhà máy Khu B - Tầng 2', 40000.000, 'K001', 'HOAT_DONG'),
('XSX003', 'Xưởng Bánh Bông Lan Trứng Tươi', 'Nhà máy Khu B - Tầng 3', 30000.000, 'K002', 'HOAT_DONG'),
('XSX004', 'Xưởng Sô-cô-la & Kẹo Hạnh Nhân', 'Nhà máy Khu C - Tầng 1', 25000.000, 'K002', 'HOAT_DONG'),
('XSX005', 'Xưởng Đóng Gói & Hoàn Thiện Bao Bì', 'Nhà máy Khu C - Tầng 2', 80000.000, 'K004', 'HOAT_DONG');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ban_giam_doc`
--
ALTER TABLE `ban_giam_doc`
  ADD PRIMARY KEY (`maThanhVien`),
  ADD UNIQUE KEY `uq_bgd_nhanvien` (`maNhanVien`);

--
-- Indexes for table `bien_ban_kiem_ke`
--
ALTER TABLE `bien_ban_kiem_ke`
  ADD PRIMARY KEY (`maBienBan`),
  ADD KEY `idx_bbkk_kho` (`maKho`),
  ADD KEY `idx_bbkk_nvlap` (`maNhanVienLap`),
  ADD KEY `idx_bbkk_trangthai` (`trangThai`),
  ADD KEY `fk_bbkk_nvcapnhat` (`maNhanVienCapNhat`);

--
-- Indexes for table `bien_ban_kiem_tra_chat_luong`
--
ALTER TABLE `bien_ban_kiem_tra_chat_luong`
  ADD PRIMARY KEY (`maBienBanQC`),
  ADD KEY `idx_bbqc_pnk` (`maPhieuNhap`),
  ADD KEY `idx_bbqc_lo` (`maLo`),
  ADD KEY `idx_bbqc_sku` (`maSKU`),
  ADD KEY `idx_bbqc_nvqc` (`maNhanVienQC`);

--
-- Indexes for table `bien_ban_tra_hang`
--
ALTER TABLE `bien_ban_tra_hang`
  ADD PRIMARY KEY (`maBienBanTra`),
  ADD KEY `idx_bbth_kh` (`maKhachHang`),
  ADD KEY `idx_bbth_nv` (`maNhanVienTiepNhan`);

--
-- Indexes for table `bo_phan`
--
ALTER TABLE `bo_phan`
  ADD PRIMARY KEY (`maBoPhan`);

--
-- Indexes for table `chi_tiet_de_nghi_mua_nvl`
--
ALTER TABLE `chi_tiet_de_nghi_mua_nvl`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ctdnm_denghi_sku` (`maDeNghi`,`maSKU`),
  ADD KEY `idx_ctdnm_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_de_xuat_xu_ly`
--
ALTER TABLE `chi_tiet_de_xuat_xu_ly`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ctdx_dexuat` (`deXuatId`),
  ADD KEY `idx_ctdx_hangloi` (`maHangLoi`),
  ADD KEY `idx_ctdx_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ctdh_donhang_sku` (`maDonHang`,`maSKU`),
  ADD KEY `idx_ctdh_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_don_mua_hang`
--
ALTER TABLE `chi_tiet_don_mua_hang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ctdm_donmua_sku` (`maDonMua`,`maSKU`),
  ADD KEY `idx_ctdm_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_ke_hoach_san_xuat`
--
ALTER TABLE `chi_tiet_ke_hoach_san_xuat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ctkh_kehoach_sku` (`maKeHoach`,`maSKU`),
  ADD KEY `idx_ctkh_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_kiem_ke`
--
ALTER TABLE `chi_tiet_kiem_ke`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ctkk_bienban_sku_lo` (`maBienBan`,`maSKU`,`maLo`,`maViTri`),
  ADD KEY `idx_ctkk_sku` (`maSKU`),
  ADD KEY `idx_ctkk_lo` (`maLo`),
  ADD KEY `idx_ctkk_vitri` (`maViTri`);

--
-- Indexes for table `chi_tiet_lenh_dieu_phoi`
--
ALTER TABLE `chi_tiet_lenh_dieu_phoi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ctldp_lenh` (`maLenhDieuPhoi`),
  ADD KEY `idx_ctldp_lo` (`maLo`),
  ADD KEY `idx_ctldp_sku` (`maSKU`),
  ADD KEY `idx_ctldp_vitri` (`maViTri`);

--
-- Indexes for table `chi_tiet_lenh_san_xuat`
--
ALTER TABLE `chi_tiet_lenh_san_xuat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ctlsx_lenh_sku` (`maLenhSX`,`maSKU`),
  ADD KEY `idx_ctlsx_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_phan_bo`
--
ALTER TABLE `chi_tiet_phan_bo`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ctpb_phieu` (`maPhieuPhanBo`),
  ADD KEY `idx_ctpb_lo` (`maLo`),
  ADD KEY `idx_ctpb_vitri` (`maViTri`),
  ADD KEY `idx_ctpb_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_phieu_nhap_kho`
--
ALTER TABLE `chi_tiet_phieu_nhap_kho`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ctpnk_phieu` (`maPhieuNhap`),
  ADD KEY `idx_ctpnk_lo` (`maLo`),
  ADD KEY `idx_ctpnk_sku` (`maSKU`);

--
-- Indexes for table `chi_tiet_phieu_xuat_kho`
--
ALTER TABLE `chi_tiet_phieu_xuat_kho`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ctpxk_phieu` (`maPhieuXuat`),
  ADD KEY `idx_ctpxk_lo` (`maLo`),
  ADD KEY `idx_ctpxk_vitri` (`maViTri`),
  ADD KEY `idx_ctpxk_sku` (`maSKU`);

--
-- Indexes for table `de_nghi_dieu_phoi_nhap`
--
ALTER TABLE `de_nghi_dieu_phoi_nhap`
  ADD PRIMARY KEY (`maDeNghi`),
  ADD UNIQUE KEY `uq_dndp_pnk` (`maPhieuNhap`),
  ADD UNIQUE KEY `uq_dndp_qc` (`maBienBanQC`),
  ADD UNIQUE KEY `uq_dndp_tra` (`maBienBanTra`),
  ADD KEY `idx_dndp_status` (`trangThai`,`ngayDeNghi`),
  ADD KEY `idx_dndp_source` (`maSKU`,`maLo`),
  ADD KEY `fk_dndp_lot` (`maLo`),
  ADD KEY `fk_dndp_warehouse` (`maKho`),
  ADD KEY `fk_dndp_staff` (`maNhanVienDeNghi`),
  ADD KEY `fk_dndp_qc` (`maNhanVienQC`),
  ADD KEY `fk_dndp_manager` (`maNhanVienQLK`);

--
-- Indexes for table `de_nghi_mua_nvl`
--
ALTER TABLE `de_nghi_mua_nvl`
  ADD PRIMARY KEY (`maDeNghi`),
  ADD KEY `idx_dnm_nv` (`maNhanVienLap`),
  ADD KEY `idx_dnm_khsx` (`maKeHoach`);

--
-- Indexes for table `de_xuat_xu_ly_hang_loi`
--
ALTER TABLE `de_xuat_xu_ly_hang_loi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `maDeXuat` (`maDeXuat`),
  ADD KEY `idx_dxhl_nv` (`maNhanVienLap`),
  ADD KEY `idx_dxhl_trangthai` (`trangThai`);

--
-- Indexes for table `dinh_muc_nvl`
--
ALTER TABLE `dinh_muc_nvl`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dm_tp_nvl` (`maThanhPham`,`maNVL`),
  ADD KEY `idx_dm_tp` (`maThanhPham`),
  ADD KEY `idx_dm_nvl` (`maNVL`);

--
-- Indexes for table `don_hang`
--
ALTER TABLE `don_hang`
  ADD PRIMARY KEY (`maDonHang`),
  ADD KEY `idx_dh_khachhang` (`maKhachHang`);

--
-- Indexes for table `don_mua_hang`
--
ALTER TABLE `don_mua_hang`
  ADD PRIMARY KEY (`maDonMua`),
  ADD KEY `idx_dmh_denghi` (`maDeNghi`),
  ADD KEY `idx_dmh_ncc` (`maNCC`),
  ADD KEY `idx_dmh_nv` (`maNhanVienLap`);

--
-- Indexes for table `giao_dich_kho`
--
ALTER TABLE `giao_dich_kho`
  ADD PRIMARY KEY (`maGiaoDich`),
  ADD KEY `idx_gdk_chungtu` (`maChungTu`),
  ADD KEY `idx_gdk_lo` (`maLo`),
  ADD KEY `idx_gdk_vitri` (`maViTri`),
  ADD KEY `idx_gdk_sku` (`maSKU`),
  ADD KEY `idx_gdk_nv` (`maNhanVien`);

--
-- Indexes for table `hang_loi_hong`
--
ALTER TABLE `hang_loi_hong`
  ADD PRIMARY KEY (`maHangLoi`),
  ADD KEY `idx_hlh_sku` (`maSKU`),
  ADD KEY `idx_hlh_lo` (`maLo`),
  ADD KEY `idx_hlh_kho` (`maKho`);

--
-- Indexes for table `ke_hoach_san_xuat`
--
ALTER TABLE `ke_hoach_san_xuat`
  ADD PRIMARY KEY (`maKeHoach`),
  ADD KEY `idx_khsx_nv` (`maNhanVienLap`),
  ADD KEY `idx_khsx_xuong` (`maXuong`);

--
-- Indexes for table `khach_hang`
--
ALTER TABLE `khach_hang`
  ADD PRIMARY KEY (`maKhachHang`);

--
-- Indexes for table `kho`
--
ALTER TABLE `kho`
  ADD PRIMARY KEY (`maKho`);

--
-- Indexes for table `lenh_dieu_phoi_kho`
--
ALTER TABLE `lenh_dieu_phoi_kho`
  ADD PRIMARY KEY (`maLenhDieuPhoi`),
  ADD KEY `idx_ldp_phieu` (`maPhieuNhap`),
  ADD KEY `idx_ldp_kho` (`maKho`),
  ADD KEY `idx_ldp_nvphat` (`maNhanVienPhatLenh`),
  ADD KEY `idx_ldp_nvthuchien` (`maNhanVienThucHien`);

--
-- Indexes for table `lenh_san_xuat`
--
ALTER TABLE `lenh_san_xuat`
  ADD PRIMARY KEY (`maLenhSX`),
  ADD KEY `idx_lsx_khsx` (`maKeHoach`),
  ADD KEY `idx_lsx_xuong` (`maXuong`),
  ADD KEY `idx_lsx_nv` (`maNhanVienLap`);

--
-- Indexes for table `lo_hang`
--
ALTER TABLE `lo_hang`
  ADD PRIMARY KEY (`maLo`),
  ADD KEY `idx_lo_sku` (`maSKU`),
  ADD KEY `idx_lo_hethan` (`ngayHetHan`),
  ADD KEY `idx_lo_chatluong` (`trangThaiChatLuong`);

--
-- Indexes for table `mat_hang`
--
ALTER TABLE `mat_hang`
  ADD PRIMARY KEY (`maSKU`),
  ADD KEY `idx_mh_loaihang` (`loaiHang`),
  ADD KEY `idx_mh_ncc` (`maNCC`);

--
-- Indexes for table `nguyen_vat_lieu`
--
ALTER TABLE `nguyen_vat_lieu`
  ADD PRIMARY KEY (`maSKU`);

--
-- Indexes for table `nhan_vien`
--
ALTER TABLE `nhan_vien`
  ADD PRIMARY KEY (`maNhanVien`),
  ADD KEY `idx_nv_bophan` (`maBoPhan`);

--
-- Indexes for table `nhat_ky_he_thong`
--
ALTER TABLE `nhat_ky_he_thong`
  ADD PRIMARY KEY (`maNhatKy`),
  ADD KEY `idx_nk_taikhoan` (`maTaiKhoan`),
  ADD KEY `idx_nk_thoigian` (`thoiGianThucHien`);

--
-- Indexes for table `nha_cung_cap`
--
ALTER TABLE `nha_cung_cap`
  ADD PRIMARY KEY (`maNCC`);

--
-- Indexes for table `nhu_cau_nvl`
--
ALTER TABLE `nhu_cau_nvl`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ncnvl_kehoach_nvl` (`maKeHoach`,`maNVL`),
  ADD KEY `idx_ncnvl_nvl` (`maNVL`);

--
-- Indexes for table `nvl_can_cap_lenh_sx`
--
ALTER TABLE `nvl_can_cap_lenh_sx`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nvlls_lenh_sku` (`maLenhSX`,`maSKU`),
  ADD KEY `idx_nvlls_sku` (`maSKU`);

--
-- Indexes for table `phieu_dieu_chuyen_noi_bo`
--
ALTER TABLE `phieu_dieu_chuyen_noi_bo`
  ADD PRIMARY KEY (`maPhieuDieuChuyen`),
  ADD KEY `idx_pdc_khoxuat` (`maKhoXuat`),
  ADD KEY `idx_pdc_khonhap` (`maKhoNhap`),
  ADD KEY `idx_pdc_nv` (`maNhanVienLap`);

--
-- Indexes for table `phieu_nhap_kho`
--
ALTER TABLE `phieu_nhap_kho`
  ADD PRIMARY KEY (`maPhieuNhap`),
  ADD KEY `idx_pnk_kho` (`maKho`),
  ADD KEY `idx_pnk_ncc` (`maNCC`),
  ADD KEY `idx_pnk_nv` (`maNhanVienLap`),
  ADD KEY `idx_pnk_trangthai` (`trangThai`),
  ADD KEY `fk_pnk_donmua` (`maDonMua`);

--
-- Indexes for table `phieu_phan_bo_so_luong`
--
ALTER TABLE `phieu_phan_bo_so_luong`
  ADD PRIMARY KEY (`maPhieuPhanBo`),
  ADD KEY `idx_ppb_lsx` (`maLenhSX`),
  ADD KEY `idx_ppb_khonguon` (`maKhoNguon`),
  ADD KEY `idx_ppb_nv` (`maNhanVien`);

--
-- Indexes for table `phieu_xuat_kho`
--
ALTER TABLE `phieu_xuat_kho`
  ADD PRIMARY KEY (`maPhieuXuat`),
  ADD KEY `idx_pxk_kho` (`maKho`),
  ADD KEY `idx_pxk_nvlap` (`maNhanVienLap`),
  ADD KEY `idx_pxk_nvxuat` (`maNhanVienXuat`);

--
-- Indexes for table `qc_chi_tiet_kiem_tra`
--
ALTER TABLE `qc_chi_tiet_kiem_tra`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qc_ct_phieu` (`maPhieuQC`,`maSKU`,`maLo`),
  ADD KEY `fk_qc_ct_sku` (`maSKU`),
  ADD KEY `fk_qc_ct_lot` (`maLo`);

--
-- Indexes for table `qc_phieu_kiem_tra`
--
ALTER TABLE `qc_phieu_kiem_tra`
  ADD PRIMARY KEY (`maPhieuQC`),
  ADD UNIQUE KEY `uq_qc_chungtu_lan` (`loaiNghiepVu`,`maChungTu`,`lanKiem`),
  ADD KEY `idx_qc_cho_kiem` (`ketQuaQC`,`ngayYeuCau`),
  ADD KEY `idx_qc_nhanvien` (`maNhanVienQC`);

--
-- Indexes for table `quy_hoach_ke`
--
ALTER TABLE `quy_hoach_ke`
  ADD PRIMARY KEY (`maKho`,`maKe`);

--
-- Indexes for table `tai_khoan_nguoi_dung`
--
ALTER TABLE `tai_khoan_nguoi_dung`
  ADD PRIMARY KEY (`maTaiKhoan`),
  ADD UNIQUE KEY `tenDangNhap` (`tenDangNhap`),
  ADD KEY `idx_tk_nhanvien` (`maNhanVien`);

--
-- Indexes for table `thanh_pham`
--
ALTER TABLE `thanh_pham`
  ADD PRIMARY KEY (`maSKU`);

--
-- Indexes for table `thanh_vien_kiem_ke`
--
ALTER TABLE `thanh_vien_kiem_ke`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tvkk_bienban_nv` (`maBienBan`,`maNhanVien`),
  ADD KEY `idx_tvkk_nv` (`maNhanVien`);

--
-- Indexes for table `ton_kho`
--
ALTER TABLE `ton_kho`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tonkho_lo_vitri` (`maLo`,`maViTri`),
  ADD KEY `idx_tk_lo` (`maLo`),
  ADD KEY `idx_tk_vitri` (`maViTri`),
  ADD KEY `idx_tk_sku` (`maSKU`);

--
-- Indexes for table `vai_tro`
--
ALTER TABLE `vai_tro`
  ADD PRIMARY KEY (`maVaiTro`);

--
-- Indexes for table `vi_tri_luu_kho`
--
ALTER TABLE `vi_tri_luu_kho`
  ADD PRIMARY KEY (`maViTri`),
  ADD KEY `idx_vt_kho` (`maKho`);

--
-- Indexes for table `xuong_san_xuat`
--
ALTER TABLE `xuong_san_xuat`
  ADD PRIMARY KEY (`maXuong`),
  ADD KEY `idx_xsx_khonvl` (`maKhoNVL`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `chi_tiet_de_nghi_mua_nvl`
--
ALTER TABLE `chi_tiet_de_nghi_mua_nvl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_de_xuat_xu_ly`
--
ALTER TABLE `chi_tiet_de_xuat_xu_ly`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_don_mua_hang`
--
ALTER TABLE `chi_tiet_don_mua_hang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_ke_hoach_san_xuat`
--
ALTER TABLE `chi_tiet_ke_hoach_san_xuat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_kiem_ke`
--
ALTER TABLE `chi_tiet_kiem_ke`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chi_tiet_lenh_dieu_phoi`
--
ALTER TABLE `chi_tiet_lenh_dieu_phoi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_lenh_san_xuat`
--
ALTER TABLE `chi_tiet_lenh_san_xuat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_phan_bo`
--
ALTER TABLE `chi_tiet_phan_bo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_phieu_nhap_kho`
--
ALTER TABLE `chi_tiet_phieu_nhap_kho`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chi_tiet_phieu_xuat_kho`
--
ALTER TABLE `chi_tiet_phieu_xuat_kho`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `de_xuat_xu_ly_hang_loi`
--
ALTER TABLE `de_xuat_xu_ly_hang_loi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dinh_muc_nvl`
--
ALTER TABLE `dinh_muc_nvl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `giao_dich_kho`
--
ALTER TABLE `giao_dich_kho`
  MODIFY `maGiaoDich` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `nhat_ky_he_thong`
--
ALTER TABLE `nhat_ky_he_thong`
  MODIFY `maNhatKy` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=191;

--
-- AUTO_INCREMENT for table `nhu_cau_nvl`
--
ALTER TABLE `nhu_cau_nvl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nvl_can_cap_lenh_sx`
--
ALTER TABLE `nvl_can_cap_lenh_sx`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qc_chi_tiet_kiem_tra`
--
ALTER TABLE `qc_chi_tiet_kiem_tra`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `thanh_vien_kiem_ke`
--
ALTER TABLE `thanh_vien_kiem_ke`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ton_kho`
--
ALTER TABLE `ton_kho`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Structure for view `vw_hang_dang_ve`
--
DROP TABLE IF EXISTS `vw_hang_dang_ve`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_hang_dang_ve`  AS SELECT `ct`.`maSKU` AS `maSKU`, `mh`.`tenHang` AS `tenHang`, `mh`.`donViTinh` AS `donViTinh`, sum(`ct`.`soLuongDat` - `ct`.`soLuongDaNhan`) AS `hangDangVe` FROM ((`chi_tiet_don_mua_hang` `ct` join `don_mua_hang` `dmh` on(`ct`.`maDonMua` = `dmh`.`maDonMua`)) join `mat_hang` `mh` on(`ct`.`maSKU` = `mh`.`maSKU`)) WHERE `dmh`.`trangThai` in ('CHO_DUYET','DA_DUYET','DANG_GIAO') AND `ct`.`soLuongDat` - `ct`.`soLuongDaNhan` > 0 GROUP BY `ct`.`maSKU`, `mh`.`tenHang`, `mh`.`donViTinh` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_qc_cong_viec_cho`
--
DROP TABLE IF EXISTS `vw_qc_cong_viec_cho`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_qc_cong_viec_cho`  AS SELECT 'DE_NGHI_NHAP' AS `loaiNghiepVu`, `d`.`maDeNghi` AS `maChungTu` FROM (`de_nghi_dieu_phoi_nhap` `d` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'DE_NGHI_NHAP' and `q`.`maChungTu` = `d`.`maDeNghi`)) WHERE (`d`.`trangThai` = 'CHO_QC' OR `d`.`trangThai` = 'CHO_QLK' AND `d`.`ketQuaQC` = 'KHONG_AP_DUNG') AND (`q`.`maPhieuQC` is null OR `q`.`ketQuaQC` = 'CHO_KIEM')union all select 'NHAP' AS `NHAP`,`p`.`maPhieuNhap` AS `maPhieuNhap` from (`phieu_nhap_kho` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'NHAP' and `q`.`maChungTu` = `p`.`maPhieuNhap`)) where `p`.`trangThai` = 'CHO_DIEU_PHOI' and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') union all select 'XUAT' AS `XUAT`,`p`.`maPhieuXuat` AS `maPhieuXuat` from (`phieu_xuat_kho` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'XUAT' and `q`.`maChungTu` = `p`.`maPhieuXuat`)) where `p`.`trangThai` = 'CHO_XUAT' and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') union all select 'TRA_VE' AS `TRA_VE`,`p`.`maBienBanTra` AS `maBienBanTra` from (`bien_ban_tra_hang` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'TRA_VE' and `q`.`maChungTu` = `p`.`maBienBanTra`)) where `p`.`trangThai` = 'CHO_XU_LY' and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') and !exists(select 1 from `de_nghi_dieu_phoi_nhap` `d` where `d`.`maBienBanTra` = `p`.`maBienBanTra` limit 1) union all select 'HANG_LOI' AS `HANG_LOI`,`p`.`maHangLoi` AS `maHangLoi` from (`hang_loi_hong` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'HANG_LOI' and `q`.`maChungTu` = `p`.`maHangLoi`)) where `p`.`trangThai` in ('CHO_XU_LY','DANG_XU_LY') and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM')  ;

-- --------------------------------------------------------

--
-- Structure for view `vw_qc_ket_qua_moi_nhat`
--
DROP TABLE IF EXISTS `vw_qc_ket_qua_moi_nhat`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_qc_ket_qua_moi_nhat`  AS SELECT `q`.`maPhieuQC` AS `maPhieuQC`, `q`.`loaiNghiepVu` AS `loaiNghiepVu`, `q`.`maChungTu` AS `maChungTu`, `q`.`lanKiem` AS `lanKiem`, `q`.`ketQuaQC` AS `ketQuaQC`, `q`.`maNhanVienQC` AS `maNhanVienQC`, `q`.`ngayYeuCau` AS `ngayYeuCau`, `q`.`ngayKiemTra` AS `ngayKiemTra`, `q`.`ghiChu` AS `ghiChu` FROM (`qc_phieu_kiem_tra` `q` join (select `qc_phieu_kiem_tra`.`loaiNghiepVu` AS `loaiNghiepVu`,`qc_phieu_kiem_tra`.`maChungTu` AS `maChungTu`,max(`qc_phieu_kiem_tra`.`lanKiem`) AS `lanMoiNhat` from `qc_phieu_kiem_tra` group by `qc_phieu_kiem_tra`.`loaiNghiepVu`,`qc_phieu_kiem_tra`.`maChungTu`) `lastqc` on(`lastqc`.`loaiNghiepVu` = `q`.`loaiNghiepVu` and `lastqc`.`maChungTu` = `q`.`maChungTu` and `lastqc`.`lanMoiNhat` = `q`.`lanKiem`)) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_ton_kho_kha_dung`
--
DROP TABLE IF EXISTS `vw_ton_kho_kha_dung`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_ton_kho_kha_dung`  AS SELECT `mh`.`maSKU` AS `maSKU`, `mh`.`tenHang` AS `tenHang`, `mh`.`loaiHang` AS `loaiHang`, `mh`.`donViTinh` AS `donViTinh`, `mh`.`tonToiThieu` AS `tonToiThieu`, coalesce(`ton_lo`.`tongTonKhaDungLo`,0.000) AS `tongTonKhaDungLo`, coalesce(`giu_cho_lsx`.`tongGiuChoLSX`,0.000) AS `tongGiuChoLSX`, greatest(0.000,coalesce(`ton_lo`.`tongTonKhaDungLo`,0.000) - coalesce(`giu_cho_lsx`.`tongGiuChoLSX`,0.000)) AS `tonKhaDung` FROM ((`mat_hang` `mh` left join (select `vw_ton_kho_lo`.`maSKU` AS `maSKU`,sum(`vw_ton_kho_lo`.`tonKhaDungLo`) AS `tongTonKhaDungLo` from `vw_ton_kho_lo` group by `vw_ton_kho_lo`.`maSKU`) `ton_lo` on(`mh`.`maSKU` = `ton_lo`.`maSKU`)) left join (select `nvl`.`maSKU` AS `maSKU`,sum(`nvl`.`soLuongCanCap` - `nvl`.`soLuongDaPhanBo`) AS `tongGiuChoLSX` from (`nvl_can_cap_lenh_sx` `nvl` join `lenh_san_xuat` `lsx` on(`nvl`.`maLenhSX` = `lsx`.`maLenhSX`)) where `lsx`.`trangThai` in ('DA_PHAT','DANG_PHAN_BO') and `nvl`.`soLuongCanCap` - `nvl`.`soLuongDaPhanBo` > 0 group by `nvl`.`maSKU`) `giu_cho_lsx` on(`mh`.`maSKU` = `giu_cho_lsx`.`maSKU`)) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_ton_kho_lo`
--
DROP TABLE IF EXISTS `vw_ton_kho_lo`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_ton_kho_lo`  AS SELECT `tk`.`maLo` AS `maLo`, `tk`.`maViTri` AS `maViTri`, `lh`.`maSKU` AS `maSKU`, `mh`.`tenHang` AS `tenHang`, `mh`.`donViTinh` AS `donViTinh`, `vt`.`maKho` AS `maKho`, `k`.`tenKho` AS `tenKho`, `lh`.`ngaySanXuat` AS `ngaySanXuat`, `lh`.`ngayHetHan` AS `ngayHetHan`, `lh`.`trangThaiChatLuong` AS `trangThaiChatLuong`, `tk`.`soLuongThucTe` AS `soLuongThucTe`, `tk`.`soLuongGiuCho` AS `soLuongGiuCho`, `tk`.`soLuongThucTe`- `tk`.`soLuongGiuCho` AS `tonKhaDungLo` FROM ((((`ton_kho` `tk` join `lo_hang` `lh` on(`tk`.`maLo` = `lh`.`maLo`)) join `mat_hang` `mh` on(`lh`.`maSKU` = `mh`.`maSKU`)) join `vi_tri_luu_kho` `vt` on(`tk`.`maViTri` = `vt`.`maViTri`)) join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) WHERE `lh`.`trangThaiChatLuong` = 'DAT' AND (`lh`.`ngayHetHan` is null OR `lh`.`ngayHetHan` >= curdate()) AND `tk`.`soLuongThucTe` - `tk`.`soLuongGiuCho` > 0 ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ban_giam_doc`
--
ALTER TABLE `ban_giam_doc`
  ADD CONSTRAINT `fk_bgd_nhanvien` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `bien_ban_kiem_ke`
--
ALTER TABLE `bien_ban_kiem_ke`
  ADD CONSTRAINT `fk_bbkk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bbkk_nvcapnhat` FOREIGN KEY (`maNhanVienCapNhat`) REFERENCES `nhan_vien` (`maNhanVien`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bbkk_nvlap` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `bien_ban_kiem_tra_chat_luong`
--
ALTER TABLE `bien_ban_kiem_tra_chat_luong`
  ADD CONSTRAINT `fk_bbqc_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bbqc_nvqc` FOREIGN KEY (`maNhanVienQC`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bbqc_pnk` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bbqc_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `bien_ban_tra_hang`
--
ALTER TABLE `bien_ban_tra_hang`
  ADD CONSTRAINT `fk_bbth_kh` FOREIGN KEY (`maKhachHang`) REFERENCES `khach_hang` (`maKhachHang`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bbth_nv` FOREIGN KEY (`maNhanVienTiepNhan`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_de_nghi_mua_nvl`
--
ALTER TABLE `chi_tiet_de_nghi_mua_nvl`
  ADD CONSTRAINT `fk_ctdnm_denghi` FOREIGN KEY (`maDeNghi`) REFERENCES `de_nghi_mua_nvl` (`maDeNghi`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctdnm_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_de_xuat_xu_ly`
--
ALTER TABLE `chi_tiet_de_xuat_xu_ly`
  ADD CONSTRAINT `fk_ctdx_dexuat` FOREIGN KEY (`deXuatId`) REFERENCES `de_xuat_xu_ly_hang_loi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctdx_hangloi` FOREIGN KEY (`maHangLoi`) REFERENCES `hang_loi_hong` (`maHangLoi`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctdx_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD CONSTRAINT `fk_ctdh_donhang` FOREIGN KEY (`maDonHang`) REFERENCES `don_hang` (`maDonHang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctdh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_don_mua_hang`
--
ALTER TABLE `chi_tiet_don_mua_hang`
  ADD CONSTRAINT `fk_ctdm_donmua` FOREIGN KEY (`maDonMua`) REFERENCES `don_mua_hang` (`maDonMua`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctdm_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_ke_hoach_san_xuat`
--
ALTER TABLE `chi_tiet_ke_hoach_san_xuat`
  ADD CONSTRAINT `fk_ctkh_kehoach` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_kiem_ke`
--
ALTER TABLE `chi_tiet_kiem_ke`
  ADD CONSTRAINT `fk_ctkk_bienban` FOREIGN KEY (`maBienBan`) REFERENCES `bien_ban_kiem_ke` (`maBienBan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_lenh_dieu_phoi`
--
ALTER TABLE `chi_tiet_lenh_dieu_phoi`
  ADD CONSTRAINT `fk_ctldp_lenh` FOREIGN KEY (`maLenhDieuPhoi`) REFERENCES `lenh_dieu_phoi_kho` (`maLenhDieuPhoi`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctldp_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctldp_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctldp_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_lenh_san_xuat`
--
ALTER TABLE `chi_tiet_lenh_san_xuat`
  ADD CONSTRAINT `fk_ctlsx_lenh` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctlsx_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phan_bo`
--
ALTER TABLE `chi_tiet_phan_bo`
  ADD CONSTRAINT `fk_ctpb_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpb_phieu` FOREIGN KEY (`maPhieuPhanBo`) REFERENCES `phieu_phan_bo_so_luong` (`maPhieuPhanBo`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpb_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpb_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_nhap_kho`
--
ALTER TABLE `chi_tiet_phieu_nhap_kho`
  ADD CONSTRAINT `fk_ctpnk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpnk_phieu` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpnk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_phieu_xuat_kho`
--
ALTER TABLE `chi_tiet_phieu_xuat_kho`
  ADD CONSTRAINT `fk_ctpxk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpxk_phieu` FOREIGN KEY (`maPhieuXuat`) REFERENCES `phieu_xuat_kho` (`maPhieuXuat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpxk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctpxk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE;

--
-- Constraints for table `de_nghi_dieu_phoi_nhap`
--
ALTER TABLE `de_nghi_dieu_phoi_nhap`
  ADD CONSTRAINT `fk_dndp_lot` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`),
  ADD CONSTRAINT `fk_dndp_manager` FOREIGN KEY (`maNhanVienQLK`) REFERENCES `nhan_vien` (`maNhanVien`),
  ADD CONSTRAINT `fk_dndp_qc` FOREIGN KEY (`maNhanVienQC`) REFERENCES `nhan_vien` (`maNhanVien`),
  ADD CONSTRAINT `fk_dndp_qc_doc` FOREIGN KEY (`maBienBanQC`) REFERENCES `bien_ban_kiem_tra_chat_luong` (`maBienBanQC`),
  ADD CONSTRAINT `fk_dndp_receipt` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`),
  ADD CONSTRAINT `fk_dndp_return` FOREIGN KEY (`maBienBanTra`) REFERENCES `bien_ban_tra_hang` (`maBienBanTra`),
  ADD CONSTRAINT `fk_dndp_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`),
  ADD CONSTRAINT `fk_dndp_staff` FOREIGN KEY (`maNhanVienDeNghi`) REFERENCES `nhan_vien` (`maNhanVien`),
  ADD CONSTRAINT `fk_dndp_warehouse` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`);

--
-- Constraints for table `de_nghi_mua_nvl`
--
ALTER TABLE `de_nghi_mua_nvl`
  ADD CONSTRAINT `fk_dnm_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dnm_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `de_xuat_xu_ly_hang_loi`
--
ALTER TABLE `de_xuat_xu_ly_hang_loi`
  ADD CONSTRAINT `fk_dxhl_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `dinh_muc_nvl`
--
ALTER TABLE `dinh_muc_nvl`
  ADD CONSTRAINT `fk_dm_nvl` FOREIGN KEY (`maNVL`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dm_tp` FOREIGN KEY (`maThanhPham`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `don_hang`
--
ALTER TABLE `don_hang`
  ADD CONSTRAINT `fk_dh_khachhang` FOREIGN KEY (`maKhachHang`) REFERENCES `khach_hang` (`maKhachHang`) ON UPDATE CASCADE;

--
-- Constraints for table `don_mua_hang`
--
ALTER TABLE `don_mua_hang`
  ADD CONSTRAINT `fk_dmh_denghi` FOREIGN KEY (`maDeNghi`) REFERENCES `de_nghi_mua_nvl` (`maDeNghi`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dmh_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nha_cung_cap` (`maNCC`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dmh_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `giao_dich_kho`
--
ALTER TABLE `giao_dich_kho`
  ADD CONSTRAINT `fk_gdk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gdk_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gdk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gdk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE;

--
-- Constraints for table `hang_loi_hong`
--
ALTER TABLE `hang_loi_hong`
  ADD CONSTRAINT `fk_hlh_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hlh_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hlh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `ke_hoach_san_xuat`
--
ALTER TABLE `ke_hoach_san_xuat`
  ADD CONSTRAINT `fk_khsx_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_khsx_xuong` FOREIGN KEY (`maXuong`) REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE;

--
-- Constraints for table `lenh_dieu_phoi_kho`
--
ALTER TABLE `lenh_dieu_phoi_kho`
  ADD CONSTRAINT `fk_ldp_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ldp_nvphat` FOREIGN KEY (`maNhanVienPhatLenh`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ldp_nvthuchien` FOREIGN KEY (`maNhanVienThucHien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ldp_phieu` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON UPDATE CASCADE;

--
-- Constraints for table `lenh_san_xuat`
--
ALTER TABLE `lenh_san_xuat`
  ADD CONSTRAINT `fk_lsx_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lsx_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lsx_xuong` FOREIGN KEY (`maXuong`) REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE;

--
-- Constraints for table `lo_hang`
--
ALTER TABLE `lo_hang`
  ADD CONSTRAINT `fk_lo_mathang` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `mat_hang`
--
ALTER TABLE `mat_hang`
  ADD CONSTRAINT `fk_mathang_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nha_cung_cap` (`maNCC`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `nguyen_vat_lieu`
--
ALTER TABLE `nguyen_vat_lieu`
  ADD CONSTRAINT `fk_nvl_mathang` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `nhan_vien`
--
ALTER TABLE `nhan_vien`
  ADD CONSTRAINT `fk_nv_bophan` FOREIGN KEY (`maBoPhan`) REFERENCES `bo_phan` (`maBoPhan`) ON UPDATE CASCADE;

--
-- Constraints for table `nhat_ky_he_thong`
--
ALTER TABLE `nhat_ky_he_thong`
  ADD CONSTRAINT `fk_nk_taikhoan` FOREIGN KEY (`maTaiKhoan`) REFERENCES `tai_khoan_nguoi_dung` (`maTaiKhoan`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `nhu_cau_nvl`
--
ALTER TABLE `nhu_cau_nvl`
  ADD CONSTRAINT `fk_ncnvl_kehoach` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ncnvl_nvl` FOREIGN KEY (`maNVL`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `nvl_can_cap_lenh_sx`
--
ALTER TABLE `nvl_can_cap_lenh_sx`
  ADD CONSTRAINT `fk_nvlls_lenh` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_nvlls_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `phieu_dieu_chuyen_noi_bo`
--
ALTER TABLE `phieu_dieu_chuyen_noi_bo`
  ADD CONSTRAINT `fk_pdc_khonhap` FOREIGN KEY (`maKhoNhap`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pdc_khoxuat` FOREIGN KEY (`maKhoXuat`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pdc_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `phieu_nhap_kho`
--
ALTER TABLE `phieu_nhap_kho`
  ADD CONSTRAINT `fk_pnk_donmua` FOREIGN KEY (`maDonMua`) REFERENCES `don_mua_hang` (`maDonMua`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pnk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pnk_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nha_cung_cap` (`maNCC`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pnk_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `phieu_phan_bo_so_luong`
--
ALTER TABLE `phieu_phan_bo_so_luong`
  ADD CONSTRAINT `fk_ppb_khonguon` FOREIGN KEY (`maKhoNguon`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ppb_lsx` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ppb_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `phieu_xuat_kho`
--
ALTER TABLE `phieu_xuat_kho`
  ADD CONSTRAINT `fk_pxk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pxk_nvlap` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pxk_nvxuat` FOREIGN KEY (`maNhanVienXuat`) REFERENCES `nhan_vien` (`maNhanVien`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `qc_chi_tiet_kiem_tra`
--
ALTER TABLE `qc_chi_tiet_kiem_tra`
  ADD CONSTRAINT `fk_qc_ct_lot` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`),
  ADD CONSTRAINT `fk_qc_ct_phieu` FOREIGN KEY (`maPhieuQC`) REFERENCES `qc_phieu_kiem_tra` (`maPhieuQC`),
  ADD CONSTRAINT `fk_qc_ct_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`);

--
-- Constraints for table `qc_phieu_kiem_tra`
--
ALTER TABLE `qc_phieu_kiem_tra`
  ADD CONSTRAINT `fk_qc_phieu_nv` FOREIGN KEY (`maNhanVienQC`) REFERENCES `nhan_vien` (`maNhanVien`);

--
-- Constraints for table `quy_hoach_ke`
--
ALTER TABLE `quy_hoach_ke`
  ADD CONSTRAINT `fk_qhk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE;

--
-- Constraints for table `tai_khoan_nguoi_dung`
--
ALTER TABLE `tai_khoan_nguoi_dung`
  ADD CONSTRAINT `fk_tk_nhanvien` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `thanh_pham`
--
ALTER TABLE `thanh_pham`
  ADD CONSTRAINT `fk_tp_mathang` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE;

--
-- Constraints for table `thanh_vien_kiem_ke`
--
ALTER TABLE `thanh_vien_kiem_ke`
  ADD CONSTRAINT `fk_tvkk_bienban` FOREIGN KEY (`maBienBan`) REFERENCES `bien_ban_kiem_ke` (`maBienBan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tvkk_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE;

--
-- Constraints for table `ton_kho`
--
ALTER TABLE `ton_kho`
  ADD CONSTRAINT `fk_tk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE;

--
-- Constraints for table `vi_tri_luu_kho`
--
ALTER TABLE `vi_tri_luu_kho`
  ADD CONSTRAINT `fk_vt_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE;

--
-- Constraints for table `xuong_san_xuat`
--
ALTER TABLE `xuong_san_xuat`
  ADD CONSTRAINT `fk_xsx_khonvl` FOREIGN KEY (`maKhoNVL`) REFERENCES `kho` (`maKho`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
