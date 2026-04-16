<?php

declare(strict_types=1);

namespace ClanSystem;

use pocketmine\world\Position;
use ClanSystem\data\ClanDataManager;

class XcArena {
    private int $id;
    private string $name;
    private ClanDataManager $dataManager;

    public function __construct(int $id, string $name, ClanDataManager $dataManager) {
        $this->id = $id;
        $this->name = $name;
        $this->dataManager = $dataManager;
    }

    public function getId(): int {
        return $this->id;
    }

    public function getName(): string {
        return $this->name;
    }

    public function getSpawn(string $type, callable $callback): void {
        $this->dataManager->getXcSpawn($this->id, $type, function(?array $spawnData) use ($callback) {
            if (!$spawnData) {
                $callback(null);
                return;
            }
            $world = ClanSystem::getInstance()->getServer()->getWorldManager()->getWorldByName($spawnData['world']);
            if (!$world) {
                $callback(null);
                return;
            }
            $callback(new Position($spawnData['x'], $spawnData['y'], $spawnData['z'], $world));
        });
    }

    public function getTeamSpawns(int $team, callable $callback): void {
        $this->dataManager->getXcSpawns($this->id, function(array $spawns) use ($team, $callback) {
            $prefix = $team === 1 ? 'team1_' : 'team2_';
            $result = [];
            foreach ($spawns as $spawn) {
                if (str_starts_with($spawn['type'], $prefix)) {
                    $world = ClanSystem::getInstance()->getServer()->getWorldManager()->getWorldByName($spawn['world']);
                    if ($world) {
                        $result[] = new Position($spawn['x'], $spawn['y'], $spawn['z'], $world);
                    }
                }
            }
            $callback($result);
        });
    }

    public function getSpawnSpec(callable $callback): void {
        $this->getSpawn('spec', $callback);
    }

    public function isReady(callable $callback): void {
        $this->getTeamSpawns(1, function(array $team1) use ($callback) {
            $this->getTeamSpawns(2, function(array $team2) use ($callback, $team1) {
                $this->getSpawnSpec(function(?Position $spec) use ($callback, $team1, $team2) {
                    $callback(!empty($team1) && !empty($team2) && $spec !== null);
                });
            });
        });
    }
}