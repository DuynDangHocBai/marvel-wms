<?php
$h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$items = $items ?? [];
$filters = $filters ?? ['keyword' => '', 'loai' => '', 'trangThai' => '', 'tuNgay' => '', 'denNgay' => ''];

$kindLabels = [
    'DE_NGHI_NHAP' => 'Phiếu nhập kho',
    'NHAP'         => 'Phiếu nhập kho',
    'XUAT'         => 'Phiếu xuất kho',
    'TRA_VE'       => 'Kiểm định định kỳ',
    'HANG_LOI'     => 'Kiểm định định kỳ',
];
$statusMap = [
    'CHO_KIEM'  => ['Chờ kiểm định QC', 'bg-warning text-dark'],
    'DAT'       => ['Đạt kiểm định', 'bg-success'],
    'KHONG_DAT' => ['Không đạt kiểm định', 'bg-danger'],
];
?>
<div class="container-fluid p-4" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1 small">
          <li class="breadcrumb-item"><a href="?route=kiem-dinh-qc/index" class="text-decoration-none">Kiểm định &amp; Xử lý</a></li>
          <li class="breadcrumb-item active" aria-current="page">Kiểm định chất lượng (QA/QC)</li>
        </ol>
      </nav>
      <h4 class="fw-bold mb-0 text-dark">Kiểm định chất lượng (QA/QC)</h4>
    </div>
  </div>

  <!-- Điều kiện tra cứu -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-2 px-3 border-bottom">
      <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-funnel-fill me-1" style="color: #1d4ed8;"></i>Điều kiện tra cứu</span>
    </div>
    <div class="card-body p-3">
      <form method="GET" action="" class="row g-2 align-items-end">
        <input type="hidden" name="route" value="kiem-dinh-qc/index">

        <div class="col-lg-3 col-md-4 col-sm-6">
          <label class="form-label small fw-semibold text-secondary mb-1">Mã chứng từ</label>
          <input type="text" name="keyword" class="form-control form-control-sm"
                 placeholder="VD: PNK-2612-0001, PXK-..." value="<?= $h($filters['keyword'] ?? '') ?>">
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6">
          <label class="form-label small fw-semibold text-secondary mb-1">Loại nghiệp vụ</label>
          <select name="loai" class="form-select form-select-sm">
            <option value="">-- Tất cả --</option>
            <option value="NHAP" <?= ($filters['loai'] ?? '') === 'NHAP' ? 'selected' : '' ?>>Phiếu nhập kho</option>
            <option value="XUAT" <?= ($filters['loai'] ?? '') === 'XUAT' ? 'selected' : '' ?>>Phiếu xuất kho</option>
            <option value="DINH_KY" <?= ($filters['loai'] ?? '') === 'DINH_KY' ? 'selected' : '' ?>>Kiểm định định kỳ</option>
          </select>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6">
          <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái QC</label>
          <select name="trangThai" class="form-select form-select-sm">
            <option value="">-- Tất cả trạng thái --</option>
            <option value="CHO_KIEM" <?= ($filters['trangThai'] ?? '') === 'CHO_KIEM' ? 'selected' : '' ?>>Chờ kiểm định QC</option>
            <option value="DAT" <?= ($filters['trangThai'] ?? '') === 'DAT' ? 'selected' : '' ?>>Đạt kiểm định</option>
            <option value="KHONG_DAT" <?= ($filters['trangThai'] ?? '') === 'KHONG_DAT' ? 'selected' : '' ?>>Không đạt kiểm định</option>
          </select>
        </div>

        <div class="col-lg-3 col-md-6 col-sm-6">
          <label class="form-label small fw-semibold text-secondary mb-1">Ngày kiểm</label>
          <div class="d-flex gap-1">
            <input type="date" name="tuNgay" class="form-control form-control-sm" value="<?= $h($filters['tuNgay'] ?? '') ?>" title="Từ ngày">
            <input type="date" name="denNgay" class="form-control form-control-sm" value="<?= $h($filters['denNgay'] ?? '') ?>" title="Đến ngày">
          </div>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6 d-flex gap-1">
          <button type="submit" class="btn btn-primary btn-sm flex-fill" style="background-color: #1d4ed8; border-color: #1d4ed8;">
            <i class="bi bi-search me-1"></i>Lọc
          </button>
          <a href="?route=kiem-dinh-qc/index" class="btn btn-outline-secondary btn-sm" title="Đặt lại">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </form>
    </div>
  </div>

  <!-- Danh sách kiểm định QA/QC -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
      <div>
        <span class="fw-bold small" style="color: #1e293b;"><i class="bi bi-table me-1"></i>Danh sách kiểm định QA/QC</span>
        <span class="badge rounded-pill bg-light text-secondary border ms-2"><?= (int)($pagination['totalRecords'] ?? count($items)) ?> phiếu</span>
      </div>
      <button type="button" class="btn btn-outline-success btn-sm" style="color: #15803d; border-color: #15803d;" onclick="exportQcExcel()">
        <i class="bi bi-file-earmark-excel me-1"></i>Xuất Excel
      </button>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small" id="qcTable">
          <thead class="table-light fw-bold text-secondary">
            <tr>
              <th>Mã chứng từ</th>
              <th>Loại nghiệp vụ</th>
              <th class="text-center">Trạng thái / Kết luận QC</th>
              <th class="text-center" style="width: 90px;">Lần kiểm</th>
              <th>Người kiểm định</th>
              <th style="width: 145px;">Ngày kiểm</th>
              <th class="text-end" style="width: 120px;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($items)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Không có phiếu kiểm định QA/QC phù hợp điều kiện tra cứu.</td></tr>
            <?php else: foreach ($items as $d):
              $loaiText = $kindLabels[$d['loai'] ?? ''] ?? ($d['loai'] ?? '');
              [$stLabel, $stBadge] = $statusMap[$d['ketQuaQC'] ?? ''] ?? [($d['ketQuaQC'] ?? ''), 'bg-secondary'];
              $isPending = ($d['ketQuaQC'] ?? '') === 'CHO_KIEM';
              $inspectUrl = '?route=kiem-dinh-qc/inspect&kind=' . rawurlencode((string) ($d['loai'] ?? '')) . '&id=' . rawurlencode((string) ($d['id'] ?? ''));
              $inspector = !empty($d['tenNhanVienQC']) ? $d['tenNhanVienQC'] : (!empty($d['maNhanVienQC']) ? $d['maNhanVienQC'] : '—');
              $ngayKiem = !empty($d['ngayKiemTra']) ? date('d/m/Y H:i', strtotime((string) $d['ngayKiemTra'])) : '—';
            ?>
              <tr>
                <td>
                  <a href="<?= $h($inspectUrl) ?>" class="fw-semibold text-primary text-decoration-none">
                    <?= $h($d['id']) ?>
                  </a>
                  <?php if (!empty($d['maPhieuQC'])): ?>
                    <div class="text-muted"><?= $h($d['maPhieuQC']) ?></div>
                  <?php endif; ?>
                </td>
                <td><?= $h($loaiText) ?></td>
                <td class="text-center"><span class="badge <?= $stBadge ?>"><?= $h($stLabel) ?></span></td>
                <td class="text-center"><?= $h($d['lanKiem'] ?? '1') ?></td>
                <td><?= $h($inspector) ?></td>
                <td><?= $h($ngayKiem) ?></td>
                <td class="text-end text-nowrap">
                  <?php if ($isPending && !empty($canWrite)): ?>
                    <a class="btn btn-sm btn-primary" href="<?= $h($inspectUrl) ?>">Kiểm định</a>
                  <?php else: ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= $h($inspectUrl) ?>">
                      <i class="bi bi-eye me-1"></i>Xem
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <?php \App\Helpers\PaginationHelper::render($pagination ?? []); ?>
    </div>
  </div>
</div>

<script>
function exportQcExcel() {
  const u = new URL(window.location.href);
  u.searchParams.set('export', '1');
  u.searchParams.delete('page');
  window.location.href = u.toString();
}
</script>
