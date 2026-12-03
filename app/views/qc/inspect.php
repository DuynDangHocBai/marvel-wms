<?php
use App\Core\Csrf;
$h = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$labels = [
    'DE_NGHI_NHAP' => 'Đề nghị nhập kho',
    'NHAP' => 'Phiếu nhập kho',
    'XUAT' => 'Phiếu xuất kho',
    'TRA_VE' => 'Hàng trả về',
    'HANG_LOI' => 'Hàng lỗi/hỏng',
];
$hasLines = !empty($lines);
?>
<div class="container-fluid p-3 p-md-4 bg-light" style="min-height: 78vh">
    <nav class="small mb-2">
        <a href="?route=kiem-dinh-qc/index">Phiếu chờ QC duyệt</a>
        / <?= $h($id) ?>
    </nav>

    <h4 class="fw-bold mb-3">
        Kiểm định <?= $h($labels[$kind] ?? $kind) ?>: <?= $h($id) ?>
    </h4>

    <div class="alert alert-warning py-2 small">
        QC cần kiểm tra hàng thực tế trước khi kết luận. Chọn <strong>ĐẠT</strong> nếu toàn bộ số lượng
        của chứng từ đạt; chọn <strong>KHÔNG ĐẠT</strong> nếu chứng từ không đủ điều kiện thông qua.
        Hệ thống tự ghi nhận số lượng theo chứng từ, không tự tăng tồn kho hoặc phát lệnh.
        Nếu chỉ một phần hàng đạt, cần tách/điều chỉnh chứng từ theo quy trình trước khi duyệt.
    </div>

    <?php if (!empty($last)): ?>
        <div class="alert alert-secondary py-2 small">
            Phiếu QC gần nhất: <strong><?= $h($last['maPhieuQC'] ?? '') ?></strong>
            – <?= $h($last['ketQuaQC'] ?? '') ?>.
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
                        <tr><th>SKU</th><th>Mã lô</th><th>Số lượng chứng từ</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (($lines ?? []) as $line): ?>
                            <tr>
                                <td><?= $h($line['maSKU'] ?? '') ?></td>
                                <td><?= $h($line['maLo'] ?? '') ?></td>
                                <td><?= $h($line['soLuong'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$hasLines): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Không có dữ liệu hàng hóa.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <fieldset class="mb-3" <?= $hasLines ? '' : 'disabled' ?>>
                <legend class="fs-6 fw-semibold">Kết luận QC <span class="text-danger">*</span></legend>
                <div class="row g-2">
                    <div class="col-12 col-md-6">
                        <label for="qc-dat" class="d-flex align-items-center gap-2 border rounded p-3 bg-white" style="cursor: pointer">
                            <input type="radio" class="form-check-input mt-0" name="ketQua" id="qc-dat" value="DAT" required>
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
        </div>
    </form>
</div>
