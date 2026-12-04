<?php $currentAdminId = $state['user']['id'] ?? ''; ?>
<section class="panel admin-panel">
  <div class="section-title">
    <div>
      <span class="section-kicker">TÀI KHOẢN</span>
      <h2><?= count($state['users']) ?> người dùng</h2>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Người dùng</th>
          <th>Email</th>
          <th>Vai trò</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($state['users'] as $user): $isSelf = ($user['id'] === $currentAdminId); $isActive = ($user['status'] === 'Hoạt động'); ?>
          <tr>
            <td><span class="table-food"><span class="mini-avatar"><?= h(rf_substr($user['name'], 1)) ?></span><strong><?= h($user['name']) ?></strong></span></td>
            <td><?= h($user['email']) ?></td>
            <td><?= h($user['role']) ?></td>
            <td><span class="status-pill <?= !$isActive ? 'is-pending' : '' ?>"><?= h($user['status']) ?></span></td>
            <td>
              <?php if ($isSelf): ?>
                <span class="muted">Đang đăng nhập</span>
              <?php else: ?>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                  <?= post_form_open('toggle-user-status', 'users') ?>
                    <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                    <button class="table-action" type="submit"><?= $isActive ? 'Khóa' : 'Kích hoạt' ?></button>
                  </form>
                  <?= post_form_open('toggle-user-role', 'users') ?>
                    <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                    <button class="table-action" type="submit"><?= $user['role'] === 'Quản trị' ? 'Hạ thành viên' : 'Cấp quản trị' ?></button>
                  </form>
                  <?= post_form_open('delete-user', 'users') ?>
                    <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                    <button class="table-action danger" type="submit">Xóa</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
