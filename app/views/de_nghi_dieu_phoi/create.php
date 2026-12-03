<?php
use App\Core\Csrf;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$old=$old??[];
?>
<div class="container-fluid p-4" style="background:#f8f9fa;min-height:75vh">
  <nav class="small mb-2"><a href="?route=de-nghi-dieu-phoi/index">Đề nghị nhập kho / điều phối</a> / Lập đề nghị</nav>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">LKH lập đề nghị nhập kho / điều phối</h4>
    <a class="btn btn-outline-secondary btn-sm" href="?route=de-nghi-dieu-phoi/index">Quay về danh sách</a>
  </div>
  <div class="alert alert-info">Đây là <b>đề nghị</b>, chưa phải lệnh điều phối hay phiếu nhập đã xác nhận. <b>QLK</b> sẽ duyệt và tạo phiếu nhập chờ điều phối. <b>Hàng lỗi trả về</b> bắt buộc QC kiểm tra độc lập trước.</div>
  <form method="post" action="?route=de-nghi-dieu-phoi/create" class="card shadow-sm border-0">
    <?= Csrf::field() ?>
    <div class="card-body row g-3">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Nguồn nhập *</label>
        <select name="loaiNguon" id="sourceType" class="form-select" required>
          <?php foreach (['MUA_NVL'=>'Mua nguyên vật liệu / bao bì','SAN_XUAT'=>'Nhập thành phẩm từ sản xuất','TRA_VE_LOI'=>'Hàng lỗi / hàng bị trả về (bắt buộc QC)'] as $key=>$label): ?>
            <option value="<?= $e($key) ?>" <?= ($old['loaiNguon']??'MUA_NVL')===$key?'selected':'' ?>><?= $e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Mã chứng từ nguồn <span id="sourceRequired" class="text-muted">(bắt buộc nếu trả về)</span></label>
        <input name="maChungTuNguon" id="sourceRef" maxlength="100" class="form-control" value="<?= $e($old['maChungTuNguon']??'') ?>" placeholder="Đơn mua / lệnh SX / số biên bản trả">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Kho dự kiến *</label>
        <select class="form-select" name="maKho" required>
          <option value="">-- Chọn kho đúng loại hàng --</option>
          <?php foreach ($warehouse as $wh): ?>
            <option value="<?= $e($wh['maKho']) ?>" <?= ($old['maKho']??'')===$wh['maKho']?'selected':'' ?>><?= $e($wh['maKho'].' - '.$wh['tenKho']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label fw-semibold">Mặt hàng / SKU *</label>
        <select class="form-select" name="maSKU" id="productSku" required>
          <option value="">-- Chọn mặt hàng --</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $e($p['maSKU']) ?>" data-kind="<?= $e($p['loaiHang']) ?>" <?= ($old['maSKU']??'')===$p['maSKU']?'selected':'' ?>><?= $e($p['maSKU'].' - '.$p['tenHang'].' ('.$p['donViTinh'].')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-7" id="lotExistingBox">
        <label class="form-label fw-semibold">Lô đã đạt QA/QC *</label>
        <select name="maLo" id="existingLot" class="form-select" required>
          <option value="">-- Chọn lô tương ứng SKU --</option>
          <?php foreach ($lots as $lot): ?>
            <?php if ($lot['trangThaiChatLuong']==='DAT'): ?>
              <option value="<?= $e($lot['maLo']) ?>" data-sku="<?= $e($lot['maSKU']) ?>" <?= ($old['maLo']??'')===$lot['maLo']?'selected':'' ?>><?= $e($lot['maLo'].' · HSD '.($lot['ngayHetHan']??'không áp dụng')) ?></option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Chỉ nhận lô đã đạt QC. Nếu cần tạo lô thường mới, sử dụng nghiệp vụ kiểm định trước.</div>
      </div>
      <div class="col-md-4 d-none" id="lotNewBox">
        <label class="form-label fw-semibold">Mã lô trả về MỚI *</label>
        <input name="maLo" id="newLot" disabled maxlength="30" class="form-control" placeholder="Ví dụ: TRA-NVL005-261123">
        <div class="form-text">Bắt buộc dùng mã lô chưa có trong kho, tránh trộn lẫn với hàng cũ.</div>
      </div>
      <div class="col-md-3 d-none" id="expiryBox">
        <label class="form-label fw-semibold">Hạn dùng lô trả (nếu có)</label>
        <input type="date" name="ngayHetHan" id="expiry" disabled class="form-control" value="<?= $e($old['ngayHetHan']??'') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Số lượng *</label>
        <input type="number" min="0.001" max="999999999999.999" step="0.001" name="soLuong" required class="form-control" value="<?= $e($old['soLuong']??'') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Thể tích một đơn vị (m³) *</label>
        <input type="number" min="0.001" step="0.001" name="theTichDonVi" required class="form-control" value="<?= $e($old['theTichDonVi']??'') ?>">
        <div class="form-text">Nhập giá trị thực để gợi ý sức chứa chính xác.</div>
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Ghi chú nghiệp vụ / lý do trả hàng</label>
        <textarea name="ghiChu" class="form-control" rows="3" maxlength="1500"><?= $e($old['ghiChu']??'') ?></textarea>
      </div>
    </div>
    <div class="card-footer bg-white text-end"><button class="btn btn-primary"><i class="bi bi-send me-1"></i> Gửi đề nghị để QC / QLK xử lý</button></div>
  </form>
</div>
<script>
(()=>{
 const type=document.getElementById('sourceType');
 const sku=document.getElementById('productSku');
 const existing=document.getElementById('existingLot');
 const newLot=document.getElementById('newLot');
 const expiry=document.getElementById('expiry');
 const sourceRef=document.getElementById('sourceRef');
 function refresh(){
   const returned=type.value==='TRA_VE_LOI';
   document.getElementById('lotExistingBox').classList.toggle('d-none',returned);
   document.getElementById('lotNewBox').classList.toggle('d-none',!returned);
   document.getElementById('expiryBox').classList.toggle('d-none',!returned);
   existing.disabled=returned; existing.required=!returned;
   newLot.disabled=!returned; newLot.required=returned;
   expiry.disabled=!returned; sourceRef.required=returned;
   let any=false;
   for(const option of existing.options){
     if(!option.value) continue;
     option.hidden=option.dataset.sku!==sku.value;
     option.disabled=option.hidden;
     if(!option.hidden && existing.value===option.value)any=true;
   }
   if(!any)existing.value='';
 }
 type.addEventListener('change',refresh); sku.addEventListener('change',refresh); refresh();
})();
</script>
