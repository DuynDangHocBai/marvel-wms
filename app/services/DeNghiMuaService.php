<?php

namespace App\Services;

use App\Config\Messages;
use App\Repositories\DeNghiMuaRepository;

/**
 * Service xử lý nghiệp vụ Lập & Kiểm tra Đề nghị mua nguyên vật liệu (UC 2.3.3).
 */
class DeNghiMuaService
{
    private DeNghiMuaRepository $repo;

    public function __construct(DeNghiMuaRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Tính nhu cầu NVL từ kế hoạch đã duyệt.
     */
    public function calculateProposalFromPlan(string $maKeHoach): array
    {
        $plan = $this->repo->getPlanHeader($maKeHoach);

        if (!$plan) {
            return [
                'valid' => false,
                'errors' => ["Không tìm thấy kế hoạch sản xuất {$maKeHoach}."],
                'items' => [],
            ];
        }

        if ($plan['trangThai'] !== 'DA_DUYET') {
            return [
                'valid' => false,
                'errors' => ["Kế hoạch {$maKeHoach} chưa được phê duyệt."],
                'items' => [],
            ];
        }

        $allItems = $this->repo->getNVLDemandForPlan($maKeHoach);
        $items = [];

        foreach ($allItems as $item) {
            if ((float)($item['soLuongDeXuat'] ?? 0) <= 0) {
                continue;
            }
            $item['soLuongMua'] = (float)$item['soLuongDeXuat'];
            $item['thanhTien'] =
                (float)$item['soLuongMua'] * (float)($item['giaNhap'] ?? 0);
            $items[] = $item;
        }

        return [
            'valid' => true,
            'errors' => [],
            'plan' => $plan,
            'items' => $items,
            'allSufficient' => !empty($allItems) && empty($items),
        ];
    }

    /**
     * Kiểm tra dữ liệu trước khi lưu.
     * Dữ liệu tồn kho và đơn giá vẫn được Repository tính lại lần cuối.
     */
    public function validateProposalForm(array $formData): array
    {
        $errors = [];

        $maKeHoach = trim((string)($formData['maKeHoach'] ?? ''));

        // 1. Kiểm tra kế hoạch.
        $planDemandMap = [];

        if ($maKeHoach !== '') {
            $plan = $this->repo->getPlanHeader($maKeHoach);

            if (!$plan) {
                $errors[] = "Không tìm thấy kế hoạch sản xuất {$maKeHoach}.";
            } elseif ($plan['trangThai'] !== 'DA_DUYET') {
                $errors[] = "Kế hoạch sản xuất {$maKeHoach} chưa được phê duyệt.";
            } else {
                foreach ($this->repo->getNVLDemandForPlan($maKeHoach) as $demand) {
                    $planDemandMap[$demand['maSKU']] = true;
                }
            }
        }

        // 2. Kiểm tra ngày cần hàng.
        $ngayCanHang = trim((string)($formData['ngayCanHang'] ?? ''));
        $date = \DateTime::createFromFormat('!Y-m-d', $ngayCanHang);

        if (
            !$date ||
            $date->format('Y-m-d') !== $ngayCanHang ||
            $ngayCanHang < date('Y-m-d')
        ) {
            $errors[] = 'Ngày cần hàng không hợp lệ hoặc nhỏ hơn ngày hiện tại.';
        }

        // 3. Kiểm tra danh sách NVL.
        $items = $formData['items'] ?? [];
        $globalReason = trim((string)($formData['lyDo'] ?? ''));

        if (!is_array($items) || empty($items)) {
            $errors[] = 'Vui lòng thêm ít nhất một nguyên vật liệu.';
            return ['valid' => false, 'errors' => $errors];
        }

        $seenSku = [];
        $validCount = 0;
        $hasNonPlanWithoutReason = false;

        foreach ($items as $item) {
            if (!is_array($item)) {
                $errors[] = 'Dữ liệu một dòng nguyên vật liệu không hợp lệ.';
                continue;
            }

            $sku = strtoupper(trim((string)($item['maSKU'] ?? '')));

            if ($sku === '') {
                $errors[] = 'Có dòng nguyên vật liệu chưa có mã SKU.';
                continue;
            }

            if (isset($seenSku[$sku])) {
                $errors[] = "Nguyên vật liệu {$sku} bị trùng trong danh sách.";
                continue;
            }
            $seenSku[$sku] = true;

            $qtyRaw = $item['soLuongMua'] ?? '';

            if ($qtyRaw === '' || !is_numeric($qtyRaw)) {
                $errors[] = "Số lượng mua của {$sku} không hợp lệ.";
                continue;
            }

            $qty = (float)$qtyRaw;

            if (!is_finite($qty) || $qty < 0) {
                $errors[] = "Số lượng mua của {$sku} không được nhỏ hơn 0.";
                continue;
            }

            if ($qty == 0.0) {
                continue;
            }

            $validCount++;

            // Kiểm tra NVL có tồn tại và còn kinh doanh.
            $material = $this->repo->getMaterialBySku($sku);

            if (!$material) {
                $errors[] = "NVL {$sku} không tồn tại hoặc đã ngừng kinh doanh.";
                continue;
            }

            $isOutsidePlan = (
                $maKeHoach === '' ||
                !isset($planDemandMap[$sku])
            );

            if (
                $isOutsidePlan &&
                ($material['loaiHang'] ?? '') !== 'NGUYEN_VAT_LIEU'
            ) {
                $errors[] = "Mặt hàng {$sku} không phải nguyên vật liệu hợp lệ để thêm ngoài kế hoạch.";
                continue;
            }

            if ($isOutsidePlan) {
                $lineReason = trim((string)($item['lyDoRieng'] ?? ''));

                if ($lineReason === '' && $globalReason === '') {
                    $hasNonPlanWithoutReason = true;
                }
            }
        }

        if ($validCount === 0) {
            $errors[] = 'Đề nghị mua phải có ít nhất một NVL với số lượng mua lớn hơn 0.';
        }

        if ($hasNonPlanWithoutReason) {
            $errors[] = 'Vui lòng nhập lý do giải trình khi đề xuất mua NVL ngoài kế hoạch.';
        }

        return [
            'valid' => empty($errors),
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * Hủy đề nghị mua khi còn CHO_DUYET.
     */
    public function cancelProposal(
        string $maDeNghi,
        string $maNhanVien,
        string $lyDoHuy = '',
        ?string $maTaiKhoan = null
    ): array {
        $proposal = $this->repo->getProposalDetail($maDeNghi);

        if (!$proposal) {
            return [
                'success' => false,
                'error' => "Không tìm thấy đề nghị mua {$maDeNghi}.",
            ];
        }

        if ($proposal['trangThai'] !== 'CHO_DUYET') {
            return [
                'success' => false,
                'error' => "Không thể hủy đề nghị {$maDeNghi} vì trạng thái hiện tại không phải Chờ duyệt.",
            ];
        }

        $lyDoHuy = trim($lyDoHuy);

        if ($lyDoHuy === '') {
            return [
                'success' => false,
                'error' => 'Vui lòng nhập lý do hủy đề nghị mua.',
            ];
        }

        $ok = $this->repo->cancelProposal(
            $maDeNghi,
            $maNhanVien,
            $lyDoHuy,
            $maTaiKhoan
        );

        return [
            'success' => $ok,
            'error' => $ok ? null : "Không thể hủy đề nghị {$maDeNghi}. Có thể trạng thái đã thay đổi.",
        ];
    }
}
