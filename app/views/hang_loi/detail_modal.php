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
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
                    <li class="breadcrumb-item"><a href="?route=hang-loi/index" class="text-decoration-none">Đề xuất xử lý hàng lỗi</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maDX ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Đề xuất xử lý: <?= $maDX ?></h4>
            <small class="text-muted">Xem chi tiết thông tin phương án và danh sách bánh kẹo đề xuất xử lý (Chỉ đọc)</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In phiếu
            </button>
            <a href="?route=hang-loi/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin chung</span>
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
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-list-task me-1"></i> Chi tiết mặt hàng xử lý</span>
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

    <?php if (in_array($proposal['trangThai'], ['CHO_XU_LY', 'CHO_BGD_DUYET'], true) && \App\Core\Auth::hasRole(['BGD'])): ?>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('bgdRejectHlModal').style.display='flex'">
                <i class="bi bi-x-circle me-1"></i> Từ chối
            </button>
            <form method="POST" action="?route=hang-loi/approve" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn phê duyệt chứng từ này không?');">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="maDeXuat" value="<?= $maDX ?>">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-check2-circle me-1"></i> Phê duyệt
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if (in_array($proposal['trangThai'], ['CHO_XU_LY', 'CHO_BGD_DUYET'], true) && \App\Core\Auth::hasRole(['BGD'])): ?>
<div id="bgdRejectHlModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 480px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-danger"><i class="bi bi-x-circle me-1"></i> Từ chối đề xuất xử lý hàng lỗi</span>
            <button type="button" class="btn-close" onclick="document.getElementById('bgdRejectHlModal').style.display='none'"></button>
        </div>
        <form method="POST" action="?route=hang-loi/reject" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối chứng từ này không?');">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="maDeXuat" value="<?= $maDX ?>">
            <div class="card-body p-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Lý do từ chối <span class="text-danger">*</span></label>
                <textarea name="lyDoTuChoi" class="form-control form-control-sm" rows="3" required placeholder="Nhập lý do từ chối đề xuất xử lý..."></textarea>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('bgdRejectHlModal').style.display='none'">Đóng</button>
                <button type="submit" class="btn btn-danger btn-sm">Xác nhận từ chối</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
