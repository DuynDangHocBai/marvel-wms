<?php
/**
 * View: Chi tiết phiếu nhập kho (Chuẩn KiotViet ERP)
 * @var array $inboundReq Thông tin phiếu nhập và danh sách hàng hóa
 */
$maPN = htmlspecialchars($inboundReq['maPhieuNhap'] ?? '');
$items = $inboundReq['items'] ?? [];
$tongSL = (float)($inboundReq['tongSoLuong'] ?? 0);
$tongVol = (float)($inboundReq['tongTheTich'] ?? 0);

$badgeClass = 'bg-secondary';
$badgeText = $inboundReq['trangThai'] ?? 'CHO_DIEU_PHOI';
switch ($inboundReq['trangThai']) {
    case 'CHO_DIEU_PHOI':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Chờ điều phối';
        break;
    case 'DA_DIEU_PHOI':
        $badgeClass = 'bg-info text-dark';
        $badgeText = 'Đã điều phối';
        break;
    case 'DA_NHAP':
        $badgeClass = 'bg-success';
        $badgeText = 'Đã nhập kho';
        break;
    case 'HUY':
        $badgeClass = 'bg-danger';
        $badgeText = 'Đã hủy';
        break;
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Điều phối nhập kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maPN ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phiếu nhập kho: <?= $maPN ?></h4>
            <small class="text-muted">Chi tiết lô hàng, chứng từ nguồn và kết quả kiểm định chất lượng QA/QC</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <a href="?route=dieu-phoi/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- 3 THẺ KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-seam text-primary me-1"></i> TỔNG SỐ LƯỢNG HÀNG HÓA
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSo($tongSL) ?></h3>
                    <small class="text-muted">Đơn vị lưu kho</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-info border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-aspect-ratio text-info me-1"></i> TỔNG THỂ TÍCH CHIẾM CHỖ
                    </small>
                    <h3 class="fw-bold text-dark mb-1"><?= formatSo($tongVol) ?> m³</h3>
                    <small class="text-muted">Dung tích ước tính trong kho</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-tags text-success me-1"></i> SỐ MẶT HÀNG / LÔ
                    </small>
                    <h3 class="fw-bold text-success mb-1"><?= count($items) ?> dòng</h3>
                    <small class="text-muted">Kho đích: <?= htmlspecialchars($inboundReq['tenKho']) ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG PHIẾU NHẬP KHO</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã phiếu nhập:</span>
                        <strong class="text-primary"><?= $maPN ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Đơn mua hàng:</span>
                        <span><?= htmlspecialchars($inboundReq['maDonMua'] ?: 'Nhập nội bộ từ xưởng') ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Kho tiếp nhận:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($inboundReq['tenKho']) ?> (<?= htmlspecialchars($inboundReq['maKho']) ?>)</span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Nhà cung cấp / Nguồn:</span>
                        <span><?= htmlspecialchars($inboundReq['tenNCC'] ?: 'Xưởng sản xuất nội bộ') ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ngày lập phiếu:</span>
                        <span><?= date('d/m/Y H:i', strtotime($inboundReq['ngayLap'])) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Lệnh điều phối:</span>
                        <span>
                            <?php if (!empty($inboundReq['maLenhDieuPhoi'])): ?>
                                <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode($inboundReq['maLenhDieuPhoi']) ?>" class="fw-bold text-decoration-none">
                                    <?= htmlspecialchars($inboundReq['maLenhDieuPhoi']) ?> <i class="bi bi-box-arrow-up-right small"></i>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">Chưa phát lệnh</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ghi chú:</span>
                        <span class="text-muted"><?= htmlspecialchars($inboundReq['ghiChu'] ?: 'Không có') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DANH SÁCH MẶT HÀNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-list-task me-1"></i> DANH SÁCH MẶT HÀNG NHẬP KHO & KẾT QUẢ KIỂM ĐỊNH QA/QC</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 130px;">Mã SKU</th>
                            <th>Tên hàng hóa</th>
                            <th style="width: 140px;">Mã Lô</th>
                            <th>Hạn sử dụng</th>
                            <th class="text-center" style="width: 80px;">ĐVT</th>
                            <th class="text-end" style="width: 130px;">Số lượng</th>
                            <th class="text-center" style="width: 130px;">Kết quả QA/QC</th>
                            <th class="text-center" style="width: 130px;">Trạng thái Lô</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-3 text-muted">Không có dữ liệu mặt hàng</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $idx => $it): ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($it['maSKU']) ?></code></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang'] ?? '') ?></td>
                                    <td><strong><?= htmlspecialchars($it['maLo']) ?></strong></td>
                                    <td><?= htmlspecialchars($it['ngayHetHan'] ?? 'Không giới hạn') ?></td>
                                    <td class="text-center"><?= htmlspecialchars($it['donViTinh'] ?? '') ?></td>
                                    <td class="text-end fw-bold text-primary"><?= formatSo($it['soLuong']) ?></td>
                                    <td class="text-center">
                                        <?php if ($it['trangThaiChatLuong'] === 'DAT'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check me-1"></i>ĐẠT QC</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="bi bi-x me-1"></i><?= htmlspecialchars($it['trangThaiChatLuong']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($it['trangThaiLo'] === 'HOAT_DONG'): ?>
                                            <span class="badge bg-success">Hoạt động</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><?= htmlspecialchars($it['trangThaiLo']) ?></span>
                                        <?php endif; ?>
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
