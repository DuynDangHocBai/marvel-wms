<?php

use App\Core\Auth;
use App\Core\Csrf;

$csrfToken = Csrf::generateToken();
$currentUser = Auth::user() ?? [];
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
    .plan-order {
        border: 1px solid #dee2e6;
        border-radius: 6px;
        margin-bottom: 10px;
        background: #fff;
        transition: border-color 0.15s, background-color 0.15s;
    }

    .plan-order.selected {
        border-color: #0d6efd;
        background: #f8fbff;
    }

    .plan-order-main {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 12px;
        cursor: pointer;
    }

    .plan-order-items {
        border-top: 1px dashed #e9ecef;
        padding: 8px 12px 10px 38px;
        background: #fcfcfd;
        border-radius: 0 0 6px 6px;
    }

    .plan-order-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 4px 0;
        font-size: 12.5px;
    }

    .plan-order-item + .plan-order-item {
        border-top: 1px dashed #f1f3f5;
    }
</style>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- 1. HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item">
                        <a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none">Kế hoạch sản xuất</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Lập kế hoạch mới</li>
                </ol>
            </nav>

            <h4 class="mb-0 fw-bold text-dark">Lập kế hoạch sản xuất</h4>
            <small class="text-muted">Tổng hợp nhu cầu từ đơn đặt hàng và phân công xưởng sản xuất chuyên trách</small>
        </div>

        <div>
            <span class="badge bg-warning text-dark px-3 py-2">ĐANG SOẠN THẢO</span>
        </div>
    </div>

    <form method="POST" action="?route=ke-hoach-san-xuat/store" id="planForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- 2. THẺ 1: THÔNG TIN CHUNG KẾ HOẠCH SẢN XUẤT -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small">
                    <i class="bi bi-info-circle me-1"></i>
                    1. THÔNG TIN CHUNG KẾ HOẠCH SẢN XUẤT
                </span>
            </div>

            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            Người lập kế hoạch
                        </label>
                        <input
                            type="text"
                            class="form-control form-control-sm bg-light"
                            value="<?= htmlspecialchars(($currentUser['hoTen'] ?? 'Lập kế hoạch') . ' (' . ($currentUser['vaiTro'] ?? 'LKH') . ')') ?>"
                            readonly>
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            Ngày bắt đầu dự kiến <span class="text-danger">*</span>
                        </label>
                        <input
                            type="date"
                            name="ngayBatDau"
                            id="ngayBatDau"
                            class="form-control form-control-sm"
                            value="<?= htmlspecialchars($today) ?>"
                            required>
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            Ngày hoàn thành dự kiến <span class="text-danger">*</span>
                        </label>
                        <input
                            type="date"
                            name="ngayHoanThanh"
                            id="ngayHoanThanh"
                            class="form-control form-control-sm"
                            value="<?= htmlspecialchars($defaultEndDate) ?>"
                            required>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">
                        Ghi chú kế hoạch
                    </label>
                    <textarea
                        name="ghiChu"
                        rows="2"
                        class="form-control form-control-sm"
                        placeholder="Nhập ghi chú kế hoạch sản xuất (nếu có)..."></textarea>
                </div>
            </div>
        </div>

        <!-- 3. THẺ 2: CHỌN ĐƠN HÀNG CẦN LẬP KẾ HOẠCH -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-bold text-primary small">
                    <i class="bi bi-cart-check me-1"></i>
                    2. CHỌN ĐƠN HÀNG CẦN LẬP KẾ HOẠCH
                </span>

                <?php if (!empty($orders)): ?>
                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" id="toggleAllButton" onclick="toggleAllOrders()">
                        <i class="bi bi-check2-square me-1"></i>Chọn tất cả
                    </button>
                <?php endif; ?>
            </div>

            <div class="card-body p-3">
                <?php if (empty($orders)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                        <strong class="d-block text-dark mb-1">Chưa có đơn hàng để lập kế hoạch</strong>
                        <small>Hiện chưa có đơn hàng ở trạng thái Chờ sản xuất còn số lượng khả dụng.</small>
                    </div>
                <?php else: ?>
                    <div class="row g-2 mb-3 align-items-center">
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input type="text" id="orderSearch" class="form-control" placeholder="Tìm mã đơn hàng...">
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <span class="small text-muted">
                                Có <strong><?= count($orders) ?></strong> đơn hàng khả dụng · Đã chọn: <strong class="text-primary" id="selectedOrderCount">0</strong> đơn
                            </span>
                        </div>
                    </div>

                    <div id="orderList">
                        <?php foreach ($orders as $order): ?>
                            <div class="plan-order" data-order="<?= htmlspecialchars(strtolower($order['maDonHang'])) ?>">
                                <label class="plan-order-main mb-0">
                                    <input type="checkbox"
                                        class="form-check-input order-checkbox mt-1"
                                        name="donHang[]"
                                        value="<?= htmlspecialchars($order['maDonHang']) ?>"
                                        onchange="updateSummary()">

                                    <span class="flex-grow-1">
                                        <span class="fw-bold text-primary font-monospace">
                                            <?= htmlspecialchars($order['maDonHang']) ?>
                                        </span>
                                        <span class="text-muted small ms-2">
                                            <i class="bi bi-person me-1"></i><?= htmlspecialchars($order['tenKhachHang']) ?>
                                        </span>
                                        <span class="d-block mt-1 small text-muted">
                                            <i class="bi bi-calendar-plus me-1"></i>Ngày đặt:
                                            <?= !empty($order['ngayDat']) ? date('d/m/Y', strtotime($order['ngayDat'])) : '—' ?>
                                            · <i class="bi bi-calendar-event me-1"></i>Giao dự kiến:
                                            <?= !empty($order['ngayGiaoDuKien']) ? date('d/m/Y', strtotime($order['ngayGiaoDuKien'])) : '—' ?>
                                        </span>
                                    </span>

                                    <span class="badge bg-light text-dark border">
                                        <?= count($order['items']) ?> dòng hàng
                                    </span>
                                </label>

                                <div class="plan-order-items">
                                    <?php foreach ($order['items'] as $item): ?>
                                        <?php $dvt = $item['donViTinh'] ?? ''; ?>
                                        <div class="plan-order-item">
                                            <span>
                                                <strong><?= htmlspecialchars($item['maSKU']) ?></strong>
                                                · <?= htmlspecialchars($item['tenHang']) ?>
                                                <span class="d-block small text-muted mt-1">
                                                    Đặt: <?= formatSoLuong($item['soLuong'], $dvt) ?> <?= htmlspecialchars($dvt) ?>
                                                    · Đã phân bổ: <?= formatSoLuong($item['daPhanBo'], $dvt) ?> <?= htmlspecialchars($dvt) ?>
                                                </span>
                                            </span>

                                            <span class="text-nowrap">
                                                Còn lại:
                                                <strong class="text-primary">
                                                    <?= formatSoLuong($item['soLuongConLai'], $dvt) ?> <?= htmlspecialchars($dvt) ?>
                                                </strong>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="orderPaginationBar" style="display: none; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; padding: 12px 4px 0; margin-top: 12px; border-top: 1px solid #e2e8f0;">
                        <div id="orderPaginationInfo" style="font-size: 13px; color: #64748b;"></div>
                        <div id="orderPaginationBtns" style="display: flex; align-items: center; gap: 4px; flex-wrap: wrap;"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4. THẺ 3: SẢN PHẨM TỔNG HỢP VÀ XƯỞNG CHUYÊN TRÁCH -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-bold text-primary small">
                    <i class="bi bi-boxes me-1"></i>
                    3. SẢN PHẨM TỔNG HỢP VÀ XƯỞNG CHUYÊN TRÁCH
                </span>
                <div class="small text-muted">
                    Mặt hàng: <strong class="text-dark" id="selectedSkuCount">0</strong> ·
                    Tổng sản lượng: <strong class="text-primary" id="totalQuantity">0</strong>
                </div>
            </div>

            <div id="planExceptionBanner" class="alert alert-danger m-3 mb-0 py-2 small d-none"></div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th class="text-center" style="width: 55px;">STT</th>
                                <th style="width: 130px;">Mã SKU</th>
                                <th>Tên thành phẩm</th>
                                <th class="text-end" style="width: 160px;">Số lượng</th>
                                <th style="min-width: 240px;">Xưởng chuyên trách <span class="text-danger">*</span></th>
                            </tr>
                        </thead>
                        <tbody id="summaryBody">
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-list-check fs-4 d-block mb-1 text-secondary"></i>
                                    Chọn đơn hàng phía trên để xem danh sách sản phẩm tổng hợp.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="planValidationAlert" class="alert alert-danger d-none py-2 px-3 small mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <span id="planValidationMsg"></span>
        </div>

        <!-- 5. THANH HÀNH ĐỘNG DƯỚI CÙNG -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=ke-hoach-san-xuat/index"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Bạn có chắc chắn muốn hủy lập kế hoạch sản xuất này?')">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                </a>

                <button type="submit" id="submitButton"
                    class="btn btn-success btn-sm px-4"
                    <?= empty($orders) ? 'disabled' : '' ?>>
                    <i class="bi bi-check2-circle me-1"></i> Lưu và gửi phê duyệt
                </button>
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

    // Phân trang client-side cho danh sách đơn hàng (giữ nguyên checkbox đã tick ở các trang khác)
    (() => {
        const perPage = 10;
        let currentPage = 1;
        const orderCards = Array.from(document.querySelectorAll('.plan-order'));
        const bar = document.getElementById('orderPaginationBar');
        const info = document.getElementById('orderPaginationInfo');
        const btns = document.getElementById('orderPaginationBtns');
        const searchInput = document.getElementById('orderSearchInput');

        if (!orderCards.length || !bar || !info || !btns) return;

        function getFilteredCards() {
            const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
            if (!q) return orderCards;
            return orderCards.filter(card => {
                const text = (card.textContent || '').toLowerCase();
                return text.includes(q);
            });
        }

        function renderOrderPage() {
            const filtered = getFilteredCards();
            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / perPage));
            if (currentPage > totalPages) currentPage = totalPages;
            const start = (currentPage - 1) * perPage;
            const end = Math.min(total, start + perPage);
            const visibleSet = new Set(filtered.slice(start, end));

            orderCards.forEach(card => {
                card.style.display = visibleSet.has(card) ? '' : 'none';
            });

            if (total === 0) {
                bar.style.display = 'none';
                return;
            }
            bar.style.display = 'flex';
            info.innerHTML = `Hiển thị <strong style="color:#1e293b;">${start + 1}–${end}</strong> trên tổng <strong style="color:#1e293b;">${total}</strong> đơn hàng`;

            const btnStyle = 'display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;font-size:12px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;color:#334155;cursor:pointer;font-weight:500;';
            const activeStyle = 'display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;font-size:12px;border-radius:6px;border:1px solid #1d4ed8;background:#1d4ed8;color:#fff;cursor:pointer;font-weight:600;';
            const disabledStyle = 'display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;font-size:12px;border-radius:6px;border:1px solid #e2e8f0;background:#f8fafc;color:#94a3b8;cursor:default;';

            let html = `<button type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''} style="${currentPage === 1 ? disabledStyle : btnStyle}">&laquo; Trước</button>`;
            for (let p = 1; p <= totalPages; p++) {
                html += `<button type="button" data-page="${p}" style="${p === currentPage ? activeStyle : btnStyle}">${p}</button>`;
            }
            html += `<button type="button" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''} style="${currentPage === totalPages ? disabledStyle : btnStyle}">Sau &raquo;</button>`;
            btns.innerHTML = html;

            btns.querySelectorAll('button[data-page]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const p = parseInt(btn.getAttribute('data-page'), 10);
                    if (!Number.isNaN(p) && p >= 1 && p <= totalPages) {
                        currentPage = p;
                        renderOrderPage();
                    }
                });
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                currentPage = 1;
                renderOrderPage();
            });
        }

        renderOrderPage();
    })();

    function formatQuantity(value, donViTinh = '') {
        if (typeof window.formatSoLuong === 'function') {
            return window.formatSoLuong(value, donViTinh);
        }
        const num = Number(value) || 0;
        if (Math.abs(num) < 0.000001) return '0';
        return (Math.round(num * 1000) / 1000).toLocaleString('en-US', {
            minimumFractionDigits: 0,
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
                    maXuong: line.maXuong || '',
                    tenXuong: line.tenXuong || '',
                    soLuong: 0
                };
            }

            grouped[sku].soLuong += Number(line.soLuongConLai || 0);
        });

        const items = Object.values(grouped);
        const body = document.getElementById('summaryBody');
        const banner = document.getElementById('planExceptionBanner');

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
            if (banner) {
                banner.classList.add('d-none');
                banner.textContent = '';
            }
            body.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-muted py-4">
                    <i class="bi bi-list-check fs-4 d-block mb-1 text-secondary"></i>
                    Chọn đơn hàng phía trên để xem danh sách sản phẩm tổng hợp.
                </td>
            </tr>`;
            document.getElementById('submitButton').disabled = true;
            return;
        }

        const missingWorkshops = [];
        const invalidQuantities = [];
        let html = '';

        items.forEach((item, index) => {
            const hasWorkshop = Boolean(item.maXuong);
            if (!hasWorkshop) {
                missingWorkshops.push(item.maSKU);
            }
            if (Number(item.soLuong) <= 0) {
                invalidQuantities.push(item.maSKU);
            }

            const workshopCellHtml = hasWorkshop
                ? `<input type="hidden" name="workshops[${escapeHtml(item.maSKU)}]" value="${escapeHtml(item.maXuong)}" class="workshop-fixed">
                   <div class="d-flex align-items-center gap-2 bg-light border rounded px-2 py-1">
                       <i class="bi bi-lock-fill text-primary"></i>
                       <div>
                           <div class="fw-semibold text-dark small">${escapeHtml(item.tenXuong)}</div>
                           <small class="text-muted">Mã: <code>${escapeHtml(item.maXuong)}</code></small>
                       </div>
                   </div>`
                : `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                       <i class="bi bi-exclamation-triangle me-1"></i>Chưa cấu hình xưởng chuyên trách
                   </span>`;

            html += `
            <tr>
                <td class="text-center text-muted">${index + 1}</td>
                <td><code>${escapeHtml(item.maSKU)}</code></td>
                <td class="fw-semibold text-dark">${escapeHtml(item.tenHang)}</td>
                <td class="text-end fw-bold">
                    ${formatQuantity(item.soLuong, item.donViTinh)}
                    <span class="text-muted fw-normal">${escapeHtml(item.donViTinh)}</span>
                </td>
                <td>${workshopCellHtml}</td>
            </tr>`;
        });

        body.innerHTML = html;

        const errors = [];
        if (missingWorkshops.length > 0) {
            errors.push('Sản phẩm chưa được cấu hình xưởng chuyên trách: ' + missingWorkshops.join(', '));
        }
        if (invalidQuantities.length > 0) {
            errors.push('Sản phẩm có số lượng không hợp lệ (<= 0): ' + invalidQuantities.join(', '));
        }

        if (banner) {
            if (errors.length > 0) {
                banner.innerHTML = '<i class="bi bi-exclamation-octagon-fill me-1"></i>' + errors.map(escapeHtml).join(' | ');
                banner.classList.remove('d-none');
            } else {
                banner.classList.add('d-none');
                banner.textContent = '';
            }
        }

        document.getElementById('submitButton').disabled = errors.length > 0;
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

    function showPlanError(msg, focusEl = null) {
        const alertBox = document.getElementById('planValidationAlert');
        const msgSpan = document.getElementById('planValidationMsg');
        if (alertBox && msgSpan) {
            msgSpan.textContent = msg;
            alertBox.classList.remove('d-none');
        }
        if (typeof showAppToast === 'function') {
            showAppToast(msg, 'warning');
        }
        if (focusEl) {
            focusEl.classList.add('is-invalid');
            focusEl.focus();
        }
    }

    document.getElementById('planForm').addEventListener('submit', function(event) {
        const alertBox = document.getElementById('planValidationAlert');
        if (alertBox) alertBox.classList.add('d-none');
        document.querySelectorAll('#planForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));

        const selectedCodes = getSelectedOrderCodes();
        const startInput = document.getElementById('ngayBatDau');
        const endInput = document.getElementById('ngayHoanThanh');
        const startDate = startInput.value;
        const endDate = endInput.value;

        if (!startDate || !endDate || endDate < startDate) {
            event.preventDefault();
            showPlanError('Ngày hoàn thành dự kiến phải bằng hoặc sau ngày bắt đầu.', endInput);
            return;
        }

        if (selectedCodes.length === 0) {
            event.preventDefault();
            showPlanError('Vui lòng chọn ít nhất một đơn hàng cần lập kế hoạch.');
            return;
        }

        const banner = document.getElementById('planExceptionBanner');
        if (banner && !banner.classList.contains('d-none')) {
            event.preventDefault();
            showPlanError(banner.textContent.trim());
            return;
        }

        const fixedWorkshops = Array.from(document.querySelectorAll('.workshop-fixed'));
        if (fixedWorkshops.length === 0 || fixedWorkshops.some(input => !input.value)) {
            event.preventDefault();
            showPlanError('Có sản phẩm chưa được cấu hình xưởng sản xuất chuyên trách.');
            return;
        }

        if (!confirm('Xác nhận lưu và gửi phê duyệt kế hoạch sản xuất này?')) {
            event.preventDefault();
            return;
        }

        const button = document.getElementById('submitButton');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang lưu kế hoạch...';
    });
</script>
