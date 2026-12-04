<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Config\Messages;
use App\Repositories\LenhSanXuatRepository;
use App\Services\LenhSanXuatService;

/**
 * Controller: Tạo và phát hành lệnh sản xuất bánh kẹo theo BOM (UC 2.1.3 - LKH)
 * Quyền GHI: LKH | Quyền XEM: LKH, QLK
 */
class LenhSanXuatController extends Controller
{
    private const MODULE = 'lenh-san-xuat';
    private LenhSanXuatRepository $repo;
    private LenhSanXuatService $service;

    public function __construct()
    {
        $this->repo = new LenhSanXuatRepository();
        $this->service = new LenhSanXuatService($this->repo);
    }

    /**
     * Danh sách lệnh sản xuất (Mẫu 01: Tra cứu / Danh sách có cột thanh % tiến độ)
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'keyword'   => $this->get('keyword', ''),
            'trangThai' => $this->get('trangThai', ''),
            'maXuong'   => $this->get('maXuong', ''),
        ];

        $paged = \App\Helpers\PaginationHelper::paginateArray($this->repo->getAllOrders($filters));
        $xuongList = $this->repo->getXuongList();
        $canCreate = Auth::can(self::MODULE, 'create');

        $this->render('lenh_san_xuat/index', [
            'pageTitle'  => 'Danh sách lệnh sản xuất',
            'orders'     => $paged['items'],
            'pagination' => $paged['pagination'],
            'filters'    => $filters,
            'xuongList'  => $xuongList,
            'canCreate'  => $canCreate,
        ]);
    }

    /**
     * Tạo lệnh sản xuất theo Wizard 4 bước (Mẫu 04) - Hỗ trợ gom nhóm nhiều KHSX & 1 Xưởng = 1 SKU
     */
    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');

        $approvedPlans = $this->repo->getApprovedPlans();
        $xuongList = $this->repo->getXuongList();
        $khoNVLList = $this->repo->getKhoNVLList();
        $currentUser = Auth::user();

        // Hỗ trợ chọn nhiều KHSX qua GET (plan_ids[] hoặc plan_id) hoặc POST (maKeHoachList[])
        $selectedPlanIds = [];
        $rawGetIds = $this->get('plan_ids', []);
        if (is_array($rawGetIds)) {
            $selectedPlanIds = $rawGetIds;
        } elseif (is_string($rawGetIds) && $rawGetIds !== '') {
            $selectedPlanIds = explode(',', $rawGetIds);
        }

        $singlePlanId = trim((string)$this->get('plan_id', ''));
        if ($singlePlanId !== '') {
            $selectedPlanIds[] = $singlePlanId;
        }

        $rawPostIds = $this->post('maKeHoachList', []);
        if (is_array($rawPostIds) && !empty($rawPostIds)) {
            $selectedPlanIds = $rawPostIds;
        } else {
            $postSingle = trim((string)$this->post('maKeHoach', ''));
            if ($postSingle !== '' && empty($selectedPlanIds)) {
                $selectedPlanIds = [$postSingle];
            }
        }

        $selectedPlanIds = array_values(array_unique(array_filter(array_map('trim', $selectedPlanIds))));
        $groupedData = !empty($selectedPlanIds)
            ? $this->repo->getGroupedPlanItems($selectedPlanIds)
            : ['plans' => [], 'groupedItems' => []];

        $groupedItems = $groupedData['groupedItems'];
        $selectedPlans = $groupedData['plans'];
        $selectedPlanId = $selectedPlanIds[0] ?? '';

        // Mặc định chọn SKU đầu tiên nếu chỉ có 1 thành phẩm trong các KHSX đã chọn
        $targetSku = trim((string)($this->post('targetSku', $this->get('sku', ''))));
        if ($targetSku === '' && count($groupedItems) === 1) {
            $targetSku = $groupedItems[0]['maSKU'];
        }

        $dedicatedWorkshop = $targetSku !== '' ? $this->repo->getDedicatedWorkshopForSku($targetSku) : null;

        // Xác định ngày bắt đầu / hoàn thành mặc định từ các KHSX đã chọn
        $minStart = date('Y-m-d');
        $minEnd = date('Y-m-d', strtotime('+3 days'));
        if (!empty($selectedPlans)) {
            $starts = array_filter(array_column($selectedPlans, 'ngayBatDau'));
            $ends = array_filter(array_column($selectedPlans, 'ngayHoanThanh'));
            if (!empty($starts)) {
                $minStart = min($starts);
            }
            if (!empty($ends)) {
                $minEnd = min($ends);
            }
        }

        $renderData = [
            'pageTitle'         => 'Tạo lệnh sản xuất',
            'approvedPlans'     => $approvedPlans,
            'xuongList'         => $xuongList,
            'khoNVLList'        => $khoNVLList,
            'selectedPlanIds'   => $selectedPlanIds,
            'selectedPlanId'    => $selectedPlanId,
            'selectedPlans'     => $selectedPlans,
            'groupedItems'      => $groupedItems,
            'targetSku'         => $targetSku,
            'dedicatedWorkshop' => $dedicatedWorkshop,
        ];

        // Nếu POST
        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=lenh-san-xuat/create');
                return;
            }

            $formAction = $this->post('form_action', 'issue'); // 'check_bom', 'save_draft', 'issue'
            $rawItems = $this->post('items', []);
            $maKhoNVL = trim((string)$this->post('maKhoNVL', ''));

            $postItems = [];
            if ($targetSku !== '' && is_array($rawItems) && isset($rawItems[$targetSku])) {
                $qty = (float)$rawItems[$targetSku];
                if ($qty > 0) {
                    $postItems[] = [
                        'maSKU'       => $targetSku,
                        'soLuongGiao' => $qty,
                    ];
                }
            } elseif (is_array($rawItems)) {
                foreach ($rawItems as $sku => $qty) {
                    if (is_numeric($qty) && (float)$qty > 0) {
                        $postItems[] = [
                            'maSKU'       => (string)$sku,
                            'soLuongGiao' => (float)$qty,
                        ];
                    }
                }
            }

            if ($targetSku === '' && count($postItems) === 1) {
                $targetSku = $postItems[0]['maSKU'];
                $dedicatedWorkshop = $this->repo->getDedicatedWorkshopForSku($targetSku);
                $renderData['targetSku'] = $targetSku;
                $renderData['dedicatedWorkshop'] = $dedicatedWorkshop;
            }

            $formData = [
                'maKeHoach'     => $selectedPlanId,
                'maKeHoachList' => $selectedPlanIds,
                'targetSku'     => $targetSku,
                'maXuong'       => $dedicatedWorkshop['maXuong'] ?? trim((string)$this->post('maXuong', '')),
                'maKhoNVL'      => $maKhoNVL,
                'ngayBatDau'    => $this->post('ngayBatDau', $minStart),
                'ngayHoanThanh' => $this->post('ngayHoanThanh', $minEnd),
                'ghiChu'        => $this->post('ghiChu', ''),
                'items'         => $postItems,
            ];

            $validation = $this->service->validateOrderForm($formData);

            if (!$validation['valid']) {
                Flash::error(implode('; ', $validation['errors']));
                $this->render('lenh_san_xuat/create', array_merge($renderData, [
                    'formData'    => $formData,
                    'bomResult'   => null,
                    'currentStep' => 2,
                ]));
                return;
            }

            if (!empty($validation['dedicatedXuong'])) {
                $formData['maXuong'] = $validation['dedicatedXuong']['maXuong'];
                $renderData['dedicatedWorkshop'] = $validation['dedicatedXuong'];
            }

            // Tính toán nhu cầu NVL (BOM) tại kho NVL chọn xuất cấp (hoặc toàn nhà máy)
            $bomResult = $this->service->calculateNVLNeeds($formData['items'], $maKhoNVL);

            // Nếu người dùng bấm "Xác định nhu cầu nguyên liệu"
            if ($formAction === 'check_bom') {
                Flash::info('Đã đối chiếu tồn kho khả dụng thành công.');
                $this->render('lenh_san_xuat/create', array_merge($renderData, [
                    'formData'    => $formData,
                    'bomResult'   => $bomResult,
                    'currentStep' => 3,
                ]));
                return;
            }

            // Nếu phát lệnh chính thức (DA_PHAT)
            if ($formAction === 'issue') {
                if (!$bomResult['canIssue']) {
                    Flash::error('Không thể phát lệnh sản xuất do tồn kho khả dụng không đủ nguyên vật liệu!');
                    $this->render('lenh_san_xuat/create', array_merge($renderData, [
                        'formData'    => $formData,
                        'bomResult'   => $bomResult,
                        'currentStep' => 3,
                    ]));
                    return;
                }

                try {
                    $code = $this->repo->createOrder(
                        $formData,
                        'DA_PHAT',
                        $currentUser['maNhanVien'] ?? 'NV001',
                        $currentUser['maTaiKhoan'] ?? null
                    );

                    Flash::success(Messages::LSX_SUCCESS_PREFIX . $code);
                    $this->redirect('?route=lenh-san-xuat/index');
                    return;
                } catch (\Throwable $e) {
                    error_log('Lỗi khi phát lệnh sản xuất: ' . $e->getMessage());
                    Flash::error($e->getMessage() ?: Messages::LSX_EXC_SAVE_FAILED);
                }
            }

            // Nếu lưu bản nháp (CHO_PHAT)
            if ($formAction === 'save_draft') {
                try {
                    $code = $this->repo->createOrder(
                        $formData,
                        'CHO_PHAT',
                        $currentUser['maNhanVien'] ?? 'NV001',
                        $currentUser['maTaiKhoan'] ?? null
                    );

                    Flash::success(sprintf(Messages::LSX_DRAFT_SUCCESS, $code));
                    $this->redirect('?route=lenh-san-xuat/index');
                    return;
                } catch (\Throwable $e) {
                    error_log('Lỗi khi lưu bản nháp lệnh sản xuất: ' . $e->getMessage());
                    Flash::error($e->getMessage() ?: Messages::LSX_EXC_SAVE_FAILED);
                }
            }
        }

        $this->render('lenh_san_xuat/create', array_merge($renderData, [
            'formData' => [
                'maXuong'       => $dedicatedWorkshop['maXuong'] ?? '',
                'maKhoNVL'      => $this->get('maKhoNVL', ''),
                'ngayBatDau'    => $this->get('ngayBatDau', $minStart),
                'ngayHoanThanh' => $this->get('ngayHoanThanh', $minEnd),
                'ghiChu'        => $this->get('ghiChu', ''),
                'items'         => [],
            ],
            'bomResult'   => null,
            'currentStep' => !empty($groupedItems) ? 2 : 1,
        ]));
    }

    /**
     * Chi tiết lệnh sản xuất (Mẫu 02: 3 thẻ KPI & tiến độ phân bổ NVL)
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $maLenhSX = $this->get('id', '');
        if (empty($maLenhSX)) {
            Flash::warning('Mã lệnh sản xuất không hợp lệ.');
            $this->redirect('?route=lenh-san-xuat/index');
            return;
        }

        $order = $this->repo->getOrderDetail($maLenhSX);
        if (!$order) {
            Flash::error("Không tìm thấy lệnh sản xuất {$maLenhSX}.");
            $this->redirect('?route=lenh-san-xuat/index');
            return;
        }

        $this->render('lenh_san_xuat/detail_modal', [
            'pageTitle' => "Chi tiết lệnh sản xuất {$maLenhSX}",
            'order'     => $order,
        ]);
    }
}
