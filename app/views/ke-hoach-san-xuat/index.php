<?php
$canCreate = $canCreate ?? false;
$plans = $plans ?? [];
$workshops = $workshops ?? [];
$filters = $filters ?? [];

// Thống kê trên danh sách kế hoạch hiện tại
$tongKeHoach = count($plans);
$choDuyet = 0;
$daDuyet = 0;
$tuChoi = 0;
$tongConLaiTatCa = 0;

foreach ($plans as $p) {
    $trangThai = $p['trangThai'] ?? '';

    if ($trangThai === 'CHO_DUYET') {
        $choDuyet++;
    } elseif ($trangThai === 'DA_DUYET') {
        $daDuyet++;
    } elseif ($trangThai === 'TU_CHOI') {
        $tuChoi++;
    }

    $tongConLaiTatCa += (float)($p['tongConLai'] ?? 0);
}
?>

<style>
    .khsx-page {
        background: #f3f5f8;
        min-height: 85vh;
        padding: 24px !important;
    }

    .khsx-title {
        color: #25364a;
        font-size: 23px;
        font-weight: 700;
        letter-spacing: -0.4px;
    }

    .khsx-subtitle {
        color: #7b8794;
        font-size: 13px;
    }

    .khsx-create-btn {
        background: #2878c8;
        border: 1px solid #2878c8;
        color: #fff;
        border-radius: 7px;
        padding: 9px 16px;
        font-size: 13px;
        font-weight: 600;
        transition: .2s;
    }

    .khsx-create-btn:hover {
        background: #2067ae;
        border-color: #2067ae;
        color: #fff;
        transform: translateY(-1px);
    }

    .khsx-stat-card,
    .khsx-filter-card,
    .khsx-table-card {
        background: #fff;
        border: 1px solid #e7ebf0;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(31, 45, 61, .035);
    }

    .khsx-stat-card {
        padding: 16px 18px;
        height: 100%;
    }

    .khsx-stat-label {
        color: #7b8794;
        font-size: 12px;
        font-weight: 500;
        margin-bottom: 7px;
    }

    .khsx-stat-value {
        color: #25364a;
        font-size: 23px;
        font-weight: 700;
        line-height: 1.2;
    }

    .khsx-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .khsx-icon-blue {
        background: #eaf3fc;
        color: #2878c8;
    }

    .khsx-icon-orange {
        background: #fff4df;
        color: #b7791f;
    }

    .khsx-icon-green {
        background: #e7f5ed;
        color: #24845d;
    }

    .khsx-icon-red {
        background: #fceaea;
        color: #c44747;
    }

    .khsx-section-title {
        color: #344255;
        font-size: 14px;
        font-weight: 700;
    }

    .khsx-filter-card {
        padding: 17px;
    }

    .khsx-filter-card .form-control,
    .khsx-filter-card .form-select,
    .khsx-filter-card .input-group-text {
        min-height: 36px;
        border-color: #dce2e9;
        font-size: 12px;
    }

    .khsx-filter-card .form-control:focus,
    .khsx-filter-card .form-select:focus {
        border-color: #80b7e8;
        box-shadow: 0 0 0 3px rgba(40, 120, 200, .1);
    }

    .khsx-filter-btn {
        background: #2878c8;
        border-color: #2878c8;
        font-size: 12px;
        font-weight: 600;
    }

    .khsx-filter-btn:hover {
        background: #2067ae;
        border-color: #2067ae;
    }

    .khsx-table-card {
        overflow: hidden;
    }

    .khsx-table-header {
        padding: 16px 18px;
        border-bottom: 1px solid #edf0f3;
    }

    .khsx-table {
        font-size: 12px;
        min-width: 1120px;
    }

    .khsx-table thead th {
        background: #f7f9fb;
        color: #687586;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .25px;
        padding: 13px 10px;
        border-bottom: 1px solid #e5eaf0;
        white-space: nowrap;
    }

    .khsx-table tbody td {
        padding: 13px 10px;
        border-color: #edf0f3;
        color: #465466;
        vertical-align: middle;
    }

    .khsx-table tbody tr:hover {
        background: #f8fbff;
    }

    .khsx-code {
        color: #2878c8;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .khsx-code:hover {
        color: #2067ae;
        text-decoration: underline;
    }

    .khsx-workshop {
        color: #344255;
        font-weight: 600;
        margin-bottom: 3px;
    }

    .khsx-subtext {
        color: #8994a2;
        font-size: 11px;
    }

    .khsx-number {
        font-weight: 600;
        color: #344255;
        white-space: nowrap;
    }

    .khsx-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .khsx-status-approved {
        background: #e8f5ed;
        color: #24845d;
    }

    .khsx-status-pending {
        background: #fff4df;
        color: #a66b12;
    }

    .khsx-status-rejected {
        background: #fceaea;
        color: #c44747;
    }

    .khsx-status-cancelled {
        background: #edf0f3;
        color: #687586;
    }

    .khsx-action-btn {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #d7e6f5;
        background: #f2f8fe;
        color: #2878c8;
        border-radius: 6px;
        text-decoration: none;
        transition: .2s;
    }

    .khsx-action-btn:hover {
        background: #2878c8;
        color: #fff;
        border-color: #2878c8;
    }

    .khsx-empty {
        padding: 55px 15px !important;
        color: #8994a2 !important;
    }

    .khsx-empty i {
        font-size: 38px;
        color: #b9c5d1;
    }

    @media (max-width: 768px) {
        .khsx-page {
            padding: 14px !important;
        }

        .khsx-title {
            font-size: 20px;
        }

        .khsx-header {
            align-items: flex-start !important;
            flex-direction: column;
            gap: 14px;
        }

        .khsx-create-btn {
            width: 100%;
        }
    }
</style>

<div class="container-fluid khsx-page">

    <!-- TIÊU ĐỀ -->
    <div class="d-flex justify-content-between align-items-center mb-4 khsx-header">
        <div>
            <div class="khsx-title mb-1">
                <i class="bi bi-calendar2-range me-2" style="color: #2878c8;"></i>
                Kế hoạch sản xuất
            </div>
            <div class="khsx-subtitle">
                Quản lý kế hoạch, theo dõi sản lượng và điều phối lệnh sản xuất
            </div>
        </div>

        <?php if ($canCreate): ?>
            <a href="?route=ke-hoach-san-xuat/create" class="btn khsx-create-btn shadow-sm">
                <i class="bi bi-plus-lg me-1"></i>
                Tạo kế hoạch mới
            </a>
        <?php endif; ?>
    </div>

    <!-- THỐNG KÊ -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="khsx-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="khsx-stat-label">Tổng kế hoạch</div>
                        <div class="khsx-stat-value">
                            <?= number_format($tongKeHoach, 0, ',', '.') ?>
                        </div>
                    </div>
                    <div class="khsx-stat-icon khsx-icon-blue">
                        <i class="bi bi-clipboard-data"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="khsx-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="khsx-stat-label">Chờ duyệt</div>
                        <div class="khsx-stat-value" style="color: #b7791f;">
                            <?= number_format($choDuyet, 0, ',', '.') ?>
                        </div>
                    </div>
                    <div class="khsx-stat-icon khsx-icon-orange">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="khsx-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="khsx-stat-label">Đã duyệt</div>
                        <div class="khsx-stat-value" style="color: #24845d;">
                            <?= number_format($daDuyet, 0, ',', '.') ?>
                        </div>
                    </div>
                    <div class="khsx-stat-icon khsx-icon-green">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="khsx-stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="khsx-stat-label">Tổng sản lượng còn lại</div>
                        <div class="khsx-stat-value" style="color: #2878c8;">
                            <?= formatSo($tongConLaiTatCa) ?>
                        </div>
                    </div>
                    <div class="khsx-stat-icon khsx-icon-blue">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- BỘ LỌC -->
    <div class="khsx-filter-card mb-4">
        <div class="d-flex align-items-center mb-3">
            <i class="bi bi-funnel me-2" style="color: #2878c8;"></i>
            <span class="khsx-section-title">Bộ lọc tìm kiếm</span>
        </div>

        <form method="GET" action="" class="row g-2 align-items-center">
            <input type="hidden" name="route" value="ke-hoach-san-xuat/index">

            <div class="col-xl-4 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input
                        type="text"
                        name="keyword"
                        class="form-control"
                        placeholder="Mã kế hoạch, tên xưởng, ghi chú..."
                        value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <select name="maXuong" class="form-select">
                    <option value="">Tất cả xưởng sản xuất</option>
                    <?php foreach ($workshops as $ws): ?>
                        <option
                            value="<?= htmlspecialchars($ws['maXuong']) ?>"
                            <?= ($filters['maXuong'] ?? '') === $ws['maXuong'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ws['tenXuong']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-xl-3 col-md-6">
                <select name="trangThai" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="CHO_DUYET" <?= ($filters['trangThai'] ?? '') === 'CHO_DUYET' ? 'selected' : '' ?>>
                        Chờ duyệt
                    </option>
                    <option value="DA_DUYET" <?= ($filters['trangThai'] ?? '') === 'DA_DUYET' ? 'selected' : '' ?>>
                        Đã duyệt
                    </option>
                    <option value="TU_CHOI" <?= ($filters['trangThai'] ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>
                        Từ chối
                    </option>
                    <option value="DA_HUY" <?= ($filters['trangThai'] ?? '') === 'DA_HUY' ? 'selected' : '' ?>>
                        Đã hủy
                    </option>
                </select>
            </div>

            <div class="col-xl-2 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary khsx-filter-btn flex-grow-1">
                    <i class="bi bi-search me-1"></i>
                    Tìm kiếm
                </button>

                <a
                    href="?route=ke-hoach-san-xuat/index"
                    class="btn btn-outline-secondary"
                    title="Đặt lại bộ lọc">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- DANH SÁCH KẾ HOẠCH -->
    <div class="khsx-table-card">

        <div class="khsx-table-header d-flex justify-content-between align-items-center">
            <div>
                <div class="khsx-section-title">
                    <i class="bi bi-list-ul me-2" style="color: #2878c8;"></i>
                    Danh sách kế hoạch sản xuất
                </div>
                <div class="khsx-subtitle mt-1">
                    Hiển thị <?= number_format($tongKeHoach, 0, ',', '.') ?> kế hoạch
                </div>
            </div>

            <span class="badge rounded-pill px-3 py-2" style="background: #eaf3fc; color: #2878c8;">
                <i class="bi bi-database me-1"></i>
                <?= number_format($tongKeHoach, 0, ',', '.') ?> bản ghi
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 khsx-table">
                <thead>
                    <tr>
                        <th style="width: 130px;">Mã KHSX</th>
                        <th style="min-width: 180px;">Xưởng sản xuất</th>
                        <th class="text-center" style="width: 95px;">Mặt hàng</th>
                        <th class="text-end" style="width: 120px;">Tổng sản lượng</th>
                        <th class="text-end" style="width: 115px;">Đã giao lệnh</th>
                        <th class="text-end" style="width: 110px;">Còn lại</th>
                        <th style="width: 110px;">Ngày bắt đầu</th>
                        <th style="width: 115px;">Ngày hoàn thành</th>
                        <th class="text-center" style="width: 120px;">Trạng thái</th>
                        <th style="min-width: 150px;">Ghi chú</th>
                        <th class="text-center" style="width: 75px;">Chi tiết</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($plans)): ?>
                        <tr>
                            <td colspan="11" class="text-center khsx-empty">
                                <i class="bi bi-calendar2-x d-block mb-3"></i>
                                <div class="fw-semibold text-secondary mb-1">
                                    Không tìm thấy kế hoạch sản xuất
                                </div>
                                <div class="small">
                                    Thử thay đổi từ khóa hoặc điều kiện lọc để tìm kiếm lại.
                                </div>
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
                                    <a href="<?= htmlspecialchars($linkDetail) ?>" class="khsx-code">
                                        <?= htmlspecialchars($maKeHoach) ?>
                                    </a>
                                </td>

                                <td>
                                    <div class="khsx-workshop">
                                        <?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong'] ?? '—') ?>
                                    </div>
                                    <div class="khsx-subtext">
                                        <i class="bi bi-person me-1"></i>
                                        <?= htmlspecialchars($p['tenNhanVienLap'] ?? $p['maNhanVienLap'] ?? '—') ?>
                                    </div>
                                </td>

                                <td class="text-center">
                                    <span class="badge rounded-pill bg-light text-secondary border px-2 py-1">
                                        <?= number_format((int)($p['soMatHang'] ?? 0), 0, ',', '.') ?> SP
                                    </span>
                                </td>

                                <td class="text-end">
                                    <span class="khsx-number">
                                        <?= formatSo($tongSL) ?>
                                    </span>
                                </td>

                                <td class="text-end text-secondary">
                                    <?= formatSo($daGiao) ?>
                                </td>

                                <td class="text-end">
                                    <span class="khsx-number" style="color: <?= $conLai > 0 ? '#2878c8' : '#8994a2' ?>;">
                                        <?= formatSo($conLai) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($p['ngayBatDau']) ? date('d/m/Y', strtotime($p['ngayBatDau'])) : '—' ?>
                                </td>

                                <td>
                                    <?= !empty($p['ngayHoanThanh']) ? date('d/m/Y', strtotime($p['ngayHoanThanh'])) : '—' ?>
                                </td>

                                <td class="text-center">
                                    <?php if ($trangThai === 'DA_DUYET'): ?>
                                        <span class="khsx-status khsx-status-approved">
                                            <i class="bi bi-check-circle-fill"></i>
                                            ĐÃ DUYỆT
                                        </span>
                                    <?php elseif ($trangThai === 'CHO_DUYET'): ?>
                                        <span class="khsx-status khsx-status-pending">
                                            <i class="bi bi-hourglass-split"></i>
                                            CHỜ DUYỆT
                                        </span>
                                    <?php elseif ($trangThai === 'TU_CHOI'): ?>
                                        <span class="khsx-status khsx-status-rejected">
                                            <i class="bi bi-x-circle-fill"></i>
                                            TỪ CHỐI
                                        </span>
                                    <?php elseif ($trangThai === 'DA_HUY'): ?>
                                        <span class="khsx-status khsx-status-cancelled">
                                            <i class="bi bi-slash-circle"></i>
                                            ĐÃ HỦY
                                        </span>
                                    <?php else: ?>
                                        <span class="khsx-status khsx-status-cancelled">
                                            <?= htmlspecialchars($trangThai ?: 'Không xác định') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div
                                        class="text-secondary"
                                        style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                                        title="<?= htmlspecialchars($p['ghiChu'] ?? '') ?>">
                                        <?= htmlspecialchars($p['ghiChu'] ?? '—') ?>
                                    </div>
                                </td>

                                <td class="text-center">
                                    <a
                                        href="<?= htmlspecialchars($linkDetail) ?>"
                                        class="khsx-action-btn"
                                        title="Xem chi tiết kế hoạch">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>