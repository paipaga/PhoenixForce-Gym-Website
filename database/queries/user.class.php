<?php

require_once(__DIR__ . '/../../php/utils/uuid.php');

class User {
    public string $id;
    public string $username;
    public string $name;
    public string $birthday;
    public string $email;
    public string $phone;
    public string $password;
    public bool $isAdmin;
    public bool $isDeleted;

    public function __construct(
        string $id, string $username, string $name, string $birthday,
        string $email, string $phone, string $password, bool $isAdmin
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->name = $name;
        $this->birthday = $birthday;
        $this->email = $email;
        $this->phone = $phone;
        $this->password = $password;
        $this->isAdmin = $isAdmin;
        $this->isDeleted = 0;
    }

    private static function fromRow(array $row): self {
        $user = new self($row['id'], $row['username'], $row['name'], $row['birthday'], $row['email'], $row['phone'], $row['password'], (bool) $row['is_admin']);
        $user->isDeleted = (bool) $row['deleted'];
        return $user;
    }

    static function add(PDO $db, array $data): self {
        $id = generateUUID();
        $data['id'] = $id;
        $data['is_admin'] = false;

        $stmt = $db->prepare('INSERT INTO users (id, username, name, birthday, email, phone, password)
                              VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$id, $data['username'], $data['name'], $data['birthday'],
                        $data['email'], $data['phone'], password_hash($data['password'], PASSWORD_DEFAULT)]);
        
        return self::fromRow($data);
    
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT * FROM users WHERE deleted = 0 ORDER BY name');
        $stmt->execute();

        $users = [];
        while ($row = $stmt->fetch()) {
            $users[] = self::fromRow($row);
        }
        return $users;
    }

    static function getDeleted(PDO $db): array {
        $stmt = $db->prepare('SELECT * FROM users WHERE deleted = 1 ORDER BY name');
        $stmt->execute();

        $users = [];
        while ($row = $stmt->fetch()) {
            $users[] = self::fromRow($row);
        }
        return $users;
    }

    static function getById(PDO $db, string $id): ?self {
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ? AND deleted = 0');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function getByIdAny(PDO $db, string $id): ?self {
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function getByLogin(PDO $db, string $username): ?self {
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ? AND deleted = 0');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function update(PDO $db, string $id, array $data): void {
        $stmt = $db->prepare('UPDATE users SET username = ?, name = ?, email = ?, phone = ?, birthday = ? WHERE id = ?');
        $stmt->execute([$data['username'], $data['name'], $data['email'], $data['phone'], $data['birthday'], $id]);
    }

    static function delete(PDO $db, string $id): void {
        $today = date('Y-m-d');
        $now   = date('H:i');
        $db->prepare(
            'DELETE FROM enrollments
                WHERE user_id = ?
                AND instance_id IN (
                    SELECT id FROM class_instances
                        WHERE instance_date > ? 
                        OR (instance_date = ? AND start_time > ?))'
            )->execute([$id, $today, $today, $now]);
            
        $db->prepare('UPDATE users SET deleted = 1 WHERE id = ?')->execute([$id]);
    }

    static function recover(PDO $db, string $id): void {
        $db->prepare('UPDATE users SET deleted = 0 WHERE id = ?')->execute([$id]);
    }

    static function setAdmin(PDO $db, string $id, bool $isAdmin): void {
        $db->prepare('UPDATE users SET is_admin = ? WHERE id = ?')->execute([$isAdmin ? 1 : 0, $id]);
    }

    static function updatePassword(PDO $db, string $id, string $password): void {
        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function isAdmin() {
        return $this->isAdmin == 1;
    }

    public function isDeleted() {
        return $this->isDeleted == 1;
    }
}
?>