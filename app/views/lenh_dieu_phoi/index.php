<?php
/**
 * View: Lệnh điều phối được giao (Chuẩn KiotViet ERP)
 * @var array $orders Danh sách lệnh điều phối
 * @var string $trangThai Trạng thái lọc
 * @var string $userRole Vai trò người dùng (NVK, QLK)
 * @var array $currentUser Thông tin người dùng
 * @var bool $canConfirm Quyền xác nhận nhận lệnh
 */
use App\Core\Csrf;
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Lệnh điều phối được giao</li>
                </ol>
            </nav>
            <h1 class="h4 mb-0 fw-bold text-dark">Lệnh điều phối được giao</h1>
        </div>
    </div>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i> Điều kiện tra cứu</span>
        </div>
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="lenh-dieu-phoi/index">

                <div class="col-md-4 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Mã lệnh / Phiếu nhập nguồn</label>
                    <input type="text" name="keyword" class="form-control form-control-sm"
                           placeholder="VD: LDP-2612-0001, PNK-..."
                           value="<?= htmlspecialchars($keyword ?? '') ?>">
                </div>

                <div class="col-md-5 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái thực hiện</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CHO_THUC_HIEN" <?= $trangThai === 'CHO_THUC_HIEN' ? 'selected' : '' ?>>Chờ thực hiện (Chưa nhận lệnh)</option>
                        <option value="DANG_THUC_HIEN" <?= $trangThai === 'DANG_THUC_HIEN' ? 'selected' : '' ?>>Đang thực hiện (Đã nhận lệnh)</option>
                        <option value="HOAN_THANH" <?= $trangThai === 'HOAN_THANH' ? 'selected' : '' ?>>Đã hoàn thành</option>
                    </select>
                </div>

                <div class="col-md-3 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;"><i class="bi bi-search me-1"></i> Lọc</button>
                    <a href="?route=lenh-dieu-phoi/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- KẾT QUẢ TRA CỨU -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-card-checklist me-1"></i> Danh sách lệnh điều phối</span>
                <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($orders)) ?> lệnh</span>
            </div>
            <div>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> In
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 140px;">Mã Lệnh ĐP</th>
                            <th>Phiếu nhập nguồn</th>
                            <th>Kho thực hiện</th>
                            <th>Ngày phát lệnh</th>
                            <th class="text-center">Số vị trí</th>
                            <th class="text-end">Tổng số lượng</th>
                            <th>Nhân viên thực hiện</th>
                            <th class="text-center" style="width: 140px;">Trạng thái</th>
                            <th class="text-center" style="width: 180px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                    Không có lệnh điều phối nào được giao.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td><strong class="text-primary"><?= htmlspecialchars($o['maLenhDieuPhoi']) ?></strong></td>
                                    <td>
                                        <a href="?route=dieu-phoi/detail&id=<?= urlencode($o['maPhieuNhap']) ?>" class="fw-bold text-decoration-none">
                                            <?= htmlspecialchars($o['maPhieuNhap']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($o['tenKho']) ?></span>
                                        <small class="text-muted d-block"><?= htmlspecialchars($o['maKho']) ?></small>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($o['ngayPhatLenh'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= (int)$o['soViTri'] ?> vị trí</span>
                                    </td>
                                    <td class="text-end fw-bold"><?= formatSo($o['tongSoLuong']) ?></td>
                                    <td><?= htmlspecialchars($o['tenNhanVienThucHien'] ?? $o['maNhanVienThucHien']) ?></td>
                                    <td class="text-center">
                                        <?php if ($o['trangThai'] === 'CHO_THUC_HIEN'): ?>
                                            <span class="badge bg-warning text-dark">Chờ thực hiện</span>
                                        <?php elseif ($o['trangThai'] === 'DANG_THUC_HIEN'): ?>
                                            <span class="badge bg-info text-dark">Đang thực hiện</span>
                                        <?php elseif ($o['trangThai'] === 'HOAN_THANH'): ?>
                                            <span class="badge bg-success">Hoàn thành</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($o['trangThai']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="?route=lenh-dieu-phoi/detail&id=<?= urlencode($o['maLenhDieuPhoi']) ?>" class="btn btn-outline-primary btn-sm py-1 px-2">
                                            <i class="bi bi-eye me-1"></i> Xem
                                        </a>
                                        <?php if ($o['trangThai'] === 'CHO_THUC_HIEN' && $canConfirm): ?>
                                            <form method="POST" action="?route=lenh-dieu-phoi/confirm" class="d-inline-block ms-1">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="maLenhDieuPhoi" value="<?= htmlspecialchars($o['maLenhDieuPhoi']) ?>">
                                                <button type="submit" class="btn btn-success btn-sm py-1 px-2" onclick="return confirm('Xác nhận đã nhận lệnh và bắt đầu xếp dỡ hàng vào ô kệ?')">
                                                    <i class="bi bi-check2 me-1"></i> Nhận lệnh
                                                </button>
                                            </form>
                                        <?php endif; ?>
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
