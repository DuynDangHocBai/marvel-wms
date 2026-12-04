<?php
/**
 * Kiểm thử tự động: Quy trình Phê duyệt / Từ chối của Ban Giám Đốc (BGD)
 * - 4 phân hệ: Kế hoạch SX, Đề nghị mua NVL, Hàng lỗi hỏng, Kiểm kê kho
 * - Đồng bộ WorkflowNotificationService
 * - Khóa kiểm soát chéo: LKH / QLK / NVK / QC bị từ chối quyền approve/reject
 *
 * Dùng beginTransaction() + rollBack() trong finally để giữ nguyên DB marvel_wms sạch sẽ.
 * Chạy: C:\xampp\php\php.exe tests\test_bgd_phe_duyet.php
 */

declare(strict_types=1);

define('TEST_RUNNER', true);
require_once dirname(__DIR__) . '/public/index.php';

use App\Core\Auth;
use App\Core\Database;
use App\Repositories\KeHoachSanXuatRepository;
use App\Repositories\LenhSanXuatRepository;
use App\Repositories\DeNghiMuaRepository;
use App\Repositories\HangLoiRepository;
use App\Repositories\KiemKeRepository;
use App\Services\WorkflowNotificationService;

$db = Database::getConnection();
$khRepo  = new KeHoachSanXuatRepository();
$lsxRepo = new LenhSanXuatRepository();
$dnmRepo = new DeNghiMuaRepository();
$hlRepo  = new HangLoiRepository();
$kkRepo  = new KiemKeRepository();

$results = [];
function assertBgd(array &$results, string $code, string $title, bool $cond, string $detail = ''): void
{
    $results[] = ['code' => $code, 'title' => $title, 'pass' => $cond, 'detail' => $detail];
    echo ($cond ? '[PASS] ' : '[FAIL] ') . "{$code} - {$title}" . ($detail !== '' ? " | {$detail}" : '') . PHP_EOL;
}

echo "=================================================================\n";
echo "KIỂM THỬ TỰ ĐỘNG: PHÊ DUYỆT BGD (4 PHÂN HỆ + PHÂN QUYỀN + CHUÔNG)\n";
echo "=================================================================\n\n";

$db->beginTransaction();

try {
    // Lấy nhân viên & tài khoản BGD thật từ DB
    $bgdUser = $db->query(
        "SELECT tk.maTaiKhoan, tk.tenDangNhap, tk.vaiTro, tk.maNhanVien, nv.hoTen
         FROM tai_khoan_nguoi_dung tk
         JOIN nhan_vien nv ON tk.maNhanVien = nv.maNhanVien
         WHERE tk.vaiTro = 'BGD' LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$bgdUser) {
        throw new \RuntimeException('Không tìm thấy tài khoản BGD trong DB.');
    }

    $maBgdNV = $bgdUser['maNhanVien'];
    $maBgdTK = $bgdUser['maTaiKhoan'];

    // -----------------------------------------------------------------
    // PHẦN A: KIỂM TRA PHÂN QUYỀN CHÉO (RBAC)
    // -----------------------------------------------------------------
    Auth::initSession();
    $modules = ['ke-hoach-san-xuat', 'de-nghi-mua', 'hang-loi', 'kiem-ke'];

    // Giả lập session từng vai trò dưới cấp
    foreach (['LKH', 'QLK', 'NVK', 'QC'] as $subRole) {
        $_SESSION['auth_user'] = [
            'maTaiKhoan' => 'TEST_TK',
            'vaiTro'     => $subRole,
            'maNhanVien' => 'TEST_NV',
        ];
        $allDenied = true;
        foreach ($modules as $mod) {
            if (Auth::can($mod, 'approve') || Auth::can($mod, 'reject')) {
                $allDenied = false;
            }
        }
        assertBgd($results, "RBAC-{$subRole}", "Vai trò {$subRole} bị chặn quyền approve/reject cả 4 phân hệ", $allDenied);
    }

    // Giả lập session BGD
    $_SESSION['auth_user'] = $bgdUser;
    $bgdAllowed = true;
    foreach ($modules as $mod) {
        if (!Auth::can($mod, 'approve') || !Auth::can($mod, 'reject')) {
            $bgdAllowed = false;
        }
    }
    assertBgd($results, 'RBAC-BGD', 'Vai trò BGD có đủ quyền approve/reject cả 4 phân hệ', $bgdAllowed);

    // -----------------------------------------------------------------
    // CHUẨN BỊ FIXTURE 4 CHỨNG TỪ CHỜ DUYỆT & ĐẾM THÔNG BÁO TRƯỚC DUYỆT
    // -----------------------------------------------------------------
    // 1. KHSX chờ duyệt
    $db->prepare(
        "INSERT INTO ke_hoach_san_xuat (maKeHoach, maNhanVienLap, maXuong, ngayLap, ngayBatDau, ngayHoanThanh, trangThai, ghiChu)
         VALUES ('TEST-KH-BGD', :nv, 'XSX001', NOW(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'CHO_DUYET', 'Test BGD KHSX')"
    )->execute(['nv' => $maBgdNV]);
    $db->prepare(
        "INSERT INTO chi_tiet_ke_hoach_san_xuat (maKeHoach, maSKU, maXuong, soLuongSanXuat, soLuongDaGiaoLenh)
         VALUES ('TEST-KH-BGD', 'SP001', 'XSX001', 100, 0)"
    )->execute();

    // 2. Đề nghị mua NVL chờ duyệt
    $maDNM = $dnmRepo->createProposal([
        'maKeHoach'   => '',
        'ngayCanHang' => date('Y-m-d', strtotime('+5 days')),
        'lyDo'        => 'Test BGD duyệt ĐNM',
        'items'       => [['maSKU' => 'NVL001', 'soLuongMua' => 10, 'ngoaiKeHoach' => 1, 'lyDoRieng' => 'Test']],
    ], $maBgdNV, $maBgdTK);

    // 3. Đề xuất xử lý hàng lỗi chờ duyệt (lấy HL001: LO_NVL001_CL tại K_LOI)
    $stockKloiBefore = (float)$db->query(
        "SELECT SUM(tk.soLuongThucTe)
         FROM ton_kho tk JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
         WHERE tk.maLo = 'LO_NVL001_CL' AND vt.maKho = 'K_LOI'"
    )->fetchColumn();

    $db->prepare(
        "INSERT INTO de_xuat_xu_ly_hang_loi (maDeXuat, ngayLap, maNhanVienLap, phuongAn, lyDo, trangThai, tongGiaTri)
         VALUES ('TEST-DXHL-BGD', NOW(), :nv, 'TIEU_HUY', 'Test BGD duyệt hàng lỗi', 'CHO_BGD_DUYET', 90000)"
    )->execute(['nv' => $maBgdNV]);
    $dxId = (int)$db->lastInsertId();
    $db->prepare(
        "INSERT INTO chi_tiet_de_xuat_xu_ly (deXuatId, maHangLoi, maSKU, soLo, ngayHetHan, soLuongXuLy, donGia, thanhTien)
         VALUES (:dxId, 'HL001', 'NVL001', 'LO_NVL001_CL', '2026-12-25', 5.000, 18000, 90000)"
    )->execute(['dxId' => $dxId]);

    // 4. Biên bản kiểm kê chờ BGD duyệt (lấy 1 dòng tồn kho thực tế của K_NVL01)
    $sampleTk = $db->query(
        "SELECT tk.id, tk.maSKU, tk.maLo, tk.maViTri, vt.maKho, tk.soLuongThucTe
         FROM ton_kho tk JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
         WHERE vt.maKho = 'K_NVL01' AND tk.soLuongThucTe > 50 AND tk.soLuongGiuCho = 0
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    $kkOldQty = (float)$sampleTk['soLuongThucTe'];
    $kkNewQty = $kkOldQty + 15.0;

    $db->prepare(
        "INSERT INTO bien_ban_kiem_ke (maBienBan, ngayKiemKe, maKho, maNhanVienLap, trangThai, tongGiaTriThua, tongGiaTriThieu, tongGiaTriChenhLech, giaTriChenhLechRong)
         VALUES ('TEST-BBKK-BGD', CURDATE(), 'K_NVL01', :nv, 'CHO_BGD_DUYET', 15000000, 0, 15000000, 15000000)"
    )->execute(['nv' => $maBgdNV]);
    $db->prepare(
        "INSERT INTO chi_tiet_kiem_ke (maBienBan, maSKU, maLo, maViTri, soLuongSoSach, soLuongThucTe, donGia, soLuongChenhLech, phanLoai, giaTriChenhLech)
         VALUES ('TEST-BBKK-BGD', :sku, :lo, :vt, :ss, :tt, 1000000, 15, 'THUA', 15000000)"
    )->execute([
        'sku' => $sampleTk['maSKU'],
        'lo'  => $sampleTk['maLo'],
        'vt'  => $sampleTk['maViTri'],
        'ss'  => $kkOldQty,
        'tt'  => $kkNewQty,
    ]);

    // Kiểm tra chuông thông báo trước khi duyệt
    $notifBefore = WorkflowNotificationService::forUser($bgdUser);
    $hasAll4Notif = isset(
        $notifBefore['items']['ke-hoach-san-xuat'],
        $notifBefore['items']['de-nghi-mua'],
        $notifBefore['items']['hang-loi'],
        $notifBefore['items']['kiem-ke']
    );
    assertBgd(
        $results,
        'NOTIF-1',
        'Chuông thông báo BGD hiển thị đủ cả 4 phân hệ chờ duyệt',
        $hasAll4Notif && $notifBefore['total'] >= 4,
        'Total=' . $notifBefore['total']
    );

    // -----------------------------------------------------------------
    // PHẦN B: BGD PHÊ DUYỆT CẢ 4 CHỨNG TỪ
    // -----------------------------------------------------------------
    // B1. Phê duyệt KHSX -> DA_DUYET + xuất hiện trong LenhSanXuatRepository::getApprovedPlans()
    $khRepo->approvePlan('TEST-KH-BGD', $maBgdNV, $maBgdTK);
    $khAfter = $khRepo->getById('TEST-KH-BGD');
    $approvedIds = array_column($lsxRepo->getApprovedPlans(), 'maKeHoach');
    assertBgd(
        $results,
        'APPR-KHSX',
        'BGD duyệt KHSX -> DA_DUYET, lưu nguoiDuyet & xuất hiện ở Tạo lệnh SX',
        $khAfter !== null
            && $khAfter['trangThai'] === 'DA_DUYET'
            && $khAfter['nguoiDuyet'] === $maBgdNV
            && !empty($khAfter['ngayDuyet'])
            && in_array('TEST-KH-BGD', $approvedIds, true)
    );

    // B2. Phê duyệt Đề nghị mua NVL -> DA_DUYET
    $dnmRepo->approveProposal($maDNM, $maBgdNV, $maBgdTK);
    $dnmAfter = $dnmRepo->getProposalDetail($maDNM);
    assertBgd(
        $results,
        'APPR-DNM',
        'BGD duyệt Đề nghị mua NVL -> DA_DUYET & lưu nguoiDuyet',
        $dnmAfter !== null && $dnmAfter['trangThai'] === 'DA_DUYET' && $dnmAfter['nguoiDuyet'] === $maBgdNV
    );

    // B3. Phê duyệt Hàng lỗi -> DA_DUYET + trừ tồn kho K_LOI đúng 5.000
    $hlRepo->approveDeXuat('TEST-DXHL-BGD', $maBgdNV, $maBgdTK);
    $hlAfter = $hlRepo->findDeXuatByMa('TEST-DXHL-BGD');
    $stockKloiAfter = (float)$db->query(
        "SELECT SUM(tk.soLuongThucTe)
         FROM ton_kho tk JOIN vi_tri_luu_kho vt ON tk.maViTri = vt.maViTri
         WHERE tk.maLo = 'LO_NVL001_CL' AND vt.maKho = 'K_LOI'"
    )->fetchColumn();
    assertBgd(
        $results,
        'APPR-HL',
        'BGD duyệt Hàng lỗi -> DA_DUYET & trừ tồn kho K_LOI đúng 5 đơn vị',
        $hlAfter !== null
            && $hlAfter['trangThai'] === 'DA_DUYET'
            && $hlAfter['nguoiDuyet'] === $maBgdNV
            && abs(($stockKloiBefore - $stockKloiAfter) - 5.0) < 0.001,
        "K_LOI: {$stockKloiBefore} -> {$stockKloiAfter}"
    );

    // B4. Phê duyệt Kiểm kê -> DA_DUYET + đồng bộ ton_kho bằng đúng soLuongThucTe
    $kkRepo->approveBienBan('TEST-BBKK-BGD', $maBgdNV, 'Đồng ý điều chỉnh', $maBgdTK);
    $kkAfter = $kkRepo->findByMa('TEST-BBKK-BGD');
    $stmtCheckTk = $db->prepare("SELECT soLuongThucTe FROM ton_kho WHERE id = :id");
    $stmtCheckTk->execute(['id' => $sampleTk['id']]);
    $tkSynced = (float)$stmtCheckTk->fetchColumn();
    assertBgd(
        $results,
        'APPR-KK',
        'BGD duyệt Kiểm kê -> DA_DUYET & đồng bộ tồn kho bằng đúng số kiểm đếm',
        $kkAfter !== null
            && $kkAfter['trangThai'] === 'DA_DUYET'
            && $kkAfter['nguoiDuyet'] === $maBgdNV
            && abs($tkSynced - $kkNewQty) < 0.001,
        "ton_kho: {$kkOldQty} -> {$tkSynced}"
    );

    // Kiểm tra chuông thông báo giảm đúng 4 sau khi duyệt xong
    $notifAfter = WorkflowNotificationService::forUser($bgdUser);
    assertBgd(
        $results,
        'NOTIF-2',
        'Chuông thông báo BGD giảm đúng 4 mục sau khi duyệt 4 phiếu',
        ($notifBefore['total'] - $notifAfter['total']) === 4,
        "Before={$notifBefore['total']}, After={$notifAfter['total']}"
    );

    // -----------------------------------------------------------------
    // PHẦN C: KIỂM TRA TỪ CHỐI (REJECT) KHSX & GIẢI PHÓNG ĐƠN HÀNG
    // -----------------------------------------------------------------
    $db->prepare(
        "INSERT INTO don_hang (maDonHang, maKhachHang, ngayDat, ngayGiaoDuKien, trangThai, tongTien, ghiChu)
         VALUES ('TEST-DH-REJ', 'KH001', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'CHO_SAN_XUAT', 1000000, 'Test Reject Order')"
    )->execute();
    $db->prepare(
        "INSERT INTO chi_tiet_don_hang (maDonHang, maSKU, soLuong, donGia, thanhTien)
         VALUES ('TEST-DH-REJ', 'SP001', 25, 40000, 1000000)"
    )->execute();

    $maKhRej = $khRepo->createFromOrders(
        [
            'ngayBatDau' => date('Y-m-d'),
            'ngayHoanThanh' => date('Y-m-d', strtotime('+7 days')),
            'ghiChu' => 'Test Reject from createFromOrders',
        ],
        ['TEST-DH-REJ'],
        [],
        $maBgdNV,
        $maBgdTK
    );

    $availBeforeRej = array_column($khRepo->getAvailableOrderLines(), 'maDonHang');
    assertBgd(
        $results,
        'REJ-PRE',
        'Sau khi tạo KHSX từ đơn hàng, đơn hàng biến mất khỏi getAvailableOrderLines()',
        !in_array('TEST-DH-REJ', $availBeforeRej, true)
    );

    $khRepo->rejectPlan($maKhRej, $maBgdNV, 'Chưa đủ công suất xưởng', $maBgdTK);
    $khRej = $khRepo->getById($maKhRej);
    assertBgd(
        $results,
        'REJ-KHSX',
        'BGD từ chối KHSX -> TU_CHOI & lưu lý do từ chối',
        $khRej !== null && $khRej['trangThai'] === 'TU_CHOI' && $khRej['lyDoTuChoi'] === 'Chưa đủ công suất xưởng'
    );

    $dhStatusAfterRej = (string) $db->query("SELECT trangThai FROM don_hang WHERE maDonHang = 'TEST-DH-REJ'")->fetchColumn();
    $availLinesAfterRej = $khRepo->getAvailableOrderLines();
    $matchedAfterRej = array_values(array_filter($availLinesAfterRej, static fn($r) => $r['maDonHang'] === 'TEST-DH-REJ'));
    assertBgd(
        $results,
        'REJ-RELEASE',
        'Sau khi từ chối KHSX, đơn hàng được giải phóng về CHO_SAN_XUAT và xuất hiện lại đầy đủ ở getAvailableOrderLines()',
        $dhStatusAfterRej === 'CHO_SAN_XUAT'
            && count($matchedAfterRej) === 1
            && abs((float) $matchedAfterRej[0]['soLuongConLai'] - 25.0) < 0.001,
        "don_hang.trangThai={$dhStatusAfterRej}"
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
