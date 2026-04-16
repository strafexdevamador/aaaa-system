<?php

declare(strict_types=1);

namespace ClanSystem\data;

use ClanSystem\entities\Clan;
use ClanSystem\entities\ClanMember;
use ClanSystem\entities\Invite;
use ClanSystem\ClanSystem;
use pocketmine\player\Player;
use SQLite3;

class ClanDataManager {
    private SQLite3 $db;

    public function __construct(string $dbPath) {
        $this->db = new SQLite3($dbPath);
        $this->initTables();
    }

    private function initTables(): void {
        // Tabela de clãs
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS clans (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT UNIQUE NOT NULL,
                tag TEXT NOT NULL,
                description TEXT DEFAULT '',
                points INTEGER DEFAULT 0,
                leader TEXT NOT NULL,
                created_at INTEGER NOT NULL
            )
        ");
        
        // Tabela de membros
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS members (
                player_name TEXT PRIMARY KEY,
                clan_id INTEGER NOT NULL,
                rank TEXT NOT NULL,
                kills INTEGER DEFAULT 0,
                FOREIGN KEY(clan_id) REFERENCES clans(id) ON DELETE CASCADE
            )
        ");
        
        // Tabela de convites
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS invites (
                player_name TEXT NOT NULL,
                clan_id INTEGER NOT NULL,
                PRIMARY KEY(player_name, clan_id),
                FOREIGN KEY(clan_id) REFERENCES clans(id) ON DELETE CASCADE
            )
        ");
        
        // Tabela de mensagens do clã
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS clan_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                clan_id INTEGER NOT NULL,
                sender TEXT NOT NULL,
                message TEXT NOT NULL,
                timestamp INTEGER NOT NULL,
                FOREIGN KEY(clan_id) REFERENCES clans(id) ON DELETE CASCADE
            )
        ");

        // ========== NOVAS TABELAS XC ==========
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS xc_arenas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT UNIQUE NOT NULL
            )
        ");
        
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS xc_spawns (
                arena_id INTEGER NOT NULL,
                type TEXT NOT NULL,
                x REAL NOT NULL,
                y REAL NOT NULL,
                z REAL NOT NULL,
                world TEXT NOT NULL,
                PRIMARY KEY (arena_id, type),
                FOREIGN KEY(arena_id) REFERENCES xc_arenas(id) ON DELETE CASCADE
            )
        ");
    }

    public function close(): void {
        $this->db->close();
    }

    // ==================== MÉTODOS DE CLÃS ====================

    public function createClan(string $name, string $tag, Player $leader): bool {
        $stmt = $this->db->prepare("INSERT INTO clans (name, tag, leader, created_at) VALUES (:name, :tag, :leader, :time)");
        $stmt->bindValue(":name", $name);
        $stmt->bindValue(":tag", $tag);
        $stmt->bindValue(":leader", $leader->getName());
        $stmt->bindValue(":time", time());
        $result = $stmt->execute();
        if (!$result) return false;

        $clanId = $this->db->lastInsertRowID();
        $this->addMember($clanId, $leader->getName(), "Lider");
        return true;
    }

    public function clanExists(string $name): bool {
        $stmt = $this->db->prepare("SELECT id FROM clans WHERE name = :name");
        $stmt->bindValue(":name", $name);
        $result = $stmt->execute();
        return $result->fetchArray() !== false;
    }

    public function getClanByName(string $name): ?Clan {
        $stmt = $this->db->prepare("SELECT * FROM clans WHERE name = :name");
        $stmt->bindValue(":name", $name);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        if (!$data) return null;
        return new Clan($data, $this);
    }

    public function getClanByPlayer(string $playerName): ?Clan {
        $stmt = $this->db->prepare("SELECT clan_id FROM members WHERE player_name = :name");
        $stmt->bindValue(":name", $playerName);
        $result = $stmt->execute();
        $data = $result->fetchArray();
        if (!$data) return null;
        return $this->getClanById($data['clan_id']);
    }

    public function getClanById(int $id): ?Clan {
        $stmt = $this->db->prepare("SELECT * FROM clans WHERE id = :id");
        $stmt->bindValue(":id", $id);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        if (!$data) return null;
        return new Clan($data, $this);
    }

    public function getAllClans(): array {
        $result = $this->db->query("SELECT * FROM clans ORDER BY points DESC");
        $clans = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $clans[] = new Clan($row, $this);
        }
        return $clans;
    }

    public function addClanPoints(int $clanId, int $points): void {
        $this->db->exec("UPDATE clans SET points = points + $points WHERE id = $clanId");
    }

    // ==================== MÉTODOS DE MEMBROS ====================

    public function addMember(int $clanId, string $playerName, string $rank = "Membro"): void {
        $stmt = $this->db->prepare("INSERT INTO members (player_name, clan_id, rank) VALUES (:name, :clan_id, :rank)");
        $stmt->bindValue(":name", $playerName);
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->bindValue(":rank", $rank);
        $stmt->execute();
        
        $this->refreshPlayerNameTag($playerName);
    }

    public function removeMember(string $playerName): void {
        $stmt = $this->db->prepare("DELETE FROM members WHERE player_name = :name");
        $stmt->bindValue(":name", $playerName);
        $stmt->execute();
        
        $this->refreshPlayerNameTag($playerName);
    }

    public function updateMemberRank(string $playerName, string $newRank): void {
        $stmt = $this->db->prepare("UPDATE members SET rank = :rank WHERE player_name = :name");
        $stmt->bindValue(":rank", $newRank);
        $stmt->bindValue(":name", $playerName);
        $stmt->execute();
        
        $this->refreshPlayerNameTag($playerName);
    }

    public function getMembers(int $clanId): array {
        $stmt = $this->db->prepare("SELECT * FROM members WHERE clan_id = :id");
        $stmt->bindValue(":id", $clanId);
        $result = $stmt->execute();
        $members = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $members[] = new ClanMember($row);
        }
        return $members;
    }

    public function getMemberRank(string $playerName): ?string {
        $stmt = $this->db->prepare("SELECT rank FROM members WHERE player_name = :name");
        $stmt->bindValue(":name", $playerName);
        $result = $stmt->execute();
        $data = $result->fetchArray();
        return $data['rank'] ?? null;
    }

    public function addKill(string $playerName, int $clanId): void {
        $this->db->exec("UPDATE members SET kills = kills + 1 WHERE player_name = '$playerName'");
        $this->addClanPoints($clanId, 1);
    }

    // ==================== MÉTODOS DE CONVITES ====================

    public function addInvite(string $playerName, int $clanId): void {
        $stmt = $this->db->prepare("INSERT OR IGNORE INTO invites (player_name, clan_id) VALUES (:name, :clan_id)");
        $stmt->bindValue(":name", $playerName);
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->execute();
    }

    public function removeInvite(string $playerName, int $clanId): void {
        $stmt = $this->db->prepare("DELETE FROM invites WHERE player_name = :name AND clan_id = :clan_id");
        $stmt->bindValue(":name", $playerName);
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->execute();
    }

    public function getInvites(string $playerName): array {
        $stmt = $this->db->prepare("SELECT clan_id FROM invites WHERE player_name = :name");
        $stmt->bindValue(":name", $playerName);
        $result = $stmt->execute();
        $invites = [];
        while ($row = $result->fetchArray()) {
            $clan = $this->getClanById($row['clan_id']);
            if ($clan) $invites[] = new Invite($playerName, $clan);
        }
        return $invites;
    }

    // ==================== MÉTODOS DE RANKINGS ====================

    public function getTopPlayers(int $limit = 10): array {
        $result = $this->db->query("SELECT player_name, kills FROM members ORDER BY kills DESC LIMIT $limit");
        $players = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $players[] = $row;
        }
        return $players;
    }

    public function getTopClans(int $limit = 10): array {
        $result = $this->db->query("SELECT name, tag, points FROM clans ORDER BY points DESC LIMIT $limit");
        $clans = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $clans[] = $row;
        }
        return $clans;
    }

    // ==================== MÉTODOS DE MENSAGENS ====================

    public function addClanMessage(int $clanId, string $sender, string $message): void {
        $stmt = $this->db->prepare("INSERT INTO clan_messages (clan_id, sender, message, timestamp) VALUES (:clan_id, :sender, :message, :time)");
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->bindValue(":sender", $sender);
        $stmt->bindValue(":message", $message);
        $stmt->bindValue(":time", time());
        $stmt->execute();
    }

    public function getClanMessages(int $clanId, int $limit = 50): array {
        $stmt = $this->db->prepare("SELECT sender, message, timestamp FROM clan_messages WHERE clan_id = :clan_id ORDER BY timestamp DESC LIMIT :limit");
        $stmt->bindValue(":clan_id", $clanId);
        $stmt->bindValue(":limit", $limit, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $messages = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $messages[] = $row;
        }
        return array_reverse($messages);
    }

    // ==================== MÉTODOS DE LIDERANÇA ====================

    public function updateLeader(int $clanId, string $newLeader): void {
        $stmt = $this->db->prepare("UPDATE clans SET leader = :leader WHERE id = :id");
        $stmt->bindValue(":leader", $newLeader);
        $stmt->bindValue(":id", $clanId);
        $stmt->execute();
    }

    // ==================== NOVOS MÉTODOS XC ARENAS ====================

    public function createXcArena(string $name): ?int {
        // Verificar se já existe
        $stmt = $this->db->prepare("SELECT id FROM xc_arenas WHERE name = :name");
        $stmt->bindValue(":name", $name);
        $result = $stmt->execute();
        if ($result->fetchArray()) {
            return null; // Já existe
        }
        
        // Inserir nova arena
        $stmt = $this->db->prepare("INSERT INTO xc_arenas (name) VALUES (:name)");
        $stmt->bindValue(":name", $name);
        $stmt->execute();
        return $this->db->lastInsertRowID();
    }

    public function getAllXcArenas(): array {
        $result = $this->db->query("SELECT id, name FROM xc_arenas ORDER BY name");
        $arenas = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $arenas[] = $row;
        }
        return $arenas;
    }

    public function getXcArenaById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT id, name FROM xc_arenas WHERE id = :id");
        $stmt->bindValue(":id", $id);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        return $data ?: null;
    }

    public function getXcArenaByName(string $name): ?array {
        $stmt = $this->db->prepare("SELECT id, name FROM xc_arenas WHERE name = :name");
        $stmt->bindValue(":name", $name);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        return $data ?: null;
    }

    public function deleteXcArena(int $id): void {
        $stmt = $this->db->prepare("DELETE FROM xc_arenas WHERE id = :id");
        $stmt->bindValue(":id", $id);
        $stmt->execute();
    }

    public function setXcSpawn(int $arenaId, string $type, float $x, float $y, float $z, string $world): void {
        $stmt = $this->db->prepare("REPLACE INTO xc_spawns (arena_id, type, x, y, z, world) VALUES (:arena_id, :type, :x, :y, :z, :world)");
        $stmt->bindValue(":arena_id", $arenaId);
        $stmt->bindValue(":type", $type);
        $stmt->bindValue(":x", $x);
        $stmt->bindValue(":y", $y);
        $stmt->bindValue(":z", $z);
        $stmt->bindValue(":world", $world);
        $stmt->execute();
    }

    public function getXcSpawn(int $arenaId, string $type): ?array {
        $stmt = $this->db->prepare("SELECT x, y, z, world FROM xc_spawns WHERE arena_id = :arena_id AND type = :type");
        $stmt->bindValue(":arena_id", $arenaId);
        $stmt->bindValue(":type", $type);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        return $data ?: null;
    }

    public function getXcSpawns(int $arenaId): array {
        $stmt = $this->db->prepare("SELECT type, x, y, z, world FROM xc_spawns WHERE arena_id = :arena_id");
        $stmt->bindValue(":arena_id", $arenaId);
        $result = $stmt->execute();
        $spawns = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $spawns[] = $row;
        }
        return $spawns;
    }

    // ==================== MÉTODOS DE NAMETAG ====================

    private function refreshPlayerNameTag(string $playerName): void {
        $player = ClanSystem::getInstance()->getServer()->getPlayerByPrefix($playerName);
        if ($player !== null) {
            $listener = new \ClanSystem\listeners\ClanTagListener();
            $listener->updatePlayerNameTag($player);
        }
    }

    public function refreshAllNameTags(): void {
        $listener = new \ClanSystem\listeners\ClanTagListener();
        $listener->updateAllNameTags();
    }
}