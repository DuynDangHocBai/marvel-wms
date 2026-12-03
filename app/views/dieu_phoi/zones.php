<?php
/** @var array $warehouses, $shelfPlans, $slotMap */
/** @var string $maKho */
use App\Core\Csrf;
$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$zoneLabels = [
  'CU_UU_TIEN_XUAT' => 'Ưu tiên xuất FEFO',
  'MOI_DU_TRU' => 'Lô mới / Dự trữ',
  'LINH_HOAT' => 'Linh hoạt',
  'CACH_LY' => 'Cách ly - Không điều phối',
];
$roleLabels = ['XUAT_TRUOC' => 'Kệ ưu tiên lấy hàng', 'DU_TRU' => 'Kệ dự trữ', 'LINH_HOAT' => 'Kệ linh hoạt', 'CACH_LY' => 'Kệ cách ly'];
?>
<div class="p-3" style="background:#f7f9fc;min-height:calc(100vh - 110px)">
  <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-3">
    <div>
      <h4 class="fw-bold mb-1"><i class="bi bi-diagram-3 me-2 text-primary"></i>Quy hoạch chức năng kệ / tầng / ô</h4>
      <p class="text-muted small mb-0">Gán công dụng riêng cho từng kệ và chức năng cho từng ô, dùng làm dữ liệu gợi ý
        vị trí nhập kho.</p>
    </div>
    <a href="?route=dieu-phoi/create" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i> Quay
      lại điều phối</a>
  </div>
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <label for="khoZone" class="form-label fw-semibold">Kho cần cấu hình</label>
      <select id="khoZone" class="form-select"
        onchange="window.location='?route=dieu-phoi/zones&kho_id='+encodeURIComponent(this.value)">
        <?php foreach ($warehouses as $wh): ?>
          <option value="<?= $h($wh['maKho']) ?>" <?= $maKho === $wh['maKho'] ? 'selected' : '' ?>>
            <?= $h($wh['maKho'] . ' – ' . $wh['tenKho'] . ' (' . $wh['loaiKho'] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="alert alert-warning small mt-3 mb-0">
        <strong>Nguyên tắc:</strong> Kệ có thể chỉ định một SKU hoặc nhóm hàng; một ô chỉ được chứa một SKU/lô ở cùng
        thời điểm.
        Khu ưu tiên xuất dùng cho lô có hạn sử dụng gần nhất (FEFO). Hàng hết hạn/chưa đạt QC phải theo quy trình cách
        ly riêng.
        Chức năng tầng 1–2 và tầng cao được tạo theo dữ liệu mẫu; cần đối chiếu tải trọng và thực tế luồng vận hành
        trước khi dùng.
      </div>
    </div>
  </div>

  <h5 class="fw-bold mb-3"><i class="bi bi-bookshelf me-1"></i> 1. Công dụng từng kệ</h5>
  <div class="row g-3 mb-4">
    <?php foreach ($shelfPlans as $shelf): ?>
      <div class="col-12 col-xl-6">
        <form method="POST" action="?route=dieu-phoi/zones" class="card h-100 border-0 shadow-sm">
          <?= Csrf::field() ?>
          <input type="hidden" name="form_action" value="update_shelf">
          <input type="hidden" name="maKho" value="<?= $h($maKho) ?>">
          <input type="hidden" name="maKe" value="<?= $h($shelf['maKe']) ?>">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong class="text-primary"><i class="bi bi-grid me-1"></i> Kệ
              <?= $h($shelf['maKe']) ?>
            </strong>
            <span class="badge bg-secondary">
              <?= (int) $shelf['soO'] ?> ô /
              <?= (int) $shelf['soOHoatDong'] ?> hoạt động
            </span>
          </div>
          <div class="card-body row g-2">
            <div class="col-12"><label class="form-label small mb-1">Tên và công dụng kệ</label>
              <input class="form-control form-control-sm" required maxlength="150" name="tenKe"
                value="<?= $h($shelf['tenKe']) ?>">
            </div>
            <div class="col-sm-6"><label class="form-label small mb-1">Chỉ nhận SKU (để trống nếu theo nhóm)</label>
              <input class="form-control form-control-sm" maxlength="30" name="maSKUUuTien"
                value="<?= $h($shelf['maSKUUuTien']) ?>" placeholder="VD: NVL001">
            </div>
            <div class="col-sm-6"><label class="form-label small mb-1">Vai trò kệ</label>
              <select name="vaiTroKe" class="form-select form-select-sm">
                <?php foreach ($roleLabels as $code => $label): ?>
                  <option value="<?= $h($code) ?>" <?= $shelf['vaiTroKe'] === $code ? 'selected' : '' ?>>
                    <?= $h($label) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12"><label class="form-label small mb-1">Nhóm hàng được phép (nhiều nhóm cách nhau bằng dấu
                |)</label>
              <input class="form-control form-control-sm" maxlength="255" name="nhomHangUuTien"
                value="<?= $h($shelf['nhomHangUuTien']) ?>" placeholder="VD: Bột các loại|Chất tạo ngọt">
            </div>
            <div class="col-12"><label class="form-label small mb-1">Mô tả / chỉ dẫn nhân viên kho</label>
              <input class="form-control form-control-sm" maxlength="255" name="moTa" value="<?= $h($shelf['moTa']) ?>">
            </div>
            <div class="col-sm-6"><label class="form-label small mb-1">Trạng thái kệ</label>
              <select name="trangThai" class="form-select form-select-sm">
                <option value="HOAT_DONG" <?= $shelf['trangThai'] === 'HOAT_DONG' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="KHOA" <?= $shelf['trangThai'] === 'KHOA' ? 'selected' : '' ?>>Khóa toàn kệ</option>
              </select>
            </div>
            <div class="col-sm-6 d-flex align-items-end"><button class="btn btn-primary btn-sm w-100" type="submit"><i
                  class="bi bi-save me-1"></i>Lưu công dụng kệ</button></div>
          </div>
        </form>
      </div>
    <?php endforeach; ?>
  </div>

  <h5 class="fw-bold mb-3"><i class="bi bi-grid-3x3-gap me-1"></i> 2. Công dụng từng tầng và ô</h5>
  <div class="card shadow-sm border-0">
    <div class="table-responsive">
      <table class="table table-hover table-bordered align-middle mb-0" style="font-size:13px">
        <thead class="table-light">
          <tr>
            <th>Vị trí / Kệ</th>
            <th>Tầng / Ô</th>
            <th>Hàng đang lưu</th>
            <th>Vai trò ô</th>
            <th>SKU riêng cho ô</th>
            <th>Hướng dẫn / tình trạng</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($slotMap as $bin):
            $id = 'update-bin-' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $bin['maViTri']); ?>
            <tr>
              <td><strong>
                  <?= $h($bin['maViTri']) ?>
                </strong>
                <div class="text-muted">
                  <?= $h($bin['maKe']) ?> –
                  <?= $h($bin['tenKe'] ?? 'Chưa định nghĩa kệ') ?>
                </div>
                <form id="<?= $h($id) ?>" method="POST" action="?route=dieu-phoi/zones">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="form_action" value="update_bin">
                  <input type="hidden" name="maKho" value="<?= $h($maKho) ?>">
                  <input type="hidden" name="maViTri" value="<?= $h($bin['maViTri']) ?>">
                </form>
              </td>
              <td>Tầng <b>
                  <?= $h($bin['tang'] ?: '-') ?>
                </b> / Ô <b>
                  <?= $h($bin['oChua'] ?: '-') ?>
                </b></td>
              <td>
                <?= $h($bin['skusTon'] ?: 'Trống') ?>
                <div class="text-muted small">
                  <?= $h($bin['losTon'] ?: 'Chưa có lô') ?>
                </div>
              </td>
              <td><select form="<?= $h($id) ?>" name="khuVucFEFO" class="form-select form-select-sm"
                  style="min-width:165px">
                  <?php foreach ($zoneLabels as $code => $label): ?>
                    <option value="<?= $h($code) ?>" <?= $bin['khuVucFEFO'] === $code ? 'selected' : '' ?>>
                      <?= $h($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select></td>
              <td><input form="<?= $h($id) ?>" name="maSKUUuTien" maxlength="30" class="form-control form-control-sm"
                  style="min-width:95px" value="<?= $h($bin['maSKUUuTien']) ?>" placeholder="Theo kệ"></td>
              <td><input form="<?= $h($id) ?>" name="ghiChuViTri" maxlength="255" class="form-control form-control-sm"
                  style="min-width:230px" value="<?= $h($bin['ghiChuViTri']) ?>">
                <span class="badge <?= $bin['trangThai'] === 'HOAT_DONG' ? 'bg-success' : 'bg-danger' ?> mt-1">
                  <?= $h($bin['trangThai']) ?>
                </span>
              </td>
              <td><button form="<?= $h($id) ?>" type="submit" class="btn btn-outline-primary btn-sm">Lưu ô</button></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$slotMap): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Kho chưa có vị trí được cấu hình.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>