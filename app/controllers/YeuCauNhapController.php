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

    /** Trạng thái hiển thị & lọc của Phiếu nhập kho */
    public const TRANG_THAI = [
        'CHO_QC'        => 'Chờ kiểm định QC',
        'CHO_DIEU_PHOI' => 'Chờ điều phối',
        'DA_DIEU_PHOI'  => 'Đã điều phối',
        'DA_NHAP'       => 'Hoàn thành',
        'KHONG_DAT'     => 'Không đạt QC',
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

        if ($this->get('export') === '1') {
            $rows = [];
            foreach ($items as $it) {
                $rows[] = [
                    $it['maPhieuNhap'] ?? '',
                    !empty($it['ngayLap']) ? date('d/m/Y H:i', strtotime($it['ngayLap'])) : '',
                    $it['tenKho'] ?? ($it['maKho'] ?? ''),
                    $it['tenNguoiLap'] ?? ($it['maNhanVienLap'] ?? ''),
                    $it['tenNhaCungCap'] ?? '',
                    $it['tongSoLuong'] ?? 0,
                    self::TRANG_THAI[$it['trangThai'] ?? ''] ?? ($it['trangThai'] ?? ''),
                ];
            }
            \App\Helpers\PaginationHelper::exportCsv(
                'phieu_nhap_kho_' . date('Ymd_His') . '.csv',
                ['Mã phiếu nhập', 'Ngày lập', 'Kho tiếp nhận', 'Người lập', 'Nhà cung cấp', 'Tổng SL', 'Trạng thái'],
                $rows
            );
        }

        $paged = \App\Helpers\PaginationHelper::paginateArray($items);

        $this->render('yeu_cau_nhap/index', [
            'pageTitle'     => 'Phiếu nhập kho',
            'items'         => $paged['items'],
            'pagination'    => $paged['pagination'],
            'filters'       => $filters,
            'hasError'      => !empty($errors),
            'daTimKiem'     => $daTimKiem,
            'warehouses'    => $this->repo->getWarehouses(),
            'requesters'    => $this->repo->getRequesters(),
            'trangThaiList' => self::TRANG_THAI,
            'canCreate'     => Auth::can(self::MODULE, 'create') && in_array(Auth::role(), ['LKH', 'QLK', 'QTV'], true),
            'isPlanRole'    => Auth::role() === 'LKH',
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission(self::MODULE, 'create');
        Auth::requireRole(['LKH', 'QLK', 'QTV']);
        $dndpRepo = new \App\Repositories\DeNghiDieuPhoiRepository();
        $catalogs = $dndpRepo->catalogs();

        if ($this->isPost()) {
            if (!$this->validateCsrf()) {
                $this->redirect('?route=yeu-cau-nhap/create');
                return;
            }
            try {
                $u = Auth::user();
                $id = $this->repo->createInboundReceipt($this->post(), (string) ($u['maNhanVien'] ?? ''));
                Flash::success("Đã lập phiếu nhập kho {$id} và gửi sang bộ phận QA/QC kiểm định.");
                $this->redirect('?route=yeu-cau-nhap/detail&id=' . urlencode($id));
                return;
            } catch (\DomainException|\InvalidArgumentException $e) {
                Flash::error($e->getMessage());
            } catch (\Throwable $e) {
                error_log('Lập phiếu nhập kho: ' . $e->getMessage());
                Flash::error('Không thể lưu phiếu nhập kho. Vui lòng thử lại.');
            }
        }

        $this->render('yeu_cau_nhap/create', array_merge($catalogs, [
            'pageTitle'  => 'Lập phiếu nhập kho',
            'old'        => $this->post(),
            'isPlanRole' => Auth::role() === 'LKH',
            'transfers'  => $this->repo->getActiveTransfersForInbound(),
        ]));
    }

    /**
     * B7-B8: Hiển thị chi tiết phiếu nhập kho (thông tin chung + danh sách hàng hóa + thao tác hoàn tất).
     */
    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');

        $ma = trim((string)$this->get('id', ''));
        if ($ma === '') {
            Flash::warning('Mã phiếu nhập kho không hợp lệ.');
            $this->redirect('?route=yeu-cau-nhap/index');
            return;
        }

        $don = $this->repo->findByMa($ma);
        if (!$don) {
            Flash::error(Messages::YCN_EXC_6_1_NOT_FOUND . " ({$ma})");
            $this->redirect('?route=yeu-cau-nhap/index');
            return;
        }

        $allBins = $this->repo->getActiveBins();
        $whBins = array_values(array_filter($allBins, static fn($b) => $b['maKho'] === $don['maKho']));

        $this->render('yeu_cau_nhap/detail', [
            'pageTitle'     => "Chi tiết phiếu nhập kho: {$ma}",
            'don'           => $don,
            'trangThaiList' => self::TRANG_THAI,
            'whBins'        => $whBins,
            'canDispatch'   => Auth::can('dieu-phoi', 'create') && Auth::role() === 'QLK',
            'canComplete'   => Auth::can(self::MODULE, 'complete') && in_array(Auth::role(), ['NVK', 'QLK', 'QTV'], true),
            'canQc'         => Auth::role() === 'QC',
            'isPlanRole'    => Auth::role() === 'LKH',
        ]);
    }

    public function complete(): void
    {
        Auth::requirePermission(self::MODULE, 'complete');
        Auth::requireRole(['NVK', 'QLK', 'QTV']);
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=yeu-cau-nhap/index');
            return;
        }
        $ma = trim((string) $this->post('maPhieuNhap', ''));
        $bins = (array) $this->post('bins', []);
        $u = Auth::user();
        try {
            $this->repo->completeInboundReceipt($ma, (string) ($u['maNhanVien'] ?? ''), $bins);
            Flash::success("Hoàn tất nhập kho phiếu {$ma}. Tồn kho thực tế đã được cập nhật.");
        } catch (\DomainException|\InvalidArgumentException $e) {
            Flash::error($e->getMessage());
        } catch (\Throwable $e) {
            error_log('Hoàn tất nhập kho: ' . $e->getMessage());
            Flash::error('Không thể hoàn tất nhập kho. Vui lòng thử lại.');
        }
        $this->redirect('?route=yeu-cau-nhap/detail&id=' . urlencode($ma));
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

        $allowedExtra = ['CHO_DIEU_PHOI', 'DA_DIEU_PHOI'];
        if ($f['trangThai'] !== '' && !array_key_exists($f['trangThai'], self::TRANG_THAI) && !in_array($f['trangThai'], $allowedExtra, true)) {
            $errors[] = 'Trạng thái phiếu nhập kho không hợp lệ.';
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
