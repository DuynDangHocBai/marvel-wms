<?php
$item = $item ?? [];
$qualityLabels = [
    'CHO_KIEM' => 'Chờ kiểm',
    'DAT' => 'Đạt',
    'KHONG_DAT' => 'Không đạt',
    'CACH_LY' => 'Cách ly',
];

$statusLabels = [
    'HOAT_DONG' => 'Hoạt động',
    'TAM_KHOA' => 'Tạm khóa',
    'DA_XUAT_HET' => 'Đã xuất hết',
    'HUY' => 'Đã hủy',
];
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Hàng hóa</a></li>
                    <li class="breadcrumb-item"><a href="?route=tra-cuu-lo/index" class="text-decoration-none">Tra cứu theo lô</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($item['maLo']) ?></li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0">Lô hàng: <?= htmlspecialchars($item['maLo']) ?></h4>
            <small class="text-muted">Thông tin chi tiết số lượng tồn, trạng thái chất lượng và vị trí lưu trữ</small>
        </div>

        <a href="?route=tra-cuu-lo/index" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white">
            <strong>THÔNG TIN CHUNG</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted d-block">Mã lô</small>
                    <strong><?= htmlspecialchars($item['maLo']) ?></strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Số lô</small>
                    <strong><?= htmlspecialchars($item['soLo']) ?></strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Mã SKU</small>
                    <strong><?= htmlspecialchars($item['maSKU']) ?></strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Tên mặt hàng</small>
                    <strong><?= htmlspecialchars($item['tenHang']) ?></strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Loại hàng</small>
                    <?= htmlspecialchars($item['loaiHang']) ?>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Nhóm hàng</small>
                    <?= htmlspecialchars($item['nhomHang'] ?: 'Chưa phân nhóm') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white">
            <strong>THÔNG TIN THỜI GIAN</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted d-block">Ngày sản xuất</small>
                    <?= htmlspecialchars($item['ngaySanXuat'] ?: '—') ?>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Ngày nhập kho</small>
                    <?= htmlspecialchars($item['ngayNhap']) ?>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Hạn sử dụng</small>
                    <?= htmlspecialchars($item['ngayHetHan'] ?: 'Không áp dụng') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white">
            <strong>THÔNG TIN TỒN KHO</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted d-block">Số lượng tồn thực tế</small>
                    <h5 class="fw-bold text-primary mb-0">
                        <?= formatSoLuong($item['soLuongTon'], $item['donViTinh'] ?? '') ?>
                        <?= htmlspecialchars($item['donViTinh']) ?>
                    </h5>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Số lượng giữ chỗ</small>
                    <strong>
                        <?= formatSoLuong($item['soLuongGiuCho'], $item['donViTinh'] ?? '') ?>
                        <?= htmlspecialchars($item['donViTinh']) ?>
                    </strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Vị trí lưu trữ</small>
                    <?= htmlspecialchars($item['viTriLuuTru'] ?: 'Chưa có vị trí lưu trữ') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <strong>TRẠNG THÁI LÔ HÀNG</strong>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <small class="text-muted d-block">Trạng thái chất lượng</small>
                    <span class="badge <?= $item['trangThaiChatLuong'] === 'DAT' ? 'bg-success' : 'bg-warning text-dark' ?>">
                        <?= htmlspecialchars($qualityLabels[$item['trangThaiChatLuong']] ?? $item['trangThaiChatLuong']) ?>
                    </span>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Trạng thái lô</small>
                    <strong>
                        <?= htmlspecialchars($statusLabels[$item['trangThai']] ?? $item['trangThai']) ?>
                    </strong>
                </div>

                <div class="col-md-4">
                    <small class="text-muted d-block">Thông tin nguồn lô</small>
                    <?= $item['nguonLo'] === 'CO_PHIEU_NHAP'
                        ? 'Có phiếu nhập kho'
                        : 'Chưa xác định nguồn' ?>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info mt-3 mb-0 small">
        <i class="bi bi-info-circle me-1"></i>
        Màn hình này chỉ phục vụ tra cứu và xem thông tin. Không thực hiện thay đổi dữ liệu lô hàng.
    </div>

</div>