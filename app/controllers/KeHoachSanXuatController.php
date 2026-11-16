<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\KeHoachSanXuatRepository;
use Exception;

/**
 * Controller: Lập và theo dõi Kế hoạch sản xuất (KeHoachSanXuatController)
 * Vai trò: Lập kế hoạch (LKH), Quản lý kho (QLK), Ban Giám Đốc (BGD)
 */
class KeHoachSanXuatController extends Controller
{
    private KeHoachSanXuatRepository $repo;

    public function __construct()
    {
        $this->repo = new KeHoachSanXuatRepository();
    }

    /**
     * Màn hình danh sách Kế hoạch sản xuất (Mẫu KiotViet ERP)
     */
    public function index(): void
    {
        Auth::requireRole(['LKH', 'BGD', 'QLK']);

        $filters = [
            'keyword'   => $this->get('keyword', ''),
            'maXuong'   => $this->get('maXuong', ''),
            'trangThai' => $this->get('trangThai', ''),
        ];

        $plans = $this->repo->getAll($filters);
        $workshops = $this->repo->getAllWorkshops();
        $canCreate = Auth::hasRole(['LKH', 'BGD']);

        $this->render('ke-hoach-san-xuat/index', [
            'pageTitle' => 'Kế hoạch sản xuất',
            'plans'     => $plans,
            'workshops' => $workshops,
            'filters'   => $filters,
            'canCreate' => $canCreate,
        ]);
    }

    /**
     * Màn hình tạo mới Kế hoạch sản xuất
     */
    public function create(): void
    {
        Auth::requireRole(['LKH', 'BGD']);

        $workshops = $this->repo->getAllWorkshops();
        $products = $this->repo->getAllFinishedGoods();

        $this->render('ke-hoach-san-xuat/create', [
            'pageTitle' => 'Lập kế hoạch sản xuất mới',
            'workshops' => $workshops,
            'products'  => $products,
        ]);
    }

    /**
     * Xử lý lưu Kế hoạch sản xuất vào CSDL
     */
    public function store(): void
    {
        Auth::requireRole(['LKH', 'BGD']);

        if (!$this->isPost()) {
            $this->redirect('?route=ke-hoach-san-xuat/index');
            return;
        }

        if (!$this->validateCsrf()) {
            Flash::error('Phiên làm việc đã hết hạn hoặc mã bảo mật CSRF không hợp lệ.');
            $this->redirect('?route=ke-hoach-san-xuat/create');
            return;
        }

        $maXuong = trim((string)$this->post('maXuong', ''));
        $ngayBatDau = trim((string)$this->post('ngayBatDau', ''));
        $ngayHoanThanh = trim((string)$this->post('ngayHoanThanh', ''));
        $ghiChu = trim((string)$this->post('ghiChu', ''));
        $rawItems = $this->post('items', []);

        $errors = [];

        if (empty($maXuong)) {
            $errors[] = 'Vui lòng chọn xưởng sản xuất tiếp nhận.';
        }

        if (empty($ngayBatDau)) {
            $errors[] = 'Vui lòng chọn ngày bắt đầu kế hoạch.';
        }

        if (empty($ngayHoanThanh)) {
            $errors[] = 'Vui lòng chọn ngày dự kiến hoàn thành.';
        } elseif (!empty($ngayBatDau) && strtotime($ngayHoanThanh) < strtotime($ngayBatDau)) {
            $errors[] = 'Ngày hoàn thành phải lớn hơn hoặc bằng ngày bắt đầu.';
        }

        if (!is_array($rawItems) || empty($rawItems)) {
            $errors[] = 'Vui lòng thêm ít nhất một mặt hàng thành phẩm cần sản xuất.';
        }

        $validItems = [];
        foreach ($rawItems as $it) {
            $sku = trim((string)($it['maSKU'] ?? ''));
            $qty = (float)($it['soLuongSanXuat'] ?? 0);

            if (empty($sku)) {
                continue;
            }

            if ($qty <= 0) {
                $errors[] = "Số lượng sản xuất cho mặt hàng [{$sku}] phải lớn hơn 0.";
                continue;
            }

            $validItems[] = [
                'maSKU'          => $sku,
                'soLuongSanXuat' => $qty,
            ];
        }

        if (empty($validItems) && empty($errors)) {
            $errors[] = 'Vui lòng nhập số lượng hợp lệ cho ít nhất một thành phẩm.';
        }

        if (!empty($errors)) {
            Flash::error(implode('<br>', $errors));
            $this->redirect('?route=ke-hoach-san-xuat/create');
            return;
        }

        try {
            $currentUser = Auth::user();
            $maNhanVien = $currentUser['maNhanVien'] ?? 'NV001';
            $maTaiKhoan = $currentUser['maTaiKhoan'] ?? null;

            $planData = [
                'maXuong'       => $maXuong,
                'ngayBatDau'    => $ngayBatDau,
                'ngayHoanThanh' => $ngayHoanThanh,
                'trangThai'     => 'CHO_DUYET',
                'ghiChu'        => $ghiChu,
            ];

            $maKeHoach = $this->repo->create($planData, $validItems, $maNhanVien, $maTaiKhoan);

            Flash::success("Tạo thành công Kế hoạch sản xuất [{$maKeHoach}] ở trạng thái Chờ duyệt.");
            $this->redirect('?route=ke-hoach-san-xuat/index');
        } catch (Exception $e) {
            Flash::error('Lỗi khi lưu kế hoạch sản xuất: ' . $e->getMessage());
            $this->redirect('?route=ke-hoach-san-xuat/create');
        }
    }

    /**
     * Xem chi tiết kế hoạch sản xuất
     */
    public function detail(): void
    {
        Auth::requireRole(['LKH', 'BGD', 'QLK']);

        $maKeHoach = $this->get('id', '');
        if (empty($maKeHoach)) {
            Flash::error('Mã kế hoạch sản xuất không hợp lệ.');
            $this->redirect('?route=ke-hoach-san-xuat/index');
            return;
        }

        $plan = $this->repo->getById($maKeHoach);
        if (!$plan) {
            Flash::error("Không tìm thấy kế hoạch sản xuất {$maKeHoach}.");
            $this->redirect('?route=ke-hoach-san-xuat/index');
            return;
        }

        $this->render('ke-hoach-san-xuat/detail', [
            'pageTitle' => "Chi tiết Kế hoạch sản xuất {$maKeHoach}",
            'plan'      => $plan,
        ]);
    }
}
