<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = $old ?? [];
$warehouses = $warehouses ?? [];
$products = $products ?? [];
$productionOrders = $productionOrders ?? [];
$salesOrders = $salesOrders ?? [];
$fefoLots = $fefoLots ?? [];

$oldItems = [];
if (!empty($old['items']) && is_array($old['items'])) {
    $oldItems = array_values($old['items']);
} elseif (!empty($old['maSKU']) || !empty($old['maLo']) || !empty($old['soLuong'])) {
    $oldItems = [[
        'maSKU'   => $old['maSKU'] ?? '',
        'maLo'    => $old['maLo'] ?? '',
        'soLuong' => $old['soLuong'] ?? '',
    ]];
}
if (empty($oldItems)) {
    $oldItems = [['maSKU' => '', 'maLo' => '', 'soLuong' => '']];
}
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
    <div class="card-body">
      <div class="row g-3 mb-3">
        <div class="col-md-3">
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

        <div class="col-md-3" id="refCol">
          <label class="form-label fw-semibold small">Mã chứng từ nguồn</label>
          <select name="maChungTuThamChieu" id="refSelect" class="form-select">
            <option value="">-- Xuất tự do (Không qua chứng từ nguồn) --</option>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold small" id="khoSelectLabel">Kho xuất <span class="text-danger">*</span></label>
          <select name="maKho" id="khoSelect" class="form-select" required>
            <option value="">-- Chọn kho --</option>
            <?php foreach ($warehouses as $wh): ?>
              <option value="<?= $e($wh['maKho']) ?>" data-type="<?= $e($wh['loaiKho'] ?? '') ?>"
                      <?= ($old['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
                <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3 d-none" id="destKhoCol">
          <label class="form-label fw-semibold small">Kho đích <span class="text-danger">*</span></label>
          <select name="maKhoDich" id="destKhoSelect" class="form-select" disabled>
            <option value="">-- Chọn kho đích --</option>
            <?php foreach ($warehouses as $wh): ?>
              <option value="<?= $e($wh['maKho']) ?>" data-type="<?= $e($wh['loaiKho'] ?? '') ?>"
                      <?= ($old['maKhoDich'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
                <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-12">
          <label class="form-label fw-semibold small">Ghi chú</label>
          <input type="text" name="ghiChu" class="form-control" maxlength="1000"
                 value="<?= $e($old['ghiChu'] ?? '') ?>" placeholder="Ghi chú thêm (nếu có)">
        </div>
      </div>

      <div id="khoChangeNotice" class="alert alert-warning py-2 px-3 small d-none mb-3"></div>

      <!-- BẢNG DÒNG HÀNG XUẤT -->
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-bold small text-dark"><i class="bi bi-list-ul me-1 text-primary"></i>Danh sách mặt hàng xuất kho</span>
        <button type="button" class="btn btn-outline-primary btn-sm" id="addExportRowBtn">
          <i class="bi bi-plus-lg me-1"></i>+ Thêm mặt hàng
        </button>
      </div>

      <div class="table-responsive border rounded bg-white">
        <table class="table table-sm align-middle mb-0" id="exportItemsTable">
          <thead class="table-light small">
            <tr>
              <th style="width:30%;">Mặt hàng / SKU <span class="text-danger">*</span></th>
              <th style="width:28%;">Mã lô (FEFO) <span class="text-danger">*</span></th>
              <th style="width:12%;">Hạn sử dụng</th>
              <th style="width:12%;">Tồn khả dụng</th>
              <th style="width:14%;">Số lượng <span class="text-danger">*</span></th>
              <th style="width:4%;" class="text-center">Xóa</th>
            </tr>
          </thead>
          <tbody id="exportItemsBody"></tbody>
        </table>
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
  const products = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
  const productionOrders = <?= json_encode($productionOrders, JSON_UNESCAPED_UNICODE) ?>;
  const salesOrders = <?= json_encode($salesOrders, JSON_UNESCAPED_UNICODE) ?>;
  const fefoLots = <?= json_encode($fefoLots, JSON_UNESCAPED_UNICODE) ?>;
  const oldRef = <?= json_encode((string) ($old['maChungTuThamChieu'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const oldItems = <?= json_encode($oldItems, JSON_UNESCAPED_UNICODE) ?>;

  const form = document.getElementById('createExportForm');
  const exportType = document.getElementById('exportType');
  const refCol = document.getElementById('refCol');
  const refSelect = document.getElementById('refSelect');
  const khoSelect = document.getElementById('khoSelect');
  const khoSelectLabel = document.getElementById('khoSelectLabel');
  const destKhoCol = document.getElementById('destKhoCol');
  const destKhoSelect = document.getElementById('destKhoSelect');
  const khoChangeNotice = document.getElementById('khoChangeNotice');
  const itemsBody = document.getElementById('exportItemsBody');
  const addRowBtn = document.getElementById('addExportRowBtn');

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

  function toggleTransferFields() {
    const isTransfer = exportType.value === 'XUAT_CHUYEN_KHO';
    refCol.classList.toggle('d-none', isTransfer);
    refSelect.disabled = isTransfer;
    destKhoCol.classList.toggle('d-none', !isTransfer);
    destKhoSelect.disabled = !isTransfer;
    destKhoSelect.required = isTransfer;
    khoSelectLabel.innerHTML = (isTransfer ? 'Kho nguồn' : 'Kho xuất') + ' <span class="text-danger">*</span>';
    refreshDestKhoOptions();
  }

  function refreshDestKhoOptions() {
    const srcKho = khoSelect.value;
    Array.from(destKhoSelect.options).forEach(opt => {
      if (!opt.value) return;
      const same = opt.value === srcKho;
      opt.hidden = same;
      opt.disabled = same;
    });
    if (destKhoSelect.value && destKhoSelect.value === srcKho) {
      destKhoSelect.value = '';
    }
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
        opt.textContent = `${o.maChungTu} — ${o.maSKU}: ${o.tenHang} (Cần xuất: ${window.formatSo ? window.formatSo(o.soLuongCanXuat) : formatQty(o.soLuongCanXuat)} ${o.donViTinh})`;
        refSelect.appendChild(opt);
      });
    } else if (type === 'XUAT_BAN_HANG') {
      salesOrders.forEach(o => {
        const opt = document.createElement('option');
        opt.value = o.maChungTu;
        opt.dataset.sku = o.maSKU;
        opt.dataset.qty = o.soLuongCanXuat;
        opt.textContent = `${o.maChungTu} — ${o.maSKU}: ${o.tenHang} (Đặt: ${window.formatSo ? window.formatSo(o.soLuongCanXuat) : formatQty(o.soLuongCanXuat)} ${o.donViTinh})`;
        refSelect.appendChild(opt);
      });
    }
    if (oldRef) {
      const matched = Array.from(refSelect.options).find(opt => opt.value === oldRef);
      if (matched) matched.selected = true;
    }
  }

  function reindexRows() {
    const rows = Array.from(itemsBody.querySelectorAll('tr'));
    rows.forEach((tr, idx) => {
      tr.querySelector('.row-sku').name = `items[${idx}][maSKU]`;
      tr.querySelector('.row-lot').name = `items[${idx}][maLo]`;
      tr.querySelector('.row-qty').name = `items[${idx}][soLuong]`;
      const rmBtn = tr.querySelector('.btn-remove-row');
      if (rmBtn) rmBtn.disabled = rows.length <= 1;
    });
  }

  function refreshRowSkus(tr) {
    const skuSel = tr.querySelector('.row-sku');
    const selectedKho = khoSelect.value;
    const availableSkus = new Set(
      fefoLots
        .filter(l => (!selectedKho || l.maKho === selectedKho) && parseFloat(l.tongKhaDung) > 0)
        .map(l => l.maSKU)
    );
    Array.from(skuSel.options).forEach(opt => {
      if (!opt.value) {
        opt.hidden = false;
        opt.disabled = false;
        return;
      }
      const ok = availableSkus.has(opt.value);
      opt.hidden = !ok;
      opt.disabled = !ok;
    });
    if (skuSel.value && !availableSkus.has(skuSel.value)) {
      skuSel.value = '';
    }
  }

  function refreshRowLots(tr, preferredLot = '', requestedQty = null) {
    const skuSel = tr.querySelector('.row-sku');
    const lotSel = tr.querySelector('.row-lot');
    const unitEl = tr.querySelector('.row-unit');
    const sku = skuSel.value;
    const skuOpt = skuSel.options[skuSel.selectedIndex];
    const unit = (skuOpt && skuOpt.dataset.unit) ? skuOpt.dataset.unit : 'đơn vị';
    unitEl.textContent = unit;

    const kho = khoSelect.value;
    const prevLot = preferredLot || lotSel.value;
    lotSel.innerHTML = '<option value="">-- Chọn lô khả dụng (FEFO) --</option>';

    if (!sku) {
      refreshRowLotMeta(tr);
      return;
    }

    const filtered = fefoLots.filter(l => l.maSKU === sku && (!kho || l.maKho === kho) && parseFloat(l.tongKhaDung) > 0);
    filtered.forEach((l, idx) => {
      const avail = parseFloat(l.tongKhaDung);
      const opt = document.createElement('option');
      opt.value = l.maLo;
      opt.dataset.kho = l.maKho;
      opt.dataset.hsd = l.ngayHetHan ? formatDateVi(l.ngayHetHan) : 'Không áp dụng';
      opt.dataset.avail = avail;
      const lotLabel = l.soLo ? `${l.soLo} (${l.maLo})` : l.maLo;
      const fefoTag = idx === 0 ? ' [FEFO ưu tiên]' : '';
      opt.textContent = `${lotLabel} — HSD: ${l.ngayHetHan ? formatDateVi(l.ngayHetHan) : '—'} (Khả dụng: ${window.formatSo ? window.formatSo(avail) : formatQty(avail)} ${unit})${fefoTag}`;
      lotSel.appendChild(opt);
    });

    if (prevLot && Array.from(lotSel.options).some(o => o.value === prevLot)) {
      lotSel.value = prevLot;
    } else if (filtered.length > 0) {
      lotSel.selectedIndex = 1;
    }
    refreshRowLotMeta(tr, requestedQty);
  }

  function refreshRowLotMeta(tr, requestedQty = null) {
    const lotSel = tr.querySelector('.row-lot');
    const skuSel = tr.querySelector('.row-sku');
    const hsdEl = tr.querySelector('.row-hsd');
    const availEl = tr.querySelector('.row-avail');
    const qtyEl = tr.querySelector('.row-qty');
    const opt = lotSel.options[lotSel.selectedIndex];
    const skuOpt = skuSel.options[skuSel.selectedIndex];
    const unit = (skuOpt && skuOpt.dataset.unit) ? skuOpt.dataset.unit : '';

    if (opt && opt.value) {
      hsdEl.value = opt.dataset.hsd || '';
      const maxAvail = parseFloat(opt.dataset.avail || '0');
      qtyEl.max = maxAvail;
      availEl.textContent = `${window.formatSo ? window.formatSo(maxAvail) : formatQty(maxAvail)} ${unit}`;
      availEl.className = 'row-avail small fw-semibold text-success';
      if (requestedQty !== null && Number.isFinite(requestedQty) && requestedQty > 0) {
        qtyEl.value = formatQty(Math.min(requestedQty, maxAvail));
      }
    } else {
      hsdEl.value = '';
      qtyEl.removeAttribute('max');
      availEl.textContent = skuSel.value ? 'Không có lô tại kho' : '—';
      availEl.className = skuSel.value ? 'row-avail small text-danger' : 'row-avail small text-muted';
    }
  }

  function addRow(init = {}) {
    const tr = document.createElement('tr');
    let skuOptions = '<option value="">-- Chọn mặt hàng --</option>';
    products.forEach(p => {
      const sel = init.maSKU === p.maSKU ? 'selected' : '';
      skuOptions += `<option value="${p.maSKU}" data-unit="${p.donViTinh}" data-kind="${p.loaiHang}" ${sel}>${p.maSKU} - ${p.tenHang} (${p.donViTinh})</option>`;
    });

    tr.innerHTML = `
      <td><select class="form-select form-select-sm row-sku" required>${skuOptions}</select></td>
      <td><select class="form-select form-select-sm row-lot" required><option value="">-- Chọn lô khả dụng (FEFO) --</option></select></td>
      <td><input type="text" class="form-control form-control-sm bg-light row-hsd" readonly placeholder="—"></td>
      <td><span class="row-avail small text-muted">—</span></td>
      <td>
        <div class="input-group input-group-sm">
          <input type="number" min="0.001" step="0.001" class="form-control row-qty" required value="${init.soLuong ?? ''}" placeholder="0">
          <span class="input-group-text bg-light row-unit">đơn vị</span>
        </div>
      </td>
      <td class="text-center">
        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-remove-row" title="Xóa dòng">&times;</button>
      </td>
    `;
    itemsBody.appendChild(tr);
    reindexRows();

    const skuSel = tr.querySelector('.row-sku');
    const lotSel = tr.querySelector('.row-lot');
    const rmBtn = tr.querySelector('.btn-remove-row');

    skuSel.addEventListener('change', () => {
      const hasInCurrentKho = khoSelect.value && fefoLots.some(l =>
        l.maSKU === skuSel.value && l.maKho === khoSelect.value && parseFloat(l.tongKhaDung) > 0
      );
      if (!hasInCurrentKho && skuSel.value && !khoSelect.value) {
        const bestKho = findBestKhoForSku(skuSel.value, exportType.value === 'XUAT_BAN_HANG');
        if (bestKho) {
          khoSelect.value = bestKho;
          refreshDestKhoOptions();
          Array.from(itemsBody.querySelectorAll('tr')).forEach(r => refreshRowSkus(r));
        }
      }
      refreshRowLots(tr);
    });
    lotSel.addEventListener('change', () => refreshRowLotMeta(tr));
    rmBtn.addEventListener('click', () => {
      if (itemsBody.querySelectorAll('tr').length <= 1) return;
      tr.remove();
      reindexRows();
    });

    refreshRowSkus(tr);
    refreshRowLots(tr, init.maLo || '');
    return tr;
  }

  exportType.addEventListener('change', () => {
    toggleTransferFields();
    refreshRefs();
  });

  refSelect.addEventListener('change', () => {
    const opt = refSelect.options[refSelect.selectedIndex];
    const firstRow = itemsBody.querySelector('tr') || addRow();
    if (opt && opt.value && opt.dataset.sku) {
      if (!khoSelect.value) {
        const bestKho = findBestKhoForSku(opt.dataset.sku, exportType.value === 'XUAT_BAN_HANG');
        if (bestKho) {
          khoSelect.value = bestKho;
          refreshDestKhoOptions();
        }
      }
      refreshRowSkus(firstRow);
      firstRow.querySelector('.row-sku').value = opt.dataset.sku;
      const reqQty = opt.dataset.qty ? parseFloat(opt.dataset.qty) : null;
      refreshRowLots(firstRow, '', reqQty);
    }
  });

  khoSelect.addEventListener('change', () => {
    refreshDestKhoOptions();
    const selectedKho = khoSelect.value;
    const validSkus = new Set(
      fefoLots.filter(l => (!selectedKho || l.maKho === selectedKho) && parseFloat(l.tongKhaDung) > 0).map(l => l.maSKU)
    );
    let removedCount = 0;
    const rows = Array.from(itemsBody.querySelectorAll('tr'));
    rows.forEach(tr => {
      const skuVal = tr.querySelector('.row-sku').value;
      if (skuVal && !validSkus.has(skuVal)) {
        removedCount++;
        tr.remove();
      }
    });
    if (itemsBody.querySelectorAll('tr').length === 0) {
      addRow();
    } else {
      reindexRows();
      Array.from(itemsBody.querySelectorAll('tr')).forEach(tr => {
        refreshRowSkus(tr);
        refreshRowLots(tr);
      });
    }
    if (removedCount > 0) {
      khoChangeNotice.textContent = `Đã xóa ${removedCount} dòng hàng không còn tồn khả dụng tại kho mới chọn.`;
      khoChangeNotice.classList.remove('d-none');
    } else {
      khoChangeNotice.classList.add('d-none');
    }
  });

  addRowBtn.addEventListener('click', () => addRow());

  form.addEventListener('submit', (e) => {
    const rows = Array.from(itemsBody.querySelectorAll('tr'));
    if (rows.length === 0) {
      e.preventDefault();
      alert('Phiếu xuất kho phải có ít nhất 1 mặt hàng.');
      return;
    }
    if (exportType.value === 'XUAT_CHUYEN_KHO') {
      if (!destKhoSelect.value) {
        e.preventDefault();
        alert('Vui lòng chọn Kho đích.');
        destKhoSelect.focus();
        return;
      }
      if (destKhoSelect.value === khoSelect.value) {
        e.preventDefault();
        alert('Kho đích phải khác kho nguồn.');
        destKhoSelect.focus();
        return;
      }
    }
    const seen = new Set();
    for (let i = 0; i < rows.length; i++) {
      const tr = rows[i];
      const sku = tr.querySelector('.row-sku').value;
      const lotSel = tr.querySelector('.row-lot');
      const opt = lotSel.options[lotSel.selectedIndex];
      const maxAvail = opt && opt.value ? parseFloat(opt.dataset.avail || '0') : 0;
      const qtyVal = parseFloat(tr.querySelector('.row-qty').value || '0');
      if (!sku || !opt || !opt.value || maxAvail <= 0) {
        e.preventDefault();
        alert(`Dòng ${i + 1}: Vui lòng chọn Mặt hàng và Mã lô xuất (FEFO) hợp lệ còn tồn khả dụng.`);
        lotSel.focus();
        return;
      }
      const key = `${sku}|${opt.value}`;
      if (seen.has(key)) {
        e.preventDefault();
        alert(`Dòng ${i + 1}: Trùng mặt hàng ${sku} và mã lô ${opt.value} trong cùng một phiếu.`);
        lotSel.focus();
        return;
      }
      seen.add(key);
      if (!Number.isFinite(qtyVal) || qtyVal <= 0) {
        e.preventDefault();
        alert(`Dòng ${i + 1}: Số lượng xuất phải lớn hơn 0.`);
        tr.querySelector('.row-qty').focus();
        return;
      }
      if (qtyVal > maxAvail + 0.0001) {
        e.preventDefault();
        alert(`Dòng ${i + 1}: Số lượng xuất (${window.formatSo ? window.formatSo(qtyVal) : formatQty(qtyVal)}) vượt quá tồn khả dụng của lô (${window.formatSo ? window.formatSo(maxAvail) : formatQty(maxAvail)}).`);
        tr.querySelector('.row-qty').focus();
        return;
      }
    }
  });

  toggleTransferFields();
  refreshRefs();
  oldItems.forEach(it => addRow(it));
})();
</script>
