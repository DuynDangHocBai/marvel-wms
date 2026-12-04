<?php
use App\Helpers\PaginationHelper;
use App\Repositories\NhatKyRepository;

$exportQuery = http_build_query(array_filter([
    'route'      => 'nhat-ky/index',
    'export'     => '1',
    'keyword'    => $filters['keyword'] ?? '',
    'maTaiKhoan' => $filters['maTaiKhoan'] ?? '',
    'phanHe'     => $filters['phanHe'] ?? '',
    'tuNgay'     => $filters['tuNgay'] ?? '',
    'denNgay'    => $filters['denNgay'] ?? '',
], static fn($v) => $v !== ''));
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Báo cáo</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lịch sử phê duyệt &amp; Nhật ký</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Lịch sử phê duyệt &amp; Nhật ký hệ thống</h1>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="nhat-ky/index">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           placeholder="VD: BBKK-..., KHSX-..., nội dung, IP..."
                           value="<?= htmlspecialchars($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Người thực hiện</label>
                    <select name="maTaiKhoan" class="form-select form-select-sm">
                        <option value="">-- Tất cả nhân viên --</option>
                        <?php foreach (($users ?? []) as $u): ?>
                            <?php $label = !empty($u['hoTen']) ? $u['hoTen'] . ' (' . $u['vaiTro'] . ')' : $u['tenDangNhap']; ?>
                            <option value="<?= htmlspecialchars($u['maTaiKhoan']) ?>" <?= (($filters['maTaiKhoan'] ?? '') === $u['maTaiKhoan']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Phân hệ / Hành động</label>
                    <select name="phanHe" class="form-select form-select-sm">
                        <option value="">-- Tất cả phân hệ --</option>
                        <option value="KIEM_KE" <?= (($filters['phanHe'] ?? '') === 'KIEM_KE') ? 'selected' : '' ?>>Phê duyệt kiểm kê</option>
                        <option value="HANG_LOI" <?= (($filters['phanHe'] ?? '') === 'HANG_LOI') ? 'selected' : '' ?>>Phê duyệt hàng lỗi</option>
                        <option value="KE_HOACH" <?= (($filters['phanHe'] ?? '') === 'KE_HOACH') ? 'selected' : '' ?>>Kế hoạch &amp; Sản xuất</option>
                        <option value="KHO_VAN" <?= (($filters['phanHe'] ?? '') === 'KHO_VAN') ? 'selected' : '' ?>>Kho vận (Nhập/Xuất/Phân bổ)</option>
                        <option value="SAN_PHAM" <?= (($filters['phanHe'] ?? '') === 'SAN_PHAM') ? 'selected' : '' ?>>Quản lý hàng hóa</option>
                        <option value="XAC_THUC" <?= (($filters['phanHe'] ?? '') === 'XAC_THUC') ? 'selected' : '' ?>>Đăng nhập &amp; Bảo mật</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-5">
                    <label class="form-label small fw-semibold text-secondary mb-1">Khoảng thời gian</label>
                    <div class="d-flex gap-1">
                        <input type="date" name="tuNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
                        <input type="date" name="denNgay" class="form-control form-control-sm" style="min-width: 0;" value="<?= htmlspecialchars($filters['denNgay'] ?? '') ?>" title="Đến ngày">
                    </div>
                </div>

                <div class="col-lg-2 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
                        <i class="bi bi-search me-1"></i> Lọc
                    </button>
                    <a href="?route=nhat-ky/index" class="btn btn-outline-secondary btn-sm" title="Làm mới bộ lọc">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i> Danh sách nhật ký hoạt động &amp; phê duyệt</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2">
                    <?= (int)($pagination['totalRecords'] ?? count($logs ?? [])) ?> bản ghi
                </span>
            </div>
            <a href="?<?= htmlspecialchars($exportQuery) ?>" class="btn btn-sm text-white" style="background-color: #15803d; border-color: #15803d;">
                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 80px;">Mã log</th>
                            <th style="width: 135px;">Thời gian</th>
                            <th style="width: 185px;">Người thực hiện</th>
                            <th style="width: 150px;">Phân hệ</th>
                            <th class="text-center" style="width: 120px;">Hành động</th>
                            <th style="width: 145px;">Chứng từ / Đối tượng</th>
                            <th>Nội dung chi tiết</th>
                            <th class="text-center" style="width: 105px;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Không tìm thấy bản ghi nhật ký nào phù hợp.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <?php
                                    $meta = NhatKyRepository::describeLog($log);
                                    $actor = !empty($log['hoTen'])
                                        ? $log['hoTen'] . (!empty($log['vaiTro']) ? ' (' . $log['vaiTro'] . ')' : '')
                                        : ($log['tenDangNhap'] ?? 'Hệ thống');
                                ?>
                                <tr>
                                    <td>
                                        <a href="?route=nhat-ky/detail&amp;id=<?= (int)$log['maNhatKy'] ?>" class="fw-bold text-primary text-decoration-none">
                                            #<?= (int)$log['maNhatKy'] ?>
                                        </a>
                                    </td>
                                    <td class="text-nowrap"><?= !empty($log['thoiGianThucHien']) ? date('d/m/Y H:i', strtotime($log['thoiGianThucHien'])) : '' ?></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($actor) ?></td>
                                    <td><?= htmlspecialchars($meta['phanHe']) ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= htmlspecialchars($meta['action']['badge']) ?>"><?= htmlspecialchars($meta['action']['label']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($meta['docCode'] !== '—'): ?>
                                            <code class="fw-semibold"><?= htmlspecialchars($meta['docCode']) ?></code>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($log['noiDungThayDoi'] ?? '') ?></div>
                                        <?php if (!empty($log['diaChiIP'])): ?>
                                            <small class="text-muted">IP: <?= htmlspecialchars($log['diaChiIP']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($meta['statusOk']): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Thành công</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Thất bại</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php PaginationHelper::render($pagination ?? []); ?>
        </div>
    </div>
</div>
