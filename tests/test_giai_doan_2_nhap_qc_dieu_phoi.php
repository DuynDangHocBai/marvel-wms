<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/services/SlottingPolicy.php';
require_once __DIR__ . '/../app/services/DieuPhoiService.php';
require_once __DIR__ . '/../app/repositories/DeNghiDieuPhoiRepository.php';
require_once __DIR__ . '/../app/repositories/QcRepository.php';
require_once __DIR__ . '/../app/repositories/DieuPhoiRepository.php';

use App\Core\Database;
use App\Repositories\DeNghiDieuPhoiRepository;
use App\Repositories\QcRepository;
use App\Repositories\DieuPhoiRepository;

$db = Database::getConnection();
$dndpRepo = new DeNghiDieuPhoiRepository($db);
$qcRepo = new QcRepository($db);
$dpRepo = new DieuPhoiRepository();

$testLot = 'TEST-LOT-' . date('His');
$maDeNghi = null;
$maPhieuNhap = null;
$maLenh = null;
$qcCodes = [];

$assert = static function (bool $cond, string $msg): void {
    if (!$cond) {
        throw new \RuntimeException('ASSERTION FAILED: ' . $msg);
    }
    echo "[PASS] {$msg}\n";
};

try {
    // Pick 2 empty active bins in K_NVL01
    $bins = $db->query("SELECT maViTri, sucChuaDaSuDung FROM vi_tri_luu_kho
        WHERE maKho='K_NVL01' AND trangThai='HOAT_DONG' AND khuVucFEFO <> 'CACH_LY'
          AND maSKUUuTien IS NULL AND (sucChuaToiDa - sucChuaDaSuDung) >= 1
          AND maViTri NOT IN (SELECT DISTINCT maViTri FROM ton_kho WHERE soLuongThucTe > 0)
        LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
    $assert(count($bins) === 2, 'Found 2 empty active bins in K_NVL01');
    $bin1 = $bins[0]['maViTri'];
    $bin2 = $bins[1]['maViTri'];
    $bin1CapBefore = (float) $bins[0]['sucChuaDaSuDung'];
    $bin2CapBefore = (float) $bins[1]['sucChuaDaSuDung'];

    $qcBadgeBefore = (int) $db->query("SELECT COUNT(*) FROM vw_qc_cong_viec_cho")->fetchColumn();

    // 1. LKH (NV001) creates new De Nghi Nhap Kho with a brand new NVL lot (CHO_QC)
    $maDeNghi = $dndpRepo->create([
        'loaiNguon' => 'MUA_NVL',
        'maChungTuNguon' => 'DNM-TEST-01',
        'maKho' => 'K_NVL01',
        'maSKU' => 'NVL001',
        'maLo' => $testLot,
        'ngayHetHan' => date('Y-m-d', strtotime('+180 days')),
        'soLuong' => '50',
        'ghiChu' => 'E2E Test Phase 2',
    ], 'NV001');
    $assert(str_starts_with($maDeNghi, 'DNDP-'), "LKH created request {$maDeNghi}");

    $row = $db->query("SELECT trangThai, ketQuaQC, maPhieuNhap FROM de_nghi_dieu_phoi_nhap WHERE maDeNghi = " . $db->quote($maDeNghi))->fetch(PDO::FETCH_ASSOC);
    $assert($row['trangThai'] === 'CHO_QC' && $row['ketQuaQC'] === 'CHO_QC' && $row['maPhieuNhap'] === null,
        'Request starts in CHO_QC with no phieu_nhap_kho');

    $qcBadgeAfterCreate = (int) $db->query("SELECT COUNT(*) FROM vw_qc_cong_viec_cho")->fetchColumn();
    $assert($qcBadgeAfterCreate === $qcBadgeBefore + 1, 'QC pending badge incremented by 1');

    // 2. QLK (NV002) is BLOCKED from approving while CHO_QC
    $blocked = false;
    try {
        $dndpRepo->approve($maDeNghi, 'NV002', 'DUYET', 'Attempt before QC');
    } catch (\DomainException $e) {
        $blocked = true;
    }
    $assert($blocked, 'QLK approve is blocked while request is CHO_QC');

    // 3. QC (NV004) mismatch validation: good + bad != declared qty (50) -> BLOCKED
    $mismatchBlocked = false;
    try {
        $qcRepo->saveResult('DE_NGHI_NHAP', $maDeNghi, [['good' => '30', 'bad' => '10']], 'DAT', 'NV004', 'Mismatch test');
    } catch (\DomainException $e) {
        $mismatchBlocked = true;
    }
    $assert($mismatchBlocked, 'QC saveResult blocks when SL Dat + SL Khong dat != SL khai bao');

    // 4. QC (NV004) passes full quantity (good=50, bad=0) -> auto-creates PNK (CHO_DIEU_PHOI), badge decremented
    $qcCode1 = $qcRepo->saveResult('DE_NGHI_NHAP', $maDeNghi, [['good' => '50', 'bad' => '0']], 'DAT', 'NV004', 'Dat 100%');
    $qcCodes[] = $qcCode1;
    $rowAfterQc = $db->query("SELECT trangThai, ketQuaQC, maPhieuNhap FROM de_nghi_dieu_phoi_nhap WHERE maDeNghi = " . $db->quote($maDeNghi))->fetch(PDO::FETCH_ASSOC);
    $maPhieuNhap = $rowAfterQc['maPhieuNhap'] ?? null;
    $assert($rowAfterQc['trangThai'] === 'CHO_QLK' && $rowAfterQc['ketQuaQC'] === 'DAT' && !empty($maPhieuNhap),
        "QC DAT auto-created phieu_nhap_kho {$maPhieuNhap} ready for dispatch");

    $qcBadgeAfterPass = (int) $db->query("SELECT COUNT(*) FROM vw_qc_cong_viec_cho")->fetchColumn();
    $assert($qcBadgeAfterPass === $qcBadgeBefore, 'QC pending badge decremented back after passing');

    // 6. QLK (NV002) dispatches split across 2 bins (30 + 20) to NVK (NV003)
    $maLenh = $dpRepo->createDispatch($maPhieuNhap, 'K_NVL01', [
        ['maSKU' => 'NVL001', 'maLo' => $testLot, 'maViTri' => $bin1, 'soLuongDieuPhoi' => 30],
        ['maSKU' => 'NVL001', 'maLo' => $testLot, 'maViTri' => $bin2, 'soLuongDieuPhoi' => 20],
    ], 'NV002', 'NV003', 'Split putaway 30/20');
    $assert(!empty($maLenh), "QLK created split dispatch order {$maLenh}");

    // 7. NVK (NV003) confirms receipt & completes both bin items
    $dpRepo->confirmReceiptByWorker($maLenh, 'NV003');
    $detail = $dpRepo->getDispatchDetail($maLenh);
    $assert(($detail['trangThai'] ?? '') === 'DANG_THUC_HIEN' && count($detail['items'] ?? []) === 2,
        'NVK confirmed dispatch -> DANG_THUC_HIEN with 2 split lines');

    foreach ($detail['items'] as $item) {
        $token = bin2hex(random_bytes(16));
        $dpRepo->receiveDispatchItem($maLenh, (int) $item['id'], (float) $item['soLuongDieuPhoi'], 'NV003', $token);
    }

    $pnStatus = $db->query("SELECT trangThai FROM phieu_nhap_kho WHERE maPhieuNhap = " . $db->quote($maPhieuNhap))->fetchColumn();
    $assert(in_array($pnStatus, ['DA_NHAP', 'DA_NHAP_KHO', 'HOAN_THANH'], true), "phieu_nhap_kho completed (status={$pnStatus})");

    $stockRows = $db->query("SELECT maViTri, soLuongThucTe FROM ton_kho WHERE maLo = " . $db->quote($testLot) . " ORDER BY maViTri")->fetchAll(PDO::FETCH_KEY_PAIR);
    $assert((float) ($stockRows[$bin1] ?? 0) === 30.0 && (float) ($stockRows[$bin2] ?? 0) === 20.0,
        'ton_kho updated with 30 and 20 across the 2 split bins');

    $bin1CapAfter = (float) $db->query("SELECT sucChuaDaSuDung FROM vi_tri_luu_kho WHERE maViTri = " . $db->quote($bin1))->fetchColumn();
    $bin2CapAfter = (float) $db->query("SELECT sucChuaDaSuDung FROM vi_tri_luu_kho WHERE maViTri = " . $db->quote($bin2))->fetchColumn();
    $assert(abs(($bin1CapAfter - $bin1CapBefore) - 30.0) < 0.001 && abs(($bin2CapAfter - $bin2CapBefore) - 20.0) < 0.001,
        'Bin used capacities increased by 30 and 20 units');

    echo "\nALL PHASE 2 E2E CHECKS PASSED!\n";
} finally {
    // Cleanup test records in reverse dependency order
    if ($maLenh) {
        $db->exec("DELETE FROM lich_su_thuc_nhap_dieu_phoi WHERE maLenhDieuPhoi = " . $db->quote($maLenh));
        $db->exec("DELETE FROM chi_tiet_lenh_dieu_phoi WHERE maLenhDieuPhoi = " . $db->quote($maLenh));
        $db->exec("DELETE FROM lenh_dieu_phoi_kho WHERE maLenhDieuPhoi = " . $db->quote($maLenh));
    }
    $db->exec("DELETE FROM giao_dich_kho WHERE maLo = " . $db->quote($testLot));
    $db->exec("DELETE FROM ton_kho WHERE maLo = " . $db->quote($testLot));
    if ($maPhieuNhap) {
        $db->exec("DELETE FROM qc_chi_tiet_kiem_tra WHERE maPhieuQC IN (SELECT maPhieuQC FROM qc_phieu_kiem_tra WHERE maChungTu = " . $db->quote($maPhieuNhap) . ")");
        $db->exec("DELETE FROM qc_phieu_kiem_tra WHERE maChungTu = " . $db->quote($maPhieuNhap));
        $db->exec("UPDATE de_nghi_dieu_phoi_nhap SET maPhieuNhap = NULL WHERE maDeNghi = " . $db->quote((string) $maDeNghi));
        $db->exec("DELETE FROM chi_tiet_phieu_nhap_kho WHERE maPhieuNhap = " . $db->quote($maPhieuNhap));
        $db->exec("DELETE FROM phieu_nhap_kho WHERE maPhieuNhap = " . $db->quote($maPhieuNhap));
    }
    if ($maDeNghi) {
        $db->exec("DELETE FROM qc_chi_tiet_kiem_tra WHERE maPhieuQC IN (SELECT maPhieuQC FROM qc_phieu_kiem_tra WHERE maChungTu = " . $db->quote($maDeNghi) . ")");
        $db->exec("DELETE FROM qc_phieu_kiem_tra WHERE maChungTu = " . $db->quote($maDeNghi));
        $db->exec("DELETE FROM de_nghi_dieu_phoi_nhap WHERE maDeNghi = " . $db->quote($maDeNghi));
    }
    $db->exec("DELETE FROM bien_ban_kiem_tra_chat_luong WHERE maLo = " . $db->quote($testLot));
    $db->exec("DELETE FROM lo_hang WHERE maLo = " . $db->quote($testLot));
    if (!empty($bin1)) {
        $db->exec("UPDATE vi_tri_luu_kho SET sucChuaDaSuDung = " . $bin1CapBefore . " WHERE maViTri = " . $db->quote($bin1));
    }
    if (!empty($bin2)) {
        $db->exec("UPDATE vi_tri_luu_kho SET sucChuaDaSuDung = " . $bin2CapBefore . " WHERE maViTri = " . $db->quote($bin2));
    }
    // Recalculate warehouse used/reserved capacity from bins
    $db->exec("UPDATE kho k SET k.sucChuaDaSuDung = (SELECT COALESCE(SUM(sucChuaDaSuDung),0) FROM vi_tri_luu_kho WHERE maKho = k.maKho), k.sucChuaDaHenNhap = 0 WHERE k.maKho = 'K_NVL01'");
}
