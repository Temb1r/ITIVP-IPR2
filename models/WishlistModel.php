<?php
class WishlistModel {
    private $conn;
    private $table_name = "wishlists";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($userId = null) {
        $query = "SELECT id, user_id, product_id, added_at FROM " . $this->table_name;
        $params = [];
        if ($userId) {
            $query .= " WHERE user_id = :user_id";
            $params[':user_id'] = $userId;
        }
        $query .= " ORDER BY added_at DESC";

        $stmt = $this->conn->prepare($query);
        if ($userId) {
            $stmt->bindParam(':user_id', $params[':user_id']);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT id, user_id, product_id, added_at FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Создать новую запись
    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " (user_id, product_id, added_at) VALUES (:user_id, :product_id, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':product_id', $data['product_id']);

        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function update($id, $data) {
        $query = "UPDATE " . $this->table_name . " SET user_id = :user_id, product_id = :product_id WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':product_id', $data['product_id']);

        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }
}
?>