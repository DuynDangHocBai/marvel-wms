<?php
/** Kiểm thử đếm thông báo đồng bộ với danh sách phân bổ, KHÔNG truy cập MySQL. */
namespace App\Core {
    final class Auth {
        public static function getPermissions(): array {
            return ['modules' => array_fill_keys(['dieu-phoi','phan-bo','kiem-ke','hang-loi','lenh-dieu-phoi'], ['name'=>'Mô phỏng','default_url'=>'?route=dashboard/index'])];
        }
        public static function can(string $module, string $action): bool { return true; }
    }
    final class FakeStatement {
        public function execute(array $params = []): void {}
        public function fetchColumn(): int { return 0; }
    }
    final class FakeConnection {
        public function prepare(string $sql): FakeStatement { return new FakeStatement(); }
    }
    final class Database {
        public static function getConnection(): FakeConnection { return new FakeConnection(); }
    }
}
namespace App\Repositories {
    final class PhanBoRepository {
        public static array $pending = [];
        public static int $calls = 0;
        public function getPendingOrders(?string $keyword = null): array { self::$calls++; return self::$pending; }
    }
}
namespace {
    require __DIR__.'/../app/services/WorkflowNotificationService.php';
    use App\Repositories\PhanBoRepository;
    use App\Services\WorkflowNotificationService;
    $cases = [[1, 1], [0, 0], [3, 3]];
    foreach ($cases as [$n, $expected]) {
        PhanBoRepository::$pending = array_fill(0, $n, ['maLenhSX' => 'LSX_TEST']);
        $notifs = WorkflowNotificationService::forUser(['vaiTro' => 'QLK', 'maNhanVien' => 'NV_TEST']);
        $got = (int)($notifs['items']['phan-bo']['count'] ?? 0);
        if ($got !== $expected || $notifs['total'] !== $expected) {
            fwrite(STDERR, "FAIL: pending={$n}, notification={$got}, total={$notifs['total']}\n");
            exit(1);
        }
        echo "PASS: {$n} lenh trong danh sach => {$got} thong bao\n";
    }
    if (PhanBoRepository::$calls !== 3) {
        fwrite(STDERR, "FAIL: ham getPendingOrders khong duoc goi dung\n");
        exit(1);
    }
    echo "PASS: dem thong bao goi dung PhanBoRepository::getPendingOrders().\n";
    echo "GHI CHU: day la test gia lap. Can doi chieu voi MariaDB tren XAMPP.\n";
}
