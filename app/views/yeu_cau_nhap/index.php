<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$resolveStatus = static function (array $item): array {
    $st = (string) ($item['trangThai'] ?? '');
    $qc = (string) ($item['ketQuaQC'] ?? '');
    if ($st === 'DA_NHAP') return ['Hoàn thành', 'bg-success'];
    if ($st === 'HUY') return ['Đã hủy', 'bg-secondary'];
    if ($qc === 'KHONG_DAT') return ['Không đạt QC', 'bg-danger'];
    if ($st === 'DA_DIEU_PHOI') return ['Đã điều phối', 'bg-info text-dark'];
    if ($qc === 'DAT') return ['Chờ điều phối', 'bg-primary'];
    return ['Chờ kiểm định QC', 'bg-warning text-dark'];
};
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
                    <li class="breadcrumb-item active" aria-current="page">Phiếu nhập kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phiếu nhập kho</h4>
            <small class="text-muted">Tra cứu, lập phiếu nhập kho, kiểm định chất lượng và cập nhật tồn kho</small>
        </div>
        <?php if (!empty($canCreate)): ?>
            <a href="?route=yeu-cau-nhap/create" class="btn btn-success btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Lập phiếu nhập kho
            </a>
        <?php endif; ?>
    </div>

    <!-- Điều kiện tra cứu -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i>Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end" id="searchForm" novalidate>
                <input type="hidden" name="route" value="yeu-cau-nhap/index">
                <input type="hidden" name="search" value="1">

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mã phiếu nhập</label>
                    <input type="text" name="maDon" maxlength="30" class="form-control form-control-sm"
                           placeholder="VD: PNK-2612-0001" value="<?= $e($filters['maDon'] ?? '') ?>">
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho nhập</label>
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
                    <label class="form-label small fw-semibold text-secondary mb-1">Người lập</label>
                    <select name="nguoiYeuCau" class="form-select form-select-sm">
                        <option value="">-- Tất cả --</option>
                        <?php foreach ($requesters as $rq): ?>
                            <option value="<?= $e($rq['maNhanVien']) ?>" <?= ($filters['nguoiYeuCau'] ?? '') === $rq['maNhanVien'] ? 'selected' : '' ?>>
                                <?= $e($rq['hoTen']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng thời gian lập phiếu</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" id="tuNgay" class="form-control form-control-sm" value="<?= $e($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" id="denNgay" class="form-control form-control-sm" value="<?= $e($filters['denNgay'] ?? '') ?>" title="Đến ngày">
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
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;" title="Lọc">
                        <i class="bi bi-search me-1"></i>Lọc
                    </button>
                    <a href="?route=yeu-cau-nhap/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
            <div id="dateError" class="text-danger small mt-2 d-none">
                <i class="bi bi-exclamation-circle me-1"></i> Ngày bắt đầu không được lớn hơn ngày kết thúc.
            </div>
        </div>
    </div>

    <!-- Danh sách phiếu nhập kho -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i>Danh sách phiếu nhập kho</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($items)) ?> phiếu</span>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm" style="color: #15803d; border-color: #15803d;" onclick="exportPhieuNhapExcel()">
                <i class="bi bi-file-earmark-excel me-1"></i>Xuất Excel
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 small" id="phieuNhapTable">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 145px;">Mã phiếu nhập</th>
                            <th style="width: 135px;">Ngày lập</th>
                            <th>Kho nhập</th>
                            <th>Nguồn nhập / NCC</th>
                            <th>Người lập</th>
                            <th class="text-center" style="width: 85px;">Số dòng</th>
                            <th class="text-end" style="width: 120px;">Tổng SL</th>
                            <th class="text-center" style="width: 145px;">Trạng thái</th>
                            <th class="text-end" style="width: 100px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    Không có phiếu nhập kho phù hợp điều kiện tra cứu.
                                </td>
                            </tr>
                        <?php else: foreach ($items as $item):
                            [$stLabel, $stBadge] = $resolveStatus($item);
                        ?>
                            <tr>
                                <td>
                                    <a href="?route=yeu-cau-nhap/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="fw-semibold text-primary text-decoration-none">
                                        <?= $e($item['maPhieuNhap']) ?>
                                    </a>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime((string) $item['ngayLap'])) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= $e($item['tenKho']) ?></div>
                                    <small class="text-muted"><?= $e($item['maKho']) ?></small>
                                </td>
                                <td><?= $e($item['tenNCC'] ?: ($item['maDonMua'] ?: '—')) ?></td>
                                <td><?= $e($item['tenNguoiYeuCau'] ?? $item['maNhanVienLap']) ?></td>
                                <td class="text-center"><span class="badge rounded-pill bg-light text-dark border"><?= (int) $item['soDongHang'] ?></span></td>
                                <td class="text-end fw-semibold"><?= $e(formatSoLuong($item['tongSoLuong'])) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $stBadge ?>"><?= $e($stLabel) ?></span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="?route=yeu-cau-nhap/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-outline-secondary btn-sm">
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
document.getElementById('searchForm').addEventListener('submit', function (e) {
    const tu = document.getElementById('tuNgay').value;
    const den = document.getElementById('denNgay').value;
    const err = document.getElementById('dateError');
    if (tu && den && tu > den) {
        e.preventDefault();
        err.classList.remove('d-none');
    } else {
        err.classList.add('d-none');
    }
});

function exportPhieuNhapExcel() {
    const u = new URL(window.location.href);
    u.searchParams.set('export', '1');
    u.searchParams.delete('page');
    window.location.href = u.toString();
}
</script>
