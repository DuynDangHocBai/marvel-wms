<?php
/**
 * View: Chi tiết đơn yêu cầu nhập kho (Chỉ đọc - Chuẩn KiotViet ERP)
 * @var array $don Thông tin chung + items
 * @var array $trangThaiList Map mã trạng thái => nhãn
 */
$ma = htmlspecialchars($don['maPhieuNhap']);
$items = $don['items'] ?? [];

$badgeMap = [
    'CHO_DIEU_PHOI' => 'bg-warning text-dark',
    'DA_DIEU_PHOI'  => 'bg-info text-dark',
    'DA_NHAP'       => 'bg-success',
    'HUY'           => 'bg-secondary',
];
$clMap = [
    'CHO_KIEM'  => ['bg-warning text-dark', 'Chờ kiểm'],
    'DAT'       => ['bg-success', 'Đạt'],
    'KHONG_DAT' => ['bg-danger', 'Không đạt'],
    'CACH_LY'   => ['bg-dark', 'Cách ly'],
];
$fmtDate = fn($d, $f = 'd/m/Y') => $d ? date($f, strtotime($d)) : '—';
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item"><a href="?route=yeu-cau-nhap/index" class="text-decoration-none">Đơn yêu cầu nhập kho</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $ma ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Đơn yêu cầu nhập kho: <?= $ma ?></h4>
            <small class="text-muted">Thông tin chung và danh sách hàng hóa cần nhập (Chỉ đọc)</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeMap[$don['trangThai']] ?? 'bg-secondary' ?> px-3 py-2">
                <?= htmlspecialchars($trangThaiList[$don['trangThai']] ?? $don['trangThai']) ?>
            </span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i> In</button>
            <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Quay lại</a>
        </div>
    </div>

    <!-- KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-box-seam text-primary me-1"></i> Tổng số lượng cần nhập</small>
                    <h3 class="fw-bold text-dark mb-0"><?= formatSo($don['tongSoLuong']) ?></h3>
                    <small class="text-muted"><?= count($items) ?> dòng hàng hóa</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-cash-stack text-success me-1"></i> Tổng giá trị</small>
                    <h3 class="fw-bold text-success mb-0"><?= formatSo($don['tongGiaTri'], true) ?></h3>
                    <small class="text-muted">Theo đơn giá nhập</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-info border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1"><i class="bi bi-rulers text-info me-1"></i> Tổng thể tích</small>
                    <h3 class="fw-bold text-dark mb-0"><?= formatSo($don['tongTheTich']) ?> m³</h3>
                    <small class="text-muted">Căn cứ điều phối vị trí</small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 small">
                <div class="col-md-3">
                    <div class="text-muted">Mã đơn yêu cầu</div>
                    <div class="fw-bold text-primary"><?= $ma ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày lập</div>
                    <div class="fw-semibold"><?= $fmtDate($don['ngayLap'], 'd/m/Y H:i') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày hẹn giao</div>
                    <div class="fw-semibold"><?= $fmtDate($don['ngayHenGiao']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Ngày nhập thực tế</div>
                    <div class="fw-semibold"><?= $fmtDate($don['ngayNhap'], 'd/m/Y H:i') ?></div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Kho nhập</div>
                    <div class="fw-semibold"><?= htmlspecialchars($don['tenKho']) ?> (<?= htmlspecialchars($don['maKho']) ?>)</div>
                    <small class="text-muted"><?= htmlspecialchars($don['diaDiem'] ?? '') ?></small>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Nhà cung cấp</div>
                    <div class="fw-semibold"><?= htmlspecialchars($don['tenNCC'] ?? '—') ?></div>
                    <small class="text-muted"><?= htmlspecialchars($don['sdtNCC'] ?? '') ?></small>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Người yêu cầu</div>
                    <div class="fw-semibold"><?= htmlspecialchars($don['tenNguoiYeuCau'] ?? $don['maNhanVienLap']) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($don['chucDanhNguoiYeuCau'] ?? '') ?></small>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Đơn mua hàng liên quan</div>
                    <div class="fw-semibold"><?= htmlspecialchars($don['maDonMua'] ?? '—') ?></div>
                </div>
                <div class="col-12">
                    <div class="text-muted">Ghi chú</div>
                    <div><?= nl2br(htmlspecialchars($don['ghiChu'] ?? '—')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- DANH SÁCH HÀNG HÓA CẦN NHẬP -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-list-ul me-1"></i> DANH SÁCH HÀNG HÓA CẦN NHẬP</span>
            <span class="badge bg-secondary ms-2"><?= count($items) ?> dòng</span>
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
                            <th class="text-center">Chất lượng</th>
                            <th class="text-end">Số lượng</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                            <th class="text-end">Thể tích (m³)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Đơn yêu cầu chưa có dòng hàng hóa.</td></tr>
                        <?php else: ?>
                            <?php foreach ($items as $i => $it): ?>
                                <?php [$clClass, $clText] = $clMap[$it['trangThaiChatLuong'] ?? ''] ?? ['bg-secondary', '—']; ?>
                                <tr>
                                    <td class="text-center"><?= $i + 1 ?></td>
                                    <td><code><?= htmlspecialchars($it['maSKU']) ?></code></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($it['tenHang']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($it['donViTinh']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($it['soLo'] ?? $it['maLo']) ?></strong>
                                        <small class="text-muted d-block">HSD: <?= $fmtDate($it['ngayHetHan'] ?? null) ?></small>
                                    </td>
                                    <td class="text-center"><span class="badge <?= $clClass ?>"><?= $clText ?></span></td>
                                    <td class="text-end fw-semibold"><?= formatSo($it['soLuong']) ?></td>
                                    <td class="text-end"><?= formatSo($it['donGia'], true) ?></td>
                                    <td class="text-end fw-bold text-success"><?= formatSo($it['thanhTien'], true) ?></td>
                                    <td class="text-end"><?= formatSo($it['tongTheTich']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($items)): ?>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="5" class="text-end">TỔNG CỘNG:</td>
                                <td class="text-end"><?= formatSo($don['tongSoLuong']) ?></td>
                                <td></td>
                                <td class="text-end text-success"><?= formatSo($don['tongGiaTri'], true) ?></td>
                                <td class="text-end"><?= formatSo($don['tongTheTich']) ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
</div>
