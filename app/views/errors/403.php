<?php
use App\Core\Auth;
use App\Core\View;

$user = Auth::user();
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="card shadow-sm border-0 text-center p-5 mx-auto my-4" style="max-width: 650px;">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center bg-danger-subtle text-danger rounded-circle" style="width: 80px; height: 80px; font-size: 36px;">
            <i class="bi bi-shield-x"></i>
        </div>

        <h3 class="fw-bold text-dark mb-2">403 - Bạn không có quyền truy cập chức năng này</h3>

        <p class="text-muted mb-4 small">
            Hệ thống phân quyền WMS phát hiện vai trò hiện tại của bạn là 
            <strong class="text-primary"><?= htmlspecialchars($user['vaiTro'] ?? 'Khách') ?></strong> 
            (<?= htmlspecialchars($user['chucDanh'] ?? '') ?>) 
            không nằm trong danh sách các vai trò được phân quyền cho chức năng này.
        </p>

        <div class="alert alert-warning text-start small mb-4">
            <i class="bi bi-shield-lock-fill me-1"></i>
            <strong>Quy tắc bảo mật và phân quyền (NFR-04):</strong> Mọi truy cập trái phép đều được ghi nhận vào nhật ký an ninh hệ thống. Nếu bạn cho rằng đây là sự nhầm lẫn, vui lòng liên hệ Ban Giám Đốc hoặc Quản trị viên để được cấp quyền bổ sung.
        </div>

        <div class="d-flex justify-content-center gap-2">
            <a href="?route=dashboard/index" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-arrow-left me-1"></i> Quay lại Trang chủ
            </a>
            <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm px-3">
                Quay lại trang trước
            </a>
        </div>
    </div>
</div>
