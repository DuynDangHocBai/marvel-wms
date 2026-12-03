<?php
namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Hộp thư kiểm định chứng từ: đề nghị nhập, nhập kho, xuất kho, trả về, lỗi hỏng. */
final class QcRepository
{
    private PDO $db;
    private const SOURCES = [
        'DE_NGHI_NHAP' => ['de_nghi_dieu_phoi_nhap', 'maDeNghi'],
        'NHAP' => ['phieu_nhap_kho', 'maPhieuNhap'],
        'XUAT' => ['phieu_xuat_kho', 'maPhieuXuat'],
        'TRA_VE' => ['bien_ban_tra_hang', 'maBienBanTra'],
        'HANG_LOI' => ['hang_loi_hong', 'maHangLoi'],
    ];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /** Dùng chính VIEW chung cho danh sách và bộ đếm, không đếm theo cách khác. */

    public function documents(): array
    {
        $sql = "
        SELECT
            loaiNghiepVu AS loai,
            maChungTu AS id,
            'CHO_KIEM' AS ketQuaQC,
            NULL AS lanKiem,
            NULL AS maNhanVienQC,
            NULL AS ngayKiemTra
        FROM vw_qc_cong_viec_cho
        ORDER BY
            loaiNghiepVu,
            maChungTu DESC
    ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function recent(int $limit = 35): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->query("SELECT maPhieuQC,loaiNghiepVu AS loai,maChungTu AS id,
                  ketQuaQC,maNhanVienQC,ngayKiemTra,lanKiem
                  FROM vw_qc_ket_qua_moi_nhat
                  WHERE ketQuaQC IN ('DAT','KHONG_DAT')
                  ORDER BY ngayKiemTra DESC,maPhieuQC DESC LIMIT {$limit}");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSource(string $kind, string $id, bool $lock = false): array
    {
        if (!isset(self::SOURCES[$kind]) || $id === '')
            throw new \DomainException('Loại chứng từ hoặc mã chứng từ không hợp lệ.');
        [$table, $key] = self::SOURCES[$kind];
        $st = $this->db->prepare("SELECT * FROM {$table} WHERE {$key}=:id" . ($lock ? ' FOR UPDATE' : ''));
        $st->execute(['id' => $id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r)
            throw new \DomainException('Chứng từ không tồn tại: ' . $id);
        return $r;
    }

    public function getLines(string $kind, string $id): array
    {
        switch ($kind) {
            case 'DE_NGHI_NHAP':
                $sql = 'SELECT maSKU, maLo, soLuong FROM de_nghi_dieu_phoi_nhap WHERE maDeNghi=:id';
                break;
            case 'NHAP':
                $sql = 'SELECT maSKU,maLo,SUM(soLuong) AS soLuong FROM chi_tiet_phieu_nhap_kho WHERE maPhieuNhap=:id GROUP BY maSKU,maLo ORDER BY maSKU,maLo';
                break;
            case 'XUAT':
                $sql = 'SELECT maSKU,maLo,SUM(soLuong) AS soLuong FROM chi_tiet_phieu_xuat_kho WHERE maPhieuXuat=:id GROUP BY maSKU,maLo ORDER BY maSKU,maLo';
                break;
            case 'HANG_LOI':
                $sql = 'SELECT maSKU,maLo,soLuongLoiHong AS soLuong FROM hang_loi_hong WHERE maHangLoi=:id';
                break;
            case 'TRA_VE':
                // Chứng từ trả độc lập của hệ cũ không lưu chi tiết SKU/lô.
                // Với hàng trả do LKH lập đề nghị, tra nguồn đề nghị để cố định chính xác SKU/lô/lượng.
                $sql = 'SELECT maSKU,maLo,soLuong FROM de_nghi_dieu_phoi_nhap WHERE maBienBanTra=:id';
                break;
            default:
                throw new \DomainException('Loại chứng từ QC không hợp lệ.');
        }
        $st = $this->db->prepare($sql);
        $st->execute(['id' => $id]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lastResult(string $kind, string $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM vw_qc_ket_qua_moi_nhat WHERE loaiNghiepVu=:kind AND maChungTu=:id');
        $st->execute(['kind' => $kind, 'id' => $id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function assertPending(string $kind, array $source): void
    {
        $state = (string) ($source['trangThai'] ?? '');
        $valid = match ($kind) {
            'DE_NGHI_NHAP' => $state === 'CHO_QC' || ($state === 'CHO_QLK' && ($source['ketQuaQC'] ?? '') === 'KHONG_AP_DUNG'),
            'NHAP' => $state === 'CHO_DIEU_PHOI',
            'XUAT' => $state === 'CHO_XUAT',
            'TRA_VE' => $state === 'CHO_XU_LY',
            'HANG_LOI' => in_array($state, ['CHO_XU_LY', 'DANG_XU_LY'], true),
            default => false,
        };
        if (!$valid)
            throw new \DomainException('Chứng từ đã qua bước QC hoặc không còn trạng thái chờ kiểm định.');
    }

    /** Ghi kết luận kèm đủ lượng theo dòng; không tự tăng tồn hoặc cho xuất kho. */
    public function saveResult(string $kind, string $id, array $submitted, string $decision, string $qcWorker, string $notes): string
    {
        if (!in_array($decision, ['DAT', 'KHONG_DAT'], true))
            throw new \DomainException('Kết luận phải là ĐẠT hoặc KHÔNG ĐẠT.');
        if ($qcWorker === '')
            throw new \DomainException('Tài khoản QC chưa gắn mã nhân viên.');
        if (mb_strlen($notes) > 2000)
            throw new \DomainException('Ghi chú quá dài.');
        if ($decision === 'KHONG_DAT' && trim($notes) === '')
            throw new \DomainException('Phiếu không đạt cần ghi lý do.');
        $this->db->beginTransaction();
        try {
            $source = $this->getSource($kind, $id, true);
            $this->assertPending($kind, $source);
            // Không cho hai người ghi hai kết luận cạnh tranh vào một chứng từ.
            $lastSql = 'SELECT * FROM qc_phieu_kiem_tra WHERE loaiNghiepVu=:kind AND maChungTu=:id ORDER BY lanKiem DESC LIMIT 1 FOR UPDATE';
            $st = $this->db->prepare($lastSql);
            $st->execute(['kind' => $kind, 'id' => $id]);
            $last = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($last && ($last['ketQuaQC'] ?? '') === 'DAT')
                throw new \DomainException('Chứng từ đã được QC kết luận ĐẠT, không được duyệt lại.');
            // Bị QC từ chối trước đây: chỉ có thể tái kiểm khi chứng từ còn mở.
            $lines = $this->getLines($kind, $id);
            if (!$lines)
                throw new \DomainException('Chứng từ chưa có dòng SKU/lô/số lượng để kiểm định. Hãy bổ sung chứng từ nguồn.');
            $ready = [];
            $sumBad = 0.;
            $sumGood = 0.;
            foreach ($lines as $i => $line) {
                $sku = (string) ($line['maSKU'] ?? '');
                $lot = (string) ($line['maLo'] ?? '');
                if ($sku === '' || $lot === '')
                    throw new \DomainException('Thiếu mã SKU/lô trong chi tiết chứng từ.');
                $qty = round((float) $line['soLuong'], 3);
                // QC_BINARY_AUTOFILL_V3
                // Trang QC chi chon DAT/KHONG_DAT, KHONG nhap good/bad.
                // So luong phai lay tu CHUNG TU goc da truy van, khong lay tu POST.
                if (!isset($line['soLuong']) || !is_numeric($line['soLuong'])
                    || !is_finite((float)$line['soLuong']) || $qty <= 0) {
                    throw new \DomainException('So luong chung tu khong hop le, khong the kiem dinh.');
                }
                $good = $decision === 'DAT' ? $qty : 0.0;
                $bad  = $decision === 'KHONG_DAT' ? $qty : 0.0;
                if ($qty <= 0 || abs($qty - $good - $bad) > 0.0001)
                    throw new \DomainException('Số đạt + không đạt phải bằng số lượng chứng từ ở dòng ' . $sku . '.');
                $ready[] = ['sku' => $sku, 'lot' => $lot, 'qty' => $qty, 'good' => $good, 'bad' => $bad];
                $sumBad += $bad;
                $sumGood += $good;
            }
            if ($decision === 'DAT' && $sumBad > 0.0001)
                throw new \DomainException('Không được duyệt ĐẠT khi còn hàng không đạt.');
            if ($decision === 'KHONG_DAT' && $sumBad <= 0.0001)
                throw new \DomainException('Vui lòng ghi số lượng không đạt để từ chối QC.');
            $qcCode = '';
            if ($last && $last['ketQuaQC'] === 'CHO_KIEM') {
                $qcCode = (string) $last['maPhieuQC'];
                $c = $this->db->prepare('SELECT COUNT(*) FROM qc_chi_tiet_kiem_tra WHERE maPhieuQC=:id');
                $c->execute(['id' => $qcCode]);
                if ((int) $c->fetchColumn() > 0)
                    throw new \DomainException('Phiếu chờ QC đã có chi tiết, cần kiểm tra trước khi tiếp tục.');
                $st = $this->db->prepare('UPDATE qc_phieu_kiem_tra SET ketQuaQC=:res,maNhanVienQC=:worker,ngayKiemTra=NOW(),ghiChu=:notes WHERE maPhieuQC=:id');
                $st->execute(['res' => $decision, 'worker' => $qcWorker, 'notes' => $notes, 'id' => $qcCode]);
            } else {
                $attempt = ($last ? (int) $last['lanKiem'] : 0) + 1;
                $qcCode = 'QC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
                $st = $this->db->prepare('INSERT INTO qc_phieu_kiem_tra (maPhieuQC,loaiNghiepVu,maChungTu,lanKiem,ketQuaQC,maNhanVienQC,ngayKiemTra,ghiChu) VALUES(:code,:kind,:id,:attempt,:res,:worker,NOW(),:notes)');
                $st->execute(['code' => $qcCode, 'kind' => $kind, 'id' => $id, 'attempt' => $attempt, 'res' => $decision, 'worker' => $qcWorker, 'notes' => $notes]);
            }
            $detail = $this->db->prepare('INSERT INTO qc_chi_tiet_kiem_tra (maPhieuQC,maSKU,maLo,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketQua) VALUES(:qc,:sku,:lot,:qty,:good,:bad,:res)');
            foreach ($ready as $item)
                $detail->execute([
                    'qc' => $qcCode,
                    'sku' => $item['sku'],
                    'lot' => $item['lot'],
                    'qty' => $item['qty'],
                    'good' => $item['good'],
                    'bad' => $item['bad'],
                    'res' => $item['bad'] > 0 ? 'KHONG_DAT' : 'DAT',
                ]);
            if ($kind === 'DE_NGHI_NHAP') {
                // Chỉ sau khi QC lưu kết luận đề nghị mới chuyển sang hàng đợi QLK.
                $legacyId = 'BBQC-' . strtoupper(bin2hex(random_bytes(6)));
                $item = $ready[0];
                $st = $this->db->prepare('INSERT INTO bien_ban_kiem_tra_chat_luong (maBienBanQC,maPhieuNhap,maLo,maSKU,ngayKiemTra,maNhanVienQC,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketLuan,ghiChu) VALUES(:doc,NULL,:lot,:sku,CURDATE(),:worker,:qty,:good,:bad,:decision,:notes)');
                $st->execute([
                    'doc' => $legacyId,
                    'lot' => $item['lot'],
                    'sku' => $item['sku'],
                    'worker' => $qcWorker,
                    'qty' => $item['qty'],
                    'good' => $item['good'],
                    'bad' => $item['bad'],
                    'decision' => $decision,
                    'notes' => 'QC đề nghị ' . $id . ' / ' . $qcCode . ': ' . $notes
                ]);
                $st = $this->db->prepare("UPDATE de_nghi_dieu_phoi_nhap SET ketQuaQC=:res,maNhanVienQC=:worker,maBienBanQC=:doc,ngayQC=NOW(),yKienQC=:notes,trangThai=:status WHERE maDeNghi=:id");
                $st->execute([
                    'res' => $decision,
                    'worker' => $qcWorker,
                    'doc' => $legacyId,
                    'notes' => $notes,
                    'status' => $decision === 'DAT' ? 'CHO_QLK' : 'TU_CHOI',
                    'id' => $id
                ]);
                // Hàng trả về do LKH khai báo có hai mã nguồn: đề nghị và biên bản trả.
                // Ghi một kết luận QC có dẫn chiếu để trigger xử lý biên bản trả về kiểm tra được.
                if (!empty($source['maBienBanTra'])) {
                    $returnId = (string) $source['maBienBanTra'];
                    $s = $this->db->prepare("SELECT * FROM qc_phieu_kiem_tra WHERE loaiNghiepVu='TRA_VE' AND maChungTu=:id ORDER BY lanKiem DESC LIMIT 1 FOR UPDATE");
                    $s->execute(['id' => $returnId]);
                    $returnLast = $s->fetch(PDO::FETCH_ASSOC) ?: null;
                    if ($returnLast && $returnLast['ketQuaQC'] === 'DAT')
                        throw new \DomainException('Biên bản trả đã có QC ĐẠT trước đó, cần đối soát để tránh kiểm trùng.');
                    if ($returnLast && $returnLast['ketQuaQC'] === 'CHO_KIEM') {
                        $returnQC = (string) $returnLast['maPhieuQC'];
                        $s = $this->db->prepare('SELECT COUNT(*) FROM qc_chi_tiet_kiem_tra WHERE maPhieuQC=:qc');
                        $s->execute(['qc' => $returnQC]);
                        if ((int) $s->fetchColumn() > 0)
                            throw new \DomainException('QC hàng trả đã có chi tiết đang chờ xử lý, không được ghi chồng.');
                        $s = $this->db->prepare('UPDATE qc_phieu_kiem_tra SET ketQuaQC=:res,maNhanVienQC=:worker,ngayKiemTra=NOW(),ghiChu=:notes WHERE maPhieuQC=:code');
                        $s->execute(['res' => $decision, 'worker' => $qcWorker, 'notes' => 'Kế thừa QC đề nghị ' . $id . ' / ' . $qcCode, 'code' => $returnQC]);
                    } else {
                        $returnQC = 'QC-R-' . strtoupper(bin2hex(random_bytes(6)));
                        $attempt = $returnLast ? ((int) $returnLast['lanKiem'] + 1) : 1;
                        $s = $this->db->prepare("INSERT INTO qc_phieu_kiem_tra
                            (maPhieuQC,loaiNghiepVu,maChungTu,lanKiem,ketQuaQC,maNhanVienQC,ngayKiemTra,ghiChu)
                            VALUES (:qc,'TRA_VE',:source,:attempt,:res,:worker,NOW(),:notes)");
                        $s->execute([
                            'qc' => $returnQC,
                            'source' => $returnId,
                            'attempt' => $attempt,
                            'res' => $decision,
                            'worker' => $qcWorker,
                            'notes' => 'Kế thừa QC đề nghị ' . $id . ' / ' . $qcCode
                        ]);
                    }
                    $s = $this->db->prepare('INSERT INTO qc_chi_tiet_kiem_tra
                        (maPhieuQC,maSKU,maLo,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketQua)
                        SELECT :new,maSKU,maLo,soLuongKiemTra,soLuongDat,soLuongKhongDat,ketQua
                        FROM qc_chi_tiet_kiem_tra WHERE maPhieuQC=:old');
                    $s->execute(['new' => $returnQC, 'old' => $qcCode]);
                    if ($s->rowCount() < 1)
                        throw new \DomainException('Không sao chép được chi tiết kiểm định hàng trả.');
                }
            }
            // Chỉ lô hoàn toàn mới, chưa có tồn, mới được cập nhật chất lượng cả lô.
            // Lô cũ có tồn thực tế phải tách lô hàng chưa đạt để tránh làm sai tồn khác.
            if (in_array($kind, ['DE_NGHI_NHAP', 'NHAP', 'TRA_VE'], true)) {
                $upd = $this->db->prepare("UPDATE lo_hang SET trangThaiChatLuong=:status WHERE maLo=:lot AND trangThaiChatLuong IN ('CHO_KIEM','DAT') AND NOT EXISTS(SELECT 1 FROM ton_kho tk WHERE tk.maLo=:lot2 AND tk.soLuongThucTe>0)");
                foreach ($ready as $item) {
                    if ($item['bad'] > 0)
                        $upd->execute(['status' => 'CACH_LY', 'lot' => $item['lot'], 'lot2' => $item['lot']]);
                    elseif ($kind === 'DE_NGHI_NHAP' && $decision === 'DAT')
                        $upd->execute(['status' => 'DAT', 'lot' => $item['lot'], 'lot2' => $item['lot']]);
                }
            }
            $this->db->commit();
            return $qcCode;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction())
                $this->db->rollBack();
            throw $e;
        }
    }
}
