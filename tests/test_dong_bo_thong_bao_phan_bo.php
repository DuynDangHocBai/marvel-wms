<?php
// Mock-only regression checks: no MySQL needed. Run with C:\xampp\php\php.exe tests\test_dong_bo_thong_bao_phan_bo.php
// Not a replacement for end-to-end checks on the user's database.
declare(strict_types=1);
namespace App\Core {
    final class Auth {
        public static function can(string $module, string $action): bool { return $action === 'index'; }
        public static function getPermissions(): array {
            $modules = [];
            foreach (['phan-bo','de-nghi-dieu-phoi','dieu-phoi','kiem-ke','hang-loi','lenh-dieu-phoi', 'kiem-dinh-qc'] as $key) {
                $modules[$key] = ['name' => $key, 'default_url' => '?route='.$key.'/index'];
            }
            return ['modules' => $modules];
        }
    }
    final class FakeStatement {
        private string $sql;
        public function __construct(string $sql) { $this->sql = $sql; }
        public function execute(array $params=[]): void { }
        public function fetchColumn(): int {
            if (str_contains($this->sql, '`bien_ban_kiem_ke`')) return FakeDatabase::$kiemKe;
            return 0;
        }
    }
    final class FakeDatabase {
        public static int $kiemKe = 0;
        public function prepare(string $sql): FakeStatement { return new FakeStatement($sql); }
    }
    final class Database {
        public static function getConnection(): FakeDatabase { return new FakeDatabase(); }
    }
}
namespace App\Repositories {
    final class PhanBoRepository {
        public static array $rows = [];
        public static int $calls = 0;
        public function getPendingOrders(?string $keyword = null): array {
            self::$calls++;
            return self::$rows;
        }
    }
}
namespace {
    require dirname(__DIR__).'/app/services/WorkflowNotificationService.php';
    use App\Core\FakeDatabase;
    use App\Repositories\PhanBoRepository;
    use App\Services\WorkflowNotificationService;
    $ok = 0;
    $fail = 0;
    function check(bool $valid,string $name): void {
        global $ok,$fail;
        if ($valid) { $ok++; echo "PASS: $name\n"; }
        else { $fail++; echo "FAIL: $name\n"; }
    }
    foreach ([3, 1, 0] as $n) {
        PhanBoRepository::$rows = array_fill(0,$n,['maLenhSX'=>'MOCK']);
        FakeDatabase::$kiemKe = 0;
        $result = WorkflowNotificationService::forUser(['vaiTro'=>'QLK','maNhanVien'=>'NV_TEST']);
        check(($result['items']['phan-bo']['count'] ?? 0) === $n, "Danh sach con $n => thong bao phan bo $n");
        check($result['total'] === $n, "Tong cong viec = $n khi cac phan he khac deu 0");
        check(($n === 0) === (!isset($result['items']['phan-bo'])), "Badge phan bo an khi n=$n");
    }
    FakeDatabase::$kiemKe = 2;
    PhanBoRepository::$rows = [];
    $result = WorkflowNotificationService::forUser(['vaiTro'=>'QLK','maNhanVien'=>'NV_TEST']);
    check(!isset($result['items']['phan-bo']), 'Khong co NVL can phan bo => khong co badge phan bo');
    check(($result['items']['kiem-ke']['count'] ?? -1) === 2, 'Giu nguyen thong bao kiem ke');
    check($result['total'] === 2, 'Chuông bao 2 viec khac, khong cong 3 viec da xong');
    $calls=PhanBoRepository::$calls;
    WorkflowNotificationService::forUser(['vaiTro'=>'QC','maNhanVien'=>'NV_QC']);
    check(PhanBoRepository::$calls === $calls, 'Vai tro QC khong truy van phan bo QLK');
    echo "KET QUA: {$ok}/".($ok+$fail)." dat; {$fail} loi\n";
    exit($fail===0 ? 0 : 1);
}
