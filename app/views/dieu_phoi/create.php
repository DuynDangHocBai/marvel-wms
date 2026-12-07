<?php
use App\Config\Messages;
use App\Core\Csrf;

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$allocMap = [];
if (!empty($suggestedPositions)) {
    foreach ($suggestedPositions as $p) {
        $k = ($p['maViTri'] ?? '') . '__' . ($p['maLo'] ?? '');
        $allocMap[$k] = (float) ($p['soLuongDieuPhoi'] ?? 0);
    }
}

$firstItem = $inboundReq['items'][0] ?? null;
$itemUnit = (string) ($firstItem['donViTinh'] ?? '');
$needQtyTotal = (float) ($inboundReq['tongSoLuong'] ?? 0);
$qcReady = !empty($qcStatus['ready']);
?>
<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2 small">
      <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a></li>
      <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Điều phối nhập kho</a></li>
      <li class="breadcrumb-item active" aria-current="page">Lập lệnh điều phối</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0 fw-bold text-dark">Điều phối nhập kho</h4>
    <a href="?route=dieu-phoi/index" class="btn btn-outline-secondary btn-sm">Quay về danh sách</a>
  </div>

  <?php if ($inboundReq && !$qcReady): ?>
    <div class="alert alert-danger small py-2 mb-3 fw-semibold">
      <i class="bi bi-exclamation-triangle-fill me-1"></i>
      Hàng chưa đạt chuẩn kiểm định QA/QC, không thể phát lệnh điều phối nhập kho!
    </div>
  <?php endif; ?>

  <form id="dispatchForm" method="POST" action="?route=dieu-phoi/create" class="card shadow-sm border-0">
    <?= Csrf::field() ?>
    <input type="hidden" name="form_action" id="formActionInput" value="save">
    <input type="hidden" name="maPhieuNhap" id="hiddenReqInput" value="<?= $e($selectedReqId) ?>">

    <div class="card-body row g-3">
      <!-- HÀNG 1 (3 CỘT) -->
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Phiếu nhập kho (Đã đạt QC) <span class="text-danger">*</span></label>
        <select id="reqSelect" class="form-select" onchange="onReqSelectChange(this.value)" required>
          <option value="">-- Chọn phiếu nhập kho cần điều phối --</option>
          <?php foreach ($pendingList as $p): ?>
            <option value="<?= $e($p['maPhieuNhap']) ?>" <?= $selectedReqId === $p['maPhieuNhap'] ? 'selected' : '' ?>>
              <?= $e($p['maPhieuNhap']) ?> — <?= $e($p['tenKho']) ?> (SL: <?= $e(formatSoLuong($p['tongSoLuong'])) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Thông tin hàng hóa &amp; Lô hàng</label>
        <div class="form-control bg-light small" style="min-height: 38px;">
          <?php if ($firstItem): ?>
            <div class="fw-semibold text-dark">
              <?= $e($firstItem['maSKU']) ?> — <?= $e($firstItem['tenHang']) ?>
              <?php if ($qcReady): ?>
                <span class="badge bg-success ms-1">Đạt QC<?= !empty($qcStatus['code']) ? ' (' . $e($qcStatus['code']) . ')' : '' ?></span>
              <?php endif; ?>
            </div>
            <div class="text-muted mt-1">
              Lô: <code><?= $e($firstItem['maLo']) ?></code>
              · HSD: <?= !empty($firstItem['ngayHetHan']) ? date('d/m/Y', strtotime((string) $firstItem['ngayHetHan'])) : 'Không áp dụng' ?>
              · SL cần nhập: <strong class="text-primary"><?= $e(formatSoLuong($needQtyTotal, $itemUnit)) ?></strong>
            </div>
          <?php else: ?>
            <span class="text-muted">Chọn phiếu nhập kho để xem thông tin hàng hóa &amp; lô...</span>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Kho tiếp nhận phù hợp <span class="text-danger">*</span></label>
        <?php if ($inboundReq && empty($warehouses)): ?>
          <div class="form-control bg-light text-danger small"><?= $e(Messages::DP_ALT_5_1_NO_WH) ?></div>
          <input type="hidden" name="maKho" id="khoSelect" value="">
        <?php else: ?>
          <select name="maKho" id="khoSelect" class="form-select" onchange="onKhoSelectChange(this.value)" required>
            <option value="">-- Chọn kho tiếp nhận phù hợp --</option>
            <?php foreach ($warehouses as $wh):
              $maxCap = (float) $wh['sucChuaToiDa'];
              $usedCap = (float) $wh['sucChuaDaSuDung'];
              $henCap = (float) $wh['sucChuaDaHenNhap'];
              $availCap = max(0.0, $maxCap - $usedCap - $henCap);
              $enough = $availCap + 0.000001 >= $needQtyTotal;
            ?>
              <option value="<?= $e($wh['maKho']) ?>"
                      data-enough="<?= $enough ? '1' : '0' ?>"
                      <?= $selectedKho === $wh['maKho'] ? 'selected' : '' ?>>
                <?= $e($wh['maKho']) ?> — <?= $e($wh['tenKho']) ?> (Tối đa: <?= $e(formatSoLuong($maxCap, $itemUnit)) ?> · Đã dùng: <?= $e(formatSoLuong($usedCap, $itemUnit)) ?> · Khả dụng: <?= $e(formatSoLuong($availCap, $itemUnit)) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>

      <!-- HÀNG 2: CHỌN VỊ TRÍ LƯU TRỮ PHÙ HỢP -->
      <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="form-label fw-semibold small mb-0">
            Chọn vị trí lưu trữ phù hợp (Dãy – Kệ – Tầng – Ô) <span class="text-danger">*</span>
          </label>
          <?php if ($inboundReq && !empty($selectedKho)): ?>
            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="triggerSuggestPositions()" style="font-size:12px;">
              <i class="bi bi-magic me-1"></i>Gợi ý phân bổ tự động
            </button>
          <?php endif; ?>
        </div>

        <?php if (!$inboundReq): ?>
          <div class="border rounded bg-light text-muted small p-3 text-center">
            Vui lòng chọn phiếu nhập kho ở Hàng 1 để hiển thị danh sách kho và vị trí lưu trữ phù hợp.
          </div>
        <?php elseif (empty($selectedKho)): ?>
          <div class="border rounded bg-light text-muted small p-3 text-center">
            Vui lòng chọn kho tiếp nhận phù hợp để hiển thị danh sách vị trí ô chứa khả dụng.
          </div>
        <?php else: ?>
          <?php $rowIdx = 0; ?>
          <?php foreach (($inboundReq['items'] ?? []) as $item):
            $needQty = (float) $item['soLuong'];
            $unit = (string) ($item['donViTinh'] ?? '');
            $priority = \App\Services\SlottingPolicy::lotPriority($item, ($olderExpiryBySku ?? [])[$item['maSKU']] ?? null);
            $matches = array_values(array_filter($availablePositions, static fn($p) => \App\Services\SlottingPolicy::binMatches($p, $item)));
            usort($matches, static function ($a, $b) use ($item, $priority) {
                $diff = \App\Services\SlottingPolicy::rank($b, $item, $priority) <=> \App\Services\SlottingPolicy::rank($a, $item, $priority);
                return $diff !== 0 ? $diff : strcmp($a['maViTri'], $b['maViTri']);
            });
          ?>
            <div class="table-responsive border rounded mb-2">
              <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                  <tr>
                    <th>Mã vị trí</th>
                    <th>Dãy – Kệ – Tầng – Ô</th>
                    <th class="text-end">Sức chứa tối đa</th>
                    <th class="text-end">Tồn hiện tại</th>
                    <th class="text-end">Khả dụng còn lại</th>
                    <th style="width:190px;" class="text-end">Số lượng phân bổ vào ô</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($matches)): ?>
                    <tr><td colspan="6" class="text-center text-danger py-3"><?= $e(Messages::DP_ALT_10_1_NO_BIN) ?></td></tr>
                  <?php else: foreach ($matches as $pos):
                    $rowIdx++;
                    $key = $pos['maViTri'] . '__' . $item['maLo'];
                    $val = $allocMap[$key] ?? '';
                    $maxBin = (float) ($pos['sucChuaToiDa'] ?? 0);
                    $usedBin = (float) ($pos['sucChuaDaSuDung'] ?? 0);
                    $availBin = (float) ($pos['sucChuaKhaDung'] ?? max(0.0, $maxBin - $usedBin));
                    $dayDisplay = '';
                    if (!empty($pos['ghiChu']) && preg_match('/^DAY:([^|]+)/', (string) $pos['ghiChu'], $m)) {
                        $dayDisplay = trim($m[1]);
                    }
                    $locPath = ($dayDisplay !== '' ? "Dãy {$dayDisplay} · " : '')
                        . "Kệ {$pos['maKe']} · Tầng {$pos['tang']} · Ô {$pos['oChua']}";
                  ?>
                    <tr class="<?= ($val !== '' && (float) $val > 0) ? 'table-success' : '' ?>">
                      <td class="fw-semibold text-primary"><?= $e($pos['maViTri']) ?></td>
                      <td><?= $e($locPath) ?></td>
                      <td class="text-end"><?= $e(formatSoLuong($maxBin, $unit)) ?></td>
                      <td class="text-end"><?= $e(formatSoLuong($usedBin, $unit)) ?></td>
                      <td class="text-end fw-semibold text-success"><?= $e(formatSoLuong($availBin, $unit)) ?></td>
                      <td>
                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maLo]" value="<?= $e($item['maLo']) ?>">
                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maSKU]" value="<?= $e($item['maSKU']) ?>">
                        <input type="hidden" name="allocations[<?= $rowIdx ?>][maViTri]" value="<?= $e($pos['maViTri']) ?>">
                        <div class="input-group input-group-sm">
                          <input type="number"
                                 name="allocations[<?= $rowIdx ?>][soLuongDieuPhoi]"
                                 class="form-control text-end fw-bold alloc-qty-input"
                                 data-sku="<?= $e($item['maSKU']) ?>"
                                 data-lot="<?= $e($item['maLo']) ?>"
                                 data-max="<?= $e($availBin) ?>"
                                 data-need="<?= $e($needQty) ?>"
                                 min="0"
                                 max="<?= $e($availBin) ?>"
                                 step="<?= $e(getInputStep($unit)) ?>"
                                 value="<?= $e(formatInputNumber($val, $unit)) ?>"
                                 placeholder="0">
                          <?php if ($unit !== ''): ?>
                            <span class="input-group-text bg-light"><?= $e($unit) ?></span>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- HÀNG 3: TÓM TẮT PHƯƠNG ÁN & GIAO NVK -->
      <?php if ($inboundReq): ?>
        <div class="col-12">
          <div class="p-2 px-3 bg-light border rounded d-flex justify-content-between align-items-center flex-wrap gap-2 small">
            <span>Tổng số lượng phiếu nhập: <strong class="text-dark"><?= $e(formatSoLuong($needQtyTotal, $itemUnit)) ?></strong></span>
            <span>Tổng số lượng đã phân bổ vào các ô: <strong id="totalAllocatedDisplay" class="text-primary">0</strong> <strong><?= $e($itemUnit) ?></strong></span>
          </div>
        </div>
      <?php endif; ?>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Nhân viên kho (NVK) thực hiện <span class="text-danger">*</span></label>
        <select name="maNhanVienThucHien" id="workerSelect" class="form-select" required>
          <option value="">-- Chọn nhân viên kho --</option>
          <?php foreach ($workers as $idx => $w):
            $sel = $maNVK !== '' ? ($maNVK === $w['maNhanVien']) : ($idx === 0);
          ?>
            <option value="<?= $e($w['maNhanVien']) ?>" <?= $sel ? 'selected' : '' ?>>
              <?= $e($w['hoTen']) ?> (<?= $e($w['maNhanVien']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-8">
        <label class="form-label fw-semibold small">Ghi chú lệnh điều phối</label>
        <input type="text" name="ghiChu" class="form-control" maxlength="500"
               placeholder="Ghi chú thêm cho nhân viên kho (tùy chọn)" value="<?= $e($ghiChu) ?>">
      </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2">
      <a href="?route=dieu-phoi/index" class="btn btn-danger" onclick="return confirmCancel(event)">Hủy</a>
      <button type="button" class="btn btn-success" onclick="submitDispatch()" <?= ($inboundReq && !$qcReady) ? 'disabled' : '' ?>>
        <i class="bi bi-check2-circle me-1"></i>Xác nhận điều phối
      </button>
    </div>
  </form>
</div>

<script>
const MSG_EMPTY_REQ = <?= json_encode(Messages::DP_ALT_3_1_EMPTY_REQ, JSON_UNESCAPED_UNICODE) ?>;
const MSG_CAPACITY = <?= json_encode(Messages::DP_ALT_9_1_CAPACITY, JSON_UNESCAPED_UNICODE) ?>;
const MSG_BIN_UNSUITABLE = <?= json_encode(Messages::DP_ALT_12_1_BIN_UNSUITABLE, JSON_UNESCAPED_UNICODE) ?>;
const MSG_CONFIRM_CANCEL = <?= json_encode(Messages::DP_CONFIRM_CANCEL, JSON_UNESCAPED_UNICODE) ?>;
const QC_READY = <?= json_encode($qcReady) ?>;

function onReqSelectChange(reqId) {
  if (reqId) {
    window.location.href = '?route=dieu-phoi/create&req_id=' + encodeURIComponent(reqId);
  } else {
    window.location.href = '?route=dieu-phoi/create';
  }
}

function onKhoSelectChange(khoId) {
  const reqId = document.getElementById('hiddenReqInput').value;
  if (!reqId) {
    alert(MSG_EMPTY_REQ);
    return;
  }
  const sel = document.getElementById('khoSelect');
  const opt = sel && sel.selectedIndex > 0 ? sel.options[sel.selectedIndex] : null;
  if (opt && opt.dataset.enough === '0') {
    alert(MSG_CAPACITY);
    return;
  }
  if (khoId) {
    window.location.href = '?route=dieu-phoi/create&req_id=' + encodeURIComponent(reqId) + '&kho_id=' + encodeURIComponent(khoId);
  }
}

function updateAllocatedSummary() {
  const el = document.getElementById('totalAllocatedDisplay');
  if (!el) return;
  let total = 0;
  document.querySelectorAll('.alloc-qty-input').forEach(inp => {
    const v = parseFloat(inp.value || '0');
    if (Number.isFinite(v) && v > 0) total += v;
  });
  el.textContent = typeof window.formatSo === 'function'
    ? window.formatSo(total)
    : (Math.round(total * 100) / 100).toLocaleString('vi-VN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

document.querySelectorAll('.alloc-qty-input').forEach(inp => {
  inp.addEventListener('input', updateAllocatedSummary);
});
updateAllocatedSummary();

function triggerSuggestPositions() {
  document.getElementById('formActionInput').value = 'suggest';
  document.getElementById('dispatchForm').submit();
}

function submitDispatch() {
  const reqId = document.getElementById('hiddenReqInput').value;
  if (!reqId) {
    alert(MSG_EMPTY_REQ);
    return;
  }
  if (!QC_READY) {
    alert('Hàng chưa đạt chuẩn kiểm định QA/QC, không thể phát lệnh điều phối nhập kho!');
    return;
  }
  const khoSel = document.getElementById('khoSelect');
  if (!khoSel || !khoSel.value) {
    alert(MSG_CAPACITY);
    return;
  }
  const khoOpt = khoSel.options ? khoSel.options[khoSel.selectedIndex] : null;
  if (khoOpt && khoOpt.dataset && khoOpt.dataset.enough === '0') {
    alert(MSG_CAPACITY);
    return;
  }

  const inputs = document.querySelectorAll('.alloc-qty-input');
  const sumBySkuLot = {};
  const needBySkuLot = {};
  let totalRows = 0;

  for (const inp of inputs) {
    const qty = parseFloat(inp.value || '0') || 0;
    if (qty <= 0) continue;
    const max = parseFloat(inp.dataset.max || '0') || 0;
    if (qty > max + 0.0001) {
      alert(MSG_BIN_UNSUITABLE);
      inp.focus();
      return;
    }
    const key = inp.dataset.sku + '::' + inp.dataset.lot;
    sumBySkuLot[key] = (sumBySkuLot[key] || 0) + qty;
    needBySkuLot[key] = parseFloat(inp.dataset.need || '0') || 0;
    totalRows++;
  }

  if (totalRows === 0) {
    alert(MSG_BIN_UNSUITABLE);
    return;
  }
  for (const key of Object.keys(needBySkuLot)) {
    if (Math.abs((sumBySkuLot[key] || 0) - needBySkuLot[key]) > 0.001) {
      alert('Tổng số lượng phân bổ vào các ô chưa khớp số lượng cần nhập.');
      return;
    }
  }

  const worker = document.getElementById('workerSelect');
  if (!worker || !worker.value) {
    alert('Vui lòng chọn nhân viên kho thực hiện.');
    if (worker) worker.focus();
    return;
  }

  document.getElementById('formActionInput').value = 'save';
  document.getElementById('dispatchForm').submit();
}

function confirmCancel(e) {
  if (!confirm(MSG_CONFIRM_CANCEL)) {
    e.preventDefault();
    return false;
  }
  return true;
}
</script>
