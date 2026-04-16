<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;

class XcArenaSpawnForm implements Form {
    private Player $player;
    private int $arenaId;
    private string $arenaName;

    public function __construct(Player $player, int $arenaId, string $arenaName) {
        $this->player = $player;
        $this->arenaId = $arenaId;
        $this->arenaName = $arenaName;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            $player->sendForm(new XcArenaListForm($player));
            return;
        }

        $player->sendMessage("§eUse o comando: /xc setspawn {$this->arenaName} <tipo> [posição]");
        $player->sendMessage("§7Tipos: team1 (1-4), team2 (5-8), spec, queue");
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'form',
            'title' => '§l§6Configurar Arena: ' . $this->arenaName,
            'content' => "Para configurar os spawns, use o comando:\n§e/xc setspawn {$this->arenaName} <tipo> [posição]\n\n§7Tipos disponíveis:\n• team1 1-4 (time 1)\n• team2 5-8 (time 2)\n• spec (espectadores)\n• queue (fila)\n\n§aVocê está na posição atual. Use o comando para definir.",
            'buttons' => [
                ['text' => '§c◀ Voltar']
            ]
        ];
    }
}