<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Repositories\QcRepository;

/** QC xác nhận độc lập cho chứng từ nhập, xuất, trả và hàng lỗi. */
final class QcController extends Controller
{
    private const MODULE='kiem-dinh-qc';
    private QcRepository $repo;
    public function __construct() { $this->repo=new QcRepository(); }

    public function index(): void
    {
        Auth::requirePermission(self::MODULE,'index');
        try {
            $this->render('qc/index',[ 'pageTitle'=>'Kiểm định chất lượng QA/QC',
                'documents'=>$this->repo->documents(),
                'canWrite'=>Auth::can(self::MODULE,'create') ]);
        } catch (\Throwable $e) {
            error_log('QC list: '.$e->getMessage());
            Flash::error('Không đọc được dữ liệu QC. Kiểm tra migration QC đã chạy hay chưa.');
            $this->redirect('?route=dashboard/index');
        }
    }

    public function inspect(): void
    {
        Auth::requirePermission(self::MODULE,'create');
        $kind=(string)$this->get('kind','');$id=(string)$this->get('id','');
        try {
            $source=$this->repo->getSource($kind,$id);
            $lines=$this->repo->getLines($kind,$id);
            $this->render('qc/inspect',[ 'pageTitle'=>'Kiểm tra chất lượng '.$id,
                'kind'=>$kind,'id'=>$id,'source'=>$source,'lines'=>$lines,
                'last'=>$this->repo->lastResult($kind,$id) ]);
        } catch (\Throwable $e) {
            Flash::error($e->getMessage());
            $this->redirect('?route=kiem-dinh-qc/index');
        }
    }

    public function save(): void
    {
        Auth::requirePermission(self::MODULE,'create');
        if (!$this->isPost() || !$this->validateCsrf()) {
            $this->redirect('?route=kiem-dinh-qc/index'); return;
        }
        $kind=trim((string)$this->post('kind',''));
        $id=trim((string)$this->post('id',''));
        try {
            $code=$this->repo->saveResult($kind,$id,(array)$this->post('items',[]),
                (string)$this->post('ketQua',''),(string)(Auth::user()['maNhanVien']??''),
                trim((string)$this->post('ghiChu','')));
            Flash::success('Đã ghi kết quả QC '.$code.'. Các bước kho vẫn cần QLK phê duyệt đúng quyền.');
            $this->redirect('?route=kiem-dinh-qc/index');
        } catch (\Throwable $e) {
            Flash::error('Không thể ghi kết quả QC: '.$e->getMessage());
            $this->redirect('?route=kiem-dinh-qc/inspect&kind='.rawurlencode($kind).'&id='.rawurlencode($id));
        }
    }
}
