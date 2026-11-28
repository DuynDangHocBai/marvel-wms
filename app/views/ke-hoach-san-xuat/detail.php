<?php

$plan = $plan ?? [];
$items = $plan['items'] ?? [];
$materials = $plan['materials'] ?? [];
$allocations = $plan['allocations'] ?? [];

$tongSL = 0.0;
$tongDaGiao = 0.0;

foreach ($items as $it) {
    $tongSL += (float)($it['soLuongSanXuat'] ?? 0);
    $tongDaGiao += (float)($it['soLuongDaGiaoLenh'] ?? 0);
}

$tongConLai = max(0.0, $tongSL - $tongDaGiao);
$tienDo = ($tongSL > 0) ? round(($tongDaGiao / $tongSL) * 100, 1) : 0.0;
$tienDoHienThi = min(100, max(0, $tienDo));

$trangThai = $plan['trangThai'] ?? '';

$trangThaiInfo = [
    'DA_DUYET' => [
        'label' => 'Đã duyệt',
        'class' => 'plan-status-approved',
        'icon' => 'bi-check-circle-fill'
    ],
    'CHO_DUYET' => [
        'label' => 'Chờ duyệt',
        'class' => 'plan-status-pending',
        'icon' => 'bi-hourglass-split'
    ],
    'TU_CHOI' => [
        'label' => 'Từ chối',
        'class' => 'plan-status-rejected',
        'icon' => 'bi-x-circle-fill'
    ],
];

$status = $trangThaiInfo[$trangThai] ?? [
    'label' => $trangThai ?: 'Chưa xác định',
    'class' => 'plan-status-default',
    'icon' => 'bi-info-circle'
];

?>

<style>
    .plan-detail-page {
        background: #F3F5F8;
        min-height: 85vh;
        padding: 26px;
        color: #353D49;
    }

    .plan-detail-page * {
        box-sizing: border-box;
    }

    .plan-breadcrumb {
        font-size: 13px;
        margin-bottom: 10px;
    }

    .plan-breadcrumb a {
        color: #687586;
        text-decoration: none;
    }

    .plan-breadcrumb a:hover {
        color: #2878C8;
    }

    .plan-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 25px;
    }

    .plan-heading h4 {
        font-size: 23px;
        font-weight: 750;
        color: #353D49;
        margin: 0;
    }

    .plan-heading .plan-subtitle {
        font-size: 13px;
        color: #687586;
        margin-top: 6px;
    }

    .plan-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
    }

    .plan-actions .btn {
        border-radius: 8px;
        padding: 9px 15px;
        font-size: 13px;
        font-weight: 600;
    }

    .plan-btn-primary {
        background: #2878C8;
        border-color: #2878C8;
        color: #fff;
    }

    .plan-btn-primary:hover {
        background: #2067AE;
        border-color: #2067AE;
        color: #fff;
    }

    .plan-btn-outline {
        background: #fff;
        color: #536173;
        border: 1px solid #DCE2E9;
    }

    .plan-btn-outline:hover {
        background: #F3F5F8;
        color: #2878C8;
        border-color: #A9D3F5;
    }

    .plan-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 700;
    }

    .plan-status-approved {
        color: #24845D;
        background: #E8F5EE;
    }

    .plan-status-pending {
        color: #A66A13;
        background: #FFF4DE;
    }

    .plan-status-rejected {
        color: #C44747;
        background: #FCEAEA;
    }

    .plan-status-default {
        color: #687586;
        background: #EEF1F5;
    }

    .plan-kpi-card {
        background: #fff;
        border: 1px solid #E7EBF0;
        border-radius: 12px;
        padding: 19px;
        height: 100%;
        box-shadow: 0 2px 8px rgba(30, 50, 70, .035);
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .plan-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(30, 50, 70, .07);
    }

    .plan-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .plan-kpi-label {
        color: #687586;
        font-size: 13px;
        font-weight: 500;
    }

    .plan-kpi-icon {
        width: 39px;
        height: 39px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .plan-kpi-icon.blue {
        color: #2878C8;
        background: #EAF3FC;
    }

    .plan-kpi-icon.green {
        color: #24845D;
        background: #E8F5EE;
    }

    .plan-kpi-icon.orange {
        color: #B7791F;
        background: #FFF4DE;
    }

    .plan-kpi-icon.purple {
        color: #7255B5;
        background: #F0ECFA;
    }

    .plan-kpi-value {
        font-size: 27px;
        font-weight: 750;
        color: #353D49;
        margin-top: 13px;
        line-height: 1.2;
    }

    .plan-kpi-note {
        color: #8994A3;
        font-size: 12px;
        margin-top: 6px;
    }

    .plan-progress {
        height: 7px;
        background: #E9EDF2;
        border-radius: 20px;
        overflow: hidden;
        margin-top: 13px;
    }

    .plan-progress-bar {
        height: 100%;
        background: #2878C8;
        border-radius: 20px;
    }

    .plan-panel {
        background: #fff;
        border: 1px solid #E5EAF0;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(30, 50, 70, .035);
        overflow: hidden;
        height: 100%;
    }

    .plan-panel-header {
        padding: 17px 20px;
        border-bottom: 1px solid #EDF0F4;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .plan-panel-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 15px;
        font-weight: 700;
        color: #353D49;
        margin: 0;
    }

    .plan-panel-title i {
        color: #2878C8;
        font-size: 17px;
    }

    .plan-panel-body {
        padding: 20px;
    }

    .plan-info-list {
        display: flex;
        flex-direction: column;
    }

    .plan-info-row {
        display: grid;
        grid-template-columns: 125px minmax(0, 1fr);
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #F0F2F5;
        font-size: 13px;
    }

    .plan-info-row:first-child {
        padding-top: 0;
    }

    .plan-info-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .plan-info-label {
        color: #8792A0;
    }

    .plan-info-value {
        color: #353D49;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .plan-info-value.highlight {
        color: #2878C8;
        font-weight: 750;
    }

    .plan-note {
        background: #F7F9FC;
        border: 1px solid #EDF0F4;
        border-radius: 8px;
        padding: 12px;
        color: #536173;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .plan-table-wrap {
        overflow-x: auto;
    }

    .plan-product-table {
        width: 100%;
        min-width: 760px;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
        margin: 0;
    }

    .plan-product-table thead th {
        background: #F7F9FC;
        color: #687586;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
        padding: 14px 13px;
        border-bottom: 1px solid #E8EDF2;
        white-space: nowrap;
    }

    .plan-product-table tbody td {
        padding: 15px 13px;
        border-bottom: 1px solid #F0F2F5;
        color: #536173;
        vertical-align: middle;
    }

    .plan-product-table tbody tr:hover {
        background: #FAFCFE;
    }

    .plan-product-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .plan-product-table tfoot th {
        background: #F7F9FC;
        border-top: 1px solid #E8EDF2;
        padding: 15px 13px;
        font-size: 13px;
    }

    .plan-product-code {
        display: inline-block;
        background: #EAF3FC;
        color: #2878C8;
        font-weight: 700;
        padding: 5px 8px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 12px;
    }

    .plan-product-code:hover {
        background: #DCECFB;
        color: #2067AE;
    }

    .plan-product-name {
        font-weight: 650;
        color: #353D49;
        margin-bottom: 4px;
    }

    .plan-unit {
        display: inline-block;
        background: #F1F3F6;
        color: #687586;
        border-radius: 5px;
        padding: 4px 8px;
        font-size: 11px;
        font-weight: 600;
    }

    .plan-quantity-main {
        font-weight: 750;
        color: #353D49;
    }

    .plan-quantity-done {
        color: #24845D;
        font-weight: 600;
    }

    .plan-quantity-remain {
        color: #2878C8;
        font-weight: 750;
    }

    .plan-table-count {
        color: #8994A3;
        font-size: 12px;
        font-weight: 500;
    }

    .plan-empty {
        padding: 35px 15px;
        text-align: center;
        color: #8994A3;
    }

    .plan-empty i {
        display: block;
        font-size: 30px;
        margin-bottom: 10px;
    }

    .plan-material-code {
        display: inline-block;
        color: #24845D;
        background: #E8F5EE;
        border-radius: 6px;
        padding: 5px 8px;
        font-size: 12px;
        font-weight: 700;
    }

    .plan-material-quantity {
        font-weight: 750;
        color: #24845D;
        font-size: 14px;
    }

    .plan-bom-intro {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 15px;
        background: #F0F7FD;
        border: 1px solid #DCECFB;
        border-radius: 8px;
        color: #536F8C;
        font-size: 12px;
        line-height: 1.6;
        margin: 16px 20px 0;
    }

    .plan-bom-intro i {
        color: #2878C8;
        font-size: 16px;
    }

    @media (max-width: 991px) {
        .plan-detail-page {
            padding: 18px;
        }

        .plan-heading h4 {
            font-size: 20px;
        }
    }

    @media (max-width: 576px) {
        .plan-detail-page {
            padding: 13px;
        }

        .plan-heading {
            align-items: flex-start;
        }

        .plan-heading h4 {
            font-size: 18px;
        }

        .plan-actions {
            width: 100%;
        }

        .plan-actions .btn {
            flex: 1;
        }

        .plan-info-row {
            grid-template-columns: 105px minmax(0, 1fr);
            gap: 8px;
        }

        .plan-kpi-value {
            font-size: 23px;
        }
    }
</style>

<div class="plan-detail-page">

    <!-- HEADER -->
    <div class="plan-heading">
        <div>
            <nav class="plan-breadcrumb" aria-label="breadcrumb">
                <a href="?route=ke-hoach-san-xuat/index">
                    <i class="bi bi-grid me-1"></i>Kế hoạch sản xuất
                </a>
                <span class="text-muted mx-2">/</span>
                <span class="text-dark fw-semibold">
                    <?= htmlspecialchars($plan['maKeHoach'] ?? '') ?>
                </span>
            </nav>

            <h4>
                <i class="bi bi-calendar2-check me-2" style="color:#2878C8;"></i>
                Chi tiết kế hoạch sản xuất
            </h4>

            <div class="plan-subtitle">
                Theo dõi thông tin, sản lượng và tiến độ thực hiện kế hoạch
            </div>
        </div>

        <div class="plan-actions">
            <a href="?route=ke-hoach-san-xuat/index" class="btn plan-btn-outline">
                <i class="bi bi-arrow-left me-1"></i>Quay lại
            </a>

            <?php if ($trangThai === 'DA_DUYET' && $tongConLai > 0): ?>
                <a href="?route=lenh-san-xuat/create&maKeHoach=<?= urlencode($plan['maKeHoach']) ?>"
                    class="btn plan-btn-primary">
                    <i class="bi bi-gear-wide-connected me-1"></i>
                    Tạo lệnh sản xuất
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- STATUS -->
    <div class="mb-3">
        <span class="plan-status <?= $status['class'] ?>">
            <i class="bi <?= $status['icon'] ?>"></i>
            <?= htmlspecialchars($status['label']) ?>
        </span>
        <span class="text-muted small ms-2">
            Mã kế hoạch:
            <strong><?= htmlspecialchars($plan['maKeHoach'] ?? '') ?></strong>
        </span>
    </div>

    <!-- KPI -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="plan-kpi-card">
                <div class="plan-kpi-top">
                    <span class="plan-kpi-label">Tổng sản lượng kế hoạch</span>
                    <div class="plan-kpi-icon blue"><i class="bi bi-box-seam"></i></div>
                </div>
                <div class="plan-kpi-value"><?= formatSo($tongSL) ?></div>
                <div class="plan-kpi-note">Tổng số lượng thành phẩm</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="plan-kpi-card">
                <div class="plan-kpi-top">
                    <span class="plan-kpi-label">Đã giao lệnh sản xuất</span>
                    <div class="plan-kpi-icon green"><i class="bi bi-check2-circle"></i></div>
                </div>
                <div class="plan-kpi-value" style="color:#24845D;">
                    <?= formatSo($tongDaGiao) ?>
                </div>
                <div class="plan-kpi-note">Sản lượng đã phát lệnh</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="plan-kpi-card">
                <div class="plan-kpi-top">
                    <span class="plan-kpi-label">Sản lượng còn lại</span>
                    <div class="plan-kpi-icon orange"><i class="bi bi-hourglass-split"></i></div>
                </div>
                <div class="plan-kpi-value" style="color:#2878C8;">
                    <?= formatSo($tongConLai) ?>
                </div>
                <div class="plan-kpi-note">Số lượng chưa giao lệnh</div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="plan-kpi-card">
                <div class="plan-kpi-top">
                    <span class="plan-kpi-label">Tiến độ giao lệnh</span>
                    <div class="plan-kpi-icon purple"><i class="bi bi-graph-up-arrow"></i></div>
                </div>
                <div class="plan-kpi-value"><?= $tienDo ?>%</div>
                <div class="plan-progress">
                    <div class="plan-progress-bar" style="width:<?= $tienDoHienThi ?>%;"></div>
                </div>
                <div class="plan-kpi-note">Tỷ lệ sản lượng đã giao lệnh</div>
            </div>
        </div>

    </div>

    <!-- THÔNG TIN VÀ THÀNH PHẨM -->
    <div class="row g-4">

        <div class="col-xl-4 col-lg-5">
            <div class="plan-panel">

                <div class="plan-panel-header">
                    <h6 class="plan-panel-title">
                        <i class="bi bi-info-circle"></i>
                        Thông tin kế hoạch
                    </h6>
                </div>

                <div class="plan-panel-body">
                    <div class="plan-info-list">

                        <div class="plan-info-row">
                            <div class="plan-info-label">Mã kế hoạch</div>
                            <div class="plan-info-value highlight">
                                <?= htmlspecialchars($plan['maKeHoach'] ?? '—') ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Xưởng sản xuất</div>
                            <div class="plan-info-value">
                                <i class="bi bi-building me-1 text-muted"></i>
                                <?= htmlspecialchars($plan['tenXuong'] ?? '—') ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Vị trí xưởng</div>
                            <div class="plan-info-value">
                                <?= htmlspecialchars($plan['viTriXuong'] ?? '—') ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Người lập</div>
                            <div class="plan-info-value">
                                <?= htmlspecialchars($plan['tenNhanVienLap'] ?? $plan['maNhanVienLap'] ?? '—') ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Ngày lập</div>
                            <div class="plan-info-value">
                                <?= !empty($plan['ngayLap']) ? date('d/m/Y H:i', strtotime($plan['ngayLap'])) : '—' ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Ngày bắt đầu</div>
                            <div class="plan-info-value">
                                <?= !empty($plan['ngayBatDau']) ? date('d/m/Y', strtotime($plan['ngayBatDau'])) : '—' ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Ngày hoàn thành</div>
                            <div class="plan-info-value">
                                <?= !empty($plan['ngayHoanThanh']) ? date('d/m/Y', strtotime($plan['ngayHoanThanh'])) : '—' ?>
                            </div>
                        </div>

                        <div class="plan-info-row">
                            <div class="plan-info-label">Trạng thái</div>
                            <div class="plan-info-value">
                                <span class="plan-status <?= $status['class'] ?>">
                                    <i class="bi <?= $status['icon'] ?>"></i>
                                    <?= htmlspecialchars($status['label']) ?>
                                </span>
                            </div>
                        </div>

                    </div>

                    <div class="mt-4">
                        <div class="small fw-bold text-muted mb-2">
                            <i class="bi bi-chat-left-text me-1"></i>
                            Ghi chú kế hoạch
                        </div>
                        <div class="plan-note">
                            <?= !empty($plan['ghiChu'])
                                ? nl2br(htmlspecialchars($plan['ghiChu']))
                                : 'Chưa có ghi chú cho kế hoạch này.' ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- CHI TIẾT THÀNH PHẨM -->
        <div class="col-xl-8 col-lg-7">
            <div class="plan-panel">

                <div class="plan-panel-header">
                    <h6 class="plan-panel-title">
                        <i class="bi bi-box-seam"></i>
                        Chi tiết thành phẩm
                    </h6>

                    <span class="plan-table-count">
                        <?= count($items) ?> sản phẩm
                    </span>
                </div>

                <div class="plan-table-wrap">
                    <table class="plan-product-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:50px;">#</th>
                                <th style="width:110px;">Mã SKU</th>
                                <th>Tên thành phẩm</th>
                                <th class="text-center" style="width:75px;">ĐVT</th>
                                <th class="text-end" style="width:125px;">Số lượng KH</th>
                                <th class="text-end" style="width:125px;">Đã giao lệnh</th>
                                <th class="text-end" style="width:110px;">Còn lại</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="plan-empty">
                                            <i class="bi bi-inbox"></i>
                                            Chưa có sản phẩm trong kế hoạch này.
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $idx => $it): ?>
                                    <?php
                                    $itConLai = (float)($it['soLuongConLai'] ?? 0);
                                    $itKH = (float)($it['soLuongSanXuat'] ?? 0);
                                    $itDaGiao = (float)($it['soLuongDaGiaoLenh'] ?? 0);
                                    ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $idx + 1 ?></td>

                                        <td>
                                            <a href="?route=products/show&maSKU=<?= urlencode($it['maSKU'] ?? '') ?>"
                                                class="plan-product-code">
                                                <?= htmlspecialchars($it['maSKU'] ?? '') ?>
                                            </a>
                                        </td>

                                        <td>
                                            <div class="plan-product-name">
                                                <?= htmlspecialchars($it['tenHang'] ?? '') ?>
                                            </div>
                                            <?php if (!empty($it['quyCachDongGoi'])): ?>
                                                <div class="small text-muted">
                                                    <?= htmlspecialchars($it['quyCachDongGoi']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-center">
                                            <span class="plan-unit">
                                                <?= htmlspecialchars($it['donViTinh'] ?? '') ?>
                                            </span>
                                        </td>

                                        <td class="text-end">
                                            <span class="plan-quantity-main"><?= formatSo($itKH) ?></span>
                                        </td>

                                        <td class="text-end">
                                            <span class="plan-quantity-done"><?= formatSo($itDaGiao) ?></span>
                                        </td>

                                        <td class="text-end">
                                            <span class="plan-quantity-remain"><?= formatSo($itConLai) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>

                        <?php if (!empty($items)): ?>
                            <tfoot>
                                <tr>
                                    <th colspan="4" class="text-end">Tổng cộng</th>
                                    <th class="text-end"><?= formatSo($tongSL) ?></th>
                                    <th class="text-end" style="color:#24845D;">
                                        <?= formatSo($tongDaGiao) ?>
                                    </th>
                                    <th class="text-end" style="color:#2878C8;">
                                        <?= formatSo($tongConLai) ?>
                                    </th>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>

                <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Số lượng được tính theo đơn vị thành phẩm
                    </span>
                    <span class="small fw-semibold text-muted">
                        <?= count($items) ?> mặt hàng trong kế hoạch
                    </span>
                </div>

            </div>
        </div>

    </div>

    <!-- =====================================================
         NHU CẦU NGUYÊN VẬT LIỆU THEO BOM
         ===================================================== -->
    <div class="plan-panel mt-4">

        <div class="plan-panel-header">
            <h6 class="plan-panel-title">
                <i class="bi bi-boxes" style="color:#24845D;"></i>
                Nhu cầu nguyên vật liệu (BOM)
            </h6>

            <span class="plan-table-count">
                <?= count($materials) ?> nguyên vật liệu
            </span>
        </div>

        <div class="plan-bom-intro">
            <i class="bi bi-info-circle-fill"></i>
            <div>
                Danh sách nguyên vật liệu được tính từ định mức BOM của các thành phẩm
                trong kế hoạch. Những nguyên vật liệu trùng nhau đã được cộng gộp
                thành một dòng để thể hiện tổng nhu cầu.
            </div>
        </div>

        <div class="plan-table-wrap mt-3">
            <table class="plan-product-table" style="min-width:600px;">

                <thead>
                    <tr>
                        <th class="text-center" style="width:65px;">#</th>
                        <th style="width:170px;">Mã nguyên vật liệu</th>
                        <th>Tên nguyên vật liệu</th>
                        <th class="text-center" style="width:120px;">Đơn vị tính</th>
                        <th class="text-end" style="width:190px;">Tổng nhu cầu</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($materials)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="plan-empty">
                                    <i class="bi bi-inbox"></i>
                                    Chưa có dữ liệu nhu cầu nguyên vật liệu cho kế hoạch này.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($materials as $idx => $material): ?>
                            <tr>
                                <td class="text-center text-muted">
                                    <?= $idx + 1 ?>
                                </td>

                                <td>
                                    <span class="plan-material-code">
                                        <?= htmlspecialchars($material['maNVL'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="plan-product-name">
                                        <?= htmlspecialchars($material['tenHang'] ?? '') ?>
                                    </div>
                                </td>

                                <td class="text-center">
                                    <span class="plan-unit">
                                        <?= htmlspecialchars($material['donViTinh'] ?? '') ?>
                                    </span>
                                </td>

                                <td class="text-end">
                                    <span class="plan-material-quantity">
                                        <?= formatSo((float)($material['soLuongCan'] ?? 0)) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

        <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between gap-2">
            <span class="small text-muted">
                <i class="bi bi-calculator me-1"></i>
                Nhu cầu được tính theo định mức nguyên vật liệu đã lưu
            </span>

            <span class="small fw-semibold" style="color:#24845D;">
                <?= count($materials) ?> loại nguyên vật liệu
            </span>
        </div>

    </div>

    <!-- PHÂN BỔ ĐƠN HÀNG -->
    <?php if (!empty($allocations)): ?>
        <div class="plan-panel mt-4">

            <div class="plan-panel-header">
                <h6 class="plan-panel-title">
                    <i class="bi bi-receipt"></i>
                    Đơn hàng được phân bổ
                </h6>

                <span class="plan-table-count">
                    <?= count($allocations) ?> dòng phân bổ
                </span>
            </div>

            <div class="plan-table-wrap">
                <table class="plan-product-table" style="min-width:650px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:60px;">#</th>
                            <th>Mã đơn hàng</th>
                            <th>Mã SKU</th>
                            <th>Tên thành phẩm</th>
                            <th class="text-end">Số lượng phân bổ</th>
                            <th class="text-center">Ngày giao dự kiến</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($allocations as $idx => $allocation): ?>
                            <tr>
                                <td class="text-center text-muted"><?= $idx + 1 ?></td>

                                <td>
                                    <strong class="text-primary">
                                        <?= htmlspecialchars($allocation['maDonHang'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($allocation['maSKU'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($allocation['tenHang'] ?? '') ?>
                                </td>

                                <td class="text-end fw-bold">
                                    <?= formatSo((float)($allocation['soLuongPhanBo'] ?? 0)) ?>
                                </td>

                                <td class="text-center">
                                    <?= !empty($allocation['ngayGiaoDuKien'])
                                        ? date('d/m/Y', strtotime($allocation['ngayGiaoDuKien']))
                                        : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    <?php endif; ?>

</div>