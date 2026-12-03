<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Database;
use App\Config\Messages;
use App\Repositories\KiemKeRepository;
use App\Services\KiemKeService;
use PDO;

/**
 * Controller: Cập nhật chênh lệch kiểm kê (UC 2.6.3)
 * Quyền GHI: QLK
 * Quyền XEM: QLK, BGD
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

        // 4. Kiểm tra khoảng thời gian
        if (
            $filters['tuNgay'] !== '' &&
            $filters['denNgay'] !== '' &&
            $filters['tuNgay'] > $filters['denNgay']
        ) {
            $errors[] = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
        }

        // 5. Thực hiện tìm kiếm nếu điều kiện hợp lệ
        if (empty($errors)) {
            $items = $this->repo->getAll($filters);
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
        $canWrite = Auth::can(self::MODULE, 'update');

        // 8. Hiển thị kết quả
        $this->render('kiem_ke/index', [
            'pageTitle' => 'Tra cứu báo cáo kiểm kê',
            'items'     => $items,
            'filters'   => $filters,
            'khoList'   => $khoList,
            'canWrite'  => $canWrite,
            'errors'    => $errors,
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

        // RÀNG BUỘC: Biên bản không ở trạng thái DANG_KIEM_KE chỉ được xem
        if ($record['trangThai'] !== 'DANG_KIEM_KE') {
            Flash::warning("Biên bản {$maBienBan} đang ở trạng thái \"{$record['trangThai']}\", chỉ được xem thông tin.");
            $this->redirect("?route=kiem-ke/detail&id={$maBienBan}");
            return;
        }

        $calculated = $this->service->calculate($record);

        // Xử lý POST (Tính chênh lệch hoặc Lưu kết quả)
        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect("?route=kiem-ke/update&id={$maBienBan}");
                return;
            }

            $formAction = $this->post('form_action', 'save');

            if ($formAction === 'calculate') {
                Flash::info('Đã tính toán lại số liệu chênh lệch.');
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

                    Flash::success(Messages::KK_SUCCESS);
                    $this->redirect('?route=kiem-ke/index');
                    return;
                } catch (\Throwable $e) {
                    error_log('Lỗi khi lưu kết quả kiểm kê: ' . $e->getMessage());
                    Flash::error(Messages::KK_EXC_10_1_SAVE_FAILED);
                }
            }
        }

        $this->render('kiem_ke/update', [
            'pageTitle'  => 'Cập nhật chênh lệch kiểm kê',
            'record'     => $record,
            'calculated' => $calculated,
        ]);
    }

    /** Lập biên bản kiểm kê mới theo use case: chọn kho, kiểm đếm toàn bộ hàng tồn và lưu snapshot. */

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

        $maKho = trim((string) (
            $this->get('maKho', '') ?: $this->post('maKho', '')
        ));

        $ngayKiemKe = (string) $this->post('ngayKiemKe', date('Y-m-d'));

        $inputActual = $this->post('actual', []);
        $inputActual = is_array($inputActual) ? $inputActual : [];

        $items = [];
        $errors = [];

        if ($maKho !== '') {
            if (!$this->repo->isActiveWarehouse($maKho)) {
                $errors[] = 'Kho được chọn không tồn tại hoặc không còn hoạt động.';
                $maKho = '';
            } else {
                $items = $this->repo->getStockItemsByWarehouse($maKho);
            }
        }

        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->render('kiem_ke/create', [
                    'pageTitle' => 'Lập biên bản kiểm kê kho',
                    'khoList' => $khoList,
                    'items' => $items,
                    'maKho' => $maKho,
                    'ngayKiemKe' => $ngayKiemKe,
                    'inputActual' => $inputActual,
                    'errors' => $errors,
                ]);
                return;
            }

            if ($maKho === '') {
                $errors[] = 'Vui lòng chọn kho cần kiểm kê.';
            }

            if (empty($currentUser['maNhanVien'])) {
                $errors[] = 'Tài khoản hiện tại chưa được liên kết với mã nhân viên nên không thể lập biên bản.';
            }

            $today = date('Y-m-d');
            $date = \DateTime::createFromFormat('Y-m-d', $ngayKiemKe);

            if (
                !$date ||
                $date->format('Y-m-d') !== $ngayKiemKe ||
                $ngayKiemKe > $today
            ) {
                $errors[] = 'Ngày kiểm kê không hợp lệ hoặc lớn hơn ngày hiện tại.';
            }

            if (!$items) {
                $errors[] = 'Kho được chọn hiện không có dòng tồn kho để kiểm kê.';
            }

            // Dòng để trống được xem là chưa kiểm đếm.
            // Dòng đã nhập phải là số hợp lệ và không âm.
            foreach ($inputActual as $key => $value) {
                if ($value === '') {
                    continue;
                }

                if (
                    !is_scalar($value) ||
                    !is_numeric($value) ||
                    (float) $value < 0
                ) {
                    $errors[] = 'Số lượng thực tế phải là số hợp lệ và không được âm (dòng ' .
                        htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') . ').';
                    break;
                }
            }

            // Chỉ chấp nhận các dòng thuộc kho được truy vấn từ database.
            $allowedKeys = [];

            foreach ($items as $item) {
                $key = (string) $item['maLo'] . '|' . (string) $item['maViTri'];
                $allowedKeys[$key] = true;
            }

            foreach (array_keys($inputActual) as $key) {
                if (!isset($allowedKeys[(string) $key])) {
                    $errors[] = 'Dữ liệu số lượng gửi lên không khớp danh sách tồn kho. Vui lòng tải lại trang.';
                    break;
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
                        $currentUser['maTaiKhoan'] ?? null
                    );

                    Flash::success("Đã lập biên bản kiểm kê {$maBienBan} thành công.");

                    $this->redirect(
                        '?route=kiem-ke/detail&id=' . urlencode($maBienBan)
                    );
                    return;
                } catch (\Throwable $e) {
                    error_log('Lỗi lập biên bản kiểm kê: ' . $e->getMessage());
                    $errors[] = 'Không thể lưu biên bản kiểm kê. Vui lòng kiểm tra dữ liệu và thử lại.';
                }
            }
        }

        $this->render('kiem_ke/create', [
            'pageTitle' => 'Lập biên bản kiểm kê kho',
            'khoList' => $khoList,
            'items' => $items,
            'maKho' => $maKho,
            'ngayKiemKe' => $ngayKiemKe,
            'inputActual' => $inputActual,
            'errors' => $errors,
        ]);
    }

    /** Xóa biên bản chưa chốt; biên bản đã chốt bị từ chối ở Repository. */
    public function delete(): void
    {
        Auth::requirePermission(self::MODULE, 'update');
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=kiem-ke/index');
            return;
        }
        $maBienBan = (string)$this->post('maBienBan', '');
        try {
            $user = Auth::user() ?? [];
            $this->repo->deleteDraft($maBienBan, $user['maTaiKhoan'] ?? null);
            Flash::success("Đã xóa biên bản {$maBienBan}.");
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

        $calculated = $this->service->calculate($record);

        // Nếu là yêu cầu AJAX trả về JSON hoặc HTML modal
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            $this->render('kiem_ke/detail_modal', [
                'record'     => $record,
                'calculated' => $calculated,
            ], false);
            return;
        }

        $this->render('kiem_ke/detail_modal', [
            'pageTitle'  => "Chi tiết biên bản kiểm kê {$maBienBan}",
            'record'     => $record,
            'calculated' => $calculated,
        ]);
    }
}
