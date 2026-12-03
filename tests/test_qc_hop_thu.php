<?php
// php tests/test_qc_hop_thu.php | Không kết nối hoặc sửa dữ liệu MySQL.
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
require_once __DIR__.'/../app/repositories/QcRepository.php';
$root=dirname(__DIR__);
$tests=0;$pass=0;
$test=function(bool $condition,string $title) use (&$tests,&$pass):void {
    $tests++;if($condition){$pass++;echo "[PASS] $title\n";}else echo "[FAIL] $title\n";
};
$r=(new ReflectionClass(App\Repositories\QcRepository::class))->newInstanceWithoutConstructor();
$m=(new ReflectionMethod(App\Repositories\QcRepository::class,'assertPending'));
foreach ([
 ['DE_NGHI_NHAP',['trangThai'=>'CHO_QC','ketQuaQC'=>'CHO_QC'],true],
 ['DE_NGHI_NHAP',['trangThai'=>'CHO_QLK','ketQuaQC'=>'KHONG_AP_DUNG'],true],
 ['DE_NGHI_NHAP',['trangThai'=>'CHO_QLK','ketQuaQC'=>'DAT'],false],
 ['DE_NGHI_NHAP',['trangThai'=>'DA_DUYET','ketQuaQC'=>'DAT'],false],
 ['DE_NGHI_NHAP',['trangThai'=>'TU_CHOI','ketQuaQC'=>'KHONG_DAT'],false],
 ['NHAP',['trangThai'=>'CHO_DIEU_PHOI'],true],
 ['NHAP',['trangThai'=>'DA_NHAP'],false],
 ['XUAT',['trangThai'=>'CHO_XUAT'],true],
 ['XUAT',['trangThai'=>'DA_XUAT'],false],
 ['TRA_VE',['trangThai'=>'CHO_XU_LY'],true],
 ['TRA_VE',['trangThai'=>'DA_XU_LY'],false],
 ['HANG_LOI',['trangThai'=>'CHO_XU_LY'],true],
 ['HANG_LOI',['trangThai'=>'HOAN_THANH'],false],
] as $case) {
    $actual=true;try{$m->invoke($r,$case[0],$case[1]);}catch(DomainException $e){$actual=false;}
    $test($actual===$case[2],$case[0].' / '.$case[1]['trangThai']);
}
$route=file_get_contents($root.'/app/core/Router.php');
foreach(['kiem-dinh-qc/index','kiem-dinh-qc/inspect','kiem-dinh-qc/save'] as $name)
    $test(strpos($route,"'{$name}' =>")!==false,'Route '.$name);
$perms=require $root.'/app/config/permissions.php';
$qc=$perms['modules']['kiem-dinh-qc']??[];
$test(($qc['write']??[])===['QC'],'QC là vai trò duy nhất có quyền ghi');
$test(in_array('QC',$qc['view']??[],true),'QC được xem phiếu duyệt');
$repo=file_get_contents($root.'/app/repositories/DeNghiDieuPhoiRepository.php');
$test(str_contains($repo,"'status'=>'CHO_QC'"),'Đề nghị mới phải chờ QC');
$test(str_contains($repo,"loaiNghiepVu='DE_NGHI_NHAP'"),'QLK kiểm tra QC đề nghị');
$test(str_contains($repo,"'NHAP',:pn,1,'DAT'"),'QC được chuyển tiếp sang phiếu nhập');
$sql=file_get_contents($root.'/database/migrations/20261124_qc_hop_thu_duyet.sql');
$test(str_contains($sql,"'DE_NGHI_NHAP'") && str_contains($sql,'vw_qc_cong_viec_cho'),'SQL khai báo đề nghị và hộp thư');
$test(str_contains(file_get_contents($root.'/app/services/WorkflowNotificationService.php'),"'table' => 'vw_qc_cong_viec_cho'"),'Thông báo QC dùng cùng VIEW');
echo "KET QUA: {$pass}/{$tests} đạt\n";
exit($pass===$tests?0:1);
