<?php

// Tải cấu hình thông báo tập trung của hệ thống
require_once dirname(__DIR__) . '/config/messages.php';

if (!function_exists('formatSo')) {
    /**
     * Định dạng số thống nhất ở mọi trang, loại bỏ triệt để phần thập phân thừa .00 hoặc .000:
     * - Tiền tệ ($isCurrency = true): dạng 109.000 đ
     * - Số lượng ($isCurrency = false): dạng 100,000 thay vì 100,000.00; 0.25 thay vì 0.250
     *
     * @param float|int|string|null $val Giá trị cần định dạng
     * @param bool $isCurrency Có phải tiền tệ hay không
     * @return string
     */
    function formatSo(float|int|string|null $val, bool $isCurrency = false): string
    {
        if ($val === null || $val === '') {
            return $isCurrency ? '0 đ' : '0';
        }

        $num = (float)$val;

        if ($isCurrency) {
            return number_format(round($num), 0, ',', '.') . ' đ';
        }

        $rounded = round($num, 2);
        if (abs($rounded) < 0.000001) {
            return '0';
        }

        // Nếu là số nguyên (sau làm tròn 2 chữ số), không hiển thị phần thập phân
        if (floor($rounded) == $rounded) {
            return number_format($rounded, 0, ',', '.');
        }

        // Số lẻ: tối đa 2 chữ số thập phân, bỏ số 0 thừa, phân cách kiểu Việt Nam
        $formatted = number_format($rounded, 2, ',', '.');
        return rtrim(rtrim($formatted, '0'), ',');
    }
}

if (!function_exists('isIntegerUnit')) {
    /**
     * Kiểm tra đơn vị tính có thuộc nhóm đếm nguyên (không hiển thị phần thập phân) hay không.
     */
    function isIntegerUnit(?string $donViTinh = ''): bool
    {
        $unit = mb_strtolower(trim((string) $donViTinh), 'UTF-8');
        if ($unit === '') {
            return false;
        }
        static $integerUnits = [
            'hộp', 'gói', 'cái', 'chiếc', 'thùng', 'chai', 'lon',
            'túi', 'bịch', 'vỉ', 'thanh', 'viên', 'bộ', 'cuộn',
            'tờ', 'lô', 'kiện',
        ];
        return in_array($unit, $integerUnits, true);
    }
}

if (!function_exists('formatSoLuong')) {
    /**
     * Định dạng số lượng chuẩn theo đơn vị tính:
     * - Đơn vị đếm nguyên (hộp, gói, cái, thùng, ...): làm tròn nguyên, 0 chữ số thập phân.
     * - Đơn vị đo lường (kg, lít, g, ml, ...) hoặc không truyền ĐVT: chỉ hiện phần thập phân khác 0, cắt số 0 thừa.
     */
    function formatSoLuong(float|int|string|null $soLuong, ?string $donViTinh = ''): string
    {
        if ($soLuong === null || $soLuong === '') {
            return '0';
        }
        $num = (float) $soLuong;
        if (abs($num) < 0.000001) {
            return '0';
        }
        if (isIntegerUnit($donViTinh)) {
            return number_format((float) round($num), 0, ',', '.');
        }
        $rounded = round($num, 2);
        if (abs($rounded) < 0.000001) {
            return '0';
        }
        if (floor($rounded) == $rounded) {
            return number_format($rounded, 0, ',', '.');
        }
        $formatted = number_format($rounded, 2, ',', '.');
        return rtrim(rtrim($formatted, '0'), ',');
    }
}

if (!function_exists('formatInputNumber')) {
    /**
     * Định dạng giá trị số cho thuộc tính value="..." của <input type="number"> (không dấu phẩy hàng nghìn, không .000 thừa).
     */
    function formatInputNumber(float|int|string|null $val, ?string $donViTinh = ''): string
    {
        if ($val === null || $val === '') {
            return '';
        }
        $num = (float) $val;
        if (isIntegerUnit($donViTinh)) {
            return (string) (int) round($num);
        }
        $formatted = number_format($num, 3, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');
        return $trimmed === '-0' ? '0' : $trimmed;
    }
}

if (!function_exists('getInputStep')) {
    /**
     * Trả về thuộc tính step chuẩn cho <input type="number"> theo đơn vị tính.
     */
    function getInputStep(?string $donViTinh = ''): string
    {
        return isIntegerUnit($donViTinh) ? '1' : 'any';
    }
}

if (!function_exists('asset')) {
    /**
     * Tạo đường dẫn asset tuyệt đối từ root của ứng dụng kèm timestamp chống cache.
     * Đảm bảo hoạt động chính xác ở cả localhost XAMPP trực tiếp lẫn qua VirtualHost/Alias.
     *
     * @param string $path Đường dẫn asset (vd: 'assets/css/impeccable.css' hoặc '/marvel-wms/public/assets/css/impeccable.css')
     * @return string Đường dẫn tuyệt đối chuẩn (vd: '/marvel-wms/public/assets/css/impeccable.css?v=1794672000')
     */
    function asset(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        
        // Loại bỏ tiền tố trùng lặp nếu có
        if (str_starts_with($cleanPath, 'marvel-wms/public/')) {
            $cleanPath = substr($cleanPath, strlen('marvel-wms/public/'));
        } elseif (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, strlen('public/'));
        }

        $fullDiskPath = dirname(__DIR__, 2) . '/public/' . $cleanPath;
        $version = file_exists($fullDiskPath) ? filemtime($fullDiskPath) : time();

        return '/marvel-wms/public/' . $cleanPath . '?v=' . $version;
    }
}

