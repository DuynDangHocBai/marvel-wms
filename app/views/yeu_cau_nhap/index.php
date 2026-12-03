<?php
/**
 * View: Tìm kiếm đơn yêu cầu nhập kho (Chuẩn KiotViet ERP)
 * @var array $items Danh sách đơn yêu cầu nhập kho tìm được
 * @var array $filters Điều kiện tìm kiếm
 * @var bool $hasError Điều kiện tìm kiếm không hợp lệ
 * @var bool $daTimKiem Người dùng đã bấm "Tìm kiếm"
 * @var array $warehouses Danh mục kho
 * @var array $requesters Danh sách người yêu cầu
 * @var array $trangThaiList Map mã trạng thái => nhãn
 */

$badgeMap = [
    'CHO_DIEU_PHOI' => 'bg-warning text-dark',
    'DA_DIEU_PHOI'  => 'bg-info text-dark',
    'DA_NHAP'       => 'bg-success',
    'HUY'           => 'bg-secondary',
];

$tongSoLuong = 0.0;
$soChoDieuPhoi = 0;
foreach ($items as $it) {
    $tongSoLuong += (float)$it['tongSoLuong'];
    if ($it['trangThai'] === 'CHO_DIEU_PHOI') {
        $soChoDieuPhoi++;
    }
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Đơn yêu cầu nhập kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Tìm kiếm đơn yêu cầu nhập kho</h4>
            <small class="text-muted">Tra cứu đơn yêu cầu nhập kho theo mã đơn, kho nhập, người yêu cầu, khoảng thời gian và trạng thái</small>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM (B3) -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-funnel me-1"></i> ĐIỀU KIỆN TÌM KIẾM</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end" id="searchForm" novalidate>
                <input type="hidden" name="route" value="yeu-cau-nhap/index">
                <input type="hidden" name="search" value="1">

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mã đơn yêu cầu</label>
                    <input type="text" name="maDon" maxlength="30" class="form-control form-control-sm" placeholder="VD: YCN26100001" value="<?= htmlspecialchars($filters['maDon']) ?>">
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho nhập</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= $filters['maKho'] === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Người yêu cầu</label>
                    <select name="nguoiYeuCau" class="form-select form-select-sm">
                        <option value="">-- Tất cả --</option>
                        <?php foreach ($requesters as $rq): ?>
                            <option value="<?= htmlspecialchars($rq['maNhanVien']) ?>" <?= $filters['nguoiYeuCau'] === $rq['maNhanVien'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rq['hoTen']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng thời gian lập đơn</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" id="tuNgay" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['tuNgay']) ?>" title="Từ ngày">
                        <input type="date" name="denNgay" id="denNgay" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['denNgay']) ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <?php foreach ($trangThaiList as $code => $label): ?>
                            <option value="<?= $code ?>" <?= $filters['trangThai'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-1 col-md-2 col-sm-6 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" title="Tìm kiếm"><i class="bi bi-search"></i> Tìm</button>
                    <a href="?route=yeu-cau-nhap/index" class="btn btn-outline-secondary btn-sm" title="Xóa điều kiện"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
            <div id="dateError" class="text-danger small mt-2 d-none">
                <i class="bi bi-exclamation-circle me-1"></i> Ngày bắt đầu không được lớn hơn ngày kết thúc.
            </div>
        </div>
    </div>

    <!-- KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-file-earmark-text text-primary me-1"></i> Số đơn tìm thấy</small>
                    <h4 class="fw-bold text-dark mb-0"><?= count($items) ?> đơn</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-warning border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-hourglass-split text-warning me-1"></i> Đang chờ điều phối</small>
                    <h4 class="fw-bold text-dark mb-0"><?= $soChoDieuPhoi ?> đơn</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-box-seam text-success me-1"></i> Tổng số lượng yêu cầu nhập</small>
                    <h4 class="fw-bold text-dark mb-0"><?= formatSo($tongSoLuong) ?></h4>
                </div>
            </div>
        </div>
    </div>

    <!-- KẾT QUẢ TÌM KIẾM (B6) -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold text-dark small"><i class="bi bi-table me-1"></i> DANH SÁCH ĐƠN YÊU CẦU NHẬP KHO</span>
                <span class="badge bg-primary ms-2"><?= count($items) ?> đơn</span>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 140px;">Mã đơn</th>
                            <th style="width: 130px;">Ngày lập</th>
                            <th>Kho nhập</th>
                            <th>Nhà cung cấp</th>
                            <th>Người yêu cầu</th>
                            <th class="text-center" style="width: 90px;">Số dòng</th>
                            <th class="text-end" style="width: 130px;">Tổng SL</th>
                            <th class="text-center" style="width: 130px;">Trạng thái</th>
                            <th class="text-center" style="width: 110px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-search fs-3 d-block mb-1"></i>
                                    <?php if ($hasError): ?>
                                        Điều kiện tìm kiếm không hợp lệ. Vui lòng nhập/chọn lại điều kiện tìm kiếm.
                                    <?php elseif ($daTimKiem): ?>
                                        Không tìm thấy đơn yêu cầu nhập kho phù hợp. Hãy thay đổi điều kiện tìm kiếm.
                                    <?php else: ?>
                                        Chưa có đơn yêu cầu nhập kho nào trong hệ thống.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <a href="?route=yeu-cau-nhap/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= htmlspecialchars($item['maPhieuNhap']) ?>
                                        </a>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($item['ngayLap'])) ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($item['tenKho']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($item['maKho']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($item['tenNCC'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($item['tenNguoiYeuCau'] ?? $item['maNhanVienLap']) ?></td>
                                    <td class="text-center"><span class="badge bg-secondary"><?= (int)$item['soDongHang'] ?></span></td>
                                    <td class="text-end fw-semibold"><?= formatSo($item['tongSoLuong']) ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= $badgeMap[$item['trangThai']] ?? 'bg-secondary' ?>">
                                            <?= htmlspecialchars($trangThaiList[$item['trangThai']] ?? $item['trangThai']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=yeu-cau-nhap/detail&id=<?= urlencode($item['maPhieuNhap']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
                                            <i class="bi bi-eye me-1"></i> Xem
                                        </a>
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

<script>
// Kiểm tra nhanh khoảng thời gian phía client (server vẫn kiểm tra lại - Exception 5.1)
document.getElementById('searchForm').addEventListener('submit', function (e) {
    const tu = document.getElementById('tuNgay').value;
    const den = document.getElementById('denNgay').value;
    const err = document.getElementById('dateError');
    if (tu && den && tu > den) {
        e.preventDefault();
        err.classList.remove('d-none');
    } else {
        err.classList.add('d-none');
    }
});
</script>
