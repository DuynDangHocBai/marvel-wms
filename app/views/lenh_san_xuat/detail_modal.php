<?php
/**
 * View: Chi tiết lệnh sản xuất bánh kẹo (Chuẩn KiotViet ERP)
 * @var array $order Thông tin lệnh sản xuất và danh sách NVL
 */
$maLSX = htmlspecialchars($order['maLenhSX'] ?? '');
$items = $order['items'] ?? [];
$nvlList = $order['nvlList'] ?? [];
$tongCanCap = (float)($order['tongNVLCanCap'] ?? 0);
$tongDaPB = (float)($order['tongNVLDaPhanBo'] ?? 0);
$tongConLai = (float)($order['tongNVLConLai'] ?? 0);
$phanTram = (float)($order['phanTramTienDo'] ?? 0);

$badgeClass = 'bg-secondary';
$badgeText = $order['trangThai'] ?? 'CHO_PHAT';
switch ($order['trangThai']) {
    case 'CHO_PHAT':
        $badgeClass = 'bg-light text-dark border';
        $badgeText = \App\Config\Messages::LSX_LABEL_DRAFT;
        break;
    case 'DA_PHAT':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Đã phát lệnh (Chờ phân bổ)';
        break;
    case 'DANG_PHAN_BO':
        $badgeClass = 'bg-info text-dark';
        $badgeText = 'Đang phân bổ';
        break;
    case 'DA_PHAN_BO_DU':
        $badgeClass = 'bg-success';
        $badgeText = 'Đã phân bổ đủ';
        break;
    case 'DANG_SAN_XUAT':
        $badgeClass = 'bg-primary';
        $badgeText = 'Đang sản xuất';
        break;
    case 'HOAN_THANH':
        $badgeClass = 'bg-success';
        $badgeText = 'Hoàn thành';
        break;
    case 'DA_HUY':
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
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=lenh-san-xuat/index" class="text-decoration-none">Lệnh sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maLSX ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lệnh sản xuất: <?= $maLSX ?></h4>
            <small class="text-muted">Chi tiết phân bổ xưởng, danh mục thành phẩm sản xuất và tiến độ cấp phát nguyên vật liệu</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <a href="?route=lenh-san-xuat/index" class="btn btn-outline-secondary btn-sm">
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
                        <i class="bi bi-box text-primary me-1"></i> TỔNG NVL CẦN CẤP
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSo($tongCanCap) ?></h3>
                    <small class="text-muted">Tính theo định mức BOM</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-arrow-in-right text-success me-1"></i> TỔNG NVL ĐÃ PHÂN BỔ
                    </small>
                    <h3 class="fw-bold text-success mb-1"><?= formatSo($tongDaPB) ?></h3>
                    <small class="text-muted">Đã tạo phiếu phân bổ từ kho</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-warning border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-hourglass-split text-warning me-1"></i> TỔNG NVL CÒN THIẾU
                    </small>
                    <h3 class="fw-bold <?= $tongConLai > 0 ? 'text-danger' : 'text-muted' ?> mb-1"><?= formatSo($tongConLai) ?></h3>
                    <small class="text-muted">Cần phân bổ tiếp</small>
                </div>
            </div>
        </div>
    </div>

    <!-- TIẾN ĐỘ PHÂN BỔ NVL -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary small"><i class="bi bi-speedometer2 me-1"></i> TIẾN ĐỘ PHÂN BỔ NGUYÊN VẬT LIỆU</span>
            <span class="fw-bold text-primary"><?= number_format($phanTram, 1) ?>%</span>
        </div>
        <div class="card-body p-3">
            <div class="progress mb-2" style="height: 12px;">
                <div class="progress-bar <?= $phanTram >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width: <?= min(100, $phanTram) ?>%;"></div>
            </div>
            <div class="d-flex justify-content-between text-muted small">
                <span>Công thức: <code>(Tổng NVL đã phân bổ / Tổng NVL cần cấp) × 100%</code></span>
                <span><?= formatSo($tongDaPB) ?> / <?= formatSo($tongCanCap) ?> đơn vị</span>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG LỆNH SẢN XUẤT</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã lệnh:</span>
                        <strong class="text-primary"><?= $maLSX ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Kế hoạch gốc:</span>
                        <strong class="text-dark"><?= htmlspecialchars($order['maKeHoach']) ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Xưởng tiếp nhận:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($order['tenXuong'] ?? $order['maXuong']) ?> (<?= htmlspecialchars($order['maXuong']) ?>)</span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người lập lệnh:</span>
                        <span><?= htmlspecialchars($order['tenNhanVienLap'] ?? $order['maNhanVienLap']) ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ngày lập:</span>
                        <span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($order['ngayLap']))) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Thời gian SX:</span>
                        <span><?= date('d/m/Y', strtotime($order['ngayBatDau'])) ?> → <?= date('d/m/Y', strtotime($order['ngayHoanThanh'])) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ghi chú:</span>
                        <span class="text-muted"><?= htmlspecialchars($order['ghiChu'] ?: 'Không có') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BẢNG 1: THÀNH PHẨM GIAO SẢN XUẤT -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark small"><i class="bi bi-box-seam me-1"></i> 1. DANH SÁCH BÁNH KẸO GIAO SẢN XUẤT</span>
            <span class="badge bg-secondary"><?= count($items) ?> mặt hàng</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 140px;">Mã SKU</th>
                            <th>Tên thành phẩm</th>
                            <th class="text-center" style="width: 100px;">Đơn vị tính</th>
                            <th class="text-end" style="width: 160px;">Số lượng giao</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $idx => $item): ?>
                            <tr>
                                <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                <td><code><?= htmlspecialchars($item['maSKU']) ?></code></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($item['tenHang']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($item['donViTinh']) ?></td>
                                <td class="text-end fw-bold text-primary"><?= formatSo($item['soLuongGiao']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- BẢNG 2: NVL CẦN CẤP VÀ TIẾN ĐỘ -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark small"><i class="bi bi-diagram-3 me-1"></i> 2. NHU CẦU NGUYÊN VẬT LIỆU & TIẾN ĐỘ PHÂN BỔ KHO</span>
            <span class="badge bg-secondary"><?= count($nvlList) ?> NVL</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 140px;">Mã NVL</th>
                            <th>Tên nguyên vật liệu</th>
                            <th class="text-center" style="width: 80px;">ĐVT</th>
                            <th class="text-end">Cần cấp (BOM)</th>
                            <th class="text-end">Đã phân bổ</th>
                            <th class="text-end">Còn lại</th>
                            <th class="text-center" style="width: 140px;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($nvlList as $idx => $nvl): ?>
                            <?php 
                                $statusBadge = 'bg-warning text-dark';
                                $statusLabel = 'Chờ phân bổ';
                                if ($nvl['trangThai'] === 'DA_PHAN_BO_DU') {
                                    $statusBadge = 'bg-success';
                                    $statusLabel = 'Đã phân bổ đủ';
                                } elseif ($nvl['trangThai'] === 'DANG_PHAN_BO') {
                                    $statusBadge = 'bg-info text-dark';
                                    $statusLabel = 'Đang phân bổ';
                                }
                            ?>
                            <tr>
                                <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                <td><code><?= htmlspecialchars($nvl['maSKU']) ?></code></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($nvl['tenHang']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($nvl['donViTinh']) ?></td>
                                <td class="text-end fw-bold"><?= formatSo($nvl['soLuongCanCap']) ?></td>
                                <td class="text-end text-success fw-semibold"><?= formatSo($nvl['soLuongDaPhanBo']) ?></td>
                                <td class="text-end fw-bold <?= $nvl['soLuongConLai'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                    <?= formatSo($nvl['soLuongConLai']) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $statusBadge ?>"><?= $statusLabel ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TOOLBAR BOTTOM -->
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
            <a href="?route=lenh-san-xuat/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách (Esc)
            </a>
            <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In lệnh sản xuất
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.location.href = '?route=lenh-san-xuat/index';
    }
});
</script>
