<?php

/**

 * View: Chi tiết phiếu nhập kho (Chuẩn KiotViet ERP)

 * @var array $inboundReq Thông tin phiếu nhập và danh sách hàng hóa

 */

$maPN = htmlspecialchars($inboundReq['maPhieuNhap'] ?? '');

$items = $inboundReq['items'] ?? [];

$tongSL = (float) ($inboundReq['tongSoLuong'] ?? 0);

$tongVol = (float) ($inboundReq['tongTheTich'] ?? 0);

// Dữ liệu thực tế từ bảng lệnh điều phối và từng dòng xếp hàng.
$dispatchInfo = $dispatchInfo ?? [];
$dispatchOrders = $dispatchInfo['orders'] ?? [];
$dispatchLines = $dispatchInfo['lines'] ?? [];
$dispatchShelves = $dispatchInfo['shelves'] ?? [];
$totalsByUnit = $dispatchInfo['totalsByUnit'] ?? [];
// Đối chiếu số lượng trên phiếu với tổng đã giao theo từng SKU và mã lô.
// Không cộng gộp hai SKU hoặc hai lô khác nhau.
$byLot = [];
foreach ($items as $it) {
    $key = (string) ($it['maSKU'] ?? '') . '|' . (string) ($it['maLo'] ?? '');
    if (!isset($byLot[$key])) {
        $byLot[$key] = [
            'maSKU' => $it['maSKU'] ?? '',
            'tenHang' => $it['tenHang'] ?? '',
            'maLo' => $it['maLo'] ?? '',
            'donViTinh' => $it['donViTinh'] ?? '',
            'soLuongPhieu' => 0.0,
            'soLuongDaPhanBo' => 0.0,
        ];
    }
    $byLot[$key]['soLuongPhieu'] += (float) ($it['soLuong'] ?? 0);
}
foreach ($dispatchLines as $line) {
    if (empty($line['laLenhHieuLuc']))
        continue;
    $key = (string) ($line['maSKU'] ?? '') . '|' . (string) ($line['maLo'] ?? '');
    if (isset($byLot[$key])) {
        $byLot[$key]['soLuongDaPhanBo'] += (float) $line['soLuongDieuPhoi'];
    }
}

$activeOrders = array_values(array_filter($dispatchOrders, static function ($order) {
    return ($order['trangThai'] ?? '') !== 'HUY';
}));
$h = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$orderLabels = [
    'CHO_THUC_HIEN' => 'Chờ thực hiện',
    'DANG_THUC_HIEN' => 'Đang thực hiện',
    'HOAN_THANH' => 'Hoàn thành',
    'HUY' => 'Đã hủy',
];
$lineLabels = [
    'CHO_NHAP' => 'Chờ xếp hàng',
    'DA_NHAP' => 'Đã xếp hàng',
    'LOI' => 'Có lỗi',
];
$shelfRoles = [
    'XUAT_TRUOC' => 'Ưu tiên xuất',
    'DU_TRU' => 'Dự trữ',
    'LINH_HOAT' => 'Linh hoạt',
    'CACH_LY' => 'Cách ly',
];
$slotRoles = [
    'CU_UU_TIEN_XUAT' => 'Ưu tiên xuất theo FEFO',
    'MOI_DU_TRU' => 'Khu dự trữ',
    'LINH_HOAT' => 'Ô linh hoạt',
    'CACH_LY' => 'Ô cách ly',
];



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

            <nav *aria-label*="breadcrumb">

                <ol class="breadcrumb mb-1 small">

                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho
                            vận</a></li>

                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Điều phối
                            nhập kho</a></li>

                    <li class="breadcrumb-item active" *aria-current*="page"><?= $maPN ?></li>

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



    <?php if (isset($qcStatus)): ?>
      <div class="alert <?= !empty($qcStatus['ready']) ? 'alert-success' : 'alert-warning' ?> small mt-3">
        <strong>Kiểm định QC của PHIẾU NHẬP:</strong>
        <?= $h($qcStatus['message'] ?? '') ?>
        <?php if (!empty($qcStatus['code'])): ?>
          <span class="ms-1">Mã QC: <?= $h($qcStatus['code']) ?></span>
        <?php endif; ?>
        <?php if (empty($qcStatus['ready']) && \App\Core\Auth::can('kiem-dinh-qc','create')): ?>
          <a href="?route=kiem-dinh-qc/inspect&amp;kind=NHAP&amp;id=<?= rawurlencode((string)$inboundReq['maPhieuNhap']) ?>"
             class="btn btn-sm btn-outline-warning ms-2">Kiểm định phiếu nhập</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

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

            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG PHIẾU NHẬP
                KHO</span>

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

                        <span class="fw-semibold text-dark"><?= htmlspecialchars($inboundReq['tenKho']) ?>
                            (<?= htmlspecialchars($inboundReq['maKho']) ?>)</span>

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

                            <?php if ($dispatchOrders): ?>
                                <?php foreach ($dispatchOrders as $orderIndex => $order): ?>
                                    <?php if ($orderIndex > 0): ?><span class="text-muted">, </span><?php endif; ?>
                                    <?php if (\App\Core\Auth::can('lenh-dieu-phoi', 'detail')): ?>
                                        <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode($order['maLenhDieuPhoi']) ?>"
                                            class="fw-bold text-decoration-none">
                                            <?= $h($order['maLenhDieuPhoi']) ?>
                                        </a>
                                    <?php else: ?>
                                        <strong><?= $h($order['maLenhDieuPhoi']) ?></strong>
                                    <?php endif; ?>
                                    <span
                                        class="small text-muted">(<?= $h($orderLabels[$order['trangThai']] ?? $order['trangThai']) ?>)</span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span
                                    class="<?= ($inboundReq['trangThai'] ?? '') === 'DA_DIEU_PHOI' ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                    <?= ($inboundReq['trangThai'] ?? '') === 'DA_DIEU_PHOI' ? 'Không tìm thấy lệnh điều phối liên kết' : 'Chưa phát lệnh' ?>
                                </span>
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

            <span class="fw-bold text-dark small"><i class="bi bi-list-task me-1"></i> DANH SÁCH MẶT HÀNG NHẬP KHO & KẾT
                QUẢ KIỂM ĐỊNH QA/QC</span>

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

                                            <span class="badge bg-success"><i class="bi bi-check me-1"></i>Lô: ĐẠT</span>

                                        <?php else: ?>

                                            <span class="badge bg-danger"><i
                                                    class="bi bi-x me-1"></i><?= htmlspecialchars($it['trangThaiChatLuong']) ?></span>

                                        <?php endif; ?>

                                    </td>

                                    <td class="text-center">

                                        <?php if ($it['trangThaiLo'] === 'HOAT_DONG'): ?>

                                            <span class="badge bg-success">Hoạt động</span>

                                        <?php else: ?>

                                            <span
                                                class="badge bg-warning text-dark"><?= htmlspecialchars($it['trangThaiLo']) ?></span>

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

    <!-- CHI TIẾT PHÂN BỔ KHO / KỆ / TẦNG / Ô, LẤY TỪ LỆNH ĐIỀU PHỐI THỰC TẾ -->
    <div class="card shadow-sm border-0 mb-3" id="chi-tiet-phan-bo-ke">
        <div
            class="card-header bg-white py-3 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold text-primary">
                <i class="bi bi-grid-3x3-gap me-1"></i> CHI TIẾT PHÂN BỔ HÀNG VÀO KỆ / TẦNG / Ô
            </span>
            <span class="badge bg-primary px-3 py-2"><?= count($dispatchLines) ?> dòng vị trí</span>
        </div>
        <div class="card-body p-3">
            <?php if (!$dispatchOrders): ?>
                <div
                    class="alert <?= ($inboundReq['trangThai'] ?? '') === 'DA_DIEU_PHOI' ? 'alert-warning' : 'alert-info' ?> mb-0 small">
                    <i class="bi bi-info-circle me-1"></i>
                    <?php if (($inboundReq['trangThai'] ?? '') === 'DA_DIEU_PHOI'): ?>
                        Phiếu đang có trạng thái <strong>Đã điều phối</strong> nhưng không tìm thấy lệnh điều phối liên kết
                        trong cơ sở dữ liệu.
                        Vui lòng đối chiếu bảng <code>lenh_dieu_phoi_kho</code>; hệ thống không tự suy đoán vị trí hoặc số
                        lượng.
                    <?php else: ?>
                        Phiếu nhập <strong><?= $maPN ?></strong> chưa có lệnh phân bổ vị trí. Kệ, tầng, ô và số lượng chỉ xuất
                        hiện sau khi quản lý kho phát lệnh điều phối.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if (!$activeOrders): ?>
                    <div class="alert alert-warning small mb-3">
                        Mọi lệnh điều phối của phiếu này đã bị hủy; các vị trí bên dưới chỉ là lịch sử, không còn là vị trí cần
                        xếp.
                    </div>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
                    <span class="badge bg-light text-dark border py-2">Lệnh: <?= count($dispatchOrders) ?></span>
                    <span class="badge bg-light text-dark border py-2">Dòng phân bổ: <?= count($dispatchLines) ?></span>
                    <?php foreach ($totalsByUnit as $unit => $unitSum): ?>
                        <span class="badge bg-primary py-2">
                            Đã phân bổ: <?= formatSo($unitSum['allocated']) ?>         <?= $h($unit) ?>
                        </span>
                        <span class="badge bg-success py-2">
                            Đã xếp: <?= formatSo($unitSum['done']) ?>         <?= $h($unit) ?>
                        </span>
                        <span class="badge bg-warning text-dark py-2">
                            Còn xếp: <?= formatSo(max(0, $unitSum['allocated'] - $unitSum['done'])) ?>         <?= $h($unit) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <p class="small text-muted mb-2">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Số lượng được phân bổ</strong> là số lượng theo lệnh điều phối;
                    <strong>đã xếp</strong> là số lượng hệ thống đã ghi nhận thực hiện, không nhất thiết bằng số lượng hàng
                    đã nhập trên phiếu.
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm align-middle mb-0"
                        style="font-size: 13px; min-width: 1050px;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">STT</th>
                                <th>Mã lệnh</th>
                                <th>Kệ / Công dụng</th>
                                <th class="text-center">Tầng</th>
                                <th class="text-center">Ô</th>
                                <th>Mã vị trí</th>
                                <th>Hàng hóa / SKU</th>
                                <th>Mã lô</th>
                                <th class="text-end">Số lượng phân bổ</th>
                                <th class="text-end">Đã xếp</th>
                                <th class="text-end">Còn phải xếp</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dispatchLines as $idx => $line): ?>
                                <?php $isCanceled = !$line['laLenhHieuLuc']; ?>
                                <tr class="<?= $isCanceled ? 'table-secondary text-muted' : '' ?>">
                                    <td class="text-center"><?= $idx + 1 ?></td>
                                    <td><code><?= $h($line['maLenhDieuPhoi']) ?></code></td>
                                    <td>
                                        <strong class="text-primary">Kệ <?= $h($line['maKe'] ?: 'Chưa gán') ?></strong>
                                        <?php if (!empty($line['tenKe'])): ?>
                                            <div class="small"><?= $h($line['tenKe']) ?></div><?php endif; ?>
                                        <?php if (!empty($line['vaiTroKe'])): ?>
                                            <div class="small text-muted">
                                                <?= $h($shelfRoles[$line['vaiTroKe']] ?? $line['vaiTroKe']) ?></div><?php endif; ?>
                                    </td>
                                    <td class="text-center fw-semibold"><?= $h($line['tang']) ?></td>
                                    <td class="text-center fw-semibold"><?= $h($line['oChua']) ?></td>
                                    <td><code><?= $h($line['maViTri']) ?></code>
                                        <?php if (!empty($line['khuVucFEFO'])): ?>
                                            <div class="small text-muted">
                                                <?= $h($slotRoles[$line['khuVucFEFO']] ?? $line['khuVucFEFO']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= $h($line['tenHang'] ?: $line['maSKU']) ?></div>
                                        <code class="small"><?= $h($line['maSKU']) ?></code>
                                    </td>
                                    <td><?= $h($line['maLo']) ?></td>
                                    <td class="text-end fw-bold text-primary"><?= formatSo($line['soLuongDieuPhoi']) ?> <span
                                            class="small text-muted"><?= $h($line['donViTinh']) ?></span></td>
                                    <td class="text-end fw-semibold text-success"><?= formatSo($line['soLuongThucHien']) ?>
                                        <span class="small text-muted"><?= $h($line['donViTinh']) ?></span></td>
                                    <td class="text-end fw-semibold">
                                        <?= $isCanceled ? '—' : formatSo($line['soLuongConXep']) ?>        <?php if (!$isCanceled): ?>
                                            <span class="small text-muted"><?= $h($line['donViTinh']) ?></span><?php endif; ?></td>
                                    <td>
                                        <?php if ($isCanceled): ?>
                                            <span class="badge bg-secondary">Lệnh đã hủy</span>
                                        <?php else: ?>
                                            <span
                                                class="badge <?= $line['trangThaiDong'] === 'DA_NHAP' ? 'bg-success' : ($line['trangThaiDong'] === 'LOI' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                                <?= $h($lineLabels[$line['trangThaiDong']] ?? $line['trangThaiDong']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$dispatchLines): ?>
                                <tr>
                                    <td colspan="12" class="text-center text-muted py-3">Đã có lệnh điều phối nhưng chưa tìm
                                        thấy chi tiết kệ/ô. Cần kiểm tra dữ liệu lệnh.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($dispatchShelves): ?>
        <!-- TỔNG HỢP THEO KỆ, KHÔNG CỘNG LẪN CÁC ĐƠN VỊ TÍNH -->
        <div class="card shadow-sm border-0 mb-3" id="tong-hop-theo-ke">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-dark small"><i class="bi bi-collection me-1"></i> TỔNG HỢP SỐ LƯỢNG THEO TỪNG
                    KỆ</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle mb-0" style="font-size:13px;">
                        <thead class="table-light">
                            <tr>
                                <th>Kệ</th>
                                <th>Công dụng</th>
                                <th class="text-center">Số ô sử dụng</th>
                                <th class="text-end">Được phân bổ</th>
                                <th class="text-end">Đã xếp</th>
                                <th class="text-end">Còn phải xếp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dispatchShelves as $shelf): ?>
                                <tr>
                                    <td class="fw-bold text-primary"><?= $h($shelf['maKe']) ?> <span
                                            class="small text-muted">(<?= $h($shelf['maKho']) ?>)</span></td>
                                    <td>
                                        <?= $h($shelf['tenKe'] ?: 'Chưa cấu hình tên kệ') ?>
                                        <?php if (!empty($shelf['vaiTroKe'])): ?><span class="small text-muted">·
                                                <?= $h($shelfRoles[$shelf['vaiTroKe']] ?? $shelf['vaiTroKe']) ?></span><?php endif; ?>
                                    </td>
                                    <td class="text-center"><?= (int) $shelf['soViTri'] ?></td>
                                    <td class="text-end fw-bold text-primary"><?= formatSo($shelf['soLuongDieuPhoi']) ?>
                                        <?= $h($shelf['donViTinh']) ?></td>
                                    <td class="text-end text-success"><?= formatSo($shelf['soLuongThucHien']) ?>
                                        <?= $h($shelf['donViTinh']) ?></td>
                                    <td class="text-end fw-bold"><?= formatSo($shelf['soLuongConXep']) ?>
                                        <?= $h($shelf['donViTinh']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($dispatchOrders && $byLot): ?>
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-dark small"><i class="bi bi-clipboard-check me-1"></i> ĐỐI CHIẾU SỐ LƯỢNG PHIẾU
                    NHẬP VÀ LỆNH ĐIỀU PHỐI</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th>Hàng hóa / SKU</th>
                                <th>Mã lô</th>
                                <th class="text-end">Số lượng trên phiếu</th>
                                <th class="text-end">Đã phân bổ vào kệ</th>
                                <th class="text-end">Chênh lệch chưa phân bổ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($byLot as $it): ?>
                                <?php $remain = $it['soLuongPhieu'] - $it['soLuongDaPhanBo']; ?>
                                <tr>
                                    <td><span class="fw-semibold"><?= $h($it['tenHang']) ?></span>
                                        <code><?= $h($it['maSKU']) ?></code></td>
                                    <td><?= $h($it['maLo']) ?></td>
                                    <td class="text-end"><?= formatSo($it['soLuongPhieu']) ?>         <?= $h($it['donViTinh']) ?></td>
                                    <td class="text-end fw-bold"><?= formatSo($it['soLuongDaPhanBo']) ?>
                                        <?= $h($it['donViTinh']) ?></td>
                                    <td class="text-end fw-bold <?= abs($remain) < 0.0005 ? 'text-success' : 'text-danger' ?>">
                                        <?= abs($remain) < 0.0005 ? 'Đã phân bổ đủ' : formatSo($remain) . ' ' . $h($it['donViTinh']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>