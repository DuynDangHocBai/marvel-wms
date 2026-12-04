<?php
/**
 * Test offline cho phân bổ FEFO nhiều kho.
 * Không kết nối và không cập nhật MySQL thật.
 * Chạy: php tests/test_phan_bo_nhieu_kho.php
 */
require_once dirname(__DIR__) . '/app/repositories/PhanBoRepository.php';
require_once dirname(__DIR__) . '/app/services/PhanBoService.php';

use App\Repositories\PhanBoRepository;
use App\Services\PhanBoService;

class MockTxPDO extends PDO
{
    public bool $active = false;
    public int $commits = 0;
    public int $rollbacks = 0;
    public function __construct() {}
    public function beginTransaction(): bool { $this->active = true; return true; }
    public function inTransaction(): bool { return $this->active; }
    public function commit(): bool { $this->active = false; $this->commits++; return true; }
    public function rollBack(): bool { $this->active = false; $this->rollbacks++; return true; }
}

class MockRepo extends PhanBoRepository
{
    public array $saved = [];
    public ?string $failOn = null;
    public function __construct() {}
    public function getOrderHeader(string $id, bool $lock = false): ?array
    { return ['maLenhSX' => $id, 'trangThai' => 'DA_PHAT']; }
    public function getNVLNeedsForOrder(string $id): array
    { return [
        ['maSKU' => 'NVL002', 'tenHang' => 'Bột', 'donViTinh' => 'kg', 'soLuongConLai' => 4500],
        ['maSKU' => 'NVL005', 'tenHang' => 'Bơ', 'donViTinh' => 'kg', 'soLuongConLai' => 1200],
        ['maSKU' => 'BB005', 'tenHang' => 'Hộp', 'donViTinh' => 'cái', 'soLuongConLai' => 30000],
    ]; }
    public function getAvailableLotsForSKU(string $sku, ?string $kho = null): array
    {
        $data = [
            'NVL002' => [['maLo'=>'LO_BOT','maViTri'=>'VT_K01','maKho'=>'K_NVL01','ngayHetHan'=>'2026-12-20','tonKhaDungLo'=>5000]],
            'NVL005' => [['maLo'=>'LO_BO','maViTri'=>'VT_K02','maKho'=>'K_NVL02','ngayHetHan'=>'2026-11-30','tonKhaDungLo'=>1500]],
            'BB005' => [['maLo'=>'LO_HOP','maViTri'=>'VT_K04','maKho'=>'K_NVL04','ngayHetHan'=>null,'tonKhaDungLo'=>50000]],
        ];
        $rows = $data[$sku] ?? [];
        return $kho === null ? $rows : array_values(array_filter($rows,fn($r)=> $r['maKho'] === $kho));
    }
    public function getTonKhoRow(string $lot,string $pos,bool $lock=false): ?array
    {
        $data = [
            'LO_BOT|VT_K01' => ['maKho'=>'K_NVL01','maSKU'=>'NVL002','tonKhaDungLo'=>5000],
            'LO_BO|VT_K02' => ['maKho'=>'K_NVL02','maSKU'=>'NVL005','tonKhaDungLo'=>1500],
            'LO_HOP|VT_K04' => ['maKho'=>'K_NVL04','maSKU'=>'BB005','tonKhaDungLo'=>50000],
        ];
        if (!isset($data[$lot.'|'.$pos])) return null;
        return $data[$lot.'|'.$pos] + [
            'trangThaiChatLuong'=>'DAT','trangThaiLo'=>'HOAT_DONG',
            'trangThaiViTri'=>'HOAT_DONG','trangThaiKho'=>'HOAT_DONG','ngayHetHan'=>'2026-12-20'
        ];
    }
    public function createAllocation(string $order,string $wh,array $items,string $person,string $note='',?string $account=null): string
    {
        if ($wh === $this->failOn) throw new RuntimeException('Mô phỏng lỗi ghi phiếu kho '.$wh);
        foreach ($items as $row) {
            if ($this->getTonKhoRow($row['maLo'],$row['maViTri'])['maKho'] !== $wh)
                throw new RuntimeException('Lưu sai kho');
        }
        $this->saved[] = ['warehouse'=>$wh,'items'=>$items];
        return 'TEST-'. $wh;
    }
}
function check(bool $ok,string $description): void
{
    static $count=0;
    if (!$ok) { echo "[FAIL] $description\n"; exit(1); }
    echo '[PASS '.(++$count)."] $description\n";
}
$repo=new MockRepo();
$pdo=new MockTxPDO();
$rp=new ReflectionProperty(PhanBoRepository::class,'db');
$rp->setAccessible(true);
$rp->setValue($repo,$pdo);
$service=new PhanBoService($repo);
$plan=$service->suggestFEFO('LSX-TEST','AUTO');
check(count($plan)===3,'AUTO gợi ý đủ 3 SKU từ ba kho');
check(count(array_unique(array_column($plan,'maKho')))===3,'Các dòng giữ đúng mã kho');
check($plan[0]['soLuongPhanBo']==4500 && $plan[1]['soLuongPhanBo']==1200 && $plan[2]['soLuongPhanBo']==30000,'Không vượt nhu cầu từng SKU');
check(count($service->suggestFEFO('LSX-TEST','K_NVL01'))===1,'Chọn K_NVL01 chỉ có NVL002');
check($service->validateAllocation('LSX-TEST','AUTO',$plan)['valid'],'Kiểm tra nhiều kho được phép');
check(!$service->validateAllocation('LSX-TEST','K_NVL01',$plan)['valid'],'Chặn lưu lô ở kho khác khi chọn một kho');
$codes=$repo->createAllocationsMultiWarehouse('LSX-TEST',$plan,'NV002');
check(count($codes)===3 && $codes[0]==='TEST-K_NVL01' && $codes[1]==='TEST-K_NVL02' && $codes[2]==='TEST-K_NVL04','Tạo 3 phiếu nguồn riêng biệt đúng kho');
check($pdo->commits===1 && !$pdo->inTransaction(),'Cả ba phiếu dùng chung một commit');
$repo->failOn='K_NVL02';
$didThrow=false;
try { $repo->createAllocationsMultiWarehouse('LSX-TEST',$plan,'NV002'); }
catch(RuntimeException $e){$didThrow=true;}
check($didThrow && $pdo->rollbacks===1,'Nếu một kho lỗi, rollback toàn bộ lần lưu');
$bad=$plan;
$bad[0]['maSKU']='NVL005';
$didThrow=false;
try{$repo->createAllocationsMultiWarehouse('LSX-TEST',$bad,'NV002');}catch(RuntimeException $e){$didThrow=true;}
check($didThrow && $pdo->rollbacks===2,'Chặn lô sai SKU ở backend');
check(strpos(file_get_contents(dirname(__DIR__).'/app/views/phan_bo/create.php'),"onKhoSelectChange('AUTO')")!==false,'Màn hình có chế độ tự chọn nhiều kho');
echo "Hoàn tất: 11/11 bài kiểm thử offline đạt. MySQL thực tế chưa được kiểm thử.\n";
