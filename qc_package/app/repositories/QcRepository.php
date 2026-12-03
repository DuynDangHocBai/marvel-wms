<?php
namespace App\Repositories;
use App\Core\Database;
use PDO;

/** Kiểm định độc lập cho mỗi chứng từ nhập, xuất, trả và hàng lỗi. */
final class QcRepository
{
    private PDO $db;
    private const SOURCES = [
        'NHAP' => ['phieu_nhap_kho', 'maPhieuNhap'],
        'XUAT' => ['phieu_xuat_kho', 'maPhieuXuat'],
        'TRA_VE' => ['bien_ban_tra_hang', 'maBienBanTra'],
        'HANG_LOI' => ['hang_loi_hong', 'maHangLoi'],
    ];

    public function __construct() { $this->db = Database::getConnection(); }

    public function documents(): array
    {
        $sql = "SELECT source.*, q.ketQuaQC, q.maNhanVienQC, q.ngayKiemTra, q.lanKiem
                FROM (
                  SELECT 'NHAP' AS loai, maPhieuNhap AS id, trangThai, ngayLap AS ngay FROM phieu_nhap_kho
                  UNION ALL SELECT 'XUAT', maPhieuXuat, trangThai, ngayLap FROM phieu_xuat_kho
                  UNION ALL SELECT 'TRA_VE', maBienBanTra, trangThai, ngayTra FROM bien_ban_tra_hang
                  UNION ALL SELECT 'HANG_LOI', maHangLoi, trangThai, ngayGhiNhan FROM hang_loi_hong
                ) source
                LEFT JOIN vw_qc_ket_qua_moi_nhat q
                  ON q.loaiNghiepVu = source.loai AND q.maChungTu=source.id
                ORDER BY source.ngay DESC,source.id DESC LIMIT 200";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSource(string $loai, string $id, bool $lock=false): array
    {
        if (!isset(self::SOURCES[$loai]) || $id === '') throw new \DomainException('Loại nghiệp vụ hoặc mã chứng từ không hợp lệ.');
        [$table,$key] = self::SOURCES[$loai];
        $stmt=$this->db->prepare("SELECT * FROM {$table} WHERE {$key}=:id" . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute(['id'=>$id]);
        $row=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new \DomainException('Không tìm thấy chứng từ: '.$id);
        return $row;
    }

    public function getLines(string $loai, string $id): array
    {
        switch ($loai) {
            case 'NHAP':
                $sql='SELECT maSKU,maLo,SUM(soLuong) AS soLuong FROM chi_tiet_phieu_nhap_kho WHERE maPhieuNhap=:id GROUP BY maSKU,maLo ORDER BY maSKU,maLo';
                break;
            case 'XUAT':
                $sql='SELECT maSKU,maLo,SUM(soLuong) AS soLuong FROM chi_tiet_phieu_xuat_kho WHERE maPhieuXuat=:id GROUP BY maSKU,maLo ORDER BY maSKU,maLo';
                break;
            case 'HANG_LOI':
                $sql='SELECT maSKU,maLo,soLuongLoiHong AS soLuong FROM hang_loi_hong WHERE maHangLoi=:id';
                break;
            case 'TRA_VE': return []; // Biên bản trả chưa có bảng chi tiết: nhập lô kiểm tra riêng.
            default: throw new \DomainException('Loại nghiệp vụ QC không hợp lệ.');
        }
        $stmt=$this->db->prepare($sql);
        $stmt->execute(['id'=>$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lastResult(string $loai,string $id): ?array
    {
        $st=$this->db->prepare('SELECT * FROM vw_qc_ket_qua_moi_nhat WHERE loaiNghiepVu=:kind AND maChungTu=:id');
        $st->execute(['kind'=>$loai,'id'=>$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function saveResult(string $loai,string $id,array $submitted,string $decision,
                               string $qcWorker,string $notes): string
    {
        if (!in_array($decision,['DAT','KHONG_DAT'],true)) throw new \DomainException('Kết luận QC không hợp lệ.');
        if ($qcWorker==='') throw new \DomainException('Nhân viên QC chưa có mã nhân viên.');
        if (mb_strlen($notes)>2000) throw new \DomainException('Ghi chú quá dài.');
        $this->db->beginTransaction();
        try {
            $this->getSource($loai,$id,true);
            $source=$this->getLines($loai,$id);
            if ($loai==='TRA_VE') {
                // CSDL cũ không lưu chi tiết biên bản trả: yêu cầu SKU, lô, lượng kiểm tra.
                $sku=trim((string)($submitted[0]['maSKU']??''));
                $lot=trim((string)($submitted[0]['maLo']??''));
                $qty=(float)($submitted[0]['soLuong']??0);
                if ($sku==='' || $lot==='' || $qty<=0) throw new \DomainException('Hàng trả phải khai báo đúng SKU, lô và số lượng.');
                $st=$this->db->prepare('SELECT COUNT(*) FROM lo_hang WHERE maSKU=:sku AND maLo=:lo');
                $st->execute(['sku'=>$sku,'lo'=>$lot]);
                if (!(int)$st->fetchColumn()) throw new \DomainException('Lô trả không thuộc SKU đã khai báo. Cần tạo lô trả riêng trước khi kiểm tra.');
                $st=$this->db->prepare('SELECT COUNT(*) FROM ton_kho WHERE maLo=:lo AND soLuongThucTe>0');
                $st->execute(['lo'=>$lot]);
                if ((int)$st->fetchColumn()>0) throw new \DomainException('Lô trả đã có tồn kho. Phải lập mã lô trả riêng để tránh trộn với hàng cũ.');
                $source=[['maSKU'=>$sku,'maLo'=>$lot,'soLuong'=>$qty]];
            }
            if (!$source) throw new \DomainException('Chứng từ chưa có dòng SKU/lô để QC kiểm định.');
            $goodTotal=0.;$badTotal=0.;$ready=[];
            foreach ($source as $i=>$row) {
                if (empty($row['maLo']) || empty($row['maSKU'])) throw new \DomainException('Dòng chứng từ thiếu mã lô hoặc SKU.');
                $qty=round((float)$row['soLuong'],3);
                $good=round((float)($submitted[$i]['good']??-1),3);
                $bad=round((float)($submitted[$i]['bad']??-1),3);
                if ($qty<=0 || $good<0 || $bad<0 || abs($qty-($good+$bad))>0.0001)
                    throw new \DomainException('Số lượng đạt + không đạt phải bằng lượng được kiểm tra của từng dòng.');
                $goodTotal+=$good;$badTotal+=$bad;
                $ready[]=['sku'=>$row['maSKU'],'lo'=>$row['maLo'],'qty'=>$qty,'good'=>$good,'bad'=>$bad];
            }
            if ($decision==='DAT' && $badTotal>0.0001) throw new \DomainException('Không được kết luận ĐẠT khi còn hàng không đạt.');
            if ($decision==='KHONG_DAT' && $badTotal<=0.0001) throw new \DomainException('Cần ghi rõ số lượng không đạt.');
            $st=$this->db->prepare('SELECT COALESCE(MAX(lanKiem),0)+1 FROM qc_phieu_kiem_tra WHERE loaiNghiepVu=:kind AND maChungTu=:id');
            $st->execute(['kind'=>$loai,'id'=>$id]);
            $attempt=(int)$st->fetchColumn();
            $code='QC-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
            $insert=$this->db->prepare("INSERT INTO qc_phieu_kiem_tra
               (maPhieuQC,loaiNghiepVu,maChungTu,lanKiem,ketQuaQC,maNhanVienQC,ngayKiemTra,ghiChu)
               VALUES(:qc,:kind,:id,:attempt,'CHO_KIEM',:worker,NOW(),:notes)");
            $insert->execute(['qc'=>$code,'kind'=>$loai,'id'=>$id,'attempt'=>$attempt,'worker'=>$qcWorker,'notes'=>$notes]);
            $detail=$this->db->prepare('INSERT INTO qc_chi_tiet_kiem_tra
                (maPhieuQC,maSKU,maLo,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketQua)
                VALUES(:qc,:sku,:lo,:qty,:good,:bad,:result)');
            foreach ($ready as $row) {
                $detail->execute(['qc'=>$code,'sku'=>$row['sku'],'lo'=>$row['lo'],
                    'qty'=>$row['qty'],'good'=>$row['good'],'bad'=>$row['bad'],
                    'result'=>$row['bad']>0 ? 'KHONG_DAT' : 'DAT']);
            }
            $upd=$this->db->prepare('UPDATE qc_phieu_kiem_tra SET ketQuaQC=:result WHERE maPhieuQC=:qc');
            $upd->execute(['result'=>$decision,'qc'=>$code]);
            // Một phần không đạt => cách ly cả mã lô tới khi có thủ tục tách lô / đánh giá lại.
            // Không tự giải phóng lô cũ chỉ dựa trên một lần QC đạt.
            if ($decision==='DAT' && in_array($loai,['NHAP','TRA_VE'],true)) {
                $releaseNew=$this->db->prepare("UPDATE lo_hang lh SET lh.trangThaiChatLuong='DAT'
                    WHERE lh.maLo=:lo AND lh.trangThaiChatLuong='CHO_KIEM'
                    AND NOT EXISTS (SELECT 1 FROM ton_kho tk WHERE tk.maLo=lh.maLo AND tk.soLuongThucTe>0)");
                foreach ($ready as $row) $releaseNew->execute(['lo'=>$row['lo']]);
            }
            if ($decision==='KHONG_DAT') {
                $quarantine=$this->db->prepare("UPDATE lo_hang SET trangThaiChatLuong='CACH_LY'
                   WHERE maLo=:lo AND trangThaiChatLuong IN('DAT','CHO_KIEM')");
                foreach ($ready as $row) {
                    if ($row['bad']>0) $quarantine->execute(['lo'=>$row['lo']]);
                }
            }
            $this->db->commit();
            return $code;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
