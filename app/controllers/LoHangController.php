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

        $dateType = trim((string)$this->get('dateType', 'HAN_SU_DUNG'));
        if (!in_array($dateType, ['HAN_SU_DUNG', 'NGAY_NHAP', 'NGAY_SAN_XUAT'], true)) {
            $dateType = 'HAN_SU_DUNG';
        }
        $tuNgay = trim((string)$this->get('tuNgay', ''));
        $denNgay = trim((string)$this->get('denNgay', ''));

        $filters = [
            'keyword'            => trim((string)$this->get('keyword', '')),
            'maLo'               => trim((string)$this->get('maLo', '')),
            'maSKU'              => trim((string)$this->get('maSKU', '')),
            'tenHang'            => trim((string)$this->get('tenHang', '')),
            'dateType'           => $dateType,
            'tuNgay'             => $tuNgay,
            'denNgay'            => $denNgay,
            'ngayNhapTu'         => trim((string)$this->get('ngayNhapTu', '')),
            'ngayNhapDen'        => trim((string)$this->get('ngayNhapDen', '')),
            'ngaySanXuatTu'      => trim((string)$this->get('ngaySanXuatTu', '')),
            'ngaySanXuatDen'     => trim((string)$this->get('ngaySanXuatDen', '')),
            'hanTu'              => trim((string)$this->get('hanTu', '')),
            'hanDen'             => trim((string)$this->get('hanDen', '')),
            'nguonLo'            => trim((string)$this->get('nguonLo', '')),
            'trangThaiChatLuong' => trim((string)$this->get('trangThaiChatLuong', '')),
            'trangThai'          => trim((string)$this->get('trangThai', '')),
        ];

        // Ánh xạ bộ lọc thời gian gọn (dateType + tuNgay/denNgay) sang các trường chi tiết tương thích
        if ($tuNgay !== '' || $denNgay !== '') {
            if ($dateType === 'NGAY_NHAP') {
                if ($filters['ngayNhapTu'] === '') {
                    $filters['ngayNhapTu'] = $tuNgay;
                }
                if ($filters['ngayNhapDen'] === '') {
                    $filters['ngayNhapDen'] = $denNgay;
                }
            } elseif ($dateType === 'NGAY_SAN_XUAT') {
                if ($filters['ngaySanXuatTu'] === '') {
                    $filters['ngaySanXuatTu'] = $tuNgay;
                }
                if ($filters['ngaySanXuatDen'] === '') {
                    $filters['ngaySanXuatDen'] = $denNgay;
                }
            } else {
                if ($filters['hanTu'] === '') {
                    $filters['hanTu'] = $tuNgay;
                }
                if ($filters['hanDen'] === '') {
                    $filters['hanDen'] = $denNgay;
                }
            }
        }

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

        $allowedNguonLo = ['', 'CO_PHIEU_NHAP', 'CHUA_XAC_DINH', 'MUA_NCC', 'SAN_XUAT', 'TRA_VE'];
        if (!in_array($filters['nguonLo'], $allowedNguonLo, true)) {
            $errors[] = 'Điều kiện nguồn lô không hợp lệ.';
        }

        if (!in_array($filters['trangThaiChatLuong'], ['', 'CHO_KIEM', 'DAT', 'KHONG_DAT', 'CACH_LY'], true)) {
            $errors[] = 'Trạng thái chất lượng không hợp lệ.';
        }

        $allowedTrangThai = ['', 'HOAT_DONG', 'TAM_KHOA', 'DA_XUAT_HET', 'HUY', 'SAP_HET_HAN', 'HET_HAN'];
        if (!in_array($filters['trangThai'], $allowedTrangThai, true)) {
            $errors[] = 'Trạng thái lô không hợp lệ.';
        }

        if ($this->get('export') === '1' && empty($errors)) {
            $allItems = $this->repo->getAll($filters);
            $qualityLabels = ['CHO_KIEM' => 'Chờ kiểm định', 'DAT' => 'Đạt', 'KHONG_DAT' => 'Không đạt', 'CACH_LY' => 'Cách ly'];
            $statusLabels = ['HOAT_DONG' => 'Hoạt động', 'TAM_KHOA' => 'Khóa / Cách ly', 'DA_XUAT_HET' => 'Ngừng hoạt động', 'HUY' => 'Ngừng hoạt động'];
            $rows = [];
            foreach ($allItems as $it) {
                $ton = (float)($it['soLuongTon'] ?? 0);
                $rows[] = [
                    $it['maLo'] ?? '',
                    $it['soLo'] ?? '',
                    $it['maSKU'] ?? '',
                    $it['tenHang'] ?? '',
                    $ton,
                    $it['donViTinh'] ?? '',
                    !empty($it['ngayHetHan']) ? date('d/m/Y', strtotime($it['ngayHetHan'])) : '—',
                    $ton > 0 ? ($it['danhSachKho'] ?: 'Chưa có vị trí') : 'Đã xuất hết',
                    $ton > 0 ? ($it['danhSachViTri'] ?: '—') : '—',
                    $qualityLabels[$it['trangThaiChatLuong'] ?? ''] ?? ($it['trangThaiChatLuong'] ?? ''),
                    $statusLabels[$it['trangThai'] ?? ''] ?? ($it['trangThai'] ?? ''),
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'danh_sach_lo_hang_' . date('Ymd_His') . '.csv',
                ['Mã lô', 'Số lô', 'Mã SKU', 'Tên mặt hàng', 'Số lượng tồn', 'ĐVT', 'Hạn sử dụng', 'Kho lưu trữ', 'Vị trí', 'Chất lượng', 'Trạng thái'],
                $rows
            );
        }

        $items = [];
        $pagination = \App\Helpers\PaginationHelper::make(0);

        if (empty($errors)) {
            $paged = $this->repo->getAllPaginated($filters);
            $items = $paged['items'];
            $pagination = $paged['pagination'];
        } else {
            Flash::error(implode('; ', $errors));
        }

        $this->render('lo_hang/index', [
            'pageTitle'  => 'Tra cứu thông tin theo lô',
            'items'      => $items,
            'pagination' => $pagination,
            'filters'    => $filters,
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
