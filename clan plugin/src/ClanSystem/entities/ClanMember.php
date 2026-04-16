<?php

declare(strict_types=1);

namespace ClanSystem\entities;

class ClanMember {
    private string $playerName;
    private int $clanId;
    private string $rank;
    private int $kills;

    public function __construct(array $data) {
        $this->playerName = $data['player_name'];
        $this->clanId = $data['clan_id'];
        $this->rank = $data['rank'];
        $this->kills = $data['kills'] ?? 0;
    }

    public function getPlayerName(): string { return $this->playerName; }
    public function getClanId(): int { return $this->clanId; }
    public function getRank(): string { return $this->rank; }
    public function getKills(): int { return $this->kills; }
}