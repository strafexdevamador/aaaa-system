<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\ClanMember;

class MemberOptionsForm implements Form {
    private Player $player;
    private $clan;
    private ClanMember $member;

    public function __construct(Player $player, $clan, ClanMember $member) {
        $this->player = $player;
        $this->clan = $clan;
        $this->member = $member;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            // Voltar para o social se fechar
            $player->sendForm(new ClanSocialSimpleForm($player));
            return;
        }

        $selected = (int) $data;
        $dataManager = ClanSystem::getInstance()->getDataManager();

        switch ($selected) {
            case 0:
                $player->sendMessage("§aFunção em desenvolvimento: mensagem privada");
                break;
            case 1:
                $player->sendMessage("§e{$this->member->getPlayerName()} - Kills: {$this->member->getKills()}, Cargo: {$this->member->getRank()}");
                break;
            case 2:
                // Expulsar (se tiver permissão)
                $currentRank = $dataManager->getMemberRank($player->getName());
                if ($currentRank === 'Lider' || $currentRank === 'Sublider') {
                    $dataManager->removeMember($this->member->getPlayerName());
                    $player->sendMessage("§aJogador expulso.");
                }
                break;
            case 3:
                // Promover (apenas líder)
                $currentRank = $dataManager->getMemberRank($player->getName());
                if ($currentRank === 'Lider' && $this->member->getRank() === 'Sublider') {
                    $dataManager->updateMemberRank($this->member->getPlayerName(), 'Lider');
                    $dataManager->updateMemberRank($this->clan->getLeader(), 'Sublider');
                    // Atualizar líder no banco
                    $dataManager->updateLeader($this->clan->getId(), $this->member->getPlayerName());
                    $player->sendMessage("§a{$this->member->getPlayerName()} agora é Líder.");
                }
                break;
        }

        // Voltar para o social
        $player->sendForm(new ClanSocialSimpleForm($player));
    }

    public function jsonSerialize(): array {
        $buttons = [];
        $buttons[] = ['text' => "§aEnviar mensagem privada"];
        $buttons[] = ['text' => "§eVer informações"];
        
        $currentRank = ClanSystem::getInstance()->getDataManager()->getMemberRank($this->player->getName());
        if (($currentRank === 'Lider' || $currentRank === 'Sublider') && $this->member->getPlayerName() !== $this->player->getName()) {
            $buttons[] = ['text' => "§cExpulsar do clã"];
            if ($currentRank === 'Lider' && $this->member->getRank() !== 'Lider') {
                $buttons[] = ['text' => "§6Promover para Líder"];
            }
        }

        return [
            'type' => 'form',
            'title' => "§6{$this->member->getPlayerName()}",
            'content' => "Cargo: {$this->member->getRank()}\nKills: {$this->member->getKills()}",
            'buttons' => $buttons
        ];
    }
}