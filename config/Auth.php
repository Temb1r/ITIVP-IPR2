<?php
// config/Auth.php

class Auth {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function authenticate($apiKey) {
        // Получаем хешированный ключ из базы данных по переданному незашифрованному ключу
        // Сначала нужно получить все хешированные ключи, а затем проверить каждый с помощью password_verify
        // Это неэффективно, если у вас много ключей. Лучше хранить уникальный идентификатор (например, токен) и хешировать его.
        // Но для простоты и в соответствии с предыдущей структурой, мы можем предположить, что $apiKey - это "plain text" ключ, который нужно проверить.

        // Однако, если мы хешируем plain text ключ и сравниваем с хешированным из БД,
        // то это не сработает, потому что password_hash генерирует разные строки каждый раз из-за соли.
        // Правильный путь: plain text API-ключ -> поиск в БД по plain text (НЕ РЕКОМЕНДУЕТСЯ) или
        // уникальный токен -> хешированный токен в БД -> сравнение plain token с хешем.

        // ПОЭТОМУ: В БД должен храниться ХЕШ оригинального ключа (используя password_hash).
        // При проверке: получаем все активные хеши из БД, и для каждого применяем password_verify(переданный_ключ, хеш_из_бд).

        $query = "SELECT api_key FROM api_keys WHERE is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_COLUMN); // Получаем массив всех активных хешированных ключей

        foreach ($results as $hashedApiKeyFromDB) {
            if (password_verify($apiKey, $hashedApiKeyFromDB)) {
                return true; // Ключ найден и верен
            }
        }

        return false; // Ни один из активных ключей не подошёл
    }
}
?>