<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\KeHoachSanXuatRepository;

class KeHoachSanXuatController extends Controller
{
    private KeHoachSanXuatRepository $repo;

    public function __construct()
    {
        $this->repo = new KeHoachSanXuatRepository();
    }

    public function index(): void
    {
        Auth::requireRole(['LKH', 'BGD', 'QLK']);

        $filters = [
            'keyword' => $this->get('keyword', ''),
            'maXuong' => $this->get('maXuong', ''),
            'trangThai' => $this->get('trangThai', '')
        ];

        $this->render('ke-hoach-san-xuat/index', [
            'pageTitle' => 'Kế hoạch sản xuất',
            'plans' => $this->repo->getAll($filters),
            'workshops' => $this->repo->getAllWorkshops(),
            'filters' => $filters,
            'canCreate' => Auth::hasRole(['LKH', 'BGD'])
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(['LKH', 'BGD']);

        $this->render('ke-hoach-san-xuat/create', [
            'pageTitle' => 'Lập kế hoạch sản xuất mới',
            'workshops' => $this->repo->getAllWorkshops(),
            'orderLines' => $this->repo->getAvailableOrderLines()
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['LKH', 'BGD']);

        if (!$this->isPost()) {
            $this->redirect('?route=ke-hoach-san-xuat/index');
            return;
        }

        if (!$this->validateCsrf()) {
            Flash::error('Phiên làm việc hết hạn hoặc mã CSRF không hợp lệ.');
            $this->redirect('?route=ke-hoach-san-xuat/create');
            return;
        }

        $orderCodes = $this->post('donHang', []);
        $workshopsBySku = $this->post('workshops', []);
        $ngayBatDau = trim((string) $this->post('ngayBatDau', ''));
        $ngayHoanThanh = trim((string) $this->post('ngayHoanThanh', ''));
        $ghiChu = trim((string) $this->post('ghiChu', ''));

        $errors = [];

        if (!is_array($orderCodes) || count($orderCodes) === 0) {
            $errors[] = 'Vui lòng chọn ít nhất một đơn hàng.';
        }

        if (!is_array($workshopsBySku)) {
            $workshopsBySku = [];
        }

        if (!$ngayBatDau || !$ngayHoanThanh) {
            $errors[] = 'Vui lòng nhập đầy đủ ngày bắt đầu và ngày hoàn thành.';
        } elseif (strtotime($ngayHoanThanh) < strtotime($ngayBatDau)) {
            $errors[] = 'Ngày hoàn thành phải bằng hoặc sau ngày bắt đầu.';
        }

        if ($errors) {
            Flash::error(implode('<br>', $errors));
            $this->redirect('?route=ke-hoach-san-xuat/create');
            return;
        }

        try {
            $user = Auth::user();
            $maNhanVien = $user['maNhanVien'] ?? null;
            $maTaiKhoan = $user['maTaiKhoan'] ?? null;

            if (!$maNhanVien) {
                throw new \RuntimeException('Không xác định được nhân viên đang đăng nhập.');
            }

            $maKeHoach = $this->repo->createFromOrders(
                [
                    'ngayBatDau' => $ngayBatDau,
                    'ngayHoanThanh' => $ngayHoanThanh,
                    'ghiChu' => $ghiChu
                ],
                $orderCodes,
                $workshopsBySku,
                $maNhanVien,
                $maTaiKhoan
            );

            Flash::success("Tạo kế hoạch [{$maKeHoach}] thành công. Trạng thái: Chờ duyệt.");
            $this->redirect('?route=ke-hoach-san-xuat/detail&id=' . urlencode($maKeHoach));
        } catch (\Throwable $e) {
            Flash::error('Không thể tạo kế hoạch: ' . $e->getMessage());
            $this->redirect('?route=ke-hoach-san-xuat/create');
        }
    }

    public function detail(): void
    {
        Auth::requireRole(['LKH', 'BGD', 'QLK']);

        $maKeHoach = trim((string) $this->get('id', ''));

        if ($maKeHoach === '') {
            Flash::error('Mã kế hoạch không hợp lệ.');
            $this->redirect('?route=ke-hoach-san-xuat/index');
            return;
        }

        $plan = $this->repo->getById($maKeHoach);

        if (!$plan) {
            Flash::error("Không tìm thấy kế hoạch {$maKeHoach}.");
            $this->redirect('?route=ke-hoach-san-xuat/index');
            return;
        }

        $this->render('ke-hoach-san-xuat/detail', [
            'pageTitle' => "Chi tiết kế hoạch {$maKeHoach}",
            'plan' => $plan
        ]);
    }
}
