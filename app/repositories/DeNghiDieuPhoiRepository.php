<?php
namespace App\Repositories;

use App\Core\Database;
use App\Services\SlottingPolicy;
use PDO;

/** Đề nghị điều phối do LKH lập; QC kiểm tra hàng trả về; chỉ QLK duyệt sinh phiếu nhập. */
final class DeNghiDieuPhoiRepository
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnection(); }

    public function lists(): array
    {
        return $this->db->query("SELECT d.*, m.tenHang, m.donViTinh, k.tenKho, l.trangThaiChatLuong AS qcLo,
                nv.hoTen AS nguoiLap, q.hoTen AS nguoiQC, qlk.hoTen AS nguoiDuyet
            FROM de_nghi_dieu_phoi_nhap d
            JOIN mat_hang m ON m.maSKU=d.maSKU JOIN kho k ON k.maKho=d.maKho
            JOIN lo_hang l ON l.maLo=d.maLo
            LEFT JOIN nhan_vien nv ON nv.maNhanVien=d.maNhanVienDeNghi
            LEFT JOIN nhan_vien q ON q.maNhanVien=d.maNhanVienQC
            LEFT JOIN nhan_vien qlk ON qlk.maNhanVien=d.maNhanVienQLK
            ORDER BY d.ngayDeNghi DESC,d.maDeNghi DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function catalogs(): array
    {
        $warehouse = $this->db->query("SELECT maKho,tenKho,loaiKho FROM kho WHERE trangThai='HOAT_DONG' ORDER BY maKho")->fetchAll(PDO::FETCH_ASSOC);
        $products = $this->db->query("SELECT maSKU,tenHang,loaiHang,donViTinh,coHanSuDung FROM mat_hang WHERE trangThai='DANG_KINH_DOANH' ORDER BY maSKU")->fetchAll(PDO::FETCH_ASSOC);
        $lots = $this->db->query("SELECT l.maLo,l.maSKU,l.ngayHetHan,l.trangThaiChatLuong,l.trangThai
             FROM lo_hang l WHERE l.trangThai='HOAT_DONG' ORDER BY l.maLo")->fetchAll(PDO::FETCH_ASSOC);
        return compact('warehouse','products','lots');
    }

    private function generateCode(string $prefix): string
    {
        return $prefix . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
    }

    private function findForUpdate(string $id): array
    {
        $stmt=$this->db->prepare('SELECT * FROM de_nghi_dieu_phoi_nhap WHERE maDeNghi=:id FOR UPDATE');
        $stmt->execute(['id'=>$id]);
        $row=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new \DomainException('Không tìm thấy đề nghị điều phối.');
        return $row;
    }

    /** Ghi đề nghị không hề tạo lệnh hay tăng tồn. Return phải có lô riêng CHO_KIEM. */
    public function create(array $input, string $employeeId): string
    {
        $kind=trim((string)($input['loaiNguon']??''));
        $sku=trim((string)($input['maSKU']??''));
        $lotId=trim((string)($input['maLo']??''));
        $warehouseId=trim((string)($input['maKho']??''));
        $qtyInput=trim((string)($input['soLuong']??''));
        $volInput=trim((string)($input['theTichDonVi']??''));
        $expiry=trim((string)($input['ngayHetHan']??''));
        $source=trim((string)($input['maChungTuNguon']??''));
        $note=trim((string)($input['ghiChu']??''));
        if (!in_array($kind,['MUA_NVL','SAN_XUAT','TRA_VE_LOI'],true)) throw new \DomainException('Loại nguồn hàng không hợp lệ.');
        if (!preg_match('/^[A-Za-z0-9_-]{2,30}$/',$lotId)) throw new \DomainException('Mã lô phải có 2–30 ký tự chữ, số, gạch ngang hoặc gạch dưới.');
        if (!preg_match('/^\d{1,12}(?:\.\d{1,3})?$/',$qtyInput) || !preg_match('/^\d{1,10}(?:\.\d{1,3})?$/',$volInput))
            throw new \DomainException('Số lượng và thể tích phải dương, tối đa 3 chữ số thập phân.');
        $qty=(float)$qtyInput; $unit=(float)$volInput;
        $volume=round($qty*$unit,3);
        if ($qty<=0 || $unit<=0 || $volume<=0 || $qty>999999999999.999 || $volume>999999999999.999)
            throw new \DomainException('Số lượng hoặc thể tích không nằm trong giới hạn cho phép.');
        if (mb_strlen($source)>100 || mb_strlen($note)>1500) throw new \DomainException('Nội dung nguồn/ghi chú quá dài.');
        if ($kind==='TRA_VE_LOI' && $source==='') throw new \DomainException('Hàng trả về phải có số chứng từ/nguồn trả.');
        if ($employeeId==='') throw new \DomainException('Tài khoản LKH chưa gắn mã nhân viên.');
        $this->db->beginTransaction();
        try {
            $stmt=$this->db->prepare('SELECT * FROM mat_hang WHERE maSKU=:sku FOR UPDATE');
            $stmt->execute(['sku'=>$sku]); $product=$stmt->fetch(PDO::FETCH_ASSOC);
            if (!$product || $product['trangThai']!=='DANG_KINH_DOANH') throw new \DomainException('SKU không tồn tại hoặc ngừng hoạt động.');
            $stmt=$this->db->prepare('SELECT * FROM kho WHERE maKho=:k FOR UPDATE');
            $stmt->execute(['k'=>$warehouseId]); $wh=$stmt->fetch(PDO::FETCH_ASSOC);
            if (!$wh || !SlottingPolicy::warehouseMatches($wh,$product)) throw new \DomainException('Kho không hoạt động hoặc không đúng loại SKU.');
            if ($kind==='SAN_XUAT' && $product['loaiHang']!=='THANH_PHAM') throw new \DomainException('Nhập từ sản xuất chỉ nhận thành phẩm.');
            if ($kind==='MUA_NVL' && $product['loaiHang']==='THANH_PHAM') throw new \DomainException('Nhập mua NVL không sử dụng cho thành phẩm.');
            $stmt=$this->db->prepare('SELECT * FROM lo_hang WHERE maLo=:id FOR UPDATE');
            $stmt->execute(['id'=>$lotId]); $lot=$stmt->fetch(PDO::FETCH_ASSOC);
            $isReturn=$kind==='TRA_VE_LOI';
            if ($isReturn) {
                if ($lot) throw new \DomainException('Hàng lỗi trả về phải tạo MÃ LÔ MỚI, không dùng lô đã tồn để tránh trộn hàng.');
                if ((int)$product['coHanSuDung']===1 && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$expiry) || $expiry<date('Y-m-d')))
                    throw new \DomainException('Hàng trả về có hạn sử dụng phải nhập hạn dùng hợp lệ và chưa hết hạn.');
                if ($expiry!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$expiry) || !checkdate((int)substr($expiry,5,2),(int)substr($expiry,8,2),(int)substr($expiry,0,4))))
                    throw new \DomainException('Ngày hết hạn không hợp lệ.');
                $stmt=$this->db->prepare("INSERT INTO lo_hang (maLo,soLo,maSKU,ngayNhap,ngayHetHan,trangThaiChatLuong,trangThai)
                    VALUES (:id,:batch,:sku,CURDATE(),:expiry,'CHO_KIEM','HOAT_DONG')");
                $stmt->execute(['id'=>$lotId,'batch'=>$lotId,'sku'=>$sku,'expiry'=>$expiry!==''?$expiry:null]);
            } else {
                if (!$lot || $lot['maSKU']!==$sku || $lot['trangThaiChatLuong']!=='DAT' || $lot['trangThai']!=='HOAT_DONG'
                    || ($lot['ngayHetHan']!==null && $lot['ngayHetHan']<date('Y-m-d')))
                    throw new \DomainException('Đề nghị thường cần lô hiện có ĐẠT QC, đúng SKU, còn hạn và đang hoạt động.');
            }
            $id=$this->generateCode('DNDP-');
            $returnId=null;
            if ($isReturn) {
                $returnId=$this->generateCode('TRA-');
                $stmt=$this->db->prepare("INSERT INTO bien_ban_tra_hang (maBienBanTra,maKhachHang,ngayTra,maNhanVienTiepNhan,lyDoTra,trangThai)
                    VALUES (:id,NULL,CURDATE(),:employee,:reason,'CHO_XU_LY')");
                $stmt->execute(['id'=>$returnId,'employee'=>$employeeId,'reason'=>'Nguồn trả: '.$source.'; '.$note]);
            }
            $stmt=$this->db->prepare("INSERT INTO de_nghi_dieu_phoi_nhap
                (maDeNghi,loaiNguon,maChungTuNguon,maBienBanTra,maSKU,maLo,maKho,soLuong,theTichDonVi,tongTheTich,
                 maNhanVienDeNghi,ketQuaQC,trangThai,ghiChu)
                VALUES (:id,:kind,:source,:returnDoc,:sku,:lot,:warehouse,:qty,:unit,:volume,:employee,:qc,:status,:note)");
            $stmt->execute(['id'=>$id,'kind'=>$kind,'source'=>$source?:null,'returnDoc'=>$returnId,
                'sku'=>$sku,'lot'=>$lotId,'warehouse'=>$warehouseId,'qty'=>$qty,'unit'=>$unit,'volume'=>$volume,
                'employee'=>$employeeId,'qc'=>'CHO_QC',
                'status'=>'CHO_QC','note'=>$note]);
            $this->db->commit(); return $id;
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    /** Chỉ QC gọi: quyết định qua biên bản kiểm định và cập nhật trạng thái lô trả riêng. */
    public function reviewReturn(string $id, string $result, string $comment, string $qcEmployee): void
    {
        if (!in_array($result,['DAT','KHONG_DAT'],true)) throw new \DomainException('Kết quả QA/QC không hợp lệ.');
        if ($qcEmployee==='') throw new \DomainException('Tài khoản QC chưa liên kết nhân viên.');
        if ($result==='KHONG_DAT' && trim($comment)==='') throw new \DomainException('QC phải ghi rõ lý do hàng không đạt.');
        if (mb_strlen($comment)>1500) throw new \DomainException('Nhận xét QC quá dài.');
        $this->db->beginTransaction();
        try {
            $r=$this->findForUpdate($id);
            if ($r['loaiNguon']!=='TRA_VE_LOI' || $r['trangThai']!=='CHO_QC')
                throw new \DomainException('Chỉ hàng trả về đang chờ QA/QC mới được kiểm tra.');
            $s=$this->db->prepare('SELECT * FROM lo_hang WHERE maLo=:lot FOR UPDATE');
            $s->execute(['lot'=>$r['maLo']]); $lot=$s->fetch(PDO::FETCH_ASSOC);
            if (!$lot || $lot['maSKU']!==$r['maSKU'] || $lot['trangThaiChatLuong']!=='CHO_KIEM')
                throw new \DomainException('Mã lô trả về không còn trong trạng thái chờ kiểm.');
            $s=$this->db->prepare('SELECT COUNT(*) FROM ton_kho WHERE maLo=:lot AND soLuongThucTe>0');
            $s->execute(['lot'=>$r['maLo']]);
            if ((int)$s->fetchColumn()>0) throw new \DomainException('Lô trả về đã có tồn; không được cập nhật QA/QC cho cả lô.');
            if ($result==='DAT' && $lot['ngayHetHan']!==null && $lot['ngayHetHan']<date('Y-m-d'))
                throw new \DomainException('Lô đã hết hạn, không thể đánh dấu đạt.');
            $qcDoc=$this->generateCode('QC-DN-');
            $s=$this->db->prepare('INSERT INTO bien_ban_kiem_tra_chat_luong
                (maBienBanQC,maPhieuNhap,maLo,maSKU,ngayKiemTra,maNhanVienQC,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketLuan,ghiChu)
                VALUES (:id,NULL,:lot,:sku,CURDATE(),:employee,:qty,:passed,:rejected,:result,:comment)');
            $s->execute(['id'=>$qcDoc,'lot'=>$r['maLo'],'sku'=>$r['maSKU'],'employee'=>$qcEmployee,
                'qty'=>$r['soLuong'],'passed'=>$result==='DAT'?$r['soLuong']:0,
                'rejected'=>$result==='KHONG_DAT'?$r['soLuong']:0,'result'=>$result,'comment'=>$comment]);
            $s=$this->db->prepare('UPDATE lo_hang SET trangThaiChatLuong=:status WHERE maLo=:lot');
            $s->execute(['status'=>$result==='DAT'?'DAT':'CACH_LY','lot'=>$r['maLo']]);
            $s=$this->db->prepare("UPDATE de_nghi_dieu_phoi_nhap SET ketQuaQC=:result,maNhanVienQC=:employee,
                maBienBanQC=:doc,ngayQC=NOW(),yKienQC=:comment,trangThai=:status WHERE maDeNghi=:id");
            $s->execute(['result'=>$result,'employee'=>$qcEmployee,'doc'=>$qcDoc,'comment'=>$comment,
                'status'=>$result==='DAT'?'CHO_QLK':'TU_CHOI','id'=>$id]);
            $this->db->commit();
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    /** Duy nhất QLK: tạo phiếu nhập CHO_DIEU_PHOI và liên kết đề nghị; KHÔNG cộng tồn. */
    public function approve(string $id, string $managerId, string $decision, string $comment=''): ?array
    {
        if ($managerId==='') throw new \DomainException('Quản lý kho chưa có mã nhân viên.');
        if (!in_array($decision,['DUYET','TU_CHOI'],true)) throw new \DomainException('Quyết định không hợp lệ.');
        if (mb_strlen($comment)>1500) throw new \DomainException('Ý kiến QLK quá dài.');
        $this->db->beginTransaction();
        try {
            $r=$this->findForUpdate($id);
            if ($r['trangThai']!=='CHO_QLK' || $r['maPhieuNhap']!==null)
                throw new \DomainException('Đề nghị không còn chờ QLK quyết định hoặc đã có phiếu nhập.');
            // Mọi đề nghị phải được QC duyệt trước, không chỉ hàng lỗi trả về.
            // Kết luận này gắn CHÍNH MÃ ĐỀ NGHỊ, SKU/lô/số lượng; không dựa vào QC cũ của lô.
            $qcStmt=$this->db->prepare("SELECT q.maPhieuQC,q.ketQuaQC,q.maNhanVienQC,q.ngayKiemTra,
                    COALESCE(SUM(CASE WHEN d.maSKU=:sku AND d.maLo=:lot THEN d.soLuongDat ELSE 0 END),0) AS qtyPassed
                FROM vw_qc_ket_qua_moi_nhat q
                LEFT JOIN qc_chi_tiet_kiem_tra d ON d.maPhieuQC=q.maPhieuQC
                WHERE q.loaiNghiepVu='DE_NGHI_NHAP' AND q.maChungTu=:id
                GROUP BY q.maPhieuQC,q.ketQuaQC,q.maNhanVienQC,q.ngayKiemTra");
            $qcStmt->execute(['sku'=>$r['maSKU'],'lot'=>$r['maLo'],'id'=>$id]);
            $approvedQC=$qcStmt->fetch(PDO::FETCH_ASSOC)?:null;
            if ($decision==='DUYET' && (!$approvedQC || $approvedQC['ketQuaQC']!=='DAT'
                || empty($approvedQC['maNhanVienQC']) || empty($approvedQC['ngayKiemTra'])
                || abs((float)$approvedQC['qtyPassed']-(float)$r['soLuong'])>0.0001
                || $r['ketQuaQC']!=='DAT')) {
                throw new \DomainException('Đề nghị chưa có kết quả QC ĐẠT hợp lệ cho chính SKU/lô/số lượng; không thể trình điều phối.');
            }
            if ($decision==='TU_CHOI') {
                $s=$this->db->prepare("UPDATE de_nghi_dieu_phoi_nhap SET trangThai='TU_CHOI',maNhanVienQLK=:nv,ngayDuyet=NOW(),yKienQLK=:note WHERE maDeNghi=:id");
                $s->execute(['nv'=>$managerId,'note'=>$comment,'id'=>$id]);
                $this->db->commit(); return null;
            }
            $s=$this->db->prepare('SELECT * FROM lo_hang WHERE maLo=:id FOR UPDATE');
            $s->execute(['id'=>$r['maLo']]); $lot=$s->fetch(PDO::FETCH_ASSOC);
            if (!$lot || $lot['maSKU']!==$r['maSKU'] || $lot['trangThaiChatLuong']!=='DAT' || $lot['trangThai']!=='HOAT_DONG'
                || ($lot['ngayHetHan']!==null && $lot['ngayHetHan']<date('Y-m-d')))
                throw new \DomainException('Lô chưa đạt QA/QC, đã hết hạn hoặc bị khóa.');
            if ($r['loaiNguon']==='TRA_VE_LOI') {
                if ($r['ketQuaQC']!=='DAT' || empty($r['maBienBanQC']) || empty($r['maNhanVienQC']))
                    throw new \DomainException('Hàng trả về chưa có kết quả QC đạt có thể truy vết.');
                $s=$this->db->prepare('SELECT COUNT(*) FROM bien_ban_kiem_tra_chat_luong WHERE maBienBanQC=:doc AND maLo=:lot AND maSKU=:sku AND ketLuan=\'DAT\' AND soLuongDat=:qty');
                $s->execute(['doc'=>$r['maBienBanQC'],'lot'=>$r['maLo'],'sku'=>$r['maSKU'],'qty'=>$r['soLuong']]);
                if ((int)$s->fetchColumn()!==1) throw new \DomainException('Biên bản QA/QC không khớp số lượng được duyệt.');
            }
            $s=$this->db->prepare('SELECT * FROM kho WHERE maKho=:id FOR UPDATE');
            $s->execute(['id'=>$r['maKho']]); $wh=$s->fetch(PDO::FETCH_ASSOC);
            $s=$this->db->prepare('SELECT * FROM mat_hang WHERE maSKU=:sku');
            $s->execute(['sku'=>$r['maSKU']]); $prod=$s->fetch(PDO::FETCH_ASSOC);
            if (!$wh || !$prod || $prod['trangThai']!=='DANG_KINH_DOANH' || !SlottingPolicy::warehouseMatches($wh,$prod))
                throw new \DomainException('Kho tiếp nhận không còn phù hợp loại hàng.');
            if ((float)$wh['sucChuaToiDa']-(float)$wh['sucChuaDaSuDung']-(float)$wh['sucChuaDaHenNhap'] + 0.000001 < (float)$r['tongTheTich'])
                throw new \DomainException('Kho không đủ thể tích; chưa thể lập phiếu chờ điều phối.');
            $pn=$this->generateCode('YCNDP-');
            $s=$this->db->prepare("INSERT INTO phieu_nhap_kho
                (maPhieuNhap,maDonMua,maKho,maNCC,ngayLap,maNhanVienLap,tongSoLuong,tongTheTich,trangThai,ghiChu)
                VALUES (:id,NULL,:warehouse,NULL,NOW(),:manager,:qty,:vol,'CHO_DIEU_PHOI',:note)");
            $s->execute(['id'=>$pn,'warehouse'=>$r['maKho'],'manager'=>$managerId,'qty'=>$r['soLuong'],'vol'=>$r['tongTheTich'],
                'note'=>'[Đề nghị '.$id.'] Loại: '.$r['loaiNguon'].'; nguồn: '.($r['maChungTuNguon']??'-').'; '.($r['ghiChu']??'')]);
            $s=$this->db->prepare('INSERT INTO chi_tiet_phieu_nhap_kho
                (maPhieuNhap,maLo,maSKU,soLuong,donGia,thanhTien,theTichDonVi,tongTheTich)
                VALUES (:pn,:lot,:sku,:qty,0,0,:unit,:vol)');
            $s->execute(['pn'=>$pn,'lot'=>$r['maLo'],'sku'=>$r['maSKU'],'qty'=>$r['soLuong'],
                'unit'=>$r['theTichDonVi'],'vol'=>$r['tongTheTich']]);
            // Chuyển tiếp kết quả QC đã làm ở cấp đề nghị cho phiếu nhập vừa được lập.
            // Cùng SKU, lô và số lượng; giữ nguyên người kiểm, thời điểm và dẫn chiếu gốc.
            // Trigger trước phát lệnh kiểm tra 'NHAP', nên phải có bản ghi liên kết này.
            $mirrorCode='QC-N-'.strtoupper(bin2hex(random_bytes(6)));
            $s=$this->db->prepare("INSERT INTO qc_phieu_kiem_tra
                (maPhieuQC,loaiNghiepVu,maChungTu,lanKiem,ketQuaQC,maNhanVienQC,ngayKiemTra,ghiChu)
                VALUES (:qc,'NHAP',:pn,1,'DAT',:worker,:at,:notes)");
            $s->execute(['qc'=>$mirrorCode,'pn'=>$pn,'worker'=>$approvedQC['maNhanVienQC'],
                'at'=>$approvedQC['ngayKiemTra'],'notes'=>'Kế thừa QC đề nghị '.$id.' / '.$approvedQC['maPhieuQC']]);
            $s=$this->db->prepare("INSERT INTO qc_chi_tiet_kiem_tra
                (maPhieuQC,maSKU,maLo,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketQua)
                SELECT :newCode,maSKU,maLo,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketQua
                FROM qc_chi_tiet_kiem_tra WHERE maPhieuQC=:oldCode");
            $s->execute(['newCode'=>$mirrorCode,'oldCode'=>$approvedQC['maPhieuQC']]);
            if ($s->rowCount()<1) throw new \DomainException('Không thể liên kết chi tiết QC sang phiếu nhập mới.');
            if (!empty($r['maBienBanQC'])) {
                $s=$this->db->prepare('UPDATE bien_ban_kiem_tra_chat_luong SET maPhieuNhap=:pn WHERE maBienBanQC=:doc AND maPhieuNhap IS NULL');
                $s->execute(['pn'=>$pn,'doc'=>$r['maBienBanQC']]);
                if ($s->rowCount()!==1) throw new \DomainException('Không thể liên kết biên bản QC vào phiếu nhập.');
            }
            $s=$this->db->prepare("UPDATE de_nghi_dieu_phoi_nhap SET trangThai='DA_DUYET',maNhanVienQLK=:manager,
                ngayDuyet=NOW(),yKienQLK=:comment,maPhieuNhap=:pn WHERE maDeNghi=:id AND trangThai='CHO_QLK'");
            $s->execute(['manager'=>$managerId,'comment'=>$comment,'pn'=>$pn,'id'=>$id]);
            if ($s->rowCount()!==1) throw new \DomainException('Lỗi cập nhật đề nghị, toàn bộ transaction đã được hoàn tác.');
            $this->db->commit(); return ['maPhieuNhap'=>$pn,'maKho'=>$r['maKho']];
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
