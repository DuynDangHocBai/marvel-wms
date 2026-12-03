<?php
use App\Core\Csrf;
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<div class="p-3 bg-light" style="min-height:80vh">
 <nav class="small mb-2"><a href="?route=kiem-dinh-qc/index">Kiểm định QA/QC</a> / <?= $h($id) ?></nav>
 <h4 class="fw-bold">Phiếu kiểm tra <?= $h($kind) ?> – <?= $h($id) ?></h4>
 <div class="alert alert-info py-2">QC kiểm tra đầy đủ số lượng và ghi đạt/không đạt. Nếu một lô có phần lỗi, tách thành lô/vị trí cách ly trước khi nhập hàng đạt vào tồn khả dụng.</div>
 <?php if($last): ?><div class="alert alert-secondary py-2">Lần kiểm gần nhất: #<?= (int)$last['lanKiem'] ?> – <?= $h($last['ketQuaQC']) ?>. Ghi lại sẽ tạo lần tái kiểm mới.</div><?php endif; ?>
 <form method="POST" action="?route=kiem-dinh-qc/save" class="card shadow-sm">
  <div class="card-body">
   <?= Csrf::field() ?>
   <input type="hidden" name="kind" value="<?= $h($kind) ?>">
   <input type="hidden" name="id" value="<?= $h($id) ?>">
   <div class="table-responsive"><table class="table table-sm table-bordered align-middle">
    <thead><tr><th>SKU</th><th>Lô</th><th>Lượng kiểm tra</th><th>Lượng đạt</th><th>Lượng không đạt</th></tr></thead><tbody>
    <?php if($kind==='TRA_VE'): ?>
     <tr>
      <td><input required maxlength="30" class="form-control form-control-sm" name="items[0][maSKU]" placeholder="SKU"></td>
      <td><input required maxlength="30" class="form-control form-control-sm" name="items[0][maLo]" placeholder="Lô trả riêng"></td>
      <td><input required type="number" min="0.001" step="0.001" class="form-control form-control-sm" name="items[0][soLuong]" placeholder="Số lượng"></td>
      <td><input required type="number" min="0" step="0.001" class="form-control form-control-sm" name="items[0][good]" value="0"></td>
      <td><input required type="number" min="0" step="0.001" class="form-control form-control-sm" name="items[0][bad]" value="0"></td>
     </tr>
    <?php else: foreach($lines as $i=>$r): ?>
     <tr><td><?= $h($r['maSKU']) ?></td><td><?= $h($r['maLo']??'CHUA_CO_LO') ?></td><td><?= $h($r['soLuong']) ?></td>
      <td><input required type="number" step="0.001" min="0" class="form-control form-control-sm" name="items[<?= $i ?>][good]" value="<?= $h($r['soLuong']) ?>"></td>
      <td><input required type="number" step="0.001" min="0" class="form-control form-control-sm" name="items[<?= $i ?>][bad]" value="0"></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
    <label class="form-label fw-medium">Kết luận QC</label>
    <select class="form-select mb-2" name="ketQua" required><option value="DAT">ĐẠT</option><option value="KHONG_DAT">KHÔNG ĐẠT</option></select>
    <label class="form-label fw-medium">Ghi chú / lý do</label><textarea class="form-control" name="ghiChu" maxlength="2000" rows="3" placeholder="Mô tả tình trạng lô, hướng xử lý ..."></textarea>
  </div>
  <div class="card-footer d-flex justify-content-end gap-2"><a class="btn btn-light" href="?route=kiem-dinh-qc/index">Quay lại</a>
    <button class="btn btn-primary" type="submit">Lưu kết luận QC</button></div>
 </form>
</div>
