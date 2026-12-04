<?php
$canCreate = $canCreate ?? false;
$plans = $plans ?? [];
$workshops = $workshops ?? [];
$filters = $filters ?? [];

$tongKeHoach = (int)($pagination['totalRecords'] ?? count($plans));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- 1. HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 11px;">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Kế hoạch sản xuất</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Kế hoạch sản xuất</h4>
            <div class="text-muted small" style="font-size: 12px;">Quản lý kế hoạch, theo dõi sản lượng và điều phối lệnh sản xuất</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canCreate): ?>
                <a href="?route=ke-hoach-san-xuat/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> + Lập kế hoạch mới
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
                <input type="hidden" name="route" value="ke-hoach-san-xuat/index">

                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã kế hoạch, tên xưởng, ghi chú..." value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Xưởng sản xuất</label>
                    <select name="maXuong" class="form-select form-select-sm">
                        <option value="">-- Tất cả xưởng --</option>
                        <?php foreach ($workshops as $ws): ?>
                            <option value="<?= htmlspecialchars($ws['maXuong']) ?>" <?= ($filters['maXuong'] ?? '') === $ws['maXuong'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ws['tenXuong']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Trạng thái phê duyệt</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_DUYET" <?= ($filters['trangThai'] ?? '') === 'CHO_DUYET' ? 'selected' : '' ?>>Chờ duyệt</option>
                        <option value="DA_DUYET" <?= ($filters['trangThai'] ?? '') === 'DA_DUYET' ? 'selected' : '' ?>>Đã duyệt</option>
                        <option value="TU_CHOI" <?= ($filters['trangThai'] ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>Từ chối</option>
                        <option value="DA_HUY" <?= ($filters['trangThai'] ?? '') === 'DA_HUY' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search"></i> Lọc</button>
                    <a href="?route=ke-hoach-san-xuat/index" class="btn btn-secondary btn-sm" title="Đặt lại"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. DANH SÁCH KẾ HOẠCH SẢN XUẤT -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-2 border-bottom d-flex align-items-center justify-content-between">
            <div>
                <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-table text-primary me-1"></i> Danh sách kế hoạch sản xuất</strong>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-2" style="font-size: 11px;"><?= $tongKeHoach ?> kế hoạch</span>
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
                            <th style="width: 130px;">Mã KHSX</th>
                            <th style="min-width: 180px;">Xưởng sản xuất</th>
                            <th class="text-center" style="width: 95px;">Mặt hàng</th>
                            <th class="text-end" style="width: 120px;">Tổng sản lượng</th>
                            <th class="text-end" style="width: 115px;">Đã giao lệnh</th>
                            <th class="text-end" style="width: 110px;">Còn lại</th>
                            <th style="width: 105px;">Ngày bắt đầu</th>
                            <th style="width: 115px;">Ngày hoàn thành</th>
                            <th class="text-center" style="width: 120px;">Trạng thái</th>
                            <th style="min-width: 150px;">Ghi chú</th>
                            <th class="text-center" style="width: 90px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($plans)): ?>
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary"></i>
                                    Không tìm thấy kế hoạch sản xuất nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($plans as $p): ?>
                                <?php
                                $conLai = (float)($p['tongConLai'] ?? 0);
                                $tongSL = (float)($p['tongSanXuat'] ?? 0);
                                $daGiao = (float)($p['tongDaGiao'] ?? 0);
                                $trangThai = $p['trangThai'] ?? '';
                                $maKeHoach = $p['maKeHoach'] ?? '';
                                $linkDetail = '?route=ke-hoach-san-xuat/detail&id=' . urlencode($maKeHoach);
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= htmlspecialchars($linkDetail) ?>" class="fw-bold text-primary font-monospace text-decoration-none">
                                            <?= htmlspecialchars($maKeHoach) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong'] ?? '—') ?></div>
                                        <small class="text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($p['tenNhanVienLap'] ?? $p['maNhanVienLap'] ?? '—') ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border"><?= number_format((int)($p['soMatHang'] ?? 0), 0, ',', '.') ?> SP</span>
                                    </td>
                                    <td class="text-end fw-semibold"><?= formatSoLuong($tongSL) ?></td>
                                    <td class="text-end text-muted"><?= formatSoLuong($daGiao) ?></td>
                                    <td class="text-end fw-bold <?= $conLai > 0 ? 'text-primary' : 'text-muted' ?>"><?= formatSoLuong($conLai) ?></td>
                                    <td><?= !empty($p['ngayBatDau']) ? date('d/m/Y', strtotime($p['ngayBatDau'])) : '—' ?></td>
                                    <td><?= !empty($p['ngayHoanThanh']) ? date('d/m/Y', strtotime($p['ngayHoanThanh'])) : '—' ?></td>
                                    <td class="text-center">
                                        <?php if ($trangThai === 'DA_DUYET'): ?>
                                            <span class="badge badge-passed">Đã duyệt</span>
                                        <?php elseif ($trangThai === 'CHO_DUYET'): ?>
                                            <span class="badge badge-pending">Chờ duyệt</span>
                                        <?php elseif ($trangThai === 'TU_CHOI'): ?>
                                            <span class="badge badge-failed">Từ chối</span>
                                        <?php elseif ($trangThai === 'DA_HUY'): ?>
                                            <span class="badge badge-draft">Đã hủy</span>
                                        <?php else: ?>
                                            <span class="badge badge-completed"><?= htmlspecialchars($trangThai ?: 'Không xác định') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="text-muted" style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($p['ghiChu'] ?? '') ?>">
                                            <?= htmlspecialchars($p['ghiChu'] ?: '—') ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= htmlspecialchars($linkDetail) ?>" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11.5px;">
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
