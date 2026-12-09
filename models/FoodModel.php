<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

function rf_lower(string $value): string
{
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }

    $upper = preg_split('//u', 'ABCDEFGHIJKLMNOPQRSTUVWXYZÀÁÂÃÈÉÊÌÍÒÓÔÕÙÚÝĂĐĨŨƠƯẠẢẤẦẨẪẬẮẰẲẴẶẸẺẼẾỀỂỄỆỈỊỌỎỐỒỔỖỘỚỞỠỢỤỦỨỪỬỮỰỲỶỸ', -1, PREG_SPLIT_NO_EMPTY);
    $lower = preg_split('//u', 'abcdefghijklmnopqrstuvwxyzàáâãèéêìíòóôõùúýăđĩũơưạảấầẩẫậắằẳẵặẹẻẽếềểễệỉịọỏốồổỗộớởỡợụủứừửữựỳỷỹ', -1, PREG_SPLIT_NO_EMPTY);
    return strtolower(strtr($value, array_combine($upper, $lower)));
}

function rf_contains(string $text, string $query): bool
{
    return strpos(rf_lower($text), rf_lower($query)) !== false;
}

function rf_substr(string $value, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $length, 'UTF-8');
    }
    $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
    return implode('', array_slice($characters ?: [], 0, $length));
}

/**
 * FoodModel xử lý toàn bộ nghiệp vụ dữ liệu món ăn, danh mục, người dùng, yêu thích, lịch sử và đánh giá.
 */
final class FoodModel extends BaseModel
{
    /**
     * Khởi tạo Model và chuẩn hóa mảng session cho khách.
     */
    public function __construct()
    {
        parent::__construct();
        if (!isset($_SESSION['randomfood']) || !is_array($_SESSION['randomfood'])) {
            $_SESSION['randomfood'] = [];
        }
        $_SESSION['randomfood']['guestFavorites'] ??= [];
        $_SESSION['randomfood']['guestHistory'] ??= [];
        $_SESSION['randomfood']['settings'] ??= ['region' => 'Tất cả', 'vegetarianOnly' => false, 'notifications' => true];
    }

    public function state(): array
    {
        $user = $this->currentUser();
        return [
            'categories' => $this->categories(),
            'favorites' => $user ? $this->favoritesForUser($user['id']) : $_SESSION['randomfood']['guestFavorites'],
            'history' => $user ? $this->historyForUser($user['id']) : $_SESSION['randomfood']['guestHistory'],
            'user' => $user,
            'users' => $this->users(),
            'reviews' => $this->reviews(),
            'settings' => $user ? $this->settingsForUser($user['id']) : $_SESSION['randomfood']['settings'],
        ];
    }

    public function categories(): array
    {
        $statement = $this->db->query(
            'SELECT c.id, c.name, c.emoji, COUNT(m.id) AS `count`
             FROM categories c LEFT JOIN meals m ON m.category_id = c.id
             GROUP BY c.id, c.name, c.emoji ORDER BY c.name'
        );
        return $statement->fetchAll();
    }

    public function meals(): array
    {
        $statement = $this->db->query(
            'SELECT m.id, m.name, m.category_id AS category, c.name AS categoryName,
                    m.emoji, m.rating, m.review_count AS reviews, m.price, m.location,
                    m.prep_time AS `time`, m.description, m.image, m.is_seed
             FROM meals m JOIN categories c ON c.id = m.category_id
             ORDER BY m.name'
        );
        return $statement->fetchAll();
    }

    public function meal(string $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT m.id, m.name, m.category_id AS category, c.name AS categoryName,
                    m.emoji, m.rating, m.review_count AS reviews, m.price, m.location,
                    m.prep_time AS `time`, m.description, m.image, m.is_seed
             FROM meals m JOIN categories c ON c.id = m.category_id WHERE m.id = :id'
        );
        $statement->execute(['id' => $id]);
        $meal = $statement->fetch();
        return $meal ?: null;
    }

    public function visibleMeals(string $query = '', string $category = 'all', ?string $region = null, string $priceRange = 'all'): array
    {
        $settings = $this->settings();
        $selectedRegion = $region ?? $settings['region'];
        $query = trim($query);

        return array_values(array_filter($this->meals(), function (array $meal) use ($query, $category, $settings, $selectedRegion, $priceRange): bool {
            $matchesQuery = $query === '' || rf_contains($meal['name'], $query);
            $matchesCategory = $category === 'all' || $meal['category'] === $category;
            $matchesRegion = $selectedRegion === 'Tất cả' || $meal['location'] === $selectedRegion;
            $matchesDiet = !$settings['vegetarianOnly'] || $meal['category'] === 'vegetarian';
            $matchesPrice = $this->matchesPriceRange((string)($meal['price'] ?? ''), $priceRange);
            return $matchesQuery && $matchesCategory && $matchesRegion && $matchesDiet && $matchesPrice;
        }));
    }

    public function pickRandomMeal(string $query = '', string $category = 'all', ?string $region = null, string $priceRange = 'all'): ?array
    {
        $meals = $this->visibleMeals($query, $category, $region, $priceRange);
        if ($meals === []) {
            return null;
        }

        $user = $this->currentUser();
        $history = $user ? $this->historyForUser($user['id']) : $_SESSION['randomfood']['guestHistory'];
        $recent = array_column(array_slice($history, 0, 3), 'mealId');
        $choices = array_values(array_filter($meals, static fn(array $meal): bool => !in_array($meal['id'], $recent, true)));
        $pool = $choices !== [] ? $choices : $meals;
        $meal = $pool[random_int(0, count($pool) - 1)];

        if ($user) {
            $statement = $this->db->prepare('INSERT INTO random_history (user_id, meal_id) VALUES (:user_id, :meal_id)');
            $statement->execute(['user_id' => $user['id'], 'meal_id' => $meal['id']]);
        } else {
            array_unshift($_SESSION['randomfood']['guestHistory'], ['mealId' => $meal['id'], 'date' => date(DATE_ATOM)]);
            $_SESSION['randomfood']['guestHistory'] = array_slice($_SESSION['randomfood']['guestHistory'], 0, 30);
        }

        return $meal;
    }

    public function toggleFavorite(string $id): bool
    {
        if (!$this->meal($id)) {
            throw new RuntimeException('Không tìm thấy món ăn.');
        }

        $user = $this->currentUser();
        if ($user) {
            $statement = $this->db->prepare('SELECT 1 FROM favorites WHERE user_id = :user_id AND meal_id = :meal_id');
            $statement->execute(['user_id' => $user['id'], 'meal_id' => $id]);
            if ($statement->fetchColumn()) {
                $delete = $this->db->prepare('DELETE FROM favorites WHERE user_id = :user_id AND meal_id = :meal_id');
                $delete->execute(['user_id' => $user['id'], 'meal_id' => $id]);
                return false;
            }
            $insert = $this->db->prepare('INSERT INTO favorites (user_id, meal_id) VALUES (:user_id, :meal_id)');
            $insert->execute(['user_id' => $user['id'], 'meal_id' => $id]);
            return true;
        }

        $favorites = $_SESSION['randomfood']['guestFavorites'];
        if (in_array($id, $favorites, true)) {
            $_SESSION['randomfood']['guestFavorites'] = array_values(array_diff($favorites, [$id]));
            return false;
        }
        $_SESSION['randomfood']['guestFavorites'][] = $id;
        return true;
    }

    public function addMeal(
        string $name,
        string $category,
        string $price = '',
        string $location = 'Tất cả',
        string $prepTime = '',
        string $description = '',
        string $image = ''
    ): void {
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Hãy nhập tên món ăn.');
        }
        $categoryInfo = $this->category($category);
        if (!$categoryInfo) {
            throw new RuntimeException('Danh mục món ăn không hợp lệ.');
        }
        $duplicate = $this->db->prepare('SELECT 1 FROM meals WHERE name = :name');
        $duplicate->execute(['name' => $name]);
        if ($duplicate->fetchColumn()) {
            throw new RuntimeException('Món ăn này đã có trong danh sách.');
        }

        if (!in_array($location, ['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'], true)) {
            $location = 'Tất cả';
        }
        $price = trim($price) !== '' ? trim($price) : '35.000–55.000đ';
        $prepTime = trim($prepTime) !== '' ? trim($prepTime) : '20 phút';
        $description = trim($description) !== '' ? trim($description) : 'Món ' . rf_lower($categoryInfo['name']) . ' mới được thêm vào thực đơn.';
        $image = trim($image);

        $price = $this->formatPrice($price);
        $statement = $this->db->prepare(
            'INSERT INTO meals (id, category_id, name, emoji, rating, review_count, price, location, prep_time, description, image)
             VALUES (:id, :category_id, :name, :emoji, 0.0, 0, :price, :location, :prep_time, :description, :image)'
        );
        $statement->execute([
            'id' => 'custom-' . bin2hex(random_bytes(6)),
            'category_id' => $category,
            'name' => $name,
            'emoji' => $categoryInfo['emoji'],
            'price' => $price,
            'location' => $location,
            'prep_time' => $prepTime,
            'description' => $description,
            'image' => $image,
        ]);
    }

    public function updateMeal(
        string $id,
        string $name,
        string $category,
        string $price,
        string $location,
        string $prepTime,
        string $description,
        string $image = ''
    ): void {
        $existing = $this->meal($id);
        if (!$existing) {
            throw new RuntimeException('Không tìm thấy món ăn cần sửa.');
        }
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Tên món ăn không được để trống.');
        }
        $categoryInfo = $this->category($category);
        if (!$categoryInfo) {
            throw new RuntimeException('Danh mục món ăn không hợp lệ.');
        }
        if (!in_array($location, ['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'], true)) {
            $location = 'Tất cả';
        }

        $finalImage = trim($image) !== '' ? trim($image) : (string)$existing['image'];
        $formattedPrice = trim($price) !== '' ? $this->formatPrice($price) : (string)$existing['price'];

        $statement = $this->db->prepare(
            'UPDATE meals
             SET category_id = :category_id, name = :name, emoji = :emoji,
                 price = :price, location = :location, prep_time = :prep_time,
                 description = :description, image = :image
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'category_id' => $category,
            'name' => $name,
            'emoji' => $categoryInfo['emoji'],
            'price' => $formattedPrice,
            'location' => $location,
            'prep_time' => trim($prepTime) !== '' ? trim($prepTime) : (string)$existing['time'],
            'description' => trim($description) !== '' ? trim($description) : (string)$existing['description'],
            'image' => $finalImage,
        ]);
    }

    public function removeMeal(string $id): void
    {
        $statement = $this->db->prepare('DELETE FROM meals WHERE id = :id');
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() === 0) {
            throw new RuntimeException('Không tìm thấy món ăn để xóa.');
        }
    }

    public function addCategory(string $name, string $emoji): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Hãy nhập tên danh mục.');
        }
        $duplicate = $this->db->prepare('SELECT 1 FROM categories WHERE name = :name');
        $duplicate->execute(['name' => $name]);
        if ($duplicate->fetchColumn()) {
            throw new RuntimeException('Danh mục này đã tồn tại.');
        }

        $statement = $this->db->prepare('INSERT INTO categories (id, name, emoji) VALUES (:id, :name, :emoji)');
        $statement->execute([
            'id' => 'category-' . bin2hex(random_bytes(6)),
            'name' => $name,
            'emoji' => trim($emoji) !== '' ? rf_substr(trim($emoji), 4) : '🍽️',
        ]);
    }

    public function updateCategory(string $id, string $name, string $emoji): void
    {
        $existing = $this->category($id);
        if (!$existing) {
            throw new RuntimeException('Không tìm thấy danh mục cần sửa.');
        }
        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Tên danh mục không được để trống.');
        }
        $duplicate = $this->db->prepare('SELECT 1 FROM categories WHERE name = :name AND id <> :id');
        $duplicate->execute(['name' => $name, 'id' => $id]);
        if ($duplicate->fetchColumn()) {
            throw new RuntimeException('Tên danh mục này đã tồn tại.');
        }

        $statement = $this->db->prepare('UPDATE categories SET name = :name, emoji = :emoji WHERE id = :id');
        $statement->execute([
            'id' => $id,
            'name' => $name,
            'emoji' => trim($emoji) !== '' ? rf_substr(trim($emoji), 4) : (string)$existing['emoji'],
        ]);
    }

    public function removeCategory(string $id): void
    {
        $statement = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        try {
            $statement->execute(['id' => $id]);
        } catch (PDOException $error) {
            if (($error->errorInfo[0] ?? null) === '23000') {
                throw new RuntimeException('Hãy xóa các món trong danh mục này trước.');
            }
            throw $error;
        }
        if ($statement->rowCount() === 0) {
            throw new RuntimeException('Không tìm thấy danh mục để xóa.');
        }
    }

    public function register(string $name, string $email, string $password, string $confirmPassword = ''): void
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '') {
            throw new RuntimeException('Hãy nhập họ tên của bạn.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email chưa hợp lệ.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Mật khẩu cần có ít nhất 6 ký tự.');
        }
        if ($confirmPassword !== '' && $password !== $confirmPassword) {
            throw new RuntimeException('Mật khẩu nhập lại không khớp.');
        }
        $duplicate = $this->db->prepare('SELECT 1 FROM users WHERE email = :email');
        $duplicate->execute(['email' => $email]);
        if ($duplicate->fetchColumn()) {
            throw new RuntimeException('Email này đã được đăng ký.');
        }

        $id = 'user-' . bin2hex(random_bytes(12));
        $statement = $this->db->prepare(
            "INSERT INTO users (id, name, email, password_hash) VALUES (:id, :name, :email, :password_hash)"
        );
        $statement->execute([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $this->startUserSession($id);
    }

    public function login(string $email, string $password): void
    {
        $email = strtolower(trim($email));
        $statement = $this->db->prepare(
            "SELECT id, password_hash FROM users WHERE email = :email AND status = 'Hoạt động'"
        );
        $statement->execute(['email' => $email]);
        $account = $statement->fetch();
        if (!$account || !$account['password_hash'] || !password_verify($password, $account['password_hash'])) {
            throw new RuntimeException('Email hoặc mật khẩu không chính xác.');
        }
        $this->startUserSession($account['id']);
    }

    public function loginWithOAuth(string $name, string $email): void
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email từ nhà cung cấp đăng nhập không hợp lệ.');
        }

        $statement = $this->db->prepare('SELECT id, role, status FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $account = $statement->fetch();
        if ($account) {
            if ($account['status'] !== 'Hoạt động') {
                throw new RuntimeException('Tài khoản này hiện không hoạt động.');
            }
            if ($account['role'] === 'admin') {
                throw new RuntimeException('Tài khoản quản trị vui lòng đăng nhập bằng email và mật khẩu.');
            }
            $this->startUserSession($account['id']);
            return;
        }

        if ($name === '') {
            $name = strstr($email, '@', true) ?: $email;
        }
        $id = 'user-' . bin2hex(random_bytes(12));
        $insert = $this->db->prepare(
            "INSERT INTO users (id, name, email, role, status) VALUES (:id, :name, :email, 'user', 'Hoạt động')"
        );
        $insert->execute(['id' => $id, 'name' => $name, 'email' => $email]);
        $this->startUserSession($id);
    }

    public function logout(): void
    {
        unset($_SESSION['randomfood']['userId']);
        session_regenerate_id(true);
    }

    public function isAdmin(): bool
    {
        return ($this->currentUser()['role'] ?? null) === 'admin';
    }

    public function updateUser(string $name): void
    {
        $name = trim($name);
        $user = $this->currentUser();
        if (!$user) {
            throw new RuntimeException('Hãy đăng nhập để cập nhật hồ sơ.');
        }
        if ($name === '') {
            throw new RuntimeException('Tên hiển thị không được để trống.');
        }
        $statement = $this->db->prepare('UPDATE users SET name = :name WHERE id = :id');
        $statement->execute(['name' => $name, 'id' => $user['id']]);
    }

    public function updateSettings(string $region, bool $vegetarianOnly, bool $notifications): void
    {
        if (!in_array($region, ['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'], true)) {
            throw new RuntimeException('Vùng miền không hợp lệ.');
        }

        $user = $this->currentUser();
        $settings = [
            'region' => $region,
            'vegetarianOnly' => $vegetarianOnly,
            'notifications' => $notifications,
        ];
        if (!$user) {
            $_SESSION['randomfood']['settings'] = $settings;
            return;
        }

        $statement = $this->db->prepare(
            'INSERT INTO user_settings (user_id, region, vegetarian_only, notifications)
             VALUES (:user_id, :region, :vegetarian_only, :notifications)
             ON DUPLICATE KEY UPDATE region = VALUES(region),
                 vegetarian_only = VALUES(vegetarian_only), notifications = VALUES(notifications)'
        );
        $statement->execute([
            'user_id' => $user['id'],
            'region' => $region,
            'vegetarian_only' => (int)$vegetarianOnly,
            'notifications' => (int)$notifications,
        ]);
    }

    public function addReview(string $mealId, int $rating, string $text): void
    {
        if (!$this->meal($mealId)) {
            throw new RuntimeException('Không tìm thấy món ăn để đánh giá.');
        }
        $text = trim($text);
        if ($text === '' || $rating < 1 || $rating > 5) {
            throw new RuntimeException('Vui lòng nhập nhận xét và mức đánh giá hợp lệ.');
        }

        $user = $this->currentUser();
        $statement = $this->db->prepare(
            "INSERT INTO reviews (id, user_id, meal_id, reviewer_name, rating, review_text, status)
             VALUES (:id, :user_id, :meal_id, :reviewer_name, :rating, :review_text, 'approved')"
        );
        $statement->execute([
            'id' => 'review-' . bin2hex(random_bytes(6)),
            'user_id' => $user['id'] ?? null,
            'meal_id' => $mealId,
            'reviewer_name' => $user['name'] ?? 'Khách',
            'rating' => $rating,
            'review_text' => $text,
        ]);

        $updateMeal = $this->db->prepare(
            'UPDATE meals
             SET rating = ROUND(((rating * review_count) + :rating) / (review_count + 1), 1),
                 review_count = review_count + 1
             WHERE id = :meal_id'
        );
        $updateMeal->execute([
            'rating' => $rating,
            'meal_id' => $mealId,
        ]);
    }

    public function approveReview(string $id): void
    {
        $statement = $this->db->prepare("UPDATE reviews SET status = 'approved' WHERE id = :id");
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() === 0) {
            $exists = $this->db->prepare('SELECT 1 FROM reviews WHERE id = :id');
            $exists->execute(['id' => $id]);
            if (!$exists->fetchColumn()) {
                throw new RuntimeException('Không tìm thấy đánh giá cần cập nhật.');
            }
        }
    }

    public function hideReview(string $id): void
    {
        $statement = $this->db->prepare("UPDATE reviews SET status = 'pending' WHERE id = :id");
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() === 0) {
            $exists = $this->db->prepare('SELECT 1 FROM reviews WHERE id = :id');
            $exists->execute(['id' => $id]);
            if (!$exists->fetchColumn()) {
                throw new RuntimeException('Không tìm thấy đánh giá cần ẩn.');
            }
        }
    }

    public function deleteReview(string $id): void
    {
        $find = $this->db->prepare('SELECT meal_id FROM reviews WHERE id = :id');
        $find->execute(['id' => $id]);
        $mealId = $find->fetchColumn();
        if (!$mealId) {
            throw new RuntimeException('Không tìm thấy đánh giá để xóa.');
        }

        $statement = $this->db->prepare('DELETE FROM reviews WHERE id = :id');
        $statement->execute(['id' => $id]);

        $upd = $this->db->prepare('UPDATE meals SET review_count = GREATEST(review_count - 1, 0) WHERE id = :meal_id');
        $upd->execute(['meal_id' => $mealId]);
    }


    public function pickRandomFromFavorites(): ?array
    {
        $state = $this->state();
        $favoriteIds = $state['favorites'];
        if ($favoriteIds === []) {
            return null;
        }
        $meals = array_values(array_filter(
            $this->meals(),
            static fn(array $meal): bool => in_array($meal['id'], $favoriteIds, true)
        ));
        if ($meals === []) {
            return null;
        }
        $meal = $meals[random_int(0, count($meals) - 1)];
        $this->recordHistory($meal['id']);
        return $meal;
    }

    public function clearFavorites(): void
    {
        $user = $this->currentUser();
        if ($user) {
            $statement = $this->db->prepare('DELETE FROM favorites WHERE user_id = :user_id');
            $statement->execute(['user_id' => $user['id']]);
            return;
        }
        $_SESSION['randomfood']['guestFavorites'] = [];
    }

    public function removeHistoryItem(int $historyId, ?int $guestIndex = null): void
    {
        $user = $this->currentUser();
        if ($user) {
            $statement = $this->db->prepare('DELETE FROM random_history WHERE id = :id AND user_id = :user_id');
            $statement->execute(['id' => $historyId, 'user_id' => $user['id']]);
            return;
        }
        if ($guestIndex !== null && isset($_SESSION['randomfood']['guestHistory'][$guestIndex])) {
            array_splice($_SESSION['randomfood']['guestHistory'], $guestIndex, 1);
        }
    }

    public function clearHistory(): void
    {
        $user = $this->currentUser();
        if ($user) {
            $statement = $this->db->prepare('DELETE FROM random_history WHERE user_id = :user_id');
            $statement->execute(['user_id' => $user['id']]);
            return;
        }
        $_SESSION['randomfood']['guestHistory'] = [];
    }

    public function changePassword(string $currentPassword, string $newPassword, string $confirmPassword): void
    {
        $user = $this->currentUser();
        if (!$user) {
            throw new RuntimeException('Hãy đăng nhập để đổi mật khẩu.');
        }
        if ($newPassword !== $confirmPassword) {
            throw new RuntimeException('Mật khẩu mới và xác nhận mật khẩu không khớp.');
        }
        if (strlen($newPassword) < 6) {
            throw new RuntimeException('Mật khẩu mới cần có ít nhất 6 ký tự.');
        }

        $statement = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $statement->execute(['id' => $user['id']]);
        $hash = (string)$statement->fetchColumn();
        if ($hash !== '') {
            if ($currentPassword === '' || !password_verify($currentPassword, $hash)) {
                throw new RuntimeException('Mật khẩu hiện tại không chính xác.');
            }
        }

        $update = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $update->execute([
            'hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);
    }

    public function userStats(string $userId): array
    {
        $favStmt = $this->db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = :id');
        $favStmt->execute(['id' => $userId]);

        $hisStmt = $this->db->prepare('SELECT COUNT(*) FROM random_history WHERE user_id = :id');
        $hisStmt->execute(['id' => $userId]);

        $revStmt = $this->db->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = :id');
        $revStmt->execute(['id' => $userId]);

        return [
            'favorites' => (int)$favStmt->fetchColumn(),
            'history' => (int)$hisStmt->fetchColumn(),
            'reviews' => (int)$revStmt->fetchColumn(),
        ];
    }

    public function approvedReviewsForMeal(string $mealId): array
    {
        $statement = $this->db->prepare(
            "SELECT id, user_id AS userId, reviewer_name AS name, rating, review_text AS `text`, created_at AS `date`
             FROM reviews
             WHERE meal_id = :meal_id AND status = 'approved'
             ORDER BY created_at DESC, id DESC"
        );
        $statement->execute(['meal_id' => $mealId]);
        return $statement->fetchAll();
    }

    private function recordHistory(string $mealId): void
    {
        $user = $this->currentUser();
        if ($user) {
            $statement = $this->db->prepare('INSERT INTO random_history (user_id, meal_id) VALUES (:user_id, :meal_id)');
            $statement->execute(['user_id' => $user['id'], 'meal_id' => $mealId]);
        } else {
            array_unshift($_SESSION['randomfood']['guestHistory'], ['mealId' => $mealId, 'date' => date(DATE_ATOM)]);
            $_SESSION['randomfood']['guestHistory'] = array_slice($_SESSION['randomfood']['guestHistory'], 0, 30);
        }
    }

    private function syncGuestDataToUser(string $userId): void
    {
        $guestFavorites = $_SESSION['randomfood']['guestFavorites'] ?? [];
        if (is_array($guestFavorites) && $guestFavorites !== []) {
            $stmt = $this->db->prepare('INSERT IGNORE INTO favorites (user_id, meal_id) VALUES (:user_id, :meal_id)');
            foreach ($guestFavorites as $mealId) {
                if (is_string($mealId) && $this->meal($mealId)) {
                    $stmt->execute(['user_id' => $userId, 'meal_id' => $mealId]);
                }
            }
            $_SESSION['randomfood']['guestFavorites'] = [];
        }

        $guestHistory = $_SESSION['randomfood']['guestHistory'] ?? [];
        if (is_array($guestHistory) && $guestHistory !== []) {
            $stmt = $this->db->prepare('INSERT INTO random_history (user_id, meal_id) VALUES (:user_id, :meal_id)');
            foreach (array_reverse($guestHistory) as $entry) {
                $mealId = $entry['mealId'] ?? '';
                if (is_string($mealId) && $this->meal($mealId)) {
                    $stmt->execute(['user_id' => $userId, 'meal_id' => $mealId]);
                }
            }
            $_SESSION['randomfood']['guestHistory'] = [];
        }
    }


    private function matchesPriceRange(string $priceText, string $priceRange): bool
    {
        if ($priceRange === 'all' || $priceRange === '') {
            return true;
        }
        preg_match_all('/\d+(?:[.,]\d+)?/', $priceText, $matches);
        if (empty($matches[0])) {
            return true;
        }
        $numbers = array_map(static function (string $num): int {
            $clean = (int)str_replace(['.', ','], '', $num);
            return $clean < 1000 ? $clean * 1000 : $clean;
        }, $matches[0]);
        $minPrice = min($numbers);
        $maxPrice = max($numbers);

        return match ($priceRange) {
            'under_35' => $minPrice < 35000,
            '35_55' => $minPrice <= 55000 && $maxPrice >= 35000,
            'over_55' => $maxPrice > 55000,
            default => true,
        };
    }

    public function reviewsForUser(string $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT r.id, r.meal_id AS mealId, m.name AS mealName, m.emoji AS mealEmoji,
                    r.rating, r.review_text AS `text`, r.status, r.created_at AS `date`
             FROM reviews r
             JOIN meals m ON m.id = r.meal_id
             WHERE r.user_id = :user_id
             ORDER BY r.created_at DESC, r.id DESC'
        );
        $statement->execute(['user_id' => $userId]);
        $rows = $statement->fetchAll();
        foreach ($rows as &$row) {
            $row['status'] = $row['status'] === 'pending' ? 'Chờ duyệt' : 'Đã duyệt';
            $row['rating'] = (int)$row['rating'];
        }
        unset($row);
        return $rows;
    }

    public function deleteOwnReview(string $reviewId): void
    {
        $user = $this->currentUser();
        if (!$user) {
            throw new RuntimeException('Hãy đăng nhập để xóa đánh giá của bạn.');
        }
        $statement = $this->db->prepare('DELETE FROM reviews WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $reviewId, 'user_id' => $user['id']]);
        if ($statement->rowCount() === 0) {
            throw new RuntimeException('Không tìm thấy đánh giá của bạn để xóa.');
        }
    }

    private function ensureSuggestionsTable(): void
    {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS meal_suggestions (
                id VARCHAR(64) NOT NULL PRIMARY KEY,
                user_id VARCHAR(64) DEFAULT NULL,
                user_name VARCHAR(120) NOT NULL,
                name VARCHAR(180) NOT NULL,
                category_id VARCHAR(64) NOT NULL,
                location VARCHAR(60) NOT NULL DEFAULT 'Tất cả',
                price VARCHAR(60) NOT NULL DEFAULT '35.000–55.000đ',
                prep_time VARCHAR(40) NOT NULL DEFAULT '20 phút',
                description TEXT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function suggestMeal(string $name, string $category, string $location, string $price, string $prepTime, string $description): void
    {
        $user = $this->currentUser();
        if (!$user) {
            throw new RuntimeException('Hãy đăng nhập để đề xuất món ăn mới.');
        }
        $name = trim($name);
        $description = trim($description);
        if ($name === '') {
            throw new RuntimeException('Hãy nhập tên món ăn bạn muốn đề xuất.');
        }
        $categoryInfo = $this->category($category);
        if (!$categoryInfo) {
            throw new RuntimeException('Danh mục món ăn không hợp lệ.');
        }
        if (!in_array($location, ['Tất cả', 'Miền Bắc', 'Miền Trung', 'Miền Nam'], true)) {
            $location = 'Tất cả';
        }

        $dup = $this->db->prepare('SELECT 1 FROM meals WHERE name = :name');
        $dup->execute(['name' => $name]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Món ăn này đã có trong thực đơn rồi.');
        }

        $this->ensureSuggestionsTable();
        $stmt = $this->db->prepare(
            "INSERT INTO meal_suggestions (id, user_id, user_name, name, category_id, location, price, prep_time, description, status)
             VALUES (:id, :user_id, :user_name, :name, :category_id, :location, :price, :prep_time, :description, 'pending')"
        );
        $stmt->execute([
            'id' => 'suggest-' . bin2hex(random_bytes(6)),
            'user_id' => $user['id'],
            'user_name' => $user['name'],
            'name' => $name,
            'category_id' => $category,
            'location' => $location,
            'price' => trim($price) !== '' ? trim($price) : '35.000–55.000đ',
            'prep_time' => trim($prepTime) !== '' ? trim($prepTime) : '20 phút',
            'description' => $description !== '' ? $description : 'Món ' . rf_lower($categoryInfo['name']) . ' do thành viên đề xuất.',
        ]);
    }

    public function suggestionsForUser(string $userId): array
    {
        $this->ensureSuggestionsTable();
        $stmt = $this->db->prepare(
            'SELECT s.id, s.name, s.location, s.price, s.status, s.created_at AS `date`, c.name AS categoryName, c.emoji
             FROM meal_suggestions s
             LEFT JOIN categories c ON c.id = s.category_id
             WHERE s.user_id = :user_id
             ORDER BY s.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function pendingSuggestions(): array
    {
        $this->ensureSuggestionsTable();
        $stmt = $this->db->query(
            "SELECT s.*, c.name AS categoryName, c.emoji
             FROM meal_suggestions s
             LEFT JOIN categories c ON c.id = s.category_id
             WHERE s.status = 'pending'
             ORDER BY s.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function approveSuggestion(string $id): void
    {
        $this->ensureSuggestionsTable();
        $stmt = $this->db->prepare("SELECT * FROM meal_suggestions WHERE id = :id AND status = 'pending'");
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        if (!$item) {
            throw new RuntimeException('Không tìm thấy đề xuất cần duyệt.');
        }

        $categoryInfo = $this->category($item['category_id']);
        $emoji = $categoryInfo['emoji'] ?? '🍽️';

        $insert = $this->db->prepare(
            'INSERT INTO meals (id, category_id, name, emoji, rating, review_count, price, location, prep_time, description, image)
             VALUES (:id, :category_id, :name, :emoji, 0.0, 0, :price, :location, :prep_time, :description, :image)'
        );
        $insert->execute([
            'id' => 'custom-' . bin2hex(random_bytes(6)),
            'category_id' => $item['category_id'],
            'name' => $item['name'],
            'emoji' => $emoji,
            'price' => $item['price'],
            'location' => $item['location'],
            'prep_time' => $item['prep_time'],
            'description' => $item['description'],
            'image' => '',
        ]);

        $upd = $this->db->prepare("UPDATE meal_suggestions SET status = 'approved' WHERE id = :id");
        $upd->execute(['id' => $id]);
    }

    public function rejectSuggestion(string $id): void
    {
        $this->ensureSuggestionsTable();
        $upd = $this->db->prepare("UPDATE meal_suggestions SET status = 'rejected' WHERE id = :id");
        $upd->execute(['id' => $id]);
    }


    public function toggleUserStatus(string $targetId): string
    {
        $me = $this->currentUser();
        if ($me && $me['id'] === $targetId) {
            throw new RuntimeException('Bạn không thể tự khóa tài khoản đang đăng nhập.');
        }
        $stmt = $this->db->prepare('SELECT status FROM users WHERE id = :id');
        $stmt->execute(['id' => $targetId]);
        $current = $stmt->fetchColumn();
        if ($current === false) {
            throw new RuntimeException('Không tìm thấy tài khoản.');
        }

        $next = $current === 'Hoạt động' ? 'Đã khóa' : 'Hoạt động';
        $upd = $this->db->prepare('UPDATE users SET status = :status WHERE id = :id');
        $upd->execute(['status' => $next, 'id' => $targetId]);
        return $next;
    }

    public function toggleUserRole(string $targetId): string
    {
        $me = $this->currentUser();
        if ($me && $me['id'] === $targetId) {
            throw new RuntimeException('Bạn không thể tự đổi vai trò của chính mình.');
        }
        $stmt = $this->db->prepare('SELECT role FROM users WHERE id = :id');
        $stmt->execute(['id' => $targetId]);
        $current = $stmt->fetchColumn();
        if ($current === false) {
            throw new RuntimeException('Không tìm thấy tài khoản.');
        }

        $next = $current === 'admin' ? 'user' : 'admin';
        $upd = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        $upd->execute(['role' => $next, 'id' => $targetId]);
        return $next === 'admin' ? 'Quản trị' : 'Thành viên';
    }

    public function deleteUser(string $targetId): void
    {
        $me = $this->currentUser();
        if ($me && $me['id'] === $targetId) {
            throw new RuntimeException('Bạn không thể tự xóa tài khoản đang đăng nhập.');
        }
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $targetId]);
        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('Không tìm thấy tài khoản để xóa.');
        }
    }


    public function adminGlobalStats(): array
    {
        $this->ensureSuggestionsTable();
        $totalFavorites = (int)$this->db->query('SELECT COUNT(*) FROM favorites')->fetchColumn();
        $totalHistory = (int)$this->db->query('SELECT COUNT(*) FROM random_history')->fetchColumn();
        $pendingSuggestions = (int)$this->db->query("SELECT COUNT(*) FROM meal_suggestions WHERE status = 'pending'")->fetchColumn();

        return [
            'favorites' => $totalFavorites,
            'history' => $totalHistory,
            'pendingSuggestions' => $pendingSuggestions,
        ];
    }


    private function formatPrice(string $price): string
    {
        $price = trim($price);
        if ($price === '') {
            return '35.000–55.000đ';
        }
        $clean = preg_replace('/\s+/u', '', $price) ?? $price;
        if (preg_match('/^(\d+)([đdĐ]?)$/u', $clean, $m)) {
            $num = (int)$m[1];
            return number_format($num, 0, ',', '.') . 'đ';
        }
        return str_replace(['Đ', 'd'], 'đ', $price);
    }

    private function currentUser(): ?array
    {
        $id = $_SESSION['randomfood']['userId'] ?? null;
        if (!is_string($id) || $id === '') {
            return null;
        }
        $statement = $this->db->prepare('SELECT id, name, email, role, password_hash FROM users WHERE id = :id AND status = :status');
        $statement->execute(['id' => $id, 'status' => 'Hoạt động']);
        $user = $statement->fetch();
        if (!$user) {
            unset($_SESSION['randomfood']['userId']);
            return null;
        }
        return $user;
    }

    private function startUserSession(string $id): void
    {
        session_regenerate_id(true);
        $_SESSION['randomfood']['userId'] = $id;
        $this->syncGuestDataToUser($id);
    }

    private function users(): array
    {
        $statement = $this->db->query('SELECT id, name, email, role, status FROM users ORDER BY name');
        $users = $statement->fetchAll();
        foreach ($users as &$user) {
            $user['role'] = $user['role'] === 'admin' ? 'Quản trị' : 'Thành viên';
        }
        unset($user);
        return $users;
    }

    private function reviews(): array
    {
        $statement = $this->db->query(
            'SELECT id, reviewer_name AS name, meal_id AS mealId, rating, review_text AS `text`, status, created_at AS `date`
             FROM reviews ORDER BY created_at DESC, id DESC'
        );
        $reviews = $statement->fetchAll();
        foreach ($reviews as &$review) {
            $review['status'] = $review['status'] === 'pending' ? 'Đang ẩn' : 'Đã duyệt';
            $review['rating'] = (int)$review['rating'];
        }
        unset($review);
        return $reviews;
    }

    private function favoritesForUser(string $userId): array
    {
        $statement = $this->db->prepare('SELECT meal_id FROM favorites WHERE user_id = :user_id ORDER BY created_at DESC');
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    private function historyForUser(string $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT id, meal_id AS mealId, created_at AS `date` FROM random_history
             WHERE user_id = :user_id ORDER BY created_at DESC, id DESC LIMIT 30'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    private function settingsForUser(string $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT region, vegetarian_only, notifications FROM user_settings WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $settings = $statement->fetch();
        if (!$settings) {
            return ['region' => 'Tất cả', 'vegetarianOnly' => false, 'notifications' => true];
        }
        return [
            'region' => $settings['region'],
            'vegetarianOnly' => (bool)$settings['vegetarian_only'],
            'notifications' => (bool)$settings['notifications'],
        ];
    }

    private function settings(): array
    {
        $user = $this->currentUser();
        return $user
            ? $this->settingsForUser($user['id'])
            : $_SESSION['randomfood']['settings'];
    }

    private function category(string $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, name, emoji FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();
        return $category ?: null;
    }
}
