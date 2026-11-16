<?php
/**
 * View: Chi tiết đề xuất xử lý hàng lỗi hỏng (Chuẩn KiotViet ERP)
 * @var array $proposal Thông tin đề xuất và chi tiết mặt hàng
 */
$maDX = htmlspecialchars($proposal['maDeXuat'] ?? '');
$details = $proposal['chiTiet'] ?? [];
$tongGiaTri = (float)($proposal['tongGiaTri'] ?? 0.0);

$badgeClass = 'bg-secondary';
$badgeText = $proposal['trangThai'] ?? 'CHO_XU_LY';
switch ($proposal['trangThai']) {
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

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=hang-loi/index" class="text-decoration-none">Đề xuất xử lý</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maDX ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Đề xuất xử lý: <?= $maDX ?></h4>
            <small class="text-muted">Xem chi tiết thông tin phương án và danh sách bánh kẹo đề xuất xử lý (Chỉ đọc)</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <a href="?route=hang-loi/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- 2 THẺ KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 border-start border-danger border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-cash-stack text-danger me-1"></i> TỔNG GIÁ TRỊ HÀNG LỖI HỎNG
                    </small>
                    <h3 class="fw-bold text-danger mb-1"><?= formatSo($tongGiaTri, true) ?></h3>
                    <small class="text-muted">Thiệt hại dự kiến / Giá trị hàng xử lý</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-seam text-primary me-1"></i> SỐ MẶT HÀNG TRONG ĐỀ XUẤT
                    </small>
                    <h3 class="fw-bold text-dark mb-1"><?= count($details) ?> SKU</h3>
                    <small class="text-muted">Phương án: <?= $proposal['phuongAn'] === 'TIEU_HUY' ? 'Tiêu hủy' : 'Trả lại nhà cung cấp' ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG ĐỀ XUẤT</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã đề xuất:</span>
                        <strong class="text-primary"><?= $maDX ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ngày lập:</span>
                        <span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($proposal['ngayLap']))) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người lập:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($proposal['tenNhanVienLap'] ?? $proposal['maNhanVienLap']) ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Phương án xử lý:</span>
                        <strong class="text-dark"><?= $proposal['phuongAn'] === 'TIEU_HUY' ? 'Tiêu hủy' : 'Trả lại nhà cung cấp' ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người duyệt:</span>
                        <span><?= htmlspecialchars($proposal['tenNguoiDuyet'] ?? $proposal['maNguoiDuyet'] ?? 'Chưa duyệt') ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Lý do xử lý:</span>
                        <span class="text-muted"><?= htmlspecialchars($proposal['lyDo'] ?? 'Không có') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHI TIẾT MẶT HÀNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-list-task me-1"></i> CHI TIẾT MẶT HÀNG XỬ LÝ</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 120px;">Mã SKU</th>
                            <th>Tên hàng hóa</th>
                            <th>Lô / HSD</th>
                            <th class="text-center" style="width: 80px;">ĐVT</th>
                            <th class="text-end" style="width: 120px;">Số lượng xử lý</th>
                            <th class="text-end" style="width: 130px;">Đơn giá</th>
                            <th class="text-end" style="width: 140px;">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($details)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-3 text-muted">Không có dòng dữ liệu</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($details as $idx => $line): ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($line['maSKU']) ?></code></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($line['tenHang'] ?? '') ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($line['soLo'] ?? '') ?></strong>
                                        <small class="text-muted d-block">HSD: <?= htmlspecialchars(date('d/m/Y', strtotime($line['ngayHetHan']))) ?></small>
                                    </td>
                                    <td class="text-center"><?= htmlspecialchars($line['donViTinh'] ?? '') ?></td>
                                    <td class="text-end fw-bold"><?= formatSo($line['soLuongXuLy']) ?></td>
                                    <td class="text-end"><?= formatSo($line['donGia'], true) ?></td>
                                    <td class="text-end fw-bold text-danger"><?= formatSo($line['thanhTien'], true) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="7" class="text-end fw-bold text-secondary">TỔNG CỘNG:</td>
                            <td class="text-end fw-bold text-danger fs-6"><?= formatSo($tongGiaTri, true) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
