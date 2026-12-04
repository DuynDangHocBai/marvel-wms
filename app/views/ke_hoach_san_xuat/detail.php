<?php

$plan = $plan ?? [];
$items = $plan['items'] ?? [];
$materials = $plan['materials'] ?? [];
$allocations = $plan['allocations'] ?? [];

$tongSL = 0.0;
$tongDaGiao = 0.0;

foreach ($items as $it) {
    $tongSL += (float)($it['soLuongSanXuat'] ?? 0);
    $tongDaGiao += (float)($it['soLuongDaGiaoLenh'] ?? 0);
}

$tongConLai = max(0.0, $tongSL - $tongDaGiao);
$tienDo = ($tongSL > 0) ? round(($tongDaGiao / $tongSL) * 100, 1) : 0.0;
$tienDoHienThi = min(100, max(0, $tienDo));

$trangThai = $plan['trangThai'] ?? '';
$maKH = htmlspecialchars($plan['maKeHoach'] ?? '');

$trangThaiInfo = [
    'DA_DUYET' => [
        'label' => 'Đã duyệt',
        'badge' => 'bg-success',
    ],
    'CHO_DUYET' => [
        'label' => 'Chờ duyệt',
        'badge' => 'bg-warning text-dark',
    ],
    'TU_CHOI' => [
        'label' => 'Từ chối',
        'badge' => 'bg-danger',
    ],
    'DA_HUY' => [
        'label' => 'Đã hủy',
        'badge' => 'bg-secondary',
    ],
    'DANG_THUC_HIEN' => [
        'label' => 'Đang thực hiện',
        'badge' => 'bg-info text-dark',
    ],
    'HOAN_THANH' => [
        'label' => 'Hoàn thành',
        'badge' => 'bg-primary',
    ],
];

$status = $trangThaiInfo[$trangThai] ?? [
    'label' => $trangThai ?: 'Chưa xác định',
    'badge' => 'bg-secondary',
];

$linkedOrders = array_values(array_unique(array_filter(array_column($allocations, 'maDonHang'))));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- 1. HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item"><a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none">Kế hoạch sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maKH ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Kế hoạch sản xuất: <?= $maKH ?></h4>
            <small class="text-muted">Theo dõi thông tin, sản lượng kế hoạch, nhu cầu nguyên vật liệu và tiến độ giao lệnh sản xuất</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $status['badge'] ?> px-3 py-2"><?= htmlspecialchars($status['label']) ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In phiếu
            </button>
            <a href="?route=ke-hoach-san-xuat/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- 2. 4 THẺ KPI -->
    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 border-start border-primary border-4 h-100">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-seam text-primary me-1"></i> TỔNG SẢN LƯỢNG KẾ HOẠCH
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSoLuong($tongSL) ?></h3>
                    <small class="text-muted">Tổng số lượng thành phẩm</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 border-start border-success border-4 h-100">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-check2-circle text-success me-1"></i> ĐÃ GIAO LỆNH SẢN XUẤT
                    </small>
                    <h3 class="fw-bold text-success mb-1"><?= formatSoLuong($tongDaGiao) ?></h3>
                    <small class="text-muted">Sản lượng đã phát lệnh</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 border-start border-warning border-4 h-100">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-hourglass-split text-warning me-1"></i> SẢN LƯỢNG CÒN LẠI
                    </small>
                    <h3 class="fw-bold text-dark mb-1"><?= formatSoLuong($tongConLai) ?></h3>
                    <small class="text-muted">Số lượng chưa giao lệnh</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 border-start border-info border-4 h-100">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-graph-up-arrow text-info me-1"></i> TIẾN ĐỘ GIAO LỆNH
                    </small>
                    <h3 class="fw-bold text-info mb-2"><?= $tienDo ?>%</h3>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-info" role="progressbar" style="width: <?= $tienDoHienThi ?>%;" aria-valuenow="<?= $tienDoHienThi ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. THÔNG TIN CHUNG KẾ HOẠCH SẢN XUẤT -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG KẾ HOẠCH SẢN XUẤT</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3" style="font-size: 13.5px;">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Mã kế hoạch:</span>
                        <strong class="text-primary"><?= $maKH ?: '—' ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Đơn hàng liên kết:</span>
                        <div>
                            <?php if (!empty($linkedOrders)): ?>
                                <?php foreach ($linkedOrders as $maDH): ?>
                                    <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($maDH) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Xưởng sản xuất:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars(!empty($plan['tenXuong']) ? $plan['tenXuong'] : '—') ?></span>
                    </div>
                    <div class="d-flex mb-0">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Vị trí xưởng:</span>
                        <span><?= htmlspecialchars(!empty($plan['viTriXuong']) ? $plan['viTriXuong'] : '—') ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Người lập:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($plan['tenNhanVienLap'] ?? $plan['maNhanVienLap'] ?? '—') ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Ngày lập:</span>
                        <span><?= !empty($plan['ngayLap']) ? date('d/m/Y H:i', strtotime($plan['ngayLap'])) : '—' ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Thời gian thực hiện:</span>
                        <span>
                            <?= !empty($plan['ngayBatDau']) ? date('d/m/Y', strtotime($plan['ngayBatDau'])) : '—' ?>
                            –
                            <?= !empty($plan['ngayHoanThanh']) ? date('d/m/Y', strtotime($plan['ngayHoanThanh'])) : '—' ?>
                        </span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 150px; flex-shrink: 0;">Ghi chú:</span>
                        <span class="text-muted"><?= !empty($plan['ghiChu']) ? nl2br(htmlspecialchars($plan['ghiChu'])) : '—' ?></span>
                    </div>
                    <?php if (!empty($plan['nguoiDuyet'])): ?>
                        <div class="d-flex mb-2">
                            <span class="text-muted" style="width: 150px; flex-shrink: 0;">Người duyệt:</span>
                            <span class="fw-semibold"><?= htmlspecialchars($plan['nguoiDuyet']) ?>
                                <?php if (!empty($plan['ngayDuyet'])): ?>
                                    <small class="text-muted fw-normal">(<?= date('d/m/Y H:i', strtotime($plan['ngayDuyet'])) ?>)</small>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($plan['lyDoTuChoi'])): ?>
                        <div class="d-flex mb-0">
                            <span class="text-muted" style="width: 150px; flex-shrink: 0;">Lý do từ chối:</span>
                            <span class="text-danger fw-semibold"><?= htmlspecialchars($plan['lyDoTuChoi']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. DANH MỤC THÀNH PHẨM KẾ HOẠCH -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark small"><i class="bi bi-box-seam me-1"></i> DANH MỤC THÀNH PHẨM KẾ HOẠCH (<?= count($items) ?> MẶT HÀNG)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 110px;">Mã SKU</th>
                            <th>Tên thành phẩm</th>
                            <th style="width: 240px;">Xưởng chuyên trách</th>
                            <th class="text-center" style="width: 75px;">ĐVT</th>
                            <th class="text-end" style="width: 120px;">Số lượng KH</th>
                            <th class="text-end" style="width: 120px;">Đã giao lệnh</th>
                            <th class="text-end fw-bold" style="width: 120px;">Còn lại</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Chưa có sản phẩm trong kế hoạch này.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $idx => $it): ?>
                                <?php
                                $itKH = (float)($it['soLuongSanXuat'] ?? 0);
                                $itDaGiao = (float)($it['soLuongDaGiaoLenh'] ?? 0);
                                $itConLai = (float)($it['soLuongConLai'] ?? 0);
                                $dvt = $it['donViTinh'] ?? '';
                                ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <a href="?route=products/show&maSKU=<?= urlencode($it['maSKU'] ?? '') ?>" class="text-decoration-none fw-semibold">
                                            <code><?= htmlspecialchars($it['maSKU'] ?? '') ?></code>
                                        </a>
                                    </td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang'] ?? '') ?></td>
                                    <td>
                                        <?php if (!empty($it['maXuong']) || !empty($it['tenXuong'])): ?>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars(trim(($it['maXuong'] ?? '') . (!empty($it['tenXuong']) ? ' - ' . $it['tenXuong'] : ''))) ?></div>
                                            <?php if (!empty($it['viTriXuong'])): ?>
                                                <small class="text-muted"><?= htmlspecialchars($it['viTriXuong']) ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?= htmlspecialchars($dvt) ?></td>
                                    <td class="text-end fw-semibold"><?= formatSoLuong($itKH, $dvt) ?></td>
                                    <td class="text-end text-success fw-semibold"><?= formatSoLuong($itDaGiao, $dvt) ?></td>
                                    <td class="text-end text-primary fw-bold"><?= formatSoLuong($itConLai, $dvt) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($items)): ?>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="5" class="text-end fw-bold text-secondary">TỔNG CỘNG:</td>
                                <td class="text-end fw-bold text-dark"><?= formatSoLuong($tongSL) ?></td>
                                <td class="text-end fw-bold text-success"><?= formatSoLuong($tongDaGiao) ?></td>
                                <td class="text-end fw-bold text-primary"><?= formatSoLuong($tongConLai) ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- 5. NHU CẦU NGUYÊN VẬT LIỆU DỰ KIẾN (THEO BOM) -->
    <?php if (!empty($materials)): ?>
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark small"><i class="bi bi-boxes me-1 text-success"></i> NHU CẦU NGUYÊN VẬT LIỆU DỰ KIẾN (THEO BOM) (<?= count($materials) ?> LOẠI)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 50px;" class="text-center">STT</th>
                                <th style="width: 140px;">Mã NVL</th>
                                <th>Tên nguyên vật liệu</th>
                                <th class="text-center" style="width: 90px;">ĐVT</th>
                                <th class="text-end" style="width: 180px;">Tổng nhu cầu dự kiến</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materials as $idx => $material): ?>
                                <?php $nvlDvt = $material['donViTinh'] ?? ''; ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($material['maNVL'] ?? '') ?></code></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($material['tenHang'] ?? '') ?></td>
                                    <td class="text-center"><?= htmlspecialchars($nvlDvt) ?></td>
                                    <td class="text-end fw-bold text-primary"><?= formatSoLuong($material['soLuongCan'] ?? 0, $nvlDvt) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ĐƠN HÀNG ĐƯỢC PHÂN BỔ -->
    <?php if (!empty($allocations)): ?>
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-dark small"><i class="bi bi-receipt me-1"></i> ĐƠN HÀNG ĐƯỢC PHÂN BỔ (<?= count($allocations) ?> DÒNG)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 50px;" class="text-center">STT</th>
                                <th style="width: 150px;">Mã đơn hàng</th>
                                <th style="width: 110px;">Mã SKU</th>
                                <th>Tên thành phẩm</th>
                                <th class="text-end" style="width: 150px;">Số lượng phân bổ</th>
                                <th class="text-center" style="width: 140px;">Ngày giao dự kiến</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allocations as $idx => $allocation): ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><strong class="text-primary"><?= htmlspecialchars($allocation['maDonHang'] ?? '') ?></strong></td>
                                    <td><code><?= htmlspecialchars($allocation['maSKU'] ?? '') ?></code></td>
                                    <td><?= htmlspecialchars($allocation['tenHang'] ?? '') ?></td>
                                    <td class="text-end fw-bold"><?= formatSoLuong($allocation['soLuongPhanBo'] ?? 0) ?></td>
                                    <td class="text-center">
                                        <?= !empty($allocation['ngayGiaoDuKien']) ? date('d/m/Y', strtotime($allocation['ngayGiaoDuKien'])) : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- 6. THANH HÀNH ĐỘNG DƯỚI CÙNG BÊN PHẢI -->
    <?php
    $canApprovePlan = ($trangThai === 'CHO_DUYET' && \App\Core\Auth::hasRole(['BGD']));
    $canCreateOrderFromPlan = ($trangThai === 'DA_DUYET' && $tongConLai > 0 && \App\Core\Auth::can('lenh-san-xuat', 'create'));
    ?>
    <?php if ($canApprovePlan || $canCreateOrderFromPlan): ?>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <?php if ($canApprovePlan): ?>
                <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('bgdRejectPlanModal').style.display='flex'">
                    <i class="bi bi-x-circle me-1"></i> Từ chối
                </button>
                <form method="POST" action="?route=ke-hoach-san-xuat/approve" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn phê duyệt chứng từ này không?');">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="maKeHoach" value="<?= $maKH ?>">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Phê duyệt
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($canCreateOrderFromPlan): ?>
                <a href="?route=lenh-san-xuat/create&plan_id=<?= urlencode($plan['maKeHoach']) ?>"
                    class="btn btn-primary btn-sm"
                    onclick="return confirm('Chuyển sang màn hình tạo lệnh sản xuất từ kế hoạch này?');">
                    <i class="bi bi-gear-wide-connected me-1"></i> Tạo lệnh sản xuất
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($trangThai === 'CHO_DUYET' && \App\Core\Auth::hasRole(['BGD'])): ?>
<div id="bgdRejectPlanModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 480px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-danger"><i class="bi bi-x-circle me-1"></i> Từ chối kế hoạch sản xuất</span>
            <button type="button" class="btn-close" onclick="document.getElementById('bgdRejectPlanModal').style.display='none'"></button>
        </div>
        <form method="POST" action="?route=ke-hoach-san-xuat/reject" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối chứng từ này không?');">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="maKeHoach" value="<?= $maKH ?>">
            <div class="card-body p-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Lý do từ chối <span class="text-danger">*</span></label>
                <textarea name="lyDoTuChoi" class="form-control form-control-sm" rows="3" required placeholder="Nhập lý do từ chối kế hoạch sản xuất..."></textarea>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('bgdRejectPlanModal').style.display='none'">Đóng</button>
                <button type="submit" class="btn btn-danger btn-sm">Xác nhận từ chối</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
