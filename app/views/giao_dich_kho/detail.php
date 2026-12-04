<?php
use App\Repositories\GiaoDichKhoRepository;

$gd    = $transaction ?? [];
$meta  = GiaoDichKhoRepository::describeMovement($gd);
$delta = (float)($gd['soLuongThayDoi'] ?? 0);
$timeStr = !empty($gd['ngayGiaoDich']) ? date('d/m/Y H:i', strtotime($gd['ngayGiaoDich'])) : '';
$hsdStr  = !empty($gd['ngayHetHan']) ? date('d/m/Y', strtotime($gd['ngayHetHan'])) : 'Không có';
$backHref = $backUrl ?? '?route=giao-dich-kho/index';
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($backHref) ?>" class="text-decoration-none">Tra cứu lịch sử dịch chuyển kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">#<?= htmlspecialchars((string)($gd['maGiaoDich'] ?? '')) ?></li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark"><?= htmlspecialchars($pageTitle ?? 'Chi tiết dịch chuyển kho') ?></h1>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">Hoàn tất</span>
            <a href="<?= htmlspecialchars($backHref) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin chi tiết dịch chuyển kho</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Mã giao dịch</div>
                    <div class="fw-bold text-dark">#<?= htmlspecialchars((string)($gd['maGiaoDich'] ?? '')) ?></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Mã chứng từ</div>
                    <div class="fw-semibold text-primary"><?= htmlspecialchars((string)($gd['maChungTu'] ?? '')) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($meta['loaiChungTu']) ?></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Loại dịch chuyển</div>
                    <div>
                        <span class="badge bg-<?= $meta['loaiInfo']['badge'] ?>"><?= htmlspecialchars($meta['loaiInfo']['label']) ?></span>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Thời gian thực hiện</div>
                    <div class="fw-semibold"><?= htmlspecialchars($timeStr) ?></div>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Vị trí xuất phát (Nguồn)</div>
                    <div class="fw-semibold text-dark"><?= htmlspecialchars($meta['nguon']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Vị trí tiếp nhận (Đích)</div>
                    <div class="fw-semibold text-dark"><?= htmlspecialchars($meta['dich']) ?></div>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Mặt hàng / SKU</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($gd['maSKU'] ?? '')) ?> - <?= htmlspecialchars((string)($gd['tenHang'] ?? '')) ?></div>
                    <div class="small text-muted">ĐVT: <?= htmlspecialchars((string)($gd['donViTinh'] ?? '')) ?> | Kho: <?= htmlspecialchars((string)($gd['maKho'] ?? '')) ?> - <?= htmlspecialchars((string)($gd['tenKho'] ?? '')) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Số lô &amp; Hạn sử dụng</div>
                    <div>Số lô: <strong><?= htmlspecialchars((string)($gd['soLo'] ?? $gd['maLo'] ?? '')) ?></strong> (Mã lô: <?= htmlspecialchars((string)($gd['maLo'] ?? '')) ?>)</div>
                    <div class="small text-muted">Hạn sử dụng: <?= htmlspecialchars($hsdStr) ?></div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Số lượng thay đổi</div>
                    <div class="fs-6 fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>">
                        <?= ($delta > 0 ? '+' : '') . formatSoLuong($delta, $gd['donViTinh'] ?? '') ?>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Tồn trước giao dịch</div>
                    <div class="fs-6 fw-semibold"><?= formatSoLuong($gd['tonTruocGiaoDich'] ?? 0, $gd['donViTinh'] ?? '') ?></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Tồn sau giao dịch</div>
                    <div class="fs-6 fw-semibold"><?= formatSoLuong($gd['tonSauGiaoDich'] ?? 0, $gd['donViTinh'] ?? '') ?></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-muted small">Người thực hiện</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($gd['tenNhanVien'] ?? $gd['maNhanVien'] ?? '')) ?></div>
                    <?php if (!empty($gd['chucDanh'])): ?>
                        <div class="small text-muted"><?= htmlspecialchars((string)$gd['chucDanh']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-12">
                    <div class="text-muted small mb-1">Ghi chú</div>
                    <div class="border rounded p-2 bg-light small"><?= nl2br(htmlspecialchars((string)($gd['ghiChu'] ?? 'Không có'))) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
