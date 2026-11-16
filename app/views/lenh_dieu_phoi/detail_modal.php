<?php
/**
 * View: Chi tiết lệnh điều phối nhập kho (Chuẩn KiotViet ERP)
 * @var array $order Thông tin lệnh điều phối và danh sách vị trí ô/kệ
 * @var bool $canConfirm Quyền xác nhận nhận lệnh
 */
use App\Core\Csrf;

$maLDP = htmlspecialchars($order['maLenhDieuPhoi'] ?? '');
$items = $order['items'] ?? [];
$tongSL = (float)($order['tongSoLuongDieuPhoi'] ?? 0);
$soViTri = (int)($order['soViTri'] ?? 0);

$badgeClass = 'bg-secondary';
$badgeText = $order['trangThai'] ?? 'CHO_THUC_HIEN';
switch ($order['trangThai']) {
    case 'CHO_THUC_HIEN':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Chờ thực hiện (Chưa nhận)';
        break;
    case 'DANG_THUC_HIEN':
        $badgeClass = 'bg-info text-dark';
        $badgeText = 'Đang thực hiện (Đã nhận)';
        break;
    case 'HOAN_THANH':
        $badgeClass = 'bg-success';
        $badgeText = 'Đã hoàn thành';
        break;
    case 'HUY':
        $badgeClass = 'bg-danger';
        $badgeText = 'Đã hủy';
        break;
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=lenh-dieu-phoi/index" class="text-decoration-none">Lệnh điều phối</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maLDP ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lệnh điều phối kho: <?= $maLDP ?></h4>
            <small class="text-muted">Chi tiết nhiệm vụ vận chuyển, bốc xếp và đặt hàng vào từng ô/kệ chỉ định</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <a href="?route=lenh-dieu-phoi/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại nhiệm vụ
            </a>
        </div>
    </div>

    <!-- 3 THẺ KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-seam text-primary me-1"></i> TỔNG SỐ LƯỢNG HÀNG XẾP DỠ
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSo($tongSL) ?></h3>
                    <small class="text-muted">Cần xếp đúng vị trí ô/kệ</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-info border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-grid-3x3 text-info me-1"></i> SỐ VỊ TRÍ Ô / KỆ CHỈ ĐỊNH
                    </small>
                    <h3 class="fw-bold text-dark mb-1"><?= $soViTri ?> vị trí</h3>
                    <small class="text-muted">Tại kho <?= htmlspecialchars($order['tenKho']) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-person-badge text-success me-1"></i> NHÂN VIÊN THỰC HIỆN
                    </small>
                    <h4 class="fw-bold text-success mb-1"><?= htmlspecialchars($order['tenNhanVienThucHien'] ?? $order['maNhanVienThucHien']) ?></h4>
                    <small class="text-muted">Trạng thái: <?= htmlspecialchars($badgeText) ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG LỆNH ĐIỀU PHỐI</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã lệnh điều phối:</span>
                        <strong class="text-primary"><?= $maLDP ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Phiếu nhập nguồn:</span>
                        <a href="?route=dieu-phoi/detail&id=<?= urlencode($order['maPhieuNhap']) ?>" class="fw-bold text-decoration-none">
                            <?= htmlspecialchars($order['maPhieuNhap']) ?> <i class="bi bi-box-arrow-up-right small"></i>
                        </a>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Kho thực hiện:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($order['tenKho']) ?> (<?= htmlspecialchars($order['maKho']) ?>)</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người phát lệnh:</span>
                        <span><?= htmlspecialchars($order['tenNhanVienPhatLenh'] ?? $order['maNhanVienPhatLenh']) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Thời gian phát lệnh:</span>
                        <span><?= date('d/m/Y H:i', strtotime($order['ngayPhatLenh'])) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ghi chú:</span>
                        <span class="text-muted"><?= htmlspecialchars($order['ghiChu'] ?: 'Không có') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BẢNG CHI TIẾT VỊ TRÍ Ô / KỆ CẦN XẾP HÀNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark small"><i class="bi bi-boxes me-1"></i> DANH SÁCH VỊ TRÍ Ô / KỆ CHỈ ĐỊNH LƯU TRỮ</span>
            <span class="badge bg-secondary"><?= count($items) ?> vị trí</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 140px;">Mã vị trí</th>
                            <th>Kệ / Tầng / Ô</th>
                            <th style="width: 120px;">Mã SKU</th>
                            <th>Tên hàng hóa</th>
                            <th>Mã Lô</th>
                            <th class="text-end" style="width: 140px;">Số lượng cần xếp</th>
                            <th class="text-center" style="width: 130px;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $it): ?>
                            <tr>
                                <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                <td><strong><?= htmlspecialchars($it['maViTri']) ?></strong></td>
                                <td>Kệ <?= htmlspecialchars($it['maKe'] ?? '-') ?> · Tầng <?= htmlspecialchars($it['tang'] ?? '-') ?> · Ô <?= htmlspecialchars($it['oChua'] ?? '-') ?></td>
                                <td><code><?= htmlspecialchars($it['maSKU']) ?></code></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang']) ?></td>
                                <td><strong><?= htmlspecialchars($it['maLo']) ?></strong></td>
                                <td class="text-end fw-bold text-primary"><?= formatSo($it['soLuongDieuPhoi']) ?></td>
                                <td class="text-center">
                                    <?php if ($it['trangThai'] === 'CHO_NHAP'): ?>
                                        <span class="badge bg-warning text-dark">Chờ nhập</span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?= htmlspecialchars($it['trangThai']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- BOTTOM TOOLBAR -->
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
            <a href="?route=lenh-dieu-phoi/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách (Esc)
            </a>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> In lệnh điều phối
                </button>
                <?php if ($order['trangThai'] === 'CHO_THUC_HIEN' && $canConfirm): ?>
                    <form method="POST" action="?route=lenh-dieu-phoi/confirm" class="d-inline-block">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="maLenhDieuPhoi" value="<?= $maLDP ?>">
                        <button type="submit" class="btn btn-success btn-sm px-3" onclick="return confirm('Xác nhận đã nhận nhiệm vụ và bắt đầu thực hiện bốc dỡ vào ô kệ?')">
                            <i class="bi bi-check2-circle me-1"></i> Đã nhận lệnh (Bắt đầu thực hiện)
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.location.href = '?route=lenh-dieu-phoi/index';
    }
});
</script>
