<?php
$categoryRows = [];

foreach ($state['categories'] as $categoryItem) {

    $categoryItem['count'] = count(
        array_filter(
            $meals,
            static fn(array $meal): bool =>
                $meal['category'] === $categoryItem['id']
        )
    );

    $categoryRows[] = $categoryItem;
}
$emojiChoices = ['🍲', '🍜', '🍚', '🥟', '🥬', '🍖', '🥗', '🍰', '🥤', '☕', '🍕', '🍽️'];
?>

<section class="panel admin-panel">

    <div class="section-title">

        <div>
            <span class="section-kicker">PHÂN LOẠI</span>
            <h2><?= count($categoryRows) ?> danh mục</h2>
        </div>

    </div>

    <p class="muted">
        Có <?= count($meals) ?> món ăn thuộc
        <?= count($categoryRows) ?> danh mục.
    </p>

    <?= post_form_open(
        'add-category',
        'categories',
        'inline-form'
    ) ?>

        <input
            name="name"
            maxlength="32"
            required
            placeholder="Tên danh mục">

        <input
            name="emoji"
            maxlength="4"
            placeholder="Emoji"
            aria-label="Emoji danh mục">

        <button
            class="button button-primary button-small"
            type="submit">
            ＋ Thêm danh mục
        </button>

    </form>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Danh mục</th>
                    <th>Số món</th>
                    <th>Thao tác</th>
                </tr>

            </thead>

            <tbody>

            <?php foreach ($categoryRows as $categoryItem): ?>

                <tr>

                    <td>

                        <span class="table-food">
                            <?= h($categoryItem['emoji']) ?>
                            <strong>
                                <?= h($categoryItem['name']) ?>
                            </strong>
                        </span>

                    </td>

                    <td>

                        <?= $categoryItem['count'] ?> món

                    </td>

                    <td class="table-actions">

                        <?php if (str_starts_with(
                            $categoryItem['id'],
                            'category-'
                        )): ?>

                            <!-- SỬA -->

                            <?= post_form_open(
                                'update-category',
                                'categories',
                                'inline-form'
                            ) ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= h($categoryItem['id']) ?>">

                                <input
                                    type="text"
                                    name="name"
                                    value="<?= h($categoryItem['name']) ?>"
                                    maxlength="32"
                                    required>

                                <input
                                    type="text"
                                    name="emoji"
                                    value="<?= h($categoryItem['emoji']) ?>"
                                    maxlength="4">

                                <button
                                    class="table-action"
                                    type="submit">
                                    Lưu
                                </button>

                            </form>

                            <!-- XÓA -->

                            <?= post_form_open(
                                'delete-category',
                                'categories'
                            ) ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= h($categoryItem['id']) ?>">

                                <button
                                    class="table-action danger"
                                    type="submit"
                                    onclick="return confirm('Bạn có chắc muốn xóa danh mục này?')">
                                    Xóa
                                </button>

                            </form>

                        <?php else: ?>

                            <span class="muted">
                                Mặc định
                            </span>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>
=======
  <div class="section-title">
<div>
      <span class="section-kicker"><?= $editCategory ? 'CHỈNH SỬA DANH MỤC' : 'PHÂN LOẠI' ?></span>
      <h2><?= $editCategory ? 'Sửa: ' . h($editCategory['name']) : count($categoryRows) . ' danh mục' ?></h2>
    </div>
    <?php if ($editCategory): ?><a class="button button-light button-small" href="<?= h(route_url('categories')) ?>">Hủy sửa</a><?php endif; ?>
  </div>
  <?= post_form_open($editCategory ? 'update-category' : 'add-category', 'categories', 'inline-form') ?>
    <?php if ($editCategory): ?><input type="hidden" name="id" value="<?= h($editCategory['id']) ?>"><?php endif; ?>
    <input name="name" maxlength="32" required value="<?= h($editCategory['name'] ?? '') ?>" placeholder="Tên danh mục">
    <input id="cat-emoji-input" name="emoji" maxlength="4" value="<?= h($editCategory['emoji'] ?? '') ?>" placeholder="Emoji" aria-label="Emoji danh mục">
    <button class="button button-primary button-small" type="submit"><?= $editCategory ? '💾 Lưu danh mục' : '＋ Thêm danh mục' ?></button>
  </form>
  <div class="emoji-picker-row">
    <span class="muted" style="font-size:13px;">Chọn nhanh icon:</span>
    <?php foreach ($emojiChoices as $em): ?>
      <button type="button" class="emoji-pick-btn" data-emoji="<?= h($em) ?>"><?= h($em) ?></button>
    <?php endforeach; ?>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Danh mục</th>
          <th>Số món</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categoryRows as $categoryItem): ?>
          <tr>
            <td><span class="table-food"><?= h($categoryItem['emoji']) ?> <strong><?= h($categoryItem['name']) ?></strong></span></td>
            <td><?= $categoryItem['count'] ?> món</td>
            <td>
              <div style="display:flex;gap:8px;align-items:center;">
                <a class="table-action" href="<?= h(route_url('categories', ['edit' => $categoryItem['id']])) ?>">Sửa</a>
                <?php if (str_starts_with($categoryItem['id'], 'category-')): ?><?= post_form_open('delete-category', 'categories') ?><input type="hidden" name="id" value="<?= h($categoryItem['id']) ?>"><button class="table-action danger" type="submit">Xóa</button></form><?php else: ?><span class="muted">Mặc định</span><?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
