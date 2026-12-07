<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = $old ?? [];
$purchaseItems = $purchaseItems ?? [];
$productionItems = $productionItems ?? [];
$lots = $lots ?? [];
$products = $products ?? [];
$warehouse = $warehouse ?? [];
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
      <li class="breadcrumb-item"><a href="?route=de-nghi-dieu-phoi/index" class="text-decoration-none">Đề nghị nhập kho &amp; điều phối</a></li>
      <li class="breadcrumb-item active" aria-current="page">Lập đề nghị mới</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Lập đề nghị nhập kho &amp; điều phối</h4>
    <a class="btn btn-outline-secondary btn-sm" href="?route=de-nghi-dieu-phoi/index">Quay về danh sách</a>
  </div>

  <form method="post" action="?route=de-nghi-dieu-phoi/create" class="card shadow-sm border-0">
    <?= Csrf::field() ?>
    <div class="card-body row g-3">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Nguồn nhập <span class="text-danger">*</span></label>
        <select name="loaiNguon" id="sourceType" class="form-select" required>
          <?php foreach ([
              'MUA_NVL' => 'Mua nguyên vật liệu / bao bì',
              'SAN_XUAT' => 'Nhập thành phẩm từ sản xuất',
              'TRA_VE_LOI' => 'Hàng lỗi / hàng bị trả về (bắt buộc QC)',
          ] as $key => $label): ?>
            <option value="<?= $e($key) ?>" <?= ($old['loaiNguon'] ?? 'MUA_NVL') === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4" id="sourceSelectBox">
        <label class="form-label fw-semibold">Mã chứng từ nguồn</label>
        <select name="maChungTuNguon" id="sourceSelect" class="form-select">
          <option value="">-- Nhập lô hàng trực tiếp (Không qua chứng từ nguồn) --</option>
        </select>
      </div>

      <div class="col-md-4 d-none" id="sourceTextBox">
        <label class="form-label fw-semibold">Số biên bản / Nguồn trả <span class="text-danger">*</span></label>
        <input name="maChungTuNguon" id="sourceText" disabled maxlength="100" class="form-control"
               value="<?= $e($old['maChungTuNguon'] ?? '') ?>" placeholder="Nhập số biên bản hoặc chứng từ trả về">
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold">Kho dự kiến <span class="text-danger">*</span></label>
        <select class="form-select" name="maKho" id="warehouseSelect" required>
          <option value="">-- Chọn kho đúng loại hàng --</option>
          <?php foreach ($warehouse as $wh): ?>
            <option value="<?= $e($wh['maKho']) ?>" data-type="<?= $e($wh['loaiKho']) ?>"
                    <?= ($old['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
              <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold">Mặt hàng / SKU <span class="text-danger">*</span></label>
        <select class="form-select" name="maSKU" id="productSku" required>
          <option value="">-- Chọn mặt hàng --</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $e($p['maSKU']) ?>"
                    data-kind="<?= $e($p['loaiHang']) ?>"
                    data-unit="<?= $e($p['donViTinh']) ?>"
                    data-hsd="<?= (int) ($p['coHanSuDung'] ?? 0) ?>"
                    <?= ($old['maSKU'] ?? '') === $p['maSKU'] ? 'selected' : '' ?>>
              <?= $e($p['maSKU'] . ' - ' . $p['tenHang'] . ' (' . $p['donViTinh'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-4">
        <div class="d-flex justify-content-between align-items-center" style="margin-bottom:4px;min-height:17px;">
          <label class="form-label fw-semibold mb-0">Mã lô <span class="text-danger">*</span></label>
          <button type="button" class="btn btn-outline-primary btn-sm" id="btnGenLot" style="height:auto;line-height:1.15;padding:1px 7px;font-size:11.5px;">
            <i class="bi bi-magic me-1"></i>Tự sinh mã lô
          </button>
        </div>
        <input name="maLo" id="lotInput" list="lotDatalist" maxlength="30" class="form-control"
               value="<?= $e($old['maLo'] ?? '') ?>" placeholder="Chọn lô có sẵn hoặc nhập mã lô mới" required autocomplete="off">
        <datalist id="lotDatalist"></datalist>
        <div class="form-text small" id="lotHint">Gõ mã lô mới hoặc chọn từ danh sách lô hiện có của mặt hàng.</div>
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold">Hạn sử dụng <span id="expiryReqMark" class="text-danger">*</span></label>
        <input type="date" name="ngayHetHan" id="expiryInput" class="form-control" value="<?= $e($old['ngayHetHan'] ?? '') ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label fw-semibold">Số lượng <span class="text-danger">*</span></label>
        <div class="input-group">
          <input type="number" min="0.001" max="999999999999.999" step="0.001" name="soLuong" id="qtyInput"
                 required class="form-control" value="<?= $e($old['soLuong'] ?? '') ?>" placeholder="0">
          <span class="input-group-text bg-light" id="unitLabel">đơn vị</span>
        </div>
      </div>

      <div class="col-md-8">
        <label class="form-label fw-semibold">Ghi chú nghiệp vụ</label>
        <input name="ghiChu" class="form-control" maxlength="1500"
               value="<?= $e($old['ghiChu'] ?? '') ?>" placeholder="Ghi chú thêm (nếu có)">
      </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2">
      <button type="button" class="btn btn-danger"
              onclick="if(confirm('Dữ liệu chưa lưu sẽ bị mất, bạn có chắc chắn muốn thoát?')) window.location='?route=de-nghi-dieu-phoi/index';">
        Hủy
      </button>
      <button type="submit" class="btn btn-success">
        <i class="bi bi-send me-1"></i>Gửi đề nghị kiểm định QC
      </button>
    </div>
  </form>
</div>

<script>
(() => {
  const purchaseItems = <?= json_encode($purchaseItems, JSON_UNESCAPED_UNICODE) ?>;
  const productionItems = <?= json_encode($productionItems, JSON_UNESCAPED_UNICODE) ?>;
  const allLots = <?= json_encode($lots, JSON_UNESCAPED_UNICODE) ?>;
  const oldSource = <?= json_encode((string) ($old['maChungTuNguon'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const yymm = <?= json_encode(date('ym')) ?>;

  const sourceType = document.getElementById('sourceType');
  const sourceSelectBox = document.getElementById('sourceSelectBox');
  const sourceTextBox = document.getElementById('sourceTextBox');
  const sourceSelect = document.getElementById('sourceSelect');
  const sourceText = document.getElementById('sourceText');
  const warehouseSelect = document.getElementById('warehouseSelect');
  const productSku = document.getElementById('productSku');
  const lotInput = document.getElementById('lotInput');
  const lotDatalist = document.getElementById('lotDatalist');
  const lotHint = document.getElementById('lotHint');
  const expiryInput = document.getElementById('expiryInput');
  const expiryReqMark = document.getElementById('expiryReqMark');
  const qtyInput = document.getElementById('qtyInput');
  const unitLabel = document.getElementById('unitLabel');
  const btnGenLot = document.getElementById('btnGenLot');

  function formatQty(val) {
    const n = parseFloat(val);
    if (!Number.isFinite(n)) return '0';
    return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/\.?0+$/, '');
  }

  function autoSelectWarehouse(loaiHang) {
    if (!loaiHang) return;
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

  function refreshSourceOptions() {
    const kind = sourceType.value;
    const isReturn = kind === 'TRA_VE_LOI';
    sourceSelectBox.classList.toggle('d-none', isReturn);
    sourceTextBox.classList.toggle('d-none', !isReturn);
    sourceSelect.disabled = isReturn;
    sourceText.disabled = !isReturn;
    sourceText.required = isReturn;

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
        if (opt.value === prevVal) {
          sourceSelect.value = prevVal;
          break;
        }
      }
    }
  }

  function refreshSkuMeta() {
    const opt = productSku.options[productSku.selectedIndex];
    const sku = productSku.value;
    unitLabel.textContent = (opt && opt.dataset.unit) ? opt.dataset.unit : 'đơn vị';

    lotDatalist.innerHTML = '';
    if (sku && sourceType.value !== 'TRA_VE_LOI') {
      allLots.filter(l => l.maSKU === sku).forEach(l => {
        const o = document.createElement('option');
        o.value = l.maLo;
        o.label = l.ngayHetHan ? `HSD: ${l.ngayHetHan} (${l.trangThaiChatLuong})` : l.trangThaiChatLuong;
        lotDatalist.appendChild(o);
      });
    }
    refreshLotExpiry();
  }

  function refreshLotExpiry() {
    const sku = productSku.value;
    const lotVal = lotInput.value.trim();
    const skuOpt = productSku.options[productSku.selectedIndex];
    const hasHsd = skuOpt && skuOpt.dataset.hsd === '1';

    const matched = (sourceType.value !== 'TRA_VE_LOI' && sku && lotVal)
      ? allLots.find(l => l.maSKU === sku && l.maLo === lotVal)
      : null;

    if (matched) {
      expiryInput.value = matched.ngayHetHan || '';
      expiryInput.readOnly = true;
      expiryInput.required = false;
      expiryReqMark.classList.add('d-none');
      lotHint.textContent = matched.ngayHetHan
        ? `Lô đã có sẵn — tự động giữ nguyên HSD (${matched.ngayHetHan}).`
        : 'Lô đã có sẵn trong hệ thống.';
    } else {
      expiryInput.readOnly = false;
      expiryInput.required = !!hasHsd;
      expiryReqMark.classList.toggle('d-none', !hasHsd);
      lotHint.textContent = 'Gõ mã lô mới hoặc chọn từ danh sách lô hiện có của mặt hàng.';
    }
  }

  sourceType.addEventListener('change', () => {
    refreshSourceOptions();
    refreshSkuMeta();
  });

  sourceSelect.addEventListener('change', () => {
    const opt = sourceSelect.options[sourceSelect.selectedIndex];
    if (opt && opt.value && opt.dataset.sku) {
      productSku.value = opt.dataset.sku;
      if (parseFloat(opt.dataset.qty) > 0) {
        qtyInput.value = formatQty(opt.dataset.qty);
      }
      autoSelectWarehouse(opt.dataset.kind);
      refreshSkuMeta();
    }
  });

  productSku.addEventListener('change', () => {
    const opt = productSku.options[productSku.selectedIndex];
    if (opt && opt.dataset.kind) {
      autoSelectWarehouse(opt.dataset.kind);
    }
    refreshSkuMeta();
  });

  lotInput.addEventListener('input', refreshLotExpiry);
  lotInput.addEventListener('change', refreshLotExpiry);

  btnGenLot.addEventListener('click', () => {
    const sku = productSku.value || 'SKU';
    const prefix = `LOT-${sku}-${yymm}-`;
    let seq = 1;
    const existingNums = allLots
      .filter(l => l.maLo.startsWith(prefix))
      .map(l => parseInt(l.maLo.slice(prefix.length), 10))
      .filter(n => Number.isFinite(n));
    if (existingNums.length) seq = Math.max(...existingNums) + 1;
    lotInput.value = prefix + String(seq).padStart(2, '0');
    refreshLotExpiry();
  });

  refreshSourceOptions();
  refreshSkuMeta();
})();
</script>
