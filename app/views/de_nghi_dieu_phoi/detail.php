<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$sourceLabels = [
    'MUA_NVL' => 'Mua nguyên vật liệu',
    'SAN_XUAT' => 'Nhập từ sản xuất',
    'TRA_VE_LOI' => 'Hàng lỗi trả về',
];
$statusMap = [
    'CHO_QC' => ['Chờ kiểm định QC', 'warning text-dark'],
    'CHO_QLK' => ['Chờ điều phối', 'primary'],
    'DA_DUYET' => ['Đã điều phối', 'success'],
    'TU_CHOI' => ['Từ chối', 'danger'],
];
$qcMap = [
    'CHO_QC' => ['Chờ kiểm định QC', 'warning text-dark'],
    'DAT' => ['Đạt kiểm định', 'success'],
    'KHONG_DAT' => ['Không đạt', 'danger'],
    'KHONG_AP_DUNG' => ['Miễn kiểm định', 'secondary'],
];

$srcLabel = $sourceLabels[$item['loaiNguon'] ?? ''] ?? ($item['loaiNguon'] ?? '');
[$stLabel, $stBadge] = $statusMap[$item['trangThai'] ?? ''] ?? [($item['trangThai'] ?? ''), 'secondary'];
[$qcLabel, $qcBadge] = $qcMap[$item['ketQuaQC'] ?? ''] ?? [($item['ketQuaQC'] ?? ''), 'secondary'];
$unit = (string) ($item['donViTinh'] ?? '');
$qtyFormatted = formatSoLuong($item['soLuong'] ?? 0, $unit);
$qcGoodFormatted = $item['qcSoLuongDat'] !== null ? formatSoLuong($item['qcSoLuongDat'], $unit) : '-';
$qcBadFormatted = $item['qcSoLuongKhongDat'] !== null ? formatSoLuong($item['qcSoLuongKhongDat'], $unit) : '-';
?>
<div class="container-fluid p-4" style="background:#f8f9fa;min-height:75vh">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-2 small">
      <li class="breadcrumb-item">
        <?php if (!empty($canPlan)): ?>
          <a href="?route=ke-hoach-san-xuat/index" class="text-decoration-none">Kế hoạch &amp; Sản xuất</a>
        <?php else: ?>
          <a href="?route=dieu-phoi/index" class="text-decoration-none">Kho vận</a>
        <?php endif; ?>
      </li>
      <li class="breadcrumb-item"><a href="?route=de-nghi-dieu-phoi/index" class="text-decoration-none">Đề nghị nhập kho &amp; điều phối</a></li>
      <li class="breadcrumb-item active" aria-current="page">Chi tiết đề nghị</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
      <h4 class="fw-bold mb-0">Chi tiết đề nghị: <span class="text-primary"><?= $e($item['maDeNghi']) ?></span></h4>
      <span class="badge bg-<?= $stBadge ?>"><?= $e($stLabel) ?></span>
    </div>
    <a href="?route=de-nghi-dieu-phoi/index" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Quay về danh sách
    </a>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white fw-semibold py-2">Thông tin chung</div>
        <div class="card-body small">
          <dl class="row mb-0 g-2">
            <dt class="col-sm-4 text-muted">Mã đề nghị:</dt>
            <dd class="col-sm-8 fw-semibold text-primary mb-0"><?= $e($item['maDeNghi']) ?></dd>

            <dt class="col-sm-4 text-muted">Nguồn nhập:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($srcLabel) ?></dd>

            <dt class="col-sm-4 text-muted">Chứng từ nguồn:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($item['maChungTuNguon'] ?: '-') ?></dd>

            <dt class="col-sm-4 text-muted">Kho nhận:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($item['maKho'] . ' - ' . $item['tenKho']) ?></dd>

            <dt class="col-sm-4 text-muted">Người lập:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($item['nguoiLap'] ?: $item['maNhanVienDeNghi']) ?></dd>

            <dt class="col-sm-4 text-muted">Ngày lập:</dt>
            <dd class="col-sm-8 mb-0"><?= date('d/m/Y H:i', strtotime((string) $item['ngayDeNghi'])) ?></dd>

            <dt class="col-sm-4 text-muted">Trạng thái hiện tại:</dt>
            <dd class="col-sm-8 mb-0"><span class="badge bg-<?= $stBadge ?>"><?= $e($stLabel) ?></span></dd>

            <?php if (!empty($item['maPhieuNhap'])): ?>
              <dt class="col-sm-4 text-muted">Phiếu nhập kho:</dt>
              <dd class="col-sm-8 mb-0 fw-semibold"><?= $e($item['maPhieuNhap']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($item['maLenhDieuPhoi'])): ?>
              <dt class="col-sm-4 text-muted">Lệnh điều phối:</dt>
              <dd class="col-sm-8 mb-0"><?= $e($item['maLenhDieuPhoi']) ?> (<?= $e($item['trangThaiLenh'] ?? '') ?>)</dd>
            <?php endif; ?>

            <dt class="col-sm-4 text-muted">Ghi chú:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($item['ghiChu'] ?: '-') ?></dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white fw-semibold py-2">Thông tin kiểm định QA/QC</div>
        <div class="card-body small">
          <dl class="row mb-0 g-2">
            <dt class="col-sm-4 text-muted">Mã biên bản QC:</dt>
            <dd class="col-sm-8 fw-semibold mb-0"><?= $e($item['maBienBanQC'] ?: '-') ?></dd>

            <dt class="col-sm-4 text-muted">Kết quả kiểm định:</dt>
            <dd class="col-sm-8 mb-0"><span class="badge bg-<?= $qcBadge ?>"><?= $e($qcLabel) ?></span></dd>

            <dt class="col-sm-4 text-muted">Số lượng đạt:</dt>
            <dd class="col-sm-8 text-success fw-semibold mb-0"><?= $e($qcGoodFormatted) ?></dd>

            <dt class="col-sm-4 text-muted">Số lượng không đạt:</dt>
            <dd class="col-sm-8 text-danger fw-semibold mb-0"><?= $e($qcBadFormatted) ?></dd>

            <dt class="col-sm-4 text-muted">Người kiểm định:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($item['nguoiQC'] ?: ($item['maNhanVienQC'] ?: '-')) ?></dd>

            <dt class="col-sm-4 text-muted">Thời điểm QC:</dt>
            <dd class="col-sm-8 mb-0"><?= !empty($item['ngayQC']) ? date('d/m/Y H:i', strtotime((string) $item['ngayQC'])) : '-' ?></dd>

            <dt class="col-sm-4 text-muted">Ý kiến QC:</dt>
            <dd class="col-sm-8 mb-0"><?= $e($item['yKienQC'] ?: '-') ?></dd>
          </dl>
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold py-2">Danh sách hàng hóa / lô hàng</div>
    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã hàng</th>
            <th>Tên hàng</th>
            <th>Mã lô</th>
            <th>Hạn sử dụng</th>
            <th class="text-end">Số lượng &amp; Đơn vị tính</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="fw-semibold"><?= $e($item['maSKU']) ?></td>
            <td><?= $e($item['tenHang']) ?></td>
            <td><code><?= $e($item['maLo']) ?></code></td>
            <td><?= !empty($item['ngayHetHan']) ? date('d/m/Y', strtotime((string) $item['ngayHetHan'])) : 'Không áp dụng' ?></td>
            <td class="text-end fw-semibold"><?= $e($qtyFormatted) ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($canQc && $item['trangThai'] === 'CHO_QC'): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body d-flex justify-content-end">
        <a class="btn btn-warning" href="?route=kiem-dinh-qc/inspect&kind=DE_NGHI_NHAP&id=<?= $e($item['maDeNghi']) ?>">
          <i class="bi bi-clipboard2-check me-1"></i>Thực hiện kiểm định QA/QC
        </a>
      </div>
    </div>
  <?php elseif ($canApprove): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <?php if ($item['trangThai'] === 'CHO_QC'): ?>
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-danger fw-semibold small">
              <i class="bi bi-exclamation-triangle-fill me-1"></i>
              Hàng chưa đạt chuẩn kiểm định QA/QC, không thể phát lệnh điều phối nhập kho!
            </div>
            <button type="button" class="btn btn-secondary" disabled>
              Duyệt &amp; Điều phối vị trí
            </button>
          </div>
        <?php elseif (($item['trangThai'] === 'CHO_QLK' || $item['trangThai'] === 'DA_DUYET') && !empty($item['maPhieuNhap']) && ($item['trangThaiPhieuNhap'] ?? '') === 'CHO_DIEU_PHOI'): ?>
          <div class="d-flex justify-content-end">
            <a class="btn btn-success" href="?route=dieu-phoi/create&req_id=<?= $e($item['maPhieuNhap']) ?>&kho_id=<?= $e($item['maKho']) ?>">
              <i class="bi bi-arrow-left-right me-1"></i>Điều phối nhập kho
            </a>
          </div>
        <?php elseif ($item['trangThai'] === 'CHO_QLK'): ?>
          <form method="post" action="?route=de-nghi-dieu-phoi/approve" class="row g-2 align-items-end">
            <?= Csrf::field() ?>
            <input type="hidden" name="maDeNghi" value="<?= $e($item['maDeNghi']) ?>">
            <div class="col-md-7">
              <label class="form-label small fw-semibold mb-1">Ý kiến / Lý do (bắt buộc nếu từ chối)</label>
              <input type="text" name="yKienQLK" id="qlkCommentInput" class="form-control form-control-sm"
                     maxlength="1500" placeholder="Nhập ý kiến hoặc lý do từ chối...">
            </div>
            <div class="col-md-5 d-flex justify-content-end gap-2">
              <button type="submit" name="quyetDinh" value="TU_CHOI" class="btn btn-outline-danger btn-sm"
                      onclick="if(!document.getElementById('qlkCommentInput').value.trim()){alert('Vui lòng nhập lý do từ chối.');document.getElementById('qlkCommentInput').focus();return false;} return confirm('Xác nhận từ chối đề nghị nhập kho này?');">
                Từ chối
              </button>
              <button type="submit" name="quyetDinh" value="DUYET" class="btn btn-success btn-sm"
                      onclick="return confirm('Xác nhận chuyển sang điều phối vị trí?')">
                <i class="bi bi-check2-circle me-1"></i>Điều phối nhập kho
              </button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
