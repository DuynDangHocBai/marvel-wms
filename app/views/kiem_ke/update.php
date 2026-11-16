<?php
/**
 * View: Cập nhật chênh lệch kiểm kê (Chuẩn KiotViet ERP)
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
$tongChenhLech = (float)($calculated['tongChenhLech'] ?? 0.0);
$giaTriRong = (float)($calculated['giaTriRong'] ?? 0.0);
$isKhongChenhLech = $calculated['isKhongChenhLech'] ?? false;

// Ngưỡng phê duyệt theo BR-01 & BR-08
$thamQuyen = ($tongChenhLech <= 10000000.0) ? 'Quản lý kho duyệt (≤ 10.000.000 đ)' : 'Ban Giám Đốc duyệt (> 10.000.000 đ)';
$trangThaiSauLuu = ($tongChenhLech <= 10000000.0) ? 'CHO_QLK_DUYET' : 'CHO_BGD_DUYET';
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=kiem-ke/index" class="text-decoration-none">Kiểm kê</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maBB ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Cập nhật kết quả chênh lệch kiểm kê: <?= $maBB ?></h4>
            <small class="text-muted">So sánh số liệu thực tế đã kiểm với sổ sách, tính giá trị chênh lệch và chuyển cấp phê duyệt</small>
        </div>
        <div>
            <span class="badge bg-warning text-dark px-3 py-2">ĐANG KIỂM KÊ</span>
        </div>
    </div>

    <form id="kiemKeForm" method="POST" action="?route=kiem-ke/update&id=<?= urlencode($record['maBienBan']) ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="maBienBan" value="<?= $maBB ?>">
        <input type="hidden" name="form_action" id="formActionInput" value="save">

        <!-- THÔNG TIN BIÊN BẢN (CHỈ ĐỌC) -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> 1. THÔNG TIN BIÊN BẢN KIỂM KÊ</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <small class="text-muted d-block mb-1">Mã biên bản</small>
                        <strong class="text-primary fs-5"><?= $maBB ?></strong>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <small class="text-muted d-block mb-1">Kho kiểm kê</small>
                        <span class="fw-bold text-dark"><?= htmlspecialchars($record['maKho']) ?> - <?= htmlspecialchars($record['tenKho'] ?? '') ?></span>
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

        <!-- BẢNG MẶT HÀNG & CHÊNH LỆCH -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark small"><i class="bi bi-box-seam me-1"></i> 2. DANH SÁCH MẶT HÀNG & CHI TIẾT CHÊNH LỆCH</span>
                    <span class="badge bg-secondary ms-2"><?= count($details) ?> mặt hàng</span>
                </div>
                <small class="text-muted">Số thực tế đã được nhập ở bước lập biên bản kiểm kê</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 50px;" class="text-center">STT</th>
                                <th style="width: 120px;">Mã SKU</th>
                                <th>Tên hàng hóa</th>
                                <th>Lô / HSD</th>
                                <th class="text-end" style="width: 110px;">Sổ sách</th>
                                <th class="text-end" style="width: 110px;">Thực tế</th>
                                <th class="text-end" style="width: 120px;">Đơn giá</th>
                                <th class="text-end" style="width: 110px;">Chênh lệch</th>
                                <th class="text-center" style="width: 120px;">Phân loại</th>
                                <th class="text-end" style="width: 150px;">Giá trị chênh lệch</th>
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
                                    <td><code><?= htmlspecialchars($line['maSKU']) ?></code></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($line['tenHang'] ?? '') ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($line['donViTinh'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($line['soLo'] ?? $line['maLo'] ?? 'N/A') ?></strong>
                                        <?php if (!empty($line['ngayHetHan'])): ?>
                                            <small class="text-muted d-block">HSD: <?= htmlspecialchars(date('d/m/Y', strtotime($line['ngayHetHan']))) ?></small>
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
                                            <span class="badge bg-secondary">Khớp</span>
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
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="7" class="text-end fw-bold text-secondary">TỔNG GIÁ TRỊ HÀNG THỪA:</td>
                                <td colspan="3" class="text-end fw-bold text-success">+<?= formatSo($tongThua, true) ?></td>
                            </tr>
                            <tr>
                                <td colspan="7" class="text-end fw-bold text-secondary">TỔNG GIÁ TRỊ HÀNG THIẾU:</td>
                                <td colspan="3" class="text-end fw-bold text-danger">-<?= formatSo($tongThieu, true) ?></td>
                            </tr>
                            <tr class="table-warning">
                                <td colspan="7" class="text-end fw-bold text-dark">TỔNG ĐỘ LỚN CHÊNH LỆCH (|Thừa| + |Thiếu|):</td>
                                <td colspan="3" class="text-end fw-bold text-primary fs-6"><?= formatSo($tongChenhLech, true) ?></td>
                            </tr>
                            <tr>
                                <td colspan="7" class="text-end text-muted">Giá trị chênh lệch ròng (Thừa - Thiếu):</td>
                                <td colspan="3" class="text-end fw-bold"><?= ($giaTriRong >= 0 ? '+' : '') . formatSo($giaTriRong, true) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- KIỂM TRA HỢP LỆ & QUY ĐỊNH PHÊ DUYỆT -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom">
                <span class="fw-bold text-primary small"><i class="bi bi-shield-check me-1"></i> 3. KIỂM TRA TÍNH HỢP LỆ & THẨM QUYỀN PHÊ DUYỆT</span>
            </div>
            <div class="card-body p-3">
                <?php if (!$isValid): ?>
                    <div class="alert alert-danger py-2 small mb-3">
                        <strong class="d-block mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Dữ liệu kiểm kê chưa đủ điều kiện lưu:</strong>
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
                <?php else: ?>
                    <div class="alert alert-success py-2 small mb-3">
                        <i class="bi bi-check-circle-fill me-1"></i> <strong>Dữ liệu hợp lệ:</strong> Toàn bộ mặt hàng đã có đủ số lượng sổ sách, thực tế và đơn giá. Sẵn sàng lưu kết quả.
                    </div>
                <?php endif; ?>

                <div class="p-3 bg-light rounded border">
                    <h6 class="fw-bold mb-2 text-primary small"><i class="bi bi-journal-text me-1"></i> QUY ĐỊNH PHÊ DUYỆT CHÊNH LỆCH KIỂM KÊ:</h6>
                    <ul class="mb-0 small text-muted ps-3">
                        <li><strong>Thẩm quyền dự kiến:</strong> <span class="badge bg-primary"><?= htmlspecialchars($thamQuyen) ?></span></li>
                        <li><strong>Trạng thái sau khi lưu:</strong> Biên bản sẽ tự động chuyển sang trạng thái <code><?= $trangThaiSauLuu ?></code> để người có thẩm quyền phê duyệt.</li>
                        <li><strong>Ràng buộc phạm vi:</strong> Thao tác này <em>tuyệt đối không làm thay đổi tồn kho thực tế</em> (tồn kho chỉ được điều chỉnh sau khi được phê duyệt chính thức).</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- TOOLBAR BOTTOM -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body p-2 d-flex justify-content-between align-items-center bg-white rounded">
                <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Hủy bỏ
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="submitForm('calculate')">
                        <i class="bi bi-calculator me-1"></i> Tính chênh lệch
                    </button>
                    <button type="button" class="btn btn-success btn-sm px-3" <?= !$isValid ? 'disabled' : '' ?> onclick="submitForm('save')">
                        <i class="bi bi-check-lg me-1"></i> Lưu kết quả kiểm kê (Ctrl + S)
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function submitForm(action) {
    document.getElementById('formActionInput').value = action;
    document.getElementById('kiemKeForm').submit();
}

// Phím tắt Ctrl + S
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        <?php if ($isValid): ?>
            submitForm('save');
        <?php else: ?>
            alert('Số liệu biên bản chưa đầy đủ hoặc không hợp lệ để lưu.');
        <?php endif; ?>
    }
});
</script>
