<?php
declare(strict_types=1);

/**
 * Lớp Controller cha (BaseController) cung cấp các tiện ích điều hướng, CSRF, Flash message và upload ảnh an toàn.
 */
abstract class BaseController
{
    /**
     * Kiểm tra CSRF token khi nhận request POST.
     *
     * @param string $fallbackPage Trang chuyển hướng nếu token không hợp lệ
     */
    protected function verifyCsrfToken(string $fallbackPage = 'home'): void
    {
        $postedToken = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $postedToken)) {
            $this->setFlash('Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.');
            $this->redirect($fallbackPage);
        }
    }

    /**
     * Lưu thông báo ngắn vào Session (Flash message).
     */
    protected function setFlash(string $message): void
    {
        $_SESSION['randomfood_flash'] = $message;
    }

    /**
     * Lấy và xóa Flash message sau khi hiển thị.
     */
    protected function consumeFlash(): string
    {
        $notice = (string)($_SESSION['randomfood_flash'] ?? '');
        unset($_SESSION['randomfood_flash']);
        return $notice;
    }

    /**
     * Kiểm tra và lưu ảnh tải lên từ form một cách an toàn.
     *
     * @param string $fieldName Tên input file
     * @return string Đường dẫn tương đối tới ảnh đã lưu hoặc chuỗi rỗng nếu không chọn file
     */
    protected function handleImageUpload(string $fieldName): string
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

    /**
     * Chuyển hướng HTTP 303 sang route đích.
     *
     * @param string $page Tên route trang đích
     * @param array<string, mixed> $params Tham số query string kèm theo
     */
    protected function redirect(string $page, array $params = []): never
    {
        header('Location: ' . route_url($page, $params), true, 303);
        exit;
    }
}
