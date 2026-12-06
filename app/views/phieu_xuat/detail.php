<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$ma = $e($phieu['maPhieuXuat'] ?? '');
$items = $phieu['items'] ?? [];
$st = (string) ($phieu['trangThai'] ?? '');
$qcResult = (string) ($phieu['ketQuaQC'] ?? '');

if ($st === 'DA_XUAT') {
    $badgeClass = 'bg-success';
    $badgeText = 'Hoàn thành';
} elseif ($st === 'HUY') {
    $badgeClass = 'bg-secondary';
    $badgeText = 'Đã hủy';
} elseif ($qcResult === 'KHONG_DAT') {
    $badgeClass = 'bg-danger';
    $badgeText = 'Không đạt QC';
} elseif ($qcResult === 'DAT') {
    $badgeClass = 'bg-primary';
    $badgeText = 'Chờ xuất kho';
} else {
    $badgeClass = 'bg-warning text-dark';
    $badgeText = 'Chờ kiểm định QC';
}

$canCompleteNow = ($st === 'CHO_XUAT' && $qcResult === 'DAT');
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=phieu-xuat/index" class="text-decoration-none">Phiếu xuất kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Chi tiết phiếu xuất kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Chi tiết phiếu xuất kho: <?= $ma ?></h4>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= $e($badgeText) ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>In phiếu
            </button>
            <a href="?route=phieu-xuat/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- Thông tin chung -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1"></i>Thông tin chung</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 small">
                <div class="col-md-3">
                    <div class="text-muted">Mã phiếu xuất</div>
                    <div class="fw-bold text-primary"><?= $ma ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Loại xuất</div>
                    <div class="fw-semibold"><?= $e($loaiXuatList[$phieu['loaiXuat'] ?? ''] ?? ($phieu['loaiXuat'] ?? '')) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Chứng từ tham chiếu</div>
                    <div class="fw-semibold"><?= $e($phieu['maChungTuThamChieu'] ?: '—') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted"><?= ($phieu['loaiXuat'] ?? '') === 'XUAT_CHUYEN_KHO' ? 'Kho nguồn → Kho đích' : 'Kho xuất' ?></div>
                    <div class="fw-semibold">
                        <?php if (($phieu['loaiXuat'] ?? '') === 'XUAT_CHUYEN_KHO' && !empty($phieu['maKhoDich'])): ?>
                            <?= $e($phieu['tenKho'] ?? '') ?> (<?= $e($phieu['maKho'] ?? '') ?>)
                            <i class="bi bi-arrow-right mx-1 text-primary"></i>
                            <?= $e($phieu['tenKhoDich'] ?? '') ?> (<?= $e($phieu['maKhoDich']) ?>)
                        <?php else: ?>
                            <?= $e($phieu['tenKho'] ?? '') ?> (<?= $e($phieu['maKho'] ?? '') ?>)
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày lập</div>
                    <div class="fw-semibold"><?= date('d/m/Y H:i', strtotime((string) $phieu['ngayLap'])) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Người lập</div>
                    <div class="fw-semibold"><?= $e($phieu['tenNhanVienLap'] ?? $phieu['maNhanVienLap'] ?? '') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Kết quả kiểm định QA/QC</div>
                    <div class="fw-semibold">
                        <?php if ($qcResult === 'DAT'): ?>
                            <span class="text-success">Đạt kiểm định (<?= $e($phieu['maPhieuQC'] ?? '') ?>)</span>
                        <?php elseif ($qcResult === 'KHONG_DAT'): ?>
                            <span class="text-danger">Không đạt (<?= $e($phieu['maPhieuQC'] ?? '') ?>)</span>
                        <?php else: ?>
                            <span class="text-warning">Chờ kiểm định QC</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày xuất thực tế</div>
                    <div class="fw-semibold"><?= !empty($phieu['ngayXuat']) ? date('d/m/Y H:i', strtotime((string) $phieu['ngayXuat'])) : '—' ?></div>
                </div>
                <div class="col-12">
                    <div class="text-muted">Ghi chú</div>
                    <div><?= nl2br($e($phieu['ghiChu'] ?? '—')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách hàng hóa -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-list-ul me-1"></i>Danh sách hàng hóa</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= count($items) ?> dòng</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 small">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th class="text-center" style="width: 50px;">STT</th>
                            <th style="width: 110px;">Mã hàng</th>
                            <th>Tên hàng hóa</th>
                            <th>Mã lô / HSD</th>
                            <th>Vị trí xuất</th>
                            <th class="text-end">Số lượng xuất</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">Phiếu xuất chưa có chi tiết hàng hóa.</td></tr>
                        <?php else: foreach ($items as $i => $it): ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td><code><?= $e($it['maSKU']) ?></code></td>
                                <td><div class="fw-semibold text-dark"><?= $e($it['tenHang']) ?></div></td>
                                <td>
                                    <strong><?= $e($it['soLo'] ?? $it['maLo']) ?></strong>
                                    <small class="text-muted d-block">HSD: <?= !empty($it['ngayHetHan']) ? date('d/m/Y', strtotime((string) $it['ngayHetHan'])) : '—' ?></small>
                                </td>
                                <td><code><?= $e($it['maViTri']) ?></code></td>
                                <td class="text-end fw-semibold text-danger"><?= $e(formatSoLuong($it['soLuong'], $it['donViTinh'] ?? '')) ?></td>
                                <td class="text-end"><?= formatSo($it['donGia'], true) ?></td>
                                <td class="text-end fw-bold"><?= formatSo($it['thanhTien'], true) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($st === 'CHO_XUAT'): ?>
        <div class="card shadow-sm border-0">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <?php if ($qcResult !== 'DAT'): ?>
                    <div class="text-danger fw-semibold small">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Hàng chưa đạt chuẩn kiểm định QA/QC, không thể hoàn tất xuất kho!
                    </div>
                    <div class="d-flex gap-2">
                        <?php if (!empty($canQc)): ?>
                            <a href="?route=kiem-dinh-qc/inspect&kind=XUAT&id=<?= urlencode((string) ($phieu['maPhieuXuat'] ?? '')) ?>" class="btn btn-warning btn-sm">
                                Kiểm định QC
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-secondary btn-sm" disabled>Hoàn tất xuất kho</button>
                    </div>
                <?php elseif (!empty($canComplete)): ?>
                    <div class="text-muted small">Đã đạt kiểm định QA/QC. Xác nhận hoàn tất để trừ tồn kho thực tế và giải phóng sức chứa ô kệ.</div>
                    <form method="POST" action="?route=phieu-xuat/complete" class="m-0">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="maPhieuXuat" value="<?= $ma ?>">
                        <button type="submit" class="btn btn-success btn-sm"
                                onclick="return confirm('Xác nhận hoàn tất xuất kho và trừ tồn kho thực tế?')">
                            <i class="bi bi-check2-circle me-1"></i>Hoàn tất xuất kho
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
