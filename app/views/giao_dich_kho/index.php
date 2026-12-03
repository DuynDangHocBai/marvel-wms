<?php
$loaiLabels = [
    'NHAP'               => ['label' => 'Nhập kho', 'badge' => 'success'],
    'XUAT'               => ['label' => 'Xuất kho', 'badge' => 'danger'],
    'DIEU_CHUYEN'        => ['label' => 'Điều chuyển', 'badge' => 'info'],
    'PHAN_BO_GIU_CHO'    => ['label' => 'Phân bổ giữ chỗ', 'badge' => 'warning'],
    'DIEU_CHINH_KIEM_KE' => ['label' => 'Điều chỉnh kiểm kê', 'badge' => 'secondary'],
];
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><?= htmlspecialchars($pageTitle ?? 'Tìm kiếm giao dịch xuất nhập kho') ?></h4>
        <a href="?route=giao-dich-kho/index" class="btn btn-outline-secondary btn-sm">Làm mới bộ lọc</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Số giao dịch tìm thấy</div>
                    <div class="fs-5 fw-bold"><?= number_format((int)($summary['tongGiaoDich'] ?? 0)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Tổng lượng phát sinh tăng / nhập</div>
                    <div class="fs-5 fw-bold text-success"><?= number_format((float)($summary['tongNhap'] ?? 0), 3) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Tổng lượng phát sinh giảm / xuất</div>
                    <div class="fs-5 fw-bold text-danger"><?= number_format((float)($summary['tongXuat'] ?? 0), 3) ?></div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="" class="card shadow-sm mb-3">
        <input type="hidden" name="route" value="giao-dich-kho/index">
        <div class="card-body row g-3">
            <div class="col-md-3">
                <label class="form-label">Từ khóa (Chứng từ / SKU / Lô)</label>
                <input type="text" name="keyword" class="form-control"
                       value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>"
                       placeholder="VD: YCN2610, NVL001, BM8-2609...">
            </div>

            <div class="col-md-2">
                <label class="form-label">Loại giao dịch</label>
                <select name="loaiGiaoDich" class="form-select">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($loaiLabels as $key => $info): ?>
                        <option value="<?= $key ?>" <?= (($filters['loaiGiaoDich'] ?? '') === $key) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($info['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Kho</label>
                <select name="maKho" class="form-select">
                    <option value="">-- Tất cả kho --</option>
                    <?php foreach (($warehouses ?? []) as $wh): ?>
                        <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= (($filters['maKho'] ?? '') === $wh['maKho']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Mặt hàng (SKU)</label>
                <select name="maSKU" class="form-select">
                    <option value="">-- Tất cả SKU --</option>
                    <?php foreach (($products ?? []) as $prod): ?>
                        <option value="<?= htmlspecialchars($prod['maSKU']) ?>" <?= (($filters['maSKU'] ?? '') === $prod['maSKU']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($prod['maSKU'] . ' - ' . $prod['tenHang']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Khoảng ngày (Từ ngày - Đến ngày)</label>
                <div class="input-group">
                    <input type="date" name="tuNgay" class="form-control" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>">
                    <input type="date" name="denNgay" class="form-control" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>">
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <a href="?route=giao-dich-kho/index" class="btn btn-light border">Xóa lọc</a>
                <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã GD</th>
                        <th>Thời gian</th>
                        <th>Loại GD</th>
                        <th>Chứng từ</th>
                        <th>SKU & Tên hàng</th>
                        <th>Số lô</th>
                        <th>Kho / Vị trí</th>
                        <th class="text-end">Thay đổi</th>
                        <th class="text-end">Tồn trước</th>
                        <th class="text-end">Tồn sau</th>
                        <th>Nhân viên</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">
                                Không tìm thấy giao dịch xuất nhập kho phù hợp với điều kiện lọc.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $gd): ?>
                            <?php
                            $type = $gd['loaiGiaoDich'] ?? '';
                            $badgeInfo = $loaiLabels[$type] ?? ['label' => $type, 'badge' => 'secondary'];
                            $delta = (float)($gd['soLuongThayDoi'] ?? 0);
                            ?>
                            <tr>
                                <td>#<?= (int)$gd['maGiaoDich'] ?></td>
                                <td><?= htmlspecialchars($gd['ngayGiaoDich']) ?></td>
                                <td><span class="badge bg-<?= $badgeInfo['badge'] ?>"><?= htmlspecialchars($badgeInfo['label']) ?></span></td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($gd['maChungTu']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($gd['loaiChungTu']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($gd['maSKU']) ?></div>
                                    <div class="small"><?= htmlspecialchars($gd['tenHang']) ?> (<?= htmlspecialchars($gd['donViTinh']) ?>)</div>
                                </td>
                                <td><?= htmlspecialchars($gd['soLo'] ?? $gd['maLo']) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($gd['maKho'] . ' - ' . $gd['tenKho']) ?></div>
                                    <div class="small text-muted">Vị trí: <?= htmlspecialchars($gd['maViTri']) ?></div>
                                </td>
                                <td class="text-end fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= ($delta > 0 ? '+' : '') . number_format($delta, 3) ?>
                                </td>
                                <td class="text-end"><?= number_format((float)$gd['tonTruocGiaoDich'], 3) ?></td>
                                <td class="text-end"><?= number_format((float)$gd['tonSauGiaoDich'], 3) ?></td>
                                <td><?= htmlspecialchars($gd['tenNhanVien'] ?? $gd['maNhanVien']) ?></td>
                                <td class="text-center">
                                    <a href="?route=giao-dich-kho/detail&id=<?= (int)$gd['maGiaoDich'] ?>" class="btn btn-sm btn-outline-primary">
                                        Chi tiết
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