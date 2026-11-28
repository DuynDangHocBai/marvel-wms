<?php

use App\Core\Csrf;

$csrfToken = Csrf::generateToken();
$workshops = $workshops ?? [];
$orderLines = $orderLines ?? [];

$orders = [];

foreach ($orderLines as $line) {
    $code = $line['maDonHang'];

    if (!isset($orders[$code])) {
        $orders[$code] = [
            'maDonHang' => $code,
            'tenKhachHang' => $line['tenKhachHang'] ?? 'Chưa có thông tin',
            'ngayDat' => $line['ngayDat'] ?? '',
            'ngayGiaoDuKien' => $line['ngayGiaoDuKien'] ?? '',
            'items' => []
        ];
    }

    $orders[$code]['items'][] = $line;
}

$today = date('Y-m-d');
$defaultEndDate = date('Y-m-d', strtotime('+14 days'));

$orderJson = json_encode(
    $orderLines,
    JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
);

$workshopJson = json_encode(
    $workshops,
    JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
);
?>

<style>
    .plan-page {
        background: #f5f6fb;
        min-height: 85vh;
        padding: 28px;
        color: #263248;
    }

    .plan-page .page-title {
        color: #5427c8;
        font-size: 25px;
        font-weight: 800;
        margin: 0;
    }

    .plan-page .page-subtitle {
        color: #7b8497;
        font-size: 13px;
        margin-top: 6px;
    }

    .plan-page .breadcrumb {
        font-size: 13px;
    }

    .plan-page .breadcrumb a {
        color: #6541cf;
        text-decoration: none;
    }

    .plan-card {
        background: #fff;
        border: 1px solid #e8eaf2;
        border-radius: 13px;
        box-shadow: 0 3px 12px rgba(35, 25, 75, .045);
        overflow: hidden;
        margin-bottom: 20px;
    }

    .plan-card-header {
        padding: 18px 21px;
        border-bottom: 1px solid #edf0f5;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .plan-card-title {
        font-size: 15px;
        font-weight: 750;
        margin: 0;
        color: #28344a;
    }

    .plan-card-title i {
        color: #6841d5;
        margin-right: 8px;
    }

    .plan-card-body {
        padding: 21px;
    }

    .plan-page .form-label {
        font-size: 13px;
        font-weight: 650;
        color: #46516a;
        margin-bottom: 7px;
    }

    .plan-page .form-control,
    .plan-page .form-select {
        border-color: #dfe3ed;
        border-radius: 8px;
        min-height: 42px;
        font-size: 13px;
    }

    .plan-page .form-control:focus,
    .plan-page .form-select:focus {
        border-color: #8968e5;
        box-shadow: 0 0 0 3px rgba(104, 65, 213, .10);
    }

    .plan-note {
        background: #f3efff;
        border: 1px solid #e4dafa;
        color: #6040b5;
        border-radius: 9px;
        padding: 13px 14px;
        font-size: 12px;
        line-height: 1.6;
    }

    .plan-stat {
        padding: 17px;
        border: 1px solid #eceaf5;
        border-radius: 11px;
        background: #fff;
        height: 100%;
    }

    .plan-stat-label {
        color: #81899b;
        font-size: 12px;
        margin-bottom: 9px;
    }

    .plan-stat-value {
        color: #30394d;
        font-size: 24px;
        font-weight: 800;
    }

    .plan-stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f1edff;
        color: #6841d5;
        font-size: 17px;
    }

    .plan-order {
        border: 1px solid #e9ebf2;
        border-radius: 10px;
        margin-bottom: 11px;
        overflow: hidden;
        transition: .15s ease;
    }

    .plan-order.selected {
        border-color: #9879e9;
        background: #fcfbff;
        box-shadow: 0 0 0 2px rgba(104, 65, 213, .07);
    }

    .plan-order-main {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 14px 16px;
        cursor: pointer;
    }

    .plan-order-main:hover {
        background: #faf9ff;
    }

    .plan-order .form-check-input {
        width: 17px;
        height: 17px;
        margin: 0;
        cursor: pointer;
    }

    .plan-order-code {
        color: #4e2ab8;
        font-weight: 750;
        font-size: 13px;
    }

    .plan-order-date {
        color: #8a92a3;
        font-size: 12px;
    }

    .plan-order-count {
        margin-left: auto;
        background: #f0edfa;
        color: #6544c1;
        border-radius: 20px;
        padding: 5px 10px;
        font-size: 11px;
        font-weight: 650;
    }

    .plan-order-items {
        display: none;
        background: #fafbfe;
        border-top: 1px solid #edf0f5;
        padding: 10px 17px 10px 47px;
    }

    .plan-order.selected .plan-order-items {
        display: block;
    }

    .plan-order-item {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 5px 0;
        font-size: 12px;
        color: #687287;
    }

    .plan-order-item strong {
        color: #39445a;
    }

    .plan-table thead th {
        background: #f6f7fb;
        color: #687287;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .3px;
        font-weight: 750;
        padding: 13px 14px;
        border-bottom: 1px solid #e9ecf3;
        white-space: nowrap;
    }

    .plan-table tbody td {
        padding: 13px 14px;
        font-size: 13px;
        border-color: #edf0f5;
        vertical-align: middle;
    }

    .plan-sku {
        color: #5e3bc2;
        font-weight: 750;
    }

    .plan-empty {
        text-align: center;
        padding: 35px 15px;
        color: #8b93a4;
        font-size: 13px;
    }

    .plan-empty i {
        display: block;
        font-size: 30px;
        color: #b7a9df;
        margin-bottom: 10px;
    }

    .plan-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin: 20px 0 10px;
    }

    .plan-page .btn-primary {
        background: #6741cf;
        border-color: #6741cf;
        border-radius: 8px;
        font-weight: 650;
    }

    .plan-page .btn-primary:hover {
        background: #5230b2;
        border-color: #5230b2;
    }

    .plan-page .btn-outline-secondary {
        border-radius: 8px;
    }

    .plan-page .btn-outline-primary {
        color: #6541c8;
        border-color: #d8cef5;
        border-radius: 8px;
        font-size: 12px;
    }

    .plan-page .btn-outline-primary:hover {
        background: #f3efff;
        color: #5431b5;
    }

    @media (max-width: 768px) {
        .plan-page {
            padding: 15px;
        }

        .plan-card-body {
            padding: 15px;
        }

        .plan-card-header {
            padding: 15px;
        }

        .plan-page .page-title {
            font-size: 21px;
        }
    }
</style>

<div class="plan-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item">
                        <a href="?route=ke-hoach-san-xuat/index">Kế hoạch sản xuất</a>
                    </li>
                    <li class="breadcrumb-item active">Lập kế hoạch mới</li>
                </ol>
            </nav>

            <h1 class="page-title">
                <i class="bi bi-calendar2-plus me-2"></i>Lập kế hoạch sản xuất
            </h1>
            <div class="page-subtitle">
                Tổng hợp nhu cầu từ đơn hàng và phân công xưởng sản xuất phù hợp.
            </div>
        </div>

        <a href="?route=ke-hoach-san-xuat/index"
            class="btn btn-outline-secondary btn-sm px-3 py-2">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <form method="POST" action="?route=ke-hoach-san-xuat/store" id="planForm">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="row g-3">
            <!-- CỘT TRÁI -->
            <div class="col-xl-3 col-lg-4">
                <div class="plan-card">
                    <div class="plan-card-header">
                        <h2 class="plan-card-title">
                            <i class="bi bi-clipboard-data"></i>Thông tin kế hoạch
                        </h2>
                    </div>

                    <div class="plan-card-body">
                        <div class="mb-3">
                            <label class="form-label">
                                Ngày bắt đầu dự kiến <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngayBatDau"
                                id="ngayBatDau" class="form-control"
                                value="<?= htmlspecialchars($today) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Ngày hoàn thành dự kiến <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngayHoanThanh"
                                id="ngayHoanThanh" class="form-control"
                                value="<?= htmlspecialchars($defaultEndDate) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Ghi chú</label>
                            <textarea name="ghiChu" rows="4" class="form-control"
                                placeholder="Nhập ghi chú cho kế hoạch..."></textarea>
                        </div>

                        <div class="plan-note">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Kế hoạch sau khi tạo sẽ ở trạng thái
                            <strong>CHỜ DUYỆT</strong>. Sản phẩm cùng SKU từ nhiều đơn hàng
                            sẽ được tự động tổng hợp.
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="plan-stat">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="plan-stat-label">Đơn hàng chọn</div>
                                <div class="plan-stat-icon"><i class="bi bi-receipt"></i></div>
                            </div>
                            <div class="plan-stat-value" id="selectedOrderCount">0</div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="plan-stat">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="plan-stat-label">Số mặt hàng</div>
                                <div class="plan-stat-icon"><i class="bi bi-box-seam"></i></div>
                            </div>
                            <div class="plan-stat-value" id="selectedSkuCount">0</div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="plan-stat">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="plan-stat-label">Tổng sản lượng kế hoạch</div>
                                    <div class="plan-stat-value" id="totalQuantity">0</div>
                                </div>
                                <div class="plan-stat-icon" style="width:45px;height:45px;font-size:20px">
                                    <i class="bi bi-bar-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI -->
            <div class="col-xl-9 col-lg-8">
                <!-- CHỌN ĐƠN HÀNG -->
                <div class="plan-card">
                    <div class="plan-card-header">
                        <div>
                            <h2 class="plan-card-title">
                                <i class="bi bi-cart-check"></i>1. Chọn đơn hàng cần lập kế hoạch
                            </h2>
                            <div class="page-subtitle">
                                Chỉ hiển thị đơn hàng CHỜ SẢN XUẤT còn số lượng chưa được phân bổ.
                            </div>
                        </div>

                        <?php if (!empty($orders)): ?>
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                id="toggleAllButton" onclick="toggleAllOrders()">
                                <i class="bi bi-check2-square me-1"></i>Chọn tất cả
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="plan-card-body">
                        <?php if (empty($orders)): ?>
                            <div class="plan-empty">
                                <i class="bi bi-inbox"></i>
                                <strong class="d-block text-dark mb-1">Chưa có đơn hàng để lập kế hoạch</strong>
                                Hiện chưa có đơn hàng ở trạng thái CHỜ SẢN XUẤT còn số lượng khả dụng.
                                <div class="mt-3">
                                    <a href="?route=don-hang/create" class="btn btn-primary btn-sm px-3">
                                        <i class="bi bi-plus-lg me-1"></i>Tạo đơn hàng mới
                                    </a>
                                </div>
                                <div class="small mt-2">
                                    Nếu hệ thống chưa có chức năng tạo đơn hàng, hãy thêm dữ liệu kiểm thử trong database.
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white">
                                            <i class="bi bi-search text-muted"></i>
                                        </span>
                                        <input type="text" id="orderSearch" class="form-control"
                                            placeholder="Tìm mã đơn hàng...">
                                    </div>
                                </div>
                                <div class="col-md-6 text-md-end align-self-center">
                                    <span class="small text-muted">
                                        Có <strong><?= count($orders) ?></strong> đơn hàng khả dụng
                                    </span>
                                </div>
                            </div>

                            <div id="orderList">
                                <?php foreach ($orders as $order): ?>
                                    <div class="plan-order" data-order="<?= htmlspecialchars(strtolower($order['maDonHang'])) ?>">
                                        <label class="plan-order-main mb-0">
                                            <input type="checkbox"
                                                class="form-check-input order-checkbox"
                                                name="donHang[]"
                                                value="<?= htmlspecialchars($order['maDonHang']) ?>"
                                                onchange="updateSummary()">

                                            <span class="flex-grow-1">
                                                <span class="plan-order-code">
                                                    <?= htmlspecialchars($order['maDonHang']) ?>
                                                </span>

                                                <span class="d-block mt-1 small text-muted">
                                                    <i class="bi bi-person me-1"></i>
                                                    Khách hàng:
                                                    <strong><?= htmlspecialchars($order['tenKhachHang']) ?></strong>
                                                </span>

                                                <span class="plan-order-date d-block mt-1">
                                                    <i class="bi bi-calendar-plus me-1"></i>
                                                    Ngày đặt:
                                                    <?= !empty($order['ngayDat'])
                                                        ? date('d/m/Y', strtotime($order['ngayDat']))
                                                        : 'Chưa xác định' ?>
                                                </span>

                                                <span class="plan-order-date d-block mt-1">
                                                    <i class="bi bi-calendar-event me-1"></i>
                                                    Giao dự kiến:
                                                    <?= !empty($order['ngayGiaoDuKien'])
                                                        ? date('d/m/Y', strtotime($order['ngayGiaoDuKien']))
                                                        : 'Chưa xác định' ?>
                                                </span>
                                            </span>

                                            <span class="plan-order-count">
                                                <?= count($order['items']) ?> dòng hàng
                                            </span>
                                        </label>

                                        <!-- CHI TIẾT SẢN PHẨM: ĐẶT / ĐÃ PHÂN BỔ / CÒN LẠI -->
                                        <div class="plan-order-items">
                                            <?php foreach ($order['items'] as $item): ?>
                                                <div class="plan-order-item">
                                                    <span>
                                                        <strong><?= htmlspecialchars($item['maSKU']) ?></strong>
                                                        · <?= htmlspecialchars($item['tenHang']) ?>

                                                        <span class="d-block small text-muted mt-1">
                                                            Đặt:
                                                            <?= number_format((float)$item['soLuong'], 3, ',', '.') ?>
                                                            <?= htmlspecialchars($item['donViTinh']) ?>

                                                            · Đã phân bổ:
                                                            <?= number_format((float)$item['daPhanBo'], 3, ',', '.') ?>
                                                            <?= htmlspecialchars($item['donViTinh']) ?>
                                                        </span>
                                                    </span>

                                                    <span class="text-nowrap">
                                                        Còn lại:
                                                        <strong class="text-primary">
                                                            <?= number_format((float)$item['soLuongConLai'], 3, ',', '.') ?>
                                                            <?= htmlspecialchars($item['donViTinh']) ?>
                                                        </strong>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- SẢN PHẨM TỔNG HỢP -->
                <div class="plan-card">
                    <div class="plan-card-header">
                        <div>
                            <h2 class="plan-card-title">
                                <i class="bi bi-boxes"></i>2. Sản phẩm tổng hợp và xưởng tiếp nhận
                            </h2>
                            <div class="page-subtitle">
                                Sản phẩm trùng SKU từ nhiều đơn hàng được gộp thành một dòng.
                                Chọn xưởng sản xuất cho từng sản phẩm.
                            </div>
                        </div>
                        <span class="badge rounded-pill text-bg-light border">
                            <i class="bi bi-diagram-3 me-1"></i>Gộp theo SKU
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table plan-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width:55px">STT</th>
                                    <th style="width:130px">Mã SKU</th>
                                    <th>Tên thành phẩm</th>
                                    <th class="text-end" style="width:145px">Số lượng</th>
                                    <th style="min-width:210px">Xưởng sản xuất <span class="text-danger">*</span></th>
                                </tr>
                            </thead>
                            <tbody id="summaryBody">
                                <tr>
                                    <td colspan="5">
                                        <div class="plan-empty">
                                            <i class="bi bi-list-check"></i>
                                            Chọn đơn hàng phía trên để xem danh sách sản phẩm tổng hợp.
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="plan-actions">
                    <a href="?route=ke-hoach-san-xuat/index"
                        class="btn btn-outline-secondary px-4">
                        Hủy
                    </a>
                    <button type="submit" id="submitButton"
                        class="btn btn-primary px-4"
                        <?= empty($orders) ? 'disabled' : '' ?>>
                        <i class="bi bi-send-check me-1"></i>
                        Lưu và gửi phê duyệt
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    const orderLines = <?= $orderJson ?: '[]' ?>;
    const workshopOptions = <?= $workshopJson ?: '[]' ?>;

    function getSelectedOrderCodes() {
        return Array.from(document.querySelectorAll('.order-checkbox:checked'))
            .map(input => input.value);
    }

    function toggleAllOrders() {
        const checkboxes = Array.from(document.querySelectorAll('.order-checkbox'));
        const shouldCheckAll = checkboxes.some(input => !input.checked);

        checkboxes.forEach(input => {
            input.checked = shouldCheckAll;
        });

        updateSummary();
    }

    function formatQuantity(value) {
        return Number(value).toLocaleString('vi-VN', {
            maximumFractionDigits: 3
        });
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function updateSummary() {
        const selectedCodes = getSelectedOrderCodes();
        const selectedSet = new Set(selectedCodes);
        const grouped = {};

        orderLines.forEach(line => {
            if (!selectedSet.has(line.maDonHang)) return;

            const sku = line.maSKU;

            if (!grouped[sku]) {
                grouped[sku] = {
                    maSKU: sku,
                    tenHang: line.tenHang,
                    donViTinh: line.donViTinh,
                    soLuong: 0
                };
            }

            grouped[sku].soLuong += Number(line.soLuongConLai || 0);
        });

        const items = Object.values(grouped);
        const body = document.getElementById('summaryBody');

        document.getElementById('selectedOrderCount').textContent = selectedCodes.length;
        document.getElementById('selectedSkuCount').textContent = items.length;

        const total = items.reduce((sum, item) => sum + item.soLuong, 0);
        document.getElementById('totalQuantity').textContent = formatQuantity(total);

        document.querySelectorAll('.plan-order').forEach(card => {
            const checkbox = card.querySelector('.order-checkbox');
            card.classList.toggle('selected', checkbox.checked);
        });

        const toggleButton = document.getElementById('toggleAllButton');
        if (toggleButton) {
            const allChecked = selectedCodes.length === document.querySelectorAll('.order-checkbox').length;
            toggleButton.innerHTML = allChecked ?
                '<i class="bi bi-x-square me-1"></i>Bỏ chọn tất cả' :
                '<i class="bi bi-check2-square me-1"></i>Chọn tất cả';
        }

        if (items.length === 0) {
            body.innerHTML = `
            <tr>
                <td colspan="5">
                    <div class="plan-empty">
                        <i class="bi bi-list-check"></i>
                        Chọn đơn hàng phía trên để xem danh sách sản phẩm tổng hợp.
                    </div>
                </td>
            </tr>`;
            document.getElementById('submitButton').disabled = true;
            return;
        }

        let html = '';

        items.forEach((item, index) => {
            const options = workshopOptions.map(workshop => `
            <option value="${escapeHtml(workshop.maXuong)}">
                ${escapeHtml(workshop.tenXuong)}
            </option>
        `).join('');

            html += `
            <tr>
                <td class="text-muted">${index + 1}</td>
                <td><span class="plan-sku">${escapeHtml(item.maSKU)}</span></td>
                <td>
                    <div class="fw-semibold">${escapeHtml(item.tenHang)}</div>
                </td>
                <td class="text-end fw-bold">
                    ${formatQuantity(item.soLuong)}
                    <span class="text-muted fw-normal">${escapeHtml(item.donViTinh)}</span>
                </td>
                <td>
                    <select name="workshops[${escapeHtml(item.maSKU)}]"
                            class="form-select form-select-sm workshop-select" required>
                        <option value="">-- Chọn xưởng --</option>
                        ${options}
                    </select>
                </td>
            </tr>`;
        });

        body.innerHTML = html;
        document.getElementById('submitButton').disabled = false;
    }

    document.querySelectorAll('.order-checkbox').forEach(input => {
        input.addEventListener('change', updateSummary);
    });

    const searchInput = document.getElementById('orderSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const keyword = this.value.trim().toLowerCase();

            document.querySelectorAll('.plan-order').forEach(card => {
                card.style.display = card.dataset.order.includes(keyword) ? '' : 'none';
            });
        });
    }

    document.getElementById('planForm').addEventListener('submit', function(event) {
        const selectedCodes = getSelectedOrderCodes();
        const startDate = document.getElementById('ngayBatDau').value;
        const endDate = document.getElementById('ngayHoanThanh').value;

        if (selectedCodes.length === 0) {
            event.preventDefault();
            alert('Vui lòng chọn ít nhất một đơn hàng.');
            return;
        }

        if (!startDate || !endDate || endDate < startDate) {
            event.preventDefault();
            alert('Ngày hoàn thành phải bằng hoặc sau ngày bắt đầu.');
            return;
        }

        const selects = Array.from(document.querySelectorAll('.workshop-select'));
        if (selects.some(select => !select.value)) {
            event.preventDefault();
            alert('Vui lòng chọn xưởng sản xuất cho tất cả sản phẩm.');
            return;
        }

        const button = document.getElementById('submitButton');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang lưu kế hoạch...';
    });
</script>