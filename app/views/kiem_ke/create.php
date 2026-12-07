<?php
/**
 * View: Lập biên bản kiểm kê kho (UC 2.6.2 - Chuẩn KiotViet tối giản)
 */
use App\Core\Csrf;
use App\Core\Auth;

$currentUser = Auth::user() ?? [];
$khoList     = $khoList ?? [];
$items       = $items ?? [];
$maKho       = (string)($maKho ?? '');
$ngayKiemKe  = (string)($ngayKiemKe ?? date('Y-m-d'));
$ghiChu      = (string)($ghiChu ?? '');
$inputActual = is_array($inputActual ?? null) ? $inputActual : [];
$inputReason = is_array($inputReason ?? null) ? $inputReason : [];
$errors      = is_array($errors ?? null) ? $errors : [];
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
                    <li class="breadcrumb-item"><a href="?route=kiem-ke/index" class="text-decoration-none">Kiểm kê &amp; Chênh lệch kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập biên bản kiểm kê</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Lập biên bản kiểm kê kho</h1>
        </div>
        <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2 px-3 small mb-3">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= $e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div id="clientValidationAlert" class="alert alert-danger py-2 px-3 small mb-3 d-none"></div>

    <form method="POST" action="?route=kiem-ke/store" id="createStocktakeForm" novalidate>
        <?= Csrf::field() ?>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin chung biên bản kiểm kê</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Kho cần kiểm kê <span class="text-danger">*</span></label>
                        <select name="maKho" id="maKhoSelect" class="form-select form-select-sm" required>
                            <option value="">-- Chọn kho cần kiểm kê --</option>
                            <?php foreach ($khoList as $k): ?>
                                <option value="<?= $e($k['maKho'] ?? '') ?>" <?= $maKho === (string)($k['maKho'] ?? '') ? 'selected' : '' ?>>
                                    <?= $e(($k['maKho'] ?? '') . ' - ' . ($k['tenKho'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ngày kiểm kê <span class="text-danger">*</span></label>
                        <input type="date" name="ngayKiemKe" id="ngayKiemKeInput" class="form-control form-control-sm"
                               value="<?= $e($ngayKiemKe) ?>" max="<?= $e(date('Y-m-d')) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Người lập biên bản</label>
                        <input type="text" class="form-control form-control-sm bg-light"
                               value="<?= $e(($currentUser['hoTen'] ?? 'Quách Quản Kho') . (!empty($currentUser['maNhanVien']) ? ' (' . $currentUser['maNhanVien'] . ')' : '')) ?>" readonly>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú / Đợt kiểm kê</label>
                        <input type="text" name="ghiChu" class="form-control form-control-sm"
                               placeholder="VD: Kiểm kê định kỳ tháng 12/2026"
                               value="<?= $e($ghiChu) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-box-seam me-1" style="color: #1d4ed8;"></i> Danh sách hàng hóa kiểm đếm trong kho</span>
                    <span class="badge rounded-pill bg-light text-secondary border ms-2" id="rowCountBadge"><?= count($items) ?> dòng hàng</span>
                </div>
                <div class="small text-muted" id="warehouseMetaInfo">
                    <?php if (!empty($warehouseInfo)): ?>
                        Trạng thái kho:
                        <?php if (($warehouseInfo['trangThai'] ?? '') === 'HOAT_DONG'): ?>
                            <span class="badge bg-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><?= $e($warehouseInfo['trangThai'] ?? '') ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="stocktakeTable" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th class="text-center" style="width: 50px;">STT</th>
                                <th>Mã SKU &amp; Tên hàng</th>
                                <th>Mã lô &amp; Hạn sử dụng</th>
                                <th>Vị trí ô kệ</th>
                                <th class="text-end" style="width: 130px;">SL sổ sách</th>
                                <th class="text-end" style="width: 150px;">SL thực tế <span class="text-danger">*</span></th>
                                <th class="text-end" style="width: 130px;">Chênh lệch tạm tính</th>
                                <th style="width: 190px;">Lý do chênh lệch</th>
                            </tr>
                        </thead>
                        <tbody id="stocktakeTbody">
                            <?php if (empty($items)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <?= $maKho === '' ? 'Vui lòng chọn kho cần kiểm kê để tải danh sách hàng hóa tồn kho.' : 'Kho đã chọn hiện chưa có hàng hóa tồn kho.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $idx => $it): ?>
                                    <?php
                                        $key = (string)$it['maLo'] . '|' . (string)$it['maViTri'];
                                        $soSach = (float)$it['soLuongSoSach'];
                                        $val = $inputActual[$key] ?? '';
                                        $reasonVal = $inputReason[$key] ?? '';
                                        $dvt = $it['donViTinh'] ?? '';
                                        $diffHtml = '<span class="text-muted">—</span>';
                                        if ($val !== '' && is_numeric($val)) {
                                            $diff = round((float)$val - $soSach, 3);
                                            if ($diff > 0) $diffHtml = '<span class="fw-bold text-success">+' . formatSoLuong($diff, $dvt) . '</span>';
                                            elseif ($diff < 0) $diffHtml = '<span class="fw-bold text-danger">' . formatSoLuong($diff, $dvt) . '</span>';
                                            else $diffHtml = '<span class="text-muted">0</span>';
                                        }
                                    ?>
                                    <tr class="stocktake-row" data-sku="<?= $e($it['maSKU']) ?>" data-name="<?= $e($it['tenHang']) ?>" data-book="<?= $soSach ?>" data-unit="<?= $e($dvt) ?>">
                                        <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                        <td>
                                            <div class="fw-semibold text-primary"><?= $e($it['maSKU']) ?></div>
                                            <div class="small text-dark"><?= $e($it['tenHang']) ?></div>
                                        </td>
                                        <td>
                                            <strong><?= $e($it['soLo'] ?? $it['maLo']) ?></strong>
                                            <small class="d-block text-muted">HSD: <?= !empty($it['ngayHetHan']) ? date('d/m/Y', strtotime($it['ngayHetHan'])) : 'Không giới hạn' ?></small>
                                        </td>
                                        <td><code><?= $e($it['maViTri']) ?></code></td>
                                        <td class="text-end fw-semibold"><?= formatSoLuong($soSach, $dvt) ?></td>
                                        <td class="text-end">
                                            <input type="number" step="any" min="0"
                                                   name="actual[<?= $e($key) ?>]"
                                                   class="form-control form-control-sm text-end actual-qty-input"
                                                   value="<?= $e($val) ?>"
                                                   placeholder="Nhập SL...">
                                        </td>
                                        <td class="text-end diff-cell"><?= $diffHtml ?></td>
                                        <td>
                                            <input type="text" name="reason[<?= $e($key) ?>]"
                                                   class="form-control form-control-sm"
                                                   value="<?= $e($reasonVal) ?>"
                                                   placeholder="Lý do (nếu có)...">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="?route=kiem-ke/index" class="btn btn-danger btn-sm"
                   onclick="return confirm('Dữ liệu chưa lưu sẽ bị mất. Bạn có chắc chắn muốn hủy?');">Hủy</a>
                <button type="submit" class="btn btn-success btn-sm px-3" id="saveStocktakeBtn">
                    <i class="bi bi-check2-circle me-1"></i> Lưu biên bản kiểm kê
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(() => {
    const khoSelect = document.getElementById('maKhoSelect');
    const tbody = document.getElementById('stocktakeTbody');
    const rowCountBadge = document.getElementById('rowCountBadge');
    const warehouseMetaInfo = document.getElementById('warehouseMetaInfo');
    const form = document.getElementById('createStocktakeForm');
    const clientAlert = document.getElementById('clientValidationAlert');

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    }

    function fmtQty(n, unit = '') {
        const formatted = typeof window.formatSoLuong === 'function'
            ? window.formatSoLuong(n, unit)
            : (Math.round((Number(n) || 0) * 100) / 100).toLocaleString('vi-VN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        return unit ? `${formatted} ${unit}` : formatted;
    }

    function fmtDateVi(iso) {
        if (!iso) return 'Không giới hạn';
        const p = iso.split('-');
        return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : iso;
    }

    function bindRowEvents() {
        tbody.querySelectorAll('.actual-qty-input').forEach(input => {
            input.addEventListener('input', () => {
                const tr = input.closest('tr');
                const book = parseFloat(tr.dataset.book || '0');
                const unit = tr.dataset.unit || '';
                const diffCell = tr.querySelector('.diff-cell');
                const raw = input.value.trim();
                if (raw === '' || Number.isNaN(Number(raw))) {
                    diffCell.innerHTML = '<span class="text-muted">—</span>';
                    return;
                }
                const diff = Math.round((parseFloat(raw) - book) * 1000) / 1000;
                if (diff > 0) {
                    diffCell.innerHTML = `<span class="fw-bold text-success">+${esc(fmtQty(diff, unit))}</span>`;
                } else if (diff < 0) {
                    diffCell.innerHTML = `<span class="fw-bold text-danger">${esc(fmtQty(diff, unit))}</span>`;
                } else {
                    diffCell.innerHTML = '<span class="text-muted">0</span>';
                }
            });
        });
    }

    khoSelect.addEventListener('change', async () => {
        const maKho = khoSelect.value;
        clientAlert.classList.add('d-none');
        if (!maKho) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Vui lòng chọn kho cần kiểm kê để tải danh sách hàng hóa tồn kho.</td></tr>';
            rowCountBadge.textContent = '0 dòng hàng';
            warehouseMetaInfo.textContent = '';
            return;
        }
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Đang tải danh sách hàng hóa tồn kho...</td></tr>';
        try {
            const resp = await fetch('?route=kiem-ke/items-by-warehouse&maKho=' + encodeURIComponent(maKho));
            const data = await resp.json();
            if (!data.ok) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">${esc(data.message || 'Không thể tải dữ liệu kho.')}</td></tr>`;
                rowCountBadge.textContent = '0 dòng hàng';
                return;
            }
            const items = Array.isArray(data.items) ? data.items : [];
            rowCountBadge.textContent = `${items.length} dòng hàng`;
            if (data.warehouse) {
                const statusBadge = data.warehouse.trangThai === 'HOAT_DONG'
                    ? '<span class="badge bg-success">Hoạt động</span>'
                    : `<span class="badge bg-secondary">${esc(data.warehouse.trangThai)}</span>`;
                warehouseMetaInfo.innerHTML = `Trạng thái kho: ${statusBadge}`;
            }
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Kho đã chọn hiện chưa có hàng hóa tồn kho.</td></tr>';
                return;
            }
            tbody.innerHTML = items.map((it, idx) => {
                const key = `${it.maLo}|${it.maViTri}`;
                const unit = it.donViTinh || '';
                const book = parseFloat(it.soLuongSoSach || 0);
                return `
                    <tr class="stocktake-row" data-sku="${esc(it.maSKU)}" data-name="${esc(it.tenHang)}" data-book="${book}" data-unit="${esc(unit)}">
                        <td class="text-center text-muted">${idx + 1}</td>
                        <td>
                            <div class="fw-semibold text-primary">${esc(it.maSKU)}</div>
                            <div class="small text-dark">${esc(it.tenHang)}</div>
                        </td>
                        <td>
                            <strong>${esc(it.soLo || it.maLo)}</strong>
                            <small class="d-block text-muted">HSD: ${esc(fmtDateVi(it.ngayHetHan))}</small>
                        </td>
                        <td><code>${esc(it.maViTri)}</code></td>
                        <td class="text-end fw-semibold">${esc(fmtQty(book, unit))}</td>
                        <td class="text-end">
                            <input type="number" step="any" min="0" name="actual[${esc(key)}]"
                                   class="form-control form-control-sm text-end actual-qty-input" placeholder="Nhập SL...">
                        </td>
                        <td class="text-end diff-cell"><span class="text-muted">—</span></td>
                        <td>
                            <input type="text" name="reason[${esc(key)}]" class="form-control form-control-sm" placeholder="Lý do (nếu có)...">
                        </td>
                    </tr>`;
            }).join('');
            bindRowEvents();
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-danger">Lỗi kết nối khi tải danh sách tồn kho.</td></tr>';
        }
    });

    form.addEventListener('submit', (e) => {
        clientAlert.classList.add('d-none');
        if (!khoSelect.value) {
            e.preventDefault();
            clientAlert.textContent = 'Thông tin kiểm kê không hợp lệ. Vui lòng chọn kho cần kiểm kê.';
            clientAlert.classList.remove('d-none');
            khoSelect.focus();
            return;
        }
        const rows = Array.from(tbody.querySelectorAll('tr.stocktake-row'));
        if (rows.length === 0) {
            e.preventDefault();
            clientAlert.textContent = 'Kho được chọn hiện không có dòng tồn kho để kiểm kê.';
            clientAlert.classList.remove('d-none');
            return;
        }
        const missing = [];
        let invalid = false;
        rows.forEach(tr => {
            const inp = tr.querySelector('.actual-qty-input');
            const raw = inp ? inp.value.trim() : '';
            if (raw === '') {
                missing.push(`${tr.dataset.sku} - ${tr.dataset.name}`);
            } else if (Number.isNaN(Number(raw)) || parseFloat(raw) < 0) {
                invalid = true;
            }
        });
        if (invalid) {
            e.preventDefault();
            clientAlert.textContent = 'Thông tin kiểm kê không hợp lệ. Vui lòng kiểm tra lại số lượng thực tế (không được âm hoặc để trống).';
            clientAlert.classList.remove('d-none');
            return;
        }
        if (missing.length > 0) {
            e.preventDefault();
            const unique = Array.from(new Set(missing));
            clientAlert.textContent = `Vui lòng nhập số lượng thực tế cho các mặt hàng chưa kiểm đếm: ${unique.join(', ')}.`;
            clientAlert.classList.remove('d-none');
        }
    });

    bindRowEvents();
})();
</script>
