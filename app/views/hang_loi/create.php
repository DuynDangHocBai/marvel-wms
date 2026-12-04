<?php
/**
 * View: Lập đề xuất xử lý hàng lỗi hỏng (Chuẩn KiotViet ERP)
 * @var array $items Danh sách hàng lỗi hỏng còn có thể đề xuất (soLuongConLai > 0)
 * @var array $input Dữ liệu form đã submit
 * @var array|null $preview Kết quả tổng hợp nếu đã bấm nút Tổng hợp giá trị
 * @var array $currentUser Thông tin người dùng đăng nhập
 */
use App\Core\Csrf;

$selected = $input['selected'] ?? [];
if (!is_array($selected)) $selected = [];
$qtyInput = $input['qty'] ?? [];
if (!is_array($qtyInput)) $qtyInput = [];
$phuongAn = $input['phuongAn'] ?? 'TIEU_HUY';
$lyDo = $input['lyDo'] ?? '';
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
                    <li class="breadcrumb-item"><a href="?route=hang-loi/index" class="text-decoration-none">Đề xuất xử lý hàng lỗi</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập đề xuất mới</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lập đề xuất xử lý hàng lỗi</h4>
            <small class="text-muted">Chọn các lô hàng hỏng, lỗi bao bì hoặc cận date để đề xuất tiêu hủy hoặc trả lại nhà cung cấp</small>
        </div>
        <div>
            <span class="badge bg-warning text-dark px-3 py-2">ĐANG SOẠN THẢO</span>
        </div>
    </div>

    <form id="proposalForm" method="POST" action="?route=hang-loi/create">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" id="actionInput" value="save">

        <!-- THẺ 1: THÔNG TIN ĐỀ XUẤT -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> 1. THÔNG TIN ĐỀ XUẤT XỬ LÝ</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Người lập đề xuất</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="<?= htmlspecialchars(($currentUser['hoTen'] ?? 'Quản lý kho') . ' (' . ($currentUser['chucDanh'] ?? 'QLK') . ')') ?>" readonly>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Phương án xử lý <span class="text-danger">*</span></label>
                        <select name="phuongAn" class="form-select form-select-sm" id="phuongAnSelect" required>
                            <option value="TIEU_HUY" <?= $phuongAn === 'TIEU_HUY' ? 'selected' : '' ?>>Tiêu hủy (Hủy bỏ sản phẩm hỏng/cận date)</option>
                            <option value="TRA_NCC" <?= $phuongAn === 'TRA_NCC' ? 'selected' : '' ?>>Trả lại nhà cung cấp (Lỗi nguồn gốc nhập)</option>
                        </select>
                        <small class="text-muted d-block mt-1">Lưu ý: Hàng trả về từ khách không áp dụng trả lại NCC</small>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ngày đề xuất</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="<?= date('d/m/Y') ?>" readonly>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Lý do xử lý chi tiết <span class="text-danger">*</span></label>
                    <textarea name="lyDo" class="form-control form-control-sm" rows="3" maxlength="2000" required placeholder="Nhập lý do cụ thể (vd: Bánh quy lô BQ-1026-01 bị bong seal, kẹo rách bao bì, quá hạn lưu kho...)..."><?= htmlspecialchars($lyDo) ?></textarea>
                    <small class="text-muted">Nêu rõ tình trạng lỗi bao bì, kết luận QC, số lô hoặc lý do khách trả (tối đa 2.000 ký tự).</small>
                </div>
            </div>
        </div>

        <!-- THẺ 2: HÀNG LỖI CẦN XỬ LÝ -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark small"><i class="bi bi-box-seam me-1"></i> 2. CHỌN HÀNG HÓA LỖI, HỎNG CẦN XỬ LÝ</span>
                    <span class="badge bg-secondary ms-2"><?= count($items) ?> mặt hàng khả dụng</span>
                </div>
                <div>
                    <input type="text" id="filterItemInput" class="form-control form-control-sm" placeholder="Lọc nhanh tên, SKU, số lô..." style="width: 250px;">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="itemTable" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 50px;" class="text-center">CHỌN</th>
                                <th style="width: 120px;">Mã SKU</th>
                                <th>Tên hàng hóa</th>
                                <th>Lô / Hạn sử dụng</th>
                                <th>Kho / Vị trí</th>
                                <th>Chứng từ / Nguyên nhân</th>
                                <th class="text-end" style="width: 120px;">Lỗi còn lại</th>
                                <th class="text-end" style="width: 120px;">Đơn giá</th>
                                <th class="text-end" style="width: 130px;">Số lượng xử lý</th>
                                <th class="text-end" style="width: 140px;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4 text-muted">
                                        Hiện không có mặt hàng lỗi hỏng nào đang chờ xử lý.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $item): ?>
                                    <?php
                                    $id = $item['maHangLoi'];
                                    $isChecked = in_array($id, $selected);
                                    $conLai = (float)$item['soLuongConLai'];
                                    $currentQty = $qtyInput[$id] ?? '';
                                    $donGia = (float)$item['donGia'];
                                    $thanhTienRow = ($isChecked && is_numeric($currentQty)) ? ((float)$currentQty * $donGia) : 0;
                                    ?>
                                    <tr class="item-row" data-search="<?= strtolower(htmlspecialchars($item['tenHang'] . ' ' . $item['maSKU'] . ' ' . $item['soLo'])) ?>">
                                        <td class="text-center">
                                            <input type="checkbox" name="selected[]" value="<?= htmlspecialchars($id) ?>" class="form-check-input item-checkbox" data-id="<?= htmlspecialchars($id) ?>" <?= $isChecked ? 'checked' : '' ?> onchange="toggleItem(this)">
                                        </td>
                                        <td><code><?= htmlspecialchars($item['maSKU']) ?></code></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($item['tenHang']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($item['maHangLoi']) ?> · <?= htmlspecialchars($item['donViTinh']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($item['soLo']) ?></strong>
                                            <small class="text-muted d-block">HSD: <?= htmlspecialchars(date('d/m/Y', strtotime($item['ngayHetHan']))) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($item['maKho']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($item['tenKho'] ?? '') ?></small>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($item['nguyenNhan']) ?>">
                                                <?= htmlspecialchars($item['nguyenNhan']) ?>
                                            </div>
                                            <small class="text-muted"><?= htmlspecialchars($item['maChungTuNguon']) ?></small>
                                        </td>
                                        <td class="text-end">
                                            <strong><?= formatSo($conLai) ?></strong>
                                            <small class="text-muted d-block"><?= htmlspecialchars($item['donViTinh']) ?></small>
                                        </td>
                                        <td class="text-end">
                                            <span class="item-price" data-price="<?= $donGia ?>"><?= formatSo($donGia, true) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <input type="number" name="qty[<?= htmlspecialchars($id) ?>]" class="form-control form-control-sm text-end fw-bold d-inline-block qty-input" id="qty_<?= htmlspecialchars($id) ?>" min="1" max="<?= $conLai ?>" step="1" placeholder="SL" value="<?= htmlspecialchars((string)$currentQty) ?>" <?= !$isChecked ? 'disabled' : '' ?> oninput="calcRow('<?= htmlspecialchars($id) ?>')" style="width: 100px;">
                                        </td>
                                        <td class="text-end fw-bold text-danger">
                                            <span id="row_total_<?= htmlspecialchars($id) ?>"><?= formatSo($thanhTienRow, true) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <span id="selectedCountText" class="text-muted small">Đã chọn 0 mặt hàng</span>
                <span class="small text-muted">Số lượng xử lý không được vượt quá số lượng lỗi còn lại trong kho</span>
            </div>
        </div>

        <!-- THẺ 3: TỔNG HỢP GIÁ TRỊ & PREVIEW -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-calculator me-1"></i> 3. TỔNG HỢP GIÁ TRỊ ĐỀ XUẤT</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="card border p-3">
                            <small class="text-muted d-block mb-1">SỐ MẶT HÀNG ĐÃ CHỌN</small>
                            <h4 class="fw-bold mb-0 text-dark" id="kpiSelectedCount">0</h4>
                            <small class="text-muted">SKU bánh kẹo cần xử lý</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border p-3">
                            <small class="text-muted d-block mb-1">TỔNG SỐ LƯỢNG XỬ LÝ</small>
                            <h4 class="fw-bold mb-0 text-dark" id="kpiTotalQty">0</h4>
                            <small class="text-muted">Tổng số đơn vị hàng</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border border-danger p-3 bg-light">
                            <small class="text-danger fw-semibold d-block mb-1">TỔNG GIÁ TRỊ TẠM TÍNH</small>
                            <h4 class="fw-bold mb-0 text-danger" id="kpiTotalPrice">0 đ</h4>
                            <small class="text-muted">Căn cứ để Ban Giám Đốc xem xét</small>
                        </div>
                    </div>
                </div>

                <?php if ($preview): ?>
                    <div class="alert alert-success py-2 small mt-3">
                        <strong class="d-block mb-2"><i class="bi bi-check-circle me-1"></i> Kết quả tổng hợp từ hệ thống (Đã kiểm tra hợp lệ):</strong>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Mặt hàng</th>
                                        <th>Lô / HSD</th>
                                        <th class="text-end">Số lượng xử lý</th>
                                        <th class="text-end">Đơn giá</th>
                                        <th class="text-end">Thành tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($preview['chiTiet'] as $pLine): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($pLine['tenHang']) ?></strong> (<?= htmlspecialchars($pLine['maSKU']) ?>)</td>
                                            <td><?= htmlspecialchars($pLine['soLo']) ?> · <?= htmlspecialchars(date('d/m/Y', strtotime($pLine['ngayHetHan']))) ?></td>
                                            <td class="text-end"><?= formatSo($pLine['soLuongXuLy']) ?> <?= htmlspecialchars($pLine['donViTinh']) ?></td>
                                            <td class="text-end"><?= formatSo($pLine['donGia'], true) ?></td>
                                            <td class="text-end fw-bold text-danger"><?= formatSo($pLine['thanhTien'], true) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-light">
                                        <td colspan="4" class="text-end fw-bold">TỔNG GIÁ TRỊ TOÀN BỘ ĐỀ XUẤT:</td>
                                        <td class="text-end fw-bold text-danger fs-6"><?= formatSo($preview['tongGiaTri'], true) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TOOLBAR BOTTOM -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=hang-loi/index" class="btn btn-danger btn-sm"
                   onclick="return confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="submitForm('calculate')">
                        <i class="bi bi-calculator me-1"></i> Tổng hợp giá trị
                    </button>
                    <button type="button" class="btn btn-success btn-sm px-3" onclick="submitForm('save')">
                        <i class="bi bi-check-lg me-1"></i> Lưu đề xuất
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleItem(checkbox) {
    const id = checkbox.getAttribute('data-id');
    const input = document.getElementById('qty_' + id);
    if (checkbox.checked) {
        input.disabled = false;
        if (!input.value || input.value === '0') {
            input.value = 1;
        }
    } else {
        input.disabled = true;
    }
    calcRow(id);
    updateTotals();
}

function calcRow(id) {
    const checkbox = document.querySelector('input[data-id="' + id + '"]');
    const input = document.getElementById('qty_' + id);
    const row = checkbox.closest('tr');
    const priceEl = row.querySelector('.item-price');
    const price = parseFloat(priceEl.getAttribute('data-price') || 0);
    const totalEl = document.getElementById('row_total_' + id);

    if (checkbox.checked && input.value) {
        const qty = parseFloat(input.value) || 0;
        const total = qty * price;
        totalEl.innerText = total.toLocaleString('vi-VN') + ' đ';
    } else {
        totalEl.innerText = '0 đ';
    }
    updateTotals();
}

function updateTotals() {
    let count = 0;
    let totalQty = 0;
    let totalPrice = 0;

    const checkboxes = document.querySelectorAll('.item-checkbox:checked');
    checkboxes.forEach(cb => {
        count++;
        const id = cb.getAttribute('data-id');
        const input = document.getElementById('qty_' + id);
        const row = cb.closest('tr');
        const price = parseFloat(row.querySelector('.item-price').getAttribute('data-price') || 0);
        const qty = parseFloat(input.value) || 0;
        totalQty += qty;
        totalPrice += (qty * price);
    });

    document.getElementById('kpiSelectedCount').innerText = count;
    document.getElementById('kpiTotalQty').innerText = totalQty.toLocaleString('vi-VN');
    document.getElementById('kpiTotalPrice').innerText = totalPrice.toLocaleString('vi-VN') + ' đ';
    document.getElementById('selectedCountText').innerText = 'Đã chọn ' + count + ' mặt hàng';
}

function submitForm(action) {
    if (action === 'save' && !confirm('Xác nhận gửi đề xuất xử lý hàng lỗi hỏng này để chờ phê duyệt?')) {
        return;
    }
    document.getElementById('actionInput').value = action;
    document.getElementById('proposalForm').submit();
}

// Lọc nhanh bảng mặt hàng
document.getElementById('filterItemInput').addEventListener('input', function() {
    const kw = this.value.toLowerCase().trim();
    document.querySelectorAll('.item-row').forEach(row => {
        const text = row.getAttribute('data-search') || '';
        row.style.display = text.includes(kw) ? '' : 'none';
    });
});

// Phím tắt Ctrl + S
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        submitForm('save');
    }
});

document.addEventListener('DOMContentLoaded', function() {
    updateTotals();
});
</script>
