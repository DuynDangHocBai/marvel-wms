<?php

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Repositories\PhanBoRepository;

/**
 * Số công việc nghiệp vụ đang chờ, dựa vào trạng thái thật trong MySQL.
 * KHÔNG phải số thông báo chưa đọc. Riêng đề nghị mới cần migration đi kèm.
 * Chỉ trả về các phân hệ mà vai trò hiện tại được phép xem.
 */
class WorkflowNotificationService
{
    /**
     * Một đề nghị còn mở từ lúc chờ QC cho đến khi phiếu nhập hoàn tất.
     * QLK đã duyệt không phải là trạng thái cuối của nghiệp vụ nhập kho.
     * Đếm theo đề nghị, không đếm các dòng hàng/lần QC.
     */
    private const OPEN_PROPOSAL_WHERE = <<<'SQL'
(d.trangThai IN ('CHO_QC', 'CHO_QLK')
 OR (d.trangThai = 'DA_DUYET'
     AND (p.maPhieuNhap IS NULL OR p.trangThai NOT IN ('DA_NHAP', 'HUY'))))
SQL;

    private static function proposalRule(?string $employeeId = null): array
    {
        $rule = [
            'from' => 'de_nghi_dieu_phoi_nhap d LEFT JOIN phieu_nhap_kho p ON p.maPhieuNhap = d.maPhieuNhap',
            'condition' => self::OPEN_PROPOSAL_WHERE,
            'label' => 'Đề nghị chưa hoàn tất (chờ QC, QLK hoặc nhập kho)',
        ];
        if ($employeeId !== null) {
            $rule['condition'] .= ' AND d.maNhanVienDeNghi = :employee';
            $rule['params'] = ['employee' => $employeeId];
        }
        return $rule;
    }

    /** Quy tắc đếm dùng chung cho Dashboard, chuông và menu; lọc theo quyền. */
    private static function rulesForRole(string $role, string $employeeId): array
    {
        return match ($role) {
            'QLK' => [
                'de-nghi-dieu-phoi' => self::proposalRule(),
                'kiem-dinh-qc' => [
                    'table' => 'vw_qc_cong_viec_cho',
                    'condition' => '1=1',
                    'label' => 'Phiếu chưa có kết luận QC cần theo dõi',
                ],
                'dieu-phoi' => [
                    'table' => 'phieu_nhap_kho',
                    // CHO_DIEU_PHOI: chưa phát lệnh; DA_DIEU_PHOI: đã phát nhưng chưa nhập xong.
                    'condition' => "trangThai IN ('CHO_DIEU_PHOI', 'DA_DIEU_PHOI')",
                    'label' => 'Phiếu nhập chưa hoàn tất điều phối / thực nhập',
                ],
                'phan-bo' => [
                    // getPendingOrders() là nguồn danh sách lệnh còn thiếu NVL.
                    'label' => 'Lệnh sản xuất còn nguyên liệu chưa phân bổ đủ',
                ],
                'kiem-ke' => [
                    'table' => 'bien_ban_kiem_ke',
                    'condition' => "trangThai IN ('CHO_QLK_DUYET','CHO_BGD_DUYET')",
                    'label' => 'Biên bản kiểm kê chưa hoàn tất phê duyệt',
                ],
                'hang-loi' => [
                    'table' => 'hang_loi_hong',
                    'condition' => "trangThai IN ('CHO_XU_LY','DANG_XU_LY')",
                    'label' => 'Hàng lỗi/hỏng chưa xử lý xong',
                ],
                'lenh-dieu-phoi' => [
                    'table' => 'lenh_dieu_phoi_kho',
                    'condition' => "trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')",
                    'label' => 'Lệnh điều phối nhân viên kho chưa hoàn tất',
                ],
            ],
            'NVK' => [
                'lenh-dieu-phoi' => [
                    'table' => 'lenh_dieu_phoi_kho',
                    'condition' => "maNhanVienThucHien = :employee AND trangThai IN ('CHO_THUC_HIEN','DANG_THUC_HIEN')",
                    'params' => ['employee' => $employeeId],
                    'label' => 'Lệnh điều phối được giao chưa hoàn tất',
                ],
            ],
            'LKH' => [
                'de-nghi-dieu-phoi' => self::proposalRule($employeeId),
                'de-nghi-mua' => [
                    'table' => 'de_nghi_mua_nvl',
                    'condition' => "maNhanVienLap = :employee AND trangThai = 'CHO_DUYET'",
                    'params' => ['employee' => $employeeId],
                    'label' => 'Đề nghị mua của bạn đang chờ duyệt',
                ],
                'lenh-san-xuat' => [
                    'table' => 'lenh_san_xuat',
                    'condition' => "trangThai = 'CHO_PHAT'",
                    'label' => 'Lệnh sản xuất chờ phát hành',
                ],
            ],
            'QC' => [
                'de-nghi-dieu-phoi' => self::proposalRule(),
                'kiem-dinh-qc' => [
                    'table' => 'vw_qc_cong_viec_cho',
                    'condition' => '1=1',
                    'label' => 'Phiếu đề nghị, nhập, xuất, trả về, hàng lỗi chờ QC',
                ],
                'hang-loi' => [
                    'table' => 'hang_loi_hong',
                    'condition' => "trangThai IN ('CHO_XU_LY','DANG_XU_LY')",
                    'label' => 'Hàng lỗi/hỏng còn cần xử lý',
                ],
                'dieu-phoi' => [
                    'table' => 'phieu_nhap_kho',
                    'condition' => "trangThai IN ('CHO_DIEU_PHOI','DA_DIEU_PHOI')",
                    'label' => 'Phiếu nhập chưa hoàn tất điều phối / thực nhập',
                ],
            ],
            'BGD' => [
                'de-nghi-dieu-phoi' => self::proposalRule(),
                'kiem-dinh-qc' => [
                    'table' => 'vw_qc_cong_viec_cho',
                    'condition' => '1=1',
                    'label' => 'Chứng từ còn chờ QC kiểm định',
                ],
                'dieu-phoi' => [
                    'table' => 'phieu_nhap_kho',
                    'condition' => "trangThai IN ('CHO_DIEU_PHOI','DA_DIEU_PHOI')",
                    'label' => 'Phiếu nhập chưa hoàn tất',
                ],
                'de-nghi-mua' => [
                    'table' => 'de_nghi_mua_nvl',
                    'condition' => "trangThai = 'CHO_DUYET'",
                    'label' => 'Đề nghị mua NVL còn chờ duyệt',
                ],
                'kiem-ke' => [
                    'table' => 'bien_ban_kiem_ke',
                    'condition' => "trangThai = 'CHO_BGD_DUYET'",
                    'label' => 'Biên bản kiểm kê chờ BGD duyệt',
                ],
                'hang-loi' => [
                    'table' => 'de_xuat_xu_ly_hang_loi',
                    'condition' => "trangThai = 'CHO_BGD_DUYET'",
                    'label' => 'Đề xuất xử lý hàng lỗi chờ BGD duyệt',
                ],
            ],
            default => [],
        };
    }

    public static function forUser(array $user): array
    {
        $role = (string) ($user['vaiTro'] ?? '');
        $employeeId = (string) ($user['maNhanVien'] ?? '');

        // Không suy ra '0' từ trạng thái QC đã DAT hoặc QLK đã duyệt;
        // công việc chỉ kết thúc khi chứng từ nguồn thực sự hoàn thành.
        $rules = self::rulesForRole($role, $employeeId);

        $permissions = Auth::getPermissions()['modules'] ?? [];
        $items = [];
        $total = 0;
        $errorCount = 0;

        try {
            $db = Database::getConnection();
        } catch (\Throwable $e) {
            error_log('Không thể tải thông báo nghiệp vụ: ' . $e->getMessage());
            return ['total' => 0, 'items' => [], 'errorCount' => 1];
        }

        foreach ($rules as $module => $rule) {
            if (!Auth::can($module, 'index') || !isset($permissions[$module])) {
                continue;
            }
            // Không truy vấn các công việc theo nhân viên nếu thiếu mã nhân viên.
            if (array_key_exists('employee', $rule['params'] ?? []) && $employeeId === '') {
                continue;
            }
            try {
                if ($module === 'phan-bo') {
                    // Một nguồn dữ liệu duy nhất: cùng hàm với trang phan-bo/index.
                    // Khi getPendingOrders() trả về [], badge Phân bổ cũng về 0.
                    $count = count((new PhanBoRepository())->getPendingOrders());
                } else {
                    // 'from' chỉ do mã nguồn khai báo (có JOIN), không phải input người dùng.
                    $from = $rule['from'] ?? ('`' . $rule['table'] . '`');
                    $sql = 'SELECT COUNT(*) FROM ' . $from . ' WHERE ' . $rule['condition'];
                    $stmt = $db->prepare($sql);
                    $stmt->execute($rule['params'] ?? []);
                    $count = max(0, (int) $stmt->fetchColumn());
                }
                if ($count === 0) {
                    continue;
                }
                $items[$module] = [
                    'count' => $count,
                    'label' => $rule['label'],
                    'name' => $permissions[$module]['name'] ?? $module,
                    'url' => $permissions[$module]['default_url'] ?? ('?route=' . $module . '/index'),
                ];
                $total += $count;
            } catch (\Throwable $e) {
                // Bảng/cột cũ không tồn tại sẽ không làm sập Dashboard.
                $errorCount++;
                error_log('Không thể đếm công việc ' . $module . ': ' . $e->getMessage());
            }
        }
        return ['total' => $total, 'items' => $items, 'errorCount' => $errorCount];
    }
}
