<?php
/**
 * View: Danh sách điều phối nhập kho (Chuẩn KiotViet ERP)
 * @var string $activeTab Tab đang xem ('pending' hoặc 'all')
 * @var string $keyword Từ khóa lọc
 * @var string $maKho Mã kho lọc
 * @var string $trangThai Trạng thái lọc
 * @var array $pendingList Danh sách phiếu nhập chờ điều phối
 * @var array $allList Danh sách tất cả phiếu nhập
 * @var array $warehouses Danh mục kho
 * @var bool $canCreate Quyền tạo lệnh điều phối
 */
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Điều phối nhập kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Điều phối nhập kho lưu trữ hàng hóa</h4>
            <small class="text-muted">Phân bổ kho, khu vực và vị trí lưu trữ (ô/kệ) cho các lô hàng đã kiểm tra đạt chuẩn</small>
        </div>
        <div>
            <?php if (\App\Core\Auth::can('de-nghi-dieu-phoi', 'index')): ?>
                <a href="?route=de-nghi-dieu-phoi/index" class="btn btn-outline-primary btn-sm me-2">
                    <i class="bi bi-file-earmark-check me-1"></i> Đề nghị / Phiếu nhập chờ duyệt
                </a>
            <?php endif; ?>
            <?php if ($canCreate): ?>
                <a href="?route=dieu-phoi/create" class="btn btn-success btn-sm">
                    <i class="bi bi-arrow-left-right me-1"></i> Lập lệnh điều phối mới
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- TABS ĐIỀU HƯỚNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body p-2">
            <ul class="nav nav-pills">
                <li class="nav-item">
                    <a href="?route=dieu-phoi/index&tab=pending" class="nav-link py-1 px-3 <?= $activeTab === 'pending' ? 'active bg-primary' : 'text-dark' ?>">
                        <i class="bi bi-hourglass-split me-1"></i> Chờ điều phối
                        <span class="badge bg-light text-dark ms-1"><?= count($pendingList) ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?route=dieu-phoi/index&tab=all" class="nav-link py-1 px-3 <?= $activeTab === 'all' ? 'active bg-primary' : 'text-dark' ?>">
                        <i class="bi bi-collection me-1"></i> Tất cả phiếu nhập
                        <span class="badge bg-light text-dark ms-1"><?= count($allList) ?></span>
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
                <input type="hidden" name="route" value="dieu-phoi/index">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">

                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã phiếu, đơn mua, nhà cung cấp..." value="<?= htmlspecialchars($keyword) ?>">
                </div>

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho tiếp nhận</label>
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
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái phiếu nhập</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_DIEU_PHOI" <?= $trangThai === 'CHO_DIEU_PHOI' ? 'selected' : '' ?>>Chờ điều phối</option>
                        <option value="DA_DIEU_PHOI" <?= $trangThai === 'DA_DIEU_PHOI' ? 'selected' : '' ?>>Đã điều phối</option>
                        <option value="DA_NHAP" <?= $trangThai === 'DA_NHAP' ? 'selected' : '' ?>>Đã nhập kho</option>
                        <option value="HUY" <?= $trangThai === 'HUY' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-search me-1"></i> Lọc</button>
                    <a href="?route=dieu-phoi/index&tab=<?= htmlspecialchars($activeTab) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                    <?= $activeTab === 'pending' ? count($pendingList) . ' phiếu chờ điều phối' : count($allList) . ' phiếu nhập kho' ?>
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
                    <!-- TAB 1: DANH SÁCH CHỜ ĐIỀU PHỐI -->
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 140px;">Mã phiếu nhập</th>
                                <th>Kho tiếp nhận</th>
                                <th>Nguồn nhập / NCC</th>
                                <th>Ngày lập</th>
                                <th class="text-end">Số dòng</th>
                                <th class="text-end">Tổng số lượng</th>
                                <th class="text-end">Thể tích (m³)</th>
                                <th class="text-center" style="width: 130px;">Trạng thái</th>
                                <th class="text-center" style="width: 150px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pendingList)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                                        Hiện không có phiếu nhập nào đang chờ điều phối vị trí.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pendingList as $item): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-primary"><?= htmlspecialchars($item['maPhieuNhap']) ?></strong>
                                            <?php if (!empty($item['maDonMua'])): ?>
                                                <small class="text-muted d-block"><?= htmlspecialchars($item['maDonMua']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($item['tenKho']) ?></span>
                                            <small class="text-muted d-block"><?= htmlspecialchars($item['maKho']) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($item['tenNCC'] ?: 'Nhập từ xưởng sản xuất') ?>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($item['ngayLap'])) ?></td>
                                        <td class="text-end"><?= (int)$item['soDongHang'] ?></td>
                                        <td class="text-end fw-bold"><?= formatSo($item['tongSoLuong']) ?></td>
                                        <td class="text-end text-muted"><?= formatSo($item['tongTheTich']) ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-warning text-dark">Chờ điều phối</span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($canCreate): ?>
                                                <a href="?route=dieu-phoi/create&req_id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-success btn-sm py-1 px-2">
                                                    <i class="bi bi-arrow-left-right me-1"></i> Điều phối vị trí
                                                </a>
                                            <?php else: ?>
                                                <a href="?route=dieu-phoi/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-outline-secondary btn-sm py-1 px-2">
                                                    <i class="bi bi-eye me-1"></i> Xem chi tiết
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- TAB 2: TẤT CẢ PHIẾU NHẬP KHO -->
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 140px;">Mã phiếu nhập</th>
                                <th>Kho tiếp nhận</th>
                                <th>Nguồn nhập / NCC</th>
                                <th>Thời gian lập</th>
                                <th class="text-end">Tổng số lượng</th>
                                <th>Lệnh điều phối</th>
                                <th class="text-center" style="width: 130px;">Trạng thái</th>
                                <th class="text-center" style="width: 120px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($allList)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Chưa có dữ liệu phiếu nhập kho.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($allList as $item): ?>
                                    <tr>
                                        <td><strong class="text-primary"><?= htmlspecialchars($item['maPhieuNhap']) ?></strong></td>
                                        <td><span class="fw-semibold text-dark"><?= htmlspecialchars($item['tenKho']) ?></span></td>
                                        <td><?= htmlspecialchars($item['tenNCC'] ?: 'Xưởng sản xuất') ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($item['ngayLap'])) ?></td>
                                        <td class="text-end fw-bold"><?= formatSo($item['tongSoLuong']) ?></td>
                                        <td>
                                            <?php if (!empty($item['maLenhDieuPhoi'])): ?>
                                                <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode($item['maLenhDieuPhoi']) ?>" class="fw-bold text-decoration-none">
                                                    <?= htmlspecialchars($item['maLenhDieuPhoi']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($item['trangThai'] === 'DA_DIEU_PHOI'): ?>
                                                <span class="badge bg-info text-dark">Đã điều phối</span>
                                            <?php elseif ($item['trangThai'] === 'DA_NHAP'): ?>
                                                <span class="badge bg-success">Đã nhập kho</span>
                                            <?php elseif ($item['trangThai'] === 'CHO_DIEU_PHOI'): ?>
                                                <span class="badge bg-warning text-dark">Chờ điều phối</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?= htmlspecialchars($item['trangThai']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="?route=dieu-phoi/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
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
