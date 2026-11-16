<?php
/**
 * View: Danh sách biên bản kiểm kê (Chuẩn KiotViet ERP)
 * @var array $items Danh sách biên bản
 * @var array $filters Dữ liệu bộ lọc
 * @var array $khoList Danh sách kho
 * @var bool $canWrite Quyền cập nhật (QLK)
 */
use App\Core\Auth;
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Kiểm kê hàng hóa</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Cập nhật chênh lệch kiểm kê</h4>
            <small class="text-muted">Theo dõi, tính toán và ghi nhận chênh lệch số lượng kiểm kê thực tế so với sổ sách</small>
        </div>
        <div>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="alert('Tính năng Quét mã QR đang phát triển')">
                <i class="bi bi-qr-code-scan me-1"></i> Quét mã
            </button>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-funnel me-1"></i> ĐIỀU KIỆN TRA CỨU</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="kiem-ke/index">

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mã biên bản / Từ khóa</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Nhập mã BB, tên kho..." value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho kiểm kê</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($khoList as $k): ?>
                            <option value="<?= htmlspecialchars($k['maKho']) ?>" <?= ($filters['maKho'] ?? '') === $k['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['maKho'] . ' - ' . $k['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái biên bản</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="DANG_KIEM_KE" <?= ($filters['trangThai'] ?? '') === 'DANG_KIEM_KE' ? 'selected' : '' ?>>Đang kiểm kê (Cần tính)</option>
                        <option value="CHO_QLK_DUYET" <?= ($filters['trangThai'] ?? '') === 'CHO_QLK_DUYET' ? 'selected' : '' ?>>Chờ QLK duyệt (≤ 10tr)</option>
                        <option value="CHO_BGD_DUYET" <?= ($filters['trangThai'] ?? '') === 'CHO_BGD_DUYET' ? 'selected' : '' ?>>Chờ BGD duyệt (> 10tr)</option>
                        <option value="DA_DUYET" <?= ($filters['trangThai'] ?? '') === 'DA_DUYET' ? 'selected' : '' ?>>Đã phê duyệt</option>
                        <option value="TU_CHOI" <?= ($filters['trangThai'] ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>Từ chối</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng ngày kiểm kê</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-md-2 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-search me-1"></i> Lọc</button>
                    <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- KẾT QUẢ TRA CỨU -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold text-dark small"><i class="bi bi-table me-1"></i> KẾT QUẢ DANH SÁCH</span>
                <span class="badge bg-primary ms-2"><?= count($items) ?> biên bản</span>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="alert('Tính năng Xuất Excel đang phát triển')">
                    <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> In
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 140px;">Mã biên bản</th>
                            <th style="width: 110px;">Ngày kiểm kê</th>
                            <th>Kho lưu trữ</th>
                            <th>Người lập</th>
                            <th class="text-center" style="width: 110px;">Số mặt hàng</th>
                            <th class="text-end" style="width: 160px;">Tổng chênh lệch</th>
                            <th class="text-center" style="width: 140px;">Trạng thái</th>
                            <th class="text-center" style="width: 160px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1 text-muted"></i>
                                    Không tìm thấy biên bản kiểm kê nào phù hợp với điều kiện tra cứu.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <a href="?route=kiem-ke/detail&id=<?= urlencode($item['maBienBan']) ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= htmlspecialchars($item['maBienBan']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($item['ngayKiemKe']))) ?></td>
                                    <td>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($item['tenKho'] ?? '') ?></span>
                                        <small class="text-muted d-block"><?= htmlspecialchars($item['maKho']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($item['tenNhanVienLap'] ?? $item['maNhanVienLap']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= (int)$item['soMatHang'] ?> SKU</span>
                                    </td>
                                    <td class="text-end fw-bold">
                                        <?= formatSo((float)$item['tongGiaTriChenhLech'], true) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $badgeClass = 'bg-secondary';
                                        $badgeText = $item['trangThai'];
                                        switch ($item['trangThai']) {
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
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($badgeText) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=kiem-ke/detail&id=<?= urlencode($item['maBienBan']) ?>" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Xem chi tiết">
                                            <i class="bi bi-eye me-1"></i> Chi tiết
                                        </a>
                                        <?php if ($canWrite && $item['trangThai'] === 'DANG_KIEM_KE'): ?>
                                            <a href="?route=kiem-ke/update&id=<?= urlencode($item['maBienBan']) ?>" class="btn btn-success btn-sm py-1 px-2 ms-1" title="Cập nhật chênh lệch">
                                                <i class="bi bi-calculator me-1"></i> Cập nhật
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
</div>
