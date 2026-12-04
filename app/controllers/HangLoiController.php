<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Config\Messages;
use App\Repositories\HangLoiRepository;
use App\Services\HangLoiService;

/**
 * Controller: Đề xuất xử lý hàng lỗi hỏng (UC 2.4.3)
 * Quyền GHI: QLK
 * Quyền XEM: QLK, QC, BGD
 */
class HangLoiController extends Controller
{
    private const MODULE = 'hang-loi';
    private HangLoiRepository $repo;
    private HangLoiService $service;

    public function __construct()
    {
        $this->repo = new HangLoiRepository();
        $this->service = new HangLoiService($this->repo);
    }

    /**
     * Danh sách đề xuất xử lý hàng lỗi hỏng (Mẫu 01: Tra cứu / Danh sách)
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'keyword'   => $this->get('keyword', ''),
            'phuongAn'  => $this->get('phuongAn', ''),
            'trangThai' => $this->get('trangThai', ''),
            'tuNgay'    => $this->get('tuNgay', ''),
            'denNgay'   => $this->get('denNgay', ''),
        ];

        $items = $this->repo->getAllDeXuat($filters);
        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($items as $it) {
                $rows[] = [
                    $it['maDeXuat'] ?? '',
                    !empty($it['ngayLap']) ? date('d/m/Y H:i', strtotime($it['ngayLap'])) : '',
                    $it['tenNhanVienLap'] ?? ($it['maNhanVienLap'] ?? ''),
                    ($it['phuongAn'] ?? '') === 'TIEU_HUY' ? 'Tiêu hủy' : 'Trả lại NCC',
                    $it['lyDo'] ?? '',
                    $it['soMatHang'] ?? 0,
                    $it['tongGiaTri'] ?? 0,
                    $it['trangThai'] ?? '',
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'de_xuat_xu_ly_hang_loi_' . date('Ymd_His') . '.csv',
                ['Mã đề xuất', 'Ngày lập', 'Người lập', 'Phương án', 'Lý do', 'Số SKU', 'Tổng giá trị', 'Trạng thái'],
                $rows
            );
        }
        $paged = \App\Helpers\PaginationHelper::paginateArray($items);
        $canCreate = Auth::can(self::MODULE, 'create');

        $this->render('hang_loi/index', [
            'pageTitle'  => 'Đề xuất xử lý hàng lỗi',
            'items'      => $paged['items'],
            'pagination' => $paged['pagination'],
            'filters'    => $filters,
            'canCreate'  => $canCreate,
        ]);
    }

    /**
     * Lập đề xuất xử lý hàng lỗi hỏng mới (Mẫu 03: Form lập chứng từ)
     */
    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');

        $items = $this->repo->getDanhSachLoi([], true);
        $currentUser = Auth::user();

        $input = [
            'selected' => $this->post('selected', []),
            'qty'      => $this->post('qty', []),
            'phuongAn' => $this->post('phuongAn', 'TIEU_HUY'),
            'lyDo'     => $this->post('lyDo', ''),
        ];

        $preview = null;

        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=hang-loi/create');
                return;
            }

            $action = $this->post('action', 'save');
            $validated = $this->service->validate($input);

            if ($action === 'calculate') {
                if ($validated['valid']) {
                    Flash::info('Đã tổng hợp giá trị dự kiến thành công.');
                    $preview = $validated;
                } else {
                    Flash::error(implode(' ', $validated['errors']));
                }

                $this->render('hang_loi/create', [
                    'pageTitle'   => 'Lập đề xuất xử lý hàng lỗi hỏng',
                    'items'       => $items,
                    'input'       => $input,
                    'preview'     => $preview,
                    'currentUser' => $currentUser,
                ]);
                return;
            }

            if ($action === 'save') {
                if (!$validated['valid']) {
                    Flash::error('Không thể lưu do thông tin chưa hợp lệ: ' . implode(' ', $validated['errors']));
                    $this->render('hang_loi/create', [
                        'pageTitle'   => 'Lập đề xuất xử lý hàng lỗi hỏng',
                        'items'       => $items,
                        'input'       => $input,
                        'preview'     => null,
                        'currentUser' => $currentUser,
                    ]);
                    return;
                }

                try {
                    $maDeXuat = $this->repo->saveDeXuat(
                        $validated,
                        $currentUser['maNhanVien'] ?? 'NV002',
                        $currentUser['maTaiKhoan'] ?? null
                    );

                    Flash::success(Messages::HL_SUCCESS);
                    $this->redirect('?route=hang-loi/index');
                    return;
                } catch (\Throwable $e) {
                    error_log('Lỗi khi lưu đề xuất: ' . $e->getMessage());
                    Flash::error(Messages::HL_EXC_15_1_SAVE_FAILED);
                }
            }
        }

        $this->render('hang_loi/create', [
            'pageTitle'   => 'Lập đề xuất xử lý hàng lỗi hỏng',
            'items'       => $items,
            'input'       => $input,
            'preview'     => $preview,
            'currentUser' => $currentUser,
        ]);
    }

    /**
     * Chi tiết đề xuất xử lý hàng lỗi hỏng (Mẫu 02: Modal chi tiết chỉ đọc kèm KPI)
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $maDeXuat = $this->get('id', '');
        if (empty($maDeXuat)) {
            Flash::warning('Mã đề xuất không hợp lệ.');
            $this->redirect('?route=hang-loi/index');
            return;
        }

        $proposal = $this->repo->findDeXuatByMa($maDeXuat);
        if (!$proposal) {
            Flash::error("Không tìm thấy đề xuất xử lý: {$maDeXuat}.");
            $this->redirect('?route=hang-loi/index');
            return;
        }

        // Nếu là yêu cầu AJAX
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            $this->render('hang_loi/detail_modal', [
                'proposal' => $proposal,
            ], false);
            return;
        }

        $this->render('hang_loi/detail_modal', [
            'pageTitle' => "Chi tiết đề xuất {$maDeXuat}",
            'proposal'  => $proposal,
        ]);
    }

    /**
     * Ban Giám Đốc phê duyệt xử lý hàng lỗi hỏng & trừ tồn kho khu vực hàng lỗi.
     */
    public function approve(): void
    {
        Auth::requireRole(['BGD']);

        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=hang-loi/index');
            return;
        }

        $maDeXuat = trim((string)$this->post('maDeXuat', ''));
        $currentUser = Auth::user();

        try {
            $this->repo->approveDeXuat(
                $maDeXuat,
                $currentUser['maNhanVien'] ?? 'NV005',
                $currentUser['maTaiKhoan'] ?? null
            );
            Flash::success("Đã phê duyệt đề xuất xử lý hàng lỗi {$maDeXuat}.");
        } catch (\Throwable $e) {
            Flash::error('Không thể phê duyệt đề xuất hàng lỗi: ' . $e->getMessage());
        }

        $this->redirect('?route=hang-loi/detail&id=' . urlencode($maDeXuat));
    }

    /**
     * Ban Giám Đốc từ chối đề xuất xử lý hàng lỗi hỏng.
     */
    public function reject(): void
    {
        Auth::requireRole(['BGD']);

        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=hang-loi/index');
            return;
        }

        $maDeXuat = trim((string)$this->post('maDeXuat', ''));
        $lyDo = trim((string)$this->post('lyDoTuChoi', ''));
        $currentUser = Auth::user();

        try {
            $this->repo->rejectDeXuat(
                $maDeXuat,
                $currentUser['maNhanVien'] ?? 'NV005',
                $lyDo,
                $currentUser['maTaiKhoan'] ?? null
            );
            Flash::warning("Đã từ chối đề xuất xử lý hàng lỗi {$maDeXuat}.");
        } catch (\Throwable $e) {
            Flash::error('Không thể từ chối đề xuất hàng lỗi: ' . $e->getMessage());
        }

        $this->redirect('?route=hang-loi/detail&id=' . urlencode($maDeXuat));
    }
}
