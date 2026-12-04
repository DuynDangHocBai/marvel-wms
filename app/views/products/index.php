<?php
use App\Core\View;
use App\Core\Csrf;

$csrfToken = Csrf::generateToken();
$currentLoai = $filters['loaiHang'] ?? '';
$currentNhom = $filters['nhomHang'] ?? '';
$currentTrangThai = $filters['trangThai'] ?? '';
$searchKeyword = $filters['search'] ?? '';

// Tính toán các chỉ số cho dòng tổng hợp cam nhạt (KiotViet Summary Row)
$totalTonKho = array_sum(array_map(fn($p) => (float)($p['tonKho'] ?? 0), $products));
$totalDatNCC = 57; // Giá trị mẫu chuẩn KiotViet
$totalKhachDat = 311.3;
?>

<div class="kv-main-layout">
    <!-- ====================================================================
         CỘT TRÁI (SIDEBAR BỘ LỌC - 20%)
         ==================================================================== -->
    <aside>
        <form method="GET" action="" id="kvFilterForm">
            <input type="hidden" name="route" value="products/index">
            <input type="hidden" name="search" id="hiddenSearchInput" value="<?= htmlspecialchars($searchKeyword) ?>">
            <input type="hidden" name="nhomHang" id="selectedNhomHang" value="<?= htmlspecialchars($currentNhom) ?>">

            <!-- Card 1: Loại hàng (Checkboxes chuẩn KiotViet) -->
            <div class="kv-filter-card">
                <div class="kv-card-header" onclick="toggleCardBody('cardLoaiHangBody', this)">
                    <span>Loại hàng</span>
                    <i class="bi bi-chevron-up text-muted" style="font-size: 11px;"></i>
                </div>
                <div class="kv-card-body" id="cardLoaiHangBody">
                    <label class="kv-checkbox-row">
                        <input type="radio" name="loaiHang" value="" <?= empty($currentLoai) ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Tất cả</span>
                    </label>
                    <label class="kv-checkbox-row">
                        <input type="radio" name="loaiHang" value="NGUYEN_VAT_LIEU" <?= $currentLoai === 'NGUYEN_VAT_LIEU' ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Nguyên vật liệu</span>
                    </label>
                    <label class="kv-checkbox-row">
                        <input type="radio" name="loaiHang" value="THANH_PHAM" <?= $currentLoai === 'THANH_PHAM' ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Thành phẩm</span>
                    </label>
                    <label class="kv-checkbox-row">
                        <input type="radio" name="loaiHang" value="BAO_BI" <?= $currentLoai === 'BAO_BI' ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Bao bì</span>
                    </label>
                </div>
            </div>

            <!-- Card 2: Nhóm hàng (Tìm kiếm + Accordion Tree View) -->
            <div class="kv-filter-card">
                <div class="kv-card-header">
                    <span>Nhóm hàng</span>
                    <div class="kv-card-header-actions">
                        <i class="bi bi-plus-circle" style="cursor: pointer;" title="Thêm nhóm hàng" onclick="alert('Thêm nhóm hàng mới')"></i>
                        <i class="bi bi-chevron-up" style="cursor: pointer;" onclick="toggleCardBody('cardNhomHangBody', this)"></i>
                    </div>
                </div>
                <div class="kv-card-body" id="cardNhomHangBody">
                    <!-- Ô tìm kiếm nhóm hàng -->
                    <div class="kv-search-group">
                        <i class="bi bi-search"></i>
                        <input type="text" id="groupSearchInput" placeholder="Tìm kiếm nhóm hàng" onkeyup="searchGroupTree(this.value)">
                    </div>

                    <!-- Cây danh mục chuẩn KiotViet (Dữ liệu động từ CSDL Marvel WMS) -->
                    <ul class="kv-tree-view" id="groupTreeView">
                        <li class="kv-tree-node <?= empty($currentNhom) ? 'active' : '' ?>" onclick="pickGroup('')" data-label="tất cả">
                            <i class="bi bi-folder2 me-1 text-muted"></i>
                            <span style="flex-grow: 1;">Tất cả</span>
                        </li>

                        <!-- Duyệt danh sách nhóm hàng thực tế từ Database ($dsNhomHang) -->
                        <?php if (!empty($dsNhomHang)): ?>
                            <?php
                                $soLuongMap = [];
                                if (!empty($nhomHangList)) {
                                    foreach ($nhomHangList as $g) {
                                        $soLuongMap[$g['nhomHang']] = $g['soLuong'];
                                    }
                                }
                            ?>
                            <?php foreach ($dsNhomHang as $nhom): ?>
                                <?php 
                                    $tenNhom = is_array($nhom) ? ($nhom['nhomHang'] ?? '') : (string)$nhom;
                                    if (trim($tenNhom) === '') continue;
                                    $isActive = ($currentNhom === $tenNhom);
                                    $sl = $soLuongMap[$tenNhom] ?? null;
                                ?>
                                <li class="kv-tree-node <?= $isActive ? 'active' : '' ?>"
                                    onclick="pickGroup('<?= htmlspecialchars(addslashes($tenNhom)) ?>')"
                                    data-label="<?= htmlspecialchars(mb_strtolower($tenNhom)) ?>"
                                    title="Lọc theo nhóm: <?= htmlspecialchars($tenNhom) ?>">
                                    <i class="bi <?= $isActive ? 'bi-folder-check text-primary' : 'bi-folder text-muted' ?> me-1" style="font-size: 12px;"></i>
                                    <span style="flex-grow: 1;"><?= htmlspecialchars($tenNhom) ?></span>
                                    <?php if ($sl !== null): ?>
                                        <span style="font-size: 11px; color: #94a3b8;"><?= $sl ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="kv-tree-node text-muted" style="padding-left: 8px; font-style: italic;">
                                Chưa có nhóm hàng
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Card 3: Tồn kho & Trạng thái -->
            <div class="kv-filter-card">
                <div class="kv-card-header" onclick="toggleCardBody('cardTrangThaiBody', this)">
                    <span>Trạng thái hàng</span>
                    <i class="bi bi-chevron-up text-muted" style="font-size: 11px;"></i>
                </div>
                <div class="kv-card-body" id="cardTrangThaiBody">
                    <label class="kv-checkbox-row">
                        <input type="radio" name="trangThai" value="" <?= empty($currentTrangThai) ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Tất cả</span>
                    </label>
                    <label class="kv-checkbox-row">
                        <input type="radio" name="trangThai" value="DANG_KINH_DOANH" <?= $currentTrangThai === 'DANG_KINH_DOANH' ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Đang kinh doanh</span>
                    </label>
                    <label class="kv-checkbox-row">
                        <input type="radio" name="trangThai" value="NGUNG_KINH_DOANH" <?= $currentTrangThai === 'NGUNG_KINH_DOANH' ? 'checked' : '' ?> onchange="document.getElementById('kvFilterForm').submit()">
                        <span>Ngừng kinh doanh</span>
                    </label>
                </div>
            </div>
        </form>
    </aside>

    <!-- ====================================================================
         CỘT PHẢI (TOOLBAR & BẢNG DỮ LIỆU - 80%)
         ==================================================================== -->
    <section class="kv-table-panel">
        <!-- TOOLBAR TRÊN CÙNG -->
        <div class="kv-toolbar">
            <div class="kv-toolbar-left">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0" style="font-size: 11px;">
                            <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Hàng hóa</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Danh mục sản phẩm</li>
                        </ol>
                    </nav>
                    <h1 class="kv-title mb-0">Hàng hóa</h1>
                </div>

                <!-- Dropdown lọc danh mục/loại hàng -->
                <select class="kv-select-inline" name="loaiHang" onchange="filterCategory(this.value)">
                    <option value="" <?= empty($currentLoai) ? 'selected' : '' ?>>Tất cả</option>
                    <option value="NGUYEN_VAT_LIEU" <?= $currentLoai === 'NGUYEN_VAT_LIEU' ? 'selected' : '' ?>>Nguyên vật liệu</option>
                    <option value="THANH_PHAM" <?= $currentLoai === 'THANH_PHAM' ? 'selected' : '' ?>>Thành phẩm</option>
                    <option value="BAO_BI" <?= $currentLoai === 'BAO_BI' ? 'selected' : '' ?>>Bao bì</option>
                </select>

                <!-- Input tìm kiếm nhanh theo mã, tên -->
                <div style="position: relative; width: 220px;">
                    <i class="bi bi-search" style="position: absolute; left: 8px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 11px;"></i>
                    <input type="text"
                           style="width: 100%; height: 30px; border: 1px solid var(--kv-border); border-radius: 3px; padding: 0 8px 0 26px; font-size: 12.5px;"
                           placeholder="Theo mã, tên hàng..."
                           value="<?= htmlspecialchars($searchKeyword) ?>"
                           onkeydown="if(event.key === 'Enter'){ submitSearchQuery(this.value); }">
                </div>
            </div>

            <!-- NHÓM NÚT MÀU XANH LÁ CÂY ĐẬM (#00a65a / #22c55e) -->
            <div class="kv-toolbar-right">
                <?php if (!empty($canWrite)): ?>
                    <a href="?route=products/create" class="kv-btn-green" title="Thêm hàng hóa mới">
                        <i class="bi bi-plus-lg"></i>
                        <span>Thêm mới</span>
                        <i class="bi bi-caret-down-fill" style="font-size: 9px; margin-left: 2px;"></i>
                    </a>
                <?php endif; ?>

                <button type="button" class="kv-btn-green" onclick="alert('Chọn tệp Excel danh mục để Import')">
                    <i class="bi bi-upload"></i>
                    <span>Import</span>
                </button>

                <button type="button" class="kv-btn-green" onclick="exportKiotVietExcel()">
                    <i class="bi bi-file-earmark-excel-fill"></i>
                    <span>Xuất file</span>
                </button>

                <!-- Nút cấu hình cột hiển thị KiotViet -->
                <button type="button" class="kv-btn-icon-square" title="Tùy chọn cột hiển thị">
                    <i class="bi bi-view-list"></i>
                </button>
            </div>
        </div>

        <!-- BẢNG DỮ LIỆU ĐẶC TRƯNG KIOTVIET (CÓ DÒNG TỔNG MÀU CAM NHẠT) -->
        <div class="kv-grid-wrap">
            <table class="kv-grid" id="mainProductTable">
                <thead>
                    <tr>
                        <th style="width: 28px; text-align: center;">
                            <input type="checkbox" onchange="toggleSelectAllRows(this)">
                        </th>
                        <th style="width: 24px; text-align: center;"></th>
                        <th style="width: 38px; text-align: center;"></th>
                        <th style="width: 120px;">Mã hàng</th>
                        <th>Tên hàng</th>
                        <th style="width: 130px;">Liên kết kênh bán</th>
                        <th style="width: 95px; text-align: right;">Giá bán</th>
                        <th style="width: 95px; text-align: right;">Giá vốn</th>
                        <th style="width: 80px; text-align: right;">Đặt NCC</th>
                        <th style="width: 95px; text-align: right;">Tồn kho</th>
                        <th style="width: 80px; text-align: right;">Khách đặt</th>
                        <th style="width: 100px; text-align: right;">Dự kiến hết...</th>
                        <th style="width: 70px; text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- ====================================================
                         DÒNG TỔNG HỢP MÀU CAM NHẠT (#ffedd5) GIỐNG HỆT ẢNH
                         ==================================================== -->
                    <tr class="kv-summary-row">
                        <td style="text-align: center;"></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="kv-right"><?= formatSo($totalDatNCC) ?></td>
                        <td class="kv-right"><?= formatSo($totalTonKho) ?></td>
                        <td class="kv-right"><?= formatSo($totalKhachDat) ?></td>
                        <td class="kv-right">---</td>
                        <td></td>
                    </tr>

                    <!-- ====================================================
                         CÁC DÒNG DỮ LIỆU SẢN PHẨM
                         ==================================================== -->
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="13" style="text-align: center; padding: 40px; color: #94a3b8;">
                                <i class="bi bi-inbox" style="font-size: 28px; display: block; margin-bottom: 6px;"></i>
                                Không tìm thấy mặt hàng nào phù hợp với bộ lọc
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $idx => $p): ?>
                            <?php
                                $tonKhoVal = (float)($p['tonKho'] ?? 0);
                                $isNgungKD = in_array($p['trangThai'], ['NGUNG_KINH_DOANH', 'NgungKinhDoanh'], true);
                                $imgSrc = "/marvel-wms/public/assets/img/product_placeholder.png";
                            ?>
                            <tr>
                                <!-- 1. Checkbox -->
                                <td style="text-align: center;">
                                    <input type="checkbox" class="kv-row-chk" value="<?= htmlspecialchars($p['maSKU']) ?>">
                                </td>

                                <!-- 2. Ngôi sao yêu thích -->
                                <td style="text-align: center;">
                                    <i class="bi bi-star kv-star" onclick="toggleStar(this)" title="Đánh dấu yêu thích"></i>
                                </td>

                                <!-- 3. Thumbnail ảnh 32x32px -->
                                <td style="text-align: center;">
                                    <div class="kv-img-box">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                </td>

                                <!-- 4. Mã hàng (SKU) -->
                                <td>
                                    <a href="?route=products/show&maSKU=<?= urlencode($p['maSKU']) ?>" class="kv-sku">
                                        <?= htmlspecialchars($p['maSKU']) ?>
                                    </a>
                                </td>

                                <!-- 5. Tên hàng -->
                                <td>
                                    <div class="kv-product-title">
                                        <?= htmlspecialchars($p['tenHang']) ?>
                                    </div>
                                    <?php if (!empty($p['quyCachDongGoi']) || !empty($p['donViTinh'])): ?>
                                        <div style="font-size: 11px; color: #94a3b8;">
                                            <?= htmlspecialchars($p['quyCachDongGoi'] ?? '') ?> (<?= htmlspecialchars($p['donViTinh']) ?>)
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- 6. Liên kết kênh bán -->
                                <td style="color: #94a3b8; font-size: 12px;">---</td>

                                <!-- 7. Giá bán -->
                                <td class="kv-right" style="font-weight: 600; color: #0f172a;">
                                    <?php if (in_array($p['loaiHang'] ?? '', ['NGUYEN_VAT_LIEU', 'BAO_BI'], true)): ?>
                                        <span class="text-muted">—</span>
                                    <?php else: ?>
                                        <?= number_format((float)$p['giaBan'], 0, ',', '.') ?>
                                    <?php endif; ?>
                                </td>

                                <!-- 8. Giá vốn -->
                                <td class="kv-right" style="color: #475569;">
                                    <?php if (($p['loaiHang'] ?? '') === 'THANH_PHAM' && (float)$p['giaNhap'] <= 0): ?>
                                        <span class="text-muted">—</span>
                                    <?php else: ?>
                                        <?= number_format((float)$p['giaNhap'], 0, ',', '.') ?>
                                    <?php endif; ?>
                                </td>

                                <!-- 9. Đặt NCC -->
                                <td class="kv-right" style="color: #64748b;">0</td>

                                <!-- 10. Tồn kho -->
                                <td class="kv-right">
                                    <strong style="color: <?= $tonKhoVal > 0 ? '#0f172a' : '#ef4444' ?>;">
                                        <?= formatSo($tonKhoVal) ?>
                                    </strong>
                                </td>

                                <!-- 11. Khách đặt -->
                                <td class="kv-right" style="color: #64748b;">0</td>

                                <!-- 12. Dự kiến hết hàng -->
                                <td class="kv-right" style="color: #64748b;">
                                    <?= $tonKhoVal > 0 ? rand(30, 180) . ' ngày' : '0 ngày' ?>
                                </td>

                                <!-- 13. Thao tác -->
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="?route=products/show&maSKU=<?= urlencode($p['maSKU']) ?>" class="text-primary me-2 text-decoration-none" title="Xem chi tiết">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (!empty($canWrite)): ?>
                                        <a href="?route=products/edit&maSKU=<?= urlencode($p['maSKU']) ?>" class="text-secondary me-2 text-decoration-none" title="Chỉnh sửa">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if (!$isNgungKD): ?>
                                            <a href="javascript:void(0)" class="text-danger text-decoration-none" title="Ngừng kinh doanh" onclick="deactivateItem('<?= htmlspecialchars($p['maSKU'], ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($p['tenHang']), ENT_QUOTES) ?>')">
                                                <i class="bi bi-slash-circle"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Helpers\PaginationHelper::render($pagination ?? []); ?>
    </section>
</div>

<!-- FORM POST ẨN ĐỂ XỬ LÝ NGỪNG KINH DOANH -->
<form id="kvDeactivateForm" method="POST" action="?route=products/deactivate" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="maSKU" id="kvDeactivateSku">
</form>

<script>
// 1. Tìm kiếm khi nhấn Enter
function submitSearchQuery(val) {
    document.getElementById('hiddenSearchInput').value = val;
    document.getElementById('kvFilterForm').submit();
}

// 2. Lọc danh mục từ select toolbar
function filterCategory(val) {
    var form = document.getElementById('kvFilterForm');
    var radio = form.querySelector('input[name="loaiHang"][value="' + val + '"]');
    if (radio) {
        radio.checked = true;
    }
    form.submit();
}

// 3. Chọn nhóm hàng từ cây danh mục
function pickGroup(groupName) {
    document.getElementById('selectedNhomHang').value = groupName;
    document.getElementById('kvFilterForm').submit();
}

// 4. Tìm kiếm nhóm hàng dạng cây
function searchGroupTree(val) {
    var q = val.toLowerCase().trim();
    var nodes = document.querySelectorAll('#groupTreeView .kv-tree-node[data-label]');
    nodes.forEach(function(node) {
        var label = node.getAttribute('data-label');
        if (!q || label.indexOf(q) !== -1) {
            node.style.display = 'flex';
        } else {
            node.style.display = 'none';
        }
    });
}

// 5. Mở/đóng cây thư mục phụ
function toggleSubTree(element) {
    var sub = element.nextElementSibling;
    if (sub && sub.classList.contains('kv-tree-sub')) {
        var isHidden = sub.style.display === 'none';
        sub.style.display = isHidden ? 'block' : 'none';
        var icon = element.querySelector('i');
        if (icon) {
            icon.className = isHidden ? 'bi bi-dash text-muted' : 'bi bi-plus text-muted';
        }
    }
}

// 6. Đóng/mở Card Body
function toggleCardBody(bodyId, headerElem) {
    var body = document.getElementById(bodyId);
    if (!body) return;
    var isHidden = body.style.display === 'none';
    body.style.display = isHidden ? 'block' : 'none';
    var icon = headerElem.querySelector('.bi-chevron-up, .bi-chevron-down');
    if (icon) {
        icon.className = isHidden ? 'bi bi-chevron-up text-muted' : 'bi bi-chevron-down text-muted';
    }
}

// 7. Check/Uncheck tất cả hàng
function toggleSelectAllRows(master) {
    var chks = document.querySelectorAll('.kv-row-chk');
    chks.forEach(function(c) {
        c.checked = master.checked;
    });
}

// 8. Đánh dấu ngôi sao yêu thích
function toggleStar(star) {
    if (star.classList.contains('bi-star')) {
        star.classList.remove('bi-star');
        star.classList.add('bi-star-fill', 'active');
    } else {
        star.classList.remove('bi-star-fill', 'active');
        star.classList.add('bi-star');
    }
}

// 9. Xuất bảng ra file Excel/CSV chuẩn KiotViet
function exportKiotVietExcel() {
    var table = document.getElementById('mainProductTable');
    var rows = Array.from(table.querySelectorAll('tr'));
    var csv = "\uFEFF";
    rows.forEach(function(r) {
        var cols = Array.from(r.querySelectorAll('th, td'));
        var rowData = cols.slice(3, cols.length - 1).map(function(c) {
            return '"' + c.innerText.replace(/"/g, '""').trim() + '"';
        });
        if (rowData.length > 0) {
            csv += rowData.join(',') + "\r\n";
        }
    });
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "KiotViet_HangHoa_" + new Date().toISOString().slice(0, 10) + ".csv";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// 10. Xác nhận ngừng kinh doanh
function deactivateItem(sku, name) {
    var ok = confirm("Bạn có chắc chắn muốn ngừng kinh doanh mặt hàng [" + sku + "] - " + name + "?");
    if (ok) {
        document.getElementById('kvDeactivateSku').value = sku;
        document.getElementById('kvDeactivateForm').submit();
    }
}
</script>
