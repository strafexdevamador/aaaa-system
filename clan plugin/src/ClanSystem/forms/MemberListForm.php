<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class MemberListForm implements Form {
    private Player $player;
    private string $action; // 'expulsar', 'promover'

    public function __construct(Player $player, string $action) {
        $this->player = $player;
        $this->action = $action;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clan = $dataManager->getClanByPlayer($player->getName());
        if (!$clan) return;

        $members = $clan->getMembers();
        if (!isset($members[$data])) return;

        $target = $members[$data];

        if ($target->getPlayerName() === $player->getName()) {
            $player->sendMessage("§cVocê não pode fazer isso em si mesmo.");
            return;
        }

        $memberRank = $dataManager->getMemberRank($player->getName());
        if (!$memberRank->hasPermission($this->action)) {
            $player->sendMessage("§cSem permissão.");
            return;
        }

        if ($this->action === 'expulsar') {
            $dataManager->removeMember($target->getPlayerName());
            $player->sendMessage("§aJogador expulso do clã.");
        } elseif ($this->action === 'promover') {
            // Lógica similar ao comando, pode redirecionar ou implementar aqui
        }
    }

    public function jsonSerialize(): array {
        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clan = $dataManager->getClanByPlayer($this->player->getName());
        if (!$clan) {
            return ['type' => 'form', 'title' => 'Erro', 'content' => 'Você não está em um clã.', 'buttons' => []];
        }
        $members = $clan->getMembers();
        $buttons = [];
        foreach ($members as $member) {
            $buttons[] = ['text' => $member->getPlayerName() . " §7(" . $member->getRank() . ")"];
        }
        return [
            'type' => 'form',
            'title' => ucfirst($this->action) . ' membro',
            'content' => 'Selecione um membro:',
            'buttons' => $buttons
        ];
    }
}