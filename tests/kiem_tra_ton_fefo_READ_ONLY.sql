-- Truy vấn CHỈ ĐỌC cho phpMyAdmin: phân tích vì sao Bước 3 không có lô.
-- Không thêm/sửa/xóa dữ liệu.
SELECT
    mh.maSKU, mh.tenHang,
    lh.maLo, lh.ngayHetHan,
    k.maKho, k.tenKho,
    vt.maViTri, vt.maKe, vt.tang, vt.oChua,
    lh.trangThaiChatLuong, lh.trangThai AS trangThaiLo,
    vt.trangThai AS trangThaiViTri, k.trangThai AS trangThaiKho,
    tk.soLuongThucTe, tk.soLuongGiuCho,
    COALESCE(tk.soLuongThucTe - tk.soLuongGiuCho, 0) AS tonKhaDung,
    CASE
        WHEN lh.maLo IS NULL THEN 'CHUA_CO_LO'
        WHEN tk.id IS NULL THEN 'LO_CHUA_CO_TON'
        WHEN vt.maViTri IS NULL THEN 'SAI_MA_VI_TRI'
        WHEN lh.trangThaiChatLuong <> 'DAT' THEN 'CHUA_DAT_QC'
        WHEN lh.trangThai <> 'HOAT_DONG' THEN 'LO_KHONG_HOAT_DONG'
        WHEN vt.trangThai <> 'HOAT_DONG' THEN 'VI_TRI_KHONG_HOAT_DONG'
        WHEN k.trangThai <> 'HOAT_DONG' THEN 'KHO_KHONG_HOAT_DONG'
        WHEN lh.ngayHetHan IS NOT NULL AND lh.ngayHetHan < CURDATE() THEN 'HET_HAN'
        WHEN tk.soLuongThucTe <= tk.soLuongGiuCho THEN 'KHONG_CON_TON_KHA_DUNG'
        ELSE 'CO_THE_PHAN_BO'
    END AS tinhTrang
FROM mat_hang mh
LEFT JOIN lo_hang lh ON mh.maSKU = lh.maSKU
LEFT JOIN ton_kho tk ON lh.maLo = tk.maLo
LEFT JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
LEFT JOIN kho k ON vt.maKho = k.maKho
WHERE mh.maSKU IN ('BB005','NVL002','NVL003','NVL005')
ORDER BY mh.maSKU, k.maKho, lh.ngayHetHan, lh.maLo;
