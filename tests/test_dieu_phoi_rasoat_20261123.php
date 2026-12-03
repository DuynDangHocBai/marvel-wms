<?php
/** Tests offline: không cần MySQL, chỉ mô phỏng quy hoạch và gợi ý vị trí. */
require_once dirname(__DIR__) . '/app/services/SlottingPolicy.php';
use App\Services\SlottingPolicy;
$pass = 0; $fail = 0;
function check_wms(bool $okay,string $name): void {
    global $pass,$fail;
    if ($okay) { $pass++; echo "[PASS] {$name}\n"; }
    else { $fail++; echo "[FAIL] {$name}\n"; }
}
$wh = ['trangThai'=>'HOAT_DONG','loaiKho'=>'KHO_NVL'];
check_wms(SlottingPolicy::warehouseMatches($wh,['loaiHang'=>'NGUYEN_VAT_LIEU','maSKU'=>'NVL002']), 'Nguyên liệu đúng kho NVL');
check_wms(!SlottingPolicy::warehouseMatches($wh,['loaiHang'=>'THANH_PHAM','maSKU'=>'SP001']), 'Chặn thành phẩm vào kho NVL');
check_wms(SlottingPolicy::warehouseMatches(['trangThai'=>'HOAT_DONG','loaiKho'=>'KHO_BAO_BI'],['loaiHang'=>'BAO_BI','maSKU'=>'BB005']), 'Bao bì vào đúng kho');
check_wms(!SlottingPolicy::warehouseMatches(['trangThai'=>'NGUNG','loaiKho'=>'KHO_BAO_BI'],['loaiHang'=>'BAO_BI','maSKU'=>'BB005']), 'Chặn kho ngừng');
check_wms(SlottingPolicy::lotPriority(['ngayHetHan'=>'2026-12-01'],'2027-01-01')==='CU_UU_TIEN_XUAT', 'FEFO lô hạn sớm ưu tiên xuất');
check_wms(SlottingPolicy::lotPriority(['ngayHetHan'=>'2027-12-01'],'2027-01-01')==='MOI_DU_TRU', 'FEFO lô hạn xa dự trữ');
$bin=['maViTri'=>'VT_TEST_A','maKe'=>'K1','tang'=>1,'oChua'=>'O1','loaiHangLuuTru'=>'NGUYEN_VAT_LIEU','trangThai'=>'HOAT_DONG','sucChuaKhaDung'=>2.5,'sucChuaDaSuDung'=>0,'trangThaiKe'=>'HOAT_DONG','khuVucFEFO'=>'LINH_HOAT','vaiTroKe'=>'LINH_HOAT','skusTon'=>null,'losTon'=>null,'skusChoNhap'=>null,'losChoNhap'=>null,'maSKUKe'=>'NVL002'];
$item=['loaiHang'=>'NGUYEN_VAT_LIEU','maSKU'=>'NVL002','maLo'=>'LO_TEST','nhomHang'=>'Bột các loại','soLuong'=>1000,'theTichDonVi'=>0.0025,'tongTheTich'=>2.5];
check_wms(SlottingPolicy::binMatches($bin,$item), 'Ô đúng SKU được phép nhập');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['maSKUKe'=>'NVL003']),$item), 'Chặn ô thuộc SKU khác');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['losTon'=>'LO_KHAC']),$item), 'Chặn lẫn lô');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['khuVucFEFO'=>'CACH_LY']),$item), 'Chặn ô cách ly');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['trangThai'=>'BAO_TRI']),$item), 'Chặn ô bảo trì');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['nhomHangKe'=>'Đường']),$item), 'Chặn nhóm hàng khác');
$ok = SlottingPolicy::buildPlan([$item],[$bin],['NVL002'=>'2027-03-31']);
check_wms($ok['valid'] && count($ok['positions'])===1 && abs($ok['positions'][0]['soLuongDieuPhoi']-1000)<0.001, 'Gợi ý đủ lượng 1 ô đúng sức chứa m³');
$notEnough=SlottingPolicy::buildPlan([array_merge($item,['soLuong'=>1100])],[$bin]);
check_wms(!$notEnough['valid'], 'Chặn phân bổ vượt sức chứa của ô');
$one=array_merge($bin,['maViTri'=>'VT_TEST_A','sucChuaKhaDung'=>2.5,'maSKUKe'=>null]);
$two=array_merge($bin,['maViTri'=>'VT_TEST_B','sucChuaKhaDung'=>2.5,'maSKUKe'=>null]);
$dual=SlottingPolicy::buildPlan([$item,array_merge($item,['maSKU'=>'NVL003','maLo'=>'LO_OTHER'])],[$one,$two]);
check_wms($dual['valid'] && count($dual['positions'])===2 && $dual['positions'][0]['maViTri']!==$dual['positions'][1]['maViTri'], 'Hai SKU/lô không chia chung một ô');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['maSKUUuTien'=>'NVL004']),$item), 'Chặn sai SKU ưu tiên ô');
check_wms(!SlottingPolicy::binMatches(array_merge($bin,['skusChoNhap'=>'NVL003']),$item), 'Chặn ô đã giữ chỗ cho SKU khác');
check_wms(SlottingPolicy::binMatches(array_merge($bin,['losTon'=>'LO_TEST']),$item), 'Cho phép cùng lô thêm vào ô');
echo "KET QUA: {$pass} dat, {$fail} loi\n";
exit($fail === 0 ? 0 : 1);
