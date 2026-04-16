<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class ClanMainUI implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clan = $dataManager->getClanByPlayer($player->getName());

        if (!$clan) {
            $player->sendMessage("§cVocê não está em um clã.");
            return;
        }

        switch ($data) {
            case 0:
                $player->sendForm(new ClanMessagesUI($player, $clan));
                break;
            case 1:
                $player->sendForm(new ClanRankingUI($player, $clan));
                break;
            case 2:
                $player->sendForm(new ClanMembersUI($player, $clan));
                break;
            case 3:
                $rank = $dataManager->getMemberRank($player->getName());
                if ($rank === 'Lider' || $rank === 'Sublider') {
                    $player->sendForm(new ClanManagementUI($player, $clan));
                } else {
                    $player->sendMessage("§cApenas líderes e sublíderes podem gerenciar o clã.");
                }
                break;
        }
    }

    public function jsonSerialize(): array {
        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clan = $dataManager->getClanByPlayer($this->player->getName());

        if (!$clan) {
            return [
                'type' => 'form',
                'title' => '§l§6Central do Clã',
                'content' => "§cVocê não está em um clã!\nUse /clan criar ou /clan lista",
                'buttons' => [
                    ['text' => '§7Fechar']
                ]
            ];
        }

        $rank = $dataManager->getMemberRank($this->player->getName());
        $canManage = ($rank === 'Lider' || $rank === 'Sublider');

        return [
            'type' => 'form',
            'title' => '§l§6' . $clan->getTag() . ' §r§7- Central do Clã',
            'content' => "§eBem-vindo à central do clã!\nEscolha uma opção abaixo:",
            'buttons' => [
                ['text' => "§a💬 Mensagens\n§7Histórico do clã"],
                ['text' => "§6🏆 Ranking\n§7Pontos e kills"],
                ['text' => "§e👥 Membros Online\n§7Lista de jogadores"],
                ['text' => ($canManage ? "§c⚙️ Gerenciar\n§7Líder/Sublider" : "§7⚙️ Gerenciar\n§cSem permissão")]
            ]
        ];
    }
}