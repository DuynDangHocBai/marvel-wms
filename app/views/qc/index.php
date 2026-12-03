<?php
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$labels=[
 'DE_NGHI_NHAP'=>'Đề nghị nhập (LKH)',
 'NHAP'=>'Phiếu nhập kho', 'XUAT'=>'Phiếu xuất kho',
 'TRA_VE'=>'Hàng trả về', 'HANG_LOI'=>'Hàng lỗi/hỏng',
];
$kinds=['DE_NGHI_NHAP','NHAP','XUAT','TRA_VE','HANG_LOI'];
$totals=array_fill_keys($kinds,0);
foreach ($documents as $d) if(isset($totals[$d['loai']])) $totals[$d['loai']]++;
?>
<div class="container-fluid p-3 p-md-4 bg-light" style="min-height:78vh">
 <nav class="small mb-2"><a href="?route=dashboard/index">Tổng quan</a> / Phiếu chờ QC duyệt</nav>
 <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
   <div><h4 class="fw-bold mb-1"><i class="bi bi-clipboard2-check me-2 text-primary"></i>Phiếu chờ QC duyệt</h4>
    <div class="text-muted small">Tập trung tất cả đề nghị nhập, phiếu nhập, phiếu xuất, hàng trả về và hàng lỗi cần kiểm định.</div></div>
   <span class="badge bg-danger fs-6"><?= count($documents) ?> phiếu chờ</span>
 </div>
 <div class="alert alert-info py-2 small"><strong>Quy trình:</strong> LKH lập đề nghị → QC kiểm tra số lượng, ghi ĐẠT/KHÔNG ĐẠT → nếu đạt chuyển QLK duyệt → QLK lập phiếu nhập và phát điều phối → NVK thực hiện. Chứng từ xuất, trả về, hàng lỗi cũng được kiểm định tại đây. QC không có quyền phát lệnh.</div>
 <div class="row g-2 mb-3">
 <?php foreach($kinds as $kind): ?>
  <div class="col-6 col-lg"><div class="border bg-white rounded p-2 text-center"><div class="fw-semibold small"><?= $h($labels[$kind]) ?></div><div class="fw-bold fs-5 text-<?= $totals[$kind]>0?'danger':'secondary' ?>"><?= $totals[$kind] ?></div></div></div>
 <?php endforeach; ?>
 </div>
 <div class="card shadow-sm mb-3">
  <div class="card-header d-flex justify-content-between"><strong>Danh sách phiếu cần duyệt</strong><small class="text-muted">Nhấn “Mở kiểm định” để ghi số lượng và quyết định</small></div>
  <div class="table-responsive"><table class="table table-bordered table-hover align-middle mb-0" style="min-width:790px">
   <thead class="table-light"><tr><th>Loại nghiệp vụ</th><th>Mã chứng từ</th><th>Kết quả QC hiện tại</th><th>Lần kiểm</th><th>Thao tác</th></tr></thead>
   <tbody>
   <?php foreach($documents as $d): ?>
    <tr><td><?= $h($labels[$d['loai']]??$d['loai']) ?></td>
      <td><strong><?= $h($d['id']) ?></strong></td>
      <td><span class="badge bg-warning text-dark">Chờ QC</span></td>
      <td><?= $h($d['lanKiem']??'-') ?></td>
      <td><?php if($canWrite): ?>
        <a class="btn btn-sm btn-primary" href="?route=kiem-dinh-qc/inspect&amp;kind=<?= rawurlencode($d['loai']) ?>&amp;id=<?= rawurlencode($d['id']) ?>"><i class="bi bi-check2-square me-1"></i>Mở kiểm định</a>
        <?php else: ?><span class="text-muted">Chỉ xem</span><?php endif; ?></td>
    </tr>
   <?php endforeach; ?>
   <?php if(!$documents): ?><tr><td colspan="5" class="text-center text-success py-4"><i class="bi bi-check-circle"></i> Không còn phiếu chờ QC.</td></tr><?php endif; ?>
   </tbody></table></div>
 </div>
 <div class="card shadow-sm"><div class="card-header"><strong>Kết quả QC gần đây</strong></div>
  <div class="table-responsive"><table class="table table-sm table-striped align-middle mb-0"><thead><tr><th>Chứng từ</th><th>Nghiệp vụ</th><th>Kết luận</th><th>Nhân viên</th><th>Ngày kiểm</th></tr></thead><tbody>
  <?php foreach ($recent as $r): ?><tr><td><?= $h($r['id']) ?></td><td><?= $h($labels[$r['loai']]??$r['loai']) ?></td><td><span class="badge bg-<?= $r['ketQuaQC']==='DAT'?'success':'danger' ?>"><?= $h($r['ketQuaQC']) ?></span></td><td><?= $h($r['maNhanVienQC']) ?></td><td><?= $h($r['ngayKiemTra']) ?></td></tr><?php endforeach; ?>
  <?php if(!$recent): ?><tr><td colspan="5" class="text-center text-muted p-3">Chưa có kết quả QC.</td></tr><?php endif; ?>
  </tbody></table></div>
 </div>
</div>
