<?php
/**
 * View: Lập phiếu phân bổ số lượng (1 form phẳng chuẩn KiotViet)
 */
use App\Core\Csrf;

$allocMap = [];
if (!empty($suggestedAlloc)) {
    foreach ($suggestedAlloc as $it) {
        $k = ($it['maLo'] ?? '') . '__' . ($it['maViTri'] ?? '');
        $allocMap[$k] = (float)($it['soLuongPhanBo'] ?? 0);
    }
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=phan-bo/index" class="text-decoration-none">Phân bổ số lượng</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập phiếu phân bổ</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Lập phiếu phân bổ số lượng</h1>
        </div>
        <a href="?route=phan-bo/index" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <form id="allocationForm" method="POST" action="?route=phan-bo/create">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_action" id="formActionInput" value="save">
        <input type="hidden" name="maLenhSX" id="hiddenOrderInput" value="<?= htmlspecialchars($selectedOrder) ?>">
        <input type="hidden" name="maKhoNguon" id="hiddenKhoInput" value="<?= htmlspecialchars($selectedKho) ?>">

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin chung phiếu phân bổ</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold text-secondary mb-1">Lệnh sản xuất <span class="text-danger">*</span></label>
                        <select id="orderSelect" class="form-select form-select-sm" onchange="onOrderSelectChange(this.value)" required>
                            <option value="">-- Chọn lệnh sản xuất chờ phân bổ --</option>
                            <?php foreach ($pendingOrders as $p): ?>
                                <option value="<?= htmlspecialchars($p['maLenhSX']) ?>" <?= $selectedOrder === $p['maLenhSX'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['maLenhSX']) ?> - <?= htmlspecialchars($p['maKeHoach']) ?> (<?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary mb-1">Kho nguồn <span class="text-danger">*</span></label>
                        <select id="khoSelect" class="form-select form-select-sm" onchange="onKhoSelectChange(this.value)" <?= empty($selectedOrder) ? 'disabled' : '' ?>>
                            <option value="AUTO" <?= $selectedKho === 'AUTO' ? 'selected' : '' ?>>Tự động chọn theo kho khả dụng (FEFO)</option>
                            <?php foreach ($warehouses as $wh): ?>
                                <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= $selectedKho === $wh['maKho'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($wh['maKho']) ?> - <?= htmlspecialchars($wh['tenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú</label>
                        <input type="text" name="ghiChu" class="form-control form-control-sm" placeholder="Ghi chú phiếu phân bổ..." value="<?= htmlspecialchars($ghiChu) ?>">
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($selectedOrder) && !empty($orderNeeds)): ?>
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-boxes me-1" style="color: #1d4ed8;"></i> Danh sách NVL &amp; Lô phân bổ (Ưu tiên FEFO)</span>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerSuggestFEFO()">
                        <i class="bi bi-magic me-1"></i> Gợi ý tự động FEFO
                    </button>
                </div>
                <div class="card-body p-3">
                    <?php $rowIdx = 0; ?>
                    <?php foreach ($orderNeeds as $nvl): ?>
                        <?php
                            $sku = $nvl['maSKU'];
                            $remainNeed = (float)$nvl['soLuongConLai'];
                            if ($remainNeed <= 0) continue;
                            $lots = $availableLotsBySku[$sku] ?? [];
                        ?>
                        <div class="border rounded mb-3 overflow-hidden">
                            <div class="bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-primary"><?= htmlspecialchars($sku) ?> - <?= htmlspecialchars($nvl['tenHang']) ?></strong>
                                    <span class="text-muted small ms-2">(ĐVT: <?= htmlspecialchars($nvl['donViTinh']) ?>)</span>
                                </div>
                                <span class="badge bg-warning text-dark">Cần cấp còn lại: <?= formatSo($remainNeed) ?> <?= htmlspecialchars($nvl['donViTinh']) ?></span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light text-secondary">
                                        <tr>
                                            <th style="width: 140px;">Mã Lô</th>
                                            <?php if ($selectedKho === 'AUTO'): ?><th>Kho nguồn</th><?php endif; ?>
                                            <th>Vị trí lưu kho</th>
                                            <th>Hạn sử dụng</th>
                                            <th class="text-end">Tồn thực tế</th>
                                            <th class="text-end">Đang giữ chỗ</th>
                                            <th class="text-end">Tồn khả dụng</th>
                                            <th class="text-end" style="width: 140px;">SL phân bổ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($lots)): ?>
                                            <tr>
                                                <td colspan="<?= $selectedKho === 'AUTO' ? 8 : 7 ?>" class="text-center text-muted py-3">
                                                    Không có lô khả dụng<?= $selectedKho !== 'AUTO' ? ' tại kho ' . htmlspecialchars($selectedKho) : '' ?>.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($lots as $lot): ?>
                                                <?php
                                                    $rowIdx++;
                                                    $loKey = $lot['maLo'] . '__' . $lot['maViTri'];
                                                    $val = $allocMap[$loKey] ?? '';
                                                    $daysLeft = (int)($lot['soNgayConLai'] ?? 0);
                                                    $isExpSoon = ($lot['ngayHetHan'] !== null && $daysLeft <= 7);
                                                ?>
                                                <tr class="<?= $isExpSoon ? 'table-warning' : '' ?>">
                                                    <td>
                                                        <strong><?= htmlspecialchars($lot['maLo']) ?></strong>
                                                        <?php if ($isExpSoon): ?>
                                                            <span class="badge bg-danger ms-1">CẬN DATE</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <?php if ($selectedKho === 'AUTO'): ?>
                                                        <td><span class="badge bg-primary"><?= htmlspecialchars($lot['maKho']) ?></span> <small class="text-muted"><?= htmlspecialchars($lot['tenKho']) ?></small></td>
                                                    <?php endif; ?>
                                                    <td><?= htmlspecialchars($lot['tenViTri']) ?></td>
                                                    <td>
                                                        <?= !empty($lot['ngayHetHan']) ? date('d/m/Y', strtotime($lot['ngayHetHan'])) : 'Không giới hạn' ?>
                                                        <?php if ($daysLeft > 0): ?>
                                                            <small class="text-muted d-block">(còn <?= $daysLeft ?> ngày)</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-end text-muted"><?= formatSo($lot['soLuongThucTe']) ?></td>
                                                    <td class="text-end text-muted"><?= formatSo($lot['soLuongGiuCho']) ?></td>
                                                    <td class="text-end fw-bold text-primary"><?= formatSo($lot['tonKhaDungLo']) ?></td>
                                                    <td class="text-end">
                                                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maLo]" value="<?= htmlspecialchars($lot['maLo']) ?>">
                                                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maViTri]" value="<?= htmlspecialchars($lot['maViTri']) ?>">
                                                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maSKU]" value="<?= htmlspecialchars($sku) ?>">
                                                        <input type="number"
                                                               name="allocations[<?= $rowIdx ?>][soLuongPhanBo]"
                                                               class="form-control form-control-sm text-end fw-bold d-inline-block"
                                                               style="width: 110px;"
                                                               min="0"
                                                               max="<?= formatInputNumber($lot['tonKhaDungLo'], $lot['donViTinh'] ?? '') ?>"
                                                               step="<?= getInputStep($lot['donViTinh'] ?? '') ?>"
                                                               value="<?= htmlspecialchars(formatInputNumber($val, $lot['donViTinh'] ?? '')) ?>"
                                                               placeholder="0">
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="?route=phan-bo/index" class="btn btn-danger btn-sm" onclick="return confirm('Dữ liệu chưa lưu sẽ bị mất, bạn có chắc chắn muốn hủy?');">Hủy</a>
                    <button type="button" class="btn btn-success btn-sm px-3" onclick="submitAllocation()">
                        <i class="bi bi-check2-circle me-1"></i> Lưu phiếu phân bổ
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </form>
</div>

<script>
function onOrderSelectChange(orderId) {
    if (orderId) {
        window.location.href = '?route=phan-bo/create&lenh=' + encodeURIComponent(orderId);
    } else {
        window.location.href = '?route=phan-bo/create';
    }
}

function onKhoSelectChange(khoId) {
    const orderId = document.getElementById('hiddenOrderInput').value;
    if (khoId && orderId) {
        window.location.href = '?route=phan-bo/create&lenh=' + encodeURIComponent(orderId) + '&kho_id=' + encodeURIComponent(khoId);
    }
}

function triggerSuggestFEFO() {
    document.getElementById('formActionInput').value = 'suggest';
    document.getElementById('allocationForm').submit();
}

function submitAllocation() {
    if (confirm('Xác nhận tạo phiếu phân bổ số lượng tồn kho cho lệnh sản xuất?')) {
        document.getElementById('formActionInput').value = 'save';
        document.getElementById('allocationForm').submit();
    }
}
</script>
