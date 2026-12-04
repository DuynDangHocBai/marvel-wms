<?php

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UiKitController;
use App\Controllers\ErrorController;
use App\Controllers\DeNghiMuaController;
use App\Controllers\LenhSanXuatController;
use App\Controllers\KeHoachSanXuatController;
use App\Controllers\PhanBoController;
use App\Controllers\DieuPhoiController;
use App\Controllers\DeNghiDieuPhoiController;
use App\Controllers\QcController;
use App\Controllers\KiemKeController;
use App\Controllers\HangLoiController;
use App\Controllers\LenhDieuPhoiController;
use App\Controllers\TaiKhoanController;
use App\Controllers\NhatKyController;
use App\Controllers\MatHangController;
use App\Controllers\LoHangController;
use App\Controllers\GiaoDichKhoController;
use App\Controllers\YeuCauNhapController;
use App\Controllers\PhieuXuatController;
use App\Controllers\TienDoKeHoachController;
use App\Controllers\BaoCaoController;

/**
 * Router điều hướng request dựa trên mảng whitelist cố định.
 * Không ghép nối động chuỗi URL thành tên class để phòng tránh lỗ hổng bảo mật.
 */
class Router
{
    /**
     * Mảng Whitelist định tuyến URL -> [Tên Controller, Tên Action]
     */
    private static array $routes = [
        // Xác thực
        'auth/login' => [AuthController::class, 'login'],
        'auth/logout' => [AuthController::class, 'logout'],

        // Bảng điều khiển
        'dashboard/index' => [DashboardController::class, 'index'],

        // UI Kit & Thiết kế mẫu (chỉ cho dev)
        'uikit/index' => [UiKitController::class, 'index'],

        // Xử lý lỗi
        'error/forbidden' => [ErrorController::class, 'forbidden'],
        'error/not-found' => [ErrorController::class, 'notFound'],

        // Tra cứu thông tin theo lô
        'tra-cuu-lo/index'  => [LoHangController::class, 'index'],
        'tra-cuu-lo/detail' => [LoHangController::class, 'detail'],

        // Phân hệ Kế hoạch
        'ke-hoach-san-xuat/index'   => [KeHoachSanXuatController::class, 'index'],
        'ke-hoach-san-xuat/create'  => [KeHoachSanXuatController::class, 'create'],
        'ke-hoach-san-xuat/store'   => [KeHoachSanXuatController::class, 'store'],
        'ke-hoach-san-xuat/detail'  => [KeHoachSanXuatController::class, 'detail'],
        'ke-hoach-san-xuat/approve' => [KeHoachSanXuatController::class, 'approve'],
        'ke-hoach-san-xuat/reject'  => [KeHoachSanXuatController::class, 'reject'],
        'tien-do-ke-hoach/index'    => [TienDoKeHoachController::class, 'index'],
        'tien-do-ke-hoach/detail'   => [TienDoKeHoachController::class, 'detail'],
        'de-nghi-mua/index'   => [DeNghiMuaController::class, 'index'],
        'de-nghi-mua/create'  => [DeNghiMuaController::class, 'create'],
        'de-nghi-mua/detail'  => [DeNghiMuaController::class, 'detail'],
        'de-nghi-mua/cancel'  => [DeNghiMuaController::class, 'cancel'],
        'de-nghi-mua/approve' => [DeNghiMuaController::class, 'approve'],
        'de-nghi-mua/reject'  => [DeNghiMuaController::class, 'reject'],
        'lenh-san-xuat/index' => [LenhSanXuatController::class, 'index'],
        'lenh-san-xuat/create' => [LenhSanXuatController::class, 'create'],
        'lenh-san-xuat/detail' => [LenhSanXuatController::class, 'detail'],

        // Phân hệ Kho
        'phan-bo/index' => [PhanBoController::class, 'index'],
        'phan-bo/create' => [PhanBoController::class, 'create'],
        'phan-bo/detail' => [PhanBoController::class, 'detail'],
        // Hộp thư tất cả phiếu chờ QA/QC theo vai trò.
        'kiem-dinh-qc/index' => [QcController::class,'index'],
        'kiem-dinh-qc/inspect' => [QcController::class,'inspect'],
        'kiem-dinh-qc/save' => [QcController::class,'save'],
        // Đề nghị nhập/điều phối: LKH lập, QC kiểm hàng trả, QLK duyệt.
        'de-nghi-dieu-phoi/index' => [DeNghiDieuPhoiController::class, 'index'],
        'de-nghi-dieu-phoi/detail' => [DeNghiDieuPhoiController::class, 'detail'],
        'de-nghi-dieu-phoi/create' => [DeNghiDieuPhoiController::class, 'create'],
        'de-nghi-dieu-phoi/qc' => [DeNghiDieuPhoiController::class, 'qc'],
        'de-nghi-dieu-phoi/approve' => [DeNghiDieuPhoiController::class, 'approve'],
        'dieu-phoi/index' => [DieuPhoiController::class, 'index'],
        'dieu-phoi/create' => [DieuPhoiController::class, 'create'],
        'dieu-phoi/detail' => [DieuPhoiController::class, 'detail'],
        'dieu-phoi/zones' => [DieuPhoiController::class, 'zones'],
        'dieu-phoi/cancel' => [DieuPhoiController::class, 'cancel'],
        'kiem-ke/index'   => [KiemKeController::class, 'index'],
        'kiem-ke/create'  => [KiemKeController::class, 'create'],
        'kiem-ke/store'   => [KiemKeController::class, 'store'],
        'kiem-ke/update'  => [KiemKeController::class, 'update'],
        'kiem-ke/chenh-lech' => [KiemKeController::class, 'update'],
        'kiem-ke/detail'  => [KiemKeController::class, 'detail'],
        'kiem-ke/delete'  => [KiemKeController::class, 'delete'],
        'kiem-ke/approve' => [KiemKeController::class, 'approve'],
        'kiem-ke/reject'  => [KiemKeController::class, 'reject'],
        'kiem-ke/items-by-warehouse' => [KiemKeController::class, 'itemsByWarehouse'],
        'hang-loi/index'   => [HangLoiController::class, 'index'],
        'hang-loi/create'  => [HangLoiController::class, 'create'],
        'hang-loi/detail'  => [HangLoiController::class, 'detail'],
        'hang-loi/approve' => [HangLoiController::class, 'approve'],
        'hang-loi/reject'  => [HangLoiController::class, 'reject'],
        'lenh-dieu-phoi/index' => [LenhDieuPhoiController::class, 'index'],
        'lenh-dieu-phoi/detail' => [LenhDieuPhoiController::class, 'detail'],
        'lenh-dieu-phoi/confirm' => [LenhDieuPhoiController::class, 'confirm'],
        'lenh-dieu-phoi/receive' => [LenhDieuPhoiController::class, 'receive'],

        // Phiếu nhập kho & Lập phiếu xuất kho
        'yeu-cau-nhap/index'    => [YeuCauNhapController::class, 'index'],
        'yeu-cau-nhap/create'   => [YeuCauNhapController::class, 'create'],
        'yeu-cau-nhap/detail'   => [YeuCauNhapController::class, 'detail'],
        'yeu-cau-nhap/complete' => [YeuCauNhapController::class, 'complete'],
        'phieu-nhap/index'      => [YeuCauNhapController::class, 'index'],
        'phieu-nhap/create'     => [YeuCauNhapController::class, 'create'],
        'phieu-nhap/detail'     => [YeuCauNhapController::class, 'detail'],
        'phieu-nhap/complete'   => [YeuCauNhapController::class, 'complete'],
        'phieu-xuat/index'      => [PhieuXuatController::class, 'index'],
        'phieu-xuat/create'     => [PhieuXuatController::class, 'create'],
        'phieu-xuat/store'      => [PhieuXuatController::class, 'create'],
        'phieu-xuat/detail'     => [PhieuXuatController::class, 'detail'],
        'phieu-xuat/complete'   => [PhieuXuatController::class, 'complete'],
        'giao-dich-kho/index'   => [GiaoDichKhoController::class, 'index'],
        'giao-dich-kho/detail'  => [GiaoDichKhoController::class, 'detail'],
        'giao-dich-kho/export'  => [GiaoDichKhoController::class, 'export'],
        'bao-cao/xuat-nhap'     => [BaoCaoController::class, 'xuatNhap'],

        // Phân hệ Sản phẩm & Danh mục (UC 2.2.2)
        'products/index' => [MatHangController::class, 'index'],
        'products/create' => [MatHangController::class, 'create'],
        'products/store' => [MatHangController::class, 'store'],
        'products/edit' => [MatHangController::class, 'edit'],
        'products/update' => [MatHangController::class, 'update'],
        'products/show' => [MatHangController::class, 'show'],
        'products/detail' => [MatHangController::class, 'show'],
        'products/deactivate' => [MatHangController::class, 'deactivate'],

        // Phân hệ Hệ thống
        'tai-khoan/index' => [TaiKhoanController::class, 'index'],
        'nhat-ky/index' => [NhatKyController::class, 'index'],
        'nhat-ky/detail' => [NhatKyController::class, 'detail'],
    ];

    /**
     * Xử lý và điều hướng request hiện tại.
     */
    public static function dispatch(): void
    {
        Auth::initSession();

        // Lấy tham số route từ query string (?route=module/action)
        $route = $_GET['route'] ?? '';
        $route = trim($route, '/');

        // Route mặc định nếu không truyền
        if (empty($route)) {
            $route = Auth::check() ? 'dashboard/index' : 'auth/login';
        }

        // Kiểm tra trong whitelist
        if (!isset(self::$routes[$route])) {
            http_response_code(404);
            $errorController = new ErrorController();
            $errorController->notFound($route);
            return;
        }

        [$controllerClass, $action] = self::$routes[$route];

        if (!class_exists($controllerClass)) {
            http_response_code(404);
            $errorController = new ErrorController();
            $errorController->notFound($route);
            return;
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $action)) {
            http_response_code(404);
            $errorController = new ErrorController();
            $errorController->notFound($route);
            return;
        }

        // Gọi action
        $controller->$action();
    }
}
