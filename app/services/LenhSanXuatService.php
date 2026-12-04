<?php

namespace App\Services;

use App\Config\Messages;
use App\Repositories\LenhSanXuatRepository;

/**
 * Service xử lý logic Tạo lệnh sản xuất & Tính toán nhu cầu NVL theo BOM (Prompt 4 - LKH).
 */
class LenhSanXuatService
{
    private LenhSanXuatRepository $repo;

    public function __construct(?LenhSanXuatRepository $repo = null)
    {
        $this->repo = $repo ?? new LenhSanXuatRepository();
    }

    /**
     * Xác định nhu cầu nguyên vật liệu theo BOM và đối chiếu tồn khả dụng (tại kho NVL chọn xuất hoặc toàn nhà máy, BR-06).
     */
    public function calculateNVLNeeds(array $itemsToProduce, string $maKhoNVL = ''): array
    {
        $bomTotal = [];

        foreach ($itemsToProduce as $it) {
            $sku = $it['maSKU'] ?? '';
            $qty = (float)($it['soLuongGiao'] ?? 0.0);

            if ($qty <= 0) {
                continue;
            }

            $boms = $this->repo->getBOM($sku);
            foreach ($boms as $b) {
                $nvlSku = $b['maNVL'];
                $unit = $b['donViTinh'];
                $name = $b['tenNVL'];
                $dinhMuc = (float)$b['soLuongDinhMuc'];
                $need = $qty * $dinhMuc;

                if (!isset($bomTotal[$nvlSku])) {
                    $bomTotal[$nvlSku] = [
                        'maSKU'         => $nvlSku,
                        'tenNVL'        => $name,
                        'donViTinh'     => $unit,
                        'soLuongCanCap' => 0.0,
                    ];
                }
                $bomTotal[$nvlSku]['soLuongCanCap'] += $need;
            }
        }

        $nvlList = [];
        $hasMissing = false;

        foreach ($bomTotal as $nvlSku => $data) {
            $canCap = round($data['soLuongCanCap'], 3);
            $tonKhaDung = round($this->repo->getTonKhaDung($nvlSku, $maKhoNVL), 3);

            if ($canCap <= $tonKhaDung) {
                $trangThai = 'DU';
                $thieu = 0.0;
            } else {
                $trangThai = 'THIEU';
                $thieu = round($canCap - $tonKhaDung, 3);
                $hasMissing = true;
            }

            $nvlList[] = [
                'maSKU'         => $nvlSku,
                'tenNVL'        => $data['tenNVL'],
                'tenHang'       => $data['tenNVL'],
                'donViTinh'     => $data['donViTinh'],
                'soLuongCanCap' => $canCap,
                'soLuongCan'    => $canCap,
                'tonKhaDung'    => $tonKhaDung,
                'soLuongThieu'  => $thieu,
                'trangThai'     => $trangThai,
            ];
        }

        $missingDetails = [];
        if ($hasMissing) {
            foreach ($nvlList as $item) {
                if ($item['trangThai'] === 'THIEU') {
                    $missingDetails[] = "{$item['tenNVL']}: " . formatSo($item['soLuongThieu']) . " {$item['donViTinh']}";
                }
            }
        }
        $canhBaoThieu = !empty($missingDetails)
            ? Messages::LSX_EXC_9_1_INSUFFICIENT . implode(', ', $missingDetails)
            : '';

        return [
            'canIssue'      => !$hasMissing,
            'hasMissing'    => $hasMissing,
            'nvlList'       => $nvlList,
            'nvlNeeds'      => $nvlList,
            'canhBaoThieu'  => $canhBaoThieu,
        ];
    }

    /**
     * Kiểm tra tính hợp lệ của dữ liệu form tạo lệnh sản xuất (hỗ trợ gom nhiều KHSX & 1 Xưởng = 1 SKU).
     */
    public function validateOrderForm(array $formData): array
    {
        $errors = [];
        $maKeHoachList = $formData['maKeHoachList'] ?? [];
        if (empty($maKeHoachList) && !empty($formData['maKeHoach'])) {
            $maKeHoachList = [$formData['maKeHoach']];
        }
        $maKeHoachList = array_values(array_unique(array_filter(array_map('trim', (array)$maKeHoachList))));

        if (empty($maKeHoachList)) {
            $errors[] = 'Vui lòng chọn ít nhất một kế hoạch sản xuất.';
            return ['valid' => false, 'errors' => $errors, 'items' => []];
        }

        $groupedData = $this->repo->getGroupedPlanItems($maKeHoachList);
        $plans = $groupedData['plans'];

        if (count($plans) !== count($maKeHoachList)) {
            $errors[] = 'Một hoặc nhiều kế hoạch sản xuất không tồn tại.';
            return ['valid' => false, 'errors' => $errors, 'items' => []];
        }

        foreach ($plans as $plan) {
            if ($plan['trangThai'] !== 'DA_DUYET') {
                $errors[] = "Kế hoạch sản xuất {$plan['maKeHoach']} chưa được Ban Giám Đốc phê duyệt.";
            }
        }
        if (!empty($errors)) {
            return ['valid' => false, 'errors' => $errors, 'items' => []];
        }

        $planRemainMap = [];
        foreach ($groupedData['groupedItems'] as $gItem) {
            $planRemainMap[$gItem['maSKU']] = (float)$gItem['tongConLai'];
        }

        $rawItems = $formData['items'] ?? [];
        if (!is_array($rawItems) || empty($rawItems)) {
            $errors[] = 'Vui lòng chọn sản phẩm và nhập số lượng cần giao lệnh sản xuất.';
            return ['valid' => false, 'errors' => $errors, 'items' => []];
        }

        if (count($rawItems) > 1) {
            $errors[] = 'Mỗi lệnh sản xuất chỉ được phát hành cho 1 mặt hàng thành phẩm tại 1 xưởng chuyên trách (1-1).';
            return ['valid' => false, 'errors' => $errors, 'items' => []];
        }

        $validItems = [];
        $resolvedWorkshop = null;

        foreach ($rawItems as $it) {
            $sku = trim((string)($it['maSKU'] ?? ''));
            $qty = (float)($it['soLuongGiao'] ?? 0);

            if ($qty <= 0) {
                $errors[] = "Số lượng giao sản xuất cho sản phẩm {$sku} phải lớn hơn 0.";
                continue;
            }

            $dedicated = $this->repo->getDedicatedWorkshopForSku($sku);
            if (!$dedicated) {
                $errors[] = "Thành phẩm {$sku} chưa được cấu hình xưởng chuyên trách đang hoạt động.";
                continue;
            }
            $resolvedWorkshop = $dedicated;

            $maxAvail = $planRemainMap[$sku] ?? 0.0;
            if ($qty > $maxAvail + 0.0001) {
                $errors[] = "Số lượng nhập vượt quá hạn mức còn lại của kế hoạch sản xuất (Tối đa: {$maxAvail})";
                continue;
            }

            $validItems[] = [
                'maSKU'       => $sku,
                'soLuongGiao' => $qty,
            ];
        }

        return [
            'valid'            => (count($errors) === 0),
            'errors'           => $errors,
            'items'            => $validItems,
            'dedicatedXuong'   => $resolvedWorkshop,
            'maKeHoachList'    => $maKeHoachList,
        ];
    }
}

