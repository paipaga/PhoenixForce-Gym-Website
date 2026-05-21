<?php

class Equipment {
    public int $id;
    public int $zone_id;
    public string $name;
    public string $description;
    public int $quantity;

    public function __construct(int $id, int $zoneId, string $name, string $description, int $quantity) {
        $this->id = $id;
        $this->zone_id = $zoneId;
        $this->name = $name;
        $this->description = $description;
        $this->quantity = $quantity;
    }

    private static function fromRow(array $row): self {
        return new self(
            (int) $row['id'],
            (int) $row['zone_id'],
            $row['name'],
            $row['description'] ?? '',
            (int) $row['quantity']
        );
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT * FROM equipment ORDER BY name');
        $stmt->execute();
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = self::fromRow($row);
        }
        return $items;
    }

    static function getByZone(PDO $db, int $zoneId): array {
        $stmt = $db->prepare('SELECT * FROM equipment WHERE zone_id = ? ORDER BY name');
        $stmt->execute([$zoneId]);
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = self::fromRow($row);
        }
        return $items;
    }

    static function getById(PDO $db, int $id): ?self {
        $stmt = $db->prepare('SELECT * FROM equipment WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return self::fromRow($row);
    }

    static function add(PDO $db, array $data): int {
        $stmt = $db->prepare('INSERT INTO equipment (zone_id, name, description, quantity) VALUES (?, ?, ?, ?)');
        $stmt->execute([(int) $data['zone_id'], $data['name'], $data['description'] ?? '', (int) ($data['quantity'] ?? 1)]);
        return (int) $db->lastInsertId();
    }

    static function update(PDO $db, int $id, array $data): void {
        $stmt = $db->prepare('UPDATE equipment SET zone_id = ?, name = ?, description = ?, quantity = ? WHERE id = ?');
        $stmt->execute([(int) $data['zone_id'], $data['name'], $data['description'] ?? '', (int) $data['quantity'], $id]);
    }

    static function delete(PDO $db, int $id): void {
        $db->prepare('DELETE FROM equipment WHERE id = ?')->execute([$id]);
    }
}
?>
