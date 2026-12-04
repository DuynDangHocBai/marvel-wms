<?php
/**
 * View: Tạo lệnh sản xuất bánh kẹo theo BOM (Chuẩn KiotViet ERP - Wizard 4 bước)
 * Quy tắc: Gom nhóm sản lượng cùng SKU từ nhiều KHSX -> 1 Xưởng chuyên trách = 1 Thành phẩm (1-1).
 *
 * @var array $approvedPlans Danh sách kế hoạch sản xuất đã duyệt
 * @var array $xuongList Danh sách xưởng sản xuất
 * @var array $khoNVLList Danh sách kho nguyên vật liệu
 * @var array $selectedPlanIds Danh sách mã kế hoạch đang chọn
 * @var string $selectedPlanId Mã kế hoạch chính
 * @var array $selectedPlans Thông tin các KHSX đã chọn
 * @var array $groupedItems Danh sách thành phẩm đã gom nhóm GROUP BY maSKU
 * @var string $targetSku Mã thành phẩm đang chọn phát lệnh
 * @var array|null $dedicatedWorkshop Xưởng chuyên trách 1-1
 * @var array $formData Dữ liệu form nhập liệu
 * @var array|null $bomResult Kết quả tính toán BOM và tồn kho khả dụng
 * @var int $currentStep Bước hiện tại (1, 2, 3, 4)
 */
use App\Core\Csrf;

$step = $currentStep ?? 1;
$selectedPlanIds = $selectedPlanIds ?? [];
$groupedItems = $groupedItems ?? [];
$selectedPlans = $selectedPlans ?? [];
$khoNVLList = $khoNVLList ?? [];
$targetSku = $targetSku ?? '';
$hasPlanItems = !empty($groupedItems) && is_array($groupedItems);

if (!empty($bomResult)) {
    $step = 3;
} elseif ($step > 1 && !$hasPlanItems) {
    $step = 1;
}

// Tìm item mục tiêu đang chọn để hiển thị xưởng chuyên trách
$activeGroupItem = null;
foreach ($groupedItems as $gi) {
    if ($gi['maSKU'] === $targetSku) {
        $activeGroupItem = $gi;
        break;
    }
}
if (!$activeGroupItem && !empty($groupedItems)) {
    $activeGroupItem = $groupedItems[0];
    $targetSku = $activeGroupItem['maSKU'];
}
?>

<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item"><a href="?route=lenh-san-xuat/index" class="text-decoration-none">Lệnh sản xuất</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tạo lệnh sản xuất mới</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Tạo lệnh sản xuất mới</h4>
            <small class="text-muted">Chọn kế hoạch sản xuất, nhập số lượng và kiểm tra nhu cầu nguyên vật liệu theo định mức BOM</small>
        </div>
    </div>

    <!-- THANH TIẾN TRÌNH (STEPPER / WIZARD) -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-3 px-4">
            <div class="d-flex justify-content-between align-items-center position-relative">
                <div class="position-absolute w-100 top-50 start-0 translate-middle-y" style="height: 2px; background-color: #e2e8f0; z-index: 1;"></div>

                <!-- Bước 1 -->
                <div class="position-relative d-flex align-items-center bg-white px-2 step-card <?= $step === 1 ? 'active' : ($step > 1 ? 'completed' : '') ?>"
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(1)">
                    <div class="rounded-circle <?= $step >= 1 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle"
                         style="width: 32px; height: 32px; min-width: 32px;">
                        <?= $step > 1 ? '<i class="bi bi-check-lg"></i>' : '1' ?>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 1: Chọn kế hoạch</div>
                        <div class="text-muted" style="font-size: 11px;">Chọn kế hoạch sản xuất</div>
                    </div>
                </div>

                <!-- Bước 2 -->
                <div class="position-relative d-flex align-items-center bg-white px-2 step-card <?= $step === 2 ? 'active' : ($step > 2 ? 'completed' : '') ?>"
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(2)">
                    <div class="rounded-circle <?= $step >= 2 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle"
                         style="width: 32px; height: 32px; min-width: 32px;">
                        <?= $step > 2 ? '<i class="bi bi-check-lg"></i>' : '2' ?>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 2: Chọn sản phẩm</div>
                        <div class="text-muted" style="font-size: 11px;">Chọn sản phẩm & số lượng</div>
                    </div>
                </div>

                <!-- Bước 3 -->
                <div class="position-relative d-flex align-items-center bg-white px-2 step-card <?= $step === 3 ? 'active' : ($step > 3 ? 'completed' : '') ?>"
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(3)">
                    <div class="rounded-circle <?= $step >= 3 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle"
                         style="width: 32px; height: 32px; min-width: 32px;">
                        <?= $step > 3 ? '<i class="bi bi-check-lg"></i>' : '3' ?>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 3: Kiểm tra vật tư</div>
                        <div class="text-muted" style="font-size: 11px;">Kiểm tra nguyên vật liệu</div>
                    </div>
                </div>

                <!-- Bước 4 -->
                <div class="position-relative d-flex align-items-center bg-white px-2 step-card <?= $step === 4 ? 'active' : '' ?>"
                     style="z-index: 2; cursor: pointer;" onclick="goToStep(4)">
                    <div class="rounded-circle <?= $step >= 4 ? 'bg-primary text-white' : 'bg-light text-muted border' ?> d-flex align-items-center justify-content-center fw-bold shadow-sm me-2 step-circle"
                         style="width: 32px; height: 32px; min-width: 32px;">
                        4
                    </div>
                    <div>
                        <div class="fw-bold small text-dark step-title">Bước 4: Phát lệnh</div>
                        <div class="text-muted" style="font-size: 11px;">Xác nhận phát lệnh</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="orderForm" method="POST" action="?route=lenh-san-xuat/create" data-plan-ready="<?= $hasPlanItems ? '1' : '0' ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_action" id="formActionInput" value="check_bom">
        <input type="hidden" name="maKeHoach" value="<?= htmlspecialchars($selectedPlanId, ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($selectedPlanIds as $pid): ?>
            <input type="hidden" name="maKeHoachList[]" value="<?= htmlspecialchars($pid, ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>

        <!-- BƯỚC 1: CHỌN MỘT HOẶC NHIỀU KẾ HOẠCH SẢN XUẤT -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep1" style="<?= $step !== 1 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom" style="background-color: #f8fafc;">
                <span><i class="bi bi-calendar-check me-1 text-primary"></i> Bước 1: Chọn Kế hoạch sản xuất đã phê duyệt</span>
            </div>
            <div class="card-body p-4">
                <p class="text-muted mb-3 small">
                    Chọn một hoặc nhiều kế hoạch sản xuất đã duyệt để lập lệnh sản xuất.
                </p>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th class="text-center" style="width: 45px;">
                                    <input type="checkbox" class="form-check-input" id="checkAllPlans" onchange="toggleAllPlanChecks(this.checked)">
                                </th>
                                <th style="width: 130px;">Mã KHSX</th>
                                <th>Kế hoạch / Ghi chú</th>
                                <th>Thời gian dự kiến</th>
                                <th class="text-end">Tổng SX</th>
                                <th class="text-end">Đã giao</th>
                                <th class="text-end">Còn lại</th>
                                <th class="text-center" style="width: 130px;">Chọn nhanh</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($approvedPlans)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Không có kế hoạch sản xuất đã duyệt nào còn sản lượng chờ giao lệnh.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($approvedPlans as $p): ?>
                                    <?php $isChecked = in_array($p['maKeHoach'], $selectedPlanIds, true); ?>
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input plan-checkbox"
                                                   value="<?= htmlspecialchars($p['maKeHoach'], ENT_QUOTES, 'UTF-8') ?>"
                                                   <?= $isChecked ? 'checked' : '' ?>>
                                        </td>
                                        <td><code><?= htmlspecialchars($p['maKeHoach'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($p['ghiChu'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= !empty($p['ngayBatDau']) ? date('d/m/Y', strtotime($p['ngayBatDau'])) : '' ?>
                                            &rarr;
                                            <strong class="text-primary"><?= !empty($p['ngayHoanThanh']) ? date('d/m/Y', strtotime($p['ngayHoanThanh'])) : '' ?></strong>
                                        </td>
                                        <td class="text-end"><?= formatSo($p['tongSanXuat']) ?></td>
                                        <td class="text-end text-muted"><?= formatSo($p['tongDaGiao']) ?></td>
                                        <td class="text-end fw-bold text-primary"><?= formatSo($p['tongConLai']) ?></td>
                                        <td class="text-center">
                                            <a href="?route=lenh-san-xuat/create&plan_id=<?= urlencode($p['maKeHoach']) ?>" class="btn btn-sm btn-outline-primary py-1 px-2">
                                                Chọn riêng
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-muted" id="selectedPlanCountText">
                        Đang chọn <strong><?= count($selectedPlanIds) ?></strong> kế hoạch sản xuất
                    </span>
                    <button type="button" class="btn btn-primary btn-sm px-3" onclick="loadSelectedPlans()">
                        Tiếp tục <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- BƯỚC 2: CHỌN SẢN PHẨM & SỐ LƯỢNG GIAO XƯỞNG -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep2" style="<?= ($step ?? 1) !== 2 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom d-flex justify-content-between align-items-center" style="background-color: #f8fafc;">
                <span><i class="bi bi-gear-wide-connected me-1 text-primary"></i> Bước 2: Chọn sản phẩm & Số lượng giao xưởng</span>
                <span class="badge bg-info text-dark">Đang chọn <?= count($selectedPlanIds) ?> kế hoạch: <?= htmlspecialchars(implode(', ', $selectedPlanIds)) ?></span>
            </div>
            <div class="card-body p-4">
                <?php if ($hasPlanItems): ?>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">Xưởng sản xuất <span class="text-danger">*</span></label>
                            <input type="hidden" name="maXuong" id="xuongHiddenInput" value="<?= htmlspecialchars($activeGroupItem['maXuong'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-control form-control-sm bg-light fw-semibold d-flex align-items-center gap-2" id="xuongLockedDisplay">
                                <i class="bi bi-lock-fill text-primary"></i>
                                <span>
                                    <?php if (!empty($activeGroupItem['maXuong'])): ?>
                                        <?= htmlspecialchars($activeGroupItem['maXuong'] . ' - ' . $activeGroupItem['tenXuong'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        <span class="text-danger">Chưa cấu hình xưởng chuyên trách</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <small class="text-muted d-block mt-1">Tự động gán theo mặt hàng thành phẩm.</small>
                        </div>

                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">Kho NVL đối soát xuất cấp</label>
                            <select name="maKhoNVL" id="khoNVLSelect" class="form-select form-select-sm">
                                <option value="">-- Tất cả kho NVL đạt chuẩn --</option>
                                <?php foreach ($khoNVLList as $k): ?>
                                    <option value="<?= htmlspecialchars($k['maKho'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= ($formData['maKhoNVL'] ?? '') === $k['maKho'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['maKho'] . ' - ' . $k['tenKho'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">Ngày bắt đầu SX <span class="text-danger">*</span></label>
                            <input type="date" name="ngayBatDau" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars((string)($formData['ngayBatDau'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">Ngày hoàn thành dự kiến <span class="text-danger">*</span></label>
                            <input type="date" name="ngayHoanThanh" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars((string)($formData['ngayHoanThanh'] ?? date('Y-m-d', strtotime('+3 days'))), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú lệnh sản xuất</label>
                        <input type="text" name="ghiChu" class="form-control form-control-sm"
                               placeholder="Ghi chú thêm về đợt gom lệnh, ca kíp sản xuất..."
                               value="<?= htmlspecialchars((string)($formData['ghiChu'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <h6 class="fw-bold text-dark small mb-1"><i class="bi bi-boxes me-1"></i> Danh sách thành phẩm đã gom nhóm từ các KHSX:</h6>
                    <p class="text-muted small mb-3">Chọn <strong>1 mặt hàng thành phẩm</strong> cần phát lệnh đợt này và nhập sản lượng giao (<code>0 &lt; SL &le; Tổng còn lại</code>).</p>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th class="text-center" style="width: 55px;">Chọn</th>
                                    <th style="width: 110px;">Mã SKU</th>
                                    <th>Tên thành phẩm & Chi tiết KHSX gom</th>
                                    <th>Xưởng sản xuất</th>
                                    <th class="text-end">Tổng KH</th>
                                    <th class="text-end">Đã giao</th>
                                    <th class="text-end">Còn lại tối đa</th>
                                    <th class="text-end" style="width: 160px;">SL giao đợt này</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($groupedItems as $item): ?>
                                    <?php
                                        $sku = (string)$item['maSKU'];
                                        $remain = max(0, (float)$item['tongConLai']);
                                        $isSelectedSku = ($targetSku === $sku);
                                        $currentVal = '';
                                        if (!empty($formData['items']) && is_array($formData['items'])) {
                                            foreach ($formData['items'] as $fItem) {
                                                if (is_array($fItem) && ($fItem['maSKU'] ?? '') === $sku) {
                                                    $currentVal = $fItem['soLuongGiao'] ?? '';
                                                    break;
                                                }
                                            }
                                        }
                                        if ($currentVal === '' && $remain > 0) {
                                            $currentVal = $remain;
                                        }
                                    ?>
                                    <tr class="<?= $isSelectedSku ? 'table-primary' : '' ?>">
                                        <td class="text-center">
                                            <input type="radio"
                                                   name="targetSku"
                                                   value="<?= htmlspecialchars($sku, ENT_QUOTES, 'UTF-8') ?>"
                                                   class="form-check-input target-sku-radio"
                                                   data-xuong-code="<?= htmlspecialchars($item['maXuong'], ENT_QUOTES, 'UTF-8') ?>"
                                                   data-xuong-name="<?= htmlspecialchars($item['tenXuong'], ENT_QUOTES, 'UTF-8') ?>"
                                                   data-kho-nvl="<?= htmlspecialchars($item['tenKhoNVL'] ?: 'Tất cả kho NVL', ENT_QUOTES, 'UTF-8') ?>"
                                                   <?= $isSelectedSku ? 'checked' : '' ?>
                                                   onchange="onTargetSkuChange(this)">
                                        </td>
                                        <td><code><?= htmlspecialchars($sku, ENT_QUOTES, 'UTF-8') ?></code></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($item['tenHang'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($item['donViTinh'], ENT_QUOTES, 'UTF-8') ?>)</div>
                                            <div class="small text-muted mt-1">
                                                <?php foreach ($item['sources'] as $src): ?>
                                                    <span class="badge bg-light text-dark border me-1">
                                                        <?= htmlspecialchars($src['maKeHoach']) ?>: còn <?= formatSo($src['soLuongConLai']) ?> (Hạn <?= date('d/m', strtotime($src['ngayHoanThanh'])) ?>)
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($item['maXuong'])): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                    <i class="bi bi-lock-fill me-1"></i><?= htmlspecialchars($item['maXuong'] . ' - ' . $item['tenXuong'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Chưa gán xưởng 1-1</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end"><?= formatSo($item['tongSanXuat']) ?></td>
                                        <td class="text-end text-muted"><?= formatSo($item['tongDaGiao']) ?></td>
                                        <td class="text-end fw-bold <?= $remain > 0 ? 'text-primary' : 'text-danger' ?>"><?= formatSo($remain) ?></td>
                                        <td class="text-end">
                                            <?php if ($remain > 0): ?>
                                                <input type="number"
                                                       name="items[<?= htmlspecialchars($sku, ENT_QUOTES, 'UTF-8') ?>]"
                                                       class="form-control form-control-sm text-end fw-bold d-inline-block qty-input"
                                                       min="0"
                                                       max="<?= formatInputNumber($remain, $item['donViTinh'] ?? '') ?>"
                                                       step="<?= getInputStep($item['donViTinh'] ?? '') ?>"
                                                       value="<?= htmlspecialchars(formatInputNumber($currentVal, $item['donViTinh'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                       data-sku="<?= htmlspecialchars($sku, ENT_QUOTES, 'UTF-8') ?>"
                                                       style="width: 120px;"
                                                       <?= $isSelectedSku ? '' : 'disabled' ?>>
                                            <?php else: ?>
                                                <input type="text" class="form-control form-control-sm text-end bg-light d-inline-block" value="0" style="width: 120px;" readonly>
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
                            <i class="bi bi-calculator me-1"></i> Xác định nhu cầu nguyên liệu
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning py-2 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Chưa chọn Kế hoạch sản xuất!</strong> Vui lòng quay lại Bước 1 để chọn ít nhất một kế hoạch sản xuất.
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(1)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 1
                    </button>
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
                            <i class="bi bi-check-circle-fill fs-5 me-2 text-success"></i>
                            <strong>Đủ nguyên vật liệu để phát lệnh sản xuất.</strong>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger d-flex align-items-center mb-4 py-2 small">
                            <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger"></i>
                            <strong>Không đủ nguyên vật liệu tồn kho. Vui lòng lưu bản nháp hoặc giảm số lượng.</strong>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 120px;">Mã NVL</th>
                                    <th>Tên nguyên vật liệu</th>
                                    <th class="text-center" style="width: 80px;">ĐVT</th>
                                    <th class="text-end">Cần cấp (BOM)</th>
                                    <th class="text-end">Tồn khả dụng</th>
                                    <th class="text-end">Còn thiếu</th>
                                    <th class="text-center" style="width: 140px;">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bomResult['nvlNeeds'] as $nvl): ?>
                                    <?php
                                        $isSufficient = $nvl['trangThai'] === 'DU';
                                        $thieu = (float)($nvl['soLuongThieu'] ?? 0);
                                    ?>
                                    <tr class="<?= !$isSufficient ? 'table-danger' : '' ?>">
                                        <td><code><?= htmlspecialchars($nvl['maSKU']) ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($nvl['tenHang']) ?></td>
                                        <td class="text-center"><?= htmlspecialchars($nvl['donViTinh']) ?></td>
                                        <td class="text-end fw-bold"><?= formatSo($nvl['soLuongCanCap']) ?></td>
                                        <td class="text-end"><?= formatSo($nvl['tonKhaDung']) ?></td>
                                        <td class="text-end fw-bold <?= $thieu > 0 ? 'text-danger' : 'text-success' ?>">
                                            <?= formatSo($thieu) ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($isSufficient): ?>
                                                <span class="badge bg-success"><i class="bi bi-check me-1"></i>ĐỦ TỒN</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger"><i class="bi bi-x me-1"></i>THIẾU <?= formatSo($thieu) ?></span>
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
                        <?php $canContinueStep4 = !empty($bomResult['canIssue']); ?>
                        <button type="button"
                                class="btn btn-primary btn-sm px-3"
                                onclick="goToStep(4)"
                                <?= $canContinueStep4 ? '' : 'disabled' ?>
                                style="<?= $canContinueStep4 ? '' : 'opacity: 0.5; cursor: not-allowed;' ?>"
                                title="<?= $canContinueStep4 ? '' : 'Không thể tiếp tục do thiếu nguyên vật liệu' ?>">
                            Tiếp tục <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info py-2 small mb-0">Vui lòng nhập số lượng ở Bước 2 và bấm "Xác định nhu cầu nguyên liệu".</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BƯỚC 4: XÁC NHẬN & PHÁT LỆNH -->
        <div class="card shadow-sm border-0 mt-4 wizard-step-panel" id="panelStep4" style="<?= $step !== 4 ? 'display: none;' : '' ?>">
            <div class="card-header py-2 px-3 fw-bold text-dark border-bottom" style="background-color: #f8fafc;">
                <i class="bi bi-check2-circle me-1 text-primary"></i> Bước 4: Xác nhận phát lệnh sản xuất
            </div>
            <div class="card-body p-4">
                <div class="p-3 bg-light rounded border mb-4">
                    <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-diagram-2 me-1"></i> Sơ đồ điều phối sản xuất:</h6>
                    <div class="d-flex flex-wrap align-items-center justify-content-around text-center py-2">
                        <div class="p-2">
                            <div class="badge bg-secondary p-2 mb-1"><i class="bi bi-journal-text fs-5 d-block"></i> KẾ HOẠCH</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars(implode(', ', $selectedPlanIds)) ?></div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-primary p-2 mb-1"><i class="bi bi-building-gear fs-5 d-block"></i> XƯỞNG SẢN XUẤT</div>
                            <div class="fw-bold text-dark" id="confirmXuongText">
                                <?= htmlspecialchars(($activeGroupItem['maXuong'] ?? '') . ' - ' . ($activeGroupItem['tenXuong'] ?? '-')) ?>
                            </div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-success p-2 mb-1"><i class="bi bi-box-seam fs-5 d-block"></i> GIỮ CHỖ VẬT TƯ</div>
                            <div class="fw-bold text-dark" id="confirmKhoNVLText">
                                <?= htmlspecialchars(($activeGroupItem['tenKhoNVL'] ?? '') ?: 'Tất cả kho nguyên vật liệu') ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php
                    $issuedQty = 0.0;
                    if (!empty($formData['items'][0]['soLuongGiao'])) {
                        $issuedQty = (float)$formData['items'][0]['soLuongGiao'];
                    } elseif (!empty($activeGroupItem['tongConLai'])) {
                        $issuedQty = (float)$activeGroupItem['tongConLai'];
                    }
                    $selectedKhoLabel = 'Tất cả kho NVL đạt chuẩn';
                    if (!empty($formData['maKhoNVL'])) {
                        foreach ($khoNVLList as $k) {
                            if ($k['maKho'] === $formData['maKhoNVL']) {
                                $selectedKhoLabel = $k['maKho'] . ' - ' . $k['tenKho'];
                                break;
                            }
                        }
                    }
                    $nvlCount = !empty($bomResult['nvlNeeds']) ? count($bomResult['nvlNeeds']) : 0;
                    $totalNvlCanCap = 0.0;
                    if (!empty($bomResult['nvlNeeds'])) {
                        foreach ($bomResult['nvlNeeds'] as $nRow) {
                            $totalNvlCanCap += (float)($nRow['soLuongCanCap'] ?? 0);
                        }
                    }
                ?>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Kế hoạch tham gia</th>
                                <th>Xưởng sản xuất</th>
                                <th>Thành phẩm</th>
                                <th class="text-end">Số lượng giao</th>
                                <th>Kho nguyên vật liệu</th>
                                <th class="text-end">Vật tư giữ chỗ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code><?= htmlspecialchars(implode(', ', $selectedPlanIds)) ?></code></td>
                                <td class="fw-semibold text-primary">
                                    <?= htmlspecialchars(($activeGroupItem['maXuong'] ?? '') . ' - ' . ($activeGroupItem['tenXuong'] ?? '-')) ?>
                                </td>
                                <td>
                                    <code><?= htmlspecialchars($activeGroupItem['maSKU'] ?? '') ?></code>
                                    - <?= htmlspecialchars($activeGroupItem['tenHang'] ?? '') ?>
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    <?= formatSo($issuedQty) ?> <?= htmlspecialchars($activeGroupItem['donViTinh'] ?? '') ?>
                                </td>
                                <td><?= htmlspecialchars($selectedKhoLabel) ?></td>
                                <td class="text-end">
                                    <span class="fw-bold text-success"><?= $nvlCount ?> loại vật tư</span>
                                    <small class="text-muted d-block">Tổng: <?= formatSo($totalNvlCanCap) ?> đơn vị</small>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-start">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(3)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 3
                    </button>
                </div>
            </div>
        </div>

        <!-- BOTTOM TOOLBAR (Cố định 3 nút, khóa mờ theo bước) -->
        <?php
            $hasBom = !empty($bomResult);
            $canIssueBom = $hasBom && !empty($bomResult['canIssue']);
            $draftEnabled = (($step === 3 && $hasBom && !$canIssueBom) || ($step === 4 && $canIssueBom));
            $issueEnabled = ($step === 4 && $canIssueBom);
        ?>
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=lenh-san-xuat/index" class="btn btn-danger btn-sm" onclick="return confirmCancel(event)">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                </a>
                <div class="d-flex gap-2">
                    <button type="button"
                            id="btnBottomDraft"
                            class="btn btn-outline-secondary btn-sm"
                            onclick="submitDraft()"
                            <?= $draftEnabled ? '' : 'disabled' ?>
                            style="<?= $draftEnabled ? '' : 'opacity: 0.5; cursor: not-allowed;' ?>">
                        <i class="bi bi-save me-1"></i> Lưu bản nháp
                    </button>
                    <button type="button"
                            id="btnBottomIssue"
                            class="btn btn-success btn-sm px-3"
                            onclick="submitIssue()"
                            <?= $issueEnabled ? '' : 'disabled' ?>
                            style="<?= $issueEnabled ? '' : 'opacity: 0.5; cursor: not-allowed;' ?>"
                            title="<?= (!$canIssueBom && $hasBom) ? 'Không thể phát lệnh do thiếu nguyên vật liệu' : '' ?>">
                        <i class="bi bi-check2-circle me-1"></i> Phát lệnh sản xuất
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleAllPlanChecks(checked) {
    document.querySelectorAll('.plan-checkbox').forEach(function(cb) {
        cb.checked = checked;
    });
    updateSelectedPlanCounter();
}

function updateSelectedPlanCounter() {
    var count = document.querySelectorAll('.plan-checkbox:checked').length;
    var el = document.getElementById('selectedPlanCountText');
    if (el) {
        el.innerHTML = 'Đang chọn <strong>' + count + '</strong> kế hoạch sản xuất';
    }
}

document.querySelectorAll('.plan-checkbox').forEach(function(cb) {
    cb.addEventListener('change', updateSelectedPlanCounter);
});

function loadSelectedPlans() {
    var checked = Array.from(document.querySelectorAll('.plan-checkbox:checked')).map(function(cb) {
        return cb.value;
    });
    if (checked.length === 0) {
        alert('Vui lòng tích chọn ít nhất một kế hoạch sản xuất đã duyệt.');
        return;
    }
    var params = checked.map(function(id) {
        return 'plan_ids[]=' + encodeURIComponent(id);
    }).join('&');
    window.location.href = '?route=lenh-san-xuat/create&' + params;
}

function onTargetSkuChange(radio) {
    var selectedSku = radio.value;
    document.querySelectorAll('.qty-input').forEach(function(inp) {
        var isTarget = inp.getAttribute('data-sku') === selectedSku;
        inp.disabled = !isTarget;
        var row = inp.closest('tr');
        if (row) {
            row.classList.toggle('table-primary', isTarget);
        }
    });

    var xuongCode = radio.getAttribute('data-xuong-code') || '';
    var xuongName = radio.getAttribute('data-xuong-name') || '';
    var khoName = radio.getAttribute('data-kho-nvl') || 'Tất cả kho NVL';

    var hidden = document.getElementById('xuongHiddenInput');
    if (hidden) hidden.value = xuongCode;

    var lockDisplay = document.getElementById('xuongLockedDisplay');
    if (lockDisplay) {
        lockDisplay.innerHTML = '<i class="bi bi-lock-fill text-primary"></i><span>' +
            (xuongCode ? (xuongCode + ' - ' + xuongName) : '<span class="text-danger">Chưa cấu hình xưởng chuyên trách</span>') +
            '</span>';
    }

    var confirmXuong = document.getElementById('confirmXuongText');
    if (confirmXuong) confirmXuong.innerText = xuongCode ? (xuongCode + ' - ' + xuongName) : '-';

    var confirmKho = document.getElementById('confirmKhoNVLText');
    if (confirmKho) confirmKho.innerText = khoName;
}

function goToStep(stepNumber) {
    var form = document.getElementById('orderForm');
    if (stepNumber >= 2 && form && form.dataset.planReady !== '1') {
        alert('Vui lòng chọn ít nhất một kế hoạch sản xuất ở Bước 1 trước.');
        stepNumber = 1;
    }

    var hasBom = <?= !empty($bomResult) ? 'true' : 'false' ?>;
    var canIssueBom = <?= (!empty($bomResult) && !empty($bomResult['canIssue'])) ? 'true' : 'false' ?>;
    if (stepNumber >= 3 && !hasBom) {
        alert('Vui lòng bấm "Xác định nhu cầu nguyên liệu" ở Bước 2 trước.');
        stepNumber = 2;
    }
    if (stepNumber === 4 && !canIssueBom) {
        alert('Không đủ nguyên vật liệu tồn kho để sang Bước 4 phát lệnh. Vui lòng lưu bản nháp hoặc điều chỉnh số lượng.');
        stepNumber = 3;
    }

    document.querySelectorAll('.wizard-step-panel').forEach(function(el) {
        el.style.display = 'none';
    });
    var targetPanel = document.getElementById('panelStep' + stepNumber);
    if (targetPanel) {
        targetPanel.style.display = 'block';
    }

    document.querySelectorAll('.step-card').forEach(function(card, idx) {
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

    updateBottomToolbarState(stepNumber);
}

function updateBottomToolbarState(stepNumber) {
    var hasBom = <?= !empty($bomResult) ? 'true' : 'false' ?>;
    var canIssueBom = <?= (!empty($bomResult) && !empty($bomResult['canIssue'])) ? 'true' : 'false' ?>;
    var btnDraft = document.getElementById('btnBottomDraft');
    var btnIssue = document.getElementById('btnBottomIssue');

    var allowDraft = ((stepNumber === 3 && hasBom && !canIssueBom) || (stepNumber === 4 && canIssueBom));
    var allowIssue = (stepNumber === 4 && canIssueBom);

    if (btnDraft) {
        btnDraft.disabled = !allowDraft;
        btnDraft.style.opacity = allowDraft ? '1' : '0.5';
        btnDraft.style.cursor = allowDraft ? 'pointer' : 'not-allowed';
    }
    if (btnIssue) {
        btnIssue.disabled = !allowIssue;
        btnIssue.style.opacity = allowIssue ? '1' : '0.5';
        btnIssue.style.cursor = allowIssue ? 'pointer' : 'not-allowed';
    }
}

function submitCheckBOM() {
    document.getElementById('formActionInput').value = 'check_bom';
    document.getElementById('orderForm').submit();
}

function submitDraft() {
    var btn = document.getElementById('btnBottomDraft');
    if (btn && btn.disabled) return;
    if (confirm('Lưu bản nháp lệnh sản xuất? Kế hoạch chưa bị trừ số lượng và chưa giữ chỗ NVL.')) {
        document.getElementById('formActionInput').value = 'save_draft';
        document.getElementById('orderForm').submit();
    }
}

function submitIssue() {
    var btn = document.getElementById('btnBottomIssue');
    if (btn && btn.disabled) return;
    if (confirm('Xác nhận phát lệnh sản xuất chính thức?')) {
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
