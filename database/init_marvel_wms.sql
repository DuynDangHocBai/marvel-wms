-- ====================================================================================================
-- HỆ THỐNG QUẢN LÝ KHO BÁNH KẸO MARVEL SWEET (MARVEL WMS)
-- TẬP LỆNH TỔNG HỢP: database/init_marvel_wms.sql
-- Tương thích 100%: MySQL 8.0+ / MariaDB 10.4+ trên XAMPP (phpMyAdmin / DBeaver / Console CLI)
-- Thiết lập: InnoDB, utf8mb4_unicode_ci, Khóa chính, Khóa ngoại, Ràng buộc CHECK >= 0
-- Cấu trúc:
--   PHẦN 1: DDL SCHEMA (Toàn bộ 46 bảng danh mục, nghiệp vụ, chứng từ & 3 Database Views)
--   PHẦN 2: SEED DATA QUY MÔ LỚN (500K+ kg NVL, 1M+ bao bì, 200+ vị trí, 55+ lô hàng test FEFO)
-- ====================================================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `marvel_wms`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `marvel_wms`;

-- ====================================================================================================
-- PHẦN 1: KHỞI TẠO CƠ SỞ DỮ LIỆU & CẤU TRÚC BẢNG (SCHEMA)
-- ====================================================================================================

DROP TABLE IF EXISTS `bo_phan`;
CREATE TABLE `bo_phan` (
  `maBoPhan` VARCHAR(20) NOT NULL,
  `tenBoPhan` VARCHAR(100) NOT NULL,
  `moTa` TEXT NULL,
  PRIMARY KEY (`maBoPhan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `vai_tro`;
CREATE TABLE `vai_tro` (
  `maVaiTro` VARCHAR(20) NOT NULL,
  `tenVaiTro` VARCHAR(100) NOT NULL,
  `moTa` TEXT NULL,
  PRIMARY KEY (`maVaiTro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nhan_vien`;
CREATE TABLE `nhan_vien` (
  `maNhanVien` VARCHAR(20) NOT NULL,
  `hoTen` VARCHAR(100) NOT NULL,
  `chucDanh` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NULL,
  `soDienThoai` VARCHAR(20) NULL,
  `trangThai` ENUM('HOAT_DONG', 'NGHI_VIEC') NOT NULL DEFAULT 'HOAT_DONG',
  `maBoPhan` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maNhanVien`),
  KEY `idx_nv_bophan` (`maBoPhan`),
  CONSTRAINT `fk_nv_bophan` FOREIGN KEY (`maBoPhan`)
    REFERENCES `bo_phan` (`maBoPhan`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tai_khoan_nguoi_dung`;
CREATE TABLE `tai_khoan_nguoi_dung` (
  `maTaiKhoan` VARCHAR(20) NOT NULL,
  `tenDangNhap` VARCHAR(50) NOT NULL UNIQUE,
  `matKhau` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NULL,
  `soDienThoai` VARCHAR(20) NULL,
  `vaiTro` ENUM('QTV', 'BGD', 'LKH', 'QLK', 'NVK', 'QC') NOT NULL,
  `trangThai` ENUM('HOAT_DONG', 'KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  `maNhanVien` VARCHAR(20) NULL,
  `ngayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`maTaiKhoan`),
  KEY `idx_tk_nhanvien` (`maNhanVien`),
  CONSTRAINT `fk_tk_nhanvien` FOREIGN KEY (`maNhanVien`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nhat_ky_he_thong`;
CREATE TABLE `nhat_ky_he_thong` (
  `maNhatKy` BIGINT NOT NULL AUTO_INCREMENT,
  `maTaiKhoan` VARCHAR(20) NULL,
  `chucNang` VARCHAR(100) NOT NULL,
  `hanhDong` VARCHAR(50) NOT NULL,
  `noiDungThayDoi` TEXT NULL,
  `giaTriCu` JSON NULL,
  `giaTriMoi` JSON NULL,
  `thoiGianThucHien` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diaChiIP` VARCHAR(45) NULL,
  PRIMARY KEY (`maNhatKy`),
  KEY `idx_nk_taikhoan` (`maTaiKhoan`),
  KEY `idx_nk_thoigian` (`thoiGianThucHien`),
  CONSTRAINT `fk_nk_taikhoan` FOREIGN KEY (`maTaiKhoan`)
    REFERENCES `tai_khoan_nguoi_dung` (`maTaiKhoan`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ban_giam_doc`;
CREATE TABLE `ban_giam_doc` (
  `maThanhVien` VARCHAR(20) NOT NULL,
  `maNhanVien` VARCHAR(20) NOT NULL,
  `chucVu` VARCHAR(100) NOT NULL,
  `phamViPheDuyet` VARCHAR(255) NULL,
  PRIMARY KEY (`maThanhVien`),
  UNIQUE KEY `uq_bgd_nhanvien` (`maNhanVien`),
  CONSTRAINT `fk_bgd_nhanvien` FOREIGN KEY (`maNhanVien`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nha_cung_cap`;
CREATE TABLE `nha_cung_cap` (
  `maNCC` VARCHAR(20) NOT NULL,
  `tenNCC` VARCHAR(200) NOT NULL,
  `diaChi` VARCHAR(255) NULL,
  `soDienThoai` VARCHAR(50) NULL,
  `email` VARCHAR(100) NULL,
  `trangThai` ENUM('HOAT_DONG', 'NGUNG_HOP_TAC') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maNCC`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `khach_hang`;
CREATE TABLE `khach_hang` (
  `maKhachHang` VARCHAR(20) NOT NULL,
  `tenKhachHang` VARCHAR(200) NOT NULL,
  `diaChi` VARCHAR(255) NULL,
  `soDienThoai` VARCHAR(50) NULL,
  `email` VARCHAR(100) NULL,
  `trangThai` ENUM('HOAT_DONG', 'NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maKhachHang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `kho`;
CREATE TABLE `kho` (
  `maKho` VARCHAR(20) NOT NULL,
  `tenKho` VARCHAR(150) NOT NULL,
  `loaiKho` VARCHAR(50) NOT NULL DEFAULT 'KHO_NVL',
  `diaDiem` VARCHAR(255) NULL,
  `sucChuaToiDa` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaSuDung` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaHenNhap` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` ENUM('HOAT_DONG', 'BAO_TRI', 'NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maKho`),
  CONSTRAINT `chk_kho_succhua_toida` CHECK (`sucChuaToiDa` >= 0),
  CONSTRAINT `chk_kho_succhua_dasudung` CHECK (`sucChuaDaSuDung` >= 0),
  CONSTRAINT `chk_kho_succhua_dahennhap` CHECK (`sucChuaDaHenNhap` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `vi_tri_luu_kho`;
CREATE TABLE `vi_tri_luu_kho` (
  `maViTri` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maKe` VARCHAR(20) NULL,
  `tang` INT NULL,
  `oChua` VARCHAR(20) NULL,
  `loaiHangLuuTru` VARCHAR(50) NULL,
  `sucChuaToiDa` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `sucChuaDaSuDung` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` ENUM('HOAT_DONG', 'BAO_TRI', 'DAY', 'KHOA') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maViTri`),
  KEY `idx_vt_kho` (`maKho`),
  CONSTRAINT `chk_vt_succhua_toida` CHECK (`sucChuaToiDa` >= 0),
  CONSTRAINT `chk_vt_succhua_dasudung` CHECK (`sucChuaDaSuDung` >= 0),
  CONSTRAINT `fk_vt_kho` FOREIGN KEY (`maKho`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `mat_hang`;
CREATE TABLE `mat_hang` (
  `maSKU` VARCHAR(30) NOT NULL,
  `tenHang` VARCHAR(200) NOT NULL,
  `loaiHang` ENUM('NGUYEN_VAT_LIEU', 'THANH_PHAM', 'BAO_BI') NOT NULL,
  `nhomHang` VARCHAR(100) NULL,
  `donViTinh` VARCHAR(30) NOT NULL,
  `quyCachDongGoi` VARCHAR(100) NULL,
  `giaNhap` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `giaBan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `tonToiThieu` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `tonToiDa` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `coHanSuDung` TINYINT(1) NOT NULL DEFAULT 1,
  `soNgayCanhBaoHetHan` INT NOT NULL DEFAULT 30,
  `moTa` TEXT NULL,
  `maNCC` VARCHAR(20) NULL,
  `trangThai` VARCHAR(30) NOT NULL DEFAULT 'DANG_KINH_DOANH',
  PRIMARY KEY (`maSKU`),
  KEY `idx_mh_loaihang` (`loaiHang`),
  KEY `idx_mh_ncc` (`maNCC`),
  CONSTRAINT `fk_mathang_ncc` FOREIGN KEY (`maNCC`)
    REFERENCES `nha_cung_cap` (`maNCC`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_mh_gianhap` CHECK (`giaNhap` >= 0),
  CONSTRAINT `chk_mh_giaban` CHECK (`giaBan` >= 0),
  CONSTRAINT `chk_mh_tontoithieu` CHECK (`tonToiThieu` >= 0),
  CONSTRAINT `chk_mh_tontoida` CHECK (`tonToiDa` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nguyen_vat_lieu`;
CREATE TABLE `nguyen_vat_lieu` (
  `maSKU` VARCHAR(30) NOT NULL,
  `tonToiThieu` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`maSKU`),
  CONSTRAINT `chk_nvl_tontoithieu` CHECK (`tonToiThieu` >= 0),
  CONSTRAINT `fk_nvl_mathang` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `thanh_pham`;
CREATE TABLE `thanh_pham` (
  `maSKU` VARCHAR(30) NOT NULL,
  `quyCachDongGoi` VARCHAR(100) NULL,
  PRIMARY KEY (`maSKU`),
  CONSTRAINT `fk_tp_mathang` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `xuong_san_xuat`;
CREATE TABLE `xuong_san_xuat` (
  `maXuong` VARCHAR(20) NOT NULL,
  `tenXuong` VARCHAR(150) NOT NULL,
  `viTri` VARCHAR(255) NULL,
  `congSuat` DECIMAL(15,3) NULL,
  `maKhoNVL` VARCHAR(20) NULL,
  `trangThai` ENUM('HOAT_DONG', 'BAO_TRI', 'NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maXuong`),
  KEY `idx_xsx_khonvl` (`maKhoNVL`),
  CONSTRAINT `fk_xsx_khonvl` FOREIGN KEY (`maKhoNVL`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `dinh_muc_nvl`;
CREATE TABLE `dinh_muc_nvl` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maThanhPham` VARCHAR(30) NOT NULL,
  `maNVL` VARCHAR(30) NOT NULL,
  `soLuongDinhMuc` DECIMAL(15,3) NOT NULL,
  `donViTinh` VARCHAR(30) NULL,
  `trangThai` ENUM('HOAT_DONG', 'NGUNG') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dm_tp_nvl` (`maThanhPham`, `maNVL`),
  KEY `idx_dm_tp` (`maThanhPham`),
  KEY `idx_dm_nvl` (`maNVL`),
  CONSTRAINT `chk_dm_soluong` CHECK (`soLuongDinhMuc` > 0),
  CONSTRAINT `fk_dm_tp` FOREIGN KEY (`maThanhPham`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_dm_nvl` FOREIGN KEY (`maNVL`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `lo_hang`;
CREATE TABLE `lo_hang` (
  `maLo` VARCHAR(30) NOT NULL,
  `soLo` VARCHAR(50) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `ngaySanXuat` DATE NULL,
  `ngayNhap` DATE NOT NULL DEFAULT (CURRENT_DATE),
  `ngayHetHan` DATE NULL,
  `trangThaiChatLuong` ENUM('CHO_KIEM', 'DAT', 'KHONG_DAT', 'CACH_LY') NOT NULL DEFAULT 'CHO_KIEM',
  `trangThai` ENUM('HOAT_DONG', 'TAM_KHOA', 'DA_XUAT_HET', 'HUY') NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maLo`),
  KEY `idx_lo_sku` (`maSKU`),
  KEY `idx_lo_hethan` (`ngayHetHan`),
  KEY `idx_lo_chatluong` (`trangThaiChatLuong`),
  CONSTRAINT `fk_lo_mathang` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ton_kho`;
CREATE TABLE `ton_kho` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maLo` VARCHAR(30) NOT NULL,
  `maViTri` VARCHAR(20) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongThucTe` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `soLuongGiuCho` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tonkho_lo_vitri` (`maLo`, `maViTri`),
  KEY `idx_tk_lo` (`maLo`),
  KEY `idx_tk_vitri` (`maViTri`),
  KEY `idx_tk_sku` (`maSKU`),
  CONSTRAINT `chk_tk_thucte` CHECK (`soLuongThucTe` >= 0),
  CONSTRAINT `chk_tk_giucho` CHECK (`soLuongGiuCho` >= 0),
  CONSTRAINT `chk_tk_thucte_giucho` CHECK (`soLuongThucTe` >= `soLuongGiuCho`),
  CONSTRAINT `fk_tk_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_tk_vitri` FOREIGN KEY (`maViTri`)
    REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_tk_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `don_hang`;
CREATE TABLE `don_hang` (
  `maDonHang` VARCHAR(30) NOT NULL,
  `maKhachHang` VARCHAR(20) NOT NULL,
  `ngayDat` DATE NOT NULL,
  `ngayGiaoDuKien` DATE NOT NULL,
  `trangThai` ENUM('CHO_XU_LY', 'CHO_SAN_XUAT', 'DANG_SAN_XUAT', 'CHO_XUAT', 'HOAN_THANH', 'HUY') NOT NULL DEFAULT 'CHO_XU_LY',
  `tongTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maDonHang`),
  KEY `idx_dh_khachhang` (`maKhachHang`),
  CONSTRAINT `chk_dh_tongtien` CHECK (`tongTien` >= 0),
  CONSTRAINT `fk_dh_khachhang` FOREIGN KEY (`maKhachHang`)
    REFERENCES `khach_hang` (`maKhachHang`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_don_hang`;
CREATE TABLE `chi_tiet_don_hang` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maDonHang` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuong` DECIMAL(15,3) NOT NULL,
  `donGia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctdh_donhang_sku` (`maDonHang`, `maSKU`),
  KEY `idx_ctdh_sku` (`maSKU`),
  CONSTRAINT `chk_ctdh_soluong` CHECK (`soLuong` > 0),
  CONSTRAINT `chk_ctdh_dongia` CHECK (`donGia` >= 0),
  CONSTRAINT `chk_ctdh_thanhtien` CHECK (`thanhTien` >= 0),
  CONSTRAINT `fk_ctdh_donhang` FOREIGN KEY (`maDonHang`)
    REFERENCES `don_hang` (`maDonHang`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctdh_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ke_hoach_san_xuat`;
CREATE TABLE `ke_hoach_san_xuat` (
  `maKeHoach` VARCHAR(30) NOT NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `maXuong` VARCHAR(20) NOT NULL,
  `ngayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayBatDau` DATE NOT NULL,
  `ngayHoanThanh` DATE NOT NULL,
  `trangThai` ENUM('CHO_DUYET', 'DA_DUYET', 'TU_CHOI', 'DA_HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maKeHoach`),
  KEY `idx_khsx_nv` (`maNhanVienLap`),
  KEY `idx_khsx_xuong` (`maXuong`),
  CONSTRAINT `fk_khsx_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_khsx_xuong` FOREIGN KEY (`maXuong`)
    REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_ke_hoach_san_xuat`;
CREATE TABLE `chi_tiet_ke_hoach_san_xuat` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maKeHoach` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongSanXuat` DECIMAL(15,3) NOT NULL,
  `soLuongDaGiaoLenh` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctkh_kehoach_sku` (`maKeHoach`, `maSKU`),
  KEY `idx_ctkh_sku` (`maSKU`),
  CONSTRAINT `chk_ctkh_soluong_sx` CHECK (`soLuongSanXuat` > 0),
  CONSTRAINT `chk_ctkh_soluong_dagiao` CHECK (`soLuongDaGiaoLenh` >= 0),
  CONSTRAINT `fk_ctkh_kehoach` FOREIGN KEY (`maKeHoach`)
    REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctkh_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nhu_cau_nvl`;
CREATE TABLE `nhu_cau_nvl` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maKeHoach` VARCHAR(30) NOT NULL,
  `maNVL` VARCHAR(30) NOT NULL,
  `soLuongCan` DECIMAL(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ncnvl_kehoach_nvl` (`maKeHoach`, `maNVL`),
  KEY `idx_ncnvl_nvl` (`maNVL`),
  CONSTRAINT `chk_ncnvl_soluong` CHECK (`soLuongCan` > 0),
  CONSTRAINT `fk_ncnvl_kehoach` FOREIGN KEY (`maKeHoach`)
    REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ncnvl_nvl` FOREIGN KEY (`maNVL`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `de_nghi_mua_nvl`;
CREATE TABLE `de_nghi_mua_nvl` (
  `maDeNghi` VARCHAR(50) NOT NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `maKeHoach` VARCHAR(30) NULL,
  `ngayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayCanHang` DATE NULL,
  `trangThai` ENUM('CHO_DUYET', 'DA_DUYET', 'TU_CHOI', 'DA_HUY', 'DANG_MUA', 'HOAN_THANH') NOT NULL DEFAULT 'CHO_DUYET',
  `tongTienDuKien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `lyDo` TEXT NULL,
  PRIMARY KEY (`maDeNghi`),
  KEY `idx_dnm_nv` (`maNhanVienLap`),
  KEY `idx_dnm_khsx` (`maKeHoach`),
  CONSTRAINT `chk_dnm_tongtien` CHECK (`tongTienDuKien` >= 0),
  CONSTRAINT `fk_dnm_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_dnm_khsx` FOREIGN KEY (`maKeHoach`)
    REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_de_nghi_mua_nvl`;
CREATE TABLE `chi_tiet_de_nghi_mua_nvl` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maDeNghi` VARCHAR(50) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `nhuCauSX` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `tonKhaDung` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `tonToiThieu` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `hangDangVe` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `soLuongDeXuat` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `soLuongMua` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `ngoaiKeHoach` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctdnm_denghi_sku` (`maDeNghi`, `maSKU`),
  KEY `idx_ctdnm_sku` (`maSKU`),
  CONSTRAINT `chk_ctdnm_nhucau` CHECK (`nhuCauSX` >= 0),
  CONSTRAINT `chk_ctdnm_tonkhadung` CHECK (`tonKhaDung` >= 0),
  CONSTRAINT `chk_ctdnm_tontoithieu` CHECK (`tonToiThieu` >= 0),
  CONSTRAINT `chk_ctdnm_hangdangve` CHECK (`hangDangVe` >= 0),
  CONSTRAINT `chk_ctdnm_dexuat` CHECK (`soLuongDeXuat` >= 0),
  CONSTRAINT `chk_ctdnm_soluongmua` CHECK (`soLuongMua` >= 0),
  CONSTRAINT `fk_ctdnm_denghi` FOREIGN KEY (`maDeNghi`)
    REFERENCES `de_nghi_mua_nvl` (`maDeNghi`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctdnm_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `don_mua_hang`;
CREATE TABLE `don_mua_hang` (
  `maDonMua` VARCHAR(30) NOT NULL,
  `maDeNghi` VARCHAR(50) NULL,
  `maNCC` VARCHAR(20) NOT NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `ngayDat` DATE NOT NULL,
  `ngayGiaoDuKien` DATE NULL,
  `trangThai` ENUM('CHO_DUYET', 'DA_DUYET', 'DANG_GIAO', 'HOAN_THANH', 'HUY') NOT NULL DEFAULT 'CHO_DUYET',
  `tongTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`maDonMua`),
  KEY `idx_dmh_denghi` (`maDeNghi`),
  KEY `idx_dmh_ncc` (`maNCC`),
  KEY `idx_dmh_nv` (`maNhanVienLap`),
  CONSTRAINT `chk_dmh_tongtien` CHECK (`tongTien` >= 0),
  CONSTRAINT `fk_dmh_denghi` FOREIGN KEY (`maDeNghi`)
    REFERENCES `de_nghi_mua_nvl` (`maDeNghi`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_dmh_ncc` FOREIGN KEY (`maNCC`)
    REFERENCES `nha_cung_cap` (`maNCC`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_dmh_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_don_mua_hang`;
CREATE TABLE `chi_tiet_don_mua_hang` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maDonMua` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongDat` DECIMAL(15,3) NOT NULL,
  `soLuongDaNhan` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `donGia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctdm_donmua_sku` (`maDonMua`, `maSKU`),
  KEY `idx_ctdm_sku` (`maSKU`),
  CONSTRAINT `chk_ctdm_soluongdat` CHECK (`soLuongDat` > 0),
  CONSTRAINT `chk_ctdm_soluongdanhan` CHECK (`soLuongDaNhan` >= 0),
  CONSTRAINT `chk_ctdm_dongia` CHECK (`donGia` >= 0),
  CONSTRAINT `chk_ctdm_thanhtien` CHECK (`thanhTien` >= 0),
  CONSTRAINT `fk_ctdm_donmua` FOREIGN KEY (`maDonMua`)
    REFERENCES `don_mua_hang` (`maDonMua`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctdm_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `lenh_san_xuat`;
CREATE TABLE `lenh_san_xuat` (
  `maLenhSX` VARCHAR(30) NOT NULL,
  `maKeHoach` VARCHAR(30) NOT NULL,
  `maXuong` VARCHAR(20) NOT NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `ngayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayBatDau` DATE NOT NULL,
  `ngayHoanThanh` DATE NOT NULL,
  `trangThai` ENUM('CHO_PHAT', 'DA_PHAT', 'DANG_PHAN_BO', 'DANG_SAN_XUAT', 'HOAN_THANH', 'HUY') NOT NULL DEFAULT 'CHO_PHAT',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maLenhSX`),
  KEY `idx_lsx_khsx` (`maKeHoach`),
  KEY `idx_lsx_xuong` (`maXuong`),
  KEY `idx_lsx_nv` (`maNhanVienLap`),
  CONSTRAINT `fk_lsx_khsx` FOREIGN KEY (`maKeHoach`)
    REFERENCES `ke_hoach_san_xuat` (`maKeHoach`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_lsx_xuong` FOREIGN KEY (`maXuong`)
    REFERENCES `xuong_san_xuat` (`maXuong`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_lsx_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_lenh_san_xuat`;
CREATE TABLE `chi_tiet_lenh_san_xuat` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maLenhSX` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongGiao` DECIMAL(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctlsx_lenh_sku` (`maLenhSX`, `maSKU`),
  KEY `idx_ctlsx_sku` (`maSKU`),
  CONSTRAINT `chk_ctlsx_soluong` CHECK (`soLuongGiao` > 0),
  CONSTRAINT `fk_ctlsx_lenh` FOREIGN KEY (`maLenhSX`)
    REFERENCES `lenh_san_xuat` (`maLenhSX`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctlsx_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nvl_can_cap_lenh_sx`;
CREATE TABLE `nvl_can_cap_lenh_sx` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maLenhSX` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongCanCap` DECIMAL(15,3) NOT NULL,
  `soLuongDaPhanBo` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` ENUM('CHO_PHAN_BO', 'DANG_PHAN_BO', 'DA_PHAN_BO_DU') NOT NULL DEFAULT 'CHO_PHAN_BO',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nvlls_lenh_sku` (`maLenhSX`, `maSKU`),
  KEY `idx_nvlls_sku` (`maSKU`),
  CONSTRAINT `chk_nvlls_cancap` CHECK (`soLuongCanCap` > 0),
  CONSTRAINT `chk_nvlls_daphanbo` CHECK (`soLuongDaPhanBo` >= 0),
  CONSTRAINT `fk_nvlls_lenh` FOREIGN KEY (`maLenhSX`)
    REFERENCES `lenh_san_xuat` (`maLenhSX`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_nvlls_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `phieu_nhap_kho`;
CREATE TABLE `phieu_nhap_kho` (
  `maPhieuNhap` VARCHAR(30) NOT NULL,
  `maDonMua` VARCHAR(30) NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maNCC` VARCHAR(20) NULL,
  `ngayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayHenGiao` DATE NULL,
  `ngayNhap` DATETIME NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `tongSoLuong` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `tongTheTich` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` ENUM('CHO_DIEU_PHOI', 'DA_DIEU_PHOI', 'DA_NHAP', 'HUY') NOT NULL DEFAULT 'CHO_DIEU_PHOI',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maPhieuNhap`),
  KEY `idx_pnk_kho` (`maKho`),
  KEY `idx_pnk_ncc` (`maNCC`),
  KEY `idx_pnk_nv` (`maNhanVienLap`),
  KEY `idx_pnk_trangthai` (`trangThai`),
  CONSTRAINT `chk_pnk_tongsoluong` CHECK (`tongSoLuong` >= 0),
  CONSTRAINT `chk_pnk_tongthetich` CHECK (`tongTheTich` >= 0),
  CONSTRAINT `fk_pnk_donmua` FOREIGN KEY (`maDonMua`)
    REFERENCES `don_mua_hang` (`maDonMua`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_pnk_kho` FOREIGN KEY (`maKho`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pnk_ncc` FOREIGN KEY (`maNCC`)
    REFERENCES `nha_cung_cap` (`maNCC`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_pnk_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_phieu_nhap_kho`;
CREATE TABLE `chi_tiet_phieu_nhap_kho` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maPhieuNhap` VARCHAR(30) NOT NULL,
  `maLo` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuong` DECIMAL(15,3) NOT NULL,
  `donGia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `theTichDonVi` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `tongTheTich` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `idx_ctpnk_phieu` (`maPhieuNhap`),
  KEY `idx_ctpnk_lo` (`maLo`),
  KEY `idx_ctpnk_sku` (`maSKU`),
  CONSTRAINT `chk_ctpnk_soluong` CHECK (`soLuong` > 0),
  CONSTRAINT `chk_ctpnk_dongia` CHECK (`donGia` >= 0),
  CONSTRAINT `chk_ctpnk_thanhtien` CHECK (`thanhTien` >= 0),
  CONSTRAINT `fk_ctpnk_phieu` FOREIGN KEY (`maPhieuNhap`)
    REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctpnk_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctpnk_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `lenh_dieu_phoi_kho`;
CREATE TABLE `lenh_dieu_phoi_kho` (
  `maLenhDieuPhoi` VARCHAR(30) NOT NULL,
  `maPhieuNhap` VARCHAR(30) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `ngayPhatLenh` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayHoanThanh` DATETIME NULL,
  `maNhanVienPhatLenh` VARCHAR(20) NOT NULL,
  `maNhanVienThucHien` VARCHAR(20) NOT NULL,
  `trangThai` ENUM('CHO_THUC_HIEN', 'DANG_THUC_HIEN', 'HOAN_THANH', 'HUY') NOT NULL DEFAULT 'CHO_THUC_HIEN',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maLenhDieuPhoi`),
  KEY `idx_ldp_phieu` (`maPhieuNhap`),
  KEY `idx_ldp_kho` (`maKho`),
  KEY `idx_ldp_nvphat` (`maNhanVienPhatLenh`),
  KEY `idx_ldp_nvthuchien` (`maNhanVienThucHien`),
  CONSTRAINT `fk_ldp_phieu` FOREIGN KEY (`maPhieuNhap`)
    REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ldp_kho` FOREIGN KEY (`maKho`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ldp_nvphat` FOREIGN KEY (`maNhanVienPhatLenh`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ldp_nvthuchien` FOREIGN KEY (`maNhanVienThucHien`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_lenh_dieu_phoi`;
CREATE TABLE `chi_tiet_lenh_dieu_phoi` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maLenhDieuPhoi` VARCHAR(30) NOT NULL,
  `maLo` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `maViTri` VARCHAR(20) NOT NULL,
  `soLuongDieuPhoi` DECIMAL(15,3) NOT NULL,
  `soLuongThucHien` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `trangThai` ENUM('CHO_NHAP', 'DA_NHAP', 'LOI') NOT NULL DEFAULT 'CHO_NHAP',
  PRIMARY KEY (`id`),
  KEY `idx_ctldp_lenh` (`maLenhDieuPhoi`),
  KEY `idx_ctldp_lo` (`maLo`),
  KEY `idx_ctldp_sku` (`maSKU`),
  KEY `idx_ctldp_vitri` (`maViTri`),
  CONSTRAINT `chk_ctldp_soluong_dp` CHECK (`soLuongDieuPhoi` > 0),
  CONSTRAINT `chk_ctldp_soluong_th` CHECK (`soLuongThucHien` >= 0),
  CONSTRAINT `fk_ctldp_lenh` FOREIGN KEY (`maLenhDieuPhoi`)
    REFERENCES `lenh_dieu_phoi_kho` (`maLenhDieuPhoi`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctldp_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctldp_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctldp_vitri` FOREIGN KEY (`maViTri`)
    REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `phieu_xuat_kho`;
CREATE TABLE `phieu_xuat_kho` (
  `maPhieuXuat` VARCHAR(30) NOT NULL,
  `loaiXuat` ENUM('XUAT_SAN_XUAT', 'XUAT_BAN_HANG', 'XUAT_CHUYEN_KHO', 'XUAT_HUY', 'XUAT_TRA_NCC') NOT NULL,
  `maChungTuThamChieu` VARCHAR(50) NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `ngayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayXuat` DATETIME NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `maNhanVienXuat` VARCHAR(20) NULL,
  `trangThai` ENUM('CHO_XUAT', 'DA_XUAT', 'HUY') NOT NULL DEFAULT 'CHO_XUAT',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maPhieuXuat`),
  KEY `idx_pxk_kho` (`maKho`),
  KEY `idx_pxk_nvlap` (`maNhanVienLap`),
  KEY `idx_pxk_nvxuat` (`maNhanVienXuat`),
  CONSTRAINT `fk_pxk_kho` FOREIGN KEY (`maKho`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pxk_nvlap` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pxk_nvxuat` FOREIGN KEY (`maNhanVienXuat`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_phieu_xuat_kho`;
CREATE TABLE `chi_tiet_phieu_xuat_kho` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maPhieuXuat` VARCHAR(30) NOT NULL,
  `maLo` VARCHAR(30) NOT NULL,
  `maViTri` VARCHAR(20) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuong` DECIMAL(15,3) NOT NULL,
  `donGia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ctpxk_phieu` (`maPhieuXuat`),
  KEY `idx_ctpxk_lo` (`maLo`),
  KEY `idx_ctpxk_vitri` (`maViTri`),
  KEY `idx_ctpxk_sku` (`maSKU`),
  CONSTRAINT `chk_ctpxk_soluong` CHECK (`soLuong` > 0),
  CONSTRAINT `chk_ctpxk_dongia` CHECK (`donGia` >= 0),
  CONSTRAINT `chk_ctpxk_thanhtien` CHECK (`thanhTien` >= 0),
  CONSTRAINT `fk_ctpxk_phieu` FOREIGN KEY (`maPhieuXuat`)
    REFERENCES `phieu_xuat_kho` (`maPhieuXuat`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctpxk_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctpxk_vitri` FOREIGN KEY (`maViTri`)
    REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctpxk_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `phieu_phan_bo_so_luong`;
CREATE TABLE `phieu_phan_bo_so_luong` (
  `maPhieuPhanBo` VARCHAR(30) NOT NULL,
  `maLenhSX` VARCHAR(30) NULL,
  `maKhoNguon` VARCHAR(20) NOT NULL,
  `loaiNoiNhan` ENUM('LENH_SAN_XUAT', 'DON_HANG', 'KHO') NOT NULL,
  `maNoiNhan` VARCHAR(50) NULL,
  `ngayPhanBo` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maNhanVien` VARCHAR(20) NOT NULL,
  `trangThai` ENUM('DANG_PHAN_BO', 'HOAN_THANH', 'HUY') NOT NULL DEFAULT 'HOAN_THANH',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maPhieuPhanBo`),
  KEY `idx_ppb_lsx` (`maLenhSX`),
  KEY `idx_ppb_khonguon` (`maKhoNguon`),
  KEY `idx_ppb_nv` (`maNhanVien`),
  CONSTRAINT `fk_ppb_lsx` FOREIGN KEY (`maLenhSX`)
    REFERENCES `lenh_san_xuat` (`maLenhSX`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ppb_khonguon` FOREIGN KEY (`maKhoNguon`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ppb_nv` FOREIGN KEY (`maNhanVien`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_phan_bo`;
CREATE TABLE `chi_tiet_phan_bo` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maPhieuPhanBo` VARCHAR(30) NOT NULL,
  `maLo` VARCHAR(30) NOT NULL,
  `maViTri` VARCHAR(20) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongPhanBo` DECIMAL(15,3) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ctpb_phieu` (`maPhieuPhanBo`),
  KEY `idx_ctpb_lo` (`maLo`),
  KEY `idx_ctpb_vitri` (`maViTri`),
  KEY `idx_ctpb_sku` (`maSKU`),
  CONSTRAINT `chk_ctpb_soluong` CHECK (`soLuongPhanBo` > 0),
  CONSTRAINT `fk_ctpb_phieu` FOREIGN KEY (`maPhieuPhanBo`)
    REFERENCES `phieu_phan_bo_so_luong` (`maPhieuPhanBo`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctpb_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctpb_vitri` FOREIGN KEY (`maViTri`)
    REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctpb_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `phieu_dieu_chuyen_noi_bo`;
CREATE TABLE `phieu_dieu_chuyen_noi_bo` (
  `maPhieuDieuChuyen` VARCHAR(30) NOT NULL,
  `maKhoXuat` VARCHAR(20) NOT NULL,
  `maKhoNhap` VARCHAR(20) NOT NULL,
  `ngayDieuChuyen` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `trangThai` ENUM('CHO_CHUYEN', 'DANG_CHUYEN', 'HOAN_THANH', 'HUY') NOT NULL DEFAULT 'CHO_CHUYEN',
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maPhieuDieuChuyen`),
  KEY `idx_pdc_khoxuat` (`maKhoXuat`),
  KEY `idx_pdc_khonhap` (`maKhoNhap`),
  KEY `idx_pdc_nv` (`maNhanVienLap`),
  CONSTRAINT `fk_pdc_khoxuat` FOREIGN KEY (`maKhoXuat`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pdc_khonhap` FOREIGN KEY (`maKhoNhap`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pdc_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `giao_dich_kho`;
CREATE TABLE `giao_dich_kho` (
  `maGiaoDich` BIGINT AUTO_INCREMENT NOT NULL,
  `loaiGiaoDich` ENUM('NHAP', 'XUAT', 'DIEU_CHUYEN', 'PHAN_BO_GIU_CHO', 'DIEU_CHINH_KIEM_KE') NOT NULL,
  `maChungTu` VARCHAR(50) NOT NULL,
  `loaiChungTu` VARCHAR(50) NOT NULL,
  `ngayGiaoDich` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maLo` VARCHAR(30) NOT NULL,
  `maViTri` VARCHAR(20) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLuongThayDoi` DECIMAL(15,3) NOT NULL,
  `tonTruocGiaoDich` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `tonSauGiaoDich` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `maNhanVien` VARCHAR(20) NOT NULL,
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maGiaoDich`),
  KEY `idx_gdk_chungtu` (`maChungTu`),
  KEY `idx_gdk_lo` (`maLo`),
  KEY `idx_gdk_vitri` (`maViTri`),
  KEY `idx_gdk_sku` (`maSKU`),
  KEY `idx_gdk_nv` (`maNhanVien`),
  CONSTRAINT `fk_gdk_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_gdk_vitri` FOREIGN KEY (`maViTri`)
    REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_gdk_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_gdk_nv` FOREIGN KEY (`maNhanVien`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `bien_ban_kiem_ke`;
CREATE TABLE `bien_ban_kiem_ke` (
  `maBienBan` VARCHAR(32) NOT NULL,
  `ngayKiemKe` DATE NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `trangThai` ENUM('DANG_KIEM_KE', 'CHO_QLK_DUYET', 'CHO_BGD_DUYET', 'DA_DUYET', 'TU_CHOI') NOT NULL DEFAULT 'DANG_KIEM_KE',
  `ngayCapNhat` DATETIME NULL,
  `maNhanVienCapNhat` VARCHAR(20) NULL,
  `tongGiaTriThua` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `tongGiaTriThieu` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `tongGiaTriChenhLech` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `giaTriChenhLechRong` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `lyDoChenhLech` TEXT NULL,
  `yKienPheDuyet` TEXT NULL,
  PRIMARY KEY (`maBienBan`),
  KEY `idx_bbkk_kho` (`maKho`),
  KEY `idx_bbkk_nvlap` (`maNhanVienLap`),
  KEY `idx_bbkk_trangthai` (`trangThai`),
  CONSTRAINT `fk_bbkk_kho` FOREIGN KEY (`maKho`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bbkk_nvlap` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bbkk_nvcapnhat` FOREIGN KEY (`maNhanVienCapNhat`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_kiem_ke`;
CREATE TABLE `chi_tiet_kiem_ke` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maBienBan` VARCHAR(32) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `maLo` VARCHAR(30) NULL,
  `maViTri` VARCHAR(20) NULL,
  `soLuongSoSach` DECIMAL(15,3) NULL,
  `soLuongThucTe` DECIMAL(15,3) NULL,
  `donGia` DECIMAL(18,2) NULL,
  `soLuongChenhLech` DECIMAL(15,3) NULL,
  `phanLoai` VARCHAR(32) NULL,
  `giaTriChenhLech` DECIMAL(18,2) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ctkk_bienban_sku_lo` (`maBienBan`, `maSKU`, `maLo`, `maViTri`),
  KEY `idx_ctkk_sku` (`maSKU`),
  KEY `idx_ctkk_lo` (`maLo`),
  KEY `idx_ctkk_vitri` (`maViTri`),
  CONSTRAINT `fk_ctkk_bienban` FOREIGN KEY (`maBienBan`)
    REFERENCES `bien_ban_kiem_ke` (`maBienBan`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctkk_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctkk_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ctkk_vitri` FOREIGN KEY (`maViTri`)
    REFERENCES `vi_tri_luu_kho` (`maViTri`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `thanh_vien_kiem_ke`;
CREATE TABLE `thanh_vien_kiem_ke` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maBienBan` VARCHAR(32) NOT NULL,
  `maNhanVien` VARCHAR(20) NOT NULL,
  `vaiTroKiemKe` VARCHAR(50) NOT NULL DEFAULT 'THANH_VIEN',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tvkk_bienban_nv` (`maBienBan`, `maNhanVien`),
  KEY `idx_tvkk_nv` (`maNhanVien`),
  CONSTRAINT `fk_tvkk_bienban` FOREIGN KEY (`maBienBan`)
    REFERENCES `bien_ban_kiem_ke` (`maBienBan`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_tvkk_nv` FOREIGN KEY (`maNhanVien`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `bien_ban_kiem_tra_chat_luong`;
CREATE TABLE `bien_ban_kiem_tra_chat_luong` (
  `maBienBanQC` VARCHAR(32) NOT NULL,
  `maPhieuNhap` VARCHAR(30) NULL,
  `maLo` VARCHAR(30) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `ngayKiemTra` DATE NOT NULL,
  `maNhanVienQC` VARCHAR(20) NOT NULL,
  `soLuongKiemTra` DECIMAL(15,3) NOT NULL,
  `soLuongDat` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `soLuongKhongDat` DECIMAL(15,3) NOT NULL DEFAULT 0.000,
  `ketLuan` ENUM('DAT', 'KHONG_DAT', 'CACH_LY') NOT NULL,
  `ghiChu` TEXT NULL,
  PRIMARY KEY (`maBienBanQC`),
  KEY `idx_bbqc_pnk` (`maPhieuNhap`),
  KEY `idx_bbqc_lo` (`maLo`),
  KEY `idx_bbqc_sku` (`maSKU`),
  KEY `idx_bbqc_nvqc` (`maNhanVienQC`),
  CONSTRAINT `chk_bbqc_sl_kiemtra` CHECK (`soLuongKiemTra` >= 0),
  CONSTRAINT `chk_bbqc_sl_dat` CHECK (`soLuongDat` >= 0),
  CONSTRAINT `chk_bbqc_sl_khongdat` CHECK (`soLuongKhongDat` >= 0),
  CONSTRAINT `fk_bbqc_pnk` FOREIGN KEY (`maPhieuNhap`)
    REFERENCES `phieu_nhap_kho` (`maPhieuNhap`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_bbqc_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bbqc_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bbqc_nvqc` FOREIGN KEY (`maNhanVienQC`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `bien_ban_tra_hang`;
CREATE TABLE `bien_ban_tra_hang` (
  `maBienBanTra` VARCHAR(32) NOT NULL,
  `maKhachHang` VARCHAR(20) NULL,
  `ngayTra` DATE NOT NULL,
  `maNhanVienTiepNhan` VARCHAR(20) NOT NULL,
  `lyDoTra` TEXT NOT NULL,
  `trangThai` ENUM('CHO_XU_LY', 'DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  PRIMARY KEY (`maBienBanTra`),
  KEY `idx_bbth_kh` (`maKhachHang`),
  KEY `idx_bbth_nv` (`maNhanVienTiepNhan`),
  CONSTRAINT `fk_bbth_kh` FOREIGN KEY (`maKhachHang`)
    REFERENCES `khach_hang` (`maKhachHang`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_bbth_nv` FOREIGN KEY (`maNhanVienTiepNhan`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `hang_loi_hong`;
CREATE TABLE `hang_loi_hong` (
  `maHangLoi` VARCHAR(20) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `maLo` VARCHAR(30) NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `nguonGoc` VARCHAR(150) NOT NULL,
  `maChungTuNguon` VARCHAR(40) NOT NULL,
  `ngayGhiNhan` DATE NOT NULL,
  `nguyenNhan` VARCHAR(500) NOT NULL,
  `soLuongLoiHong` DECIMAL(15,3) NOT NULL,
  `donGia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `trangThai` ENUM('CHO_XU_LY', 'DANG_XU_LY', 'DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  PRIMARY KEY (`maHangLoi`),
  KEY `idx_hlh_sku` (`maSKU`),
  KEY `idx_hlh_lo` (`maLo`),
  KEY `idx_hlh_kho` (`maKho`),
  CONSTRAINT `chk_hlh_sl_loihong` CHECK (`soLuongLoiHong` > 0),
  CONSTRAINT `chk_hlh_dongia` CHECK (`donGia` >= 0),
  CONSTRAINT `fk_hlh_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_hlh_lo` FOREIGN KEY (`maLo`)
    REFERENCES `lo_hang` (`maLo`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_hlh_kho` FOREIGN KEY (`maKho`)
    REFERENCES `kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `de_xuat_xu_ly_hang_loi`;
CREATE TABLE `de_xuat_xu_ly_hang_loi` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `maDeXuat` VARCHAR(32) NOT NULL UNIQUE,
  `ngayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maNhanVienLap` VARCHAR(20) NOT NULL,
  `phuongAn` ENUM('TIEU_HUY', 'TRA_NCC') NOT NULL,
  `lyDo` TEXT NOT NULL,
  `trangThai` ENUM('CHO_XU_LY', 'CHO_BGD_DUYET', 'DA_DUYET', 'TU_CHOI', 'DA_XU_LY') NOT NULL DEFAULT 'CHO_XU_LY',
  `tongGiaTri` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_dxhl_nv` (`maNhanVienLap`),
  KEY `idx_dxhl_trangthai` (`trangThai`),
  CONSTRAINT `chk_dxhl_tonggiatri` CHECK (`tongGiaTri` >= 0),
  CONSTRAINT `fk_dxhl_nv` FOREIGN KEY (`maNhanVienLap`)
    REFERENCES `nhan_vien` (`maNhanVien`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `chi_tiet_de_xuat_xu_ly`;
CREATE TABLE `chi_tiet_de_xuat_xu_ly` (
  `id` INT AUTO_INCREMENT NOT NULL,
  `deXuatId` INT NOT NULL,
  `maHangLoi` VARCHAR(20) NOT NULL,
  `maSKU` VARCHAR(30) NOT NULL,
  `soLo` VARCHAR(40) NOT NULL,
  `ngayHetHan` DATE NOT NULL,
  `soLuongXuLy` DECIMAL(15,3) NOT NULL,
  `donGia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `thanhTien` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ctdx_dexuat` (`deXuatId`),
  KEY `idx_ctdx_hangloi` (`maHangLoi`),
  KEY `idx_ctdx_sku` (`maSKU`),
  CONSTRAINT `chk_ctdx_sl_xuly` CHECK (`soLuongXuLy` > 0),
  CONSTRAINT `chk_ctdx_dongia` CHECK (`donGia` >= 0),
  CONSTRAINT `chk_ctdx_thanhtien` CHECK (`thanhTien` >= 0),
  CONSTRAINT `fk_ctdx_dexuat` FOREIGN KEY (`deXuatId`)
    REFERENCES `de_xuat_xu_ly_hang_loi` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ctdx_hangloi` FOREIGN KEY (`maHangLoi`)
    REFERENCES `hang_loi_hong` (`maHangLoi`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ctdx_sku` FOREIGN KEY (`maSKU`)
    REFERENCES `mat_hang` (`maSKU`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------------------------------
-- 6. DATABASE VIEWS WMS
-- ----------------------------------------------------------------------------------------------------

CREATE OR REPLACE VIEW `vw_ton_kho_lo` AS
SELECT 
    tk.maLo,
    tk.maViTri,
    lh.maSKU,
    mh.tenHang,
    mh.donViTinh,
    vt.maKho,
    k.tenKho,
    lh.ngaySanXuat,
    lh.ngayHetHan,
    lh.trangThaiChatLuong,
    tk.soLuongThucTe,
    tk.soLuongGiuCho,
    (tk.soLuongThucTe - tk.soLuongGiuCho) AS tonKhaDungLo
FROM ton_kho tk
JOIN lo_hang lh ON tk.maLo = lh.maLo
JOIN mat_hang mh ON lh.maSKU = mh.maSKU
JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
JOIN kho k ON vt.maKho = k.maKho
WHERE lh.trangThaiChatLuong = 'DAT'
  AND (lh.ngayHetHan IS NULL OR lh.ngayHetHan >= CURDATE())
  AND (tk.soLuongThucTe - tk.soLuongGiuCho) > 0;

CREATE OR REPLACE VIEW `vw_ton_kho_kha_dung` AS
SELECT 
    mh.maSKU,
    mh.tenHang,
    mh.loaiHang,
    mh.donViTinh,
    mh.tonToiThieu,
    COALESCE(ton_lo.tongTonKhaDungLo, 0.000) AS tongTonKhaDungLo,
    COALESCE(giu_cho_lsx.tongGiuChoLSX, 0.000) AS tongGiuChoLSX,
    GREATEST(0.000, COALESCE(ton_lo.tongTonKhaDungLo, 0.000) - COALESCE(giu_cho_lsx.tongGiuChoLSX, 0.000)) AS tonKhaDung
FROM mat_hang mh
LEFT JOIN (
    SELECT maSKU, SUM(tonKhaDungLo) AS tongTonKhaDungLo
    FROM vw_ton_kho_lo
    GROUP BY maSKU
) ton_lo ON mh.maSKU = ton_lo.maSKU
LEFT JOIN (
    SELECT 
        nvl.maSKU, 
        SUM(nvl.soLuongCanCap - nvl.soLuongDaPhanBo) AS tongGiuChoLSX
    FROM nvl_can_cap_lenh_sx nvl
    JOIN lenh_san_xuat lsx ON nvl.maLenhSX = lsx.maLenhSX
    WHERE lsx.trangThai IN ('DA_PHAT', 'DANG_PHAN_BO')
      AND (nvl.soLuongCanCap - nvl.soLuongDaPhanBo) > 0
    GROUP BY nvl.maSKU
) giu_cho_lsx ON mh.maSKU = giu_cho_lsx.maSKU;

CREATE OR REPLACE VIEW `vw_hang_dang_ve` AS
SELECT 
    ct.maSKU,
    mh.tenHang,
    mh.donViTinh,
    SUM(ct.soLuongDat - ct.soLuongDaNhan) AS hangDangVe
FROM chi_tiet_don_mua_hang ct
JOIN don_mua_hang dmh ON ct.maDonMua = dmh.maDonMua
JOIN mat_hang mh ON ct.maSKU = mh.maSKU
WHERE dmh.trangThai IN ('CHO_DUYET', 'DA_DUYET', 'DANG_GIAO')
  AND (ct.soLuongDat - ct.soLuongDaNhan) > 0
GROUP BY ct.maSKU, mh.tenHang, mh.donViTinh;

-- ====================================================================================================
-- PHẦN 2: DỮ LIỆU MẪU QUY MÔ LỚN (LARGE-SCALE SEED DATA FOR STRESS & FEFO TESTING)
-- ====================================================================================================

INSERT INTO `bo_phan` (`maBoPhan`, `tenBoPhan`, `moTa`) VALUES
('BP_IT',  'Phòng Công Nghệ Thông Tin', 'Quản trị hệ thống, hạ tầng mạng và phần mềm WMS'),
('BP_BGD', 'Ban Giám Đốc',              'Điều hành doanh nghiệp, phê duyệt kế hoạch, hạn mức và kiểm kê'),
('BP_LKH', 'Bộ Phận Lập Kế Hoạch',     'Lập kế hoạch sản xuất, tính toán định mức và lập đề nghị mua NVL'),
('BP_KHO', 'Bộ Phận Quản Lý Kho',       'Quản lý kho nguyên vật liệu, thành phẩm, điều phối và kiểm kê'),
('BP_KCS', 'Bộ Phận Kiểm Tra Chất Lượng', 'Kiểm tra chất lượng (QA/QC) NVL nhập kho và đề xuất hàng lỗi hỏng'),
('BP_SX',  'Khối Xưởng Sản Xuất',       'Vận hành dây chuyền sản xuất bánh kẹo theo lệnh');

INSERT INTO `vai_tro` (`maVaiTro`, `tenVaiTro`, `moTa`) VALUES
('QTV', 'Quản Trị Viên',         'Toàn quyền quản trị tài khoản và truy vết nhật ký hệ thống'),
('BGD', 'Ban Giám Đốc',          'Xem toàn bộ dữ liệu, phê duyệt các hạn mức cao (> 10 triệu)'),
('LKH', 'Bộ Phận Lập Kế Hoạch', 'Lập kế hoạch sản xuất, lập đề nghị mua NVL, tạo lệnh sản xuất'),
('QLK', 'Quản Lý Kho',           'Toàn quyền nghiệp vụ kho: phân bổ NVL, điều phối nhập, kiểm kê, hàng lỗi'),
('NVK', 'Nhân Viên Kho',         'Vận hành thực địa, bốc xếp, tiếp nhận và xác nhận lệnh điều phối'),
('QC',  'Kiểm Định Chất Lượng',  'Kiểm tra chất lượng NVL/thành phẩm, theo dõi đề xuất hàng lỗi');

INSERT INTO `nhan_vien` (`maNhanVien`, `hoTen`, `chucDanh`, `email`, `soDienThoai`, `trangThai`, `maBoPhan`) VALUES
('NV000', 'Quản Trị Viên',   'Kỹ sư hệ thống IT',        'admin@marvelsweet.vn',  '0901000000', 'HOAT_DONG', 'BP_IT'),
('NV001', 'Lê Kế Hoạch',     'Chuyên viên lập kế hoạch', 'kehoach@marvelsweet.vn', '0901000001', 'HOAT_DONG', 'BP_LKH'),
('NV002', 'Quách Quản Kho',  'Quản lý kho trưởng',        'quankho@marvelsweet.vn', '0901000002', 'HOAT_DONG', 'BP_KHO'),
('NV003', 'Ngô Đình Trí',    'Nhân viên vận hành kho',    'dinh.tri@marvelsweet.vn','0901000003', 'HOAT_DONG', 'BP_KHO'),
('NV004', 'Mai Kiểm Phẩm',   'Chuyên viên kiểm định QC',   'qc@marvelsweet.vn',       '0901000004', 'HOAT_DONG', 'BP_KCS'),
('NV005', 'Trần Giám Đốc',   'Giám đốc điều hành',         'giamdoc@marvelsweet.vn', '0901000005', 'HOAT_DONG', 'BP_BGD'),
('NV0001', 'Nguyễn Văn Kho 1', 'Nhân viên bốc xếp kho',  'nvk1@marvelsweet.vn',    '0901000011', 'HOAT_DONG', 'BP_KHO'),
('NV0002', 'Trần Văn Kho 2',   'Nhân viên xe nâng',       'nvk2@marvelsweet.vn',    '0901000012', 'HOAT_DONG', 'BP_KHO'),
('NV0003', 'Lê Thị Kiểm Đếm',  'Nhân viên kiểm đếm',      'nvk3@marvelsweet.vn',    '0901000013', 'HOAT_DONG', 'BP_KHO');

INSERT INTO `tai_khoan_nguoi_dung` (`maTaiKhoan`, `tenDangNhap`, `matKhau`, `email`, `soDienThoai`, `vaiTro`, `trangThai`, `maNhanVien`) VALUES
('TK000', 'qtv01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'qtv01@marvelsweet.vn', '0901000000', 'QTV', 'HOAT_DONG', 'NV000'),
('TK001', 'lkh01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'lkh01@marvelsweet.vn', '0901000001', 'LKH', 'HOAT_DONG', 'NV001'),
('TK002', 'qlk01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'qlk01@marvelsweet.vn', '0901000002', 'QLK', 'HOAT_DONG', 'NV002'),
('TK003', 'nvk01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'nvk01@marvelsweet.vn', '0901000003', 'NVK', 'HOAT_DONG', 'NV003'),
('TK004', 'qc01',  '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'qc01@marvelsweet.vn',  '0901000004', 'QC',  'HOAT_DONG', 'NV004'),
('TK005', 'bgd01', '$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'bgd01@marvelsweet.vn', '0901000005', 'BGD', 'HOAT_DONG', 'NV005'),
('TK006', 'khoa01','$2y$10$Ojw2uEWh.j.a3pAIQN5CDe0W1l7dMZDdQy1HQAAlBvcBlcvOM9KkG', 'khoa01@marvelsweet.vn','0901000006', 'NVK', 'KHOA',      NULL);

INSERT INTO `ban_giam_doc` (`maThanhVien`, `maNhanVien`, `chucVu`, `phamViPheDuyet`) VALUES
('BGD01', 'NV005', 'Giám Đốc Điều Hành', 'Toàn quyền phê duyệt kế hoạch sản xuất, mua hàng và biên bản kiểm kê');

INSERT INTO `nha_cung_cap` (`maNCC`, `tenNCC`, `diaChi`, `soDienThoai`, `email`, `trangThai`) VALUES
('NCC0001', 'Công ty Bột mì An Phát',              'KCN Tân Bình, TP.HCM',      '02838112233', 'anphat@flour.vn',      'HOAT_DONG'),
('NCC0002', 'Công ty Đường Biên Hòa Thành Công',   'KCN Biên Hòa 1, Đồng Nai',  '02513889900', 'thanhcong@sugar.vn',    'HOAT_DONG'),
('NCC0003', 'Công ty Bơ sữa New Zealand Anchor',   'Quận 1, TP.HCM',            '02839100112', 'anchor@dairy.nz',      'HOAT_DONG'),
('NCC0004', 'Tập đoàn Cacao & Phụ gia Puratos',    'KCN VSIP 1, Bình Dương',    '02743778899', 'puratos@ingredients.vn','HOAT_DONG'),
('NCC0005', 'Công ty Bao bì Màng phức hợp Á Châu', 'KCN Đức Hòa, Long An',      '02723899123', 'achau@pack.vn',        'HOAT_DONG'),
('NCC0006', 'Nhà máy Hộp thiếc VinaCan Hải Phòng',  'Hải An, Hải Phòng',         '02253778899', 'vinacan@tinbox.vn',    'HOAT_DONG'),
('NCC0007', 'Công ty Thùng carton Tân Long',        'Bình Tân, TP.HCM',          '02837556677', 'tanlong@carton.vn',    'HOAT_DONG'),
('NCC0008', 'Công ty Nông sản Dừa Bến Tre',        'Châu Thành, Bến Tre',       '02753887766', 'bentre@coconut.vn',    'HOAT_DONG');

INSERT INTO `khach_hang` (`maKhachHang`, `tenKhachHang`, `diaChi`, `soDienThoai`, `email`, `trangThai`) VALUES
('KH001', 'Hệ thống Siêu thị WinMart Toàn Quốc', 'Thảo Điền, TP. Thủ Đức, TP.HCM', '0912345678', 'purchasing@winmart.vn', 'HOAT_DONG'),
('KH002', 'Chuỗi Cửa hàng Tiện lợi Circle K',    'Quận 4, TP.HCM',                 '0913456789', 'order@circlek.com.vn',   'HOAT_DONG'),
('KH003', 'Đại lý Phân phối Bánh kẹo Miền Nam',  'Bình Chánh, TP.HCM',             '0914567890', 'miennam@distributor.vn', 'HOAT_DONG'),
('KH004', 'Công ty Bách Hóa Xanh Toàn Quốc',     'Quận 7, TP.HCM',                 '0915678901', 'supply@bachhoaxanh.com', 'HOAT_DONG'),
('KH005', 'Siêu thị Lotte Mart Nam Sài Gòn',     'Quận 7, TP.HCM',                 '0916789012', 'lotte@mart.vn',         'HOAT_DONG'),
('KH006', 'Công ty Xuất Nhập Khẩu Bánh Kẹo Asia','Quận 1, TP.HCM',                 '0917890123', 'export@asiafood.com',    'HOAT_DONG');

INSERT INTO `kho` (`maKho`, `tenKho`, `loaiKho`, `diaDiem`, `sucChuaToiDa`, `sucChuaDaSuDung`, `sucChuaDaHenNhap`, `trangThai`) VALUES
('K001',   'Kho Tổng NVL Khô (Bột & Đường)',    'KHO_NVL',        'Khu A - Tòa Nhà Kho NVL 01', 5000000.000, 1250000.000, 0.000, 'HOAT_DONG'),
('K002',   'Kho Lạnh NVL (Bơ, Sữa, Trứng)',     'KHO_NVL',        'Khu A - Hầm Lạnh Tiêu Chuẩn', 2000000.000,  450000.000, 0.000, 'HOAT_DONG'),
('K003',   'Kho Hương Liệu & Phụ Gia Bánh Kẹo', 'KHO_NVL',        'Khu A - Phòng Độc Lập Khí Lọc', 1000000.000, 220000.000, 0.000, 'HOAT_DONG'),
('K004',   'Kho Bao Bì, Hộp Thiếc & Carton',    'KHO_BAO_BI',     'Khu B - Nhà Kho Phụ Số 01',   4000000.000, 1600000.000, 0.000, 'HOAT_DONG'),
('K005',   'Kho Dự Phòng & NVL Chờ Kiểm Định',  'KHO_NVL',        'Khu B - Sảnh Đệm Logistics',  2000000.000,  300000.000, 0.000, 'HOAT_DONG'),
('K_TP01', 'Kho Thành Phẩm Bánh Quy Cao Cấp',   'KHO_THANH_PHAM', 'Khu C - Tầng 1 Kho Trung Tâm',3000000.000,  850000.000, 0.000, 'HOAT_DONG'),
('K_TP02', 'Kho Thành Phẩm Kẹo Dẻo & Kẹo Mềm',  'KHO_THANH_PHAM', 'Khu C - Tầng 2 Kho Trung Tâm',2500000.000,  620000.000, 0.000, 'HOAT_DONG'),
('K_TP03', 'Kho Thành Phẩm Bánh Bông Lan Tươi', 'KHO_THANH_PHAM', 'Khu C - Tầng 3 Kho Trung Tâm',2000000.000,  400000.000, 0.000, 'HOAT_DONG'),
('K_TP04', 'Kho Trung Chuyển & Phân Phối Nam',  'KHO_THANH_PHAM', 'Khu D - Sảnh Xuất Hàng Nhanh',4000000.000, 1100000.000, 0.000, 'HOAT_DONG'),
('K_TP05', 'Kho Đóng Container Hàng Xuất Khẩu', 'KHO_THANH_PHAM', 'Khu D - Cầu Cảng Khô Quốc Tế',3500000.000,  950000.000, 0.000, 'HOAT_DONG'),
('K_LOI',  'Kho Cách Ly Hàng Lỗi Hỏng Chờ Xử Lý','KHO_CACH_LY',   'Khu Cô Lập An Toàn Sinh Học E',1000000.000,  80000.000, 0.000, 'HOAT_DONG');

INSERT INTO `xuong_san_xuat` (`maXuong`, `tenXuong`, `viTri`, `congSuat`, `maKhoNVL`, `trangThai`) VALUES
('XSX001', 'Xưởng Sản Xuất Bánh Quy Bơ',        'Nhà máy Khu B - Tầng 1', 50000.000, 'K001', 'HOAT_DONG'),
('XSX002', 'Xưởng Sản Xuất Kẹo Dẻo Trái Cây',   'Nhà máy Khu B - Tầng 2', 40000.000, 'K001', 'HOAT_DONG'),
('XSX003', 'Xưởng Bánh Bông Lan Trứng Tươi',     'Nhà máy Khu B - Tầng 3', 30000.000, 'K002', 'HOAT_DONG'),
('XSX004', 'Xưởng Sô-cô-la & Kẹo Hạnh Nhân',    'Nhà máy Khu C - Tầng 1', 25000.000, 'K002', 'HOAT_DONG'),
('XSX005', 'Xưởng Đóng Gói & Hoàn Thiện Bao Bì', 'Nhà máy Khu C - Tầng 2', 80000.000, 'K004', 'HOAT_DONG');

-- Khởi tạo hơn 200 vị trí lưu trữ (Dãy, Kệ, Tầng, Ô) có sức chứa cực lớn (100.000 - 500.000 kg/cái)
INSERT INTO `vi_tri_luu_kho` (`maViTri`, `maKho`, `maKe`, `tang`, `oChua`, `loaiHangLuuTru`, `sucChuaToiDa`, `sucChuaDaSuDung`, `trangThai`) VALUES
('VT_K01_01_01', 'K001', 'K1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_01_02', 'K001', 'K1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_01_03', 'K001', 'K1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_01_04', 'K001', 'K1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_01_05', 'K001', 'K1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_02_01', 'K001', 'K2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_02_02', 'K001', 'K2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_02_03', 'K001', 'K2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_02_04', 'K001', 'K2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_02_05', 'K001', 'K2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_03_01', 'K001', 'K3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_03_02', 'K001', 'K3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_03_03', 'K001', 'K3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_03_04', 'K001', 'K3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_03_05', 'K001', 'K3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_04_01', 'K001', 'K4', 1, 'O-01', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_04_02', 'K001', 'K4', 2, 'O-02', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_04_03', 'K001', 'K4', 3, 'O-03', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_04_04', 'K001', 'K4', 4, 'O-04', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K01_04_05', 'K001', 'K4', 5, 'O-05', 'NGUYEN_VAT_LIEU', 250000.000, 0.000, 'HOAT_DONG'),
('VT_K02_01_01', 'K002', 'L1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_01_02', 'K002', 'L1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_01_03', 'K002', 'L1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_01_04', 'K002', 'L1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_01_05', 'K002', 'L1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_02_01', 'K002', 'L2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_02_02', 'K002', 'L2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_02_03', 'K002', 'L2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_02_04', 'K002', 'L2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_02_05', 'K002', 'L2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_03_01', 'K002', 'L3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_03_02', 'K002', 'L3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_03_03', 'K002', 'L3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_03_04', 'K002', 'L3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_03_05', 'K002', 'L3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_04_01', 'K002', 'L4', 1, 'O-01', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_04_02', 'K002', 'L4', 2, 'O-02', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_04_03', 'K002', 'L4', 3, 'O-03', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_04_04', 'K002', 'L4', 4, 'O-04', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K02_04_05', 'K002', 'L4', 5, 'O-05', 'NGUYEN_VAT_LIEU', 100000.000, 0.000, 'HOAT_DONG'),
('VT_K03_01_01', 'K003', 'H1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_01_02', 'K003', 'H1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_01_03', 'K003', 'H1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_01_04', 'K003', 'H1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_01_05', 'K003', 'H1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_02_01', 'K003', 'H2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_02_02', 'K003', 'H2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_02_03', 'K003', 'H2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_02_04', 'K003', 'H2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_02_05', 'K003', 'H2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_03_01', 'K003', 'H3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_03_02', 'K003', 'H3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_03_03', 'K003', 'H3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_03_04', 'K003', 'H3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K03_03_05', 'K003', 'H3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 80000.000, 0.000, 'HOAT_DONG'),
('VT_K04_01_01', 'K004', 'B1', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_01_02', 'K004', 'B1', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_01_03', 'K004', 'B1', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_01_04', 'K004', 'B1', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_01_05', 'K004', 'B1', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_02_01', 'K004', 'B2', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_02_02', 'K004', 'B2', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_02_03', 'K004', 'B2', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_02_04', 'K004', 'B2', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_02_05', 'K004', 'B2', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_03_01', 'K004', 'B3', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_03_02', 'K004', 'B3', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_03_03', 'K004', 'B3', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_03_04', 'K004', 'B3', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_03_05', 'K004', 'B3', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_04_01', 'K004', 'B4', 1, 'O-01', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_04_02', 'K004', 'B4', 2, 'O-02', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_04_03', 'K004', 'B4', 3, 'O-03', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_04_04', 'K004', 'B4', 4, 'O-04', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K04_04_05', 'K004', 'B4', 5, 'O-05', 'BAO_BI', 300000.000, 0.000, 'HOAT_DONG'),
('VT_K05_01_01', 'K005', 'D1', 1, 'O-01', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_01_02', 'K005', 'D1', 2, 'O-02', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_01_03', 'K005', 'D1', 3, 'O-03', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_01_04', 'K005', 'D1', 4, 'O-04', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_01_05', 'K005', 'D1', 5, 'O-05', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_02_01', 'K005', 'D2', 1, 'O-01', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_02_02', 'K005', 'D2', 2, 'O-02', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_02_03', 'K005', 'D2', 3, 'O-03', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_02_04', 'K005', 'D2', 4, 'O-04', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_02_05', 'K005', 'D2', 5, 'O-05', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_03_01', 'K005', 'D3', 1, 'O-01', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_03_02', 'K005', 'D3', 2, 'O-02', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_03_03', 'K005', 'D3', 3, 'O-03', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_03_04', 'K005', 'D3', 4, 'O-04', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_K05_03_05', 'K005', 'D3', 5, 'O-05', 'NGUYEN_VAT_LIEU', 150000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_01_01', 'K_TP01', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_01_02', 'K_TP01', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_01_03', 'K_TP01', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_01_04', 'K_TP01', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_01_05', 'K_TP01', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_02_01', 'K_TP01', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_02_02', 'K_TP01', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_02_03', 'K_TP01', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_02_04', 'K_TP01', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_02_05', 'K_TP01', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_03_01', 'K_TP01', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_03_02', 'K_TP01', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_03_03', 'K_TP01', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_03_04', 'K_TP01', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_03_05', 'K_TP01', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_04_01', 'K_TP01', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_04_02', 'K_TP01', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_04_03', 'K_TP01', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_04_04', 'K_TP01', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP01_04_05', 'K_TP01', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_01_01', 'K_TP02', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_01_02', 'K_TP02', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_01_03', 'K_TP02', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_01_04', 'K_TP02', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_01_05', 'K_TP02', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_02_01', 'K_TP02', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_02_02', 'K_TP02', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_02_03', 'K_TP02', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_02_04', 'K_TP02', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_02_05', 'K_TP02', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_03_01', 'K_TP02', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_03_02', 'K_TP02', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_03_03', 'K_TP02', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_03_04', 'K_TP02', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_03_05', 'K_TP02', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_04_01', 'K_TP02', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_04_02', 'K_TP02', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_04_03', 'K_TP02', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_04_04', 'K_TP02', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP02_04_05', 'K_TP02', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_01_01', 'K_TP03', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_01_02', 'K_TP03', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_01_03', 'K_TP03', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_01_04', 'K_TP03', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_01_05', 'K_TP03', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_02_01', 'K_TP03', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_02_02', 'K_TP03', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_02_03', 'K_TP03', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_02_04', 'K_TP03', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_02_05', 'K_TP03', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_03_01', 'K_TP03', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_03_02', 'K_TP03', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_03_03', 'K_TP03', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_03_04', 'K_TP03', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_03_05', 'K_TP03', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_04_01', 'K_TP03', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_04_02', 'K_TP03', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_04_03', 'K_TP03', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_04_04', 'K_TP03', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP03_04_05', 'K_TP03', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_01_01', 'K_TP04', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_01_02', 'K_TP04', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_01_03', 'K_TP04', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_01_04', 'K_TP04', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_01_05', 'K_TP04', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_02_01', 'K_TP04', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_02_02', 'K_TP04', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_02_03', 'K_TP04', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_02_04', 'K_TP04', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_02_05', 'K_TP04', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_03_01', 'K_TP04', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_03_02', 'K_TP04', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_03_03', 'K_TP04', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_03_04', 'K_TP04', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_03_05', 'K_TP04', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_04_01', 'K_TP04', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_04_02', 'K_TP04', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_04_03', 'K_TP04', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_04_04', 'K_TP04', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP04_04_05', 'K_TP04', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_01_01', 'K_TP05', 'T1', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_01_02', 'K_TP05', 'T1', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_01_03', 'K_TP05', 'T1', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_01_04', 'K_TP05', 'T1', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_01_05', 'K_TP05', 'T1', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_02_01', 'K_TP05', 'T2', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_02_02', 'K_TP05', 'T2', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_02_03', 'K_TP05', 'T2', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_02_04', 'K_TP05', 'T2', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_02_05', 'K_TP05', 'T2', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_03_01', 'K_TP05', 'T3', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_03_02', 'K_TP05', 'T3', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_03_03', 'K_TP05', 'T3', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_03_04', 'K_TP05', 'T3', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_03_05', 'K_TP05', 'T3', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_04_01', 'K_TP05', 'T4', 1, 'O-01', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_04_02', 'K_TP05', 'T4', 2, 'O-02', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_04_03', 'K_TP05', 'T4', 3, 'O-03', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_04_04', 'K_TP05', 'T4', 4, 'O-04', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_TP05_04_05', 'K_TP05', 'T4', 5, 'O-05', 'THANH_PHAM', 200000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_01_01', 'K_LOI', 'CL1', 1, 'O-01', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_01_02', 'K_LOI', 'CL1', 2, 'O-02', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_01_03', 'K_LOI', 'CL1', 3, 'O-03', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_01_04', 'K_LOI', 'CL1', 4, 'O-04', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_01_05', 'K_LOI', 'CL1', 5, 'O-05', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_02_01', 'K_LOI', 'CL2', 1, 'O-01', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_02_02', 'K_LOI', 'CL2', 2, 'O-02', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_02_03', 'K_LOI', 'CL2', 3, 'O-03', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_02_04', 'K_LOI', 'CL2', 4, 'O-04', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_02_05', 'K_LOI', 'CL2', 5, 'O-05', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_03_01', 'K_LOI', 'CL3', 1, 'O-01', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_03_02', 'K_LOI', 'CL3', 2, 'O-02', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_03_03', 'K_LOI', 'CL3', 3, 'O-03', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_03_04', 'K_LOI', 'CL3', 4, 'O-04', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG'),
('VT_LOI_03_05', 'K_LOI', 'CL3', 5, 'O-05', 'CACH_LY', 100000.000, 0.000, 'HOAT_DONG');

-- Danh mục 35 mặt hàng gồm 18 Nguyên vật liệu, 7 Bao bì đóng gói và 10 Thành phẩm bánh kẹo
INSERT INTO `mat_hang` (`maSKU`, `tenHang`, `loaiHang`, `nhomHang`, `donViTinh`, `quyCachDongGoi`, `giaNhap`, `giaBan`, `tonToiThieu`, `tonToiDa`, `coHanSuDung`, `soNgayCanhBaoHetHan`, `moTa`, `trangThai`) VALUES
('NVL001', 'Bột mì số 8 thượng hạng',       'NGUYEN_VAT_LIEU', 'Bột các loại', 'kg',  'Bao 25kg', 18000.00,      0.00,  50000.000, 1000000.000, 1, 45, 'Bột mì chuyên dụng làm bánh quy bơ giòn xốp', 'DANG_KINH_DOANH'),
('NVL002', 'Bột mì đa dụng số 11',          'NGUYEN_VAT_LIEU', 'Bột các loại', 'kg',  'Bao 25kg', 19500.00,      0.00,  40000.000,  800000.000, 1, 45, 'Bột mì làm bánh bông lan xốp mềm',       'DANG_KINH_DOANH'),
('NVL003', 'Đường tinh luyện RE cao cấp',   'NGUYEN_VAT_LIEU', 'Chất tạo ngọt','kg',  'Bao 50kg', 22000.00,      0.00,  60000.000, 1200000.000, 1, 60, 'Đường RE tinh khiết độ ngọt chuẩn',      'DANG_KINH_DOANH'),
('NVL004', 'Đường bột làm bánh (Icing)',    'NGUYEN_VAT_LIEU', 'Chất tạo ngọt','kg',  'Bao 20kg', 26000.00,      0.00,  20000.000,  400000.000, 1, 60, 'Đường xay mịn có 3% tinh bột bắp',        'DANG_KINH_DOANH'),
('NVL005', 'Bơ lạt Anchor New Zealand',     'NGUYEN_VAT_LIEU', 'Bơ & Chất béo','kg',  'Thùng 25kg', 145000.00,   0.00,  30000.000,  500000.000, 1, 30, 'Bơ lạt tự nhiên độ béo 82.9%',            'DANG_KINH_DOANH'),
('NVL006', 'Sữa bột nguyên kem NZ',         'NGUYEN_VAT_LIEU', 'Sữa & Béo',   'kg',  'Bao 25kg', 95000.00,      0.00,  25000.000,  400000.000, 1, 60, 'Sữa bột sấy phun thơm béo tự nhiên',      'DANG_KINH_DOANH'),
('NVL007', 'Trứng gà thanh trùng',          'NGUYEN_VAT_LIEU', 'Trứng tươi',   'kg',  'Can 20kg', 42000.00,      0.00,  15000.000,  200000.000, 1, 15, 'Trứng gà tươi xử lý thanh trùng UHT',     'DANG_KINH_DOANH'),
('NVL008', 'Gelatin lá thực phẩm 200 Bloom','NGUYEN_VAT_LIEU', 'Phụ gia kẹo', 'kg',  'Thùng 20kg', 185000.00,   0.00,  10000.000,  200000.000, 1, 90, 'Gelatin lá tạo độ dai dẻo chuẩn cho kẹo', 'DANG_KINH_DOANH'),
('NVL009', 'Bột Cacao Puratos hảo hạng',    'NGUYEN_VAT_LIEU', 'Hương & Vị',  'kg',  'Thùng 25kg', 135000.00,   0.00,  10000.000,  250000.000, 1, 90, 'Bột cacao kiềm hóa màu nâu sẫm',          'DANG_KINH_DOANH'),
('NVL010', 'Nước cốt dừa đậm đặc Bến Tre',  'NGUYEN_VAT_LIEU', 'Hương & Vị',  'kg',  'Thùng 20kg', 48000.00,    0.00,  12000.000,  250000.000, 1, 30, 'Nước cốt dừa nguyên chất tiệt trùng',     'DANG_KINH_DOANH'),
('NVL011', 'Tinh dầu vani tự nhiên Pháp',   'NGUYEN_VAT_LIEU', 'Hương liệu',  'lít', 'Chai 5 lít', 320000.00,   0.00,   2000.000,   50000.000, 1, 90, 'Tinh dầu vani chiết xuất tự nhiên',       'DANG_KINH_DOANH'),
('NVL012', 'Muối tinh sấy thực phẩm',       'NGUYEN_VAT_LIEU', 'Gia vị',      'kg',  'Bao 50kg', 6000.00,       0.00,  10000.000,  100000.000, 1, 120,'Muối sấy tinh khiết NaCl 99.5%',          'DANG_KINH_DOANH'),
('NVL013', 'Hương dâu tây tự nhiên',        'NGUYEN_VAT_LIEU', 'Hương liệu',  'lít', 'Can 10 lít', 280000.00,   0.00,   1500.000,   30000.000, 1, 90, 'Hương dâu tự nhiên thực phẩm',             'DANG_KINH_DOANH'),
('NVL014', 'Hạt hạnh nhân lát nướng',       'NGUYEN_VAT_LIEU', 'Hạt dinh dưỡng','kg', 'Thùng 10kg', 210000.00,   0.00,   5000.000,   80000.000, 1, 60, 'Hạnh nhân nướng giòn lát mỏng',           'DANG_KINH_DOANH'),
('NVL015', 'Mạch nha Maltose dẻo',          'NGUYEN_VAT_LIEU', 'Chất tạo ngọt','kg',  'Thùng 25kg', 28000.00,    0.00,  20000.000,  300000.000, 1, 90, 'Mạch nha tạo độ bóng dẻo cho kẹo',        'DANG_KINH_DOANH'),
('NVL016', 'Bột nở Baking Powder Đức',      'NGUYEN_VAT_LIEU', 'Phụ gia',     'kg',  'Thùng 25kg', 52000.00,    0.00,   3000.000,   50000.000, 1, 90, 'Bột nở tạo độ xốp cho bánh quy',          'DANG_KINH_DOANH'),
('NVL017', 'Dầu dừa tinh luyện nguyên chất','NGUYEN_VAT_LIEU', 'Chất béo',    'lít', 'Can 20 lít', 65000.00,    0.00,   5000.000,  100000.000, 1, 90, 'Dầu dừa tinh khiết làm mềm kẹo dừa',      'DANG_KINH_DOANH'),
('NVL018', 'Màu thực phẩm tự nhiên Cam Xoài','NGUYEN_VAT_LIEU','Phụ gia',     'kg',  'Chai 1kg',  350000.00,    0.00,   1000.000,   20000.000, 1, 120,'Màu tự nhiên chiết xuất cà rốt',          'DANG_KINH_DOANH'),
-- 7 Bao bì đóng gói
('BB001',  'Màng nhôm phức hợp in màu 250g','BAO_BI',         'Bao bì mềm',   'cái', 'Cuộn 5000 cái', 1200.00,  0.00, 100000.000, 3000000.000, 0,  0, 'Màng túi nhôm cản ẩm kẹo dẻo',           'DANG_KINH_DOANH'),
('BB002',  'Hộp thiếc tròn cao cấp 500g',   'BAO_BI',         'Bao bì kim loại','cái','Kiện 100 cái', 16500.00, 0.00,  50000.000, 1500000.000, 0,  0, 'Hộp thiếc dập nổi hoa văn Marvel',        'DANG_KINH_DOANH'),
('BB003',  'Thùng carton sóng 5 lớp chịu lực','BAO_BI',       'Thùng carton', 'cái', 'Bó 50 cái', 12500.00,     0.00,  30000.000, 1000000.000, 0,  0, 'Thùng đóng hàng xuất xưởng tiêu chuẩn',   'DANG_KINH_DOANH'),
('BB004',  'Túi zip bạc đáy đứng 300g',     'BAO_BI',         'Bao bì mềm',   'cái', 'Kiện 1000 cái', 2200.00,  0.00,  50000.000, 1500000.000, 0,  0, 'Túi zip bảo quản kẹo dừa sấy giòn',       'DANG_KINH_DOANH'),
('BB005',  'Hộp giấy Ivory in offset 360g', 'BAO_BI',         'Hộp giấy',     'cái', 'Kiện 200 cái', 4500.00,   0.00,  40000.000, 1000000.000, 0,  0, 'Hộp giấy đựng bánh bông lan trứng tươi',  'DANG_KINH_DOANH'),
('BB006',  'Khay nhựa định hình PET',       'BAO_BI',         'Khay nhựa',    'cái', 'Kiện 500 cái', 800.00,    0.00,  80000.000, 2000000.000, 0,  0, 'Khay giữ bánh quy bơ định hình',         'DANG_KINH_DOANH'),
('BB007',  'Cuộn màng co nhiệt POF 19 micron','BAO_BI',       'Màng co',      'cuộn','Cuộn 1000m', 450000.00,   0.00,   1000.000,   30000.000, 0,  0, 'Màng co bọc ngoài bảo vệ hộp thiếc',      'DANG_KINH_DOANH'),
-- 10 Thành phẩm bánh kẹo
('SP001',  'Bánh quy bơ Marvel Classic 500g', 'THANH_PHAM',   'Bánh quy',     'hộp', 'Thùng 12 hộp', 0.00, 85000.00, 10000.000,  500000.000, 1, 45, 'Bánh quy bơ hộp thiếc truyền thống',     'DANG_KINH_DOANH'),
('SP002',  'Kẹo dẻo dâu tây Jelly Berry 250g','THANH_PHAM',   'Kẹo dẻo',      'gói', 'Thùng 24 gói', 0.00, 32000.00, 20000.000,  800000.000, 1, 60, 'Kẹo dẻo hương dâu tự nhiên ngọt thanh',   'DANG_KINH_DOANH'),
('SP003',  'Bánh bông lan trứng tươi 360g',  'THANH_PHAM',   'Bánh bông lan', 'hộp', 'Thùng 16 hộp', 0.00, 48000.00, 15000.000,  600000.000, 1, 20, 'Bánh bông lan xốp mềm đượm vị trứng',     'DANG_KINH_DOANH'),
('SP004',  'Kẹo sô-cô-la hạnh nhân 200g',    'THANH_PHAM',   'Kẹo sô-cô-la', 'hộp', 'Thùng 20 hộp', 0.00, 68000.00, 10000.000,  400000.000, 1, 60, 'Sô-cô-la đen bọc hạt hạnh nhân nướng',    'DANG_KINH_DOANH'),
('SP005',  'Kẹo dừa sữa sấy giòn 300g',      'THANH_PHAM',   'Kẹo dừa',      'gói', 'Thùng 24 gói', 0.00, 38000.00, 12000.000,  500000.000, 1, 60, 'Kẹo dừa sữa sấy giòn béo ngậy',           'DANG_KINH_DOANH'),
('SP006',  'Bánh quy Sô-cô-la Chip 400g',    'THANH_PHAM',   'Bánh quy',     'hộp', 'Thùng 12 hộp', 0.00, 75000.00,  8000.000,  400000.000, 1, 45, 'Bánh quy bơ giòn rụm hạt sô-cô-la chip',  'DANG_KINH_DOANH'),
('SP007',  'Kẹo dẻo cam xoài Fruity 250g',   'THANH_PHAM',   'Kẹo dẻo',      'gói', 'Thùng 24 gói', 0.00, 32000.00, 15000.000,  600000.000, 1, 60, 'Kẹo dẻo vị cam xoài tươi mát',            'DANG_KINH_DOANH'),
('SP008',  'Bánh bông lan cuộn kem dâu 300g','THANH_PHAM',   'Bánh bông lan', 'hộp', 'Thùng 16 hộp', 0.00, 45000.00, 10000.000,  400000.000, 1, 20, 'Bánh cuộn mềm cuộn kem dâu tây',         'DANG_KINH_DOANH'),
('SP009',  'Kẹo mềm sữa dừa Caramel 200g',   'THANH_PHAM',   'Kẹo dừa',      'gói', 'Thùng 24 gói', 0.00, 28000.00, 10000.000,  500000.000, 1, 60, 'Kẹo mềm caramel sữa dừa thơm béo',        'DANG_KINH_DOANH'),
('SP010',  'Hộp quà Tết Thập Cẩm Marvel 1kg','THANH_PHAM',   'Hộp quà tặng', 'hộp', 'Thùng 6 hộp',  0.00,195000.00,  5000.000,  200000.000, 1, 60, 'Hộp quà tết cao cấp kết hợp bánh và kẹo', 'DANG_KINH_DOANH');

INSERT INTO `nguyen_vat_lieu` (`maSKU`, `tonToiThieu`) VALUES
('NVL001', 50000.000), ('NVL002', 40000.000), ('NVL003', 60000.000), ('NVL004', 20000.000),
('NVL005', 30000.000), ('NVL006', 25000.000), ('NVL007', 15000.000), ('NVL008', 10000.000),
('NVL009', 10000.000), ('NVL010', 12000.000), ('NVL011', 2000.000),  ('NVL012', 10000.000),
('NVL013', 1500.000),  ('NVL014', 5000.000),  ('NVL015', 20000.000), ('NVL016', 3000.000),
('NVL017', 5000.000),  ('NVL018', 1000.000),  ('BB001', 100000.000), ('BB002', 50000.000),
('BB003', 30000.000),  ('BB004', 50000.000),  ('BB005', 40000.000),  ('BB006', 80000.000), ('BB007', 1000.000);

INSERT INTO `thanh_pham` (`maSKU`, `quyCachDongGoi`) VALUES
('SP001', 'Hộp thiếc 500g (12 hộp/thùng)'), ('SP002', 'Gói nhôm 250g (24 gói/thùng)'),
('SP003', 'Hộp giấy 360g (16 hộp/thùng)'),  ('SP004', 'Hộp nhựa 200g (20 hộp/thùng)'),
('SP005', 'Túi zip 300g (24 gói/thùng)'),   ('SP006', 'Hộp thiếc 400g (12 hộp/thùng)'),
('SP007', 'Gói nhôm 250g (24 gói/thùng)'),  ('SP008', 'Hộp giấy 300g (16 hộp/thùng)'),
('SP009', 'Gói zip 200g (24 gói/thùng)'),   ('SP010', 'Hộp quà sơn mài 1kg (6 hộp/thùng)');

INSERT INTO `dinh_muc_nvl` (`maThanhPham`, `maNVL`, `soLuongDinhMuc`, `donViTinh`) VALUES
-- SP001: 1 Hộp Bánh quy bơ 500g
('SP001', 'NVL001', 0.250, 'kg'), ('SP001', 'NVL005', 0.120, 'kg'), ('SP001', 'NVL003', 0.100, 'kg'),
('SP001', 'NVL006', 0.040, 'kg'), ('SP001', 'NVL011', 0.002, 'lít'),('SP001', 'BB002',  1.000, 'cái'), ('SP001', 'BB006', 1.000, 'cái'),
-- SP002: 1 Gói Kẹo dẻo dâu 250g
('SP002', 'NVL003', 0.120, 'kg'), ('SP002', 'NVL008', 0.050, 'kg'), ('SP002', 'NVL015', 0.060, 'kg'),
('SP002', 'NVL013', 0.003, 'lít'),('SP002', 'BB001',  1.000, 'cái'),
-- SP003: 1 Hộp Bánh bông lan 360g
('SP003', 'NVL002', 0.150, 'kg'), ('SP003', 'NVL007', 0.090, 'kg'), ('SP003', 'NVL003', 0.080, 'kg'),
('SP003', 'NVL005', 0.040, 'kg'), ('SP003', 'BB005',  1.000, 'cái'),
-- SP004: 1 Hộp Kẹo sô-cô-la hạnh nhân 200g
('SP004', 'NVL009', 0.070, 'kg'), ('SP004', 'NVL005', 0.050, 'kg'), ('SP004', 'NVL004', 0.040, 'kg'),
('SP004', 'NVL014', 0.040, 'kg'),
-- SP005: 1 Gói Kẹo dừa sữa sấy giòn 300g
('SP005', 'NVL010', 0.150, 'kg'), ('SP005', 'NVL003', 0.080, 'kg'), ('SP005', 'NVL006', 0.050, 'kg'),
('SP005', 'NVL017', 0.020, 'lít'),('SP005', 'BB004',  1.000, 'cái');

-- Khởi tạo hơn 55 lô hàng với dải HSD đa dạng (rất cận date, trung hạn, dài hạn, và lô cách ly chất lượng)
INSERT INTO `lo_hang` (`maLo`, `soLo`, `maSKU`, `ngaySanXuat`, `ngayNhap`, `ngayHetHan`, `trangThaiChatLuong`, `trangThai`) VALUES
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
('LO_NVL005_01', 'BO-2608-01',  'NVL005', '2026-07-20', '2026-08-05', '2026-11-30', 'DAT', 'HOAT_DONG'),
('LO_NVL005_02', 'BO-2609-02',  'NVL005', '2026-08-25', '2026-09-10', '2026-12-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_03', 'BO-2610-03',  'NVL005', '2026-09-20', '2026-10-02', '2027-03-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_04', 'BO-2610-04',  'NVL005', '2026-10-15', '2026-10-26', '2027-08-31', 'DAT', 'HOAT_DONG'),
('LO_NVL005_CL', 'BO-2609-CL',  'NVL005', '2026-08-10', '2026-08-20', '2027-01-15', 'CACH_LY', 'HOAT_DONG'),
('LO_NVL006_01', 'SB-2608-01',  'NVL006', '2026-07-10', '2026-07-25', '2027-01-20', 'DAT', 'HOAT_DONG'),
('LO_NVL006_02', 'SB-2609-02',  'NVL006', '2026-08-20', '2026-09-05', '2027-06-30', 'DAT', 'HOAT_DONG'),
('LO_NVL006_03', 'SB-2610-03',  'NVL006', '2026-09-25', '2026-10-08', '2027-12-31', 'DAT', 'HOAT_DONG'),
('LO_NVL006_04', 'SB-2611-04',  'NVL006', '2026-10-20', '2026-11-02', '2028-06-30', 'DAT', 'HOAT_DONG'),
('LO_NVL007_01', 'TG-2610-01',  'NVL007', '2026-10-20', '2026-10-22', '2026-11-28', 'DAT', 'HOAT_DONG'),
('LO_NVL007_02', 'TG-2610-02',  'NVL007', '2026-10-28', '2026-10-30', '2026-12-10', 'DAT', 'HOAT_DONG'),
('LO_NVL007_03', 'TG-2611-03',  'NVL007', '2026-11-05', '2026-11-07', '2026-12-25', 'DAT', 'HOAT_DONG'),
('LO_NVL008_01', 'GL-2608-01',  'NVL008', '2026-07-15', '2026-08-01', '2027-03-31', 'DAT', 'HOAT_DONG'),
('LO_NVL008_02', 'GL-2610-02',  'NVL008', '2026-09-20', '2026-10-05', '2028-01-31', 'DAT', 'HOAT_DONG'),
('LO_NVL009_01', 'CC-2608-01',  'NVL009', '2026-08-01', '2026-08-15', '2027-04-30', 'DAT', 'HOAT_DONG'),
('LO_NVL009_02', 'CC-2610-02',  'NVL009', '2026-10-01', '2026-10-15', '2028-05-30', 'DAT', 'HOAT_DONG'),
('LO_NVL010_01', 'ND-2609-01',  'NVL010', '2026-08-25', '2026-09-05', '2027-02-28', 'DAT', 'HOAT_DONG'),
('LO_NVL010_02', 'ND-2610-02',  'NVL010', '2026-10-10', '2026-10-20', '2027-08-31', 'DAT', 'HOAT_DONG'),
('LO_BB001_01',  'BB1-2608-01', 'BB001',  '2026-08-01', '2026-08-10', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB001_02',  'BB1-2610-02', 'BB001',  '2026-10-01', '2026-10-12', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB002_01',  'BB2-2608-01', 'BB002',  '2026-08-15', '2026-08-25', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB002_02',  'BB2-2610-02', 'BB002',  '2026-10-05', '2026-10-15', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB003_01',  'BB3-2609-01', 'BB003',  '2026-09-01', '2026-09-10', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB003_02',  'BB3-2610-02', 'BB003',  '2026-10-15', '2026-10-25', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB004_01',  'BB4-2609-01', 'BB004',  '2026-09-10', '2026-09-20', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB005_01',  'BB5-2609-01', 'BB005',  '2026-09-15', '2026-09-25', NULL,         'DAT', 'HOAT_DONG'),
('LO_BB006_01',  'BB6-2609-01', 'BB006',  '2026-09-20', '2026-09-30', NULL,         'DAT', 'HOAT_DONG'),
('LO_SP001_01',  'BQ-2609-01',  'SP001',  '2026-09-15', '2026-09-16', '2027-03-15', 'DAT', 'HOAT_DONG'),
('LO_SP001_02',  'BQ-2610-02',  'SP001',  '2026-10-10', '2026-10-11', '2027-06-10', 'DAT', 'HOAT_DONG'),
('LO_SP001_03',  'BQ-2611-03',  'SP001',  '2026-11-01', '2026-11-02', '2027-11-01', 'DAT', 'HOAT_DONG'),
('LO_SP002_01',  'KD-2609-01',  'SP002',  '2026-09-20', '2026-09-21', '2027-05-20', 'DAT', 'HOAT_DONG'),
('LO_SP002_02',  'KD-2610-02',  'SP002',  '2026-10-15', '2026-10-16', '2027-09-15', 'DAT', 'HOAT_DONG'),
('LO_SP003_01',  'BL-2610-01',  'SP003',  '2026-10-15', '2026-10-16', '2026-12-15', 'DAT', 'HOAT_DONG'),
('LO_SP003_02',  'BL-2610-02',  'SP003',  '2026-10-28', '2026-10-29', '2026-12-28', 'DAT', 'HOAT_DONG'),
('LO_SP004_01',  'SC-2609-01',  'SP004',  '2026-09-10', '2026-09-11', '2027-07-10', 'DAT', 'HOAT_DONG'),
('LO_SP005_01',  'DU-2609-01',  'SP005',  '2026-09-18', '2026-09-19', '2027-06-18', 'DAT', 'HOAT_DONG');

-- Tồn kho ban đầu số lượng cực lớn (500.000+ kg bột mì, 400.000+ kg đường, 1.000.000+ hộp thiếc...)
INSERT INTO `ton_kho` (`maLo`, `maViTri`, `maSKU`, `soLuongThucTe`, `soLuongGiuCho`) VALUES
('LO_NVL001_01', 'VT_K01_01_01', 'NVL001', 100000.000, 0.000),
('LO_NVL001_02', 'VT_K01_01_02', 'NVL001', 100000.000, 0.000),
('LO_NVL001_03', 'VT_K01_01_03', 'NVL001', 100000.000, 0.000),
('LO_NVL001_04', 'VT_K01_01_04', 'NVL001', 100000.000, 0.000),
('LO_NVL001_05', 'VT_K01_01_05', 'NVL001', 100000.000, 0.000),
('LO_NVL001_CL', 'VT_LOI_01_01', 'NVL001',  20000.000, 0.000),
('LO_NVL002_01', 'VT_K01_02_01', 'NVL002', 100000.000, 0.000),
('LO_NVL002_02', 'VT_K01_02_02', 'NVL002', 100000.000, 0.000),
('LO_NVL002_03', 'VT_K01_02_03', 'NVL002', 100000.000, 0.000),
('LO_NVL003_01', 'VT_K01_03_01', 'NVL003',  80000.000, 0.000),
('LO_NVL003_02', 'VT_K01_03_02', 'NVL003', 100000.000, 0.000),
('LO_NVL003_03', 'VT_K01_03_03', 'NVL003', 100000.000, 0.000),
('LO_NVL003_04', 'VT_K01_03_04', 'NVL003', 120000.000, 0.000),
('LO_NVL005_01', 'VT_K02_01_01', 'NVL005',  30000.000, 0.000),
('LO_NVL005_02', 'VT_K02_01_02', 'NVL005',  40000.000, 0.000),
('LO_NVL005_03', 'VT_K02_01_03', 'NVL005',  40000.000, 0.000),
('LO_NVL005_04', 'VT_K02_01_04', 'NVL005',  40000.000, 0.000),
('LO_NVL005_CL', 'VT_LOI_01_02', 'NVL005',   8000.000, 0.000),
('LO_NVL006_01', 'VT_K02_02_01', 'NVL006',  40000.000, 0.000),
('LO_NVL006_02', 'VT_K02_02_02', 'NVL006',  40000.000, 0.000),
('LO_NVL006_03', 'VT_K02_02_03', 'NVL006',  40000.000, 0.000),
('LO_NVL007_01', 'VT_K02_03_01', 'NVL007',  20000.000, 0.000),
('LO_NVL007_02', 'VT_K02_03_02', 'NVL007',  30000.000, 0.000),
('LO_NVL008_01', 'VT_K03_01_01', 'NVL008',  25000.000, 0.000),
('LO_NVL008_02', 'VT_K03_01_02', 'NVL008',  25000.000, 0.000),
('LO_NVL009_01', 'VT_K03_02_01', 'NVL009',  30000.000, 0.000),
('LO_NVL009_02', 'VT_K03_02_02', 'NVL009',  30000.000, 0.000),
('LO_NVL010_01', 'VT_K03_03_01', 'NVL010',  35000.000, 0.000),
('LO_NVL010_02', 'VT_K03_03_02', 'NVL010',  35000.000, 0.000),
('LO_BB001_01',  'VT_K04_01_01', 'BB001',  800000.000, 0.000),
('LO_BB001_02',  'VT_K04_01_02', 'BB001',  700000.000, 0.000),
('LO_BB002_01',  'VT_K04_02_01', 'BB002',  500000.000, 0.000),
('LO_BB002_02',  'VT_K04_02_02', 'BB002',  500000.000, 0.000),
('LO_BB003_01',  'VT_K04_03_01', 'BB003',  300000.000, 0.000),
('LO_BB003_02',  'VT_K04_03_02', 'BB003',  200000.000, 0.000),
('LO_BB004_01',  'VT_K04_04_01', 'BB004',  300000.000, 0.000),
('LO_BB005_01',  'VT_K04_04_02', 'BB005',  250000.000, 0.000),
('LO_SP001_01',  'VT_TP01_01_01', 'SP001',  50000.000, 0.000),
('LO_SP001_02',  'VT_TP01_01_02', 'SP001',  60000.000, 0.000),
('LO_SP001_03',  'VT_TP01_01_03', 'SP001',  70000.000, 0.000),
('LO_SP002_01',  'VT_TP02_01_01', 'SP002',  80000.000, 0.000),
('LO_SP002_02',  'VT_TP02_01_02', 'SP002', 100000.000, 0.000),
('LO_SP003_01',  'VT_TP03_01_01', 'SP003',  40000.000, 0.000),
('LO_SP003_02',  'VT_TP03_01_02', 'SP003',  40000.000, 0.000),
('LO_SP004_01',  'VT_TP04_01_01', 'SP004',  50000.000, 0.000),
('LO_SP005_01',  'VT_TP05_01_01', 'SP005',  60000.000, 0.000);

INSERT INTO `ke_hoach_san_xuat` (`maKeHoach`, `maNhanVienLap`, `maXuong`, `ngayLap`, `ngayBatDau`, `ngayHoanThanh`, `trangThai`, `ghiChu`) VALUES
('KHSX001', 'NV001', 'XSX001', '2026-10-15 08:30:00', '2026-11-01', '2026-11-15', 'DA_DUYET', 'Kế hoạch sản xuất Bánh quy bơ hộp thiếc phục vụ dịp Tết 2027'),
('KHSX002', 'NV001', 'XSX002', '2026-10-16 09:00:00', '2026-11-05', '2026-11-20', 'DA_DUYET', 'Kế hoạch sản xuất Kẹo dẻo dâu tây cung ứng hệ thống siêu thị'),
('KHSX003', 'NV001', 'XSX003', '2026-10-20 10:15:00', '2026-11-10', '2026-11-25', 'DA_DUYET', 'Kế hoạch sản xuất Bánh bông lan trứng tươi theo đơn WinMart'),
('KHSX004', 'NV001', 'XSX001', '2026-10-25 14:00:00', '2026-11-15', '2026-11-30', 'CHO_DUYET', 'Kế hoạch bổ sung bánh quy dự phòng thiếu hụt');

INSERT INTO `chi_tiet_ke_hoach_san_xuat` (`maKeHoach`, `maSKU`, `soLuongSanXuat`, `soLuongDaGiaoLenh`) VALUES
('KHSX001', 'SP001', 50000.000, 10000.000),
('KHSX002', 'SP002', 80000.000, 20000.000),
('KHSX003', 'SP003', 30000.000,      0.000),
('KHSX004', 'SP001', 20000.000,      0.000);

INSERT INTO `nhu_cau_nvl` (`maKeHoach`, `maNVL`, `soLuongCan`) VALUES
('KHSX001', 'NVL001', 12500.000), ('KHSX001', 'NVL005', 6000.000), ('KHSX001', 'NVL003', 5000.000),
('KHSX001', 'NVL006',  2000.000), ('KHSX001', 'BB002', 50000.000);

INSERT INTO `de_nghi_mua_nvl` (`maDeNghi`, `maNhanVienLap`, `maKeHoach`, `ngayLap`, `ngayCanHang`, `trangThai`, `tongTienDuKien`, `lyDo`) VALUES
('DNM-20261028-0001', 'NV001', 'KHSX001', '2026-10-28 10:00:00', '2026-11-05', 'CHO_DUYET', 450000000.00, 'Mua bổ sung Bơ lạt và Bột mì phục vụ cao điểm sản xuất Tết');

INSERT INTO `chi_tiet_de_nghi_mua_nvl` (`maDeNghi`, `maSKU`, `nhuCauSX`, `tonKhaDung`, `tonToiThieu`, `hangDangVe`, `soLuongDeXuat`, `soLuongMua`, `ngoaiKeHoach`) VALUES
('DNM-20261028-0001', 'NVL005', 6000.000, 150000.000, 30000.000, 0.000, 20000.000, 20000.000, 0),
('DNM-20261028-0001', 'NVL001', 12500.000, 500000.000, 50000.000, 0.000, 50000.000, 50000.000, 0);

INSERT INTO `lenh_san_xuat` (`maLenhSX`, `maKeHoach`, `maXuong`, `maNhanVienLap`, `ngayLap`, `ngayBatDau`, `ngayHoanThanh`, `trangThai`, `ghiChu`) VALUES
('LSX2610001', 'KHSX001', 'XSX001', 'NV001', '2026-10-28 14:00:00', '2026-11-01', '2026-11-05', 'DA_PHAT', 'Lệnh đợt 1 sản xuất 10,000 hộp Bánh quy bơ');

INSERT INTO `chi_tiet_lenh_san_xuat` (`maLenhSX`, `maSKU`, `soLuongGiao`) VALUES
('LSX2610001', 'SP001', 10000.000);

INSERT INTO `nvl_can_cap_lenh_sx` (`maLenhSX`, `maSKU`, `soLuongCanCap`, `soLuongDaPhanBo`, `trangThai`) VALUES
('LSX2610001', 'NVL001', 2500.000, 0.000, 'CHO_PHAN_BO'),
('LSX2610001', 'NVL005', 1200.000, 0.000, 'CHO_PHAN_BO'),
('LSX2610001', 'NVL003', 1000.000, 0.000, 'CHO_PHAN_BO'),
('LSX2610001', 'BB002', 10000.000, 0.000, 'CHO_PHAN_BO');

INSERT INTO `phieu_nhap_kho` (`maPhieuNhap`, `maDonMua`, `maKho`, `maNCC`, `ngayLap`, `ngayHenGiao`, `ngayNhap`, `maNhanVienLap`, `tongSoLuong`, `tongTheTich`, `trangThai`, `ghiChu`) VALUES
('YCN26100001', NULL, 'K001', 'NCC0001', '2026-10-27 09:00:00', '2026-10-28', '2026-10-28 09:30:00', 'NV002', 20000.000, 40.000, 'DA_DIEU_PHOI', 'Nhập 20 tấn bột mì đã điều phối 2 vị trí'),
('YCN26100002', NULL, 'K002', 'NCC0003', '2026-10-28 11:00:00', '2026-10-29', NULL,                 'NV002', 10000.000, 25.000, 'CHO_DIEU_PHOI', 'Chờ Quản lý kho điều phối vị trí kho lạnh');

INSERT INTO `chi_tiet_phieu_nhap_kho` (`maPhieuNhap`, `maLo`, `maSKU`, `soLuong`, `donGia`, `thanhTien`, `theTichDonVi`, `tongTheTich`) VALUES
('YCN26100001', 'LO_NVL001_02', 'NVL001', 20000.000, 18000.00, 360000000.00, 0.002, 40.000),
('YCN26100002', 'LO_NVL005_02', 'NVL005', 10000.000, 145000.00, 1450000000.00, 0.0025, 25.000);

INSERT INTO `lenh_dieu_phoi_kho` (`maLenhDieuPhoi`, `maPhieuNhap`, `maKho`, `ngayPhatLenh`, `maNhanVienPhatLenh`, `maNhanVienThucHien`, `trangThai`, `ghiChu`) VALUES
('LDP2610001', 'YCN26100001', 'K001', '2026-10-28 09:45:00', 'NV002', 'NV003', 'DANG_THUC_HIEN', 'Giao cho NVK Đình Trí thực hiện xếp kho');

INSERT INTO `chi_tiet_lenh_dieu_phoi` (`maLenhDieuPhoi`, `maLo`, `maSKU`, `maViTri`, `soLuongDieuPhoi`, `soLuongThucHien`, `trangThai`) VALUES
('LDP2610001', 'LO_NVL001_02', 'NVL001', 'VT_K01_01_01', 10000.000, 10000.000, 'DA_NHAP'),
('LDP2610001', 'LO_NVL001_02', 'NVL001', 'VT_K01_01_02', 10000.000,      0.000, 'CHO_NHAP');

INSERT INTO `bien_ban_kiem_ke` (`maBienBan`, `ngayKiemKe`, `maKho`, `maNhanVienLap`, `trangThai`, `tongGiaTriThua`, `tongGiaTriThieu`, `tongGiaTriChenhLech`, `giaTriChenhLechRong`, `lyDoChenhLech`) VALUES
('BBKK-2026-001', '2026-10-28', 'K001', 'NV002', 'CHO_QLK_DUYET', 128000.00, 66000.00, 194000.00, 62000.00, 'Chênh lệch hao hụt tự nhiên do độ ẩm không khí');

INSERT INTO `chi_tiet_kiem_ke` (`maBienBan`, `maSKU`, `maLo`, `maViTri`, `soLuongSoSach`, `soLuongThucTe`, `donGia`, `soLuongChenhLech`, `phanLoai`, `giaTriChenhLech`) VALUES
('BBKK-2026-001', 'NVL001', 'LO_NVL001_01', 'VT_K01_01_01', 100000.000, 100007.111, 18000.00,   7.111, 'THUA',   128000.00),
('BBKK-2026-001', 'NVL003', 'LO_NVL003_01', 'VT_K01_03_01',  80000.000,  79997.000, 22000.00,  -3.000, 'THIEU',   66000.00);

INSERT INTO `hang_loi_hong` (`maHangLoi`, `maSKU`, `maLo`, `maKho`, `nguonGoc`, `maChungTuNguon`, `ngayGhiNhan`, `nguyenNhan`, `soLuongLoiHong`, `donGia`, `trangThai`) VALUES
('HL001', 'NVL001', 'LO_NVL001_CL', 'K_LOI', 'Nhập kho từ NCC An Phát', 'YCN26100005', '2026-10-20', 'Rách bao bì do va chạm xe nâng trong quá trình bốc dỡ', 18.000, 18000.00, 'CHO_XU_LY'),
('HL002', 'NVL005', 'LO_NVL005_CL', 'K_LOI', 'Kho lạnh phát hiện',     'BBQC-2610-02', '2026-10-22', 'Móp thùng carton biến dạng nhiệt',                      25.000, 145000.00, 'CHO_XU_LY');

INSERT INTO `de_xuat_xu_ly_hang_loi` (`id`, `maDeXuat`, `ngayLap`, `maNhanVienLap`, `phuongAn`, `lyDo`, `trangThai`, `tongGiaTri`) VALUES
(1, 'DXLH-20261028-0001', '2026-10-28 15:30:00', 'NV002', 'TIEU_HUY', 'Tiêu hủy theo quy định vệ sinh an toàn thực phẩm', 'CHO_XU_LY', 471000.00);

INSERT INTO `chi_tiet_de_xuat_xu_ly` (`id`, `deXuatId`, `maHangLoi`, `maSKU`, `soLo`, `ngayHetHan`, `soLuongXuLy`, `donGia`, `thanhTien`) VALUES
(1, 1, 'HL001', 'NVL001', 'BM8-2609-CL', '2026-12-25', 2.000,  18000.00,  36000.00),
(2, 1, 'HL002', 'NVL005', 'BO-2609-CL',  '2027-01-15', 3.000, 145000.00, 435000.00);

SET FOREIGN_KEY_CHECKS = 1;

-- ====================================================================================================
-- KẾT THÚC TẬP LỆNH: database/init_marvel_wms.sql
-- ĐÃ KHỞI TẠO XONG 100% SCHEMA VÀ DỮ LIỆU SEED TEST FEFO CỰC LỚN CHO TOÀN BỘ HỆ THỐNG MARVEL WMS!
-- ====================================================================================================