<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = $old ?? [];
$warehouses = $warehouses ?? [];
$products = $products ?? [];
$productionOrders = $productionOrders ?? [];
$salesOrders = $salesOrders ?? [];
$fefoLots = $fefoLots ?? [];
?>
<div class="container-fluid p-4" style="background:#f8f9fa;min-height:75vh">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2 small">
      <li class="breadcrumb-item"><a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a></li>
      <li class="breadcrumb-item"><a href="?route=phieu-xuat/index" class="text-decoration-none">Phiếu xuất kho</a></li>
      <li class="breadcrumb-item active" aria-current="page">Lập phiếu xuất kho</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Lập phiếu xuất kho</h4>
    <a class="btn btn-outline-secondary btn-sm" href="?route=phieu-xuat/index">Quay về danh sách</a>
  </div>

  <form method="post" action="?route=phieu-xuat/create" class="card shadow-sm border-0" id="createExportForm">
    <?= Csrf::field() ?>
    <div class="card-body row g-3">
      <!-- HÀNG 1 -->
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Nguồn xuất <span class="text-danger">*</span></label>
        <select name="loaiXuat" id="exportType" class="form-select" required>
          <?php foreach ([
              'XUAT_SAN_XUAT'   => 'Xuất NVL cho Lệnh sản xuất',
              'XUAT_BAN_HANG'   => 'Xuất thành phẩm theo Đơn đặt hàng',
              'XUAT_CHUYEN_KHO' => 'Xuất điều chuyển / nội bộ',
          ] as $key => $label): ?>
            <option value="<?= $e($key) ?>" <?= ($old['loaiXuat'] ?? 'XUAT_SAN_XUAT') === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Mã chứng từ nguồn</label>
        <select name="maChungTuThamChieu" id="refSelect" class="form-select">
          <option value="">-- Xuất tự do (Không qua chứng từ nguồn) --</option>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Kho xuất <span class="text-danger">*</span></label>
        <select name="maKho" id="khoSelect" class="form-select" required>
          <option value="">-- Chọn kho xuất --</option>
          <?php foreach ($warehouses as $wh): ?>
            <option value="<?= $e($wh['maKho']) ?>" data-type="<?= $e($wh['loaiKho'] ?? '') ?>"
                    <?= ($old['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
              <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- HÀNG 2 -->
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Mặt hàng / SKU <span class="text-danger">*</span></label>
        <select name="maSKU" id="skuSelect" class="form-select" required>
          <option value="">-- Chọn mặt hàng --</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $e($p['maSKU']) ?>"
                    data-unit="<?= $e($p['donViTinh']) ?>"
                    data-kind="<?= $e($p['loaiHang']) ?>"
                    <?= ($old['maSKU'] ?? '') === $p['maSKU'] ? 'selected' : '' ?>>
              <?= $e($p['maSKU'] . ' - ' . $p['tenHang'] . ' (' . $p['donViTinh'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Mã lô xuất (Ưu tiên FEFO) <span class="text-danger">*</span></label>
        <select name="maLo" id="lotSelect" class="form-select" required>
          <option value="">-- Chọn lô khả dụng --</option>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold small">Hạn sử dụng</label>
        <input type="text" id="expiryReadonly" class="form-control bg-light" readonly placeholder="Tự động theo lô">
      </div>

      <!-- HÀNG 3 -->
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Số lượng xuất <span class="text-danger">*</span></label>
        <div class="input-group">
          <input type="number" min="0.001" step="0.001" name="soLuong" id="qtyInput"
                 required class="form-control" value="<?= $e($old['soLuong'] ?? '') ?>" placeholder="0">
          <span class="input-group-text bg-light fw-semibold" id="unitLabel">đơn vị</span>
        </div>
        <div class="form-text small" id="availHint"></div>
      </div>

      <div class="col-md-8">
        <label class="form-label fw-semibold small">Ghi chú</label>
        <input type="text" name="ghiChu" class="form-control" maxlength="1000"
               value="<?= $e($old['ghiChu'] ?? '') ?>" placeholder="Ghi chú thêm (nếu có)">
      </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2">
      <button type="button" class="btn btn-danger"
              onclick="if(confirm('Dữ liệu chưa lưu sẽ bị mất, bạn có chắc chắn muốn thoát?')) window.location='?route=phieu-xuat/index';">
        Hủy
      </button>
      <button type="submit" class="btn btn-success" id="submitExportBtn">
        <i class="bi bi-check2-circle me-1"></i>Tạo phiếu xuất kho
      </button>
    </div>
  </form>
</div>

<script>
(() => {
  const productionOrders = <?= json_encode($productionOrders, JSON_UNESCAPED_UNICODE) ?>;
  const salesOrders = <?= json_encode($salesOrders, JSON_UNESCAPED_UNICODE) ?>;
  const fefoLots = <?= json_encode($fefoLots, JSON_UNESCAPED_UNICODE) ?>;
  const oldRef = <?= json_encode((string) ($old['maChungTuThamChieu'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const oldLot = <?= json_encode((string) ($old['maLo'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const oldSku = <?= json_encode((string) ($old['maSKU'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;

  const form = document.getElementById('createExportForm');
  const exportType = document.getElementById('exportType');
  const refSelect = document.getElementById('refSelect');
  const khoSelect = document.getElementById('khoSelect');
  const skuSelect = document.getElementById('skuSelect');
  const lotSelect = document.getElementById('lotSelect');
  const expiryReadonly = document.getElementById('expiryReadonly');
  const qtyInput = document.getElementById('qtyInput');
  const unitLabel = document.getElementById('unitLabel');
  const availHint = document.getElementById('availHint');

  function formatQty(val) {
    const n = parseFloat(val);
    if (!Number.isFinite(n)) return '0';
    return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/\.?0+$/, '');
  }

  function formatDateVi(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') return 'Không áp dụng';
    const parts = isoDate.split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : isoDate;
  }

  function findBestKhoForSku(sku, preferFinishedGoods = false) {
    if (!sku) return '';
    const matches = fefoLots.filter(l => l.maSKU === sku && parseFloat(l.tongKhaDung) > 0);
    if (matches.length === 0) return '';
    if (preferFinishedGoods) {
      const tp = matches.find(l => l.loaiKho === 'KHO_THANH_PHAM' || (l.maKho && l.maKho.startsWith('K_TP')));
      if (tp) return tp.maKho;
    }
    return matches[0].maKho;
  }

  function refreshRefs() {
    const type = exportType.value;
    refSelect.innerHTML = '<option value="">-- Xuất tự do (Không qua chứng từ nguồn) --</option>';
    if (type === 'XUAT_SAN_XUAT') {
      productionOrders.forEach(o => {
        const opt = document.createElement('option');
        opt.value = o.maChungTu;
        opt.dataset.sku = o.maSKU;
        opt.dataset.qty = o.soLuongCanXuat;
        opt.textContent = `${o.maChungTu} — ${o.maSKU}: ${o.tenHang} (Cần xuất: ${formatQty(o.soLuongCanXuat)} ${o.donViTinh})`;
        refSelect.appendChild(opt);
      });
    } else if (type === 'XUAT_BAN_HANG') {
      salesOrders.forEach(o => {
        const opt = document.createElement('option');
        opt.value = o.maChungTu;
        opt.dataset.sku = o.maSKU;
        opt.dataset.qty = o.soLuongCanXuat;
        opt.textContent = `${o.maChungTu} — ${o.maSKU}: ${o.tenHang} (Đặt: ${formatQty(o.soLuongCanXuat)} ${o.donViTinh})`;
        refSelect.appendChild(opt);
      });
    }
    if (oldRef) {
      const matched = Array.from(refSelect.options).find(opt =>
        opt.value === oldRef && (!oldSku || opt.dataset.sku === oldSku)
      );
      if (matched) matched.selected = true;
    }
  }

  function refreshLots(requestedQty = null) {
    const sku = skuSelect.value;
    const skuOpt = skuSelect.options[skuSelect.selectedIndex];
    const unit = (skuOpt && skuOpt.dataset.unit) ? skuOpt.dataset.unit : 'đơn vị';
    unitLabel.textContent = unit;

    if (sku) {
      const hasLotInSelectedKho = khoSelect.value && fefoLots.some(l =>
        l.maSKU === sku && l.maKho === khoSelect.value && parseFloat(l.tongKhaDung) > 0
      );
      if (!hasLotInSelectedKho) {
        const bestKho = findBestKhoForSku(sku, exportType.value === 'XUAT_BAN_HANG');
        if (bestKho) khoSelect.value = bestKho;
      }
    }

    const kho = khoSelect.value;
    lotSelect.innerHTML = '<option value="">-- Chọn lô khả dụng (FEFO) --</option>';
    if (!sku) {
      expiryReadonly.value = '';
      availHint.textContent = '';
      qtyInput.removeAttribute('max');
      return;
    }

    const filtered = fefoLots.filter(l => {
      if (l.maSKU !== sku) return false;
      if (kho && l.maKho !== kho) return false;
      return parseFloat(l.tongKhaDung) > 0;
    });

    filtered.forEach((l, idx) => {
      const avail = parseFloat(l.tongKhaDung);
      const opt = document.createElement('option');
      opt.value = l.maLo;
      opt.dataset.kho = l.maKho;
      opt.dataset.hsd = l.ngayHetHan ? formatDateVi(l.ngayHetHan) : 'Không áp dụng';
      opt.dataset.avail = avail;
      const lotLabel = l.soLo ? `${l.soLo} (${l.maLo})` : l.maLo;
      const fefoTag = idx === 0 ? ' [FEFO ưu tiên]' : '';
      opt.textContent = `${lotLabel} — HSD: ${l.ngayHetHan ? formatDateVi(l.ngayHetHan) : '—'} (Khả dụng: ${formatQty(avail)} ${unit})${fefoTag}`;
      lotSelect.appendChild(opt);
    });

    if (oldLot && Array.from(lotSelect.options).some(o => o.value === oldLot)) {
      lotSelect.value = oldLot;
    } else if (filtered.length > 0) {
      lotSelect.selectedIndex = 1;
    }
    refreshLotMeta(requestedQty);
  }

  function refreshLotMeta(requestedQty = null) {
    const opt = lotSelect.options[lotSelect.selectedIndex];
    const skuOpt = skuSelect.options[skuSelect.selectedIndex];
    const unit = (skuOpt && skuOpt.dataset.unit) ? skuOpt.dataset.unit : '';
    if (opt && opt.value) {
      expiryReadonly.value = opt.dataset.hsd || '';
      const maxAvail = parseFloat(opt.dataset.avail || '0');
      qtyInput.max = maxAvail;
      availHint.className = 'form-text small text-muted';
      availHint.textContent = `Tồn khả dụng của lô: ${formatQty(maxAvail)} ${unit}`;
      if (!khoSelect.value && opt.dataset.kho) {
        khoSelect.value = opt.dataset.kho;
      }
      if (requestedQty !== null && Number.isFinite(requestedQty) && requestedQty > 0) {
        qtyInput.value = formatQty(Math.min(requestedQty, maxAvail));
      }
    } else {
      expiryReadonly.value = '';
      qtyInput.removeAttribute('max');
      availHint.className = 'form-text small text-danger';
      availHint.textContent = skuSelect.value ? 'Không có lô khả dụng tại kho đã chọn.' : '';
    }
  }

  exportType.addEventListener('change', () => {
    refreshRefs();
    refreshLots();
  });

  refSelect.addEventListener('change', () => {
    const opt = refSelect.options[refSelect.selectedIndex];
    if (opt && opt.value && opt.dataset.sku) {
      skuSelect.value = opt.dataset.sku;
      const bestKho = findBestKhoForSku(opt.dataset.sku, exportType.value === 'XUAT_BAN_HANG');
      if (bestKho) khoSelect.value = bestKho;
      const reqQty = opt.dataset.qty ? parseFloat(opt.dataset.qty) : null;
      refreshLots(reqQty);
    } else {
      qtyInput.value = '';
      refreshLots();
    }
  });

  khoSelect.addEventListener('change', () => refreshLots());
  skuSelect.addEventListener('change', () => {
    const bestKho = findBestKhoForSku(skuSelect.value, exportType.value === 'XUAT_BAN_HANG');
    if (bestKho) khoSelect.value = bestKho;
    refreshLots();
  });
  lotSelect.addEventListener('change', () => refreshLotMeta());

  form.addEventListener('submit', (e) => {
    const opt = lotSelect.options[lotSelect.selectedIndex];
    const maxAvail = opt && opt.value ? parseFloat(opt.dataset.avail || '0') : 0;
    const qtyVal = parseFloat(qtyInput.value || '0');
    if (!opt || !opt.value || maxAvail <= 0) {
      e.preventDefault();
      alert('Vui lòng chọn Mã lô xuất (FEFO) hợp lệ còn tồn khả dụng.');
      lotSelect.focus();
      return;
    }
    if (!Number.isFinite(qtyVal) || qtyVal <= 0) {
      e.preventDefault();
      alert('Số lượng xuất phải lớn hơn 0.');
      qtyInput.focus();
      return;
    }
    if (qtyVal > maxAvail + 0.0001) {
      e.preventDefault();
      alert(`Số lượng xuất (${formatQty(qtyVal)}) vượt quá tồn khả dụng của lô (${formatQty(maxAvail)}).`);
      qtyInput.focus();
    }
  });

  refreshRefs();
  refreshLots();
})();
</script>
