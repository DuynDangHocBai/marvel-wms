<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Config\Messages;
use App\Repositories\PhieuXuatRepository;
use App\Services\PhieuXuatService;
use App\Services\NhatKyService;

/**
 * Controller: Lập phiếu xuất kho (Cao Xuân Nguyên)
 * Actor chính: Nhân viên kho (NVK) - Quyền GHI
 * Quyền XEM: NVK, QLK, BGD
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

    private PhieuXuatRepository $repo;
    private PhieuXuatService $service;

    public function __construct()
    {
        $this->repo = new PhieuXuatRepository();
        $this->service = new PhieuXuatService();
    }

    /**
     * Danh sách: Tab 1 lệnh điều phối xuất chờ lập phiếu, Tab 2 phiếu xuất đã lập.
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $tab = $this->get('tab', 'pending') === 'history' ? 'history' : 'pending';
        $filters = [
            'keyword'  => trim((string)$this->get('keyword', '')),
            'maKho'    => trim((string)$this->get('maKho', '')),
            'loaiXuat' => trim((string)$this->get('loaiXuat', '')),
            'tuNgay'   => trim((string)$this->get('tuNgay', '')),
            'denNgay'  => trim((string)$this->get('denNgay', '')),
        ];

        $this->render('phieu_xuat/index', [
            'pageTitle'     => 'Lập phiếu xuất kho',
            'activeTab'     => $tab,
            'filters'       => $filters,
            'pendingOrders' => $this->repo->getPendingOrders($filters['maKho'] ?: null),
            'history'       => $this->repo->getAll($filters),
            'warehouses'    => $this->repo->getWarehouses(),
            'loaiXuatList'  => self::LOAI_XUAT,
            'canCreate'     => Auth::can(self::MODULE, 'create'),
        ]);
    }

    /**
     * B1-B12: Form lập phiếu xuất kho.
     *  GET  ?route=phieu-xuat/create[&maKho=..][&order=PB-...]
     *  POST action=check (B8 kiểm tra thông tin) | action=save (B10-B12 lưu phiếu)
     */
    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');
        $currentUser = Auth::user();

        $maKho = trim((string)($this->post('maKho') ?? $this->get('maKho', '')));
        $maLenh = trim((string)($this->post('order') ?? $this->get('order', '')));

        // B3 / Alt 3.1: chọn (lại) kho xuất -> danh sách lệnh điều phối xuất tương ứng
        $pendingOrders = $this->repo->getPendingOrders($maKho ?: null);

        // B4: thông tin kho, hàng hóa và số lượng cần xuất
        $order = null;
        if ($maLenh !== '') {
            $order = $this->repo->getOrderForExport($maLenh);
            if (!$order) {
                Flash::error("Không tìm thấy lệnh điều phối xuất {$maLenh}.");
                $this->redirect('?route=phieu-xuat/create' . ($maKho ? '&maKho=' . urlencode($maKho) : ''));
                return;
            }
            if (!empty($order['maPhieuXuatDaLap'])) {
                Flash::warning("Lệnh điều phối {$maLenh} đã được lập phiếu xuất {$order['maPhieuXuatDaLap']}.");
                $this->redirect('?route=phieu-xuat/detail&id=' . urlencode($order['maPhieuXuatDaLap']));
                return;
            }
            if ($maKho === '') {
                $maKho = $order['maKhoNguon'];
                $pendingOrders = $this->repo->getPendingOrders($maKho);
            }
        }

        $qtyInput = $this->post('qty', []);
        if (!is_array($qtyInput)) {
            $qtyInput = [];
        }
        $ghiChu = trim((string)$this->post('ghiChu', ''));
        $checked = null;

        if ($this->isPost() && $order) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=phieu-xuat/create&order=' . urlencode($maLenh));
                return;
            }

            $action = $this->post('action', 'check');
            $result = $this->service->validate($order, $qtyInput, $ghiChu);

            if (!$result['valid']) {
                // Exception 6.1: số lượng xuất không hợp lệ -> NVK nhập lại
                foreach ($result['errors'] as $err) {
                    Flash::error($err);
                }
            } elseif ($action === 'check') {
                // B8: hệ thống kiểm tra thông tin phiếu xuất -> B9 NVK kiểm tra lại
                Flash::info(Messages::PX_CHECK_OK);
                $checked = $result;
            } else {
                try {
                    $maNV = $currentUser['maNhanVien'] ?? 'NV003';
                    $maPhieuXuat = $this->repo->createPhieuXuat($order, $result['lines'], $maNV, $ghiChu);

                    NhatKyService::ghi(
                        $currentUser['maTaiKhoan'] ?? null,
                        'phieu-xuat',
                        'TAO_MOI',
                        "Lập phiếu xuất kho {$maPhieuXuat} theo lệnh điều phối {$order['maPhieuPhanBo']}",
                        null,
                        ['maPhieuXuat' => $maPhieuXuat, 'lines' => $result['lines']]
                    );

                    // B12: thông báo lập phiếu xuất kho thành công
                    Flash::success(Messages::PX_SUCCESS . " - Mã phiếu: {$maPhieuXuat}");
                    $this->redirect('?route=phieu-xuat/detail&id=' . urlencode($maPhieuXuat));
                    return;
                } catch (\DomainException $e) {
                    Flash::error($e->getMessage());
                } catch (\Throwable $e) {
                    // Exception 10.1: không thể lưu phiếu xuất kho -> NVK thực hiện lại thao tác lưu
                    error_log('Lỗi lưu phiếu xuất kho: ' . $e->getMessage());
                    Flash::error(Messages::PX_EXC_10_1_SAVE_FAILED . ' ' . $e->getMessage());
                }
                // Lấy lại số liệu tồn mới nhất để NVK lưu lại
                $order = $this->repo->getOrderForExport($maLenh) ?? $order;
            }
        }

        $this->render('phieu_xuat/create', [
            'pageTitle'     => 'Lập phiếu xuất kho',
            'warehouses'    => $this->repo->getWarehouses(),
            'pendingOrders' => $pendingOrders,
            'maKho'         => $maKho,
            'order'         => $order,
            'qtyInput'      => $qtyInput,
            'ghiChu'        => $ghiChu,
            'checked'       => $checked,
            'currentUser'   => $currentUser,
            'loaiXuatList'  => self::LOAI_XUAT,
        ]);
    }

    /**
     * Chi tiết phiếu xuất kho (chỉ đọc).
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $ma = trim((string)$this->get('id', ''));
        $phieu = $ma !== '' ? $this->repo->findByMa($ma) : null;
        if (!$phieu) {
            Flash::error('Không tìm thấy phiếu xuất kho' . ($ma ? " {$ma}" : '') . '.');
            $this->redirect('?route=phieu-xuat/index&tab=history');
            return;
        }

        $this->render('phieu_xuat/detail', [
            'pageTitle'    => "Phiếu xuất kho {$ma}",
            'phieu'        => $phieu,
            'loaiXuatList' => self::LOAI_XUAT,
        ]);
    }
}
