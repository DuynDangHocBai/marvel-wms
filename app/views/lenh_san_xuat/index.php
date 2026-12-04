<?php
/**
 * View: Danh sách lệnh sản xuất (Chuẩn KiotViet ERP)
 * @var array $orders Danh sách lệnh sản xuất
 * @var array $filters Bộ lọc
 * @var array $xuongList Danh sách xưởng
 * @var bool $canCreate Quyền tạo lệnh
 */

$orders = $orders ?? [];
$filters = $filters ?? [];
$xuongList = $xuongList ?? [];
$canCreate = $canCreate ?? false;

$tongLenh = (int)($pagination['totalRecords'] ?? count($orders));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- 1. HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 11px;">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lệnh sản xuất</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lệnh sản xuất</h4>
            <div class="text-muted small" style="font-size: 12px;">Quản lý việc phát hành lệnh sản xuất bánh kẹo theo định mức BOM và giám sát tiến độ cấp phát NVL</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canCreate): ?>
                <a href="?route=lenh-san-xuat/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> + Tạo lệnh sản xuất
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm mb-3 border-0">
        <div class="card-header bg-white py-2 border-bottom d-flex align-items-center justify-content-between">
            <strong class="text-dark" style="font-size: 13px;"><i class="bi bi-funnel text-primary me-1"></i> Điều kiện tra cứu</strong>
        </div>
        <div class="card-body py-2">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="lenh-san-xuat/index">

                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã lệnh, mã KHSX, sản phẩm..." value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Xưởng sản xuất</label>
                    <select name="maXuong" class="form-select form-select-sm">
                        <option value="">-- Tất cả xưởng --</option>
                        <?php foreach ($xuongList as $x): ?>
                            <option value="<?= htmlspecialchars($x['maXuong']) ?>" <?= ($filters['maXuong'] ?? '') === $x['maXuong'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($x['maXuong'] . ' - ' . $x['tenXuong']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Trạng thái lệnh</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_PHAT" <?= ($filters['trangThai'] ?? '') === 'CHO_PHAT' ? 'selected' : '' ?>>Bản nháp / Chờ phát</option>
                        <option value="DA_PHAT" <?= ($filters['trangThai'] ?? '') === 'DA_PHAT' ? 'selected' : '' ?>>Đã phát lệnh (Đang giữ chỗ)</option>
                        <option value="DANG_PHAN_BO" <?= ($filters['trangThai'] ?? '') === 'DANG_PHAN_BO' ? 'selected' : '' ?>>Đang phân bổ NVL</option>
                        <option value="DANG_SAN_XUAT" <?= ($filters['trangThai'] ?? '') === 'DANG_SAN_XUAT' ? 'selected' : '' ?>>Đang sản xuất</option>
                        <option value="HOAN_THANH" <?= ($filters['trangThai'] ?? '') === 'HOAN_THANH' ? 'selected' : '' ?>>Hoàn thành</option>
                        <option value="HUY" <?= ($filters['trangThai'] ?? '') === 'HUY' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search"></i> Lọc</button>
                    <a href="?route=lenh-san-xuat/index" class="btn btn-secondary btn-sm" title="Đặt lại"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. DANH SÁCH LỆNH SẢN XUẤT -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-2 border-bottom d-flex align-items-center justify-content-between">
            <div>
                <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-table text-primary me-1"></i> Danh sách lệnh sản xuất</strong>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-2" style="font-size: 11px;"><?= $tongLenh ?> lệnh</span>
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
                            <th style="width: 140px;">Mã lệnh SX</th>
                            <th style="width: 130px;">Kế hoạch</th>
                            <th>Xưởng tiếp nhận</th>
                            <th>Thời gian SX</th>
                            <th class="text-end" style="width: 130px;">Số lượng giao</th>
                            <th class="text-center" style="width: 140px;">Trạng thái</th>
                            <th style="width: 200px;">Tiến độ cấp NVL</th>
                            <th class="text-center" style="width: 90px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary"></i>
                                    Không tìm thấy lệnh sản xuất nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $ord): ?>
                                <?php
                                $pct = (float)$ord['phanTramTienDo'];
                                $badgeClass = 'bg-secondary';
                                $badgeText = $ord['trangThai'];
                                switch ($ord['trangThai']) {
                                    case 'CHO_PHAT':
                                        $badgeClass = 'bg-light text-dark border';
                                        $badgeText = 'Bản nháp';
                                        break;
                                    case 'DA_PHAT':
                                        $badgeClass = 'bg-warning text-dark';
                                        $badgeText = 'Đã phát lệnh';
                                        break;
                                    case 'DANG_PHAN_BO':
                                        $badgeClass = 'bg-info text-dark';
                                        $badgeText = 'Đang phân bổ';
                                        break;
                                    case 'DANG_SAN_XUAT':
                                        $badgeClass = 'bg-primary';
                                        $badgeText = 'Đang sản xuất';
                                        break;
                                    case 'HOAN_THANH':
                                        $badgeClass = 'bg-success';
                                        $badgeText = 'Hoàn thành';
                                        break;
                                    case 'HUY':
                                        $badgeClass = 'bg-danger';
                                        $badgeText = 'Đã hủy';
                                        break;
                                }
                                ?>
                                <tr>
                                    <td>
                                        <a href="?route=lenh-san-xuat/detail&id=<?= urlencode($ord['maLenhSX']) ?>" class="fw-bold text-primary font-monospace text-decoration-none">
                                            <?= htmlspecialchars($ord['maLenhSX']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($ord['maKeHoach']) ?></span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($ord['tenXuong'] ?? '') ?></span>
                                        <small class="text-muted d-block"><?= htmlspecialchars($ord['maXuong']) ?></small>
                                    </td>
                                    <td>
                                        <div class="small"><?= htmlspecialchars(date('d/m/Y', strtotime($ord['ngayBatDau']))) ?></div>
                                        <small class="text-muted">đến <?= htmlspecialchars(date('d/m/Y', strtotime($ord['ngayHoanThanh']))) ?></small>
                                    </td>
                                    <td class="text-end fw-bold">
                                        <?= formatSoLuong($ord['tongSoLuongGiao']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($badgeText) ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                                            <span class="fw-bold"><?= $pct ?>%</span>
                                            <span class="text-muted"><?= formatSoLuong($ord['tongNVLDaPhanBo']) ?> / <?= formatSoLuong($ord['tongNVLCanCap']) ?></span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width: <?= min(100, $pct) ?>%;"></div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=lenh-san-xuat/detail&id=<?= urlencode($ord['maLenhSX']) ?>" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11.5px;">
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
