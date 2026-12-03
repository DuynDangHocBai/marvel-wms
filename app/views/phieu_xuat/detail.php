<?php
/**
 * View: Chi tiết phiếu xuất kho (Chỉ đọc - Chuẩn KiotViet ERP)
 * @var array $phieu
 * @var array $loaiXuatList
 */
$ma = htmlspecialchars($phieu['maPhieuXuat']);
$items = $phieu['items'] ?? [];
[$badgeClass, $badgeText] = match ($phieu['trangThai']) {
    'DA_XUAT'  => ['bg-success', 'Đã xuất kho'],
    'CHO_XUAT' => ['bg-warning text-dark', 'Chờ xuất'],
    default    => ['bg-secondary', 'Đã hủy'],
};
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=phieu-xuat/index&tab=history" class="text-decoration-none">Phiếu xuất kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $ma ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Phiếu xuất kho: <?= $ma ?></h4>
            <small class="text-muted">Thông tin phiếu xuất và danh sách hàng hóa đã xuất (Chỉ đọc)</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= $badgeText ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i> In phiếu</button>
            <a href="?route=phieu-xuat/index&tab=history" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Quay lại danh sách</a>
        </div>
    </div>

    <!-- KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-box-arrow-right text-primary me-1"></i> Tổng số lượng xuất</small>
                    <h3 class="fw-bold text-dark mb-0"><?= formatSo($phieu['tongSoLuong']) ?></h3>
                    <small class="text-muted"><?= count($items) ?> dòng lô / vị trí</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-danger border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-cash-stack text-danger me-1"></i> Tổng giá trị xuất</small>
                    <h3 class="fw-bold text-danger mb-0"><?= formatSo($phieu['tongGiaTri'], true) ?></h3>
                    <small class="text-muted">Theo giá nhập mặt hàng</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-tag text-success me-1"></i> Loại xuất</small>
                    <h3 class="fw-bold text-dark mb-0" style="font-size: 1.4rem;"><?= htmlspecialchars($loaiXuatList[$phieu['loaiXuat']] ?? $phieu['loaiXuat']) ?></h3>
                    <small class="text-muted">Lệnh điều phối: <?= htmlspecialchars($phieu['maChungTuThamChieu'] ?? '—') ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN PHIẾU XUẤT</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 small">
                <div class="col-md-3">
                    <div class="text-muted">Mã phiếu xuất</div>
                    <div class="fw-bold text-primary"><?= $ma ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Kho xuất</div>
                    <div class="fw-semibold"><?= htmlspecialchars($phieu['tenKho']) ?> (<?= htmlspecialchars($phieu['maKho']) ?>)</div>
                    <small class="text-muted"><?= htmlspecialchars($phieu['diaDiem'] ?? '') ?></small>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày lập / Ngày xuất</div>
                    <div class="fw-semibold"><?= date('d/m/Y H:i', strtotime($phieu['ngayLap'])) ?></div>
                    <small class="text-muted">Xuất: <?= $phieu['ngayXuat'] ? date('d/m/Y H:i', strtotime($phieu['ngayXuat'])) : '—' ?></small>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Nhân viên lập / xuất</div>
                    <div class="fw-semibold"><?= htmlspecialchars($phieu['tenNhanVienLap'] ?? $phieu['maNhanVienLap']) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($phieu['tenNhanVienXuat'] ?? '') ?></small>
                </div>
                <div class="col-12">
                    <div class="text-muted">Ghi chú</div>
                    <div><?= nl2br(htmlspecialchars($phieu['ghiChu'] ?? '—')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHI TIẾT -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-list-ul me-1"></i> HÀNG HÓA ĐÃ XUẤT</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th class="text-center" style="width: 50px;">STT</th>
                            <th style="width: 110px;">Mã SKU</th>
                            <th>Tên hàng hóa</th>
                            <th>Lô / HSD</th>
                            <th>Vị trí</th>
                            <th class="text-end">Số lượng</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i => $it): ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td><code><?= htmlspecialchars($it['maSKU']) ?></code></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($it['donViTinh']) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($it['soLo'] ?? $it['maLo']) ?></strong>
                                    <small class="text-muted d-block">HSD: <?= $it['ngayHetHan'] ? date('d/m/Y', strtotime($it['ngayHetHan'])) : '—' ?></small>
                                </td>
                                <td><?= htmlspecialchars($it['maViTri']) ?> <small class="text-muted">(Kệ <?= htmlspecialchars($it['maKe'] ?? '-') ?>)</small></td>
                                <td class="text-end fw-semibold"><?= formatSo($it['soLuong']) ?></td>
                                <td class="text-end"><?= formatSo($it['donGia'], true) ?></td>
                                <td class="text-end fw-bold text-danger"><?= formatSo($it['thanhTien'], true) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="5" class="text-end">TỔNG CỘNG:</td>
                            <td class="text-end"><?= formatSo($phieu['tongSoLuong']) ?></td>
                            <td></td>
                            <td class="text-end text-danger"><?= formatSo($phieu['tongGiaTri'], true) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
