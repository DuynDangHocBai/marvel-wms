-- CHI DOC - Dung trong phpMyAdmin / database marvel_wms.
-- Cung dieu kien voi PhanBoRepository::getPendingOrders() khi khong loc.
SELECT COUNT(*) AS soLenhChoPhanBo
FROM (
    SELECT lsx.maLenhSX
    FROM lenh_san_xuat lsx
    JOIN ke_hoach_san_xuat kh ON lsx.maKeHoach = kh.maKeHoach
    LEFT JOIN xuong_san_xuat xsx ON lsx.maXuong = xsx.maXuong
    JOIN nvl_can_cap_lenh_sx nvl ON lsx.maLenhSX = nvl.maLenhSX
    WHERE lsx.trangThai IN ('DA_PHAT', 'DANG_PHAN_BO')
    GROUP BY lsx.maLenhSX
    HAVING SUM(nvl.soLuongCanCap - nvl.soLuongDaPhanBo) > 0
) AS pending;
