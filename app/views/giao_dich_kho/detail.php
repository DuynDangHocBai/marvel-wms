<?php
$loaiMap = [
    'NHAP'               => 'Nhập kho',
    'XUAT'               => 'Xuất kho',
    'DIEU_CHUYEN'        => 'Điều chuyển',
    'PHAN_BO_GIU_CHO'    => 'Phân bổ giữ chỗ',
    'DIEU_CHINH_KIEM_KE' => 'Điều chỉnh kiểm kê',
];
$gd = $transaction ?? [];
$delta = (float)($gd['soLuongThayDoi'] ?? 0);
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><?= htmlspecialchars($pageTitle ?? 'Chi tiết giao dịch kho') ?></h4>
        <a href="?route=giao-dich-kho/index" class="btn btn-outline-secondary btn-sm">Quay lại danh sách</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="text-muted small">Mã giao dịch</div>
                    <div class="fw-bold">#<?= htmlspecialchars((string)($gd['maGiaoDich'] ?? '')) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Loại giao dịch</div>
                    <div class="fw-semibold"><?= htmlspecialchars($loaiMap[$gd['loaiGiaoDich'] ?? ''] ?? ($gd['loaiGiaoDich'] ?? '')) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Thời gian thực hiện</div>
                    <div><?= htmlspecialchars((string)($gd['ngayGiaoDich'] ?? '')) ?></div>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Chứng từ tham chiếu</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($gd['maChungTu'] ?? '')) ?> (<?= htmlspecialchars((string)($gd['loaiChungTu'] ?? '')) ?>)</div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Nhân viên thực hiện</div>
                    <div><?= htmlspecialchars((string)($gd['tenNhanVien'] ?? $gd['maNhanVien'] ?? '')) ?> <?= !empty($gd['chucDanh']) ? '(' . htmlspecialchars($gd['chucDanh']) . ')' : '' ?></div>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">Mặt hàng (SKU)</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string)($gd['maSKU'] ?? '')) ?> - <?= htmlspecialchars((string)($gd['tenHang'] ?? '')) ?></div>
                    <div class="small text-muted">Loại: <?= htmlspecialchars((string)($gd['loaiHang'] ?? '')) ?> | ĐVT: <?= htmlspecialchars((string)($gd['donViTinh'] ?? '')) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Lô hàng & Vị trí lưu kho</div>
                    <div>Lô: <strong><?= htmlspecialchars((string)($gd['soLo'] ?? $gd['maLo'] ?? '')) ?></strong> (Mã lô: <?= htmlspecialchars((string)($gd['maLo'] ?? '')) ?>)</div>
                    <div>HSD: <?= htmlspecialchars((string)($gd['ngayHetHan'] ?? 'Không có')) ?> | Chất lượng: <?= htmlspecialchars((string)($gd['trangThaiChatLuong'] ?? '')) ?></div>
                    <div class="small text-muted">Kho: <?= htmlspecialchars((string)($gd['maKho'] ?? '')) ?> - <?= htmlspecialchars((string)($gd['tenKho'] ?? '')) ?> | Vị trí: <?= htmlspecialchars((string)($gd['maViTri'] ?? '')) ?></div>
                </div>

                <div class="col-md-4">
                    <div class="text-muted small">Số lượng thay đổi</div>
                    <div class="fs-5 fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>">
                        <?= ($delta > 0 ? '+' : '') . number_format($delta, 3) ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tồn trước giao dịch</div>
                    <div class="fs-5 fw-semibold"><?= number_format((float)($gd['tonTruocGiaoDich'] ?? 0), 3) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tồn sau giao dịch</div>
                    <div class="fs-5 fw-semibold"><?= number_format((float)($gd['tonSauGiaoDich'] ?? 0), 3) ?></div>
                </div>

                <div class="col-12">
                    <div class="text-muted small">Ghi chú</div>
                    <div class="border rounded p-2 bg-light"><?= nl2br(htmlspecialchars((string)($gd['ghiChu'] ?? '—'))) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>