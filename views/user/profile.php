<?php $user = $state['user'] ?? ['name' => 'Khách trải nghiệm', 'email' => 'Chưa đăng nhập']; ?>
<section class="page-intro profile-intro">
  <span class="section-kicker">TÀI KHOẢN CỦA BẠN</span>
  <h1>Hồ sơ cá nhân</h1>
  <p>Quản lý thông tin, bảo mật và những đóng góp của bạn cho cộng đồng.</p>
</section>

<div class="profile-layout">
  <aside class="profile-nav profile-sidebar panel">
    <div class="profile-identity">
      <div class="avatar"><?= h(rf_substr($user['name'], 1)) ?></div>
      <strong><?= h($user['name']) ?></strong>
      <span><?= h($user['email']) ?></span>
      <?php if ($state['user']): ?><span class="profile-account-status"><i></i> Tài khoản đang hoạt động</span><?php endif; ?>
    </div>
    <nav class="profile-menu" aria-label="Điều hướng tài khoản">
      <a class="nav-link is-active" href="<?= h(route_url('profile')) ?>"><span aria-hidden="true">◉</span> Thông tin cá nhân</a>
      <a class="nav-link" href="<?= h(route_url('favorites')) ?>"><span aria-hidden="true">♡</span> Món yêu thích <b><?= count($state['favorites']) ?></b></a>
      <a class="nav-link" href="<?= h(route_url('history')) ?>"><span aria-hidden="true">↻</span> Lịch sử random <b><?= count($state['history']) ?></b></a>
      <a class="nav-link" href="<?= h(route_url('settings')) ?>"><span aria-hidden="true">⚙</span> Cài đặt</a>
    </nav>
    <?php if ($state['user']): ?>
      <?= post_form_open('logout', 'profile', 'profile-logout-form') ?>
        <button class="profile-logout" type="submit"><span aria-hidden="true">↪</span> Đăng xuất</button>
      </form>
    <?php endif; ?>
  </aside>

  <div class="profile-content">
    <?php if ($state['user']): ?>
      <div class="user-stats-row profile-stats">
        <a class="user-stat-box" href="<?= h(route_url('favorites')) ?>">
          <span>Món yêu thích</span>
          <strong><?= (int)$userStats['favorites'] ?></strong>
          <small>Xem danh sách <span aria-hidden="true">→</span></small>
        </a>
        <a class="user-stat-box" href="<?= h(route_url('history')) ?>">
          <span>Lượt random</span>
          <strong><?= (int)$userStats['history'] ?></strong>
          <small>Xem lịch sử <span aria-hidden="true">→</span></small>
        </a>
        <div class="user-stat-box">
          <span>Đánh giá đã gửi</span>
          <strong><?= (int)$userStats['reviews'] ?></strong>
          <small>Chia sẻ trải nghiệm</small>
        </div>
      </div>

      <section class="panel profile-section">
        <header class="profile-section-header">
          <span class="profile-section-icon" aria-hidden="true">◉</span>
          <div><h2>Thông tin cá nhân</h2><p>Cập nhật tên hiển thị trên hồ sơ của bạn.</p></div>
        </header>
        <?= post_form_open('update-profile', 'profile', 'profile-fields profile-basic-form') ?>
          <label>Tên hiển thị<input name="name" value="<?= h($user['name']) ?>" required autocomplete="name"></label>
          <label>Email đăng nhập<input value="<?= h($user['email']) ?>" disabled autocomplete="email"><small>Email được liên kết với tài khoản và không thể thay đổi.</small></label>
          <div class="profile-form-actions"><button class="button button-primary" type="submit">Lưu thay đổi</button></div>
        </form>
      </section>

      <?php $hasPassword = !empty($user['password_hash']); ?>
      <section class="panel profile-section">
        <header class="profile-section-header">
          <span class="profile-section-icon" aria-hidden="true">⌑</span>
          <div>
            <h2><?= $hasPassword ? 'Đổi mật khẩu' : 'Tạo mật khẩu đăng nhập' ?></h2>
            <p><?= $hasPassword ? 'Thay đổi mật khẩu định kỳ để bảo vệ tài khoản.' : 'Bạn có thể đăng nhập bằng email mà không cần dùng Google.' ?></p>
          </div>
        </header>
        <?= post_form_open('change-password', 'profile', 'profile-fields profile-password-form') ?>
          <?php if ($hasPassword): ?><label>Mật khẩu hiện tại<input name="current_password" type="password" required autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại"></label><?php endif; ?>
          <div class="profile-password-grid">
            <label>Mật khẩu mới<input name="new_password" type="password" minlength="6" required autocomplete="new-password" placeholder="Ít nhất 6 ký tự"></label>
            <label>Xác nhận mật khẩu mới<input name="confirm_password" type="password" minlength="6" required autocomplete="new-password" placeholder="Nhập lại mật khẩu mới"></label>
          </div>
          <div class="profile-form-actions"><button class="button button-light" type="submit"><?= $hasPassword ? 'Cập nhật mật khẩu' : 'Tạo mật khẩu' ?></button></div>
        </form>
      </section>

      <section class="panel profile-section">
        <header class="profile-section-header">
          <span class="profile-section-icon" aria-hidden="true">★</span>
          <div><h2>Đánh giá của tôi <span class="profile-count"><?= count($userReviews) ?></span></h2><p>Những chia sẻ của bạn về các món ăn.</p></div>
        </header>
        <?php if ($userReviews !== []): ?>
          <div class="user-reviews-stack profile-activity-list">
            <?php foreach ($userReviews as $rev): ?>
              <article class="user-review-row profile-activity-row">
                <div class="profile-activity-copy">
                  <div class="profile-activity-title">
                    <a href="<?= h(route_url('detail', ['id' => $rev['mealId']])) ?>"><strong><?= h($rev['mealEmoji'] . ' ' . $rev['mealName']) ?></strong></a>
                    <span class="status-pill <?= $rev['status'] === 'Chờ duyệt' ? 'is-pending' : '' ?>"><?= h($rev['status']) ?></span>
                  </div>
                  <p><span class="profile-review-rating" aria-label="<?= (int)$rev['rating'] ?> trên 5 sao"><?= str_repeat('★', (int)$rev['rating']) ?></span> <?= h($rev['text']) ?></p>
                </div>
                <?= post_form_open('delete-own-review', 'profile', 'profile-row-action') ?>
                  <input type="hidden" name="review_id" value="<?= h($rev['id']) ?>">
                  <button class="text-button" type="submit">Xóa</button>
                </form>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="profile-empty-state"><span aria-hidden="true">☆</span><p>Bạn chưa gửi đánh giá nào.</p><a class="text-link" href="<?= h(route_url('explore')) ?>">Khám phá món ăn <span aria-hidden="true">→</span></a></div>
        <?php endif; ?>
      </section>

      <section class="panel profile-section">
        <header class="profile-section-header">
          <span class="profile-section-icon" aria-hidden="true">＋</span>
          <div><h2>Đề xuất món ăn mới</h2><p>Gợi ý món ngon để đội ngũ quản trị xem xét thêm vào thực đơn.</p></div>
        </header>
        <?= post_form_open('suggest-meal', 'profile', 'profile-fields profile-suggestion-form') ?>
          <label>Tên món ăn<input name="name" maxlength="80" required placeholder="Ví dụ: Bún cá Nha Trang"></label>
          <div class="suggest-grid">
            <label>Danh mục<select name="category"><?php foreach ($state['categories'] as $cat): ?><option value="<?= h($cat['id']) ?>"><?= h($cat['emoji'] . ' ' . $cat['name']) ?></option><?php endforeach; ?></select></label>
            <label>Vùng miền<select name="location"><?php foreach (['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'] as $loc): ?><option value="<?= h($loc) ?>"><?= h($loc) ?></option><?php endforeach; ?></select></label>
            <label>Giá tham khảo<input name="price" maxlength="40" placeholder="35.000–55.000đ"></label>
            <label>Thời gian chuẩn bị<input name="prep_time" maxlength="30" placeholder="25 phút"></label>
          </div>
          <label>Mô tả ngắn<textarea name="description" maxlength="250" rows="3" placeholder="Hương vị hoặc điểm đặc trưng của món..."></textarea></label>
          <div class="profile-form-actions"><button class="button button-primary" type="submit">Gửi đề xuất món</button></div>
        </form>
        <?php if ($userSuggestions !== []): ?>
          <div class="user-reviews-stack profile-activity-list">
            <?php foreach ($userSuggestions as $sug): ?>
              <article class="user-review-row profile-activity-row">
                <div class="profile-activity-copy">
                  <div class="profile-activity-title">
                    <strong><?= h(($sug['emoji'] ?? '🍽️') . ' ' . $sug['name']) ?></strong>
                    <span class="status-pill <?= $sug['status'] === 'pending' ? 'is-pending' : '' ?>"><?= $sug['status'] === 'approved' ? 'Đã duyệt' : ($sug['status'] === 'rejected' ? 'Từ chối' : 'Chờ duyệt') ?></span>
                  </div>
                  <p><?= h(($sug['categoryName'] ?? '') . ' · ' . $sug['location'] . ' · ' . $sug['price']) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <section class="panel profile-section profile-guest-card">
        <span class="profile-guest-icon" aria-hidden="true">🍽️</span>
        <span class="section-kicker">TRẢI NGHIỆM ĐẦY ĐỦ HƠN</span>
        <h2>Bạn đang ở chế độ khách</h2>
        <p>Đăng nhập để đồng bộ món yêu thích, lịch sử random, đánh giá và đề xuất món trên mọi thiết bị.</p>
        <div class="hero-actions">
          <a class="button button-primary" href="<?= h(route_url('login')) ?>">Đăng nhập</a>
          <a class="button button-light" href="<?= h(route_url('register')) ?>">Tạo tài khoản</a>
        </div>
      </section>
    <?php endif; ?>
  </div>
</div>
