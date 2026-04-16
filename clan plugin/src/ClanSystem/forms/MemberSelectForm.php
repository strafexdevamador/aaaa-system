<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\Clan;

class MemberSelectForm implements Form {
    private Player $player;
    private Clan $clan;
    private string $action;
    private array $options;

    public function __construct(Player $player, Clan $clan, string $action, array $options) {
        $this->player = $player;
        $this->clan = $clan;
        $this->action = $action;
        $this->options = $options;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            $player->sendForm(new ClanManagementUI($player, $this->clan));
            return;
        }

        $selectedName = explode(" ", $this->options[$data])[0];

        $dataManager = ClanSystem::getInstance()->getDataManager();

        if ($this->action === 'expulsar') {
            if ($selectedName === $this->clan->getLeader()) {
                $player->sendMessage("§cNão é possível expulsar o líder.");
            } else {
                $dataManager->removeMember($selectedName);
                $player->sendMessage("§aJogador expulso.");
            }
        } elseif ($this->action === 'promover') {
            $myRank = $dataManager->getMemberRank($player->getName());
            $targetRank = $dataManager->getMemberRank($selectedName);

            if ($myRank === 'Lider' && $targetRank === 'Sublider') {
                $dataManager->updateMemberRank($selectedName, 'Lider');
                $dataManager->updateMemberRank($this->clan->getLeader(), 'Sublider');
                $dataManager->updateLeader($this->clan->getId(), $selectedName);
                $player->sendMessage("§a{$selectedName} agora é Líder.");
            } elseif ($myRank === 'Lider' && $targetRank === 'Membro') {
                $dataManager->updateMemberRank($selectedName, 'Sublider');
                $player->sendMessage("§a{$selectedName} agora é Sublider.");
            } else {
                $player->sendMessage("§cNão é possível promover.");
            }
        }

        $player->sendForm(new ClanManagementUI($player, $this->clan));
    }

    public function jsonSerialize(): array {
        $buttons = [];
        foreach ($this->options as $opt) {
            $buttons[] = ['text' => $opt];
        }
        return [
            'type' => 'form',
            'title' => '§l§6Selecionar Membro',
            'content' => "Escolha um membro para " . ($this->action === 'expulsar' ? 'expulsar' : 'promover') . ":",
            'buttons' => $buttons
        ];
    }
}