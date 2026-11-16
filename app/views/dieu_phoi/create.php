<?php
/**
 * View: Lập lệnh điều phối nhập kho (Chuẩn KiotViet ERP)
 * @var array $pendingList Danh sách phiếu nhập chờ điều phối
 * @var array $warehouses Danh sách kho
 * @var array $workers Danh sách nhân viên kho để phân công
 * @var string $selectedReqId Mã phiếu nhập đang chọn
 * @var array|null $inboundReq Chi tiết phiếu nhập
 * @var string $selectedKho Mã kho đang chọn
 * @var array|null $targetWh Thông tin kho đang chọn
 * @var array $availablePositions Các vị trí khả dụng trong kho
 * @var array $suggestedPositions Gợi ý vị trí phân bổ
 * @var string $maNVK Mã NVK được phân công
 * @var string $ghiChu Ghi chú
 * @var int $currentStep Bước hiện tại (1..4)
 */
use App\Core\Csrf;

$step = $currentStep ?? 1;

// Map gợi ý hoặc nhập cũ
$allocMap = [];
if (!empty($suggestedPositions)) {
    foreach ($suggestedPositions as $p) {
        $k = ($p['maViTri'] ?? '') . '__' . ($p['maLo'] ?? '');
        $allocMap[$k] = (float)($p['soLuongDieuPhoi'] ?? 0);
    }
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Điều phối nhập kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập lệnh điều phối</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Điều phối vị trí lưu trữ nhập kho</h4>
            <small class="text-muted">Kiểm tra kết quả QA/QC, sức chứa kho và phân bổ vị trí ô/kệ cho lô hàng theo quy trình điều phối</small>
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
                        <div class="fw-bold"><i class="bi <?= $step > 1 ? 'bi-check-circle-fill' : 'bi-1-circle' ?> me-1"></i> Bước 1: Phiếu nhập</div>
                        <small class="d-none d-sm-inline">Lô hàng kiểm định</small>
                    </button>
                </div>
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 2 ? 'btn-primary' : ($step > 2 ? 'btn-light text-success border-success' : 'btn-light text-muted') ?>" onclick="goToStep(2)">
                        <div class="fw-bold"><i class="bi <?= $step > 2 ? 'bi-check-circle-fill' : 'bi-2-circle' ?> me-1"></i> Bước 2: Kho tiếp nhận</div>
                        <small class="d-none d-sm-inline">Đối chiếu sức chứa</small>
                    </button>
                </div>
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 3 ? 'btn-primary' : ($step > 3 ? 'btn-light text-success border-success' : 'btn-light text-muted') ?>" onclick="goToStep(3)">
                        <div class="fw-bold"><i class="bi <?= $step > 3 ? 'bi-check-circle-fill' : 'bi-3-circle' ?> me-1"></i> Bước 3: Ô / Kệ</div>
                        <small class="d-none d-sm-inline">Phân bổ vị trí lưu</small>
                    </button>
                </div>
                <div class="col-md-3 col-6">
                    <button type="button" class="btn w-100 py-2 border <?= $step === 4 ? 'btn-primary' : 'btn-light text-muted' ?>" onclick="goToStep(4)">
                        <div class="fw-bold"><i class="bi bi-4-circle me-1"></i> Bước 4: Hoàn tất</div>
                        <small class="d-none d-sm-inline">Giao NVK & Phát lệnh</small>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <form id="dispatchForm" method="POST" action="?route=dieu-phoi/create">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_action" id="formActionInput" value="save">
        <input type="hidden" name="maPhieuNhap" id="hiddenReqInput" value="<?= htmlspecialchars($selectedReqId) ?>">
        <input type="hidden" name="maKho" id="hiddenKhoInput" value="<?= htmlspecialchars($selectedKho) ?>">

        <!-- BƯỚC 1: CHỌN PHIẾU NHẬP -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep1" style="<?= $step !== 1 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-box-arrow-in-down me-1"></i> BƯỚC 1: CHỌN PHIẾU NHẬP KHO CHỜ ĐIỀU PHỐI</span>
            </div>
            <div class="card-body p-3">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="bi bi-info-circle me-1"></i> Chỉ các phiếu nhập kho ở trạng thái <strong>CHO_DIEU_PHOI</strong> và đạt kiểm định chất lượng (QA/QC) mới được phép phân bổ vị trí.
                </div>

                <div class="mb-3" style="max-width: 550px;">
                    <label class="form-label small fw-semibold text-secondary mb-1">Chọn phiếu nhập kho <span class="text-danger">*</span></label>
                    <select id="reqSelect" class="form-select form-select-sm" onchange="onReqSelectChange(this.value)">
                        <option value="">-- Chọn phiếu nhập kho --</option>
                        <?php foreach ($pendingList as $p): ?>
                            <option value="<?= htmlspecialchars($p['maPhieuNhap']) ?>" <?= $selectedReqId === $p['maPhieuNhap'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['maPhieuNhap']) ?> - <?= htmlspecialchars($p['tenKho']) ?> (SL: <?= formatSo($p['tongSoLuong']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($inboundReq): ?>
                    <h6 class="fw-bold mt-4 mb-2 text-dark small"><i class="bi bi-list-check me-1"></i> KẾT QUẢ KIỂM TRA CHẤT LƯỢNG (QA/QC):</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th style="width: 120px;">Mã SKU</th>
                                    <th>Tên hàng hóa</th>
                                    <th>Số Lô</th>
                                    <th>Hạn sử dụng</th>
                                    <th class="text-end">Số lượng</th>
                                    <th class="text-center" style="width: 140px;">Kết quả QA/QC</th>
                                    <th class="text-center" style="width: 130px;">Đánh giá</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inboundReq['items'] as $item): ?>
                                    <?php 
                                        $qcOk = ($item['trangThaiChatLuong'] === 'DAT' && $item['trangThaiLo'] === 'HOAT_DONG');
                                        $expOk = empty($item['ngayHetHan']) || strtotime($item['ngayHetHan']) >= strtotime(date('Y-m-d'));
                                        $eligible = $qcOk && $expOk;
                                    ?>
                                    <tr class="<?= !$eligible ? 'table-danger' : '' ?>">
                                        <td><code><?= htmlspecialchars($item['maSKU']) ?></code></td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($item['tenHang']) ?></td>
                                        <td><strong><?= htmlspecialchars($item['maLo']) ?></strong></td>
                                        <td><?= htmlspecialchars($item['ngayHetHan'] ?? 'Không giới hạn') ?></td>
                                        <td class="text-end fw-bold"><?= formatSo($item['soLuong']) ?></td>
                                        <td class="text-center">
                                            <?php if ($item['trangThaiChatLuong'] === 'DAT'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check me-1"></i>ĐẠT QC</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger"><i class="bi bi-x me-1"></i><?= htmlspecialchars($item['trangThaiChatLuong']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($eligible): ?>
                                                <span class="badge bg-success">HỢP LỆ</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">CHẶN NHẬP</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-3">
                        <button type="button" class="btn btn-primary btn-sm" onclick="goToStep(2)">
                            Tiếp tục: Chọn kho tiếp nhận <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- BƯỚC 2: CHỌN KHO & ĐỐI CHIẾU SỨC CHỨA -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep2" style="<?= $step !== 2 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-building me-1"></i> BƯỚC 2: CHỌN KHO TIẾP NHẬN & ĐỐI CHIẾU SỨC CHỨA</span>
            </div>
            <div class="card-body p-3">
                <p class="text-muted small mb-3">Thẻ sức chứa kho thể hiện: Đã dùng (Xanh), Đã hẹn nhập (Vàng), Còn lại:</p>

                <div class="row g-3 mb-4">
                    <?php foreach ($warehouses as $wh): ?>
                        <?php 
                            $isWhSelected = ($selectedKho === $wh['maKho']);
                            $maxCap = (float)$wh['sucChuaToiDa'];
                            $usedCap = (float)$wh['sucChuaDaSuDung'];
                            $henCap = (float)$wh['sucChuaDaHenNhap'];
                            $availCap = max(0.0, $maxCap - $usedCap - $henCap);

                            $pctUsed = $maxCap > 0 ? round(($usedCap / $maxCap) * 100, 1) : 0;
                            $pctHen = $maxCap > 0 ? round(($henCap / $maxCap) * 100, 1) : 0;
                            $isMaint = ($wh['trangThai'] === 'BAO_TRI');
                        ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="card h-100 <?= $isWhSelected ? 'border-primary shadow-sm bg-light' : 'border' ?> <?= $isMaint ? 'bg-light' : '' ?>"
                                 style="cursor: <?= $isMaint ? 'not-allowed' : 'pointer' ?>; transition: all 0.2s;"
                                 onclick="<?= $isMaint ? "alert('Kho đang bảo trì, không thể tiếp nhận hàng!')" : "onKhoSelectChange('" . htmlspecialchars($wh['maKho']) . "')" ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 <?= $isMaint ? 'text-muted' : 'text-primary' ?>">
                                            <i class="bi bi-box-seam me-1"></i> <?= htmlspecialchars($wh['tenKho']) ?>
                                        </h6>
                                        <?php if ($isMaint): ?>
                                            <span class="badge bg-danger">BẢO TRÌ</span>
                                        <?php else: ?>
                                            <span class="badge <?= $isWhSelected ? 'bg-primary' : 'bg-secondary' ?>">
                                                <?= htmlspecialchars($wh['maKho']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="progress mb-2" style="height: 10px;">
                                        <div class="progress-bar bg-primary" style="width: <?= min(100, $pctUsed) ?>%;" title="Đã dùng: <?= $usedCap ?>"></div>
                                        <div class="progress-bar bg-warning" style="width: <?= min(100 - $pctUsed, $pctHen) ?>%;" title="Hẹn nhập: <?= $henCap ?>"></div>
                                    </div>

                                    <div class="d-flex justify-content-between text-muted small">
                                        <span>Khả dụng: <strong class="text-success"><?= formatSo($availCap) ?></strong></span>
                                        <span>Tối đa: <?= formatSo($maxCap) ?></span>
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
                            Tiếp tục: Phân bổ vị trí ô / kệ <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- BƯỚC 3: PHÂN BỔ VỊ TRÍ LƯU TRỮ -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep3" style="<?= $step !== 3 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-primary small"><i class="bi bi-grid-3x3 me-1"></i> BƯỚC 3: PHÂN BỔ VỊ TRÍ LƯU TRỮ TRONG KHO <?= htmlspecialchars($selectedKho) ?></span>
                <button type="button" class="btn btn-success btn-sm" onclick="triggerSuggestPositions()">
                    <i class="bi bi-magic me-1"></i> Gợi ý vị trí tự động
                </button>
            </div>
            <div class="card-body p-3">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Nhập số lượng hàng hóa phân bổ vào từng ô/kệ lưu trữ. Cho phép chia một lô hàng vào nhiều vị trí khác nhau.
                </div>

                <?php 
                    $rowIdx = 0;
                    $item0 = $inboundReq['items'][0] ?? null;
                    $neededQty = $item0 ? (float)$item0['soLuong'] : 0.0;
                ?>

                <?php if ($item0): ?>
                    <div class="card border mb-3">
                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="text-primary"><?= htmlspecialchars($item0['maSKU']) ?> - <?= htmlspecialchars($item0['tenHang']) ?></strong>
                                <span class="text-muted small ms-2">(Lô: <strong><?= htmlspecialchars($item0['maLo']) ?></strong>)</span>
                            </div>
                            <div>
                                <span class="badge bg-warning text-dark">Tổng cần nhập: <?= formatSo($neededQty) ?> <?= htmlspecialchars($item0['donViTinh']) ?></span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light text-secondary">
                                        <tr>
                                            <th style="width: 140px;">Mã vị trí</th>
                                            <th>Kệ / Tầng / Ô</th>
                                            <th>Loại hàng</th>
                                            <th class="text-end">Sức chứa tối đa</th>
                                            <th class="text-end">Đã lưu trữ</th>
                                            <th class="text-end">Khả dụng</th>
                                            <th class="text-end" style="width: 160px;">SL điều phối</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($availablePositions)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-3">
                                                    Không tìm thấy vị trí lưu kho khả dụng nào trong kho này.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($availablePositions as $pos): ?>
                                                <?php 
                                                    $rowIdx++;
                                                    $posKey = $pos['maViTri'] . '__' . $item0['maLo'];
                                                    $val = $allocMap[$posKey] ?? '';
                                                ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($pos['maViTri']) ?></strong></td>
                                                    <td>Kệ <?= htmlspecialchars($pos['maKe'] ?? '-') ?> · Tầng <?= htmlspecialchars($pos['tang'] ?? '-') ?> · Ô <?= htmlspecialchars($pos['oChua'] ?? '-') ?></td>
                                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($pos['loaiHangLuuTru'] ?? 'CHUNG') ?></span></td>
                                                    <td class="text-end text-muted"><?= formatSo($pos['sucChuaToiDa']) ?></td>
                                                    <td class="text-end text-muted"><?= formatSo($pos['sucChuaDaSuDung']) ?></td>
                                                    <td class="text-end fw-bold text-success"><?= formatSo($pos['sucChuaKhaDung']) ?></td>
                                                    <td class="text-end">
                                                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maLo]" value="<?= htmlspecialchars($item0['maLo']) ?>">
                                                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maSKU]" value="<?= htmlspecialchars($item0['maSKU']) ?>">
                                                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maViTri]" value="<?= htmlspecialchars($pos['maViTri']) ?>">
                                                        <input type="number" 
                                                               name="allocations[<?= $rowIdx ?>][soLuongDieuPhoi]" 
                                                               class="form-control form-control-sm text-end fw-bold d-inline-block" 
                                                               style="width: 120px;"
                                                               min="0" 
                                                               max="<?= $pos['sucChuaKhaDung'] ?>" 
                                                               step="1" 
                                                               value="<?= htmlspecialchars((string)$val) ?>" 
                                                               placeholder="0">
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Nhân viên kho (NVK) phụ trách <span class="text-danger">*</span></label>
                        <select name="maNhanVienThucHien" class="form-select form-select-sm" required>
                            <option value="">-- Chọn nhân viên kho thực hiện --</option>
                            <?php foreach ($workers as $w): ?>
                                <option value="<?= htmlspecialchars($w['maNhanVien']) ?>" <?= $maNVK === $w['maNhanVien'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($w['hoTen']) ?> (<?= htmlspecialchars($w['maNhanVien']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú điều phối</label>
                        <input type="text" name="ghiChu" class="form-control form-control-sm" placeholder="Ghi chú về ca kíp bốc dỡ, lưu trữ..." value="<?= htmlspecialchars($ghiChu) ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(2)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 2
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="goToStep(4)">
                        Tiếp tục: Xác nhận & Phát lệnh <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- BƯỚC 4: SƠ ĐỒ LUỒNG & PHÁT LỆNH -->
        <div class="card shadow-sm border-0 mb-3 wizard-step-panel" id="panelStep4" style="<?= $step !== 4 ? 'display: none;' : '' ?>">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-check2-circle me-1"></i> BƯỚC 4: SƠ ĐỒ LUỒNG & XÁC NHẬN PHÁT LỆNH ĐIỀU PHỐI</span>
            </div>
            <div class="card-body p-3">
                <div class="p-3 bg-light rounded border mb-4">
                    <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-diagram-2 me-1"></i> Sơ đồ luồng điều phối nhập kho:</h6>
                    <div class="d-flex flex-wrap align-items-center justify-content-around text-center py-2">
                        <div class="p-2">
                            <div class="badge bg-warning text-dark p-2 mb-1"><i class="bi bi-box-arrow-in-down fs-5 d-block"></i> PHIẾU NHẬP</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($selectedReqId) ?></div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-primary p-2 mb-1"><i class="bi bi-building fs-5 d-block"></i> KHO TIẾP NHẬN</div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($selectedKho) ?></div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-info text-dark p-2 mb-1"><i class="bi bi-grid-3x3 fs-5 d-block"></i> Ô / KỆ LƯU TRỮ</div>
                            <div class="fw-bold text-dark">Vị trí chỉ định</div>
                        </div>
                        <div class="text-muted"><i class="bi bi-arrow-right fs-4"></i></div>
                        <div class="p-2">
                            <div class="badge bg-success p-2 mb-1"><i class="bi bi-person-badge fs-5 d-block"></i> NVK THỰC HIỆN</div>
                            <div class="fw-bold text-dark">Bốc dỡ & Xếp hàng</div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning py-2 small mb-4">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-check me-1"></i> Thông tin điều phối chính thức:</h6>
                    <p class="mb-0">
                        Khi bấm <strong>"Phát lệnh điều phối"</strong>, phiếu nhập sẽ chuyển sang trạng thái <code>DA_DIEU_PHOI</code>. Sức chứa đã hẹn nhập của kho tiếp nhận sẽ được cộng thêm và lệnh điều phối sẽ xuất hiện trong giao diện của Nhân viên kho được chỉ định.
                    </p>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="goToStep(3)">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại Bước 3
                    </button>
                    <button type="button" class="btn btn-success btn-sm px-3" onclick="submitDispatch()">
                        <i class="bi bi-send-check me-1"></i> Phát lệnh điều phối (Ctrl+S)
                    </button>
                </div>
            </div>
        </div>

        <!-- BOTTOM TOOLBAR -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=dieu-phoi/index" class="btn btn-outline-secondary btn-sm" onclick="return confirmCancel(event)">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="triggerSuggestPositions()">
                        <i class="bi bi-magic me-1"></i> Gợi ý vị trí
                    </button>
                    <button type="button" class="btn btn-success btn-sm px-3" onclick="submitDispatch()">
                        <i class="bi bi-send-check me-1"></i> Phát lệnh điều phối (Ctrl+S)
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function onReqSelectChange(reqId) {
    if (reqId) {
        window.location.href = '?route=dieu-phoi/create&req_id=' + encodeURIComponent(reqId);
    }
}

function onKhoSelectChange(khoId) {
    var reqId = document.getElementById('hiddenReqInput').value;
    if (khoId && reqId) {
        window.location.href = '?route=dieu-phoi/create&req_id=' + encodeURIComponent(reqId) + '&kho_id=' + encodeURIComponent(khoId);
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
}

function triggerSuggestPositions() {
    document.getElementById('formActionInput').value = 'suggest';
    document.getElementById('dispatchForm').submit();
}

function submitDispatch() {
    var reqId = document.getElementById('hiddenReqInput') ? document.getElementById('hiddenReqInput').value : '';
    if (!reqId) {
        alert('Vui lòng chọn phiếu nhập kho trước khi phát lệnh điều phối!');
        return;
    }
    if (confirm('Xác nhận phát lệnh điều phối nhập kho và giao nhiệm vụ cho nhân viên kho?')) {
        document.getElementById('formActionInput').value = 'save';
        document.getElementById('dispatchForm').submit();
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
        submitDispatch();
    }
    if (e.key === 'Escape') {
        if (confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')) {
            window.location.href = '?route=dieu-phoi/index';
        }
    }
});
</script>
