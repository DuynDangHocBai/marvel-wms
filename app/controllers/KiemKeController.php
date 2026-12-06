<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Core\Database;
use App\Repositories\KiemKeRepository;
use App\Services\KiemKeService;
use PDO;

/**
 * Controller: Tra cứu, lập biên bản và cập nhật chênh lệch kiểm kê (UC 2.6.1, 2.6.2, 2.6.3)
 * Quyền GHI: QLK, QTV | Quyền XEM: QLK, BGD, QTV | Phê duyệt: BGD
 */
class KiemKeController extends Controller
{
    private const MODULE = 'kiem-ke';
    private KiemKeRepository $repo;
    private KiemKeService $service;

    public function __construct()
    {
        $this->repo = new KiemKeRepository();
        $this->service = new KiemKeService();
    }

    /**
     * Danh sách biên bản kiểm kê (Giao diện theo Mẫu 01: Tra cứu tiến độ / danh sách)
     */

    /**
     * Tra cứu báo cáo kiểm kê
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        // 1. Lấy điều kiện tìm kiếm
        $filters = [
            'keyword'   => trim((string) $this->get('keyword', '')),
            'maKho'     => trim((string) $this->get('maKho', '')),
            'trangThai' => trim((string) $this->get('trangThai', '')),
            'tuNgay'    => trim((string) $this->get('tuNgay', '')),
            'denNgay'   => trim((string) $this->get('denNgay', '')),
        ];

        $errors = [];
        $items = [];

        // 2. Kiểm tra trạng thái
        $allowedStatuses = [
            'DANG_KIEM_KE',
            'CHO_QLK_DUYET',
            'CHO_BGD_DUYET',
            'DA_DUYET',
            'TU_CHOI'
        ];

        if (
            $filters['trangThai'] !== '' &&
            !in_array($filters['trangThai'], $allowedStatuses, true)
        ) {
            $errors[] = 'Trạng thái tìm kiếm không hợp lệ.';
        }

        // 3. Kiểm tra định dạng ngày
        foreach (['tuNgay', 'denNgay'] as $field) {
            if ($filters[$field] !== '') {
                $date = \DateTime::createFromFormat('!Y-m-d', $filters[$field]);

                if (
                    !$date ||
                    $date->format('Y-m-d') !== $filters[$field]
                ) {
                    $errors[] = 'Ngày tìm kiếm không đúng định dạng.';
                    break;
                }
            }
        }

        if (
            $filters['keyword'] !== '' &&
            preg_match('/[<>{}\[\];$]/', $filters['keyword'])
        ) {
            $errors[] = 'Điều kiện tìm kiếm không hợp lệ';
        }

        // 4. Kiểm tra khoảng thời gian
        if (
            $filters['tuNgay'] !== '' &&
            $filters['denNgay'] !== '' &&
            $filters['tuNgay'] > $filters['denNgay']
        ) {
            $errors[] = 'Điều kiện tìm kiếm không hợp lệ';
        }

        // 5. Thực hiện tìm kiếm nếu điều kiện hợp lệ
        if (empty($errors)) {
            $items = $this->repo->getAll($filters);
        } else {
            Flash::error('Điều kiện tìm kiếm không hợp lệ');
        }

        if ($this->get('export') === '1' && empty($errors)) {
            $rows = [];
            foreach ($items as $it) {
                $rows[] = [
                    $it['maBienBan'] ?? '',
                    !empty($it['ngayKiemKe']) ? date('d/m/Y', strtotime($it['ngayKiemKe'])) : '',
                    $it['tenKho'] ?? ($it['maKho'] ?? ''),
                    $it['tenNhanVienLap'] ?? ($it['maNhanVienLap'] ?? ''),
                    $it['soMatHang'] ?? 0,
                    $it['tongGiaTriChenhLech'] ?? 0,
                    $it['trangThai'] ?? '',
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'bien_ban_kiem_ke_' . date('Ymd_His') . '.csv',
                ['Mã biên bản', 'Ngày kiểm kê', 'Kho', 'Người lập', 'Số SKU', 'Tổng giá trị chênh lệch', 'Trạng thái'],
                $rows
            );
        }

        // 6. Lấy danh sách kho cho bộ lọc
        $db = Database::getConnection();

        $khoList = $db->query("
        SELECT maKho, tenKho
        FROM kho
        WHERE trangThai = 'HOAT_DONG'
        ORDER BY maKho ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

        // 7. Kiểm tra quyền
        $canWrite  = Auth::can(self::MODULE, 'update');
        $canCreate = Auth::can(self::MODULE, 'create') && in_array(Auth::role(), ['QLK', 'QTV'], true);
        $canDelete = Auth::can(self::MODULE, 'delete') && in_array(Auth::role(), ['QLK', 'QTV'], true);

        $paged = \App\Helpers\PaginationHelper::paginateArray($items);

        // 8. Hiển thị kết quả
        $this->render('kiem_ke/index', [
            'pageTitle'  => 'Kiểm kê & Chênh lệch kho',
            'items'      => $paged['items'],
            'pagination' => $paged['pagination'],
            'filters'    => $filters,
            'khoList'    => $khoList,
            'canWrite'   => $canWrite,
            'canCreate'  => $canCreate,
            'canDelete'  => $canDelete,
            'errors'     => $errors,
        ]);
    }

    /**
     * Cập nhật chênh lệch kiểm kê (Giao diện theo Mẫu 03: Form lập chứng từ)
     */
    public function update(): void
    {
        Auth::requirePermission(self::MODULE, 'update');

        $maBienBan = $this->get('id') ?? $this->post('maBienBan') ?? '';
        if (empty($maBienBan)) {
            Flash::warning('Vui lòng chọn một biên bản kiểm kê để cập nhật chênh lệch.');
            $this->redirect('?route=kiem-ke/index');
            return;
        }

        $record = $this->repo->findByMa($maBienBan);
        if (!$record) {
            Flash::error("Không tìm thấy biên bản kiểm kê: {$maBienBan}.");
            $this->redirect('?route=kiem-ke/index');
            return;
        }

        // RÀNG BUỘC: Chỉ cho phép cập nhật chênh lệch trên biên bản chưa chốt
        if (!in_array($record['trangThai'], ['DANG_KIEM_KE', 'CHO_BGD_DUYET'], true)) {
            Flash::warning("Biên bản {$maBienBan} đã chốt ({$record['trangThai']}), chỉ được xem thông tin.");
            $this->redirect("?route=kiem-ke/detail&id={$maBienBan}");
            return;
        }

        $calculated = null;

        // Xử lý POST (Tính chênh lệch hoặc Lưu kết quả)
        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect("?route=kiem-ke/chenh-lech&id={$maBienBan}");
                return;
            }

            $postedActual = $this->post('actual', []);
            if (is_array($postedActual) && !empty($postedActual)) {
                foreach ($record['chiTiet'] as &$ctLine) {
                    $lineId = $ctLine['id'] ?? null;
                    if ($lineId !== null && array_key_exists($lineId, $postedActual)) {
                        $ctLine['soLuongThucTe'] = $postedActual[$lineId];
                    }
                }
                unset($ctLine);
            }

            $calculated = $this->service->calculate($record);
            $formAction = $this->post('form_action', 'save');

            if ($formAction === 'calculate') {
                if (!$calculated['valid']) {
                    Flash::error(implode(' ', $calculated['errors']));
                } else {
                    Flash::info('Đã tính toán số liệu chênh lệch kiểm kê.');
                }
                $this->render('kiem_ke/update', [
                    'pageTitle'  => 'Cập nhật chênh lệch kiểm kê',
                    'record'     => $record,
                    'calculated' => $calculated,
                ]);
                return;
            }

            if ($formAction === 'save') {
                if (!$calculated['valid']) {
                    Flash::error('Không thể lưu do số liệu chưa hợp lệ: ' . implode(' ', $calculated['errors']));
                    $this->render('kiem_ke/update', [
                        'pageTitle'  => 'Cập nhật chênh lệch kiểm kê',
                        'record'     => $record,
                        'calculated' => $calculated,
                    ]);
                    return;
                }

                try {
                    $user = Auth::user();
                    $this->repo->saveCalculated(
                        $maBienBan,
                        $calculated,
                        $user['maNhanVien'] ?? 'NV002',
                        $user['maTaiKhoan'] ?? null
                    );

                    Flash::success('Cập nhật chênh lệch kiểm kê thành công');
                    $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan));
                    return;
                } catch (\Throwable $e) {
                    error_log('Lỗi khi lưu kết quả kiểm kê: ' . $e->getMessage());
                    Flash::error('Không thể lưu thông tin chênh lệch');
                }
            }
        }

        $this->render('kiem_ke/update', [
            'pageTitle'  => 'Cập nhật chênh lệch kiểm kê',
            'record'     => $record,
            'calculated' => $calculated,
        ]);
    }

    /**
     * API JSON: Lấy danh sách hàng hóa tồn kho theo mã kho cho form lập biên bản kiểm kê.
     */
    public function itemsByWarehouse(): void
    {
        Auth::requirePermission(self::MODULE, 'items-by-warehouse');
        $maKho = trim((string) $this->get('maKho', ''));
        if ($maKho === '' || !$this->repo->isActiveWarehouse($maKho)) {
            $this->json(['ok' => false, 'message' => 'Kho không tồn tại hoặc không hoạt động.', 'items' => []], 404);
            return;
        }
        $this->json([
            'ok'        => true,
            'warehouse' => $this->repo->getWarehouseInfo($maKho),
            'items'     => $this->repo->getStockItemsByWarehouse($maKho),
        ]);
    }

    /**
     * Lưu biên bản kiểm kê mới (POST từ route kiem-ke/store hoặc kiem-ke/create).
     */
    public function store(): void
    {
        $this->create();
    }

    /** Lập biên bản kiểm kê mới theo use case 2.6.2. */
    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');
        $currentUser = Auth::user() ?? [];

        $db = Database::getConnection();

        $khoList = $db->query("
            SELECT maKho, tenKho
            FROM kho
            WHERE trangThai = 'HOAT_DONG'
            ORDER BY maKho ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $maKho = trim((string) ($this->get('maKho', '') ?: $this->post('maKho', '')));
        $ngayKiemKe = (string) $this->post('ngayKiemKe', date('Y-m-d'));
        $ghiChu = trim((string) $this->post('ghiChu', ''));

        $inputActual = $this->post('actual', []);
        $inputActual = is_array($inputActual) ? $inputActual : [];
        $inputReason = $this->post('reason', []);
        $inputReason = is_array($inputReason) ? $inputReason : [];

        $items = [];
        $warehouseInfo = null;
        $errors = [];

        if ($maKho !== '') {
            if (!$this->repo->isActiveWarehouse($maKho)) {
                $errors[] = 'Kho được chọn không tồn tại hoặc không còn hoạt động.';
                $maKho = '';
            } else {
                $items = $this->repo->getStockItemsByWarehouse($maKho);
                $warehouseInfo = $this->repo->getWarehouseInfo($maKho);
            }
        }

        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->render('kiem_ke/create', [
                    'pageTitle'     => 'Lập biên bản kiểm kê kho',
                    'khoList'       => $khoList,
                    'warehouseInfo' => $warehouseInfo,
                    'items'         => $items,
                    'maKho'         => $maKho,
                    'ngayKiemKe'    => $ngayKiemKe,
                    'ghiChu'        => $ghiChu,
                    'inputActual'   => $inputActual,
                    'inputReason'   => $inputReason,
                    'errors'        => ['Phiên làm việc hết hạn, vui lòng thử lại.'],
                ]);
                return;
            }

            if ($maKho === '') {
                $errors[] = 'Thông tin kiểm kê không hợp lệ. Vui lòng chọn kho cần kiểm kê.';
            }

            if (empty($currentUser['maNhanVien'])) {
                $errors[] = 'Tài khoản hiện tại chưa được liên kết với mã nhân viên nên không thể lập biên bản.';
            }

            $today = date('Y-m-d');
            $date = \DateTime::createFromFormat('Y-m-d', $ngayKiemKe);
            if (!$date || $date->format('Y-m-d') !== $ngayKiemKe || $ngayKiemKe > $today) {
                $errors[] = 'Ngày kiểm kê không hợp lệ hoặc lớn hơn ngày hiện tại.';
            }

            if ($maKho !== '' && !$items) {
                $errors[] = 'Kho được chọn hiện không có dòng tồn kho để kiểm kê.';
            }

            if (!$errors && $items) {
                $missingLabels = [];
                $invalidNumber = false;
                foreach ($items as $item) {
                    $key = (string) $item['maLo'] . '|' . (string) $item['maViTri'];
                    $raw = $inputActual[$key] ?? null;
                    if ($raw === null || trim((string) $raw) === '') {
                        $missingLabels[] = $item['maSKU'] . ' - ' . $item['tenHang'];
                        continue;
                    }
                    if (!is_scalar($raw) || !is_numeric($raw) || (float) $raw < 0) {
                        $invalidNumber = true;
                    }
                }
                if ($invalidNumber) {
                    $errors[] = 'Thông tin kiểm kê không hợp lệ. Vui lòng kiểm tra lại số lượng thực tế (không được âm hoặc để trống).';
                } elseif (!empty($missingLabels)) {
                    $uniqueMissing = array_values(array_unique($missingLabels));
                    $errors[] = 'Vui lòng nhập số lượng thực tế cho các mặt hàng chưa kiểm đếm: ' . implode(', ', $uniqueMissing) . '.';
                }
            }

            if (!$errors) {
                try {
                    $maBienBan = $this->repo->createStocktake(
                        $ngayKiemKe,
                        $maKho,
                        (string) ($currentUser['maNhanVien'] ?? ''),
                        $items,
                        $inputActual,
                        $currentUser['maTaiKhoan'] ?? null,
                        $ghiChu,
                        $inputReason
                    );

                    Flash::success('Lập biên bản kiểm kê thành công (' . $maBienBan . ').');
                    $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan));
                    return;
                } catch (\DomainException|\InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                } catch (\Throwable $e) {
                    error_log('Lỗi lập biên bản kiểm kê: ' . $e->getMessage());
                    $errors[] = 'Không thể lưu biên bản kiểm kê. Vui lòng kiểm tra dữ liệu và thử lại.';
                }
            }
        }

        $this->render('kiem_ke/create', [
            'pageTitle'     => 'Lập biên bản kiểm kê kho',
            'khoList'       => $khoList,
            'warehouseInfo' => $warehouseInfo,
            'items'         => $items,
            'maKho'         => $maKho,
            'ngayKiemKe'    => $ngayKiemKe,
            'ghiChu'        => $ghiChu,
            'inputActual'   => $inputActual,
            'inputReason'   => $inputReason,
            'errors'        => $errors,
        ]);
    }

    /** Xóa biên bản chưa chốt (EX 7.1); biên bản đã chốt bị từ chối ở Repository (EX 7.2). */
    public function delete(): void
    {
        Auth::requirePermission(self::MODULE, 'delete');
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=kiem-ke/index');
            return;
        }
        $maBienBan = trim((string) $this->post('maBienBan', ''));
        try {
            $user = Auth::user() ?? [];
            $this->repo->deleteDraft($maBienBan, $user['maTaiKhoan'] ?? null);
            Flash::success('Hủy biên bản kiểm kê thành công');
        } catch (\Throwable $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('?route=kiem-ke/index');
    }

    /**
     * Xem chi tiết biên bản kiểm kê (Giao diện theo Mẫu 02: Modal xem chi tiết chỉ đọc kèm KPI)
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $maBienBan = $this->get('id', '');
        if (empty($maBienBan)) {
            Flash::warning('Mã biên bản kiểm kê không hợp lệ.');
            $this->redirect('?route=kiem-ke/index');
            return;
        }

        $record = $this->repo->findByMa($maBienBan);
        if (!$record) {
            Flash::error("Không tìm thấy biên bản kiểm kê {$maBienBan}.");
            $this->redirect('?route=kiem-ke/index');
            return;
        }

        $canEdit = Auth::can(self::MODULE, 'update')
            && in_array(Auth::role(), ['QLK', 'QTV'], true)
            && in_array($record['trangThai'], ['DANG_KIEM_KE', 'CHO_BGD_DUYET'], true);

        if ($this->isPost() && $this->post('form_action') === 'save_inline') {
            if (!$canEdit) {
                Flash::error('Bạn không có quyền hoặc biên bản đã chốt, không thể cập nhật.');
                $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan));
                return;
            }
            if (!$this->validateCsrf()) {
                $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan) . '&edit=1');
                return;
            }
            try {
                $user = Auth::user() ?? [];
                $actual = $this->post('actual', []);
                $lyDo = $this->post('lyDoChenhLech', null);
                $this->repo->updateDetailsAndRecalculate(
                    $maBienBan,
                    is_array($actual) ? $actual : [],
                    (string)($user['maNhanVien'] ?? 'NV002'),
                    $user['maTaiKhoan'] ?? null,
                    is_string($lyDo) ? $lyDo : null
                );
                Flash::success('Cập nhật biên bản kiểm kê thành công');
                $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan));
                return;
            } catch (\Throwable $e) {
                Flash::error($e->getMessage());
                $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan) . '&edit=1');
                return;
            }
        }

        $calculated = $this->service->calculate($record);
        $isEditMode = $canEdit && ($this->get('edit') === '1');

        // Nếu là yêu cầu AJAX trả về JSON hoặc HTML modal
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            $this->render('kiem_ke/detail_modal', [
                'record'     => $record,
                'calculated' => $calculated,
                'canEdit'    => $canEdit,
                'isEditMode' => $isEditMode,
            ], false);
            return;
        }

        $this->render('kiem_ke/detail_modal', [
            'pageTitle'  => "Chi tiết biên bản kiểm kê {$maBienBan}",
            'record'     => $record,
            'calculated' => $calculated,
            'canEdit'    => $canEdit,
            'isEditMode' => $isEditMode,
        ]);
    }

    /**
     * Ban Giám Đốc phê duyệt điều chỉnh tồn kho theo biên bản kiểm kê.
     */
    public function approve(): void
    {
        Auth::requireRole(['BGD']);

        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=kiem-ke/index');
            return;
        }

        $maBienBan = trim((string)$this->post('maBienBan', ''));
        $yKien = trim((string)$this->post('yKienPheDuyet', 'Ban Giám Đốc phê duyệt điều chỉnh tồn kho.'));
        $currentUser = Auth::user();

        try {
            $this->repo->approveBienBan(
                $maBienBan,
                $currentUser['maNhanVien'] ?? 'NV005',
                $yKien,
                $currentUser['maTaiKhoan'] ?? null
            );
            Flash::success("Đã phê duyệt biên bản kiểm kê {$maBienBan}.");
        } catch (\Throwable $e) {
            Flash::error('Không thể phê duyệt biên bản kiểm kê: ' . $e->getMessage());
        }

        $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan));
    }

    /**
     * Ban Giám Đốc từ chối / yêu cầu kiểm đếm lại biên bản kiểm kê.
     */
    public function reject(): void
    {
        Auth::requireRole(['BGD']);

        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=kiem-ke/index');
            return;
        }

        $maBienBan = trim((string)$this->post('maBienBan', ''));
        $lyDo = trim((string)$this->post('lyDoTuChoi', ''));
        $currentUser = Auth::user();

        try {
            $this->repo->rejectBienBan(
                $maBienBan,
                $currentUser['maNhanVien'] ?? 'NV005',
                $lyDo,
                $currentUser['maTaiKhoan'] ?? null
            );
            Flash::warning("Đã từ chối biên bản kiểm kê {$maBienBan}.");
        } catch (\Throwable $e) {
            Flash::error('Không thể từ chối biên bản kiểm kê: ' . $e->getMessage());
        }

        $this->redirect('?route=kiem-ke/detail&id=' . urlencode($maBienBan));
    }
}
