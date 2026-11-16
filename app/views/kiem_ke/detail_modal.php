<?php
/**
 * View: Chi tiết biên bản kiểm kê (Chuẩn KiotViet ERP)
 * @var array $record Thông tin biên bản
 * @var array $calculated Dữ liệu tính toán chi tiết và KPI
 */
$maBB = htmlspecialchars($record['maBienBan'] ?? '');
$details = $record['chiTiet'] ?? [];
$tongThua = (float)($record['tongGiaTriThua'] ?? ($calculated['tongThua'] ?? 0.0));
$tongThieu = (float)($record['tongGiaTriThieu'] ?? ($calculated['tongThieu'] ?? 0.0));
$tongChenhLech = (float)($record['tongGiaTriChenhLech'] ?? ($calculated['tongChenhLech'] ?? 0.0));
$giaTriRong = (float)($record['giaTriChenhLechRong'] ?? ($calculated['giaTriRong'] ?? 0.0));

$badgeClass = 'bg-secondary';
$badgeText = $record['trangThai'];
switch ($record['trangThai']) {
    case 'DANG_KIEM_KE':
        $badgeClass = 'bg-info text-dark';
        $badgeText = 'Đang kiểm kê';
        break;
    case 'CHO_QLK_DUYET':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Chờ QLK duyệt (≤ 10tr)';
        break;
    case 'CHO_BGD_DUYET':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Chờ BGD duyệt (> 10tr)';
        break;
    case 'DA_DUYET':
        $badgeClass = 'bg-success';
        $badgeText = 'Đã phê duyệt';
        break;
    case 'TU_CHOI':
        $badgeClass = 'bg-danger';
        $badgeText = 'Từ chối';
        break;
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=kiem-ke/index" class="text-decoration-none">Biên bản kiểm kê</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maBB ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Biên bản kiểm kê: <?= $maBB ?></h4>
            <small class="text-muted">Xem chi tiết số liệu kiểm kê thực tế và tổng hợp giá trị chênh lệch (Chỉ đọc)</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <a href="?route=kiem-ke/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- 3 THẺ KPI CHÊNH LỆCH -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-arrow-up-circle text-success me-1"></i> TỔNG GIÁ TRỊ THỪA
                    </small>
                    <h3 class="fw-bold text-success mb-1">+<?= formatSo($tongThua, true) ?></h3>
                    <small class="text-muted">Số lượng thực tế vượt sổ sách</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-danger border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-arrow-down-circle text-danger me-1"></i> TỔNG GIÁ TRỊ THIẾU
                    </small>
                    <h3 class="fw-bold text-danger mb-1">-<?= formatSo($tongThieu, true) ?></h3>
                    <small class="text-muted">Số lượng thực tế hụt so với sổ sách</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-calculator text-primary me-1"></i> TỔNG ĐỘ LỚN CHÊNH LỆCH
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSo($tongChenhLech, true) ?></h3>
                    <small class="text-muted">Căn cứ thẩm quyền duyệt (ngưỡng 10 triệu)</small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-card-text me-1"></i> THÔNG TIN CHUNG BIÊN BẢN</span>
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
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ghi chú:</span>
                        <span class="text-muted"><?= htmlspecialchars($record['ghiChu'] ?? 'Không có') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHI TIẾT MẶT HÀNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-list-task me-1"></i> CHI TIẾT MẶT HÀNG KIỂM KÊ</span>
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
                            <th class="text-end" style="width: 110px;">Chênh lệch</th>
                            <th class="text-center" style="width: 120px;">Phân loại</th>
                            <th class="text-end" style="width: 140px;">Giá trị chênh lệch</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($details)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-3 text-muted">Không có dòng dữ liệu</td>
                            </tr>
                        <?php else: ?>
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
                                    <td class="text-end"><?= formatSo($line['soLuongSoSach']) ?></td>
                                    <td class="text-end"><?= formatSo($line['soLuongThucTe']) ?></td>
                                    <td class="text-end fw-bold">
                                        <?php if ($diff > 0): ?>
                                            <span class="text-success">+<?= formatSo($diff) ?></span>
                                        <?php elseif ($diff < 0): ?>
                                            <span class="text-danger"><?= formatSo($diff) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($phanLoai === 'THUA'): ?>
                                            <span class="badge bg-success">Thừa</span>
                                        <?php elseif ($phanLoai === 'THIEU'): ?>
                                            <span class="badge bg-danger">Thiếu</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Khớp</span>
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
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
