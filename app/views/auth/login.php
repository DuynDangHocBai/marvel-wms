<?php
use App\Core\Csrf;
use App\Core\View;

$fallbackAccounts = [
    ['tenDangNhap' => 'qtv01', 'vaiTro' => 'QTV', 'hoTen' => 'Quản Trị Viên', 'trangThai' => 'HOAT_DONG'],
    ['tenDangNhap' => 'bgd01', 'vaiTro' => 'BGD', 'hoTen' => 'Trần Giám Đốc', 'trangThai' => 'HOAT_DONG'],
    ['tenDangNhap' => 'lkh01', 'vaiTro' => 'LKH', 'hoTen' => 'Lê Kế Hoạch', 'trangThai' => 'HOAT_DONG'],
    ['tenDangNhap' => 'qlk01', 'vaiTro' => 'QLK', 'hoTen' => 'Quách Quản Kho', 'trangThai' => 'HOAT_DONG'],
    ['tenDangNhap' => 'nvk01', 'vaiTro' => 'NVK', 'hoTen' => 'Ngô Đình Trí', 'trangThai' => 'HOAT_DONG'],
    ['tenDangNhap' => 'qc01',  'vaiTro' => 'QC',  'hoTen' => 'Mai Kiểm Phẩm', 'trangThai' => 'HOAT_DONG'],
];
$quickAccounts = !empty($demoAccounts)
    ? array_values(array_filter($demoAccounts, static fn($a) => ($a['trangThai'] ?? 'HOAT_DONG') !== 'KHOA'))
    : $fallbackAccounts;
if (empty($quickAccounts)) {
    $quickAccounts = $fallbackAccounts;
}
?>
<style>
.mv-login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: #f1f5f9;
}
.mv-login-card {
    width: 100%;
    max-width: 920px;
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
    display: flex;
    flex-wrap: wrap;
}
.mv-login-left {
    width: 45%;
    background: linear-gradient(155deg, #1e3a8a 0%, #1d4ed8 100%);
    color: #ffffff;
    padding: 36px 32px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.mv-login-right {
    width: 55%;
    padding: 36px 40px;
    background: #ffffff;
}
.mv-brand-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}
.mv-brand-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.28);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}
.mv-feature-list {
    list-style: none;
    padding: 0;
    margin: 24px 0 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.mv-feature-list li {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13.5px;
    color: rgba(255, 255, 255, 0.92);
}
.mv-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.mv-input-wrap .mv-icon-left {
    position: absolute;
    left: 13px;
    color: #64748b;
    font-size: 15px;
    pointer-events: none;
}
.mv-input-wrap input {
    width: 100%;
    height: 42px;
    padding: 0 40px 0 38px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    color: #0f172a;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}
.mv-input-wrap input:focus {
    border-color: #1d4ed8;
    box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14);
}
.mv-eye-btn {
    position: absolute;
    right: 10px;
    background: none;
    border: none;
    color: #64748b;
    cursor: pointer;
    padding: 4px;
    font-size: 15px;
}
.mv-eye-btn:hover {
    color: #1d4ed8;
}
.mv-demo-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
}
.mv-demo-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
    cursor: pointer;
    text-align: left;
    transition: all .15s;
}
.mv-demo-btn:hover {
    border-color: #93c5fd;
    background: #eff6ff;
}
.mv-demo-btn.active {
    border-color: #1d4ed8;
    background: #eff6ff;
    box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.14);
}
@media (max-width: 768px) {
    .mv-login-left, .mv-login-right {
        width: 100%;
    }
    .mv-login-right {
        padding: 28px 24px;
    }
}
</style>

<div class="mv-login-page">
    <div class="mv-login-card">
        <div class="mv-login-left">
            <div>
                <div class="mv-brand-badge">
                    <span class="mv-brand-icon"><i class="bi bi-box-seam"></i></span>
                    <span style="font-size: 16px; font-weight: 800; letter-spacing: 0.04em;">MARVEL WMS</span>
                </div>
                <h2 style="font-size: 20px; font-weight: 700; margin: 0 0 6px; color: #fff;">HỆ THỐNG QUẢN LÝ KHO</h2>
                <p style="font-size: 13px; margin: 0; color: rgba(255,255,255,0.8);">
                    Marvel Sweet Enterprise Warehouse &amp; Production Core
                </p>

                <ul class="mv-feature-list">
                    <li><i class="bi bi-check2-circle"></i><span>Quản lý tồn kho &amp; xuất nhập chuẩn FEFO</span></li>
                    <li><i class="bi bi-check2-circle"></i><span>Hoạch định sản xuất &amp; định mức nguyên vật liệu</span></li>
                    <li><i class="bi bi-check2-circle"></i><span>Kiểm soát chất lượng QC &amp; kiểm kê kho minh bạch</span></li>
                </ul>
            </div>

            <div style="font-size: 12px; color: rgba(255,255,255,0.72); margin-top: 24px;">
                &copy; 2026 Marvel Sweet WMS &middot; Phiên bản 2.0
            </div>
        </div>

        <div class="mv-login-right">
            <h1 style="font-size: 21px; font-weight: 700; color: #0f172a; margin: 0 0 4px;">Đăng nhập hệ thống</h1>
            <p style="font-size: 13px; color: #64748b; margin: 0 0 18px;">Vui lòng nhập tài khoản nhân viên để tiếp tục</p>

            <?php View::partial('flash_message'); ?>

            <form method="POST" action="?route=auth/login">
                <?= Csrf::field() ?>

                <div style="margin-bottom: 14px;">
                    <label for="username" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Tên đăng nhập <span style="color: #dc2626;">*</span>
                    </label>
                    <div class="mv-input-wrap">
                        <i class="bi bi-person mv-icon-left"></i>
                        <input type="text"
                               id="username"
                               name="username"
                               placeholder="Nhập mã nhân viên hoặc username"
                               value="<?= htmlspecialchars($username ?? '') ?>"
                               required
                               autofocus>
                    </div>
                </div>

                <div style="margin-bottom: 12px;">
                    <label for="password" style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Mật khẩu <span style="color: #dc2626;">*</span>
                    </label>
                    <div class="mv-input-wrap">
                        <i class="bi bi-lock mv-icon-left"></i>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Nhập mật khẩu truy cập"
                               required>
                        <button type="button" class="mv-eye-btn" id="togglePasswordBtn" title="Hiện/ẩn mật khẩu">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #475569; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="remember" value="1" style="width: 15px; height: 15px; accent-color: #1d4ed8;">
                        Ghi nhớ đăng nhập
                    </label>
                </div>

                <button type="submit"
                        style="width: 100%; height: 42px; border: none; border-radius: 8px; background: #1d4ed8; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Đăng nhập vào hệ thống
                </button>
            </form>

            <?php if (($appEnv ?? 'dev') === 'dev'): ?>
                <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; font-size: 12px;">
                        <span style="font-weight: 700; color: #1e293b;">Chọn nhanh tài khoản kiểm thử</span>
                        <span style="color: #64748b;">Mật khẩu: <strong>123456</strong></span>
                    </div>
                    <div class="mv-demo-grid">
                        <?php foreach ($quickAccounts as $acc): ?>
                            <button type="button"
                                    class="mv-demo-btn"
                                    data-user="<?= htmlspecialchars($acc['tenDangNhap']) ?>"
                                    onclick="selectQuickAccount(this, '<?= htmlspecialchars($acc['tenDangNhap']) ?>')">
                                <span style="font-size: 12px; color: #0f172a; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?= htmlspecialchars($acc['tenDangNhap']) ?> - <?= htmlspecialchars($acc['hoTen'] ?? $acc['vaiTro']) ?>
                                </span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10px;">
                                    <?= htmlspecialchars($acc['vaiTro']) ?>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(() => {
    const pwdInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const toggleIcon = document.getElementById('togglePasswordIcon');
    if (toggleBtn && pwdInput && toggleIcon) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = pwdInput.type === 'password';
            pwdInput.type = isHidden ? 'text' : 'password';
            toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
})();

function selectQuickAccount(btn, username) {
    const userInp = document.getElementById('username');
    const pwdInp = document.getElementById('password');
    if (userInp) userInp.value = username;
    if (pwdInp) pwdInp.value = '123456';
    document.querySelectorAll('.mv-demo-btn').forEach(el => el.classList.remove('active'));
    if (btn) btn.classList.add('active');
}
</script>
