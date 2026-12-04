<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$ma = $e($don['maPhieuNhap'] ?? '');
$items = $don['items'] ?? [];
$whBins = $whBins ?? [];
$qcResult = (string) ($don['ketQuaQC'] ?? '');
$st = (string) ($don['trangThai'] ?? '');

if ($st === 'DA_NHAP') {
    $badgeClass = 'bg-success';
    $badgeText = 'Hoàn thành';
} elseif ($st === 'HUY') {
    $badgeClass = 'bg-secondary';
    $badgeText = 'Đã hủy';
} elseif ($qcResult === 'KHONG_DAT') {
    $badgeClass = 'bg-danger';
    $badgeText = 'Không đạt QC';
} elseif ($st === 'DA_DIEU_PHOI') {
    $badgeClass = 'bg-info text-dark';
    $badgeText = 'Đã điều phối';
} elseif ($qcResult === 'DAT') {
    $badgeClass = 'bg-primary';
    $badgeText = 'Chờ điều phối';
} else {
    $badgeClass = 'bg-warning text-dark';
    $badgeText = 'Chờ kiểm định QC';
}

$clMap = [
    'CHO_KIEM'  => ['bg-warning text-dark', 'Chờ kiểm'],
    'DAT'       => ['bg-success', 'Đạt'],
    'KHONG_DAT' => ['bg-danger', 'Không đạt'],
    'CACH_LY'   => ['bg-dark', 'Cách ly'],
];
$fmtDate = static fn($d, $f = 'd/m/Y') => $d ? date($f, strtotime((string) $d)) : '—';
$canDispatchNow = ($st === 'CHO_DIEU_PHOI' && $qcResult === 'DAT');
$canFinishNow = ($st === 'DA_DIEU_PHOI' && $qcResult === 'DAT');
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item">
                        <?php if (!empty($isPlanRole)): ?>
                            <a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a>
                        <?php else: ?>
                            <a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a>
                        <?php endif; ?>
                    </li>
                    <li class="breadcrumb-item"><a href="?route=yeu-cau-nhap/index" class="text-decoration-none">Phiếu nhập kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Chi tiết phiếu nhập kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Chi tiết phiếu nhập kho: <?= $ma ?></h4>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= $e($badgeText) ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>In phiếu
            </button>
            <a href="?route=yeu-cau-nhap/index" class="btn btn-outline-secondary btn-sm">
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
                    <div class="text-muted">Mã phiếu nhập</div>
                    <div class="fw-bold text-primary"><?= $ma ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày lập</div>
                    <div class="fw-semibold"><?= $fmtDate($don['ngayLap'] ?? null, 'd/m/Y H:i') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Kho nhập</div>
                    <div class="fw-semibold"><?= $e($don['tenKho'] ?? '') ?> (<?= $e($don['maKho'] ?? '') ?>)</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Người lập</div>
                    <div class="fw-semibold"><?= $e($don['tenNguoiYeuCau'] ?? $don['maNhanVienLap'] ?? '') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Chứng từ nguồn / NCC</div>
                    <div class="fw-semibold"><?= $e($don['tenNCC'] ?: ($don['maDonMua'] ?: '—')) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Kết quả kiểm định QA/QC</div>
                    <div class="fw-semibold">
                        <?php if ($qcResult === 'DAT'): ?>
                            <span class="text-success">Đạt kiểm định (<?= $e($don['maPhieuQC'] ?? '') ?>)</span>
                        <?php elseif ($qcResult === 'KHONG_DAT'): ?>
                            <span class="text-danger">Không đạt (<?= $e($don['maPhieuQC'] ?? '') ?>)</span>
                        <?php else: ?>
                            <span class="text-warning">Chờ kiểm định QC</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Người kiểm định QC</div>
                    <div class="fw-semibold"><?= $e($don['tenNhanVienQC'] ?: '—') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày hoàn tất nhập</div>
                    <div class="fw-semibold"><?= $fmtDate($don['ngayNhap'] ?? null, 'd/m/Y H:i') ?></div>
                </div>
                <div class="col-12">
                    <div class="text-muted">Ghi chú</div>
                    <div><?= nl2br($e($don['ghiChu'] ?? '—')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="?route=yeu-cau-nhap/complete">
        <?= Csrf::field() ?>
        <input type="hidden" name="maPhieuNhap" value="<?= $ma ?>">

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
                                <th>Lô / HSD</th>
                                <th class="text-center">Chất lượng</th>
                                <th class="text-end">Số lượng</th>
                                <th>Vị trí lưu kho</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">Phiếu nhập kho chưa có dòng hàng hóa.</td></tr>
                            <?php else: foreach ($items as $i => $it):
                                [$clClass, $clText] = $clMap[$it['trangThaiChatLuong'] ?? ''] ?? ['bg-secondary', '—'];
                                $plannedBin = (string) ($it['maViTriDuKien'] ?? '');
                            ?>
                                <tr>
                                    <td class="text-center"><?= $i + 1 ?></td>
                                    <td><code><?= $e($it['maSKU']) ?></code></td>
                                    <td><div class="fw-semibold text-dark"><?= $e($it['tenHang']) ?></div></td>
                                    <td>
                                        <strong><?= $e($it['soLo'] ?? $it['maLo']) ?></strong>
                                        <small class="text-muted d-block">HSD: <?= $fmtDate($it['ngayHetHan'] ?? null) ?></small>
                                    </td>
                                    <td class="text-center"><span class="badge <?= $clClass ?>"><?= $e($clText) ?></span></td>
                                    <td class="text-end fw-semibold"><?= $e(formatSoLuong($it['soLuong'], $it['donViTinh'] ?? '')) ?></td>
                                    <td>
                                        <?php if ($canFinishNow && !empty($canComplete)): ?>
                                            <select name="bins[<?= (int) $it['id'] ?>]" class="form-select form-select-sm" required>
                                                <option value="">-- Chọn ô lưu kho --</option>
                                                <?php foreach ($whBins as $b): ?>
                                                    <option value="<?= $e($b['maViTri']) ?>" <?= $plannedBin === $b['maViTri'] ? 'selected' : '' ?>>
                                                        <?= $e($b['maViTri']) ?> (Khả dụng: <?= $e(formatSoLuong($b['sucChuaKhaDung'], $it['donViTinh'] ?? '')) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php else: ?>
                                            <?= $e($plannedBin ?: '—') ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php if ($st !== 'DA_NHAP' && $st !== 'HUY'): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <?php if ($qcResult !== 'DAT'): ?>
                        <div class="text-danger fw-semibold small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Hàng chưa đạt chuẩn kiểm định QA/QC, không thể điều phối hoặc nhập kho!
                        </div>
                        <div class="d-flex gap-2">
                            <?php if (!empty($canQc)): ?>
                                <a href="?route=kiem-dinh-qc/inspect&kind=NHAP&id=<?= urlencode((string) ($don['maPhieuNhap'] ?? '')) ?>" class="btn btn-warning btn-sm">
                                    Kiểm định QC
                                </a>
                            <?php endif; ?>
                            <button type="button" class="btn btn-secondary btn-sm" disabled>Điều phối nhập kho</button>
                        </div>
                    <?php elseif ($canDispatchNow): ?>
                        <div class="text-muted small">Đã đạt kiểm định QA/QC. QLK tiến hành chọn kho &amp; ô kệ để điều phối vị trí.</div>
                        <?php if (!empty($canDispatch)): ?>
                            <a href="?route=dieu-phoi/create&req_id=<?= urlencode((string) ($don['maPhieuNhap'] ?? '')) ?>&kho_id=<?= urlencode((string) ($don['maKho'] ?? '')) ?>" class="btn btn-success btn-sm">
                                <i class="bi bi-arrow-left-right me-1"></i>Điều phối nhập kho
                            </a>
                        <?php else: ?>
                            <span class="badge bg-primary">Đang chờ QLK điều phối vị trí</span>
                        <?php endif; ?>
                    <?php elseif ($canFinishNow): ?>
                        <div class="text-muted small">
                            Phiếu đã được điều phối vị trí
                            <?php if (!empty($don['maLenhDieuPhoi'])): ?>
                                (Lệnh: <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode((string) $don['maLenhDieuPhoi']) ?>" class="fw-semibold"><?= $e($don['maLenhDieuPhoi']) ?></a>).
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if (!empty($don['maLenhDieuPhoi'])): ?>
                                <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode((string) $don['maLenhDieuPhoi']) ?>" class="btn btn-success btn-sm">
                                    <i class="bi bi-check2-circle me-1"></i>Thực hiện nhập kho (NVK)
                                </a>
                            <?php elseif (!empty($canComplete)): ?>
                                <button type="submit" class="btn btn-success btn-sm"
                                        onclick="return confirm('Xác nhận hoàn tất nhập kho và cộng tồn kho thực tế?')">
                                    <i class="bi bi-check2-circle me-1"></i>Hoàn tất nhập kho
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </form>
</div>
