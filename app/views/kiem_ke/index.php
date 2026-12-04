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
                            Kiểm định &amp; Xử lý
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="?route=kiem-ke/index" class="text-decoration-none">
                            Kiểm kê hàng hóa
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        Kiểm kê &amp; Chênh lệch kho
                    </li>
                </ol>
            </nav>

            <h4 class="mb-1 fw-bold text-dark">
                <i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i>
                Kiểm kê &amp; Chênh lệch kho
            </h4>

            <small class="text-muted">
                Tìm kiếm, theo dõi và xem chi tiết các biên bản kiểm kê hàng hóa trong kho.
            </small>
        </div>

        <div class="d-flex gap-2">
            <?php if (!empty($canCreate)): ?>
                <a href="?route=kiem-ke/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>
                    + Lập biên bản kiểm kê
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm border-0 mb-3">

        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;">
                <i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i>
                Điều kiện tra cứu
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
                            Từ chối duyệt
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
                <span class="fw-bold small" style="color: #1e293b;">
                    <i class="bi bi-table me-1"></i>
                    Danh sách biên bản kiểm kê
                </span>

                <span class="badge rounded-pill bg-light text-secondary border ms-2">
                    <?= (int)($pagination['totalRecords'] ?? count($items)) ?> biên bản
                </span>
            </div>

            <?php
                $exportParams = array_filter([
                    'route'     => 'kiem-ke/index',
                    'export'    => '1',
                    'keyword'   => $filters['keyword'] ?? '',
                    'maKho'     => $filters['maKho'] ?? '',
                    'trangThai' => $filters['trangThai'] ?? '',
                    'tuNgay'    => $filters['tuNgay'] ?? '',
                    'denNgay'   => $filters['denNgay'] ?? '',
                ], static fn($v) => $v !== '');
            ?>
            <a href="?<?= htmlspecialchars(http_build_query($exportParams), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>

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
                                        $badgeText = 'Từ chối duyệt';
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
                                        <span class="badge rounded-pill bg-light text-dark border">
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
                                            Xem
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

    <!-- GHI CHÚ -->
    <div class="text-muted small">
        <i class="bi bi-info-circle me-1"></i>
        Chức năng tra cứu chỉ hiển thị dữ liệu, không làm thay đổi thông tin biên bản kiểm kê trong cơ sở dữ liệu.
    </div>

</div>