<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Helpers\PaginationHelper;
use App\Repositories\BaoCaoRepository;

/**
 * Controller: Báo cáo tổng hợp Xuất - Nhập - Tồn.
 */
class BaoCaoController extends Controller
{
    private const MODULE = 'bao-cao';
    private BaoCaoRepository $repo;

    public function __construct()
    {
        $this->repo = new BaoCaoRepository();
    }

    public function xuatNhap(): void
    {
        Auth::requirePermission(self::MODULE, 'xuat-nhap');

        $filters = [
            'maKho'    => trim((string)$this->get('maKho', '')),
            'loaiHang' => trim((string)$this->get('loaiHang', '')),
            'keyword'  => trim((string)$this->get('keyword', '')),
            'tuNgay'   => trim((string)$this->get('tuNgay', date('Y-m-01'))),
            'denNgay'  => trim((string)$this->get('denNgay', date('Y-m-d'))),
        ];

        if ($filters['tuNgay'] !== '' && $filters['denNgay'] !== '' && $filters['tuNgay'] > $filters['denNgay']) {
            Flash::error('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            $allRows = [];
        } else {
            $allRows = $this->repo->getXuatNhapTonSummary($filters);
        }

        if ($this->get('export') === '1') {
            $csvRows = [];
            foreach ($allRows as $r) {
                $csvRows[] = [
                    $r['maSKU'],
                    $r['tenHang'],
                    $r['donViTinh'],
                    $r['tonDauKy'],
                    $r['nhapKy'],
                    $r['xuatKy'],
                    $r['tonCuoiKy'],
                    $r['soLuot'],
                ];
            }
            PaginationHelper::exportCsv(
                'bao_cao_xuat_nhap_ton_' . date('Ymd_His') . '.csv',
                ['Mã SKU', 'Tên hàng hóa', 'ĐVT', 'Tồn đầu kỳ', 'Tổng nhập trong kỳ', 'Tổng xuất trong kỳ', 'Tồn cuối kỳ', 'Số lượt giao dịch'],
                $csvRows
            );
        }

        $totals = [
            'tonDauKy'  => 0.0,
            'nhapKy'    => 0.0,
            'xuatKy'    => 0.0,
            'tonCuoiKy' => 0.0,
            'soLuot'    => 0,
        ];
        foreach ($allRows as $r) {
            $totals['tonDauKy']  += (float)$r['tonDauKy'];
            $totals['nhapKy']    += (float)$r['nhapKy'];
            $totals['xuatKy']    += (float)$r['xuatKy'];
            $totals['tonCuoiKy'] += (float)$r['tonCuoiKy'];
            $totals['soLuot']    += (int)$r['soLuot'];
        }

        $paged = PaginationHelper::paginateArray($allRows);

        $this->render('bao_cao/xuat_nhap', [
            'pageTitle'  => 'Báo cáo tổng hợp xuất nhập tồn',
            'filters'    => $filters,
            'rows'       => $paged['items'],
            'pagination' => $paged['pagination'],
            'totals'     => $totals,
            'warehouses' => $this->repo->getWarehouses(),
        ]);
    }
}
