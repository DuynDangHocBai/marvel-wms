<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Config\Messages;
use App\Repositories\YeuCauNhapRepository;

/**
 * Controller: Tìm kiếm đơn yêu cầu nhập kho (Cao Xuân Nguyên)
 * Actor chính: Quản lý kho (QLK) - Use Case chỉ đọc.
 */
class YeuCauNhapController extends Controller
{
    private const MODULE = 'yeu-cau-nhap';

    /** Trạng thái hợp lệ của đơn yêu cầu nhập (phieu_nhap_kho.trangThai) */
    public const TRANG_THAI = [
        'CHO_DIEU_PHOI' => 'Chờ điều phối',
        'DA_DIEU_PHOI'  => 'Đã điều phối',
        'DA_NHAP'       => 'Đã nhập kho',
        'HUY'           => 'Đã hủy',
    ];

    private YeuCauNhapRepository $repo;

    public function __construct()
    {
        $this->repo = new YeuCauNhapRepository();
    }

    /**
     * B1-B6: Hiển thị giao diện tìm kiếm + danh sách đơn phù hợp điều kiện.
     */
    public function index(): void
    {
        Auth::requirePermission(self::MODULE, 'index');

        $filters = [
            'maDon'       => trim((string)$this->get('maDon', '')),
            'maKho'       => trim((string)$this->get('maKho', '')),
            'nguoiYeuCau' => trim((string)$this->get('nguoiYeuCau', '')),
            'tuNgay'      => trim((string)$this->get('tuNgay', '')),
            'denNgay'     => trim((string)$this->get('denNgay', '')),
            'trangThai'   => trim((string)$this->get('trangThai', '')),
        ];
        $daTimKiem = $this->get('search') !== null;

        // B5: Kiểm tra tính hợp lệ của điều kiện tìm kiếm
        $errors = $this->validateFilters($filters);

        $items = [];
        if (!empty($errors)) {
            // Exception 5.1: Điều kiện tìm kiếm không hợp lệ -> quay lại B3
            Flash::error(Messages::YCN_EXC_5_1_INVALID . ' ' . implode(' ', $errors));
        } else {
            $items = $this->repo->search($filters);
            // Exception 6.1: Không tìm thấy đơn yêu cầu
            if ($daTimKiem && empty($items)) {
                Flash::warning(Messages::YCN_EXC_6_1_NOT_FOUND);
            }
        }

        $this->render('yeu_cau_nhap/index', [
            'pageTitle'   => 'Tìm kiếm đơn yêu cầu nhập kho',
            'items'       => $items,
            'filters'     => $filters,
            'hasError'    => !empty($errors),
            'daTimKiem'   => $daTimKiem,
            'warehouses'  => $this->repo->getWarehouses(),
            'requesters'  => $this->repo->getRequesters(),
            'trangThaiList' => self::TRANG_THAI,
        ]);
    }

    /**
     * B7-B8: Hiển thị chi tiết đơn yêu cầu (thông tin chung + danh sách hàng hóa cần nhập).
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $ma = trim((string)$this->get('id', ''));
        if ($ma === '') {
            Flash::warning('Mã đơn yêu cầu nhập kho không hợp lệ.');
            $this->redirect('?route=yeu-cau-nhap/index');
            return;
        }

        $don = $this->repo->findByMa($ma);
        if (!$don) {
            Flash::error(Messages::YCN_EXC_6_1_NOT_FOUND . " ({$ma})");
            $this->redirect('?route=yeu-cau-nhap/index');
            return;
        }

        $this->render('yeu_cau_nhap/detail', [
            'pageTitle'     => "Chi tiết đơn yêu cầu nhập {$ma}",
            'don'           => $don,
            'trangThaiList' => self::TRANG_THAI,
        ]);
    }

    /**
     * Kiểm tra điều kiện tìm kiếm, trả về danh sách lỗi (rỗng nếu hợp lệ).
     */
    private function validateFilters(array $f): array
    {
        $errors = [];

        if ($f['maDon'] !== '' && !preg_match('/^[A-Za-z0-9_\-]{1,30}$/', $f['maDon'])) {
            $errors[] = 'Mã đơn yêu cầu chỉ gồm chữ, số, dấu "-" hoặc "_" (tối đa 30 ký tự).';
        }

        $tu = $this->parseDate($f['tuNgay']);
        $den = $this->parseDate($f['denNgay']);
        if ($f['tuNgay'] !== '' && $tu === null) {
            $errors[] = 'Ngày bắt đầu không đúng định dạng.';
        }
        if ($f['denNgay'] !== '' && $den === null) {
            $errors[] = 'Ngày kết thúc không đúng định dạng.';
        }
        if ($tu && $den && $tu > $den) {
            $errors[] = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
        }

        if ($f['trangThai'] !== '' && !array_key_exists($f['trangThai'], self::TRANG_THAI)) {
            $errors[] = 'Trạng thái đơn yêu cầu không hợp lệ.';
        }

        return $errors;
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($d && $d->format('Y-m-d') === $value) ? $d : null;
    }
}
