<?php
/**
 * View: Lập đề nghị mua NVL mới (Chuẩn KiotViet ERP)
 * @var array $approvedPlans Danh sách kế hoạch đã duyệt
 * @var array $allMaterials Danh sách tất cả NVL (để thêm ngoài kế hoạch)
 * @var string $selectedPlanId Mã kế hoạch đang chọn
 * @var array|null $planDetail Chi tiết kế hoạch
 * @var array $calculatedItems Danh sách NVL tính toán theo công thức
 * @var array $formData Dữ liệu form submit lại nếu lỗi
 * @var array $currentUser Thông tin người dùng đăng nhập
 */
use App\Core\Csrf;

$ngayCanHang = $formData['ngayCanHang'] ?? date('Y-m-d', strtotime('+7 days'));
$lyDo = $formData['lyDo'] ?? '';
$displayItems = !empty($formData['items']) ? $formData['items'] : $calculatedItems;
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch</a></li>
                    <li class="breadcrumb-item"><a href="?route=de-nghi-mua/index" class="text-decoration-none">Đề nghị mua NVL</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập đề nghị mới</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lập đề nghị mua nguyên vật liệu</h4>
            <small class="text-muted">Tính toán nhu cầu mua bổ sung theo công thức cân đối tồn khả dụng, tồn tối thiểu và hàng đang về</small>
        </div>
        <div>
            <span class="badge bg-warning text-dark px-3 py-2">ĐANG SOẠN THẢO</span>
        </div>
    </div>

    <form id="proposalForm" method="POST" action="?route=de-nghi-mua/create">
        <?= Csrf::field() ?>

        <!-- THẺ 1: THÔNG TIN ĐỀ NGHỊ MUA -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> 1. THÔNG TIN CHUNG ĐỀ NGHỊ MUA</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-5 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Kế hoạch sản xuất <span class="text-danger">*</span></label>
                        <select name="maKeHoach" id="planSelect" class="form-select form-select-sm" onchange="onPlanSelectChange(this.value)">
                            <option value="">-- Chọn kế hoạch đã duyệt (hoặc ngoài kế hoạch) --</option>
                            <?php foreach ($approvedPlans as $p): ?>
                                <option value="<?= htmlspecialchars($p['maKeHoach']) ?>" <?= $selectedPlanId === $p['maKeHoach'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['maKeHoach']) ?> - Xưởng: <?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong']) ?> (Bắt đầu: <?= date('d/m', strtotime($p['ngayBatDau'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Người lập đề nghị</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="<?= htmlspecialchars(($currentUser['hoTen'] ?? 'Lập kế hoạch') . ' (' . ($currentUser['chucDanh'] ?? 'LKH') . ')') ?>" readonly>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ngày cần hàng <span class="text-danger">*</span></label>
                        <input type="date" name="ngayCanHang" class="form-control form-control-sm" value="<?= htmlspecialchars($ngayCanHang) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Lý do đề nghị mua</label>
                    <textarea name="lyDo" class="form-control form-control-sm" rows="2" placeholder="Ghi chú mục đích mua bổ sung, phục vụ đơn hàng gấp..."><?= htmlspecialchars($lyDo) ?></textarea>
                </div>
            </div>
        </div>

        <!-- THẺ 2: DANH SÁCH NVL -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark small"><i class="bi bi-cart3 me-1"></i> 2. DANH SÁCH NGUYÊN VẬT LIỆU ĐỀ NGHỊ MUA</span>
                    <span class="badge bg-secondary ms-2" id="itemCountBadge"><?= count($displayItems) ?> mặt hàng</span>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="openAddNonPlanModal()">
                        <i class="bi bi-plus-lg me-1"></i> Thêm NVL ngoài kế hoạch
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="proposalTable" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 100px;">Mã SKU</th>
                                <th>Tên nguyên vật liệu</th>
                                <th class="text-end" style="width: 90px;">Nhu cầu SX</th>
                                <th class="text-end" style="width: 90px;">Khả dụng</th>
                                <th class="text-end" style="width: 90px;">Tối thiểu</th>
                                <th class="text-end" style="width: 90px;">Đang về</th>
                                <th class="text-end fw-bold text-primary" style="width: 100px;">SL Đề xuất</th>
                                <th class="text-end fw-bold" style="width: 120px;">SL Mua <span class="text-danger">*</span></th>
                                <th class="text-end" style="width: 110px;">Đơn giá</th>
                                <th class="text-end fw-bold" style="width: 130px;">Thành tiền</th>
                                <th class="text-center" style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php if (empty($displayItems)): ?>
                                <tr id="emptyRow">
                                    <td colspan="11" class="text-center py-4 text-muted">
                                        Vui lòng chọn Kế hoạch sản xuất ở trên để hệ thống tự động tính toán nhu cầu nguyên vật liệu theo định mức BOM.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                    $tongTienAll = 0.0;
                                    foreach ($displayItems as $idx => $it): 
                                        $sku = $it['maSKU'];
                                        $slDeXuat = (float)($it['soLuongDeXuat'] ?? 0);
                                        $slMua = isset($it['soLuongMua']) ? (float)$it['soLuongMua'] : $slDeXuat;
                                        $price = (float)($it['giaNhap'] ?? 0);
                                        $lineTotal = $slMua * $price;
                                        $tongTienAll += $lineTotal;
                                ?>
                                    <tr id="row_<?= htmlspecialchars($sku) ?>">
                                        <td>
                                            <code><?= htmlspecialchars($sku) ?></code>
                                            <input type="hidden" name="items[<?= $idx ?>][maSKU]" value="<?= htmlspecialchars($sku) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][tenHang]" value="<?= htmlspecialchars($it['tenHang'] ?? '') ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][donViTinh]" value="<?= htmlspecialchars($it['donViTinh'] ?? 'kg') ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][nhuCauSX]" value="<?= htmlspecialchars($it['nhuCauSX'] ?? 0) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][tonKhaDung]" value="<?= htmlspecialchars($it['tonKhaDung'] ?? 0) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][tonToiThieu]" value="<?= htmlspecialchars($it['tonToiThieu'] ?? 0) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][hangDangVe]" value="<?= htmlspecialchars($it['hangDangVe'] ?? 0) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][soLuongDeXuat]" value="<?= htmlspecialchars($slDeXuat) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][giaNhap]" value="<?= htmlspecialchars($price) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][ngoaiKeHoach]" value="<?= !empty($it['ngoaiKeHoach']) ? 1 : 0 ?>">
                                            <?php if (!empty($it['ngoaiKeHoach'])): ?>
                                                <input type="hidden" name="items[<?= $idx ?>][lyDoRieng]" value="<?= htmlspecialchars($it['lyDoRieng'] ?? '') ?>">
                                                <span class="badge bg-warning text-dark d-block mt-1">Ngoài KH</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang'] ?? '') ?></div>
                                            <small class="text-muted">ĐVT: <?= htmlspecialchars($it['donViTinh'] ?? 'kg') ?></small>
                                            <?php if ($slDeXuat <= 0 || !empty($it['canhBaoTonDu'])): ?>
                                                <div class="alert alert-warning py-1 px-2 mt-1 mb-0 small">
                                                    <i class="bi bi-exclamation-triangle me-1"></i> Tồn kho và hàng đang về đã đủ cho kế hoạch.
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end"><?= formatSo($it['nhuCauSX'] ?? 0) ?></td>
                                        <td class="text-end"><?= formatSo($it['tonKhaDung'] ?? 0) ?></td>
                                        <td class="text-end"><?= formatSo($it['tonToiThieu'] ?? 0) ?></td>
                                        <td class="text-end"><?= formatSo($it['hangDangVe'] ?? 0) ?></td>
                                        <td class="text-end fw-bold text-primary">
                                            <?= formatSo($slDeXuat) ?>
                                        </td>
                                        <td class="text-end">
                                            <input type="number" 
                                                   name="items[<?= $idx ?>][soLuongMua]" 
                                                   class="form-control form-control-sm text-end fw-bold d-inline-block qty-input" 
                                                   min="0.01" 
                                                   step="0.01" 
                                                   value="<?= htmlspecialchars((string)$slMua) ?>" 
                                                   data-price="<?= $price ?>" 
                                                   oninput="recalcTotals()" 
                                                   style="width: 100px;"
                                                   required>
                                        </td>
                                        <td class="text-end text-muted"><?= formatSo($price, true) ?></td>
                                        <td class="text-end fw-bold text-success line-total"><?= formatSo($lineTotal, true) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-link text-danger p-0" title="Xóa dòng" onclick="removeRow('row_<?= htmlspecialchars($sku) ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="8" class="text-end fw-bold text-secondary">TỔNG TIỀN DỰ TOÁN MUA HÀNG:</td>
                                <td colspan="2" class="text-end fw-bold text-primary fs-6" id="totalAmountText">
                                    <?= isset($tongTienAll) ? formatSo($tongTienAll, true) : '0 đ' ?>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- THẺ 3: TIÊU CHUẨN THẨM ĐỊNH -->
        <div class="card shadow-sm border-0 mb-3 border-start border-info border-4">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-shield-check me-1"></i> 3. TIÊU CHUẨN THẨM ĐỊNH ĐỀ NGHỊ MUA</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-2 small text-muted">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span>Công thức: <code>SL đề xuất = max(0, Nhu cầu SX + Tồn tối thiểu - Tồn khả dụng - Đang về)</code></span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span>Ngày cần hàng phải lớn hơn hoặc bằng ngày hiện tại</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span>Số lượng mua mỗi dòng phải lớn hơn 0</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <span>Mặt hàng ngoài kế hoạch phải có lý do giải trình</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOTTOM TOOLBAR -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=de-nghi-mua/index" class="btn btn-outline-secondary btn-sm" onclick="return confirmCancel(event)">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ (Esc)
                </a>
                <button type="submit" class="btn btn-success btn-sm px-3" onclick="return confirmSubmit()">
                    <i class="bi bi-send-check me-1"></i> Lưu đề nghị mua (Ctrl+S)
                </button>
            </div>
        </div>
    </form>
</div>

<script>
const materialsMap = <?= json_encode(array_column($allMaterials, null, 'maSKU'), JSON_UNESCAPED_UNICODE) ?>;

function onPlanSelectChange(planId) {
    if (planId) {
        window.location.href = '?route=de-nghi-mua/create&plan_id=' + encodeURIComponent(planId);
    }
}

function recalcTotals() {
    var inputs = document.querySelectorAll('.qty-input');
    var grandTotal = 0;
    inputs.forEach(function(inp) {
        var qty = parseFloat(inp.value) || 0;
        var price = parseFloat(inp.getAttribute('data-price')) || 0;
        var total = qty * price;
        var row = inp.closest('tr');
        if (row) {
            var lineTotCell = row.querySelector('.line-total');
            if (lineTotCell) {
                lineTotCell.innerText = Math.round(total).toLocaleString('vi-VN') + ' đ';
            }
        }
        grandTotal += total;
    });
    var totalText = document.getElementById('totalAmountText');
    if (totalText) {
        totalText.innerText = Math.round(grandTotal).toLocaleString('vi-VN') + ' đ';
    }
    updateBadgeCount();
}

function updateBadgeCount() {
    var rows = document.querySelectorAll('#tableBody tr:not(#emptyRow)');
    var badge = document.getElementById('itemCountBadge');
    if (badge) {
        badge.innerText = rows.length + ' mặt hàng';
    }
}

function removeRow(rowId) {
    var r = document.getElementById(rowId);
    if (r) {
        r.remove();
        recalcTotals();
        var rows = document.querySelectorAll('#tableBody tr:not(#emptyRow)');
        if (rows.length === 0) {
            var tbody = document.getElementById('tableBody');
            tbody.innerHTML = '<tr id="emptyRow"><td colspan="11" class="text-center py-4 text-muted">Danh sách mặt hàng đang trống. Vui lòng chọn Kế hoạch hoặc thêm mặt hàng.</td></tr>';
        }
    }
}

function openAddNonPlanModal() {
    var sku = prompt('Nhập mã SKU nguyên vật liệu ngoài kế hoạch (vd: NVL002, NVL003, NVL007):');
    if (!sku) return;
    sku = sku.trim().toUpperCase();

    var mat = materialsMap[sku] || null;
    var defaultName = mat ? mat.tenHang : (sku + ' (Ngoài kế hoạch)');
    var dvt = mat ? mat.donViTinh : 'kg';
    var price = mat ? (parseFloat(mat.giaNhap) || 0) : 0;

    var qtyStr = prompt('Nhập số lượng mua đề xuất cho ' + sku + ' (' + defaultName + '):', '10');
    if (!qtyStr) return;
    var qty = parseFloat(qtyStr);
    if (isNaN(qty) || qty <= 0) {
        alert('Số lượng mua phải là số lớn hơn 0.');
        return;
    }

    var reason = prompt('Nhập lý do giải trình khi đề xuất NVL ngoài kế hoạch:');
    if (!reason || !reason.trim()) {
        alert('Vui lòng nhập lý do giải trình khi đề xuất mua NVL ngoài kế hoạch.');
        return;
    }

    if (document.getElementById('row_' + sku)) {
        alert('Mặt hàng ' + sku + ' đã có trong danh sách!');
        return;
    }

    var tbody = document.getElementById('tableBody');
    var emptyRow = document.getElementById('emptyRow');
    if (emptyRow) emptyRow.remove();

    var idx = document.querySelectorAll('#tableBody tr').length + 100;
    var lineTotal = qty * price;

    var tr = document.createElement('tr');
    tr.id = 'row_' + sku;
    tr.innerHTML = '<td><code>' + sku + '</code><span class="badge bg-warning text-dark d-block mt-1">Ngoài KH</span>' +
        '<input type="hidden" name="items[' + idx + '][maSKU]" value="' + sku + '">' +
        '<input type="hidden" name="items[' + idx + '][tenHang]" value="' + defaultName.replace(/"/g, '&quot;') + '">' +
        '<input type="hidden" name="items[' + idx + '][donViTinh]" value="' + dvt + '">' +
        '<input type="hidden" name="items[' + idx + '][nhuCauSX]" value="0">' +
        '<input type="hidden" name="items[' + idx + '][tonKhaDung]" value="' + (mat ? mat.tonKhaDung : 0) + '">' +
        '<input type="hidden" name="items[' + idx + '][tonToiThieu]" value="' + (mat ? mat.tonToiThieu : 0) + '">' +
        '<input type="hidden" name="items[' + idx + '][hangDangVe]" value="' + (mat ? mat.hangDangVe : 0) + '">' +
        '<input type="hidden" name="items[' + idx + '][soLuongDeXuat]" value="' + qty + '">' +
        '<input type="hidden" name="items[' + idx + '][giaNhap]" value="' + price + '">' +
        '<input type="hidden" name="items[' + idx + '][ngoaiKeHoach]" value="1">' +
        '<input type="hidden" name="items[' + idx + '][lyDoRieng]" value="' + reason.replace(/"/g, '&quot;') + '"></td>' +
        '<td><div class="fw-semibold text-dark">' + defaultName + '</div><small class="text-muted">ĐVT: ' + dvt + '</small></td>' +
        '<td class="text-end">0.00</td><td class="text-end">' + (mat ? parseFloat(mat.tonKhaDung).toFixed(2) : '0.00') + '</td>' +
        '<td class="text-end">' + (mat ? parseFloat(mat.tonToiThieu).toFixed(2) : '0.00') + '</td><td class="text-end">' + (mat ? parseFloat(mat.hangDangVe).toFixed(2) : '0.00') + '</td>' +
        '<td class="text-end fw-bold text-primary">' + qty.toFixed(2) + '</td>' +
        '<td class="text-end"><input type="number" min="0.01" step="0.01" name="items[' + idx + '][soLuongMua]" class="form-control form-control-sm text-end fw-bold d-inline-block qty-input" value="' + qty + '" data-price="' + price + '" oninput="recalcTotals()" style="width: 100px;" required></td>' +
        '<td class="text-end text-muted">' + Math.round(price).toLocaleString('vi-VN') + ' đ</td>' +
        '<td class="text-end fw-bold text-success line-total">' + Math.round(lineTotal).toLocaleString('vi-VN') + ' đ</td>' +
        '<td class="text-center"><button type="button" class="btn btn-sm btn-link text-danger p-0" title="Xóa dòng" onclick="removeRow(\'row_' + sku + '\')"><i class="bi bi-trash"></i></button></td>';

    tbody.appendChild(tr);
    recalcTotals();
}

function confirmSubmit() {
    var dateInput = document.querySelector('input[name="ngayCanHang"]');
    if (!dateInput || !dateInput.value) {
        alert('Vui lòng nhập ngày cần hàng hợp lệ!');
        if (dateInput) dateInput.focus();
        return false;
    }
    var rows = document.querySelectorAll('#tableBody tr:not(#emptyRow)');
    if (rows.length === 0) {
        alert('Danh sách đề nghị mua không được để trống!');
        return false;
    }
    var inputs = document.querySelectorAll('.qty-input');
    for (var i = 0; i < inputs.length; i++) {
        var val = parseFloat(inputs[i].value);
        if (isNaN(val) || val <= 0) {
            alert('Số lượng mua mỗi dòng phải lớn hơn 0!');
            inputs[i].focus();
            return false;
        }
    }
    return confirm('Xác nhận lập đề nghị mua nguyên vật liệu và gửi phê duyệt?');
}

function confirmCancel(e) {
    if (!confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
        e.preventDefault();
        return false;
    }
    return true;
}

// Phím tắt Ctrl+S và Esc
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        if (confirmSubmit()) {
            document.getElementById('proposalForm').submit();
        }
    }
    if (e.key === 'Escape') {
        if (confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
            window.location.href = '?route=de-nghi-mua/index';
        }
    }
});
</script>
