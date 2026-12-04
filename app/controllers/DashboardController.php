<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Repositories\DashboardRepository;
use App\Services\WorkflowNotificationService;

/**
 * Controller hiển thị Bảng điều khiển Tổng quan vận hành kho (Chuẩn KiotViet).
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $user = Auth::user();
        $role = $user['vaiTro'] ?? 'NVK';

        $repo = new DashboardRepository();
        $kpis = $repo->getOperationalKpis();
        $recentMovements = $repo->getRecentMovements(8);
        $alerts = $repo->getFefoAndLowStockAlerts(6);
        $workflowNotifications = WorkflowNotificationService::forUser($user);

        $this->render('dashboard/index', [
            'pageTitle'             => 'Tổng quan vận hành kho',
            'user'                  => $user,
            'role'                  => $role,
            'kpis'                  => $kpis,
            'recentMovements'       => $recentMovements,
            'alerts'                => $alerts,
            'workflowNotifications' => $workflowNotifications,
        ]);
    }
}
