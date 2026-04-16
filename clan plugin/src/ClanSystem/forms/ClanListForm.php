<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class ClanListForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clans = $dataManager->getAllClans();

        if (!isset($clans[$data])) {
            return;
        }

        $selectedClan = $clans[$data];

        // Verificar se o jogador já está em um clã
        $playerClan = $dataManager->getClanByPlayer($player->getName());
        if ($playerClan !== null) {
            $player->sendMessage("§cVocê já está em um clã! Use /clan sair primeiro.");
            return;
        }

        $leaderName = $selectedClan->getLeader();
        $leader = $player->getServer()->getPlayerByPrefix($leaderName);

        if ($leader !== null) {
            $leader->sendMessage("§e{$player->getName()} quer entrar no seu clã! Use /clan convidar {$player->getName()} para aceitar.");
            $player->sendMessage("§aPedido enviado ao líder do clã.");
        } else {
            $player->sendMessage("§cO líder do clã está offline. Tente mais tarde.");
        }
    }

    public function jsonSerialize(): array {
        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clans = $dataManager->getAllClans();
        $playerClan = $dataManager->getClanByPlayer($this->player->getName());

        $content = $playerClan !== null
            ? "§cVocê já está no clã " . $playerClan->getTag() . "§c!\n§7Use /clan sair para pedir entrada em outro.\n\n"
            : "§7Clique em um clã para pedir entrada:\n\n";

        $buttons = [];
        foreach ($clans as $clan) {
            $memberCount = count($clan->getMembers());
            $buttons[] = [
                'text' => $clan->getTag() . " §7" . $clan->getName() . "\n§eMembros: " . $memberCount . " §6- Pontos: " . $clan->getPoints()
            ];
        }

        if (empty($buttons)) {
            $content = "§cNenhum clã encontrado.";
            $buttons[] = ['text' => '§7Fechar'];
        }

        return [
            'type' => 'form',
            'title' => '§l§6Lista de Clãs',
            'content' => $content,
            'buttons' => $buttons
        ];
    }
}