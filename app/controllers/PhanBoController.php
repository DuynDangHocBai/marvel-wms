<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Config\Messages;
use App\Repositories\PhanBoRepository;
use App\Services\PhanBoService;

/**
 * Controller: Phân bổ số lượng nguyên vật liệu lưu kho theo FEFO (UC 2.2.3 - QLK)
 * Quyền GHI: QLK | Quyền XEM: QLK
 */
class PhanBoController extends Controller
{
    private const MODULE = 'phan-bo';
    private PhanBoRepository $repo;
    private PhanBoService $service;

    public function __construct()
    {
        $this->repo = new PhanBoRepository();
        $this->service = new PhanBoService($this->repo);
    }

    /**
     * Màn hình danh sách phân bổ số lượng thống nhất (Chuẩn KiotViet)
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'keyword'   => trim((string)$this->get('keyword', '')),
            'maKho'     => trim((string)$this->get('maKho', '')),
            'trangThai' => trim((string)$this->get('trangThai', '')),
            'tuNgay'    => trim((string)$this->get('tuNgay', '')),
            'denNgay'   => trim((string)$this->get('denNgay', '')),
        ];

        $warehouses = $this->repo->getWarehouses();
        $allItems = $this->repo->getUnifiedList($filters);

        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($allItems as $it) {
                $rows[] = [
                    $it['maChungTu'],
                    $it['maLenhSX'],
                    $it['tenKhoNguon'],
                    !empty($it['ngayThamChieu']) ? date('d/m/Y H:i', strtotime($it['ngayThamChieu'])) : '',
                    $it['soDong'],
                    $it['tongSoLuong'],
                    $it['tenNhanVien'],
                    $it['trangThai'] === 'CHO_PHAN_BO' ? 'Chờ phân bổ' : 'Hoàn thành',
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'phan_bo_so_luong_' . date('Ymd_His') . '.csv',
                ['Mã phiếu', 'Lệnh SX', 'Kho nguồn', 'Thời gian', 'Số dòng/NVL', 'Tổng SL', 'Người thực hiện', 'Trạng thái'],
                $rows
            );
        }

        $paged = \App\Helpers\PaginationHelper::paginateArray($allItems);
        $canCreate = Auth::can(self::MODULE, 'create');

        $this->render('phan_bo/index', [
            'pageTitle'  => 'Phân bổ số lượng',
            'filters'    => $filters,
            'items'      => $paged['items'],
            'pagination' => $paged['pagination'],
            'warehouses' => $warehouses,
            'canCreate'  => $canCreate,
        ]);
    }

    /**
     * Màn hình tạo phiếu phân bổ (Mẫu 04: Wizard 4 bước)
     */
    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');

        $currentUser = Auth::user();
        try {
            $pendingOrders = $this->repo->getPendingOrders();
            $warehouses = $this->repo->getWarehouses();
            if (empty($warehouses)) {
                Flash::error(Messages::PB_EXC_4_1_LOAD_FAILED);
            }
        } catch (\Throwable $e) {
            error_log("Lỗi tải thông tin kho: " . $e->getMessage());
            $pendingOrders = [];
            $warehouses = [];
            Flash::error(Messages::PB_EXC_4_1_LOAD_FAILED);
        }

        $selectedOrder = $this->get('lenh') ?? $this->get('order_id') ?? $this->post('maLenhSX') ?? '';
        $selectedKho = $this->get('kho_id') ?? $this->post('maKhoNguon') ?? '';
        if ($selectedOrder !== '' && $selectedKho === '' && !$this->isPost()) {
            $selectedKho = 'AUTO';
        }
        $isMultiKho = ($selectedKho === 'AUTO');
        $ghiChu = $this->post('ghiChu', '');

        // Danh sách NVL cần cấp của lệnh được chọn
        $orderNeeds = !empty($selectedOrder) ? $this->repo->getNVLNeedsForOrder($selectedOrder) : [];
        $orderHeader = !empty($selectedOrder) ? $this->repo->getOrderHeader($selectedOrder) : null;

        // Danh sách lô khả dụng cho các NVL cần cấp trong kho đã chọn
        $availableLotsBySku = [];
        $availableWarehousesBySku = [];
        if (!empty($orderNeeds)) {
            foreach ($orderNeeds as $nvl) {
                if ((float)$nvl['soLuongConLai'] <= 0) {
                    continue;
                }
                // Chỉ dùng danh sách tất cả kho để giải thích/đề nghị đổi kho.
                // Khi lưu phiếu, lô vẫn phải thuộc đúng kho nguồn được chọn.
                $availableWarehousesBySku[$nvl['maSKU']] = $this->repo->getAvailableWarehousesForSKU($nvl['maSKU']);
                if ($selectedKho !== '') {
                    $availableLotsBySku[$nvl['maSKU']] = $this->repo->getAvailableLotsForSKU(
                        $nvl['maSKU'], $isMultiKho ? null : $selectedKho
                    );
                }
            }
        }

        $currentStep = 1;
        if (!empty($selectedOrder)) {
            $currentStep = 2;
        }
        if (!empty($selectedOrder) && !empty($selectedKho)) {
            $currentStep = 3;
        }

        $suggestedAlloc = (!$this->isPost() && $selectedOrder !== '' && $selectedKho !== '')
            ? $this->service->suggestFEFO($selectedOrder, $selectedKho)
            : [];

        // Xử lý POST submit
        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=phan-bo/create');
                return;
            }

            $formAction = $this->post('form_action', 'save');
            $rawAllocations = $this->post('allocations', []);

            // Chuẩn hóa dữ liệu phân bổ từ POST
            $allocations = [];
            if (is_array($rawAllocations)) {
                foreach ($rawAllocations as $item) {
                    $qty = isset($item['soLuongPhanBo']) ? (float)$item['soLuongPhanBo'] : 0.0;
                    if ($qty > 0) {
                        $allocations[] = [
                            'maLo'          => $item['maLo'] ?? '',
                            'maViTri'       => $item['maViTri'] ?? '',
                            'maSKU'         => $item['maSKU'] ?? '',
                            'soLuongPhanBo' => $qty,
                        ];
                    }
                }
            }

            // Nếu người dùng bấm nút "Gợi ý tự động" (FEFO)
            if ($formAction === 'suggest') {
                $suggested = $this->service->suggestFEFO($selectedOrder, $selectedKho);
                Flash::info('Đã tạo gợi ý phân bổ tự động theo nguyên tắc FEFO (Hạn sử dụng sớm xếp trước).');

                $this->render('phan_bo/create', [
                    'pageTitle'          => 'Phân bổ số lượng',
                    'pendingOrders'      => $pendingOrders,
                    'warehouses'         => $warehouses,
                    'selectedOrder'      => $selectedOrder,
                    'orderHeader'        => $orderHeader,
                    'orderNeeds'         => $orderNeeds,
                    'selectedKho'        => $selectedKho,
                    'availableLotsBySku' => $availableLotsBySku,
                    'availableWarehousesBySku' => $availableWarehousesBySku,
                    'suggestedAlloc'     => $suggested,
                    'ghiChu'             => $ghiChu,
                    'currentStep'        => 3,
                ]);
                return;
            }

            // Nếu thực hiện lưu phân bổ (save)
            if ($formAction === 'save') {
                $validation = $this->service->validateAllocation($selectedOrder, $selectedKho, $allocations);

                if (!$validation['valid']) {
                    Flash::error(implode('; ', $validation['errors']));
                    $this->render('phan_bo/create', [
                        'pageTitle'          => 'Phân bổ số lượng',
                        'pendingOrders'      => $pendingOrders,
                        'warehouses'         => $warehouses,
                        'selectedOrder'      => $selectedOrder,
                        'orderHeader'        => $orderHeader,
                        'orderNeeds'         => $orderNeeds,
                        'selectedKho'        => $selectedKho,
                        'availableLotsBySku' => $availableLotsBySku,
                    'availableWarehousesBySku' => $availableWarehousesBySku,
                        'suggestedAlloc'     => $allocations,
                        'ghiChu'             => $ghiChu,
                        'currentStep'        => 3,
                    ]);
                    return;
                }

                try {
                    $codes = $isMultiKho
                        ? $this->repo->createAllocationsMultiWarehouse(
                            $selectedOrder,
                            $allocations,
                            $currentUser['maNhanVien'] ?? 'NV002',
                            $ghiChu,
                            $currentUser['maTaiKhoan'] ?? null
                        )
                        : [$this->repo->createAllocation(
                            $selectedOrder,
                            $selectedKho,
                            $allocations,
                            $currentUser['maNhanVien'] ?? 'NV002',
                            $ghiChu,
                            $currentUser['maTaiKhoan'] ?? null
                        )];

                    Flash::success(Messages::PB_SUCCESS . '. Mã phiếu: ' . implode(', ', $codes));
                    $this->redirect('?route=phan-bo/index');
                    return;
                } catch (\Throwable $e) {
                    error_log("Không thể lưu thông tin phân bổ: " . $e->getMessage());
                    Flash::error($e instanceof \RuntimeException
                        ? $e->getMessage()
                        : Messages::PB_EXC_11_1_SAVE_FAILED);
                }
            }
        }

        $this->render('phan_bo/create', [
            'pageTitle'          => 'Phân bổ số lượng',
            'pendingOrders'      => $pendingOrders,
            'warehouses'         => $warehouses,
            'selectedOrder'      => $selectedOrder,
            'orderHeader'        => $orderHeader,
            'orderNeeds'         => $orderNeeds,
            'selectedKho'        => $selectedKho,
            'availableLotsBySku' => $availableLotsBySku,
                    'availableWarehousesBySku' => $availableWarehousesBySku,
            'suggestedAlloc'     => $suggestedAlloc,
            'ghiChu'             => $ghiChu,
            'currentStep'        => $currentStep,
        ]);
    }

    /**
     * Màn hình chi tiết phiếu phân bổ (Mẫu 02: Modal chi tiết chỉ đọc kèm KPI)
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $id = $this->get('id', '');
        if (empty($id)) {
            Flash::warning('Mã phiếu phân bổ không hợp lệ.');
            $this->redirect('?route=phan-bo/index');
            return;
        }

        $allocation = $this->repo->getAllocationDetail($id);
        if (!$allocation) {
            Flash::error("Không tìm thấy phiếu phân bổ {$id}.");
            $this->redirect('?route=phan-bo/index');
            return;
        }

        $this->render('phan_bo/detail_modal', [
            'pageTitle'  => "Chi tiết phiếu phân bổ {$id}",
            'allocation' => $allocation,
        ]);
    }
}
