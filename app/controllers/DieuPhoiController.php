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



        $activeTab = $this->get('tab', 'pending');

        $keyword = $this->get('keyword', '');

        $maKho = $this->get('maKho', '');

        $trangThai = $this->get('trangThai', '');



        $pendingList = [];

        $allList = [];

        $warehouses = $this->repo->getWarehouses();



        if ($activeTab === 'all') {

            $allList = $this->repo->getAllInboundRequests([

                'keyword' => $keyword,

                'maKho' => $maKho,

                'trangThai' => $trangThai,

            ]);

        } else {

            $pendingList = $this->repo->getPendingInboundRequests($keyword, $maKho);

        }



        $canCreate = Auth::can(self::MODULE, 'create');



        $this->render('dieu_phoi/index', [

            'pageTitle' => 'Điều phối nhập kho',

            'activeTab' => $activeTab,

            'keyword' => $keyword,

            'maKho' => $maKho,

            'trangThai' => $trangThai,

            'pendingList' => $pendingList,

            'allList' => $allList,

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

        $pendingList = $this->repo->getPendingInboundRequests();

        $warehouses = $this->repo->getWarehouses();

        $workers = $this->repo->getWorkersList();



        $selectedReqId = $this->get('req_id') ?? $this->post('maPhieuNhap') ?? '';

        $inboundReq = null;

        if (!empty($selectedReqId)) {

            try {

                $inboundReq = $this->repo->getInboundRequest($selectedReqId);

                if (!$inboundReq) {

                    Flash::error(Messages::DP_EXC_4_1_LOAD_FAILED);

                }

            } catch (\Throwable $e) {

                error_log("Lỗi tải thông tin phiếu nhập kho: " . $e->getMessage());

                Flash::error(Messages::DP_EXC_4_1_LOAD_FAILED);

            }

        }

        $selectedKho = $this->get('kho_id') ?? $this->post('maKho') ?? ($inboundReq['maKho'] ?? '');

        $targetWh = !empty($selectedKho) ? $this->repo->getWarehouse($selectedKho) : null;
        // QC cua phieu nhap can duoc kiem tra RIENG, khong su dung trang thai DAT cua lo.
        $qcStatus = !empty($selectedReqId) && $inboundReq
            ? $this->repo->getInboundQcStatus($selectedReqId)
            : null;



        $availablePositions = [];

        $shelfPlans = [];

        $slotMap = [];

        $olderExpiryBySku = [];

        if (!empty($selectedKho) && !empty($inboundReq)) {

            $availablePositions = $this->repo->getAvailablePositionsForWarehouse($selectedKho);

            $shelfPlans = $this->repo->getShelfPlans($selectedKho);

            $slotMap = $this->repo->getWarehouseSlotMap($selectedKho);

            foreach (($inboundReq['items'] ?? []) as $item) {

                $olderExpiryBySku[$item['maSKU']] = $this->repo->getOldestStockExpiry($selectedKho, $item['maSKU']);

            }

        }



        $currentStep = 1;

        if (!empty($selectedReqId)) {

            $currentStep = 2;

        }

        if (!empty($selectedReqId) && !empty($selectedKho)) {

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

                    Flash::error(implode('<br>', $suggestRes['errors']));

                } else {

                    Flash::info('Đã tạo gợi ý vị trí lưu kho tự động thành công.');

                }



                $this->render('dieu_phoi/create', [

                    'pageTitle' => 'Lập lệnh điều phối nhập kho',

                    'pendingList' => $pendingList,

                    'warehouses' => $warehouses,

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

                    Flash::error(implode('<br>', $validation['errors']));

                    $this->render('dieu_phoi/create', [

                        'pageTitle' => 'Lập lệnh điều phối nhập kho',

                        'pendingList' => $pendingList,

                        'warehouses' => $warehouses,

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

            'pageTitle' => 'Lập lệnh điều phối nhập kho',

            'pendingList' => $pendingList,

            'warehouses' => $warehouses,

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

        $maKho = (string) ($this->post('maKho') ?: $this->get('kho_id') ?: ($warehouses[0]['maKho'] ?? ''));

        if ($this->isPost()) {

            if (!$this->validateCsrf()) {

                $this->redirect('?route=dieu-phoi/zones&kho_id=' . urlencode($maKho));

                return;

            }

            try {

                $action = (string) $this->post('form_action', '');

                $sku = trim((string) $this->post('maSKUUuTien', ''));

                $sku = $sku !== '' ? $sku : null;

                if ($sku !== null && !$this->repo->skuExists($sku)) {

                    throw new \InvalidArgumentException('Mã SKU không có trong danh mục mặt hàng.');

                }

                if ($action === 'update_shelf') {

                    $maKe = trim((string) $this->post('maKe', ''));

                    $tenKe = trim((string) $this->post('tenKe', ''));

                    $group = trim((string) $this->post('nhomHangUuTien', ''));

                    $role = (string) $this->post('vaiTroKe', 'LINH_HOAT');

                    $status = (string) $this->post('trangThai', 'HOAT_DONG');

                    $notes = trim((string) $this->post('moTa', ''));

                    if (

                        $maKe === '' || $tenKe === '' || strlen($tenKe) > 150 || strlen($group) > 255 || strlen($notes) > 255

                        || !in_array($role, ['XUAT_TRUOC', 'DU_TRU', 'LINH_HOAT', 'CACH_LY'], true)

                        || !in_array($status, ['HOAT_DONG', 'KHOA'], true)

                    ) {

                        throw new \InvalidArgumentException('Thông tin cấu hình kệ không hợp lệ.');

                    }

                    if ($sku !== null) {

                        foreach ($this->repo->getCurrentSkusForLocation($maKho, $maKe, null) as $existingSku) {

                            if ($existingSku !== $sku)

                                throw new \InvalidArgumentException(

                                    "Kệ {$maKe} vẫn còn tồn kho SKU {$existingSku}; không thể dành riêng cho {$sku} khi chưa chuyển hàng."

                                );

                        }

                    }

                    $this->repo->updateShelfPlan($maKho, $maKe, $tenKe, $sku, $group !== '' ? $group : null, $role, $notes, $status);

                    Flash::success("Đã cập nhật chức năng kệ {$maKe}.");

                } elseif ($action === 'update_bin') {

                    $maViTri = trim((string) $this->post('maViTri', ''));

                    $zone = (string) $this->post('khuVucFEFO', 'LINH_HOAT');

                    $notes = trim((string) $this->post('ghiChuViTri', ''));

                    if (

                        $maViTri === '' || strlen($notes) > 255

                        || !in_array($zone, ['CU_UU_TIEN_XUAT', 'MOI_DU_TRU', 'LINH_HOAT', 'CACH_LY'], true)

                    ) {

                        throw new \InvalidArgumentException('Thông tin cấu hình ô không hợp lệ.');

                    }

                    if ($sku !== null) {

                        foreach ($this->repo->getCurrentSkusForLocation($maKho, null, $maViTri) as $existingSku) {

                            if ($existingSku !== $sku)

                                throw new \InvalidArgumentException(

                                    "Ô {$maViTri} đang lưu {$existingSku}; không thể chuyển mục đích thành {$sku}."

                                );

                        }

                    }

                    $this->repo->updateBinPlan($maKho, $maViTri, $zone, $sku, $notes);

                    Flash::success("Đã cập nhật vai trò ô {$maViTri}.");

                } else {

                    throw new \InvalidArgumentException('Hành động không hợp lệ.');

                }

            } catch (\Throwable $e) {

                Flash::error($e->getMessage());

            }

            $this->redirect('?route=dieu-phoi/zones&kho_id=' . urlencode($maKho));

            return;

        }

        $this->render('dieu_phoi/zones', [

            'pageTitle' => 'Quy hoạch công dụng kệ và ô',

            'warehouses' => $warehouses,

            'maKho' => $maKho,

            'shelfPlans' => $maKho ? $this->repo->getShelfPlans($maKho) : [],

            'slotMap' => $maKho ? $this->repo->getWarehouseSlotMap($maKho) : [],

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
