<?php
use App\Core\Csrf;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$labels=['CHO_QC'=>'Chờ QC','CHO_QLK'=>'Chờ QLK duyệt','DA_DUYET'=>'QLK đã duyệt','TU_CHOI'=>'Từ chối / QC không đạt'];
?>
<div class="container-fluid p-4" style="background:#f8f9fa;min-height:75vh">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><nav class="small"><a href="?route=dashboard/index">Tổng quan</a> / Đề nghị nhập & điều phối</nav>
      <h4 class="fw-bold">Đề nghị nhập kho và điều phối</h4>
      <div class="text-muted small">Kế hoạch lập đề nghị → QC kiểm tất cả đề nghị nhập → QLK duyệt và lập phiếu nhập → QLK phát lệnh → NVK thực nhập</div>
    </div>
    <?php if ($canPlan): ?><a href="?route=de-nghi-dieu-phoi/create" class="btn btn-primary btn-sm">+ LKH lập đề nghị mới</a><?php endif; ?>
  </div>
  <div class="alert alert-warning py-2 small">LKH <b>không được phát lệnh điều phối</b>. QA/QC phải kiểm định và lưu kết luận cho mọi đề nghị trước khi chuyển QLK. Phiếu nhập được tạo sau khi QLK duyệt vẫn <b>chưa cộng tồn kho</b>.</div>
  <div class="card shadow-sm border-0"><div class="card-body table-responsive p-0">
  <table class="table table-striped table-hover align-middle mb-0" style="min-width:1150px">
    <thead class="table-light"><tr><th>Đề nghị / Ngày</th><th>Nguồn</th><th>Hàng / Lô</th><th>Kho</th><th>Số lượng</th><th>QC / Biên bản</th><th>Trạng thái</th><th style="min-width:235px">Thao tác theo quyền</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
    <tr>
      <td><b><?= $e($it['maDeNghi']) ?></b><div class="small text-muted"><?= $e($it['ngayDeNghi']) ?></div><div class="small">LKH: <?= $e($it['nguoiLap']??$it['maNhanVienDeNghi']) ?></div></td>
      <td><?= $e($it['loaiNguon']) ?><div class="small text-muted"><?= $e($it['maChungTuNguon']??'') ?></div><?php if ($it['maBienBanTra']): ?><div class="small">Trả: <?= $e($it['maBienBanTra']) ?></div><?php endif; ?></td>
      <td><b><?= $e($it['maSKU']) ?></b> <?= $e($it['tenHang']) ?><div class="small text-muted">Lô <?= $e($it['maLo']) ?></div></td>
      <td><?= $e($it['maKho']) ?><div class="small text-muted"><?= $e($it['tenKho']) ?></div></td>
      <td class="text-nowrap"><?= number_format((float)$it['soLuong'],3,',','.') ?> <?= $e($it['donViTinh']) ?><div class="small"><?= number_format((float)$it['tongTheTich'],3,',','.') ?> m³</div></td>
      <td>
        <?php if (($it['loaiNguon'] ?? '') === 'TRA_VE_LOI'): ?>
          <div class="small text-muted">QC đề nghị trả về</div>
          <b><?= $e($it['ketQuaQC']) ?></b>
          <div class="small"><?= $e($it['maBienBanQC'] ?? '') ?></div>
          <div class="small text-muted"><?= $e($it['nguoiQC'] ?? '') ?></div>
        <?php else: ?>
          <span class="small text-muted">QC đề nghị: <?= $e($it['ketQuaQC']) ?></span>
          <?php if (!empty($it['maPhieuNhap'])): ?>
            <div class="small text-warning">QC phiếu nhập: kiểm định riêng</div>
          <?php endif; ?>
        <?php endif; ?>
      </td>
      <td><span class="badge <?= $it['trangThai']==='DA_DUYET'?'bg-success':($it['trangThai']==='TU_CHOI'?'bg-danger':'bg-warning text-dark') ?>"><?= $e($labels[$it['trangThai']]??$it['trangThai']) ?></span></td>
      <td>
        <?php if ($canQc && ($it['trangThai']==='CHO_QC' || ($it['trangThai']==='CHO_QLK' && $it['ketQuaQC']==='KHONG_AP_DUNG'))): ?>
          <a href="?route=kiem-dinh-qc/inspect&amp;kind=DE_NGHI_NHAP&amp;id=<?= rawurlencode((string)$it['maDeNghi']) ?>" class="btn btn-sm btn-warning mb-2"><i class="bi bi-clipboard2-check"></i> Mở kiểm định QC</a>
        <?php endif; ?>
        <?php if ($canApprove && $it['trangThai']==='CHO_QLK'): ?>
          <form method="post" action="?route=de-nghi-dieu-phoi/approve" class="border rounded p-2 mb-2">
            <?= Csrf::field() ?><input type="hidden" name="maDeNghi" value="<?= $e($it['maDeNghi']) ?>">
            <input name="yKienQLK" maxlength="1500" class="form-control form-control-sm mb-1" placeholder="Ý kiến QLK (nếu có)">
            <button name="quyetDinh" value="DUYET" class="btn btn-sm btn-success me-1" onclick="return confirm('QLK duyệt đề nghị và tạo phiếu nhập chờ điều phối?')">Duyệt + lập phiếu nhập</button>
            <button name="quyetDinh" value="TU_CHOI" class="btn btn-sm btn-outline-danger" onclick="return confirm('QLK từ chối đề nghị này?')">Từ chối</button>
          </form>
        <?php endif; ?>
        <?php if ($it['maPhieuNhap']): ?>
          <a href="?route=dieu-phoi/detail&amp;id=<?= urlencode($it['maPhieuNhap']) ?>" class="small d-block">Phiếu nhập: <?= $e($it['maPhieuNhap']) ?></a>
          <?php if (\App\Core\Auth::can('kiem-dinh-qc', 'create')): ?>
            <a href="?route=kiem-dinh-qc/inspect&amp;kind=NHAP&amp;id=<?= rawurlencode((string)$it['maPhieuNhap']) ?>" class="btn btn-sm btn-outline-warning mt-1">Kiểm định QC phiếu nhập</a>
          <?php elseif (\App\Core\Auth::can('kiem-dinh-qc', 'index')): ?>
            <a href="?route=kiem-dinh-qc/index" class="small d-block mt-1">Xem kiểm định QA/QC</a>
          <?php endif; ?>
          <?php if ($canApprove): ?><a href="?route=dieu-phoi/create&amp;req_id=<?= urlencode($it['maPhieuNhap']) ?>&amp;kho_id=<?= urlencode($it['maKho']) ?>" class="btn btn-sm btn-outline-primary mt-1">QLK lập/phát điều phối</a><?php endif; ?>
        <?php endif; ?>
        <?php if ($it['yKienQC']): ?><div class="small text-muted">QC: <?= $e($it['yKienQC']) ?></div><?php endif; ?>
        <?php if ($it['yKienQLK']): ?><div class="small text-muted">QLK: <?= $e($it['yKienQLK']) ?></div><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="8" class="text-center p-4 text-muted">Chưa có đề nghị nhập kho / điều phối.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div></div>
</div>
