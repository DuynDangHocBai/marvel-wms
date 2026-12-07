<?php

/**
 * View: Lập đề nghị mua NVL
 * @var array $approvedPlans Danh sách kế hoạch đã duyệt
 * @var array $allMaterials Danh sách tất cả NVL đang kinh doanh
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
$allSufficient = !empty($allSufficient);
$isPlanSufficientEmpty = $allSufficient && !empty($selectedPlanId) && empty($displayItems);
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item">
                        <a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="?route=de-nghi-mua/index" class="text-decoration-none">Đề nghị mua NVL</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Lập đề nghị mới</li>
                </ol>
            </nav>

            <h4 class="mb-0 fw-bold text-dark">Lập đề nghị mua nguyên vật liệu</h4>
            <small class="text-muted">
                Tính toán nhu cầu mua bổ sung theo công thức cân đối tồn khả dụng,
                tồn tối thiểu và hàng đang về
            </small>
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
                <span class="fw-bold text-primary small">
                    <i class="bi bi-info-circle me-1"></i>
                    1. THÔNG TIN CHUNG ĐỀ NGHỊ MUA
                </span>
            </div>

            <div class="card-body p-3">
                <div class="row g-3">

                    <div class="col-md-5 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            Kế hoạch sản xuất <span class="text-danger">*</span>
                        </label>

                        <select
                            name="maKeHoach"
                            id="planSelect"
                            class="form-select form-select-sm"
                            onchange="onPlanSelectChange(this.value)">
                            <option value="">-- Chọn kế hoạch đã duyệt (hoặc ngoài kế hoạch) --</option>

                            <?php foreach ($approvedPlans as $p): ?>
                                <?php
                                    $planCode = (string)($p['maKeHoach'] ?? '');
                                    $workshopLabel = trim((string)($p['tenXuong'] ?? $p['maXuong'] ?? ''));
                                    if ($workshopLabel === '') {
                                        $workshopLabel = 'Đa xưởng / Theo chi tiết';
                                    }
                                    $startLabel = !empty($p['ngayBatDau']) ? date('d/m', strtotime((string)$p['ngayBatDau'])) : '';
                                ?>
                                <option
                                    value="<?= htmlspecialchars($planCode) ?>"
                                    <?= $selectedPlanId === $planCode ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($planCode) ?>
                                    - Xưởng: <?= htmlspecialchars($workshopLabel) ?>
                                    <?= $startLabel !== '' ? '(Bắt đầu: ' . htmlspecialchars($startLabel) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            Người lập đề nghị
                        </label>

                        <input
                            type="text"
                            class="form-control form-control-sm bg-light"
                            value="<?= htmlspecialchars(($currentUser['hoTen'] ?? 'Lập kế hoạch') . ' (' . ($currentUser['chucDanh'] ?? 'LKH') . ')') ?>"
                            readonly>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            Ngày cần hàng <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            name="ngayCanHang"
                            class="form-control form-control-sm"
                            value="<?= htmlspecialchars((string)($ngayCanHang ?? '')) ?>"
                            min="<?= date('Y-m-d') ?>"
                            required>
                    </div>

                </div>

                <div class="mt-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">
                        Lý do đề nghị mua
                    </label>

                    <textarea
                        name="lyDo"
                        class="form-control form-control-sm"
                        rows="2"
                        placeholder="Ghi chú mục đích mua bổ sung, phục vụ đơn hàng gấp..."><?= htmlspecialchars((string)($lyDo ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <!-- THẺ 2: DANH SÁCH NVL -->
        <div class="card shadow-sm border-0 mb-3">

            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-cart3 me-1"></i>
                        2. DANH SÁCH NGUYÊN VẬT LIỆU ĐỀ NGHỊ MUA
                    </span>

                    <span class="badge bg-secondary ms-2" id="itemCountBadge">
                        <?= count($displayItems) ?> mặt hàng
                    </span>
                </div>

                <button
                    type="button"
                    class="btn btn-outline-primary btn-sm"
                    onclick="openAddNonPlanModal()">
                    <i class="bi bi-plus-lg me-1"></i>
                    Thêm NVL ngoài kế hoạch
                </button>
            </div>

            <div class="card-body p-0">
                <div id="allSufficientNotice" class="alert alert-success m-3 py-3 small <?= $isPlanSufficientEmpty ? '' : 'd-none' ?>">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Tồn kho và hàng đang về đã đủ cho kế hoạch này, không cần đề nghị mua
                </div>
                <div class="table-responsive<?= $isPlanSufficientEmpty ? ' d-none' : '' ?>" id="proposalTableWrap">

                    <table
                        class="table table-bordered table-hover align-middle mb-0"
                        id="proposalTable"
                        style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 100px;">Mã SKU</th>
                                <th>Tên nguyên vật liệu</th>
                                <th class="text-end" style="width: 90px;">Nhu cầu SX</th>
                                <th class="text-end" style="width: 90px;">Khả dụng</th>
                                <th class="text-end" style="width: 90px;">Tối thiểu</th>
                                <th class="text-end" style="width: 90px;">Đang về</th>
                                <th class="text-end fw-bold text-primary" style="width: 100px;">SL Đề xuất</th>
                                <th class="text-end fw-bold" style="width: 120px;">
                                    SL Mua <span class="text-danger">*</span>
                                </th>
                                <th class="text-end" style="width: 110px;">Đơn giá</th>
                                <th class="text-end fw-bold" style="width: 130px;">Thành tiền</th>
                                <th class="text-center" style="width: 50px;"></th>
                            </tr>
                        </thead>

                        <tbody id="tableBody">

                            <?php if (empty($displayItems)): ?>
                                <tr id="emptyRow">
                                    <td colspan="11" class="text-center py-4 text-muted">
                                        Vui lòng chọn Kế hoạch sản xuất để hệ thống tự động tính toán
                                        nhu cầu nguyên vật liệu theo định mức BOM hoặc thêm NVL ngoài kế hoạch.
                                    </td>
                                </tr>
                            <?php else: ?>

                                <?php
                                $tongTienAll = 0.0;

                                foreach ($displayItems as $idx => $it):
                                    $sku = $it['maSKU'];
                                    $slDeXuat = (float)($it['soLuongDeXuat'] ?? 0);
                                    $slMua = isset($it['soLuongMua'])
                                        ? (float)$it['soLuongMua']
                                        : $slDeXuat;
                                    $price = (float)($it['giaNhap'] ?? 0);
                                    $lineTotal = $slMua * $price;
                                    $tongTienAll += $lineTotal;
                                ?>

                                    <tr id="row_<?= htmlspecialchars((string)$sku) ?>">

                                        <td>
                                            <code><?= htmlspecialchars((string)$sku) ?></code>

                                            <input type="hidden" name="items[<?= $idx ?>][maSKU]" value="<?= htmlspecialchars((string)$sku) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][tenHang]" value="<?= htmlspecialchars((string)($it['tenHang'] ?? '')) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][donViTinh]" value="<?= htmlspecialchars((string)($it['donViTinh'] ?? 'kg')) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][nhuCauSX]" value="<?= htmlspecialchars((string)($it['nhuCauSX'] ?? 0)) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][tonKhaDung]" value="<?= htmlspecialchars((string)($it['tonKhaDung'] ?? 0)) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][tonToiThieu]" value="<?= htmlspecialchars((string)($it['tonToiThieu'] ?? 0)) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][hangDangVe]" value="<?= htmlspecialchars((string)($it['hangDangVe'] ?? 0)) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][soLuongDeXuat]" value="<?= htmlspecialchars((string)$slDeXuat) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][giaNhap]" value="<?= htmlspecialchars((string)$price) ?>">
                                            <input type="hidden" name="items[<?= $idx ?>][ngoaiKeHoach]" value="<?= !empty($it['ngoaiKeHoach']) ? 1 : 0 ?>">

                                            <?php if (!empty($it['ngoaiKeHoach'])): ?>
                                                <input
                                                    type="hidden"
                                                    name="items[<?= $idx ?>][lyDoRieng]"
                                                    value="<?= htmlspecialchars((string)($it['lyDoRieng'] ?? '')) ?>">

                                                <span class="badge bg-warning text-dark d-block mt-1">Ngoài KH</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <div class="fw-semibold text-dark">
                                                <?= htmlspecialchars((string)($it['tenHang'] ?? '')) ?>
                                            </div>

                                            <small class="text-muted">
                                                ĐVT: <?= htmlspecialchars((string)($it['donViTinh'] ?? 'kg')) ?>
                                            </small>

                                            <?php if ($slDeXuat <= 0 || !empty($it['canhBaoTonDu'])): ?>
                                                <div class="alert alert-warning py-1 px-2 mt-1 mb-0 small">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                                    Tồn kho và hàng đang về đã đủ cho kế hoạch.
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <?php $dvtRow = $it['donViTinh'] ?? ''; ?>
                                        <td class="text-end"><?= formatSoLuong($it['nhuCauSX'] ?? 0, $dvtRow) ?></td>
                                        <td class="text-end"><?= formatSoLuong($it['tonKhaDung'] ?? 0, $dvtRow) ?></td>
                                        <td class="text-end"><?= formatSoLuong($it['tonToiThieu'] ?? 0, $dvtRow) ?></td>
                                        <td class="text-end"><?= formatSoLuong($it['hangDangVe'] ?? 0, $dvtRow) ?></td>

                                        <td class="text-end fw-bold text-primary">
                                            <?= formatSoLuong($slDeXuat, $dvtRow) ?>
                                        </td>

                                        <td class="text-end">
                                            <input
                                                type="number"
                                                name="items[<?= $idx ?>][soLuongMua]"
                                                class="form-control form-control-sm text-end fw-bold d-inline-block qty-input"
                                                min="0"
                                                step="<?= getInputStep($it['donViTinh'] ?? '') ?>"
                                                value="<?= htmlspecialchars(formatInputNumber($slMua, $it['donViTinh'] ?? '')) ?>"
                                                data-price="<?= $price ?>"
                                                oninput="recalcTotals()"
                                                style="width: 100px;"
                                                required>
                                        </td>

                                        <td class="text-end text-muted">
                                            <?= formatSo($price, true) ?>
                                        </td>

                                        <td class="text-end fw-bold text-success line-total">
                                            <?= formatSo($lineTotal, true) ?>
                                        </td>

                                        <td class="text-center">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-link text-danger p-0"
                                                title="Xóa dòng"
                                                onclick="removeRow('row_<?= htmlspecialchars($sku) ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                        <tfoot class="table-light">
                            <tr>
                                <td colspan="8" class="text-end fw-bold text-secondary">
                                    TỔNG TIỀN DỰ TOÁN MUA HÀNG:
                                </td>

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

        <div id="proposalValidationAlert" class="alert alert-danger d-none py-2 px-3 small mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <span id="proposalValidationMsg"></span>
        </div>

        <!-- BOTTOM TOOLBAR -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">

                <a
                    href="?route=de-nghi-mua/index"
                    class="btn btn-danger btn-sm"
                    onclick="return confirmCancel(event)">
                    <i class="bi bi-x-circle me-1"></i>
                    Hủy bỏ
                </a>

                <button
                    type="submit"
                    id="saveProposalBtn"
                    class="btn btn-success btn-sm px-3"
                    <?= $isPlanSufficientEmpty ? 'disabled' : '' ?>
                    onclick="return confirmSubmit()">
                    <i class="bi bi-send-check me-1"></i>
                    Lưu đề nghị mua
                </button>

            </div>
        </div>

    </form>
</div>


<!-- MODAL CHỌN NVL NGOÀI KẾ HOẠCH -->
<div
    class="modal fade"
    id="addNonPlanModal"
    tabindex="-1"
    aria-labelledby="addNonPlanModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold text-dark" id="addNonPlanModalLabel">
                        <i class="bi bi-box-seam text-primary me-2"></i>
                        Chọn nguyên vật liệu ngoài kế hoạch
                    </h5>

                    <small class="text-muted">
                        Tìm kiếm và tích chọn các nguyên vật liệu cần bổ sung vào đề nghị mua.
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Đóng"
                    onclick="closeAddNonPlanModal()"></button>
            </div>

            <div class="modal-body">

                <!-- TÌM KIẾM VÀ THỐNG KÊ -->
                <div class="row g-2 align-items-center mb-3">

                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search text-muted"></i>
                            </span>

                            <input
                                type="text"
                                id="materialSearchInput"
                                class="form-control"
                                placeholder="Tìm theo mã SKU hoặc tên nguyên vật liệu..."
                                autocomplete="off">
                        </div>
                    </div>

                    <div class="col-md-5 text-md-end">
                        <span class="text-muted small me-2">
                            Đã chọn:
                        </span>

                        <span class="badge bg-primary px-3 py-2" id="selectedMaterialCount">
                            0 nguyên liệu
                        </span>
                    </div>

                </div>

                <!-- THÔNG TIN -->
                <div class="alert alert-info py-2 small mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Chỉ hiển thị nguyên vật liệu đang kinh doanh.
                    Những nguyên liệu đã có trong bảng đề nghị sẽ không thể chọn thêm.
                </div>

                <!-- BẢNG DANH SÁCH -->
                <div class="table-responsive border rounded">

                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">

                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 45px;">
                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        id="selectAllMaterials"
                                        title="Chọn tất cả nguyên liệu ở trang hiện tại">
                                </th>

                                <th style="width: 120px;">Mã SKU</th>
                                <th>Tên nguyên vật liệu</th>
                                <th style="width: 80px;">ĐVT</th>
                                <th class="text-end" style="width: 110px;">Khả dụng</th>
                                <th class="text-end" style="width: 110px;">Tối thiểu</th>
                                <th class="text-end" style="width: 110px;">Đang về</th>
                            </tr>
                        </thead>

                        <tbody id="materialSelectionBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Đang tải danh sách nguyên vật liệu...
                                </td>
                            </tr>
                        </tbody>

                    </table>
                </div>

                <!-- PHÂN TRANG -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">

                    <small class="text-muted" id="materialPaginationInfo">
                        Hiển thị 0 nguyên liệu
                    </small>

                    <nav aria-label="Phân trang nguyên vật liệu">
                        <ul class="pagination pagination-sm mb-0" id="materialPagination"></ul>
                    </nav>

                </div>

                <!-- LÝ DO NGOÀI KẾ HOẠCH -->
                <div class="mt-4">
                    <label for="nonPlanReason" class="form-label fw-semibold small">
                        Lý do bổ sung nguyên vật liệu <span class="text-danger">*</span>
                    </label>

                    <textarea
                        id="nonPlanReason"
                        class="form-control form-control-sm"
                        rows="2"
                        placeholder="Nhập lý do bổ sung các nguyên vật liệu ngoài kế hoạch..."></textarea>

                    <small class="text-muted">
                        Lý do này sẽ được áp dụng cho tất cả nguyên vật liệu được thêm trong lần chọn này.
                    </small>
                </div>

            </div>

            <div class="modal-footer bg-light">

                <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    data-bs-dismiss="modal"
                    onclick="closeAddNonPlanModal()">
                    Hủy
                </button>

                <button
                    type="button"
                    class="btn btn-primary btn-sm px-3"
                    id="confirmAddMaterialsBtn"
                    onclick="confirmAddSelectedMaterials()">
                    <i class="bi bi-plus-circle me-1"></i>
                    Thêm nguyên liệu đã chọn
                </button>

            </div>

        </div>
    </div>
</div>


<script>
    function showAppToast(message, type = 'success') {
        let container = document.getElementById('appToastContainer');

        if (!container) {
            container = document.createElement('div');
            container.id = 'appToastContainer';

            Object.assign(container.style, {
                position: 'fixed',
                top: '20px',
                right: '20px',
                zIndex: '20000',
                width: 'min(380px, calc(100vw - 40px))',
                display: 'flex',
                flexDirection: 'column',
                gap: '10px'
            });

            document.body.appendChild(container);
        }

        const config = {
            success: {
                color: '#198754',
                background: '#f0fff6',
                icon: 'bi-check-circle-fill',
                title: 'Thành công'
            },
            error: {
                color: '#dc3545',
                background: '#fff5f5',
                icon: 'bi-x-circle-fill',
                title: 'Có lỗi xảy ra'
            },
            warning: {
                color: '#b7791f',
                background: '#fffaf0',
                icon: 'bi-exclamation-triangle-fill',
                title: 'Lưu ý'
            },
            info: {
                color: '#2878c8',
                background: '#f0f7ff',
                icon: 'bi-info-circle-fill',
                title: 'Thông báo'
            }
        };

        const style = config[type] || config.info;

        const toast = document.createElement('div');

        Object.assign(toast.style, {
            display: 'flex',
            alignItems: 'flex-start',
            gap: '12px',
            padding: '14px 16px',
            background: style.background,
            border: '1px solid ' + style.color,
            borderLeft: '4px solid ' + style.color,
            borderRadius: '9px',
            boxShadow: '0 5px 20px rgba(0,0,0,.12)',
            color: '#353d49',
            opacity: '0',
            transform: 'translateX(20px)',
            transition: 'all .25s ease'
        });

        const icon = document.createElement('i');
        icon.className = 'bi ' + style.icon;

        Object.assign(icon.style, {
            color: style.color,
            fontSize: '20px',
            marginTop: '2px'
        });

        const content = document.createElement('div');
        content.style.flex = '1';

        const title = document.createElement('div');
        title.textContent = style.title;
        title.style.fontWeight = '700';
        title.style.marginBottom = '3px';

        const messageText = document.createElement('div');
        messageText.textContent = message;
        messageText.style.fontSize = '13px';
        messageText.style.lineHeight = '1.5';

        content.append(title, messageText);

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.innerHTML = '&times;';

        Object.assign(closeButton.style, {
            border: 'none',
            background: 'transparent',
            fontSize: '22px',
            color: '#687586',
            cursor: 'pointer',
            lineHeight: '1'
        });

        closeButton.addEventListener('click', function() {
            toast.remove();
        });

        toast.append(icon, content, closeButton);
        container.appendChild(toast);

        requestAnimationFrame(function() {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        });

        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(20px)';

            setTimeout(function() {
                toast.remove();
            }, 250);
        }, 3500);
    }
    // Danh sách NVL đang kinh doanh được controller truyền sang view.
    const materialsMap = <?= json_encode(
                                array_column($allMaterials, null, 'maSKU'),
                                JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                            ) ?>;

    const materialList = Object.values(materialsMap);

    // Quản lý trạng thái modal.
    const selectedMaterials = new Set();

    let currentMaterialPage = 1;
    const materialPageSize = 8;
    let materialSearchKeyword = '';
    let addedRowIndex = Date.now();

    // 1. CHỌN KẾ HOẠCH

    function onPlanSelectChange(planId) {
        if (planId) {
            window.location.href =
                '?route=de-nghi-mua/create&plan_id=' + encodeURIComponent(planId);
        }
    }

    // 2. TÍNH TỔNG TIỀN

    function recalcTotals() {
        const inputs = document.querySelectorAll('.qty-input');

        let grandTotal = 0;

        inputs.forEach(function(inp) {
            const qty = parseFloat(inp.value) || 0;
            const price = parseFloat(inp.getAttribute('data-price')) || 0;

            const total = qty * price;
            const row = inp.closest('tr');

            if (row) {
                const lineTotCell = row.querySelector('.line-total');

                if (lineTotCell) {
                    lineTotCell.innerText =
                        Math.round(total).toLocaleString('vi-VN') + ' đ';
                }
            }

            grandTotal += total;
        });

        const totalText = document.getElementById('totalAmountText');

        if (totalText) {
            totalText.innerText =
                Math.round(grandTotal).toLocaleString('vi-VN') + ' đ';
        }

        updateBadgeCount();
    }


    const IS_PLAN_ALL_SUFFICIENT = <?= json_encode($allSufficient && !empty($selectedPlanId)) ?>;

    function updateBadgeCount() {
        const rows = document.querySelectorAll('#tableBody tr:not(#emptyRow)');
        const badge = document.getElementById('itemCountBadge');
        const notice = document.getElementById('allSufficientNotice');
        const tableWrap = document.getElementById('proposalTableWrap');
        const saveBtn = document.getElementById('saveProposalBtn');

        if (badge) {
            badge.innerText = rows.length + ' mặt hàng';
        }

        const showSufficientEmpty = IS_PLAN_ALL_SUFFICIENT && rows.length === 0;
        if (notice) notice.classList.toggle('d-none', !showSufficientEmpty);
        if (tableWrap) tableWrap.classList.toggle('d-none', showSufficientEmpty);
        if (saveBtn) saveBtn.disabled = showSufficientEmpty;
    }


    // 3. XÓA DÒNG NGUYÊN LIỆU

    function removeRow(rowId) {
        const row = document.getElementById(rowId);

        if (!row) {
            return;
        }

        row.remove();

        recalcTotals();

        const rows = document.querySelectorAll('#tableBody tr:not(#emptyRow)');

        if (rows.length === 0) {
            const tbody = document.getElementById('tableBody');

            const emptyRow = document.createElement('tr');
            emptyRow.id = 'emptyRow';

            const emptyCell = document.createElement('td');
            emptyCell.colSpan = 11;
            emptyCell.className = 'text-center py-4 text-muted';
            emptyCell.textContent =
                'Danh sách mặt hàng đang trống. Vui lòng chọn Kế hoạch hoặc thêm mặt hàng.';

            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
        }
    }


    function openAddNonPlanModal() {
        selectedMaterials.clear();

        materialSearchKeyword = '';
        currentMaterialPage = 1;

        document.getElementById('materialSearchInput').value = '';
        document.getElementById('nonPlanReason').value = '';

        renderMaterialSelectionList();

        const modalElement = document.getElementById('addNonPlanModal');

        // Hiển thị modal không cần Bootstrap JavaScript.
        modalElement.style.display = 'block';
        modalElement.classList.add('show');
        modalElement.setAttribute('aria-modal', 'true');
        modalElement.setAttribute('aria-hidden', 'false');
        modalElement.setAttribute('role', 'dialog');

        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';

        // Tạo lớp nền phía sau modal.
        let backdrop = document.getElementById('customModalBackdrop');

        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.id = 'customModalBackdrop';
            backdrop.className = 'modal-backdrop fade show';
            document.body.appendChild(backdrop);

            backdrop.addEventListener('click', closeAddNonPlanModal);
        }

        setTimeout(function() {
            document.getElementById('materialSearchInput').focus();
        }, 100);
    }


    // Đóng modal.
    function closeAddNonPlanModal() {
        const modalElement = document.getElementById('addNonPlanModal');

        modalElement.classList.remove('show');
        modalElement.style.display = 'none';
        modalElement.setAttribute('aria-hidden', 'true');
        modalElement.removeAttribute('aria-modal');
        modalElement.removeAttribute('role');

        const backdrop = document.getElementById('customModalBackdrop');

        if (backdrop) {
            backdrop.remove();
        }

        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
    }

    function getFilteredMaterials() {
        const keyword = normalizeSearchText(materialSearchKeyword);

        return materialList.filter(function(mat) {
            if (!mat || !mat.maSKU) {
                return false;
            }

            const sku = normalizeSearchText(mat.maSKU);
            const name = normalizeSearchText(mat.tenHang || '');

            return sku.includes(keyword) || name.includes(keyword);
        });
    }


    function normalizeSearchText(value) {
        return String(value || '')
            .toLocaleLowerCase('vi-VN')
            .trim();
    }


    // 6. HIỂN THỊ DANH SÁCH NVL TRONG MODAL

    function renderMaterialSelectionList() {
        const tbody = document.getElementById('materialSelectionBody');
        const pagination = document.getElementById('materialPagination');
        const info = document.getElementById('materialPaginationInfo');

        const filteredMaterials = getFilteredMaterials();

        const totalItems = filteredMaterials.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / materialPageSize));

        if (currentMaterialPage > totalPages) {
            currentMaterialPage = totalPages;
        }

        const startIndex = (currentMaterialPage - 1) * materialPageSize;

        const currentPageMaterials = filteredMaterials.slice(
            startIndex,
            startIndex + materialPageSize
        );

        tbody.replaceChildren();
        pagination.replaceChildren();

        if (totalItems === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');

            td.colSpan = 7;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'Không tìm thấy nguyên vật liệu phù hợp.';

            tr.appendChild(td);
            tbody.appendChild(tr);

            info.textContent = 'Không có nguyên vật liệu phù hợp';

            updateSelectedMaterialCount();
            updateSelectAllCheckbox([]);

            return;
        }

        currentPageMaterials.forEach(function(mat) {
            const sku = String(mat.maSKU);
            const alreadyAdded = !!document.getElementById('row_' + sku);
            const isChecked = selectedMaterials.has(sku);

            const tr = document.createElement('tr');

            if (alreadyAdded) {
                tr.classList.add('table-secondary');
            }

            // Checkbox
            const checkboxCell = document.createElement('td');
            checkboxCell.className = 'text-center';

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'form-check-input material-select-checkbox';
            checkbox.checked = isChecked;
            checkbox.disabled = alreadyAdded;
            checkbox.dataset.sku = sku;

            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    selectedMaterials.add(sku);
                } else {
                    selectedMaterials.delete(sku);
                }

                updateSelectedMaterialCount();
                updateSelectAllCheckbox(currentPageMaterials);
            });

            checkboxCell.appendChild(checkbox);

            // Mã SKU
            const skuCell = document.createElement('td');

            const skuCode = document.createElement('code');
            skuCode.textContent = sku;

            skuCell.appendChild(skuCode);

            // Tên NVL
            const nameCell = document.createElement('td');

            const nameDiv = document.createElement('div');
            nameDiv.className = 'fw-semibold text-dark';
            nameDiv.textContent = mat.tenHang || 'Chưa có tên';

            nameCell.appendChild(nameDiv);

            if (alreadyAdded) {
                const addedLabel = document.createElement('small');
                addedLabel.className = 'text-muted';
                addedLabel.textContent = 'Đã có trong đề nghị';

                nameCell.appendChild(addedLabel);
            }

            // Đơn vị tính
            const unitCell = document.createElement('td');
            unitCell.textContent = mat.donViTinh || '—';

            // Tồn khả dụng
            const stockCell = document.createElement('td');
            stockCell.className = 'text-end';
            stockCell.textContent = formatMaterialNumber(mat.tonKhaDung);

            // Tồn tối thiểu
            const minCell = document.createElement('td');
            minCell.className = 'text-end';
            minCell.textContent = formatMaterialNumber(mat.tonToiThieu);

            // Hàng đang về
            const inboundCell = document.createElement('td');
            inboundCell.className = 'text-end';
            inboundCell.textContent = formatMaterialNumber(mat.hangDangVe);

            [
                checkboxCell,
                skuCell,
                nameCell,
                unitCell,
                stockCell,
                minCell,
                inboundCell
            ].forEach(function(cell) {
                tr.appendChild(cell);
            });

            tbody.appendChild(tr);
        });

        const firstItem = startIndex + 1;
        const lastItem = Math.min(startIndex + materialPageSize, totalItems);

        info.textContent =
            'Hiển thị ' + firstItem + ' - ' + lastItem +
            ' trong tổng số ' + totalItems + ' nguyên vật liệu';

        renderMaterialPagination(totalPages);
        updateSelectedMaterialCount();
        updateSelectAllCheckbox(currentPageMaterials);
    }


    function formatMaterialNumber(value, donViTinh = '') {
        if (typeof window.formatSoLuong === 'function') {
            return window.formatSoLuong(value, donViTinh);
        }
        const number = Number(value) || 0;
        if (Math.abs(number) < 0.000001) return '0';
        return (Math.round(number * 100) / 100).toLocaleString('vi-VN', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
    }

    // 7. PHÂN TRANG

    function renderMaterialPagination(totalPages) {
        const pagination = document.getElementById('materialPagination');

        if (totalPages <= 1) {
            return;
        }

        addPaginationButton(
            pagination,
            '‹',
            currentMaterialPage - 1,
            currentMaterialPage === 1
        );

        for (let page = 1; page <= totalPages; page++) {
            const button = addPaginationButton(
                pagination,
                String(page),
                page,
                false
            );

            if (page === currentMaterialPage) {
                button.classList.add('active');
            }
        }

        addPaginationButton(
            pagination,
            '›',
            currentMaterialPage + 1,
            currentMaterialPage === totalPages
        );
    }


    function addPaginationButton(container, label, page, disabled) {
        const li = document.createElement('li');
        li.className = 'page-item';

        if (disabled) {
            li.classList.add('disabled');
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'page-link';
        button.textContent = label;
        button.disabled = disabled;

        button.addEventListener('click', function() {
            if (disabled) {
                return;
            }

            currentMaterialPage = page;
            renderMaterialSelectionList();
        });

        li.appendChild(button);
        container.appendChild(li);

        return li;
    }

    // 8. CHỌN TẤT CẢ NVL TRANG HIỆN TẠI

    function updateSelectAllCheckbox(currentPageMaterials) {
        const selectAll = document.getElementById('selectAllMaterials');

        const selectableMaterials = currentPageMaterials.filter(function(mat) {
            return !document.getElementById('row_' + String(mat.maSKU));
        });

        if (selectableMaterials.length === 0) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
            selectAll.disabled = true;
            return;
        }

        selectAll.disabled = false;

        const selectedCount = selectableMaterials.filter(function(mat) {
            return selectedMaterials.has(String(mat.maSKU));
        }).length;

        selectAll.checked = selectedCount === selectableMaterials.length;
        selectAll.indeterminate =
            selectedCount > 0 && selectedCount < selectableMaterials.length;
    }


    function toggleSelectAllMaterials(checked) {
        const filteredMaterials = getFilteredMaterials();

        const startIndex = (currentMaterialPage - 1) * materialPageSize;

        const currentPageMaterials = filteredMaterials.slice(
            startIndex,
            startIndex + materialPageSize
        );

        currentPageMaterials.forEach(function(mat) {
            const sku = String(mat.maSKU);
            const alreadyAdded = !!document.getElementById('row_' + sku);

            if (alreadyAdded) {
                return;
            }

            if (checked) {
                selectedMaterials.add(sku);
            } else {
                selectedMaterials.delete(sku);
            }
        });

        renderMaterialSelectionList();
    }


    function updateSelectedMaterialCount() {
        const count = selectedMaterials.size;

        document.getElementById('selectedMaterialCount').textContent =
            count + ' nguyên liệu';

        document.getElementById('confirmAddMaterialsBtn').disabled = false;
    }

    // 9. THÊM CÁC NVL ĐÃ CHỌN VÀO BẢNG ĐỀ NGHỊ

    function confirmAddSelectedMaterials() {
        const checkedSkus = Array.from(
            document.querySelectorAll(
                '#materialSelectionBody .material-select-checkbox:checked'
            )
        ).map(function(checkbox) {
            return String(checkbox.dataset.sku);
        });
        const selectedSkus = Array.from(new Set([
            ...Array.from(selectedMaterials),
            ...checkedSkus
        ]));

        if (selectedSkus.length === 0) {
            showAppToast(
                'Bạn chưa chọn nguyên vật liệu nào. Hãy tích chọn ít nhất một nguyên vật liệu.',
                'warning'
            );
            return;
        }

        const reason = document.getElementById('nonPlanReason').value.trim();

        if (!reason) {
            showAppToast(
                'Vui lòng nhập lý do bổ sung nguyên vật liệu ngoài kế hoạch.',
                'warning'
            );

            document.getElementById('nonPlanReason').focus();
            return;
        }

        let addedCount = 0;
        let skippedCount = 0;

        selectedSkus.forEach(function(sku) {
            const material = materialsMap[sku];

            if (!material) {
                skippedCount++;
                return;
            }

            if (document.getElementById('row_' + sku)) {
                skippedCount++;
                return;
            }

            addMaterialRow(material, reason);
            addedCount++;
        });

        if (addedCount === 0) {
            showAppToast(
                'Các nguyên vật liệu được chọn đã tồn tại trong đề nghị hoặc không còn hợp lệ.',
                'warning'
            );
            return;
        }

        selectedMaterials.clear();

        recalcTotals();
        closeAddNonPlanModal();

        let message = 'Đã thêm thành công ' + addedCount +
            ' nguyên vật liệu vào đề nghị mua.';

        if (skippedCount > 0) {
            message += ' Đã bỏ qua ' + skippedCount +
                ' nguyên vật liệu bị trùng hoặc không hợp lệ.';
        }

        showAppToast(message, 'success');
    }

    // 10. TẠO DÒNG NVL NGOÀI KẾ HOẠCH

    function addMaterialRow(mat, reason) {
        const sku = String(mat.maSKU);

        const tonKhaDung = Math.max(0, Number(mat.tonKhaDung) || 0);
        const tonToiThieu = Math.max(0, Number(mat.tonToiThieu) || 0);
        const hangDangVe = Math.max(0, Number(mat.hangDangVe) || 0);
        const price = Math.max(0, Number(mat.giaNhap) || 0);

        // NVL ngoài kế hoạch có nhu cầu sản xuất bằng 0.
        const nhuCauSX = 0;

        const soLuongDeXuat = Math.max(
            0,
            nhuCauSX + tonToiThieu - tonKhaDung - hangDangVe
        );

        // Nếu công thức cho ra 0, người lập vẫn có thể nhập số lượng mua.
        const defaultQty = soLuongDeXuat > 0 ? soLuongDeXuat : 1;

        const lineTotal = defaultQty * price;

        const tbody = document.getElementById('tableBody');
        const emptyRow = document.getElementById('emptyRow');

        if (emptyRow) {
            emptyRow.remove();
        }

        const idx = addedRowIndex++;

        const tr = document.createElement('tr');
        tr.id = 'row_' + sku;

        function addHidden(name, value) {
            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = 'items[' + idx + '][' + name + ']';
            input.value = String(value ?? '');

            return input;
        }

        // Cột SKU và dữ liệu ẩn
        const skuCell = document.createElement('td');

        const skuCode = document.createElement('code');
        skuCode.textContent = sku;

        skuCell.appendChild(skuCode);

        skuCell.appendChild(addHidden('maSKU', sku));
        skuCell.appendChild(addHidden('tenHang', mat.tenHang || ''));
        skuCell.appendChild(addHidden('donViTinh', mat.donViTinh || ''));
        skuCell.appendChild(addHidden('nhuCauSX', nhuCauSX));
        skuCell.appendChild(addHidden('tonKhaDung', tonKhaDung));
        skuCell.appendChild(addHidden('tonToiThieu', tonToiThieu));
        skuCell.appendChild(addHidden('hangDangVe', hangDangVe));
        skuCell.appendChild(addHidden('soLuongDeXuat', soLuongDeXuat));
        skuCell.appendChild(addHidden('giaNhap', price));
        skuCell.appendChild(addHidden('ngoaiKeHoach', 1));
        skuCell.appendChild(addHidden('lyDoRieng', reason));

        const extraBadge = document.createElement('span');
        extraBadge.className = 'badge bg-warning text-dark d-block mt-1';
        extraBadge.textContent = 'Ngoài KH';

        skuCell.appendChild(extraBadge);

        // Cột tên nguyên liệu
        const nameCell = document.createElement('td');

        const nameDiv = document.createElement('div');
        nameDiv.className = 'fw-semibold text-dark';
        nameDiv.textContent = mat.tenHang || '';

        const unitSmall = document.createElement('small');
        unitSmall.className = 'text-muted';
        unitSmall.textContent = 'ĐVT: ' + (mat.donViTinh || '');

        nameCell.appendChild(nameDiv);
        nameCell.appendChild(unitSmall);

        // Nhu cầu sản xuất
        const demandCell = document.createElement('td');
        demandCell.className = 'text-end';
        demandCell.textContent = '0';

        // Tồn khả dụng
        const stockCell = document.createElement('td');
        stockCell.className = 'text-end';
        stockCell.textContent = formatMaterialNumber(tonKhaDung);

        // Tồn tối thiểu
        const minCell = document.createElement('td');
        minCell.className = 'text-end';
        minCell.textContent = formatMaterialNumber(tonToiThieu);

        // Hàng đang về
        const inboundCell = document.createElement('td');
        inboundCell.className = 'text-end';
        inboundCell.textContent = formatMaterialNumber(hangDangVe);

        // Số lượng đề xuất
        const suggestedCell = document.createElement('td');
        suggestedCell.className = 'text-end fw-bold text-primary';
        suggestedCell.textContent = formatMaterialNumber(soLuongDeXuat);

        // Số lượng mua
        const qtyCell = document.createElement('td');
        qtyCell.className = 'text-end';

        const qtyInput = document.createElement('input');

        qtyInput.type = 'number';
        qtyInput.name = 'items[' + idx + '][soLuongMua]';
        qtyInput.className =
            'form-control form-control-sm text-end fw-bold d-inline-block qty-input';

        qtyInput.min = '0.001';
        qtyInput.step = '0.001';
        qtyInput.value = String(defaultQty);
        qtyInput.setAttribute('data-price', String(price));
        qtyInput.style.width = '100px';
        qtyInput.required = true;

        qtyInput.addEventListener('input', recalcTotals);

        qtyCell.appendChild(qtyInput);

        // Đơn giá
        const priceCell = document.createElement('td');
        priceCell.className = 'text-end text-muted';
        priceCell.textContent =
            Math.round(price).toLocaleString('vi-VN') + ' đ';

        // Thành tiền
        const totalCell = document.createElement('td');
        totalCell.className = 'text-end fw-bold text-success line-total';
        totalCell.textContent =
            Math.round(lineTotal).toLocaleString('vi-VN') + ' đ';

        // Nút xóa
        const actionCell = document.createElement('td');
        actionCell.className = 'text-center';

        const removeButton = document.createElement('button');

        removeButton.type = 'button';
        removeButton.className = 'btn btn-sm btn-link text-danger p-0';
        removeButton.title = 'Xóa dòng';
        removeButton.innerHTML = '<i class="bi bi-trash"></i>';

        removeButton.addEventListener('click', function() {
            removeRow('row_' + sku);
        });

        actionCell.appendChild(removeButton);

        [
            skuCell,
            nameCell,
            demandCell,
            stockCell,
            minCell,
            inboundCell,
            suggestedCell,
            qtyCell,
            priceCell,
            totalCell,
            actionCell
        ].forEach(function(cell) {
            tr.appendChild(cell);
        });

        tbody.appendChild(tr);
    }

    // 11. KIỂM TRA VÀ XÁC NHẬN LƯU

    function showValidationError(message, focusEl = null) {
        const alertBox = document.getElementById('proposalValidationAlert');
        const msgSpan = document.getElementById('proposalValidationMsg');
        if (alertBox && msgSpan) {
            msgSpan.textContent = message;
            alertBox.classList.remove('d-none');
        }
        if (typeof showAppToast === 'function') {
            showAppToast(message, 'warning');
        }
        if (focusEl) {
            focusEl.classList.add('is-invalid');
            focusEl.focus();
        }
    }

    function clearValidationErrors() {
        const alertBox = document.getElementById('proposalValidationAlert');
        if (alertBox) {
            alertBox.classList.add('d-none');
        }
        document.querySelectorAll('#proposalForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function confirmSubmit() {
        clearValidationErrors();

        const dateInput = document.querySelector('input[name="ngayCanHang"]');
        const todayStr = new Date().toISOString().slice(0, 10);

        if (!dateInput || !dateInput.value || dateInput.value < todayStr) {
            showValidationError('Ngày cần hàng không được để trống và phải lớn hơn hoặc bằng ngày hiện tại.', dateInput);
            return false;
        }

        const inputs = document.querySelectorAll('.qty-input');

        if (inputs.length === 0) {
            showValidationError('Danh sách đề nghị mua chưa có mặt hàng nào.');
            return false;
        }

        for (let i = 0; i < inputs.length; i++) {
            const val = Number(inputs[i].value);
            if (!Number.isFinite(val) || val <= 0) {
                showValidationError('Số lượng mua ở mỗi dòng nguyên vật liệu phải lớn hơn 0.', inputs[i]);
                return false;
            }
        }

        const hasExtraItems = Array.from(document.querySelectorAll('input[name*="[ngoaiKeHoach]"]'))
            .some(el => String(el.value) === '1');
        const lyDoInput = document.querySelector('textarea[name="lyDo"]');

        if (hasExtraItems && (!lyDoInput || lyDoInput.value.trim() === '')) {
            showValidationError('Có mặt hàng bổ sung ngoài kế hoạch, vui lòng nhập lý do giải trình đề nghị mua.', lyDoInput);
            return false;
        }

        return confirm(
            'Xác nhận lập đề nghị mua nguyên vật liệu và gửi phê duyệt?'
        );
    }

    function confirmCancel(e) {
        if (!confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
            e.preventDefault();
            return false;
        }

        return true;
    }

    // 12. SỰ KIỆN TÌM KIẾM, CHỌN TẤT CẢ VÀ PHÍM TẮT

    document.addEventListener('DOMContentLoaded', function() {

        // Tìm kiếm NVL
        document.getElementById('materialSearchInput').addEventListener('input', function() {
            materialSearchKeyword = this.value;
            currentMaterialPage = 1;

            renderMaterialSelectionList();
        });

        // Chọn tất cả trang hiện tại
        document.getElementById('selectAllMaterials').addEventListener('change', function() {
            toggleSelectAllMaterials(this.checked);
        });

        // Click ra vùng nền mờ bên ngoài khung modal để đóng popup.
        const nonPlanModal = document.getElementById('addNonPlanModal');
        if (nonPlanModal) {
            nonPlanModal.addEventListener('click', function(e) {
                if (e.target === nonPlanModal) {
                    closeAddNonPlanModal();
                }
            });
        }

        // Phím tắt Ctrl+S và Esc
        document.addEventListener('keydown', function(e) {

            const modalElement = document.getElementById('addNonPlanModal');
            const modalIsOpen = modalElement.classList.contains('show');

            // Khi modal đang mở, nhấn Esc sẽ đóng modal thay vì rời khỏi form.
            if (modalIsOpen && e.key === 'Escape') {
                e.preventDefault();
                closeAddNonPlanModal();
                return;
            }

            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();

                if (confirmSubmit()) {
                    document.getElementById('proposalForm').requestSubmit();
                }
            }

            if (e.key === 'Escape' && !modalIsOpen) {
                if (confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
                    window.location.href = '?route=de-nghi-mua/index';
                }
            }
        });

    });
</script>