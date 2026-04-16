<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class ClanCreateForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $name = trim($data[0] ?? '');
        $tag = trim($data[1] ?? '');

        if (empty($name) || empty($tag)) {
            $player->sendMessage("§cPreencha todos os campos.");
            return;
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            $player->sendMessage("§cO nome do clã deve conter apenas letras, números e underscore.");
            return;
        }

        $dataManager = ClanSystem::getInstance()->getDataManager();

        if ($dataManager->clanExists($name)) {
            $player->sendMessage("§cJá existe um clã com esse nome.");
            return;
        }

        if ($dataManager->getClanByPlayer($player->getName()) !== null) {
            $player->sendMessage("§cVocê já está em um clã.");
            return;
        }

        $success = $dataManager->createClan($name, $tag, $player);
        if ($success) {
            $player->sendMessage("§aClã criado com sucesso!\n§eNome: $name\n§eTag: $tag");
        } else {
            $player->sendMessage("§cErro ao criar clã.");
        }
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'custom_form',
            'title' => 'Criar Clã',
            'content' => [
                [
                    'type' => 'input',
                    'text' => 'Nome do clã (sem cores)',
                    'placeholder' => 'Ex: Sagaz'
                ],
                [
                    'type' => 'input',
                    'text' => 'Tag do clã (com cores, ex: §l§4SGZ)',
                    'placeholder' => 'Ex: §l§4SGZ'
                ]
            ]
        ];
    }
}