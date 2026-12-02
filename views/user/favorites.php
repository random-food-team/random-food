<?php
$favoriteMeals = array_values(array_filter($meals, static fn(array $meal): bool => in_array($meal['id'], $state['favorites'], true)));
?>
<section class="page-intro">
  <span class="section-kicker">BỘ SƯU TẬP CỦA BẠN</span>
  <h1>Món yêu thích</h1>
  <p>Lưu lại món ngon để lần sau tìm nhanh hơn.</p>
  <?php if ($favoriteMeals !== []): ?>
    <div class="hero-actions user-toolbar">
      <?= post_form_open('pick-random-favorite', 'favorites') ?><button class="button button-primary" type="submit">⤨ Random trong món yêu thích</button></form>
      <?= post_form_open('clear-favorites', 'favorites') ?><button class="button button-light" type="submit">Xóa tất cả</button></form>
    </div>
  <?php endif; ?>
</section>
<?= render_meal_grid($favoriteMeals, $state, 'Bạn chưa lưu món nào. Hãy bấm ♡ trên một món để lưu.') ?>
