<?php
use App\Helpers\PaginationHelper;

$exportUrl = '?route=tien-do-ke-hoach/index&export=1' . (!empty($filterQuery) ? '&' . $filterQuery : '');
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tra cứu tiến độ kế hoạch sản xuất</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Tra cứu tiến độ kế hoạch sản xuất</h1>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="tien-do-ke-hoach/index">
                <input type="hidden" name="search" value="1">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mã kế hoạch</label>
                    <input type="text" name="maKeHoach" class="form-control form-control-sm"
                           placeholder="VD: KHSX-2612-0001"
                           value="<?= htmlspecialchars($filters['maKeHoach'] ?? '') ?>">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Xưởng sản xuất</label>
                    <select name="maXuong" class="form-select form-select-sm">
                        <option value="">-- Tất cả xưởng --</option>
                        <?php foreach (($workshops ?? []) as $ws): ?>
                            <option value="<?= htmlspecialchars($ws['maXuong']) ?>" <?= (($filters['maXuong'] ?? '') === $ws['maXuong']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ws['tenXuong']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Thời gian (Từ ngày – Đến ngày)</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="MOI_TAO" <?= (($filters['trangThai'] ?? '') === 'MOI_TAO') ? 'selected' : '' ?>>Mới tạo</option>
                        <option value="DANG_THUC_HIEN" <?= (($filters['trangThai'] ?? '') === 'DANG_THUC_HIEN') ? 'selected' : '' ?>>Đang thực hiện</option>
                        <option value="HOAN_THANH" <?= (($filters['trangThai'] ?? '') === 'HOAN_THANH') ? 'selected' : '' ?>>Hoàn thành</option>
                        <option value="TAM_DUNG_HUY" <?= (($filters['trangThai'] ?? '') === 'TAM_DUNG_HUY') ? 'selected' : '' ?>>Tạm dừng / Hủy</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i> Tìm kiếm
                    </button>
                    <a href="?route=tien-do-ke-hoach/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>

            <?php if (!empty($emptyFilterWarning)): ?>
                <div class="alert alert-warning py-2 px-3 mt-3 mb-0 small d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-exclamation-triangle me-1"></i> Vui lòng nhập hoặc chọn điều kiện tra cứu.</span>
                    <a href="?route=tien-do-ke-hoach/index&amp;all=1" class="btn btn-outline-dark btn-sm py-0 px-2">Xem tất cả</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i> Danh sách tiến độ kế hoạch sản xuất</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2">
                    <?= (int)($pagination['totalRecords'] ?? count($items ?? [])) ?> kế hoạch
                </span>
            </div>
            <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 150px;">Mã kế hoạch</th>
                            <th style="width: 190px;">Thời gian</th>
                            <th>Xưởng sản xuất</th>
                            <th class="text-end" style="width: 120px;">SL kế hoạch</th>
                            <th class="text-end" style="width: 130px;">SL đã thực hiện</th>
                            <th style="width: 180px;">Tỷ lệ tiến độ (%)</th>
                            <th class="text-center" style="width: 140px;">Trạng thái</th>
                            <th class="text-center" style="width: 100px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <?= !empty($emptyFilterWarning) ? 'Vui lòng nhập hoặc chọn điều kiện tra cứu.' : 'Không tìm thấy dữ liệu' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <?php
                                    $prog = $item['progress'];
                                    $st = $item['trangThaiTienDo'];
                                    $detailUrl = '?route=tien-do-ke-hoach/detail&id=' . urlencode($item['maKeHoach']) . (!empty($filterQuery) ? '&' . $filterQuery : '');
                                ?>
                                <tr>
                                    <td><strong class="text-primary"><?= htmlspecialchars($item['maKeHoach']) ?></strong></td>
                                    <td class="text-nowrap">
                                        <?= date('d/m/Y', strtotime($item['ngayBatDau'])) ?> – <?= date('d/m/Y', strtotime($item['ngayHoanThanh'])) ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['tenXuong']) ?></td>
                                    <td class="text-end fw-semibold"><?= formatSo($item['slKeHoach']) ?></td>
                                    <td class="text-end fw-semibold text-success"><?= formatSo($item['slDaThucHien']) ?></td>
                                    <td>
                                        <?php if ($prog['state'] === 'ZERO_PLAN'): ?>
                                            <span class="text-muted small">SL kế hoạch = 0</span>
                                        <?php elseif ($prog['state'] === 'NO_EXECUTION'): ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar bg-secondary" style="width: 0%;"></div>
                                                </div>
                                                <span class="small text-muted fw-semibold">0%</span>
                                            </div>
                                        <?php else: ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar <?= $prog['percent'] >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width: <?= (float)$prog['percent'] ?>%;"></div>
                                                </div>
                                                <span class="small fw-bold text-dark"><?= number_format((float)$prog['percent'], 1) ?>%</span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= htmlspecialchars($st['badge']) ?>"><?= htmlspecialchars($st['label']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= htmlspecialchars($detailUrl) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
                                            <i class="bi bi-eye me-1"></i> Xem
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php PaginationHelper::render($pagination ?? []); ?>
        </div>
    </div>
</div>
