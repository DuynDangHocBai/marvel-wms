<?php
/**
 * View: Chi tiết & Cập nhật biên bản kiểm kê (Chuẩn KiotViet tối giản)
 * @var array $record Thông tin biên bản
 * @var array $calculated Dữ liệu tính toán chi tiết
 * @var bool $canEdit Quyền QLK chỉnh sửa biên bản chưa chốt
 * @var bool $isEditMode Đang ở chế độ chỉnh sửa inline
 */
use App\Core\Csrf;

$maBB = htmlspecialchars($record['maBienBan'] ?? '');
$details = $record['chiTiet'] ?? [];
$tongThua = (float)($record['tongGiaTriThua'] ?? ($calculated['tongThua'] ?? 0.0));
$tongThieu = (float)($record['tongGiaTriThieu'] ?? ($calculated['tongThieu'] ?? 0.0));
$giaTriRong = (float)($record['giaTriChenhLechRong'] ?? ($calculated['giaTriRong'] ?? 0.0));
$canEdit = !empty($canEdit);
$isEditMode = !empty($isEditMode) && $canEdit;

$badgeClass = 'bg-secondary';
$badgeText = $record['trangThai'];
switch ($record['trangThai']) {
    case 'DANG_KIEM_KE':
        $badgeClass = 'bg-info text-dark';
        $badgeText = 'Đang kiểm kê';
        break;
    case 'CHO_QLK_DUYET':
    case 'CHO_BGD_DUYET':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Chờ BGD duyệt';
        break;
    case 'DA_DUYET':
        $badgeClass = 'bg-success';
        $badgeText = 'Đã phê duyệt';
        break;
    case 'TU_CHOI':
        $badgeClass = 'bg-danger';
        $badgeText = 'Từ chối duyệt';
        break;
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
                    <li class="breadcrumb-item"><a href="?route=kiem-ke/index" class="text-decoration-none">Kiểm kê &amp; Chênh lệch kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maBB ?></li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Chi tiết biên bản kiểm kê: <?= $maBB ?></h1>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <?php if ($canEdit && !$isEditMode): ?>
                <form method="POST" action="?route=kiem-ke/delete" class="d-inline"
                      onsubmit="return confirm('Bạn có chắc chắn muốn hủy biên bản kiểm kê <?= $maBB ?>?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="maBienBan" value="<?= $maBB ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-x-circle me-1"></i> Hủy phiếu
                    </button>
                </form>
                <a href="?route=kiem-ke/detail&amp;id=<?= urlencode($record['maBienBan']) ?>&amp;edit=1" class="btn btn-primary btn-sm" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                    <i class="bi bi-pencil-square me-1"></i> Cập nhật
                </a>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In phiếu
            </button>
            <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <?php if ($isEditMode): ?>
    <form method="POST" action="?route=kiem-ke/detail&amp;id=<?= urlencode($record['maBienBan']) ?>" id="inlineUpdateForm">
        <?= Csrf::field() ?>
        <input type="hidden" name="form_action" value="save_inline">
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-card-text me-1" style="color: #1d4ed8;"></i> Thông tin chung</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã biên bản:</span>
                        <strong class="text-primary"><?= $maBB ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Kho kiểm kê:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($record['maKho']) ?> - <?= htmlspecialchars($record['tenKho'] ?? '') ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ngày kiểm kê:</span>
                        <span><?= htmlspecialchars(date('d/m/Y', strtotime($record['ngayKiemKe']))) ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người lập:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($record['tenNhanVienLap'] ?? $record['maNhanVienLap']) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người duyệt:</span>
                        <span><?= htmlspecialchars($record['tenNguoiDuyet'] ?? $record['maNguoiDuyet'] ?? 'Chưa phê duyệt') ?></span>
                    </div>
                    <div class="d-flex mb-2 align-items-center">
                        <span class="text-muted" style="width: 140px;">Lý do chênh lệch:</span>
                        <?php if ($isEditMode): ?>
                            <input type="text" name="lyDoChenhLech" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($record['lyDoChenhLech'] ?? '') ?>"
                                   placeholder="Nhập lý do chênh lệch (nếu có)...">
                        <?php else: ?>
                            <span class="text-muted"><?= htmlspecialchars($record['lyDoChenhLech'] ?? ($record['ghiChu'] ?? 'Không có')) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-list-task me-1" style="color: #1d4ed8;"></i> Chi tiết mặt hàng kiểm kê</span>
            <?php if ($isEditMode): ?>
                <small class="text-primary fw-semibold">Nhập số lượng thực tế — chênh lệch &amp; giá trị tự động tính realtime</small>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 45px;" class="text-center">STT</th>
                            <th style="width: 110px;">Mã SKU</th>
                            <th>Tên hàng hóa</th>
                            <th>Lô / Vị trí / HSD</th>
                            <th class="text-end" style="width: 105px;">Sổ sách</th>
                            <th class="text-end" style="width: 125px;">Thực tế</th>
                            <th class="text-end" style="width: 110px;">Đơn giá</th>
                            <th class="text-end" style="width: 105px;">Chênh lệch</th>
                            <th class="text-center" style="width: 130px;">Phân loại</th>
                            <th class="text-end" style="width: 140px;">Giá trị chênh lệch</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($details)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-3 text-muted">Không có dòng dữ liệu</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($details as $idx => $line): ?>
                                <?php
                                $soSach = (float)($line['soLuongSoSach'] ?? 0);
                                $thucTe = $line['soLuongThucTe'] !== null ? (float)$line['soLuongThucTe'] : $soSach;
                                $donGia = (float)($line['donGia'] ?? 0);
                                $diff   = (float)($line['soLuongChenhLech'] ?? ($thucTe - $soSach));
                                $phanLoai = $line['phanLoai'] ?? ($diff > 0.0001 ? 'THUA' : ($diff < -0.0001 ? 'THIEU' : 'KHOP'));
                                $val    = (float)($line['giaTriChenhLech'] ?? ($diff * $donGia));
                                $dvt    = (string)($line['donViTinh'] ?? '');
                                ?>
                                <tr class="kk-detail-row" data-book="<?= $soSach ?>" data-price="<?= $donGia ?>" data-unit="<?= htmlspecialchars($dvt) ?>">
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($line['maSKU']) ?></code></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($line['tenHang'] ?? '') ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($dvt) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($line['soLo'] ?? $line['maLo'] ?? 'N/A') ?></strong>
                                        <?php if (!empty($line['maViTri'])): ?>
                                            <small class="text-muted d-block">Vị trí: <?= htmlspecialchars($line['maViTri']) ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($line['ngayHetHan'])): ?>
                                            <small class="text-muted d-block">HSD: <?= htmlspecialchars(date('d/m/Y', strtotime($line['ngayHetHan']))) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end"><?= formatSo($soSach) ?></td>
                                    <td class="text-end">
                                        <?php if ($isEditMode): ?>
                                            <input type="number" step="any" min="0" required
                                                   name="actual[<?= (int)$line['id'] ?>]"
                                                   class="form-control form-control-sm text-end kk-actual-input"
                                                   value="<?= htmlspecialchars((string)$thucTe) ?>">
                                        <?php else: ?>
                                            <?= formatSo($thucTe) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-muted"><?= formatSo($donGia, true) ?></td>
                                    <td class="text-end fw-bold kk-diff-cell">
                                        <?php if ($diff > 0): ?>
                                            <span class="text-success">+<?= formatSo($diff) ?></span>
                                        <?php elseif ($diff < 0): ?>
                                            <span class="text-danger"><?= formatSo($diff) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center kk-type-cell">
                                        <?php if ($phanLoai === 'THUA'): ?>
                                            <span class="badge bg-success">Thừa</span>
                                        <?php elseif ($phanLoai === 'THIEU'): ?>
                                            <span class="badge bg-danger">Thiếu</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Không chênh lệch</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold kk-val-cell">
                                        <?php if ($val > 0): ?>
                                            <span class="text-success">+<?= formatSo($val, true) ?></span>
                                        <?php elseif ($val < 0): ?>
                                            <span class="text-danger"><?= formatSo($val, true) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted"><?= formatSo(0, true) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="9" class="text-end fw-semibold text-secondary">Tổng giá trị hàng thừa:</td>
                            <td class="text-end fw-bold text-success" id="kkTongThuaCell">+<?= formatSo($tongThua, true) ?></td>
                        </tr>
                        <tr>
                            <td colspan="9" class="text-end fw-semibold text-secondary">Tổng giá trị hàng thiếu:</td>
                            <td class="text-end fw-bold text-danger" id="kkTongThieuCell">-<?= formatSo($tongThieu, true) ?></td>
                        </tr>
                        <tr>
                            <td colspan="9" class="text-end fw-bold text-dark">Tổng giá trị chênh lệch (Tổng đại số):</td>
                            <td class="text-end fw-bold fs-6 <?= $giaTriRong > 0 ? 'text-success' : ($giaTriRong < 0 ? 'text-danger' : 'text-dark') ?>" id="kkTongRongCell">
                                <?= ($giaTriRong > 0 ? '+' : '') . formatSo($giaTriRong, true) ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <?php if ($isEditMode): ?>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="?route=kiem-ke/detail&amp;id=<?= urlencode($record['maBienBan']) ?>" class="btn btn-danger btn-sm">Hủy</a>
                <button type="submit" class="btn btn-success btn-sm px-3">
                    <i class="bi bi-check2-circle me-1"></i> Lưu cập nhật
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isEditMode): ?>
    </form>
    <?php endif; ?>

    <?php if (!$isEditMode && in_array($record['trangThai'], ['CHO_BGD_DUYET', 'CHO_QLK_DUYET'], true) && \App\Core\Auth::hasRole(['BGD'])): ?>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('bgdRejectKkModal').style.display='flex'">
                <i class="bi bi-x-circle me-1"></i> Từ chối
            </button>
            <form method="POST" action="?route=kiem-ke/approve" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn phê duyệt chứng từ này không?');">
                <?= Csrf::field() ?>
                <input type="hidden" name="maBienBan" value="<?= $maBB ?>">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-check2-circle me-1"></i> Phê duyệt &amp; Cân bằng kho
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if ($isEditMode): ?>
<script>
(() => {
    const inputs = document.querySelectorAll('.kk-actual-input');
    const tongThuaEl = document.getElementById('kkTongThuaCell');
    const tongThieuEl = document.getElementById('kkTongThieuCell');
    const tongRongEl = document.getElementById('kkTongRongCell');

    function fmtQty(n) {
        if (typeof window.formatSo === 'function') return window.formatSo(n);
        const num = Number(n);
        if (!Number.isFinite(num)) return '0';
        const rounded = Math.round(num * 100) / 100;
        return rounded.toLocaleString('vi-VN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    function fmtMoney(n) {
        return Math.round(Number(n) || 0).toLocaleString('vi-VN') + ' đ';
    }

    function recalcAll() {
        let tongThua = 0;
        let tongThieu = 0;
        let tongRong = 0;

        document.querySelectorAll('tr.kk-detail-row').forEach(tr => {
            const book = parseFloat(tr.dataset.book || '0');
            const price = parseFloat(tr.dataset.price || '0');
            const inp = tr.querySelector('.kk-actual-input');
            const diffCell = tr.querySelector('.kk-diff-cell');
            const typeCell = tr.querySelector('.kk-type-cell');
            const valCell = tr.querySelector('.kk-val-cell');

            const raw = inp ? inp.value.trim() : '';
            if (raw === '' || Number.isNaN(Number(raw))) {
                diffCell.innerHTML = '<span class="text-muted">—</span>';
                typeCell.innerHTML = '<span class="text-muted">—</span>';
                valCell.innerHTML = '<span class="text-muted">—</span>';
                return;
            }

            const diff = Math.round((parseFloat(raw) - book) * 1000) / 1000;
            const val = Math.round(diff * price);
            if (val > 0) tongThua += val;
            else if (val < 0) tongThieu += Math.abs(val);
            tongRong += val;

            if (diff > 0) {
                diffCell.innerHTML = `<span class="text-success">+${fmtQty(diff)}</span>`;
                typeCell.innerHTML = '<span class="badge bg-success">Thừa</span>';
                valCell.innerHTML = `<span class="text-success">+${fmtMoney(val)}</span>`;
            } else if (diff < 0) {
                diffCell.innerHTML = `<span class="text-danger">${fmtQty(diff)}</span>`;
                typeCell.innerHTML = '<span class="badge bg-danger">Thiếu</span>';
                valCell.innerHTML = `<span class="text-danger">${fmtMoney(val)}</span>`;
            } else {
                diffCell.innerHTML = '<span class="text-muted">0</span>';
                typeCell.innerHTML = '<span class="badge bg-secondary">Không chênh lệch</span>';
                valCell.innerHTML = '<span class="text-muted">0 đ</span>';
            }
        });

        tongThuaEl.textContent = '+' + fmtMoney(tongThua);
        tongThieuEl.textContent = '-' + fmtMoney(tongThieu);
        tongRongEl.textContent = (tongRong > 0 ? '+' : '') + fmtMoney(tongRong);
        tongRongEl.className = 'text-end fw-bold fs-6 ' + (tongRong > 0 ? 'text-success' : (tongRong < 0 ? 'text-danger' : 'text-dark'));
    }

    inputs.forEach(inp => inp.addEventListener('input', recalcAll));
})();
</script>
<?php endif; ?>

<?php if (!$isEditMode && in_array($record['trangThai'], ['CHO_BGD_DUYET', 'CHO_QLK_DUYET'], true) && \App\Core\Auth::hasRole(['BGD'])): ?>
<div id="bgdRejectKkModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 480px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-danger"><i class="bi bi-x-circle me-1"></i> Yêu cầu kiểm đếm lại (Từ chối)</span>
            <button type="button" class="btn-close" onclick="document.getElementById('bgdRejectKkModal').style.display='none'"></button>
        </div>
        <form method="POST" action="?route=kiem-ke/reject" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối chứng từ này không?');">
            <?= Csrf::field() ?>
            <input type="hidden" name="maBienBan" value="<?= $maBB ?>">
            <div class="card-body p-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Lý do từ chối / Yêu cầu kiểm đếm lại <span class="text-danger">*</span></label>
                <textarea name="lyDoTuChoi" class="form-control form-control-sm" rows="3" required placeholder="Nhập lý do yêu cầu kiểm đếm lại..."></textarea>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('bgdRejectKkModal').style.display='none'">Đóng</button>
                <button type="submit" class="btn btn-danger btn-sm">Xác nhận từ chối</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
