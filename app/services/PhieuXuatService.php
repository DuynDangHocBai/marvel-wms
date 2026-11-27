<?php

namespace App\Services;

use App\Config\Messages;

/**
 * Service nghiệp vụ Lập phiếu xuất kho (Cao Xuân Nguyên).
 * Quy tắc (theo đặc tả Use Case):
 *  - B6 / Exception 6.1: Số lượng thực xuất >= 0, không vượt quá số lượng cần xuất
 *    và không vượt quá số lượng tồn kho của lô tại vị trí.
 *  - Phiếu phải có ít nhất 1 dòng có số lượng thực xuất > 0.
 *  - Đơn giá xuất lấy theo giá nhập của mặt hàng; Thành tiền = SL thực xuất x Đơn giá.
 */
class PhieuXuatService
{
    /**
     * Kiểm tra số lượng thực xuất nhập từ form so với lệnh điều phối.
     *
     * @param array $order   Kết quả PhieuXuatRepository::getOrderForExport()
     * @param array $qtyInput Mảng [ctId => số lượng thực xuất]
     */
    public function validate(array $order, array $qtyInput, string $ghiChu = ''): array
    {
        $errors = [];
        $lines = [];
        $tongSoLuong = 0.0;
        $tongGiaTri = 0.0;

        if (!empty($order['maPhieuXuatDaLap'])) {
            $errors[] = "Lệnh điều phối {$order['maPhieuPhanBo']} đã được lập phiếu xuất {$order['maPhieuXuatDaLap']}.";
        }

        foreach ($order['items'] as $it) {
            $id = (string)$it['id'];
            $raw = trim((string)($qtyInput[$id] ?? ''));
            $canXuat = (float)$it['soLuongCanXuat'];
            $ton = (float)$it['soLuongTon'];
            $label = "{$it['tenHang']} - lô " . ($it['soLo'] ?? $it['maLo']);

            if ($raw === '' || !is_numeric($raw) || (float)$raw < 0) {
                $errors[] = "{$label}: số lượng thực xuất phải là số không âm.";
                continue;
            }

            $qty = round((float)$raw, 3);
            if ($qty > $canXuat || $qty > $ton) {
                $errors[] = Messages::PX_EXC_6_1_INVALID_QTY
                    . " ({$label}: thực xuất " . formatSo($qty)
                    . ' / cần xuất ' . formatSo($canXuat)
                    . ' / tồn ' . formatSo($ton) . ')';
                continue;
            }

            $donGia = (float)($it['giaNhap'] ?? 0);
            $thanhTien = round($qty * $donGia, 2);
            $tongSoLuong += $qty;
            $tongGiaTri += $thanhTien;

            $lines[] = [
                'ctId'            => $id,
                'maLo'            => $it['maLo'],
                'maViTri'         => $it['maViTri'],
                'maSKU'           => $it['maSKU'],
                'tenHang'         => $it['tenHang'],
                'soLuongCanXuat'  => $canXuat,
                'soLuongThucXuat' => $qty,
                'donGia'          => $donGia,
                'thanhTien'       => $thanhTien,
            ];
        }

        if (empty($errors) && $tongSoLuong <= 0) {
            $errors[] = 'Vui lòng nhập số lượng thực xuất lớn hơn 0 cho ít nhất một dòng hàng.';
        }

        if (mb_strlen($ghiChu) > 1000) {
            $errors[] = 'Ghi chú tối đa 1.000 ký tự.';
        }

        return [
            'valid'       => empty($errors),
            'errors'      => $errors,
            'lines'       => $lines,
            'tongSoLuong' => $tongSoLuong,
            'tongGiaTri'  => $tongGiaTri,
        ];
    }
}
