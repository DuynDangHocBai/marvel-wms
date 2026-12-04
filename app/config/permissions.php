<?php

/**
 * NGUỒN PHÂN QUYỀN DUY NHẤT (Single Source of Truth)
 * Quy định ma trận quyền XEM và GHI cho từng phân hệ/chức năng theo vai trò người dùng.
 * 6 Vai trò: QTV, BGD, LKH, QLK, NVK, QC
 */

return [
    // Định nghĩa các nhóm phân hệ cho Sidebar menu
    'groups' => [
        'KE_HOACH' => [
            'label' => 'KẾ HOẠCH',
            'icon' => 'bi-calendar4-week',
        ],
        'KHO' => [
            'label' => 'KHO',
            'icon' => 'bi-box-seam',
        ],
        'HE_THONG' => [
            'label' => 'HỆ THỐNG',
            'icon' => 'bi-gear',
        ],
    ],

    // Danh sách hành động thuộc nhóm XEM và GHI và PHÊ DUYỆT (BGD)
    'action_types' => [
        'view'    => ['index', 'detail', 'show', 'export', 'items-by-warehouse', 'xuat-nhap'],
        'write'   => ['create', 'store', 'update', 'chenh-lech', 'cancel', 'delete', 'confirm', 'receive', 'edit', 'complete'],
        'approve' => ['approve', 'reject'],
    ],

    // Ma trận phân quyền theo từng module
    'modules' => [
        // 1. Lập đề nghị mua NVL
        'de-nghi-mua' => [
            'name' => 'Lập đề nghị mua NVL',
            'description' => 'Tạo và theo dõi các đề nghị mua nguyên vật liệu phục vụ sản xuất',
            'group' => 'KE_HOACH',
            'icon' => 'bi-cart-plus',
            'default_url' => '?route=de-nghi-mua/index',
            'view' => ['LKH', 'BGD'],
            'write' => ['LKH'],
            'approve' => ['BGD'],
        ],
        // 2. Lập kế hoạch sản xuất
        'ke-hoach-san-xuat' => [
            'name'        => 'Lập kế hoạch sản xuất',
            'description' => 'Tổng hợp đơn hàng, lập kế hoạch sản xuất và tính nhu cầu nguyên vật liệu theo BOM',
            'group'       => 'KE_HOACH',
            'icon'        => 'bi-calendar-check',
            'default_url' => '?route=ke-hoach-san-xuat/index',
            'view'        => ['LKH', 'QLK', 'BGD'],
            'write'       => ['LKH'],
            'approve'     => ['BGD'],
        ],
        // 2b. Tra cứu tiến độ kế hoạch sản xuất (UC 2.5.1 - Chỉ đọc)
        'tien-do-ke-hoach' => [
            'name'        => 'Tra cứu tiến độ kế hoạch sản xuất',
            'description' => 'Tra cứu tiến độ thực hiện và tỷ lệ hoàn thành kế hoạch sản xuất (Chỉ đọc)',
            'group'       => 'KE_HOACH',
            'icon'        => 'bi-graph-up-arrow',
            'default_url' => '?route=tien-do-ke-hoach/index',
            'view'        => ['QLK', 'LKH', 'BGD', 'QTV'],
            'write'       => [],
        ],
        // 2. Tạo lệnh sản xuất
        'lenh-san-xuat' => [
            'name' => 'Tạo lệnh sản xuất',
            'description' => 'Lập kế hoạch và phát hành lệnh sản xuất bánh kẹo theo BOM',
            'group' => 'KE_HOACH',
            'icon' => 'bi-clipboard-data',
            'default_url' => '?route=lenh-san-xuat/index',
            'view' => ['LKH', 'QLK'],
            'write' => ['LKH'],
        ],

        // 3. Phân bổ số lượng
        'phan-bo' => [
            'name' => 'Phân bổ số lượng',
            'description' => 'Phân bổ số lượng nguyên vật liệu và thành phẩm lưu kho',
            'group' => 'KHO',
            'icon' => 'bi-pie-chart',
            'default_url' => '?route=phan-bo/index',
            'view' => ['QLK'],
            'write' => ['QLK'],
        ],

        // Kế hoạch tạo ĐỀ NGHỊ, QC kiểm hàng lỗi trả về, QLK mới có quyền phê duyệt.
        'de-nghi-dieu-phoi' => [
            'name' => 'Đề nghị nhập kho và điều phối',
            'description' => 'LKH lập đề nghị; QA/QC xét hàng trả về; QLK duyệt sinh phiếu nhập và phát điều phối',
            'group' => 'KE_HOACH',
            'icon' => 'bi-file-earmark-plus',
            'default_url' => '?route=de-nghi-dieu-phoi/index',
            'view' => ['LKH', 'QLK', 'BGD', 'QTV'],
            'write' => ['LKH', 'QLK', 'QTV'],
        ],

        // QC xem hộp thư tất cả chứng từ, chỉ QC được lưu kết luận.
        'kiem-dinh-qc' => [
            'name' => 'Phiếu chờ QC duyệt',
            'description' => 'Kiểm định đề nghị nhập, phiếu nhập/xuất, hàng trả về và hàng lỗi. Đạt mới chuyển QLK.',
            'group' => 'KHO',
            'icon' => 'bi-clipboard2-check',
            'default_url' => '?route=kiem-dinh-qc/index',
            'view' => ['QC'],
            'write' => ['QC'],
        ],

        // 4. Điều phối nhập kho
        'dieu-phoi' => [
            'name' => 'Điều phối nhập kho',
            'description' => 'Phân bổ kho, khu vực và vị trí lưu trữ cho hàng hóa đã kiểm tra đạt',
            'group' => 'KHO',
            'icon' => 'bi-arrow-left-right',
            'default_url' => '?route=dieu-phoi/index',
            'view' => ['QLK'],
            'write' => ['QLK'],
        ],

        // 5. Cập nhật chênh lệch kiểm kê
        'kiem-ke' => [
            'name' => 'Cập nhật chênh lệch kiểm kê',
            'description' => 'Ghi nhận và xử lý chênh lệch số lượng kiểm kê thực tế so với sổ sách',
            'group' => 'KHO',
            'icon' => 'bi-clipboard-check',
            'default_url' => '?route=kiem-ke/index',
            'view' => ['QLK', 'BGD', 'QTV'],
            'write' => ['QLK', 'QTV'],
            'approve' => ['BGD'],
        ],

        // 6. Đề xuất xử lý hàng lỗi hỏng
        'hang-loi' => [
            'name' => 'Đề xuất xử lý hàng lỗi hỏng',
            'description' => 'Lập phương án xử lý hàng hỏng, hàng cận hạn và chờ phê duyệt',
            'group' => 'KHO',
            'icon' => 'bi-exclamation-triangle',
            'default_url' => '?route=hang-loi/index',
            'view' => ['QLK', 'QC', 'BGD'],
            'write' => ['QLK', 'QC'],
            'approve' => ['BGD'],
        ],

        // 6c. Phiếu nhập kho
        'yeu-cau-nhap' => [
            'name'        => 'Phiếu nhập kho',
            'description' => 'Tra cứu, lập phiếu nhập kho, kiểm định chất lượng và cập nhật tồn kho',
            'group'       => 'KHO',
            'icon'        => 'bi-box-arrow-in-down',
            'default_url' => '?route=yeu-cau-nhap/index',
            'view'        => ['LKH', 'QLK', 'NVK', 'BGD', 'QTV'],
            'write'       => ['LKH', 'QLK', 'NVK', 'QTV'],
        ],

        // 6d. Phiếu xuất kho
        'phieu-xuat' => [
            'name'        => 'Phiếu xuất kho',
            'description' => 'Tra cứu, lập phiếu xuất kho theo FEFO/QC và cập nhật tồn kho',
            'group'       => 'KHO',
            'icon'        => 'bi-box-arrow-right',
            'default_url' => '?route=phieu-xuat/index',
            'view'        => ['NVK', 'QLK', 'BGD', 'QTV'],
            'write'       => ['NVK', 'QLK', 'QTV'],
        ],

        // 6b. Quản lý thông tin sản phẩm (UC 2.2.2)
        'products' => [
            'name' => 'Thông tin sản phẩm',
            'description' => 'Quản lý danh mục nguyên vật liệu, thành phẩm, bao bì và trạng thái kinh doanh',
            'group' => 'KHO',
            'icon' => 'bi-boxes',
            'default_url' => '?route=products/index',
            'view' => ['QLK', 'LKH', 'QC', 'NVK'],
            'write' => ['QLK'],
        ],

        // 7. Lệnh điều phối được giao (Dành riêng cho NVK và QLK giám sát)
        'lenh-dieu-phoi' => [
            'name' => 'Lệnh điều phối được giao',
            'description' => 'Danh sách nhiệm vụ vận chuyển, bốc dỡ và xếp dỡ hàng vào ô kệ',
            'group' => 'KHO',
            'icon' => 'bi-card-checklist',
            'default_url' => '?route=lenh-dieu-phoi/index',
            'view' => ['NVK', 'QLK', 'BGD', 'QTV'],
            'write' => ['NVK'], // Chỉ NVK được giao mới có quyền nhận lệnh và xác nhận nhập thực tế
        ],

        // 8. Quản lý tài khoản (Chỉ QTV)
        'tai-khoan' => [
            'name' => 'Quản lý tài khoản',
            'description' => 'Cấp phát, phân quyền và khóa tài khoản người dùng hệ thống',
            'group' => 'HE_THONG',
            'icon' => 'bi-people',
            'default_url' => '?route=tai-khoan/index',
            'view' => ['QTV'],
            'write' => ['QTV'],
        ],

        // 9. Nhật ký hệ thống (QTV và BGD xem)
        'nhat-ky' => [
            'name' => 'Nhật ký hệ thống',
            'description' => 'Theo dõi lịch sử truy cập, thay đổi dữ liệu và nhật ký bảo mật',
            'group' => 'HE_THONG',
            'icon' => 'bi-journal-text',
            'default_url' => '?route=nhat-ky/index',
            'view' => ['QTV', 'BGD'],
            'write' => [], // Nhật ký chỉ đọc, sinh tự động từ Service
        ],
        // Tra cứu thông tin theo lô
        'tra-cuu-lo' => [
            'name'        => 'Tra cứu thông tin theo lô',
            'description' => 'Tra cứu thông tin lô hàng, số lượng tồn kho và chất lượng',
            'group'       => 'KHO',
            'icon'        => 'bi-search',
            'default_url' => '?route=tra-cuu-lo/index',
            'view'        => ['LKH', 'QLK', 'QC', 'NVK'],
            'write'       => [],
        ],

        // Tra cứu lịch sử dịch chuyển kho (UC 2.1.1)
        'giao-dich-kho' => [
            'name'        => 'Lịch sử dịch chuyển kho',
            'description' => 'Tra cứu lịch sử dịch chuyển kho theo mặt hàng, kho, vị trí, lô và thời gian',
            'group'       => 'KHO',
            'icon'        => 'bi-clock-history',
            'default_url' => '?route=giao-dich-kho/index',
            'view'        => ['QLK', 'LKH', 'NVK', 'BGD', 'QTV'],
            'write'       => [],
        ],

        // Báo cáo giao dịch xuất nhập (Tổng hợp Xuất - Nhập - Tồn)
        'bao-cao' => [
            'name'        => 'Báo cáo giao dịch xuất nhập',
            'description' => 'Báo cáo tổng hợp xuất - nhập - tồn theo mặt hàng và kho',
            'group'       => 'KHO',
            'icon'        => 'bi-bar-chart-line',
            'default_url' => '?route=bao-cao/xuat-nhap',
            'view'        => ['QLK', 'BGD', 'QTV'],
            'write'       => [],
        ],
    ],
];
