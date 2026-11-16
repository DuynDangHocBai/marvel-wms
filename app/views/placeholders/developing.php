<?php
use App\Core\Auth;

/**
 * View dùng chung cho các màn hình giữ chỗ đang phát triển (Chuẩn KiotViet ERP)
 * @var string $moduleKey Mã module
 * @var string $moduleName Tên module
 * @var string $description Mô tả chức năng
 * @var string $groupName Tên nhóm chức năng
 * @var array $moduleDef Thông tin cấu hình module từ permissions.php
 */

$user = Auth::user();
$canWrite = Auth::canWrite($moduleKey);
$viewRoles = $moduleDef['view'] ?? [];
$writeRoles = $moduleDef['write'] ?? [];
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Trang chủ</a></li>
                    <li class="breadcrumb-item"><a href="javascript:void(0)" class="text-decoration-none"><?= htmlspecialchars($groupName) ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($moduleName) ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark"><?= htmlspecialchars($moduleName) ?></h4>
            <small class="text-muted"><?= htmlspecialchars($description) ?></small>
        </div>
        <div>
            <span class="badge bg-primary px-3 py-2">MODULE: <?= strtoupper(htmlspecialchars($moduleKey)) ?></span>
        </div>
    </div>

    <!-- BANNER QUYỀN HẠN -->
    <?php if (!$canWrite): ?>
        <div class="alert alert-info py-2 small mb-3">
            <i class="bi bi-eye me-1"></i>
            <strong>Chế độ giới hạn: Bạn chỉ có quyền xem.</strong>
            Vai trò <strong><?= htmlspecialchars($user['vaiTro']) ?></strong> chỉ được cấp quyền tra cứu/đọc thông tin trong phân hệ này. Các thao tác lập mới, sửa đổi hoặc hủy bỏ chứng từ chỉ dành riêng cho: <strong><?= implode(', ', $writeRoles) ?></strong>.
        </div>
    <?php else: ?>
        <div class="alert alert-success py-2 small mb-3">
            <i class="bi bi-pencil-square me-1"></i>
            <strong>Quyền hạn đầy đủ: Bạn có quyền xem và ghi dữ liệu.</strong>
            Vai trò <strong><?= htmlspecialchars($user['vaiTro']) ?></strong> được phép khởi tạo, cập nhật và xử lý nghiệp vụ trong phân hệ này.
        </div>
    <?php endif; ?>

    <!-- THẺ NỘI DUNG PHÂN HỆ -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold text-dark small"><i class="bi bi-tools me-1 text-primary"></i> TÍNH NĂNG ĐANG PHÁT TRIỂN</span>
            </div>
            <span class="badge bg-warning text-dark">ĐANG PHÁT TRIỂN</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded border h-100">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">THÔNG TIN PHÂN HỆ</small>
                        <h6 class="fw-bold text-primary mb-1"><?= htmlspecialchars($moduleName) ?></h6>
                        <small class="text-muted"><?= htmlspecialchars($description) ?></small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-3 bg-light rounded border h-100">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">MA TRẬN PHÂN QUYỀN (PERMISSIONS.PHP)</small>
                        <div class="small mb-1">
                            • Quyền xem: <strong class="text-primary"><?= implode(', ', $viewRoles) ?: 'Không' ?></strong>
                        </div>
                        <div class="small">
                            • Quyền ghi: <strong class="text-success"><?= implode(', ', $writeRoles) ?: 'Chỉ đọc (Không có)' ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="alert alert-warning py-2 small mb-0">
                <i class="bi bi-shield-check me-1"></i>
                <strong>Bảo mật phân quyền (NFR-04):</strong> Phân hệ này đã được liên kết với <code>Auth::requirePermission('<?= htmlspecialchars($moduleKey) ?>', '...')</code>. Mọi yêu cầu truy cập từ vai trò không nằm trong ma trận đều tự động trả mã lỗi <code>403 Forbidden</code>.
            </div>
        </div>
        <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
            <small class="text-muted">Trạng thái: <strong>Sẵn sàng tích hợp Service & Repository</strong></small>
            <a href="?route=dashboard/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại Bảng điều khiển
            </a>
        </div>
    </div>
</div>
