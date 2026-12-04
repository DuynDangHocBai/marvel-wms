<?php
/**
 * View: Quản lý vị trí lưu kho (Actor: QLK)
 * @var array $warehouses
 * @var array $filters
 * @var array $locations
 * @var array $pagination
 * @var string $viewMode
 * @var string $mapKho
 * @var array $mapLocations
 * @var array $locationMeta
 * @var string $formMode
 * @var array $oldFormData
 * @var string $formModalError
 */

use App\Core\Csrf;

$h = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$warehouses = $warehouses ?? [];
$filters = $filters ?? ['maKho' => '', 'khuVuc' => '', 'trangThai' => '', 'keyword' => ''];
$locations = $locations ?? [];
$pagination = $pagination ?? ['items' => $locations, 'total' => count($locations), 'page' => 1, 'perPage' => 15, 'totalPages' => 1, 'from' => count($locations) > 0 ? 1 : 0, 'to' => count($locations)];
$viewMode = $viewMode ?? 'list';
$mapKho = $mapKho ?? '';
$mapLocations = $mapLocations ?? [];
$warehouseOverview = $warehouseOverview ?? [];
$locationMeta = $locationMeta ?? ['daysByKho' => [], 'shelvesByKhoDay' => [], 'maxTang' => 5, 'loaiHangOptions' => []];
$formMode = $formMode ?? '';
$oldFormData = $oldFormData ?? [];
$formModalError = $formModalError ?? '';

$loaiHangLabels = $locationMeta['loaiHangOptions'] ?: [
    'NGUYEN_VAT_LIEU' => 'Nguyên vật liệu khô',
    'NGUYEN_VAT_LIEU_LANH' => 'Nguyên vật liệu lạnh',
    'HUONG_LIEU_PHU_GIA' => 'Hương liệu & Phụ gia',
    'BAO_BI' => 'Bao bì & Đóng gói',
    'THANH_PHAM' => 'Thành phẩm bánh kẹo',
    'CHO_KIEM_DINH' => 'Hàng chờ kiểm định QC',
    'CACH_LY' => 'Hàng cách ly / Lỗi',
];

$statusMap = [
    'CON_TRONG' => ['label' => 'Còn trống', 'badge' => 'bg-success', 'cellBg' => '#e8f7ee', 'cellBorder' => '#28a745', 'cellText' => '#146c43'],
    'DANG_SU_DUNG' => ['label' => 'Đang sử dụng', 'badge' => 'bg-primary', 'cellBg' => '#e7f1ff', 'cellBorder' => '#0d6efd', 'cellText' => '#084298'],
    'DAY' => ['label' => 'Đầy', 'badge' => 'bg-warning text-dark', 'cellBg' => '#fff3cd', 'cellBorder' => '#ffc107', 'cellText' => '#664d03'],
    'BAO_TRI' => ['label' => 'Đang bảo trì', 'badge' => 'bg-secondary', 'cellBg' => '#f8d7da', 'cellBorder' => '#dc3545', 'cellText' => '#842029'],
];

$buildUrl = static function (array $overrides = []) use ($filters, $pagination, $viewMode): string {
    $params = [
        'route' => 'dieu-phoi/zones',
        'kho_id' => $filters['maKho'] ?? '',
        'khuVuc' => $filters['khuVuc'] ?? '',
        'trangThai' => $filters['trangThai'] ?? '',
        'keyword' => $filters['keyword'] ?? '',
        'per_page' => (string) ($pagination['perPage'] ?? 15),
        'page' => (string) ($pagination['page'] ?? 1),
        'view_mode' => $viewMode,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    return '?' . http_build_query(array_filter($params, static fn($v) => $v !== '' && $v !== null));
};

// Tổ chức dữ liệu Sơ đồ trực quan: Dãy -> Kệ -> Tầng -> Ô
$mapGrouped = [];
foreach ($mapLocations as $ml) {
    $day = (string) ($ml['khuVucDay'] ?? '—');
    $ke = (string) ($ml['maKe'] ?? '—');
    $tang = (int) ($ml['tang'] ?? 0);
    $mapGrouped[$day][$ke][$tang][] = $ml;
}
?>

<style>
    .vt-bin-cell {
        min-width: 112px;
        border-radius: 6px;
        padding: 6px 8px;
        cursor: pointer;
        transition: transform 0.12s, box-shadow 0.12s;
        text-align: left;
    }

    .vt-bin-cell:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
    }
</style>

<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <!-- 1. HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="?route=dashboard/index" class="text-decoration-none">Kho vận</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Quản lý vị trí lưu kho</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">Quản lý vị trí lưu kho</h4>
            <small class="text-muted">Theo dõi phân cấp Kho → Dãy → Kệ → Tầng → Ô, sức chứa và trạng thái sử dụng</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <div class="btn-group btn-group-sm" role="group" aria-label="Chế độ xem">
                <a href="<?= $h($buildUrl(['view_mode' => 'overview', 'kho_id' => ''])) ?>"
                    class="btn <?= $viewMode === 'overview' ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <i class="bi bi-diagram-2 me-1"></i> 1. Tổng quan toàn bộ kho
                </a>
                <a href="<?= $h($buildUrl(['view_mode' => 'map', 'kho_id' => $mapKho])) ?>"
                    class="btn <?= $viewMode === 'map' ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <i class="bi bi-grid-3x3-gap me-1"></i> 2. Sơ đồ chi tiết từng ô
                </a>
                <a href="<?= $h($buildUrl(['view_mode' => 'list', 'page' => 1])) ?>"
                    class="btn <?= $viewMode === 'list' ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <i class="bi bi-table me-1"></i> 3. Danh sách bảng
                </a>
            </div>

            <button type="button" class="btn btn-success btn-sm" onclick="openAddLocationModal()">
                <i class="bi bi-plus-lg me-1"></i> + Thêm vị trí mới
            </button>
        </div>
    </div>

    <!-- 2. BỘ LỌC TRA CỨU -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white py-2 px-3 border-bottom">
            <strong class="text-dark" style="font-size: 13px;"><i class="bi bi-funnel text-primary me-1"></i> Điều kiện tra cứu</strong>
        </div>
        <div class="card-body py-2 px-3">
            <form method="GET" action="" class="row g-2 align-items-end">
                <input type="hidden" name="route" value="dieu-phoi/zones">
                <input type="hidden" name="view_mode" value="<?= $h($viewMode) ?>">
                <input type="hidden" name="per_page" value="<?= (int) ($pagination['perPage'] ?? 15) ?>">

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Kho</label>
                    <select name="kho_id" class="form-select form-select-sm">
                        <option value="">-- Tất cả kho --</option>
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $h($wh['maKho']) ?>" <?= ($filters['maKho'] ?? '') === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= $h($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Mã khu vực (Dãy)</label>
                    <input type="text" name="khuVuc" class="form-control form-control-sm" placeholder="VD: A, B, K1..." value="<?= $h($filters['khuVuc'] ?? '') ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Trạng thái</label>
                    <select name="trangThai" class="form-select form-select-sm">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="CON_TRONG" <?= ($filters['trangThai'] ?? '') === 'CON_TRONG' ? 'selected' : '' ?>>Còn trống</option>
                        <option value="DANG_SU_DUNG" <?= ($filters['trangThai'] ?? '') === 'DANG_SU_DUNG' ? 'selected' : '' ?>>Đang sử dụng</option>
                        <option value="DAY" <?= ($filters['trangThai'] ?? '') === 'DAY' ? 'selected' : '' ?>>Đầy</option>
                        <option value="BAO_TRI" <?= ($filters['trangThai'] ?? '') === 'BAO_TRI' ? 'selected' : '' ?>>Đang bảo trì</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 11.5px; margin-bottom: 2px;">Từ khóa tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã vị trí, mã kệ, ô chứa..." value="<?= $h($filters['keyword'] ?? '') ?>">
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-search"></i> Lọc</button>
                    <a href="?route=dieu-phoi/zones&view_mode=<?= $h($viewMode) ?>" class="btn btn-secondary btn-sm" title="Đặt lại"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($viewMode === 'overview'): ?>
        <!-- 3A. SƠ ĐỒ TỔNG QUAN HỆ THỐNG 11 KHO (KHO -> DÃY -> KỆ (SL Ô)) -->
        <?php
        $overviewGroups = [
            'NVL' => ['title' => 'Kho Nguyên vật liệu & Bao bì', 'badge' => 'bg-primary', 'items' => []],
            'TP' => ['title' => 'Kho Thành phẩm', 'badge' => 'bg-success', 'items' => []],
            'LOI' => ['title' => 'Kho Hàng lỗi / Cách ly', 'badge' => 'bg-danger', 'items' => []],
        ];
        foreach ($warehouseOverview as $whNode) {
            $gKey = $whNode['group'] ?? 'NVL';
            $overviewGroups[$gKey]['items'][] = $whNode;
        }
        ?>
        <?php foreach ($overviewGroups as $grp): ?>
            <div class="mb-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge <?= $grp['badge'] ?> px-2 py-1"><?= count($grp['items']) ?> kho</span>
                    <h6 class="mb-0 fw-bold text-dark"><?= $h($grp['title']) ?></h6>
                </div>
                <div class="row g-3">
                    <?php foreach ($grp['items'] as $whNode): ?>
                        <?php
                        $maKhoNode = $whNode['maKho'];
                        $totalBins = (int) ($whNode['totalBins'] ?? 0);
                        $inUseBins = (int) ($whNode['usedBins'] ?? 0) + (int) ($whNode['fullBins'] ?? 0);
                        $pctUse = $totalBins > 0 ? round(($inUseBins / $totalBins) * 100, 1) : 0;
                        ?>
                        <div class="col-12 col-xl-6">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <a href="?route=dieu-phoi/zones&view_mode=map&kho_id=<?= urlencode($maKhoNode) ?>"
                                        class="fw-bold text-primary text-decoration-none">
                                        <i class="bi bi-building me-1"></i>
                                        <?= $h($maKhoNode . ' - ' . $whNode['tenKho']) ?>
                                    </a>
                                    <div class="d-flex gap-1 small flex-wrap">
                                        <span class="badge bg-light text-dark border"><?= (int) $whNode['totalDays'] ?> dãy</span>
                                        <span class="badge bg-light text-dark border"><?= (int) $whNode['totalShelves'] ?> kệ</span>
                                        <span class="badge bg-light text-dark border"><?= (int) ($whNode['totalFloors'] ?? 0) ?> tầng</span>
                                        <span class="badge bg-light text-dark border"><?= $totalBins ?> ô</span>
                                        <span class="badge <?= $inUseBins > 0 ? 'bg-primary' : 'bg-success' ?>"><?= $inUseBins ?>/<?= $totalBins ?> đang dùng (<?= $pctUse ?>%)</span>
                                    </div>
                                </div>
                                <div class="card-body p-3">
                                    <?php if (empty($whNode['days'])): ?>
                                        <div class="small text-muted">Chưa có vị trí lưu kho nào trong kho này.</div>
                                    <?php else: ?>
                                        <?php foreach ($whNode['days'] as $dayNode): ?>
                                            <div class="border rounded p-2 mb-2 bg-light bg-opacity-50">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <a href="?route=dieu-phoi/zones&view_mode=map&kho_id=<?= urlencode($maKhoNode) ?>&khuVuc=<?= urlencode($dayNode['maDay']) ?>"
                                                        class="fw-semibold text-dark text-decoration-none small">
                                                        <i class="bi bi-signpost-split text-primary me-1"></i>
                                                        Dãy <?= $h($dayNode['maDay']) ?>
                                                    </a>
                                                    <span class="small text-muted">
                                                        <?= (int) $dayNode['totalShelves'] ?> kệ · <?= (int) ($dayNode['totalFloors'] ?? 0) ?> tầng · <?= (int) $dayNode['totalBins'] ?> ô
                                                    </span>
                                                </div>
                                                <div class="d-flex flex-column gap-2">
                                                    <?php foreach ($dayNode['shelves'] as $shNode): ?>
                                                        <?php
                                                        $shUsed = (int) $shNode['usedBins'] + (int) $shNode['fullBins'];
                                                        $shEmpty = (int) $shNode['emptyBins'];
                                                        $shMaint = (int) $shNode['maintBins'];
                                                        ?>
                                                        <div class="bg-white border rounded p-2">
                                                            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                                                                <a href="?route=dieu-phoi/zones&view_mode=map&kho_id=<?= urlencode($maKhoNode) ?>&khuVuc=<?= urlencode($dayNode['maDay']) ?>&keyword=<?= urlencode($shNode['maKe']) ?>"
                                                                    class="fw-semibold text-primary text-decoration-none" style="font-size: 12px;">
                                                                    <i class="bi bi-bookshelf me-1"></i>Kệ <?= $h($shNode['maKe']) ?>
                                                                </a>
                                                                <span class="text-muted" style="font-size: 11px;">
                                                                    <?= (int) ($shNode['totalFloors'] ?? 0) ?> tầng · <strong><?= (int) $shNode['totalBins'] ?></strong> ô
                                                                    (<?= $shEmpty ?> trống / <?= $shUsed ?> dùng<?= $shMaint > 0 ? ' / ' . $shMaint . ' bảo trì' : '' ?>)
                                                                </span>
                                                            </div>
                                                            <div class="d-flex flex-wrap gap-1">
                                                                <?php foreach (($shNode['floors'] ?? []) as $flNode): ?>
                                                                    <?php
                                                                    $flUsed = (int) $flNode['usedBins'] + (int) $flNode['fullBins'];
                                                                    $flEmpty = (int) $flNode['emptyBins'];
                                                                    $flMaint = (int) $flNode['maintBins'];
                                                                    $flKeyword = $shNode['maKe'] . '_T' . (int) $flNode['tang'];
                                                                    ?>
                                                                    <a href="?route=dieu-phoi/zones&view_mode=map&kho_id=<?= urlencode($maKhoNode) ?>&khuVuc=<?= urlencode($dayNode['maDay']) ?>&keyword=<?= urlencode($shNode['maKe']) ?>&tang=<?= (int) $flNode['tang'] ?>"
                                                                        class="badge bg-light text-dark border text-decoration-none fw-normal py-1 px-2"
                                                                        style="font-size: 11px;">
                                                                        <strong>Tầng <?= (int) $flNode['tang'] ?>:</strong>
                                                                        <?= (int) $flNode['totalBins'] ?> ô
                                                                        <span class="text-muted">(<?= $flEmpty ?> trống / <?= $flUsed ?> dùng<?= $flMaint > 0 ? ' / ' . $flMaint . ' bảo trì' : '' ?>)</span>
                                                                    </a>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

    <?php elseif ($viewMode === 'map'): ?>
        <!-- 3A. SƠ ĐỒ TRỰC QUAN KHO - DÃY - KỆ - TẦNG - Ô -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <strong class="text-dark" style="font-size: 13.5px;">
                        <i class="bi bi-diagram-3 text-primary me-1"></i> Sơ đồ vị trí kho:
                    </strong>
                    <select class="form-select form-select-sm" style="width: auto;"
                        onchange="window.location='<?= $h($buildUrl(['view_mode' => 'map', 'page' => 1, 'kho_id' => ''])) ?>&kho_id=' + encodeURIComponent(this.value)">
                        <?php foreach ($warehouses as $wh): ?>
                            <option value="<?= $h($wh['maKho']) ?>" <?= $mapKho === $wh['maKho'] ? 'selected' : '' ?>>
                                <?= $h($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="d-flex flex-wrap gap-2 small">
                    <?php foreach ($statusMap as $st): ?>
                        <span class="px-2 py-1 rounded border" style="background: <?= $st['cellBg'] ?>; border-color: <?= $st['cellBorder'] ?> !important; color: <?= $st['cellText'] ?>; font-size: 11.5px;">
                            <?= $h($st['label']) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card-body p-3">
                <?php if (empty($mapGrouped)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary"></i>
                        Chưa có vị trí lưu kho nào khớp bộ lọc trong kho này.
                    </div>
                <?php else: ?>
                    <?php foreach ($mapGrouped as $dayName => $shelves): ?>
                        <div class="border rounded p-3 mb-3 bg-light bg-opacity-50">
                            <div class="fw-bold text-primary mb-2" style="font-size: 13px;">
                                <i class="bi bi-signpost-split me-1"></i> Khu vực / Dãy: <?= $h($dayName) ?>
                            </div>
                            <div class="row g-3">
                                <?php foreach ($shelves as $keName => $floors): ?>
                                    <div class="col-12">
                                        <div class="card border shadow-none">
                                            <div class="card-header bg-white py-1 px-3 small fw-bold text-dark">
                                                <i class="bi bi-bookshelf me-1 text-secondary"></i> Kệ <?= $h($keName) ?>
                                            </div>
                                            <div class="card-body p-2">
                                                <?php ksort($floors); ?>
                                                <?php foreach ($floors as $tangNum => $bins): ?>
                                                    <div class="d-flex align-items-stretch gap-2 mb-2">
                                                        <div class="bg-light border rounded px-2 py-1 d-flex align-items-center justify-content-center fw-semibold text-muted small" style="min-width: 72px;">
                                                            Tầng <?= (int) $tangNum ?>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-2 flex-grow-1">
                                                            <?php foreach ($bins as $bin): ?>
                                                                <?php
                                                                $stCode = $bin['trangThaiHienThi'] ?? 'CON_TRONG';
                                                                $stInfo = $statusMap[$stCode] ?? $statusMap['CON_TRONG'];
                                                                $maxCap = (float) ($bin['sucChuaToiDa'] ?? 0);
                                                                $tonVal = (float) ($bin['tonHienTai'] ?? 0);
                                                                $dvtBin = (string) ($bin['donViTinh'] ?? 'kg');
                                                                $pct = $maxCap > 0 ? min(100, round(($tonVal / $maxCap) * 100, 1)) : 0;
                                                                $loaiLabel = $loaiHangLabels[$bin['loaiHangLuuTru'] ?? ''] ?? ($bin['loaiHangLuuTru'] ?? '—');
                                                                $payload = [
                                                                    'maViTri' => $bin['maViTri'] ?? '',
                                                                    'maKho' => $bin['maKho'] ?? '',
                                                                    'tenKho' => $bin['tenKho'] ?? '',
                                                                    'maDay' => ($bin['khuVucDay'] ?? '') === '—' ? '' : ($bin['khuVucDay'] ?? ''),
                                                                    'maKe' => $bin['maKe'] ?? '',
                                                                    'tang' => (string) ($bin['tang'] ?? ''),
                                                                    'oChua' => $bin['oChua'] ?? '',
                                                                    'loaiHangLuuTru' => $bin['loaiHangLuuTru'] ?? 'NGUYEN_VAT_LIEU',
                                                                    'donViTinh' => $dvtBin,
                                                                    'loaiLabel' => $loaiLabel,
                                                                    'sucChuaToiDa' => formatInputNumber($maxCap, 'cái'),
                                                                    'sucChuaFmt' => formatSoLuong($maxCap, $dvtBin) . ' ' . $dvtBin,
                                                                    'tonFmt' => formatSoLuong($tonVal, $dvtBin) . ' ' . $dvtBin,
                                                                    'pct' => $pct,
                                                                    'trangThaiHienThi' => $stCode,
                                                                    'trangThaiLabel' => $stInfo['label'],
                                                                    'loHangs' => $bin['loHangs'] ?? '',
                                                                ];
                                                                $tooltip = ($bin['maViTri'] ?? '') . ' | ' . $loaiLabel . ' | Tồn: ' . formatSoLuong($tonVal, $dvtBin) . ' / ' . formatSoLuong($maxCap, $dvtBin) . ' ' . $dvtBin . (!empty($bin['loHangs']) ? ' | Lô: ' . $bin['loHangs'] : '');
                                                                ?>
                                                                <button type="button"
                                                                    class="vt-bin-cell border"
                                                                    style="background: <?= $stInfo['cellBg'] ?>; border-color: <?= $stInfo['cellBorder'] ?> !important; color: <?= $stInfo['cellText'] ?>;"
                                                                    title="<?= $h($tooltip) ?>"
                                                                    onclick='openBinQuickModal(<?= json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                                    <div class="fw-bold" style="font-size: 12px;"><?= $h($bin['oChua'] ?? $bin['maViTri']) ?></div>
                                                                    <div style="font-size: 10.5px; opacity: 0.9;"><?= $h($bin['maViTri']) ?></div>
                                                                    <div class="mt-1" style="font-size: 11px;">
                                                                        <?php if ($stCode === 'BAO_TRI'): ?>
                                                                            <span>Bảo trì</span>
                                                                        <?php elseif ($stCode === 'CON_TRONG'): ?>
                                                                            <span>Trống (<?= formatSoLuong($maxCap, $dvtBin) ?> <?= $h($dvtBin) ?>)</span>
                                                                        <?php else: ?>
                                                                            <span><?= $pct ?>% · Tồn <?= formatSoLuong($tonVal, $dvtBin) ?> <?= $h($dvtBin) ?></span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </button>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <!-- 3B. DANH SÁCH BẢNG PHÂN TRANG -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <strong class="text-dark" style="font-size: 13.5px;"><i class="bi bi-table text-primary me-1"></i> Danh sách vị trí lưu kho</strong>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-2" style="font-size: 11px;"><?= (int) $pagination['total'] ?> vị trí</span>
                </div>
                <div class="d-flex align-items-center gap-2 small">
                    <span class="text-muted">Số dòng/trang:</span>
                    <select class="form-select form-select-sm" style="width: auto;"
                        onchange="window.location='<?= $h($buildUrl(['page' => 1, 'per_page' => ''])) ?>&per_page=' + this.value">
                        <?php foreach ([15, 30, 50] as $pp): ?>
                            <option value="<?= $pp ?>" <?= (int) $pagination['perPage'] === $pp ? 'selected' : '' ?>><?= $pp ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 12.5px;">
                        <thead class="table-light fw-bold text-secondary">
                            <tr>
                                <th style="width: 145px;">Mã vị trí</th>
                                <th style="min-width: 150px;">Kho</th>
                                <th style="min-width: 190px;">Khu vực (Dãy) – Kệ – Tầng – Ô</th>
                                <th style="width: 155px;">Loại hàng quy định</th>
                                <th class="text-end" style="width: 120px;">Sức chứa tối đa</th>
                                <th style="width: 165px;">Tồn hiện tại / Lấp đầy</th>
                                <th class="text-center" style="width: 120px;">Trạng thái</th>
                                <th class="text-center" style="width: 175px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($locations)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary"></i>
                                        Không tìm thấy vị trí lưu kho nào phù hợp.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($locations as $loc): ?>
                                    <?php
                                    $maVT = $loc['maViTri'] ?? '';
                                    $maxCap = (float) ($loc['sucChuaToiDa'] ?? 0);
                                    $tonHienTai = (float) ($loc['tonHienTai'] ?? 0);
                                    $dvtLoc = (string) ($loc['donViTinh'] ?? 'kg');
                                    $pct = $maxCap > 0 ? min(100, round(($tonHienTai / $maxCap) * 100, 1)) : 0;
                                    $stCode = $loc['trangThaiHienThi'] ?? 'CON_TRONG';
                                    $stInfo = $statusMap[$stCode] ?? ['label' => $stCode, 'badge' => 'bg-secondary'];
                                    $loaiLabel = $loaiHangLabels[$loc['loaiHangLuuTru'] ?? ''] ?? ($loc['loaiHangLuuTru'] ?? '—');
                                    $dayVal = $loc['khuVucDay'] ?? '—';
                                    ?>
                                    <tr>
                                        <td><code class="fw-bold text-primary"><?= $h($maVT) ?></code></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= $h($loc['tenKho'] ?? '') ?></div>
                                            <small class="text-muted"><?= $h($loc['maKho'] ?? '') ?></small>
                                        </td>
                                        <td>
                                            Dãy: <strong><?= $h($dayVal) ?></strong> ·
                                            Kệ: <strong><?= $h($loc['maKe'] ?? '—') ?></strong> ·
                                            Tầng: <strong><?= $h($loc['tang'] ?? '—') ?></strong> ·
                                            Ô: <strong><?= $h($loc['oChua'] ?? '—') ?></strong>
                                        </td>
                                        <td><?= $h($loaiLabel) ?></td>
                                        <td class="text-end fw-semibold"><?= formatSoLuong($maxCap, $dvtLoc) ?> <span class="text-muted fw-normal"><?= $h($dvtLoc) ?></span></td>
                                        <td>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span>Tồn: <strong><?= formatSoLuong($tonHienTai, $dvtLoc) ?> <?= $h($dvtLoc) ?></strong></span>
                                                <span class="text-muted"><?= $pct ?>%</span>
                                            </div>
                                            <div class="progress" style="height: 5px;">
                                                <div class="progress-bar <?= $pct >= 90 ? 'bg-danger' : ($pct > 0 ? 'bg-primary' : 'bg-success') ?>" style="width: <?= $pct ?>%;"></div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $stInfo['badge'] ?>"><?= $h($stInfo['label']) ?></span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button"
                                                class="btn btn-outline-primary btn-sm py-0 px-2 me-1"
                                                style="font-size: 11.5px;"
                                                onclick='openEditLocationModal(<?= json_encode([
                                                    "maViTri" => $maVT,
                                                    "maKho" => $loc["maKho"] ?? "",
                                                    "maDay" => $dayVal === "—" ? "" : $dayVal,
                                                    "maKe" => $loc["maKe"] ?? "",
                                                    "tang" => (string) ($loc["tang"] ?? ""),
                                                    "oChua" => $loc["oChua"] ?? "",
                                                    "sucChuaToiDa" => formatInputNumber($maxCap, "cái"),
                                                    "loaiHangLuuTru" => $loc["loaiHangLuuTru"] ?? "NGUYEN_VAT_LIEU",
                                                    "donViTinh" => $dvtLoc,
                                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <i class="bi bi-pencil"></i> Chỉnh sửa
                                            </button>

                                            <?php if ($stCode === 'BAO_TRI'): ?>
                                                <form method="POST" action="?route=dieu-phoi/zones" class="d-inline" onsubmit="return confirm('Mở khóa vị trí lưu kho này?');">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="form_action" value="unlock_location">
                                                    <input type="hidden" name="filter_kho_id" value="<?= $h($filters['maKho'] ?? '') ?>">
                                                    <input type="hidden" name="maViTri" value="<?= $h($maVT) ?>">
                                                    <button type="submit" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size: 11.5px;">
                                                        <i class="bi bi-unlock"></i> Mở khóa
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" action="?route=dieu-phoi/zones" class="d-inline" onsubmit="return confirm('Xác nhận chuyển vị trí <?= $h($maVT) ?> sang trạng thái Đang bảo trì?');">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="form_action" value="lock_location">
                                                    <input type="hidden" name="filter_kho_id" value="<?= $h($filters['maKho'] ?? '') ?>">
                                                    <input type="hidden" name="maViTri" value="<?= $h($maVT) ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11.5px;">
                                                        <i class="bi bi-lock"></i> Khóa vị trí
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ((int) $pagination['total'] > 0): ?>
                <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted">
                        Hiển thị từ <strong><?= (int) $pagination['from'] ?></strong> đến <strong><?= (int) $pagination['to'] ?></strong>
                        trên tổng số <strong><?= (int) $pagination['total'] ?></strong> vị trí
                    </div>

                    <?php if ((int) $pagination['totalPages'] > 1): ?>
                        <?php
                        $curPage = (int) $pagination['page'];
                        $totalPages = (int) $pagination['totalPages'];
                        $startPage = max(1, $curPage - 2);
                        $endPage = min($totalPages, $curPage + 2);
                        ?>
                        <nav aria-label="Phân trang vị trí lưu kho">
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item <?= $curPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $h($buildUrl(['page' => max(1, $curPage - 1)])) ?>">&laquo;</a>
                                </li>
                                <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                                    <li class="page-item <?= $p === $curPage ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= $h($buildUrl(['page' => $p])) ?>"><?= $p ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $curPage >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $h($buildUrl(['page' => min($totalPages, $curPage + 1)])) ?>">&raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL CHI TIẾT NHANH Ô TRÊN SƠ ĐỒ -->
<div id="binQuickModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 1045; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 480px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary"><i class="bi bi-geo-alt me-1"></i> Chi tiết vị trí: <code id="qbMaVT"></code></span>
            <button type="button" class="btn-close" onclick="document.getElementById('binQuickModal').style.display='none'"></button>
        </div>
        <div class="card-body p-3 small">
            <div class="mb-2"><span class="text-muted">Kho:</span> <strong id="qbKho"></strong></div>
            <div class="mb-2"><span class="text-muted">Vị trí:</span> <strong id="qbViTri"></strong></div>
            <div class="mb-2"><span class="text-muted">Loại hàng quy định:</span> <strong id="qbLoaiHang"></strong></div>
            <div class="mb-2"><span class="text-muted">Tồn / Sức chứa tối đa:</span> <strong id="qbSucChua"></strong></div>
            <div class="mb-2"><span class="text-muted">Trạng thái:</span> <strong id="qbTrangThai"></strong></div>
            <div class="mb-0"><span class="text-muted">Lô hàng đang chứa:</span> <strong id="qbLoHangs"></strong></div>
        </div>
        <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('binQuickModal').style.display='none'">Đóng</button>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" id="qbEditBtn">
                    <i class="bi bi-pencil me-1"></i> Chỉnh sửa
                </button>
                <form method="POST" action="?route=dieu-phoi/zones" id="qbLockForm" class="d-inline">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="form_action" id="qbLockAction" value="lock_location">
                    <input type="hidden" name="filter_kho_id" value="<?= $h($filters['maKho'] ?? '') ?>">
                    <input type="hidden" name="maViTri" id="qbLockMaVT" value="">
                    <button type="submit" class="btn btn-sm" id="qbLockBtn"></button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL THÊM / CHỈNH SỬA VỊ TRÍ LƯU KHO -->
<div id="locationFormModal" style="display: <?= $formMode !== '' ? 'flex' : 'none' ?>; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1050; align-items: center; justify-content: center;">
    <div class="card shadow" style="width: 100%; max-width: 650px;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary" id="locModalTitle">
                <?= $formMode === 'edit' ? 'Chỉnh sửa vị trí lưu kho' : 'Thêm vị trí lưu kho mới' ?>
            </span>
            <button type="button" class="btn-close" onclick="confirmCloseLocationModal()"></button>
        </div>

        <form method="POST" action="?route=dieu-phoi/zones" id="locationForm" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="form_action" id="locFormAction" value="<?= $formMode === 'edit' ? 'update_location' : 'create_location' ?>">
            <input type="hidden" name="filter_kho_id" value="<?= $h($filters['maKho'] ?? '') ?>">
            <input type="hidden" name="maViTri" id="locMaViTri" value="<?= $h($oldFormData['maViTri'] ?? '') ?>">

            <div class="card-body p-3">
                <div id="locValidationError" class="alert alert-danger py-2 px-3 small <?= $formModalError !== '' ? '' : 'd-none' ?>">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span id="locValidationMsg"><?= $h($formModalError) ?></span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Kho <span class="text-danger">*</span></label>
                        <select name="maKho" id="locMaKho" class="form-select form-select-sm" required onchange="onKhoChanged()">
                            <option value="">-- Chọn kho --</option>
                            <?php foreach ($warehouses as $wh): ?>
                                <option value="<?= $h($wh['maKho']) ?>" <?= ($oldFormData['maKho'] ?? ($filters['maKho'] ?? '')) === $wh['maKho'] ? 'selected' : '' ?>>
                                    <?= $h($wh['maKho'] . ' - ' . $wh['tenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Mã khu vực (Dãy) <span class="text-danger">*</span></label>
                        <select id="locMaDaySelect" class="form-select form-select-sm" onchange="onDaySelectChanged()"></select>
                        <input type="text" id="locMaDayCustom" class="form-control form-control-sm mt-1 d-none" placeholder="Nhập mã dãy mới (VD: D1, A)">
                        <input type="hidden" name="maDay" id="locMaDay" value="<?= $h($oldFormData['maDay'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Mã kệ <span class="text-danger">*</span></label>
                        <select id="locMaKeSelect" class="form-select form-select-sm" onchange="onKeSelectChanged()"></select>
                        <input type="text" id="locMaKeCustom" class="form-control form-control-sm mt-1 d-none" placeholder="Nhập mã kệ mới (VD: K6)">
                        <input type="hidden" name="maKe" id="locMaKe" value="<?= $h($oldFormData['maKe'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Tầng <span class="text-danger">*</span></label>
                        <select name="tang" id="locTang" class="form-select form-select-sm" required>
                            <?php for ($t = 1; $t <= max(5, (int) ($locationMeta['maxTang'] ?? 5)); $t++): ?>
                                <option value="<?= $t ?>" <?= (string) ($oldFormData['tang'] ?? '1') === (string) $t ? 'selected' : '' ?>>
                                    Tầng <?= $t ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Ô chứa <span class="text-danger">*</span></label>
                        <select id="locOChuaSelect" class="form-select form-select-sm" onchange="onOChuaSelectChanged()">
                            <?php for ($o = 1; $o <= 20; $o++): ?>
                                <?php $oCode = 'O-' . str_pad((string) $o, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $oCode ?>"><?= $oCode ?></option>
                            <?php endfor; ?>
                            <option value="__NEW__">+ Nhập mã ô khác...</option>
                        </select>
                        <input type="text" id="locOChuaCustom" class="form-control form-control-sm mt-1 d-none" placeholder="Nhập mã ô (VD: O-25)">
                        <input type="hidden" name="oChua" id="locOChua" value="<?= $h($oldFormData['oChua'] ?? 'O-01') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Loại hàng quy định lưu trữ <span class="text-danger">*</span></label>
                        <select name="loaiHangLuuTru" id="locLoaiHang" class="form-select form-select-sm" required onchange="onLoaiHangChanged()">
                            <?php foreach ($loaiHangLabels as $code => $label): ?>
                                <option value="<?= $h($code) ?>" <?= ($oldFormData['loaiHangLuuTru'] ?? 'NGUYEN_VAT_LIEU') === $code ? 'selected' : '' ?>>
                                    <?= $h($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Sức chứa tối đa <span class="text-danger">*</span></label>
                        <input type="number" name="sucChuaToiDa" id="locSucChua" class="form-control form-control-sm <?= $formModalError !== '' ? 'is-invalid' : '' ?>" min="1" step="1" placeholder="VD: 100000" value="<?= $h($oldFormData['sucChuaToiDa'] ?? '') ?>" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">ĐVT <span class="text-danger">*</span></label>
                        <select name="donViTinh" id="locDonViTinh" class="form-select form-select-sm" required>
                            <?php foreach (($locationMeta['donViTinhOptions'] ?? ['kg', 'hộp', 'gói', 'thùng', 'chai', 'cuộn', 'kiện']) as $dvtOpt): ?>
                                <option value="<?= $h($dvtOpt) ?>" <?= ($oldFormData['donViTinh'] ?? 'kg') === $dvtOpt ? 'selected' : '' ?>>
                                    <?= $h($dvtOpt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-danger btn-sm" onclick="confirmCloseLocationModal()">
                    <i class="bi bi-x-circle me-1"></i> Hủy
                </button>
                <button type="submit" class="btn btn-success btn-sm px-4" id="locSubmitBtn">
                    <i class="bi bi-check2-circle me-1"></i>
                    <?= $formMode === 'edit' ? 'Cập nhật' : 'Lưu vị trí' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const locationMeta = <?= json_encode($locationMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function populateDayOptions(kho, selectedDay = '') {
        const daySel = document.getElementById('locMaDaySelect');
        const customDay = document.getElementById('locMaDayCustom');
        const days = (locationMeta.daysByKho && locationMeta.daysByKho[kho]) ? locationMeta.daysByKho[kho] : [];

        daySel.innerHTML = '';
        days.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            daySel.appendChild(opt);
        });
        const newOpt = document.createElement('option');
        newOpt.value = '__NEW__';
        newOpt.textContent = '+ Nhập mã dãy mới...';
        daySel.appendChild(newOpt);

        if (selectedDay && days.includes(selectedDay)) {
            daySel.value = selectedDay;
            customDay.classList.add('d-none');
            customDay.value = '';
        } else if (selectedDay) {
            daySel.value = '__NEW__';
            customDay.classList.remove('d-none');
            customDay.value = selectedDay;
        } else if (days.length > 0) {
            daySel.value = days[0];
            customDay.classList.add('d-none');
            customDay.value = '';
        } else {
            daySel.value = '__NEW__';
            customDay.classList.remove('d-none');
            customDay.value = '';
        }
        syncHiddenDay();
    }

    function populateKeOptions(kho, day, selectedKe = '') {
        const keSel = document.getElementById('locMaKeSelect');
        const customKe = document.getElementById('locMaKeCustom');
        const key = kho + '|' + day;
        const shelves = (locationMeta.shelvesByKhoDay && locationMeta.shelvesByKhoDay[key]) ? locationMeta.shelvesByKhoDay[key] : [];

        keSel.innerHTML = '';
        shelves.forEach(k => {
            const opt = document.createElement('option');
            opt.value = k;
            opt.textContent = k;
            keSel.appendChild(opt);
        });
        const newOpt = document.createElement('option');
        newOpt.value = '__NEW__';
        newOpt.textContent = '+ Nhập mã kệ mới...';
        keSel.appendChild(newOpt);

        if (selectedKe && shelves.includes(selectedKe)) {
            keSel.value = selectedKe;
            customKe.classList.add('d-none');
            customKe.value = '';
        } else if (selectedKe) {
            keSel.value = '__NEW__';
            customKe.classList.remove('d-none');
            customKe.value = selectedKe;
        } else if (shelves.length > 0) {
            keSel.value = shelves[0];
            customKe.classList.add('d-none');
            customKe.value = '';
        } else {
            keSel.value = '__NEW__';
            customKe.classList.remove('d-none');
            customKe.value = '';
        }
        syncHiddenKe();
    }

    function setOChuaValue(oVal = 'O-01') {
        const oSel = document.getElementById('locOChuaSelect');
        const customO = document.getElementById('locOChuaCustom');
        const hasOpt = Array.from(oSel.options).some(opt => opt.value === oVal && opt.value !== '__NEW__');
        if (hasOpt) {
            oSel.value = oVal;
            customO.classList.add('d-none');
            customO.value = '';
        } else {
            oSel.value = '__NEW__';
            customO.classList.remove('d-none');
            customO.value = oVal;
        }
        syncHiddenOChua();
    }

    function syncHiddenDay() {
        const daySel = document.getElementById('locMaDaySelect');
        const customDay = document.getElementById('locMaDayCustom');
        document.getElementById('locMaDay').value = daySel.value === '__NEW__' ? customDay.value.trim() : daySel.value;
    }

    function syncHiddenKe() {
        const keSel = document.getElementById('locMaKeSelect');
        const customKe = document.getElementById('locMaKeCustom');
        document.getElementById('locMaKe').value = keSel.value === '__NEW__' ? customKe.value.trim() : keSel.value;
    }

    function syncHiddenOChua() {
        const oSel = document.getElementById('locOChuaSelect');
        const customO = document.getElementById('locOChuaCustom');
        document.getElementById('locOChua').value = oSel.value === '__NEW__' ? customO.value.trim() : oSel.value;
    }

    function onKhoChanged() {
        const kho = document.getElementById('locMaKho').value;
        populateDayOptions(kho, '');
        populateKeOptions(kho, document.getElementById('locMaDay').value, '');
    }

    function onDaySelectChanged() {
        const daySel = document.getElementById('locMaDaySelect');
        const customDay = document.getElementById('locMaDayCustom');
        if (daySel.value === '__NEW__') {
            customDay.classList.remove('d-none');
            customDay.focus();
        } else {
            customDay.classList.add('d-none');
        }
        syncHiddenDay();
        populateKeOptions(document.getElementById('locMaKho').value, document.getElementById('locMaDay').value, '');
    }

    function onKeSelectChanged() {
        const keSel = document.getElementById('locMaKeSelect');
        const customKe = document.getElementById('locMaKeCustom');
        if (keSel.value === '__NEW__') {
            customKe.classList.remove('d-none');
            customKe.focus();
        } else {
            customKe.classList.add('d-none');
        }
        syncHiddenKe();
    }

    function onOChuaSelectChanged() {
        const oSel = document.getElementById('locOChuaSelect');
        const customO = document.getElementById('locOChuaCustom');
        if (oSel.value === '__NEW__') {
            customO.classList.remove('d-none');
            customO.focus();
        } else {
            customO.classList.add('d-none');
        }
        syncHiddenOChua();
    }

    document.getElementById('locMaDayCustom').addEventListener('input', syncHiddenDay);
    document.getElementById('locMaKeCustom').addEventListener('input', syncHiddenKe);
    document.getElementById('locOChuaCustom').addEventListener('input', syncHiddenOChua);

    function clearLocationErrors() {
        document.getElementById('locValidationError').classList.add('d-none');
        document.getElementById('locValidationMsg').textContent = '';
        document.querySelectorAll('#locationForm .is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function onLoaiHangChanged() {
        const loai = document.getElementById('locLoaiHang').value;
        const unitMap = locationMeta.defaultUnitByLoai || {};
        if (unitMap[loai]) {
            document.getElementById('locDonViTinh').value = unitMap[loai];
        }
    }

    function openAddLocationModal() {
        clearLocationErrors();
        document.getElementById('locModalTitle').textContent = 'Thêm vị trí lưu kho mới';
        document.getElementById('locFormAction').value = 'create_location';
        document.getElementById('locMaViTri').value = '';
        const khoSel = document.getElementById('locMaKho');
        if (!khoSel.value && khoSel.options.length > 1) {
            khoSel.selectedIndex = 1;
        }
        populateDayOptions(khoSel.value, '');
        populateKeOptions(khoSel.value, document.getElementById('locMaDay').value, '');
        document.getElementById('locTang').value = '1';
        setOChuaValue('O-01');
        document.getElementById('locSucChua').value = '';
        document.getElementById('locLoaiHang').value = 'NGUYEN_VAT_LIEU';
        document.getElementById('locDonViTinh').value = 'kg';
        document.getElementById('locSubmitBtn').innerHTML = '<i class="bi bi-check2-circle me-1"></i> Lưu vị trí';
        document.getElementById('locationFormModal').style.display = 'flex';
    }

    function openEditLocationModal(data) {
        clearLocationErrors();
        document.getElementById('locModalTitle').textContent = 'Chỉnh sửa vị trí lưu kho: ' + (data.maViTri || '');
        document.getElementById('locFormAction').value = 'update_location';
        document.getElementById('locMaViTri').value = data.maViTri || '';
        document.getElementById('locMaKho').value = data.maKho || '';
        populateDayOptions(data.maKho || '', data.maDay || '');
        populateKeOptions(data.maKho || '', data.maDay || '', data.maKe || '');
        document.getElementById('locTang').value = data.tang || '1';
        setOChuaValue(data.oChua || 'O-01');
        document.getElementById('locSucChua').value = data.sucChuaToiDa || '';
        document.getElementById('locLoaiHang').value = data.loaiHangLuuTru || 'NGUYEN_VAT_LIEU';
        document.getElementById('locDonViTinh').value = data.donViTinh || 'kg';
        document.getElementById('locSubmitBtn').innerHTML = '<i class="bi bi-check2-circle me-1"></i> Cập nhật';
        document.getElementById('locationFormModal').style.display = 'flex';
    }

    function openBinQuickModal(bin) {
        document.getElementById('qbMaVT').textContent = bin.maViTri || '';
        document.getElementById('qbKho').textContent = (bin.maKho || '') + ' - ' + (bin.tenKho || '');
        document.getElementById('qbViTri').textContent = 'Dãy ' + (bin.maDay || '—') + ' · Kệ ' + (bin.maKe || '—') + ' · Tầng ' + (bin.tang || '—') + ' · Ô ' + (bin.oChua || '—');
        document.getElementById('qbLoaiHang').textContent = bin.loaiLabel || '—';
        document.getElementById('qbSucChua').textContent = (bin.tonFmt || '0') + ' / ' + (bin.sucChuaFmt || '0') + ' (' + (bin.pct || 0) + '%)';
        document.getElementById('qbTrangThai').textContent = bin.trangThaiLabel || '';
        document.getElementById('qbLoHangs').textContent = bin.loHangs || 'Trống';

        document.getElementById('qbEditBtn').onclick = function() {
            document.getElementById('binQuickModal').style.display = 'none';
            openEditLocationModal(bin);
        };

        const lockForm = document.getElementById('qbLockForm');
        const lockBtn = document.getElementById('qbLockBtn');
        document.getElementById('qbLockMaVT').value = bin.maViTri || '';
        if (bin.trangThaiHienThi === 'BAO_TRI') {
            document.getElementById('qbLockAction').value = 'unlock_location';
            lockBtn.className = 'btn btn-outline-success btn-sm';
            lockBtn.innerHTML = '<i class="bi bi-unlock me-1"></i> Mở khóa';
            lockForm.onsubmit = function() { return confirm('Mở khóa vị trí lưu kho này?'); };
        } else {
            document.getElementById('qbLockAction').value = 'lock_location';
            lockBtn.className = 'btn btn-outline-danger btn-sm';
            lockBtn.innerHTML = '<i class="bi bi-lock me-1"></i> Khóa vị trí';
            lockForm.onsubmit = function() { return confirm('Xác nhận chuyển vị trí ' + (bin.maViTri || '') + ' sang trạng thái Đang bảo trì?'); };
        }

        document.getElementById('binQuickModal').style.display = 'flex';
    }

    function confirmCloseLocationModal() {
        if (confirm('Dữ liệu chưa lưu sẽ bị mất, bạn có chắc chắn muốn thoát?')) {
            document.getElementById('locationFormModal').style.display = 'none';
        }
    }

    document.getElementById('locationForm').addEventListener('submit', function(e) {
        clearLocationErrors();
        syncHiddenDay();
        syncHiddenKe();
        syncHiddenOChua();

        const capInput = document.getElementById('locSucChua');
        const capVal = Number(capInput.value);

        if (capInput.value.trim() === '' || !Number.isFinite(capVal) || capVal <= 0) {
            e.preventDefault();
            document.getElementById('locValidationMsg').textContent = 'Sức chứa tối đa phải là giá trị số lớn hơn 0';
            document.getElementById('locValidationError').classList.remove('d-none');
            capInput.classList.add('is-invalid');
            capInput.focus();
            return;
        }
    });

    <?php if ($formMode !== ''): ?>
    (function restoreFormSelects() {
        const kho = <?= json_encode($oldFormData['maKho'] ?? '') ?>;
        const day = <?= json_encode($oldFormData['maDay'] ?? '') ?>;
        const ke = <?= json_encode($oldFormData['maKe'] ?? '') ?>;
        const oChua = <?= json_encode($oldFormData['oChua'] ?? 'O-01') ?>;
        populateDayOptions(kho, day);
        populateKeOptions(kho, day, ke);
        setOChuaValue(oChua || 'O-01');
    })();
    <?php endif; ?>
</script>
