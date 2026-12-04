<?php
/**
 * Kiểm thử tự động: Quản lý vị trí lưu kho (QLK)
 * Dùng beginTransaction() + rollBack() để giữ nguyên DB marvel_wms sạch sẽ.
 * Chạy: C:\xampp\php\php.exe tests\test_vi_tri_luu_kho.php
 */

declare(strict_types=1);

define('TEST_RUNNER', true);
require_once dirname(__DIR__) . '/public/index.php';

use App\Core\Database;
use App\Repositories\DieuPhoiRepository;

$db = Database::getInstance()->getConnection();
$repo = new DieuPhoiRepository();
$results = [];

function assertVt(array &$results, string $id, string $title, bool $pass, string $detail = ''): void
{
    $results[] = ['id' => $id, 'title' => $title, 'pass' => $pass, 'detail' => $detail];
    $tag = $pass ? '[PASS]' : '[FAIL]';
    echo "{$tag} {$id} - {$title}" . ($detail !== '' ? " | {$detail}" : '') . PHP_EOL;
}

echo "=================================================================\n";
echo "KIỂM THỬ TỰ ĐỘNG: QUẢN LÝ VỊ TRÍ LƯU KHO (QLK)\n";
echo "=================================================================\n\n";

$db->beginTransaction();

try {
    // 1. Thêm vị trí mới -> tự sinh mã & trạng thái Còn trống
    $newCode = $repo->createLocation([
        'maKho' => 'K_NVL01',
        'maDay' => 'DZ',
        'maKe' => 'K99',
        'tang' => 2,
        'oChua' => 'O-09',
        'sucChuaToiDa' => '1500',
        'loaiHangLuuTru' => 'NGUYEN_VAT_LIEU',
        'donViTinh' => 'kg',
    ]);
    $createdList = $repo->getLocationsForManagement(['maKho' => 'K_NVL01', 'keyword' => $newCode]);
    $createdRow = $createdList[0] ?? null;
    assertVt(
        $results,
        'VT-CREATE',
        'Thêm vị trí mới tự sinh mã 5 cấp chuẩn VT_* kèm ĐVT và trạng thái Còn trống',
        $createdRow !== null
            && $createdRow['maViTri'] === $newCode
            && (bool) preg_match('/^VT_NVL01_DZ_K99_T2_O09$/', $newCode)
            && ($createdRow['donViTinh'] ?? '') === 'kg'
            && $createdRow['trangThai'] === 'HOAT_DONG'
            && $createdRow['trangThaiHienThi'] === 'CON_TRONG',
        "maViTri={$newCode}"
    );

    // 2. Exception 7.1: Sức chứa <= 0 hoặc không phải số
    $errZero = '';
    try {
        $repo->createLocation([
            'maKho' => 'K_NVL01',
            'maDay' => 'DZ',
            'maKe' => 'K99',
            'tang' => 3,
            'oChua' => 'O-10',
            'sucChuaToiDa' => '0',
            'loaiHangLuuTru' => 'NGUYEN_VAT_LIEU',
        ]);
    } catch (\InvalidArgumentException $e) {
        $errZero = $e->getMessage();
    }
    assertVt(
        $results,
        'VT-EX71',
        'Exception 7.1: Chặn sức chứa <= 0 đúng thông báo chuẩn',
        $errZero === 'Sức chứa tối đa phải là giá trị số lớn hơn 0',
        $errZero
    );

    // 3. Alternative Flow 3.1: Cập nhật thông tin vị trí
    $repo->updateLocation($newCode, [
        'maKho' => 'K_NVL01',
        'maDay' => 'DZ2',
        'maKe' => 'K99',
        'tang' => 2,
        'oChua' => 'O-09',
        'sucChuaToiDa' => '2200',
        'loaiHangLuuTru' => 'BAO_BI',
        'donViTinh' => 'cuộn',
    ]);
    $updatedCode = 'VT_NVL01_DZ2_K99_T2_O09';
    $updatedRow = ($repo->getLocationsForManagement(['keyword' => $updatedCode]))[0] ?? null;
    assertVt(
        $results,
        'VT-UPDATE',
        'Alternative Flow 3.1: Cập nhật sức chứa, ĐVT, loại hàng và đồng bộ lại maViTri 5 cấp',
        $updatedRow !== null
            && $updatedRow['maViTri'] === $updatedCode
            && abs((float) $updatedRow['sucChuaToiDa'] - 2200.0) < 0.001
            && ($updatedRow['donViTinh'] ?? '') === 'cuộn'
            && $updatedRow['loaiHangLuuTru'] === 'BAO_BI'
    );

    // 4. Exception 3.2.1: Chặn khóa vị trí khi vẫn còn hàng tồn
    $nonEmptyVt = (string) $db->query("SELECT maViTri FROM ton_kho WHERE soLuongThucTe > 0 LIMIT 1")->fetchColumn();
    $errLock = '';
    try {
        $repo->lockLocationForMaintenance($nonEmptyVt);
    } catch (\InvalidArgumentException $e) {
        $errLock = $e->getMessage();
    }
    assertVt(
        $results,
        'VT-EX321',
        'Exception 3.2.1: Từ chối khóa vị trí khi còn hàng tồn',
        $nonEmptyVt !== '' && $errLock === 'Không thể khóa vị trí do vẫn còn hàng tồn',
        "vt={$nonEmptyVt} | msg={$errLock}"
    );

    // 5. Alternative Flow 3.2: Khóa bảo trì thành công khi tồn = 0 & mở khóa lại
    $repo->lockLocationForMaintenance($updatedCode);
    $lockedRow = ($repo->getLocationsForManagement(['keyword' => $updatedCode]))[0] ?? null;
    $repo->unlockLocation($updatedCode);
    $unlockedRow = ($repo->getLocationsForManagement(['keyword' => $updatedCode]))[0] ?? null;
    assertVt(
        $results,
        'VT-LOCK',
        'Alternative Flow 3.2: Khóa bảo trì khi tồn = 0 -> BAO_TRI và mở khóa -> HOAT_DONG',
        $lockedRow !== null
            && $lockedRow['trangThai'] === 'BAO_TRI'
            && $lockedRow['trangThaiHienThi'] === 'BAO_TRI'
            && $unlockedRow !== null
            && $unlockedRow['trangThai'] === 'HOAT_DONG'
    );
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
        echo "\n[CLEANUP] Đã ROLLBACK toàn bộ transaction — Database marvel_wms giữ nguyên trạng thái sạch.\n";
    }
}

$pass = count(array_filter($results, static fn($r) => $r['pass']));
$total = count($results);
echo "\n=================================================================\n";
echo "TỔNG KẾT: {$pass}/{$total} PASS\n";
echo "=================================================================\n";
exit($pass === $total ? 0 : 1);
