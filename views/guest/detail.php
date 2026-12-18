<?php if (!$currentMeal): ?>
  <div class="empty-card"><span>🍽️</span><h2>Không tìm thấy món ăn</h2><a class="button button-primary" href="<?= h(route_url('explore')) ?>">Khám phá món ăn</a></div>
<?php else: ?>
  <?php
  $recentMeals = [];
  $seenMealIds = [$currentMeal['id'] => true];
  foreach ($state['history'] as $entry) {
      $mealId = (string)($entry['mealId'] ?? '');
      if ($mealId === '' || isset($seenMealIds[$mealId])) {
          continue;
      }
      foreach ($meals as $meal) {
          if ($meal['id'] === $mealId) {
              $recentMeals[] = $meal;
              $seenMealIds[$mealId] = true;
              break;
          }
      }
      if (count($recentMeals) === 3) {
          break;
      }
  }
  ?>
  <div class="detail-backbar">
    <a class="detail-back-link" href="<?= h(route_url('explore')) ?>">← Quay lại khám phá</a>
    <?php if ($recentMeals): ?>
      <nav class="recent-dishes" aria-label="Món đã chọn gần đây">
        <span class="recent-dishes-label">Món vừa chọn</span>
        <div class="recent-dishes-list">
          <?php foreach ($recentMeals as $meal): ?>
            <a href="<?= h(route_url('detail', ['id' => $meal['id']])) ?>">↶ <?= h($meal['name']) ?></a>
          <?php endforeach; ?>
        </div>
      </nav>
    <?php endif; ?>
  </div>
  <section class="detail-layout">
    <?= render_meal_image($currentMeal, 'detail-image') ?>
    <div class="detail-copy"><span class="meal-category"><?= h(category_name($currentMeal, $state['categories'])) ?> · <?= h($currentMeal['location']) ?></span><h1><?= h($currentMeal['name']) ?></h1>
      <div class="rating-line">★ <?= !empty($currentMeal['rating']) ? number_format((float)$currentMeal['rating'], 1) : 'Mới' ?> <span>(<?= (int)$currentMeal['reviews'] ?> đánh giá)</span></div>
      <p><?= h($currentMeal['description']) ?></p>
      <div class="detail-facts"><span><small>GIÁ THAM KHẢO</small><strong><?= h($currentMeal['price']) ?></strong></span><span><small>THỜI GIAN CHUẨN BỊ</small><strong><?= h($currentMeal['time']) ?></strong></span></div>
      <div class="hero-actions">
        <?= post_form_open('toggle-favorite', 'detail') ?><input type="hidden" name="id" value="<?= h($currentMeal['id']) ?>"><button class="button button-primary" type="submit"><?= in_array($currentMeal['id'], $state['favorites'], true) ? '♥ Đã yêu thích' : '♡ Thêm yêu thích' ?></button></form>
        <a class="button button-light" href="#review-form">☆ Viết đánh giá</a>
        <?= post_form_open('pick-random', 'random') ?><button class="button button-light" type="submit">⤨ Random món khác</button></form>
        <button class="button button-light share-copy-btn" type="button" data-share-url="<?= h(absolute_url(route_url('detail', ['id' => $currentMeal['id']]))) ?>">📋 Chia sẻ</button>
        <?php /* [MỚI THÊM] Nút mở Google Maps tìm quán gần đây theo tên món đang xem (mở tab mới, không ảnh hưởng DB/Controller) */ ?>
        <a class="button button-light" target="_blank" rel="noopener noreferrer" href="<?= h('https://www.google.com/maps/search/?api=1&query=' . urlencode($currentMeal['name'] . ' gần đây')) ?>">📍 Tìm quán gần đây</a>
        <?php /* [HẾT PHẦN MỚI THÊM] */ ?>
      </div>
      <form class="review-form" id="review-form" method="post" action="<?= h(route_url('detail', ['id' => $currentMeal['id']])) ?>">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="add-review"><input type="hidden" name="return_page" value="detail"><input type="hidden" name="id" value="<?= h($currentMeal['id']) ?>">
        <label>Đánh giá<select name="rating"><option value="5">★★★★★</option><option value="4">★★★★☆</option><option value="3">★★★☆☆</option><option value="2">★★☆☆☆</option><option value="1">★☆☆☆☆</option></select></label>
        <label>Nhận xét<textarea name="text" required maxlength="250" placeholder="Chia sẻ cảm nhận của bạn"></textarea></label><button class="button button-primary" type="submit">Gửi đánh giá</button>
      </form>
    </div>
  </section>
  <section class="content-section">
    <div class="section-title"><div><span class="section-kicker">CẢM NHẬN THỰC TẾ</span><h2>Đánh giá từ cộng đồng (<?= count($approvedReviews) ?>)</h2></div></div>
    <?php if ($approvedReviews !== []): ?>
      <div class="meal-reviews-list">
        <?php foreach ($approvedReviews as $review): ?>
          <article class="panel meal-review-card">
            <div class="meal-review-head">
              <strong><?= h($review['name']) ?></strong>
              <span class="meal-review-stars"><?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', max(0, 5 - (int)$review['rating'])) ?></span>
            </div>
            <p><?= h($review['text']) ?></p>
            <div class="meal-review-foot">
              <small><?= h(date('d/m/Y H:i', strtotime($review['date']))) ?></small>
              <?php if ($state['user'] && ($review['userId'] ?? '') === $state['user']['id']): ?>
                <?= post_form_open('delete-own-review', 'detail') ?>
                  <input type="hidden" name="id" value="<?= h($currentMeal['id']) ?>">
                  <input type="hidden" name="review_id" value="<?= h($review['id']) ?>">
                  <button class="text-button" type="submit">Xóa</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-card"><span>☆</span><p>Chưa có đánh giá nào được duyệt cho món này. Hãy là người đầu tiên chia sẻ cảm nhận!</p></div>
    <?php endif; ?>
  </section>
  <section class="content-section"><div class="section-title"><div><span class="section-kicker">CÓ THỂ BẠN CŨNG THÍCH</span><h2>Món ngon tương tự</h2></div></div>
    <?php $similar = array_values(array_filter($meals, static fn(array $item): bool => $item['category'] === $currentMeal['category'] && $item['id'] !== $currentMeal['id'])); ?>
    <?= render_meal_grid(array_slice($similar, 0, 4), $state) ?>
  </section>
<?php endif; ?>
