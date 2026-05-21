<?php

class Gym_zone {
    public int $id;
    public string $zone_name;
    public string $description;

    private ?array $equipment = null;

    public function __construct(int $id, string $zone, string $description) {
        $this->id = $id;
        $this->zone_name = $zone;
        $this->description = $description;
    }

    public function getEquipment(PDO $db): array {
        if ($this->equipment === null) {
            $this->equipment = Equipment::getByZone($db, $this->id);
        }
        return $this->equipment;
    }

    private static function fromRow(array $row): self {
        return new self(
            (int) $row['id'],
            $row['name'],
            $row['description'] ?? ''
        );
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT * FROM gym_zones ORDER BY name');
        $stmt->execute();
        $zones = [];
        while ($row = $stmt->fetch()) {
            $zones[] = self::fromRow($row);
        }
        return $zones;
    }

    static function getById(PDO $db, int $id): ?self {
        $stmt = $db->prepare('SELECT * FROM gym_zones WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return self::fromRow($row);
    }

    static function add(PDO $db, array $data): int {
        $stmt = $db->prepare('INSERT INTO gym_zones (name, description) VALUES (?, ?)');
        $stmt->execute([$data['name'], $data['description'] ?? '']);
        return (int) $db->lastInsertId();
    }

    static function update(PDO $db, int $id, array $data): void {
        $stmt = $db->prepare('UPDATE gym_zones SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$data['name'], $data['description'] ?? '', $id]);
    }

    static function delete(PDO $db, int $id): void {
        $db->prepare('DELETE FROM gym_zones WHERE id = ?')->execute([$id]);
    }
}
?>
