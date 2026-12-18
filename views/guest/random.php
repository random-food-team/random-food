<?php
$randomMeal = null;
if (isset($_GET['id'])) {
    foreach ($meals as $candidate) {
        if ($candidate['id'] === (string)$_GET['id']) { $randomMeal = $candidate; break; }
    }
}
if (!$randomMeal && !empty($state['history'][0]['mealId'])) {
    foreach ($meals as $candidate) {
        if ($candidate['id'] === $state['history'][0]['mealId']) { $randomMeal = $candidate; break; }
    }
}
$randomMeal ??= $visibleMeals[0] ?? ($meals[0] ?? null);
$activeRegion = (string)($_GET['region'] ?? $state['settings']['region']);
$activeCategory = (string)($_GET['category'] ?? 'all');
$activePrice = (string)($_GET['price_range'] ?? 'all');
?>
<section class="page-intro centered-intro"><span class="section-kicker">ĐỪNG LO, ĐÃ CÓ RANDOM FOOD</span><h1>Bữa này để may mắn chọn nhé!</h1><p>Chọn nhanh danh mục, vùng miền hoặc mức giá bạn muốn rồi bấm Random.</p></section>
<?php if ($randomMeal): ?>
  <section class="random-stage panel"><div class="random-flower">✳</div><?= render_meal_image($randomMeal, 'random-image') ?>
    <span class="meal-category"><?= h(category_name($randomMeal, $state['categories'])) ?> · <?= h($randomMeal['location']) ?> · <?= h($randomMeal['price']) ?></span>
    <h2><?= h($randomMeal['name']) ?></h2><p><?= h($randomMeal['description']) ?></p>
    <span class="rating-line">★ <?= !empty($randomMeal['rating']) ? number_format((float)$randomMeal['rating'], 1) : 'Mới' ?> <span>(<?= (int)$randomMeal['reviews'] ?> đánh giá)</span></span>

    <?= post_form_open('pick-random', 'random', 'random-filter-form') ?>
      <div class="random-filters">
        <label class="select-field"><span class="visually-hidden">Danh mục</span>
          <select name="category">
            <option value="all">Tất cả danh mục</option>
            <?php foreach ($state['categories'] as $cat): ?>
              <option value="<?= h($cat['id']) ?>"<?= $activeCategory === $cat['id'] ? ' selected' : '' ?>><?= h($cat['emoji'] . ' ' . $cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="select-field"><span class="visually-hidden">Vùng miền</span>
          <select name="region">
            <?php foreach (['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'] as $region): ?>
              <option value="<?= h($region) ?>"<?= $activeRegion === $region ? ' selected' : '' ?>><?= $region === 'Tất cả' ? 'Tất cả vùng miền' : h($region) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="select-field"><span class="visually-hidden">Mức giá</span>
          <select name="price_range">
            <option value="all"<?= $activePrice === 'all' ? ' selected' : '' ?>>Mọi mức giá</option>
            <option value="under_35"<?= $activePrice === 'under_35' ? ' selected' : '' ?>>Dưới 35.000đ</option>
            <option value="35_55"<?= $activePrice === '35_55' ? ' selected' : '' ?>>35.000đ – 55.000đ</option>
            <option value="over_55"<?= $activePrice === 'over_55' ? ' selected' : '' ?>>Trên 55.000đ</option>
          </select>
        </label>
      </div>
      <div class="hero-actions centered-actions">
        <button class="button button-primary" type="submit">⤨ &nbsp; Thử món khác</button>
        <a class="button button-light" href="<?= h(route_url('detail', ['id' => $randomMeal['id']])) ?>">Xem chi tiết ↗</a>
        <button class="button button-light share-copy-btn" type="button" data-share-url="<?= h(absolute_url(route_url('detail', ['id' => $randomMeal['id']]))) ?>">📋 Sao chép link</button>
        <?php /* [MỚI THÊM] Nút mở Google Maps tìm quán gần đây theo tên món vừa random (mở tab mới, không ảnh hưởng DB/Controller) */ ?>
        <a class="button button-light" target="_blank" rel="noopener noreferrer" href="<?= h('https://www.google.com/maps/search/?api=1&query=' . urlencode($randomMeal['name'] . ' gần đây')) ?>">📍 Tìm quán gần đây</a>
        <?php /* [HẾT PHẦN MỚI THÊM] */ ?>
      </div>
    </form>
  </section>
<?php else: ?><div class="empty-card"><p>Chưa có món phù hợp để chọn.</p><a class="button button-primary" href="<?= h(route_url('explore')) ?>">Khám phá món ăn</a></div><?php endif; ?>
