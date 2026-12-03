-- Dán trong phpMyAdmin > chọn CSDL marvel_wms > SQL (CHỈ ĐỌC)
-- Đếm đúng số lệnh hiện trên tab "Lệnh chờ phân bổ".
SELECT COUNT(*) AS soLenhChoPhanBo
FROM (
    SELECT lsx.maLenhSX
    FROM lenh_san_xuat AS lsx
    JOIN ke_hoach_san_xuat AS kh ON kh.maKeHoach = lsx.maKeHoach
    LEFT JOIN xuong_san_xuat AS xsx ON xsx.maXuong = lsx.maXuong
    JOIN nvl_can_cap_lenh_sx AS nvl ON nvl.maLenhSX = lsx.maLenhSX
    WHERE lsx.trangThai IN ('DA_PHAT', 'DANG_PHAN_BO')
    GROUP BY lsx.maLenhSX, lsx.maKeHoach, lsx.maXuong, xsx.tenXuong,
             lsx.ngayLap, lsx.ngayBatDau, lsx.ngayHoanThanh, lsx.trangThai, lsx.ghiChu
    HAVING SUM(nvl.soLuongCanCap - nvl.soLuongDaPhanBo) > 0
) AS choPhanBo;

-- So sánh số đếm cũ: đếm trạng thái mà không kiểm tra còn thiếu NVL.
SELECT COUNT(*) AS soLenhTheoTrangThai_CACH_CU
FROM lenh_san_xuat
WHERE trangThai IN ('DA_PHAT', 'DANG_PHAN_BO');
