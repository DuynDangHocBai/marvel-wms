<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$history = $history ?? [];
$warehouses = $warehouses ?? [];
$loaiXuatList = $loaiXuatList ?? [];
$trangThaiList = $trangThaiList ?? [];

$resolveStatus = static function (array $item): array {
    $st = (string) ($item['trangThai'] ?? '');
    $qc = (string) ($item['ketQuaQC'] ?? '');
    if ($st === 'DA_XUAT') return ['Hoàn thành', 'bg-success'];
    if ($st === 'HUY') return ['Đã hủy', 'bg-secondary'];
    if ($qc === 'KHONG_DAT') return ['Không đạt QC', 'bg-danger'];
    if ($qc === 'DAT') return ['Chờ xuất kho', 'bg-primary'];
    return ['Chờ kiểm định QC', 'bg-warning text-dark'];
};
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Phiếu xuất kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phiếu xuất kho</h4>
            <small class="text-muted">Tra cứu, lập phiếu xuất kho theo FEFO/QC và cập nhật tồn kho</small>
        </div>
        <?php if (!empty($canCreate)): ?>
            <a href="?route=phieu-xuat/create" class="btn btn-success btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Lập phiếu xuất kho
            </a>
        <?php endif; ?>
    </div>

    <!-- Điều kiện tra cứu -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i>Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="phieu-xuat/index">

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa / Mã phiếu</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           placeholder="VD: PXK-2612-0001 hoặc PB-..." value="<?= $e($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho xuất</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $e($wh['maKho']) ?>" <?= ($filters['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Nơi nhận / Chứng từ</label>
                    <input type="text" name="noiNhan" class="form-control form-control-sm"
                           placeholder="Lệnh SX / Đơn hàng..." value="<?= $e($filters['noiNhan'] ?? '') ?>">
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng thời gian</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" value="<?= $e($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" value="<?= $e($filters['denNgay'] ?? '') ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <?php foreach ($trangThaiList as $code => $label): ?>
                            <option value="<?= $e($code) ?>" <?= ($filters['trangThai'] ?? '') === $code ? 'selected' : '' ?>><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-1 col-md-2 col-sm-6 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i>Lọc
                    </button>
                    <a href="?route=phieu-xuat/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Danh sách phiếu xuất kho -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i>Danh sách phiếu xuất kho</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($history)) ?> phiếu</span>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm" style="color: #15803d; border-color: #15803d;" onclick="exportPhieuXuatExcel()">
                <i class="bi bi-file-earmark-excel me-1"></i>Xuất Excel
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 small" id="phieuXuatTable">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 145px;">Mã phiếu xuất</th>
                            <th style="width: 135px;">Ngày lập</th>
                            <th>Kho xuất</th>
                            <th>Loại xuất / Chứng từ</th>
                            <th>Người lập</th>
                            <th class="text-center" style="width: 85px;">Số dòng</th>
                            <th class="text-end" style="width: 120px;">Tổng SL</th>
                            <th class="text-center" style="width: 145px;">Trạng thái</th>
                            <th class="text-end" style="width: 100px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có phiếu xuất kho phù hợp điều kiện tra cứu.</td></tr>
                        <?php else: foreach ($history as $item):
                            [$stLabel, $stBadge] = $resolveStatus($item);
                            $loaiText = $loaiXuatList[$item['loaiXuat'] ?? ''] ?? ($item['loaiXuat'] ?? '');
                        ?>
                            <tr>
                                <td>
                                    <a href="?route=phieu-xuat/detail&id=<?= urlencode($item['maPhieuXuat']) ?>" class="fw-semibold text-primary text-decoration-none">
                                        <?= $e($item['maPhieuXuat']) ?>
                                    </a>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime((string) $item['ngayLap'])) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= $e($item['tenKho']) ?></div>
                                    <small class="text-muted"><?= $e($item['maKho']) ?></small>
                                </td>
                                <td>
                                    <div><?= $e($loaiText) ?></div>
                                    <?php if (!empty($item['maChungTuThamChieu'])): ?>
                                        <small class="text-muted"><?= $e($item['maChungTuThamChieu']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $e($item['tenNhanVienLap'] ?? $item['maNhanVienLap']) ?></td>
                                <td class="text-center"><span class="badge rounded-pill bg-light text-dark border"><?= (int) ($item['soDong'] ?? 0) ?></span></td>
                                <td class="text-end fw-semibold"><?= $e(formatSoLuong($item['tongSoLuong'] ?? 0)) ?></td>
                                <td class="text-center"><span class="badge <?= $stBadge ?>"><?= $e($stLabel) ?></span></td>
                                <td class="text-end text-nowrap">
                                    <a href="?route=phieu-xuat/detail&id=<?= urlencode($item['maPhieuXuat']) ?>" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-eye me-1"></i>Xem
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php \App\Helpers\PaginationHelper::render($pagination ?? []); ?>
        </div>
    </div>
</div>

<script>
function exportPhieuXuatExcel() {
    const u = new URL(window.location.href);
    u.searchParams.set('export', '1');
    u.searchParams.delete('page');
    window.location.href = u.toString();
}
</script>
