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
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=products/index" class="text-decoration-none">Hàng hóa</a></li>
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
                    <div class="col-md-3">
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

                    <div class="col-md-5">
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

                    <div class="col-md-3">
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
                        <input type="text"
                               id="nhomHang"
                               name="nhomHang"
                               class="form-control form-control-sm"
                               placeholder="Bánh quy, Kẹo dẻo, Bột..."
                               value="<?= htmlspecialchars($product['nhomHang'] ?? '') ?>">
                    </div>

                    <div class="col-md-5">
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
                    <div class="col-md-3">
                        <label class="form-label" for="giaNhap">Giá vốn (Giá nhập) <span class="text-danger">*</span></label>
                        <input type="number"
                               id="giaNhap"
                               name="giaNhap"
                               class="form-control form-control-sm text-end fw-bold"
                               required
                               min="0.01"
                               step="any"
                               placeholder="0"
                               value="<?= htmlspecialchars($product['giaNhap'] ?? '') ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="giaBan">Giá bán niêm yết <span class="text-danger">*</span></label>
                        <input type="number"
                               id="giaBan"
                               name="giaBan"
                               class="form-control form-control-sm text-end fw-bold text-primary"
                               required
                               min="0.01"
                               step="any"
                               placeholder="0"
                               value="<?= htmlspecialchars($product['giaBan'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="maNCC">Nhà cung cấp</label>
                        <select id="maNCC" name="maNCC" class="form-select form-select-sm">
                            <option value="">-- Chưa gán / Sản xuất nội bộ --</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= htmlspecialchars($s['maNCC']) ?>" <?= ($product['maNCC'] ?? '') === $s['maNCC'] ? 'selected' : '' ?>>
                                    [<?= htmlspecialchars($s['maNCC']) ?>] <?= htmlspecialchars($s['tenNCC']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="tonToiThieu">Tồn tối thiểu (Min)</label>
                        <input type="number"
                               id="tonToiThieu"
                               name="tonToiThieu"
                               class="form-control form-control-sm text-end"
                               min="0"
                               step="any"
                               value="<?= htmlspecialchars($product['tonToiThieu'] ?? '0') ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="tonToiDa">Tồn tối đa (Max)</label>
                        <input type="number"
                               id="tonToiDa"
                               name="tonToiDa"
                               class="form-control form-control-sm text-end"
                               min="0"
                               step="any"
                               value="<?= htmlspecialchars($product['tonToiDa'] ?? '0') ?>">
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
                <button type="button" class="btn btn-secondary btn-sm me-2" onclick="confirmCancel()">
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
</script>
