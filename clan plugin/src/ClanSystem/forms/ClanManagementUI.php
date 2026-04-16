<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\Clan;

class ClanManagementUI implements Form {
    private Player $player;
    private Clan $clan;

    public function __construct(Player $player, Clan $clan) {
        $this->player = $player;
        $this->clan = $clan;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            $player->sendForm(new ClanMainUI($player));
            return;
        }

        $dataManager = ClanSystem::getInstance()->getDataManager();

        switch ($data) {
            case 0:
                $player->sendMessage("§eUse: /clan convidar <jogador>");
                break;
            case 1:
                $this->showMemberList($player, 'expulsar');
                break;
            case 2:
                $this->showMemberList($player, 'promover');
                break;
            case 3:
                $player->sendMessage("§eEm breve: editar tag/descrição");
                break;
            case 4:
                $player->sendForm(new ClanMainUI($player));
                break;
        }
    }

    private function showMemberList(Player $player, string $action): void {
        $members = $this->clan->getMembers();
        $options = [];
        foreach ($members as $member) {
            if ($member->getPlayerName() !== $player->getName()) {
                $options[] = $member->getPlayerName() . " §7(" . $member->getRank() . ")";
            }
        }

        if (empty($options)) {
            $player->sendMessage("§cNão há outros membros no clã.");
            $player->sendForm(new ClanManagementUI($player, $this->clan));
            return;
        }

        $player->sendForm(new MemberSelectForm($player, $this->clan, $action, $options));
    }

    public function jsonSerialize(): array {
        $rank = ClanSystem::getInstance()->getDataManager()->getMemberRank($this->player->getName());
        $isLeader = $rank === 'Lider';

        return [
            'type' => 'form',
            'title' => '§l§c⚙️ Gerenciar Clã',
            'content' => "§7Você é: " . ($isLeader ? "§cLíder" : "§eSublider"),
            'buttons' => [
                ['text' => '§a📨 Convidar jogador'],
                ['text' => '§c👢 Expulsar membro'],
                ['text' => ($isLeader ? '§6⬆️ Promover' : '§7⬆️ Promover (só líder)')],
                ['text' => '§e✏️ Editar tag/descrição'],
                ['text' => '§c◀ Voltar']
            ]
        ];
    }
}