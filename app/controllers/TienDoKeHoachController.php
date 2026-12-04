<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Helpers\PaginationHelper;
use App\Repositories\TienDoKeHoachRepository;

/**
 * Controller: Tra cứu tiến độ kế hoạch sản xuất (UC 2.5.1 - Read-only).
 */
class TienDoKeHoachController extends Controller
{
    private const MODULE = 'tien-do-ke-hoach';
    private TienDoKeHoachRepository $repo;

    public function __construct()
    {
        $this->repo = new TienDoKeHoachRepository();
    }

    private function extractFilters(): array
    {
        return [
            'maKeHoach' => trim((string)$this->get('maKeHoach', '')),
            'maXuong'   => trim((string)$this->get('maXuong', '')),
            'tuNgay'    => trim((string)$this->get('tuNgay', '')),
            'denNgay'   => trim((string)$this->get('denNgay', '')),
            'trangThai' => trim((string)$this->get('trangThai', '')),
        ];
    }

    /**
     * Màn hình tra cứu & danh sách tiến độ kế hoạch sản xuất.
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = $this->extractFilters();
        $isSearching = $this->get('search') === '1';
        $showAll = $this->get('all') === '1';
        $hasAnyFilter = count(array_filter($filters, static fn($v) => $v !== '')) > 0;
        $emptyFilterWarning = false;

        if ($isSearching && !$hasAnyFilter && !$showAll) {
            // AF 3.1: Không nhập/chọn tiêu chí nào mà bấm Tìm kiếm
            $emptyFilterWarning = true;
            $items = [];
        } elseif (!empty($filters['tuNgay']) && !empty($filters['denNgay']) && $filters['tuNgay'] > $filters['denNgay']) {
            Flash::error('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            $items = [];
        } else {
            $items = $this->repo->search($filters);
        }

        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($items as $it) {
                $prog = $it['progress'];
                $pctStr = $prog['state'] === 'OK'
                    ? $prog['percent'] . '%'
                    : ($prog['state'] === 'ZERO_PLAN' ? 'N/A (SL=0)' : '0% (Chưa thực hiện)');
                $rows[] = [
                    $it['maKeHoach'],
                    date('d/m/Y', strtotime($it['ngayBatDau'])) . ' - ' . date('d/m/Y', strtotime($it['ngayHoanThanh'])),
                    $it['tenXuong'],
                    $it['slKeHoach'],
                    $it['slDaThucHien'],
                    $pctStr,
                    $it['trangThaiTienDo']['label'],
                ];
            }
            PaginationHelper::exportCsv(
                'tien_do_ke_hoach_san_xuat_' . date('Ymd_His') . '.csv',
                ['Mã kế hoạch', 'Thời gian', 'Xưởng sản xuất', 'SL kế hoạch', 'SL đã thực hiện', 'Tỷ lệ tiến độ', 'Trạng thái'],
                $rows
            );
        }

        $paged = PaginationHelper::paginateArray($items);
        $filterQuery = http_build_query(array_filter(array_merge($filters, $showAll ? ['all' => '1'] : []), static fn($v) => $v !== ''));

        $this->render('tien_do_ke_hoach/index', [
            'pageTitle'          => 'Tra cứu tiến độ kế hoạch sản xuất',
            'filters'            => $filters,
            'filterQuery'        => $filterQuery,
            'emptyFilterWarning' => $emptyFilterWarning,
            'items'              => $paged['items'],
            'pagination'         => $paged['pagination'],
            'workshops'          => $this->repo->getWorkshops(),
        ]);
    }

    /**
     * Màn hình chi tiết & tính toán tiến độ kế hoạch sản xuất (Bước 9, AF 8.1, AF 9.1).
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $filters = $this->extractFilters();
        $extra = $this->get('all') === '1' ? ['all' => '1'] : [];
        $filterQuery = http_build_query(array_filter(array_merge($filters, $extra), static fn($v) => $v !== ''));
        $backUrl = '?route=tien-do-ke-hoach/index' . ($filterQuery !== '' ? '&' . $filterQuery : '');

        $id = trim((string)$this->get('id', ''));
        if ($id === '') {
            Flash::warning('Mã kế hoạch sản xuất không hợp lệ.');
            $this->redirect($backUrl);
            return;
        }

        $plan = $this->repo->findDetail($id);
        if (!$plan) {
            Flash::error("Không tìm thấy kế hoạch sản xuất {$id}.");
            $this->redirect($backUrl);
            return;
        }

        $this->render('tien_do_ke_hoach/detail', [
            'pageTitle' => "Tiến độ kế hoạch sản xuất: {$id}",
            'plan'      => $plan,
            'backUrl'   => $backUrl,
        ]);
    }
}
