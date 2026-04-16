<?php

declare(strict_types=1);

namespace ClanSystem\entities;

class Invite {
    private string $playerName;
    private Clan $clan;

    public function __construct(string $playerName, Clan $clan) {
        $this->playerName = $playerName;
        $this->clan = $clan;
    }

    public function getPlayerName(): string { return $this->playerName; }
    public function getClan(): Clan { return $this->clan; }
}