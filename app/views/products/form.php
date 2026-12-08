<?php
use App\Core\Csrf;
 
$csrfToken = Csrf::generateToken();
$isEdit = !empty($isEdit);
$actionUrl = $isEdit ? '?route=products/update' : '?route=products/store';
$formTitle = $isEdit ? 'Chỉnh sửa thông tin sản phẩm' : 'Thêm hàng hóa mới';
$submitText = $isEdit ? 'Cập nhật' : 'Lưu sản phẩm';
?>
 
<div class="p-3" style="background-color: #f8f9fa;">
    <!-- TIÊU ĐỀ TRANG -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 11px;">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Hàng hóa</a></li>
                    <li class="breadcrumb-item"><a href="?route=products/index" class="text-decoration-none">Danh mục sản phẩm &amp; NVL</a></li>
                    <li class="breadcrumb-item active"><?= $isEdit ? 'Chỉnh sửa' : 'Thêm mới' ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark"><?= $formTitle ?></h4>
        </div>
        <div>
            <a href="?route=products/index" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Quay lại
            </a>
        </div>
    </div>
 
    <!-- KHỐI BÁO LỖI -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2 px-3 mb-3 d-flex align-items-center gap-2" style="font-size: 13px;">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>
 
    <!-- BIỂU MẪU NHẬP LIỆU -->
    <form id="productForm" method="POST" action="<?= $actionUrl ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
 
        <!-- CARD 1: THÔNG TIN CƠ BẢN -->
        <div class="card shadow-sm mb-3 border-0">
            <div class="card-header bg-white py-2 border-bottom">
                <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-info-circle text-primary me-1"></i> Thông tin cơ bản</strong>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="maSKU">Mã hàng (SKU) <span class="text-danger">*</span></label>
                        <input type="text"
                               id="maSKU"
                               name="maSKU"
                               class="form-control form-control-sm font-monospace fw-bold"
                               required
                               <?= $isEdit ? 'readonly' : '' ?>
                               placeholder="VD: NVL019, TP011..."
                               value="<?= htmlspecialchars($product['maSKU'] ?? '') ?>">
                    </div>
 
                    <div class="col-md-4">
                        <label class="form-label" for="tenHang">Tên hàng <span class="text-danger">*</span></label>
                        <input type="text"
                               id="tenHang"
                               name="tenHang"
                               class="form-control form-control-sm fw-semibold"
                               required
                               placeholder="Nhập tên hàng hóa / nguyên vật liệu..."
                               value="<?= htmlspecialchars($product['tenHang'] ?? '') ?>">
                    </div>
 
                    <div class="col-md-4">
                        <label class="form-label" for="loaiHang">Phân loại <span class="text-danger">*</span></label>
                        <select id="loaiHang" name="loaiHang" class="form-select form-select-sm">
                            <option value="NGUYEN_VAT_LIEU" <?= ($product['loaiHang'] ?? '') === 'NGUYEN_VAT_LIEU' ? 'selected' : '' ?>>Nguyên vật liệu</option>
                            <option value="THANH_PHAM" <?= ($product['loaiHang'] ?? '') === 'THANH_PHAM' ? 'selected' : '' ?>>Hàng hóa thường (Thành phẩm)</option>
                            <option value="BAO_BI" <?= ($product['loaiHang'] ?? '') === 'BAO_BI' ? 'selected' : '' ?>>Bao bì đóng gói</option>
                        </select>
                    </div>
 
                    <div class="col-md-4">
                        <label class="form-label" for="donViTinh">Đơn vị tính (ĐVT) <span class="text-danger">*</span></label>
                        <input type="text"
                               id="donViTinh"
                               name="donViTinh"
                               class="form-control form-control-sm"
                               required
                               placeholder="kg, cái, hộp, bao..."
                               value="<?= htmlspecialchars($product['donViTinh'] ?? '') ?>">
                    </div>
 
                    <div class="col-md-4">
                        <label class="form-label" for="nhomHang">Nhóm hàng</label>
                        <?php
                            $currentNhom = trim((string)($product['nhomHang'] ?? ''));
                            $currentLoai = (string)($product['loaiHang'] ?? 'NGUYEN_VAT_LIEU');
                            $catalog = $nhomHangCatalog ?? ['ALL' => []];
                            $primaryGroups = $catalog[$currentLoai] ?? [];
                            $allGroups = $catalog['ALL'] ?? [];
                            $otherGroups = array_values(array_diff($allGroups, $primaryGroups));
                        ?>
                        <select id="nhomHang" name="nhomHang" class="form-select form-select-sm">
                            <option value="">-- Chọn nhóm hàng --</option>
                            <?php if (!empty($primaryGroups)): ?>
                                <optgroup label="Nhóm hàng phù hợp">
                                    <?php foreach ($primaryGroups as $g): ?>
                                        <option value="<?= htmlspecialchars($g) ?>" <?= $currentNhom === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($otherGroups)): ?>
                                <optgroup label="Nhóm hàng khác">
                                    <?php foreach ($otherGroups as $g): ?>
                                        <option value="<?= htmlspecialchars($g) ?>" <?= $currentNhom === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if ($currentNhom !== '' && !in_array($currentNhom, $allGroups, true)): ?>
                                <option value="<?= htmlspecialchars($currentNhom) ?>" selected><?= htmlspecialchars($currentNhom) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
 
                    <div class="col-md-4">
                        <label class="form-label" for="quyCachDongGoi">Quy cách đóng gói</label>
                        <input type="text"
                               id="quyCachDongGoi"
                               name="quyCachDongGoi"
                               class="form-control form-control-sm"
                               placeholder="Bao 25kg, Thùng 24 hộp..."
                               value="<?= htmlspecialchars($product['quyCachDongGoi'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>
 
        <!-- CARD 2: GIÁ & ĐỐI TÁC -->
        <div class="card shadow-sm mb-3 border-0">
            <div class="card-header bg-white py-2 border-bottom">
                <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-tag text-primary me-1"></i> Giá cả & Nhà cung cấp</strong>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3" id="giaNhapWrap">
                        <label class="form-label" for="giaNhap">Giá vốn (Giá nhập) <span class="text-danger">*</span></label>
                        <input type="number"
                               id="giaNhap"
                               name="giaNhap"
                               class="form-control form-control-sm text-end fw-bold"
                               required
                               min="0.01"
                               step="any"
                               placeholder="0"
                               value="<?= htmlspecialchars(formatInputNumber($product['giaNhap'] ?? '')) ?>">
                    </div>
 
                    <div class="col-md-3" id="giaBanWrap">
                        <label class="form-label" for="giaBan">Giá bán niêm yết <span class="text-danger">*</span></label>
                        <input type="number"
                               id="giaBan"
                               name="giaBan"
                               class="form-control form-control-sm text-end fw-bold text-primary"
                               required
                               min="0.01"
                               step="any"
                               placeholder="0"
                               value="<?= htmlspecialchars(formatInputNumber($product['giaBan'] ?? '')) ?>">
                    </div>
 
                    <div class="col-md-6" id="maNCCWrap">
                        <label class="form-label" for="maNCC">Nhà cung cấp</label>
                        <select id="maNCC" name="maNCC" class="form-select form-select-sm">
                            <option value="">-- Sản xuất nội bộ --</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= htmlspecialchars($s['maNCC']) ?>" <?= ($product['maNCC'] ?? '') === $s['maNCC'] ? 'selected' : '' ?>>
                                    [<?= htmlspecialchars($s['maNCC']) ?>] <?= htmlspecialchars($s['tenNCC']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
 
                    <div class="col-md-3">
                        <label class="form-label" for="tonKhoHienTai">Tồn kho hiện tại</label>
                        <div class="input-group input-group-sm">
                            <input type="text"
                                   id="tonKhoHienTai"
                                   class="form-control form-control-sm text-end fw-bold bg-light"
                                   value="<?= htmlspecialchars(formatInputNumber($product['tonKho'] ?? 0, $product['donViTinh'] ?? '')) ?>"
                                   readonly
                                   tabindex="-1">
                            <span class="input-group-text"><?= htmlspecialchars($product['donViTinh'] ?? '') ?></span>
                        </div>
                    </div>
 
                    <div class="col-md-3">
                        <label class="form-label" for="tonToiThieu">Tồn tối thiểu (Min)</label>
                        <input type="number"
                               id="tonToiThieu"
                               name="tonToiThieu"
                               class="form-control form-control-sm text-end"
                               min="0"
                               step="any"
                               value="<?= htmlspecialchars(formatInputNumber($product['tonToiThieu'] ?? 0, $product['donViTinh'] ?? '')) ?>">
                    </div>
 
                    <div class="col-md-3">
                        <label class="form-label" for="tonToiDa">Tồn tối đa (Max)</label>
                        <input type="number"
                               id="tonToiDa"
                               name="tonToiDa"
                               class="form-control form-control-sm text-end"
                               min="0"
                               step="any"
                               value="<?= htmlspecialchars(formatInputNumber($product['tonToiDa'] ?? 0, $product['donViTinh'] ?? '')) ?>">
                    </div>
 
                    <div class="col-md-6">
                        <label class="form-label" for="trangThai">Trạng thái</label>
                        <select id="trangThai" name="trangThai" class="form-select form-select-sm">
                            <option value="DANG_KINH_DOANH" <?= in_array($product['trangThai'] ?? '', ['DANG_KINH_DOANH', 'DangKinhDoanh'], true) ? 'selected' : '' ?>>
                                Đang kinh doanh
                            </option>
                            <option value="NGUNG_KINH_DOANH" <?= in_array($product['trangThai'] ?? '', ['NGUNG_KINH_DOANH', 'NgungKinhDoanh'], true) ? 'selected' : '' ?>>
                                Ngừng kinh doanh
                            </option>
                        </select>
                    </div>
 
                    <div class="col-12">
                        <label class="form-label" for="moTa">Ghi chú & Đặc tính lưu kho</label>
                        <textarea id="moTa"
                                  name="moTa"
                                  class="form-control form-control-sm"
                                  rows="2"
                                  placeholder="Tiêu chuẩn kỹ thuật, điều kiện nhiệt độ hoặc độ ẩm bảo quản..."><?= htmlspecialchars($product['moTa'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white py-2 text-end border-top">
                <button type="button" class="btn btn-danger btn-sm me-2" onclick="confirmCancel()">
                    Hủy bỏ
                </button>
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-save me-1"></i> <?= $submitText ?>
                </button>
            </div>
        </div>
    </form>
</div>
 
<script>
function confirmCancel() {
    if (confirm("Dữ liệu chưa lưu sẽ bị mất. Bạn có chắc chắn muốn hủy?")) {
        window.location.href = "?route=products/index";
    }
}
 
(() => {
    const catalog = <?= json_encode($nhomHangCatalog ?? ['ALL' => []], JSON_UNESCAPED_UNICODE) ?>;
    const isEdit = <?= !empty($isEdit) ? 'true' : 'false' ?>;
    const loaiSelect = document.getElementById('loaiHang');
    const nhomSelect = document.getElementById('nhomHang');
    const maSkuInput = document.getElementById('maSKU');
    const giaNhapWrap = document.getElementById('giaNhapWrap');
    const giaNhapInput = document.getElementById('giaNhap');
    const giaBanWrap = document.getElementById('giaBanWrap');
    const giaBanInput = document.getElementById('giaBan');
    const maNCCSelect = document.getElementById('maNCC');
 
    if (!loaiSelect || !nhomSelect) return;
 
    function syncNhomHang() {
        const selectedVal = nhomSelect.value;
        const loai = loaiSelect.value;
        const primary = Array.isArray(catalog[loai]) ? catalog[loai] : [];
        const all = Array.isArray(catalog.ALL) ? catalog.ALL : [];
        const primarySet = new Set(primary);
        const others = all.filter(g => !primarySet.has(g));
 
        nhomSelect.innerHTML = '<option value="">-- Chọn nhóm hàng --</option>';
        if (primary.length > 0) {
            const og1 = document.createElement('optgroup');
            og1.label = 'Nhóm hàng phù hợp';
            primary.forEach(g => {
                const opt = document.createElement('option');
                opt.value = g;
                opt.textContent = g;
                og1.appendChild(opt);
            });
            nhomSelect.appendChild(og1);
        }
        if (others.length > 0) {
            const og2 = document.createElement('optgroup');
            og2.label = 'Nhóm hàng khác';
            others.forEach(g => {
                const opt = document.createElement('option');
                opt.value = g;
                opt.textContent = g;
                og2.appendChild(opt);
            });
            nhomSelect.appendChild(og2);
        }
        if (selectedVal) {
            if (!Array.from(nhomSelect.options).some(o => o.value === selectedVal)) {
                const customOpt = document.createElement('option');
                customOpt.value = selectedVal;
                customOpt.textContent = selectedVal;
                nhomSelect.appendChild(customOpt);
            }
            nhomSelect.value = selectedVal;
        }
    }
 
    function syncByLoaiHang(isUserChange = false) {
        const loai = loaiSelect.value;
        const isFinished = (loai === 'THANH_PHAM');
 
        if (isFinished) {
            if (giaNhapWrap) giaNhapWrap.style.display = 'none';
            if (giaNhapInput) {
                giaNhapInput.required = false;
                giaNhapInput.min = '0';
                giaNhapInput.value = '0';
            }
            if (giaBanWrap) giaBanWrap.style.display = '';
            if (giaBanInput) {
                giaBanInput.required = true;
                giaBanInput.min = '0.01';
                if (isUserChange && giaBanInput.value === '0') giaBanInput.value = '';
            }
            if (maNCCSelect) {
                maNCCSelect.value = '';
                maNCCSelect.disabled = true;
                maNCCSelect.classList.add('bg-light');
            }
        } else {
            if (giaNhapWrap) giaNhapWrap.style.display = '';
            if (giaNhapInput) {
                giaNhapInput.required = true;
                giaNhapInput.min = '0.01';
                if (isUserChange && giaNhapInput.value === '0') giaNhapInput.value = '';
            }
            if (giaBanWrap) giaBanWrap.style.display = 'none';
            if (giaBanInput) {
                giaBanInput.required = false;
                giaBanInput.min = '0';
                giaBanInput.value = '0';
            }
            if (maNCCSelect) {
                maNCCSelect.disabled = false;
                maNCCSelect.classList.remove('bg-light');
            }
        }
 
        if (maSkuInput && !isEdit) {
            const prefixMap = {
                NGUYEN_VAT_LIEU: 'VD: NVL019...',
                BAO_BI: 'VD: BB019...',
                THANH_PHAM: 'VD: SP019...'
            };
            maSkuInput.placeholder = prefixMap[loai] || 'VD: NVL019, SP011...';
        }
 
        syncNhomHang();
    }
 
    loaiSelect.addEventListener('change', () => syncByLoaiHang(true));
    syncByLoaiHang(false);
})();
</script>
 