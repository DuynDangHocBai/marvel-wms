<?php
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$labels=['NHAP'=>'Nhập kho','XUAT'=>'Xuất kho','TRA_VE'=>'Hàng trả về','HANG_LOI'=>'Hàng lỗi/hỏng'];
?>
<div class="p-3 bg-light" style="min-height:78vh">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h4 class="fw-bold">Kiểm định chất lượng QA/QC</h4>
      <small class="text-secondary">Phiếu kiểm định riêng cho nhập, xuất, trả về, hàng lỗi. Chỉ QC được ghi kết luận.</small></div>
  </div>
  <div class="alert alert-warning py-2">Lô từng đạt QC không thay thế kết quả QC của chứng từ mới. Hàng không đạt không được nhập vào tồn khả dụng hay xuất đi.</div>
  <div class="card shadow-sm"><div class="card-body p-0"><div class="table-responsive">
  <table class="table table-sm table-hover table-bordered mb-0 align-middle">
    <thead class="table-light"><tr><th>Nghiệp vụ</th><th>Mã chứng từ</th><th>Trạng thái chứng từ</th>
      <th>Kết quả QC mới nhất</th><th>Lần kiểm</th><th>Người kiểm</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php foreach($documents as $d): ?>
    <tr><td><?= $h($labels[$d['loai']]??$d['loai']) ?></td><td><strong><?= $h($d['id']) ?></strong></td>
      <td><?= $h($d['trangThai']) ?></td><td>
      <?php $res=$d['ketQuaQC']??'CHO_KIEM'; ?>
      <span class="badge bg-<?= $res==='DAT'?'success':($res==='KHONG_DAT'?'danger':'warning') ?>"><?= $h($res) ?></span>
      </td><td><?= $h($d['lanKiem']??'-') ?></td><td><?= $h($d['maNhanVienQC']??'-') ?></td>
      <td><?php if($canWrite): ?><a class="btn btn-sm btn-primary" href="?route=kiem-dinh-qc/inspect&amp;kind=<?= rawurlencode($d['loai']) ?>&amp;id=<?= rawurlencode($d['id']) ?>">Kiểm định / Tái kiểm</a>
      <?php else: ?><span class="text-secondary">Chỉ xem</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if(!$documents): ?><tr><td colspan="7" class="text-center text-muted p-4">Chưa có chứng từ.</td></tr><?php endif; ?>
    </tbody>
  </table></div></div></div>
</div>
