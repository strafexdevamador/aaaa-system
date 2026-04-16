<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class XcMainForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $manager = ClanSystem::getInstance()->getXcManager();

        if (!$manager->isMatchActive()) {
            $player->sendMessage("§cNão há partida ativa no momento. Peça a um admin para organizar uma.");
            return;
        }

        if ($data === 0) {
            $manager->joinMatch($player);
        } elseif ($data === 1) {
            $manager->spectateMatch($player);
        }
    }

    public function jsonSerialize(): array {
        $manager = ClanSystem::getInstance()->getXcManager();

        if (!$manager->isMatchActive()) {
            return [
                'type' => 'form',
                'title' => '§l§6X1 Clans',
                'content' => "§cNenhuma partida ativa no momento.\n§ePeça a um admin para organizar uma!",
                'buttons' => [
                    ['text' => '§7Fechar']
                ]
            ];
        }

        $team1 = $manager->getTeam1Clan();
        $team2 = $manager->getTeam2Clan();
        $team1Count = count($manager->getTeam1Players());
        $team2Count = count($manager->getTeam2Players());
        $max = $manager->getMaxPlayersPerTeam();

        $content = "§ePartida ativa!\n\n";
        $content .= "§6" . ($team1?->getTag() ?? '?') . " §fvs §6" . ($team2?->getTag() ?? '?') . "\n";
        $content .= "§7Times: §a{$team1Count}/{$max}  §c{$team2Count}/{$max}\n\n";
        $content .= "Escolha uma opção:";

        return [
            'type' => 'form',
            'title' => '§l§6X1 Clans',
            'content' => $content,
            'buttons' => [
                ['text' => '§aEntrar na partida'],
                ['text' => '§7Apenas espectar']
            ]
        ];
    }
}