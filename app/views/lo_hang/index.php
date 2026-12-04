<?php
/**
 * View: Tra cứu thông tin theo lô (Chuẩn KiotViet ERP tối giản - UC 2.3.1)
 */
$items = $items ?? [];
$filters = $filters ?? [];
$pagination = $pagination ?? [];

$keywordVal = $filters['keyword'] ?? '';
if ($keywordVal === '') {
    $keywordVal = $filters['maLo'] ?: ($filters['maSKU'] ?: ($filters['tenHang'] ?? ''));
}

$dateTypeVal = $filters['dateType'] ?? 'HAN_SU_DUNG';
$tuNgayVal = $filters['tuNgay'] ?? '';
$denNgayVal = $filters['denNgay'] ?? '';
if ($tuNgayVal === '' && $denNgayVal === '') {
    if (!empty($filters['ngayNhapTu']) || !empty($filters['ngayNhapDen'])) {
        $dateTypeVal = 'NGAY_NHAP';
        $tuNgayVal = $filters['ngayNhapTu'] ?? '';
        $denNgayVal = $filters['ngayNhapDen'] ?? '';
    } elseif (!empty($filters['ngaySanXuatTu']) || !empty($filters['ngaySanXuatDen'])) {
        $dateTypeVal = 'NGAY_SAN_XUAT';
        $tuNgayVal = $filters['ngaySanXuatTu'] ?? '';
        $denNgayVal = $filters['ngaySanXuatDen'] ?? '';
    } elseif (!empty($filters['hanTu']) || !empty($filters['hanDen'])) {
        $dateTypeVal = 'HAN_SU_DUNG';
        $tuNgayVal = $filters['hanTu'] ?? '';
        $denNgayVal = $filters['hanDen'] ?? '';
    }
}

$exportQuery = http_build_query(array_filter([
    'route'              => 'tra-cuu-lo/index',
    'export'             => '1',
    'keyword'            => $keywordVal,
    'nguonLo'            => $filters['nguonLo'] ?? '',
    'trangThaiChatLuong' => $filters['trangThaiChatLuong'] ?? '',
    'trangThai'          => $filters['trangThai'] ?? '',
    'dateType'           => $dateTypeVal,
    'tuNgay'             => $tuNgayVal,
    'denNgay'            => $denNgayVal,
], static fn($v) => $v !== ''));

$todayDate = date('Y-m-d');
$nearExpiryDate = date('Y-m-d', strtotime('+30 days'));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item">
                    <a href="?route=dashboard/index" class="text-decoration-none">Hàng hóa</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Tra cứu thông tin theo lô</li>
            </ol>
        </nav>
        <h4 class="mb-1 fw-bold text-dark">Tra cứu thông tin theo lô</h4>
        <small class="text-muted">Tra cứu thông tin lô hàng, hạn sử dụng FEFO, tồn kho, vị trí lưu trữ và chất lượng</small>
    </div>

    <!-- ĐIỀU KIỆN TRA CỨU (2 HÀNG CÂN ĐỐI) -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;">
                <i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu
            </span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="">
                <input type="hidden" name="route" value="tra-cuu-lo/index">

                <!-- Hàng 1: 4 ô -->
                <div class="row g-2 mb-2">
                    <div class="col-lg-4 col-md-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa tìm kiếm (Mã lô / Số lô / SKU / Tên hàng)</label>
                        <input type="text" name="keyword" class="form-control form-control-sm"
                               placeholder="Nhập mã lô, số lô, SKU hoặc tên mặt hàng..."
                               value="<?= htmlspecialchars($keywordVal) ?>">
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Nguồn lô</label>
                        <select name="nguonLo" class="form-select form-select-sm">
                            <option value="">-- Tất cả nguồn --</option>
                            <option value="MUA_NCC" <?= ($filters['nguonLo'] ?? '') === 'MUA_NCC' ? 'selected' : '' ?>>Mua hàng NCC</option>
                            <option value="SAN_XUAT" <?= ($filters['nguonLo'] ?? '') === 'SAN_XUAT' ? 'selected' : '' ?>>Sản xuất nội bộ</option>
                            <option value="TRA_VE" <?= ($filters['nguonLo'] ?? '') === 'TRA_VE' ? 'selected' : '' ?>>Hàng trả về</option>
                            <?php if (($filters['nguonLo'] ?? '') === 'CO_PHIEU_NHAP'): ?>
                                <option value="CO_PHIEU_NHAP" selected>Có phiếu nhập kho</option>
                            <?php elseif (($filters['nguonLo'] ?? '') === 'CHUA_XAC_DINH'): ?>
                                <option value="CHUA_XAC_DINH" selected>Chưa xác định nguồn</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Chất lượng</label>
                        <select name="trangThaiChatLuong" class="form-select form-select-sm">
                            <option value="">-- Tất cả --</option>
                            <option value="DAT" <?= ($filters['trangThaiChatLuong'] ?? '') === 'DAT' ? 'selected' : '' ?>>Đạt</option>
                            <option value="CHO_KIEM" <?= ($filters['trangThaiChatLuong'] ?? '') === 'CHO_KIEM' ? 'selected' : '' ?>>Chờ kiểm định</option>
                            <option value="KHONG_DAT" <?= ($filters['trangThaiChatLuong'] ?? '') === 'KHONG_DAT' ? 'selected' : '' ?>>Không đạt</option>
                            <?php if (($filters['trangThaiChatLuong'] ?? '') === 'CACH_LY'): ?>
                                <option value="CACH_LY" selected>Cách ly</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái lô</label>
                        <select name="trangThai" class="form-select form-select-sm">
                            <option value="">-- Tất cả --</option>
                            <option value="HOAT_DONG" <?= ($filters['trangThai'] ?? '') === 'HOAT_DONG' ? 'selected' : '' ?>>Hoạt động</option>
                            <option value="SAP_HET_HAN" <?= ($filters['trangThai'] ?? '') === 'SAP_HET_HAN' ? 'selected' : '' ?>>Sắp hết hạn</option>
                            <option value="HET_HAN" <?= ($filters['trangThai'] ?? '') === 'HET_HAN' ? 'selected' : '' ?>>Hết hạn</option>
                            <option value="TAM_KHOA" <?= ($filters['trangThai'] ?? '') === 'TAM_KHOA' ? 'selected' : '' ?>>Ngừng hoạt động (Khóa)</option>
                            <option value="DA_XUAT_HET" <?= ($filters['trangThai'] ?? '') === 'DA_XUAT_HET' ? 'selected' : '' ?>>Ngừng hoạt động (Đã xuất hết)</option>
                        </select>
                    </div>
                </div>

                <!-- Hàng 2: Mốc thời gian + Từ ngày / Đến ngày + Nút hành động -->
                <div class="row g-2 align-items-end">
                    <div class="col-lg-3 col-md-4">
                        <label class="form-label small fw-semibold text-secondary mb-1">Loại mốc thời gian</label>
                        <select name="dateType" class="form-select form-select-sm">
                            <option value="HAN_SU_DUNG" <?= $dateTypeVal === 'HAN_SU_DUNG' ? 'selected' : '' ?>>Hạn sử dụng</option>
                            <option value="NGAY_NHAP" <?= $dateTypeVal === 'NGAY_NHAP' ? 'selected' : '' ?>>Ngày nhập kho</option>
                            <option value="NGAY_SAN_XUAT" <?= $dateTypeVal === 'NGAY_SAN_XUAT' ? 'selected' : '' ?>>Ngày sản xuất</option>
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <label class="form-label small fw-semibold text-secondary mb-1">Từ ngày</label>
                        <input type="date" name="tuNgay" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($tuNgayVal) ?>">
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <label class="form-label small fw-semibold text-secondary mb-1">Đến ngày</label>
                        <input type="date" name="denNgay" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($denNgayVal) ?>">
                    </div>

                    <div class="col-lg-3 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill fw-semibold">
                            <i class="bi bi-search me-1"></i> Tra cứu
                        </button>
                        <a href="?route=tra-cuu-lo/index" class="btn btn-outline-secondary btn-sm px-3" title="Làm mới bộ lọc">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- DANH SÁCH LÔ HÀNG -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold small text-dark">
                    <i class="bi bi-table me-1 text-primary"></i> Danh sách lô hàng
                </span>
                <span class="badge rounded-pill bg-light text-secondary border fw-normal">
                    <?= (int)($pagination['totalRecords'] ?? count($items)) ?> lô hàng
                </span>
            </div>
            <a href="?<?= htmlspecialchars($exportQuery) ?>" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>Mã lô</th>
                            <th>Mã SKU</th>
                            <th>Tên mặt hàng</th>
                            <th class="text-end">Số lượng tồn</th>
                            <th>Hạn sử dụng</th>
                            <th>Kho lưu trữ</th>
                            <th>Vị trí</th>
                            <th class="text-center">Chất lượng</th>
                            <th class="text-center">Trạng thái</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    <i class="bi bi-search fs-3 d-block mb-2"></i>
                                    Không tìm thấy lô hàng phù hợp với điều kiện tìm kiếm.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <?php
                                $ton = (float)($item['soLuongTon'] ?? 0);
                                $hsd = $item['ngayHetHan'] ?? null;

                                $qualityMap = [
                                    'CHO_KIEM'  => ['Chờ kiểm định', 'bg-warning text-dark'],
                                    'DAT'       => ['Đạt', 'bg-success'],
                                    'KHONG_DAT' => ['Không đạt', 'bg-danger'],
                                    'CACH_LY'   => ['Cách ly', 'bg-danger'],
                                ];
                                $qInfo = $qualityMap[$item['trangThaiChatLuong'] ?? ''] ?? [htmlspecialchars((string)($item['trangThaiChatLuong'] ?? '')), 'bg-secondary'];

                                $stCode = (string)($item['trangThai'] ?? '');
                                if ($stCode === 'HOAT_DONG') {
                                    $stLabel = 'Hoạt động';
                                    $stClass = 'bg-success-subtle text-success border border-success-subtle';
                                } elseif ($stCode === 'TAM_KHOA') {
                                    $stLabel = 'Khóa / Cách ly';
                                    $stClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                                } else {
                                    $stLabel = 'Ngừng hoạt động';
                                    $stClass = 'bg-secondary-subtle text-secondary border border-secondary-subtle';
                                }
                                ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($item['maLo']) ?>
                                        <div class="text-muted small fw-normal">
                                            Số lô: <?= htmlspecialchars($item['soLo']) ?>
                                        </div>
                                    </td>
                                    <td><span class="fw-semibold text-primary"><?= htmlspecialchars($item['maSKU']) ?></span></td>
                                    <td><?= htmlspecialchars($item['tenHang']) ?></td>
                                    <td class="text-end fw-semibold">
                                        <?= formatSoLuong($ton, $item['donViTinh'] ?? '') ?>
                                        <small class="text-muted fw-normal"><?= htmlspecialchars($item['donViTinh'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($hsd)): ?>
                                            <span><?= date('d/m/Y', strtotime($hsd)) ?></span>
                                            <?php if ($hsd < $todayDate): ?>
                                                <span class="badge bg-danger ms-1">Hết hạn</span>
                                            <?php elseif ($hsd <= $nearExpiryDate): ?>
                                                <span class="badge bg-warning text-dark ms-1">Cận hạn</span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Còn hạn</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($ton > 0): ?>
                                            <?= htmlspecialchars($item['danhSachKho'] ?: 'Chưa có vị trí') ?>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">Đã xuất hết</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($ton > 0): ?>
                                            <?= htmlspecialchars($item['danhSachViTri'] ?: '—') ?>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $qInfo[1] ?>"><?= $qInfo[0] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $stClass ?>"><?= $stLabel ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=tra-cuu-lo/detail&id=<?= urlencode($item['maLo']) ?>"
                                           class="btn btn-outline-primary btn-sm py-1 px-2" title="Xem chi tiết">
                                            <i class="bi bi-eye me-1"></i> Xem
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php \App\Helpers\PaginationHelper::render($pagination ?? []); ?>
        </div>
    </div>
</div>
