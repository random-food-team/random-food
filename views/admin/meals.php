<?php if (!empty($pendingSuggestions)): ?>
<section class="panel admin-panel" style="margin-bottom:20px;">
  <div class="section-title"><div><span class="section-kicker">THÀNH VIÊN ĐÓNG GÓP</span><h2><?= count($pendingSuggestions) ?> đề xuất món chờ duyệt</h2></div></div>
  <div class="table-wrap"><table><thead><tr><th>Món đề xuất</th><th>Người gửi</th><th>Danh mục</th><th>Vùng / Giá</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($pendingSuggestions as $sug): ?>
      <tr>
        <td><span class="table-food"><?= h($sug['emoji'] ?? '🍽️') ?> <strong><?= h($sug['name']) ?></strong></span></td>
        <td><?= h($sug['user_name']) ?></td>
        <td><?= h($sug['categoryName'] ?? $sug['category_id']) ?></td>
        <td><?= h($sug['location'] . ' · ' . $sug['price']) ?></td>
        <td style="display:flex;gap:8px;">
          <?= post_form_open('approve-suggestion', 'meals') ?><input type="hidden" name="id" value="<?= h($sug['id']) ?>"><button class="table-action" type="submit">Duyệt</button></form>
          <?= post_form_open('reject-suggestion', 'meals') ?><input type="hidden" name="id" value="<?= h($sug['id']) ?>"><button class="table-action danger" type="submit">Từ chối</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>

<section class="panel admin-panel" style="margin-bottom:20px;">
  <div class="section-title">
    <div>
      <span class="section-kicker"><?= $editMeal ? 'CHỈNH SỬA MÓN ĂN' : 'THÊM MÓN MỚI' ?></span>
      <h2><?= $editMeal ? 'Sửa: ' . h($editMeal['name']) : 'Thêm món ăn đầy đủ thông tin' ?></h2>
    </div>
    <?php if ($editMeal): ?><a class="button button-light button-small" href="<?= h(route_url('meals')) ?>">Hủy sửa</a><?php endif; ?>
  </div>
  <form method="post" action="<?= h(route_url('meals')) ?>" enctype="multipart/form-data" class="admin-meal-form">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token'] ?? '') ?>">
    <input type="hidden" name="action" value="<?= $editMeal ? 'update-meal' : 'add-meal' ?>">
    <input type="hidden" name="return_page" value="meals">
    <?php if ($editMeal): ?><input type="hidden" name="id" value="<?= h($editMeal['id']) ?>"><?php endif; ?>

    <div class="admin-meal-grid">
      <label>Tên món ăn *
        <input name="name" maxlength="100" required value="<?= h($editMeal['name'] ?? '') ?>" placeholder="Ví dụ: Bún cá Nha Trang">
      </label>
      <label>Danh mục *
        <select name="category">
          <?php foreach ($state['categories'] as $category): ?>
            <option value="<?= h($category['id']) ?>"<?= ($editMeal['category'] ?? '') === $category['id'] ? ' selected' : '' ?>><?= h($category['emoji'] . ' ' . $category['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Giá tham khảo
        <input name="price" maxlength="60" value="<?= h($editMeal['price'] ?? '') ?>" placeholder="Ví dụ: 35.000–55.000đ">
      </label>
      <label>Vùng miền
        <select name="location">
          <?php foreach (['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'] as $loc): ?>
            <option value="<?= h($loc) ?>"<?= ($editMeal['location'] ?? 'Tất cả') === $loc ? ' selected' : '' ?>><?= h($loc) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Thời gian chuẩn bị
        <input name="prep_time" maxlength="40" value="<?= h($editMeal['time'] ?? '') ?>" placeholder="Ví dụ: 25 phút">
      </label>
      <label>Link ảnh món ăn (URL)
        <input name="image_url" type="text" maxlength="500" value="<?= h($editMeal['image'] ?? '') ?>" placeholder="https://...">
      </label>
      <label>Hoặc tải ảnh từ máy (JPG, PNG, WEBP)
        <input name="image_file" type="file" accept="image/*">
      </label>
    </div>
    <label>Mô tả món ăn
      <textarea name="description" rows="3" maxlength="500" placeholder="Mô tả hương vị, nguyên liệu chính..."><?= h($editMeal['description'] ?? '') ?></textarea>
    </label>
    <div>
      <button class="button button-primary" type="submit"><?= $editMeal ? '💾 Lưu thay đổi' : '＋ Thêm món ăn' ?></button>
    </div>
  </form>
</section>

<section class="panel admin-panel">
<div class="section-title">
    <div>
      <span class="section-kicker">DANH SÁCH MÓN</span>
      <h2><?= count($meals) ?> món ăn</h2>
    </div>
    <input id="admin-meal-search" type="search" placeholder="Tìm nhanh món ăn..." style="padding:8px 12px;border-radius:10px;border:1px solid #e6d7ca;min-width:220px;">
  </div>
  <div class="table-wrap">
    <table id="admin-meals-table">
      <thead>
        <tr>
          <th>Món ăn</th>
          <th>Danh mục</th>
          <th>Vùng miền</th>
          <th>Đánh giá</th>
          <th>Giá</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($meals as $meal): ?>
          <tr>
            <td>
              <span class="table-food">
                <?php if (!empty($meal['image'])): ?><img src="<?= h($meal['image']) ?>" alt="" style="width:32px;height:32px;object-fit:cover;border-radius:8px;"><?php else: ?><?= h($meal['emoji']) ?><?php endif; ?>
                <strong><?= h($meal['name']) ?></strong>
              </span>
            </td>
            <td><?= h(category_name($meal, $state['categories'])) ?></td>
            <td><?= h($meal['location']) ?></td>
            <td>★ <?= !empty($meal['rating']) ? number_format((float)$meal['rating'], 1) : 'Mới' ?></td>
            <td><?= h($meal['price']) ?></td>
            <td style="display:flex;gap:8px;align-items:center;">
              <a class="table-action" href="<?= h(route_url('meals', ['edit' => $meal['id']])) ?>">Sửa</a>
              <?= post_form_open('delete-meal', 'meals') ?><input type="hidden" name="id" value="<?= h($meal['id']) ?>"><button class="table-action danger" type="submit">Xóa</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
