<?php
use App\Repositories\GiaoDichKhoRepository;

$loaiOptions = [
    'NHAP'               => 'Nhập kho',
    'XUAT'               => 'Xuất kho',
    'PHAN_BO_GIU_CHO'    => 'Phân bổ giữ chỗ',
    'DIEU_CHUYEN'        => 'Điều chuyển vị trí',
    'DIEU_CHINH_KIEM_KE' => 'Điều chỉnh kiểm kê',
];
$exportUrl = '?route=giao-dich-kho/export' . (!empty($filterQuery) ? '&' . $filterQuery : '');
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tra cứu lịch sử dịch chuyển kho</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Tra cứu lịch sử dịch chuyển kho</h1>
        </div>
    </div>

    <form method="GET" action="" class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <input type="hidden" name="route" value="giao-dich-kho/index">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Tìm kiếm nhanh (Mã phiếu / Số lô)</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>"
                           placeholder="VD: PNK-2612-0001, PXK-..., LOT-SP001...">
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho / Vị trí nguồn (Xuất phát)</label>
                    <select name="nguon" class="form-select form-select-sm">
                        <option value="">-- Tất cả nguồn --</option>
                        <optgroup label="Theo Kho">
                            <?php foreach (($warehouses ?? []) as $wh): ?>
                                <?php $val = 'kho:' . $wh['maKho']; ?>
                                <option value="<?= htmlspecialchars($val) ?>" <?= (($filters['nguon'] ?? '') === $val) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Theo Vị trí">
                            <?php foreach (($locations ?? []) as $loc): ?>
                                <?php $val = 'vt:' . $loc['maViTri']; ?>
                                <option value="<?= htmlspecialchars($val) ?>" <?= (($filters['nguon'] ?? '') === $val) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($loc['maViTri'] . ' (' . $loc['maKho'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho / Vị trí đích (Tiếp nhận)</label>
                    <select name="dich" class="form-select form-select-sm">
                        <option value="">-- Tất cả đích --</option>
                        <optgroup label="Theo Kho">
                            <?php foreach (($warehouses ?? []) as $wh): ?>
                                <?php $val = 'kho:' . $wh['maKho']; ?>
                                <option value="<?= htmlspecialchars($val) ?>" <?= (($filters['dich'] ?? '') === $val) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Theo Vị trí">
                            <?php foreach (($locations ?? []) as $loc): ?>
                                <?php $val = 'vt:' . $loc['maViTri']; ?>
                                <option value="<?= htmlspecialchars($val) ?>" <?= (($filters['dich'] ?? '') === $val) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($loc['maViTri'] . ' (' . $loc['maKho'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mặt hàng / SKU</label>
                    <select name="maSKU" class="form-select form-select-sm">
                        <option value="">-- Tất cả mặt hàng --</option>
                        <?php foreach (($products ?? []) as $prod): ?>
                            <option value="<?= htmlspecialchars($prod['maSKU']) ?>" <?= (($filters['maSKU'] ?? '') === $prod['maSKU']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prod['maSKU'] . ' - ' . $prod['tenHang']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Loại dịch chuyển</label>
                    <select name="loaiGiaoDich" class="form-select form-select-sm">
                        <option value="">-- Tất cả loại --</option>
                        <?php foreach ($loaiOptions as $key => $label): ?>
                            <option value="<?= $key ?>" <?= (($filters['loaiGiaoDich'] ?? '') === $key) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Người thực hiện</label>
                    <select name="maNhanVien" class="form-select form-select-sm">
                        <option value="">-- Tất cả nhân viên --</option>
                        <?php foreach (($employees ?? []) as $emp): ?>
                            <option value="<?= htmlspecialchars($emp['maNhanVien']) ?>" <?= (($filters['maNhanVien'] ?? '') === $emp['maNhanVien']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['hoTen'] . ' (' . $emp['maNhanVien'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="HOAN_TAT" <?= (($filters['trangThai'] ?? '') === 'HOAN_TAT') ? 'selected' : '' ?>>Hoàn tất</option>
                        <option value="DANG_XU_LY" <?= (($filters['trangThai'] ?? '') === 'DANG_XU_LY') ? 'selected' : '' ?>>Đang xử lý</option>
                    </select>
                </div>

                <div class="col-lg-4 col-md-5">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng thời gian (Từ ngày – Đến ngày)</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i> Lọc
                    </button>
                    <a href="?route=giao-dich-kho/index" class="btn btn-outline-secondary btn-sm" title="Làm mới bộ lọc">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i> Danh sách lịch sử dịch chuyển kho</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($transactions ?? [])) ?> bản ghi</span>
            </div>
            <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0" style="font-size: 13px;">
                <thead class="table-light">
                    <tr>
                        <th>Mã GD</th>
                        <th>Thời gian</th>
                        <th>Loại dịch chuyển</th>
                        <th>Chứng từ</th>
                        <th>SKU &amp; Tên hàng</th>
                        <th>Số lô</th>
                        <th>Kho / Vị trí</th>
                        <th class="text-end">Thay đổi</th>
                        <th class="text-end">Tồn trước</th>
                        <th class="text-end">Tồn sau</th>
                        <th>Người thực hiện</th>
                        <th class="text-center">Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="13" class="text-center py-4 text-muted">
                                Không tìm thấy bản ghi nào phù hợp
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $gd): ?>
                            <?php
                            $meta      = GiaoDichKhoRepository::describeMovement($gd);
                            $badgeInfo = $meta['loaiInfo'];
                            $delta     = (float)($gd['soLuongThayDoi'] ?? 0);
                            $timeStr   = !empty($gd['ngayGiaoDich']) ? date('d/m/Y H:i', strtotime($gd['ngayGiaoDich'])) : '';
                            $detailUrl = '?route=giao-dich-kho/detail&id=' . (int)$gd['maGiaoDich'] . (!empty($filterQuery) ? '&' . $filterQuery : '');
                            ?>
                            <tr>
                                <td class="fw-semibold">#<?= (int)$gd['maGiaoDich'] ?></td>
                                <td class="text-nowrap"><?= htmlspecialchars($timeStr) ?></td>
                                <td><span class="badge bg-<?= $badgeInfo['badge'] ?>"><?= htmlspecialchars($badgeInfo['label']) ?></span></td>
                                <td>
                                    <div class="fw-semibold text-primary"><?= htmlspecialchars($gd['maChungTu']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($meta['loaiChungTu']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($gd['maSKU']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($gd['tenHang']) ?> (<?= htmlspecialchars($gd['donViTinh']) ?>)</div>
                                </td>
                                <td><span class="badge rounded-pill bg-light text-dark border"><?= htmlspecialchars($gd['soLo'] ?? $gd['maLo']) ?></span></td>
                                <td>
                                    <div class="small">
                                        <span class="text-muted">Nguồn:</span>
                                        <span class="fw-semibold"><?= htmlspecialchars($meta['nguon']) ?></span>
                                    </div>
                                    <div class="small">
                                        <span class="text-muted">Đích:</span>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($meta['dich']) ?></span>
                                    </div>
                                </td>
                                <td class="text-end fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= ($delta > 0 ? '+' : '') . formatSoLuong($delta, $gd['donViTinh'] ?? '') ?>
                                </td>
                                <td class="text-end"><?= formatSoLuong($gd['tonTruocGiaoDich'], $gd['donViTinh'] ?? '') ?></td>
                                <td class="text-end fw-semibold"><?= formatSoLuong($gd['tonSauGiaoDich'], $gd['donViTinh'] ?? '') ?></td>
                                <td><?= htmlspecialchars($gd['tenNhanVien'] ?? $gd['maNhanVien']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Hoàn tất</span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= htmlspecialchars($detailUrl) ?>" class="btn btn-sm btn-outline-primary py-1 px-2">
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
