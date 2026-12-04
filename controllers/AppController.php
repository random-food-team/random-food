<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/FoodModel.php';
require_once __DIR__ . '/../models/OAuthProvider.php';
require_once __DIR__ . '/../views/shared.php';

final class AppController
{
    private FoodModel $model;
    private array $pages = [
        'home', 'explore', 'random', 'detail', 'login', 'register', 'profile',
        'favorites', 'history', 'admin', 'meals', 'categories', 'users', 'reviews', 'settings',
        'oauth-google', 'oauth-google-callback', 'oauth-facebook', 'oauth-facebook-callback',
    ];

    public function __construct()
    {
        $this->model = new FoodModel();
    }

    public function run(): void
    {
        $page = $this->pageFromRequest();
        if (!in_array($page, $this->pages, true)) {
            $page = 'home';
        }

        $requestPath = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['page']) && basename($requestPath) === 'index.php') {
            $params = $_GET;
            unset($params['page']);
            $this->redirect($page, $params);
        }

        if (in_array($page, ['oauth-google', 'oauth-google-callback', 'oauth-facebook', 'oauth-facebook-callback'], true)) {
            $this->handleOAuthRoute($page);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($page, ['login', 'register'], true) && $this->model->state()['user']) {
            $this->redirect('profile');
        }

        if (in_array($page, ['admin', 'meals', 'categories', 'users', 'reviews'], true) && !$this->model->isAdmin()) {
            $_SESSION['randomfood_flash'] = 'Vui lòng đăng nhập bằng tài khoản quản trị.';
            $this->redirect('login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($page);
        }

        $state = $this->model->state();
        $query = trim((string)($_GET['q'] ?? ''));
        $category = (string)($_GET['category'] ?? 'all');
        $selectedRegion = (string)($_GET['region'] ?? $state['settings']['region']);
        if (!in_array($selectedRegion, ['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'], true)) {
            $selectedRegion = $state['settings']['region'];
        }
        if ($category !== 'all' && !in_array($category, array_column($state['categories'], 'id'), true)) {
            $category = 'all';
        }
        $meals = $this->model->meals();
        $visibleMeals = $this->model->visibleMeals($query, $category, $selectedRegion);
        $currentMeal = $page === 'detail' ? $this->model->meal((string)($_GET['id'] ?? '')) : null;
        $approvedReviews = ($page === 'detail' && $currentMeal) ? $this->model->approvedReviewsForMeal($currentMeal['id']) : [];
        $userStats = ($page === 'profile' && $state['user']) ? $this->model->userStats($state['user']['id']) : ['favorites' => count($state['favorites']), 'history' => count($state['history']), 'reviews' => 0];
        if ($page === 'detail' && !$currentMeal) {
            http_response_code(404);
        }

        $notice = (string)($_SESSION['randomfood_flash'] ?? '');
        unset($_SESSION['randomfood_flash']);
        $pageTitle = page_title($page);
        require __DIR__ . '/../views/layout.php';
    }

    private function pageFromRequest(): string
    {
        $requestedPage = (string)($_GET['page'] ?? '');
        if ($requestedPage !== '') {
            return $requestedPage;
        }

        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode((string)parse_url($requestUri, PHP_URL_PATH));
        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($basePath !== '' && str_starts_with($path, $basePath . '/')) {
            $path = substr($path, strlen($basePath));
        }

        $path = trim($path, '/');
        if ($path === '' || $path === 'index.php') {
            return 'home';
        }

        return explode('/', $path, 2)[0];
    }

    private function handlePost(string $page): never
    {
        $postedToken = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $postedToken)) {
            $_SESSION['randomfood_flash'] = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
            $this->redirect($page);
        }

        $action = (string)($_POST['action'] ?? '');
        if (in_array($action, ['add-meal', 'delete-meal', 'add-category', 'delete-category', 'approve-review'], true)
            && !$this->model->isAdmin()) {
            $_SESSION['randomfood_flash'] = 'Bạn không có quyền thực hiện thao tác này.';
            $this->redirect('login');
        }

        $redirectPage = (string)($_POST['return_page'] ?? $page);
        if (!in_array($redirectPage, $this->pages, true)) {
            $redirectPage = 'home';
        }

        try {
            switch ($action) {
                case 'pick-random':
                    $meal = $this->model->pickRandomMeal(
                        (string)($_POST['q'] ?? ''),
                        (string)($_POST['category'] ?? 'all'),
                        (string)($_POST['region'] ?? 'Tất cả')
                    );
                    if (!$meal) {
                        throw new RuntimeException('Không có món phù hợp. Hãy đổi bộ lọc ở trang Khám phá.');
                    }
                    $this->redirect('random', ['id' => $meal['id']]);
                case 'toggle-favorite':
                    $added = $this->model->toggleFavorite((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = $added ? 'Đã lưu vào món yêu thích.' : 'Đã bỏ khỏi món yêu thích.';
                    break;
                case 'login':
                    $this->model->login(
                        (string)($_POST['email'] ?? ''),
                        (string)($_POST['password'] ?? '')
                    );
                    $_SESSION['randomfood_flash'] = 'Đăng nhập thành công.';
                    $this->redirect($this->model->isAdmin() ? 'admin' : 'profile');
                case 'register':
                    $this->model->register(
                        (string)($_POST['name'] ?? ''),
                        (string)($_POST['email'] ?? ''),
                        (string)($_POST['password'] ?? ''),
                        (string)($_POST['password_confirm'] ?? '')
                    );
                    $_SESSION['randomfood_flash'] = 'Tạo tài khoản thành công.';
                    $this->redirect('profile');
                case 'logout':
                    $this->model->logout();
                    $_SESSION['randomfood_flash'] = 'Bạn đã đăng xuất.';
                    $this->redirect('home');
                case 'update-profile':
                    $this->model->updateUser((string)($_POST['name'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã cập nhật hồ sơ.';
                    break;
                case 'change-password':
                    $this->model->changePassword(
                        (string)($_POST['current_password'] ?? ''),
                        (string)($_POST['new_password'] ?? ''),
                        (string)($_POST['confirm_password'] ?? '')
                    );
                    $_SESSION['randomfood_flash'] = 'Đã đổi mật khẩu thành công.';
                    break;
                case 'pick-random-favorite':
                    $meal = $this->model->pickRandomFromFavorites();
                    if (!$meal) {
                        throw new RuntimeException('Bạn chưa có món yêu thích nào để random.');
                    }
                    $this->redirect('random', ['id' => $meal['id']]);
                case 'clear-favorites':
                    $this->model->clearFavorites();
                    $_SESSION['randomfood_flash'] = 'Đã xóa toàn bộ danh sách yêu thích.';
                    break;
                case 'delete-history-item':
                    $this->model->removeHistoryItem(
                        (int)($_POST['history_id'] ?? 0),
                        isset($_POST['guest_index']) ? (int)$_POST['guest_index'] : null
                    );
                    $_SESSION['randomfood_flash'] = 'Đã xóa mục lịch sử.';
                    break;
                case 'clear-history':
                    $this->model->clearHistory();
                    $_SESSION['randomfood_flash'] = 'Đã xóa toàn bộ lịch sử random.';
                    break;
                case 'add-meal':
                    $this->model->addMeal((string)($_POST['name'] ?? ''), (string)($_POST['category'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã thêm món ăn.';
                    break;
                case 'delete-meal':
                    $this->model->removeMeal((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa món ăn.';
                    break;
                case 'add-category':
                    $this->model->addCategory((string)($_POST['name'] ?? ''), (string)($_POST['emoji'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã thêm danh mục.';
                    break;
                case 'delete-category':
                    $this->model->removeCategory((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa danh mục.';
                    break;
                case 'approve-review':
                    $this->model->approveReview((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đánh giá đã được duyệt.';
                    break;
                case 'add-review':
                    $mealId = (string)($_POST['id'] ?? '');
                    $this->model->addReview($mealId, (int)($_POST['rating'] ?? 0), (string)($_POST['text'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đánh giá đã lưu ở trạng thái chờ duyệt.';
                    $this->redirect('detail', ['id' => $mealId]);
                case 'update-settings':
                    $this->model->updateSettings(
                        (string)($_POST['region'] ?? 'Tất cả'),
                        isset($_POST['vegetarianOnly']),
                        isset($_POST['notifications'])
                    );
                    $_SESSION['randomfood_flash'] = 'Đã lưu cài đặt.';
                    break;
                default:
                    throw new RuntimeException('Thao tác không hợp lệ.');
            }
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['randomfood_flash'] = 'Không thể lưu dữ liệu. Vui lòng kiểm tra kết nối database và thử lại.';
        } catch (RuntimeException $error) {
            $_SESSION['randomfood_flash'] = $error->getMessage();
        }

        $params = [];
        if ($redirectPage === 'detail' && isset($_POST['id'])) {
            $params['id'] = (string)$_POST['id'];
        }
        $this->redirect($redirectPage, $params);
    }

    private function handleOAuthRoute(string $page): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $_SESSION['randomfood_flash'] = 'Yêu cầu đăng nhập không hợp lệ. Vui lòng thử lại.';
            $this->redirect('login');
        }

        $provider = strpos($page, 'google') !== false ? 'google' : 'facebook';
        if ($page === 'oauth-' . $provider) {
            try {
                RandomFoodOAuthProvider::start($provider);
            } catch (RuntimeException $error) {
                $_SESSION['randomfood_flash'] = $error->getMessage();
                $this->redirect('login');
            }
        }

        if (isset($_GET['error'])) {
            $_SESSION['randomfood_flash'] = 'Bạn đã hủy đăng nhập bằng ' . ($provider === 'google' ? 'Google.' : 'Facebook.');
            $this->redirect('login');
        }

        try {
            $code = (string)($_GET['code'] ?? '');
            if ($code === '') {
                throw new RuntimeException('Không nhận được mã xác thực. Vui lòng thử đăng nhập lại.');
            }
            $identity = RandomFoodOAuthProvider::identityFromCallback(
                $provider,
                $code,
                (string)($_GET['state'] ?? '')
            );
            $this->model->loginWithOAuth($identity['name'], $identity['email']);
            $_SESSION['randomfood_flash'] = 'Đăng nhập thành công bằng ' . ($provider === 'google' ? 'Google.' : 'Facebook.');
            $this->redirect($this->model->isAdmin() ? 'admin' : 'profile');
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['randomfood_flash'] = 'Không thể tạo hoặc truy cập tài khoản. Vui lòng thử lại.';
            $this->redirect('login');
        } catch (RuntimeException $error) {
            $_SESSION['randomfood_flash'] = $error->getMessage();
            $this->redirect('login');
        }
    }

    private function redirect(string $page, array $params = []): never
    {
        header('Location: ' . route_url($page, $params), true, 303);
        exit;
    }
}
