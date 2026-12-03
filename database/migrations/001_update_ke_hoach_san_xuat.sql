-- =====================================================
-- MIGRATION 001: CAP NHAT CAU TRUC LAP KE HOACH SAN XUAT
-- Muc dich:
-- 1. Cho phep mot ke hoach co nhieu xuong san xuat.
-- 2. Gan xuong san xuat vao tung chi tiet ke hoach.
-- 3. Luu thong tin phan bo ke hoach cho chi tiet don hang.
-- =====================================================

-- 1. Cho phep maXuong o bang ke_hoach_san_xuat duoc NULL
ALTER TABLE ke_hoach_san_xuat
MODIFY COLUMN maXuong VARCHAR(20) NULL;

-- 2. Them maXuong vao tung chi tiet ke hoach
ALTER TABLE chi_tiet_ke_hoach_san_xuat
ADD COLUMN maXuong VARCHAR(20) NULL AFTER maSKU;

-- 3. Chuyen xuong san xuat tu ke hoach cu xuong chi tiet
UPDATE chi_tiet_ke_hoach_san_xuat ct
JOIN ke_hoach_san_xuat kh
    ON ct.maKeHoach = kh.maKeHoach
SET ct.maXuong = kh.maXuong
WHERE ct.maXuong IS NULL;

-- 4. Tao khoa ngoai tu chi tiet ke hoach den xuong san xuat
ALTER TABLE chi_tiet_ke_hoach_san_xuat
ADD CONSTRAINT fk_ctkh_xuong
FOREIGN KEY (maXuong)
REFERENCES xuong_san_xuat(maXuong)
ON UPDATE CASCADE
ON DELETE RESTRICT;

-- 5. Tao bang phan bo ke hoach san xuat cho chi tiet don hang
CREATE TABLE phan_bo_ke_hoach_don_hang (
    id INT AUTO_INCREMENT NOT NULL,
    idChiTietKeHoach INT NOT NULL,
    idChiTietDonHang INT NOT NULL,
    soLuongPhanBo DECIMAL(15,3) NOT NULL,

    PRIMARY KEY (id),

    UNIQUE KEY uq_pb_kh_ctdh (
        idChiTietKeHoach,
        idChiTietDonHang
    ),

    KEY idx_pb_ctdh (idChiTietDonHang),

    CONSTRAINT chk_pb_soluong
        CHECK (soLuongPhanBo > 0),

    CONSTRAINT fk_pb_ctkh
        FOREIGN KEY (idChiTietKeHoach)
        REFERENCES chi_tiet_ke_hoach_san_xuat(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_pb_ctdh
        FOREIGN KEY (idChiTietDonHang)
        REFERENCES chi_tiet_don_hang(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;