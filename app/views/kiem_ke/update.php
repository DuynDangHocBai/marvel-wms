<?php
/**
 * View: Cập nhật chênh lệch kiểm kê (UC 2.6.3 - Chuẩn KiotViet tối giản)
 * @var array $record Thông tin biên bản và các dòng mặt hàng
 * @var array $calculated Kết quả tính toán chênh lệch từ Service
 */
use App\Core\Csrf;

$maBB = htmlspecialchars($record['maBienBan'] ?? '');
$isValid = $calculated['valid'] ?? false;
$errors = $calculated['errors'] ?? [];
$details = $calculated['chiTiet'] ?? ($record['chiTiet'] ?? []);
$tongThua = (float)($calculated['tongThua'] ?? 0.0);
$tongThieu = (float)($calculated['tongThieu'] ?? 0.0);
$giaTriRong = (float)($calculated['giaTriRong'] ?? 0.0);
$isKhongChenhLech = $calculated['isKhongChenhLech'] ?? false;
$lyDoChung = (string)($record['lyDoChenhLech'] ?? 'Không có');
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
                    <li class="breadcrumb-item"><a href="?route=kiem-ke/index" class="text-decoration-none">Kiểm kê &amp; Chênh lệch kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Cập nhật chênh lệch: <?= $maBB ?></li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Cập nhật chênh lệch kiểm kê: <?= $maBB ?></h1>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge bg-warning text-dark px-3 py-2">Chờ BGD duyệt</span>
            <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <form id="kiemKeForm" method="POST" action="?route=kiem-ke/chenh-lech&id=<?= urlencode($record['maBienBan']) ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="maBienBan" value="<?= $maBB ?>">
        <input type="hidden" name="form_action" id="formActionInput" value="save">

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-info-circle me-1" style="color: #1d4ed8;"></i> Thông tin chung biên bản kiểm kê</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <small class="text-muted d-block mb-1">Mã biên bản</small>
                        <strong class="text-primary"><?= $maBB ?></strong>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <small class="text-muted d-block mb-1">Kho kiểm kê</small>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($record['maKho']) ?> - <?= htmlspecialchars($record['tenKho'] ?? '') ?></span>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <small class="text-muted d-block mb-1">Ngày kiểm kê</small>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars(date('d/m/Y', strtotime($record['ngayKiemKe']))) ?></span>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <small class="text-muted d-block mb-1">Người lập biên bản</small>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($record['tenNhanVienLap'] ?? $record['maNhanVienLap']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-box-seam me-1" style="color: #1d4ed8;"></i> Danh sách mặt hàng &amp; Chi tiết chênh lệch</span>
                    <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= count($details) ?> mặt hàng</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 45px;" class="text-center">STT</th>
                                <th>Mã SKU &amp; Tên hàng</th>
                                <th>Lô / Vị trí</th>
                                <th class="text-end" style="width: 110px;">SL sổ sách</th>
                                <th class="text-end" style="width: 110px;">SL thực tế</th>
                                <th class="text-end" style="width: 115px;">Đơn giá</th>
                                <th class="text-end" style="width: 110px;">SL chênh lệch</th>
                                <th class="text-center" style="width: 130px;">Phân loại</th>
                                <th class="text-end" style="width: 145px;">Giá trị chênh lệch (VNĐ)</th>
                                <th>Lý do</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $idx => $line): ?>
                                <?php
                                $diff = $line['soLuongChenhLech'] ?? null;
                                $phanLoai = $line['phanLoai'] ?? 'KHOP';
                                $val = $line['giaTriChenhLech'] ?? 0.0;
                                ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-semibold text-primary"><?= htmlspecialchars($line['maSKU']) ?></div>
                                        <div class="small text-dark"><?= htmlspecialchars($line['tenHang'] ?? '') ?> <span class="text-muted">(<?= htmlspecialchars($line['donViTinh'] ?? '') ?>)</span></div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($line['soLo'] ?? $line['maLo'] ?? 'N/A') ?></strong>
                                        <?php if (!empty($line['maViTri'])): ?>
                                            <small class="text-muted d-block"><code><?= htmlspecialchars($line['maViTri']) ?></code></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?= $line['soLuongSoSach'] !== null ? formatSo($line['soLuongSoSach']) : '<span class="text-danger fw-bold">Chưa có</span>' ?>
                                    </td>
                                    <td class="text-end">
                                        <?= $line['soLuongThucTe'] !== null ? formatSo($line['soLuongThucTe']) : '<span class="text-danger fw-bold">Chưa có</span>' ?>
                                    </td>
                                    <td class="text-end">
                                        <?= $line['donGia'] !== null ? formatSo($line['donGia'], true) : '<span class="text-danger fw-bold">Chưa có</span>' ?>
                                    </td>
                                    <td class="text-end fw-bold">
                                        <?php if ($diff !== null): ?>
                                            <?php if ($diff > 0): ?>
                                                <span class="text-success">+<?= formatSo($diff) ?></span>
                                            <?php elseif ($diff < 0): ?>
                                                <span class="text-danger"><?= formatSo($diff) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">0</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($phanLoai === 'THUA'): ?>
                                            <span class="badge bg-success">Thừa</span>
                                        <?php elseif ($phanLoai === 'THIEU'): ?>
                                            <span class="badge bg-danger">Thiếu</span>
                                        <?php elseif ($phanLoai === 'KHOP'): ?>
                                            <span class="badge bg-secondary">Không chênh lệch</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">Chưa tính</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold">
                                        <?php if ($val > 0): ?>
                                            <span class="text-success">+<?= formatSo($val, true) ?></span>
                                        <?php elseif ($val < 0): ?>
                                            <span class="text-danger"><?= formatSo($val, true) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted"><?= formatSo(0, true) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= htmlspecialchars($lyDoChung) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="8" class="text-end fw-semibold text-secondary">Tổng giá trị hàng thừa:</td>
                                <td colspan="2" class="text-end fw-bold text-success">+<?= formatSo($tongThua, true) ?></td>
                            </tr>
                            <tr>
                                <td colspan="8" class="text-end fw-semibold text-secondary">Tổng giá trị hàng thiếu:</td>
                                <td colspan="2" class="text-end fw-bold text-danger">-<?= formatSo($tongThieu, true) ?></td>
                            </tr>
                            <tr>
                                <td colspan="8" class="text-end fw-bold text-dark">Tổng giá trị chênh lệch (Tổng đại số):</td>
                                <td colspan="2" class="text-end fw-bold fs-6 <?= $giaTriRong > 0 ? 'text-success' : ($giaTriRong < 0 ? 'text-danger' : 'text-dark') ?>">
                                    <?= ($giaTriRong > 0 ? '+' : '') . formatSo($giaTriRong, true) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <?php if (!$isValid): ?>
            <div class="alert alert-danger py-2 small mb-3">
                <strong class="d-block mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Dữ liệu kiểm kê chưa đủ điều kiện tính/lưu:</strong>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif ($isKhongChenhLech): ?>
            <div class="alert alert-success py-2 small mb-3">
                <i class="bi bi-check-circle-fill me-1"></i> <strong>Không chênh lệch:</strong> Số lượng thực tế khớp 100% với sổ sách kho.
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-end gap-2 bg-white rounded">
                <a href="?route=kiem-ke/index" class="btn btn-danger btn-sm"
                   onclick="return confirm('Bạn có chắc chắn muốn hủy bỏ thao tác này?')">
                    Hủy bỏ
                </a>
                <button type="button" class="btn btn-primary btn-sm px-3" style="background-color: #1d4ed8; border-color: #1d4ed8;" onclick="submitForm('calculate')">
                    <i class="bi bi-calculator me-1"></i> Tính chênh lệch
                </button>
                <button type="button" class="btn btn-success btn-sm px-3" <?= !$isValid ? 'disabled' : '' ?> onclick="submitForm('save')">
                    <i class="bi bi-check-lg me-1"></i> Lưu chênh lệch
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function submitForm(action) {
    if (action === 'save' && !confirm('Xác nhận lưu kết quả chênh lệch kiểm kê?')) {
        return;
    }
    document.getElementById('formActionInput').value = action;
    document.getElementById('kiemKeForm').submit();
}
</script>
