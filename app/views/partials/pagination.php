<?php
/**
 * Partial: Thanh phân trang chuẩn KiotViet tối giản.
 * @var array $pagination Mảng metadata từ PaginationHelper::make()
 */
use App\Helpers\PaginationHelper;

$totalRecords = (int) ($pagination['totalRecords'] ?? 0);
if ($totalRecords <= 0) {
    return;
}

$page       = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['totalPages'] ?? 1);
$from       = (int) ($pagination['from'] ?? 0);
$to         = (int) ($pagination['to'] ?? 0);
$window     = PaginationHelper::getPageWindow($page, $totalPages);

$btnBase = 'display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; font-size: 13px; border-radius: 6px; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #334155; font-weight: 500; transition: all .15s;';
$btnActive = 'display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; font-size: 13px; border-radius: 6px; text-decoration: none; border: 1px solid #1d4ed8; background: #1d4ed8; color: #fff; font-weight: 600;';
$btnDisabled = 'display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; font-size: 13px; border-radius: 6px; text-decoration: none; border: 1px solid #e2e8f0; background: #f8fafc; color: #94a3b8; pointer-events: none;';
?>
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; padding: 12px 16px; border-top: 1px solid #e2e8f0; background: #fff; border-bottom-left-radius: inherit; border-bottom-right-radius: inherit;">
    <div style="font-size: 13px; color: #64748b;">
        Hiển thị <strong style="color: #1e293b;"><?= $from ?>–<?= $to ?></strong> trên tổng <strong style="color: #1e293b;"><?= $totalRecords ?></strong> bản ghi
    </div>
    <nav aria-label="Phân trang" style="display: flex; align-items: center; gap: 4px; flex-wrap: wrap;">
        <?php if ($page > 1): ?>
            <a href="<?= htmlspecialchars(PaginationHelper::buildUrl($page - 1)) ?>" style="<?= $btnBase ?>">&laquo; Trước</a>
        <?php else: ?>
            <span style="<?= $btnDisabled ?>">&laquo; Trước</span>
        <?php endif; ?>

        <?php foreach ($window as $item): ?>
            <?php if ($item === '...'): ?>
                <span style="padding: 0 6px; color: #64748b; font-size: 13px;">...</span>
            <?php elseif ((int) $item === $page): ?>
                <span aria-current="page" style="<?= $btnActive ?>"><?= (int) $item ?></span>
            <?php else: ?>
                <a href="<?= htmlspecialchars(PaginationHelper::buildUrl((int) $item)) ?>" style="<?= $btnBase ?>"><?= (int) $item ?></a>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?= htmlspecialchars(PaginationHelper::buildUrl($page + 1)) ?>" style="<?= $btnBase ?>">Sau &raquo;</a>
        <?php else: ?>
            <span style="<?= $btnDisabled ?>">Sau &raquo;</span>
        <?php endif; ?>
    </nav>
</div>
