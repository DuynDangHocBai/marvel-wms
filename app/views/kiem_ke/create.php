<?php

/** View lập biên bản kiểm kê mới. */

use App\Core\Csrf;
use App\Core\Auth;

// Khởi tạo dữ liệu đầu vào
$inputActual = (isset($inputActual) && is_array($inputActual))
    ? $inputActual : [];

$currentUser = Auth::user() ?? [];

$khoList = (isset($khoList) && is_array($khoList))
    ? $khoList : [];

$items = (isset($items) && is_array($items))
    ? $items : [];

$maKho = isset($maKho) ? (string) $maKho : '';

$ngayKiemKe = isset($ngayKiemKe)
    ? (string) $ngayKiemKe
    : date('Y-m-d');

$errors = (isset($errors) && is_array($errors))
    ? $errors : [];

// Hàm escape dữ liệu HTML
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

?>
<div class="p-3" style="background-color:#f8f9fa;min-height:calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=kiem-ke/index" class="text-decoration-none">Kiểm kê kho</a></li>
                    <li class="breadcrumb-item active">Lập biên bản mới</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Lập biên bản kiểm kê kho</h4>
            <small class="text-muted">Chọn kho, nhập số lượng thực tế và lưu biên bản</small>
        </div>
        <span class="badge bg-info text-dark px-3 py-2">ĐANG LẬP BIÊN BẢN</span>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger py-2">
            <strong>Không thể lưu biên bản:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="?route=kiem-ke/create" id="createStocktakeForm">
        <?= Csrf::field() ?>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3">
                <span class="fw-bold text-primary small">
                    <i class="bi bi-info-circle me-1"></i> 1. THÔNG TIN KIỂM KÊ
                </span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Người lập biên bản</label>
                        <input class="form-control form-control-sm bg-light"
                            value="<?= $e(($currentUser['hoTen'] ?? 'Quản lý kho') . ' (' . ($currentUser['maNhanVien'] ?? '') . ')') ?>"
                            readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">
                            Ngày kiểm kê <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="ngayKiemKe"
                            class="form-control form-control-sm"
                            value="<?= $e($ngayKiemKe) ?>"
                            max="<?= $e(date('Y-m-d')) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">
                            Kho cần kiểm kê <span class="text-danger">*</span>
                        </label>
                        <select name="maKho" id="maKho"
                            class="form-select form-select-sm" required>
                            <option value="">-- Chọn kho --</option>
                            <?php foreach ($khoList as $k): ?>
                                <option value="<?= $e($k['maKho'] ?? '') ?>"
                                    <?= $maKho === (string) ($k['maKho'] ?? '') ? 'selected' : '' ?>>
                                    <?= $e(($k['maKho'] ?? '') . ' - ' . ($k['tenKho'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Chọn kho để tải danh sách tồn kho.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-box-seam me-1"></i> 2. DANH SÁCH HÀNG HÓA KIỂM KÊ
                    </span>
                    <span class="badge bg-primary ms-2"><?= count($items) ?> dòng hàng</span>
                </div>

                <?php if ($items): ?>
                    <input type="search" id="filterStocktake"
                        class="form-control form-control-sm"
                        placeholder="Tìm SKU, tên hàng, số lô..."
                        style="max-width:260px">
                <?php endif; ?>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0"
                        id="stocktakeTable" style="font-size:13px">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width:55px">STT</th>
                                <th>SKU / Tên hàng</th>
                                <th>Lô hàng / HSD</th>
                                <th>Vị trí</th>
                                <th class="text-end" style="width:130px">Số lượng sổ sách</th>
                                <th class="text-end" style="width:180px">Số lượng thực tế</th>
                                <th>Đơn vị</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($maKho === ''): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Vui lòng chọn kho để tải danh sách hàng hóa tồn kho.
                                    </td>
                                </tr>
                            <?php elseif (!$items): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Kho này hiện chưa có hàng tồn để kiểm kê.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $i => $item):
                                    $key = (string) ($item['maLo'] ?? '') . '|' . (string) ($item['maViTri'] ?? '');
                                ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $i + 1 ?></td>

                                        <td>
                                            <strong><?= $e($item['tenHang'] ?? '') ?></strong>
                                            <small class="d-block text-muted">
                                                <?= $e($item['maSKU'] ?? '') ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= $e($item['soLo'] ?? '') ?>
                                            <?php if (!empty($item['ngayHetHan'])): ?>
                                                <small class="d-block text-muted">
                                                    HSD: <?= $e(date('d/m/Y', strtotime($item['ngayHetHan']))) ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>

                                        <td><?= $e($item['maViTri'] ?? '') ?></td>

                                        <td class="text-end fw-semibold">
                                            <?= function_exists('formatSo')
                                                ? formatSo((float) ($item['soLuongSoSach'] ?? 0))
                                                : number_format((float) ($item['soLuongSoSach'] ?? 0), 3) ?>
                                        </td>

                                        <td>
                                            <input type="number" min="0" step="0.001"
                                                class="form-control form-control-sm text-end actual-qty"
                                                name="actual[<?= $e($key) ?>]"
                                                value="<?= $e($inputActual[$key] ?? '') ?>"
                                                placeholder="Nhập số đếm">
                                        </td>

                                        <td><?= $e($item['donViTinh'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-light small text-muted">
                Có thể để trống dòng chưa kiểm đếm; biên bản sẽ ở trạng thái
                Đang kiểm kê để tiếp tục cập nhật. Số lượng đã nhập phải là số không âm.
            </div>
        </div>

        <div class="d-flex justify-content-between gap-2">
            <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại
            </a>

            <button type="submit" class="btn btn-primary btn-sm" <?= !$items ? 'disabled' : '' ?>>
                <i class="bi bi-save me-1"></i> Lưu biên bản kiểm kê
            </button>
        </div>
    </form>
</div>

<script>
    (function() {
        const warehouse = document.getElementById('maKho');

        warehouse?.addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('route', 'kiem-ke/create');

            if (this.value) {
                url.searchParams.set('maKho', this.value);
            } else {
                url.searchParams.delete('maKho');
            }

            window.location.href = url.toString();
        });

        document.getElementById('filterStocktake')?.addEventListener('input', function() {
            const q = this.value.toLocaleLowerCase('vi');

            document.querySelectorAll('#stocktakeTable tbody tr').forEach(row => {
                row.hidden = !row.innerText.toLocaleLowerCase('vi').includes(q);
            });
        });
    })();
</script>