<?php
/**
 * View: Tạo lệnh sản xuất bánh kẹo theo BOM (Chuẩn KiotViet ERP - Wizard 4 bước)
 * @var array $approvedPlans Danh sách kế hoạch sản xuất đã duyệt
 * @var array $xuongList Danh sách xưởng sản xuất
 * @var string $selectedPlanId Mã kế hoạch đang chọn
 * @var array|null $planDetail Chi tiết kế hoạch (bao gồm thành phẩm)
 * @var array $formData Dữ liệu form nhập liệu
 * @var array|null $bomResult Kết quả tính toán BOM và tồn kho khả dụng
 * @var int $currentStep Bước hiện tại (1, 2, 3, 4)
 */
use App\Core\Csrf;

$step = $currentStep ?? 1;
$hasPlanItems = !empty($planDetail['items']) && is_array($planDetail['items']);

if (!empty($bomResult)) {
    $step = 3;
} elseif ($step > 1 && !$hasPlanItems) {
    // Không cho mở bước phân bổ khi chưa tải được chi tiết kế hoạch.
    $step = 1;
}
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=lenh-san-xuat/index" class="text-decoration-none">Lệnh sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tạo lệnh sản xuất mới</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h4 class="mb-0 fw-bold text-dark">Tạo lệnh sản xuất bánh kẹo theo BOM</h4>
                <button type="button" class="btn btn-primary btn-sm py-1 px-3">QUY TRÌNH 4 BƯỚC</button>
            </div>
            <small class="text-muted">Thiết lập lệnh sản xuất từ kế hoạch đã duyệt, phân bổ theo xưởng và kiểm tra tồn kho khả dụng nguyên vật liệu (BR-06)</small>
        </div>
    </div>

    <!-- THANH TIẾN TRÌNH (STEPPER / WIZARD) NẰM NGANG -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-3 px-4">
            <div class="d-flex justify-content-between align-items-center position-relative">
                <!-- Đường kẻ ngang mờ nối giữa các bước -->
                <div class="position-absolute w-100 top-50 start-0 translate-middle-y" style="height: 2px; background-color: #e2e8f0; z-index: 1;"></div>
                
                <!-- Bước 1: Kế hoạch -->
                <div class="position-relative d-flex align-items-center bg-white px-2 cursor-pointer step-card <?= $step === 1 ? 'active' : ($step > 1 ? 'completed' : '') ?>" 
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(1)">
                    <div class="rounded-circle <?= $step >= 1 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle" 
                         style="width: 32px; height: 32px; min-width: 32px;">
                        <?= $step > 1 ? '<i class="bi bi-check-lg"></i>' : '1' ?>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 1: Kế hoạch</div>
                        <div class="text-muted" style="font-size: 11px;">Chọn KHSX đã duyệt</div>
                    </div>
                </div>

                <!-- Bước 2: Xưởng & Số lượng -->
                <div class="position-relative d-flex align-items-center bg-white px-2 cursor-pointer step-card <?= $step === 2 ? 'active' : ($step > 2 ? 'completed' : '') ?>" 
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(2)">
                    <div class="rounded-circle <?= $step >= 2 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle" 
                         style="width: 32px; height: 32px; min-width: 32px;">
                        <?= $step > 2 ? '<i class="bi bi-check-lg"></i>' : '2' ?>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 2: Xưởng & Số lượng</div>
                        <div class="text-muted" style="font-size: 11px;">Phân bổ sản xuất</div>
                    </div>
                </div>

                <!-- Bước 3: Nhu cầu NVL (BOM) -->
                <div class="position-relative d-flex align-items-center bg-white px-2 cursor-pointer step-card <?= $step === 3 ? 'active' : ($step > 3 ? 'completed' : '') ?>" 
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(3)">
                    <div class="rounded-circle <?= $step >= 3 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle" 
                         style="width: 32px; height: 32px; min-width: 32px;">
                        <?= $step > 3 ? '<i class="bi bi-check-lg"></i>' : '3' ?>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 3: Nhu cầu NVL (BOM)</div>
                        <div class="text-muted" style="font-size: 11px;">Đối chiếu tồn khả dụng</div>
                    </div>
                </div>

                <!-- Bước 4: Xác nhận & Phát lệnh -->
                <div class="position-relative d-flex align-items-center bg-white px-2 cursor-pointer step-card <?= $step === 4 ? 'active' : '' ?>" 
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(4)">
                    <div class="rounded-circle <?= $step >= 4 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle" 
                         style="width: 32px; height: 32px; min-width: 32px;">
                        4
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 4: Xác nhận & Phát lệnh</div>
                        <div class="text-muted" style="font-size: 11px;">Sơ đồ luồng & Hoàn tất</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="orderForm" method="POST" action="?route=lenh-san-xuat/create" data-plan-ready="<?= $hasPlanItems ? '1' : '0' ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_action" id="formActionInput" value="check_bom">

        <!-- BƯỚC 1: CHỌN KẾ HOẠCH SẢN XUẤT -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep1" style="<?= $step !== 1 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom" style="background-color: #f8fafc;">
                <i class="bi bi-calendar-check me-1 text-primary"></i> Bước 1: Chọn Kế hoạch sản xuất đã phê duyệt
            </div>
            <div class="card-body p-4">
                <p class="text-muted mb-3 small">Chỉ các kế hoạch sản xuất có trạng thái <span class="badge bg-success">DA_DUYET</span> và còn số lượng thành phẩm chưa giao lệnh mới được hiển thị.</p>
                
                <div class="mb-4" style="max-width: 650px;">
                    <label class="form-label small fw-semibold text-secondary mb-1">Chọn kế hoạch sản xuất <span class="text-danger">*</span></label>
                    <select name="maKeHoach" id="planSelect" class="form-select" onchange="onPlanSelectChange(this.value)">
                        <option value="">-- Chọn kế hoạch sản xuất --</option>
                        <?php foreach ($approvedPlans as $p): ?>
                            <option
                                value="<?= htmlspecialchars((string)($p['maKeHoach'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                <?= ($selectedPlanId ?? '') === ($p['maKeHoach'] ?? '') ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars((string)($p['maKeHoach'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                - <?= htmlspecialchars((string)(!empty($p['ghiChu']) ? $p['ghiChu'] : ($p['tenXuong'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                                (Xưởng: <?= htmlspecialchars((string)($p['tenXuong'] ?? 'Chưa chỉ định'), ENT_QUOTES, 'UTF-8') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($planDetail): ?>
                    <div class="alert alert-info py-2 small mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-info-circle-fill fs-5 me-2 text-primary"></i>
                            <div>
                                <strong class="d-block">Thông tin kế hoạch: <?= htmlspecialchars($planDetail['ghiChu'] ?? $planDetail['maKeHoach']) ?> (<?= htmlspecialchars($planDetail['maKeHoach']) ?>)</strong>
                                <span>Thời gian dự kiến: <?= date('d/m/Y', strtotime($planDetail['ngayBatDau'])) ?> đến <?= date('d/m/Y', strtotime($planDetail['ngayHoanThanh'])) ?> · Xưởng mặc định: <?= htmlspecialchars($planDetail['tenXuong'] ?? 'Chưa chỉ định') ?></span>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark small mt-4 mb-2"><i class="bi bi-list-check me-1"></i> Thành phẩm trong kế hoạch này:</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 120px;">Mã SKU</th>
                                    <th>Tên thành phẩm</th>
                                    <th class="text-center" style="width: 80px;">ĐVT</th>
                                    <th class="text-end">Kế hoạch</th>
                                    <th class="text-end">Đã giao lệnh</th>
                                    <th class="text-end">Còn lại</th>
                                    <th class="text-center" style="width: 140px;">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($planDetail['items'] as $item): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($item['maSKU']) ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($item['tenHang']) ?></td>
                                        <td class="text-center"><?= htmlspecialchars($item['donViTinh']) ?></td>
                                        <td class="text-end"><?= formatSo($item['soLuongSanXuat']) ?></td>
                                        <td class="text-end text-muted"><?= formatSo($item['soLuongDaGiaoLenh']) ?></td>
                                        <td class="text-end fw-bold <?= $item['soLuongConLai'] > 0 ? 'text-primary' : 'text-danger' ?>">
                                            <?= formatSo($item['soLuongConLai']) ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($item['soLuongConLai'] <= 0): ?>
                                                <span class="badge bg-secondary">ĐÃ GIAO ĐỦ</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">CÒN CẦN GIAO</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-3">
                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="goToStep(2)">
                            Tiếp tục: Phân bổ xưởng & số lượng <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <h6 class="fw-bold text-dark small mt-4 mb-2"><i class="bi bi-clock-history me-1"></i> Danh sách kế hoạch sản xuất đã phê duyệt chờ giao lệnh:</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 110px;">Mã KHSX</th>
                                    <th>Kế hoạch / Ghi chú</th>
                                    <th>Xưởng sản xuất</th>
                                    <th style="width: 160px;">Thời gian dự kiến</th>
                                    <th class="text-end">Tổng sản xuất</th>
                                    <th class="text-end">Đã giao</th>
                                    <th class="text-end">Còn lại</th>
                                    <th class="text-center" style="width: 140px;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($approvedPlans as $p): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($p['maKeHoach']) ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($p['ghiChu'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong']) ?></td>
                                        <td>
                                            <?= !empty($p['ngayBatDau']) ? date('d/m/Y', strtotime($p['ngayBatDau'])) : '' ?>
                                            <br><small class="text-muted">đến <?= !empty($p['ngayHoanThanh']) ? date('d/m/Y', strtotime($p['ngayHoanThanh'])) : '' ?></small>
                                        </td>
                                        <td class="text-end"><?= formatSo($p['tongSanXuat']) ?></td>
                                        <td class="text-end text-muted"><?= formatSo($p['tongDaGiao']) ?></td>
                                        <td class="text-end fw-bold text-primary"><?= formatSo($p['tongConLai']) ?></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" onclick="onPlanSelectChange('<?= htmlspecialchars($p['maKeHoach']) ?>')">
                                                <i class="bi bi-check-circle me-1"></i> Chọn kế hoạch
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BƯỚC 2: CHỌN XƯỞNG & PHÂN BỔ SỐ LƯỢNG -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep2" style="<?= ($step ?? 1) !== 2 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom" style="background-color: #f8fafc;">
                <i class="bi bi-gear-wide-connected me-1 text-primary"></i> Bước 2: Chọn Xưởng sản xuất & Phân bổ số lượng
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Xưởng sản xuất nhận lệnh <span class="text-danger">*</span></label>
                        <select name="maXuong" id="xuongSelect" class="form-select form-select-sm" required>
                            <option value="">-- Chọn xưởng sản xuất --</option>
                            <?php foreach (($xuongList ?? []) as $x): ?>
                                <?php
                                    $maXuong = (string)($x['maXuong'] ?? '');
                                    $tenXuong = (string)($x['tenXuong'] ?? '');
                                    $tenKhoNVL = (string)($x['tenKhoNVL'] ?? '');
                                    $selectedXuong = (string)($formData['maXuong'] ?? '');
                                ?>
                                <option
                                    value="<?= htmlspecialchars($maXuong, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $selectedXuong === $maXuong && $maXuong !== '' ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($tenXuong, ENT_QUOTES, 'UTF-8') ?>
                                    (Kho NVL phụ trách: <?= htmlspecialchars($tenKhoNVL, ENT_QUOTES, 'UTF-8') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-block mt-1">Có thể chia 1 kế hoạch cho nhiều xưởng khác nhau.</small>
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ngày bắt đầu sản xuất <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            name="ngayBatDau"
                            class="form-control form-control-sm"
                            value="<?= htmlspecialchars((string)($formData['ngayBatDau'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ngày hoàn thành dự kiến <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            name="ngayHoanThanh"
                            class="form-control form-control-sm"
                            value="<?= htmlspecialchars((string)($formData['ngayHoanThanh'] ?? date('Y-m-d', strtotime('+3 days'))), ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú lệnh sản xuất</label>
                    <input
                        type="text"
                        name="ghiChu"
                        class="form-control form-control-sm"
                        placeholder="Ghi chú thêm về quy cách đóng gói, ca kíp sản xuất..."
                        value="<?= htmlspecialchars((string)($formData['ghiChu'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <h6 class="fw-bold text-dark small mb-1"><i class="bi bi-input-cursor-text me-1"></i> Nhập số lượng giao cho xưởng đợt này:</h6>
                <p class="text-muted small mb-3">Nhập số lượng lớn hơn 0 và không vượt quá số lượng còn lại của kế hoạch.</p>

                <?php if ($hasPlanItems): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 120px;">Mã SKU</th>
                                    <th>Tên thành phẩm</th>
                                    <th class="text-center" style="width: 80px;">ĐVT</th>
                                    <th class="text-end">Kế hoạch</th>
                                    <th class="text-end">Đã giao</th>
                                    <th class="text-end">Còn lại tối đa</th>
                                    <th class="text-end" style="width: 160px;">Số lượng giao đợt này</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($planDetail['items'] as $item): ?>
                                    <?php
                                        $sku = (string)($item['maSKU'] ?? '');
                                        $tenHang = (string)($item['tenHang'] ?? '');
                                        $donViTinh = (string)($item['donViTinh'] ?? '');
                                        $remain = max(0, (float)($item['soLuongConLai'] ?? 0));
                                        $soLuongKeHoach = (float)($item['soLuongSanXuat'] ?? 0);
                                        $soLuongDaGiao = (float)($item['soLuongDaGiaoLenh'] ?? 0);

                                        $currentVal = '';
                                        if (!empty($formData['items']) && is_array($formData['items'])) {
                                            foreach ($formData['items'] as $fItem) {
                                                if (is_array($fItem) && (string)($fItem['maSKU'] ?? '') === $sku) {
                                                    $currentVal = $fItem['soLuongGiao'] ?? '';
                                                    break;
                                                }
                                            }
                                        }
                                        if ($currentVal === '' && isset($formData['items'][$sku]) && !is_array($formData['items'][$sku])) {
                                            $currentVal = $formData['items'][$sku];
                                        }
                                        if ($currentVal === '' && $remain > 0) {
                                            $currentVal = $remain;
                                        }
                                    ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($sku, ENT_QUOTES, 'UTF-8') ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($tenHang, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center"><?= htmlspecialchars($donViTinh, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end"><?= formatSo($soLuongKeHoach) ?></td>
                                        <td class="text-end text-muted"><?= formatSo($soLuongDaGiao) ?></td>
                                        <td class="text-end fw-bold <?= $remain > 0 ? 'text-primary' : 'text-danger' ?>">
                                            <?= formatSo($remain) ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($remain > 0): ?>
                                                <input
                                                    type="number"
                                                    name="items[<?= htmlspecialchars($sku, ENT_QUOTES, 'UTF-8') ?>]"
                                                    class="form-control form-control-sm text-end fw-bold d-inline-block qty-input"
                                                    min="0"
                                                    max="<?= $remain ?>"
                                                    step="1"
                                                    value="<?= htmlspecialchars((string)$currentVal, ENT_QUOTES, 'UTF-8') ?>"
                                                    placeholder="0"
                                                    data-max="<?= $remain ?>"
                                                    style="width: 120px;"
                                                >
                                            <?php else: ?>
                                                <input
                                                    type="text"
                                                    class="form-control form-control-sm text-end bg-light d-inline-block"
                                                    value="0"
                                                    style="width: 120px;"
                                                    readonly
                                                >
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(1)">
                            <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 1
                        </button>
                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="submitCheckBOM()">
                            <i class="bi bi-calculator me-1"></i> Xác định nhu cầu nguyên liệu (BOM) <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning py-2 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Chưa chọn Kế hoạch sản xuất!</strong> Vui lòng quay lại Bước 1 để chọn một kế hoạch sản xuất.
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(1)">
                            <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 1: Xem danh sách kế hoạch
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BƯỚC 3: ĐỐI CHIẾU NHU CẦU NGUYÊN VẬT LIỆU (BOM) -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep3" style="<?= $step !== 3 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom" style="background-color: #f8fafc;">
                <i class="bi bi-diagram-3 me-1 text-primary"></i> Bước 3: Nhu cầu Nguyên vật liệu theo BOM & Đối chiếu tồn khả dụng
            </div>
            <div class="card-body p-4">
                <?php if ($bomResult): ?>
                    <?php if ($bomResult['canIssue']): ?>
                        <div class="alert alert-success d-flex align-items-center mb-4 py-2 small">
                            <i class="bi bi-check-circle-fill fs-4 me-2 text-success"></i>
                            <div>
                                <strong class="d-block">Tồn kho khả dụng ĐỦ để cấp phát lệnh sản xuất!</strong>
                                <span>Tất cả các nguyên vật liệu theo định mức BOM đều đáp ứng đủ. Khi phát lệnh, hệ thống sẽ thực hiện giữ chỗ (BR-06).</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger d-flex align-items-center mb-4 py-2 small">
                            <i class="bi bi-exclamation-triangle-fill fs-4 me-2 text-danger"></i>
                            <div>
                                <strong class="d-block"><?= htmlspecialchars(!empty($bomResult['canhBaoThieu']) ? $bomResult['canhBaoThieu'] : \App\Config\Messages::LSX_EXC_9_1_INSUFFICIENT) ?></strong>
                                <span>Một số nguyên vật liệu bị thiếu so với nhu cầu BOM. Bạn có thể <b>Lưu bản nháp</b> để chờ mua NVL bổ sung hoặc điều chỉnh giảm số lượng sản xuất.</span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 120px;">Mã NVL</th>
                                    <th>Tên nguyên vật liệu</th>
                                    <th class="text-center" style="width: 80px;">ĐVT</th>
                                    <th class="text-end">Nhu cầu BOM</th>
                                    <th class="text-end">Tồn khả dụng</th>
                                    <th class="text-end">Chênh lệch</th>
                                    <th class="text-center" style="width: 140px;">Đánh giá</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bomResult['nvlNeeds'] as $nvl): ?>
                                    <?php 
                                        $isSufficient = $nvl['tonKhaDung'] >= $nvl['soLuongCan'];
                                        $diff = $nvl['tonKhaDung'] - $nvl['soLuongCan'];
                                    ?>
                                    <tr class="<?= !$isSufficient ? 'table-danger' : '' ?>">
                                        <td><code><?= htmlspecialchars($nvl['maSKU']) ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($nvl['tenHang']) ?></td>
                                        <td class="text-center"><?= htmlspecialchars($nvl['donViTinh']) ?></td>
                                        <td class="text-end fw-bold"><?= formatSo($nvl['soLuongCan']) ?></td>
                                        <td class="text-end"><?= formatSo($nvl['tonKhaDung']) ?></td>
                                        <td class="text-end fw-bold <?= $diff >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= ($diff >= 0 ? '+' : '') . formatSo($diff) ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($isSufficient): ?>
                                                <span class="badge bg-success"><i class="bi bi-check me-1"></i>ĐỦ TỒN</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger"><i class="bi bi-x me-1"></i>THIẾU <?= formatSo(abs($diff)) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(2)">
                            <i class="bi bi-arrow-left me-1"></i> Điều chỉnh số lượng
                        </button>
                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="goToStep(4)">
                            Tiếp tục: Xác nhận phát lệnh <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info py-2 small mb-0">Vui lòng nhập số lượng ở Bước 2 và bấm "Xác định nhu cầu nguyên liệu".</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BƯỚC 4: SƠ ĐỒ LUỒNG & XÁC NHẬN PHÁT LỆNH -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep4" style="<?= $step !== 4 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom" style="background-color: #f8fafc;">
                <i class="bi bi-check2-circle me-1 text-primary"></i> Bước 4: Sơ đồ luồng & Xác nhận phát lệnh sản xuất
            </div>
            <div class="card-body p-4">
                <div class="p-3 bg-light rounded border mb-4">
                    <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-diagram-2 me-1"></i> Sơ đồ điều phối luồng sản xuất:</h6>
                    <div class="d-flex flex-wrap align-items-center justify-content-around text-center py-2">
                        <div class="p-2">
                            <div class="badge bg-secondary p-2 mb-1"><i class="bi bi-journal-text fs-5 d-block"></i> KẾ HOẠCH</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($selectedPlanId) ?></div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-primary p-2 mb-1"><i class="bi bi-building-gear fs-5 d-block"></i> XƯỞNG SẢN XUẤT</div>
                            <div class="fw-bold text-dark" id="confirmXuongText">-</div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-success p-2 mb-1"><i class="bi bi-box-seam fs-5 d-block"></i> KHO NVL GIỮ CHỖ</div>
                            <div class="fw-bold text-dark" id="confirmKhoNVLText">-</div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning py-2 small mb-4">
                    <strong class="d-block mb-1"><i class="bi bi-shield-exclamation me-1"></i> Quy tắc nghiệp vụ BR-06 (Giữ chỗ NVL):</strong>
                    <ul class="mb-0 ps-3">
                        <li>Khi bấm <strong>"Phát lệnh sản xuất"</strong>, lệnh sẽ chuyển sang trạng thái <code>DA_PHAT</code>. Số lượng tồn kho khả dụng của các NVL tương ứng sẽ bị <strong>trừ ngay lập tức</strong> để tránh cấp trùng cho xưởng khác.</li>
                        <li>Nếu bấm <strong>"Lưu bản nháp"</strong>, lệnh sẽ ở trạng thái <code>CHO_PHAT</code>, kế hoạch chưa bị trừ số lượng và chưa giữ chỗ NVL.</li>
                    </ul>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(3)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 3
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="submitDraft()">
                            <i class="bi bi-save me-1"></i> Lưu bản nháp (CHO_PHAT)
                        </button>
                        <?php if (!empty($bomResult) && $bomResult['canIssue']): ?>
                            <button type="button" class="btn btn-success btn-sm px-3" onclick="submitIssue()">
                                <i class="bi bi-send-check me-1"></i> Phát lệnh sản xuất (DA_PHAT)
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary btn-sm px-3" disabled title="Tồn kho khả dụng không đủ nguyên vật liệu">
                                <i class="bi bi-slash-circle me-1"></i> Không thể phát lệnh (Thiếu NVL)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOTTOM TOOLBAR -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=lenh-san-xuat/index" class="btn btn-outline-secondary btn-sm" onclick="return confirmCancel(event)">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ (Esc)
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="submitDraft()">
                        <i class="bi bi-save me-1"></i> Lưu bản nháp
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="submitCheckBOM()">
                        <i class="bi bi-calculator me-1"></i> Tính nhu cầu NVL (BOM)
                    </button>
                    <?php if (!empty($bomResult) && $bomResult['canIssue']): ?>
                        <button type="button" class="btn btn-success btn-sm px-3" onclick="submitIssue()">
                            <i class="bi bi-check2-circle me-1"></i> Phát lệnh sản xuất (Ctrl+S)
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-success btn-sm px-3" onclick="submitIssue()" <?= empty($bomResult) ? '' : 'disabled' ?>>
                            <i class="bi bi-check2-circle me-1"></i> Phát lệnh sản xuất (Ctrl+S)
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function onPlanSelectChange(planId) {
    if (planId) {
        var url = '?route=lenh-san-xuat/create&plan_id=' + encodeURIComponent(planId);
        var xuong = document.getElementById('xuongSelect') ? document.getElementById('xuongSelect').value : '';
        var ghiChu = document.querySelector('input[name="ghiChu"]') ? document.querySelector('input[name="ghiChu"]').value : '';
        var ngayBatDau = document.querySelector('input[name="ngayBatDau"]') ? document.querySelector('input[name="ngayBatDau"]').value : '';
        var ngayHoanThanh = document.querySelector('input[name="ngayHoanThanh"]') ? document.querySelector('input[name="ngayHoanThanh"]').value : '';
        if (xuong) url += '&maXuong=' + encodeURIComponent(xuong);
        if (ghiChu) url += '&ghiChu=' + encodeURIComponent(ghiChu);
        if (ngayBatDau) url += '&ngayBatDau=' + encodeURIComponent(ngayBatDau);
        if (ngayHoanThanh) url += '&ngayHoanThanh=' + encodeURIComponent(ngayHoanThanh);
        window.location.href = url;
    }
}

function goToStep(stepNumber) {
    var form = document.getElementById('orderForm');

    // Chỉ cho phép phân bổ số lượng khi kế hoạch đã được chọn
    // và chi tiết thành phẩm đã được tải từ máy chủ.
    if (stepNumber >= 2 && form && form.dataset.planReady !== '1') {
        alert('Vui lòng chọn kế hoạch sản xuất ở Bước 1 và chờ tải danh sách thành phẩm trước.');
        var planPanel = document.getElementById('panelStep1');
        if (planPanel) {
            document.querySelectorAll('.wizard-step-panel').forEach(function(el) {
                el.style.display = 'none';
            });
            planPanel.style.display = 'block';
        }
        return;
    }

    var hasPlan = <?= !empty($planDetail) ? 'true' : 'false' ?>;
    if (stepNumber >= 3 && !hasPlan) {
        alert('Vui lòng chọn Kế hoạch sản xuất ở Bước 1 và nhập số lượng ở Bước 2 trước khi tiếp tục.');
        goToStep(1);
        return;
    }

    document.querySelectorAll('.wizard-step-panel').forEach(function(el) {
        el.style.display = 'none';
    });
    var targetPanel = document.getElementById('panelStep' + stepNumber);
    if (targetPanel) {
        targetPanel.style.display = 'block';
    }

    // Cập nhật stepper header
    var stepCards = document.querySelectorAll('.step-card');
    stepCards.forEach(function(card, idx) {
        card.classList.remove('active');
        var circle = card.querySelector('.step-circle');
        if (idx + 1 === stepNumber) {
            card.classList.add('active');
            if (circle) {
                circle.classList.remove('bg-light', 'text-muted', 'border');
                circle.classList.add('bg-primary', 'text-white');
            }
        }
    });

    if (stepNumber === 4) {
        updateStep4Info();
    }
}

function updateStep4Info() {
    var xuongSelect = document.getElementById('xuongSelect');
    if (xuongSelect && xuongSelect.selectedIndex >= 0) {
        var opt = xuongSelect.options[xuongSelect.selectedIndex];
        document.getElementById('confirmXuongText').innerText = opt.text.split('(')[0].trim();
        var khoMatch = opt.text.match(/Kho NVL phụ trách:\s*([^)]+)/);
        document.getElementById('confirmKhoNVLText').innerText = khoMatch ? khoMatch[1] : 'Kho NVL';
    }
}

function submitCheckBOM() {
    document.getElementById('formActionInput').value = 'check_bom';
    document.getElementById('orderForm').submit();
}

function submitDraft() {
    if (confirm('Lưu bản nháp lệnh sản xuất? Kế hoạch chưa bị trừ số lượng và chưa giữ chỗ NVL.')) {
        document.getElementById('formActionInput').value = 'save_draft';
        document.getElementById('orderForm').submit();
    }
}

function submitIssue() {
    if (confirm('Xác nhận phát lệnh sản xuất chính thức? Hệ thống sẽ trừ tồn kho khả dụng để giữ chỗ NVL (BR-06).')) {
        document.getElementById('formActionInput').value = 'issue';
        document.getElementById('orderForm').submit();
    }
}

function confirmCancel(e) {
    if (!confirm('<?= \App\Config\Messages::LSX_CONFIRM_CANCEL ?>')) {
        e.preventDefault();
        return false;
    }
    return true;
}

// Phím tắt bàn phím
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        submitIssue();
    }
    if (e.key === 'Escape') {
        if (confirm('<?= \App\Config\Messages::LSX_CONFIRM_CANCEL ?>')) {
            window.location.href = '?route=lenh-san-xuat/index';
        }
    }
});
</script>
