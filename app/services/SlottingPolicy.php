<?php

namespace App\Services;

/**
 * Quy tắc đề xuất ô/kệ cho nhập kho. Không coi tên kệ là công dụng:
 * công dụng và SKU/nhóm được lấy từ quy_hoach_ke, chức năng ô từ vi_tri_luu_kho.
 * Lưu ý: FEFO ưu tiên xuất theo HSD, không đánh đồng ngày nhập cũ với HSD ngắn.
 */
final class SlottingPolicy
{
    public static function requiredWarehouseType(array $item): string
    {
        $kind = strtoupper((string)($item['loaiHang'] ?? ''));
        if (in_array($kind, ['THANH_PHAM', 'TP'], true)) return 'KHO_THANH_PHAM';
        if ($kind === 'BAO_BI' || str_starts_with((string)($item['maSKU'] ?? ''), 'BB')) return 'KHO_BAO_BI';
        return 'KHO_NVL';
    }

    public static function warehouseMatches(array $warehouse, array $item): bool
    {
        if (($warehouse['trangThai'] ?? '') !== 'HOAT_DONG') return false;
        $actual = strtoupper((string)($warehouse['loaiKho'] ?? ''));
        $expected = self::requiredWarehouseType($item);
        if ($expected === 'KHO_THANH_PHAM') return in_array($actual, ['KHO_THANH_PHAM', 'KHO_TP'], true);
        if ($expected === 'KHO_BAO_BI') return in_array($actual, ['KHO_BAO_BI', 'KHO_NVL'], true);
        return $actual === 'KHO_NVL';
    }

    public static function lotPriority(array $item, ?string $oldestExpiry): string
    {
        $incoming = (string)($item['ngayHetHan'] ?? '');
        return $incoming !== '' && $oldestExpiry !== null && $incoming <= $oldestExpiry
            ? 'CU_UU_TIEN_XUAT' : 'MOI_DU_TRU';
    }

    /** Dữ liệu được GROUP_CONCAT trong repository. */
    private static function containsOther(?string $csv, string $wanted): bool
    {
        foreach (explode(',', (string)$csv) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate !== '' && $candidate !== $wanted) return true;
        }
        return false;
    }

    private static function matchesList(?string $pipeList, string $value): bool
    {
        if (trim((string)$pipeList) === '') return true;
        foreach (explode('|', (string)$pipeList) as $allowed) {
            if (trim($allowed) === $value) return true;
        }
        return false;
    }

    public static function binMatches(array $bin, array $item): bool
    {
        if (($bin['trangThai'] ?? '') !== 'HOAT_DONG' || (float)($bin['sucChuaKhaDung'] ?? 0) <= 0) return false;
        if (($bin['trangThaiKe'] ?? 'HOAT_DONG') !== 'HOAT_DONG') return false;
        if (($bin['khuVucFEFO'] ?? 'LINH_HOAT') === 'CACH_LY') return false;
        if (($bin['vaiTroKe'] ?? 'LINH_HOAT') === 'CACH_LY') return false;

        $kind = strtoupper((string)($item['loaiHang'] ?? ''));
        $binKind = strtoupper((string)($bin['loaiHangLuuTru'] ?? ''));
        if (in_array($kind, ['THANH_PHAM', 'TP'], true)) {
            $accepted = ['TP', 'THANH_PHAM', 'CHUNG', ''];
        } elseif ($kind === 'BAO_BI') {
            $accepted = ['NVL', 'NGUYEN_VAT_LIEU', 'BAO_BI', 'CHUNG', ''];
        } else {
            $accepted = ['NVL', 'NGUYEN_VAT_LIEU', 'CHUNG', ''];
        }
        if (!in_array($binKind, $accepted, true)) return false;

        $sku = (string)($item['maSKU'] ?? '');
        $lot = (string)($item['maLo'] ?? '');
        if ($sku === '' || $lot === '') return false;
        foreach (['maSKUUuTien', 'maSKUKe'] as $field) {
            if (!empty($bin[$field]) && $bin[$field] !== $sku) return false;
        }
        if (!self::matchesList($bin['nhomHangKe'] ?? null, (string)($item['nhomHang'] ?? ''))) return false;
        // Ô không được chứa SKU khác/lô khác: tách được từng HSD và truy vết.
        if (self::containsOther($bin['skusTon'] ?? null, $sku)
            || self::containsOther($bin['skusChoNhap'] ?? null, $sku)
            || self::containsOther($bin['losTon'] ?? null, $lot)
            || self::containsOther($bin['losChoNhap'] ?? null, $lot)) return false;
        // Hệ thống cũ có thể ghi sức chứa đã dùng nhưng thiếu bản ghi tồn thực tế.
        if ((float)($bin['sucChuaDaSuDung'] ?? 0) > 0 && empty($bin['losTon'])) return false;
        return true;
    }

    public static function rank(array $bin, array $item, string $priority): int
    {
        $score = 0;
        $sku = (string)($item['maSKU'] ?? '');
        $lot = (string)($item['maLo'] ?? '');
        // Vai trò kệ/tầng là dữ liệu quy hoạch có thật, ảnh hưởng trực tiếp tới đề xuất.
        $keRole = (string)($bin['vaiTroKe'] ?? 'LINH_HOAT');
        if ($keRole === 'DU_TRU' && $priority === 'MOI_DU_TRU') $score += 600;
        if ($keRole === 'XUAT_TRUOC' && $priority === 'CU_UU_TIEN_XUAT') $score += 600;
        if ($keRole === 'LINH_HOAT') $score += 40;
        if (($bin['maSKUKe'] ?? '') === $sku) $score += 180;
        if (($bin['maSKUUuTien'] ?? '') === $sku) $score += 120;
        if (in_array($lot, explode(',', (string)($bin['losTon'] ?? '')), true)) $score += 350;
        if (($bin['khuVucFEFO'] ?? 'LINH_HOAT') === $priority) $score += 250;
        if (($bin['khuVucFEFO'] ?? 'LINH_HOAT') === 'LINH_HOAT') $score += 50;
        if ((float)($bin['sucChuaDaSuDung'] ?? 0) <= 0) $score += 20;
        $score -= min(10, max(0, (int)($bin['tang'] ?? 1) - 1));
        return $score;
    }

    /** @return array{valid:bool, errors:array, positions:array} */
    public static function buildPlan(array $items, array $positions, array $oldestExpiryBySku = []): array
    {
        $output = [];
        $remainingCapacity = [];
        $allocatedLot = [];
        foreach ($positions as $p) {
            $remainingCapacity[$p['maViTri']] = (float)$p['sucChuaKhaDung']; // m3
        }
        foreach ($items as $item) {
            $sku = (string)($item['maSKU'] ?? '');
            $lot = (string)($item['maLo'] ?? '');
            $needed = (float)($item['soLuong'] ?? 0);
            $volumePerUnit = (float)($item['theTichDonVi'] ?? 0);
            if ($volumePerUnit <= 0 && $needed > 0) {
                $volumePerUnit = (float)($item['tongTheTich'] ?? 0) / $needed;
            }
            if ($needed <= 0 || $volumePerUnit <= 0) {
                return ['valid'=>false,'errors'=>["SKU {$sku} / lô {$lot} thiếu số lượng hoặc thể tích/đơn vị hợp lệ."],'positions'=>[]];
            }
            $priority = self::lotPriority($item, $oldestExpiryBySku[$sku] ?? null);
            $candidates = array_values(array_filter($positions, static function ($p) use ($item, $lot, $remainingCapacity, $allocatedLot) {
                return self::binMatches($p, $item)
                    && ($remainingCapacity[$p['maViTri']] ?? 0) > 0.000001
                    && (!isset($allocatedLot[$p['maViTri']]) || $allocatedLot[$p['maViTri']] === $lot);
            }));
            usort($candidates, static function ($a, $b) use ($item, $priority, $remainingCapacity, $needed) {
                $delta = self::rank($b, $item, $priority) <=> self::rank($a, $item, $priority);
                if ($delta !== 0) return $delta;
                $aFit = $remainingCapacity[$a['maViTri']] >= $needed * (float)($item['theTichDonVi'] ?: (($item['tongTheTich'] ?? 0) / max(0.001, (float)$item['soLuong']))) ? 1 : 0;
                $bFit = $remainingCapacity[$b['maViTri']] >= $needed * (float)($item['theTichDonVi'] ?: (($item['tongTheTich'] ?? 0) / max(0.001, (float)$item['soLuong']))) ? 1 : 0;
                if ($aFit !== $bFit) return $bFit <=> $aFit;
                return strcmp((string)$a['maViTri'], (string)$b['maViTri']);
            });
            foreach ($candidates as $p) {
                if ($needed <= 0.000001) break;
                $id = $p['maViTri'];
                $qty = floor(min($needed, $remainingCapacity[$id] / $volumePerUnit) * 1000 + 0.0000001) / 1000;
                if ($qty <= 0) continue;
                $reasons = [];
                if (($p['maSKUKe'] ?? '') === $sku) $reasons[] = 'Đúng kệ dành riêng cho SKU';
                elseif (!empty($p['nhomHangKe'])) $reasons[] = 'Đúng nhóm nguyên liệu của kệ';
                else $reasons[] = 'Kệ cho phép lưu linh hoạt';
                if (!empty($p['losTon'])) $reasons[] = 'Cùng mã lô hiện có';
                else $reasons[] = 'Ô không lẫn lô khác';
                if (($p['vaiTroKe'] ?? '') === 'DU_TRU' && $priority === 'MOI_DU_TRU') $reasons[] = 'Kệ được quy hoạch cho lô dự trữ';
                if (($p['vaiTroKe'] ?? '') === 'XUAT_TRUOC' && $priority === 'CU_UU_TIEN_XUAT') $reasons[] = 'Kệ được quy hoạch ưu tiên xuất';
                if (($p['khuVucFEFO'] ?? 'LINH_HOAT') === $priority) $reasons[] = 'Đúng vùng ưu tiên theo HSD';
                elseif (($p['khuVucFEFO'] ?? 'LINH_HOAT') === 'LINH_HOAT') $reasons[] = 'Ô linh hoạt';
                $output[] = [
                    'maLo' => $lot, 'maSKU' => $sku,
                    'tenHang' => $item['tenHang'] ?? $sku,
                    'donViTinh' => $item['donViTinh'] ?? '',
                    'maViTri' => $id, 'maKe' => $p['maKe'] ?? '',
                    'tang' => $p['tang'] ?? null, 'oChua' => $p['oChua'] ?? '',
                    'sucChuaKhaDung' => $p['sucChuaKhaDung'], // m3
                    'soLuongToiDaTheoO' => floor(((float)$p['sucChuaKhaDung'] / $volumePerUnit) * 1000) / 1000,
                    'soLuongDieuPhoi' => $qty,
                    'phanLoaiLo' => $priority,
                    'khuVucFEFO' => $p['khuVucFEFO'] ?? 'LINH_HOAT',
                    'chucNangKe' => $p['tenKe'] ?? ($p['maKe'] ?? 'Kệ chưa đặt tên'),
                    'lyDoGoiY' => implode('; ', $reasons),
                ];
                $remainingCapacity[$id] -= $qty * $volumePerUnit;
                $allocatedLot[$id] = $lot;
                $needed -= $qty;
            }
            if ($needed > 0.000001) {
                return [
                    'valid' => false,
                    'errors' => ["Không đủ ô đúng SKU/nhóm và lô cho {$sku} ({$lot}); còn thiếu " . round($needed, 3) . ' đơn vị. Kiểm tra bảng quy hoạch kệ, sức chứa hoặc chọn kho khác.'],
                    'positions' => [],
                ];
            }
        }
        return ['valid' => true, 'errors' => [], 'positions' => $output];
    }
}
