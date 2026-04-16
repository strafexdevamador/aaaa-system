<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class XcAdminForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $manager = ClanSystem::getInstance()->getXcManager();

        if ($data === 0) {
            if ($manager->isMatchActive()) {
                $player->sendMessage("§cJá existe uma partida ativa. Finalize-a primeiro.");
                return;
            }
            $player->sendForm(new XcCreateForm($player));
        } elseif ($data === 1) {
            if (!$manager->isMatchActive()) {
                $player->sendMessage("§cNão há partida criada.");
                return;
            }
            if ($manager->startMatch()) {
                $player->sendMessage("§aPartida iniciada!");
            } else {
                $player->sendMessage("§cNão foi possível iniciar a partida.");
            }
        } elseif ($data === 2) {
            if (!$manager->isMatchActive()) {
                $player->sendMessage("§cNão há partida ativa.");
                return;
            }
            $manager->reset();
            $player->sendMessage("§cPartida cancelada.");
        }
    }

    public function jsonSerialize(): array {
        $manager = ClanSystem::getInstance()->getXcManager();
        $matchActive = $manager->isMatchActive();

        $content = $matchActive
            ? "§ePartida ativa! Use as opções abaixo."
            : "§7Nenhuma partida ativa. Crie uma nova.";

        return [
            'type' => 'form',
            'title' => '§l§6Admin X1 Clans',
            'content' => $content,
            'buttons' => [
                ['text' => '§aCriar nova partida'],
                ['text' => '§eIniciar partida'],
                ['text' => '§cCancelar partida']
            ]
        ];
    }
}