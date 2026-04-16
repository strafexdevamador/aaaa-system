<?php

declare(strict_types=1);

namespace ClanSystem;

use pocketmine\world\Position;
use pocketmine\Server;
use SQLite3;
use ClanSystem\ClanSystem;

class XcArenaManager {
    private SQLite3 $db;

    public function __construct() {
        $this->db = new SQLite3(ClanSystem::getInstance()->getDataFolder() . "xc_arenas.db");
        $this->initTables();
    }

    private function initTables(): void {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS arenas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT UNIQUE NOT NULL
            )
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS spawns (
                arena_id INTEGER NOT NULL,
                type TEXT NOT NULL,
                x REAL NOT NULL,
                y REAL NOT NULL,
                z REAL NOT NULL,
                world TEXT NOT NULL,
                PRIMARY KEY (arena_id, type),
                FOREIGN KEY(arena_id) REFERENCES arenas(id) ON DELETE CASCADE
            )
        ");
    }

    public function createArena(string $name): bool {
        $stmt = $this->db->prepare("INSERT INTO arenas (name) VALUES (:name)");
        $stmt->bindValue(":name", $name);
        return $stmt->execute() !== false;
    }

    public function getArena(int $id): ?XcArena {
        $stmt = $this->db->prepare("SELECT * FROM arenas WHERE id = :id");
        $stmt->bindValue(":id", $id);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        if (!$data) return null;
        return new XcArena($data['id'], $data['name'], $this);
    }

    public function getArenaByName(string $name): ?XcArena {
        $stmt = $this->db->prepare("SELECT * FROM arenas WHERE name = :name");
        $stmt->bindValue(":name", $name);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        if (!$data) return null;
        return new XcArena($data['id'], $data['name'], $this);
    }

    public function getAllArenas(): array {
        $result = $this->db->query("SELECT id, name FROM arenas ORDER BY name");
        $arenas = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $arenas[] = new XcArena($row['id'], $row['name'], $this);
        }
        return $arenas;
    }

    public function deleteArena(int $id): void {
        $stmt = $this->db->prepare("DELETE FROM arenas WHERE id = :id");
        $stmt->bindValue(":id", $id);
        $stmt->execute();
    }

    public function setSpawn(int $arenaId, string $type, Position $pos): void {
        $stmt = $this->db->prepare("REPLACE INTO spawns (arena_id, type, x, y, z, world) VALUES (:arena_id, :type, :x, :y, :z, :world)");
        $stmt->bindValue(":arena_id", $arenaId);
        $stmt->bindValue(":type", $type);
        $stmt->bindValue(":x", $pos->x);
        $stmt->bindValue(":y", $pos->y);
        $stmt->bindValue(":z", $pos->z);
        $stmt->bindValue(":world", $pos->getWorld()->getFolderName());
        $stmt->execute();
    }

    public function getSpawn(int $arenaId, string $type): ?Position {
        $stmt = $this->db->prepare("SELECT x, y, z, world FROM spawns WHERE arena_id = :arena_id AND type = :type");
        $stmt->bindValue(":arena_id", $arenaId);
        $stmt->bindValue(":type", $type);
        $result = $stmt->execute();
        $data = $result->fetchArray(SQLITE3_ASSOC);
        if (!$data) return null;
        $world = Server::getInstance()->getWorldManager()->getWorldByName($data['world']);
        if (!$world) return null;
        return new Position($data['x'], $data['y'], $data['z'], $world);
    }

    public function getSpawns(int $arenaId): array {
        $stmt = $this->db->prepare("SELECT type, x, y, z, world FROM spawns WHERE arena_id = :arena_id");
        $stmt->bindValue(":arena_id", $arenaId);
        $result = $stmt->execute();
        $spawns = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $world = Server::getInstance()->getWorldManager()->getWorldByName($row['world']);
            if ($world) {
                $spawns[$row['type']] = new Position($row['x'], $row['y'], $row['z'], $world);
            }
        }
        return $spawns;
    }
}