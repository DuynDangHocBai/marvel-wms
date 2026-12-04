<?php
use App\Repositories\GiaoDichKhoRepository;

$kpis = $kpis ?? [];
$recentMovements = $recentMovements ?? [];
$fefoLots = $alerts['fefoLots'] ?? [];
$lowItems = $alerts['lowItems'] ?? [];
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Tổng quan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Bảng điều khiển</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Tổng quan vận hành kho</h1>
        </div>
        <div class="text-muted small">
            <i class="bi bi-calendar3 me-1 text-primary"></i> <?= date('d/m/Y') ?>
        </div>
    </div>

    <!-- HÀNG 4 THẺ CHỈ SỐ VẬN HÀNH THỰC TẾ -->
    <div class="row g-3 mb-3">
        <div class="col-lg-3 col-sm-6">
            <a href="?route=products/index" class="card border-0 shadow-sm text-decoration-none h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="small fw-semibold text-secondary">Tổng mặt hàng &amp; Tồn kho</span>
                        <i class="bi bi-box-seam text-primary fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold text-dark"><?= number_format((int)($kpis['skuActive'] ?? 0)) ?> SKU</div>
                    <div class="small text-muted"><?= number_format((int)($kpis['lotsInStock'] ?? 0)) ?> lô hàng đang lưu kho</div>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-sm-6">
            <a href="?route=giao-dich-kho/index" class="card border-0 shadow-sm text-decoration-none h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="small fw-semibold text-secondary">Phiếu nhập / xuất tháng <?= date('m/Y') ?></span>
                        <i class="bi bi-arrow-left-right text-success fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold text-dark">
                        <span class="text-primary"><?= (int)($kpis['pnkMonth'] ?? 0) ?></span> nhập /
                        <span class="text-danger"><?= (int)($kpis['pxkMonth'] ?? 0) ?></span> xuất
                    </div>
                    <div class="small text-muted">Phiếu phát sinh trong tháng</div>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-sm-6">
            <a href="?route=tra-cuu-lo/index" class="card border-0 shadow-sm text-decoration-none h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="small fw-semibold text-secondary">Cảnh báo cận hạn (FEFO ≤ 30 ngày)</span>
                        <i class="bi bi-hourglass-split text-warning fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold <?= ((int)($kpis['fefoExpiring'] ?? 0) > 0) ? 'text-warning' : 'text-dark' ?>">
                        <?= (int)($kpis['fefoExpiring'] ?? 0) ?> lô
                    </div>
                    <div class="small text-muted">Cần ưu tiên xuất theo FEFO</div>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-sm-6">
            <a href="?route=products/index" class="card border-0 shadow-sm text-decoration-none h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="small fw-semibold text-secondary">Dưới tồn tối thiểu (Min)</span>
                        <i class="bi bi-exclamation-triangle text-danger fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold <?= ((int)($kpis['lowStock'] ?? 0) > 0) ? 'text-danger' : 'text-dark' ?>">
                        <?= (int)($kpis['lowStock'] ?? 0) ?> mặt hàng
                    </div>
                    <div class="small text-muted">Cần lập kế hoạch nhập bổ sung</div>
                </div>
            </a>
        </div>
    </div>

    <!-- BỐ CỤC 2 CỘT TRỰC QUAN -->
    <div class="row g-3">
        <!-- CỘT TRÁI (60%): HOẠT ĐỘNG DỊCH CHUYỂN KHO GẦN NHẤT -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-bold small" style="color: #1e293b;">
                        <i class="bi bi-clock-history me-1" style="color: #1d4ed8;"></i> Hoạt động dịch chuyển kho gần nhất
                    </span>
                    <a href="?route=giao-dich-kho/index" class="small text-decoration-none fw-semibold">
                        Xem tất cả <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0" style="font-size: 12.5px;">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th>Thời gian</th>
                                    <th>Loại dịch chuyển</th>
                                    <th>Chứng từ</th>
                                    <th>Mặt hàng (SKU)</th>
                                    <th>Kho / Vị trí</th>
                                    <th class="text-end">Thay đổi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentMovements)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Chưa có giao dịch dịch chuyển kho nào.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentMovements as $gd): ?>
                                        <?php
                                            $meta = GiaoDichKhoRepository::describeMovement($gd);
                                            $delta = (float)($gd['soLuongThayDoi'] ?? 0);
                                        ?>
                                        <tr>
                                            <td class="text-nowrap"><?= !empty($gd['ngayGiaoDich']) ? date('d/m/Y H:i', strtotime($gd['ngayGiaoDich'])) : '' ?></td>
                                            <td><span class="badge bg-<?= $meta['loaiInfo']['badge'] ?>"><?= htmlspecialchars($meta['loaiInfo']['label']) ?></span></td>
                                            <td class="fw-semibold text-primary"><?= htmlspecialchars($gd['maChungTu'] ?? '') ?></td>
                                            <td>
                                                <div class="fw-semibold"><?= htmlspecialchars($gd['maSKU'] ?? '') ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($gd['tenHang'] ?? '') ?></small>
                                            </td>
                                            <td>
                                                <div><?= htmlspecialchars($gd['maKho'] ?? '') ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($gd['maViTri'] ?? '') ?></small>
                                            </td>
                                            <td class="text-end fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>">
                                                <?= ($delta > 0 ? '+' : '') . formatSoLuong($delta, $gd['donViTinh'] ?? '') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI (40%): CẢNH BÁO TỒN KHO & LÔ SẮP HẾT HẠN (FEFO) -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-bold small" style="color: #1e293b;">
                        <i class="bi bi-exclamation-diamond me-1 text-warning"></i> Cảnh báo tồn kho &amp; Lô sắp hết hạn (FEFO)
                    </span>
                    <a href="?route=tra-cuu-lo/index" class="small text-decoration-none fw-semibold">
                        Xem tồn kho <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($fefoLots) && empty($lowItems)): ?>
                            <div class="p-4 text-center text-muted small">Không có cảnh báo cận hạn hay thiếu tồn kho.</div>
                        <?php else: ?>
                            <?php foreach ($fefoLots as $lot): ?>
                                <?php
                                    $days = (int)($lot['soNgayConLai'] ?? 0);
                                    $badgeClass = $days <= 7 ? 'bg-danger' : 'bg-warning text-dark';
                                    $badgeText = $days < 0 ? 'Đã quá hạn' : ($days === 0 ? 'Hết hạn hôm nay' : "Còn {$days} ngày");
                                ?>
                                <div class="list-group-item py-2 px-3 d-flex justify-content-between align-items-center">
                                    <div class="me-2">
                                        <div class="fw-semibold small text-dark">
                                            <?= htmlspecialchars($lot['maSKU']) ?> – <?= htmlspecialchars($lot['tenHang']) ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 12px;">
                                            Lô: <strong><?= htmlspecialchars($lot['soLo']) ?></strong> · Kho: <?= htmlspecialchars($lot['maKho']) ?> · Tồn: <?= formatSoLuong($lot['tonHienTai'], $lot['donViTinh'] ?? '') ?>
                                        </div>
                                    </div>
                                    <div class="text-end text-nowrap">
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($badgeText) ?></span>
                                        <div class="text-muted" style="font-size: 11px;">HSD: <?= date('d/m/Y', strtotime($lot['ngayHetHan'])) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php foreach ($lowItems as $low): ?>
                                <div class="list-group-item py-2 px-3 d-flex justify-content-between align-items-center bg-light">
                                    <div class="me-2">
                                        <div class="fw-semibold small text-dark">
                                            <?= htmlspecialchars($low['maSKU']) ?> – <?= htmlspecialchars($low['tenHang']) ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 12px;">
                                            Tồn hiện tại: <strong class="text-danger"><?= formatSoLuong($low['tonHienTai'], $low['donViTinh'] ?? '') ?></strong> / Min: <?= formatSoLuong($low['tonToiThieu'], $low['donViTinh'] ?? '') ?>
                                        </div>
                                    </div>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Dưới Min</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
