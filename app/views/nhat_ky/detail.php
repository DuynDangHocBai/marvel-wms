<?php
use App\Repositories\NhatKyRepository;

$meta = NhatKyRepository::describeLog($log);
$actor = !empty($log['hoTen'])
    ? $log['hoTen'] . (!empty($log['vaiTro']) ? ' (' . $log['vaiTro'] . ')' : '')
    : ($log['tenDangNhap'] ?? 'Hệ thống');
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Báo cáo</a></li>
                    <li class="breadcrumb-item"><a href="?route=nhat-ky/index" class="text-decoration-none">Lịch sử phê duyệt &amp; Nhật ký</a></li>
                    <li class="breadcrumb-item active" aria-current="page">#<?= (int)$log['maNhatKy'] ?></li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Chi tiết nhật ký #<?= (int)$log['maNhatKy'] ?></h1>
        </div>
        <a href="?route=nhat-ky/index" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin nhật ký</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="text-muted small">Thời gian</div>
                    <div class="fw-semibold"><?= !empty($log['thoiGianThucHien']) ? date('d/m/Y H:i:s', strtotime($log['thoiGianThucHien'])) : '' ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Người thực hiện</div>
                    <div class="fw-semibold"><?= htmlspecialchars($actor) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Địa chỉ IP</div>
                    <div class="fw-semibold"><?= htmlspecialchars($log['diaChiIP'] ?? '—') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Phân hệ</div>
                    <div><?= htmlspecialchars($meta['phanHe']) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Hành động</div>
                    <span class="badge <?= htmlspecialchars($meta['action']['badge']) ?>"><?= htmlspecialchars($meta['action']['label']) ?></span>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Chứng từ / Đối tượng</div>
                    <div><code><?= htmlspecialchars($meta['docCode']) ?></code></div>
                </div>
                <div class="col-12">
                    <div class="text-muted small">Nội dung chi tiết</div>
                    <div class="border rounded p-2 bg-light small"><?= htmlspecialchars($log['noiDungThayDoi'] ?? '') ?></div>
                </div>
                <?php if (!empty($log['giaTriCu'])): ?>
                <div class="col-md-6">
                    <div class="text-muted small mb-1">Dữ liệu cũ</div>
                    <pre class="border rounded p-2 bg-light small mb-0"><?= htmlspecialchars($log['giaTriCu']) ?></pre>
                </div>
                <?php endif; ?>
                <?php if (!empty($log['giaTriMoi'])): ?>
                <div class="col-md-6">
                    <div class="text-muted small mb-1">Dữ liệu mới</div>
                    <pre class="border rounded p-2 bg-light small mb-0"><?= htmlspecialchars($log['giaTriMoi']) ?></pre>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
