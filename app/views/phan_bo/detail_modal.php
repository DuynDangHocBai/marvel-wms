<?php
/**
 * View: Chi tiết phiếu phân bổ số lượng tồn kho (Chuẩn KiotViet ERP)
 * @var array $allocation Thông tin phiếu phân bổ và danh sách lô/vị trí
 */
$maPB = htmlspecialchars($allocation['maPhieuPhanBo'] ?? '');
$items = $allocation['items'] ?? [];
$tongSL = (float)($allocation['tongSoLuong'] ?? 0);
$soLo = (int)($allocation['soLoHang'] ?? 0);
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=phan-bo/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=phan-bo/index&tab=history" class="text-decoration-none">Phân bổ số lượng</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maPB ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phiếu phân bổ số lượng: <?= $maPB ?></h4>
            <small class="text-muted">Chi tiết lô hàng, vị trí lưu trữ và số lượng nguyên vật liệu đã được giữ chỗ cho lệnh sản xuất</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge bg-success px-3 py-2">Hoàn thành</span>
            <a href="?route=phan-bo/index&tab=history" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại
            </a>
        </div>
    </div>

    <!-- 3 THẺ KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-seam text-primary me-1"></i> TỔNG SỐ LƯỢNG PHÂN BỔ
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSo($tongSL) ?></h3>
                    <small class="text-muted">Đã chuyển sang trạng thái giữ chỗ theo lô</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-info border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-boxes text-info me-1"></i> SỐ LÔ HÀNG SỬ DỤNG
                    </small>
                    <h3 class="fw-bold text-dark mb-1"><?= $soLo ?> lô</h3>
                    <small class="text-muted">Xuất từ kho <?= htmlspecialchars($allocation['tenKhoNguon'] ?? $allocation['maKhoNguon']) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-diagram-3 text-success me-1"></i> SỐ DÒNG PHÂN BỔ VỊ TRÍ
                    </small>
                    <h3 class="fw-bold text-success mb-1"><?= count($items) ?> vị trí</h3>
                    <small class="text-muted">Tuân thủ nguyên tắc FEFO</small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG PHIẾU PHÂN BỔ</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã phiếu:</span>
                        <strong class="text-primary"><?= $maPB ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Lệnh sản xuất:</span>
                        <a href="?route=lenh-san-xuat/detail&id=<?= urlencode($allocation['maLenhSX']) ?>" class="fw-bold text-decoration-none">
                            <?= htmlspecialchars($allocation['maLenhSX']) ?> <i class="bi bi-box-arrow-up-right small"></i>
                        </a>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Kho nguồn:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($allocation['tenKhoNguon']) ?> (<?= htmlspecialchars($allocation['maKhoNguon']) ?>)</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người thực hiện:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($allocation['tenNhanVien'] ?? $allocation['maNhanVien']) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Thời gian tạo:</span>
                        <span><?= date('d/m/Y H:i', strtotime($allocation['ngayPhanBo'])) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ghi chú:</span>
                        <span class="text-muted"><?= htmlspecialchars($allocation['ghiChu'] ?: 'Không có') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHI TIẾT LÔ / VỊ TRÍ PHÂN BỔ -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-list-task me-1"></i> CHI TIẾT LÔ & VỊ TRÍ PHÂN BỔ</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 130px;">Mã NVL</th>
                            <th>Tên nguyên vật liệu</th>
                            <th style="width: 140px;">Mã Lô</th>
                            <th>Vị trí lưu kho</th>
                            <th>Hạn sử dụng</th>
                            <th class="text-center" style="width: 80px;">ĐVT</th>
                            <th class="text-end" style="width: 130px;">SL Phân bổ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-3 text-muted">Không có dòng dữ liệu nào</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $idx => $it): ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($it['maSKU']) ?></code></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang'] ?? '') ?></td>
                                    <td><strong><?= htmlspecialchars($it['maLo']) ?></strong></td>
                                    <td><?= htmlspecialchars($it['tenViTri'] ?? $it['maViTri']) ?></td>
                                    <td><?= htmlspecialchars($it['ngayHetHan'] ?? 'Không giới hạn') ?></td>
                                    <td class="text-center"><?= htmlspecialchars($it['donViTinh'] ?? '') ?></td>
                                    <td class="text-end fw-bold text-success"><?= formatSo($it['soLuongPhanBo']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
