<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Repositories\DeNghiDieuPhoiRepository;

/** Kế hoạch lập đề nghị; QC kiểm hàng trả; QLK quyết định tạo phiếu nhập và phát lệnh. */
final class DeNghiDieuPhoiController extends Controller
{
    private const MODULE='de-nghi-dieu-phoi';
    private DeNghiDieuPhoiRepository $repo;
    public function __construct() { $this->repo=new DeNghiDieuPhoiRepository(); }

    public function index(): void
    {
        Auth::requirePermission(self::MODULE,'index');
        $filters = [
            'keyword' => trim((string)$this->get('keyword', '')),
            'maKho' => trim((string)$this->get('maKho', '')),
            'trangThai' => trim((string)$this->get('trangThai', '')),
            'tu_ngay' => trim((string)$this->get('tu_ngay', '')),
            'den_ngay' => trim((string)$this->get('den_ngay', '')),
        ];
        try {
            $items = $this->repo->lists($filters);
            $warehouses = $this->repo->catalogs()['warehouse'] ?? [];
        } catch (\Throwable $e) {
            error_log('Đề nghị điều phối: '.$e->getMessage());
            $items = [];
            $warehouses = [];
            Flash::error('Không đọc được đề nghị. Hãy chạy migration trước.');
        }
        $paged = \App\Helpers\PaginationHelper::paginateArray($items);
        $this->render('de_nghi_dieu_phoi/index',[
            'pageTitle'=>'Đề nghị nhập kho & điều phối',
            'items'=>$paged['items'],
            'pagination'=>$paged['pagination'],
            'filters'=>$filters,
            'warehouses'=>$warehouses,
            'canPlan'=>Auth::role()==='LKH',
            'canCreate'=>Auth::can(self::MODULE, 'create') && in_array(Auth::role(), ['LKH', 'QLK', 'QTV'], true),
            'canQc'=>Auth::role()==='QC',
            'canApprove'=>Auth::can('dieu-phoi','create') && Auth::role()==='QLK',
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission(self::MODULE,'create');
        Auth::requireRole(['LKH', 'QLK', 'QTV']);
        try { $cat=$this->repo->catalogs(); }
        catch (\Throwable $e) { error_log($e->getMessage()); Flash::error('Không tải được danh mục hoặc chưa chạy migration.'); $this->redirect('?route=de-nghi-dieu-phoi/index'); return; }
        if ($this->isPost()) {
            if (!$this->validateCsrf()) { $this->redirect('?route=de-nghi-dieu-phoi/create'); return; }
            try {
                $u=Auth::user();
                $id=$this->repo->create($this->post(),(string)($u['maNhanVien']??''));
                Flash::success('Đã lập đề nghị '.$id.'; QLK chưa phát lệnh. Tất cả đề nghị phải chờ QC kiểm định trước khi chuyển đến QLK.');
                $this->redirect('?route=de-nghi-dieu-phoi/index'); return;
            } catch (\DomainException|\InvalidArgumentException $e) { Flash::error($e->getMessage()); }
              catch (\Throwable $e) { error_log('Tạo đề nghị điều phối: '.$e->getMessage()); Flash::error('Không thể lưu. Kiểm tra cấu trúc database và log.'); }
        }
        $this->render('de_nghi_dieu_phoi/create',array_merge($cat,[
            'pageTitle'=>'Lập đề nghị nhập kho & điều phối',
            'old'=>$this->post(),
            'isPlanRole'=>Auth::role()==='LKH',
        ]));
    }

    public function detail(): void
    {
        Auth::requirePermission(self::MODULE, 'detail');
        $id = trim((string) $this->get('id', $this->get('ma', '')));
        if ($id === '') {
            Flash::warning('Mã đề nghị nhập kho không hợp lệ.');
            $this->redirect('?route=de-nghi-dieu-phoi/index');
            return;
        }
        $item = $this->repo->findDetail($id);
        if (!$item) {
            Flash::error("Không tìm thấy đề nghị nhập kho {$id}.");
            $this->redirect('?route=de-nghi-dieu-phoi/index');
            return;
        }
        $this->render('de_nghi_dieu_phoi/detail', [
            'pageTitle' => "Chi tiết đề nghị {$id}",
            'item' => $item,
            'canPlan' => Auth::role() === 'LKH',
            'canQc' => Auth::role() === 'QC',
            'canApprove' => Auth::can('dieu-phoi', 'create') && Auth::role() === 'QLK',
        ]);
    }

    /** Route cũ: điều hướng sang hộp thư QC để không duyệt thiếu thông tin lượng thực kiểm. */
    public function qc(): void
    {
        Auth::requireRole(['QC']);
        Flash::error('Vui lòng mở Phiếu chờ QC duyệt để kiểm định theo số lượng và ghi biên bản đầy đủ.');
        $this->redirect('?route=kiem-dinh-qc/index');
    }

    public function approve(): void
    {
        Auth::requirePermission('dieu-phoi','create');
        Auth::requireRole(['QLK']);
        if (!$this->isPost() || !$this->validateCsrf()) { $this->redirect('?route=de-nghi-dieu-phoi/index'); return; }
        $u=Auth::user();
        try {
            $decision=(string)$this->post('quyetDinh', $this->post('decision', ''));
            $out=$this->repo->approve((string)$this->post('maDeNghi',''),(string)($u['maNhanVien']??''),
                $decision,trim((string)$this->post('yKienQLK','')));
            if ($out) {
                Flash::success('QLK đã duyệt và lập phiếu nhập '.$out['maPhieuNhap'].'. Kiểm tra kệ/tầng/ô trước khi PHÁT lệnh điều phối.');
                $this->redirect('?route=dieu-phoi/create&req_id='.urlencode($out['maPhieuNhap']).'&kho_id='.urlencode($out['maKho']));
                return;
            }
            Flash::success('QLK đã từ chối đề nghị. Không phát sinh phiếu nhập hoặc lệnh điều phối.');
        } catch (\DomainException|\InvalidArgumentException $e) { Flash::error($e->getMessage()); }
          catch (\Throwable $e) { error_log('QLK duyệt nhập: '.$e->getMessage()); Flash::error('Không tạo được phiếu nhập. Kiểm tra migration và log.'); }
        $this->redirect('?route=de-nghi-dieu-phoi/index');
    }
}
