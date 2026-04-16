<?php

declare(strict_types=1);

namespace ClanSystem\data;

use ClanSystem\ClanSystem;
use SQLite3;

class ClanMessageManager {
    private SQLite3 $db;
    private const MAX_MESSAGES_PER_CLAN = 10;

    public function __construct() {
        $this->db = new SQLite3(ClanSystem::getInstance()->getDataFolder() . "clan_messages.db");
        $this->initTables();
    }

    private function initTables(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS clan_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                clan_id INTEGER NOT NULL,
                sender TEXT NOT NULL,
                message TEXT NOT NULL,
                timestamp INTEGER NOT NULL
            )
        ");
        
        $this->db->exec("CREATE INDEX IF NOT EXISTS idx_clan_id ON clan_messages(clan_id)");
    }

    public function addMessage(int $clanId, string $sender, string $message): void {
        // Inserir nova mensagem
        $stmt = $this->db->prepare("INSERT INTO clan_messages (clan_id, sender, message, timestamp) VALUES (:clan_id, :sender, :message, :time)");
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->bindValue(":sender", $sender);
        $stmt->bindValue(":message", $message);
        $stmt->bindValue(":time", time());
        $stmt->execute();

        // Manter apenas as 10 mais recentes
        $this->cleanOldMessages($clanId);
    }

    private function cleanOldMessages(int $clanId): void {
        $this->db->exec("
            DELETE FROM clan_messages 
            WHERE clan_id = $clanId 
            AND id NOT IN (
                SELECT id FROM clan_messages 
                WHERE clan_id = $clanId 
                ORDER BY timestamp DESC 
                LIMIT 10
            )
        ");
    }

    public function getMessages(int $clanId, int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT sender, message, timestamp 
            FROM clan_messages 
            WHERE clan_id = :clan_id 
            ORDER BY timestamp DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->bindValue(":limit", min($limit, self::MAX_MESSAGES_PER_CLAN), SQLITE3_INTEGER);
        $result = $stmt->execute();
        
        $messages = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $messages[] = $row;
        }
        
        return array_reverse($messages);
    }

    public function close(): void {
        $this->db->close();
    }
}