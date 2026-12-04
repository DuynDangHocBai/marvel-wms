<?php
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$allList = $allList ?? [];
$warehouses = $warehouses ?? [];
$keyword = $keyword ?? '';
$maKho = $maKho ?? '';
$trangThai = $trangThai ?? '';
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2 small">
            <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
            <li class="breadcrumb-item active" aria-current="page">Điều phối nhập kho</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="mb-0 fw-bold text-dark">Điều phối nhập kho</h4>
        <div class="d-flex gap-2">
            <?php if (\App\Core\Auth::can('de-nghi-dieu-phoi', 'index')): ?>
                <a href="?route=de-nghi-dieu-phoi/index" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-check me-1"></i>Đề nghị nhập kho &amp; điều phối
                </a>
            <?php endif; ?>
            <?php if (!empty($canCreate)): ?>
                <a href="?route=dieu-phoi/create" class="btn btn-success btn-sm">
                    <i class="bi bi-arrow-left-right me-1"></i>Lập lệnh điều phối mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bộ lọc Điều kiện tra cứu -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i>Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="dieu-phoi/index">

                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           placeholder="Mã phiếu, đơn mua, nhà cung cấp..." value="<?= $e($keyword) ?>">
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho tiếp nhận</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $e($wh['maKho']) ?>" <?= $maKho === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= $e($wh['tenKho']) ?> (<?= $e($wh['maKho']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái phiếu nhập</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_DIEU_PHOI" <?= $trangThai === 'CHO_DIEU_PHOI' ? 'selected' : '' ?>>Chờ điều phối</option>
                        <option value="DA_DIEU_PHOI" <?= $trangThai === 'DA_DIEU_PHOI' ? 'selected' : '' ?>>Đã điều phối</option>
                        <option value="DA_NHAP" <?= $trangThai === 'DA_NHAP' ? 'selected' : '' ?>>Hoàn thành</option>
                        <option value="HUY" <?= $trangThai === 'HUY' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i>Lọc
                    </button>
                    <a href="?route=dieu-phoi/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Danh sách điều phối nhập kho -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i>Danh sách điều phối nhập kho</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($allList)) ?> phiếu</span>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm" style="color: #15803d; border-color: #15803d;" onclick="exportDieuPhoiExcel()">
                <i class="bi bi-file-earmark-excel me-1"></i>Xuất Excel
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 small" id="dieuPhoiTable">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 150px;">Mã phiếu nhập</th>
                            <th>Kho tiếp nhận</th>
                            <th>Nguồn nhập / NCC</th>
                            <th style="width: 140px;">Ngày lập</th>
                            <th class="text-end" style="width: 130px;">Tổng số lượng</th>
                            <th style="width: 150px;">Lệnh điều phối</th>
                            <th class="text-center" style="width: 130px;">Trạng thái</th>
                            <th class="text-end" style="width: 190px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allList)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Không có phiếu nhập kho phù hợp điều kiện tra cứu.</td>
                            </tr>
                        <?php else: foreach ($allList as $item): ?>
                            <tr>
                                <td>
                                    <a href="?route=dieu-phoi/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="fw-semibold text-primary text-decoration-none">
                                        <?= $e($item['maPhieuNhap']) ?>
                                    </a>
                                    <?php if (!empty($item['maDonMua'])): ?>
                                        <div class="text-muted"><?= $e($item['maDonMua']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= $e($item['tenKho']) ?></div>
                                    <div class="text-muted"><?= $e($item['maKho']) ?></div>
                                </td>
                                <td><?= $e($item['tenNCC'] ?: 'Nhập từ sản xuất / đề nghị') ?></td>
                                <td><?= date('d/m/Y H:i', strtotime((string) $item['ngayLap'])) ?></td>
                                <td class="text-end fw-semibold"><?= $e(formatSoLuong($item['tongSoLuong'])) ?></td>
                                <td>
                                    <?php if (!empty($item['maLenhDieuPhoi'])): ?>
                                        <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode($item['maLenhDieuPhoi']) ?>" class="fw-semibold text-decoration-none">
                                            <?= $e($item['maLenhDieuPhoi']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($item['trangThai'] === 'DA_DIEU_PHOI'): ?>
                                        <span class="badge bg-info text-dark">Đã điều phối</span>
                                    <?php elseif ($item['trangThai'] === 'DA_NHAP'): ?>
                                        <span class="badge bg-success">Hoàn thành</span>
                                    <?php elseif ($item['trangThai'] === 'CHO_DIEU_PHOI'): ?>
                                        <span class="badge bg-warning text-dark">Chờ điều phối</span>
                                    <?php elseif ($item['trangThai'] === 'HUY'): ?>
                                        <span class="badge bg-secondary">Đã hủy</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= $e($item['trangThai']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if (!empty($canCreate) && $item['trangThai'] === 'CHO_DIEU_PHOI'): ?>
                                        <a href="?route=dieu-phoi/create&req_id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-success btn-sm">
                                            Điều phối
                                        </a>
                                    <?php endif; ?>
                                    <a href="?route=dieu-phoi/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-outline-secondary btn-sm">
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
function exportDieuPhoiExcel() {
    const u = new URL(window.location.href);
    u.searchParams.set('export', '1');
    u.searchParams.delete('page');
    window.location.href = u.toString();
}
</script>
