<?php
/**
 * View: Danh sách phân bổ số lượng tồn kho (Chuẩn KiotViet ERP)
 * @var string $activeTab Tab đang xem ('pending' hoặc 'history')
 * @var string $keyword Từ khóa tìm kiếm
 * @var string $maKho Mã kho lọc
 * @var string $trangThai Trạng thái lọc
 * @var array $pendingOrders Danh sách lệnh chờ phân bổ
 * @var array $history Danh sách lịch sử phiếu phân bổ
 * @var array $warehouses Danh mục kho
 * @var bool $canCreate Người dùng có quyền tạo phiếu không
 */
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER BOX -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Phân bổ số lượng</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phân bổ số lượng nguyên vật liệu lưu kho</h4>
            <small class="text-muted">Phân bổ tồn kho khả dụng theo lô và vị trí cho các lệnh sản xuất đã phát hành theo chuẩn FEFO</small>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canCreate): ?>
                <a href="?route=phan-bo/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Lập phiếu phân bổ mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- TABS ĐIỀU HƯỚNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body p-2">
            <ul class="nav nav-pills">
                <li class="nav-item">
                    <a href="?route=phan-bo/index&tab=pending" class="nav-link py-1 px-3 <?= $activeTab === 'pending' ? 'active bg-primary' : 'text-dark' ?>">
                        <i class="bi bi-hourglass-split me-1"></i> Lệnh chờ phân bổ
                        <span class="badge bg-light text-dark ms-1"><?= count($pendingOrders) ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?route=phan-bo/index&tab=history" class="nav-link py-1 px-3 <?= $activeTab === 'history' ? 'active bg-primary' : 'text-dark' ?>">
                        <i class="bi bi-clock-history me-1"></i> Lịch sử phiếu phân bổ
                        <span class="badge bg-light text-dark ms-1"><?= count($history) ?></span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-funnel me-1"></i> ĐIỀU KIỆN TRA CỨU</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="phan-bo/index">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">

                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã lệnh, kế hoạch, xưởng, kho..." value="<?= htmlspecialchars($keyword) ?>">
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho nguồn</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= $maKho === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($wh['tenKho']) ?> (<?= htmlspecialchars($wh['maKho']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <?php if ($activeTab === 'history'): ?>
                            <option value="HOAN_THANH" <?= $trangThai === 'HOAN_THANH' ? 'selected' : '' ?>>Hoàn thành</option>
                            <option value="DANG_PHAN_BO" <?= $trangThai === 'DANG_PHAN_BO' ? 'selected' : '' ?>>Đang phân bổ</option>
                            <option value="HUY" <?= $trangThai === 'HUY' ? 'selected' : '' ?>>Đã hủy</option>
                        <?php else: ?>
                            <option value="DA_PHAT" <?= $trangThai === 'DA_PHAT' ? 'selected' : '' ?>>Đã phát lệnh (Chờ phân bổ)</option>
                            <option value="DANG_PHAN_BO" <?= $trangThai === 'DANG_PHAN_BO' ? 'selected' : '' ?>>Đang phân bổ dở dang</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-search me-1"></i> Lọc</button>
                    <a href="?route=phan-bo/index&tab=<?= htmlspecialchars($activeTab) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- KẾT QUẢ TRA CỨU -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold text-dark small"><i class="bi bi-table me-1"></i> KẾT QUẢ DANH SÁCH</span>
                <span class="badge bg-primary ms-2">
                    <?= $activeTab === 'pending' ? count($pendingOrders) . ' lệnh chờ phân bổ' : count($history) . ' phiếu phân bổ' ?>
                </span>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="alert('Tính năng Xuất Excel: Đang cập nhật')">
                    <i class="bi bi-file-earmark-excel me-1"></i> Xuất file
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> In
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <?php if ($activeTab === 'pending'): ?>
                    <!-- BẢNG TAB 1: LỆNH CHỜ PHÂN BỔ -->
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 140px;">Mã Lệnh SX</th>
                                <th>Kế hoạch / Phân xưởng</th>
                                <th>Thời gian sản xuất</th>
                                <th class="text-center">Loại NVL</th>
                                <th class="text-end">Tổng cần cấp</th>
                                <th class="text-end">Đã phân bổ</th>
                                <th class="text-end">Còn thiếu</th>
                                <th class="text-center" style="width: 130px;">Trạng thái</th>
                                <th class="text-center" style="width: 140px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pendingOrders)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                                        Hiện không có lệnh sản xuất nào đang chờ phân bổ nguyên vật liệu.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pendingOrders as $order): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-primary"><?= htmlspecialchars($order['maLenhSX']) ?></strong>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($order['maKeHoach']) ?></div>
                                            <small class="text-muted"><i class="bi bi-building-gear me-1"></i><?= htmlspecialchars($order['tenXuong'] ?? $order['maXuong']) ?></small>
                                        </td>
                                        <td>
                                            <div class="small"><?= date('d/m/Y', strtotime($order['ngayBatDau'])) ?> → <?= date('d/m/Y', strtotime($order['ngayHoanThanh'])) ?></div>
                                            <small class="text-muted">Lập: <?= date('d/m/Y', strtotime($order['ngayLap'])) ?></small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $order['soLoaiNVLDaDu'] == $order['tongLoaiNVL'] ? 'bg-success' : 'bg-warning text-dark' ?>">
                                                <?= $order['soLoaiNVLDaDu'] ?> / <?= $order['tongLoaiNVL'] ?> loại đủ
                                            </span>
                                        </td>
                                        <td class="text-end"><?= formatSo($order['tongCanCap']) ?></td>
                                        <td class="text-end text-success fw-semibold"><?= formatSo($order['tongDaPhanBo']) ?></td>
                                        <td class="text-end fw-bold text-danger"><?= formatSo($order['tongConThieu']) ?></td>
                                        <td class="text-center">
                                            <?php if ($order['trangThai'] === 'DA_PHAT'): ?>
                                                <span class="badge bg-warning text-dark">Chờ phân bổ</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-dark">Đang phân bổ</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($canCreate): ?>
                                                <a href="?route=phan-bo/create&order_id=<?= urlencode($order['maLenhSX']) ?>" class="btn btn-success btn-sm py-1 px-2">
                                                    <i class="bi bi-pie-chart me-1"></i> Phân bổ ngay
                                                </a>
                                            <?php else: ?>
                                                <a href="?route=lenh-san-xuat/detail&id=<?= urlencode($order['maLenhSX']) ?>" class="btn btn-outline-secondary btn-sm py-1 px-2">
                                                    <i class="bi bi-eye me-1"></i> Xem LSX
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- BẢNG TAB 2: LỊCH SỬ PHIẾU PHÂN BỔ -->
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 150px;">Mã phiếu</th>
                                <th>Thời gian phân bổ</th>
                                <th>Lệnh sản xuất</th>
                                <th>Kho nguồn xuất</th>
                                <th class="text-center">Số lô / Vị trí</th>
                                <th class="text-end">Tổng SL phân bổ</th>
                                <th>Người thực hiện</th>
                                <th class="text-center" style="width: 120px;">Trạng thái</th>
                                <th class="text-center" style="width: 120px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                        Chưa có phiếu phân bổ số lượng nào được tạo.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $item): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-primary"><?= htmlspecialchars($item['maPhieuPhanBo']) ?></strong>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($item['ngayPhanBo'])) ?></td>
                                        <td>
                                            <a href="?route=lenh-san-xuat/detail&id=<?= urlencode($item['maLenhSX']) ?>" class="fw-bold text-decoration-none">
                                                <?= htmlspecialchars($item['maLenhSX']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($item['tenKhoNguon']) ?></span>
                                            <small class="text-muted d-block"><?= htmlspecialchars($item['maKhoNguon']) ?></small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary"><?= (int)$item['soDongPhanBo'] ?> vị trí</span>
                                        </td>
                                        <td class="text-end fw-bold text-success">
                                            <?= formatSo($item['tongSoLuongPhanBo']) ?>
                                        </td>
                                        <td><?= htmlspecialchars($item['tenNhanVien'] ?? $item['maNhanVien']) ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-success">Hoàn thành</span>
                                        </td>
                                        <td class="text-center">
                                            <a href="?route=phan-bo/detail&id=<?= urlencode($item['maPhieuPhanBo']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
                                                <i class="bi bi-eye me-1"></i> Chi tiết
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
