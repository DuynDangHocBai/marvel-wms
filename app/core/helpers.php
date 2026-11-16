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

        // Nếu là số nguyên (hoặc phần thập phân bằng 0), không hiển thị .00
        if (floor($num) == $num) {
            return number_format($num, 0, '.', ',');
        }

        // Nếu có phần thập phân thực sự: tối đa 3 chữ số thập phân và bỏ các số 0 thừa
        $formatted = number_format($num, 3, '.', ',');
        return rtrim(rtrim($formatted, '0'), '.');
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

