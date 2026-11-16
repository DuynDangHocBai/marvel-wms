<?php
use App\Core\Auth;

$canCreate = $canCreate ?? false;
$plans = $plans ?? [];
$workshops = $workshops ?? [];
$filters = $filters ?? [];
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: 85vh;">
    <!-- ====================================================================
         1. TIÊU ĐỀ & NÚT HÀNH ĐỘNG CHÍNH
         ==================================================================== -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="color: #1e3a8a;">
                <i class="bi bi-calendar2-range me-2"></i>Kế hoạch sản xuất
            </h4>
            <span class="text-muted small">Quản lý các kế hoạch sản xuất bánh kẹo, theo dõi hạn mức và điều phối giao lệnh</span>
        </div>
        <div>
            <?php if ($canCreate): ?>
                <a href="?route=ke-hoach-san-xuat/create" class="btn text-white px-3 fw-medium shadow-sm" style="background-color: #00a65a; border-color: #00a65a;">
                    <i class="bi bi-plus-lg me-1"></i>+ Thêm kế hoạch mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ====================================================================
         2. CARD BỘ LỌC TÌM KIẾM (KIOTVIET FILTER BAR)
         ==================================================================== -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-center">
                <input type="hidden" name="route" value="ke-hoach-san-xuat/index">

                <!-- Tìm kiếm từ khóa -->
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="keyword" class="form-control form-control-sm border-start-0" 
                               placeholder="Tìm theo mã KHSX, tên xưởng, ghi chú..." 
                               value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                    </div>
                </div>

                <!-- Lọc theo xưởng sản xuất -->
                <div class="col-md-3">
                    <select name="maXuong" class="form-select form-select-sm">
                        <option value="">-- Tất cả xưởng sản xuất --</option>
                        <?php foreach ($workshops as $ws): ?>
                            <option value="<?= htmlspecialchars($ws['maXuong']) ?>" <?= ($filters['maXuong'] ?? '') === $ws['maXuong'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ws['tenXuong']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Lọc theo trạng thái -->
                <div class="col-md-3">
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_DUYET" <?= ($filters['trangThai'] ?? '') === 'CHO_DUYET' ? 'selected' : '' ?>>Chờ duyệt</option>
                        <option value="DA_DUYET" <?= ($filters['trangThai'] ?? '') === 'DA_DUYET' ? 'selected' : '' ?>>Đã duyệt</option>
                        <option value="TU_CHOI" <?= ($filters['trangThai'] ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>Từ chối</option>
                        <option value="DA_HUY" <?= ($filters['trangThai'] ?? '') === 'DA_HUY' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>

                <!-- Nút bấm -->
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-funnel me-1"></i>Lọc
                    </button>
                    <a href="?route=ke-hoach-san-xuat/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- ====================================================================
         3. CARD BẢNG DỮ LIỆU KẾ HOẠCH SẢN XUẤT
         ==================================================================== -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th style="width: 130px;">Mã KHSX</th>
                            <th>Xưởng sản xuất</th>
                            <th class="text-center" style="width: 90px;">Số mặt hàng</th>
                            <th class="text-end" style="width: 120px;">Tổng sản lượng</th>
                            <th class="text-end" style="width: 120px;">Đã giao lệnh</th>
                            <th class="text-end" style="width: 120px;">Còn lại</th>
                            <th style="width: 110px;">Ngày bắt đầu</th>
                            <th style="width: 110px;">Ngày hoàn thành</th>
                            <th class="text-center" style="width: 120px;">Trạng thái</th>
                            <th>Ghi chú</th>
                            <th class="text-center" style="width: 90px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($plans)): ?>
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                                    Không tìm thấy kế hoạch sản xuất nào phù hợp với bộ lọc
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($plans as $p): ?>
                                <?php
                                    $conLai = (float)($p['tongConLai'] ?? 0);
                                    $tongSL = (float)($p['tongSanXuat'] ?? 0);
                                    $daGiao = (float)($p['tongDaGiao'] ?? 0);
                                ?>
                                <tr>
                                    <!-- 1. Mã KHSX -->
                                    <td>
                                        <a href="?route=ke-hoach-san-xuat/detail&id=<?= urlencode($p['maKeHoach']) ?>" class="fw-bold text-decoration-none text-primary">
                                            <?= htmlspecialchars($p['maKeHoach']) ?>
                                        </a>
                                    </td>

                                    <!-- 2. Xưởng sản xuất -->
                                    <td>
                                        <div class="fw-medium text-dark"><?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong']) ?></div>
                                        <div class="text-muted small">Người lập: <?= htmlspecialchars($p['tenNhanVienLap'] ?? $p['maNhanVienLap']) ?></div>
                                    </td>

                                    <!-- 3. Số mặt hàng -->
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border"><?= $p['soMatHang'] ?> SP</span>
                                    </td>

                                    <!-- 4. Tổng sản lượng -->
                                    <td class="text-end fw-bold text-dark">
                                        <?= formatSo($tongSL) ?>
                                    </td>

                                    <!-- 5. Đã giao lệnh -->
                                    <td class="text-end text-muted">
                                        <?= formatSo($daGiao) ?>
                                    </td>

                                    <!-- 6. Còn lại -->
                                    <td class="text-end fw-bold <?= $conLai > 0 ? 'text-primary' : 'text-muted' ?>">
                                        <?= formatSo($conLai) ?>
                                    </td>

                                    <!-- 7. Ngày bắt đầu -->
                                    <td><?= !empty($p['ngayBatDau']) ? date('d/m/Y', strtotime($p['ngayBatDau'])) : '—' ?></td>

                                    <!-- 8. Ngày hoàn thành -->
                                    <td><?= !empty($p['ngayBatDau']) ? date('d/m/Y', strtotime($p['ngayHoanThanh'])) : '—' ?></td>

                                    <!-- 9. Trạng thái -->
                                    <td class="text-center">
                                        <?php if ($p['trangThai'] === 'DA_DUYET'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i>ĐÃ DUYỆT
                                            </span>
                                        <?php elseif ($p['trangThai'] === 'CHO_DUYET'): ?>
                                            <span class="badge bg-warning-subtle text-dark border border-warning px-2 py-1">
                                                <i class="bi bi-hourglass-split me-1"></i>CHỜ DUYỆT
                                            </span>
                                        <?php elseif ($p['trangThai'] === 'TU_CHOI'): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1">
                                                <i class="bi bi-x-circle me-1"></i>TỪ CHỐI
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                                <?= htmlspecialchars($p['trangThai']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 10. Ghi chú -->
                                    <td class="text-muted small" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($p['ghiChu'] ?? '') ?>">
                                        <?= htmlspecialchars($p['ghiChu'] ?? '—') ?>
                                    </td>

                                    <!-- 11. Thao tác -->
                                    <td class="text-center">
                                        <a href="?route=ke-hoach-san-xuat/detail&id=<?= urlencode($p['maKeHoach']) ?>" 
                                           class="btn btn-sm btn-outline-primary py-0 px-2" title="Xem chi tiết">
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
</div>

