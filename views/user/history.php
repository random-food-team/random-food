<section class="page-intro">
  <span class="section-kicker">NHỮNG LẦN CHỌN GẦN ĐÂY</span>
  <h1>Lịch sử random</h1>
  <p><?= $state['user'] ? 'Các món bạn đã chọn được lưu trong tài khoản.' : 'Món đã được chọn trên phiên trình duyệt này.' ?></p>
  <?php if ($state['history']): ?>
    <div class="hero-actions user-toolbar">
      <?= post_form_open('pick-random', 'random') ?><button class="button button-primary" type="submit">⤨ Random món mới</button></form>
      <?= post_form_open('clear-history', 'history') ?><button class="button button-light" type="submit">Xóa toàn bộ lịch sử</button></form>
    </div>
  <?php endif; ?>
</section>
<?php if ($state['history']): ?>
  <div class="history-list">
    <?php foreach ($state['history'] as $index => $entry): $historyMeal = null; foreach ($meals as $candidate) { if ($candidate['id'] === $entry['mealId']) { $historyMeal = $candidate; break; } } if (!$historyMeal) continue; ?>
      <div class="history-item panel">
        <a class="history-item-link" href="<?= h(route_url('detail', ['id' => $historyMeal['id']])) ?>"><?= render_meal_image($historyMeal) ?>
          <span><small><?= h(date('d/m/Y H:i', strtotime($entry['date']))) ?></small><strong><?= h($historyMeal['name']) ?></strong><small><?= h(category_name($historyMeal, $state['categories'])) ?></small></span>
        </a>
        <div class="history-item-actions">
          <a class="button button-light history-view-btn" href="<?= h(route_url('detail', ['id' => $historyMeal['id']])) ?>">Chi tiết ↗</a>
          <?= post_form_open('delete-history-item', 'history') ?>
            <?php if (isset($entry['id'])): ?><input type="hidden" name="history_id" value="<?= (int)$entry['id'] ?>"><?php else: ?><input type="hidden" name="guest_index" value="<?= (int)$index ?>"><?php endif; ?>
            <button class="text-button" type="submit" aria-label="Xóa mục này">Xóa</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="empty-card"><span>⤨</span><p>Bạn chưa random món nào. Thử một lượt nhé!</p><?= post_form_open('pick-random', 'random') ?><button class="button button-primary" type="submit">Random Food</button></form></div>
<?php endif; ?>
