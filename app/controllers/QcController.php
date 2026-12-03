<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Repositories\QcRepository;

/** Hộp thư duyệt QA/QC thống nhất, chỉ QC được ghi kết luận. */
final class QcController extends Controller
{
    private const MODULE='kiem-dinh-qc';
    private QcRepository $repo;
    public function __construct() { $this->repo=new QcRepository(); }

    public function index(): void
    {
        Auth::requirePermission(self::MODULE,'index');
        try {
            $docs=$this->repo->documents();
            $this->render('qc/index',[
                'pageTitle'=>'Phiếu chờ QC duyệt',
                'documents'=>$docs,
                'recent'=>$this->repo->recent(),
                'canWrite'=>Auth::can(self::MODULE,'create'),
            ]);
        } catch (\Throwable $e) {
            error_log('QC inbox: '.$e->getMessage());
            Flash::error('Không thể tải phiếu chờ QC. Kiểm tra đã chạy SQL nâng cấp hộp thư QC.');
            $this->redirect('?route=dashboard/index');
        }
    }

    public function inspect(): void
    {
        Auth::requirePermission(self::MODULE,'create');
        $kind=trim((string)$this->get('kind',''));
        $id=trim((string)$this->get('id',''));
        try {
            $source=$this->repo->getSource($kind,$id);
            $lines=$this->repo->getLines($kind,$id);
            $this->render('qc/inspect',[
                'pageTitle'=>'Duyệt QC '.$id,
                'kind'=>$kind,'id'=>$id,'source'=>$source,'lines'=>$lines,
                'last'=>$this->repo->lastResult($kind,$id),
            ]);
        } catch (\Throwable $e) {
            Flash::error($e->getMessage());
            $this->redirect('?route=kiem-dinh-qc/index');
        }
    }

    public function save(): void
    {
        Auth::requirePermission(self::MODULE,'create');
        if (!$this->isPost() || !$this->validateCsrf()) { $this->redirect('?route=kiem-dinh-qc/index'); return; }
        $kind=trim((string)$this->post('kind',''));
        $id=trim((string)$this->post('id',''));
        try {
            $code=$this->repo->saveResult($kind,$id,(array)$this->post('items',[]),
                (string)$this->post('ketQua',''),(string)(Auth::user()['maNhanVien']??''),
                trim((string)$this->post('ghiChu','')));
            $msg=$kind==='DE_NGHI_NHAP' && $this->post('ketQua')==='DAT'
                ? 'QC đã duyệt '.$code.'. Đề nghị được chuyển sang danh sách CHỜ QLK phê duyệt; chưa phát lệnh điều phối.'
                : 'Đã lưu kết luận QC '.$code.'.';
            Flash::success($msg);
            $this->redirect('?route=kiem-dinh-qc/index');
        } catch (\Throwable $e) {
            error_log('QC save: '.$e->getMessage());
            Flash::error('Không thể duyệt QC: '.$e->getMessage());
            $this->redirect('?route=kiem-dinh-qc/inspect&kind='.rawurlencode($kind).'&id='.rawurlencode($id));
        }
    }
}
