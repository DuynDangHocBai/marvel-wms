<?php

namespace App\Helpers;

/**
 * Helper: Phân trang chuẩn KiotViet dùng chung cho toàn bộ hệ thống Marvel WMS.
 */
class PaginationHelper
{
    public const DEFAULT_PER_PAGE = 10;

    /**
     * Tính toán metadata phân trang từ tổng số bản ghi và tham số $_GET['page'].
     */
    public static function make(int $totalRecords, int $perPage = self::DEFAULT_PER_PAGE, ?int $currentPage = null): array
    {
        $perPage = max(1, $perPage);
        $totalRecords = max(0, $totalRecords);
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));

        $requestedPage = $currentPage ?? (int) ($_GET['page'] ?? 1);
        $page = max(1, min($requestedPage, $totalPages));
        $offset = ($page - 1) * $perPage;

        $from = $totalRecords > 0 ? ($offset + 1) : 0;
        $to = $totalRecords > 0 ? min($totalRecords, $offset + $perPage) : 0;

        return [
            'page'         => $page,
            'perPage'      => $perPage,
            'totalRecords' => $totalRecords,
            'totalPages'   => $totalPages,
            'offset'       => $offset,
            'from'         => $from,
            'to'           => $to,
        ];
    }

    /**
     * Tạo URL giữ nguyên toàn bộ $_GET hiện tại và chỉ thay đổi tham số page.
     */
    public static function buildUrl(int $targetPage, array $extraParams = []): string
    {
        $query = array_merge($_GET, $extraParams);
        $query['page'] = max(1, $targetPage);
        return '?' . http_build_query($query);
    }

    /**
     * Tạo danh sách số trang hiển thị (thu gọn bằng '...' nếu > 7 trang).
     *
     * @return array<int|string>
     */
    public static function getPageWindow(int $currentPage, int $totalPages): array
    {
        if ($totalPages <= 7) {
            return range(1, $totalPages);
        }

        $pages = [1];
        $start = max(2, $currentPage - 1);
        $end = min($totalPages - 1, $currentPage + 1);

        if ($currentPage <= 3) {
            $start = 2;
            $end = 4;
        } elseif ($currentPage >= $totalPages - 2) {
            $start = $totalPages - 3;
            $end = $totalPages - 1;
        }

        if ($start > 2) {
            $pages[] = '...';
        }
        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }
        if ($end < $totalPages - 1) {
            $pages[] = '...';
        }

        $pages[] = $totalPages;
        return $pages;
    }

    /**
     * Phân trang trực tiếp trên câu lệnh SQL (COUNT(*) + LIMIT/OFFSET).
     *
     * @return array{items: array, pagination: array}
     */
    public static function paginateSql(\PDO $db, string $sql, array $params = [], int $perPage = self::DEFAULT_PER_PAGE): array
    {
        $countSql = "SELECT COUNT(*) FROM ({$sql}) AS _paginated_total";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $totalRecords = (int) $countStmt->fetchColumn();

        $pagination = self::make($totalRecords, $perPage);
        $pagedSql = $sql . ' LIMIT ' . (int) $pagination['perPage'] . ' OFFSET ' . (int) $pagination['offset'];
        $stmt = $db->prepare($pagedSql);
        $stmt->execute($params);

        return [
            'items'      => $stmt->fetchAll(\PDO::FETCH_ASSOC),
            'pagination' => $pagination,
        ];
    }

    /**
     * Phân trang trên mảng dữ liệu (dùng cho các màn hình cần slice sau xử lý).
     */
    public static function paginateArray(array $items, int $perPage = self::DEFAULT_PER_PAGE, ?int $currentPage = null): array
    {
        $pagination = self::make(count($items), $perPage, $currentPage);
        $sliced = array_slice($items, $pagination['offset'], $pagination['perPage']);
        return [
            'items'      => $sliced,
            'pagination' => $pagination,
        ];
    }

    /**
     * Render partial thanh phân trang chuẩn KiotViet.
     */
    public static function render(array $pagination): void
    {
        include dirname(__DIR__) . '/views/partials/pagination.php';
    }

    /**
     * Xuất toàn bộ dữ liệu khớp bộ lọc ra file CSV (UTF-8 BOM cho Excel).
     */
    public static function exportCsv(string $filename, array $headers, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }
}
