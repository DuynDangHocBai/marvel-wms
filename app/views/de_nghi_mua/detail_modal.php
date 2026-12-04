<?php
/**
 * View: Chi tiết đề nghị mua nguyên vật liệu (Chuẩn KiotViet ERP)
 * @var array $proposal Thông tin đề nghị mua và danh sách NVL
 * @var bool $canCancel Quyền hủy đề nghị
 */
$maDN = htmlspecialchars($proposal['maDeNghi'] ?? '');
$items = $proposal['items'] ?? [];
$tongTien = (float)($proposal['tongTienDuKien'] ?? 0);
$tongSL = (float)($proposal['tongSoLuongMua'] ?? 0);
$soMatHang = count($items);

$badgeClass = 'bg-secondary';
$badgeText = $proposal['trangThai'] ?? 'CHO_DUYET';
switch ($proposal['trangThai']) {
    case 'CHO_DUYET':
        $badgeClass = 'bg-warning text-dark';
        $badgeText = 'Chờ duyệt';
        break;
    case 'DA_DUYET':
        $badgeClass = 'bg-success';
        $badgeText = 'Đã duyệt';
        break;
    case 'TU_CHOI':
        $badgeClass = 'bg-danger';
        $badgeText = 'Từ chối';
        break;
    case 'DA_HUY':
        $badgeClass = 'bg-secondary';
        $badgeText = 'Đã hủy';
        break;
    case 'DA_LAP_DON_MUA':
        $badgeClass = 'bg-primary';
        $badgeText = 'Đã lập đơn mua';
        break;
}
?>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a></li>
                    <li class="breadcrumb-item"><a href="?route=de-nghi-mua/index" class="text-decoration-none">Đề nghị mua NVL</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $maDN ?></li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Đề nghị mua: <?= $maDN ?></h4>
            <small class="text-muted">Chi tiết nhu cầu vật tư dự toán phục vụ sản xuất bánh kẹo và cân đối tồn kho</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge <?= $badgeClass ?> px-3 py-2"><?= htmlspecialchars($badgeText) ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In phiếu
            </button>
            <a href="?route=de-nghi-mua/index" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- 3 THẺ KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-cash-stack text-success me-1"></i> TỔNG TIỀN DỰ TOÁN
                    </small>
                    <h3 class="fw-bold text-success mb-1"><?= formatSo($tongTien, true) ?></h3>
                    <small class="text-muted">Dựa trên giá nhập danh mục NVL</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-box-seam text-primary me-1"></i> TỔNG SỐ LƯỢNG MUA
                    </small>
                    <h3 class="fw-bold text-primary mb-1"><?= formatSo($tongSL) ?></h3>
                    <small class="text-muted">Tổng đơn vị nguyên vật liệu</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-info border-4">
                <div class="card-body p-3">
                    <small class="text-uppercase fw-semibold text-muted d-block mb-1">
                        <i class="bi bi-list-check text-info me-1"></i> SỐ MẶT HÀNG
                    </small>
                    <h3 class="fw-bold text-dark mb-1"><?= $soMatHang ?></h3>
                    <small class="text-muted">Mặt hàng NVL cần thu mua</small>
                </div>
            </div>
        </div>
    </div>

    <!-- THÔNG TIN CHUNG -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary small"><i class="bi bi-info-circle me-1"></i> THÔNG TIN CHUNG ĐỀ NGHỊ MUA</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Mã chứng từ:</span>
                        <strong class="text-primary"><?= $maDN ?></strong>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Kế hoạch SX:</span>
                        <span>
                            <?php if (!empty($proposal['maKeHoach'])): ?>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($proposal['maKeHoach']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">Mua tự do</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Người lập:</span>
                        <span class="fw-semibold text-dark"><?= htmlspecialchars($proposal['tenNhanVienLap'] ?? $proposal['maNhanVienLap'] ?? 'Chưa rõ') ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ngày lập:</span>
                        <span><?= date('d/m/Y H:i', strtotime($proposal['ngayLap'])) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Ngày cần hàng:</span>
                        <span class="text-danger fw-bold"><?= date('d/m/Y', strtotime($proposal['ngayCanHang'])) ?></span>
                    </div>
                    <div class="d-flex mb-2">
                        <span class="text-muted" style="width: 140px;">Lý do / Mục đích:</span>
                        <span class="text-muted"><?= htmlspecialchars($proposal['lyDo'] ?? 'Cung cấp NVL cho kế hoạch sản xuất') ?></span>
                    </div>
                </div>
            </div>

            <div class="alert alert-info py-2 small mt-3 mb-0">
                <i class="bi bi-info-circle me-1"></i> Số lượng đề xuất được tự động cân đối theo nhu cầu sản xuất, tồn tối thiểu, tồn khả dụng và hàng đang về.
            </div>
        </div>
    </div>

    <!-- DANH MỤC NGUYÊN VẬT LIỆU -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <span class="fw-bold text-dark small"><i class="bi bi-cart3 me-1"></i> DANH MỤC NGUYÊN VẬT LIỆU CHI TIẾT (<?= $soMatHang ?> MẶT HÀNG)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light fw-bold text-secondary">
                        <tr>
                            <th style="width: 50px;" class="text-center">STT</th>
                            <th style="width: 110px;">Mã SKU</th>
                            <th>Tên nguyên vật liệu</th>
                            <th class="text-center" style="width: 70px;">ĐVT</th>
                            <th class="text-end" style="width: 95px;">Nhu cầu SX</th>
                            <th class="text-end" style="width: 95px;">Khả dụng</th>
                            <th class="text-end" style="width: 95px;">Tối thiểu</th>
                            <th class="text-end" style="width: 95px;">Đang về</th>
                            <th class="text-end text-muted" style="width: 95px;">SL Đề xuất</th>
                            <th class="text-end text-primary fw-bold" style="width: 110px;">SL Đặt mua</th>
                            <th class="text-end" style="width: 110px;">Đơn giá</th>
                            <th class="text-end fw-bold" style="width: 130px;">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">Không có mặt hàng nào trong đề nghị này.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $idx => $it): ?>
                                <?php 
                                    $isExtra = (int)($it['ngoaiKeHoach'] ?? 0) === 1;
                                    $tt = (float)($it['thanhTienDuKien'] ?? ((float)$it['soLuongMua'] * (float)$it['giaNhap']));
                                ?>
                                <tr>
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <code><?= htmlspecialchars($it['maSKU']) ?></code>
                                        <?php if ($isExtra): ?>
                                            <span class="badge bg-warning text-dark d-block mt-1">Ngoài KHSX</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?= htmlspecialchars($it['tenHang'] ?? '') ?>
                                    </td>
                                    <td class="text-center"><?= htmlspecialchars($it['donViTinh'] ?? '') ?></td>
                                    <td class="text-end"><?= formatSo((float)($it['nhuCauSX'] ?? 0)) ?></td>
                                    <td class="text-end"><?= formatSo((float)($it['tonKhaDung'] ?? 0)) ?></td>
                                    <td class="text-end"><?= formatSo((float)($it['tonToiThieu'] ?? 0)) ?></td>
                                    <td class="text-end"><?= formatSo((float)($it['hangDangVe'] ?? 0)) ?></td>
                                    <td class="text-end text-muted"><?= formatSo((float)($it['soLuongDeXuat'] ?? 0)) ?></td>
                                    <td class="text-end text-primary fw-bold">
                                        <?= formatSo((float)($it['soLuongMua'] ?? 0)) ?>
                                    </td>
                                    <td class="text-end text-muted"><?= formatSo((float)($it['giaNhap'] ?? 0), true) ?></td>
                                    <td class="text-end fw-bold text-success"><?= formatSo($tt, true) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="9" class="text-end fw-bold text-secondary">TỔNG CỘNG TIỀN DỰ KIẾN:</td>
                            <td class="text-end fw-bold text-primary"><?= formatSo($tongSL) ?></td>
                            <td></td>
                            <td class="text-end fw-bold text-success fs-6">
                                <?= formatSo($tongTien, true) ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <?php
    $showCancelBtn = ($proposal['trangThai'] === 'CHO_DUYET' && $canCancel);
    $showApproveBtns = ($proposal['trangThai'] === 'CHO_DUYET' && \App\Core\Auth::hasRole(['BGD']));
    ?>
    <?php if ($showCancelBtn || $showApproveBtns): ?>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <?php if ($showCancelBtn): ?>
                <button type="button" class="btn btn-danger btn-sm" onclick="showCancelModal()">
                    <i class="bi bi-x-circle me-1"></i> Hủy đề nghị
                </button>
            <?php endif; ?>
            <?php if ($showApproveBtns): ?>
                <button type="button" class="btn btn-danger btn-sm" onclick="document.getElementById('bgdRejectDnmModal').style.display='flex'">
                    <i class="bi bi-x-circle me-1"></i> Từ chối
                </button>
                <form method="POST" action="?route=de-nghi-mua/approve" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn phê duyệt chứng từ này không?');">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="maDeNghi" value="<?= $maDN ?>">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Phê duyệt
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL HỦY ĐỀ NGHỊ -->
<?php if ($proposal['trangThai'] === 'CHO_DUYET' && $canCancel): ?>
<div id="cancelModal" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 480px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Xác nhận hủy đề nghị mua</span>
            <button type="button" class="btn-close" onclick="hideCancelModal()"></button>
        </div>
        <form method="POST" action="?route=de-nghi-mua/cancel" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đề nghị mua này không?');">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="maDeNghi" value="<?= $maDN ?>">
            <div class="card-body p-3">
                <p>Bạn có chắc chắn muốn hủy đề nghị mua nguyên vật liệu <strong><?= $maDN ?></strong>?</p>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Lý do hủy: <span class="text-danger">*</span></label>
                    <textarea name="lyDoHuy" class="form-control form-control-sm" rows="3" required placeholder="Nhập lý do hủy đề nghị..."></textarea>
                </div>
                <small class="text-muted">Lưu ý: Hành động này không thể hoàn tác sau khi xác nhận.</small>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="hideCancelModal()">Bỏ qua</button>
                <button type="submit" class="btn btn-danger btn-sm">Xác nhận hủy đề nghị</button>
            </div>
        </form>
    </div>
</div>

<script>
function showCancelModal() {
    var m = document.getElementById('cancelModal');
    if (m) m.style.display = 'flex';
}
function hideCancelModal() {
    var m = document.getElementById('cancelModal');
    if (m) m.style.display = 'none';
}
</script>
<?php endif; ?>

<?php if ($proposal['trangThai'] === 'CHO_DUYET' && \App\Core\Auth::hasRole(['BGD'])): ?>
<div id="bgdRejectDnmModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 480px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-danger"><i class="bi bi-x-circle me-1"></i> Từ chối đề nghị mua NVL</span>
            <button type="button" class="btn-close" onclick="document.getElementById('bgdRejectDnmModal').style.display='none'"></button>
        </div>
        <form method="POST" action="?route=de-nghi-mua/reject" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối chứng từ này không?');">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="maDeNghi" value="<?= $maDN ?>">
            <div class="card-body p-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Lý do từ chối <span class="text-danger">*</span></label>
                <textarea name="lyDoTuChoi" class="form-control form-control-sm" rows="3" required placeholder="Nhập lý do từ chối đề nghị mua..."></textarea>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('bgdRejectDnmModal').style.display='none'">Đóng</button>
                <button type="submit" class="btn btn-danger btn-sm">Xác nhận từ chối</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
