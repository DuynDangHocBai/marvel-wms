<?php
/**
 * View: Danh sách đề nghị mua nguyên vật liệu (Chuẩn KiotViet / ERP)
 * @var array $proposals Danh sách đề nghị mua
 * @var array $filters Bộ lọc tìm kiếm
 * @var array $approvedPlans Danh mục kế hoạch đã duyệt
 * @var bool $canCreate Quyền tạo mới
 */
?>

<div class="p-3" style="background-color: #f8f9fa;">
    <!-- HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 11px;">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item active">Đề nghị mua NVL</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Đề nghị mua nguyên vật liệu sản xuất</h4>
            <div class="text-muted small" style="font-size: 12px;">Theo dõi và lập đề nghị mua nguyên vật liệu bổ sung dựa trên định mức BOM, tồn kho khả dụng</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canCreate): ?>
                <a href="?route=de-nghi-mua/create" class="btn btn-success btn-sm">
                    <i class="bi bi-cart-plus me-1"></i> + Lập đề nghị mua mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- CARD 1: ĐIỀU KIỆN TRA CỨU -->
    <div class="card shadow-sm mb-3 border-0">
        <div class="card-header bg-white py-2 border-bottom d-flex align-items-center justify-content-between">
            <strong class="text-dark" style="font-size: 13px;"><i class="bi bi-funnel text-primary me-1"></i> Điều kiện tra cứu</strong>
        </div>
        <div class="card-body py-2">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="de-nghi-mua/index">

                <div class="col-md-4">
                    <label class="form-label" style="font-size: 11.5px; margin-bottom: 2px;">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã đề nghị, lý do, người lập..." value="<?= htmlspecialchars($filters['keyword']) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label" style="font-size: 11.5px; margin-bottom: 2px;">Kế hoạch sản xuất</label>
                    <select name="maKeHoach" class="form-select form-select-sm">
                        <option value="">-- Tất cả kế hoạch --</option>
                        <?php foreach ($approvedPlans as $p): ?>
                            <option value="<?= htmlspecialchars($p['maKeHoach']) ?>" <?= $filters['maKeHoach'] === $p['maKeHoach'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['maKeHoach']) ?> (<?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label" style="font-size: 11.5px; margin-bottom: 2px;">Trạng thái phê duyệt</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_DUYET" <?= $filters['trangThai'] === 'CHO_DUYET' ? 'selected' : '' ?>>Chờ phê duyệt</option>
                        <option value="DA_DUYET" <?= $filters['trangThai'] === 'DA_DUYET' ? 'selected' : '' ?>>Đã phê duyệt</option>
                        <option value="TU_CHOI" <?= $filters['trangThai'] === 'TU_CHOI' ? 'selected' : '' ?>>Từ chối / Đã hủy</option>
                        <option value="DANG_MUA" <?= $filters['trangThai'] === 'DANG_MUA' ? 'selected' : '' ?>>Đang mua hàng</option>
                        <option value="HOAN_THANH" <?= $filters['trangThai'] === 'HOAN_THANH' ? 'selected' : '' ?>>Hoàn thành</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search"></i> Lọc</button>
                    <a href="?route=de-nghi-mua/index" class="btn btn-secondary btn-sm" title="Đặt lại"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- CARD 2: KẾT QUẢ TRA CỨU -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-2 border-bottom d-flex align-items-center justify-content-between">
            <div>
                <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-table text-primary me-1"></i> Danh sách đề nghị mua NVL</strong>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-2" style="font-size: 11px;"><?= (int)($pagination['totalRecords'] ?? count($proposals)) ?> đề nghị</span>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-outline-success btn-sm" onclick="alert('Xuất báo cáo Excel')">
                    <i class="bi bi-file-earmark-excel"></i> Xuất Excel
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 12.5px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 140px;">Mã đề nghị</th>
                            <th>Kế hoạch liên quan</th>
                            <th style="width: 120px;">Ngày lập</th>
                            <th style="width: 110px;">Ngày cần hàng</th>
                            <th class="text-center" style="width: 80px;">Số NVL</th>
                            <th class="text-end" style="width: 120px;">Tổng SL mua</th>
                            <th class="text-end" style="width: 130px;">Tổng tiền dự kiến</th>
                            <th>Người lập</th>
                            <th class="text-center" style="width: 120px;">Trạng thái</th>
                            <th class="text-center" style="width: 90px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($proposals)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary"></i>
                                    Chưa có đề nghị mua nguyên vật liệu nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($proposals as $p): ?>
                                <tr>
                                    <td><strong class="text-primary font-monospace"><?= htmlspecialchars($p['maDeNghi']) ?></strong></td>
                                    <td>
                                        <?php if (!empty($p['maKeHoach'])): ?>
                                            <span class="fw-bold"><?= htmlspecialchars($p['maKeHoach']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted font-italic">Ngoài kế hoạch</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($p['ngayLap'])) ?></td>
                                    <td><?= !empty($p['ngayCanHang']) ? date('d/m/Y', strtotime($p['ngayCanHang'])) : '-' ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border"><?= (int)$p['soMatHang'] ?> NVL</span>
                                    </td>
                                    <td class="text-end fw-semibold"><?= formatSo($p['tongSoLuongMua']) ?></td>
                                    <td class="text-end fw-bold text-dark">
                                        <?= formatSo($p['tongTienDuKien'], true) ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['tenNhanVienLap'] ?? 'Lập kế hoạch') ?></td>
                                    <td class="text-center">
                                        <?php if ($p['trangThai'] === 'CHO_DUYET'): ?>
                                            <span class="badge badge-pending">Chờ phê duyệt</span>
                                        <?php elseif ($p['trangThai'] === 'DA_DUYET'): ?>
                                            <span class="badge badge-passed">Đã duyệt</span>
                                        <?php elseif ($p['trangThai'] === 'TU_CHOI'): ?>
                                            <span class="badge badge-failed">Từ chối</span>
                                        <?php elseif ($p['trangThai'] === 'DA_HUY'): ?>
                                            <span class="badge badge-draft">Đã hủy</span>
                                        <?php elseif ($p['trangThai'] === 'DANG_MUA'): ?>
                                            <span class="badge badge-ongoing">Đang mua</span>
                                        <?php else: ?>
                                            <span class="badge badge-completed"><?= htmlspecialchars($p['trangThai']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=de-nghi-mua/detail&id=<?= urlencode($p['maDeNghi']) ?>" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11.5px;">
                                            <i class="bi bi-eye"></i> Xem
                                        </a>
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
