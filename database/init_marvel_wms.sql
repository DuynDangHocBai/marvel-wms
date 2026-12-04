-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: marvel_wms
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `ban_giam_doc`
--

DROP TABLE IF EXISTS `ban_giam_doc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ban_giam_doc` (
  `maThanhVien` varchar(20) NOT NULL,
  `maNhanVien` varchar(20) NOT NULL,
  `chucVu` varchar(100) NOT NULL,
  `phamViPheDuyet` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`maThanhVien`),
  UNIQUE KEY `uq_bgd_nhanvien` (`maNhanVien`),
  CONSTRAINT `fk_bgd_nhanvien` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ban_giam_doc`
--

LOCK TABLES `ban_giam_doc` WRITE;
/*!40000 ALTER TABLE `ban_giam_doc` DISABLE KEYS */;
INSERT INTO `ban_giam_doc` VALUES ('BGD01','NV005','Giám Đốc Điều Hành','Toàn quyền phê duyệt kế hoạch sản xuất, mua hàng và biên bản kiểm kê');
/*!40000 ALTER TABLE `ban_giam_doc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bien_ban_kiem_ke`
--

DROP TABLE IF EXISTS `bien_ban_kiem_ke`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `yKienPheDuyet` text DEFAULT NULL,
  `nguoiDuyet` varchar(50) DEFAULT NULL,
  `ngayDuyet` datetime DEFAULT NULL,
  `lyDoTuChoi` text DEFAULT NULL,
  PRIMARY KEY (`maBienBan`),
  KEY `idx_bbkk_kho` (`maKho`),
  KEY `idx_bbkk_nvlap` (`maNhanVienLap`),
  KEY `idx_bbkk_trangthai` (`trangThai`),
  KEY `fk_bbkk_nvcapnhat` (`maNhanVienCapNhat`),
  CONSTRAINT `fk_bbkk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bbkk_nvcapnhat` FOREIGN KEY (`maNhanVienCapNhat`) REFERENCES `nhan_vien` (`maNhanVien`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bbkk_nvlap` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bien_ban_kiem_ke`
--

LOCK TABLES `bien_ban_kiem_ke` WRITE;
/*!40000 ALTER TABLE `bien_ban_kiem_ke` DISABLE KEYS */;
INSERT INTO `bien_ban_kiem_ke` VALUES ('BBKK-2026-001','2026-10-28','K_NVL01','NV002','CHO_BGD_DUYET',NULL,NULL,128000.00,66000.00,194000.00,62000.00,'Chênh lệch hao hụt tự nhiên do độ ẩm không khí',NULL,NULL,NULL,NULL),('BBKK-2611-002','2026-11-05','K_NVL01','NV003','DA_DUYET','2026-11-05 16:30:00','NV003',0.00,90000.00,90000.00,-90000.00,'Hao hụt tự nhiên bột mì trong quá trình cân chia mẻ sản xuất',NULL,'NV002','2026-11-06 09:00:00',NULL),('BBKK-2611-003','2026-11-10','K_NVL02','NV002','DA_DUYET','2026-11-10 17:15:00','NV002',475000.00,290000.00,765000.00,185000.00,'Kiểm kê định kỳ kho lạnh: dư sữa bột, thiếu bơ lạt do sai số cân',NULL,'NV002','2026-11-11 08:45:00',NULL),('BBKK-2611-004','2026-11-15','K_NVL03','NV003','CHO_BGD_DUYET','2026-11-15 15:40:00','NV003',0.00,555000.00,555000.00,-555000.00,'Thiếu hụt gelatin lá do rách bao bì khi bốc xếp',NULL,NULL,NULL,NULL),('BBKK-2611-005','2026-11-20','K_NVL04','NV002','DA_DUYET','2026-11-20 14:20:00','NV002',6000.00,0.00,6000.00,6000.00,'Dư 5 cuộn màng nhôm do nhà cung cấp giao kèm hàng khuyến mãi',NULL,'NV002','2026-11-21 10:00:00',NULL),('BBKK-2611-006','2026-11-25','K_TP01','NV003','CHO_BGD_DUYET','2026-11-25 16:05:00','NV003',0.00,425000.00,425000.00,-425000.00,'Thiếu 5 hộp bánh quy bơ mẫu kiểm tra chất lượng chưa ghi phiếu xuất mẫu',NULL,NULL,NULL,NULL),('BBKK-2612-007','2026-12-01','K_TP02','NV002','DA_DUYET','2026-12-01 16:50:00','NV002',160000.00,96000.00,256000.00,64000.00,'Đối soát kiểm đếm cuối tháng tại kho thành phẩm kẹo dẻo',NULL,'NV002','2026-12-02 09:15:00',NULL),('BBKK-2612-008','2026-12-02','K_NVL01','NV003','CHO_BGD_DUYET','2026-12-02 15:30:00','NV003',97500.00,330000.00,427500.00,-232500.00,'Chênh lệch bột mì đa dụng và đường tinh luyện sau đợt xuất sản xuất',NULL,NULL,NULL,NULL),('BBKK-2612-009','2026-12-02','K_NVL02','NV002','DA_DUYET','2026-12-02 17:10:00','NV002',0.00,0.00,0.00,0.00,'Kiểm kê đột xuất kho lạnh — khớp 100% sổ sách',NULL,'NV002','2026-12-03 08:30:00',NULL),('BBKK-2612-010','2026-12-03','K_NVL03','NV003','CHO_BGD_DUYET','2026-12-03 16:20:00','NV003',0.00,1350000.00,1350000.00,-1350000.00,'Thiếu 10kg bột cacao Puratos do ẩm mốc phải hủy mẫu',NULL,NULL,NULL,NULL),('BBKK-2612-011','2026-12-04','K_TP01','NV002','CHO_BGD_DUYET','2026-12-04 11:15:00','NV002',425000.00,170000.00,595000.00,255000.00,'Kiểm kê chéo trước đợt xuất hàng lễ hội tháng 12',NULL,NULL,NULL,NULL),('BBKK-2612-012','2026-12-05','K_NVL01','NV002','CHO_BGD_DUYET',NULL,NULL,0.00,0.00,0.00,0.00,'Đợt 1 -12/2026',NULL,NULL,NULL,NULL),('BBKK-2612-013','2026-12-05','K_NVL01','NV002','CHO_BGD_DUYET',NULL,NULL,4400000.00,442166000.00,446566000.00,-437766000.00,'Đợt 2 - T12/2026',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `bien_ban_kiem_ke` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bien_ban_kiem_tra_chat_luong`
--

DROP TABLE IF EXISTS `bien_ban_kiem_tra_chat_luong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maBienBanQC`),
  KEY `idx_bbqc_pnk` (`maPhieuNhap`),
  KEY `idx_bbqc_lo` (`maLo`),
  KEY `idx_bbqc_sku` (`maSKU`),
  KEY `idx_bbqc_nvqc` (`maNhanVienQC`),
  CONSTRAINT `fk_bbqc_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bbqc_nvqc` FOREIGN KEY (`maNhanVienQC`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bbqc_pnk` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bbqc_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bien_ban_kiem_tra_chat_luong`
--

LOCK TABLES `bien_ban_kiem_tra_chat_luong` WRITE;
/*!40000 ALTER TABLE `bien_ban_kiem_tra_chat_luong` DISABLE KEYS */;
INSERT INTO `bien_ban_kiem_tra_chat_luong` VALUES ('BBQC-2611-0001','PNK-2611-0002','LO_BB002_01','BB002','2026-11-24','NV004',100.000,100.000,0.000,'DAT','QC đề nghị DNDP-2611-0002 / QC-2611-0002: đạt'),('BBQC-2612-0001','PNK-2612-0001','LOT-SP001-2612-01','SP001','2026-12-04','NV004',600.000,600.000,0.000,'DAT','QC đề nghị DNDP-2612-0001 / QC-2612-0001: ok'),('BBQC-2612-0002','PNK-2612-0002','LOT-SP001-2612-02','SP001','2026-12-04','NV004',10.000,10.000,0.000,'DAT','QC đề nghị DNDP-2612-0002 / QC-2612-0003: OK'),('BBQC-2612-0003','PNK-2612-0003','LOT-SP001-2612-03','SP001','2026-12-04','NV004',10000.000,10000.000,0.000,'DAT','QC đề nghị DNDP-2612-0003 / QC-2612-0006: AA'),('BBQC-2612-0004','PNK-2612-0004','LOT-SP001-2612-04','SP003','2026-12-04','NV004',30000.000,30000.000,0.000,'DAT','QC đề nghị DNDP-2612-0004 / QC-2612-0008: AAA');
/*!40000 ALTER TABLE `bien_ban_kiem_tra_chat_luong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bien_ban_tra_hang`
--

DROP TABLE IF EXISTS `bien_ban_tra_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bien_ban_tra_hang` (
  `maBienBanTra` varchar(32) NOT NULL,
  `maKhachHang` varchar(20) DEFAULT NULL,
  `ngayTra` date NOT NULL,
  `maNhanVienTiepNhan` varchar(20) NOT NULL,
  `lyDoTra` text NOT NULL,
  `trangThai` enum('CHO_XU_LY','DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  PRIMARY KEY (`maBienBanTra`),
  KEY `idx_bbth_kh` (`maKhachHang`),
  KEY `idx_bbth_nv` (`maNhanVienTiepNhan`),
  CONSTRAINT `fk_bbth_kh` FOREIGN KEY (`maKhachHang`) REFERENCES `khach_hang` (`maKhachHang`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bbth_nv` FOREIGN KEY (`maNhanVienTiepNhan`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bien_ban_tra_hang`
--

LOCK TABLES `bien_ban_tra_hang` WRITE;
/*!40000 ALTER TABLE `bien_ban_tra_hang` DISABLE KEYS */;
/*!40000 ALTER TABLE `bien_ban_tra_hang` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/  /*!50003 TRIGGER `trg_qc_truoc_xu_ly_tra_ve` BEFORE UPDATE ON `bien_ban_tra_hang` FOR EACH ROW BEGIN
    IF NEW.trangThai = 'DA_XU_LY'
       AND OLD.trangThai <> 'DA_XU_LY' THEN

        CALL sp_qc_kiem_tra_chung_tu(
            'TRA_VE',
            NEW.maBienBanTra,
            0
        );

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `bo_phan`
--

DROP TABLE IF EXISTS `bo_phan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bo_phan` (
  `maBoPhan` varchar(20) NOT NULL,
  `tenBoPhan` varchar(100) NOT NULL,
  `moTa` text DEFAULT NULL,
  PRIMARY KEY (`maBoPhan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bo_phan`
--

LOCK TABLES `bo_phan` WRITE;
/*!40000 ALTER TABLE `bo_phan` DISABLE KEYS */;
INSERT INTO `bo_phan` VALUES ('BP_BGD','Ban Giám Đốc','Điều hành doanh nghiệp, phê duyệt kế hoạch, hạn mức và kiểm kê'),('BP_IT','Phòng Công Nghệ Thông Tin','Quản trị hệ thống, hạ tầng mạng và phần mềm WMS'),('BP_KCS','Bộ Phận Kiểm Tra Chất Lượng','Kiểm tra chất lượng (QA/QC) NVL nhập kho và đề xuất hàng lỗi hỏng'),('BP_KHO','Bộ Phận Quản Lý Kho','Quản lý kho nguyên vật liệu, thành phẩm, điều phối và kiểm kê'),('BP_LKH','Bộ Phận Lập Kế Hoạch','Lập kế hoạch sản xuất, tính toán định mức và lập đề nghị mua NVL'),('BP_SX','Khối Xưởng Sản Xuất','Vận hành dây chuyền sản xuất bánh kẹo theo lệnh');
/*!40000 ALTER TABLE `bo_phan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_de_nghi_mua_nvl`
--

DROP TABLE IF EXISTS `chi_tiet_de_nghi_mua_nvl`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_de_nghi_mua_nvl` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maDeNghi` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `nhuCauSX` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonKhaDung` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonToiThieu` decimal(15,3) NOT NULL DEFAULT 0.000,
  `hangDangVe` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongDeXuat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongMua` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ngoaiKeHoach` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctdnm_denghi_sku` (`maDeNghi`,`maSKU`),
  KEY `idx_ctdnm_sku` (`maSKU`),
  CONSTRAINT `fk_ctdnm_denghi` FOREIGN KEY (`maDeNghi`) REFERENCES `de_nghi_mua_nvl` (`maDeNghi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctdnm_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_de_nghi_mua_nvl`
--

LOCK TABLES `chi_tiet_de_nghi_mua_nvl` WRITE;
/*!40000 ALTER TABLE `chi_tiet_de_nghi_mua_nvl` DISABLE KEYS */;
INSERT INTO `chi_tiet_de_nghi_mua_nvl` VALUES (1,'DNM-20261028-0001','NVL005',6000.000,150000.000,30000.000,0.000,20000.000,20000.000,0),(2,'DNM-20261028-0001','NVL001',12500.000,500000.000,50000.000,0.000,50000.000,50000.000,0),(3,'DNM-20261123-0001','NVL007',2700.000,50000.000,15000.000,0.000,0.000,10.000,0),(9,'DNM-20261204-0001','NVL001',0.000,497500.000,50000.000,0.000,0.000,1.000,1),(10,'DNM-20261204-0001','NVL002',0.000,295500.000,40000.000,0.000,0.000,1.000,1);
/*!40000 ALTER TABLE `chi_tiet_de_nghi_mua_nvl` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_de_xuat_xu_ly`
--

DROP TABLE IF EXISTS `chi_tiet_de_xuat_xu_ly`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_de_xuat_xu_ly` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `deXuatId` int(11) NOT NULL,
  `maHangLoi` varchar(20) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLo` varchar(40) NOT NULL,
  `ngayHetHan` date NOT NULL,
  `soLuongXuLy` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ctdx_dexuat` (`deXuatId`),
  KEY `idx_ctdx_hangloi` (`maHangLoi`),
  KEY `idx_ctdx_sku` (`maSKU`),
  CONSTRAINT `fk_ctdx_dexuat` FOREIGN KEY (`deXuatId`) REFERENCES `de_xuat_xu_ly_hang_loi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctdx_hangloi` FOREIGN KEY (`maHangLoi`) REFERENCES `hang_loi_hong` (`maHangLoi`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctdx_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_de_xuat_xu_ly`
--

LOCK TABLES `chi_tiet_de_xuat_xu_ly` WRITE;
/*!40000 ALTER TABLE `chi_tiet_de_xuat_xu_ly` DISABLE KEYS */;
INSERT INTO `chi_tiet_de_xuat_xu_ly` VALUES (1,1,'HL001','NVL001','BM8-2609-CL','2026-12-25',2.000,18000.00,36000.00),(2,1,'HL002','NVL005','BO-2609-CL','2027-01-15',3.000,145000.00,435000.00);
/*!40000 ALTER TABLE `chi_tiet_de_xuat_xu_ly` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_don_hang`
--

DROP TABLE IF EXISTS `chi_tiet_don_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_don_hang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maDonHang` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctdh_donhang_sku` (`maDonHang`,`maSKU`),
  KEY `idx_ctdh_sku` (`maSKU`),
  CONSTRAINT `fk_ctdh_donhang` FOREIGN KEY (`maDonHang`) REFERENCES `don_hang` (`maDonHang`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctdh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_don_hang`
--

LOCK TABLES `chi_tiet_don_hang` WRITE;
/*!40000 ALTER TABLE `chi_tiet_don_hang` DISABLE KEYS */;
INSERT INTO `chi_tiet_don_hang` VALUES (6,'DH20261201','SP001',300.000,150000.00,45000000.00),(7,'DH20261202','SP001',200.000,150000.00,30000000.00),(8,'DH20261202','SP002',250.000,130000.00,32500000.00),(9,'DH20261203','SP001',180.000,150000.00,27000000.00),(10,'DH20261204','SP003',300.000,100000.00,30000000.00),(11,'DH20261204','SP004',200.000,120000.00,24000000.00),(12,'DH20261205','SP005',400.000,95000.00,38000000.00),(17,'DH-2612-0005','SP001',200.000,85000.00,17000000.00),(18,'DH-2612-0005','SP002',400.000,32000.00,12800000.00),(19,'DH-2612-0006','SP001',200.000,85000.00,17000000.00),(20,'DH-2612-0006','SP003',150.000,48000.00,7200000.00),(21,'DH-2612-0006','SP005',200.000,38000.00,7600000.00),(22,'DH-2612-0007','SP002',300.000,32000.00,9600000.00),(23,'DH-2612-0007','SP004',100.000,68000.00,6800000.00),(24,'DH-2612-0008','SP001',300.000,85000.00,25500000.00),(25,'DH-2612-0008','SP005',300.000,38000.00,11400000.00),(26,'DH-2612-0009','SP003',250.000,48000.00,12000000.00),(27,'DH-2612-0009','SP004',200.000,68000.00,13600000.00),(28,'DH-2612-0010','SP001',500.000,85000.00,42500000.00),(29,'DH-2612-0011','SP002',300.000,32000.00,9600000.00),(30,'DH-2612-0011','SP003',150.000,48000.00,7200000.00),(31,'DH-2612-0011','SP005',150.000,38000.00,5700000.00),(32,'DH-2612-0012','SP001',250.000,85000.00,21250000.00),(33,'DH-2612-0012','SP004',200.000,68000.00,13600000.00),(34,'DH-2612-0013','SP002',200.000,32000.00,6400000.00),(35,'DH-2612-0013','SP003',175.000,48000.00,8400000.00),(36,'DH-2612-0014','SP001',300.000,85000.00,25500000.00),(37,'DH-2612-0014','SP002',200.000,32000.00,6400000.00),(38,'DH-2612-0014','SP004',100.000,68000.00,6800000.00),(39,'DH-2612-0015','SP003',300.000,48000.00,14400000.00),(40,'DH-2612-0015','SP005',342.000,38000.00,12996000.00),(41,'DH-2612-0016','SP001',400.000,85000.00,34000000.00),(42,'DH-2612-0016','SP004',200.000,68000.00,13600000.00),(43,'DH-2612-0017','SP002',250.000,32000.00,8000000.00),(44,'DH-2612-0017','SP005',300.000,38000.00,11400000.00),(45,'DH-2612-0018','SP001',200.000,85000.00,17000000.00),(46,'DH-2612-0018','SP003',200.000,48000.00,9600000.00),(47,'DH-2612-0018','SP004',100.000,68000.00,6800000.00),(48,'DH-2612-0019','SP001',350.000,85000.00,29750000.00),(49,'DH-2612-0019','SP002',200.000,32000.00,6400000.00),(50,'DH-2612-0019','SP005',100.000,38000.00,3800000.00);
/*!40000 ALTER TABLE `chi_tiet_don_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_don_mua_hang`
--

DROP TABLE IF EXISTS `chi_tiet_don_mua_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_don_mua_hang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maDonMua` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongDat` decimal(15,3) NOT NULL,
  `soLuongDaNhan` decimal(15,3) NOT NULL DEFAULT 0.000,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctdm_donmua_sku` (`maDonMua`,`maSKU`),
  KEY `idx_ctdm_sku` (`maSKU`),
  CONSTRAINT `fk_ctdm_donmua` FOREIGN KEY (`maDonMua`) REFERENCES `don_mua_hang` (`maDonMua`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctdm_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_don_mua_hang`
--

LOCK TABLES `chi_tiet_don_mua_hang` WRITE;
/*!40000 ALTER TABLE `chi_tiet_don_mua_hang` DISABLE KEYS */;
/*!40000 ALTER TABLE `chi_tiet_don_mua_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_ke_hoach_san_xuat`
--

DROP TABLE IF EXISTS `chi_tiet_ke_hoach_san_xuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_ke_hoach_san_xuat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maKeHoach` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maXuong` varchar(20) DEFAULT NULL,
  `soLuongSanXuat` decimal(15,3) NOT NULL,
  `soLuongDaGiaoLenh` decimal(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctkh_kehoach_sku` (`maKeHoach`,`maSKU`),
  KEY `idx_ctkh_sku` (`maSKU`),
  KEY `fk_ctkh_xuong` (`maXuong`),
  CONSTRAINT `fk_ctkh_kehoach` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctkh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctkh_xuong` FOREIGN KEY (`maXuong`) REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_ke_hoach_san_xuat`
--

LOCK TABLES `chi_tiet_ke_hoach_san_xuat` WRITE;
/*!40000 ALTER TABLE `chi_tiet_ke_hoach_san_xuat` DISABLE KEYS */;
INSERT INTO `chi_tiet_ke_hoach_san_xuat` VALUES (1,'KHSX001','SP001','XSX001',50000.000,10020.000),(2,'KHSX002','SP002','XSX002',80000.000,20000.000),(3,'KHSX003','SP003','XSX003',30000.000,30000.000),(4,'KHSX004','SP001','XSX001',20000.000,0.000),(13,'KHSX-2612-0001','SP001','XSX001',500.000,0.000),(14,'KHSX-2612-0001','SP002','XSX002',250.000,0.000),(22,'KHSX-2612-0002','SP001','XSX001',500.000,0.000),(23,'KHSX-2612-0002','SP002','XSX002',250.000,0.000),(24,'KHSX-2612-0003','SP001','XSX001',500.000,500.000),(25,'KHSX-2612-0003','SP002','XSX002',250.000,0.000),(26,'KHSX-2612-0004','SP003','XSX003',300.000,0.000),(27,'KHSX-2612-0004','SP004','XSX004',200.000,0.000),(28,'KHSX-2612-0005','SP001','XSX001',180.000,100.000),(29,'KHSX-2612-0005','SP005','XSX005',400.000,0.000),(32,'KHSX-2612-0006','SP001','XSX001',200.000,0.000),(33,'KHSX-2612-0006','SP002','XSX002',700.000,0.000),(34,'KHSX-2612-0006','SP004','XSX004',100.000,0.000),(35,'KHSX-2612-0007','SP001','XSX001',200.000,0.000),(36,'KHSX-2612-0007','SP002','XSX002',700.000,0.000),(37,'KHSX-2612-0007','SP004','XSX004',100.000,0.000);
/*!40000 ALTER TABLE `chi_tiet_ke_hoach_san_xuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_kiem_ke`
--

DROP TABLE IF EXISTS `chi_tiet_kiem_ke`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_kiem_ke` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maBienBan` varchar(32) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maLo` varchar(30) DEFAULT NULL,
  `maViTri` varchar(50) DEFAULT NULL,
  `soLuongSoSach` decimal(15,3) DEFAULT NULL,
  `soLuongThucTe` decimal(15,3) DEFAULT NULL,
  `donGia` decimal(18,2) DEFAULT NULL,
  `soLuongChenhLech` decimal(15,3) DEFAULT NULL,
  `phanLoai` varchar(32) DEFAULT NULL,
  `giaTriChenhLech` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctkk_bienban_sku_lo` (`maBienBan`,`maSKU`,`maLo`,`maViTri`),
  KEY `idx_ctkk_sku` (`maSKU`),
  KEY `idx_ctkk_lo` (`maLo`),
  KEY `idx_ctkk_vitri` (`maViTri`),
  CONSTRAINT `fk_ctkk_bienban` FOREIGN KEY (`maBienBan`) REFERENCES `bien_ban_kiem_ke` (`maBienBan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctkk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ctkk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctkk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_kiem_ke`
--

LOCK TABLES `chi_tiet_kiem_ke` WRITE;
/*!40000 ALTER TABLE `chi_tiet_kiem_ke` DISABLE KEYS */;
INSERT INTO `chi_tiet_kiem_ke` VALUES (1,'BBKK-2026-001','NVL001','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01',100000.000,100007.111,18000.00,7.111,'THUA',128000.00),(2,'BBKK-2026-001','NVL003','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01',80000.000,79997.000,22000.00,-3.000,'THIEU',66000.00),(9,'BBKK-2611-002','NVL001','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01',100000.000,99995.000,18000.00,-5.000,'THIEU',-90000.00),(10,'BBKK-2611-002','NVL002','LO_NVL002_01','VT_NVL01_K2_K2_T1_O01',100000.000,100000.000,19500.00,0.000,'KHOP',0.00),(11,'BBKK-2611-003','NVL005','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01',30000.000,29998.000,145000.00,-2.000,'THIEU',-290000.00),(12,'BBKK-2611-003','NVL006','LO_NVL006_01','VT_NVL02_L2_L2_T1_O01',40000.000,40005.000,95000.00,5.000,'THUA',475000.00),(13,'BBKK-2611-003','NVL007','LO_NVL007_01','VT_NVL02_L3_L3_T1_O01',20000.000,20000.000,42000.00,0.000,'KHOP',0.00),(14,'BBKK-2611-004','NVL008','LO_NVL008_01','VT_NVL03_H1_H1_T1_O01',25000.000,24997.000,185000.00,-3.000,'THIEU',-555000.00),(15,'BBKK-2611-004','NVL009','LO_NVL009_01','VT_NVL03_H2_H2_T1_O01',30000.000,30000.000,135000.00,0.000,'KHOP',0.00),(16,'BBKK-2611-005','BB001','LO_BB001_01','VT_NVL04_B1_B1_T1_O01',800000.000,800005.000,1200.00,5.000,'THUA',6000.00),(17,'BBKK-2611-005','BB001','LO_BB001_02','VT_NVL04_B1_B1_T2_O02',700000.000,700000.000,1200.00,0.000,'KHOP',0.00),(18,'BBKK-2611-006','SP001','LO_SP001_01','VT_TP01_T1_T1_T1_O01',49820.000,49815.000,85000.00,-5.000,'THIEU',-425000.00),(19,'BBKK-2611-006','SP001','LO_SP001_02','VT_TP01_T1_T1_T2_O02',60000.000,60000.000,85000.00,0.000,'KHOP',0.00),(20,'BBKK-2612-007','SP002','LO_SP002_01','VT_TP02_T1_T1_T1_O01',80000.000,80005.000,32000.00,5.000,'THUA',160000.00),(21,'BBKK-2612-007','SP002','LO_SP002_02','VT_TP02_T1_T1_T2_O02',100000.000,99997.000,32000.00,-3.000,'THIEU',-96000.00),(22,'BBKK-2612-008','NVL002','LO_NVL002_02','VT_NVL01_K2_K2_T2_O02',100000.000,100005.000,19500.00,5.000,'THUA',97500.00),(23,'BBKK-2612-008','NVL003','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01',80000.000,79985.000,22000.00,-15.000,'THIEU',-330000.00),(24,'BBKK-2612-009','NVL005','LO_NVL005_03','VT_NVL02_L1_L1_T3_O03',40000.000,40000.000,145000.00,0.000,'KHOP',0.00),(25,'BBKK-2612-009','NVL006','LO_NVL006_02','VT_NVL02_L2_L2_T2_O02',40000.000,40000.000,95000.00,0.000,'KHOP',0.00),(26,'BBKK-2612-010','NVL009','LO_NVL009_02','VT_NVL03_H2_H2_T2_O02',30000.000,29990.000,135000.00,-10.000,'THIEU',-1350000.00),(27,'BBKK-2612-010','NVL010','LO_NVL010_01','VT_NVL03_H3_H3_T1_O01',35000.000,35000.000,48000.00,0.000,'KHOP',0.00),(28,'BBKK-2612-011','SP001','LO_SP001_02','VT_TP01_T1_T1_T2_O02',60000.000,60005.000,85000.00,5.000,'THUA',425000.00),(29,'BBKK-2612-011','SP001','LO_SP001_03','VT_TP01_T1_T1_T3_O03',70000.000,69998.000,85000.00,-2.000,'THIEU',-170000.00),(42,'BBKK-2612-012','NVL001','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(43,'BBKK-2612-012','NVL001','LO_NVL001_02','VT_NVL01_K1_K1_T2_O02',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(44,'BBKK-2612-012','NVL001','LO_NVL001_03','VT_NVL01_K1_K1_T3_O03',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(45,'BBKK-2612-012','NVL001','LO_NVL001_04','VT_NVL01_K1_K1_T4_O04',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(46,'BBKK-2612-012','NVL001','LO_NVL001_05','VT_NVL01_K1_K1_T5_O05',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(47,'BBKK-2612-012','NVL002','LO_NVL002_01','VT_NVL01_K2_K2_T1_O01',100000.000,100000.000,19500.00,0.000,'KHOP',0.00),(48,'BBKK-2612-012','NVL002','LO_NVL002_02','VT_NVL01_K2_K2_T2_O02',100000.000,100000.000,19500.00,0.000,'KHOP',0.00),(49,'BBKK-2612-012','NVL002','LO_NVL002_03','VT_NVL01_K2_K2_T3_O03',100000.000,100000.000,19500.00,0.000,'KHOP',0.00),(50,'BBKK-2612-012','NVL003','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01',80000.000,80000.000,22000.00,0.000,'KHOP',0.00),(51,'BBKK-2612-012','NVL003','LO_NVL003_02','VT_NVL01_K3_K3_T2_O02',100000.000,100000.000,22000.00,0.000,'KHOP',0.00),(52,'BBKK-2612-012','NVL003','LO_NVL003_03','VT_NVL01_K3_K3_T3_O03',100000.000,100000.000,22000.00,0.000,'KHOP',0.00),(53,'BBKK-2612-012','NVL003','LO_NVL003_04','VT_NVL01_K3_K3_T4_O04',120000.000,120000.000,22000.00,0.000,'KHOP',0.00),(54,'BBKK-2612-013','NVL001','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01',100000.000,99999.000,18000.00,-1.000,'THIEU',-18000.00),(55,'BBKK-2612-013','NVL001','LO_NVL001_02','VT_NVL01_K1_K1_T2_O02',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(56,'BBKK-2612-013','NVL001','LO_NVL001_03','VT_NVL01_K1_K1_T3_O03',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(57,'BBKK-2612-013','NVL001','LO_NVL001_04','VT_NVL01_K1_K1_T4_O04',100000.000,99989.000,18000.00,-11.000,'THIEU',-198000.00),(58,'BBKK-2612-013','NVL001','LO_NVL001_05','VT_NVL01_K1_K1_T5_O05',100000.000,100000.000,18000.00,0.000,'KHOP',0.00),(59,'BBKK-2612-013','NVL002','LO_NVL002_01','VT_NVL01_K2_K2_T1_O01',100000.000,100000.000,19500.00,0.000,'KHOP',0.00),(60,'BBKK-2612-013','NVL002','LO_NVL002_02','VT_NVL01_K2_K2_T2_O02',100000.000,99900.000,19500.00,-100.000,'THIEU',-1950000.00),(61,'BBKK-2612-013','NVL002','LO_NVL002_03','VT_NVL01_K2_K2_T3_O03',100000.000,100000.000,19500.00,0.000,'KHOP',0.00),(62,'BBKK-2612-013','NVL003','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01',80000.000,80200.000,22000.00,200.000,'THUA',4400000.00),(63,'BBKK-2612-013','NVL003','LO_NVL003_02','VT_NVL01_K3_K3_T2_O02',100000.000,100000.000,22000.00,0.000,'KHOP',0.00),(64,'BBKK-2612-013','NVL003','LO_NVL003_03','VT_NVL01_K3_K3_T3_O03',100000.000,100000.000,22000.00,0.000,'KHOP',0.00),(65,'BBKK-2612-013','NVL003','LO_NVL003_04','VT_NVL01_K3_K3_T4_O04',120000.000,100000.000,22000.00,-20000.000,'THIEU',-440000000.00);
/*!40000 ALTER TABLE `chi_tiet_kiem_ke` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_lenh_dieu_phoi`
--

DROP TABLE IF EXISTS `chi_tiet_lenh_dieu_phoi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_lenh_dieu_phoi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maLenhDieuPhoi` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maViTri` varchar(50) NOT NULL,
  `soLuongDieuPhoi` decimal(15,3) NOT NULL,
  `soLuongThucHien` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('CHO_NHAP','DA_NHAP','LOI') NOT NULL DEFAULT 'CHO_NHAP',
  PRIMARY KEY (`id`),
  KEY `idx_ctldp_lenh` (`maLenhDieuPhoi`),
  KEY `idx_ctldp_lo` (`maLo`),
  KEY `idx_ctldp_sku` (`maSKU`),
  KEY `idx_ctldp_vitri` (`maViTri`),
  CONSTRAINT `fk_ctldp_lenh` FOREIGN KEY (`maLenhDieuPhoi`) REFERENCES `lenh_dieu_phoi_kho` (`maLenhDieuPhoi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctldp_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctldp_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctldp_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_lenh_dieu_phoi`
--

LOCK TABLES `chi_tiet_lenh_dieu_phoi` WRITE;
/*!40000 ALTER TABLE `chi_tiet_lenh_dieu_phoi` DISABLE KEYS */;
INSERT INTO `chi_tiet_lenh_dieu_phoi` VALUES (1,'LDP2610001','LO_NVL001_02','NVL001','VT_NVL01_K1_K1_T1_O01',10000.000,10000.000,'DA_NHAP'),(2,'LDP2610001','LO_NVL001_02','NVL001','VT_NVL01_K1_K1_T2_O02',10000.000,0.000,'CHO_NHAP'),(3,'LDP-261123-0001','LO_NVL005_02','NVL005','VT_NVL02_L1_L1_T1_O01',10000.000,0.000,'CHO_NHAP'),(4,'LDP-2611-0001','LO_BB004_01','BB004','VT_NVL04_B4_B4_T1_O01',100.000,0.000,'CHO_NHAP'),(5,'LDP-2611-0002','LO_BB002_01','BB002','VT_NVL04_B1_B1_T3_O03',100.000,100.000,'DA_NHAP'),(22,'LDP-2612-0001','LOT-SP001-2612-02','SP001','VT_TP01_T2_T2_T1_O01',10.000,0.000,'CHO_NHAP'),(23,'LDP-2612-0002','LOT-SP001-2612-01','SP001','VT_TP01_T3_T3_T1_O01',600.000,0.000,'CHO_NHAP'),(26,'LDP-2612-0003','LOT-SP001-2612-03','SP001','VT_TP01_T4_T4_T1_O01',10000.000,0.000,'CHO_NHAP'),(29,'LDP-2612-0004','LOT-SP001-2612-04','SP003','VT_TP01_T2_T2_T2_O02',30000.000,0.000,'CHO_NHAP'),(31,'LDP-2612-0005','LOT-SP001-2612-05','SP001','VT_TP01_T3_T3_T2_O02',10.000,0.000,'CHO_NHAP'),(34,'LDP-2612-0006','LOT-NVL015-2612-01','NVL015','VT_NVL02_L4_L4_T1_O01',100.000,0.000,'CHO_NHAP');
/*!40000 ALTER TABLE `chi_tiet_lenh_dieu_phoi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_lenh_san_xuat`
--

DROP TABLE IF EXISTS `chi_tiet_lenh_san_xuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_lenh_san_xuat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maLenhSX` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongGiao` decimal(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctlsx_lenh_sku` (`maLenhSX`,`maSKU`),
  KEY `idx_ctlsx_sku` (`maSKU`),
  CONSTRAINT `fk_ctlsx_lenh` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctlsx_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_lenh_san_xuat`
--

LOCK TABLES `chi_tiet_lenh_san_xuat` WRITE;
/*!40000 ALTER TABLE `chi_tiet_lenh_san_xuat` DISABLE KEYS */;
INSERT INTO `chi_tiet_lenh_san_xuat` VALUES (1,'LSX2610001','SP001',10000.000),(2,'LSX-2611-0001','SP001',10.000),(3,'LSX-2611-0002','SP003',30000.000),(12,'LSX-2612-0001','SP001',600.000),(13,'LSX-2612-0002','SP001',10.000);
/*!40000 ALTER TABLE `chi_tiet_lenh_san_xuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_phan_bo`
--

DROP TABLE IF EXISTS `chi_tiet_phan_bo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_phan_bo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maPhieuPhanBo` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongPhanBo` decimal(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ctpb_phieu` (`maPhieuPhanBo`),
  KEY `idx_ctpb_lo` (`maLo`),
  KEY `idx_ctpb_vitri` (`maViTri`),
  KEY `idx_ctpb_sku` (`maSKU`),
  CONSTRAINT `fk_ctpb_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpb_phieu` FOREIGN KEY (`maPhieuPhanBo`) REFERENCES `phieu_phan_bo_so_luong` (`maPhieuPhanBo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpb_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpb_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_phan_bo`
--

LOCK TABLES `chi_tiet_phan_bo` WRITE;
/*!40000 ALTER TABLE `chi_tiet_phan_bo` DISABLE KEYS */;
INSERT INTO `chi_tiet_phan_bo` VALUES (1,'PB-261123-0001','LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',10.000),(2,'PB-261123-0001','LO_BB006_01','VT_NVL04_B4_B4_T3_O03','BB006',10.000),(3,'PB-261123-0002','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01','NVL001',2.500),(4,'PB-261123-0002','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',1.000),(5,'PB-261123-0003','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',1.200),(6,'PB-261123-0003','LO_NVL006_01','VT_NVL02_L2_L2_T1_O01','NVL006',0.400),(7,'PB-261123-0004','LO_NVL011_TEST_01','VT_NVL03_H3_H3_T3_O03','NVL011',0.020),(8,'PB-261123-0005','LO_NVL002_01','VT_NVL01_K2_K2_T1_O01','NVL002',4500.000),(9,'PB-261123-0005','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',2400.000),(10,'PB-261123-0006','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',1200.000),(11,'PB-261123-0006','LO_NVL007_01','VT_NVL02_L3_L3_T1_O01','NVL007',2700.000),(12,'PB-261123-0007','LO_BB005_01','VT_NVL04_B4_B4_T2_O02','BB005',30000.000),(13,'PB-261124-0001','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01','NVL001',2500.000),(14,'PB-261124-0001','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',1000.000),(15,'PB-261124-0002','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',1200.000),(16,'PB-261124-0003','LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',10000.000),(17,'PB-261120-0001','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01','NVL001',2500.000),(18,'PB-261120-0001','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',1000.000),(19,'PB-261121-0001','LO_SP001_01','VT_TP01_T1_T1_T1_O01','SP001',1200.000),(20,'PB-2612-0001','LO_NVL005_02','VT_NVL02_L1_L1_T2_O02','NVL005',72.000),(21,'PB-2612-0001','LO_NVL006_01','VT_NVL02_L2_L2_T1_O01','NVL006',24.000);
/*!40000 ALTER TABLE `chi_tiet_phan_bo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_phieu_nhap_kho`
--

DROP TABLE IF EXISTS `chi_tiet_phieu_nhap_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_phieu_nhap_kho` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maPhieuNhap` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maViTriDuKien` varchar(50) DEFAULT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `theTichDonVi` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tongTheTich` decimal(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `idx_ctpnk_phieu` (`maPhieuNhap`),
  KEY `idx_ctpnk_lo` (`maLo`),
  KEY `idx_ctpnk_sku` (`maSKU`),
  CONSTRAINT `fk_ctpnk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpnk_phieu` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpnk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_phieu_nhap_kho`
--

LOCK TABLES `chi_tiet_phieu_nhap_kho` WRITE;
/*!40000 ALTER TABLE `chi_tiet_phieu_nhap_kho` DISABLE KEYS */;
INSERT INTO `chi_tiet_phieu_nhap_kho` VALUES (1,'YCN26100001','LO_NVL001_02','NVL001',NULL,20000.000,18000.00,360000000.00,0.002,40.000),(2,'YCN26100002','LO_NVL005_02','NVL005',NULL,10000.000,145000.00,1450000000.00,0.003,25.000),(3,'PNK-2611-0001','LO_BB004_01','BB004',NULL,100.000,0.00,0.00,0.060,6.000),(4,'PNK-2611-0002','LO_BB002_01','BB002',NULL,100.000,0.00,0.00,0.600,60.000),(5,'PNK-2610-0003','LO_BB002_02','BB002',NULL,50000.000,16500.00,825000000.00,0.001,30.000),(6,'YCN26110001','LO_NVL003_04','NVL003',NULL,30000.000,22000.00,660000000.00,0.002,45.000),(7,'YCN26110002','LO_SP001_01','SP001',NULL,12000.000,85000.00,1020000000.00,0.002,18.000),(8,'YCN26110003','LO_NVL005_03','NVL005',NULL,5000.000,145000.00,725000000.00,0.003,12.500),(20,'PNK-2612-0001','LOT-SP001-2612-01','SP001',NULL,600.000,0.00,0.00,1.000,600.000),(22,'PNK-2612-0002','LOT-SP001-2612-02','SP001',NULL,10.000,0.00,0.00,1.000,10.000),(24,'PNK-2612-0003','LOT-SP001-2612-03','SP001',NULL,10000.000,0.00,0.00,1.000,10000.000),(26,'PNK-2612-0004','LOT-SP001-2612-04','SP003',NULL,30000.000,0.00,0.00,1.000,30000.000),(31,'PNK-2612-0005','LOT-SP001-2612-05','SP001',NULL,10.000,0.00,0.00,1.000,10.000),(33,'PNK-2612-0006','LOT-NVL015-2612-01','NVL015',NULL,100.000,0.00,0.00,1.000,100.000);
/*!40000 ALTER TABLE `chi_tiet_phieu_nhap_kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chi_tiet_phieu_xuat_kho`
--

DROP TABLE IF EXISTS `chi_tiet_phieu_xuat_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chi_tiet_phieu_xuat_kho` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maPhieuXuat` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `donGia` decimal(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ctpxk_phieu` (`maPhieuXuat`),
  KEY `idx_ctpxk_lo` (`maLo`),
  KEY `idx_ctpxk_vitri` (`maViTri`),
  KEY `idx_ctpxk_sku` (`maSKU`),
  CONSTRAINT `fk_ctpxk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpxk_phieu` FOREIGN KEY (`maPhieuXuat`) REFERENCES `phieu_xuat_kho` (`maPhieuXuat`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpxk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ctpxk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chi_tiet_phieu_xuat_kho`
--

LOCK TABLES `chi_tiet_phieu_xuat_kho` WRITE;
/*!40000 ALTER TABLE `chi_tiet_phieu_xuat_kho` DISABLE KEYS */;
INSERT INTO `chi_tiet_phieu_xuat_kho` VALUES (3,'PXK-2612-0001','LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',10.000,16500.00,165000.00),(4,'PXK-2612-0002','LO_NVL005_02','VT_NVL02_L1_L1_T2_O02','NVL005',1.200,145000.00,174000.00),(5,'PXK-2612-0003','LO_SP001_01','VT_TP01_T1_T1_T1_O01','SP001',180.000,85000.00,15300000.00);
/*!40000 ALTER TABLE `chi_tiet_phieu_xuat_kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `de_nghi_dieu_phoi_nhap`
--

DROP TABLE IF EXISTS `de_nghi_dieu_phoi_nhap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maDeNghi`),
  UNIQUE KEY `uq_dndp_pnk` (`maPhieuNhap`),
  UNIQUE KEY `uq_dndp_qc` (`maBienBanQC`),
  UNIQUE KEY `uq_dndp_tra` (`maBienBanTra`),
  KEY `idx_dndp_status` (`trangThai`,`ngayDeNghi`),
  KEY `idx_dndp_source` (`maSKU`,`maLo`),
  KEY `fk_dndp_lot` (`maLo`),
  KEY `fk_dndp_warehouse` (`maKho`),
  KEY `fk_dndp_staff` (`maNhanVienDeNghi`),
  KEY `fk_dndp_qc` (`maNhanVienQC`),
  KEY `fk_dndp_manager` (`maNhanVienQLK`),
  CONSTRAINT `fk_dndp_lot` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`),
  CONSTRAINT `fk_dndp_manager` FOREIGN KEY (`maNhanVienQLK`) REFERENCES `nhan_vien` (`maNhanVien`),
  CONSTRAINT `fk_dndp_qc` FOREIGN KEY (`maNhanVienQC`) REFERENCES `nhan_vien` (`maNhanVien`),
  CONSTRAINT `fk_dndp_qc_doc` FOREIGN KEY (`maBienBanQC`) REFERENCES `bien_ban_kiem_tra_chat_luong` (`maBienBanQC`),
  CONSTRAINT `fk_dndp_receipt` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`),
  CONSTRAINT `fk_dndp_return` FOREIGN KEY (`maBienBanTra`) REFERENCES `bien_ban_tra_hang` (`maBienBanTra`),
  CONSTRAINT `fk_dndp_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`),
  CONSTRAINT `fk_dndp_staff` FOREIGN KEY (`maNhanVienDeNghi`) REFERENCES `nhan_vien` (`maNhanVien`),
  CONSTRAINT `fk_dndp_warehouse` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `de_nghi_dieu_phoi_nhap`
--

LOCK TABLES `de_nghi_dieu_phoi_nhap` WRITE;
/*!40000 ALTER TABLE `de_nghi_dieu_phoi_nhap` DISABLE KEYS */;
INSERT INTO `de_nghi_dieu_phoi_nhap` VALUES ('DNDP-2611-0001','MUA_NVL','DM-BB004-001',NULL,'BB004','LO_BB004_01','K_NVL04',100.000,0.060,6.000,'NV001','2026-11-23 23:42:12','KHONG_AP_DUNG',NULL,NULL,NULL,NULL,'DA_DUYET','NV002','2026-11-23 23:42:33','','PNK-2611-0001','Nhập bổ sung 100 túi zip bạc BB004, đề nghị QA/QC kiểm tra và QLK phê duyệt điều phối vào kho K004.'),('DNDP-2611-0002','MUA_NVL',NULL,NULL,'BB002','LO_BB002_01','K_NVL04',100.000,0.600,60.000,'NV001','2026-11-24 00:35:15','DAT','NV004','BBQC-2611-0001','2026-11-24 01:26:18','đạt','DA_DUYET','NV002','2026-11-24 01:53:35','','PNK-2611-0002',''),('DNDP-2612-0001','SAN_XUAT','LSX-2612-0001',NULL,'SP001','LOT-SP001-2612-01','K_TP01',600.000,1.000,600.000,'NV001','2026-12-04 18:54:18','DAT','NV004','BBQC-2612-0001','2026-12-04 18:54:58','ok','DA_DUYET','NV002','2026-12-04 19:04:54','','PNK-2612-0001','ko có'),('DNDP-2612-0002','SAN_XUAT','LSX-2611-0001',NULL,'SP001','LOT-SP001-2612-02','K_TP01',10.000,1.000,10.000,'NV001','2026-12-04 19:14:00','DAT','NV004','BBQC-2612-0002','2026-12-04 19:14:38','OK','DA_DUYET','NV002','2026-12-04 19:14:59','','PNK-2612-0002',''),('DNDP-2612-0003','SAN_XUAT','LSX2610001',NULL,'SP001','LOT-SP001-2612-03','K_TP01',10000.000,1.000,10000.000,'NV002','2026-12-04 19:44:16','DAT','NV004','BBQC-2612-0003','2026-12-04 19:44:40','AA','DA_DUYET','NV002','2026-12-04 19:44:57',NULL,'PNK-2612-0003',''),('DNDP-2612-0004','SAN_XUAT','LSX-2611-0002',NULL,'SP003','LOT-SP001-2612-04','K_TP01',30000.000,1.000,30000.000,'NV002','2026-12-04 20:04:10','DAT','NV004','BBQC-2612-0004','2026-12-04 20:04:35','AAA','DA_DUYET','NV002','2026-12-04 20:05:36',NULL,'PNK-2612-0004','A');
/*!40000 ALTER TABLE `de_nghi_dieu_phoi_nhap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `de_nghi_mua_nvl`
--

DROP TABLE IF EXISTS `de_nghi_mua_nvl`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `de_nghi_mua_nvl` (
  `maDeNghi` varchar(50) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `maKeHoach` varchar(30) DEFAULT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayCanHang` date DEFAULT NULL,
  `trangThai` enum('CHO_DUYET','DA_DUYET','TU_CHOI','DA_HUY','DANG_MUA','HOAN_THANH') NOT NULL DEFAULT 'CHO_DUYET',
  `tongTienDuKien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `lyDo` text DEFAULT NULL,
  `nguoiDuyet` varchar(50) DEFAULT NULL,
  `ngayDuyet` datetime DEFAULT NULL,
  `lyDoTuChoi` text DEFAULT NULL,
  PRIMARY KEY (`maDeNghi`),
  KEY `idx_dnm_nv` (`maNhanVienLap`),
  KEY `idx_dnm_khsx` (`maKeHoach`),
  CONSTRAINT `fk_dnm_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dnm_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `de_nghi_mua_nvl`
--

LOCK TABLES `de_nghi_mua_nvl` WRITE;
/*!40000 ALTER TABLE `de_nghi_mua_nvl` DISABLE KEYS */;
INSERT INTO `de_nghi_mua_nvl` VALUES ('DNM-20261028-0001','NV001','KHSX001','2026-10-28 10:00:00','2026-11-05','CHO_DUYET',450000000.00,'Mua bổ sung Bơ lạt và Bột mì phục vụ cao điểm sản xuất Tết',NULL,NULL,NULL),('DNM-20261123-0001','NV001','KHSX003','2026-11-23 16:23:56','2026-11-30','CHO_DUYET',420000.00,'',NULL,NULL,NULL),('DNM-20261204-0001','NV001',NULL,'2026-12-04 16:51:10','2026-12-11','CHO_DUYET',37500.00,'Hết hàng\nGiải trình NVL ngoài kế hoạch:\nNVL001: a\nNVL002: a',NULL,NULL,NULL);
/*!40000 ALTER TABLE `de_nghi_mua_nvl` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `de_xuat_xu_ly_hang_loi`
--

DROP TABLE IF EXISTS `de_xuat_xu_ly_hang_loi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `de_xuat_xu_ly_hang_loi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maDeXuat` varchar(32) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `maNhanVienLap` varchar(20) NOT NULL,
  `phuongAn` enum('TIEU_HUY','TRA_NCC') NOT NULL,
  `lyDo` text NOT NULL,
  `trangThai` enum('CHO_XU_LY','CHO_BGD_DUYET','DA_DUYET','TU_CHOI','DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  `tongGiaTri` decimal(18,2) NOT NULL DEFAULT 0.00,
  `nguoiDuyet` varchar(50) DEFAULT NULL,
  `ngayDuyet` datetime DEFAULT NULL,
  `lyDoTuChoi` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `maDeXuat` (`maDeXuat`),
  KEY `idx_dxhl_nv` (`maNhanVienLap`),
  KEY `idx_dxhl_trangthai` (`trangThai`),
  CONSTRAINT `fk_dxhl_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `de_xuat_xu_ly_hang_loi`
--

LOCK TABLES `de_xuat_xu_ly_hang_loi` WRITE;
/*!40000 ALTER TABLE `de_xuat_xu_ly_hang_loi` DISABLE KEYS */;
INSERT INTO `de_xuat_xu_ly_hang_loi` VALUES (1,'DXLH-2610-0001','2026-10-28 15:30:00','NV002','TIEU_HUY','Tiêu hủy theo quy định vệ sinh an toàn thực phẩm','CHO_XU_LY',471000.00,NULL,NULL,NULL);
/*!40000 ALTER TABLE `de_xuat_xu_ly_hang_loi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dinh_muc_nvl`
--

DROP TABLE IF EXISTS `dinh_muc_nvl`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dinh_muc_nvl` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maThanhPham` varchar(30) NOT NULL,
  `maNVL` varchar(30) NOT NULL,
  `soLuongDinhMuc` decimal(15,3) NOT NULL,
  `donViTinh` varchar(30) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dm_tp_nvl` (`maThanhPham`,`maNVL`),
  KEY `idx_dm_tp` (`maThanhPham`),
  KEY `idx_dm_nvl` (`maNVL`),
  CONSTRAINT `fk_dm_nvl` FOREIGN KEY (`maNVL`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dm_tp` FOREIGN KEY (`maThanhPham`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dinh_muc_nvl`
--

LOCK TABLES `dinh_muc_nvl` WRITE;
/*!40000 ALTER TABLE `dinh_muc_nvl` DISABLE KEYS */;
INSERT INTO `dinh_muc_nvl` VALUES (1,'SP001','NVL001',0.250,'kg','HOAT_DONG'),(2,'SP001','NVL005',0.120,'kg','HOAT_DONG'),(3,'SP001','NVL003',0.100,'kg','HOAT_DONG'),(4,'SP001','NVL006',0.040,'kg','HOAT_DONG'),(5,'SP001','NVL011',0.002,'lít','HOAT_DONG'),(6,'SP001','BB002',1.000,'cái','HOAT_DONG'),(7,'SP001','BB006',1.000,'cái','HOAT_DONG'),(8,'SP002','NVL003',0.120,'kg','HOAT_DONG'),(9,'SP002','NVL008',0.050,'kg','HOAT_DONG'),(10,'SP002','NVL015',0.060,'kg','HOAT_DONG'),(11,'SP002','NVL013',0.003,'lít','HOAT_DONG'),(12,'SP002','BB001',1.000,'cái','HOAT_DONG'),(13,'SP003','NVL002',0.150,'kg','HOAT_DONG'),(14,'SP003','NVL007',0.090,'kg','HOAT_DONG'),(15,'SP003','NVL003',0.080,'kg','HOAT_DONG'),(16,'SP003','NVL005',0.040,'kg','HOAT_DONG'),(17,'SP003','BB005',1.000,'cái','HOAT_DONG'),(18,'SP004','NVL009',0.070,'kg','HOAT_DONG'),(19,'SP004','NVL005',0.050,'kg','HOAT_DONG'),(20,'SP004','NVL004',0.040,'kg','HOAT_DONG'),(21,'SP004','NVL014',0.040,'kg','HOAT_DONG'),(22,'SP005','NVL010',0.150,'kg','HOAT_DONG'),(23,'SP005','NVL003',0.080,'kg','HOAT_DONG'),(24,'SP005','NVL006',0.050,'kg','HOAT_DONG'),(25,'SP005','NVL017',0.020,'lít','HOAT_DONG'),(26,'SP005','BB004',1.000,'cái','HOAT_DONG');
/*!40000 ALTER TABLE `dinh_muc_nvl` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `don_hang`
--

DROP TABLE IF EXISTS `don_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `don_hang` (
  `maDonHang` varchar(30) NOT NULL,
  `maKhachHang` varchar(20) NOT NULL,
  `ngayDat` date NOT NULL,
  `ngayGiaoDuKien` date NOT NULL,
  `trangThai` enum('CHO_XU_LY','CHO_SAN_XUAT','DANG_SAN_XUAT','CHO_XUAT','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_XU_LY',
  `tongTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maDonHang`),
  KEY `idx_dh_khachhang` (`maKhachHang`),
  CONSTRAINT `fk_dh_khachhang` FOREIGN KEY (`maKhachHang`) REFERENCES `khach_hang` (`maKhachHang`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `don_hang`
--

LOCK TABLES `don_hang` WRITE;
/*!40000 ALTER TABLE `don_hang` DISABLE KEYS */;
INSERT INTO `don_hang` VALUES ('DH-2612-0005','KH004','2026-12-01','2026-12-12','CHO_SAN_XUAT',29800000.00,'Đơn hàng Bách Hóa Xanh đợt 1 tháng 12/2026'),('DH-2612-0006','KH001','2026-12-01','2026-12-13','CHO_SAN_XUAT',31800000.00,'Đơn hàng WinMart Toàn Quốc bổ sung kho miền Bắc'),('DH-2612-0007','KH002','2026-12-01','2026-12-14','CHO_SAN_XUAT',16400000.00,'Đơn hàng Circle K kệ trưng bày cuối tuần'),('DH-2612-0008','KH003','2026-12-02','2026-12-15','CHO_SAN_XUAT',36900000.00,'Đại lý Bánh kẹo Miền Nam đặt hàng mùa lễ hội'),('DH-2612-0009','KH005','2026-12-02','2026-12-16','CHO_SAN_XUAT',25600000.00,'Lotte Mart Nam Sài Gòn nhập hàng trưng bày'),('DH-2612-0010','KH006','2026-12-02','2026-12-17','CHO_SAN_XUAT',42500000.00,'Đơn xuất khẩu Bánh Kẹo Asia lô đầu tháng 12'),('DH-2612-0011','KH004','2026-12-02','2026-12-18','CHO_SAN_XUAT',22500000.00,'Bách Hóa Xanh cụm cửa hàng TP.HCM'),('DH-2612-0012','KH001','2026-12-03','2026-12-19','CHO_SAN_XUAT',34850000.00,'WinMart cụm siêu thị miền Trung'),('DH-2612-0013','KH002','2026-12-03','2026-12-20','CHO_SAN_XUAT',14800000.00,'Circle K bổ sung kẹo dẻo và bánh bông lan'),('DH-2612-0014','KH003','2026-12-03','2026-12-21','CHO_SAN_XUAT',38700000.00,'Đại lý Miền Nam đơn hàng sỉ tuần 3'),('DH-2612-0015','KH005','2026-12-03','2026-12-22','CHO_SAN_XUAT',27396000.00,'Lotte Mart chương trình khuyến mãi Noel'),('DH-2612-0016','KH006','2026-12-04','2026-12-24','CHO_SAN_XUAT',47600000.00,'Bánh Kẹo Asia đơn hàng Giáng sinh'),('DH-2612-0017','KH004','2026-12-04','2026-12-25','CHO_SAN_XUAT',19400000.00,'Bách Hóa Xanh cụm cửa hàng miền Tây'),('DH-2612-0018','KH001','2026-12-04','2026-12-26','CHO_SAN_XUAT',33400000.00,'WinMart chuẩn bị hàng tuần cuối năm'),('DH-2612-0019','KH003','2026-12-04','2026-12-28','CHO_SAN_XUAT',39950000.00,'Đại lý Miền Nam đơn hàng dự trữ Tết Dương lịch'),('DH20261201','KH001','2026-12-01','2026-12-12','CHO_SAN_XUAT',45000000.00,'Đơn hàng đợt 1 phục vụ cao điểm cuối năm - Co.opmart'),('DH20261202','KH002','2026-12-02','2026-12-14','CHO_SAN_XUAT',62500000.00,'Đơn hàng bổ sung chuỗi Bách Hóa Xanh (cùng nhóm SP001 & SP002)'),('DH20261203','KH003','2026-12-03','2026-12-15','CHO_SAN_XUAT',27000000.00,'Đơn hàng đại lý Minh Phát (gộp chung SP001 với DH20261201 & DH20261202)'),('DH20261204','KH004','2026-12-03','2026-12-18','CHO_SAN_XUAT',54000000.00,'Đơn hàng tổng hợp Circle K cho Xưởng 3 và Xưởng 4'),('DH20261205','KH001','2026-12-04','2026-12-20','CHO_SAN_XUAT',38000000.00,'Đơn hàng dự trữ tuần 3 tháng 12 cho Xưởng 5');
/*!40000 ALTER TABLE `don_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `don_mua_hang`
--

DROP TABLE IF EXISTS `don_mua_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `don_mua_hang` (
  `maDonMua` varchar(30) NOT NULL,
  `maDeNghi` varchar(50) DEFAULT NULL,
  `maNCC` varchar(20) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `ngayDat` date NOT NULL,
  `ngayGiaoDuKien` date DEFAULT NULL,
  `trangThai` enum('CHO_DUYET','DA_DUYET','DANG_GIAO','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `tongTien` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`maDonMua`),
  KEY `idx_dmh_denghi` (`maDeNghi`),
  KEY `idx_dmh_ncc` (`maNCC`),
  KEY `idx_dmh_nv` (`maNhanVienLap`),
  CONSTRAINT `fk_dmh_denghi` FOREIGN KEY (`maDeNghi`) REFERENCES `de_nghi_mua_nvl` (`maDeNghi`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dmh_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nha_cung_cap` (`maNCC`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dmh_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `don_mua_hang`
--

LOCK TABLES `don_mua_hang` WRITE;
/*!40000 ALTER TABLE `don_mua_hang` DISABLE KEYS */;
/*!40000 ALTER TABLE `don_mua_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `giao_dich_kho`
--

DROP TABLE IF EXISTS `giao_dich_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `giao_dich_kho` (
  `maGiaoDich` bigint(20) NOT NULL AUTO_INCREMENT,
  `loaiGiaoDich` enum('NHAP','XUAT','DIEU_CHUYEN','PHAN_BO_GIU_CHO','DIEU_CHINH_KIEM_KE') NOT NULL,
  `maChungTu` varchar(50) NOT NULL,
  `loaiChungTu` varchar(50) NOT NULL,
  `ngayGiaoDich` datetime NOT NULL DEFAULT current_timestamp(),
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongThayDoi` decimal(15,3) NOT NULL,
  `tonTruocGiaoDich` decimal(15,3) NOT NULL DEFAULT 0.000,
  `tonSauGiaoDich` decimal(15,3) NOT NULL DEFAULT 0.000,
  `maNhanVien` varchar(20) NOT NULL,
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maGiaoDich`),
  KEY `idx_gdk_chungtu` (`maChungTu`),
  KEY `idx_gdk_lo` (`maLo`),
  KEY `idx_gdk_vitri` (`maViTri`),
  KEY `idx_gdk_sku` (`maSKU`),
  KEY `idx_gdk_nv` (`maNhanVien`),
  CONSTRAINT `fk_gdk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_gdk_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_gdk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_gdk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giao_dich_kho`
--

LOCK TABLES `giao_dich_kho` WRITE;
/*!40000 ALTER TABLE `giao_dich_kho` DISABLE KEYS */;
INSERT INTO `giao_dich_kho` VALUES (1,'PHAN_BO_GIU_CHO','PB-261123-0001','PHIEU_PHAN_BO','2026-11-23 19:57:05','LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',10.000,0.000,10.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(2,'PHAN_BO_GIU_CHO','PB-261123-0001','PHIEU_PHAN_BO','2026-11-23 19:57:05','LO_BB006_01','VT_NVL04_B4_B4_T3_O03','BB006',10.000,0.000,10.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(3,'PHAN_BO_GIU_CHO','PB-261123-0002','PHIEU_PHAN_BO','2026-11-23 20:57:43','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01','NVL001',2.500,0.000,2.500,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(4,'PHAN_BO_GIU_CHO','PB-261123-0002','PHIEU_PHAN_BO','2026-11-23 20:57:43','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',1.000,0.000,1.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(5,'PHAN_BO_GIU_CHO','PB-261123-0003','PHIEU_PHAN_BO','2026-11-23 20:57:43','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',1.200,0.000,1.200,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(6,'PHAN_BO_GIU_CHO','PB-261123-0003','PHIEU_PHAN_BO','2026-11-23 20:57:43','LO_NVL006_01','VT_NVL02_L2_L2_T1_O01','NVL006',0.400,0.000,0.400,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(7,'PHAN_BO_GIU_CHO','PB-261123-0004','PHIEU_PHAN_BO','2026-11-23 20:57:43','LO_NVL011_TEST_01','VT_NVL03_H3_H3_T3_O03','NVL011',0.020,0.000,0.020,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0001'),(8,'PHAN_BO_GIU_CHO','PB-261123-0005','PHIEU_PHAN_BO','2026-11-23 21:16:03','LO_NVL002_01','VT_NVL01_K2_K2_T1_O01','NVL002',4500.000,0.000,4500.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),(9,'PHAN_BO_GIU_CHO','PB-261123-0005','PHIEU_PHAN_BO','2026-11-23 21:16:03','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',2400.000,1.000,2401.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),(10,'PHAN_BO_GIU_CHO','PB-261123-0006','PHIEU_PHAN_BO','2026-11-23 21:16:03','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',1200.000,1.200,1201.200,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),(11,'PHAN_BO_GIU_CHO','PB-261123-0006','PHIEU_PHAN_BO','2026-11-23 21:16:03','LO_NVL007_01','VT_NVL02_L3_L3_T1_O01','NVL007',2700.000,0.000,2700.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),(12,'PHAN_BO_GIU_CHO','PB-261123-0007','PHIEU_PHAN_BO','2026-11-23 21:16:03','LO_BB005_01','VT_NVL04_B4_B4_T2_O02','BB005',30000.000,0.000,30000.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2611-0002'),(13,'PHAN_BO_GIU_CHO','PB-261124-0001','PHIEU_PHAN_BO','2026-11-24 00:38:39','LO_NVL001_01','VT_NVL01_K1_K1_T1_O01','NVL001',2500.000,2.500,2502.500,'NV002','Phân bổ giữ chỗ cho lệnh LSX2610001'),(14,'PHAN_BO_GIU_CHO','PB-261124-0001','PHIEU_PHAN_BO','2026-11-24 00:38:39','LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',1000.000,2401.000,3401.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX2610001'),(15,'PHAN_BO_GIU_CHO','PB-261124-0002','PHIEU_PHAN_BO','2026-11-24 00:38:39','LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',1200.000,1201.200,2401.200,'NV002','Phân bổ giữ chỗ cho lệnh LSX2610001'),(16,'PHAN_BO_GIU_CHO','PB-261124-0003','PHIEU_PHAN_BO','2026-11-24 00:38:39','LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',10000.000,10.000,10010.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX2610001'),(48,'NHAP','LDP-2611-0002','XAC_NHAN_DIEU_PHOI','2026-12-04 23:00:31','LO_BB002_01','VT_NVL04_B1_B1_T3_O03','BB002',100.000,0.000,100.000,'NV003','Xác nhận: 0258e824d50ff84339e9b7f142e2a2bd'),(49,'XUAT','PXK-2612-0001','PHIEU_XUAT','2026-12-04 23:15:43','LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',-10.000,500000.000,499990.000,'NV002','Hoàn tất xuất kho từ phiếu PXK-2612-0001'),(50,'XUAT','PXK-2612-0002','PHIEU_XUAT','2026-12-04 23:16:26','LO_NVL005_02','VT_NVL02_L1_L1_T2_O02','NVL005',-1.200,40000.000,39998.800,'NV002','Hoàn tất xuất kho từ phiếu PXK-2612-0002'),(51,'XUAT','PXK-2612-0003','PHIEU_XUAT','2026-12-04 23:17:28','LO_SP001_01','VT_TP01_T1_T1_T1_O01','SP001',-180.000,50000.000,49820.000,'NV002','Hoàn tất xuất kho từ phiếu PXK-2612-0003'),(52,'PHAN_BO_GIU_CHO','PB-2612-0001','PHIEU_PHAN_BO','2026-12-05 00:07:22','LO_NVL005_02','VT_NVL02_L1_L1_T2_O02','NVL005',72.000,0.000,72.000,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2612-0001'),(53,'PHAN_BO_GIU_CHO','PB-2612-0001','PHIEU_PHAN_BO','2026-12-05 00:07:22','LO_NVL006_01','VT_NVL02_L2_L2_T1_O01','NVL006',24.000,0.400,24.400,'NV002','Phân bổ giữ chỗ cho lệnh LSX-2612-0001');
/*!40000 ALTER TABLE `giao_dich_kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hang_loi_hong`
--

DROP TABLE IF EXISTS `hang_loi_hong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `trangThai` enum('CHO_XU_LY','DANG_XU_LY','DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  PRIMARY KEY (`maHangLoi`),
  KEY `idx_hlh_sku` (`maSKU`),
  KEY `idx_hlh_lo` (`maLo`),
  KEY `idx_hlh_kho` (`maKho`),
  CONSTRAINT `fk_hlh_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_hlh_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hlh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hang_loi_hong`
--

LOCK TABLES `hang_loi_hong` WRITE;
/*!40000 ALTER TABLE `hang_loi_hong` DISABLE KEYS */;
INSERT INTO `hang_loi_hong` VALUES ('HL001','NVL001','LO_NVL001_CL','K_LOI','Nhập kho từ NCC An Phát','YCN26100005','2026-10-20','Rách bao bì do va chạm xe nâng trong quá trình bốc dỡ',18.000,18000.00,'CHO_XU_LY'),('HL002','NVL005','LO_NVL005_CL','K_LOI','Kho lạnh phát hiện','BBQC-2610-02','2026-10-22','Móp thùng carton biến dạng nhiệt',25.000,145000.00,'CHO_XU_LY');
/*!40000 ALTER TABLE `hang_loi_hong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ke_hoach_san_xuat`
--

DROP TABLE IF EXISTS `ke_hoach_san_xuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ke_hoach_san_xuat` (
  `maKeHoach` varchar(30) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `maXuong` varchar(20) DEFAULT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayBatDau` date NOT NULL,
  `ngayHoanThanh` date NOT NULL,
  `trangThai` enum('CHO_DUYET','DA_DUYET','TU_CHOI','DA_HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `ghiChu` text DEFAULT NULL,
  `nguoiDuyet` varchar(50) DEFAULT NULL,
  `ngayDuyet` datetime DEFAULT NULL,
  `lyDoTuChoi` text DEFAULT NULL,
  PRIMARY KEY (`maKeHoach`),
  KEY `idx_khsx_nv` (`maNhanVienLap`),
  KEY `idx_khsx_xuong` (`maXuong`),
  CONSTRAINT `fk_khsx_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_khsx_xuong` FOREIGN KEY (`maXuong`) REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ke_hoach_san_xuat`
--

LOCK TABLES `ke_hoach_san_xuat` WRITE;
/*!40000 ALTER TABLE `ke_hoach_san_xuat` DISABLE KEYS */;
INSERT INTO `ke_hoach_san_xuat` VALUES ('KHSX-2612-0001','NV001',NULL,'2026-12-04 14:57:10','2026-12-05','2026-12-18','TU_CHOI','','NV005','2026-12-04 15:55:11','test từ chối 1'),('KHSX-2612-0002','NV001',NULL,'2026-12-04 15:55:43','2026-12-05','2026-12-10','TU_CHOI','','NV005','2026-12-04 15:56:49','k có tên xưởng'),('KHSX-2612-0003','NV001',NULL,'2026-12-04 16:04:48','2026-12-04','2026-12-10','DA_DUYET','','NV005','2026-12-04 16:05:26',NULL),('KHSX-2612-0004','NV001',NULL,'2026-12-04 16:13:46','2026-12-04','2026-12-16','TU_CHOI','','NV005','2026-12-04 16:14:08','aaa'),('KHSX-2612-0005','NV001',NULL,'2026-12-04 17:01:07','2026-12-04','2026-12-18','DA_DUYET','','NV005','2026-12-04 17:02:04',NULL),('KHSX-2612-0006','NV001',NULL,'2026-12-04 23:31:15','2026-12-04','2026-12-18','TU_CHOI','','NV005','2026-12-04 23:32:03','trễ'),('KHSX-2612-0007','NV001',NULL,'2026-12-04 23:32:32','2026-12-04','2026-12-10','DA_DUYET','','NV005','2026-12-04 23:32:55',NULL),('KHSX001','NV001','XSX001','2026-10-15 08:30:00','2026-11-01','2026-11-15','DA_DUYET','Kế hoạch sản xuất Bánh quy bơ hộp thiếc phục vụ dịp Tết 2027',NULL,NULL,NULL),('KHSX002','NV001','XSX002','2026-10-16 09:00:00','2026-11-05','2026-11-20','DA_DUYET','Kế hoạch sản xuất Kẹo dẻo dâu tây cung ứng hệ thống siêu thị',NULL,NULL,NULL),('KHSX003','NV001','XSX003','2026-10-20 10:15:00','2026-11-10','2026-11-25','DA_DUYET','Kế hoạch sản xuất Bánh bông lan trứng tươi theo đơn WinMart',NULL,NULL,NULL),('KHSX004','NV001','XSX001','2026-10-25 14:00:00','2026-11-15','2026-11-30','DA_DUYET','Kế hoạch bổ sung bánh quy dự phòng thiếu hụt','NV005','2026-12-04 16:09:10',NULL);
/*!40000 ALTER TABLE `ke_hoach_san_xuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `khach_hang`
--

DROP TABLE IF EXISTS `khach_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `khach_hang` (
  `maKhachHang` varchar(20) NOT NULL,
  `tenKhachHang` varchar(200) NOT NULL,
  `diaChi` varchar(255) DEFAULT NULL,
  `soDienThoai` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maKhachHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `khach_hang`
--

LOCK TABLES `khach_hang` WRITE;
/*!40000 ALTER TABLE `khach_hang` DISABLE KEYS */;
INSERT INTO `khach_hang` VALUES ('KH001','Hệ thống Siêu thị WinMart Toàn Quốc','Thảo Điền, TP. Thủ Đức, TP.HCM','0912345678','purchasing@winmart.vn','HOAT_DONG'),('KH002','Chuỗi Cửa hàng Tiện lợi Circle K','Quận 4, TP.HCM','0913456789','order@circlek.com.vn','HOAT_DONG'),('KH003','Đại lý Phân phối Bánh kẹo Miền Nam','Bình Chánh, TP.HCM','0914567890','miennam@distributor.vn','HOAT_DONG'),('KH004','Công ty Bách Hóa Xanh Toàn Quốc','Quận 7, TP.HCM','0915678901','supply@bachhoaxanh.com','HOAT_DONG'),('KH005','Siêu thị Lotte Mart Nam Sài Gòn','Quận 7, TP.HCM','0916789012','lotte@mart.vn','HOAT_DONG'),('KH006','Công ty Xuất Nhập Khẩu Bánh Kẹo Asia','Quận 1, TP.HCM','0917890123','export@asiafood.com','HOAT_DONG');
/*!40000 ALTER TABLE `khach_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kho`
--

DROP TABLE IF EXISTS `kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kho` (
  `maKho` varchar(20) NOT NULL,
  `tenKho` varchar(150) NOT NULL,
  `loaiKho` varchar(50) NOT NULL DEFAULT 'KHO_NVL',
  `diaDiem` varchar(255) DEFAULT NULL,
  `sucChuaToiDa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaSuDung` decimal(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaHenNhap` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('HOAT_DONG','BAO_TRI','NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maKho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kho`
--

LOCK TABLES `kho` WRITE;
/*!40000 ALTER TABLE `kho` DISABLE KEYS */;
INSERT INTO `kho` VALUES ('K_LOI','Kho Cách Ly Hàng Lỗi Hỏng Chờ Xử Lý','KHO_CACH_LY','Khu Cô Lập An Toàn Sinh Học E',1000000.000,80000.000,0.000,'HOAT_DONG'),('K_NVL01','Kho Tổng NVL Khô (Bột & Đường)','KHO_NVL','Khu A - Tòa Nhà Kho NVL 01',5000000.000,0.000,0.000,'HOAT_DONG'),('K_NVL02','Kho Lạnh NVL (Bơ, Sữa, Trứng)','KHO_NVL','Khu A - Hầm Lạnh Tiêu Chuẩn',2000000.000,0.000,10100.000,'HOAT_DONG'),('K_NVL03','Kho Hương Liệu & Phụ Gia Bánh Kẹo','KHO_NVL','Khu A - Phòng Độc Lập Khí Lọc',1000000.000,220000.000,0.000,'HOAT_DONG'),('K_NVL04','Kho Bao Bì, Hộp Thiếc & Carton','KHO_BAO_BI','Khu B - Nhà Kho Phụ Số 01',4000000.000,1600050.000,6.000,'HOAT_DONG'),('K_NVL05','Kho Dự Phòng & NVL Chờ Kiểm Định','KHO_NVL','Khu B - Sảnh Đệm Logistics',2000000.000,300000.000,0.000,'HOAT_DONG'),('K_TP01','Kho Thành Phẩm Bánh Quy Cao Cấp','KHO_THANH_PHAM','Khu C - Tầng 1 Kho Trung Tâm',3000000.000,849820.000,40620.000,'HOAT_DONG'),('K_TP02','Kho Thành Phẩm Kẹo Dẻo & Kẹo Mềm','KHO_THANH_PHAM','Khu C - Tầng 2 Kho Trung Tâm',2500000.000,620000.000,0.000,'HOAT_DONG'),('K_TP03','Kho Thành Phẩm Bánh Bông Lan Tươi','KHO_THANH_PHAM','Khu C - Tầng 3 Kho Trung Tâm',2000000.000,400000.000,0.000,'HOAT_DONG'),('K_TP04','Kho Trung Chuyển & Phân Phối Nam','KHO_THANH_PHAM','Khu D - Sảnh Xuất Hàng Nhanh',4000000.000,1100000.000,0.000,'HOAT_DONG'),('K_TP05','Kho Đóng Container Hàng Xuất Khẩu','KHO_THANH_PHAM','Khu D - Cầu Cảng Khô Quốc Tế',3500000.000,950000.000,0.000,'HOAT_DONG');
/*!40000 ALTER TABLE `kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lenh_dieu_phoi_kho`
--

DROP TABLE IF EXISTS `lenh_dieu_phoi_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lenh_dieu_phoi_kho` (
  `maLenhDieuPhoi` varchar(30) NOT NULL,
  `maPhieuNhap` varchar(30) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `ngayPhatLenh` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayHoanThanh` datetime DEFAULT NULL,
  `maNhanVienPhatLenh` varchar(20) NOT NULL,
  `maNhanVienThucHien` varchar(20) NOT NULL,
  `trangThai` enum('CHO_THUC_HIEN','DANG_THUC_HIEN','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_THUC_HIEN',
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maLenhDieuPhoi`),
  KEY `idx_ldp_phieu` (`maPhieuNhap`),
  KEY `idx_ldp_kho` (`maKho`),
  KEY `idx_ldp_nvphat` (`maNhanVienPhatLenh`),
  KEY `idx_ldp_nvthuchien` (`maNhanVienThucHien`),
  CONSTRAINT `fk_ldp_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ldp_nvphat` FOREIGN KEY (`maNhanVienPhatLenh`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ldp_nvthuchien` FOREIGN KEY (`maNhanVienThucHien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ldp_phieu` FOREIGN KEY (`maPhieuNhap`) REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lenh_dieu_phoi_kho`
--

LOCK TABLES `lenh_dieu_phoi_kho` WRITE;
/*!40000 ALTER TABLE `lenh_dieu_phoi_kho` DISABLE KEYS */;
INSERT INTO `lenh_dieu_phoi_kho` VALUES ('LDP-2611-0001','PNK-2611-0001','K_NVL04','2026-11-24 01:43:19',NULL,'NV002','NV003','DANG_THUC_HIEN',''),('LDP-2611-0002','PNK-2611-0002','K_NVL04','2026-11-24 01:53:43','2026-12-04 23:00:31','NV002','NV003','HOAN_THANH',''),('LDP-261123-0001','YCN26100002','K_NVL02','2026-11-23 14:07:49',NULL,'NV002','NV003','DANG_THUC_HIEN',''),('LDP-2612-0001','PNK-2612-0002','K_TP01','2026-12-04 19:17:56',NULL,'NV002','NV003','CHO_THUC_HIEN','OK'),('LDP-2612-0002','PNK-2612-0001','K_TP01','2026-12-04 19:34:27',NULL,'NV002','NV003','CHO_THUC_HIEN','A'),('LDP-2612-0003','PNK-2612-0003','K_TP01','2026-12-04 19:44:57',NULL,'NV002','NV003','CHO_THUC_HIEN','AAA'),('LDP-2612-0004','PNK-2612-0004','K_TP01','2026-12-04 20:05:36',NULL,'NV002','NV003','CHO_THUC_HIEN','AAA'),('LDP-2612-0005','PNK-2612-0005','K_TP01','2026-12-04 20:41:40',NULL,'NV002','NV003','CHO_THUC_HIEN',''),('LDP-2612-0006','PNK-2612-0006','K_NVL02','2026-12-04 21:02:30',NULL,'NV002','NV003','CHO_THUC_HIEN','qqqq'),('LDP2610001','YCN26100001','K_NVL01','2026-10-28 09:45:00',NULL,'NV002','NV003','DANG_THUC_HIEN','Giao cho NVK Đình Trí thực hiện xếp kho');
/*!40000 ALTER TABLE `lenh_dieu_phoi_kho` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/  /*!50003 TRIGGER `trg_qc_truoc_phat_dieu_phoi` BEFORE INSERT ON `lenh_dieu_phoi_kho` FOR EACH ROW BEGIN
    CALL sp_qc_kiem_tra_chung_tu(
        'NHAP',
        NEW.maPhieuNhap,
        1
    );
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `lenh_san_xuat`
--

DROP TABLE IF EXISTS `lenh_san_xuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lenh_san_xuat` (
  `maLenhSX` varchar(30) NOT NULL,
  `maKeHoach` varchar(30) NOT NULL,
  `maXuong` varchar(20) NOT NULL,
  `maNhanVienLap` varchar(20) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayBatDau` date NOT NULL,
  `ngayHoanThanh` date NOT NULL,
  `trangThai` enum('CHO_PHAT','DA_PHAT','DANG_PHAN_BO','DANG_SAN_XUAT','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_PHAT',
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maLenhSX`),
  KEY `idx_lsx_khsx` (`maKeHoach`),
  KEY `idx_lsx_xuong` (`maXuong`),
  KEY `idx_lsx_nv` (`maNhanVienLap`),
  CONSTRAINT `fk_lsx_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE,
  CONSTRAINT `fk_lsx_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_lsx_xuong` FOREIGN KEY (`maXuong`) REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lenh_san_xuat`
--

LOCK TABLES `lenh_san_xuat` WRITE;
/*!40000 ALTER TABLE `lenh_san_xuat` DISABLE KEYS */;
INSERT INTO `lenh_san_xuat` VALUES ('LSX-2611-0001','KHSX001','XSX001','NV001','2026-11-23 16:35:17','2026-11-23','2026-11-26','DANG_PHAN_BO',''),('LSX-2611-0002','KHSX003','XSX003','NV001','2026-11-23 16:35:37','2026-11-23','2026-11-26','DANG_PHAN_BO',''),('LSX-2612-0001','KHSX-2612-0003','XSX001','NV001','2026-12-04 17:03:07','2026-12-04','2026-12-10','DANG_PHAN_BO',''),('LSX-2612-0002','KHSX001','XSX001','NV001','2026-12-04 20:28:37','2026-11-01','2026-11-15','DA_PHAT','aaa'),('LSX2610001','KHSX001','XSX001','NV001','2026-10-28 14:00:00','2026-11-01','2026-11-05','DANG_PHAN_BO','Lệnh đợt 1 sản xuất 10,000 hộp Bánh quy bơ');
/*!40000 ALTER TABLE `lenh_san_xuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lenh_san_xuat_ke_hoach`
--

DROP TABLE IF EXISTS `lenh_san_xuat_ke_hoach`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lenh_san_xuat_ke_hoach` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maLenhSX` varchar(30) NOT NULL,
  `maKeHoach` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongPhanBo` decimal(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lsx_kh_sku` (`maLenhSX`,`maKeHoach`,`maSKU`),
  KEY `idx_lsxkh_kehoach` (`maKeHoach`),
  KEY `fk_lsxkh_sku` (`maSKU`),
  CONSTRAINT `fk_lsxkh_kh` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE,
  CONSTRAINT `fk_lsxkh_lsx` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lsxkh_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lenh_san_xuat_ke_hoach`
--

LOCK TABLES `lenh_san_xuat_ke_hoach` WRITE;
/*!40000 ALTER TABLE `lenh_san_xuat_ke_hoach` DISABLE KEYS */;
INSERT INTO `lenh_san_xuat_ke_hoach` VALUES (1,'LSX-2612-0001','KHSX-2612-0003','SP001',500.000),(2,'LSX-2612-0001','KHSX-2612-0005','SP001',100.000),(3,'LSX-2612-0002','KHSX001','SP001',10.000);
/*!40000 ALTER TABLE `lenh_san_xuat_ke_hoach` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lich_su_thuc_nhap_dieu_phoi`
--

DROP TABLE IF EXISTS `lich_su_thuc_nhap_dieu_phoi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lich_su_thuc_nhap_dieu_phoi` (
  `maXacNhan` varchar(32) NOT NULL,
  `maCTDieuPhoi` int(11) NOT NULL,
  `maLenhDieuPhoi` varchar(50) NOT NULL,
  `soLuong` decimal(15,3) NOT NULL,
  `maNhanVien` varchar(20) NOT NULL,
  `maGiaoDich` int(11) DEFAULT NULL,
  `ngayXacNhan` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`maXacNhan`),
  KEY `idx_lstndp_ldp` (`maLenhDieuPhoi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lich_su_thuc_nhap_dieu_phoi`
--

LOCK TABLES `lich_su_thuc_nhap_dieu_phoi` WRITE;
/*!40000 ALTER TABLE `lich_su_thuc_nhap_dieu_phoi` DISABLE KEYS */;
INSERT INTO `lich_su_thuc_nhap_dieu_phoi` VALUES ('0258e824d50ff84339e9b7f142e2a2bd',5,'LDP-2611-0002',100.000,'NV003',48,'2026-12-04 23:00:31');
/*!40000 ALTER TABLE `lich_su_thuc_nhap_dieu_phoi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lo_hang`
--

DROP TABLE IF EXISTS `lo_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lo_hang` (
  `maLo` varchar(30) NOT NULL,
  `soLo` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `ngaySanXuat` date DEFAULT NULL,
  `ngayNhap` date NOT NULL DEFAULT curdate(),
  `ngayHetHan` date DEFAULT NULL,
  `trangThaiChatLuong` enum('CHO_KIEM','DAT','KHONG_DAT','CACH_LY') NOT NULL DEFAULT 'CHO_KIEM',
  `trangThai` enum('HOAT_DONG','TAM_KHOA','DA_XUAT_HET','HUY') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maLo`),
  KEY `idx_lo_sku` (`maSKU`),
  KEY `idx_lo_hethan` (`ngayHetHan`),
  KEY `idx_lo_chatluong` (`trangThaiChatLuong`),
  CONSTRAINT `fk_lo_mathang` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lo_hang`
--

LOCK TABLES `lo_hang` WRITE;
/*!40000 ALTER TABLE `lo_hang` DISABLE KEYS */;
INSERT INTO `lo_hang` VALUES ('LO_BB001_01','BB1-2608-01','BB001','2026-08-01','2026-08-10',NULL,'DAT','HOAT_DONG'),('LO_BB001_02','BB1-2610-02','BB001','2026-10-01','2026-10-12',NULL,'DAT','HOAT_DONG'),('LO_BB002_01','BB2-2608-01','BB002','2026-08-15','2026-08-25',NULL,'DAT','HOAT_DONG'),('LO_BB002_02','BB2-2610-02','BB002','2026-10-05','2026-10-15',NULL,'DAT','HOAT_DONG'),('LO_BB003_01','BB3-2609-01','BB003','2026-09-01','2026-09-10',NULL,'DAT','HOAT_DONG'),('LO_BB003_02','BB3-2610-02','BB003','2026-10-15','2026-10-25',NULL,'DAT','HOAT_DONG'),('LO_BB004_01','BB4-2609-01','BB004','2026-09-10','2026-09-20',NULL,'DAT','HOAT_DONG'),('LO_BB005_01','BB5-2609-01','BB005','2026-09-15','2026-09-25',NULL,'DAT','HOAT_DONG'),('LO_BB006_01','BB6-2609-01','BB006','2026-09-20','2026-09-30',NULL,'DAT','HOAT_DONG'),('LO_NVL001_01','BM8-2609-01','NVL001','2026-08-20','2026-09-01','2026-12-05','DAT','HOAT_DONG'),('LO_NVL001_02','BM8-2609-02','NVL001','2026-09-10','2026-09-20','2027-01-15','DAT','HOAT_DONG'),('LO_NVL001_03','BM8-2610-03','NVL001','2026-10-01','2026-10-10','2027-04-30','DAT','HOAT_DONG'),('LO_NVL001_04','BM8-2610-04','NVL001','2026-10-15','2026-10-25','2027-10-31','DAT','HOAT_DONG'),('LO_NVL001_05','BM8-2611-05','NVL001','2026-11-01','2026-11-08','2028-05-30','DAT','HOAT_DONG'),('LO_NVL001_CL','BM8-2609-CL','NVL001','2026-08-15','2026-08-25','2026-12-25','CACH_LY','HOAT_DONG'),('LO_NVL002_01','BM11-2609-01','NVL002','2026-08-15','2026-08-25','2026-12-20','DAT','HOAT_DONG'),('LO_NVL002_02','BM11-2610-02','NVL002','2026-09-15','2026-09-25','2027-03-31','DAT','HOAT_DONG'),('LO_NVL002_03','BM11-2610-03','NVL002','2026-10-10','2026-10-18','2027-09-30','DAT','HOAT_DONG'),('LO_NVL002_04','BM11-2611-04','NVL002','2026-10-28','2026-11-05','2028-02-28','DAT','HOAT_DONG'),('LO_NVL003_01','DRE-2608-01','NVL003','2026-07-15','2026-07-25','2026-12-10','DAT','HOAT_DONG'),('LO_NVL003_02','DRE-2609-02','NVL003','2026-08-20','2026-09-01','2027-02-28','DAT','HOAT_DONG'),('LO_NVL003_03','DRE-2610-03','NVL003','2026-09-25','2026-10-05','2027-08-31','DAT','HOAT_DONG'),('LO_NVL003_04','DRE-2610-04','NVL003','2026-10-15','2026-10-22','2028-04-30','DAT','HOAT_DONG'),('LO_NVL003_05','DRE-2611-05','NVL003','2026-11-01','2026-11-10','2028-12-31','DAT','HOAT_DONG'),('LO_NVL005_01','BO-2608-01','NVL005','2026-07-20','2026-08-05','2026-11-30','DAT','HOAT_DONG'),('LO_NVL005_02','BO-2609-02','NVL005','2026-08-25','2026-09-10','2026-12-31','DAT','HOAT_DONG'),('LO_NVL005_03','BO-2610-03','NVL005','2026-09-20','2026-10-02','2027-03-31','DAT','HOAT_DONG'),('LO_NVL005_04','BO-2610-04','NVL005','2026-10-15','2026-10-26','2027-08-31','DAT','HOAT_DONG'),('LO_NVL005_CL','BO-2609-CL','NVL005','2026-08-10','2026-08-20','2027-01-15','CACH_LY','HOAT_DONG'),('LO_NVL006_01','SB-2608-01','NVL006','2026-07-10','2026-07-25','2027-01-20','DAT','HOAT_DONG'),('LO_NVL006_02','SB-2609-02','NVL006','2026-08-20','2026-09-05','2027-06-30','DAT','HOAT_DONG'),('LO_NVL006_03','SB-2610-03','NVL006','2026-09-25','2026-10-08','2027-12-31','DAT','HOAT_DONG'),('LO_NVL006_04','SB-2611-04','NVL006','2026-10-20','2026-11-02','2028-06-30','DAT','HOAT_DONG'),('LO_NVL007_01','TG-2610-01','NVL007','2026-10-20','2026-10-22','2026-11-28','DAT','HOAT_DONG'),('LO_NVL007_02','TG-2610-02','NVL007','2026-10-28','2026-10-30','2026-12-10','DAT','HOAT_DONG'),('LO_NVL007_03','TG-2611-03','NVL007','2026-11-05','2026-11-07','2026-12-25','DAT','HOAT_DONG'),('LO_NVL008_01','GL-2608-01','NVL008','2026-07-15','2026-08-01','2027-03-31','DAT','HOAT_DONG'),('LO_NVL008_02','GL-2610-02','NVL008','2026-09-20','2026-10-05','2028-01-31','DAT','HOAT_DONG'),('LO_NVL009_01','CC-2608-01','NVL009','2026-08-01','2026-08-15','2027-04-30','DAT','HOAT_DONG'),('LO_NVL009_02','CC-2610-02','NVL009','2026-10-01','2026-10-15','2028-05-30','DAT','HOAT_DONG'),('LO_NVL010_01','ND-2609-01','NVL010','2026-08-25','2026-09-05','2027-02-28','DAT','HOAT_DONG'),('LO_NVL010_02','ND-2610-02','NVL010','2026-10-10','2026-10-20','2027-08-31','DAT','HOAT_DONG'),('LO_NVL011_TEST_01','VANI-TEST-01','NVL011',NULL,'2026-11-23','2027-12-31','DAT','HOAT_DONG'),('LO_SP001_01','BQ-2609-01','SP001','2026-09-15','2026-09-16','2027-03-15','DAT','HOAT_DONG'),('LO_SP001_02','BQ-2610-02','SP001','2026-10-10','2026-10-11','2027-06-10','DAT','HOAT_DONG'),('LO_SP001_03','BQ-2611-03','SP001','2026-11-01','2026-11-02','2027-11-01','DAT','HOAT_DONG'),('LO_SP002_01','KD-2609-01','SP002','2026-09-20','2026-09-21','2027-05-20','DAT','HOAT_DONG'),('LO_SP002_02','KD-2610-02','SP002','2026-10-15','2026-10-16','2027-09-15','DAT','HOAT_DONG'),('LO_SP003_01','BL-2610-01','SP003','2026-10-15','2026-10-16','2026-12-15','DAT','HOAT_DONG'),('LO_SP003_02','BL-2610-02','SP003','2026-10-28','2026-10-29','2026-12-28','DAT','HOAT_DONG'),('LO_SP004_01','SC-2609-01','SP004','2026-09-10','2026-09-11','2027-07-10','DAT','HOAT_DONG'),('LO_SP005_01','DU-2609-01','SP005','2026-09-18','2026-09-19','2027-06-18','DAT','HOAT_DONG'),('LOT-NVL015-2612-01','LOT-NVL015-2612-01','NVL015',NULL,'2026-12-04','2026-12-18','DAT','HOAT_DONG'),('LOT-SP001-2612-01','LOT-SP001-2612-01','SP001',NULL,'2026-12-04','2027-01-07','DAT','HOAT_DONG'),('LOT-SP001-2612-02','LOT-SP001-2612-02','SP001',NULL,'2026-12-04','2027-01-09','DAT','HOAT_DONG'),('LOT-SP001-2612-03','LOT-SP001-2612-03','SP001',NULL,'2026-12-04','2026-12-30','DAT','HOAT_DONG'),('LOT-SP001-2612-04','LOT-SP001-2612-04','SP003',NULL,'2026-12-04','2026-12-17','DAT','HOAT_DONG'),('LOT-SP001-2612-05','LOT-SP001-2612-05','SP001',NULL,'2026-12-04','2026-12-10','DAT','HOAT_DONG');
/*!40000 ALTER TABLE `lo_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mat_hang`
--

DROP TABLE IF EXISTS `mat_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `trangThai` varchar(30) NOT NULL DEFAULT 'DANG_KINH_DOANH',
  PRIMARY KEY (`maSKU`),
  KEY `idx_mh_loaihang` (`loaiHang`),
  KEY `idx_mh_ncc` (`maNCC`),
  CONSTRAINT `fk_mathang_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nha_cung_cap` (`maNCC`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mat_hang`
--

LOCK TABLES `mat_hang` WRITE;
/*!40000 ALTER TABLE `mat_hang` DISABLE KEYS */;
INSERT INTO `mat_hang` VALUES ('BB001','Màng nhôm phức hợp in màu 250g','BAO_BI','Bao bì mềm','cái','Cuộn 5000 cái',1200.00,0.00,100000.000,3000000.000,0,0,'Màng túi nhôm cản ẩm kẹo dẻo',NULL,'DANG_KINH_DOANH'),('BB002','Hộp thiếc tròn cao cấp 500g','BAO_BI','Bao bì kim loại','cái','Kiện 100 cái',16500.00,0.00,50000.000,1500000.000,0,0,'Hộp thiếc dập nổi hoa văn Marvel',NULL,'DANG_KINH_DOANH'),('BB003','Thùng carton sóng 5 lớp chịu lực','BAO_BI','Thùng carton','cái','Bó 50 cái',12500.00,0.00,30000.000,1000000.000,0,0,'Thùng đóng hàng xuất xưởng tiêu chuẩn',NULL,'DANG_KINH_DOANH'),('BB004','Túi zip bạc đáy đứng 300g','BAO_BI','Bao bì mềm','cái','Kiện 1000 cái',2200.00,0.00,50000.000,1500000.000,0,0,'Túi zip bảo quản kẹo dừa sấy giòn',NULL,'DANG_KINH_DOANH'),('BB005','Hộp giấy Ivory in offset 360g','BAO_BI','Hộp giấy','cái','Kiện 200 cái',4500.00,0.00,40000.000,1000000.000,0,0,'Hộp giấy đựng bánh bông lan trứng tươi',NULL,'DANG_KINH_DOANH'),('BB006','Khay nhựa định hình PET','BAO_BI','Khay nhựa','cái','Kiện 500 cái',800.00,0.00,80000.000,2000000.000,0,0,'Khay giữ bánh quy bơ định hình',NULL,'DANG_KINH_DOANH'),('BB007','Cuộn màng co nhiệt POF 19 micron','BAO_BI','Màng co','cuộn','Cuộn 1000m',450000.00,0.00,1000.000,30000.000,0,0,'Màng co bọc ngoài bảo vệ hộp thiếc',NULL,'DANG_KINH_DOANH'),('NVL001','Bột mì số 8 thượng hạng','NGUYEN_VAT_LIEU','Bột các loại','kg','Bao 25kg',18000.00,0.00,50000.000,1000000.000,1,45,'Bột mì chuyên dụng làm bánh quy bơ giòn xốp',NULL,'DANG_KINH_DOANH'),('NVL002','Bột mì đa dụng số 11','NGUYEN_VAT_LIEU','Bột các loại','kg','Bao 25kg',19500.00,0.00,40000.000,800000.000,1,45,'Bột mì làm bánh bông lan xốp mềm',NULL,'DANG_KINH_DOANH'),('NVL003','Đường tinh luyện RE cao cấp','NGUYEN_VAT_LIEU','Chất tạo ngọt','kg','Bao 50kg',22000.00,0.00,60000.000,1200000.000,1,60,'Đường RE tinh khiết độ ngọt chuẩn',NULL,'DANG_KINH_DOANH'),('NVL004','Đường bột làm bánh (Icing)','NGUYEN_VAT_LIEU','Chất tạo ngọt','kg','Bao 20kg',26000.00,0.00,20000.000,400000.000,1,60,'Đường xay mịn có 3% tinh bột bắp',NULL,'DANG_KINH_DOANH'),('NVL005','Bơ lạt Anchor New Zealand','NGUYEN_VAT_LIEU','Bơ & Chất béo','kg','Thùng 25kg',145000.00,0.00,30000.000,500000.000,1,30,'Bơ lạt tự nhiên độ béo 82.9%',NULL,'DANG_KINH_DOANH'),('NVL006','Sữa bột nguyên kem NZ','NGUYEN_VAT_LIEU','Sữa & Béo','kg','Bao 25kg',95000.00,0.00,25000.000,400000.000,1,60,'Sữa bột sấy phun thơm béo tự nhiên',NULL,'DANG_KINH_DOANH'),('NVL007','Trứng gà thanh trùng','NGUYEN_VAT_LIEU','Trứng tươi','kg','Can 20kg',42000.00,0.00,15000.000,200000.000,1,15,'Trứng gà tươi xử lý thanh trùng UHT',NULL,'DANG_KINH_DOANH'),('NVL008','Gelatin lá thực phẩm 200 Bloom','NGUYEN_VAT_LIEU','Phụ gia kẹo','kg','Thùng 20kg',185000.00,0.00,10000.000,200000.000,1,90,'Gelatin lá tạo độ dai dẻo chuẩn cho kẹo',NULL,'DANG_KINH_DOANH'),('NVL009','Bột Cacao Puratos hảo hạng','NGUYEN_VAT_LIEU','Hương & Vị','kg','Thùng 25kg',135000.00,0.00,10000.000,250000.000,1,90,'Bột cacao kiềm hóa màu nâu sẫm',NULL,'DANG_KINH_DOANH'),('NVL010','Nước cốt dừa đậm đặc Bến Tre','NGUYEN_VAT_LIEU','Hương & Vị','kg','Thùng 20kg',48000.00,0.00,12000.000,250000.000,1,30,'Nước cốt dừa nguyên chất tiệt trùng',NULL,'DANG_KINH_DOANH'),('NVL011','Tinh dầu vani tự nhiên Pháp','NGUYEN_VAT_LIEU','Hương liệu','lít','Chai 5 lít',320000.00,0.00,2000.000,50000.000,1,90,'Tinh dầu vani chiết xuất tự nhiên',NULL,'DANG_KINH_DOANH'),('NVL012','Muối tinh sấy thực phẩm','NGUYEN_VAT_LIEU','Gia vị','kg','Bao 50kg',6000.00,0.00,10000.000,100000.000,1,120,'Muối sấy tinh khiết NaCl 99.5%',NULL,'DANG_KINH_DOANH'),('NVL013','Hương dâu tây tự nhiên','NGUYEN_VAT_LIEU','Hương liệu','lít','Can 10 lít',280000.00,0.00,1500.000,30000.000,1,90,'Hương dâu tự nhiên thực phẩm',NULL,'DANG_KINH_DOANH'),('NVL014','Hạt hạnh nhân lát nướng','NGUYEN_VAT_LIEU','Hạt dinh dưỡng','kg','Thùng 10kg',210000.00,0.00,5000.000,80000.000,1,60,'Hạnh nhân nướng giòn lát mỏng',NULL,'DANG_KINH_DOANH'),('NVL015','Mạch nha Maltose dẻo','NGUYEN_VAT_LIEU','Chất tạo ngọt','kg','Thùng 25kg',28000.00,0.00,20000.000,300000.000,1,90,'Mạch nha tạo độ bóng dẻo cho kẹo',NULL,'DANG_KINH_DOANH'),('NVL016','Bột nở Baking Powder Đức','NGUYEN_VAT_LIEU','Phụ gia','kg','Thùng 25kg',52000.00,0.00,3000.000,50000.000,1,90,'Bột nở tạo độ xốp cho bánh quy',NULL,'DANG_KINH_DOANH'),('NVL017','Dầu dừa tinh luyện nguyên chất','NGUYEN_VAT_LIEU','Chất béo','lít','Can 20 lít',65000.00,0.00,5000.000,100000.000,1,90,'Dầu dừa tinh khiết làm mềm kẹo dừa',NULL,'DANG_KINH_DOANH'),('NVL018','Màu thực phẩm tự nhiên Cam Xoài','NGUYEN_VAT_LIEU','Phụ gia','kg','Chai 1kg',350000.00,0.00,1000.000,20000.000,1,120,'Màu tự nhiên chiết xuất cà rốt',NULL,'DANG_KINH_DOANH'),('SP001','Bánh quy bơ Marvel Classic 500g','THANH_PHAM','Bánh quy','hộp','Thùng 12 hộp',0.00,85000.00,10000.000,500000.000,1,45,'Bánh quy bơ hộp thiếc truyền thống',NULL,'DANG_KINH_DOANH'),('SP002','Kẹo dẻo dâu tây Jelly Berry 250g','THANH_PHAM','Kẹo dẻo','gói','Thùng 24 gói',0.00,32000.00,20000.000,800000.000,1,60,'Kẹo dẻo hương dâu tự nhiên ngọt thanh',NULL,'DANG_KINH_DOANH'),('SP003','Bánh bông lan trứng tươi 360g','THANH_PHAM','Bánh bông lan','hộp','Thùng 16 hộp',0.00,48000.00,15000.000,600000.000,1,20,'Bánh bông lan xốp mềm đượm vị trứng',NULL,'DANG_KINH_DOANH'),('SP004','Kẹo sô-cô-la hạnh nhân 200g','THANH_PHAM','Kẹo sô-cô-la','hộp','Thùng 20 hộp',0.00,68000.00,10000.000,400000.000,1,60,'Sô-cô-la đen bọc hạt hạnh nhân nướng',NULL,'DANG_KINH_DOANH'),('SP005','Kẹo dừa sữa sấy giòn 300g','THANH_PHAM','Kẹo dừa','gói','Thùng 24 gói',0.00,38000.00,12000.000,500000.000,1,60,'Kẹo dừa sữa sấy giòn béo ngậy',NULL,'DANG_KINH_DOANH'),('SP006','Bánh quy Sô-cô-la Chip 400g','THANH_PHAM','Bánh quy','hộp','Thùng 12 hộp',0.00,75000.00,8000.000,400000.000,1,45,'Bánh quy bơ giòn rụm hạt sô-cô-la chip',NULL,'DANG_KINH_DOANH'),('SP007','Kẹo dẻo cam xoài Fruity 250g','THANH_PHAM','Kẹo dẻo','gói','Thùng 24 gói',0.00,32000.00,15000.000,600000.000,1,60,'Kẹo dẻo vị cam xoài tươi mát',NULL,'DANG_KINH_DOANH'),('SP008','Bánh bông lan cuộn kem dâu 300g','THANH_PHAM','Bánh bông lan','hộp','Thùng 16 hộp',0.00,45000.00,10000.000,400000.000,1,20,'Bánh cuộn mềm cuộn kem dâu tây',NULL,'DANG_KINH_DOANH'),('SP009','Kẹo mềm sữa dừa Caramel 200g','THANH_PHAM','Kẹo dừa','gói','Thùng 24 gói',0.00,28000.00,10000.000,500000.000,1,60,'Kẹo mềm caramel sữa dừa thơm béo',NULL,'DANG_KINH_DOANH'),('SP010','Hộp quà Tết Thập Cẩm Marvel 1kg','THANH_PHAM','Hộp quà tặng','hộp','Thùng 6 hộp',0.00,195000.00,5000.000,200000.000,1,60,'Hộp quà tết cao cấp kết hợp bánh và kẹo',NULL,'DANG_KINH_DOANH');
/*!40000 ALTER TABLE `mat_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nguyen_vat_lieu`
--

DROP TABLE IF EXISTS `nguyen_vat_lieu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nguyen_vat_lieu` (
  `maSKU` varchar(30) NOT NULL,
  `tonToiThieu` decimal(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`maSKU`),
  CONSTRAINT `fk_nvl_mathang` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nguyen_vat_lieu`
--

LOCK TABLES `nguyen_vat_lieu` WRITE;
/*!40000 ALTER TABLE `nguyen_vat_lieu` DISABLE KEYS */;
INSERT INTO `nguyen_vat_lieu` VALUES ('BB001',100000.000),('BB002',50000.000),('BB003',30000.000),('BB004',50000.000),('BB005',40000.000),('BB006',80000.000),('BB007',1000.000),('NVL001',50000.000),('NVL002',40000.000),('NVL003',60000.000),('NVL004',20000.000),('NVL005',30000.000),('NVL006',25000.000),('NVL007',15000.000),('NVL008',10000.000),('NVL009',10000.000),('NVL010',12000.000),('NVL011',2000.000),('NVL012',10000.000),('NVL013',1500.000),('NVL014',5000.000),('NVL015',20000.000),('NVL016',3000.000),('NVL017',5000.000),('NVL018',1000.000);
/*!40000 ALTER TABLE `nguyen_vat_lieu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nha_cung_cap`
--

DROP TABLE IF EXISTS `nha_cung_cap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nha_cung_cap` (
  `maNCC` varchar(20) NOT NULL,
  `tenNCC` varchar(200) NOT NULL,
  `diaChi` varchar(255) DEFAULT NULL,
  `soDienThoai` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGUNG_HOP_TAC') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maNCC`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nha_cung_cap`
--

LOCK TABLES `nha_cung_cap` WRITE;
/*!40000 ALTER TABLE `nha_cung_cap` DISABLE KEYS */;
INSERT INTO `nha_cung_cap` VALUES ('NCC0001','Công ty Bột mì An Phát','KCN Tân Bình, TP.HCM','02838112233','anphat@flour.vn','HOAT_DONG'),('NCC0002','Công ty Đường Biên Hòa Thành Công','KCN Biên Hòa 1, Đồng Nai','02513889900','thanhcong@sugar.vn','HOAT_DONG'),('NCC0003','Công ty Bơ sữa New Zealand Anchor','Quận 1, TP.HCM','02839100112','anchor@dairy.nz','HOAT_DONG'),('NCC0004','Tập đoàn Cacao & Phụ gia Puratos','KCN VSIP 1, Bình Dương','02743778899','puratos@ingredients.vn','HOAT_DONG'),('NCC0005','Công ty Bao bì Màng phức hợp Á Châu','KCN Đức Hòa, Long An','02723899123','achau@pack.vn','HOAT_DONG'),('NCC0006','Nhà máy Hộp thiếc VinaCan Hải Phòng','Hải An, Hải Phòng','02253778899','vinacan@tinbox.vn','HOAT_DONG'),('NCC0007','Công ty Thùng carton Tân Long','Bình Tân, TP.HCM','02837556677','tanlong@carton.vn','HOAT_DONG'),('NCC0008','Công ty Nông sản Dừa Bến Tre','Châu Thành, Bến Tre','02753887766','bentre@coconut.vn','HOAT_DONG');
/*!40000 ALTER TABLE `nha_cung_cap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhan_vien`
--

DROP TABLE IF EXISTS `nhan_vien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nhan_vien` (
  `maNhanVien` varchar(20) NOT NULL,
  `hoTen` varchar(100) NOT NULL,
  `chucDanh` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `soDienThoai` varchar(20) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','NGHI_VIEC') NOT NULL DEFAULT 'HOAT_DONG',
  `maBoPhan` varchar(20) NOT NULL,
  PRIMARY KEY (`maNhanVien`),
  KEY `idx_nv_bophan` (`maBoPhan`),
  CONSTRAINT `fk_nv_bophan` FOREIGN KEY (`maBoPhan`) REFERENCES `bo_phan` (`maBoPhan`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhan_vien`
--

LOCK TABLES `nhan_vien` WRITE;
/*!40000 ALTER TABLE `nhan_vien` DISABLE KEYS */;
INSERT INTO `nhan_vien` VALUES ('NV000','Quản Trị Viên','Kỹ sư hệ thống IT','admin@marvelsweet.vn','0901000000','HOAT_DONG','BP_IT'),('NV0001','Nguyễn Văn Kho 1','Nhân viên bốc xếp kho','nvk1@marvelsweet.vn','0901000011','HOAT_DONG','BP_KHO'),('NV0002','Trần Văn Kho 2','Nhân viên xe nâng','nvk2@marvelsweet.vn','0901000012','HOAT_DONG','BP_KHO'),('NV0003','Lê Thị Kiểm Đếm','Nhân viên kiểm đếm','nvk3@marvelsweet.vn','0901000013','HOAT_DONG','BP_KHO'),('NV001','Lê Kế Hoạch','Chuyên viên lập kế hoạch','kehoach@marvelsweet.vn','0901000001','HOAT_DONG','BP_LKH'),('NV002','Quách Quản Kho','Quản lý kho trưởng','quankho@marvelsweet.vn','0901000002','HOAT_DONG','BP_KHO'),('NV003','Ngô Đình Trí','Nhân viên vận hành kho','dinh.tri@marvelsweet.vn','0901000003','HOAT_DONG','BP_KHO'),('NV004','Mai Kiểm Phẩm','Chuyên viên kiểm định QC','qc@marvelsweet.vn','0901000004','HOAT_DONG','BP_KCS'),('NV005','Trần Giám Đốc','Giám đốc điều hành','giamdoc@marvelsweet.vn','0901000005','HOAT_DONG','BP_BGD');
/*!40000 ALTER TABLE `nhan_vien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhat_ky_he_thong`
--

DROP TABLE IF EXISTS `nhat_ky_he_thong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nhat_ky_he_thong` (
  `maNhatKy` bigint(20) NOT NULL AUTO_INCREMENT,
  `maTaiKhoan` varchar(20) DEFAULT NULL,
  `chucNang` varchar(100) NOT NULL,
  `hanhDong` varchar(50) NOT NULL,
  `noiDungThayDoi` text DEFAULT NULL,
  `giaTriCu` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`giaTriCu`)),
  `giaTriMoi` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`giaTriMoi`)),
  `thoiGianThucHien` datetime NOT NULL DEFAULT current_timestamp(),
  `diaChiIP` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`maNhatKy`),
  KEY `idx_nk_taikhoan` (`maTaiKhoan`),
  KEY `idx_nk_thoigian` (`thoiGianThucHien`),
  CONSTRAINT `fk_nk_taikhoan` FOREIGN KEY (`maTaiKhoan`) REFERENCES `tai_khoan_nguoi_dung` (`maTaiKhoan`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=439 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhat_ky_he_thong`
--

LOCK TABLES `nhat_ky_he_thong` WRITE;
/*!40000 ALTER TABLE `nhat_ky_he_thong` DISABLE KEYS */;
INSERT INTO `nhat_ky_he_thong` VALUES (1,'TK000','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qtv01',NULL,NULL,'2026-11-22 22:25:18','::1'),(2,'TK000','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qtv01',NULL,NULL,'2026-11-22 22:27:50','::1'),(3,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-11-22 22:27:57','::1'),(4,'TK000','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-22 22:28:27','::1'),(5,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-22 22:28:58','::1'),(6,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-22 22:29:07','::1'),(7,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-22 22:33:01','::1'),(8,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-22 22:33:45','::1'),(9,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-22 22:33:53','::1'),(10,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-22 22:51:41','::1'),(11,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-11-23 13:59:04','::1'),(12,'TK000','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 13:59:17','::1'),(13,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 13:59:25','::1'),(14,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:03:28','::1'),(15,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-11-23 14:03:31','::1'),(16,'TK000','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:03:47','::1'),(17,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 14:03:51','::1'),(18,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:04:24','::1'),(19,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-11-23 14:04:32','::1'),(20,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:04:40','::1'),(21,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 14:04:46','::1'),(22,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 14:30:42','::1'),(23,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 14:30:43','::1'),(24,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:30:47','::1'),(25,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 14:30:53','::1'),(26,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:31:28','::1'),(27,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 14:32:49','::1'),(28,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:34:00','::1'),(29,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 14:34:05','::1'),(30,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:36:28','::1'),(31,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 14:36:38','::1'),(32,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 14:36:44','::1'),(33,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 14:36:50','::1'),(34,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 15:01:07','::1'),(35,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 15:01:09','::1'),(36,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 15:02:46','::1'),(37,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 15:02:50','::1'),(38,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 15:03:52','::1'),(39,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 15:03:53','::1'),(40,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 15:03:58','::1'),(41,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 15:04:01','::1'),(42,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 15:12:44','::1'),(43,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 15:12:53','::1'),(44,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 15:13:10','::1'),(45,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 15:13:18','::1'),(46,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 15:13:30','::1'),(47,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 15:20:07','::1'),(48,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 16:20:40','::1'),(49,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 16:20:45','::1'),(50,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:21:19','::1'),(51,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 16:21:30','::1'),(52,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:22:27','::1'),(53,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-11-23 16:22:37','::1'),(54,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:23:01','::1'),(55,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-11-23 16:23:06','::1'),(56,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:23:16','::1'),(57,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 16:23:20','::1'),(58,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:24:04','::1'),(59,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 16:24:10','::1'),(60,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:24:19','::1'),(61,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 16:24:23','::1'),(62,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:24:33','::1'),(63,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-11-23 16:24:51','::1'),(64,'TK000','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:24:56','::1'),(65,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 16:25:00','::1'),(66,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:25:30','::1'),(67,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 16:25:35','::1'),(68,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:25:47','::1'),(69,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-11-23 16:25:57','::1'),(70,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:26:16','::1'),(71,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 16:26:35','::1'),(72,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:26:46','::1'),(73,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 16:26:52','::1'),(74,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:26:57','::1'),(75,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 16:27:00','::1'),(76,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:27:18','::1'),(77,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-11-23 16:27:27','::1'),(78,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:27:40','::1'),(79,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 16:28:17','::1'),(80,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:28:28','::1'),(81,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 16:28:45','::1'),(82,'TK001','lenh-san-xuat','PHAT_LENH','Tạo lệnh sản xuất LSX-2611-0001 cho kế hoạch KHSX001 trạng thái DA_PHAT.',NULL,'{\"maKeHoach\":\"KHSX001\",\"maXuong\":\"XSX001\",\"ngayBatDau\":\"2026-11-23\",\"ngayHoanThanh\":\"2026-11-26\",\"ghiChu\":\"\",\"items\":[{\"maSKU\":\"SP001\",\"soLuongGiao\":10}]}','2026-11-23 16:35:17','::1'),(83,'TK001','lenh-san-xuat','PHAT_LENH','Tạo lệnh sản xuất LSX-2611-0002 cho kế hoạch KHSX003 trạng thái DA_PHAT.',NULL,'{\"maKeHoach\":\"KHSX003\",\"maXuong\":\"XSX003\",\"ngayBatDau\":\"2026-11-23\",\"ngayHoanThanh\":\"2026-11-26\",\"ghiChu\":\"\",\"items\":[{\"maSKU\":\"SP003\",\"soLuongGiao\":30000}]}','2026-11-23 16:35:37','::1'),(84,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:35:45','::1'),(85,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 16:35:48','::1'),(86,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:36:12','::1'),(87,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 16:36:20','::1'),(88,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:36:37','::1'),(89,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 16:36:44','::1'),(90,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:36:57','::1'),(91,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-11-23 16:38:46','::1'),(92,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:39:03','::1'),(93,'TK006','Xác thực','DANG_NHAP_THAT_BAI','Thử đăng nhập vào tài khoản đã bị khóa: khoa01',NULL,NULL,'2026-11-23 16:39:10','::1'),(94,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-11-23 16:39:13','::1'),(95,'TK000','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 16:39:37','::1'),(96,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 19:38:44','::1'),(97,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 19:49:28','::1'),(98,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 19:49:32','::1'),(99,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 19:49:47','::1'),(100,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 19:49:52','::1'),(101,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 19:49:53','::1'),(102,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 19:49:57','::1'),(103,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 20:56:57','::1'),(104,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 20:57:01','::1'),(105,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 20:57:05','::1'),(106,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 20:57:09','::1'),(107,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 21:41:41','::1'),(108,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 21:41:45','::1'),(109,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 22:06:35','::1'),(110,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 22:06:38','::1'),(111,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 22:21:54','::1'),(112,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 22:21:59','::1'),(113,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 22:51:26','::1'),(114,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 22:52:45','::1'),(115,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 23:10:43','::1'),(116,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-23 23:10:44','::1'),(117,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:10:47','::1'),(118,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 23:10:51','::1'),(119,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:11:05','::1'),(120,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 23:11:08','::1'),(121,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:11:58','::1'),(122,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 23:12:02','::1'),(123,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:12:12','::1'),(124,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 23:12:34','::1'),(125,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-11-23 23:36:39','::1'),(126,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 23:36:43','::1'),(127,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:36:51','::1'),(128,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 23:36:54','::1'),(129,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:37:21','::1'),(130,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 23:37:25','::1'),(131,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:39:13','::1'),(132,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-23 23:39:16','::1'),(133,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:39:33','::1'),(134,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-23 23:39:37','::1'),(135,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-23 23:42:18','::1'),(136,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-23 23:42:22','::1'),(137,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:00:34','::1'),(138,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:00:41','::1'),(139,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:01:25','::1'),(140,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-11-24 00:01:28','::1'),(141,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:01:40','::1'),(142,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:01:43','::1'),(143,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:02:34','::1'),(144,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:02:37','::1'),(145,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:07:17','::1'),(146,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:07:21','::1'),(147,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:11:46','::1'),(148,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:11:51','::1'),(149,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:12:57','::1'),(150,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:13:00','::1'),(151,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:14:01','::1'),(152,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:14:04','::1'),(153,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:14:31','::1'),(154,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-24 00:14:34','::1'),(155,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:15:33','::1'),(156,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:15:58','::1'),(157,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:32:05','::1'),(158,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:32:08','::1'),(159,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:32:22','::1'),(160,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:32:26','::1'),(161,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:33:15','::1'),(162,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:33:18','::1'),(163,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:33:57','::1'),(164,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-11-24 00:34:00','::1'),(165,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:35:18','::1'),(166,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:35:22','::1'),(167,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:37:21','::1'),(168,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:37:23','::1'),(169,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:45:14','::1'),(170,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 00:50:37','::1'),(171,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 00:57:32','::1'),(172,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 00:57:35','::1'),(173,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:02:47','::1'),(174,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 01:02:50','::1'),(175,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:11:08','::1'),(176,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 01:11:11','::1'),(177,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:14:44','::1'),(178,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 01:14:47','::1'),(179,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:23:30','::1'),(180,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 01:23:34','::1'),(181,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:25:58','::1'),(182,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 01:26:04','::1'),(183,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:26:25','::1'),(184,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 01:26:28','::1'),(185,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:27:18','::1'),(186,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 01:35:28','::1'),(187,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:49:02','::1'),(188,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-11-24 01:52:59','::1'),(189,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-11-24 01:53:12','::1'),(190,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-11-24 01:53:15','::1'),(195,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-03 23:19:20','192.168.3.17'),(196,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-03 23:19:23','192.168.3.17'),(205,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 00:07:05','192.168.3.17'),(206,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 00:07:08','192.168.3.17'),(207,'TK005','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 14:56:00','192.168.3.17'),(208,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-04 14:56:07','192.168.3.17'),(209,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0001 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH20261201\",\"DH20261202\"],\"items\":{\"SP001\":{\"maSKU\":\"SP001\",\"maXuong\":\"XSX001\",\"soLuongSanXuat\":500,\"allocations\":[{\"idChiTietDonHang\":6,\"soLuongPhanBo\":300},{\"idChiTietDonHang\":7,\"soLuongPhanBo\":200}]},\"SP002\":{\"maSKU\":\"SP002\",\"maXuong\":\"XSX002\",\"soLuongSanXuat\":250,\"allocations\":[{\"idChiTietDonHang\":8,\"soLuongPhanBo\":250}]}},\"materials\":{\"BB002\":500,\"BB006\":500,\"NVL001\":125,\"NVL003\":80,\"NVL005\":60,\"NVL006\":20,\"NVL011\":1,\"BB001\":250,\"NVL008\":12.5,\"NVL013\":0.75,\"NVL015\":15}}','2026-12-04 14:57:10','192.168.3.17'),(236,'TK005','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 15:54:00','192.168.3.17'),(237,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 15:54:02','192.168.3.17'),(238,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 15:54:13','192.168.3.17'),(239,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 15:54:16','192.168.3.17'),(240,'TK001','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 15:54:46','192.168.3.17'),(241,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-04 15:54:51','192.168.3.17'),(242,'TK005','ke-hoach-san-xuat','TU_CHOI','Ban Giám Đốc từ chối kế hoạch sản xuất KHSX-2612-0001: test từ chối 1','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"TU_CHOI\",\"nguoiDuyet\":\"NV005\",\"lyDoTuChoi\":\"test từ chối 1\"}','2026-12-04 15:55:11','192.168.3.17'),(243,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0002 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH20261201\",\"DH20261202\"],\"items\":{\"SP001\":{\"maSKU\":\"SP001\",\"maXuong\":\"XSX001\",\"soLuongSanXuat\":500,\"allocations\":[{\"idChiTietDonHang\":6,\"soLuongPhanBo\":300},{\"idChiTietDonHang\":7,\"soLuongPhanBo\":200}]},\"SP002\":{\"maSKU\":\"SP002\",\"maXuong\":\"XSX002\",\"soLuongSanXuat\":250,\"allocations\":[{\"idChiTietDonHang\":8,\"soLuongPhanBo\":250}]}},\"materials\":{\"BB002\":500,\"BB006\":500,\"NVL001\":125,\"NVL003\":80,\"NVL005\":60,\"NVL006\":20,\"NVL011\":1,\"BB001\":250,\"NVL008\":12.5,\"NVL013\":0.75,\"NVL015\":15}}','2026-12-04 15:55:43','192.168.3.17'),(244,'TK005','ke-hoach-san-xuat','TU_CHOI','Ban Giám Đốc từ chối kế hoạch sản xuất KHSX-2612-0002: k có tên xưởng','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"TU_CHOI\",\"nguoiDuyet\":\"NV005\",\"lyDoTuChoi\":\"k có tên xưởng\"}','2026-12-04 15:56:49','192.168.3.17'),(245,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0003 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH20261201\",\"DH20261202\"],\"items\":{\"SP001\":{\"maSKU\":\"SP001\",\"maXuong\":\"XSX001\",\"soLuongSanXuat\":500,\"allocations\":[{\"idChiTietDonHang\":6,\"soLuongPhanBo\":300},{\"idChiTietDonHang\":7,\"soLuongPhanBo\":200}]},\"SP002\":{\"maSKU\":\"SP002\",\"maXuong\":\"XSX002\",\"soLuongSanXuat\":250,\"allocations\":[{\"idChiTietDonHang\":8,\"soLuongPhanBo\":250}]}},\"materials\":{\"BB002\":500,\"BB006\":500,\"NVL001\":125,\"NVL003\":80,\"NVL005\":60,\"NVL006\":20,\"NVL011\":1,\"BB001\":250,\"NVL008\":12.5,\"NVL013\":0.75,\"NVL015\":15}}','2026-12-04 16:04:48','192.168.3.17'),(246,'TK005','ke-hoach-san-xuat','PHE_DUYET','Ban Giám Đốc phê duyệt kế hoạch sản xuất KHSX-2612-0003.','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"DA_DUYET\",\"nguoiDuyet\":\"NV005\"}','2026-12-04 16:05:26','192.168.3.17'),(247,'TK005','ke-hoach-san-xuat','PHE_DUYET','Ban Giám Đốc phê duyệt kế hoạch sản xuất KHSX004.','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"DA_DUYET\",\"nguoiDuyet\":\"NV005\"}','2026-12-04 16:09:10','192.168.3.17'),(248,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0004 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH20261204\"],\"items\":{\"SP003\":{\"maSKU\":\"SP003\",\"maXuong\":\"XSX003\",\"soLuongSanXuat\":300,\"allocations\":[{\"idChiTietDonHang\":10,\"soLuongPhanBo\":300}]},\"SP004\":{\"maSKU\":\"SP004\",\"maXuong\":\"XSX004\",\"soLuongSanXuat\":200,\"allocations\":[{\"idChiTietDonHang\":11,\"soLuongPhanBo\":200}]}},\"materials\":{\"BB005\":300,\"NVL002\":45,\"NVL003\":24,\"NVL005\":22,\"NVL007\":27,\"NVL004\":8,\"NVL009\":14.000000000000002,\"NVL014\":8}}','2026-12-04 16:13:46','192.168.3.17'),(249,'TK005','ke-hoach-san-xuat','TU_CHOI','Ban Giám Đốc từ chối kế hoạch sản xuất KHSX-2612-0004: aaa','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"TU_CHOI\",\"nguoiDuyet\":\"NV005\",\"lyDoTuChoi\":\"aaa\"}','2026-12-04 16:14:08','192.168.3.17'),(250,'TK001','de-nghi-mua','LAP_DE_NGHI_MUA_NVL','Lập đề nghị mua NVL DNM-20261204-0001 với tổng tiền dự kiến 37,500 đ',NULL,'{\"maDeNghi\":\"DNM-20261204-0001\",\"maKeHoach\":null,\"soMatHang\":2,\"tongTienDuKien\":37500}','2026-12-04 16:51:10','192.168.3.17'),(251,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0005 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH20261203\",\"DH20261205\"],\"items\":{\"SP001\":{\"maSKU\":\"SP001\",\"maXuong\":\"XSX001\",\"soLuongSanXuat\":180,\"allocations\":[{\"idChiTietDonHang\":9,\"soLuongPhanBo\":180}]},\"SP005\":{\"maSKU\":\"SP005\",\"maXuong\":\"XSX005\",\"soLuongSanXuat\":400,\"allocations\":[{\"idChiTietDonHang\":12,\"soLuongPhanBo\":400}]}},\"materials\":{\"BB002\":180,\"BB006\":180,\"NVL001\":45,\"NVL003\":50,\"NVL005\":21.599999999999998,\"NVL006\":27.2,\"NVL011\":0.36,\"BB004\":400,\"NVL010\":60,\"NVL017\":8}}','2026-12-04 17:01:07','192.168.3.17'),(252,'TK005','ke-hoach-san-xuat','PHE_DUYET','Ban Giám Đốc phê duyệt kế hoạch sản xuất KHSX-2612-0005.','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"DA_DUYET\",\"nguoiDuyet\":\"NV005\"}','2026-12-04 17:02:04','192.168.3.17'),(253,'TK001','lenh-san-xuat','PHAT_LENH','Tạo lệnh sản xuất LSX-2612-0001 cho xưởng XSX001 (KHSX-2612-0003, KHSX-2612-0005) trạng thái DA_PHAT.',NULL,'{\"maLenhSX\":\"LSX-2612-0001\",\"maXuong\":\"XSX001\",\"maSKU\":\"SP001\",\"soLuong\":600,\"khsx\":[\"KHSX-2612-0003\",\"KHSX-2612-0005\"],\"truLui\":[{\"maKeHoach\":\"KHSX-2612-0003\",\"soLuong\":500},{\"maKeHoach\":\"KHSX-2612-0005\",\"soLuong\":100}]}','2026-12-04 17:03:07','192.168.3.17'),(254,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 17:04:15','192.168.3.17'),(255,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 17:06:22','192.168.3.17'),(256,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 17:06:58','192.168.3.17'),(257,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-04 17:07:03','192.168.3.17'),(258,'TK000','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 17:07:06','192.168.3.17'),(259,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 17:07:12','192.168.3.17'),(267,'TK005','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 17:31:31','192.168.3.17'),(268,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 17:31:36','192.168.3.17'),(269,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 18:17:09','192.168.3.17'),(270,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 18:17:12','192.168.3.17'),(271,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 18:20:34','192.168.3.17'),(272,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 18:20:37','192.168.3.17'),(273,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 18:31:39','192.168.3.17'),(274,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 18:31:43','192.168.3.17'),(275,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 18:54:34','192.168.3.17'),(276,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 18:55:23','192.168.3.17'),(277,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 18:55:29','192.168.3.17'),(278,'TK004','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 19:14:09','192.168.3.17'),(279,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 19:14:13','192.168.3.17'),(280,'TK004','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 19:31:27','192.168.3.17'),(281,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 19:31:32','192.168.3.17'),(282,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 19:34:52','192.168.3.17'),(283,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-04 19:34:56','192.168.3.17'),(284,'TK003','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 19:36:06','192.168.3.17'),(285,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 19:36:10','192.168.3.17'),(286,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 19:38:59','192.168.3.17'),(287,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 19:39:03','192.168.3.17'),(288,'TK004','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 20:04:17','192.168.3.17'),(289,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 20:04:22','192.168.3.17'),(290,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 20:07:49','192.168.3.17'),(291,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 20:07:52','192.168.3.17'),(292,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 20:25:18','192.168.3.17'),(293,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 20:25:20','192.168.3.17'),(294,'TK001','lenh-san-xuat','PHAT_LENH','Tạo lệnh sản xuất LSX-2612-0002 cho xưởng XSX001 (KHSX001) trạng thái DA_PHAT.',NULL,'{\"maLenhSX\":\"LSX-2612-0002\",\"maXuong\":\"XSX001\",\"maSKU\":\"SP001\",\"soLuong\":10,\"khsx\":[\"KHSX001\"],\"truLui\":[{\"maKeHoach\":\"KHSX001\",\"soLuong\":10}]}','2026-12-04 20:28:37','192.168.3.17'),(295,'TK004','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 20:40:34','192.168.3.17'),(296,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 20:40:38','192.168.3.17'),(297,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 20:47:01','192.168.3.17'),(298,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 20:47:05','192.168.3.17'),(299,'TK004','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 21:01:07','192.168.3.17'),(300,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 21:01:11','192.168.3.17'),(301,'TK004','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 22:31:04','192.168.3.17'),(302,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 22:31:08','192.168.3.17'),(303,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 22:34:47','192.168.3.17'),(304,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 22:34:51','192.168.3.17'),(305,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 22:51:22','192.168.3.17'),(306,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-04 22:51:30','192.168.3.17'),(307,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 23:02:49','192.168.3.17'),(308,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-04 23:02:55','192.168.3.17'),(309,'TK002','phieu-xuat','TAO_MOI','Lập phiếu xuất kho PXK-2612-0001',NULL,'{\"maPhieuXuat\":\"PXK-2612-0001\"}','2026-12-04 23:15:31','192.168.3.17'),(310,'TK002','phieu-xuat','TAO_MOI','Lập phiếu xuất kho PXK-2612-0002',NULL,'{\"maPhieuXuat\":\"PXK-2612-0002\"}','2026-12-04 23:16:15','192.168.3.17'),(311,'TK002','phieu-xuat','TAO_MOI','Lập phiếu xuất kho PXK-2612-0003',NULL,'{\"maPhieuXuat\":\"PXK-2612-0003\"}','2026-12-04 23:16:39','192.168.3.17'),(312,'TK003','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 23:17:03','192.168.3.17'),(313,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-04 23:17:06','192.168.3.17'),(314,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-04 23:19:15','192.168.3.17'),(315,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-04 23:19:19','192.168.3.17'),(316,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0006 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH-2612-0005\",\"DH-2612-0007\"],\"items\":{\"SP001\":{\"maSKU\":\"SP001\",\"maXuong\":\"XSX001\",\"soLuongSanXuat\":200,\"allocations\":[{\"idChiTietDonHang\":17,\"soLuongPhanBo\":200}]},\"SP002\":{\"maSKU\":\"SP002\",\"maXuong\":\"XSX002\",\"soLuongSanXuat\":700,\"allocations\":[{\"idChiTietDonHang\":18,\"soLuongPhanBo\":400},{\"idChiTietDonHang\":22,\"soLuongPhanBo\":300}]},\"SP004\":{\"maSKU\":\"SP004\",\"maXuong\":\"XSX004\",\"soLuongSanXuat\":100,\"allocations\":[{\"idChiTietDonHang\":23,\"soLuongPhanBo\":100}]}},\"materials\":{\"BB002\":200,\"BB006\":200,\"NVL001\":50,\"NVL003\":104,\"NVL005\":29,\"NVL006\":8,\"NVL011\":0.4,\"BB001\":700,\"NVL008\":35,\"NVL013\":2.1,\"NVL015\":42,\"NVL004\":4,\"NVL009\":7.000000000000001,\"NVL014\":4}}','2026-12-04 23:31:15','192.168.3.17'),(317,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-04 23:31:26','192.168.3.17'),(318,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-04 23:31:30','192.168.3.17'),(319,'TK005','ke-hoach-san-xuat','TU_CHOI','Ban Giám Đốc từ chối kế hoạch sản xuất KHSX-2612-0006: trễ','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"TU_CHOI\",\"nguoiDuyet\":\"NV005\",\"lyDoTuChoi\":\"trễ\"}','2026-12-04 23:32:03','192.168.3.17'),(320,'TK001','ke-hoach-san-xuat','TAO_MOI','Tạo kế hoạch sản xuất KHSX-2612-0007 từ các đơn hàng được chọn.',NULL,'{\"orders\":[\"DH-2612-0005\",\"DH-2612-0007\"],\"items\":{\"SP001\":{\"maSKU\":\"SP001\",\"maXuong\":\"XSX001\",\"soLuongSanXuat\":200,\"allocations\":[{\"idChiTietDonHang\":17,\"soLuongPhanBo\":200}]},\"SP002\":{\"maSKU\":\"SP002\",\"maXuong\":\"XSX002\",\"soLuongSanXuat\":700,\"allocations\":[{\"idChiTietDonHang\":18,\"soLuongPhanBo\":400},{\"idChiTietDonHang\":22,\"soLuongPhanBo\":300}]},\"SP004\":{\"maSKU\":\"SP004\",\"maXuong\":\"XSX004\",\"soLuongSanXuat\":100,\"allocations\":[{\"idChiTietDonHang\":23,\"soLuongPhanBo\":100}]}},\"materials\":{\"BB002\":200,\"BB006\":200,\"NVL001\":50,\"NVL003\":104,\"NVL005\":29,\"NVL006\":8,\"NVL011\":0.4,\"BB001\":700,\"NVL008\":35,\"NVL013\":2.1,\"NVL015\":42,\"NVL004\":4,\"NVL009\":7.000000000000001,\"NVL014\":4}}','2026-12-04 23:32:32','192.168.3.17'),(321,'TK005','ke-hoach-san-xuat','PHE_DUYET','Ban Giám Đốc phê duyệt kế hoạch sản xuất KHSX-2612-0007.','{\"trangThai\":\"CHO_DUYET\"}','{\"trangThai\":\"DA_DUYET\",\"nguoiDuyet\":\"NV005\"}','2026-12-04 23:32:55','192.168.3.17'),(322,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-05 00:14:57','192.168.3.17'),(323,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 00:15:02','192.168.3.17'),(324,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-05 00:27:31','192.168.3.17'),(325,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 00:27:36','192.168.3.17'),(326,'TK005','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-05 00:32:33','192.168.3.17'),(327,NULL,'kiem-ke','TAO_BIEN_BAN','Tạo biên bản kiểm kê BBKK-2612-012 tại kho K_TP02.',NULL,NULL,'2026-12-05 00:34:27','127.0.0.1'),(328,NULL,'kiem-ke','XOA_BIEN_BAN','Xóa biên bản kiểm kê chưa chốt BBKK-2612-012.',NULL,NULL,'2026-12-05 00:34:27','127.0.0.1'),(329,'TK002','kiem-ke','TAO_BIEN_BAN','Tạo biên bản kiểm kê BBKK-2612-012 tại kho K_NVL01.',NULL,NULL,'2026-12-05 00:39:07','192.168.3.17'),(330,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 00:40:00','192.168.3.17'),(331,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 00:40:04','192.168.3.17'),(332,'TK001','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-05 00:50:34','192.168.3.17'),(333,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 00:50:38','192.168.3.17'),(334,'TK002','kiem-ke','TAO_BIEN_BAN','Tạo biên bản kiểm kê BBKK-2612-013 tại kho K_NVL01.',NULL,NULL,'2026-12-05 01:01:37','192.168.3.17'),(335,'TK005','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:24:09','192.168.3.17'),(336,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:24:14','192.168.3.17'),(337,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:31:16','192.168.3.17'),(338,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:31:19','192.168.3.17'),(339,'TK004','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:31:39','192.168.3.17'),(340,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:37:24','192.168.3.17'),(341,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:44:32','127.0.0.1'),(342,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:44:32','127.0.0.1'),(343,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:44:32','127.0.0.1'),(344,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:44:33','127.0.0.1'),(345,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:44:33','127.0.0.1'),(346,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:44:34','127.0.0.1'),(347,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:45:05','127.0.0.1'),(348,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:45:05','127.0.0.1'),(349,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:45:06','127.0.0.1'),(350,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:45:06','127.0.0.1'),(351,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:45:06','127.0.0.1'),(352,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:45:07','127.0.0.1'),(353,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:46:39','127.0.0.1'),(354,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:46:40','127.0.0.1'),(355,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:46:40','127.0.0.1'),(356,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:46:41','127.0.0.1'),(357,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:46:43','127.0.0.1'),(358,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:46:44','127.0.0.1'),(359,'TK002','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qlk01',NULL,NULL,'2026-12-05 01:48:14','127.0.0.1'),(360,'TK006','Xác thực','DANG_NHAP_THAT_BAI','Thử đăng nhập vào tài khoản đã bị khóa: khoa01',NULL,NULL,'2026-12-05 01:48:14','127.0.0.1'),(361,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:48:14','127.0.0.1'),(362,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:48:15','127.0.0.1'),(363,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:48:15','127.0.0.1'),(364,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:48:15','127.0.0.1'),(365,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:48:16','127.0.0.1'),(366,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:48:17','127.0.0.1'),(367,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:48:17','127.0.0.1'),(368,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:48:17','127.0.0.1'),(371,'TK002','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qlk01',NULL,NULL,'2026-12-05 01:48:40','127.0.0.1'),(372,'TK006','Xác thực','DANG_NHAP_THAT_BAI','Thử đăng nhập vào tài khoản đã bị khóa: khoa01',NULL,NULL,'2026-12-05 01:48:40','127.0.0.1'),(373,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:48:41','127.0.0.1'),(374,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:48:41','127.0.0.1'),(375,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:48:41','127.0.0.1'),(376,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:48:42','127.0.0.1'),(377,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:48:42','127.0.0.1'),(378,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:48:42','127.0.0.1'),(379,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:48:43','127.0.0.1'),(380,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:48:43','127.0.0.1'),(383,'TK002','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qlk01',NULL,NULL,'2026-12-05 01:49:08','127.0.0.1'),(384,'TK006','Xác thực','DANG_NHAP_THAT_BAI','Thử đăng nhập vào tài khoản đã bị khóa: khoa01',NULL,NULL,'2026-12-05 01:49:08','127.0.0.1'),(385,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:49:09','127.0.0.1'),(386,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:49:09','127.0.0.1'),(387,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:49:09','127.0.0.1'),(388,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:49:09','127.0.0.1'),(389,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:49:10','127.0.0.1'),(390,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:49:10','127.0.0.1'),(391,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:49:11','127.0.0.1'),(392,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:49:11','127.0.0.1'),(395,'TK002','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qlk01',NULL,NULL,'2026-12-05 01:49:26','127.0.0.1'),(396,'TK006','Xác thực','DANG_NHAP_THAT_BAI','Thử đăng nhập vào tài khoản đã bị khóa: khoa01',NULL,NULL,'2026-12-05 01:49:26','127.0.0.1'),(397,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:49:26','127.0.0.1'),(398,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:49:27','127.0.0.1'),(399,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:49:27','127.0.0.1'),(400,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:49:27','127.0.0.1'),(401,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:49:27','127.0.0.1'),(402,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:49:28','127.0.0.1'),(403,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:49:28','127.0.0.1'),(404,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:49:28','127.0.0.1'),(407,'TK002','Xác thực','DANG_NHAP_THAT_BAI','Nhập sai mật khẩu cho tài khoản: qlk01',NULL,NULL,'2026-12-05 01:50:01','127.0.0.1'),(408,'TK006','Xác thực','DANG_NHAP_THAT_BAI','Thử đăng nhập vào tài khoản đã bị khóa: khoa01',NULL,NULL,'2026-12-05 01:50:01','127.0.0.1'),(409,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:50:02','127.0.0.1'),(410,'TK002','Xác thực','DANG_XUAT','Đăng xuất khỏi hệ thống',NULL,NULL,'2026-12-05 01:50:02','127.0.0.1'),(411,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 01:50:03','127.0.0.1'),(412,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 01:50:03','127.0.0.1'),(413,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 01:50:03','127.0.0.1'),(414,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 01:50:03','127.0.0.1'),(415,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 01:50:04','127.0.0.1'),(416,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 01:50:04','127.0.0.1'),(421,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-05 02:25:34','192.168.3.17'),(422,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:25:37','192.168.3.17'),(423,'TK000','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QTV',NULL,NULL,'2026-12-05 02:29:52','127.0.0.1'),(424,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 02:29:52','127.0.0.1'),(425,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 02:29:53','127.0.0.1'),(426,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:29:53','127.0.0.1'),(427,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 02:29:53','127.0.0.1'),(428,'TK004','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QC',NULL,NULL,'2026-12-05 02:29:53','127.0.0.1'),(429,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:31:51','127.0.0.1'),(430,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:31:59','127.0.0.1'),(431,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:32:06','127.0.0.1'),(432,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 02:35:45','127.0.0.1'),(433,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:44:53','127.0.0.1'),(434,'TK002','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò QLK',NULL,NULL,'2026-12-05 02:45:50','127.0.0.1'),(435,'TK002','Xác thực','HET_PHIEN','Hết phiên làm việc do không thao tác sau 15 phút',NULL,NULL,'2026-12-05 02:45:57','192.168.3.17'),(436,'TK001','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò LKH',NULL,NULL,'2026-12-05 02:46:47','127.0.0.1'),(437,'TK003','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò NVK',NULL,NULL,'2026-12-05 02:46:57','127.0.0.1'),(438,'TK005','Xác thực','DANG_NHAP_THANH_CONG','Đăng nhập hệ thống thành công với vai trò BGD',NULL,NULL,'2026-12-05 02:47:04','127.0.0.1');
/*!40000 ALTER TABLE `nhat_ky_he_thong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhu_cau_nvl`
--

DROP TABLE IF EXISTS `nhu_cau_nvl`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nhu_cau_nvl` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maKeHoach` varchar(30) NOT NULL,
  `maNVL` varchar(30) NOT NULL,
  `soLuongCan` decimal(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ncnvl_kehoach_nvl` (`maKeHoach`,`maNVL`),
  KEY `idx_ncnvl_nvl` (`maNVL`),
  CONSTRAINT `fk_ncnvl_kehoach` FOREIGN KEY (`maKeHoach`) REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ncnvl_nvl` FOREIGN KEY (`maNVL`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=120 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhu_cau_nvl`
--

LOCK TABLES `nhu_cau_nvl` WRITE;
/*!40000 ALTER TABLE `nhu_cau_nvl` DISABLE KEYS */;
INSERT INTO `nhu_cau_nvl` VALUES (1,'KHSX001','NVL001',12500.000),(2,'KHSX001','NVL005',6000.000),(3,'KHSX001','NVL003',5000.000),(4,'KHSX001','NVL006',2000.000),(5,'KHSX001','BB002',50000.000),(20,'KHSX-2612-0001','BB002',500.000),(21,'KHSX-2612-0001','BB006',500.000),(22,'KHSX-2612-0001','NVL001',125.000),(23,'KHSX-2612-0001','NVL003',80.000),(24,'KHSX-2612-0001','NVL005',60.000),(25,'KHSX-2612-0001','NVL006',20.000),(26,'KHSX-2612-0001','NVL011',1.000),(27,'KHSX-2612-0001','BB001',250.000),(28,'KHSX-2612-0001','NVL008',12.500),(29,'KHSX-2612-0001','NVL013',0.750),(30,'KHSX-2612-0001','NVL015',15.000),(45,'KHSX-2612-0002','BB002',500.000),(46,'KHSX-2612-0002','BB006',500.000),(47,'KHSX-2612-0002','NVL001',125.000),(48,'KHSX-2612-0002','NVL003',80.000),(49,'KHSX-2612-0002','NVL005',60.000),(50,'KHSX-2612-0002','NVL006',20.000),(51,'KHSX-2612-0002','NVL011',1.000),(52,'KHSX-2612-0002','BB001',250.000),(53,'KHSX-2612-0002','NVL008',12.500),(54,'KHSX-2612-0002','NVL013',0.750),(55,'KHSX-2612-0002','NVL015',15.000),(56,'KHSX-2612-0003','BB002',500.000),(57,'KHSX-2612-0003','BB006',500.000),(58,'KHSX-2612-0003','NVL001',125.000),(59,'KHSX-2612-0003','NVL003',80.000),(60,'KHSX-2612-0003','NVL005',60.000),(61,'KHSX-2612-0003','NVL006',20.000),(62,'KHSX-2612-0003','NVL011',1.000),(63,'KHSX-2612-0003','BB001',250.000),(64,'KHSX-2612-0003','NVL008',12.500),(65,'KHSX-2612-0003','NVL013',0.750),(66,'KHSX-2612-0003','NVL015',15.000),(67,'KHSX-2612-0004','BB005',300.000),(68,'KHSX-2612-0004','NVL002',45.000),(69,'KHSX-2612-0004','NVL003',24.000),(70,'KHSX-2612-0004','NVL005',22.000),(71,'KHSX-2612-0004','NVL007',27.000),(72,'KHSX-2612-0004','NVL004',8.000),(73,'KHSX-2612-0004','NVL009',14.000),(74,'KHSX-2612-0004','NVL014',8.000),(75,'KHSX-2612-0005','BB002',180.000),(76,'KHSX-2612-0005','BB006',180.000),(77,'KHSX-2612-0005','NVL001',45.000),(78,'KHSX-2612-0005','NVL003',50.000),(79,'KHSX-2612-0005','NVL005',21.600),(80,'KHSX-2612-0005','NVL006',27.200),(81,'KHSX-2612-0005','NVL011',0.360),(82,'KHSX-2612-0005','BB004',400.000),(83,'KHSX-2612-0005','NVL010',60.000),(84,'KHSX-2612-0005','NVL017',8.000),(92,'KHSX-2612-0006','BB002',200.000),(93,'KHSX-2612-0006','BB006',200.000),(94,'KHSX-2612-0006','NVL001',50.000),(95,'KHSX-2612-0006','NVL003',104.000),(96,'KHSX-2612-0006','NVL005',29.000),(97,'KHSX-2612-0006','NVL006',8.000),(98,'KHSX-2612-0006','NVL011',0.400),(99,'KHSX-2612-0006','BB001',700.000),(100,'KHSX-2612-0006','NVL008',35.000),(101,'KHSX-2612-0006','NVL013',2.100),(102,'KHSX-2612-0006','NVL015',42.000),(103,'KHSX-2612-0006','NVL004',4.000),(104,'KHSX-2612-0006','NVL009',7.000),(105,'KHSX-2612-0006','NVL014',4.000),(106,'KHSX-2612-0007','BB002',200.000),(107,'KHSX-2612-0007','BB006',200.000),(108,'KHSX-2612-0007','NVL001',50.000),(109,'KHSX-2612-0007','NVL003',104.000),(110,'KHSX-2612-0007','NVL005',29.000),(111,'KHSX-2612-0007','NVL006',8.000),(112,'KHSX-2612-0007','NVL011',0.400),(113,'KHSX-2612-0007','BB001',700.000),(114,'KHSX-2612-0007','NVL008',35.000),(115,'KHSX-2612-0007','NVL013',2.100),(116,'KHSX-2612-0007','NVL015',42.000),(117,'KHSX-2612-0007','NVL004',4.000),(118,'KHSX-2612-0007','NVL009',7.000),(119,'KHSX-2612-0007','NVL014',4.000);
/*!40000 ALTER TABLE `nhu_cau_nvl` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nvl_can_cap_lenh_sx`
--

DROP TABLE IF EXISTS `nvl_can_cap_lenh_sx`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nvl_can_cap_lenh_sx` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maLenhSX` varchar(30) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongCanCap` decimal(15,3) NOT NULL,
  `soLuongDaPhanBo` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('CHO_PHAN_BO','DANG_PHAN_BO','DA_PHAN_BO_DU') NOT NULL DEFAULT 'CHO_PHAN_BO',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nvlls_lenh_sku` (`maLenhSX`,`maSKU`),
  KEY `idx_nvlls_sku` (`maSKU`),
  CONSTRAINT `fk_nvlls_lenh` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_nvlls_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nvl_can_cap_lenh_sx`
--

LOCK TABLES `nvl_can_cap_lenh_sx` WRITE;
/*!40000 ALTER TABLE `nvl_can_cap_lenh_sx` DISABLE KEYS */;
INSERT INTO `nvl_can_cap_lenh_sx` VALUES (1,'LSX2610001','NVL001',2500.000,2500.000,'DA_PHAN_BO_DU'),(2,'LSX2610001','NVL005',1200.000,1200.000,'DA_PHAN_BO_DU'),(3,'LSX2610001','NVL003',1000.000,1000.000,'DA_PHAN_BO_DU'),(4,'LSX2610001','BB002',10000.000,10000.000,'DA_PHAN_BO_DU'),(5,'LSX-2611-0001','BB002',10.000,10.000,'DA_PHAN_BO_DU'),(6,'LSX-2611-0001','BB006',10.000,10.000,'DA_PHAN_BO_DU'),(7,'LSX-2611-0001','NVL001',2.500,2.500,'DA_PHAN_BO_DU'),(8,'LSX-2611-0001','NVL003',1.000,1.000,'DA_PHAN_BO_DU'),(9,'LSX-2611-0001','NVL005',1.200,1.200,'DA_PHAN_BO_DU'),(10,'LSX-2611-0001','NVL006',0.400,0.400,'DA_PHAN_BO_DU'),(11,'LSX-2611-0001','NVL011',0.020,0.020,'DA_PHAN_BO_DU'),(12,'LSX-2611-0002','BB005',30000.000,30000.000,'DA_PHAN_BO_DU'),(13,'LSX-2611-0002','NVL002',4500.000,4500.000,'DA_PHAN_BO_DU'),(14,'LSX-2611-0002','NVL003',2400.000,2400.000,'DA_PHAN_BO_DU'),(15,'LSX-2611-0002','NVL005',1200.000,1200.000,'DA_PHAN_BO_DU'),(16,'LSX-2611-0002','NVL007',2700.000,2700.000,'DA_PHAN_BO_DU'),(59,'LSX-2612-0001','BB002',600.000,0.000,'CHO_PHAN_BO'),(60,'LSX-2612-0001','BB006',600.000,0.000,'CHO_PHAN_BO'),(61,'LSX-2612-0001','NVL001',150.000,0.000,'CHO_PHAN_BO'),(62,'LSX-2612-0001','NVL003',60.000,0.000,'CHO_PHAN_BO'),(63,'LSX-2612-0001','NVL005',72.000,72.000,'DA_PHAN_BO_DU'),(64,'LSX-2612-0001','NVL006',24.000,24.000,'DA_PHAN_BO_DU'),(65,'LSX-2612-0001','NVL011',1.200,0.000,'CHO_PHAN_BO'),(66,'LSX-2612-0002','BB002',10.000,0.000,'CHO_PHAN_BO'),(67,'LSX-2612-0002','BB006',10.000,0.000,'CHO_PHAN_BO'),(68,'LSX-2612-0002','NVL001',2.500,0.000,'CHO_PHAN_BO'),(69,'LSX-2612-0002','NVL003',1.000,0.000,'CHO_PHAN_BO'),(70,'LSX-2612-0002','NVL005',1.200,0.000,'CHO_PHAN_BO'),(71,'LSX-2612-0002','NVL006',0.400,0.000,'CHO_PHAN_BO'),(72,'LSX-2612-0002','NVL011',0.020,0.000,'CHO_PHAN_BO');
/*!40000 ALTER TABLE `nvl_can_cap_lenh_sx` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phan_bo_ke_hoach_don_hang`
--

DROP TABLE IF EXISTS `phan_bo_ke_hoach_don_hang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phan_bo_ke_hoach_don_hang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `idChiTietKeHoach` int(11) NOT NULL,
  `idChiTietDonHang` int(11) NOT NULL,
  `soLuongPhanBo` decimal(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pb_kh_ctdh` (`idChiTietKeHoach`,`idChiTietDonHang`),
  KEY `idx_pb_ctdh` (`idChiTietDonHang`),
  CONSTRAINT `fk_pb_ctdh` FOREIGN KEY (`idChiTietDonHang`) REFERENCES `chi_tiet_don_hang` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pb_ctkh` FOREIGN KEY (`idChiTietKeHoach`) REFERENCES `chi_tiet_ke_hoach_san_xuat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phan_bo_ke_hoach_don_hang`
--

LOCK TABLES `phan_bo_ke_hoach_don_hang` WRITE;
/*!40000 ALTER TABLE `phan_bo_ke_hoach_don_hang` DISABLE KEYS */;
INSERT INTO `phan_bo_ke_hoach_don_hang` VALUES (10,24,6,300.000),(11,24,7,200.000),(12,25,8,250.000),(15,28,9,180.000),(16,29,12,400.000),(22,35,17,200.000),(23,36,18,400.000),(24,36,22,300.000),(25,37,23,100.000);
/*!40000 ALTER TABLE `phan_bo_ke_hoach_don_hang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phieu_dieu_chuyen_noi_bo`
--

DROP TABLE IF EXISTS `phieu_dieu_chuyen_noi_bo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phieu_dieu_chuyen_noi_bo` (
  `maPhieuDieuChuyen` varchar(30) NOT NULL,
  `maKhoXuat` varchar(20) NOT NULL,
  `maKhoNhap` varchar(20) NOT NULL,
  `ngayDieuChuyen` datetime NOT NULL DEFAULT current_timestamp(),
  `maNhanVienLap` varchar(20) NOT NULL,
  `trangThai` enum('CHO_CHUYEN','DANG_CHUYEN','HOAN_THANH','HUY') NOT NULL DEFAULT 'CHO_CHUYEN',
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maPhieuDieuChuyen`),
  KEY `idx_pdc_khoxuat` (`maKhoXuat`),
  KEY `idx_pdc_khonhap` (`maKhoNhap`),
  KEY `idx_pdc_nv` (`maNhanVienLap`),
  CONSTRAINT `fk_pdc_khonhap` FOREIGN KEY (`maKhoNhap`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pdc_khoxuat` FOREIGN KEY (`maKhoXuat`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pdc_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phieu_dieu_chuyen_noi_bo`
--

LOCK TABLES `phieu_dieu_chuyen_noi_bo` WRITE;
/*!40000 ALTER TABLE `phieu_dieu_chuyen_noi_bo` DISABLE KEYS */;
/*!40000 ALTER TABLE `phieu_dieu_chuyen_noi_bo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phieu_nhap_kho`
--

DROP TABLE IF EXISTS `phieu_nhap_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maPhieuNhap`),
  KEY `idx_pnk_kho` (`maKho`),
  KEY `idx_pnk_ncc` (`maNCC`),
  KEY `idx_pnk_nv` (`maNhanVienLap`),
  KEY `idx_pnk_trangthai` (`trangThai`),
  KEY `fk_pnk_donmua` (`maDonMua`),
  CONSTRAINT `fk_pnk_donmua` FOREIGN KEY (`maDonMua`) REFERENCES `don_mua_hang` (`maDonMua`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pnk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pnk_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nha_cung_cap` (`maNCC`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pnk_nv` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phieu_nhap_kho`
--

LOCK TABLES `phieu_nhap_kho` WRITE;
/*!40000 ALTER TABLE `phieu_nhap_kho` DISABLE KEYS */;
INSERT INTO `phieu_nhap_kho` VALUES ('PNK-2610-0003',NULL,'K_NVL04','NCC0006','2026-10-30 08:15:00','2026-11-02',NULL,'NV002',50000.000,30.000,'CHO_DIEU_PHOI','Nhập hộp thiếc tròn 500g cho đợt sản xuất tháng 11'),('PNK-2611-0001',NULL,'K_NVL04',NULL,'2026-11-23 23:42:33',NULL,NULL,'NV002',100.000,6.000,'DA_DIEU_PHOI','[Đề nghị DNDP-2611-0001] Loại: MUA_NVL; nguồn: DM-BB004-001; Nhập bổ sung 100 túi zip bạc BB004, đề nghị QA/QC kiểm tra và QLK phê duyệt điều phối vào kho K004.'),('PNK-2611-0002',NULL,'K_NVL04',NULL,'2026-11-24 01:53:35',NULL,'2026-12-04 23:00:31','NV002',100.000,60.000,'DA_NHAP','[Đề nghị DNDP-2611-0002] Loại: MUA_NVL; nguồn: -; '),('PNK-2612-0001',NULL,'K_TP01',NULL,'2026-12-04 19:04:54',NULL,NULL,'NV002',600.000,600.000,'DA_DIEU_PHOI','[Đề nghị DNDP-2612-0001] Loại: SAN_XUAT; nguồn: LSX-2612-0001; ko có'),('PNK-2612-0002',NULL,'K_TP01',NULL,'2026-12-04 19:14:59',NULL,NULL,'NV002',10.000,10.000,'DA_DIEU_PHOI','[Đề nghị DNDP-2612-0002] Loại: SAN_XUAT; nguồn: LSX-2611-0001; '),('PNK-2612-0003',NULL,'K_TP01',NULL,'2026-12-04 19:44:40',NULL,NULL,'NV004',10000.000,10000.000,'DA_DIEU_PHOI','[Đề nghị DNDP-2612-0003] Loại: SAN_XUAT; nguồn: LSX2610001; '),('PNK-2612-0004',NULL,'K_TP01',NULL,'2026-12-04 20:04:35',NULL,NULL,'NV004',30000.000,30000.000,'DA_DIEU_PHOI','[Đề nghị DNDP-2612-0004] Loại: SAN_XUAT; nguồn: LSX-2611-0002; A'),('PNK-2612-0005',NULL,'K_TP01',NULL,'2026-12-04 20:40:24',NULL,NULL,'NV002',10.000,10.000,'DA_DIEU_PHOI','[SAN_XUAT · LSX-2612-0002]'),('PNK-2612-0006',NULL,'K_NVL02',NULL,'2026-12-04 21:01:04',NULL,NULL,'NV001',100.000,100.000,'DA_DIEU_PHOI','[MUA_NVL] bcas'),('YCN26100001',NULL,'K_NVL01','NCC0001','2026-10-27 09:00:00','2026-10-28','2026-10-28 09:30:00','NV002',20000.000,40.000,'DA_DIEU_PHOI','Nhập 20 tấn bột mì đã điều phối 2 vị trí'),('YCN26100002',NULL,'K_NVL02','NCC0003','2026-10-28 11:00:00','2026-10-29',NULL,'NV002',10000.000,25.000,'DA_DIEU_PHOI','Chờ Quản lý kho điều phối vị trí kho lạnh'),('YCN26110001',NULL,'K_NVL01','NCC0002','2026-11-03 10:00:00','2026-11-05','2026-11-05 14:00:00','NV002',30000.000,45.000,'DA_NHAP','Nhập đường RE bổ sung tồn kho'),('YCN26110002',NULL,'K_TP01',NULL,'2026-11-10 16:30:00','2026-11-11',NULL,'NV001',12000.000,18.000,'DA_DIEU_PHOI','Thành phẩm bánh quy bơ từ xưởng nhập kho'),('YCN26110003',NULL,'K_NVL02','NCC0003','2026-11-15 09:20:00','2026-11-18',NULL,'NV001',5000.000,12.500,'HUY','Hủy do nhà cung cấp giao trễ');
/*!40000 ALTER TABLE `phieu_nhap_kho` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/  /*!50003 TRIGGER `trg_qc_truoc_xac_nhan_nhap` BEFORE UPDATE ON `phieu_nhap_kho` FOR EACH ROW BEGIN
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
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `phieu_phan_bo_so_luong`
--

DROP TABLE IF EXISTS `phieu_phan_bo_so_luong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phieu_phan_bo_so_luong` (
  `maPhieuPhanBo` varchar(30) NOT NULL,
  `maLenhSX` varchar(30) DEFAULT NULL,
  `maKhoNguon` varchar(20) NOT NULL,
  `loaiNoiNhan` enum('LENH_SAN_XUAT','DON_HANG','KHO') NOT NULL,
  `maNoiNhan` varchar(50) DEFAULT NULL,
  `ngayPhanBo` datetime NOT NULL DEFAULT current_timestamp(),
  `maNhanVien` varchar(20) NOT NULL,
  `trangThai` enum('DANG_PHAN_BO','HOAN_THANH','HUY') NOT NULL DEFAULT 'HOAN_THANH',
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maPhieuPhanBo`),
  KEY `idx_ppb_lsx` (`maLenhSX`),
  KEY `idx_ppb_khonguon` (`maKhoNguon`),
  KEY `idx_ppb_nv` (`maNhanVien`),
  CONSTRAINT `fk_ppb_khonguon` FOREIGN KEY (`maKhoNguon`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ppb_lsx` FOREIGN KEY (`maLenhSX`) REFERENCES `lenh_san_xuat` (`maLenhSX`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ppb_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phieu_phan_bo_so_luong`
--

LOCK TABLES `phieu_phan_bo_so_luong` WRITE;
/*!40000 ALTER TABLE `phieu_phan_bo_so_luong` DISABLE KEYS */;
INSERT INTO `phieu_phan_bo_so_luong` VALUES ('PB-261120-0001','LSX2610001','K_NVL01','LENH_SAN_XUAT','LSX2610001','2026-11-20 08:30:00','NV002','HOAN_THANH','Xuất bột mì và đường cho lệnh sản xuất bánh quy bơ'),('PB-261121-0001',NULL,'K_TP01','DON_HANG','KH001','2026-11-21 13:45:00','NV002','HOAN_THANH','Xuất bánh quy bơ giao siêu thị WinMart'),('PB-261123-0001','LSX-2611-0001','K_NVL04','LENH_SAN_XUAT','LSX-2611-0001','2026-11-23 19:57:05','NV002','HOAN_THANH',''),('PB-261123-0002','LSX-2611-0001','K_NVL01','LENH_SAN_XUAT','LSX-2611-0001','2026-11-23 20:57:43','NV002','HOAN_THANH',''),('PB-261123-0003','LSX-2611-0001','K_NVL02','LENH_SAN_XUAT','LSX-2611-0001','2026-11-23 20:57:43','NV002','HOAN_THANH',''),('PB-261123-0004','LSX-2611-0001','K_NVL03','LENH_SAN_XUAT','LSX-2611-0001','2026-11-23 20:57:43','NV002','HOAN_THANH',''),('PB-261123-0005','LSX-2611-0002','K_NVL01','LENH_SAN_XUAT','LSX-2611-0002','2026-11-23 21:16:03','NV002','HOAN_THANH',''),('PB-261123-0006','LSX-2611-0002','K_NVL02','LENH_SAN_XUAT','LSX-2611-0002','2026-11-23 21:16:03','NV002','HOAN_THANH',''),('PB-261123-0007','LSX-2611-0002','K_NVL04','LENH_SAN_XUAT','LSX-2611-0002','2026-11-23 21:16:03','NV002','HOAN_THANH',''),('PB-261124-0001','LSX2610001','K_NVL01','LENH_SAN_XUAT','LSX2610001','2026-11-24 00:38:39','NV002','HOAN_THANH',''),('PB-261124-0002','LSX2610001','K_NVL02','LENH_SAN_XUAT','LSX2610001','2026-11-24 00:38:39','NV002','HOAN_THANH',''),('PB-261124-0003','LSX2610001','K_NVL04','LENH_SAN_XUAT','LSX2610001','2026-11-24 00:38:39','NV002','HOAN_THANH',''),('PB-2612-0001','LSX-2612-0001','K_NVL02','LENH_SAN_XUAT','LSX-2612-0001','2026-12-05 00:07:22','NV002','HOAN_THANH','');
/*!40000 ALTER TABLE `phieu_phan_bo_so_luong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phieu_xuat_kho`
--

DROP TABLE IF EXISTS `phieu_xuat_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maPhieuXuat`),
  KEY `idx_pxk_kho` (`maKho`),
  KEY `idx_pxk_nvlap` (`maNhanVienLap`),
  KEY `idx_pxk_nvxuat` (`maNhanVienXuat`),
  CONSTRAINT `fk_pxk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pxk_nvlap` FOREIGN KEY (`maNhanVienLap`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pxk_nvxuat` FOREIGN KEY (`maNhanVienXuat`) REFERENCES `nhan_vien` (`maNhanVien`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phieu_xuat_kho`
--

LOCK TABLES `phieu_xuat_kho` WRITE;
/*!40000 ALTER TABLE `phieu_xuat_kho` DISABLE KEYS */;
INSERT INTO `phieu_xuat_kho` VALUES ('PXK-2612-0001','XUAT_SAN_XUAT','LSX-2612-0002','K_NVL04','2026-12-04 23:15:31','2026-12-04 23:15:43','NV002','NV002','DA_XUAT','kooo'),('PXK-2612-0002','XUAT_SAN_XUAT','LSX-2612-0002','K_NVL02','2026-12-04 23:16:15','2026-12-04 23:16:26','NV002','NV002','DA_XUAT','ko'),('PXK-2612-0003','XUAT_BAN_HANG','DH20261203','K_TP01','2026-12-04 23:16:39','2026-12-04 23:17:28','NV002','NV002','DA_XUAT','ko');
/*!40000 ALTER TABLE `phieu_xuat_kho` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/  /*!50003 TRIGGER `trg_qc_truoc_xac_nhan_xuat` BEFORE UPDATE ON `phieu_xuat_kho` FOR EACH ROW BEGIN
    IF NEW.trangThai = 'DA_XUAT'
       AND OLD.trangThai <> 'DA_XUAT' THEN

        CALL sp_qc_kiem_tra_chung_tu(
            'XUAT',
            NEW.maPhieuXuat,
            1
        );

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `qc_chi_tiet_kiem_tra`
--

DROP TABLE IF EXISTS `qc_chi_tiet_kiem_tra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `qc_chi_tiet_kiem_tra` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `maPhieuQC` varchar(40) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(50) DEFAULT NULL,
  `soLuongKiemTra` decimal(15,3) NOT NULL,
  `soLuongDat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongKhongDat` decimal(15,3) NOT NULL DEFAULT 0.000,
  `ketQua` enum('DAT','KHONG_DAT') NOT NULL,
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_qc_ct_phieu` (`maPhieuQC`,`maSKU`,`maLo`),
  KEY `fk_qc_ct_sku` (`maSKU`),
  KEY `fk_qc_ct_lot` (`maLo`),
  CONSTRAINT `fk_qc_ct_lot` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`),
  CONSTRAINT `fk_qc_ct_phieu` FOREIGN KEY (`maPhieuQC`) REFERENCES `qc_phieu_kiem_tra` (`maPhieuQC`),
  CONSTRAINT `fk_qc_ct_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_chi_tiet_kiem_tra`
--

LOCK TABLES `qc_chi_tiet_kiem_tra` WRITE;
/*!40000 ALTER TABLE `qc_chi_tiet_kiem_tra` DISABLE KEYS */;
INSERT INTO `qc_chi_tiet_kiem_tra` VALUES (1,'QC-2611-0001','BB004','LO_BB004_01',NULL,100.000,100.000,0.000,'DAT',NULL),(2,'QC-2611-0002','BB002','LO_BB002_01',NULL,100.000,100.000,0.000,'DAT',NULL),(3,'QC-261124-1C5F2A1C7C','NVL005','LO_NVL005_CL',NULL,25.000,25.000,0.000,'DAT',NULL),(4,'QC-2611-0003','BB002','LO_BB002_01',NULL,100.000,100.000,0.000,'DAT',NULL),(21,'QC-2612-0001','SP001','LOT-SP001-2612-01',NULL,600.000,600.000,0.000,'DAT',NULL),(22,'QC-2612-0002','SP001','LOT-SP001-2612-01',NULL,600.000,600.000,0.000,'DAT',NULL),(25,'QC-2612-0003','SP001','LOT-SP001-2612-02',NULL,10.000,10.000,0.000,'DAT',NULL),(26,'QC-2612-0004','SP001','LOT-SP001-2612-02',NULL,10.000,10.000,0.000,'DAT',NULL),(27,'QC-2612-0005','NVL001','LO_NVL001_CL',NULL,18.000,0.000,18.000,'KHONG_DAT',NULL),(30,'QC-2612-0006','SP001','LOT-SP001-2612-03',NULL,10000.000,10000.000,0.000,'DAT',NULL),(31,'QC-2612-0007','SP001','LOT-SP001-2612-03',NULL,10000.000,10000.000,0.000,'DAT',NULL),(34,'QC-2612-0008','SP003','LOT-SP001-2612-04',NULL,30000.000,30000.000,0.000,'DAT',NULL),(35,'QC-2612-0009','SP003','LOT-SP001-2612-04',NULL,30000.000,30000.000,0.000,'DAT',NULL),(39,'QC-2612-0010','BB002','LO_BB002_02',NULL,50000.000,50000.000,0.000,'DAT',NULL),(40,'QC-2612-0011','SP001','LOT-SP001-2612-05',NULL,10.000,10.000,0.000,'DAT',NULL),(45,'QC-2612-0012','NVL015','LOT-NVL015-2612-01',NULL,100.000,100.000,0.000,'DAT',NULL),(46,'QC-2612-DF1756','BB002','LO_BB002_01',NULL,10.000,10.000,0.000,'DAT',NULL),(47,'QC-2612-2836F0','NVL005','LO_NVL005_02',NULL,1.200,1.200,0.000,'DAT',NULL),(48,'QC-2612-1757','SP001','LO_SP001_01',NULL,180.000,180.000,0.000,'DAT',NULL);
/*!40000 ALTER TABLE `qc_chi_tiet_kiem_tra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_phieu_kiem_tra`
--

DROP TABLE IF EXISTS `qc_phieu_kiem_tra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `qc_phieu_kiem_tra` (
  `maPhieuQC` varchar(40) NOT NULL,
  `loaiNghiepVu` enum('NHAP','XUAT','TRA_VE','HANG_LOI','DE_NGHI_NHAP') NOT NULL,
  `maChungTu` varchar(50) NOT NULL,
  `lanKiem` int(10) unsigned NOT NULL DEFAULT 1,
  `ketQuaQC` enum('CHO_KIEM','DAT','KHONG_DAT') NOT NULL DEFAULT 'CHO_KIEM',
  `maNhanVienQC` varchar(20) DEFAULT NULL,
  `ngayYeuCau` datetime NOT NULL DEFAULT current_timestamp(),
  `ngayKiemTra` datetime DEFAULT NULL,
  `ghiChu` text DEFAULT NULL,
  PRIMARY KEY (`maPhieuQC`),
  UNIQUE KEY `uq_qc_chungtu_lan` (`loaiNghiepVu`,`maChungTu`,`lanKiem`),
  KEY `idx_qc_cho_kiem` (`ketQuaQC`,`ngayYeuCau`),
  KEY `idx_qc_nhanvien` (`maNhanVienQC`),
  CONSTRAINT `fk_qc_phieu_nv` FOREIGN KEY (`maNhanVienQC`) REFERENCES `nhan_vien` (`maNhanVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_phieu_kiem_tra`
--

LOCK TABLES `qc_phieu_kiem_tra` WRITE;
/*!40000 ALTER TABLE `qc_phieu_kiem_tra` DISABLE KEYS */;
INSERT INTO `qc_phieu_kiem_tra` VALUES ('QC-2611-0001','NHAP','PNK-2611-0001',1,'DAT','NV004','2026-11-24 00:06:17','2026-11-24 01:23:19','đạt'),('QC-2611-0002','DE_NGHI_NHAP','DNDP-2611-0002',1,'DAT','NV004','2026-11-24 01:26:18','2026-11-24 01:26:18','đạt'),('QC-2611-0003','NHAP','PNK-2611-0002',1,'DAT','NV004','2026-11-24 01:53:35','2026-11-24 01:26:18','Kế thừa QC đề nghị DNDP-2611-0002 / QC-2611-0002'),('QC-261124-1C5F2A1C7C','HANG_LOI','HL002',1,'DAT','NV004','2026-11-24 01:53:10','2026-11-24 01:53:10','đạt'),('QC-2612-0001','DE_NGHI_NHAP','DNDP-2612-0001',1,'DAT','NV004','2026-12-04 18:54:58','2026-12-04 18:54:58','ok'),('QC-2612-0002','NHAP','PNK-2612-0001',1,'DAT','NV004','2026-12-04 19:04:54','2026-12-04 18:54:58','Kế thừa QC đề nghị DNDP-2612-0001 / QC-2612-0001'),('QC-2612-0003','DE_NGHI_NHAP','DNDP-2612-0002',1,'DAT','NV004','2026-12-04 19:14:38','2026-12-04 19:14:38','OK'),('QC-2612-0004','NHAP','PNK-2612-0002',1,'DAT','NV004','2026-12-04 19:14:59','2026-12-04 19:14:38','Kế thừa QC đề nghị DNDP-2612-0002 / QC-2612-0003'),('QC-2612-0005','HANG_LOI','HL001',1,'KHONG_DAT','NV004','2026-12-04 19:32:27','2026-12-04 19:32:27','A'),('QC-2612-0006','DE_NGHI_NHAP','DNDP-2612-0003',1,'DAT','NV004','2026-12-04 19:44:40','2026-12-04 19:44:40','AA'),('QC-2612-0007','NHAP','PNK-2612-0003',1,'DAT','NV004','2026-12-04 19:44:40','2026-12-04 19:44:40','Kế thừa QC đề nghị DNDP-2612-0003 / QC-2612-0006'),('QC-2612-0008','DE_NGHI_NHAP','DNDP-2612-0004',1,'DAT','NV004','2026-12-04 20:04:35','2026-12-04 20:04:35','AAA'),('QC-2612-0009','NHAP','PNK-2612-0004',1,'DAT','NV004','2026-12-04 20:04:35','2026-12-04 20:04:35','Kế thừa QC đề nghị DNDP-2612-0004 / QC-2612-0008'),('QC-2612-0010','NHAP','PNK-2610-0003',1,'DAT','NV004','2026-12-04 20:40:50','2026-12-04 20:40:50','aaaa'),('QC-2612-0011','NHAP','PNK-2612-0005',1,'DAT','NV004','2026-12-04 20:41:12','2026-12-04 20:41:12','aaaaaaa'),('QC-2612-0012','NHAP','PNK-2612-0006',1,'DAT','NV004','2026-12-04 21:01:28','2026-12-04 21:01:28','aaabsbs'),('QC-2612-1757','XUAT','PXK-2612-0003',1,'DAT','NV004','2026-12-04 23:17:18','2026-12-04 23:17:18','ok'),('QC-2612-2836F0','XUAT','PXK-2612-0002',1,'DAT','NV002','2026-12-04 23:16:15','2026-12-04 23:16:15','Tự động thông qua theo phân bổ FEFO'),('QC-2612-DF1756','XUAT','PXK-2612-0001',1,'DAT','NV002','2026-12-04 23:15:31','2026-12-04 23:15:31','Tự động thông qua theo phân bổ FEFO');
/*!40000 ALTER TABLE `qc_phieu_kiem_tra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quy_hoach_ke`
--

DROP TABLE IF EXISTS `quy_hoach_ke`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quy_hoach_ke` (
  `maKho` varchar(20) NOT NULL,
  `maKe` varchar(20) NOT NULL,
  `tenKe` varchar(150) NOT NULL,
  `maSKUUuTien` varchar(30) DEFAULT NULL,
  `nhomHangUuTien` varchar(255) DEFAULT NULL,
  `vaiTroKe` enum('XUAT_TRUOC','DU_TRU','LINH_HOAT','CACH_LY') NOT NULL DEFAULT 'LINH_HOAT',
  `moTa` varchar(255) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maKho`,`maKe`),
  CONSTRAINT `fk_qhk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quy_hoach_ke`
--

LOCK TABLES `quy_hoach_ke` WRITE;
/*!40000 ALTER TABLE `quy_hoach_ke` DISABLE KEYS */;
INSERT INTO `quy_hoach_ke` VALUES ('K_LOI','CL1','Kệ CL1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_LOI','CL2','Kệ CL2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_LOI','CL3','Kệ CL3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL01','K1','Kệ K1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL01','K2','Kệ K2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL01','K3','Kệ K3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL01','K4','Kệ K4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL02','L1','Kệ L1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL02','L2','Kệ L2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL02','L3','Kệ L3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL02','L4','Kệ L4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL03','H1','Kệ H1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL03','H2','Kệ H2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL03','H3','Kệ H3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL04','B1','Kệ B1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL04','B2','Kệ B2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL04','B3','Kệ B3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL04','B4','Kệ B4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL05','D1','Kệ D1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL05','D2','Kệ D2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_NVL05','D3','Kệ D3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP01','T1','Kệ T1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP01','T2','Kệ T2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP01','T3','Kệ T3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP01','T4','Kệ T4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP02','T1','Kệ T1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP02','T2','Kệ T2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP02','T3','Kệ T3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP02','T4','Kệ T4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP03','T1','Kệ T1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP03','T2','Kệ T2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP03','T3','Kệ T3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP03','T4','Kệ T4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP04','T1','Kệ T1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP04','T2','Kệ T2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP04','T3','Kệ T3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP04','T4','Kệ T4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP05','T1','Kệ T1 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP05','T2','Kệ T2 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP05','T3','Kệ T3 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG'),('K_TP05','T4','Kệ T4 - Chờ quy hoạch',NULL,NULL,'LINH_HOAT','Quản lý kho cần xác nhận công dụng kệ','HOAT_DONG');
/*!40000 ALTER TABLE `quy_hoach_ke` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tai_khoan_nguoi_dung`
--

DROP TABLE IF EXISTS `tai_khoan_nguoi_dung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tai_khoan_nguoi_dung` (
  `maTaiKhoan` varchar(20) NOT NULL,
  `tenDangNhap` varchar(50) NOT NULL,
  `matKhau` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `soDienThoai` varchar(20) DEFAULT NULL,
  `vaiTro` enum('QTV','BGD','LKH','QLK','NVK','QC') NOT NULL,
  `trangThai` enum('HOAT_DONG','KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `maNhanVien` varchar(20) DEFAULT NULL,
  `ngayTao` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`maTaiKhoan`),
  UNIQUE KEY `tenDangNhap` (`tenDangNhap`),
  KEY `idx_tk_nhanvien` (`maNhanVien`),
  CONSTRAINT `fk_tk_nhanvien` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tai_khoan_nguoi_dung`
--

LOCK TABLES `tai_khoan_nguoi_dung` WRITE;
/*!40000 ALTER TABLE `tai_khoan_nguoi_dung` DISABLE KEYS */;
INSERT INTO `tai_khoan_nguoi_dung` VALUES ('TK000','qtv01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','qtv01@marvelsweet.vn','0901000000','QTV','HOAT_DONG','NV000','2026-11-22 22:22:36'),('TK001','lkh01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','lkh01@marvelsweet.vn','0901000001','LKH','HOAT_DONG','NV001','2026-11-22 22:22:36'),('TK002','qlk01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','qlk01@marvelsweet.vn','0901000002','QLK','HOAT_DONG','NV002','2026-11-22 22:22:36'),('TK003','nvk01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','nvk01@marvelsweet.vn','0901000003','NVK','HOAT_DONG','NV003','2026-11-22 22:22:36'),('TK004','qc01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','qc01@marvelsweet.vn','0901000004','QC','HOAT_DONG','NV004','2026-11-22 22:22:36'),('TK005','bgd01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','bgd01@marvelsweet.vn','0901000005','BGD','HOAT_DONG','NV005','2026-11-22 22:22:36'),('TK006','khoa01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG','khoa01@marvelsweet.vn','0901000006','NVK','KHOA',NULL,'2026-11-22 22:22:36');
/*!40000 ALTER TABLE `tai_khoan_nguoi_dung` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thanh_pham`
--

DROP TABLE IF EXISTS `thanh_pham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `thanh_pham` (
  `maSKU` varchar(30) NOT NULL,
  `quyCachDongGoi` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`maSKU`),
  CONSTRAINT `fk_tp_mathang` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thanh_pham`
--

LOCK TABLES `thanh_pham` WRITE;
/*!40000 ALTER TABLE `thanh_pham` DISABLE KEYS */;
INSERT INTO `thanh_pham` VALUES ('SP001','Hộp thiếc 500g (12 hộp/thùng)'),('SP002','Gói nhôm 250g (24 gói/thùng)'),('SP003','Hộp giấy 360g (16 hộp/thùng)'),('SP004','Hộp nhựa 200g (20 hộp/thùng)'),('SP005','Túi zip 300g (24 gói/thùng)'),('SP006','Hộp thiếc 400g (12 hộp/thùng)'),('SP007','Gói nhôm 250g (24 gói/thùng)'),('SP008','Hộp giấy 300g (16 hộp/thùng)'),('SP009','Gói zip 200g (24 gói/thùng)'),('SP010','Hộp quà sơn mài 1kg (6 hộp/thùng)');
/*!40000 ALTER TABLE `thanh_pham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thanh_vien_kiem_ke`
--

DROP TABLE IF EXISTS `thanh_vien_kiem_ke`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `thanh_vien_kiem_ke` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maBienBan` varchar(32) NOT NULL,
  `maNhanVien` varchar(20) NOT NULL,
  `vaiTroKiemKe` varchar(50) NOT NULL DEFAULT 'THANH_VIEN',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tvkk_bienban_nv` (`maBienBan`,`maNhanVien`),
  KEY `idx_tvkk_nv` (`maNhanVien`),
  CONSTRAINT `fk_tvkk_bienban` FOREIGN KEY (`maBienBan`) REFERENCES `bien_ban_kiem_ke` (`maBienBan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tvkk_nv` FOREIGN KEY (`maNhanVien`) REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thanh_vien_kiem_ke`
--

LOCK TABLES `thanh_vien_kiem_ke` WRITE;
/*!40000 ALTER TABLE `thanh_vien_kiem_ke` DISABLE KEYS */;
/*!40000 ALTER TABLE `thanh_vien_kiem_ke` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ton_kho`
--

DROP TABLE IF EXISTS `ton_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ton_kho` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `maLo` varchar(30) NOT NULL,
  `maViTri` varchar(50) NOT NULL,
  `maSKU` varchar(30) NOT NULL,
  `soLuongThucTe` decimal(15,3) NOT NULL DEFAULT 0.000,
  `soLuongGiuCho` decimal(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tonkho_lo_vitri` (`maLo`,`maViTri`),
  KEY `idx_tk_lo` (`maLo`),
  KEY `idx_tk_vitri` (`maViTri`),
  KEY `idx_tk_sku` (`maSKU`),
  CONSTRAINT `fk_tk_lo` FOREIGN KEY (`maLo`) REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tk_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ton_kho`
--

LOCK TABLES `ton_kho` WRITE;
/*!40000 ALTER TABLE `ton_kho` DISABLE KEYS */;
INSERT INTO `ton_kho` VALUES (1,'LO_NVL001_01','VT_NVL01_K1_K1_T1_O01','NVL001',100000.000,2499.000),(2,'LO_NVL001_02','VT_NVL01_K1_K1_T2_O02','NVL001',100000.000,0.000),(3,'LO_NVL001_03','VT_NVL01_K1_K1_T3_O03','NVL001',100000.000,0.000),(4,'LO_NVL001_04','VT_NVL01_K1_K1_T4_O04','NVL001',100000.000,0.000),(5,'LO_NVL001_05','VT_NVL01_K1_K1_T5_O05','NVL001',100000.000,0.000),(6,'LO_NVL001_CL','VT_LOI_CL1_CL1_T1_O01','NVL001',20000.000,0.000),(7,'LO_NVL002_01','VT_NVL01_K2_K2_T1_O01','NVL002',100000.000,4500.000),(8,'LO_NVL002_02','VT_NVL01_K2_K2_T2_O02','NVL002',100000.000,0.000),(9,'LO_NVL002_03','VT_NVL01_K2_K2_T3_O03','NVL002',100000.000,0.000),(10,'LO_NVL003_01','VT_NVL01_K3_K3_T1_O01','NVL003',80000.000,1000.000),(11,'LO_NVL003_02','VT_NVL01_K3_K3_T2_O02','NVL003',100000.000,0.000),(12,'LO_NVL003_03','VT_NVL01_K3_K3_T3_O03','NVL003',100000.000,0.000),(13,'LO_NVL003_04','VT_NVL01_K3_K3_T4_O04','NVL003',120000.000,0.000),(14,'LO_NVL005_01','VT_NVL02_L1_L1_T1_O01','NVL005',30000.000,2401.200),(15,'LO_NVL005_02','VT_NVL02_L1_L1_T2_O02','NVL005',39998.800,72.000),(16,'LO_NVL005_03','VT_NVL02_L1_L1_T3_O03','NVL005',40000.000,0.000),(17,'LO_NVL005_04','VT_NVL02_L1_L1_T4_O04','NVL005',40000.000,0.000),(18,'LO_NVL005_CL','VT_LOI_CL1_CL1_T2_O02','NVL005',8000.000,0.000),(19,'LO_NVL006_01','VT_NVL02_L2_L2_T1_O01','NVL006',40000.000,24.400),(20,'LO_NVL006_02','VT_NVL02_L2_L2_T2_O02','NVL006',40000.000,0.000),(21,'LO_NVL006_03','VT_NVL02_L2_L2_T3_O03','NVL006',40000.000,0.000),(22,'LO_NVL007_01','VT_NVL02_L3_L3_T1_O01','NVL007',20000.000,2700.000),(23,'LO_NVL007_02','VT_NVL02_L3_L3_T2_O02','NVL007',30000.000,0.000),(24,'LO_NVL008_01','VT_NVL03_H1_H1_T1_O01','NVL008',25000.000,0.000),(25,'LO_NVL008_02','VT_NVL03_H1_H1_T2_O02','NVL008',25000.000,0.000),(26,'LO_NVL009_01','VT_NVL03_H2_H2_T1_O01','NVL009',30000.000,0.000),(27,'LO_NVL009_02','VT_NVL03_H2_H2_T2_O02','NVL009',30000.000,0.000),(28,'LO_NVL010_01','VT_NVL03_H3_H3_T1_O01','NVL010',35000.000,0.000),(29,'LO_NVL010_02','VT_NVL03_H3_H3_T2_O02','NVL010',35000.000,0.000),(30,'LO_BB001_01','VT_NVL04_B1_B1_T1_O01','BB001',800000.000,0.000),(31,'LO_BB001_02','VT_NVL04_B1_B1_T2_O02','BB001',700000.000,0.000),(32,'LO_BB002_01','VT_NVL04_B2_B2_T1_O01','BB002',499990.000,10000.000),(33,'LO_BB002_02','VT_NVL04_B2_B2_T2_O02','BB002',500000.000,0.000),(34,'LO_BB003_01','VT_NVL04_B3_B3_T1_O01','BB003',300000.000,0.000),(35,'LO_BB003_02','VT_NVL04_B3_B3_T2_O02','BB003',200000.000,0.000),(36,'LO_BB004_01','VT_NVL04_B4_B4_T1_O01','BB004',300000.000,0.000),(37,'LO_BB005_01','VT_NVL04_B4_B4_T2_O02','BB005',250000.000,30000.000),(38,'LO_SP001_01','VT_TP01_T1_T1_T1_O01','SP001',49820.000,1020.000),(39,'LO_SP001_02','VT_TP01_T1_T1_T2_O02','SP001',60000.000,0.000),(40,'LO_SP001_03','VT_TP01_T1_T1_T3_O03','SP001',70000.000,0.000),(41,'LO_SP002_01','VT_TP02_T1_T1_T1_O01','SP002',80000.000,0.000),(42,'LO_SP002_02','VT_TP02_T1_T1_T2_O02','SP002',100000.000,0.000),(43,'LO_SP003_01','VT_TP03_T1_T1_T1_O01','SP003',40000.000,0.000),(44,'LO_SP003_02','VT_TP03_T1_T1_T2_O02','SP003',40000.000,0.000),(45,'LO_SP004_01','VT_TP04_T1_T1_T1_O01','SP004',50000.000,0.000),(46,'LO_SP005_01','VT_TP05_T1_T1_T1_O01','SP005',60000.000,0.000),(47,'LO_BB006_01','VT_NVL04_B4_B4_T3_O03','BB006',1000.000,10.000),(48,'LO_NVL011_TEST_01','VT_NVL03_H3_H3_T3_O03','NVL011',10.000,0.020),(69,'LO_BB002_01','VT_NVL04_B1_B1_T3_O03','BB002',100.000,0.000);
/*!40000 ALTER TABLE `ton_kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vai_tro`
--

DROP TABLE IF EXISTS `vai_tro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vai_tro` (
  `maVaiTro` varchar(20) NOT NULL,
  `tenVaiTro` varchar(100) NOT NULL,
  `moTa` text DEFAULT NULL,
  PRIMARY KEY (`maVaiTro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vai_tro`
--

LOCK TABLES `vai_tro` WRITE;
/*!40000 ALTER TABLE `vai_tro` DISABLE KEYS */;
INSERT INTO `vai_tro` VALUES ('BGD','Ban Giám Đốc','Xem toàn bộ dữ liệu, phê duyệt các hạn mức cao (> 10 triệu)'),('LKH','Bộ Phận Lập Kế Hoạch','Lập kế hoạch sản xuất, lập đề nghị mua NVL, tạo lệnh sản xuất'),('NVK','Nhân Viên Kho','Vận hành thực địa, bốc xếp, tiếp nhận và xác nhận lệnh điều phối'),('QC','Kiểm Định Chất Lượng','Kiểm tra chất lượng NVL/thành phẩm, theo dõi đề xuất hàng lỗi'),('QLK','Quản Lý Kho','Toàn quyền nghiệp vụ kho: phân bổ NVL, điều phối nhập, kiểm kê, hàng lỗi'),('QTV','Quản Trị Viên','Toàn quyền quản trị tài khoản và truy vết nhật ký hệ thống');
/*!40000 ALTER TABLE `vai_tro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vi_tri_luu_kho`
--

DROP TABLE IF EXISTS `vi_tri_luu_kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vi_tri_luu_kho` (
  `maViTri` varchar(50) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `maKe` varchar(20) DEFAULT NULL,
  `tang` int(11) DEFAULT NULL,
  `oChua` varchar(20) DEFAULT NULL,
  `loaiHangLuuTru` varchar(50) DEFAULT NULL,
  `donViTinh` varchar(20) NOT NULL DEFAULT 'kg',
  `sucChuaToiDa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaSuDung` decimal(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` enum('HOAT_DONG','BAO_TRI','DAY','KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `maSKUUuTien` varchar(30) DEFAULT NULL,
  `khuVucFEFO` enum('CU_UU_TIEN_XUAT','MOI_DU_TRU','LINH_HOAT','CACH_LY') NOT NULL DEFAULT 'LINH_HOAT',
  `ghiChuViTri` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`maViTri`),
  KEY `idx_vt_kho` (`maKho`),
  CONSTRAINT `fk_vt_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vi_tri_luu_kho`
--

LOCK TABLES `vi_tri_luu_kho` WRITE;
/*!40000 ALTER TABLE `vi_tri_luu_kho` DISABLE KEYS */;
INSERT INTO `vi_tri_luu_kho` VALUES ('VT_LOI_CL1_CL1_T1_O01','K_LOI','CL1',1,'O-01','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL1_CL1_T2_O02','K_LOI','CL1',2,'O-02','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL1_CL1_T3_O03','K_LOI','CL1',3,'O-03','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL1_CL1_T4_O04','K_LOI','CL1',4,'O-04','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL1_CL1_T5_O05','K_LOI','CL1',5,'O-05','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL2_CL2_T1_O01','K_LOI','CL2',1,'O-01','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL2_CL2_T2_O02','K_LOI','CL2',2,'O-02','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL2_CL2_T3_O03','K_LOI','CL2',3,'O-03','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL2_CL2_T4_O04','K_LOI','CL2',4,'O-04','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL2_CL2_T5_O05','K_LOI','CL2',5,'O-05','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL3_CL3_T1_O01','K_LOI','CL3',1,'O-01','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL3_CL3_T2_O02','K_LOI','CL3',2,'O-02','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL3_CL3_T3_O03','K_LOI','CL3',3,'O-03','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL3_CL3_T4_O04','K_LOI','CL3',4,'O-04','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_LOI_CL3_CL3_T5_O05','K_LOI','CL3',5,'O-05','CACH_LY','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K1_K1_T1_O01','K_NVL01','K1',1,'O-01','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K1_K1_T2_O01','K_NVL01','K1',2,'O-01','NGUYEN_VAT_LIEU','kg',100.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT','Dãy: K1'),('VT_NVL01_K1_K1_T2_O02','K_NVL01','K1',2,'O-02','NGUYEN_VAT_LIEU','kg',25000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT','Dãy: K1'),('VT_NVL01_K1_K1_T3_O03','K_NVL01','K1',3,'O-03','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K1_K1_T4_O04','K_NVL01','K1',4,'O-04','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K1_K1_T5_O05','K_NVL01','K1',5,'O-05','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K1_K11_T1_O01','K_NVL01','K1.1',1,'O-01','NGUYEN_VAT_LIEU','kg',100.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT','Dãy: K1'),('VT_NVL01_K2_K2_T1_O01','K_NVL01','K2',1,'O-01','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K2_K2_T2_O02','K_NVL01','K2',2,'O-02','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K2_K2_T3_O03','K_NVL01','K2',3,'O-03','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K2_K2_T4_O04','K_NVL01','K2',4,'O-04','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K2_K2_T5_O05','K_NVL01','K2',5,'O-05','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K3_K3_T1_O01','K_NVL01','K3',1,'O-01','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K3_K3_T2_O02','K_NVL01','K3',2,'O-02','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K3_K3_T3_O03','K_NVL01','K3',3,'O-03','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K3_K3_T4_O04','K_NVL01','K3',4,'O-04','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K3_K3_T5_O05','K_NVL01','K3',5,'O-05','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K4_K4_T1_O01','K_NVL01','K4',1,'O-01','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K4_K4_T2_O02','K_NVL01','K4',2,'O-02','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K4_K4_T3_O03','K_NVL01','K4',3,'O-03','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K4_K4_T4_O04','K_NVL01','K4',4,'O-04','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL01_K4_K4_T5_O05','K_NVL01','K4',5,'O-05','NGUYEN_VAT_LIEU','kg',250000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L1_L1_T1_O01','K_NVL02','L1',1,'O-01','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L1_L1_T2_O02','K_NVL02','L1',2,'O-02','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L1_L1_T3_O03','K_NVL02','L1',3,'O-03','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L1_L1_T4_O04','K_NVL02','L1',4,'O-04','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L1_L1_T5_O05','K_NVL02','L1',5,'O-05','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L2_L2_T1_O01','K_NVL02','L2',1,'O-01','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L2_L2_T2_O02','K_NVL02','L2',2,'O-02','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L2_L2_T3_O03','K_NVL02','L2',3,'O-03','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L2_L2_T4_O04','K_NVL02','L2',4,'O-04','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L2_L2_T5_O05','K_NVL02','L2',5,'O-05','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L3_L3_T1_O01','K_NVL02','L3',1,'O-01','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L3_L3_T2_O02','K_NVL02','L3',2,'O-02','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L3_L3_T3_O03','K_NVL02','L3',3,'O-03','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L3_L3_T4_O04','K_NVL02','L3',4,'O-04','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L3_L3_T5_O05','K_NVL02','L3',5,'O-05','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L4_L4_T1_O01','K_NVL02','L4',1,'O-01','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L4_L4_T2_O02','K_NVL02','L4',2,'O-02','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L4_L4_T3_O03','K_NVL02','L4',3,'O-03','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L4_L4_T4_O04','K_NVL02','L4',4,'O-04','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL02_L4_L4_T5_O05','K_NVL02','L4',5,'O-05','NGUYEN_VAT_LIEU','kg',100000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H1_H1_T1_O01','K_NVL03','H1',1,'O-01','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H1_H1_T2_O02','K_NVL03','H1',2,'O-02','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H1_H1_T3_O03','K_NVL03','H1',3,'O-03','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H1_H1_T4_O04','K_NVL03','H1',4,'O-04','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H1_H1_T5_O05','K_NVL03','H1',5,'O-05','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H2_H2_T1_O01','K_NVL03','H2',1,'O-01','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H2_H2_T2_O02','K_NVL03','H2',2,'O-02','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H2_H2_T3_O03','K_NVL03','H2',3,'O-03','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H2_H2_T4_O04','K_NVL03','H2',4,'O-04','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H2_H2_T5_O05','K_NVL03','H2',5,'O-05','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H3_H3_T1_O01','K_NVL03','H3',1,'O-01','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H3_H3_T2_O02','K_NVL03','H3',2,'O-02','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H3_H3_T3_O03','K_NVL03','H3',3,'O-03','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H3_H3_T4_O04','K_NVL03','H3',4,'O-04','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL03_H3_H3_T5_O05','K_NVL03','H3',5,'O-05','NGUYEN_VAT_LIEU','kg',80000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B1_B1_T1_O01','K_NVL04','B1',1,'O-01','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B1_B1_T2_O02','K_NVL04','B1',2,'O-02','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B1_B1_T3_O03','K_NVL04','B1',3,'O-03','BAO_BI','cuộn',300000.000,60.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B1_B1_T4_O04','K_NVL04','B1',4,'O-04','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B1_B1_T5_O05','K_NVL04','B1',5,'O-05','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B2_B2_T1_O01','K_NVL04','B2',1,'O-01','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B2_B2_T2_O02','K_NVL04','B2',2,'O-02','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B2_B2_T3_O03','K_NVL04','B2',3,'O-03','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B2_B2_T4_O04','K_NVL04','B2',4,'O-04','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B2_B2_T5_O05','K_NVL04','B2',5,'O-05','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B3_B3_T1_O01','K_NVL04','B3',1,'O-01','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B3_B3_T2_O02','K_NVL04','B3',2,'O-02','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B3_B3_T3_O03','K_NVL04','B3',3,'O-03','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B3_B3_T4_O04','K_NVL04','B3',4,'O-04','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B3_B3_T5_O05','K_NVL04','B3',5,'O-05','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B4_B4_T1_O01','K_NVL04','B4',1,'O-01','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B4_B4_T2_O02','K_NVL04','B4',2,'O-02','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B4_B4_T3_O03','K_NVL04','B4',3,'O-03','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B4_B4_T4_O04','K_NVL04','B4',4,'O-04','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL04_B4_B4_T5_O05','K_NVL04','B4',5,'O-05','BAO_BI','cuộn',300000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D1_D1_T1_O01','K_NVL05','D1',1,'O-01','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D1_D1_T2_O02','K_NVL05','D1',2,'O-02','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D1_D1_T3_O03','K_NVL05','D1',3,'O-03','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D1_D1_T4_O04','K_NVL05','D1',4,'O-04','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D1_D1_T5_O05','K_NVL05','D1',5,'O-05','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D2_D2_T1_O01','K_NVL05','D2',1,'O-01','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D2_D2_T2_O02','K_NVL05','D2',2,'O-02','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D2_D2_T3_O03','K_NVL05','D2',3,'O-03','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D2_D2_T4_O04','K_NVL05','D2',4,'O-04','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D2_D2_T5_O05','K_NVL05','D2',5,'O-05','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D3_D3_T1_O01','K_NVL05','D3',1,'O-01','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D3_D3_T2_O02','K_NVL05','D3',2,'O-02','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D3_D3_T3_O03','K_NVL05','D3',3,'O-03','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D3_D3_T4_O04','K_NVL05','D3',4,'O-04','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_NVL05_D3_D3_T5_O05','K_NVL05','D3',5,'O-05','NGUYEN_VAT_LIEU','kg',150000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T1_T1_T1_O01','K_TP01','T1',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T1_T1_T2_O02','K_TP01','T1',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T1_T1_T3_O03','K_TP01','T1',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T1_T1_T4_O04','K_TP01','T1',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T1_T1_T5_O05','K_TP01','T1',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T2_T2_T1_O01','K_TP01','T2',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T2_T2_T2_O02','K_TP01','T2',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T2_T2_T3_O03','K_TP01','T2',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T2_T2_T4_O04','K_TP01','T2',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T2_T2_T5_O05','K_TP01','T2',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T3_T3_T1_O01','K_TP01','T3',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T3_T3_T2_O02','K_TP01','T3',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T3_T3_T3_O03','K_TP01','T3',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T3_T3_T4_O04','K_TP01','T3',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T3_T3_T5_O05','K_TP01','T3',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T4_T4_T1_O01','K_TP01','T4',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T4_T4_T2_O02','K_TP01','T4',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T4_T4_T3_O03','K_TP01','T4',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T4_T4_T4_O04','K_TP01','T4',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP01_T4_T4_T5_O05','K_TP01','T4',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T1_T1_T1_O01','K_TP02','T1',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T1_T1_T2_O02','K_TP02','T1',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T1_T1_T3_O03','K_TP02','T1',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T1_T1_T4_O04','K_TP02','T1',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T1_T1_T5_O05','K_TP02','T1',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T2_T2_T1_O01','K_TP02','T2',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T2_T2_T2_O02','K_TP02','T2',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T2_T2_T3_O03','K_TP02','T2',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T2_T2_T4_O04','K_TP02','T2',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T2_T2_T5_O05','K_TP02','T2',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T3_T3_T1_O01','K_TP02','T3',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T3_T3_T2_O02','K_TP02','T3',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T3_T3_T3_O03','K_TP02','T3',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T3_T3_T4_O04','K_TP02','T3',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T3_T3_T5_O05','K_TP02','T3',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T4_T4_T1_O01','K_TP02','T4',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T4_T4_T2_O02','K_TP02','T4',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T4_T4_T3_O03','K_TP02','T4',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T4_T4_T4_O04','K_TP02','T4',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP02_T4_T4_T5_O05','K_TP02','T4',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T1_T1_T1_O01','K_TP03','T1',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T1_T1_T2_O02','K_TP03','T1',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T1_T1_T3_O03','K_TP03','T1',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T1_T1_T4_O04','K_TP03','T1',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T1_T1_T5_O05','K_TP03','T1',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T2_T2_T1_O01','K_TP03','T2',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T2_T2_T2_O02','K_TP03','T2',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T2_T2_T3_O03','K_TP03','T2',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T2_T2_T4_O04','K_TP03','T2',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T2_T2_T5_O05','K_TP03','T2',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T3_T3_T1_O01','K_TP03','T3',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T3_T3_T2_O02','K_TP03','T3',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T3_T3_T3_O03','K_TP03','T3',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T3_T3_T4_O04','K_TP03','T3',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T3_T3_T5_O05','K_TP03','T3',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T4_T4_T1_O01','K_TP03','T4',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T4_T4_T2_O02','K_TP03','T4',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T4_T4_T3_O03','K_TP03','T4',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T4_T4_T4_O04','K_TP03','T4',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP03_T4_T4_T5_O05','K_TP03','T4',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T1_T1_T1_O01','K_TP04','T1',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T1_T1_T2_O02','K_TP04','T1',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T1_T1_T3_O03','K_TP04','T1',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T1_T1_T4_O04','K_TP04','T1',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T1_T1_T5_O05','K_TP04','T1',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T2_T2_T1_O01','K_TP04','T2',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T2_T2_T2_O02','K_TP04','T2',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T2_T2_T3_O03','K_TP04','T2',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T2_T2_T4_O04','K_TP04','T2',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T2_T2_T5_O05','K_TP04','T2',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T3_T3_T1_O01','K_TP04','T3',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T3_T3_T2_O02','K_TP04','T3',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T3_T3_T3_O03','K_TP04','T3',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T3_T3_T4_O04','K_TP04','T3',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T3_T3_T5_O05','K_TP04','T3',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T4_T4_T1_O01','K_TP04','T4',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T4_T4_T2_O02','K_TP04','T4',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T4_T4_T3_O03','K_TP04','T4',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T4_T4_T4_O04','K_TP04','T4',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP04_T4_T4_T5_O05','K_TP04','T4',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T1_T1_T1_O01','K_TP05','T1',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T1_T1_T2_O02','K_TP05','T1',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T1_T1_T3_O03','K_TP05','T1',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T1_T1_T4_O04','K_TP05','T1',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T1_T1_T5_O05','K_TP05','T1',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T2_T2_T1_O01','K_TP05','T2',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T2_T2_T2_O02','K_TP05','T2',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T2_T2_T3_O03','K_TP05','T2',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T2_T2_T4_O04','K_TP05','T2',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T2_T2_T5_O05','K_TP05','T2',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T3_T3_T1_O01','K_TP05','T3',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T3_T3_T2_O02','K_TP05','T3',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T3_T3_T3_O03','K_TP05','T3',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T3_T3_T4_O04','K_TP05','T3',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T3_T3_T5_O05','K_TP05','T3',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T4_T4_T1_O01','K_TP05','T4',1,'O-01','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T4_T4_T2_O02','K_TP05','T4',2,'O-02','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T4_T4_T3_O03','K_TP05','T4',3,'O-03','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T4_T4_T4_O04','K_TP05','T4',4,'O-04','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL),('VT_TP05_T4_T4_T5_O05','K_TP05','T4',5,'O-05','THANH_PHAM','hộp',200000.000,0.000,'HOAT_DONG',NULL,'LINH_HOAT',NULL);
/*!40000 ALTER TABLE `vi_tri_luu_kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `vw_hang_dang_ve`
--

DROP TABLE IF EXISTS `vw_hang_dang_ve`;
/*!50001 DROP VIEW IF EXISTS `vw_hang_dang_ve`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_hang_dang_ve` AS SELECT
 1 AS `maSKU`,
  1 AS `tenHang`,
  1 AS `donViTinh`,
  1 AS `hangDangVe` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `vw_qc_cong_viec_cho`
--

DROP TABLE IF EXISTS `vw_qc_cong_viec_cho`;
/*!50001 DROP VIEW IF EXISTS `vw_qc_cong_viec_cho`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_qc_cong_viec_cho` AS SELECT
 1 AS `loaiNghiepVu`,
  1 AS `maChungTu` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `vw_qc_ket_qua_moi_nhat`
--

DROP TABLE IF EXISTS `vw_qc_ket_qua_moi_nhat`;
/*!50001 DROP VIEW IF EXISTS `vw_qc_ket_qua_moi_nhat`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_qc_ket_qua_moi_nhat` AS SELECT
 1 AS `maPhieuQC`,
  1 AS `loaiNghiepVu`,
  1 AS `maChungTu`,
  1 AS `lanKiem`,
  1 AS `ketQuaQC`,
  1 AS `maNhanVienQC`,
  1 AS `ngayYeuCau`,
  1 AS `ngayKiemTra`,
  1 AS `ghiChu` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `vw_ton_kho_kha_dung`
--

DROP TABLE IF EXISTS `vw_ton_kho_kha_dung`;
/*!50001 DROP VIEW IF EXISTS `vw_ton_kho_kha_dung`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_ton_kho_kha_dung` AS SELECT
 1 AS `maSKU`,
  1 AS `tenHang`,
  1 AS `loaiHang`,
  1 AS `donViTinh`,
  1 AS `tonToiThieu`,
  1 AS `tongTonKhaDungLo`,
  1 AS `tongGiuChoLSX`,
  1 AS `tonKhaDung` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `vw_ton_kho_lo`
--

DROP TABLE IF EXISTS `vw_ton_kho_lo`;
/*!50001 DROP VIEW IF EXISTS `vw_ton_kho_lo`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_ton_kho_lo` AS SELECT
 1 AS `maLo`,
  1 AS `maViTri`,
  1 AS `maSKU`,
  1 AS `tenHang`,
  1 AS `donViTinh`,
  1 AS `maKho`,
  1 AS `tenKho`,
  1 AS `ngaySanXuat`,
  1 AS `ngayHetHan`,
  1 AS `trangThaiChatLuong`,
  1 AS `soLuongThucTe`,
  1 AS `soLuongGiuCho`,
  1 AS `tonKhaDungLo` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `xuong_san_xuat`
--

DROP TABLE IF EXISTS `xuong_san_xuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xuong_san_xuat` (
  `maXuong` varchar(20) NOT NULL,
  `tenXuong` varchar(150) NOT NULL,
  `maSKU` varchar(30) DEFAULT NULL,
  `viTri` varchar(255) DEFAULT NULL,
  `congSuat` decimal(15,3) DEFAULT NULL,
  `maKhoNVL` varchar(20) DEFAULT NULL,
  `trangThai` enum('HOAT_DONG','BAO_TRI','NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maXuong`),
  UNIQUE KEY `uq_xuong_sku` (`maSKU`),
  KEY `idx_xsx_khonvl` (`maKhoNVL`),
  CONSTRAINT `fk_xsx_khonvl` FOREIGN KEY (`maKhoNVL`) REFERENCES `kho` (`maKho`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_xuong_sku` FOREIGN KEY (`maSKU`) REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `xuong_san_xuat`
--

LOCK TABLES `xuong_san_xuat` WRITE;
/*!40000 ALTER TABLE `xuong_san_xuat` DISABLE KEYS */;
INSERT INTO `xuong_san_xuat` VALUES ('XSX001','Xưởng Sản Xuất Bánh Quy Bơ','SP001','Nhà máy Khu B - Tầng 1',50000.000,'K_NVL01','HOAT_DONG'),('XSX002','Xưởng Sản Xuất Kẹo Dẻo Trái Cây','SP002','Nhà máy Khu B - Tầng 2',40000.000,'K_NVL01','HOAT_DONG'),('XSX003','Xưởng Bánh Bông Lan Trứng Tươi','SP003','Nhà máy Khu B - Tầng 3',30000.000,'K_NVL02','HOAT_DONG'),('XSX004','Xưởng Sô-cô-la & Kẹo Hạnh Nhân','SP004','Nhà máy Khu C - Tầng 1',25000.000,'K_NVL02','HOAT_DONG'),('XSX005','Xưởng Kẹo Dừa Sấy Giòn','SP005','Nhà máy Khu C - Tầng 2',80000.000,'K_NVL04','HOAT_DONG');
/*!40000 ALTER TABLE `xuong_san_xuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'marvel_wms'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_qc_kiem_tra_chung_tu` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `sp_qc_kiem_tra_chung_tu`(IN `pLoai` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `pMaChungTu` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `pBatBuocDat` TINYINT)
BEGIN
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
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Final view structure for view `vw_hang_dang_ve`
--

/*!50001 DROP VIEW IF EXISTS `vw_hang_dang_ve`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */

/*!50001 VIEW `vw_hang_dang_ve` AS select `ct`.`maSKU` AS `maSKU`,`mh`.`tenHang` AS `tenHang`,`mh`.`donViTinh` AS `donViTinh`,sum(`ct`.`soLuongDat` - `ct`.`soLuongDaNhan`) AS `hangDangVe` from ((`chi_tiet_don_mua_hang` `ct` join `don_mua_hang` `dmh` on(`ct`.`maDonMua` = `dmh`.`maDonMua`)) join `mat_hang` `mh` on(`ct`.`maSKU` = `mh`.`maSKU`)) where `dmh`.`trangThai` in ('CHO_DUYET','DA_DUYET','DANG_GIAO') and `ct`.`soLuongDat` - `ct`.`soLuongDaNhan` > 0 group by `ct`.`maSKU`,`mh`.`tenHang`,`mh`.`donViTinh` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vw_qc_cong_viec_cho`
--

/*!50001 DROP VIEW IF EXISTS `vw_qc_cong_viec_cho`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */

/*!50001 VIEW `vw_qc_cong_viec_cho` AS select 'DE_NGHI_NHAP' AS `loaiNghiepVu`,`d`.`maDeNghi` AS `maChungTu` from (`de_nghi_dieu_phoi_nhap` `d` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'DE_NGHI_NHAP' and `q`.`maChungTu` = `d`.`maDeNghi`)) where (`d`.`trangThai` = 'CHO_QC' or `d`.`trangThai` = 'CHO_QLK' and `d`.`ketQuaQC` = 'KHONG_AP_DUNG') and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') union all select 'NHAP' AS `NHAP`,`p`.`maPhieuNhap` AS `maPhieuNhap` from (`phieu_nhap_kho` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'NHAP' and `q`.`maChungTu` = `p`.`maPhieuNhap`)) where `p`.`trangThai` = 'CHO_DIEU_PHOI' and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') union all select 'XUAT' AS `XUAT`,`p`.`maPhieuXuat` AS `maPhieuXuat` from (`phieu_xuat_kho` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'XUAT' and `q`.`maChungTu` = `p`.`maPhieuXuat`)) where `p`.`trangThai` = 'CHO_XUAT' and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') union all select 'TRA_VE' AS `TRA_VE`,`p`.`maBienBanTra` AS `maBienBanTra` from (`bien_ban_tra_hang` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'TRA_VE' and `q`.`maChungTu` = `p`.`maBienBanTra`)) where `p`.`trangThai` = 'CHO_XU_LY' and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') and !exists(select 1 from `de_nghi_dieu_phoi_nhap` `d` where `d`.`maBienBanTra` = `p`.`maBienBanTra` limit 1) union all select 'HANG_LOI' AS `HANG_LOI`,`p`.`maHangLoi` AS `maHangLoi` from (`hang_loi_hong` `p` left join `vw_qc_ket_qua_moi_nhat` `q` on(`q`.`loaiNghiepVu` = 'HANG_LOI' and `q`.`maChungTu` = `p`.`maHangLoi`)) where `p`.`trangThai` in ('CHO_XU_LY','DANG_XU_LY') and (`q`.`maPhieuQC` is null or `q`.`ketQuaQC` = 'CHO_KIEM') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vw_qc_ket_qua_moi_nhat`
--

/*!50001 DROP VIEW IF EXISTS `vw_qc_ket_qua_moi_nhat`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */

/*!50001 VIEW `vw_qc_ket_qua_moi_nhat` AS select `q`.`maPhieuQC` AS `maPhieuQC`,`q`.`loaiNghiepVu` AS `loaiNghiepVu`,`q`.`maChungTu` AS `maChungTu`,`q`.`lanKiem` AS `lanKiem`,`q`.`ketQuaQC` AS `ketQuaQC`,`q`.`maNhanVienQC` AS `maNhanVienQC`,`q`.`ngayYeuCau` AS `ngayYeuCau`,`q`.`ngayKiemTra` AS `ngayKiemTra`,`q`.`ghiChu` AS `ghiChu` from (`qc_phieu_kiem_tra` `q` join (select `qc_phieu_kiem_tra`.`loaiNghiepVu` AS `loaiNghiepVu`,`qc_phieu_kiem_tra`.`maChungTu` AS `maChungTu`,max(`qc_phieu_kiem_tra`.`lanKiem`) AS `lanMoiNhat` from `qc_phieu_kiem_tra` group by `qc_phieu_kiem_tra`.`loaiNghiepVu`,`qc_phieu_kiem_tra`.`maChungTu`) `lastqc` on(`lastqc`.`loaiNghiepVu` = `q`.`loaiNghiepVu` and `lastqc`.`maChungTu` = `q`.`maChungTu` and `lastqc`.`lanMoiNhat` = `q`.`lanKiem`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vw_ton_kho_kha_dung`
--

/*!50001 DROP VIEW IF EXISTS `vw_ton_kho_kha_dung`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */

/*!50001 VIEW `vw_ton_kho_kha_dung` AS select `mh`.`maSKU` AS `maSKU`,`mh`.`tenHang` AS `tenHang`,`mh`.`loaiHang` AS `loaiHang`,`mh`.`donViTinh` AS `donViTinh`,`mh`.`tonToiThieu` AS `tonToiThieu`,coalesce(`ton_lo`.`tongTonKhaDungLo`,0.000) AS `tongTonKhaDungLo`,coalesce(`giu_cho_lsx`.`tongGiuChoLSX`,0.000) AS `tongGiuChoLSX`,greatest(0.000,coalesce(`ton_lo`.`tongTonKhaDungLo`,0.000) - coalesce(`giu_cho_lsx`.`tongGiuChoLSX`,0.000)) AS `tonKhaDung` from ((`mat_hang` `mh` left join (select `vw_ton_kho_lo`.`maSKU` AS `maSKU`,sum(`vw_ton_kho_lo`.`tonKhaDungLo`) AS `tongTonKhaDungLo` from `vw_ton_kho_lo` group by `vw_ton_kho_lo`.`maSKU`) `ton_lo` on(`mh`.`maSKU` = `ton_lo`.`maSKU`)) left join (select `nvl`.`maSKU` AS `maSKU`,sum(`nvl`.`soLuongCanCap` - `nvl`.`soLuongDaPhanBo`) AS `tongGiuChoLSX` from (`nvl_can_cap_lenh_sx` `nvl` join `lenh_san_xuat` `lsx` on(`nvl`.`maLenhSX` = `lsx`.`maLenhSX`)) where `lsx`.`trangThai` in ('DA_PHAT','DANG_PHAN_BO') and `nvl`.`soLuongCanCap` - `nvl`.`soLuongDaPhanBo` > 0 group by `nvl`.`maSKU`) `giu_cho_lsx` on(`mh`.`maSKU` = `giu_cho_lsx`.`maSKU`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vw_ton_kho_lo`
--

/*!50001 DROP VIEW IF EXISTS `vw_ton_kho_lo`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */

/*!50001 VIEW `vw_ton_kho_lo` AS select `tk`.`maLo` AS `maLo`,`tk`.`maViTri` AS `maViTri`,`lh`.`maSKU` AS `maSKU`,`mh`.`tenHang` AS `tenHang`,`mh`.`donViTinh` AS `donViTinh`,`vt`.`maKho` AS `maKho`,`k`.`tenKho` AS `tenKho`,`lh`.`ngaySanXuat` AS `ngaySanXuat`,`lh`.`ngayHetHan` AS `ngayHetHan`,`lh`.`trangThaiChatLuong` AS `trangThaiChatLuong`,`tk`.`soLuongThucTe` AS `soLuongThucTe`,`tk`.`soLuongGiuCho` AS `soLuongGiuCho`,`tk`.`soLuongThucTe` - `tk`.`soLuongGiuCho` AS `tonKhaDungLo` from ((((`ton_kho` `tk` join `lo_hang` `lh` on(`tk`.`maLo` = `lh`.`maLo`)) join `mat_hang` `mh` on(`lh`.`maSKU` = `mh`.`maSKU`)) join `vi_tri_luu_kho` `vt` on(`tk`.`maViTri` = `vt`.`maViTri`)) join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) where `lh`.`trangThaiChatLuong` = 'DAT' and (`lh`.`ngayHetHan` is null or `lh`.`ngayHetHan` >= curdate()) and `tk`.`soLuongThucTe` - `tk`.`soLuongGiuCho` > 0 */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-05  2:47:47
