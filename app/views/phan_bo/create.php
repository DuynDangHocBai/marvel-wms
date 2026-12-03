<?php
/**
 * View: Lập phiếu phân bổ số lượng tồn kho (Chuẩn KiotViet ERP)
 * @var array $pendingOrders Danh sách lệnh chờ phân bổ
 * @var array $warehouses Danh sách kho
 * @var string $selectedOrder Mã lệnh đang chọn
 * @var array|null $orderHeader Header lệnh đang chọn
 * @var array $orderNeeds Danh sách NVL cần cấp của lệnh
 * @var string $selectedKho Mã kho đang chọn
 * @var array $availableLotsBySku Các lô khả dụng theo SKU trong kho
 * @var array $availableWarehousesBySku Tổng hợp các kho còn tồn khả dụng theo SKU
 * @var array $suggestedAlloc Danh sách gợi ý phân bổ
 * @var string $ghiChu Ghi chú
 * @var int $currentStep Bước hiện tại (1..4)
 */
use App\Core\Csrf;

$step = $currentStep ?? 1;

// Biến kiểm tra map giá trị gợi ý hoặc nhập cũ
$allocMap = [];
if (!empty($suggestedAlloc)) {
    foreach ($suggestedAlloc as $it) {
        $k = ($it['maLo'] ?? '') . '__' . ($it['maViTri'] ?? '');
        $allocMap[$k] = (float)($it['soLuongPhanBo'] ?? 0);
    }
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=phan-bo/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=phan-bo/index" class="text-decoration-none">Phân bổ số lượng</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập phiếu phân bổ</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phân bổ tồn kho theo lô & vị trí (FEFO)</h4>
            <small class="text-muted">Thực hiện giữ chỗ NVL cấp lệnh theo chuẩn FEFO (Hạn dùng sớm xuất trước, loại trừ hàng cách ly/lỗi)</small>
        </div>
        <div>
            <span class="badge bg-primary px-3 py-2">QUY TRÌNH 4 BƯỚC</span>
        </div>
    </div>

    <!-- WIZARD STEPPER -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body p-2">
            <div class="row g-2 text-center">
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 1 ? 'btn-primary' : ($step > 1 ? 'btn-light text-success border-success' : 'btn-light text-muted') ?>" onclick="goToStep(1)">
                        <div class="fw-bold"><i class="bi <?= $step > 1 ? 'bi-check-circle-fill' : 'bi-1-circle' ?> me-1"></i> Bước 1: Nơi nhận</div>
                        <small class="d-none d-sm-inline">Chọn lệnh sản xuất</small>
                    </button>
                </div>
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 2 ? 'btn-primary' : ($step > 2 ? 'btn-light text-success border-success' : 'btn-light text-muted') ?>" onclick="goToStep(2)">
                        <div class="fw-bold"><i class="bi <?= $step > 2 ? 'bi-check-circle-fill' : 'bi-2-circle' ?> me-1"></i> Bước 2: Kho nguồn</div>
                        <small class="d-none d-sm-inline">Chọn kho xuất NVL</small>
                    </button>
                </div>
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 3 ? 'btn-primary' : ($step > 3 ? 'btn-light text-success border-success' : 'btn-light text-muted') ?>" onclick="goToStep(3)">
                        <div class="fw-bold"><i class="bi <?= $step > 3 ? 'bi-check-circle-fill' : 'bi-3-circle' ?> me-1"></i> Bước 3: Lô & Vị trí</div>
                        <small class="d-none d-sm-inline">Gợi ý phân bổ FEFO</small>
                    </button>
                </div>
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 4 ? 'btn-primary' : 'btn-light text-muted' ?>" onclick="goToStep(4)">
                        <div class="fw-bold"><i class="bi bi-4-circle me-1"></i> Bước 4: Hoàn tất</div>
                        <small class="d-none d-sm-inline">Sơ đồ luồng & Lưu</small>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <form id="allocationForm" method="POST" action="?route=phan-bo/create">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_action" id="formActionInput" value="save">
        <input type="hidden" name="maLenhSX" id="hiddenOrderInput" value="<?= htmlspecialchars($selectedOrder) ?>">
        <input type="hidden" name="maKhoNguon" id="hiddenKhoInput" value="<?= htmlspecialchars($selectedKho) ?>">

        <!-- BƯỚC 1: CHỌN NƠI NHẬN -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep1" style="<?= $step !== 1 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-journal-text me-1"></i> BƯỚC 1: CHỌN LỆNH SẢN XUẤT CẦN CẤP PHÁT</span>
            </div>
            <div class="card-body p-3">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="bi bi-info-circle me-1"></i> Chọn lệnh sản xuất đang ở trạng thái <strong>DA_PHAT</strong> hoặc <strong>DANG_PHAN_BO</strong> cần giữ chỗ nguyên vật liệu.
                </div>

                <div class="mb-3" style="max-width: 550px;">
                    <label class="form-label small fw-semibold text-secondary mb-1">Chọn lệnh sản xuất <span class="text-danger">*</span></label>
                    <select id="orderSelect" class="form-select form-select-sm" onchange="onOrderSelectChange(this.value)">
                        <option value="">-- Chọn lệnh sản xuất --</option>
                        <?php foreach ($pendingOrders as $p): ?>
                            <option value="<?= htmlspecialchars($p['maLenhSX']) ?>" <?= $selectedOrder === $p['maLenhSX'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['maLenhSX']) ?> - <?= htmlspecialchars($p['maKeHoach']) ?> (Xưởng: <?= htmlspecialchars($p['tenXuong'] ?? $p['maXuong']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!empty($orderNeeds)): ?>
                    <h6 class="fw-bold mt-4 mb-2 text-dark small"><i class="bi bi-list-check me-1"></i> DANH SÁCH NGUYÊN VẬT LIỆU CẦN CẤP:</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 120px;">Mã NVL</th>
                                    <th>Tên nguyên vật liệu</th>
                                    <th class="text-center" style="width: 80px;">ĐVT</th>
                                    <th class="text-end">Cần cấp (BOM)</th>
                                    <th class="text-end">Đã phân bổ</th>
                                    <th class="text-end">Còn thiếu</th>
                                    <th class="text-center" style="width: 140px;">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderNeeds as $nvl): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($nvl['maSKU']) ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($nvl['tenHang']) ?></td>
                                        <td class="text-center"><?= htmlspecialchars($nvl['donViTinh']) ?></td>
                                        <td class="text-end"><?= formatSo($nvl['soLuongCanCap']) ?></td>
                                        <td class="text-end text-success fw-semibold"><?= formatSo($nvl['soLuongDaPhanBo']) ?></td>
                                        <td class="text-end fw-bold <?= $nvl['soLuongConLai'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                            <?= formatSo($nvl['soLuongConLai']) ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($nvl['trangThai'] === 'DA_PHAN_BO_DU'): ?>
                                                <span class="badge bg-success">Đã đủ</span>
                                            <?php elseif ($nvl['trangThai'] === 'DANG_PHAN_BO'): ?>
                                                <span class="badge bg-info text-dark">Đang phân bổ</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Chờ phân bổ</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-3">
                        <button type="button" class="btn btn-primary btn-sm" onclick="goToStep(2)">
                            Tiếp tục: Chọn kho nguồn <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BƯỚC 2: CHỌN KHO NGUỒN -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep2" style="<?= $step !== 2 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-building me-1"></i> BƯỚC 2: CHỌN KHO NGUỒN XUẤT NGUYÊN VẬT LIỆU</span>
            </div>
            <div class="card-body p-3">
                <p class="text-muted small mb-3">Chọn <strong>tự động nhiều kho</strong> để phân bổ đủ nguyên liệu cho một lệnh, hoặc chọn một kho để phân bổ từng phần:</p>

                <div class="card mb-3 border-primary shadow-sm" style="cursor:pointer" onclick="onKhoSelectChange('AUTO')">
                    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong class="text-primary"><i class="bi bi-magic me-1"></i> Tự động chọn nhiều kho theo từng nguyên liệu (khuyên dùng)</strong>
                            <div class="small text-muted mt-1">Ví dụ: bột/đường lấy K001, bơ/trứng lấy K002, bao bì lấy K004.</div>
                            <div class="small text-muted">Hệ thống tạo <b>mỗi kho một phiếu phân bổ</b>, giữ chỗ đồng bộ trong một lần lưu.</div>
                        </div>
                        <span class="badge <?= $selectedKho === 'AUTO' ? 'bg-success' : 'bg-primary' ?> px-3 py-2">
                            <?= $selectedKho === 'AUTO' ? 'ĐÃ CHỌN NHIỀU KHO' : 'Chọn tự động →' ?>
                        </span>
                    </div>
                </div>
                <div class="alert alert-secondary py-2 small">Hoặc chọn một kho cụ thể bên dưới nếu bạn chỉ muốn phân bổ một phần của lệnh.</div>

                <div class="row g-3 mb-4">
                    <?php foreach ($warehouses as $wh): ?>
                        <?php 
                            $isWhSelected = ($selectedKho === $wh['maKho']);
                            $pctUsed = ($wh['sucChuaToiDa'] > 0) ? round(($wh['sucChuaDaSuDung'] / $wh['sucChuaToiDa']) * 100, 1) : 0;
                        ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="card h-100 cursor-pointer <?= $isWhSelected ? 'border-primary shadow-sm bg-light' : 'border' ?>" 
                                 style="cursor: pointer; transition: all 0.2s;"
                                 onclick="onKhoSelectChange('<?= htmlspecialchars($wh['maKho']) ?>')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-primary">
                                            <i class="bi bi-box-seam me-1"></i> <?= htmlspecialchars($wh['tenKho']) ?>
                                        </h6>
                                        <span class="badge <?= $isWhSelected ? 'bg-primary' : 'bg-secondary' ?>">
                                            <?= htmlspecialchars($wh['maKho']) ?>
                                        </span>
                                    </div>
                                    <div class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($wh['diaDiem']) ?></div>
                                    <div class="progress mb-1" style="height: 6px;">
                                        <div class="progress-bar bg-success" style="width: <?= min(100, $pctUsed) ?>%;"></div>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>Đã chứa: <?= number_format($wh['sucChuaDaSuDung']) ?></span>
                                        <span><?= $pctUsed ?>%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(1)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 1
                    </button>
                    <?php if (!empty($selectedKho)): ?>
                        <button type="button" class="btn btn-primary btn-sm" onclick="goToStep(3)">
                            Tiếp tục: Chọn lô & vị trí (FEFO) <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- BƯỚC 3: CHỌN LÔ & VỊ TRÍ THEO FEFO -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep3" style="<?= $step !== 3 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-primary small"><i class="bi bi-sort-numeric-down me-1"></i> BƯỚC 3: CHỌN LÔ & VỊ TRÍ LƯU KHO (ƯU TIÊN FEFO)</span>
                <button type="button" class="btn btn-success btn-sm" onclick="triggerSuggestFEFO()">
                    <i class="bi bi-magic me-1"></i> Gợi ý tự động (FEFO)
                </button>
            </div>
            <div class="card-body p-3">
                <div class="alert alert-warning py-2 small mb-3">
                    <i class="bi bi-lightbulb me-1"></i>
                    <strong>Nguyên tắc FEFO:</strong> Hệ thống tự động ưu tiên các lô có hạn dùng sớm nhất. Hàng cách ly hoặc hết hạn tự động bị loại bỏ khỏi danh sách phân bổ.
                </div>

                <?php if ($selectedKho === 'AUTO'): ?>
                    <div class="alert alert-info py-2 small">
                        <i class="bi bi-diagram-3 me-1"></i> <strong>Chế độ nhiều kho:</strong>
                        Mỗi dòng ghi rõ kho chứa. Khi lưu sẽ tạo phiếu riêng cho từng kho, không cộng dồn các kho vào một chứng từ.
                    </div>
                <?php endif; ?>
                <?php 
                    $rowIdx = 0;
                    $hasAnyLot = false;
                ?>

                <?php if (!empty($orderNeeds)): ?>
                    <?php foreach ($orderNeeds as $nvl): ?>
                        <?php 
                            $sku = $nvl['maSKU'];
                            $remainNeed = (float)$nvl['soLuongConLai'];
                            if ($remainNeed <= 0) continue;
                            $lots = $availableLotsBySku[$sku] ?? [];
                            if (!empty($lots)) $hasAnyLot = true;
                        ?>
                        <div class="card border mb-3">
                            <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-primary"><?= htmlspecialchars($sku) ?> - <?= htmlspecialchars($nvl['tenHang']) ?></strong>
                                    <span class="text-muted small ms-2">(ĐVT: <?= htmlspecialchars($nvl['donViTinh']) ?>)</span>
                                </div>
                                <div>
                                    <span class="badge bg-warning text-dark">Cần cấp còn lại: <?= formatSo($remainNeed) ?> <?= htmlspecialchars($nvl['donViTinh']) ?></span>
                                </div>
                            </div>
                            <div class="card-body p-0">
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
                                                        <i class="bi bi-exclamation-circle text-warning me-1"></i>
                                                        <?= $selectedKho === 'AUTO' ? 'Không có lô khả dụng ở bất kỳ kho đang hoạt động nào.' : 'Không có lô hàng khả dụng tại kho ' . htmlspecialchars($selectedKho) . '.' ?>
                                                        <?php
                                                            $otherWarehouses = array_values(array_filter(
                                                                $availableWarehousesBySku[$sku] ?? [],
                                                                static fn($wh) => $selectedKho !== 'AUTO' && $wh['maKho'] !== $selectedKho
                                                            ));
                                                        ?>
                                                        <?php if ($otherWarehouses): ?>
                                                            <div class="mt-2 small text-start d-inline-block">
                                                                <strong>Kho khác hiện có lô đủ điều kiện:</strong>
                                                                <?php foreach ($otherWarehouses as $wh): ?>
                                                                    <a class="badge bg-info text-dark text-decoration-none me-1"
                                                                       title="Chuyển kho nguồn để xem lô FEFO (chưa tạo phiếu)"
                                                                       href="?route=phan-bo/create&amp;order_id=<?= urlencode($selectedOrder) ?>&amp;kho_id=<?= urlencode($wh['maKho']) ?>">
                                                                        <?= htmlspecialchars($wh['maKho']) ?> – <?= htmlspecialchars($wh['tenKho']) ?>:
                                                                        <?= formatSo($wh['tonKhaDung']) ?>
                                                                    </a>
                                                                <?php endforeach; ?>
                                                            </div>
                                                            <div class="small text-muted mt-1">Một phiếu chỉ dùng một kho nguồn; chọn kho khác rồi lập phiếu riêng nếu cần.</div>
                                                        <?php else: ?>
                                                            <div class="small text-muted mt-1">Không thấy lô đủ điều kiện trong các kho đang hoạt động. Kiểm tra tồn kho, QA/QC, hạn sử dụng và giữ chỗ.</div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($lots as $lot): ?>
                                                    <?php 
                                                        $rowIdx++;
                                                        $loKey = $lot['maLo'] . '__' . $lot['maViTri'];
                                                        $val = $allocMap[$loKey] ?? '';
                                                        $daysLeft = (int)$lot['soNgayConLai'];
                                                        $isExpSoon = ($daysLeft <= 7);
                                                    ?>
                                                    <tr class="<?= $isExpSoon ? 'table-warning' : '' ?>">
                                                        <td>
                                                            <strong><?= htmlspecialchars($lot['maLo']) ?></strong>
                                                            <?php if ($isExpSoon): ?>
                                                                <span class="badge bg-danger ms-1" title="Cận date (còn <?= $daysLeft ?> ngày)">
                                                                    CẬN DATE
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <?php if ($selectedKho === 'AUTO'): ?>
                                                            <td><span class="badge bg-primary"><?= htmlspecialchars($lot['maKho']) ?></span>
                                                                <small class="d-block text-muted"><?= htmlspecialchars($lot['tenKho']) ?></small></td>
                                                        <?php endif; ?>
                                                        <td>
                                                            <span><?= htmlspecialchars($lot['tenViTri']) ?></span>
                                                        </td>
                                                        <td>
                                                            <?= htmlspecialchars($lot['ngayHetHan'] ?? 'Không giới hạn') ?>
                                                            <?php if ($daysLeft > 0): ?>
                                                                <small class="text-muted d-block">(còn <?= $daysLeft ?> ngày)</small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-end text-muted"><?= formatSo($lot['soLuongThucTe']) ?></td>
                                                        <td class="text-end text-muted"><?= formatSo($lot['soLuongGiuCho']) ?></td>
                                                        <td class="text-end fw-bold text-primary">
                                                            <?= formatSo($lot['tonKhaDungLo']) ?>
                                                        </td>
                                                        <td class="text-end">
                                                            <input type="hidden" name="allocations[<?= $rowIdx ?>][maLo]" value="<?= htmlspecialchars($lot['maLo']) ?>">
                                                            <input type="hidden" name="allocations[<?= $rowIdx ?>][maViTri]" value="<?= htmlspecialchars($lot['maViTri']) ?>">
                                                            <input type="hidden" name="allocations[<?= $rowIdx ?>][maSKU]" value="<?= htmlspecialchars($sku) ?>">
                                                            <input type="number" 
                                                                   name="allocations[<?= $rowIdx ?>][soLuongPhanBo]" 
                                                                   class="form-control form-control-sm text-end fw-bold d-inline-block" 
                                                                   style="width: 110px;"
                                                                   min="0" 
                                                                   max="<?= $lot['tonKhaDungLo'] ?>" 
                                                                   step="0.001" 
                                                                   value="<?= htmlspecialchars((string)$val) ?>" 
                                                                   placeholder="0"
                                                                   data-available="<?= $lot['tonKhaDungLo'] ?>"
                                                                   data-sku="<?= htmlspecialchars($sku) ?>">
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú phiếu phân bổ</label>
                    <input type="text" name="ghiChu" class="form-control form-control-sm" placeholder="Ghi chú về phân bổ đợt này..." value="<?= htmlspecialchars($ghiChu) ?>">
                </div>

                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(2)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 2
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="goToStep(4)">
                        Tiếp tục: Xác nhận & Hoàn tất <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- BƯỚC 4: SƠ ĐỒ LUỒNG & HOÀN TẤT -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep4" style="<?= $step !== 4 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-check2-circle me-1"></i> BƯỚC 4: SƠ ĐỒ LUỒNG & XÁC NHẬN PHÂN BỔ</span>
            </div>
            <div class="card-body p-3">
                <div class="p-3 bg-light rounded border mb-4">
                    <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-diagram-2 me-1"></i> Sơ đồ luồng phân bổ kho:</h6>
                    <div class="d-flex flex-wrap align-items-center justify-content-around text-center py-2">
                        <div class="p-2">
                            <div class="badge bg-primary p-2 mb-1"><i class="bi bi-building fs-5 d-block"></i> KHO NGUỒN XUẤT</div>
                            <div class="fw-bold text-dark"><?= $selectedKho === 'AUTO' ? 'NHIỀU KHO (theo từng lô)' : htmlspecialchars($selectedKho) ?></div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-warning text-dark p-2 mb-1"><i class="bi bi-boxes fs-5 d-block"></i> LÔ / VỊ TRÍ (FEFO)</div>
                            <div class="fw-bold text-dark">Giữ chỗ theo Lô</div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-success p-2 mb-1"><i class="bi bi-gear-wide-connected fs-5 d-block"></i> LỆNH SẢN XUẤT</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($selectedOrder) ?></div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning py-2 small mb-4">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-check me-1"></i> Chuyển đổi cơ chế giữ chỗ:</h6>
                    <p class="mb-0">
                        Khi lưu, hệ thống giữ chỗ theo từng lô/vị trí trong bảng <code>ton_kho</code>.
                        Ở chế độ nhiều kho, mỗi kho sẽ có <strong>một phiếu phân bổ riêng</strong>;
                        mọi phiếu được lưu trong cùng giao dịch, lỗi ở một kho sẽ hủy toàn bộ lần lưu.
                    </p>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(3)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 3
                    </button>
                    <button type="button" class="btn btn-success btn-sm px-3" onclick="submitAllocation()">
                        <i class="bi bi-check2-circle me-1"></i> Xác nhận & Lưu phiếu phân bổ (Ctrl+S)
                    </button>
                </div>
            </div>
        </div>

        <!-- BOTTOM TOOLBAR -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=phan-bo/index" class="btn btn-outline-secondary btn-sm" onclick="return confirmCancel(event)">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerSuggestFEFO()">
                        <i class="bi bi-magic me-1"></i> Gợi ý tự động
                    </button>
                    <button type="button" class="btn btn-success btn-sm px-3" onclick="submitAllocation()">
                        <i class="bi bi-check2-circle me-1"></i> Lưu phiếu (Ctrl+S)
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function onOrderSelectChange(orderId) {
    if (orderId) {
        window.location.href = '?route=phan-bo/create&order_id=' + encodeURIComponent(orderId);
    }
}

function onKhoSelectChange(khoId) {
    var orderId = document.getElementById('hiddenOrderInput').value;
    if (khoId && orderId) {
        window.location.href = '?route=phan-bo/create&order_id=' + encodeURIComponent(orderId) + '&kho_id=' + encodeURIComponent(khoId);
    }
}

function goToStep(stepNumber) {
    document.querySelectorAll('.wizard-step-panel').forEach(function(el) {
        el.style.display = 'none';
    });
    var targetPanel = document.getElementById('panelStep' + stepNumber);
    if (targetPanel) {
        targetPanel.style.display = 'block';
    }

    var stepButtons = document.querySelectorAll('.wizard-step-panel');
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

function confirmCancel(e) {
    if (!confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
        e.preventDefault();
        return false;
    }
    return true;
}

// Phím tắt bàn phím
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        submitAllocation();
    }
    if (e.key === 'Escape') {
        if (confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
            window.location.href = '?route=phan-bo/index';
        }
    }
});
</script>
