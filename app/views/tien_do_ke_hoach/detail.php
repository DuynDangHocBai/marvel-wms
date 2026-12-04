<?php
$maKH = htmlspecialchars($plan['maKeHoach'] ?? '');
$prog = $plan['progress'] ?? ['state' => 'NO_EXECUTION', 'percent' => 0, 'message' => ''];
$st   = $plan['trangThaiTienDo'] ?? ['label' => '', 'badge' => 'bg-secondary'];
$backHref = $backUrl ?? '?route=tien-do-ke-hoach/index';
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($backHref) ?>" class="text-decoration-none">Tra cứu tiến độ kế hoạch sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maKH ?></li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Tiến độ kế hoạch sản xuất: <?= $maKH ?></h1>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= htmlspecialchars($st['badge']) ?> px-3 py-2"><?= htmlspecialchars($st['label']) ?></span>
            <a href="<?= htmlspecialchars($backHref) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin chung kế hoạch</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 170px;">Mã kế hoạch:</span>
                        <strong class="text-primary"><?= $maKH ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 170px;">Xưởng sản xuất:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($plan['tenXuong'] ?? '') ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 170px;">Người lập:</span>
                        <span><?= htmlspecialchars($plan['tenNguoiLap'] ?? '—') ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 170px;">Ngày bắt đầu:</span>
                        <span><?= !empty($plan['ngayBatDau']) ? date('d/m/Y', strtotime($plan['ngayBatDau'])) : '—' ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 170px;">Ngày hoàn thành dự kiến:</span>
                        <span><?= !empty($plan['ngayHoanThanh']) ? date('d/m/Y', strtotime($plan['ngayHoanThanh'])) : '—' ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 170px;">Trạng thái:</span>
                        <span class="badge <?= htmlspecialchars($st['badge']) ?>"><?= htmlspecialchars($st['label']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-graph-up-arrow me-1" style="color: #1d4ed8;"></i> Kết quả tính toán tiến độ sản xuất</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-4">
                    <div class="text-muted small">Tổng số lượng kế hoạch</div>
                    <div class="fs-5 fw-bold text-dark"><?= formatSo($plan['slKeHoach'] ?? 0) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tổng số lượng đã thực hiện</div>
                    <div class="fs-5 fw-bold text-success"><?= formatSo($plan['slDaThucHien'] ?? 0) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tỷ lệ tiến độ (%)</div>
                    <?php if ($prog['state'] === 'OK'): ?>
                        <div class="fs-5 fw-bold text-primary"><?= number_format((float)$prog['percent'], 2) ?>%</div>
                    <?php elseif ($prog['state'] === 'ZERO_PLAN'): ?>
                        <div class="fs-6 fw-semibold text-danger">N/A</div>
                    <?php else: ?>
                        <div class="fs-5 fw-bold text-secondary">0%</div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($prog['state'] === 'OK'): ?>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar <?= $prog['percent'] >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width: <?= (float)$prog['percent'] ?>%;"></div>
                </div>
            <?php else: ?>
                <div class="alert <?= $prog['state'] === 'ZERO_PLAN' ? 'alert-danger' : 'alert-warning' ?> py-2 px-3 mb-0 small">
                    <i class="bi bi-info-circle me-1"></i> <?= htmlspecialchars($prog['message']) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-list-check me-1"></i> Chi tiết tiến độ theo mặt hàng thành phẩm</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 120px;">Mã SKU</th>
                            <th>Tên thành phẩm</th>
                            <th>Xưởng</th>
                            <th class="text-center" style="width: 80px;">ĐVT</th>
                            <th class="text-end">SL kế hoạch</th>
                            <th class="text-end">SL đã phát lệnh</th>
                            <th class="text-end">SL đã thực hiện</th>
                            <th class="text-end" style="width: 140px;">Tiến độ (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($plan['items'])): ?>
                            <tr>
                                <td colspan="9" class="text-center py-3 text-muted">Kế hoạch chưa có dòng thành phẩm nào.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($plan['items'] as $idx => $it): ?>
                                <?php $ip = $it['progress']; ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($it['maSKU']) ?></code></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang']) ?></td>
                                    <td><?= htmlspecialchars($it['tenXuong'] ?? '—') ?></td>
                                    <td class="text-center"><?= htmlspecialchars($it['donViTinh'] ?? '') ?></td>
                                    <td class="text-end fw-semibold"><?= formatSo($it['slKeHoach']) ?></td>
                                    <td class="text-end"><?= formatSo($it['slDaGiaoLenh']) ?></td>
                                    <td class="text-end fw-bold text-success"><?= formatSo($it['slDaThucHien']) ?></td>
                                    <td class="text-end">
                                        <?php if ($ip['state'] === 'ZERO_PLAN'): ?>
                                            <span class="text-danger small">SL = 0</span>
                                        <?php elseif ($ip['state'] === 'NO_EXECUTION'): ?>
                                            <span class="text-muted">0%</span>
                                        <?php else: ?>
                                            <strong class="text-primary"><?= number_format((float)$ip['percent'], 2) ?>%</strong>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-gear-wide-connected me-1"></i> Danh sách lệnh sản xuất liên quan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 150px;">Mã Lệnh SX</th>
                            <th>Xưởng thực hiện</th>
                            <th>Thời gian</th>
                            <th class="text-end">SL giao lệnh</th>
                            <th class="text-center" style="width: 140px;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($plan['orders'])): ?>
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Chưa có lệnh sản xuất nào được phát hành từ kế hoạch này.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($plan['orders'] as $ord): ?>
                                <tr>
                                    <td><strong class="text-primary"><?= htmlspecialchars($ord['maLenhSX']) ?></strong></td>
                                    <td><?= htmlspecialchars($ord['tenXuong'] ?? $ord['maXuong']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($ord['ngayBatDau'])) ?> – <?= date('d/m/Y', strtotime($ord['ngayHoanThanh'])) ?></td>
                                    <td class="text-end fw-semibold"><?= formatSo($ord['soLuongLenh']) ?></td>
                                    <td class="text-center"><span class="badge bg-secondary"><?= htmlspecialchars($ord['trangThai']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
