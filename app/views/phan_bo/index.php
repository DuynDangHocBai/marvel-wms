<?php
/**
 * View: Danh sách phân bổ số lượng (Chuẩn KiotViet tối giản)
 * @var array $filters Bộ lọc hiện tại
 * @var array $items Danh sách hợp nhất (Chờ phân bổ & Hoàn thành)
 * @var array $pagination Metadata phân trang
 * @var array $warehouses Danh mục kho
 * @var bool $canCreate Quyền lập phiếu mới
 */
$keyword   = $filters['keyword'] ?? '';
$maKho     = $filters['maKho'] ?? '';
$trangThai = $filters['trangThai'] ?? '';
$tuNgay    = $filters['tuNgay'] ?? '';
$denNgay   = $filters['denNgay'] ?? '';
$exportQuery = http_build_query(array_filter(array_merge(['route' => 'phan-bo/index', 'export' => '1'], $filters), static fn($v) => $v !== ''));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Phân bổ số lượng</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Phân bổ số lượng</h1>
        </div>
        <div class="d-flex gap-2">
            <?php if (!empty($canCreate)): ?>
                <a href="?route=phan-bo/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Lập phiếu phân bổ mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="phan-bo/index">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           placeholder="VD: PB-2612-0001, LSX-2612-0001..."
                           value="<?= htmlspecialchars($keyword) ?>">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho nguồn</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= $maKho === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($wh['maKho']) ?> - <?= htmlspecialchars($wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_PHAN_BO" <?= $trangThai === 'CHO_PHAN_BO' ? 'selected' : '' ?>>Chờ phân bổ</option>
                        <option value="HOAN_THANH" <?= $trangThai === 'HOAN_THANH' ? 'selected' : '' ?>>Hoàn thành</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-5">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng thời gian</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($tuNgay) ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($denNgay) ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i> Lọc
                    </button>
                    <a href="?route=phan-bo/index" class="btn btn-outline-secondary btn-sm" title="Làm mới bộ lọc">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i> Danh sách phân bổ số lượng</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2">
                    <?= (int)($pagination['totalRecords'] ?? count($items ?? [])) ?> bản ghi
                </span>
            </div>
            <a href="?<?= htmlspecialchars($exportQuery) ?>" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 150px;">Mã phiếu</th>
                            <th style="width: 140px;">Lệnh sản xuất</th>
                            <th>Kho nguồn / Phân xưởng</th>
                            <th style="width: 140px;">Thời gian</th>
                            <th class="text-center" style="width: 110px;">Số dòng / NVL</th>
                            <th class="text-end" style="width: 130px;">Tổng SL</th>
                            <th>Người thực hiện</th>
                            <th class="text-center" style="width: 130px;">Trạng thái</th>
                            <th class="text-center" style="width: 140px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    Không tìm thấy bản ghi phân bổ nào phù hợp.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <?php $isPending = ($item['trangThai'] ?? '') === 'CHO_PHAN_BO'; ?>
                                <tr>
                                    <td>
                                        <?php if ($isPending): ?>
                                            <span class="text-muted fst-italic">Chờ lập phiếu</span>
                                        <?php else: ?>
                                            <strong class="text-primary"><?= htmlspecialchars($item['maChungTu']) ?></strong>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?route=lenh-san-xuat/detail&id=<?= urlencode($item['maLenhSX']) ?>" class="fw-bold text-decoration-none">
                                            <?= htmlspecialchars($item['maLenhSX']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($isPending): ?>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($item['maKeHoach'] ?? '') ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($item['tenXuong'] ?? '') ?></small>
                                        <?php else: ?>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($item['tenKhoNguon']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($item['maKhoNguon']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?= !empty($item['ngayThamChieu']) ? date('d/m/Y H:i', strtotime($item['ngayThamChieu'])) : '—' ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border">
                                            <?= (int)($item['soDong'] ?? 0) ?> <?= $isPending ? 'NVL' : 'vị trí' ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold <?= $isPending ? 'text-danger' : 'text-success' ?>">
                                        <?= formatSo($item['tongSoLuong'] ?? 0) ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['tenNhanVien'] ?? '—') ?></td>
                                    <td class="text-center">
                                        <?php if ($isPending): ?>
                                            <span class="badge bg-warning text-dark">Chờ phân bổ</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Hoàn thành</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($isPending): ?>
                                            <?php if (!empty($canCreate)): ?>
                                                <a href="?route=phan-bo/create&lenh=<?= urlencode($item['maLenhSX']) ?>" class="btn btn-success btn-sm py-1 px-2">
                                                    <i class="bi bi-pie-chart me-1"></i> Phân bổ ngay
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">Chỉ đọc</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="?route=phan-bo/detail&id=<?= urlencode($item['maChungTu']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
                                                <i class="bi bi-eye me-1"></i> Xem
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php \App\Helpers\PaginationHelper::render($pagination ?? []); ?>
        </div>
    </div>
</div>
