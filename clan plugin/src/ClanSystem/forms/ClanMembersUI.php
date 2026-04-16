<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\Clan;

class ClanMembersUI implements Form {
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
            $player->sendForm(new ClanMembersUI($player, $this->clan)); // Atualiza
        } elseif ($data === 1) {
            $player->sendForm(new ClanMainUI($player));
        }
    }

    public function jsonSerialize(): array {
        $members = $this->clan->getMembers();
        $online = [];
        $offline = [];

        foreach ($members as $member) {
            $p = $this->player->getServer()->getPlayerByPrefix($member->getPlayerName());
            $rankSymbol = $member->getRank() === 'Lider' ? '§c👑' : ($member->getRank() === 'Sublider' ? '§e⭐' : '§7👤');
            if ($p && $p->isOnline()) {
                $online[] = "{$rankSymbol} §f{$member->getPlayerName()} §7({$member->getRank()})";
            } else {
                $offline[] = "{$rankSymbol} §7{$member->getPlayerName()} §7({$member->getRank()}) §c[Offline]";
            }
        }

        $content = "§a=== ONLINE (" . count($online) . ") ===\n";
        $content .= implode("\n", $online) . "\n\n";
        $content .= "§c=== OFFLINE (" . count($offline) . ") ===\n";
        $content .= implode("\n", $offline);

        return [
            'type' => 'form',
            'title' => '§l§e👥 Membros do Clã',
            'content' => $content,
            'buttons' => [
                ['text' => '§e🔄 Atualizar'],
                ['text' => '§c◀ Voltar']
            ]
        ];
    }
}