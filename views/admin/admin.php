<?php
$pendingReviews = count(
    array_filter(
        $state['reviews'],
        static fn(array $review): bool =>
            $review['status'] === 'Chờ duyệt'
    )
);
$hiddenReviews = count(array_filter($state['reviews'], static fn(array $review): bool => $review['status'] !== 'Đã duyệt'));

<div class="stat-grid">

  <article class="stat-card">
    <span>Tổng món ăn</span>
    <strong><?= count($meals) ?></strong>
    <small>Đã lưu trong database</small>
  </article>

  <article class="stat-card">
    <span>Danh mục</span>
    <strong><?= count($state['categories']) ?></strong>
    <small>Phân loại món ăn</small>
  </article>

  <article class="stat-card">
    <span>Người dùng</span>
    <strong><?= count($state['users']) ?></strong>
    <small>Tài khoản trong database</small>
  </article>

  <article class="stat-card">
    <span>Đánh giá</span>
    <strong><?= count($state['reviews']) ?></strong>
    <small><?= $pendingReviews ?> chờ kiểm duyệt</small>
  </article>

  <article class="stat-card">
    <span>Lượt yêu thích</span>
    <strong><?= count($state['favorites']) ?></strong>
    <small>Dữ liệu hiện tại</small>
  </article>

</div>

<?php if ($pendingReviews > 0): ?>

<div class="notice-banner">
    Có <?= $pendingReviews ?> đánh giá đang chờ duyệt.
</div>

<?php endif; ?>

<section class="panel admin-panel">

    <div class="section-title">

        <div>
            <span class="section-kicker">
                TRUY CẬP NHANH
            </span>

            <h2>
                Quản trị hệ thống
            </h2>
        </div>

    </div>

    <div class="quick-actions">

        <a
            class="button button-primary"
            href="<?= h(route_url('meals')) ?>">
            🍜 Quản lý món ăn
        </a>

        <a
            class="button button-primary"
            href="<?= h(route_url('categories')) ?>">
            📂 Quản lý danh mục
        </a>

        <a
            class="button button-primary"
            href="<?= h(route_url('users')) ?>">
            👤 Quản lý người dùng
        </a>

        <a
            class="button button-primary"
            href="<?= h(route_url('reviews')) ?>">
            ⭐ Quản lý đánh giá
        </a>

    </div>

</section>

<section class="panel admin-panel">

    <div class="section-title">

        <div>

            <span class="section-kicker">
                HOẠT ĐỘNG GẦN ĐÂY
            </span>

            <h2>
                Đánh giá mới
            </h2>

        </div>

        <a href="<?= h(route_url('reviews')) ?>">
            Quản lý đánh giá →
        </a>

    </div>

    <?= render_review_table(
        array_slice($state['reviews'], 0, 5),
        $meals,
        false
    ) ?>

</section>