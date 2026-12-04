<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Repositories\PhieuXuatRepository;
use App\Services\PhieuXuatService;
use App\Services\NhatKyService;

/**
 * Controller: Lập và hoàn tất phiếu xuất kho theo FEFO (UC 2.4.2)
 * Quyền GHI: QLK, NVK, QTV | Quyền XEM: NVK, QLK, BGD, QTV
 */
class PhieuXuatController extends Controller
{
    private const MODULE = 'phieu-xuat';

    public const LOAI_XUAT = [
        'XUAT_SAN_XUAT'   => 'Xuất sản xuất',
        'XUAT_BAN_HANG'   => 'Xuất bán hàng',
        'XUAT_CHUYEN_KHO' => 'Xuất chuyển kho',
        'XUAT_HUY'        => 'Xuất hủy',
        'XUAT_TRA_NCC'    => 'Xuất trả NCC',
    ];

    public const TRANG_THAI = [
        'CHO_QC'    => 'Chờ kiểm định QC',
        'CHO_XUAT'  => 'Chờ xuất kho',
        'DA_XUAT'   => 'Hoàn thành',
        'KHONG_DAT' => 'Không đạt QC',
        'HUY'       => 'Đã hủy',
    ];

    private PhieuXuatRepository $repo;
    private PhieuXuatService $service;

    public function __construct()
    {
        $this->repo = new PhieuXuatRepository();
        $this->service = new PhieuXuatService();
    }

    /**
     * Danh sách phiếu xuất kho thống nhất (5 tiêu chí lọc chuẩn KiotViet).
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'keyword'   => trim((string)$this->get('keyword', '')),
            'maKho'     => trim((string)$this->get('maKho', '')),
            'noiNhan'   => trim((string)$this->get('noiNhan', '')),
            'tuNgay'    => trim((string)$this->get('tuNgay', '')),
            'denNgay'   => trim((string)$this->get('denNgay', '')),
            'trangThai' => trim((string)$this->get('trangThai', '')),
        ];

        $allHistory = $this->repo->getAll($filters);
        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($allHistory as $it) {
                $rows[] = [
                    $it['maPhieuXuat'] ?? '',
                    self::LOAI_XUAT[$it['loaiXuat'] ?? ''] ?? ($it['loaiXuat'] ?? ''),
                    $it['maChungTuThamChieu'] ?? '',
                    $it['tenKho'] ?? ($it['maKho'] ?? ''),
                    !empty($it['ngayLap']) ? date('d/m/Y H:i', strtotime($it['ngayLap'])) : '',
                    $it['tongSoLuong'] ?? 0,
                    self::TRANG_THAI[$it['trangThai'] ?? ''] ?? ($it['trangThai'] ?? ''),
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'phieu_xuat_kho_' . date('Ymd_His') . '.csv',
                ['Mã phiếu xuất', 'Loại xuất', 'Chứng từ tham chiếu', 'Kho xuất', 'Ngày lập', 'Tổng SL', 'Trạng thái'],
                $rows
            );
        }
        $paged = \App\Helpers\PaginationHelper::paginateArray($allHistory);

        $this->render('phieu_xuat/index', [
            'pageTitle'     => 'Phiếu xuất kho',
            'filters'       => $filters,
            'history'       => $paged['items'],
            'pagination'    => $paged['pagination'],
            'warehouses'    => $this->repo->getWarehouses(),
            'loaiXuatList'  => self::LOAI_XUAT,
            'trangThaiList' => self::TRANG_THAI,
            'canCreate'     => Auth::can(self::MODULE, 'create') && in_array(Auth::role(), ['QLK', 'NVK', 'QTV'], true),
        ]);
    }

    /**
     * Lập phiếu xuất kho mới (1 form phẳng 3 hàng chuẩn KiotViet).
     */
    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');
        Auth::requireRole(['QLK', 'NVK', 'QTV']);
        $currentUser = Auth::user();

        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=phieu-xuat/create');
                return;
            }
            try {
                $maNV = (string) ($currentUser['maNhanVien'] ?? 'NV003');
                $maPhieuXuat = $this->repo->createOutboundReceipt($this->post(), $maNV);
                NhatKyService::ghi(
                    $currentUser['maTaiKhoan'] ?? null,
                    'phieu-xuat',
                    'TAO_MOI',
                    "Lập phiếu xuất kho {$maPhieuXuat}",
                    null,
                    ['maPhieuXuat' => $maPhieuXuat]
                );
                Flash::success("Đã tạo phiếu xuất kho {$maPhieuXuat}.");
                $this->redirect('?route=phieu-xuat/detail&id=' . urlencode($maPhieuXuat));
                return;
            } catch (\DomainException|\InvalidArgumentException $e) {
                Flash::error($e->getMessage());
            } catch (\Throwable $e) {
                error_log('Lỗi tạo phiếu xuất kho: ' . $e->getMessage());
                Flash::error('Không thể tạo phiếu xuất kho. Vui lòng thử lại.');
            }
        }

        $catalogs = $this->repo->getCreateCatalogs();
        $this->render('phieu_xuat/create', array_merge($catalogs, [
            'pageTitle'    => 'Lập phiếu xuất kho',
            'old'          => $this->post(),
            'loaiXuatList' => self::LOAI_XUAT,
        ]));
    }

    /**
     * Chi tiết phiếu xuất kho & Hoàn tất xuất kho.
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $ma = trim((string)$this->get('id', ''));
        $phieu = $ma !== '' ? $this->repo->findByMa($ma) : null;
        if (!$phieu) {
            Flash::error('Không tìm thấy phiếu xuất kho' . ($ma ? " {$ma}" : '') . '.');
            $this->redirect('?route=phieu-xuat/index');
            return;
        }

        $this->render('phieu_xuat/detail', [
            'pageTitle'    => "Chi tiết phiếu xuất kho: {$ma}",
            'phieu'        => $phieu,
            'loaiXuatList' => self::LOAI_XUAT,
            'canComplete'  => Auth::can(self::MODULE, 'complete') && in_array(Auth::role(), ['NVK', 'QLK', 'QTV'], true),
            'canQc'        => Auth::role() === 'QC',
        ]);
    }

    public function complete(): void
    {
        Auth::requirePermission(self::MODULE, 'complete');
        Auth::requireRole(['NVK', 'QLK', 'QTV']);
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=phieu-xuat/index');
            return;
        }
        $ma = trim((string) $this->post('maPhieuXuat', ''));
        $u = Auth::user();
        try {
            $this->repo->completeOutboundReceipt($ma, (string) ($u['maNhanVien'] ?? ''));
            Flash::success("Hoàn tất xuất kho phiếu {$ma}. Tồn kho thực tế đã được trừ.");
        } catch (\DomainException|\InvalidArgumentException $e) {
            Flash::error($e->getMessage());
        } catch (\Throwable $e) {
            error_log('Hoàn tất xuất kho: ' . $e->getMessage());
            Flash::error('Không thể hoàn tất xuất kho. Vui lòng thử lại.');
        }
        $this->redirect('?route=phieu-xuat/detail&id=' . urlencode($ma));
    }
}
