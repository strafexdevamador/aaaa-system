<?php

declare(strict_types=1);

namespace ClanSystem\entities;

use ClanSystem\data\ClanDataManager;

class Clan {
    private int $id;
    private string $name;
    private string $tag;
    private int $points;
    private string $leader;
    private int $createdAt;
    private ClanDataManager $dataManager;

    public function __construct(array $data, ClanDataManager $dataManager) {
        $this->id = $data['id'];
        $this->name = $data['name'];
        $this->tag = $data['tag'];
        $this->points = $data['points'];
        $this->leader = $data['leader'];
        $this->createdAt = $data['created_at'];
        $this->dataManager = $dataManager;
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getTag(): string { return $this->tag; }
    public function getPoints(): int { return $this->points; }
    public function getLeader(): string { return $this->leader; }
    public function getCreatedAt(): int { return $this->createdAt; }

    public function getMembers(): array {
        return $this->dataManager->getMembers($this->id);
    }

    public function isLeader(string $playerName): bool {
        return $this->leader === $playerName;
    }
}