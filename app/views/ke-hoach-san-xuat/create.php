<?php
use App\Core\Csrf;

$csrfToken = Csrf::generateToken();
$workshops = $workshops ?? [];
$products = $products ?? [];
$today = date('Y-m-d');
$defaultEndDate = date('Y-m-d', strtotime('+14 days'));
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: 85vh;">
    <!-- ====================================================================
         1. TIÊU ĐỀ & ĐIỀU HƯỚNG
         ==================================================================== -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none text-muted">Kế hoạch sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập kế hoạch mới</li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0" style="color: #1e3a8a;">
                <i class="bi bi-file-earmark-plus me-2"></i>Lập Kế Hoạch Sản Xuất Mới
            </h4>
        </div>
        <div>
            <a href="?route=ke-hoach-san-xuat/index" class="btn btn-outline-secondary btn-sm px-3">
                <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- ====================================================================
         2. FORM NHẬP LIỆU CHÍNH
         ==================================================================== -->
    <form method="POST" action="?route=ke-hoach-san-xuat/store" id="planForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="row g-4">
            <!-- CỘT TRÁI: THÔNG TIN CHUNG (CARD 1) -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-info-circle text-primary me-2"></i>Thông tin chung kế hoạch
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <!-- 1. Xưởng sản xuất -->
                        <div class="mb-3">
                            <label class="form-label fw-medium small text-secondary">
                                Xưởng sản xuất tiếp nhận <span class="text-danger">*</span>
                            </label>
                            <select name="maXuong" class="form-select" required>
                                <option value="">-- Chọn xưởng sản xuất --</option>
                                <?php foreach ($workshops as $ws): ?>
                                    <option value="<?= htmlspecialchars($ws['maXuong']) ?>">
                                        <?= htmlspecialchars($ws['tenXuong']) ?> (<?= htmlspecialchars($ws['viTri']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 2. Ngày bắt đầu -->
                        <div class="mb-3">
                            <label class="form-label fw-medium small text-secondary">
                                Ngày bắt đầu dự kiến <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngayBatDau" id="ngayBatDau" class="form-control" value="<?= $today ?>" required>
                        </div>

                        <!-- 3. Ngày hoàn thành -->
                        <div class="mb-3">
                            <label class="form-label fw-medium small text-secondary">
                                Ngày dự kiến hoàn thành <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngayHoanThanh" id="ngayHoanThanh" class="form-control" value="<?= $defaultEndDate ?>" required>
                        </div>

                        <!-- 4. Ghi chú / Mục tiêu -->
                        <div class="mb-3">
                            <label class="form-label fw-medium small text-secondary">Ghi chú / Mục tiêu kế hoạch</label>
                            <textarea name="ghiChu" rows="3" class="form-control" placeholder="Ví dụ: Kế hoạch sản xuất bánh quy bơ phục vụ dịp Lễ / Đơn hàng siêu thị WinMart..."></textarea>
                        </div>

                        <!-- Trạng thái mặc định -->
                        <div class="alert alert-info py-2 px-3 mb-0 small border-0">
                            <i class="bi bi-shield-check me-1"></i>
                            Kế hoạch mới sau khi tạo sẽ ở trạng thái <strong>CHỜ DUYỆT</strong> trước khi được Ban Giám Đốc phê duyệt chính thức.
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: DANH SÁCH THÀNH PHẨM CẦN SẢN XUẤT (CARD 2) -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-box-seam text-success me-2"></i>Danh mục thành phẩm sản xuất theo kế hoạch
                        </h6>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="addRow()">
                            <i class="bi bi-plus-circle me-1"></i>+ Thêm mặt hàng
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="itemsTable" style="font-size: 13px;">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th style="width: 40px;" class="text-center">#</th>
                                        <th>Mặt hàng thành phẩm bánh kẹo <span class="text-danger">*</span></th>
                                        <th style="width: 110px;" class="text-center">ĐVT</th>
                                        <th style="width: 180px;" class="text-end">Số lượng cần SX <span class="text-danger">*</span></th>
                                        <th style="width: 60px;" class="text-center">Xóa</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    <!-- Dòng 1 mặc định -->
                                    <tr class="item-row">
                                        <td class="text-center row-index fw-medium text-muted">1</td>
                                        <td>
                                            <select name="items[0][maSKU]" class="form-select form-select-sm product-select" required onchange="onProductChange(this)">
                                                <option value="">-- Chọn thành phẩm bánh kẹo --</option>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= htmlspecialchars($p['maSKU']) ?>" data-dvt="<?= htmlspecialchars($p['donViTinh']) ?>" data-name="<?= htmlspecialchars($p['tenHang']) ?>">
                                                        [<?= htmlspecialchars($p['maSKU']) ?>] <?= htmlspecialchars($p['tenHang']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border unit-badge">—</span>
                                        </td>
                                        <td>
                                            <input type="number" step="1" min="1" name="items[0][soLuongSanXuat]" class="form-control form-control-sm text-end qty-input" placeholder="Nhập số lượng" required oninput="calcTotal()">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-link text-danger p-0" onclick="removeRow(this)" title="Xóa dòng">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3" class="text-end fw-bold">Tổng sản lượng dự kiến:</th>
                                        <th class="text-end fw-bold text-primary fs-6" id="totalQtyDisplay">0</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- NÚT HÀNH ĐỘNG GỬI DUYỆT -->
                <div class="d-flex justify-content-end gap-2">
                    <a href="?route=ke-hoach-san-xuat/index" class="btn btn-outline-secondary px-4">
                        Hủy bỏ
                    </a>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm" style="background-color: #1e3a8a; border-color: #1e3a8a;">
                        <i class="bi bi-check2-circle me-1"></i>Lưu & Gửi phê duyệt
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- TEMPLATE OPTIONS THÀNH PHẨM DÙNG KHI THÊM DÒNG -->
<script>
var productOptionsHtml = `
    <option value="">-- Chọn thành phẩm bánh kẹo --</option>
    <?php foreach ($products as $p): ?>
        <option value="<?= htmlspecialchars($p['maSKU']) ?>" data-dvt="<?= htmlspecialchars($p['donViTinh']) ?>" data-name="<?= htmlspecialchars($p['tenHang']) ?>">
            [<?= htmlspecialchars($p['maSKU']) ?>] <?= htmlspecialchars($p['tenHang']) ?>
        </option>
    <?php endforeach; ?>
`;

var rowCount = 1;

function onProductChange(selectElem) {
    var selectedOption = selectElem.options[selectElem.selectedIndex];
    var unit = selectedOption.getAttribute('data-dvt') || '—';
    var tr = selectElem.closest('tr');
    var badge = tr.querySelector('.unit-badge');
    if (badge) {
        badge.innerText = unit;
    }
}

function addRow() {
    rowCount++;
    var tbody = document.getElementById('itemsTableBody');
    var idx = rowCount - 1;

    var tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td class="text-center row-index fw-medium text-muted">${rowCount}</td>
        <td>
            <select name="items[${idx}][maSKU]" class="form-select form-select-sm product-select" required onchange="onProductChange(this)">
                ${productOptionsHtml}
            </select>
        </td>
        <td class="text-center">
            <span class="badge bg-light text-dark border unit-badge">—</span>
        </td>
        <td>
            <input type="number" step="1" min="1" name="items[${idx}][soLuongSanXuat]" class="form-control form-control-sm text-end qty-input" placeholder="Nhập số lượng" required oninput="calcTotal()">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-link text-danger p-0" onclick="removeRow(this)" title="Xóa dòng">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    renumberRows();
}

function removeRow(btn) {
    var rows = document.querySelectorAll('#itemsTableBody tr');
    if (rows.length <= 1) {
        alert('Kế hoạch sản xuất phải có ít nhất một mặt hàng thành phẩm.');
        return;
    }
    btn.closest('tr').remove();
    renumberRows();
    calcTotal();
}

function renumberRows() {
    var rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach(function(r, index) {
        var idxCell = r.querySelector('.row-index');
        if (idxCell) idxCell.innerText = index + 1;
        var select = r.querySelector('.product-select');
        var input = r.querySelector('.qty-input');
        if (select) select.name = `items[${index}][maSKU]`;
        if (input) input.name = `items[${index}][soLuongSanXuat]`;
    });
}

function calcTotal() {
    var inputs = document.querySelectorAll('.qty-input');
    var total = 0;
    inputs.forEach(function(inp) {
        var val = parseFloat(inp.value) || 0;
        total += val;
    });
    // Format hiển thị số không có .00
    document.getElementById('totalQtyDisplay').innerText = total.toLocaleString('en-US');
}
</script>

