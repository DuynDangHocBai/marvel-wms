<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Helpers\PaginationHelper;
use App\Repositories\NhatKyRepository;

/**
 * Controller: Nhật ký hệ thống & Lịch sử phê duyệt (Read-only: BGD, QTV).
 */
class NhatKyController extends Controller
{
    private const MODULE = 'nhat-ky';
    private NhatKyRepository $repo;

    public function __construct()
    {
        $this->repo = new NhatKyRepository();
    }

    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'keyword'    => trim((string)$this->get('keyword', '')),
            'maTaiKhoan' => trim((string)$this->get('maTaiKhoan', '')),
            'phanHe'     => trim((string)$this->get('phanHe', '')),
            'tuNgay'     => trim((string)$this->get('tuNgay', '')),
            'denNgay'    => trim((string)$this->get('denNgay', '')),
        ];

        if ($filters['tuNgay'] !== '' && $filters['denNgay'] !== '' && $filters['tuNgay'] > $filters['denNgay']) {
            Flash::error('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            $allLogs = [];
        } else {
            $allLogs = $this->repo->search($filters);
        }

        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($allLogs as $log) {
                $meta = NhatKyRepository::describeLog($log);
                $actor = !empty($log['hoTen'])
                    ? $log['hoTen'] . (!empty($log['vaiTro']) ? ' (' . $log['vaiTro'] . ')' : '')
                    : ($log['tenDangNhap'] ?? 'Hệ thống');
                $rows[] = [
                    '#' . $log['maNhatKy'],
                    !empty($log['thoiGianThucHien']) ? date('d/m/Y H:i', strtotime($log['thoiGianThucHien'])) : '',
                    $actor,
                    $meta['phanHe'],
                    $meta['action']['label'],
                    $meta['docCode'],
                    $log['noiDungThayDoi'] ?? '',
                    $log['diaChiIP'] ?? '',
                    $meta['statusOk'] ? 'Thành công' : 'Thất bại',
                ];
            }
            PaginationHelper::exportCsv(
                'nhat_ky_he_thong_' . date('Ymd_His') . '.csv',
                ['Mã log', 'Thời gian', 'Người thực hiện', 'Phân hệ', 'Hành động', 'Chứng từ / Đối tượng', 'Nội dung chi tiết', 'IP', 'Trạng thái'],
                $rows
            );
        }

        $paged = PaginationHelper::paginateArray($allLogs);

        $this->render('nhat_ky/index', [
            'pageTitle'  => 'Lịch sử phê duyệt & Nhật ký hệ thống',
            'filters'    => $filters,
            'logs'       => $paged['items'],
            'pagination' => $paged['pagination'],
            'users'      => $this->repo->getUsers(),
        ]);
    }

    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');
        $id = (int)$this->get('id', 0);
        if ($id <= 0) {
            $this->redirect('?route=nhat-ky/index');
            return;
        }
        $log = $this->repo->findById($id);
        if (!$log) {
            Flash::error("Không tìm thấy bản ghi nhật ký #{$id}.");
            $this->redirect('?route=nhat-ky/index');
            return;
        }
        $this->render('nhat_ky/detail', [
            'pageTitle' => "Chi tiết nhật ký #{$id}",
            'log'       => $log,
        ]);
    }
}
