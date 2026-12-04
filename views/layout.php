<?php
declare(strict_types=1);

$GLOBALS['rf_current_page'] = $page;
$state = $this->model->state();
$isAdminUser = ($state['user']['role'] ?? null) === 'admin';
$isAdmin = in_array($page, ['admin', 'meals', 'categories', 'users', 'reviews'], true);
$isUser = in_array($page, ['profile', 'favorites', 'history', 'settings'], true);
$pageFolder = $isAdmin ? 'admin' : ($isUser ? 'user' : 'guest');
$pageView = __DIR__ . '/' . $pageFolder . '/' . $page . '.php';
$seoDescriptions = [
    'home' => 'Random Food giúp bạn chọn món ăn hôm nay nhanh gọn, khám phá món ngon theo vùng miền và lưu món yêu thích.',
    'explore' => 'Tìm kiếm và lọc món ăn theo danh mục, vùng miền để chọn món phù hợp hôm nay.',
    'random' => 'Ngẫu nhiên chọn một món ngon phù hợp với sở thích và nhu cầu của bạn.',
    'detail' => $currentMeal ? 'Khám phá ' . $currentMeal['name'] . ': mô tả, giá tham khảo, thời gian chuẩn bị và đánh giá.' : 'Thông tin chi tiết món ăn.',
];
$seoDescription = $seoDescriptions[$page] ?? PAGE_META[$page][1];
$seoTitle = $page === 'detail' && $currentMeal
    ? $currentMeal['name'] . ' — Random Food'
    : $pageTitle . ' — Random Food';
$canonicalUrl = absolute_url(route_url($page, $page === 'detail' && $currentMeal ? ['id' => $currentMeal['id']] : []));
$isIndexable = !in_array($page, ['login', 'register', 'profile', 'favorites', 'history', 'settings', 'admin', 'meals', 'categories', 'users', 'reviews'], true);
$shareImage = $page === 'detail' && $currentMeal && !empty($currentMeal['image'])
    ? $currentMeal['image']
    : 'assets/random-food-logo.png';

$breadcrumbItems = [
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => absolute_url('/')],
    ],
];
if ($page !== 'home') {
    $breadcrumbItems['itemListElement'][] = [
        '@type' => 'ListItem',
        'position' => 2,
        'name' => $pageTitle,
        'item' => $canonicalUrl,
    ];
}
$structuredData = [$breadcrumbItems];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#fff0e6">
  <meta name="description" content="<?= h($seoDescription) ?>">
  <meta name="robots" content="<?= $isIndexable ? 'index, follow, max-image-preview:large' : 'noindex, follow' ?>">
  <link rel="canonical" href="<?= h($canonicalUrl) ?>">
  <meta property="og:type" content="<?= $page === 'detail' ? 'article' : 'website' ?>">
  <meta property="og:locale" content="vi_VN">
  <meta property="og:site_name" content="Random Food">
  <meta property="og:title" content="<?= h($seoTitle) ?>">
  <meta property="og:description" content="<?= h($seoDescription) ?>">
  <meta property="og:url" content="<?= h($canonicalUrl) ?>">
  <?php if ($shareImage !== 'styles.css'): ?><meta property="og:image" content="<?= h(absolute_url($shareImage)) ?>"><?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= h($seoTitle) ?>">
  <meta name="twitter:description" content="<?= h($seoDescription) ?>">
  <?php if ($shareImage !== 'styles.css'): ?><meta name="twitter:image" content="<?= h(absolute_url($shareImage)) ?>"><?php endif; ?>
  <title><?= h($seoTitle) ?></title>
  <link rel="icon" type="image/png" href="assets/random-food-logo.png">
  <link rel="apple-touch-icon" href="assets/random-food-logo.png">
  <link rel="stylesheet" href="styles.css?v=<?= h((string)filemtime(__DIR__ . '/../styles.css')) ?>">
  <?php
  if ($page === 'home') {
      $structuredData[] = [
          '@type' => 'WebSite',
          '@id' => absolute_url('/#website'),
          'url' => absolute_url('/'),
          'name' => 'Random Food',
          'inLanguage' => 'vi-VN',
          'description' => $seoDescription,
          'potentialAction' => [
              '@type' => 'SearchAction',
              'target' => absolute_url('/explore?q={search_term_string}'),
              'query-input' => 'required name=search_term_string',
          ],
      ];
      $structuredData[] = [
          '@type' => 'Organization',
          '@id' => absolute_url('/#organization'),
          'name' => 'Random Food',
          'url' => absolute_url('/'),
      ];
  }
  if ($page === 'explore') {
      $items = [];
      foreach (array_slice($visibleMeals, 0, 20) as $position => $meal) {
          $items[] = [
              '@type' => 'ListItem',
              'position' => $position + 1,
              'url' => absolute_url(route_url('detail', ['id' => $meal['id']])),
              'name' => $meal['name'],
          ];
      }
      $structuredData[] = ['@type' => 'CollectionPage', 'name' => $pageTitle, 'description' => $seoDescription, 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items]];
  }
  if ($page === 'detail' && $currentMeal) {
      $detailSchema = [
          '@type' => 'WebPage',
          'name' => $currentMeal['name'],
          'description' => $seoDescription,
          'url' => $canonicalUrl,
          'inLanguage' => 'vi-VN',
      ];
      if (!empty($currentMeal['image'])) {
          $detailSchema['image'] = absolute_url($currentMeal['image']);
      }
      if (!empty($currentMeal['rating']) && (int)$currentMeal['reviews'] > 0) {
          $detailSchema['aggregateRating'] = [
              '@type' => 'AggregateRating',
              'ratingValue' => (string)(float)$currentMeal['rating'],
              'reviewCount' => (int)$currentMeal['reviews'],
              'bestRating' => '5',
              'worstRating' => '1',
          ];
      }
      $structuredData[] = $detailSchema;
  }
  foreach ($structuredData as $schema) {
      echo json_ld(['@context' => 'https://schema.org'] + $schema);
  }
  ?>
</head>
<body>
<header class="site-header">
  <a class="brand" href="<?= h(route_url('home')) ?>"><img class="brand-icon" src="assets/random-food-logo.png" alt="" width="30" height="30"><span>Random <b>Food</b></span></a>
  <nav class="main-nav" aria-label="Điều hướng chính">
    <?php foreach (['home' => 'Trang chủ', 'explore' => 'Khám phá', 'random' => 'Random Food'] as $route => $label): ?>
      <a class="nav-link <?= $page === $route ? 'is-active' : '' ?>" href="<?= h(route_url($route)) ?>"<?= $page === $route ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <nav class="account-nav" aria-label="Tài khoản">
    <a class="nav-link optional-nav <?= $page === 'favorites' ? 'is-active' : '' ?>" href="<?= h(route_url('favorites')) ?>">♡ Yêu thích</a>
    <a class="nav-link optional-nav <?= $page === 'history' ? 'is-active' : '' ?>" href="<?= h(route_url('history')) ?>">Lịch sử</a>
    <?php if ($state['user']): ?>
      <a class="nav-link <?= $page === 'profile' ? 'is-active' : '' ?>" href="<?= h(route_url('profile')) ?>">Hồ sơ</a>
      <a class="button button-primary header-register" href="<?= h(route_url('settings')) ?>">Cài đặt</a>
    <?php else: ?>
      <a class="nav-link login-link <?= $page === 'login' ? 'is-active' : '' ?>" href="<?= h(route_url('login')) ?>">Đăng nhập</a>
      <a class="button button-primary header-register" href="<?= h(route_url('register')) ?>">Đăng ký</a>
    <?php endif; ?>
    <?php if ($isAdminUser): ?><a class="admin-shortcut" href="<?= h(route_url('admin')) ?>" aria-label="Khu vực quản trị">⚙</a><?php endif; ?>
  </nav>
</header>
<main class="app-main <?= $isAdmin ? 'is-admin' : '' ?>">
  <?php if ($notice !== ''): ?><div class="notice-banner" role="status"><?= h($notice) ?></div><?php endif; ?>
  <?php if ($isAdmin): ?>
    <section class="admin-page">
      <div class="admin-banner"><span class="admin-mark">RF</span><div><span class="section-kicker">RANDOM FOOD · ADMIN</span><h1><?= h(PAGE_META[$page][0]) ?></h1><p><?= h(PAGE_META[$page][1]) ?></p></div><span class="demo-pill">QUẢN TRỊ</span></div>
      <div class="admin-layout">
        <aside class="admin-sidebar panel"><span class="section-kicker">QUẢN TRỊ</span>
          <?php foreach (ADMIN_LINKS as [$route, $label, $icon]): ?>
            <a class="admin-link <?= $page === $route ? 'is-active' : '' ?>" href="<?= h(route_url($route)) ?>"><span><?= h($icon) ?></span><?= h($label) ?></a>
          <?php endforeach; ?>
          <a class="admin-link" href="<?= h(route_url('settings')) ?>"><span>⚙</span>Cài đặt</a>
        </aside>
        <div class="admin-content"><?php require $pageView; ?></div>
      </div>
      <p class="demo-note">Khu vực này chỉ dành cho tài khoản có vai trò quản trị.</p>
    </section>
  <?php else: ?>
    <?php require $pageView; ?>
  <?php endif; ?>
</main>
<footer class="site-footer">
  <a class="brand footer-brand" href="<?= h(route_url('home')) ?>"><img class="brand-icon" src="assets/random-food-logo.png" alt="" width="26" height="26"><span>Random <b>Food</b></span></a>
  <p>Mỗi bữa ăn, một khám phá mới. <span>♡</span></p>
  <div><a href="<?= h(route_url('settings')) ?>">Cài đặt</a><?php if ($isAdminUser): ?><a href="<?= h(route_url('admin')) ?>">Quản trị</a><?php endif; ?></div>
</footer>
<script>
document.addEventListener('click', function (e) {
  var btn = e.target.closest('.share-copy-btn');
  if (!btn) return;
  var url = btn.getAttribute('data-share-url') || window.location.href;
  var done = function () {
    var old = btn.textContent;
    btn.textContent = '✓ Đã sao chép link';
    setTimeout(function () { btn.textContent = old; }, 2000);
  };
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(url).then(done);
  } else {
    var input = document.createElement('input');
    input.value = url;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
    done();
  }
});
</script>
<script>
document.addEventListener('click', function (e) {
  var emBtn = e.target.closest('.emoji-pick-btn');
  if (!emBtn) return;
  var input = document.getElementById('cat-emoji-input');
  if (input) {
    input.value = emBtn.getAttribute('data-emoji') || '';
    input.focus();
  }
});
</script>
<script>
document.addEventListener('input', function (e) {
  if (e.target && e.target.id === 'admin-meal-search') {
    var q = e.target.value.toLowerCase().trim();
    var rows = document.querySelectorAll('#admin-meals-table tbody tr');
    rows.forEach(function (tr) {
      tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
  }
});
</script>
</body>
</html>
