<?php
/**
 * View: Lập phiếu xuất kho (Chuẩn KiotViet ERP)
 * @var array $warehouses
 * @var array $pendingOrders Lệnh điều phối xuất chờ lập phiếu (theo kho đang chọn)
 * @var string $maKho Kho xuất đang chọn
 * @var array|null $order Lệnh điều phối xuất đang chọn (kèm items)
 * @var array $qtyInput [ctId => SL thực xuất] đã nhập
 * @var string $ghiChu
 * @var array|null $checked Kết quả kiểm tra hợp lệ (B8) - có thì cho phép Lưu
 * @var array $currentUser
 * @var array $loaiXuatList
 */
use App\Core\Csrf;
use App\Config\Messages;

$noiNhanLabel = [
    'LENH_SAN_XUAT' => 'Lệnh sản xuất',
    'DON_HANG'      => 'Đơn hàng',
    'KHO'           => 'Kho',
];
$items = $order['items'] ?? [];
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=phieu-xuat/index" class="text-decoration-none">Phiếu xuất kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lập phiếu mới</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lập phiếu xuất kho</h4>
            <small class="text-muted">Chọn lệnh điều phối xuất, nhập số lượng thực xuất, kiểm tra và lưu phiếu để cập nhật tồn kho</small>
        </div>
        <div>
            <?php if ($checked): ?>
                <span class="badge bg-info text-dark px-3 py-2">ĐÃ KIỂM TRA - CHỜ LƯU</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark px-3 py-2">ĐANG SOẠN THẢO</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- THẺ 1: CHỌN KHO & LỆNH ĐIỀU PHỐI XUẤT (B3 / Alt 3.1) -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> 1. THÔNG TIN PHIẾU XUẤT</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-3" id="selectForm">
                <input type="hidden" name="route" value="phieu-xuat/create">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Người lập phiếu</label>
                    <input type="text" class="form-control form-control-sm bg-light" readonly
                           value="<?= htmlspecialchars(($currentUser['hoTen'] ?? 'Nhân viên kho') . ' (' . ($currentUser['maNhanVien'] ?? '') . ')') ?>">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Ngày lập</label>
                    <input type="text" class="form-control form-control-sm bg-light" readonly value="<?= date('d/m/Y') ?>">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho xuất</label>
                    <select name="maKho" class="form-select form-select-sm" onchange="document.getElementById('orderSelect').value=''; this.form.submit();">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= $maKho === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Lệnh điều phối xuất <span class="text-danger">*</span></label>
                    <select name="order" id="orderSelect" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Chọn lệnh điều phối xuất cần thực hiện --</option>
                        <?php foreach ($pendingOrders as $o): ?>
                            <option value="<?= htmlspecialchars($o['maPhieuPhanBo']) ?>" <?= ($order['maPhieuPhanBo'] ?? '') === $o['maPhieuPhanBo'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($o['maPhieuPhanBo'] . ' · ' . $o['maKhoNguon'] . ' · ' . ($o['maNoiNhan'] ?? '') . ' · ' . formatSo($o['tongCanXuat'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted"><?= count($pendingOrders) ?> lệnh đang chờ xuất<?= $maKho ? ' tại kho ' . htmlspecialchars($maKho) : '' ?></small>
                </div>
            </form>

            <?php if ($order): ?>
                <hr class="my-3">
                <div class="row g-3 small">
                    <div class="col-md-3">
                        <div class="text-muted">Kho xuất</div>
                        <div class="fw-semibold"><?= htmlspecialchars($order['tenKho']) ?> (<?= htmlspecialchars($order['maKhoNguon']) ?>)</div>
                        <small class="text-muted"><?= htmlspecialchars($order['diaDiem'] ?? '') ?></small>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted">Loại xuất</div>
                        <div class="fw-semibold"><?= htmlspecialchars($loaiXuatList[$order['loaiXuat']] ?? $order['loaiXuat']) ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted">Nơi nhận</div>
                        <div class="fw-semibold"><?= htmlspecialchars($order['maNoiNhan'] ?? '—') ?></div>
                        <small class="text-muted"><?= htmlspecialchars($noiNhanLabel[$order['loaiNoiNhan']] ?? '') ?></small>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted">Người phát lệnh (QLK)</div>
                        <div class="fw-semibold"><?= htmlspecialchars($order['tenNguoiPhatLenh'] ?? $order['maNhanVien']) ?></div>
                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($order['ngayPhanBo'])) ?></small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$order): ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-box-arrow-right fs-1 d-block mb-2"></i>
                <?php if (empty($pendingOrders)): ?>
                    Không có lệnh điều phối xuất nào đang chờ<?= $maKho ? ' tại kho này' : '' ?>. Hãy chọn kho khác hoặc chờ Quản lý kho phát lệnh.
                <?php else: ?>
                    Vui lòng chọn một <strong>lệnh điều phối xuất</strong> để hiển thị hàng hóa và số lượng cần xuất.
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <form method="POST" action="?route=phieu-xuat/create" id="exportForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="order" value="<?= htmlspecialchars($order['maPhieuPhanBo']) ?>">
            <input type="hidden" name="maKho" value="<?= htmlspecialchars($maKho) ?>">
            <input type="hidden" name="action" id="actionInput" value="check">

            <!-- THẺ 2: HÀNG HÓA CẦN XUẤT (B4-B6) -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold text-dark small"><i class="bi bi-box-seam me-1"></i> 2. HÀNG HÓA VÀ SỐ LƯỢNG THỰC XUẤT</span>
                        <span class="badge bg-secondary ms-2"><?= count($items) ?> dòng</span>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="fillAll()">
                        <i class="bi bi-magic me-1"></i> Điền đủ số lượng cần xuất
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light fw-bold text-secondary">
                                <tr>
                                    <th class="text-center" style="width: 45px;">STT</th>
                                    <th>Hàng hóa</th>
                                    <th>Lô / HSD</th>
                                    <th>Vị trí</th>
                                    <th class="text-end" style="width: 110px;">Cần xuất</th>
                                    <th class="text-end" style="width: 110px;">Tồn tại vị trí</th>
                                    <th class="text-end" style="width: 140px;">SL thực xuất</th>
                                    <th class="text-end" style="width: 110px;">Đơn giá</th>
                                    <th class="text-end" style="width: 130px;">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $i => $it): ?>
                                    <?php
                                    $id = (string)$it['id'];
                                    $canXuat = (float)$it['soLuongCanXuat'];
                                    $ton = (float)$it['soLuongTon'];
                                    $default = min($canXuat, $ton);
                                    $val = $qtyInput[$id] ?? $default;
                                    $max = min($canXuat, $ton);
                                    ?>
                                    <tr class="line-row" data-id="<?= htmlspecialchars($id) ?>" data-can="<?= $canXuat ?>" data-ton="<?= $ton ?>" data-price="<?= (float)$it['giaNhap'] ?>">
                                        <td class="text-center"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang']) ?></div>
                                            <small class="text-muted"><code><?= htmlspecialchars($it['maSKU']) ?></code> · <?= htmlspecialchars($it['donViTinh']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($it['soLo'] ?? $it['maLo']) ?></strong>
                                            <small class="text-muted d-block">HSD: <?= $it['ngayHetHan'] ? date('d/m/Y', strtotime($it['ngayHetHan'])) : '—' ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($it['maViTri']) ?></div>
                                            <small class="text-muted">Kệ <?= htmlspecialchars($it['maKe'] ?? '-') ?> · Tầng <?= htmlspecialchars((string)($it['tang'] ?? '-')) ?></small>
                                        </td>
                                        <td class="text-end fw-bold"><?= formatSo($canXuat) ?></td>
                                        <td class="text-end <?= $ton < $canXuat ? 'text-danger fw-bold' : '' ?>"><?= formatSo($ton) ?></td>
                                        <td class="text-end">
                                            <input type="number" name="qty[<?= htmlspecialchars($id) ?>]" class="form-control form-control-sm text-end fw-bold qty-input"
                                                   min="0" max="<?= $max ?>" step="any" value="<?= htmlspecialchars((string)$val) ?>" oninput="onQtyChange()">
                                            <div class="invalid-feedback text-start small">Vượt SL cần xuất / tồn kho</div>
                                        </td>
                                        <td class="text-end"><?= formatSo($it['giaNhap'], true) ?></td>
                                        <td class="text-end fw-bold text-danger line-total">0 đ</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light py-2 px-3 small text-muted">
                    Số lượng thực xuất không được vượt quá số lượng cần xuất và số lượng tồn kho tại vị trí. Nhập 0 nếu không xuất dòng đó.
                </div>
            </div>

            <!-- THẺ 3: TỔNG HỢP (B8) -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-2 px-3 border-bottom">
                    <span class="fw-bold text-primary small"><i class="bi bi-calculator me-1"></i> 3. TỔNG HỢP PHIẾU XUẤT</span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="card border p-3">
                                <small class="text-muted d-block mb-1">TỔNG SỐ LƯỢNG CẦN XUẤT</small>
                                <h4 class="fw-bold mb-0 text-dark" id="kpiCan">0</h4>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border p-3">
                                <small class="text-muted d-block mb-1">TỔNG SỐ LƯỢNG THỰC XUẤT</small>
                                <h4 class="fw-bold mb-0 text-primary" id="kpiThuc">0</h4>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border border-danger p-3 bg-light">
                                <small class="text-danger fw-semibold d-block mb-1">TỔNG GIÁ TRỊ XUẤT</small>
                                <h4 class="fw-bold mb-0 text-danger" id="kpiTien">0 đ</h4>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Ghi chú phiếu xuất</label>
                        <textarea name="ghiChu" class="form-control form-control-sm" rows="2" maxlength="1000" placeholder="Ghi chú thêm (không bắt buộc)..."><?= htmlspecialchars($ghiChu) ?></textarea>
                    </div>

                    <?php if ($checked): ?>
                        <div class="alert alert-success py-2 small mt-3 mb-0" id="checkedBox">
                            <i class="bi bi-check-circle me-1"></i>
                            Hệ thống đã kiểm tra: <strong><?= count($checked['lines']) ?></strong> dòng hợp lệ,
                            tổng thực xuất <strong><?= formatSo($checked['tongSoLuong']) ?></strong>,
                            giá trị <strong><?= formatSo($checked['tongGiaTri'], true) ?></strong>.
                            Vui lòng kiểm tra lại thông tin và chọn <strong>"Lưu phiếu"</strong>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TOOLBAR -->
            <div class="card shadow-sm border-0 mt-3">
                <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                    <a href="?route=phieu-xuat/index" class="btn btn-outline-secondary btn-sm"
                       onclick="return confirm(<?= htmlspecialchars(json_encode(Messages::PX_CONFIRM_CANCEL, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)">
                        <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                    </a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="submitExport('check')">
                            <i class="bi bi-clipboard-check me-1"></i> Kiểm tra thông tin
                        </button>
                        <button type="button" class="btn btn-success btn-sm px-3" id="btnSave" onclick="onSaveClick()">
                            <i class="bi bi-check-lg me-1"></i> Lưu phiếu (Ctrl + S)
                        </button>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php if ($order): ?>
<script>
// Đã qua bước kiểm tra (B8) và chưa sửa số lượng -> nút "Lưu phiếu" sẽ lưu thật (B10)
let daKiemTra = <?= $checked ? 'true' : 'false' ?>;

function fmt(n) { return (Math.round(n * 1000) / 1000).toLocaleString('vi-VN'); }

function recalc() {
    let can = 0, thuc = 0, tien = 0, ok = true;
    document.querySelectorAll('.line-row').forEach(row => {
        const input = row.querySelector('.qty-input');
        const c = parseFloat(row.dataset.can) || 0;
        const t = parseFloat(row.dataset.ton) || 0;
        const p = parseFloat(row.dataset.price) || 0;
        const q = parseFloat(input.value);
        const valid = input.value !== '' && !isNaN(q) && q >= 0 && q <= c && q <= t;
        input.classList.toggle('is-invalid', !valid);
        if (!valid) ok = false;
        const qq = valid ? q : 0;
        can += c; thuc += qq; tien += qq * p;
        row.querySelector('.line-total').innerText = Math.round(qq * p).toLocaleString('vi-VN') + ' đ';
    });
    document.getElementById('kpiCan').innerText = fmt(can);
    document.getElementById('kpiThuc').innerText = fmt(thuc);
    document.getElementById('kpiTien').innerText = Math.round(tien).toLocaleString('vi-VN') + ' đ';
    return ok;
}

function onQtyChange() {
    daKiemTra = false; // Alt 7.1: điều chỉnh số lượng -> phải kiểm tra lại
    const box = document.getElementById('checkedBox');
    if (box) box.remove();
    recalc();
}

function fillAll() {
    document.querySelectorAll('.line-row').forEach(row => {
        const c = parseFloat(row.dataset.can) || 0;
        const t = parseFloat(row.dataset.ton) || 0;
        row.querySelector('.qty-input').value = Math.min(c, t);
    });
    onQtyChange();
}

function submitExport(action) {
    document.getElementById('actionInput').value = action;
    document.getElementById('exportForm').submit();
}

function onSaveClick() {
    if (!daKiemTra) {
        // B7 -> B8: hệ thống kiểm tra thông tin phiếu xuất trước
        submitExport('check');
        return;
    }
    if (confirm('Xác nhận lưu phiếu xuất kho? Tồn kho sẽ được trừ ngay sau khi lưu.')) {
        submitExport('save');
    }
}

document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        onSaveClick();
    }
});

document.addEventListener('DOMContentLoaded', recalc);
</script>
<?php endif; ?>
