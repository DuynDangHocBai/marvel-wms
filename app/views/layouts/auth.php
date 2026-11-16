<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Đăng nhập hệ thống') ?> - Marvel WMS</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons qua CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- ĐÃ VÔ HIỆU HÓA CSS CŨ TRÁNH XUNG ĐỘT STYLE -->
    <!-- <link rel="stylesheet" href="/marvel-wms/public/assets/css/app.css"> -->

    <!-- IMPECCABLE TASTE DESIGN SYSTEM -->
    <link rel="stylesheet" href="/marvel-wms/public/assets/css/system.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/marvel-wms/public/assets/css/components-base.css?v=<?= time() ?>">
    <link rel="stylesheet" href="/marvel-wms/public/assets/css/impeccable.css?v=<?= time() ?>">
</head>
<body style="background: linear-gradient(135deg, #F8FAFC 0%, #E2E8F0 100%);">
    <?= $content ?? '' ?>
    <script src="/marvel-wms/public/assets/js/system.js?v=<?= time() ?>"></script>
    <script src="/marvel-wms/public/assets/js/app.js?v=<?= time() ?>"></script>
</body>
</html>

