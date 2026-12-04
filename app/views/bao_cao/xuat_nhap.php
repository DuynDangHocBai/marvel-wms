<?php
use App\Helpers\PaginationHelper;

$exportQuery = http_build_query(array_filter([
    'route'    => 'bao-cao/xuat-nhap',
    'export'   => '1',
    'maKho'    => $filters['maKho'] ?? '',
    'loaiHang' => $filters['loaiHang'] ?? '',
    'keyword'  => $filters['keyword'] ?? '',
    'tuNgay'   => $filters['tuNgay'] ?? '',
    'denNgay'  => $filters['denNgay'] ?? '',
], static fn($v) => $v !== ''));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Báo cáo</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Báo cáo giao dịch xuất nhập</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Báo cáo tổng hợp xuất nhập tồn</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="?<?= htmlspecialchars($exportQuery) ?>" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In báo cáo
            </button>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="bao-cao/xuat-nhap">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kho lưu trữ</label>
                    <select name="maKho" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach (($warehouses ?? []) as $wh): ?>
                            <option value="<?= htmlspecialchars($wh['maKho']) ?>" <?= (($filters['maKho'] ?? '') === $wh['maKho']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Phân loại hàng</label>
                    <select name="loaiHang" class="form-select form-select-sm">
                        <option value="">-- Tất cả --</option>
                        <option value="NGUYEN_VAT_LIEU" <?= (($filters['loaiHang'] ?? '') === 'NGUYEN_VAT_LIEU') ? 'selected' : '' ?>>Nguyên vật liệu</option>
                        <option value="THANH_PHAM" <?= (($filters['loaiHang'] ?? '') === 'THANH_PHAM') ? 'selected' : '' ?>>Thành phẩm</option>
                        <option value="BAO_BI" <?= (($filters['loaiHang'] ?? '') === 'BAO_BI') ? 'selected' : '' ?>>Bao bì</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mặt hàng / SKU</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           placeholder="Nhập mã SKU, tên hàng..."
                           value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kỳ báo cáo (Từ ngày – Đến ngày)</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>">
                        <input type="date" name="denNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-lg-2 col-md-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i> Xem báo cáo
                    </button>
                    <a href="?route=bao-cao/xuat-nhap" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i> Báo cáo tổng hợp xuất – nhập – tồn theo mặt hàng</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2">
                    <?= (int)($pagination['totalRecords'] ?? count($rows ?? [])) ?> mặt hàng
                </span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 120px;">Mã SKU</th>
                            <th>Tên hàng hóa</th>
                            <th class="text-center" style="width: 80px;">ĐVT</th>
                            <th class="text-end" style="width: 130px;">Tồn đầu kỳ</th>
                            <th class="text-end" style="width: 140px;">Tổng nhập trong kỳ</th>
                            <th class="text-end" style="width: 140px;">Tổng xuất trong kỳ</th>
                            <th class="text-end" style="width: 130px;">Tồn cuối kỳ</th>
                            <th class="text-center" style="width: 120px;">Số lượt giao dịch</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Không có dữ liệu xuất nhập tồn phù hợp.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><strong class="text-primary"><?= htmlspecialchars($r['maSKU']) ?></strong></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($r['tenHang']) ?></td>
                                    <td class="text-center"><?= htmlspecialchars($r['donViTinh']) ?></td>
                                    <td class="text-end"><?= formatSo($r['tonDauKy']) ?></td>
                                    <td class="text-end fw-semibold text-primary"><?= formatSo($r['nhapKy']) ?></td>
                                    <td class="text-end fw-semibold text-danger"><?= formatSo($r['xuatKy']) ?></td>
                                    <td class="text-end fw-bold text-dark"><?= formatSo($r['tonCuoiKy']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border"><?= (int)$r['soLuot'] ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($rows)): ?>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end text-secondary">Tổng cộng:</td>
                                <td class="text-end"><?= formatSo($totals['tonDauKy'] ?? 0) ?></td>
                                <td class="text-end text-primary"><?= formatSo($totals['nhapKy'] ?? 0) ?></td>
                                <td class="text-end text-danger"><?= formatSo($totals['xuatKy'] ?? 0) ?></td>
                                <td class="text-end text-dark"><?= formatSo($totals['tonCuoiKy'] ?? 0) ?></td>
                                <td class="text-center"><?= (int)($totals['soLuot'] ?? 0) ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
            <?php PaginationHelper::render($pagination ?? []); ?>
        </div>
    </div>
</div>
