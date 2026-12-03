<?php

namespace App\Services;

use App\Config\Messages;
use App\Repositories\DieuPhoiRepository;

/** Kiểm tra và gợi ý vị trí nhập kho theo quy hoạch kệ, ô và FEFO. */
class DieuPhoiService
{
    private DieuPhoiRepository $repo;

    public function __construct(DieuPhoiRepository $repo)
    {
        $this->repo = $repo;
    }

    public function evaluateInboundRequest(string $maPhieuNhap, ?string $targetKho = null): array
    {
        $errors = [];
        if (trim($maPhieuNhap) === '') {
            return ['valid' => false, 'errors' => [Messages::DP_ALT_3_1_EMPTY_REQ]];
        }
        $req = $this->repo->getInboundRequest($maPhieuNhap);
        if (!$req)
            return ['valid' => false, 'errors' => [Messages::DP_EXC_4_1_LOAD_FAILED]];
        if ($req['trangThai'] !== 'CHO_DIEU_PHOI')
            $errors[] = Messages::DP_EXC_16_2_ALREADY_DISPATCHED;
        if ($targetKho !== null && $targetKho !== $req['maKho']) {
            $errors[] = 'Kho tiếp nhận phải khớp kho trên phiếu nguồn; nếu cần đổi kho phải điều chỉnh chứng từ trước.';
        }

        $khoId = $targetKho ?: $req['maKho'];
        $wh = $this->repo->getWarehouse($khoId);
        if (!$wh || $wh['trangThai'] !== 'HOAT_DONG')
            $errors[] = Messages::DP_ALT_5_1_NO_WH;

        $items = $req['items'] ?? [];
        $tongSoLuong = 0.0;
        $tongTheTich = 0.0;
        if (!$items)
            $errors[] = 'Phiếu nhập chưa có dòng hàng nào.';
        foreach ($items as $item) {
            $tongSoLuong += (float) $item['soLuong'];
            $unit = (float) ($item['theTichDonVi'] ?? 0);
            $volume = (float) ($item['tongTheTich'] ?? 0);
            if ($unit <= 0 || $volume <= 0) {
                $errors[] = "SKU {$item['maSKU']}: thiếu dữ liệu thể tích, không được suy ra 1 đơn vị = 1 m³.";
            } else {
                $tongTheTich += $volume;
            }
            if (
                ($item['maSKU'] ?? '') === '' || ($item['maLo'] ?? '') === ''
                || (float) ($item['soLuong'] ?? 0) <= 0
            ) {
                $errors[] = 'Phiếu có dòng thiếu SKU/lô hoặc số lượng hợp lệ.';
            }
            if (
                ($item['trangThaiChatLuong'] ?? '') !== 'DAT'
                || ($item['trangThaiLo'] ?? '') !== 'HOAT_DONG'
            ) {
                $errors[] = "Lô {$item['maLo']} chưa đạt QC hoặc đang bị khóa/cách ly.";
            }
            if (!empty($item['ngayHetHan']) && $item['ngayHetHan'] < date('Y-m-d')) {
                $errors[] = "Lô {$item['maLo']} hết hạn ({$item['ngayHetHan']}); không được nhập vùng kho hoạt động.";
            }
            if ($wh && !SlottingPolicy::warehouseMatches($wh, $item)) {
                $errors[] = "SKU {$item['maSKU']} ({$item['loaiHang']}) không phù hợp loại kho {$wh['loaiKho']} ({$khoId}).";
            }
        }
        if ($wh && (float) $wh['sucChuaKhaDung'] + 0.000001 < $tongTheTich) {
            $errors[] = Messages::DP_ALT_9_1_CAPACITY;
        }
        // Không kết luận đủ chỗ chỉ dựa vào tổng sức chứa: ô/kệ phải đúng SKU/lô.
        if (!$errors) {
            $positions = $this->repo->getAvailablePositionsForWarehouse($khoId);
            $expiry = [];
            foreach ($items as $item) {
                $expiry[$item['maSKU']] = $this->repo->getOldestStockExpiry($khoId, $item['maSKU']);
            }
            $plan = SlottingPolicy::buildPlan($items, $positions, $expiry);
            if (!$plan['valid'])
                $errors = array_merge($errors, $plan['errors']);
        }
        return [
            'valid' => empty($errors),
            'errors' => array_values(array_unique($errors)),
            'request' => $req,
            'warehouse' => $wh,
            'tongSoLuong' => $tongSoLuong,
            'tongTheTich' => $tongTheTich,
        ];
    }

    public function suggestPositions(string $maPhieuNhap, ?string $targetKho = null): array
    {
        $eval = $this->evaluateInboundRequest($maPhieuNhap, $targetKho);
        if (!$eval['valid'])
            return ['valid' => false, 'errors' => $eval['errors'], 'positions' => []];
        $req = $eval['request'];
        $khoId = $targetKho ?: $req['maKho'];
        $expiry = [];
        foreach ($req['items'] as $item) {
            $expiry[$item['maSKU']] = $this->repo->getOldestStockExpiry($khoId, $item['maSKU']);
        }
        return SlottingPolicy::buildPlan($req['items'], $this->repo->getAvailablePositionsForWarehouse($khoId), $expiry);
    }

    /** Bảo vệ dữ liệu dù người dùng sửa hidden input hoặc gửi POST trực tiếp. */
    public function validateDispatchPlan(string $maPhieuNhap, string $targetKho, array $allocLines, string $maNhanVienThucHien): array
    {
        $eval = $this->evaluateInboundRequest($maPhieuNhap, $targetKho);
        if (!$eval['valid'])
            return $eval;
        $errors = [];
        if (trim($maNhanVienThucHien) === '')
            $errors[] = 'Chưa chọn nhân viên kho thực hiện.';
        if (!$allocLines)
            return ['valid' => false, 'errors' => ['Chưa phân bổ ô/kệ nào.']];
        $expected = [];
        foreach ($eval['request']['items'] as $item) {
            $key = $item['maLo'] . '::' . $item['maSKU'];
            $expected[$key] = ($expected[$key] ?? 0) + (float) $item['soLuong'];
        }
        $actual = [];
        $byPosition = []; // dung lượng m³ đã cấp cho mỗi ô
        $binLot = [];
        $available = array_column($this->repo->getAvailablePositionsForWarehouse($targetKho), null, 'maViTri');
        $itemMap = [];
        foreach ($eval['request']['items'] as $item) {
            $itemMap[$item['maLo'] . '::' . $item['maSKU']] = $item;
        }
        foreach ($allocLines as $line) {
            $sku = (string) ($line['maSKU'] ?? '');
            $lot = (string) ($line['maLo'] ?? '');
            $bin = (string) ($line['maViTri'] ?? '');
            $qty = (float) ($line['soLuongDieuPhoi'] ?? 0);
            $key = $lot . '::' . $sku;
            if (!isset($expected[$key]) || !isset($available[$bin]) || !is_finite($qty) || $qty <= 0
                || abs($qty - round($qty, 3)) > 0.0000001) {
                $errors[] = 'Có dòng phân bổ không hợp lệ hoặc không thuộc phiếu nhập.';
                continue;
            }
            if (!SlottingPolicy::binMatches($available[$bin], $itemMap[$key])) {
                $errors[] = "Ô {$bin} không phù hợp SKU {$sku} / lô {$lot} hoặc sai công dụng kệ.";
                continue;
            }
            if (isset($binLot[$bin]) && $binLot[$bin] !== $key) {
                $errors[] = "Ô {$bin} bị phân bổ cho hai SKU/lô khác nhau.";
            }
            $binLot[$bin] = $key;
            $actual[$key] = ($actual[$key] ?? 0) + $qty;
            $byPosition[$bin] = ($byPosition[$bin] ?? 0) + $qty * (float) $itemMap[$key]['theTichDonVi'];
        }
        foreach ($expected as $key => $qty) {
            if (abs(($actual[$key] ?? 0) - $qty) > 0.001) {
                $errors[] = "Số lượng phân bổ của {$key} không khớp phiếu nhập (cần {$qty}).";
            }
        }
        foreach ($byPosition as $bin => $qty) {
            if ($qty > (float) $available[$bin]['sucChuaKhaDung'] + 0.000001) {
                $errors[] = "Ô {$bin} vượt sức chứa khả dụng.";
            }
        }
        return ['valid' => empty($errors), 'errors' => array_values(array_unique($errors))];
    }
}
