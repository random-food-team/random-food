<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Lớp Model cha (BaseModel) cung cấp kết nối PDO và các phương thức truy vấn dùng chung.
 */
abstract class BaseModel
{
    /** @var PDO Kết nối cơ sở dữ liệu MySQL qua PDO */
    protected PDO $db;

    /**
     * Khởi tạo kết nối CSDL dùng chung cho các Model kế thừa.
     */
    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Thực thi câu truy vấn SELECT trả về nhiều dòng.
     *
     * @param string $sql Câu lệnh SQL có placeholder
     * @param array<string, mixed> $params Tham số bind vào câu lệnh
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Thực thi câu truy vấn SELECT trả về một dòng duy nhất hoặc null.
     *
     * @param string $sql Câu lệnh SQL có placeholder
     * @param array<string, mixed> $params Tham số bind vào câu lệnh
     * @return array<string, mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Thực thi câu lệnh INSERT / UPDATE / DELETE và trả về số dòng bị ảnh hưởng.
     *
     * @param string $sql Câu lệnh SQL có placeholder
     * @param array<string, mixed> $params Tham số bind vào câu lệnh
     * @return int Số dòng bị tác động
     */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
