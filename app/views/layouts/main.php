<?php
use App\Core\Auth;
use App\Services\WorkflowNotificationService;

$user = Auth::user();
$currentRoute = $_GET['route'] ?? 'dashboard/index';
$currentModule = explode('/', $currentRoute)[0] ?? '';
$workflowNotifications = $workflowNotifications ?? WorkflowNotificationService::forUser($user ?? []);
$workflowItems = $workflowNotifications['items'] ?? [];
$workflowTotal = (int) ($workflowNotifications['total'] ?? 0);
$navGoodsCount = (int) ($workflowItems['lenh-san-xuat']['count'] ?? 0)
    + (int) ($workflowItems['kiem-ke']['count'] ?? 0)
    + (int) ($workflowItems['lenh-dieu-phoi']['count'] ?? 0);
$navTransactionsCount = (int) ($workflowItems['de-nghi-mua']['count'] ?? 0)
    + (int) ($workflowItems['dieu-phoi']['count'] ?? 0)
    + (int) ($workflowItems['phan-bo']['count'] ?? 0)
    + (int) ($workflowItems['de-nghi-dieu-phoi']['count'] ?? 0)
    + (int) ($workflowItems['kiem-dinh-qc']['count'] ?? 0);
$navReportsCount = (int) ($workflowItems['hang-loi']['count'] ?? 0);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Hàng hóa') ?> - Marvel WMS</title>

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
            <!-- 1. Tổng quan -->
            <li class="kv-nav-tab <?= $currentModule === 'dashboard' ? 'active' : '' ?>">
                <a href="?route=dashboard/index">
                    <i class="bi bi-speedometer2"></i>
                    <span>Tổng quan</span>
                </a>
            </li>

            <!-- 2. Hàng hóa (Có Dropdown Menu xanh đậm) -->
            <li
                class="kv-nav-tab <?= in_array($currentModule, ['products', 'kiem-ke', 'lenh-san-xuat', 'ke-hoach-san-xuat'], true) ? 'active' : '' ?>">
                <a href="?route=products/index">
                    <i class="bi bi-box-seam"></i>
                    <span>Hàng hóa</span>
                    <?php if ($navGoodsCount > 0): ?>
                        <span
                            class="kv-task-count kv-task-count-nav"><?= $navGoodsCount > 99 ? '99+' : $navGoodsCount ?></span>
                    <?php endif; ?>
                </a>
                <!-- Dropdown chuẩn KiotViet hiển thị khi hover -->
                <div class="kv-dropdown">
                    <a href="?route=products/index"
                        class="kv-dropdown-link <?= $currentRoute === 'products/index' ? 'active' : '' ?>">
                        <i class="bi bi-grid-fill"></i>
                        <span>Danh mục</span>
                    </a>
                    <a href="?route=ke-hoach-san-xuat/index"
                        class="kv-dropdown-link <?= $currentModule === 'ke-hoach-san-xuat' ? 'active' : '' ?>">
                        <i class="bi bi-calendar2-range-fill"></i>
                        <span>Kế hoạch SX</span>
                    </a>
                    <a href="?route=lenh-san-xuat/index"
                        class="kv-dropdown-link <?= $currentModule === 'lenh-san-xuat' ? 'active' : '' ?>">
                        <i class="bi bi-gear-fill"></i>
                        <span>Lệnh sản xuất</span>
                    </a>
                    <a href="?route=kiem-ke/index"
                        class="kv-dropdown-link <?= $currentModule === 'kiem-ke' ? 'active' : '' ?>">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Kiểm kho</span>
                    </a>
                    <a href="?route=products/index&tab=price" class="kv-dropdown-link">
                        <i class="bi bi-tag-fill"></i>
                        <span>Thiết lập giá</span>
                    </a>
                </div>
            </li>

            <!-- 3. Giao dịch -->
            <li
                class="kv-nav-tab <?= in_array($currentModule, ['de-nghi-mua', 'de-nghi-dieu-phoi', 'dieu-phoi', 'phan-bo', 'kiem-dinh-qc'], true) ? 'active' : '' ?>">
                <a href="?route=de-nghi-mua/index">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>Giao dịch</span>
                    <?php if ($navTransactionsCount > 0): ?>
                        <span
                            class="kv-task-count kv-task-count-nav"><?= $navTransactionsCount > 99 ? '99+' : $navTransactionsCount ?></span>
                    <?php endif; ?>
                </a>
                <div class="kv-dropdown">
                    <a href="?route=de-nghi-mua/index" class="kv-dropdown-link">
                        <i class="bi bi-cart-plus-fill"></i>
                        <span>Đề nghị mua NVL</span>
                    </a>
                    <?php if (Auth::can('de-nghi-dieu-phoi', 'index')): ?>
                    <a href="?route=de-nghi-dieu-phoi/index" class="kv-dropdown-link">
                        <i class="bi bi-file-earmark-check-fill"></i>
                        <span>Đề nghị nhập / Điều phối</span>
                    </a>
                    <?php endif; ?>
                    <?php if (Auth::can('kiem-dinh-qc', 'index')): ?>
                    <a href="?route=kiem-dinh-qc/index" class="kv-dropdown-link <?= $currentModule === 'kiem-dinh-qc' ? 'active' : '' ?>">
                        <i class="bi bi-clipboard2-check"></i>
                        <span>Phiếu chờ QC duyệt</span>
                        <?php $pendingQc=(int)($workflowItems['kiem-dinh-qc']['count']??0); if($pendingQc>0): ?><span class="kv-task-count ms-1"><?= $pendingQc>99?'99+':$pendingQc ?></span><?php endif; ?>
                    </a>
                    <?php endif; ?>
                    <a href="?route=dieu-phoi/index" class="kv-dropdown-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Điều phối nhập kho</span>
                    </a>
                    <a href="?route=phan-bo/index" class="kv-dropdown-link">
                        <i class="bi bi-pie-chart-fill"></i>
                        <span>Phân bổ số lượng</span>
                    </a>
                    <?php if (\App\Core\Auth::can('yeu-cau-nhap', 'index')): ?>
                    <a href="?route=yeu-cau-nhap/index" class="kv-dropdown-link">
                        <i class="bi bi-search"></i>
                        <span>Tìm kiếm đơn yêu cầu nhập</span>
                    </a>
                    <?php endif; ?>
                    <?php if (\App\Core\Auth::can('phieu-xuat', 'index')): ?>
                    <a href="?route=phieu-xuat/index" class="kv-dropdown-link">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Lập phiếu xuất kho</span>
                    </a>
                    <?php endif; ?>
                </div>
            </li>

            <!-- 4. Đối tác -->
            <li
                class="kv-nav-tab <?= in_array($currentModule, ['nha-cung-cap', 'khach-hang'], true) ? 'active' : '' ?>">
                <a href="javascript:void(0)">
                    <i class="bi bi-people"></i>
                    <span>Đối tác</span>
                </a>
            </li>

            <!-- 5. Nhân viên -->
            <li class="kv-nav-tab <?= in_array($currentModule, ['tai-khoan', 'nhat-ky'], true) ? 'active' : '' ?>">
                <a href="?route=tai-khoan/index">
                    <i class="bi bi-person-badge"></i>
                    <span>Nhân viên</span>
                </a>
            </li>

            <!-- 6. Sổ quỹ -->
            <li class="kv-nav-tab">
                <a href="javascript:void(0)">
                    <i class="bi bi-cash-coin"></i>
                    <span>Sổ quỹ</span>
                </a>
            </li>

            <!-- 7. Báo cáo -->
            <li class="kv-nav-tab <?= in_array($currentModule, ['bao-cao', 'hang-loi'], true) ? 'active' : '' ?>">
                <a href="?route=hang-loi/index">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Báo cáo</span>
                    <?php if ($navReportsCount > 0): ?>
                        <span
                            class="kv-task-count kv-task-count-nav"><?= $navReportsCount > 99 ? '99+' : $navReportsCount ?></span>
                    <?php endif; ?>
                </a>
                <div class="kv-dropdown">
                    <a href="?route=hang-loi/index" class="kv-dropdown-link">
                        <i class="bi bi-exclamation-octagon"></i>
                        <span>Hàng lỗi hỏng</span>
                    </a>
                    <a href="?route=kiem-ke/index" class="kv-dropdown-link">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <span>Báo cáo tồn kho</span>
                    </a>
                </div>
            </li>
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
</body>

</html>