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
     * Màn hình tìm kiếm & danh sách giao dịch kho
     */
    public function index(): void
    {
        Auth::requireRole(['QLK', 'BGD', 'LKH', 'NVK']);

        $filters = [
            'keyword'      => trim((string)$this->get('keyword', '')),
            'loaiGiaoDich' => trim((string)$this->get('loaiGiaoDich', '')),
            'maKho'        => trim((string)$this->get('maKho', '')),
            'maSKU'        => trim((string)$this->get('maSKU', '')),
            'tuNgay'       => trim((string)$this->get('tuNgay', '')),
            'denNgay'      => trim((string)$this->get('denNgay', '')),
        ];

        if (!empty($filters['tuNgay']) && !empty($filters['denNgay']) && $filters['tuNgay'] > $filters['denNgay']) {
            Flash::error('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            $transactions = [];
        } else {
            $transactions = $this->repo->search($filters);
        }

        $summary = [
            'tongGiaoDich' => count($transactions),
            'tongNhap'     => 0.0,
            'tongXuat'     => 0.0,
        ];

        foreach ($transactions as $row) {
            $qty = (float)($row['soLuongThayDoi'] ?? 0);
            if ($row['loaiGiaoDich'] === 'NHAP' || $qty > 0) {
                $summary['tongNhap'] += abs($qty);
            } elseif ($row['loaiGiaoDich'] === 'XUAT' || $qty < 0) {
                $summary['tongXuat'] += abs($qty);
            }
        }

        $this->render('giao_dich_kho/index', [
            'pageTitle'    => 'Tìm kiếm giao dịch xuất nhập kho',
            'filters'      => $filters,
            'transactions' => $transactions,
            'summary'      => $summary,
            'warehouses'   => $this->repo->getWarehouses(),
            'products'     => $this->repo->getProducts(),
        ]);
    }

    /**
     * Xem chi tiết một giao dịch kho
     */
    public function detail(): void
    {
        Auth::requireRole(['QLK', 'BGD', 'LKH', 'NVK']);

        $id = (int)$this->get('id', 0);
        if ($id <= 0) {
            Flash::error('Mã giao dịch không hợp lệ.');
            $this->redirect('?route=giao-dich-kho/index');
            return;
        }

        $transaction = $this->repo->findById($id);
        if (!$transaction) {
            Flash::error('Không tìm thấy giao dịch kho tương ứng.');
            $this->redirect('?route=giao-dich-kho/index');
            return;
        }

        $this->render('giao_dich_kho/detail', [
            'pageTitle'   => 'Chi tiết giao dịch kho #' . $id,
            'transaction' => $transaction,
        ]);
    }
}