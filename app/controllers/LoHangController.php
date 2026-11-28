<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Repositories\LoHangRepository;

/**
 * Controller tra cứu thông tin theo lô.
 * Quyền xem: LKH, QLK, BGD.
 * Chức năng chỉ đọc dữ liệu.
 */
class LoHangController extends Controller
{
    private const MODULE = 'tra-cuu-lo';

    private LoHangRepository $repo;

    public function __construct()
    {
        $this->repo = new LoHangRepository();
    }

    /**
     * Danh sách và bộ lọc tra cứu lô hàng.
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'maLo'              => trim((string)$this->get('maLo', '')),
            'maSKU'             => trim((string)$this->get('maSKU', '')),
            'tenHang'           => trim((string)$this->get('tenHang', '')),
            'ngayNhapTu'        => trim((string)$this->get('ngayNhapTu', '')),
            'ngayNhapDen'       => trim((string)$this->get('ngayNhapDen', '')),
            'ngaySanXuatTu'     => trim((string)$this->get('ngaySanXuatTu', '')),
            'ngaySanXuatDen'    => trim((string)$this->get('ngaySanXuatDen', '')),
            'hanTu'             => trim((string)$this->get('hanTu', '')),
            'hanDen'            => trim((string)$this->get('hanDen', '')),
            'nguonLo'           => trim((string)$this->get('nguonLo', '')),
            'trangThaiChatLuong' => trim((string)$this->get('trangThaiChatLuong', '')),
            'trangThai'         => trim((string)$this->get('trangThai', '')),
        ];

        $errors = [];

        $dateKeys = [
            'ngayNhapTu',
            'ngayNhapDen',
            'ngaySanXuatTu',
            'ngaySanXuatDen',
            'hanTu',
            'hanDen',
        ];

        foreach ($dateKeys as $key) {
            if ($filters[$key] !== '') {
                $date = \DateTime::createFromFormat('!Y-m-d', $filters[$key]);

                if (!$date || $date->format('Y-m-d') !== $filters[$key]) {
                    $errors[] = 'Định dạng ngày tháng hoặc dữ liệu tìm kiếm không hợp lệ.';
                    break;
                }
            }
        }

        $datePairs = [
            ['ngayNhapTu', 'ngayNhapDen'],
            ['ngaySanXuatTu', 'ngaySanXuatDen'],
            ['hanTu', 'hanDen'],
        ];

        foreach ($datePairs as [$from, $to]) {
            if (
                $filters[$from] !== '' &&
                $filters[$to] !== '' &&
                $filters[$from] > $filters[$to]
            ) {
                $errors[] = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
            }
        }

        if (!in_array($filters['nguonLo'], ['', 'CO_PHIEU_NHAP', 'CHUA_XAC_DINH'], true)) {
            $errors[] = 'Điều kiện nguồn lô không hợp lệ.';
        }

        if (!in_array($filters['trangThaiChatLuong'], ['', 'CHO_KIEM', 'DAT', 'KHONG_DAT', 'CACH_LY'], true)) {
            $errors[] = 'Trạng thái chất lượng không hợp lệ.';
        }

        if (!in_array($filters['trangThai'], ['', 'HOAT_DONG', 'TAM_KHOA', 'DA_XUAT_HET', 'HUY'], true)) {
            $errors[] = 'Trạng thái lô không hợp lệ.';
        }

        $items = [];

        if (empty($errors)) {
            $items = $this->repo->getAll($filters);
        } else {
            Flash::error(implode('<br>', $errors));
        }

        $this->render('lo_hang/index', [
            'pageTitle' => 'Tra cứu thông tin theo lô',
            'items'     => $items,
            'filters'   => $filters,
        ]);
    }

    /**
     * Xem thông tin chi tiết của một lô.
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $maLo = trim((string)$this->get('id', ''));

        if ($maLo === '') {
            Flash::warning('Mã lô hàng không hợp lệ.');
            $this->redirect('?route=tra-cuu-lo/index');
            return;
        }

        $item = $this->repo->getById($maLo);

        if (!$item) {
            Flash::error("Không tìm thấy thông tin lô hàng {$maLo}.");
            $this->redirect('?route=tra-cuu-lo/index');
            return;
        }

        $this->render('lo_hang/detail', [
            'pageTitle' => "Chi tiết lô hàng {$maLo}",
            'item'      => $item,
        ]);
    }
}
