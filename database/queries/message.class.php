<?php

class Message {
    public int $id;
    public string $sender_id;
    public string $receiver_id;
    public string $content;
    public string $created_at;

    public function __construct(int $id, string $sender_id, string $receiver_id, string $content, string $created_at) {
        $this->id = $id;
        $this->sender_id = $sender_id;
        $this->receiver_id = $receiver_id;
        $this->content = $content;
        $this->created_at = $created_at;
    }

    private static function fromRow(array $row): self {
        return new self(
            (int) $row['id'],
            $row['sender_id'],
            $row['receiver_id'],
            $row['content'],
            $row['created_at']
        );
    }

    static function getThread(PDO $db, string $userA, string $userB): array {
        $stmt = $db->prepare(
            'SELECT * FROM messages
             WHERE (sender_id = ? AND receiver_id = ?)
                OR (sender_id = ? AND receiver_id = ?)
             ORDER BY created_at ASC'
        );
        $stmt->execute([$userA, $userB, $userB, $userA]);
        $messages = [];
        while ($row = $stmt->fetch()) {
            $messages[] = self::fromRow($row);
        }
        return $messages;
    }

    static function getConversations(PDO $db, string $trainerId): array {
        $stmt = $db->prepare(
            'SELECT DISTINCT CASE
                WHEN sender_id = ? THEN receiver_id
                ELSE sender_id
             END AS member_id
             FROM messages
             WHERE sender_id = ? OR receiver_id = ?'
        );
        $stmt->execute([$trainerId, $trainerId, $trainerId]);
        $ids = [];
        while ($row = $stmt->fetch()) {
            $ids[] = $row['member_id'];
        }
        return $ids;
    }

    static function send(PDO $db, string $sender_id, string $receiver_id, string $content): void {
        $stmt = $db->prepare(
            'INSERT INTO messages (sender_id, receiver_id, content, created_at)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$sender_id, $receiver_id, $content, date('Y-m-d H:i:s')]);
    }
}
?>
