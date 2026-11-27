<?php
/**
 * View: Danh sách lệnh điều phối xuất chờ lập phiếu & phiếu xuất kho đã lập (Chuẩn KiotViet ERP)
 * @var string $activeTab 'pending' | 'history'
 * @var array $filters
 * @var array $pendingOrders
 * @var array $history
 * @var array $warehouses
 * @var array $loaiXuatList
 * @var bool $canCreate
 */
$noiNhanLabel = [
    'LENH_SAN_XUAT' => 'Lệnh sản xuất',
    'DON_HANG'      => 'Đơn hàng',
    'KHO'           => 'Kho',
];
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Phiếu xuất kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lập phiếu xuất kho</h4>
            <small class="text-muted">Thực hiện xuất kho theo lệnh điều phối xuất của Quản lý kho và cập nhật tồn kho</small>
        </div>
        <div>
            <?php if ($canCreate): ?>
                <a href="?route=phieu-xuat/create" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Lập phiếu xuất kho
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- TABS -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body p-2">
            <ul class="nav nav-pills">
                <li class="nav-item">
                    <a href="?route=phieu-xuat/index&tab=pending" class="nav-link py-1 px-3 <?= $activeTab === 'pending' ? 'active bg-primary' : 'text-dark' ?>">
                        <i class="bi bi-hourglass-split me-1"></i> Lệnh điều phối chờ xuất
                        <span class="badge bg-light text-dark ms-1"><?= count($pendingOrders) ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?route=phieu-xuat/index&tab=history" class="nav-link py-1 px-3 <?= $activeTab === 'history' ? 'active bg-primary' : 'text-dark' ?>">
                        <i class="bi bi-clock-history me-1"></i> Phiếu xuất đã lập
                        <span class="badge bg-light text-dark ms-1"><?= count($history) ?></span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- BỘ LỌC -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-funnel me-1"></i> ĐIỀU KIỆN TRA CỨU</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="phieu-xuat/index">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">

                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho xuất</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= $filters['maKho'] === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($activeTab === 'history'): ?>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa</label>
                        <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã phiếu, mã lệnh, người lập..." value="<?= htmlspecialchars($filters['keyword']) ?>">
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Loại xuất</label>
                        <select name="loaiXuat" class="form-select form-select-sm">
                            <option value="">-- Tất cả --</option>
                            <?php foreach ($loaiXuatList as $code => $label): ?>
                                <option value="<?= $code ?>" <?= $filters['loaiXuat'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ngày lập</label>
                        <div class="d-flex gap-1">
                            <input type="date" name="tuNgay" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['tuNgay']) ?>">
                            <input type="date" name="denNgay" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['denNgay']) ?>">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="col-md-2 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-search me-1"></i> Lọc</button>
                    <a href="?route=phieu-xuat/index&tab=<?= htmlspecialchars($activeTab) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- KẾT QUẢ -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold text-dark small"><i class="bi bi-table me-1"></i> KẾT QUẢ DANH SÁCH</span>
                <span class="badge bg-primary ms-2">
                    <?= $activeTab === 'pending' ? count($pendingOrders) . ' lệnh chờ xuất' : count($history) . ' phiếu xuất' ?>
                </span>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i> In</button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <?php if ($activeTab === 'pending'): ?>
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 150px;">Lệnh điều phối</th>
                                <th style="width: 130px;">Ngày phát lệnh</th>
                                <th>Kho xuất</th>
                                <th>Nơi nhận</th>
                                <th class="text-center">Số dòng</th>
                                <th class="text-end">SL cần xuất</th>
                                <th>Người phát lệnh</th>
                                <th class="text-center" style="width: 140px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pendingOrders)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                                        Hiện không có lệnh điều phối xuất nào đang chờ lập phiếu.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pendingOrders as $o): ?>
                                    <tr>
                                        <td><strong class="text-primary"><?= htmlspecialchars($o['maPhieuPhanBo']) ?></strong></td>
                                        <td><?= date('d/m/Y H:i', strtotime($o['ngayPhanBo'])) ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($o['tenKho']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($o['maKhoNguon']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($o['maNoiNhan'] ?? '—') ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($noiNhanLabel[$o['loaiNoiNhan']] ?? $o['loaiNoiNhan']) ?></small>
                                        </td>
                                        <td class="text-center"><span class="badge bg-secondary"><?= (int)$o['soDong'] ?> dòng</span></td>
                                        <td class="text-end fw-bold"><?= formatSo($o['tongCanXuat']) ?></td>
                                        <td><?= htmlspecialchars($o['tenNguoiPhatLenh'] ?? $o['maNhanVien']) ?></td>
                                        <td class="text-center">
                                            <?php if ($canCreate): ?>
                                                <a href="?route=phieu-xuat/create&order=<?= urlencode($o['maPhieuPhanBo']) ?>" class="btn btn-success btn-sm py-1 px-2">
                                                    <i class="bi bi-box-arrow-right me-1"></i> Lập phiếu
                                                </a>
                                            <?php else: ?>
                                                <a href="?route=phan-bo/detail&id=<?= urlencode($o['maPhieuPhanBo']) ?>" class="btn btn-outline-secondary btn-sm py-1 px-2">
                                                    <i class="bi bi-eye me-1"></i> Xem lệnh
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 150px;">Mã phiếu xuất</th>
                                <th style="width: 130px;">Ngày xuất</th>
                                <th>Loại xuất</th>
                                <th>Kho xuất</th>
                                <th>Lệnh điều phối</th>
                                <th class="text-end">Tổng SL xuất</th>
                                <th class="text-end">Tổng giá trị</th>
                                <th>Người lập</th>
                                <th class="text-center" style="width: 110px;">Trạng thái</th>
                                <th class="text-center" style="width: 100px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                        Chưa có phiếu xuất kho nào phù hợp.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $p): ?>
                                    <tr>
                                        <td>
                                            <a href="?route=phieu-xuat/detail&id=<?= urlencode($p['maPhieuXuat']) ?>" class="fw-bold text-primary text-decoration-none">
                                                <?= htmlspecialchars($p['maPhieuXuat']) ?>
                                            </a>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($p['ngayXuat'] ?? $p['ngayLap'])) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($loaiXuatList[$p['loaiXuat']] ?? $p['loaiXuat']) ?></span></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($p['tenKho']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($p['maKho']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($p['maChungTuThamChieu'] ?? '—') ?></td>
                                        <td class="text-end fw-semibold"><?= formatSo($p['tongSoLuong']) ?></td>
                                        <td class="text-end fw-bold text-danger"><?= formatSo($p['tongGiaTri'], true) ?></td>
                                        <td><?= htmlspecialchars($p['tenNhanVienLap'] ?? $p['maNhanVienLap']) ?></td>
                                        <td class="text-center">
                                            <?php if ($p['trangThai'] === 'DA_XUAT'): ?>
                                                <span class="badge bg-success">Đã xuất</span>
                                            <?php elseif ($p['trangThai'] === 'CHO_XUAT'): ?>
                                                <span class="badge bg-warning text-dark">Chờ xuất</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Đã hủy</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="?route=phieu-xuat/detail&id=<?= urlencode($p['maPhieuXuat']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
                                                <i class="bi bi-eye"></i> Xem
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
