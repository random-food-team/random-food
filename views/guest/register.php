<section class="auth-page">
  <div class="auth-art"><span>🍜</span><p>Thêm một chút ngẫu nhiên,<br>thêm nhiều niềm vui.</p><small>RANDOM FOOD · MÓN NGON MỖI NGÀY</small></div>
  <form class="auth-card" method="post" action="<?= h(route_url('register')) ?>">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="register"><input type="hidden" name="return_page" value="register">
    <span class="section-kicker">THAM GIA CÙNG CHÚNG MÌNH</span><h1>Tạo tài khoản</h1><p>Lưu món yêu thích và khám phá thêm nhiều món ngon.</p>
    <label>Họ và tên<input name="name" type="text" autocomplete="name" required placeholder="Tên của bạn"></label>
    <label>Email<input name="email" type="email" autocomplete="email" required placeholder="you@example.com"></label>
    <label>Mật khẩu<input name="password" type="password" minlength="6" autocomplete="new-password" required placeholder="Ít nhất 6 ký tự"></label>
    <label>Nhập lại mật khẩu<input name="password_confirm" type="password" minlength="6" autocomplete="new-password" required placeholder="Nhập lại mật khẩu"></label>
    <button class="button button-primary auth-submit" type="submit">Đăng ký <span>→</span></button>
    <?php if (RandomFoodOAuthProvider::isConfigured('google') || RandomFoodOAuthProvider::isConfigured('facebook')): ?>
    <div class="auth-divider"><span>hoặc đăng ký bằng</span></div>
    <div class="social-login-buttons">
      <?php if (RandomFoodOAuthProvider::isConfigured('google')): ?><a class="social-login-button google-login-button" href="<?= h(route_url('oauth-google')) ?>">
        <svg class="google-logo" viewBox="0 0 18 18" aria-hidden="true">
          <path fill="#4285F4" d="M17.64 9.2c0-.63-.06-1.23-.16-1.8H9v3.4h4.84a4.14 4.14 0 0 1-1.8 2.72v2.26h2.92c1.71-1.58 2.68-3.9 2.68-6.58z"/>
          <path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.18l-2.92-2.26c-.8.54-1.84.86-3.04.86-2.34 0-4.32-1.58-5.03-3.71H.96v2.33A9 9 0 0 0 9 18z"/>
          <path fill="#FBBC05" d="M3.97 10.71A5.4 5.4 0 0 1 3.69 9c0-.59.1-1.17.28-1.71V4.96H.96A9 9 0 0 0 0 9c0 1.45.35 2.83.96 4.04l3.01-2.33z"/>
          <path fill="#EA4335" d="M9 3.58c1.32 0 2.5.45 3.44 1.35l2.58-2.58A8.65 8.65 0 0 0 9 0 9 9 0 0 0 .96 4.96l3.01 2.33C4.68 5.16 6.66 3.58 9 3.58z"/>
        </svg>
        Tiếp tục với Google
      </a><?php endif; ?>
      <?php if (RandomFoodOAuthProvider::isConfigured('facebook')): ?><a class="social-login-button" href="<?= h(route_url('oauth-facebook')) ?>"><strong class="facebook-mark">f</strong> Facebook</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <p class="auth-switch">Đã có tài khoản? <a href="<?= h(route_url('login')) ?>">Đăng nhập</a></p>
  </form>
</section>
