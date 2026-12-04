<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Repositories\GiaoDichKhoRepository;

/**
 * Controller: Tìm kiếm giao dịch xuất nhập kho (Use Case 2.2.1).
 * Actor chính: Quản lý kho (QLK), quyền xem: QLK, BGD, LKH, NVK.
 */
class GiaoDichKhoController extends Controller
{
    private GiaoDichKhoRepository $repo;

    public function __construct()
    {
        $this->repo = new GiaoDichKhoRepository();
    }

    /**
     * Trích xuất và chuẩn hóa bộ lọc tra cứu từ GET
     */
    private function extractFilters(): array
    {
        return [
            'keyword'      => trim((string)$this->get('keyword', '')),
            'nguon'        => trim((string)$this->get('nguon', '')),
            'dich'         => trim((string)$this->get('dich', '')),
            'loaiGiaoDich' => trim((string)$this->get('loaiGiaoDich', '')),
            'maSKU'        => trim((string)$this->get('maSKU', '')),
            'maNhanVien'   => trim((string)$this->get('maNhanVien', '')),
            'trangThai'    => trim((string)$this->get('trangThai', '')),
            'tuNgay'       => trim((string)$this->get('tuNgay', '')),
            'denNgay'      => trim((string)$this->get('denNgay', '')),
        ];
    }

    /**
     * Màn hình tra cứu & danh sách lịch sử dịch chuyển kho (UC 2.1.1)
     */
    public function index(): void
    {
        Auth::requirePermission('giao-dich-kho', 'index');

        $filters = $this->extractFilters();

        if (!empty($filters['tuNgay']) && !empty($filters['denNgay']) && $filters['tuNgay'] > $filters['denNgay']) {
            Flash::error('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            $transactions = [];
        } else {
            $transactions = $this->repo->search($filters);
        }

        $filterQuery = http_build_query(array_filter($filters, static fn($v) => $v !== ''));
        $paged = \App\Helpers\PaginationHelper::paginateArray($transactions);

        $this->render('giao_dich_kho/index', [
            'pageTitle'    => 'Tra cứu lịch sử dịch chuyển kho',
            'filters'      => $filters,
            'filterQuery'  => $filterQuery,
            'transactions' => $paged['items'],
            'pagination'   => $paged['pagination'],
            'warehouses'   => $this->repo->getWarehouses(),
            'locations'    => $this->repo->getLocations(),
            'products'     => $this->repo->getProducts(),
            'employees'    => $this->repo->getEmployees(),
        ]);
    }

    /**
     * Xuất toàn bộ kết quả lọc ra file CSV/Excel (AF 8.1)
     */
    public function export(): void
    {
        Auth::requirePermission('giao-dich-kho', 'export');

        $filters = $this->extractFilters();
        $transactions = (!empty($filters['tuNgay']) && !empty($filters['denNgay']) && $filters['tuNgay'] > $filters['denNgay'])
            ? []
            : $this->repo->search($filters);

        $filename = 'lich_su_dich_chuyen_kho_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Mã giao dịch',
            'Thời gian',
            'Loại dịch chuyển',
            'Mã chứng từ',
            'Loại chứng từ',
            'Mã SKU',
            'Tên hàng hóa',
            'ĐVT',
            'Số lô',
            'Kho / Vị trí nguồn',
            'Kho / Vị trí đích',
            'Số lượng thay đổi',
            'Tồn trước',
            'Tồn sau',
            'Người thực hiện',
            'Trạng thái',
            'Ghi chú',
        ]);

        foreach ($transactions as $gd) {
            $meta = GiaoDichKhoRepository::describeMovement($gd);
            fputcsv($out, [
                '#' . $gd['maGiaoDich'],
                !empty($gd['ngayGiaoDich']) ? date('d/m/Y H:i', strtotime($gd['ngayGiaoDich'])) : '',
                $meta['loaiInfo']['label'],
                $gd['maChungTu'] ?? '',
                $meta['loaiChungTu'],
                $gd['maSKU'] ?? '',
                $gd['tenHang'] ?? '',
                $gd['donViTinh'] ?? '',
                $gd['soLo'] ?? ($gd['maLo'] ?? ''),
                $meta['nguon'],
                $meta['dich'],
                $gd['soLuongThayDoi'] ?? 0,
                $gd['tonTruocGiaoDich'] ?? 0,
                $gd['tonSauGiaoDich'] ?? 0,
                $gd['tenNhanVien'] ?? ($gd['maNhanVien'] ?? ''),
                $meta['trangThai'],
                $gd['ghiChu'] ?? '',
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Xem chi tiết một giao dịch kho (AF 8.2 giữ nguyên bộ lọc khi quay lại)
     */
    public function detail(): void
    {
        Auth::requirePermission('giao-dich-kho', 'detail');

        $filters = $this->extractFilters();
        $filterQuery = http_build_query(array_filter($filters, static fn($v) => $v !== ''));
        $backUrl = '?route=giao-dich-kho/index' . ($filterQuery !== '' ? '&' . $filterQuery : '');

        $id = (int)$this->get('id', 0);
        if ($id <= 0) {
            Flash::error('Mã giao dịch không hợp lệ.');
            $this->redirect($backUrl);
            return;
        }

        $transaction = $this->repo->findById($id);
        if (!$transaction) {
            Flash::error('Không tìm thấy giao dịch kho tương ứng.');
            $this->redirect($backUrl);
            return;
        }

        $this->render('giao_dich_kho/detail', [
            'pageTitle'   => 'Chi tiết dịch chuyển kho #' . $id,
            'transaction' => $transaction,
            'backUrl'     => $backUrl,
        ]);
    }
}