<?php
use App\Core\View;

$hoTen = $user['hoTen'] ?? 'Nhân viên';
$chucDanh = $user['chucDanh'] ?? '';
$tenBoPhan = $user['tenBoPhan'] ?? '';
$vaiTroName = match ($role) {
    'QTV' => 'Quản trị viên hệ thống',
    'QLK' => 'Quản lý kho',
    'LKH' => 'Lập kế hoạch sản xuất',
    'NVK' => 'Nhân viên kho',
    'QC' => 'Kiểm soát chất lượng (KCS/QC)',
    'BGD' => 'Ban Giám Đốc',
    default => $role,
};
?>

<div class="kv-dashboard-wrap">
    <!-- ====================================================================
         1. KHU VỰC WELCOME (THẺ CARD NỀN TRẮNG, BO GÓC, ĐỔ BÓNG NHẸ)
         ==================================================================== -->
    <div class="kv-welcome-card">
        <div class="kv-welcome-left">
            <div class="kv-welcome-avatar">
                <i class="bi bi-person-fill"></i>
            </div>
            <div>
                <h1 class="kv-welcome-title">Xin chào, <?= htmlspecialchars($hoTen) ?>!</h1>
                <p class="kv-welcome-subtitle">
                    Chức danh: <strong><?= htmlspecialchars($chucDanh) ?></strong>
                    <?php if (!empty($tenBoPhan)): ?>
                        · Bộ phận: <strong><?= htmlspecialchars($tenBoPhan) ?></strong>
                    <?php endif; ?>
                    · Hệ thống Quản trị Kho Doanh nghiệp Marvel Sweet WMS
                </p>
            </div>
        </div>

        <div class="kv-welcome-badges">
            <span class="badge bg-primary px-3 py-2" style="font-size: 12px; font-weight: 600; letter-spacing: 0.02em;">
                <i class="bi bi-shield-lock me-1"></i> VAI TRÒ: <?= htmlspecialchars($role) ?>
                (<?= htmlspecialchars($vaiTroName) ?>)
            </span>
            <span class="badge bg-light text-dark border px-3 py-2" style="font-size: 12px;">
                <i class="bi bi-clock me-1 text-primary"></i> <?= date('d/m/Y') ?>
            </span>
        </div>
    </div>

    <?php if (($workflowNotifications['errorCount'] ?? 0) > 0): ?>
        <div class="alert alert-warning py-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Một số bộ đếm nghiệp vụ đang lỗi truy vấn. Chưa thể kết luận các mục đó có 0 phiếu;
            vui lòng kiểm tra nhật ký PHP/XAMPP.
        </div>
    <?php endif; ?>

    <?php if (($workflowNotifications['total'] ?? 0) > 0): ?>
        <div class="kv-tasks-summary" role="status">
            <div><i class="bi bi-bell-fill" aria-hidden="true"></i>
                <strong>Bạn có <?= (int) $workflowNotifications['total'] ?> công việc đang chờ</strong>
                <span>trong <?= count($workflowNotifications['items']) ?> phân hệ.</span>
            </div>
            <a
                href="<?= htmlspecialchars(reset($workflowNotifications['items'])['url'] ?? '?route=dashboard/index', ENT_QUOTES, 'UTF-8') ?>">
                Xem công việc <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    <?php endif; ?>

    <!-- ====================================================================
         2. LƯỚI THỐNG KÊ (HỆ THỐNG CARDS XẾP LƯỚI 4 CỘT)
         ==================================================================== -->
    <div class="kv-kpi-grid">
        <?php foreach ($kpiCards as $card): ?>
            <?php
            $tintClass = htmlspecialchars($card['tint'] ?? 'tint-blue');
            $val = $card['value'] ?? 0;
            $formattedVal = is_numeric($val) ? formatSo($val) : htmlspecialchars((string) $val);
            ?>
            <div class="kv-stat-card <?= $tintClass ?>">
                <div>
                    <div class="kv-stat-header">
                        <span class="kv-stat-title"><?= htmlspecialchars($card['label']) ?></span>
                        <div class="kv-stat-icon">
                            <i class="bi <?= htmlspecialchars($card['icon'] ?? 'bi-bar-chart') ?>"></i>
                        </div>
                    </div>

                    <div class="kv-stat-value-row">
                        <span class="kv-stat-number"><?= $formattedVal ?></span>
                        <?php if (!empty($card['unit'])): ?>
                            <span class="kv-stat-unit"><?= htmlspecialchars($card['unit']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($card['desc'])): ?>
                    <div class="kv-stat-desc mt-2">
                        <?= htmlspecialchars($card['desc']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ====================================================================
         3. THẺ CARD LỚN: CHỨC NĂNG ĐƯỢC PHÂN QUYỀN (DANH SÁCH RÕ RÀNG, THOÁNG MẮT)
         ==================================================================== -->
    <div class="kv-section-card">
        <div class="kv-section-header">
            <h2 class="kv-section-title">
                <i class="bi bi-grid-3x3-gap-fill text-primary"></i>
                <span>Chức năng được phân quyền theo vai trò</span>
            </h2>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1"
                style="font-size: 11.5px; font-weight: 600;">
                <i class="bi bi-check-circle-fill me-1"></i> <?= count($shortcuts) ?> Chức năng khả dụng
            </span>
        </div>

        <div class="kv-section-body">
            <?php if (empty($shortcuts)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-shield-x text-muted" style="font-size: 32px; display: block; margin-bottom: 8px;"></i>
                    Chưa có chức năng nào được cấp phép cho tài khoản này.
                </div>
            <?php else: ?>
                <div class="kv-shortcuts-grid">
                    <?php foreach ($shortcuts as $item): ?>
                        <div class="kv-shortcut-item <?= !empty($item['alertCount']) ? 'kv-shortcut-attention' : '' ?>">
                            <div>
                                <div class="kv-shortcut-top">
                                    <div class="kv-shortcut-icon">
                                        <i class="bi <?= htmlspecialchars($item['icon'] ?? 'bi-app') ?>"></i>
                                    </div>
                                    <div class="kv-shortcut-flags">
                                        <?php if (!empty($item['canWrite'])): ?>
                                            <span class="badge bg-success text-white" style="font-size: 10px; font-weight: 600;">
                                                Toàn quyền (Xem & Ghi)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white" style="font-size: 10px; font-weight: 500;">
                                                Chỉ xem
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['alertCount'])): ?>
                                            <span class="kv-task-count"
                                                title="<?= htmlspecialchars($item['alertLabel'], ENT_QUOTES, 'UTF-8') ?>"
                                                aria-label="<?= (int) $item['alertCount'] ?> công việc đang chờ">
                                                <?= (int) $item['alertCount'] > 99 ? '99+' : (int) $item['alertCount'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h3 class="kv-shortcut-name"><?= htmlspecialchars($item['name']) ?></h3>
                                <p class="kv-shortcut-desc"><?= htmlspecialchars($item['description']) ?></p>
                                <?php if (!empty($item['alertCount'])): ?>
                                    <p class="kv-task-hint"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                                        <?= htmlspecialchars($item['alertLabel'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <a href="<?= htmlspecialchars($item['url']) ?>" class="kv-shortcut-btn">
                                    <span>Truy cập phân hệ</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ====================================================================
         4. BANNER THÔNG TIN BẢO MẬT PHIÊN LÀM VIỆC (DƯỚI CÙNG)
         ==================================================================== -->
    <div class="kv-security-banner">
        <div>
            <i class="bi bi-shield-check text-primary me-1"></i>
            <strong>Phiên làm việc bảo mật:</strong> Hệ thống tự động khóa/đăng xuất sau 15 phút không thao tác theo
            tiêu chuẩn bảo mật NFR-04.
        </div>
        <div>
            Địa chỉ IP: <code
                class="text-dark bg-white border px-2 py-0.5 rounded"><?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') ?></code>
        </div>
    </div>
</div>