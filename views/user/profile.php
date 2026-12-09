<?php $user = $state['user'] ?? ['name' => 'Khách trải nghiệm', 'email' => 'Chưa đăng nhập']; ?>
<section class="page-intro"><span class="section-kicker">TÀI KHOẢN CỦA BẠN</span><h1>Hồ sơ cá nhân</h1><p>Quản lý thông tin, mật khẩu, đánh giá và đề xuất món ăn của bạn.</p></section>
<div class="profile-layout">
  <aside class="profile-nav panel"><div class="avatar"><?= h(rf_substr($user['name'], 1)) ?></div><strong><?= h($user['name']) ?></strong><span><?= h($user['email']) ?></span>
    <a class="nav-link is-active" href="<?= h(route_url('profile')) ?>">Thông tin cá nhân</a><a class="nav-link" href="<?= h(route_url('favorites')) ?>">Món yêu thích (<?= count($state['favorites']) ?>)</a><a class="nav-link" href="<?= h(route_url('history')) ?>">Lịch sử random (<?= count($state['history']) ?>)</a><a class="nav-link" href="<?= h(route_url('settings')) ?>">Cài đặt</a>
  </aside>
  <section class="panel profile-form">
    <div class="user-stats-row">
      <a class="user-stat-box" href="<?= h(route_url('favorites')) ?>"><strong><?= (int)$userStats['favorites'] ?></strong><span>Món yêu thích</span></a>
      <a class="user-stat-box" href="<?= h(route_url('history')) ?>"><strong><?= (int)$userStats['history'] ?></strong><span>Lượt random</span></a>
      <div class="user-stat-box"><strong><?= (int)$userStats['reviews'] ?></strong><span>Đánh giá đã gửi</span></div>
    </div>
    <?php if ($state['user']): ?>
      <h2>Thông tin cá nhân</h2><p>Thông tin hồ sơ được lưu trong tài khoản của bạn.</p>
      <?= post_form_open('update-profile', 'profile') ?><label>Tên hiển thị<input name="name" value="<?= h($user['name']) ?>" required></label><label>Email<input value="<?= h($user['email']) ?>" disabled></label><button class="button button-primary" type="submit">Lưu thay đổi</button></form>
      <hr class="profile-divider">
      <?php $hasPassword = !empty($user['password_hash']); ?>
      <h2><?= $hasPassword ? 'Đổi mật khẩu' : 'Tạo mật khẩu' ?></h2>
      <p><?= $hasPassword ? 'Cập nhật mật khẩu mới để bảo vệ tài khoản của bạn.' : 'Tạo mật khẩu để sau này đăng nhập bằng email mà không cần Google.' ?></p>
      <?= post_form_open('change-password', 'profile') ?>
        <?php if ($hasPassword): ?><label>Mật khẩu hiện tại<input name="current_password" type="password" required placeholder="Nhập mật khẩu hiện tại"></label><?php endif; ?>
        <label>Mật khẩu mới<input name="new_password" type="password" minlength="6" required placeholder="Ít nhất 6 ký tự"></label>
        <label>Xác nhận mật khẩu mới<input name="confirm_password" type="password" minlength="6" required placeholder="Nhập lại mật khẩu mới"></label>
        <button class="button button-light" type="submit"><?= $hasPassword ? 'Cập nhật mật khẩu' : 'Tạo mật khẩu' ?></button>
      </form>
      <hr class="profile-divider">
      <h2>Đánh giá của tôi (<?= count($userReviews) ?>)</h2>
      <?php if ($userReviews !== []): ?>
        <div class="user-reviews-stack">
          <?php foreach ($userReviews as $rev): ?>
            <div class="user-review-row">
              <div>
                <a href="<?= h(route_url('detail', ['id' => $rev['mealId']])) ?>"><strong><?= h($rev['mealEmoji'] . ' ' . $rev['mealName']) ?></strong></a>
                <span class="status-pill <?= $rev['status'] === 'Chờ duyệt' ? 'is-pending' : '' ?>"><?= h($rev['status']) ?></span>
                <p><?= str_repeat('★', $rev['rating']) ?> — <?= h($rev['text']) ?></p>
              </div>
              <?= post_form_open('delete-own-review', 'profile') ?>
                <input type="hidden" name="review_id" value="<?= h($rev['id']) ?>">
                <button class="text-button" type="submit">Xóa</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted">Bạn chưa gửi đánh giá nào.</p>
      <?php endif; ?>
      <hr class="profile-divider">
      <h2>Đề xuất món ăn mới</h2><p>Gợi ý món ngon chưa có trên hệ thống để Admin xét duyệt thêm vào thực đơn.</p>
      <?= post_form_open('suggest-meal', 'profile') ?>
        <label>Tên món ăn<input name="name" maxlength="80" required placeholder="Ví dụ: Bún cá Nha Trang"></label>
        <div class="suggest-grid">
          <label>Danh mục<select name="category"><?php foreach ($state['categories'] as $cat): ?><option value="<?= h($cat['id']) ?>"><?= h($cat['emoji'] . ' ' . $cat['name']) ?></option><?php endforeach; ?></select></label>
          <label>Vùng miền<select name="location"><?php foreach (['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'] as $loc): ?><option value="<?= h($loc) ?>"><?= h($loc) ?></option><?php endforeach; ?></select></label>
          <label>Giá tham khảo<input name="price" maxlength="40" placeholder="35.000–55.000đ"></label>
          <label>Thời gian chuẩn bị<input name="prep_time" maxlength="30" placeholder="25 phút"></label>
        </div>
        <label>Mô tả ngắn<textarea name="description" maxlength="250" placeholder="Hương vị hoặc điểm đặc trưng của món..."></textarea></label>
        <button class="button button-primary" type="submit">Gửi đề xuất món</button>
      </form>
      <?php if ($userSuggestions !== []): ?>
        <div class="user-reviews-stack" style="margin-top:14px;">
          <?php foreach ($userSuggestions as $sug): ?>
            <div class="user-review-row">
              <div>
                <strong><?= h(($sug['emoji'] ?? '🍽️') . ' ' . $sug['name']) ?></strong>
                <span class="status-pill <?= $sug['status'] === 'pending' ? 'is-pending' : '' ?>"><?= $sug['status'] === 'approved' ? 'Đã duyệt' : ($sug['status'] === 'rejected' ? 'Từ chối' : 'Chờ duyệt') ?></span>
                <p><?= h(($sug['categoryName'] ?? '') . ' · ' . $sug['location'] . ' · ' . $sug['price']) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <hr class="profile-divider">
      <?= post_form_open('logout', 'profile') ?><button class="text-button" type="submit">Đăng xuất khỏi tài khoản</button></form>
    <?php else: ?>
      <h2>Bạn đang ở chế độ khách</h2><p>Đăng nhập để đồng bộ món yêu thích, lịch sử random, đánh giá và đề xuất món vào tài khoản.</p>
      <div class="hero-actions"><a class="button button-primary" href="<?= h(route_url('login')) ?>">Đăng nhập</a><a class="button button-light" href="<?= h(route_url('register')) ?>">Đăng ký tài khoản</a></div>
    <?php endif; ?>
  </section>
</div>
