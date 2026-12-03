<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\DieuPhoiRepository;

/**
 * Controller: Lệnh điều phối được giao (Dành riêng cho NVK và QLK giám sát)
 * Quyền GHI: NVK (xác nhận nhận lệnh)
 * Quyền XEM: NVK, QLK
 */
class LenhDieuPhoiController extends Controller
{
    private const MODULE = 'lenh-dieu-phoi';
    private DieuPhoiRepository $repo;

    public function __construct()
    {
        $this->repo = new DieuPhoiRepository();
    }

    /**
     * Danh sách lệnh điều phối được giao (Mẫu 01: Tra cứu / Danh sách)
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $currentUser = Auth::user();
        $userRole = Auth::role();
        $trangThai = $this->get('trangThai', '');

        // NVK chỉ xem lệnh giao cho chính mình; QLK xem được toàn bộ
        $workerId = ($userRole === 'NVK') ? ($currentUser['maNhanVien'] ?? '__KHONG_CO_NV__') : null;

        $orders = $this->repo->getAssignedOrdersForWorker($workerId, ['trangThai' => $trangThai]);
        $canConfirm = Auth::can(self::MODULE, 'confirm');

        $this->render('lenh_dieu_phoi/index', [
            'pageTitle' => 'Lệnh điều phối được giao',
            'orders' => $orders,
            'trangThai' => $trangThai,
            'userRole' => $userRole,
            'currentUser' => $currentUser,
            'canConfirm' => $canConfirm,
        ]);
    }

    /**
     * Chi tiết lệnh điều phối (Mẫu 02: Modal chi tiết chỉ đọc)
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $id = $this->get('id', '');
        if (empty($id)) {
            Flash::warning('Mã lệnh điều phối không hợp lệ.');
            $this->redirect('?route=lenh-dieu-phoi/index');
            return;
        }

        $order = $this->repo->getDispatchDetail($id);
        if (!$order) {
            Flash::error("Không tìm thấy lệnh điều phối {$id}.");
            $this->redirect('?route=lenh-dieu-phoi/index');
            return;
        }

        $currentUser = Auth::user();
        if (Auth::role() === 'NVK' && ($order['maNhanVienThucHien'] ?? '') !== ($currentUser['maNhanVien'] ?? '')) {
            http_response_code(403);
            Flash::error('Bạn không được xem lệnh phân công cho nhân viên khác.');
            $this->redirect('?route=lenh-dieu-phoi/index');
            return;
        }
        $canConfirm = Auth::can(self::MODULE, 'confirm');

        $this->render('lenh_dieu_phoi/detail_modal', [
            'pageTitle' => "Chi tiết lệnh điều phối {$id}",
            'order' => $order,
            'canConfirm' => $canConfirm,
        ]);
    }

    /**
     * Xác nhận "Đã nhận lệnh" từ phía NVK
     */
    public function confirm(): void
    {
        Auth::requirePermission(self::MODULE, 'confirm');

        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=lenh-dieu-phoi/index');
            return;
        }

        $currentUser = Auth::user();
        $id = $this->post('maLenhDieuPhoi', '');

        if (empty($id)) {
            Flash::error('Mã lệnh điều phối không hợp lệ.');
            $this->redirect('?route=lenh-dieu-phoi/index');
            return;
        }

        $ok = $this->repo->confirmReceiptByWorker(
            $id,
            $currentUser['maNhanVien'] ?? '',
            $currentUser['maTaiKhoan'] ?? null
        );

        if ($ok) {
            Flash::success("Đã xác nhận nhận lệnh điều phối <strong>{$id}</strong>. Trạng thái đã chuyển sang Đang thực hiện.");
        } else {
            Flash::warning("Lệnh {$id} không ở trạng thái Chờ thực hiện hoặc đã được xác nhận trước đó.");
        }

        $this->redirect('?route=lenh-dieu-phoi/index');
    }
    /** Xác nhận xếp hàng THỰC TẾ theo dòng điều phối (NVK được giao). */
    public function receive(): void
    {
        Auth::requirePermission(self::MODULE, 'receive');
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=lenh-dieu-phoi/index');
            return;
        }
        $id = (string) $this->post('maLenhDieuPhoi', '');
        $detailId = (int) $this->post('idChiTiet', 0);
        $qty = (float) $this->post('soLuongThucNhap', 0);
        $token = (string) $this->post('maXacNhan', '');
        $user = Auth::user();
        try {
            $result = $this->repo->receiveDispatchItem(
                $id,
                $detailId,
                $qty,
                (string) ($user['maNhanVien'] ?? ''),
                $token,
                $user['maTaiKhoan'] ?? null
            );
            Flash::success('Đã xác nhận nhập ' . number_format($result['soLuong'], 3, ',', '.') .
                ' đơn vị tại ô được phân công.' . ($result['hoanThanh'] ? ' Lệnh đã hoàn thành.' : ''));
        } catch (\Throwable $e) {
            error_log('Lỗi xác nhận nhập thực tế: ' . $e->getMessage());
            Flash::error($e instanceof \DomainException || $e instanceof \InvalidArgumentException
                ? $e->getMessage()
                : 'Không thể ghi nhận nhập thực tế. Kiểm tra migration, tồn kho và nhật ký lỗi.');
        }
        $this->redirect('?route=lenh-dieu-phoi/detail&id=' . urlencode($id));
    }

}
