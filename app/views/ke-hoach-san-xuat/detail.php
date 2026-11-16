<?php
$plan = $plan ?? [];
$items = $plan['items'] ?? [];

$tongSL = 0.0;
$tongDaGiao = 0.0;
foreach ($items as $it) {
    $tongSL += (float)($it['soLuongSanXuat'] ?? 0);
    $tongDaGiao += (float)($it['soLuongDaGiaoLenh'] ?? 0);
}
$tongConLai = max(0.0, $tongSL - $tongDaGiao);
$tienDo = ($tongSL > 0) ? round(($tongDaGiao / $tongSL) * 100, 1) : 0.0;
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: 85vh;">
    <!-- ====================================================================
         1. TIÊU ĐỀ & ĐIỀU HƯỚNG
         ==================================================================== -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none text-muted">Kế hoạch sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($plan['maKeHoach'] ?? '') ?></li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0" style="color: #1e3a8a;">
                <i class="bi bi-calendar2-check me-2"></i>Kế hoạch sản xuất: <?= htmlspecialchars($plan['maKeHoach'] ?? '') ?>
            </h4>
        </div>
        <div class="d-flex gap-2">
            <a href="?route=ke-hoach-san-xuat/index" class="btn btn-outline-secondary btn-sm px-3">
                <i class="bi bi-arrow-left me-1"></i>Danh sách
            </a>
            <?php if (($plan['trangThai'] ?? '') === 'DA_DUYET' && $tongConLai > 0): ?>
                <a href="?route=lenh-san-xuat/create&maKeHoach=<?= urlencode($plan['maKeHoach']) ?>" class="btn btn-primary btn-sm px-3" style="background-color: #1e3a8a; border-color: #1e3a8a;">
                    <i class="bi bi-gear-wide-connected me-1"></i>Tạo lệnh sản xuất
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ====================================================================
         2. KPI CARDS TIẾN ĐỘ THỰC HIỆN
         ==================================================================== -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3 bg-white">
                <span class="text-muted small">Tổng sản lượng kế hoạch</span>
                <h3 class="fw-bold text-dark mt-1 mb-0"><?= formatSo($tongSL) ?></h3>
                <span class="text-muted small mt-1">đơn vị thành phẩm</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3 bg-white">
                <span class="text-muted small">Đã giao lệnh sản xuất</span>
                <h3 class="fw-bold text-success mt-1 mb-0"><?= formatSo($tongDaGiao) ?></h3>
                <span class="text-muted small mt-1">đã phát lệnh</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3 bg-white">
                <span class="text-muted small">Hạn mức còn lại</span>
                <h3 class="fw-bold <?= $tongConLai > 0 ? 'text-primary' : 'text-muted' ?> mt-1 mb-0"><?= formatSo($tongConLai) ?></h3>
                <span class="text-muted small mt-1">chưa giao lệnh</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3 bg-white">
                <span class="text-muted small">Tiến độ giao lệnh</span>
                <h3 class="fw-bold text-info mt-1 mb-0"><?= $tienDo ?>%</h3>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: <?= min(100, $tienDo) ?>%;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- CỘT TRÁI: THÔNG TIN KẾ HOẠCH -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-info-square text-primary me-2"></i>Thông tin kế hoạch
                    </h6>
                </div>
                <div class="card-body p-3">
                    <table class="table table-sm table-borderless mb-0" style="font-size: 13px;">
                        <tr>
                            <td class="text-muted" style="width: 140px;">Mã KHSX:</td>
                            <td><strong class="text-primary"><?= htmlspecialchars($plan['maKeHoach'] ?? '') ?></strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Xưởng sản xuất:</td>
                            <td><span class="fw-medium text-dark"><?= htmlspecialchars($plan['tenXuong'] ?? '') ?></span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Vị trí xưởng:</td>
                            <td class="text-muted"><?= htmlspecialchars($plan['viTriXuong'] ?? '—') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Người lập:</td>
                            <td><?= htmlspecialchars($plan['tenNhanVienLap'] ?? $plan['maNhanVienLap'] ?? '—') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Ngày lập:</td>
                            <td><?= !empty($plan['ngayLap']) ? date('d/m/Y H:i', strtotime($plan['ngayLap'])) : '—' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Ngày bắt đầu:</td>
                            <td><?= !empty($plan['ngayBatDau']) ? date('d/m/Y', strtotime($plan['ngayBatDau'])) : '—' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Ngày hoàn thành:</td>
                            <td><?= !empty($plan['ngayHoanThanh']) ? date('d/m/Y', strtotime($plan['ngayHoanThanh'])) : '—' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Trạng thái:</td>
                            <td>
                                <?php if (($plan['trangThai'] ?? '') === 'DA_DUYET'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                                        <i class="bi bi-check-circle me-1"></i>ĐÃ DUYỆT
                                    </span>
                                <?php elseif (($plan['trangThai'] ?? '') === 'CHO_DUYET'): ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning px-2 py-1">
                                        <i class="bi bi-hourglass-split me-1"></i>CHỜ DUYỆT
                                    </span>
                                <?php elseif (($plan['trangThai'] ?? '') === 'TU_CHOI'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1">
                                        <i class="bi bi-x-circle me-1"></i>TỪ CHỐI
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                        <?= htmlspecialchars($plan['trangThai'] ?? '') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Ghi chú:</td>
                            <td class="text-dark"><?= nl2br(htmlspecialchars($plan['ghiChu'] ?? '—')) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI: CHI TIẾT THÀNH PHẨM SẢN XUẤT -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-list-check text-success me-2"></i>Chi tiết các mặt hàng thành phẩm cần sản xuất
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th style="width: 40px;" class="text-center">#</th>
                                    <th style="width: 110px;">Mã SKU</th>
                                    <th>Tên Thành Phẩm</th>
                                    <th style="width: 80px;" class="text-center">ĐVT</th>
                                    <th style="width: 130px;" class="text-end">Số Lượng KH</th>
                                    <th style="width: 130px;" class="text-end">Đã Giao Lệnh</th>
                                    <th style="width: 130px;" class="text-end">Còn Lại</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $idx => $it): ?>
                                    <?php
                                        $itConLai = (float)($it['soLuongConLai'] ?? 0);
                                        $itKH = (float)($it['soLuongSanXuat'] ?? 0);
                                        $itDaGiao = (float)($it['soLuongDaGiaoLenh'] ?? 0);
                                    ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                        <td>
                                            <a href="?route=products/show&maSKU=<?= urlencode($it['maSKU']) ?>" class="fw-bold text-decoration-none text-primary">
                                                <?= htmlspecialchars($it['maSKU']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-dark"><?= htmlspecialchars($it['tenHang']) ?></div>
                                            <?php if (!empty($it['quyCachDongGoi'])): ?>
                                                <div class="text-muted small"><?= htmlspecialchars($it['quyCachDongGoi']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($it['donViTinh']) ?></span>
                                        </td>
                                        <td class="text-end fw-bold text-dark">
                                            <?= formatSo($itKH) ?>
                                        </td>
                                        <td class="text-end text-muted">
                                            <?= formatSo($itDaGiao) ?>
                                        </td>
                                        <td class="text-end fw-bold <?= $itConLai > 0 ? 'text-primary' : 'text-muted' ?>">
                                            <?= formatSo($itConLai) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end fw-bold">Tổng cộng:</th>
                                    <th class="text-end fw-bold text-dark"><?= formatSo($tongSL) ?></th>
                                    <th class="text-end fw-bold text-muted"><?= formatSo($tongDaGiao) ?></th>
                                    <th class="text-end fw-bold text-primary"><?= formatSo($tongConLai) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

