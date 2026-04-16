<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;

class XcArenaManageForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        switch ($data) {
            case 0:
                $player->sendForm(new XcArenaCreateForm($player));
                break;
            case 1:
                $player->sendForm(new XcArenaListForm($player));
                break;
            case 2:
                // Voltar
                break;
        }
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'form',
            'title' => '§l§6Gerenciar Arenas XC',
            'content' => 'Escolha uma opção:',
            'buttons' => [
                ['text' => '§aCriar nova arena'],
                ['text' => '§eListar/Editar arenas'],
                ['text' => '§cVoltar']
            ]
        ];
    }
}