<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/FoodModel.php';
require_once __DIR__ . '/../views/shared.php';

/**
 * AppController điều phối luồng request, phân quyền và xử lý các hành động người dùng / quản trị.
 */
final class AppController extends BaseController
{
    private FoodModel $model;
    private array $pages = [
        'home', 'explore', 'random', 'detail', 'login', 'register', 'profile',
        'favorites', 'history', 'admin', 'meals', 'categories', 'users', 'reviews', 'settings',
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
        $priceRange = (string)($_GET['price_range'] ?? 'all');
        if (!in_array($priceRange, ['all', 'under_35', '35_55', 'over_55'], true)) {
            $priceRange = 'all';
        }
        $meals = $this->model->meals();
        $visibleMeals = $this->model->visibleMeals($query, $category, $selectedRegion, $priceRange);
        $currentMeal = $page === 'detail' ? $this->model->meal((string)($_GET['id'] ?? '')) : null;
        $approvedReviews = ($page === 'detail' && $currentMeal) ? $this->model->approvedReviewsForMeal($currentMeal['id']) : [];
        $userStats = ($page === 'profile' && $state['user']) ? $this->model->userStats($state['user']['id']) : ['favorites' => count($state['favorites']), 'history' => count($state['history']), 'reviews' => 0];
        $userReviews = ($page === 'profile' && $state['user']) ? $this->model->reviewsForUser($state['user']['id']) : [];
        $userSuggestions = ($page === 'profile' && $state['user']) ? $this->model->suggestionsForUser($state['user']['id']) : [];
        $pendingSuggestions = ($page === 'meals' && $this->model->isAdmin()) ? $this->model->pendingSuggestions() : [];
        $adminStats = ($page === 'admin' && $this->model->isAdmin()) ? $this->model->adminGlobalStats() : ['favorites' => 0, 'history' => 0, 'pendingSuggestions' => 0];
        $editMeal = ($page === 'meals' && $this->model->isAdmin() && isset($_GET['edit'])) ? $this->model->meal((string)$_GET['edit']) : null;
        $editCategory = null;
        if ($page === 'categories' && $this->model->isAdmin() && isset($_GET['edit'])) {
            foreach ($state['categories'] as $catCandidate) {
                if ($catCandidate['id'] === (string)$_GET['edit']) {
                    $editCategory = $catCandidate;
                    break;
                }
            }
        }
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
        if (in_array($action, ['add-meal', 'update-meal', 'delete-meal', 'add-category', 'update-category', 'delete-category', 'approve-review', 'hide-review', 'delete-review', 'approve-suggestion', 'reject-suggestion', 'toggle-user-status', 'toggle-user-role', 'delete-user'], true)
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
                    $pickCategory = (string)($_POST['category'] ?? 'all');
                    $pickRegion = isset($_POST['region']) && $_POST['region'] !== '' ? (string)$_POST['region'] : null;
                    $pickPrice = (string)($_POST['price_range'] ?? 'all');
                    $meal = $this->model->pickRandomMeal(
                        (string)($_POST['q'] ?? ''),
                        $pickCategory,
                        $pickRegion,
                        $pickPrice
                    );
                    if (!$meal) {
                        throw new RuntimeException('Không có món phù hợp với bộ lọc hiện tại. Hãy thử chọn lại nhé.');
                    }
                    $redirectParams = ['id' => $meal['id']];
                    if ($pickCategory !== 'all') {
                        $redirectParams['category'] = $pickCategory;
                    }
                    if ($pickRegion !== null) {
                        $redirectParams['region'] = $pickRegion;
                    }
                    if ($pickPrice !== 'all') {
                        $redirectParams['price_range'] = $pickPrice;
                    }
                    $this->redirect('random', $redirectParams);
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
                case 'delete-own-review':
                    $this->model->deleteOwnReview((string)($_POST['review_id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa đánh giá của bạn.';
                    break;
                case 'suggest-meal':
                    $this->model->suggestMeal(
                        (string)($_POST['name'] ?? ''),
                        (string)($_POST['category'] ?? ''),
                        (string)($_POST['location'] ?? 'Tất cả'),
                        (string)($_POST['price'] ?? ''),
                        (string)($_POST['prep_time'] ?? ''),
                        (string)($_POST['description'] ?? '')
                    );
                    $_SESSION['randomfood_flash'] = 'Đã gửi đề xuất món mới! Món sẽ hiển thị sau khi Admin duyệt.';
                    break;
                case 'approve-suggestion':
                    $this->model->approveSuggestion((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã duyệt và thêm món đề xuất vào thực đơn.';
                    break;
                case 'reject-suggestion':
                    $this->model->rejectSuggestion((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã từ chối đề xuất món ăn.';
                    break;
                case 'toggle-user-status':
                    $nextStatus = $this->model->toggleUserStatus((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã chuyển trạng thái tài khoản sang: ' . $nextStatus . '.';
                    break;
                case 'toggle-user-role':
                    $nextRole = $this->model->toggleUserRole((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã đổi vai trò tài khoản thành: ' . $nextRole . '.';
                    break;
                case 'delete-user':
                    $this->model->deleteUser((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa tài khoản người dùng.';
                    break;
                case 'add-meal':
                    $uploadedImage = $this->handleImageUpload('image_file');
                    $imageUrl = $uploadedImage !== '' ? $uploadedImage : trim((string)($_POST['image_url'] ?? ''));
                    $this->model->addMeal(
                        (string)($_POST['name'] ?? ''),
                        (string)($_POST['category'] ?? ''),
                        (string)($_POST['price'] ?? ''),
                        (string)($_POST['location'] ?? 'Tất cả'),
                        (string)($_POST['prep_time'] ?? ''),
                        (string)($_POST['description'] ?? ''),
                        $imageUrl
                    );
                    $_SESSION['randomfood_flash'] = 'Đã thêm món ăn mới.';
                    break;
                case 'update-meal':
                    $uploadedImage = $this->handleImageUpload('image_file');
                    $imageUrl = $uploadedImage !== '' ? $uploadedImage : trim((string)($_POST['image_url'] ?? ''));
                    $this->model->updateMeal(
                        (string)($_POST['id'] ?? ''),
                        (string)($_POST['name'] ?? ''),
                        (string)($_POST['category'] ?? ''),
                        (string)($_POST['price'] ?? ''),
                        (string)($_POST['location'] ?? 'Tất cả'),
                        (string)($_POST['prep_time'] ?? ''),
                        (string)($_POST['description'] ?? ''),
                        $imageUrl
                    );
                    $_SESSION['randomfood_flash'] = 'Đã cập nhật thông tin món ăn.';
                    break;
                case 'delete-meal':
                    $this->model->removeMeal((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa món ăn.';
                    break;
                case 'add-category':
                    $this->model->addCategory((string)($_POST['name'] ?? ''), (string)($_POST['emoji'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã thêm danh mục.';
                    break;
                case 'update-category':
                    $this->model->updateCategory(
                        (string)($_POST['id'] ?? ''),
                        (string)($_POST['name'] ?? ''),
                        (string)($_POST['emoji'] ?? '')
                    );
                    $_SESSION['randomfood_flash'] = 'Đã cập nhật danh mục.';
                    break;
                case 'delete-category':
                    $this->model->removeCategory((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa danh mục.';
                    break;
                case 'approve-review':
                    $this->model->approveReview((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã hiển thị đánh giá.';
                    break;
                case 'hide-review':
                    $this->model->hideReview((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã ẩn đánh giá khỏi trang món ăn.';
                    break;
                case 'delete-review':
                    $this->model->deleteReview((string)($_POST['id'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Đã xóa đánh giá.';
                    break;
                case 'add-review':
                    $mealId = (string)($_POST['id'] ?? '');
                    $this->model->addReview($mealId, (int)($_POST['rating'] ?? 0), (string)($_POST['text'] ?? ''));
                    $_SESSION['randomfood_flash'] = 'Cảm ơn bạn! Đánh giá của bạn đã được đăng.';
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

    private function handleImageUpload(string $fieldName): string
    {
        if (empty($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
            return '';
        }
        $file = $_FILES[$fieldName];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Tải ảnh lên thất bại, vui lòng thử lại.');
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('Ảnh quá lớn (tối đa 5MB).');
        }

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new RuntimeException('Chỉ hỗ trợ ảnh định dạng JPG, PNG, WEBP hoặc GIF.');
        }

        $uploadDir = __DIR__ . '/../assets/uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
        }

        $filename = 'meal-' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $uploadDir . '/' . $filename;
        if (!move_uploaded_file((string)$file['tmp_name'], $targetPath)) {
            throw new RuntimeException('Không thể lưu file ảnh tải lên.');
        }

        return 'assets/uploads/' . $filename;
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
            $errorCode = strtolower(trim((string)($_GET['error'] ?? '')));
            if ($errorCode === 'access_denied') {
                $_SESSION['randomfood_flash'] = 'Bạn đã hủy đăng nhập bằng ' . ($provider === 'google' ? 'Google.' : 'Facebook.');
            } else {
                $_SESSION['randomfood_flash'] = 'Nhà cung cấp không thể hoàn tất đăng nhập. Vui lòng thử lại.';
            }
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