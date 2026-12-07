<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = $old ?? [];
$purchaseItems = $purchaseItems ?? [];
$productionItems = $productionItems ?? [];
$lots = $lots ?? [];
$products = $products ?? [];
$warehouse = $warehouse ?? [];
$transfers = $transfers ?? [];

$oldItems = [];
if (!empty($old['items']) && is_array($old['items'])) {
    $oldItems = array_values($old['items']);
} elseif (!empty($old['maSKU']) || !empty($old['maLo']) || !empty($old['soLuong'])) {
    $oldItems = [[
        'maSKU'      => $old['maSKU'] ?? '',
        'maLo'       => $old['maLo'] ?? '',
        'ngayHetHan' => $old['ngayHetHan'] ?? '',
        'soLuong'    => $old['soLuong'] ?? '',
    ]];
}
if (empty($oldItems)) {
    $oldItems = [['maSKU' => '', 'maLo' => '', 'ngayHetHan' => '', 'soLuong' => '']];
}
?>
<div class="container-fluid p-4" style="background:#f8f9fa;min-height:75vh">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2 small">
      <li class="breadcrumb-item">
        <?php if (!empty($isPlanRole)): ?>
          <a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a>
        <?php else: ?>
          <a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a>
        <?php endif; ?>
      </li>
      <li class="breadcrumb-item"><a href="?route=yeu-cau-nhap/index" class="text-decoration-none">Phiếu nhập kho</a></li>
      <li class="breadcrumb-item active" aria-current="page">Lập phiếu nhập kho</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Lập phiếu nhập kho</h4>
    <a class="btn btn-outline-secondary btn-sm" href="?route=yeu-cau-nhap/index">Quay về danh sách</a>
  </div>

  <form method="post" action="?route=yeu-cau-nhap/create" class="card shadow-sm border-0" id="createInboundForm">
    <?= Csrf::field() ?>
    <div class="card-body">
      <div class="row g-3 mb-3">
        <div class="col-md-3">
          <label class="form-label fw-semibold small">Nguồn nhập <span class="text-danger">*</span></label>
          <select name="loaiNguon" id="sourceType" class="form-select" required>
            <?php foreach ([
                'MUA_NVL'     => 'Mua nguyên vật liệu / bao bì',
                'SAN_XUAT'    => 'Nhập thành phẩm từ sản xuất',
                'TRA_VE_LOI'  => 'Hàng lỗi / hàng bị trả về (bắt buộc QC)',
                'DIEU_CHUYEN' => 'Nhập điều chuyển nội bộ',
            ] as $key => $label): ?>
              <option value="<?= $e($key) ?>" <?= ($old['loaiNguon'] ?? 'MUA_NVL') === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3" id="sourceSelectBox">
          <label class="form-label fw-semibold small">Mã chứng từ nguồn</label>
          <select name="maChungTuNguon" id="sourceSelect" class="form-select">
            <option value="">-- Nhập lô hàng trực tiếp (Không qua chứng từ nguồn) --</option>
          </select>
        </div>

        <div class="col-md-3 d-none" id="sourceTextBox">
          <label class="form-label fw-semibold small">Số biên bản / Nguồn trả <span class="text-danger">*</span></label>
          <input name="maChungTuNguon" id="sourceText" disabled maxlength="100" class="form-control"
                 value="<?= $e($old['maChungTuNguon'] ?? '') ?>" placeholder="Nhập số biên bản hoặc chứng từ trả về">
        </div>

        <div class="col-md-3 d-none" id="transferSourceKhoBox">
          <label class="form-label fw-semibold small">Kho nguồn <span class="text-danger">*</span></label>
          <select id="transferSourceKho" class="form-select" disabled>
            <option value="">-- Chọn kho nguồn --</option>
            <?php foreach ($warehouse as $wh): ?>
              <option value="<?= $e($wh['maKho']) ?>"><?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3 d-none" id="transferPdcBox">
          <label class="form-label fw-semibold small">Phiếu điều chuyển (Đang chuyển) <span class="text-danger">*</span></label>
          <select name="maChungTuNguon" id="transferPdcSelect" class="form-select" disabled>
            <option value="">-- Chọn phiếu điều chuyển --</option>
          </select>
        </div>

        <div class="col-md-3" id="warehouseCol">
          <label class="form-label fw-semibold small" id="warehouseLabel">Kho tiếp nhận <span class="text-danger">*</span></label>
          <select class="form-select" name="maKho" id="warehouseSelect" required>
            <option value="">-- Chọn kho tiếp nhận --</option>
            <?php foreach ($warehouse as $wh): ?>
              <option value="<?= $e($wh['maKho']) ?>" data-type="<?= $e($wh['loaiKho']) ?>"
                      <?= ($old['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
                <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <input type="hidden" name="maKho" id="warehouseHiddenInput" disabled value="">
        </div>

        <div class="col-md-12">
          <label class="form-label fw-semibold small">Ghi chú</label>
          <input name="ghiChu" class="form-control" maxlength="1500"
                 value="<?= $e($old['ghiChu'] ?? '') ?>" placeholder="Ghi chú thêm (nếu có)">
        </div>
      </div>

      <!-- BẢNG DÒNG HÀNG NHẬP -->
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-bold small text-dark"><i class="bi bi-list-ul me-1 text-primary"></i>Danh sách mặt hàng nhập kho</span>
        <button type="button" class="btn btn-outline-primary btn-sm" id="addInboundRowBtn">
          <i class="bi bi-plus-lg me-1"></i>+ Thêm mặt hàng
        </button>
      </div>

      <div class="table-responsive border rounded bg-white">
        <table class="table table-sm align-middle mb-0" id="inboundItemsTable">
          <thead class="table-light small">
            <tr>
              <th style="width:30%;">Mặt hàng / SKU <span class="text-danger">*</span></th>
              <th style="width:28%;">Mã lô <span class="text-danger">*</span></th>
              <th style="width:18%;">Hạn sử dụng</th>
              <th style="width:20%;">Số lượng <span class="text-danger">*</span></th>
              <th style="width:4%;" class="text-center">Xóa</th>
            </tr>
          </thead>
          <tbody id="inboundItemsBody"></tbody>
        </table>
      </div>
      <datalist id="lotDatalistGlobal"></datalist>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2">
      <button type="button" class="btn btn-danger"
              onclick="if(confirm('Dữ liệu chưa lưu sẽ bị mất, bạn có chắc chắn muốn thoát?')) window.location='?route=yeu-cau-nhap/index';">
        Hủy
      </button>
      <button type="submit" class="btn btn-success" id="submitInboundBtn">
        <i class="bi bi-send me-1"></i>Gửi kiểm định QC
      </button>
    </div>
  </form>
</div>

<script>
(() => {
  const products = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
  const purchaseItems = <?= json_encode($purchaseItems, JSON_UNESCAPED_UNICODE) ?>;
  const productionItems = <?= json_encode($productionItems, JSON_UNESCAPED_UNICODE) ?>;
  const allLots = <?= json_encode($lots, JSON_UNESCAPED_UNICODE) ?>;
  const transfers = <?= json_encode($transfers, JSON_UNESCAPED_UNICODE) ?>;
  const oldSource = <?= json_encode((string) ($old['maChungTuNguon'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const oldItems = <?= json_encode($oldItems, JSON_UNESCAPED_UNICODE) ?>;
  const yymm = <?= json_encode(date('ym')) ?>;

  const sourceType = document.getElementById('sourceType');
  const sourceSelectBox = document.getElementById('sourceSelectBox');
  const sourceTextBox = document.getElementById('sourceTextBox');
  const sourceSelect = document.getElementById('sourceSelect');
  const sourceText = document.getElementById('sourceText');
  const transferSourceKhoBox = document.getElementById('transferSourceKhoBox');
  const transferSourceKho = document.getElementById('transferSourceKho');
  const transferPdcBox = document.getElementById('transferPdcBox');
  const transferPdcSelect = document.getElementById('transferPdcSelect');
  const warehouseLabel = document.getElementById('warehouseLabel');
  const warehouseSelect = document.getElementById('warehouseSelect');
  const warehouseHiddenInput = document.getElementById('warehouseHiddenInput');
  const itemsBody = document.getElementById('inboundItemsBody');
  const addRowBtn = document.getElementById('addInboundRowBtn');

  function formatQty(val) {
    const n = parseFloat(val);
    if (!Number.isFinite(n)) return '0';
    return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/\.?0+$/, '');
  }

  function autoSelectWarehouse(loaiHang) {
    if (!loaiHang || sourceType.value === 'DIEU_CHUYEN') return;
    let targetType = 'KHO_NVL';
    if (loaiHang === 'THANH_PHAM') targetType = 'KHO_THANH_PHAM';
    else if (loaiHang === 'BAO_BI') targetType = 'KHO_BAO_BI';
    else if (sourceType.value === 'TRA_VE_LOI') targetType = 'KHO_CACH_LY';
    const curOpt = warehouseSelect.options[warehouseSelect.selectedIndex];
    if (curOpt && curOpt.value && curOpt.dataset.type === targetType) return;
    for (const opt of warehouseSelect.options) {
      if (opt.value && opt.dataset.type === targetType) {
        warehouseSelect.value = opt.value;
        break;
      }
    }
  }

  function reindexRows() {
    const isTransfer = sourceType.value === 'DIEU_CHUYEN';
    const rows = Array.from(itemsBody.querySelectorAll('tr'));
    rows.forEach((tr, idx) => {
      tr.querySelector('.row-sku').name = `items[${idx}][maSKU]`;
      tr.querySelector('.row-lot').name = `items[${idx}][maLo]`;
      tr.querySelector('.row-expiry').name = `items[${idx}][ngayHetHan]`;
      tr.querySelector('.row-qty').name = `items[${idx}][soLuong]`;
      const rmBtn = tr.querySelector('.btn-remove-row');
      if (rmBtn) rmBtn.disabled = isTransfer || rows.length <= 1;
    });
  }

  function refreshRowMeta(tr) {
    const isTransfer = sourceType.value === 'DIEU_CHUYEN';
    const skuSel = tr.querySelector('.row-sku');
    const lotInput = tr.querySelector('.row-lot');
    const expInput = tr.querySelector('.row-expiry');
    const unitEl = tr.querySelector('.row-unit');
    const opt = skuSel.options[skuSel.selectedIndex];
    const sku = skuSel.value;
    unitEl.textContent = (opt && opt.dataset.unit) ? opt.dataset.unit : 'đơn vị';

    if (isTransfer) {
      expInput.readOnly = true;
      expInput.required = false;
      return;
    }

    const hasHsd = opt && opt.dataset.hsd === '1';
    const lotVal = lotInput.value.trim();
    const matched = (sourceType.value !== 'TRA_VE_LOI' && sku && lotVal)
      ? allLots.find(l => l.maSKU === sku && l.maLo === lotVal)
      : null;
    if (matched) {
      expInput.value = matched.ngayHetHan || '';
      expInput.readOnly = true;
      expInput.required = false;
    } else {
      expInput.readOnly = false;
      expInput.required = !!hasHsd;
    }
  }

  function addRow(init = {}, readOnlyMode = false) {
    const tr = document.createElement('tr');
    let skuOptions = '<option value="">-- Chọn mặt hàng --</option>';
    products.forEach(p => {
      const sel = init.maSKU === p.maSKU ? 'selected' : '';
      skuOptions += `<option value="${p.maSKU}" data-kind="${p.loaiHang}" data-unit="${p.donViTinh}" data-hsd="${p.coHanSuDung ? 1 : 0}" ${sel}>${p.maSKU} - ${p.tenHang} (${p.donViTinh})</option>`;
    });

    const dlId = 'lotDl_' + Math.random().toString(36).slice(2, 8);
    tr.innerHTML = `
      <td>
        <select class="form-select form-select-sm row-sku" required ${readOnlyMode ? 'disabled' : ''}>${skuOptions}</select>
        ${readOnlyMode ? `<input type="hidden" class="row-sku-hidden" value="${init.maSKU ?? ''}">` : ''}
      </td>
      <td>
        <div class="input-group input-group-sm">
          <input class="form-control row-lot" list="${dlId}" maxlength="30" required autocomplete="off"
                 value="${init.maLo ?? ''}" placeholder="Chọn/nhập mã lô" ${readOnlyMode ? 'readonly' : ''}>
          <button type="button" class="btn btn-outline-primary btn-gen-lot ${readOnlyMode ? 'd-none' : ''}" title="Tự sinh mã lô">
            <i class="bi bi-magic"></i>
          </button>
        </div>
        <datalist id="${dlId}"></datalist>
      </td>
      <td><input type="date" class="form-control form-control-sm row-expiry" value="${init.ngayHetHan ?? ''}" ${readOnlyMode ? 'readonly' : ''}></td>
      <td>
        <div class="input-group input-group-sm">
          <input type="number" min="0.001" max="999999999999.999" step="0.001" class="form-control row-qty" required
                 value="${init.soLuong ?? ''}" placeholder="0" ${readOnlyMode ? 'readonly' : ''}>
          <span class="input-group-text bg-light row-unit">đơn vị</span>
        </div>
      </td>
      <td class="text-center">
        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-remove-row ${readOnlyMode ? 'd-none' : ''}" title="Xóa dòng">&times;</button>
      </td>
    `;
    itemsBody.appendChild(tr);
    reindexRows();

    const skuSel = tr.querySelector('.row-sku');
    const lotInput = tr.querySelector('.row-lot');
    const dlEl = tr.querySelector('datalist');
    const genBtn = tr.querySelector('.btn-gen-lot');
    const rmBtn = tr.querySelector('.btn-remove-row');

    function populateRowDatalist() {
      dlEl.innerHTML = '';
      if (skuSel.value && sourceType.value !== 'TRA_VE_LOI' && sourceType.value !== 'DIEU_CHUYEN') {
        allLots.filter(l => l.maSKU === skuSel.value).forEach(l => {
          const o = document.createElement('option');
          o.value = l.maLo;
          o.label = l.ngayHetHan ? `HSD: ${l.ngayHetHan} (${l.trangThaiChatLuong})` : l.trangThaiChatLuong;
          dlEl.appendChild(o);
        });
      }
    }

    skuSel.addEventListener('change', () => {
      const opt = skuSel.options[skuSel.selectedIndex];
      if (opt && opt.dataset.kind) autoSelectWarehouse(opt.dataset.kind);
      populateRowDatalist();
      refreshRowMeta(tr);
    });
    lotInput.addEventListener('input', () => refreshRowMeta(tr));
    lotInput.addEventListener('change', () => refreshRowMeta(tr));
    if (genBtn) {
      genBtn.addEventListener('click', () => {
        const sku = skuSel.value || 'SKU';
        const prefix = `LOT-${sku}-${yymm}-`;
        let seq = 1;
        const existingNums = allLots
          .filter(l => l.maLo.startsWith(prefix))
          .map(l => parseInt(l.maLo.slice(prefix.length), 10))
          .filter(n => Number.isFinite(n));
        // Also avoid collisions with other rows in the same table
        const rowLots = Array.from(itemsBody.querySelectorAll('.row-lot')).map(i => i.value);
        while (existingNums.includes(seq) || rowLots.includes(prefix + String(seq).padStart(2, '0'))) {
          seq++;
        }
        lotInput.value = prefix + String(seq).padStart(2, '0');
        refreshRowMeta(tr);
      });
    }
    if (rmBtn) {
      rmBtn.addEventListener('click', () => {
        if (itemsBody.querySelectorAll('tr').length <= 1) return;
        tr.remove();
        reindexRows();
      });
    }

    populateRowDatalist();
    refreshRowMeta(tr);
    return tr;
  }

  function refreshTransferPdcs() {
    const srcKho = transferSourceKho.value;
    const prevPdc = transferPdcSelect.value || oldSource;
    transferPdcSelect.innerHTML = '<option value="">-- Chọn phiếu điều chuyển --</option>';
    transfers
      .filter(t => !srcKho || t.maKhoXuat === srcKho)
      .forEach(t => {
        const opt = document.createElement('option');
        opt.value = t.maPhieuDieuChuyen;
        opt.textContent = `${t.maPhieuDieuChuyen} (${t.maKhoXuat} → ${t.maKhoNhap} · ${t.items.length} mặt hàng)`;
        transferPdcSelect.appendChild(opt);
      });
    if (prevPdc && Array.from(transferPdcSelect.options).some(o => o.value === prevPdc)) {
      transferPdcSelect.value = prevPdc;
    }
    applySelectedPdc();
  }

  function applySelectedPdc() {
    if (sourceType.value !== 'DIEU_CHUYEN') return;
    const pdcId = transferPdcSelect.value;
    const trObj = transfers.find(t => t.maPhieuDieuChuyen === pdcId);
    itemsBody.innerHTML = '';
    if (trObj) {
      warehouseSelect.value = trObj.maKhoNhap;
      warehouseHiddenInput.value = trObj.maKhoNhap;
      trObj.items.forEach(it => {
        addRow({
          maSKU: it.maSKU,
          maLo: it.maLo,
          ngayHetHan: it.ngayHetHan || '',
          soLuong: formatQty(it.soLuong),
        }, true);
      });
    } else {
      warehouseSelect.value = '';
      warehouseHiddenInput.value = '';
    }
  }

  function refreshSourceOptions() {
    const kind = sourceType.value;
    const isReturn = kind === 'TRA_VE_LOI';
    const isTransfer = kind === 'DIEU_CHUYEN';

    sourceSelectBox.classList.toggle('d-none', isReturn || isTransfer);
    sourceSelect.disabled = isReturn || isTransfer;

    sourceTextBox.classList.toggle('d-none', !isReturn);
    sourceText.disabled = !isReturn;
    sourceText.required = isReturn;

    transferSourceKhoBox.classList.toggle('d-none', !isTransfer);
    transferSourceKho.disabled = !isTransfer;
    transferSourceKho.required = isTransfer;

    transferPdcBox.classList.toggle('d-none', !isTransfer);
    transferPdcSelect.disabled = !isTransfer;
    transferPdcSelect.required = isTransfer;

    addRowBtn.classList.toggle('d-none', isTransfer);

    if (isTransfer) {
      warehouseLabel.innerHTML = 'Kho đích (Tự điền) <span class="text-danger">*</span>';
      warehouseSelect.disabled = true;
      warehouseHiddenInput.disabled = false;
      refreshTransferPdcs();
      return;
    }

    warehouseLabel.innerHTML = 'Kho tiếp nhận <span class="text-danger">*</span>';
    warehouseSelect.disabled = false;
    warehouseHiddenInput.disabled = true;

    if (isReturn) return;

    const list = kind === 'MUA_NVL' ? purchaseItems : productionItems;
    const prevVal = sourceSelect.value || oldSource;
    sourceSelect.innerHTML = '<option value="">-- Nhập lô hàng trực tiếp (Không qua chứng từ nguồn) --</option>';
    list.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item.maChungTu;
      opt.dataset.sku = item.maSKU;
      opt.dataset.qty = item.soLuongConLai;
      opt.dataset.kind = item.loaiHang;
      const qtyText = window.formatSo ? window.formatSo(item.soLuongConLai) : formatQty(item.soLuongConLai);
      opt.textContent = kind === 'MUA_NVL'
        ? `${item.maChungTu} — ${item.tenHang} (Còn chờ nhập: ${qtyText} ${item.donViTinh})`
        : `${item.maChungTu} — ${item.tenHang} (${qtyText} ${item.donViTinh})`;
      sourceSelect.appendChild(opt);
    });
    if (prevVal) {
      for (const opt of sourceSelect.options) {
        if (opt.value === prevVal) { sourceSelect.value = prevVal; break; }
      }
    }
  }

  sourceType.addEventListener('change', () => {
    const wasTransfer = itemsBody.querySelector('.row-sku')?.disabled;
    refreshSourceOptions();
    if (sourceType.value !== 'DIEU_CHUYEN' && (wasTransfer || itemsBody.querySelectorAll('tr').length === 0)) {
      itemsBody.innerHTML = '';
      addRow();
    }
  });

  transferSourceKho.addEventListener('change', refreshTransferPdcs);
  transferPdcSelect.addEventListener('change', applySelectedPdc);

  sourceSelect.addEventListener('change', () => {
    const opt = sourceSelect.options[sourceSelect.selectedIndex];
    const firstRow = itemsBody.querySelector('tr') || addRow();
    if (opt && opt.value && opt.dataset.sku) {
      firstRow.querySelector('.row-sku').value = opt.dataset.sku;
      if (parseFloat(opt.dataset.qty) > 0) firstRow.querySelector('.row-qty').value = formatQty(opt.dataset.qty);
      autoSelectWarehouse(opt.dataset.kind);
      refreshRowMeta(firstRow);
    }
  });

  addRowBtn.addEventListener('click', () => addRow());

  refreshSourceOptions();
  if (sourceType.value !== 'DIEU_CHUYEN') {
    oldItems.forEach(it => addRow(it, false));
  }
})();
</script>
