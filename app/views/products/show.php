<?php
$isNgungKD = in_array($product['trangThai'] ?? '', ['NGUNG_KINH_DOANH', 'NgungKinhDoanh'], true);
$loaiBadge = match ($product['loaiHang'] ?? '') {
    'NGUYEN_VAT_LIEU' => ['badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25', 'Nguyên vật liệu'],
    'THANH_PHAM'      => ['badge bg-success bg-opacity-10 text-success border border-success border-opacity-25', 'Hàng hóa thường (Thành phẩm)'],
    'BAO_BI'          => ['badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25', 'Bao bì & Đóng gói'],
    default           => ['badge bg-secondary', $product['loaiHang'] ?? ''],
};
?>

<div class="p-3" style="background-color: #f8f9fa;">
    <!-- TIÊU ĐỀ TRANG -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Hàng hóa</a></li>
                    <li class="breadcrumb-item"><a href="?route=products/index" class="text-decoration-none">Danh mục sản phẩm &amp; NVL</a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($product['maSKU']) ?></li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h4 class="mb-0 fw-bold text-dark"><?= htmlspecialchars($product['tenHang']) ?></h4>
                <?php if ($isNgungKD): ?>
                    <span class="badge bg-danger">Ngừng kinh doanh</span>
                <?php else: ?>
                    <span class="badge bg-success">Đang kinh doanh</span>
                <?php endif; ?>
                <span class="<?= $loaiBadge[0] ?>"><?= $loaiBadge[1] ?></span>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="?route=products/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- NỘI DUNG CHI TIẾT SẢN PHẨM (2 CỘT) -->
    <div class="row g-3">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-2 border-bottom">
                    <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-card-checklist text-primary me-1"></i> Thông số kỹ thuật & Định mức</strong>
                </div>
                <div class="card-body">
                    <table class="table table-bordered table-sm mb-0" style="font-size: 13px;">
                        <tbody>
                            <tr>
                                <th class="table-light text-muted" style="width: 180px;">Mã hàng (SKU)</th>
                                <td class="fw-bold font-monospace text-primary"><?= htmlspecialchars($product['maSKU']) ?></td>
                            </tr>
                            <tr>
                                <th class="table-light text-muted">Tên hàng hóa</th>
                                <td class="fw-bold"><?= htmlspecialchars($product['tenHang']) ?></td>
                            </tr>
                            <tr>
                                <th class="table-light text-muted">Nhóm sản phẩm</th>
                                <td><?= htmlspecialchars($product['nhomHang'] ?? '—') ?></td>
                            </tr>
                            <tr>
                                <th class="table-light text-muted">Đơn vị tính (ĐVT)</th>
                                <td><?= htmlspecialchars($product['donViTinh']) ?></td>
                            </tr>
                            <tr>
                                <th class="table-light text-muted">Quy cách đóng gói</th>
                                <td><?= htmlspecialchars($product['quyCachDongGoi'] ?? '—') ?></td>
                            </tr>
                            <tr>
                                <th class="table-light text-muted">Định mức tồn kho</th>
                                <td>Tối thiểu: <strong><?= formatSo($product['tonToiThieu'] ?? 0) ?></strong> · Tối đa: <strong><?= formatSo($product['tonToiDa'] ?? 0) ?></strong></td>
                            </tr>
                            <tr>
                                <th class="table-light text-muted">Mô tả / Đặc tính</th>
                                <td><?= nl2br(htmlspecialchars($product['moTa'] ?? 'Chưa có ghi chú đặc tính.')) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-2 border-bottom">
                    <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-cash-stack text-success me-1"></i> Thông tin giá & Nhà cung cấp</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block">Giá vốn (Giá nhập)</small>
                        <h5 class="fw-bold text-dark mb-0"><?= number_format((float)$product['giaNhap'], 0, ',', '.') ?> ₫</h5>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Giá bán niêm yết</small>
                        <h4 class="fw-bold text-primary mb-0"><?= number_format((float)$product['giaBan'], 0, ',', '.') ?> ₫</h4>
                    </div>
                    <hr>
                    <div>
                        <small class="text-muted d-block">Nhà cung cấp</small>
                        <?php if (!empty($product['tenNCC'])): ?>
                            <strong class="text-dark d-block"><?= htmlspecialchars($product['tenNCC']) ?></strong>
                            <?php if (!empty($product['sdtNCC'])): ?>
                                <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($product['sdtNCC']) ?></small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted font-italic">Sản xuất nội bộ / Chưa gán</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($canWrite)): ?>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="?route=products/edit&maSKU=<?= urlencode($product['maSKU']) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> Chỉnh sửa
            </a>
        </div>
    <?php endif; ?>
</div>
