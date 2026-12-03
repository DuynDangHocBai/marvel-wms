<?php

/**
 * View: Tra cứu báo cáo kiểm kê (UC 3.1)
 *
 * @var array $items
 * @var array $filters
 * @var array $khoList
 * @var bool $canWrite
 * @var array $errors
 */

$items = is_array($items ?? null) ? $items : [];
$filters = is_array($filters ?? null) ? $filters : [];
$khoList = is_array($khoList ?? null) ? $khoList : [];
$errors = is_array($errors ?? null) ? $errors : [];
$canWrite = $canWrite ?? false;

?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">

    <!-- THÔNG BÁO LỖI -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-3">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?= htmlspecialchars(implode(' ', $errors), ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item">
                        <a href="?route=dashboard/index" class="text-decoration-none">
                            Kho vận
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="?route=kiem-ke/index" class="text-decoration-none">
                            Kiểm kê hàng hóa
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Tra cứu báo cáo
                    </li>
                </ol>
            </nav>

            <h4 class="mb-1 fw-bold text-dark">
                <i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i>
                Tra cứu báo cáo kiểm kê
            </h4>

            <small class="text-muted">
                Tìm kiếm, theo dõi và xem chi tiết các biên bản kiểm kê hàng hóa trong kho.
            </small>
        </div>

        <div>
            <button type="button"
                class="btn btn-outline-secondary btn-sm"
                onclick="window.print()">
                <i class="bi bi-printer me-1"></i>
                In báo cáo
            </button>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm border-0 mb-3">

        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small">
                <i class="bi bi-funnel me-1"></i>
                ĐIỀU KIỆN TRA CỨU
            </span>
        </div>

        <div class="card-body p-3">

            <form method="GET" action="" class="row g-3 align-items-end">

                <input type="hidden" name="route" value="kiem-ke/index">

                <!-- MÃ BIÊN BẢN -->
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">
                        Mã biên bản
                    </label>

                    <input
                        type="text"
                        name="keyword"
                        class="form-control form-control-sm"
                        placeholder="Nhập mã biên bản..."
                        value="<?= htmlspecialchars($filters['keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- KHO -->
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">
                        Kho kiểm kê
                    </label>

                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>

                        <?php foreach ($khoList as $k): ?>
                            <option
                                value="<?= htmlspecialchars($k['maKho'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= ($filters['maKho'] ?? '') === $k['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars(
                                    $k['maKho'] . ' - ' . $k['tenKho'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- TRẠNG THÁI -->
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">
                        Trạng thái
                    </label>

                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả --</option>

                        <option value="DANG_KIEM_KE"
                            <?= ($filters['trangThai'] ?? '') === 'DANG_KIEM_KE' ? 'selected' : '' ?>>
                            Đang kiểm kê
                        </option>

                        <option value="CHO_QLK_DUYET"
                            <?= ($filters['trangThai'] ?? '') === 'CHO_QLK_DUYET' ? 'selected' : '' ?>>
                            Chờ QLK duyệt
                        </option>

                        <option value="CHO_BGD_DUYET"
                            <?= ($filters['trangThai'] ?? '') === 'CHO_BGD_DUYET' ? 'selected' : '' ?>>
                            Chờ BGD duyệt
                        </option>

                        <option value="DA_DUYET"
                            <?= ($filters['trangThai'] ?? '') === 'DA_DUYET' ? 'selected' : '' ?>>
                            Đã phê duyệt
                        </option>

                        <option value="TU_CHOI"
                            <?= ($filters['trangThai'] ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>
                            Từ chối
                        </option>
                    </select>
                </div>

                <!-- TỪ NGÀY -->
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">
                        Từ ngày
                    </label>

                    <input
                        type="date"
                        name="tuNgay"
                        class="form-control form-control-sm"
                        value="<?= htmlspecialchars($filters['tuNgay'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- ĐẾN NGÀY -->
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">
                        Đến ngày
                    </label>

                    <input
                        type="date"
                        name="denNgay"
                        class="form-control form-control-sm"
                        value="<?= htmlspecialchars($filters['denNgay'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- BUTTON -->
                <div class="col-12 d-flex justify-content-end gap-2">

                    <a href="?route=kiem-ke/index"
                        class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Làm mới
                    </a>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-search me-1"></i>
                        Tìm kiếm
                    </button>

                </div>

            </form>
        </div>
    </div>

    <!-- KẾT QUẢ TRA CỨU -->
    <div class="card shadow-sm border-0 mb-3">

        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">

            <div>
                <span class="fw-bold text-dark small">
                    <i class="bi bi-table me-1"></i>
                    KẾT QUẢ TRA CỨU
                </span>

                <span class="badge bg-primary ms-2">
                    <?= count($items) ?> biên bản
                </span>
            </div>

            <small class="text-muted">
                Dữ liệu báo cáo kiểm kê
            </small>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle mb-0"
                    style="font-size: 13px;">

                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 140px;">Mã biên bản</th>
                            <th style="width: 110px;">Ngày kiểm kê</th>
                            <th>Kho lưu trữ</th>
                            <th>Người lập</th>
                            <th class="text-center" style="width: 110px;">
                                Số mặt hàng
                            </th>
                            <th class="text-end" style="width: 160px;">
                                Tổng chênh lệch
                            </th>
                            <th class="text-center" style="width: 140px;">
                                Trạng thái
                            </th>
                            <th class="text-center" style="width: 150px;">
                                Thao tác
                            </th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($items)): ?>

                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-search fs-2 d-block mb-2"></i>

                                    <div class="fw-semibold">
                                        Không tìm thấy dữ liệu kiểm kê
                                    </div>

                                    <small>
                                        Vui lòng thay đổi điều kiện tìm kiếm và thử lại.
                                    </small>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($items as $item): ?>

                                <?php
                                $badgeClass = 'bg-secondary';
                                $badgeText = $item['trangThai'] ?? '';

                                switch ($item['trangThai'] ?? '') {
                                    case 'DANG_KIEM_KE':
                                        $badgeClass = 'bg-info text-dark';
                                        $badgeText = 'Đang kiểm kê';
                                        break;

                                    case 'CHO_QLK_DUYET':
                                        $badgeClass = 'bg-warning text-dark';
                                        $badgeText = 'Chờ QLK duyệt';
                                        break;

                                    case 'CHO_BGD_DUYET':
                                        $badgeClass = 'bg-warning text-dark';
                                        $badgeText = 'Chờ BGD duyệt';
                                        break;

                                    case 'DA_DUYET':
                                        $badgeClass = 'bg-success';
                                        $badgeText = 'Đã phê duyệt';
                                        break;

                                    case 'TU_CHOI':
                                        $badgeClass = 'bg-danger';
                                        $badgeText = 'Từ chối';
                                        break;
                                }
                                ?>

                                <tr>

                                    <!-- MÃ BIÊN BẢN -->
                                    <td>
                                        <a
                                            href="?route=kiem-ke/detail&id=<?= urlencode($item['maBienBan']) ?>"
                                            class="fw-bold text-primary text-decoration-none">
                                            <?= htmlspecialchars($item['maBienBan'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </td>

                                    <!-- NGÀY KIỂM KÊ -->
                                    <td>
                                        <?php if (!empty($item['ngayKiemKe'])): ?>
                                            <?= htmlspecialchars(
                                                date('d/m/Y', strtotime($item['ngayKiemKe'])),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        <?php else: ?>
                                            --
                                        <?php endif; ?>
                                    </td>

                                    <!-- KHO -->
                                    <td>
                                        <span class="fw-semibold text-dark">
                                            <?= htmlspecialchars($item['tenKho'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </span>

                                        <small class="text-muted d-block">
                                            <?= htmlspecialchars($item['maKho'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </td>

                                    <!-- NGƯỜI LẬP -->
                                    <td>
                                        <?= htmlspecialchars(
                                            $item['tenNhanVienLap'] ?? $item['maNhanVienLap'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <!-- SỐ MẶT HÀNG -->
                                    <td class="text-center">
                                        <span class="badge bg-secondary">
                                            <?= (int) ($item['soMatHang'] ?? 0) ?> SKU
                                        </span>
                                    </td>

                                    <!-- TỔNG CHÊNH LỆCH -->
                                    <td class="text-end fw-bold">
                                        <?= function_exists('formatSo')
                                            ? formatSo((float) ($item['tongGiaTriChenhLech'] ?? 0), true)
                                            : number_format((float) ($item['tongGiaTriChenhLech'] ?? 0), 0, ',', '.') ?>
                                    </td>

                                    <!-- TRẠNG THÁI -->
                                    <td class="text-center">
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <!-- THAO TÁC -->
                                    <td class="text-center">

                                        <a
                                            href="?route=kiem-ke/detail&id=<?= urlencode($item['maBienBan']) ?>"
                                            class="btn btn-outline-primary btn-sm py-1 px-2"
                                            title="Xem chi tiết">
                                            <i class="bi bi-eye me-1"></i>
                                            Chi tiết
                                        </a>

                                        <?php if ($canWrite && ($item['trangThai'] ?? '') === 'DANG_KIEM_KE'): ?>

                                            <a
                                                href="?route=kiem-ke/update&id=<?= urlencode($item['maBienBan']) ?>"
                                                class="btn btn-success btn-sm py-1 px-2 ms-1"
                                                title="Cập nhật chênh lệch">
                                                <i class="bi bi-calculator"></i>
                                            </a>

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

    <!-- GHI CHÚ -->
    <div class="text-muted small">
        <i class="bi bi-info-circle me-1"></i>
        Chức năng tra cứu chỉ hiển thị dữ liệu, không làm thay đổi thông tin biên bản kiểm kê trong cơ sở dữ liệu.
    </div>

</div>