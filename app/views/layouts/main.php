<?php
use App\Core\Auth;
use App\Services\WorkflowNotificationService;

$user = Auth::user();
$currentRoute = $_GET['route'] ?? 'dashboard/index';
$currentModule = explode('/', $currentRoute)[0] ?? '';
$workflowNotifications = $workflowNotifications ?? WorkflowNotificationService::forUser($user ?? []);
$workflowItems = $workflowNotifications['items'] ?? [];
$workflowTotal = (int) ($workflowNotifications['total'] ?? 0);
$navGroupsConfig = [
    [
        'key' => 'tong-quan',
        'label' => 'Tổng quan',
        'icon' => 'bi-speedometer2',
        'activeModules' => ['dashboard'],
        'items' => [
            ['route' => 'dashboard/index', 'module' => 'dashboard', 'action' => 'index', 'icon' => 'bi-speedometer2', 'label' => 'Bảng điều khiển', 'public' => true],
        ],
    ],
    [
        'key' => 'hang-hoa',
        'label' => 'Hàng hóa',
        'icon' => 'bi-box-seam',
        'activeModules' => ['products', 'tra-cuu-lo'],
        'items' => [
            ['route' => 'products/index', 'module' => 'products', 'action' => 'index', 'icon' => 'bi-grid-fill', 'label' => 'Danh mục sản phẩm & NVL'],
            ['route' => 'tra-cuu-lo/index', 'module' => 'tra-cuu-lo', 'action' => 'index', 'icon' => 'bi-upc-scan', 'label' => 'Tra cứu thông tin theo lô'],
        ],
    ],
    [
        'key' => 'ke-hoach-sx',
        'label' => 'Kế hoạch & Sản xuất',
        'icon' => 'bi-calendar2-range',
        'activeModules' => ['ke-hoach-san-xuat', 'tien-do-ke-hoach', 'de-nghi-mua', 'lenh-san-xuat', 'de-nghi-dieu-phoi'],
        'items' => [
            ['route' => 'ke-hoach-san-xuat/index', 'module' => 'ke-hoach-san-xuat', 'action' => 'index', 'icon' => 'bi-calendar2-range-fill', 'label' => 'Kế hoạch sản xuất', 'notifKey' => 'ke-hoach-san-xuat'],
            ['route' => 'tien-do-ke-hoach/index', 'module' => 'tien-do-ke-hoach', 'action' => 'index', 'icon' => 'bi-graph-up-arrow', 'label' => 'Tra cứu tiến độ kế hoạch sản xuất', 'roles' => ['QLK', 'LKH', 'BGD', 'QTV']],
            ['route' => 'de-nghi-mua/index', 'module' => 'de-nghi-mua', 'action' => 'index', 'icon' => 'bi-cart-plus-fill', 'label' => 'Đề nghị mua nguyên vật liệu', 'notifKey' => 'de-nghi-mua'],
            ['route' => 'lenh-san-xuat/index', 'module' => 'lenh-san-xuat', 'action' => 'index', 'icon' => 'bi-gear-fill', 'label' => 'Lệnh sản xuất', 'notifKey' => 'lenh-san-xuat'],
            ['route' => 'de-nghi-dieu-phoi/index', 'module' => 'de-nghi-dieu-phoi', 'action' => 'index', 'icon' => 'bi-file-earmark-check-fill', 'label' => 'Đề nghị nhập kho & điều phối', 'notifKey' => 'de-nghi-dieu-phoi', 'roles' => ['LKH']],
            ['route' => 'yeu-cau-nhap/index', 'module' => 'yeu-cau-nhap', 'action' => 'index', 'icon' => 'bi-box-arrow-in-down', 'label' => 'Phiếu nhập kho', 'roles' => ['LKH']],
        ],
    ],
    [
        'key' => 'kho-van',
        'label' => 'Kho vận',
        'icon' => 'bi-truck',
        'activeModules' => ['phan-bo', 'dieu-phoi', 'de-nghi-dieu-phoi', 'lenh-dieu-phoi', 'yeu-cau-nhap', 'phieu-xuat', 'giao-dich-kho'],
        'items' => [
            ['route' => 'giao-dich-kho/index', 'module' => 'giao-dich-kho', 'action' => 'index', 'icon' => 'bi-clock-history', 'label' => 'Lịch sử dịch chuyển kho', 'roles' => ['QLK', 'NVK']],
            ['route' => 'phan-bo/index', 'module' => 'phan-bo', 'action' => 'index', 'icon' => 'bi-pie-chart-fill', 'label' => 'Phân bổ số lượng', 'notifKey' => 'phan-bo'],
            ['route' => 'dieu-phoi/index', 'module' => 'dieu-phoi', 'action' => 'index', 'icon' => 'bi-arrow-repeat', 'label' => 'Điều phối nhập kho & Sức chứa', 'notifKey' => 'dieu-phoi', 'exactRoute' => true],
            ['route' => 'lenh-dieu-phoi/index', 'module' => 'lenh-dieu-phoi', 'action' => 'index', 'icon' => 'bi-card-checklist', 'label' => 'Lệnh điều phối được giao', 'notifKey' => 'lenh-dieu-phoi'],
            ['route' => 'dieu-phoi/zones', 'module' => 'dieu-phoi', 'action' => 'zones', 'icon' => 'bi-geo-alt-fill', 'label' => 'Quản lý vị trí lưu kho', 'exactRoute' => true],
            ['route' => 'yeu-cau-nhap/index', 'module' => 'yeu-cau-nhap', 'action' => 'index', 'icon' => 'bi-box-arrow-in-down', 'label' => 'Phiếu nhập kho'],
            ['route' => 'phieu-xuat/index', 'module' => 'phieu-xuat', 'action' => 'index', 'icon' => 'bi-box-arrow-right', 'label' => 'Phiếu xuất kho'],
        ],
    ],
    [
        'key' => 'kiem-dinh-xu-ly',
        'label' => 'Kiểm định & Xử lý',
        'icon' => 'bi-shield-check',
        'activeModules' => ['kiem-dinh-qc', 'hang-loi', 'kiem-ke'],
        'items' => [
            ['route' => 'kiem-dinh-qc/index', 'module' => 'kiem-dinh-qc', 'action' => 'index', 'icon' => 'bi-clipboard2-check', 'label' => 'Kiểm định chất lượng QA/QC', 'notifKey' => 'kiem-dinh-qc'],
            ['route' => 'hang-loi/index', 'module' => 'hang-loi', 'action' => 'index', 'icon' => 'bi-exclamation-octagon', 'label' => 'Đề xuất xử lý hàng lỗi', 'notifKey' => 'hang-loi'],
            ['route' => 'kiem-ke/index', 'module' => 'kiem-ke', 'action' => 'index', 'icon' => 'bi-clipboard-check', 'label' => 'Kiểm kê & Chênh lệch kho', 'notifKey' => 'kiem-ke'],
        ],
    ],
    [
        'key' => 'bao-cao',
        'label' => 'Báo cáo',
        'icon' => 'bi-bar-chart-line',
        'activeModules' => ['bao-cao'],
        'items' => [
            ['route' => 'kiem-ke/index', 'module' => 'kiem-ke', 'action' => 'index', 'icon' => 'bi-file-earmark-spreadsheet', 'label' => 'Báo cáo kiểm kê tồn kho', 'roles' => ['BGD', 'QLK']],
            ['route' => 'hang-loi/index', 'module' => 'hang-loi', 'action' => 'index', 'icon' => 'bi-exclamation-triangle', 'label' => 'Báo cáo hàng lỗi hỏng', 'roles' => ['BGD', 'QLK']],
            ['route' => 'bao-cao/xuat-nhap', 'module' => 'bao-cao', 'action' => 'xuat-nhap', 'icon' => 'bi-journal-bookmark', 'label' => 'Báo cáo giao dịch xuất nhập', 'roles' => ['QLK', 'BGD', 'QTV']],
            ['route' => 'nhat-ky/index', 'module' => 'nhat-ky', 'action' => 'index', 'icon' => 'bi-journal-check', 'label' => 'Lịch sử phê duyệt & Nhật ký', 'roles' => ['BGD']],
        ],
    ],
    [
        'key' => 'he-thong',
        'label' => 'Hệ thống',
        'icon' => 'bi-gear',
        'activeModules' => ['tai-khoan', 'nhat-ky'],
        'items' => [
            ['route' => 'tai-khoan/index', 'module' => 'tai-khoan', 'action' => 'index', 'icon' => 'bi-people-fill', 'label' => 'Quản lý tài khoản & Phân quyền', 'roles' => ['QTV']],
            ['route' => 'nhat-ky/index', 'module' => 'nhat-ky', 'action' => 'index', 'icon' => 'bi-journal-text', 'label' => 'Nhật ký hệ thống', 'roles' => ['QTV']],
        ],
    ],
];

$visibleNavGroups = [];
foreach ($navGroupsConfig as $group) {
    $visibleItems = [];
    $groupBadgeCount = 0;
    foreach ($group['items'] as $item) {
        if (empty($item['public']) && !Auth::can($item['module'], $item['action'])) {
            continue;
        }
        if (!empty($item['roles']) && !in_array($user['vaiTro'] ?? '', $item['roles'], true)) {
            continue;
        }
        $itemCount = !empty($item['notifKey']) ? (int) ($workflowItems[$item['notifKey']]['count'] ?? 0) : 0;
        $item['badgeCount'] = $itemCount;
        $groupBadgeCount += $itemCount;
        $visibleItems[] = $item;
    }
    if (!empty($visibleItems)) {
        $group['items'] = $visibleItems;
        $group['badgeCount'] = $groupBadgeCount;
        $visibleNavGroups[] = $group;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Hàng hóa') ?> - Marvel WMS</title>

    <script>
        (function () {
            try {
                var t = localStorage.getItem('marvel_wms_ui_theme') || 'soft';
                document.documentElement.setAttribute('data-ui-theme', t === 'default' ? 'default' : 'soft');
            } catch (e) {
                document.documentElement.setAttribute('data-ui-theme', 'soft');
            }
        })();
    </script>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Fonts: Roboto -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">

    <!-- Stylesheet chuẩn xác 100% KiotViet -->
    <link rel="stylesheet" href="/marvel-wms/public/assets/css/kiotviet_style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/marvel-wms/public/assets/css/theme-soft.css?v=<?= time() ?>">
</head>

<body>

    <!-- ====================================================================
         1. TOP BAR (Thanh tiện ích màu trắng trên cùng)
         ==================================================================== -->
    <header class="kv-topbar">
        <!-- Góc trái: Logo MARVEL WMS -->
        <a href="?route=dashboard/index" class="kv-logo-area text-decoration-none d-flex align-items-center">
            <i class="bi bi-box-seam-fill me-2 fs-4" style="color: #1e3a8a;"></i>
            <span class="fw-bold fs-5" style="color: #1e3a8a; letter-spacing: 0.5px;">MARVEL WMS</span>
        </a>

        <!-- Góc phải: Chi nhánh, icon tiện ích quản lý và tài khoản người dùng -->
        <div class="kv-topbar-right">
            <div class="kv-branch-select">
                <span>Chi nhánh trung tâm</span>
                <i class="bi bi-geo-alt-fill text-muted"></i>
            </div>

            <!-- Cảnh báo công việc: tổng số và danh sách nghiệp vụ theo vai trò -->
            <details class="kv-notification-menu">
                <summary class="kv-icon-btn kv-notification-trigger"
                    aria-label="<?= $workflowTotal ?> công việc nghiệp vụ đang chờ"
                    title="Công việc nghiệp vụ đang chờ">
                    <i class="bi <?= $workflowTotal > 0 ? 'bi-bell-fill' : 'bi-bell' ?>"></i>
                    <?php if ($workflowTotal > 0): ?>
                        <span
                            class="kv-task-count kv-task-count-bell"><?= $workflowTotal > 99 ? '99+' : $workflowTotal ?></span>
                    <?php endif; ?>
                </summary>
                <div class="kv-notification-popover" role="region" aria-label="Danh sách công việc nghiệp vụ">
                    <div class="kv-notification-head"><strong>Thông báo nghiệp vụ</strong>
                        <small><?= $workflowTotal ?> công việc đang chờ</small>
                    </div>
                    <?php if ($workflowTotal > 0): ?>
                        <?php foreach ($workflowItems as $item): ?>
                            <a class="kv-notification-row" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="kv-notification-text">
                                    <strong><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <small><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></small>
                                </span>
                                <span
                                    class="kv-task-count"><?= (int) $item['count'] > 99 ? '99+' : (int) $item['count'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="kv-notification-empty">Không có nghiệp vụ đang chờ xử lý.</div>
                    <?php endif; ?>
                    <a class="kv-notification-foot" href="?route=dashboard/index">Xem bảng điều khiển</a>
                </div>
            </details>

            <a href="javascript:void(0)" class="kv-icon-btn" title="Tin nhắn">
                <i class="bi bi-envelope"></i>
            </a>

            <a href="javascript:void(0)" class="kv-icon-btn" title="Cài đặt">
                <i class="bi bi-gear"></i>
            </a>

            <!-- Nút chuyển đổi giao diện Gốc <-> Mềm mại -->
            <button type="button" id="kvThemeToggleBtn" class="kv-theme-toggle-btn me-1"
                    title="Chuyển đổi giữa Giao diện mềm mại và Giao diện gốc"
                    aria-label="Chuyển đổi chế độ giao diện">
                <i class="bi bi-palette2"></i>
                <span id="kvThemeToggleLabel">GD Mềm</span>
            </button>

            <!-- User Menu -->
            <div class="kv-user-dropdown" title="Tài khoản: <?= htmlspecialchars($user['hoTen'] ?? 'Admin') ?>">
                <span><?= htmlspecialchars($user['hoTen'] ?? 'Admin') ?></span>
                <i class="bi bi-chevron-down" style="font-size: 10px;"></i>
            </div>

            <a href="?route=auth/logout" class="kv-icon-btn text-danger ms-1" title="Đăng xuất">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </header>

    <!-- ====================================================================
         2. MAIN NAVBAR (Thanh menu ngang nền xanh dương đậm #1e4bb5)
         ==================================================================== -->
    <nav class="kv-navbar">
        <ul class="kv-nav-links">
            <?php foreach ($visibleNavGroups as $group): ?>
                <?php
                $isGroupActive = in_array($currentModule, $group['activeModules'], true);
                $firstItemRoute = $group['items'][0]['route'];
                $hasDropdown = count($group['items']) > 1;
                ?>
                <li class="kv-nav-tab <?= $isGroupActive ? 'active' : '' ?>">
                    <a href="?route=<?= htmlspecialchars($firstItemRoute) ?>">
                        <i class="bi <?= htmlspecialchars($group['icon']) ?>"></i>
                        <span><?= htmlspecialchars($group['label']) ?></span>
                        <?php if ($group['badgeCount'] > 0): ?>
                            <span class="kv-task-count kv-task-count-nav"><?= $group['badgeCount'] > 99 ? '99+' : $group['badgeCount'] ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ($hasDropdown): ?>
                        <div class="kv-dropdown">
                            <?php foreach ($group['items'] as $item): ?>
                                <?php
                                $isItemActive = !empty($item['exactRoute'])
                                    ? ($currentRoute === $item['route'])
                                    : ($currentModule === $item['module']);
                                ?>
                                <a href="?route=<?= htmlspecialchars($item['route']) ?>"
                                    class="kv-dropdown-link <?= $isItemActive ? 'active' : '' ?>">
                                    <i class="bi <?= htmlspecialchars($item['icon']) ?>"></i>
                                    <span><?= htmlspecialchars($item['label']) ?></span>
                                    <?php if ($item['badgeCount'] > 0): ?>
                                        <span class="kv-task-count ms-1"><?= $item['badgeCount'] > 99 ? '99+' : $item['badgeCount'] ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- ====================================================================
         3. NỘI DUNG CHÍNH (MAIN VIEW CONTENT)
         ==================================================================== -->
    <main>
        <?php \App\Core\View::partial('flash_message'); ?>
        <?= $content ?? '' ?>
    </main>

    <!-- ====================================================================
         4. CHÂN TRANG FOOTER (Thanh màu xanh dưới cùng)
         ==================================================================== -->
    <footer class="kv-footer">
        <div class="kv-footer-left d-flex align-items-center">
            <i class="bi bi-box-seam me-2 text-white"></i>
            <span class="fw-semibold">MARVEL WMS</span>
            <span class="ms-2 opacity-75 small">- Hệ thống Quản lý Kho Thông Minh</span>
        </div>
        <div class="kv-footer-right">
            <span class="opacity-75 small">Phiên bản 2.0</span>
        </div>
    </footer>

    <script src="/marvel-wms/public/assets/js/app.js?v=<?= time() ?>"></script>
    <script>
        (function () {
            var btn = document.getElementById('kvThemeToggleBtn');
            var label = document.getElementById('kvThemeToggleLabel');
            function syncUiThemeLabel() {
                var current = document.documentElement.getAttribute('data-ui-theme') || 'soft';
                if (label) {
                    label.textContent = current === 'soft' ? 'GD Mềm' : 'GD Gốc';
                }
                if (btn) {
                    btn.title = current === 'soft'
                        ? 'Đang bật Giao diện mềm mại — Bấm để về Giao diện gốc'
                        : 'Đang bật Giao diện gốc — Bấm để chuyển Giao diện mềm mại';
                }
            }
            syncUiThemeLabel();
            if (btn) {
                btn.addEventListener('click', function () {
                    var current = document.documentElement.getAttribute('data-ui-theme') || 'soft';
                    var next = current === 'soft' ? 'default' : 'soft';
                    document.documentElement.setAttribute('data-ui-theme', next);
                    try {
                        localStorage.setItem('marvel_wms_ui_theme', next);
                    } catch (e) {}
                    syncUiThemeLabel();
                });
            }
        })();
    </script>
</body>

</html>