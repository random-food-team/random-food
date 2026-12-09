<?php
$hiddenReviews = count(array_filter($state['reviews'], static fn(array $review): bool => $review['status'] !== 'Đã duyệt'));
?>
<div class="stat-grid">
  <article class="stat-card"><span>Tổng món ăn</span><strong><?= count($meals) ?></strong><small><?= (int)$adminStats['pendingSuggestions'] ?> đề xuất chờ duyệt</small></article>
  <article class="stat-card"><span>Người dùng</span><strong><?= count($state['users']) ?></strong><small>Tài khoản trong database</small></article>
  <article class="stat-card"><span>Đánh giá</span><strong><?= count($state['reviews']) ?></strong><small><?= $hiddenReviews ?> đang ẩn</small></article>
  <article class="stat-card"><span>Lượt random</span><strong><?= (int)$adminStats['history'] ?></strong><small><?= (int)$adminStats['favorites'] ?> lượt yêu thích toàn web</small></article>
</div>
<section class="panel admin-panel">
  <div class="section-title">
    <div><span class="section-kicker">HOẠT ĐỘNG GẦN ĐÂY</span>
      <h2>Đánh giá mới</h2>
    </div><a href="<?= h(route_url('reviews')) ?>">Quản lý đánh giá →</a>
  </div><?= render_review_table(array_slice($state['reviews'], 0, 3), $meals, false) ?>
</section>