<?php



namespace App\Controllers;



use App\Core\Controller;

use App\Core\Auth;

use App\Core\Flash;

use App\Config\Messages;

use App\Repositories\DieuPhoiRepository;

use App\Services\DieuPhoiService;



/**

 * Controller: Điều phối nhập kho và quy hoạch vị trí lưu trữ (UC 2.5.3).

 *

 * PHÂN QUYỀN THEO VAI TRÒ:

 * - QLK (Quản lý kho):

 *   + Xem danh sách và chi tiết phiếu nhập.

 *   + Lập/phát lệnh điều phối, xem gợi ý vị trí kho - kệ - tầng - ô.

 *   + Cấu hình công dụng kệ và chức năng từng ô tại trang quy hoạch.

 *   + Phân công nhân viên kho thực hiện lệnh.

 * - NVK (Nhân viên kho):

 *   + Xem lệnh được giao và xác nhận nhận lệnh thông qua

 *     LenhDieuPhoiController (module 'lenh-dieu-phoi').

 *   + KHÔNG được tạo lệnh hay thay đổi quy hoạch kệ/ô tại controller này.

 * - BGD (Ban giám đốc):

 *   + Chỉ xem danh sách, chi tiết điều phối để giám sát.

 * - QC (Kiểm soát chất lượng):

 *   + Chỉ xem thông tin nhập kho, lô hàng và tình trạng chất lượng.

 *

 * QUYỀN XEM (module 'dieu-phoi'): QLK, BGD, QC.

 * QUYỀN GHI  (module 'dieu-phoi'): QLK.

 * QUYỀN XEM/GHI LỆNH ĐƯỢC GIAO (module 'lenh-dieu-phoi'):

 *   Xem: QLK, NVK; xác nhận nhận lệnh: NVK.

 *

 * LƯU Ý: Phân quyền THỰC TẾ được kiểm tra bởi Auth::requirePermission()

 * dựa vào app/config/permissions.php. Chú thích này chỉ mô tả, không cấp quyền.

 */

class DieuPhoiController extends Controller
{

    private const MODULE = 'dieu-phoi';

    private DieuPhoiRepository $repo;

    private DieuPhoiService $service;



    public function __construct()
    {

        $this->repo = new DieuPhoiRepository();

        $this->service = new DieuPhoiService($this->repo);

    }



    /**

     * Danh sách phiếu nhập kho (Mẫu 01: Tra cứu / Danh sách 2 Tab).

     * QLK, BGD, QC: chỉ đọc; nút tạo lệnh chỉ hiển thị cho QLK.

     */

    public function index(): void
    {

        Auth::requirePermission(self::MODULE, 'index');



        $keyword = $this->get('keyword', '');

        $maKho = $this->get('maKho', '');

        $trangThai = $this->get('trangThai', '');



        $warehouses = $this->repo->getWarehouses();

        $allList = $this->repo->getAllInboundRequests([

            'keyword' => $keyword,

            'maKho' => $maKho,

            'trangThai' => $trangThai,

        ]);

        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($allList as $it) {
                $rows[] = [
                    $it['maPhieuNhap'] ?? ($it['maDeNghi'] ?? ''),
                    $it['tenKho'] ?? ($it['maKho'] ?? ''),
                    !empty($it['ngayLap']) ? date('d/m/Y H:i', strtotime($it['ngayLap'])) : '',
                    $it['tongSoLuong'] ?? 0,
                    $it['trangThai'] ?? '',
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'dieu_phoi_nhap_kho_' . date('Ymd_His') . '.csv',
                ['Mã phiếu', 'Kho tiếp nhận', 'Ngày lập', 'Tổng SL', 'Trạng thái'],
                $rows
            );
        }

        $paged = \App\Helpers\PaginationHelper::paginateArray($allList);



        $canCreate = Auth::can(self::MODULE, 'create');



        $this->render('dieu_phoi/index', [

            'pageTitle' => 'Điều phối nhập kho',

            'keyword' => $keyword,

            'maKho' => $maKho,

            'trangThai' => $trangThai,

            'allList' => $paged['items'],

            'pagination' => $paged['pagination'],

            'warehouses' => $warehouses,

            'canCreate' => $canCreate,

        ]);

    }



    /**

     * Tạo/phát lệnh điều phối nhập kho (Mẫu 04: Wizard 4 bước).

     * Chỉ QLK được sử dụng, kể cả khi gọi trực tiếp URL hay gửi POST.

     */

    public function create(): void
    {

        Auth::requirePermission(self::MODULE, 'create');



        $currentUser = Auth::user();

        $pendingList = $this->repo->getPendingInboundRequests(null, null, true);

        $warehouses = $this->repo->getWarehouses();

        $workers = $this->repo->getWorkersList();

        $selectedReqId = trim((string) ($this->get('req_id') ?? $this->post('maPhieuNhap') ?? ''));

        $inboundReq = null;
        $qcStatus = null;

        if ($selectedReqId !== '') {
            try {
                $inboundReq = $this->repo->getInboundRequest($selectedReqId);
                if (!$inboundReq) {
                    Flash::error(Messages::DP_EXC_4_1_LOAD_FAILED);
                } elseif (($inboundReq['trangThai'] ?? '') !== 'CHO_DIEU_PHOI') {
                    Flash::error(Messages::DP_EXC_16_2_ALREADY_DISPATCHED);
                }
            } catch (\Throwable $e) {
                error_log("Lỗi tải thông tin phiếu nhập kho: " . $e->getMessage());
                Flash::error(Messages::DP_EXC_4_1_LOAD_FAILED);
            }
        }

        // Lọc chỉ các kho hoạt động và phù hợp loại hàng của phiếu nhập
        $compatibleWarehouses = $warehouses;
        if ($inboundReq && !empty($inboundReq['items'])) {
            $compatibleWarehouses = array_values(array_filter($warehouses, static function ($wh) use ($inboundReq) {
                if (($wh['trangThai'] ?? '') !== 'HOAT_DONG') {
                    return false;
                }
                foreach ($inboundReq['items'] as $whItem) {
                    if (!\App\Services\SlottingPolicy::warehouseMatches($wh, $whItem)) {
                        return false;
                    }
                }
                return true;
            }));
        }

        $selectedKho = $this->get('kho_id') ?? $this->post('maKho') ?? ($inboundReq['maKho'] ?? '');
        $targetWh = null;
        $whCapacityOk = true;
        if (!empty($selectedKho)) {
            try {
                $targetWh = $this->repo->getWarehouse($selectedKho);
                if ($targetWh && $inboundReq) {
                    $avail = (float) ($targetWh['sucChuaToiDa'] ?? 0) - (float) ($targetWh['sucChuaDaSuDung'] ?? 0) - (float) ($targetWh['sucChuaDaHenNhap'] ?? 0);
                    $needVol = (float) ($inboundReq['tongTheTich'] ?? $inboundReq['tongSoLuong'] ?? 0);
                    if ($avail + 0.000001 < $needVol) {
                        $whCapacityOk = false;
                        Flash::error(Messages::DP_ALT_9_1_CAPACITY);
                    }
                }
            } catch (\Throwable $e) {
                error_log("Lỗi kiểm tra sức chứa kho: " . $e->getMessage());
                Flash::error(Messages::DP_EXC_9_2_CHECK_CAP_FAIL);
            }
        }
        // QC cua phieu nhap can duoc kiem tra RIENG, khong su dung trang thai DAT cua lo.
        if ($qcStatus === null && $selectedReqId !== '' && $inboundReq) {
            $qcStatus = $this->repo->getInboundQcStatus($selectedReqId);
        }



        $availablePositions = [];

        $shelfPlans = [];

        $slotMap = [];

        $olderExpiryBySku = [];

        if (!empty($selectedKho) && !empty($inboundReq)) {
            try {
                $availablePositions = $this->repo->getAvailablePositionsForWarehouse($selectedKho);
                $shelfPlans = $this->repo->getShelfPlans($selectedKho);
                $slotMap = $this->repo->getWarehouseSlotMap($selectedKho);
                foreach (($inboundReq['items'] ?? []) as $item) {
                    $olderExpiryBySku[$item['maSKU']] = $this->repo->getOldestStockExpiry($selectedKho, $item['maSKU']);
                }
            } catch (\Throwable $e) {
                error_log("Lỗi kiểm tra vị trí lưu trữ: " . $e->getMessage());
                Flash::error(Messages::DP_EXC_12_2_CHECK_BIN_FAIL);
            }
        }



        $currentStep = 1;

        if (!empty($selectedReqId) && $inboundReq) {

            $currentStep = 2;

        }

        if (!empty($selectedReqId) && $inboundReq && !empty($selectedKho) && $whCapacityOk) {

            $currentStep = 3;

        }



        // Xử lý POST

        if ($this->isPost()) {

            if (!$this->validateCsrf()) {

                $this->redirect('?route=dieu-phoi/create');

                return;

            }



            $formAction = $this->post('form_action', 'save');

            $rawLines = $this->post('allocations', []);

            $maNVK = $this->post('maNhanVienThucHien', '');

            $ghiChu = $this->post('ghiChu', '');



            // Nếu người dùng bấm "Gợi ý tự động"

            if ($formAction === 'suggest') {

                $suggestRes = $this->service->suggestPositions($selectedReqId, $selectedKho);

                if (!$suggestRes['valid']) {

                    Flash::error(implode('; ', $suggestRes['errors']));

                } else {

                    Flash::info('Đã tạo gợi ý vị trí lưu kho tự động thành công.');

                }



                $this->render('dieu_phoi/create', [

                    'pageTitle' => 'Điều phối nhập kho',

                    'pendingList' => $pendingList,

                    'warehouses' => $compatibleWarehouses,

                    'workers' => $workers,

                    'selectedReqId' => $selectedReqId,

                    'inboundReq' => $inboundReq,
                    'qcStatus' => $qcStatus,

                    'selectedKho' => $selectedKho,

                    'targetWh' => $targetWh,

                    'availablePositions' => $availablePositions,

                    'shelfPlans' => $shelfPlans,

                    'slotMap' => $slotMap,

                    'olderExpiryBySku' => $olderExpiryBySku,

                    'suggestedPositions' => $suggestRes['positions'] ?? [],

                    'maNVK' => $maNVK,

                    'ghiChu' => $ghiChu,

                    'currentStep' => 3,

                ]);

                return;

            }



            // Nếu lưu chính thức lệnh điều phối (save)

            if ($formAction === 'save') {

                $allocLines = [];

                if (is_array($rawLines)) {

                    foreach ($rawLines as $line) {

                        $qty = isset($line['soLuongDieuPhoi']) ? (float) $line['soLuongDieuPhoi'] : 0.0;

                        if ($qty > 0) {

                            $allocLines[] = [

                                'maLo' => $line['maLo'] ?? '',

                                'maSKU' => $line['maSKU'] ?? '',

                                'maViTri' => $line['maViTri'] ?? '',

                                'soLuongDieuPhoi' => $qty,

                            ];

                        }

                    }

                }



                $validation = $this->service->validateDispatchPlan($selectedReqId, $selectedKho, $allocLines, $maNVK);
                if ($qcStatus !== null && !$qcStatus['ready']) {
                    $validation['valid'] = false;
                    $validation['errors'][] = 'Chưa đủ điều kiện phát lệnh: ' . $qcStatus['message'];
                }



                if (!$validation['valid']) {

                    Flash::error(implode('; ', $validation['errors']));

                    $this->render('dieu_phoi/create', [

                        'pageTitle' => 'Điều phối nhập kho',

                        'pendingList' => $pendingList,

                        'warehouses' => $compatibleWarehouses,

                        'workers' => $workers,

                        'selectedReqId' => $selectedReqId,

                        'inboundReq' => $inboundReq,
                    'qcStatus' => $qcStatus,

                        'selectedKho' => $selectedKho,

                        'targetWh' => $targetWh,

                        'availablePositions' => $availablePositions,

                        'shelfPlans' => $shelfPlans,

                        'slotMap' => $slotMap,

                        'olderExpiryBySku' => $olderExpiryBySku,

                        'suggestedPositions' => $allocLines,

                        'maNVK' => $maNVK,

                        'ghiChu' => $ghiChu,

                        'currentStep' => 3,

                    ]);

                    return;

                }



                try {

                    $code = $this->repo->createDispatch(

                        $selectedReqId,

                        $selectedKho,

                        $allocLines,

                        $currentUser['maNhanVien'] ?? 'NV002',

                        $maNVK,

                        $ghiChu,

                        $currentUser['maTaiKhoan'] ?? null

                    );



                    Flash::success(Messages::DP_SUCCESS);

                    $this->redirect('?route=dieu-phoi/index&tab=all');

                    return;

                } catch (\Throwable $e) {
                    error_log('Lỗi khi phát lệnh điều phối: ' . $e->getMessage());
                    if (str_starts_with($e->getMessage(), 'DP_DIAG|')) {
                        $diag = explode('|', $e->getMessage());
                        Flash::error('Không phát được lệnh tại bước ' . ($diag[1] ?? 'UNKNOWN')
                            . '; SQLSTATE=' . ($diag[2] ?? '?')
                            . '; MySQL=' . ($diag[3] ?? '?')
                            . '. Hãy gửi 3 mã này để xác định lỗi.');
                    } elseif ($e instanceof \DomainException || $e instanceof \InvalidArgumentException) {
                        Flash::error($e->getMessage());
                    } else {
                        Flash::error(Messages::DP_EXC_16_1_DISPATCH_FAIL
                            . ' Kiểm tra error.log với từ khóa [DP_DIAG].');
                    }
                }

            }

        }



        // Tự đề xuất ngay khi chọn phiếu nhập + kho, không bắt buộc bấm nút.

        $initialSuggestions = [];

        $autoPlanErrors = [];

        if (!empty($selectedReqId) && !empty($selectedKho) && $inboundReq) {

            $autoPlan = $this->service->suggestPositions($selectedReqId, $selectedKho);

            if ($autoPlan['valid'] ?? false) {

                $initialSuggestions = $autoPlan['positions'] ?? [];

            } else {

                $autoPlanErrors = $autoPlan['errors'] ?? ['Không thể gợi ý vị trí phù hợp.'];

            }

        }

        $this->render('dieu_phoi/create', [

            'pageTitle' => 'Điều phối nhập kho',

            'pendingList' => $pendingList,

            'warehouses' => $compatibleWarehouses,

            'workers' => $workers,

            'selectedReqId' => $selectedReqId,

            'inboundReq' => $inboundReq,
            'qcStatus' => $qcStatus,

            'selectedKho' => $selectedKho,

            'targetWh' => $targetWh,

            'availablePositions' => $availablePositions,

            'shelfPlans' => $shelfPlans,

            'slotMap' => $slotMap,

            'olderExpiryBySku' => $olderExpiryBySku,

            'suggestedPositions' => $initialSuggestions,

            'autoPlanErrors' => $autoPlanErrors,

            'maNVK' => '',

            'ghiChu' => '',

            'currentStep' => $currentStep,

        ]);

    }



    /**

     * Quản lý công dụng kệ và vai trò từng tầng/ô.

     * Chỉ QLK có quyền truy cập trang này và thay đổi cấu hình.

     * Không cho phép gán SKU mâu thuẫn với tồn kho thực tế.

     */

    public function zones(): void
    {
        Auth::requirePermission(self::MODULE, 'create');

        $warehouses = $this->repo->getWarehouses();
        $filters = [
            'maKho' => trim((string) ($this->get('kho_id', ''))),
            'khuVuc' => trim((string) ($this->get('khuVuc', ''))),
            'trangThai' => trim((string) ($this->get('trangThai', ''))),
            'keyword' => trim((string) ($this->get('keyword', ''))),
            'tang' => trim((string) ($this->get('tang', ''))),
        ];
        $page = max(1, (int) $this->get('page', 1));
        $perPageRaw = (int) $this->get('per_page', 15);
        $perPage = in_array($perPageRaw, [15, 30, 50], true) ? $perPageRaw : 15;
        $viewModeReq = (string) $this->get('view_mode', 'list');
        $viewMode = in_array($viewModeReq, ['overview', 'map', 'list'], true) ? $viewModeReq : 'list';

        $formMode = '';
        $oldFormData = [];
        $formModalError = '';

        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=dieu-phoi/zones');
                return;
            }

            $action = (string) $this->post('form_action', '');
            $redirectKho = trim((string) ($this->post('filter_kho_id', '') ?: $this->get('kho_id', '')));
            $redirectUrl = '?route=dieu-phoi/zones' . ($redirectKho !== '' ? '&kho_id=' . urlencode($redirectKho) : '');

            try {
                if ($action === 'create_location') {
                    $oldFormData = [
                        'maKho' => trim((string) $this->post('maKho', '')),
                        'maDay' => trim((string) $this->post('maDay', '')),
                        'maKe' => trim((string) $this->post('maKe', '')),
                        'tang' => (string) $this->post('tang', ''),
                        'oChua' => trim((string) $this->post('oChua', '')),
                        'sucChuaToiDa' => trim((string) $this->post('sucChuaToiDa', '')),
                        'loaiHangLuuTru' => trim((string) $this->post('loaiHangLuuTru', '')),
                        'donViTinh' => trim((string) $this->post('donViTinh', 'kg')),
                    ];
                    $newCode = $this->repo->createLocation($oldFormData);
                    Flash::success("Đã thêm vị trí lưu kho {$newCode} thành công.");
                    $this->redirect('?route=dieu-phoi/zones&kho_id=' . urlencode($oldFormData['maKho']));
                    return;
                } elseif ($action === 'update_location') {
                    $maViTri = trim((string) $this->post('maViTri', ''));
                    $oldFormData = [
                        'maViTri' => $maViTri,
                        'maKho' => trim((string) $this->post('maKho', '')),
                        'maDay' => trim((string) $this->post('maDay', '')),
                        'maKe' => trim((string) $this->post('maKe', '')),
                        'tang' => (string) $this->post('tang', ''),
                        'oChua' => trim((string) $this->post('oChua', '')),
                        'sucChuaToiDa' => trim((string) $this->post('sucChuaToiDa', '')),
                        'loaiHangLuuTru' => trim((string) $this->post('loaiHangLuuTru', '')),
                        'donViTinh' => trim((string) $this->post('donViTinh', 'kg')),
                    ];
                    $this->repo->updateLocation($maViTri, $oldFormData);
                    Flash::success("Đã cập nhật vị trí lưu kho {$maViTri} thành công.");
                    $this->redirect($redirectUrl);
                    return;
                } elseif ($action === 'lock_location') {
                    $maViTri = trim((string) $this->post('maViTri', ''));
                    $this->repo->lockLocationForMaintenance($maViTri);
                    Flash::success("Đã chuyển vị trí {$maViTri} sang trạng thái Đang bảo trì.");
                    $this->redirect($redirectUrl);
                    return;
                } elseif ($action === 'unlock_location') {
                    $maViTri = trim((string) $this->post('maViTri', ''));
                    $this->repo->unlockLocation($maViTri);
                    Flash::success("Đã mở khóa vị trí {$maViTri}.");
                    $this->redirect($redirectUrl);
                    return;
                } else {
                    throw new \InvalidArgumentException('Hành động không hợp lệ.');
                }
            } catch (\Throwable $e) {
                if (in_array($action, ['create_location', 'update_location'], true)) {
                    $formMode = $action === 'create_location' ? 'create' : 'edit';
                    $formModalError = $e->getMessage();
                } else {
                    Flash::error($e->getMessage());
                    $this->redirect($redirectUrl);
                    return;
                }
            }
        }

        $pagination = $this->repo->getLocationsForManagementPaginated($filters, $page, $perPage);
        $mapKho = $filters['maKho'] !== '' ? $filters['maKho'] : (string) ($warehouses[0]['maKho'] ?? '');
        $mapFilters = array_merge($filters, ['maKho' => $mapKho]);
        $mapLocations = $mapKho !== '' ? $this->repo->getLocationsForManagement($mapFilters) : [];
        $locationMeta = $this->repo->getLocationFormMetadata();
        $warehouseOverview = $viewMode === 'overview' ? $this->repo->getSystemWarehouseOverview() : [];

        $this->render('dieu_phoi/zones', [
            'pageTitle' => 'Quản lý vị trí lưu kho',
            'warehouses' => $warehouses,
            'filters' => $filters,
            'locations' => $pagination['items'],
            'pagination' => $pagination,
            'viewMode' => $viewMode,
            'mapKho' => $mapKho,
            'mapLocations' => $mapLocations,
            'warehouseOverview' => $warehouseOverview,
            'locationMeta' => $locationMeta,
            'formMode' => $formMode,
            'oldFormData' => $oldFormData,
            'formModalError' => $formModalError,
        ]);
    }



    /**

     * Chi tiết phiếu nhập kho (Mẫu 02: Modal chi tiết chỉ đọc).

     * QLK, BGD và QC được xem; NVK xem lệnh được giao qua controller riêng.

     */

    public function detail(): void
    {

        Auth::requirePermission(self::MODULE, 'detail');



        $id = $this->get('id', '');

        if (empty($id)) {

            Flash::warning('Mã phiếu nhập không hợp lệ.');

            $this->redirect('?route=dieu-phoi/index');

            return;

        }



        $req = $this->repo->getInboundRequest($id);

        if (!$req) {

            Flash::error("Không tìm thấy phiếu nhập kho {$id}.");

            $this->redirect('?route=dieu-phoi/index');

            return;

        }



        // Lấy các dòng phân bổ thực tế theo kệ/tầng/ô của phiếu nhập.
        $dispatchInfo = $this->repo->getInboundDispatchBreakdown($id);

        $this->render('dieu_phoi/detail_modal', [

            'pageTitle' => "Chi tiết phiếu nhập {$id}",

            'inboundReq' => $req,

            'dispatchInfo' => $dispatchInfo,
            'qcStatus' => $this->repo->getInboundQcStatus($id),

        ]);

    }

    /** QLK hủy lệnh chưa nhập thực tế, giải phóng số thể tích đã giữ. */
    public function cancel(): void
    {
        Auth::requirePermission(self::MODULE, 'cancel');
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=dieu-phoi/index');
            return;
        }
        $id = (string) $this->post('maLenhDieuPhoi', '');
        $reason = trim((string) $this->post('lyDo', ''));
        $user = Auth::user();
        try {
            $this->repo->cancelDispatch($id, $reason, (string) ($user['maNhanVien'] ?? ''), $user['maTaiKhoan'] ?? null);
            Flash::success('Đã hủy lệnh, giải phóng sức chứa giữ chỗ và trả phiếu về Chờ điều phối.');
        } catch (\Throwable $e) {
            error_log('Hủy điều phối: ' . $e->getMessage());
            Flash::error($e instanceof \DomainException || $e instanceof \InvalidArgumentException
                ? $e->getMessage() : 'Không thể hủy lệnh. Kiểm tra log hệ thống.');
        }
        $this->redirect('?route=dieu-phoi/index&tab=all');
    }

}
