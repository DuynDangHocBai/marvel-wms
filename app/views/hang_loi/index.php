<?php
/**
 * View: Danh sách đề xuất xử lý hàng lỗi hỏng (Chuẩn KiotViet ERP)
 * @var array $items Danh sách đề xuất
 * @var array $filters Dữ liệu bộ lọc
 * @var bool $canCreate Quyền tạo mới đề xuất
 */
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Đề xuất xử lý hàng lỗi</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Đề xuất xử lý hàng lỗi</h4>
            <small class="text-muted">Quản lý phương án xử lý hàng lỗi bao bì, hỏng chất lượng hoặc cận date lưu kho</small>
        </div>
        <div>
            <?php if ($canCreate): ?>
                <a href="?route=hang-loi/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Lập đề xuất mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="hang-loi/index">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mã đề xuất / Lý do</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Nhập mã DXLH, lý do..." value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Phương án xử lý</label>
                    <select name="phuongAn" class="form-select form-select-sm">
                        <option value="">-- Tất cả phương án --</option>
                        <option value="TIEU_HUY" <?= ($filters['phuongAn'] ?? '') === 'TIEU_HUY' ? 'selected' : '' ?>>Tiêu hủy</option>
                        <option value="TRA_NCC" <?= ($filters['phuongAn'] ?? '') === 'TRA_NCC' ? 'selected' : '' ?>>Trả lại nhà cung cấp</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái đề xuất</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_XU_LY" <?= ($filters['trangThai'] ?? '') === 'CHO_XU_LY' ? 'selected' : '' ?>>Chờ xử lý</option>
                        <option value="CHO_BGD_DUYET" <?= ($filters['trangThai'] ?? '') === 'CHO_BGD_DUYET' ? 'selected' : '' ?>>Chờ BGD duyệt</option>
                        <option value="DA_DUYET" <?= ($filters['trangThai'] ?? '') === 'DA_DUYET' ? 'selected' : '' ?>>Đã duyệt</option>
                        <option value="TU_CHOI" <?= ($filters['trangThai'] ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>Từ chối</option>
                        <option value="DA_XU_LY" <?= ($filters['trangThai'] ?? '') === 'DA_XU_LY' ? 'selected' : '' ?>>Đã xử lý</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-5">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng ngày lập</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;"><i class="bi bi-search me-1"></i> Lọc</button>
                    <a href="?route=hang-loi/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- KẾT QUẢ TRA CỨU -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i> Danh sách đề xuất xử lý hàng lỗi</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($items)) ?> đề xuất</span>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;" onclick="exportHangLoiCsv()">
                    <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 170px;">Mã đề xuất</th>
                            <th style="width: 130px;">Ngày lập</th>
                            <th>Người lập</th>
                            <th style="width: 150px;">Phương án</th>
                            <th>Lý do xử lý</th>
                            <th class="text-center" style="width: 100px;">Số SKU</th>
                            <th class="text-end" style="width: 150px;">Tổng giá trị</th>
                            <th class="text-center" style="width: 130px;">Trạng thái</th>
                            <th class="text-center" style="width: 110px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1 text-muted"></i>
                                    Không tìm thấy đề xuất xử lý hàng lỗi hỏng nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <a href="?route=hang-loi/detail&id=<?= urlencode($item['maDeXuat']) ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= htmlspecialchars($item['maDeXuat']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['ngayLap']))) ?></td>
                                    <td><?= htmlspecialchars($item['tenNhanVienLap'] ?? $item['maNhanVienLap']) ?></td>
                                    <td>
                                        <?php if ($item['phuongAn'] === 'TIEU_HUY'): ?>
                                            <span class="badge bg-danger">Tiêu hủy</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary">Trả lại NCC</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($item['lyDo']) ?>">
                                            <?= htmlspecialchars($item['lyDo']) ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border"><?= (int)$item['soMatHang'] ?> SKU</span>
                                    </td>
                                    <td class="text-end fw-bold text-danger">
                                        <?= formatSo((float)$item['tongGiaTri'], true) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $badgeClass = 'bg-secondary';
                                        $badgeText = $item['trangThai'];
                                        switch ($item['trangThai']) {
                                            case 'CHO_XU_LY':
                                                $badgeClass = 'bg-warning text-dark';
                                                $badgeText = 'Chờ xử lý';
                                                break;
                                            case 'CHO_BGD_DUYET':
                                                $badgeClass = 'bg-warning text-dark';
                                                $badgeText = 'Chờ BGD duyệt';
                                                break;
                                            case 'DA_DUYET':
                                                $badgeClass = 'bg-success';
                                                $badgeText = 'Đã duyệt';
                                                break;
                                            case 'TU_CHOI':
                                                $badgeClass = 'bg-danger';
                                                $badgeText = 'Từ chối';
                                                break;
                                            case 'DA_XU_LY':
                                                $badgeClass = 'bg-info text-dark';
                                                $badgeText = 'Đã xử lý';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($badgeText) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=hang-loi/detail&id=<?= urlencode($item['maDeXuat']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2" title="Xem chi tiết">
                                            <i class="bi bi-eye me-1"></i> Xem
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

<script>
function exportHangLoiCsv() {
    const u = new URL(window.location.href);
    u.searchParams.set('export', '1');
    u.searchParams.delete('page');
    window.location.href = u.toString();
}
</script>
