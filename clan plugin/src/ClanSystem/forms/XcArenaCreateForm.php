<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class XcArenaCreateForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            $player->sendForm(new XcArenaManageForm($player));
            return;
        }

        $name = trim($data[0] ?? '');
        if (empty($name)) {
            $player->sendMessage("§cNome inválido.");
            $player->sendForm(new XcArenaCreateForm($player));
            return;
        }

        $id = ClanSystem::getInstance()->getDataManager()->createXcArena($name);
        if ($id !== null) {
            $player->sendMessage("§aArena '$name' criada! Use /xc setspawn para configurar os spawns.");
        } else {
            $player->sendMessage("§cJá existe uma arena com esse nome.");
        }
        $player->sendForm(new XcArenaManageForm($player));
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'custom_form',
            'title' => '§l§6Criar Arena',
            'content' => [
                [
                    'type' => 'input',
                    'text' => 'Nome da arena',
                    'placeholder' => 'Ex: ArenaPrincipal'
                ]
            ]
        ];
    }
}