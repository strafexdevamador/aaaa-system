<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\Clan;

class ClanRankingUI implements Form {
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

        if ($data === 0) {
            $player->sendForm(new ClanRankingUI($player, $this->clan)); // Atualiza
        } elseif ($data === 1) {
            $player->sendForm(new ClanMainUI($player));
        }
    }

    public function jsonSerialize(): array {
        $dataManager = ClanSystem::getInstance()->getDataManager();

        $topClans = $dataManager->getTopClans(5);
        $clansText = "";
        foreach ($topClans as $i => $c) {
            $medal = $i === 0 ? "§6🥇" : ($i === 1 ? "§7🥈" : ($i === 2 ? "§c🥉" : "§e" . ($i+1) . "."));
            $clansText .= "{$medal} {$c['tag']} §7- §e{$c['points']} pts\n";
        }

        $topPlayers = $dataManager->getTopPlayers(5);
        $playersText = "";
        foreach ($topPlayers as $i => $p) {
            $medal = $i === 0 ? "§6🥇" : ($i === 1 ? "§7🥈" : ($i === 2 ? "§c🥉" : "§e" . ($i+1) . "."));
            $playersText .= "{$medal} §f{$p['player_name']} §7- §c{$p['kills']} kills\n";
        }

        $members = $this->clan->getMembers();
        usort($members, function($a, $b) {
            return $b->getKills() <=> $a->getKills();
        });
        $clanRankText = "";
        foreach (array_slice($members, 0, 5) as $i => $m) {
            $clanRankText .= "§e" . ($i+1) . ". §f{$m->getPlayerName()} §7- §c{$m->getKills()} kills\n";
        }

        $content = "§6=== RANKING GLOBAL CLÃS ===\n{$clansText}\n";
        $content .= "§6=== RANKING GLOBAL JOGADORES ===\n{$playersText}\n";
        $content .= "§6=== TOP DO CLÃ ===\n{$clanRankText}\n";
        $content .= "§eClique em atualizar para ver dados recentes.";

        return [
            'type' => 'form',
            'title' => '§l§6🏆 Rankings',
            'content' => $content,
            'buttons' => [
                ['text' => '§e🔄 Atualizar'],
                ['text' => '§c◀ Voltar']
            ]
        ];
    }
}