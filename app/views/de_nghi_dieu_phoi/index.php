<?php
use App\Core\Csrf;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$filters = $filters ?? ['keyword' => '', 'maKho' => '', 'trangThai' => '', 'tu_ngay' => '', 'den_ngay' => ''];
$warehouses = $warehouses ?? [];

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
      <li class="breadcrumb-item active" aria-current="page">Đề nghị nhập kho &amp; điều phối</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="fw-bold mb-0">Đề nghị nhập kho &amp; điều phối</h4>
    <div class="d-flex gap-2">
      <?php if (!empty($canCreate) || !empty($canPlan)): ?>
        <a class="btn btn-success btn-sm" href="?route=de-nghi-dieu-phoi/create">
          <i class="bi bi-plus-lg me-1"></i>Tạo đề nghị nhập mới
        </a>
      <?php endif; ?>
      <?php if ($canApprove): ?>
        <a class="btn btn-outline-primary btn-sm" href="?route=dieu-phoi/index">
          <i class="bi bi-arrow-left-right me-1"></i>Hàng đợi điều phối
        </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Bộ lọc Điều kiện tra cứu -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
      <form method="GET" action="" class="row g-2 align-items-end">
        <input type="hidden" name="route" value="de-nghi-dieu-phoi/index">
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Từ khóa</label>
          <input type="text" name="keyword" class="form-control form-control-sm"
                 value="<?= $e($filters['keyword'] ?? '') ?>"
                 placeholder="Mã đề nghị, SKU, tên hàng, mã lô...">
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Kho nhập</label>
          <select name="maKho" class="form-select form-select-sm">
            <option value="">-- Tất cả kho --</option>
            <?php foreach ($warehouses as $wh): ?>
              <option value="<?= $e($wh['maKho']) ?>" <?= ($filters['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
                <?= $e($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Trạng thái</label>
          <select name="trangThai" class="form-select form-select-sm">
            <option value="">-- Tất cả --</option>
            <?php foreach ($statusMap as $code => [$label, $_cls]): ?>
              <option value="<?= $e($code) ?>" <?= ($filters['trangThai'] ?? '') === $code ? 'selected' : '' ?>>
                <?= $e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Từ ngày</label>
          <input type="date" name="tu_ngay" class="form-control form-control-sm" value="<?= $e($filters['tu_ngay'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold mb-1">Đến ngày</label>
          <div class="d-flex gap-1">
            <input type="date" name="den_ngay" class="form-control form-control-sm" value="<?= $e($filters['den_ngay'] ?? '') ?>">
            <button type="submit" class="btn btn-primary btn-sm px-2" title="Tìm kiếm">
              <i class="bi bi-search"></i>
            </button>
            <a href="?route=de-nghi-dieu-phoi/index" class="btn btn-outline-secondary btn-sm px-2" title="Đặt lại">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Mã đề nghị</th>
            <th>Nguồn nhập</th>
            <th>Mặt hàng / Lô</th>
            <th>Kho nhận</th>
            <th class="text-end">Số lượng</th>
            <th>Kiểm định QA/QC</th>
            <th>Trạng thái</th>
            <th class="text-end">Thao tác</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Không có đề nghị nhập kho phù hợp điều kiện tra cứu.</td></tr>
        <?php else: foreach ($items as $idx => $r):
          $srcLabel = $sourceLabels[$r['loaiNguon'] ?? ''] ?? ($r['loaiNguon'] ?? '');
          [$stLabel, $stBadge] = $statusMap[$r['trangThai'] ?? ''] ?? [($r['trangThai'] ?? ''), 'secondary'];
          [$qcLabel, $qcBadge] = $qcMap[$r['ketQuaQC'] ?? ''] ?? [($r['ketQuaQC'] ?? ''), 'secondary'];
          $qtyText = formatSoLuong($r['soLuong'] ?? 0, $r['donViTinh'] ?? '');
          $detailUrl = '?route=de-nghi-dieu-phoi/detail&id=' . urlencode((string) $r['maDeNghi']);
        ?>
          <tr>
            <td>
              <a href="<?= $e($detailUrl) ?>" class="fw-semibold text-primary text-decoration-none"><?= $e($r['maDeNghi']) ?></a>
              <div class="text-muted"><?= $e($r['nguoiLap'] ?: $r['maNhanVienDeNghi']) ?> · <?= date('d/m/Y H:i', strtotime((string) $r['ngayDeNghi'])) ?></div>
            </td>
            <td>
              <div><?= $e($srcLabel) ?></div>
              <?php if (!empty($r['maChungTuNguon'])): ?>
                <div class="text-muted">CT: <?= $e($r['maChungTuNguon']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <div class="fw-semibold"><?= $e($r['maSKU']) ?> · <?= $e($r['tenHang']) ?></div>
              <div class="text-muted">Lô: <code><?= $e($r['maLo']) ?></code></div>
            </td>
            <td>
              <div><?= $e($r['maKho']) ?></div>
              <div class="text-muted"><?= $e($r['tenKho']) ?></div>
            </td>
            <td class="text-end">
              <div class="fw-semibold"><?= $e($qtyText) ?></div>
            </td>
            <td>
              <span class="badge bg-<?= $qcBadge ?>"><?= $e($qcLabel) ?></span>
              <?php if (!empty($r['maBienBanQC'])): ?>
                <div class="text-muted mt-1"><?= $e($r['maBienBanQC']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge bg-<?= $stBadge ?>"><?= $e($stLabel) ?></span>
              <?php if (!empty($r['maPhieuNhap'])): ?>
                <div class="text-muted mt-1">PN: <?= $e($r['maPhieuNhap']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-column align-items-end gap-1">
                <div class="d-inline-flex gap-1 align-items-center">
                  <a href="<?= $e($detailUrl) ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-eye me-1"></i>Xem
                  </a>

                  <?php if ($canQc && $r['trangThai'] === 'CHO_QC'): ?>
                    <a class="btn btn-warning btn-sm" href="?route=kiem-dinh-qc/inspect&kind=DE_NGHI_NHAP&id=<?= $e($r['maDeNghi']) ?>">
                      Kiểm định QC
                    </a>
                  <?php elseif ($canApprove): ?>
                    <?php if ($r['trangThai'] === 'CHO_QC'): ?>
                      <button type="button" class="btn btn-secondary btn-sm" disabled>
                        Điều phối vị trí
                      </button>
                    <?php elseif (($r['trangThai'] === 'CHO_QLK' || $r['trangThai'] === 'DA_DUYET') && !empty($r['maPhieuNhap']) && ($r['trangThaiPhieuNhap'] ?? '') === 'CHO_DIEU_PHOI'): ?>
                      <a class="btn btn-success btn-sm" href="?route=dieu-phoi/create&req_id=<?= $e($r['maPhieuNhap']) ?>&kho_id=<?= $e($r['maKho']) ?>">
                        Điều phối nhập kho
                      </a>
                    <?php elseif ($r['trangThai'] === 'CHO_QLK'): ?>
                      <form method="post" action="?route=de-nghi-dieu-phoi/approve" class="d-inline-flex gap-1">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="maDeNghi" value="<?= $e($r['maDeNghi']) ?>">
                        <button type="submit" name="quyetDinh" value="DUYET" class="btn btn-success btn-sm"
                                onclick="return confirm('Xác nhận chuyển sang điều phối vị trí?')">
                          Điều phối nhập kho
                        </button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
                <?php if ($canApprove && $r['trangThai'] === 'CHO_QC'): ?>
                  <div class="text-danger fw-semibold text-wrap text-end" style="font-size:11px; max-width:260px;">
                    Hàng chưa đạt chuẩn kiểm định QA/QC, không thể phát lệnh điều phối nhập kho!
                  </div>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php \App\Helpers\PaginationHelper::render($pagination ?? []); ?>
  </div>
</div>

<!-- Modal chi tiết Đề nghị nhập kho & điều phối -->
<div class="modal fade" id="dndpDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-light">
        <h6 class="modal-title fw-bold">Chi tiết đề nghị nhập kho: <span id="mdMaDeNghi" class="text-primary"></span></h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body small">
        <div class="row g-3">
          <div class="col-md-6">
            <div class="p-3 border rounded bg-white h-100">
              <div class="fw-bold text-uppercase text-muted mb-2" style="font-size:11px;">Thông tin chung &amp; Lô hàng</div>
              <dl class="row mb-0 g-1">
                <dt class="col-5 text-muted">Người lập:</dt><dd class="col-7 mb-1" id="mdNguoiLap"></dd>
                <dt class="col-5 text-muted">Ngày lập:</dt><dd class="col-7 mb-1" id="mdNgayLap"></dd>
                <dt class="col-5 text-muted">Nguồn nhập:</dt><dd class="col-7 mb-1" id="mdNguon"></dd>
                <dt class="col-5 text-muted">Chứng từ nguồn:</dt><dd class="col-7 mb-1" id="mdChungTu"></dd>
                <dt class="col-5 text-muted">Kho nhận:</dt><dd class="col-7 mb-1" id="mdKho"></dd>
                <dt class="col-5 text-muted">Mặt hàng:</dt><dd class="col-7 mb-1 fw-semibold" id="mdMatHang"></dd>
                <dt class="col-5 text-muted">Mã lô / HSD:</dt><dd class="col-7 mb-1"><code id="mdLo"></code> · <span id="mdHsd"></span></dd>
                <dt class="col-5 text-muted">Số lượng / Thể tích:</dt><dd class="col-7 mb-1"><span id="mdSoLuong" class="fw-semibold"></span> (<span id="mdTheTich"></span>)</dd>
                <dt class="col-5 text-muted">Ghi chú:</dt><dd class="col-7 mb-0" id="mdGhiChu"></dd>
              </dl>
            </div>
          </div>
          <div class="col-md-6">
            <div class="p-3 border rounded bg-white h-100">
              <div class="fw-bold text-uppercase text-muted mb-2" style="font-size:11px;">Kết quả QA/QC &amp; Trạng thái điều phối</div>
              <dl class="row mb-0 g-1">
                <dt class="col-5 text-muted">Kết luận QC:</dt><dd class="col-7 mb-1 fw-semibold" id="mdKetQuaQC"></dd>
                <dt class="col-5 text-muted">Người kiểm định:</dt><dd class="col-7 mb-1" id="mdNguoiQC"></dd>
                <dt class="col-5 text-muted">Thời điểm QC:</dt><dd class="col-7 mb-1" id="mdNgayQC"></dd>
                <dt class="col-5 text-muted">Biên bản QC:</dt><dd class="col-7 mb-1" id="mdBienBanQC"></dd>
                <dt class="col-5 text-muted">Ý kiến QC:</dt><dd class="col-7 mb-2" id="mdYKienQC"></dd>
                <dt class="col-5 text-muted border-top pt-2">Trạng thái phiếu:</dt><dd class="col-7 mb-1 border-top pt-2 fw-semibold" id="mdTrangThai"></dd>
                <dt class="col-5 text-muted">Phiếu nhập kho:</dt><dd class="col-7 mb-1" id="mdPhieuNhap"></dd>
                <dt class="col-5 text-muted">Lệnh điều phối:</dt><dd class="col-7 mb-0"><span id="mdLenhDP"></span> (<span id="mdTrangThaiLenh"></span>)</dd>
              </dl>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light py-2">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
      </div>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('.btn-view-dndp').forEach(btn => {
  btn.addEventListener('click', () => {
    const d = JSON.parse(btn.dataset.item || '{}');
    document.getElementById('mdMaDeNghi').textContent = d.maDeNghi || '';
    document.getElementById('mdNguoiLap').textContent = d.nguoiLap || '-';
    document.getElementById('mdNgayLap').textContent = d.ngayDeNghi || '-';
    document.getElementById('mdNguon').textContent = d.loaiNguon || '-';
    document.getElementById('mdChungTu').textContent = d.maChungTuNguon || '-';
    document.getElementById('mdKho').textContent = d.maKho || '-';
    document.getElementById('mdMatHang').textContent = d.matHang || '-';
    document.getElementById('mdLo').textContent = d.maLo || '-';
    document.getElementById('mdHsd').textContent = d.ngayHetHan || '-';
    document.getElementById('mdSoLuong').textContent = d.soLuong || '-';
    document.getElementById('mdTheTich').textContent = d.theTich || '-';
    document.getElementById('mdGhiChu').textContent = d.ghiChu || '-';
    document.getElementById('mdKetQuaQC').textContent = d.ketQuaQC || '-';
    document.getElementById('mdNguoiQC').textContent = d.nguoiQC || '-';
    document.getElementById('mdNgayQC').textContent = d.ngayQC || '-';
    document.getElementById('mdBienBanQC').textContent = d.maBienBanQC || '-';
    document.getElementById('mdYKienQC').textContent = d.yKienQC || '-';
    document.getElementById('mdTrangThai').textContent = d.trangThai || '-';
    document.getElementById('mdPhieuNhap').textContent = d.maPhieuNhap || '-';
    document.getElementById('mdLenhDP').textContent = d.maLenhDieuPhoi || '-';
    document.getElementById('mdTrangThaiLenh').textContent = d.trangThaiLenh || '-';
  });
});
</script>
