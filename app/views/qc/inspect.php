<?php
use App\Core\Csrf;
$h = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$labels = [
    'DE_NGHI_NHAP' => 'Phiếu nhập kho',
    'NHAP' => 'Phiếu nhập kho',
    'XUAT' => 'Phiếu xuất kho',
    'TRA_VE' => 'Kiểm định định kỳ',
    'HANG_LOI' => 'Kiểm định định kỳ',
];
$qcStatusText = [
    'CHO_KIEM' => 'Chờ kiểm định QC',
    'DAT' => 'Đạt kiểm định',
    'KHONG_DAT' => 'Không đạt kiểm định',
];
$hasLines = !empty($lines);
?>
<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: 78vh">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item"><a href="?route=kiem-dinh-qc/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
            <li class="breadcrumb-item"><a href="?route=kiem-dinh-qc/index" class="text-decoration-none">Kiểm định chất lượng (QA/QC)</a></li>
            <li class="breadcrumb-item active" aria-current="page">Chi tiết kiểm định</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="fw-bold mb-0">
            Chi tiết kiểm định <?= $h($labels[$kind] ?? $kind) ?>: <?= $h($id) ?>
        </h4>
        <a href="?route=kiem-dinh-qc/index" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
        </a>
    </div>

    <?php if (!empty($last)): ?>
        <div class="alert alert-secondary py-2 small">
            Phiếu QC gần nhất: <strong><?= $h($last['maPhieuQC'] ?? '') ?></strong>
            – <?= $h($qcStatusText[$last['ketQuaQC'] ?? ''] ?? ($last['ketQuaQC'] ?? '')) ?>.
        </div>
    <?php endif; ?>

    <?php if (!$hasLines): ?>
        <div class="alert alert-danger">
            Chứng từ chưa có chi tiết SKU/lô/số lượng để QC. Vui lòng bổ sung chứng từ nguồn;
            không thể duyệt khi thiếu dữ liệu kiểm tra.
        </div>
    <?php endif; ?>

    <form method="POST" action="?route=kiem-dinh-qc/save" class="card shadow-sm border-0">
        <div class="card-body">
            <?= Csrf::field() ?>
            <input type="hidden" name="kind" value="<?= $h($kind) ?>">
            <input type="hidden" name="id" value="<?= $h($id) ?>">

            <h6 class="fw-semibold mb-3">Danh sách hàng hóa cần kiểm định</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-4">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Mã lô</th>
                            <th class="text-end">SL khai báo</th>
                            <th style="width:160px;">SL Đạt</th>
                            <th style="width:160px;">SL Không đạt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($lines ?? []) as $i => $line):
                            $lineQty = (float) ($line['soLuong'] ?? 0);
                        ?>
                            <tr class="qc-line-row" data-qty="<?= $h($lineQty) ?>">
                                <td><?= $h($line['maSKU'] ?? '') ?></td>
                                <td><?= $h($line['maLo'] ?? '') ?></td>
                                <td class="text-end fw-semibold"><?= $h(formatSoLuong($lineQty)) ?></td>
                                <td>
                                    <input type="number" step="0.001" min="0" name="items[<?= $i ?>][good]"
                                           class="form-control form-control-sm qc-good-input"
                                           value="<?= $h($lineQty) ?>" required>
                                </td>
                                <td>
                                    <input type="number" step="0.001" min="0" name="items[<?= $i ?>][bad]"
                                           class="form-control form-control-sm qc-bad-input"
                                           value="0" required>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$hasLines): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Không có dữ liệu hàng hóa.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <fieldset class="mb-3" <?= $hasLines ? '' : 'disabled' ?>>
                <legend class="fs-6 fw-semibold">Kết luận QC <span class="text-danger">*</span></legend>
                <div class="row g-2">
                    <div class="col-12 col-md-6">
                        <label for="qc-dat" class="d-flex align-items-center gap-2 border rounded p-3 bg-white" style="cursor: pointer">
                            <input type="radio" class="form-check-input mt-0" name="ketQua" id="qc-dat" value="DAT" checked required>
                            <span class="fw-semibold text-success"><i class="bi bi-check-circle me-1"></i>ĐẠT</span>
                        </label>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="qc-khong-dat" class="d-flex align-items-center gap-2 border rounded p-3 bg-white" style="cursor: pointer">
                            <input type="radio" class="form-check-input mt-0" name="ketQua" id="qc-khong-dat" value="KHONG_DAT" required>
                            <span class="fw-semibold text-danger"><i class="bi bi-x-circle me-1"></i>KHÔNG ĐẠT</span>
                        </label>
                    </div>
                </div>
            </fieldset>

            <label for="qc-ghi-chu" class="form-label fw-semibold">Ghi chú kết quả kiểm định / lý do *</label>
            <textarea id="qc-ghi-chu" name="ghiChu" class="form-control" rows="3" maxlength="2000"
                      required placeholder="Mô tả kết quả kiểm tra thực tế hoặc lý do không đạt..."></textarea>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a href="?route=kiem-dinh-qc/index" class="btn btn-outline-secondary">Quay lại danh sách</a>
            <button type="submit" class="btn btn-primary" <?= $hasLines ? '' : 'disabled' ?>
                    onclick="return confirm('Bạn đã kiểm tra hàng thực tế và xác nhận lưu kết luận QC?')">
                Lưu kết luận QC
            </button>
<script>
document.querySelectorAll('input[name="ketQua"]').forEach(radio => {
    radio.addEventListener('change', () => {
        const isDat = radio.value === 'DAT';
        document.querySelectorAll('.qc-line-row').forEach(row => {
            const qty = row.dataset.qty || '0';
            row.querySelector('.qc-good-input').value = isDat ? qty : '0';
            row.querySelector('.qc-bad-input').value = isDat ? '0' : qty;
        });
    });
});
</script>
        </div>
    </form>
</div>
