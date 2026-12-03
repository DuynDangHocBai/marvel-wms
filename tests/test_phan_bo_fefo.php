<?php
/**
 * Bộ test độc lập của PhanBoService (không kết nối MySQL, KHÔNG sửa dữ liệu).
 * Chạy: php tests/test_phan_bo_fefo.php
 */
require_once dirname(__DIR__) . '/app/repositories/PhanBoRepository.php';
require_once dirname(__DIR__) . '/app/services/PhanBoService.php';

use App\Repositories\PhanBoRepository;
use App\Services\PhanBoService;

class FakePhanBoRepo extends PhanBoRepository
{
    public array $stock = [];
    public array $needs = [];
    public array $lots = [];
    public array $order = ['trangThai' => 'DA_PHAT'];
    public function __construct() {}
    public function getOrderHeader(string $maLenhSX, bool $forUpdate = false): ?array { return $this->order; }
    public function getNVLNeedsForOrder(string $maLenhSX): array { return $this->needs; }
    public function getTonKhoRow(string $maLo, string $maViTri, bool $forUpdate = false): ?array { return $this->stock[$maLo . '|' . $maViTri] ?? null; }
    public function getAvailableLotsForSKU(string $maSKU, ?string $maKho = null): array {
        return array_values(array_filter($this->lots[$maSKU] ?? [], static fn ($it) => !$maKho || $it['maKho'] === $maKho));
    }
}

$repo = new FakePhanBoRepo();
$repo->needs = [['maSKU'=>'NVL002','tenHang'=>'Bột mì','donViTinh'=>'kg','soLuongConLai'=>10]];
$base = [
    'maSKU'=>'NVL002','maKho'=>'K001','trangThaiChatLuong'=>'DAT',
    'trangThaiLo'=>'HOAT_DONG','trangThaiViTri'=>'HOAT_DONG',
    'trangThaiKho'=>'HOAT_DONG','ngayHetHan'=>'2028-12-31',
    'tonKhaDungLo'=>5,
];
$repo->stock['L1|VT1'] = $base;
$service = new PhanBoService($repo);
$line = ['maLo'=>'L1','maViTri'=>'VT1','maSKU'=>'NVL002','soLuongPhanBo'=>4];
$passed = 0;
$tests = 0;
function check(bool $ok, string $name): void {
    global $passed, $tests;
    $tests++;
    if ($ok) $passed++;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
}
check($service->validateAllocation('LSX','K001',[$line])['valid'], 'Phân bổ đúng kho và đủ tồn');
check(!$service->validateAllocation('LSX','K002',[$line])['valid'], 'Chặn phân bổ sai kho nguồn');
check(!$service->validateAllocation('LSX','K001',[array_merge($line,['maSKU'=>'NVL003'])])['valid'], 'Chặn sai SKU lô');
check(!$service->validateAllocation('LSX','K001',[array_merge($line,['soLuongPhanBo'=>6])])['valid'], 'Chặn phân bổ vượt tồn');
check(!$service->validateAllocation('LSX','K001',[$line,$line])['valid'], 'Chặn tổng trùng lô vượt tồn');
$repo->stock['L1|VT1']['trangThaiChatLuong']='CACH_LY';
check(!$service->validateAllocation('LSX','K001',[$line])['valid'], 'Chặn lô cách ly');
$repo->stock['L1|VT1']=$base;
$repo->stock['L1|VT1']['ngayHetHan']='2020-01-01';
check(!$service->validateAllocation('LSX','K001',[$line])['valid'], 'Chặn lô hết hạn');
$repo->stock['L1|VT1']=$base;
$repo->stock['L1|VT1']['trangThaiViTri']='KHOA';
check(!$service->validateAllocation('LSX','K001',[$line])['valid'], 'Chặn vị trí khóa');
$repo->stock['L1|VT1']=$base;
check(!$service->validateAllocation('LSX','K001',[])['valid'], 'Chặn phiếu không có dòng phân bổ');
$repo->lots['NVL002']=[
    ['maLo'=>'L1','maViTri'=>'VT1','maKho'=>'K001','ngayHetHan'=>'2027-12-01','tonKhaDungLo'=>3],
    ['maLo'=>'L2','maViTri'=>'VT2','maKho'=>'K002','ngayHetHan'=>'2028-12-01','tonKhaDungLo'=>7],
];
$onlyK1=$service->suggestFEFO('LSX','K001');
check(count($onlyK1)===1 && $onlyK1[0]['soLuongPhanBo']===3.0, 'Gợi ý chỉ lô trong kho đã chọn');
$all=$service->suggestFEFO('LSX');
check(count($all)===2 && $all[0]['soLuongPhanBo']===3.0 && $all[1]['soLuongPhanBo']===7.0, 'Gợi ý liên kho chỉ ở chế độ xem (không tạo phiếu)');
echo "KET QUA: {$passed}/{$tests} PASS" . PHP_EOL;
exit($passed === $tests ? 0 : 1);
