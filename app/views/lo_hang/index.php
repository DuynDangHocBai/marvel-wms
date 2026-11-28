<?php
$items = $items ?? [];
$filters = $filters ?? [];
/**
 * View tra cứu thông tin theo lô.
 */
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">

    <div class="mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item">
                    <a href="?route=dashboard/index" class="text-decoration-none">Trang chủ</a>
                </li>
                <li class="breadcrumb-item active">Tra cứu thông tin theo lô</li>
            </ol>
        </nav>

        <h4 class="mb-1 fw-bold text-dark">Tra cứu thông tin theo lô</h4>
        <small class="text-muted">
            Tra cứu thông tin lô hàng, số lượng tồn kho, vị trí lưu trữ và tình trạng chất lượng
        </small>
    </div>

    <!-- BỘ LỌC -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2">
            <span class="fw-bold text-primary small">
                <i class="bi bi-funnel me-1"></i> ĐIỀU KIỆN TRA CỨU
            </span>
        </div>

        <div class="card-body">
            <form method="GET" action="">
                <input type="hidden" name="route" value="tra-cuu-lo/index">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã lô / Số lô</label>
                        <input
                            type="text"
                            name="maLo"
                            class="form-control form-control-sm"
                            placeholder="Nhập mã lô hoặc số lô"
                            value="<?= htmlspecialchars($filters['maLo']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã sản phẩm (SKU)</label>
                        <input
                            type="text"
                            name="maSKU"
                            class="form-control form-control-sm"
                            placeholder="Nhập mã SKU"
                            value="<?= htmlspecialchars($filters['maSKU']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tên mặt hàng</label>
                        <input
                            type="text"
                            name="tenHang"
                            class="form-control form-control-sm"
                            placeholder="Nhập tên mặt hàng"
                            value="<?= htmlspecialchars($filters['tenHang']) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ngày nhập kho</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="date" name="ngayNhapTu" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($filters['ngayNhapTu']) ?>">
                            </div>
                            <div class="col-6">
                                <input type="date" name="ngayNhapDen" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($filters['ngayNhapDen']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ngày sản xuất</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="date" name="ngaySanXuatTu" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($filters['ngaySanXuatTu']) ?>">
                            </div>
                            <div class="col-6">
                                <input type="date" name="ngaySanXuatDen" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($filters['ngaySanXuatDen']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Hạn sử dụng</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="date" name="hanTu" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($filters['hanTu']) ?>">
                            </div>
                            <div class="col-6">
                                <input type="date" name="hanDen" class="form-control form-control-sm"
                                    value="<?= htmlspecialchars($filters['hanDen']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Nguồn lô</label>
                        <select name="nguonLo" class="form-select form-select-sm">
                            <option value="">Tất cả</option>
                            <option value="CO_PHIEU_NHAP" <?= $filters['nguonLo'] === 'CO_PHIEU_NHAP' ? 'selected' : '' ?>>
                                Có phiếu nhập kho
                            </option>
                            <option value="CHUA_XAC_DINH" <?= $filters['nguonLo'] === 'CHUA_XAC_DINH' ? 'selected' : '' ?>>
                                Chưa xác định nguồn
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Chất lượng</label>
                        <select name="trangThaiChatLuong" class="form-select form-select-sm">
                            <option value="">Tất cả</option>
                            <option value="CHO_KIEM" <?= $filters['trangThaiChatLuong'] === 'CHO_KIEM' ? 'selected' : '' ?>>Chờ kiểm</option>
                            <option value="DAT" <?= $filters['trangThaiChatLuong'] === 'DAT' ? 'selected' : '' ?>>Đạt</option>
                            <option value="KHONG_DAT" <?= $filters['trangThaiChatLuong'] === 'KHONG_DAT' ? 'selected' : '' ?>>Không đạt</option>
                            <option value="CACH_LY" <?= $filters['trangThaiChatLuong'] === 'CACH_LY' ? 'selected' : '' ?>>Cách ly</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Trạng thái lô</label>
                        <select name="trangThai" class="form-select form-select-sm">
                            <option value="">Tất cả</option>
                            <option value="HOAT_DONG" <?= $filters['trangThai'] === 'HOAT_DONG' ? 'selected' : '' ?>>Hoạt động</option>
                            <option value="TAM_KHOA" <?= $filters['trangThai'] === 'TAM_KHOA' ? 'selected' : '' ?>>Tạm khóa</option>
                            <option value="DA_XUAT_HET" <?= $filters['trangThai'] === 'DA_XUAT_HET' ? 'selected' : '' ?>>Đã xuất hết</option>
                            <option value="HUY" <?= $filters['trangThai'] === 'HUY' ? 'selected' : '' ?>>Đã hủy</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill">
                            <i class="bi bi-search me-1"></i> Tra cứu
                        </button>
                        <a href="?route=tra-cuu-lo/index" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>

                </div>
                <small class="text-muted d-block mt-2">
                    Có thể kết hợp nhiều điều kiện để thu hẹp kết quả tìm kiếm.
                </small>
            </form>
        </div>
    </div>

    <!-- DANH SÁCH KẾT QUẢ -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong class="small">
                <i class="bi bi-table me-1"></i> KẾT QUẢ TRA CỨU
            </strong>
            <span class="badge bg-primary"><?= count($items) ?> lô hàng</span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>Mã lô</th>
                            <th>Mã SKU</th>
                            <th>Tên mặt hàng</th>
                            <th class="text-end">Số lượng tồn</th>
                            <th>Kho lưu trữ</th>
                            <th>Vị trí</th>
                            <th>Chất lượng</th>
                            <th>Trạng thái</th>
                            <th class="text-center">Chi tiết</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-search fs-3 d-block mb-2"></i>
                                    Không tìm thấy lô hàng phù hợp với điều kiện tìm kiếm.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($item['maLo']) ?>
                                        <div class="text-muted small">
                                            Số lô: <?= htmlspecialchars($item['soLo']) ?>
                                        </div>
                                    </td>

                                    <td><?= htmlspecialchars($item['maSKU']) ?></td>

                                    <td><?= htmlspecialchars($item['tenHang']) ?></td>

                                    <td class="text-end fw-semibold">
                                        <?= number_format((float)$item['soLuongTon'], 3) ?>
                                        <small class="text-muted"><?= htmlspecialchars($item['donViTinh']) ?></small>
                                    </td>

                                    <td><?= htmlspecialchars($item['danhSachKho'] ?: 'Chưa có vị trí') ?></td>

                                    <td><?= htmlspecialchars($item['danhSachViTri'] ?: '—') ?></td>

                                    <td>
                                        <?php
                                        $qualityLabels = [
                                            'CHO_KIEM' => 'Chờ kiểm',
                                            'DAT' => 'Đạt',
                                            'KHONG_DAT' => 'Không đạt',
                                            'CACH_LY' => 'Cách ly',
                                        ];
                                        ?>
                                        <span class="badge <?= $item['trangThaiChatLuong'] === 'DAT' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                            <?= $qualityLabels[$item['trangThaiChatLuong']] ?? htmlspecialchars($item['trangThaiChatLuong']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['trangThai']) ?>
                                    </td>

                                    <td class="text-center">
                                        <a
                                            href="?route=tra-cuu-lo/detail&id=<?= urlencode($item['maLo']) ?>"
                                            class="btn btn-outline-primary btn-sm"
                                            title="Xem chi tiết">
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