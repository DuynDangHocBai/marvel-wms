<div class="p-3" style="background-color: #f8f9fa; min-height: calc(100vh - 120px);">
    <div class="card shadow-sm border-0 text-center p-5 mx-auto my-4" style="max-width: 650px;">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center bg-light text-muted rounded-circle border" style="width: 80px; height: 80px; font-size: 36px;">
            <i class="bi bi-question-circle"></i>
        </div>

        <h3 class="fw-bold text-dark mb-2">404 - Không tìm thấy trang yêu cầu</h3>

        <p class="text-muted mb-4 small">
            Route: <code class="bg-light px-2 py-1 rounded text-primary"><?= htmlspecialchars($requestedRoute ?? $_GET['route'] ?? 'N/A') ?></code><br>
            Hệ thống không tìm thấy tài nguyên tương ứng trong danh mục định tuyến hợp lệ.
        </p>

        <div class="d-flex justify-content-center gap-2">
            <a href="?route=dashboard/index" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-house-door me-1"></i> Về Trang chủ
            </a>
            <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm px-3">
                Quay lại trang trước
            </a>
        </div>
    </div>
</div>
