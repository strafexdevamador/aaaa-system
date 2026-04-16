<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class ClanSocialSimpleForm implements Form {
    private Player $player;
    private $clan;

    public function __construct(Player $player) {
        $this->player = $player;
        $dataManager = ClanSystem::getInstance()->getDataManager();
        $this->clan = $dataManager->getClanByPlayer($player->getName());
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return; // Fechou o formulário

        // Se não está em clã, não faz nada
        if (!$this->clan) return;

        // data é o índice do botão clicado
        $selected = (int) $data;

        if ($selected === 0) {
            // Botão do chat
            $player->sendForm(new ClanChatInputForm($player, $this->clan));
        } else {
            // Botão de membro (índice 1 em diante)
            $members = $this->clan->getMembers();
            $memberIndex = $selected - 1;
            
            if (isset($members[$memberIndex])) {
                $member = $members[$memberIndex];
                $player->sendForm(new MemberOptionsForm($player, $this->clan, $member));
            }
        }
    }

    public function jsonSerialize(): array {
        // Se não está em clã, mostra mensagem de erro
        if (!$this->clan) {
            return [
                'type' => 'form',
                'title' => '§cErro',
                'content' => '§cVocê não está em um clã!',
                'buttons' => [
                    ['text' => '§7Fechar']
                ]
            ];
        }

        $buttons = [];
        
        // Botão do chat (com textura)
        $buttons[] = [
            'text' => "§aChat do Clã",
            'image' => [
                'type' => 'path',
                'data' => 'textures/ui/chat'
            ]
        ];
        
        // Botões dos membros
        $members = $this->clan->getMembers();
        foreach ($members as $member) {
            $playerName = $member->getPlayerName();
            $rank = $member->getRank();
            $kills = $member->getKills();
            
            // Escolher textura baseada no cargo
            $texture = match ($rank) {
                'Lider' => 'textures/ui/icon_steve',
                'Sublider' => 'textures/ui/icon_alex',
                default => 'textures/ui/icon_steve'
            };
            
            // Verificar se está online
            $online = $this->player->getServer()->getPlayerByPrefix($playerName) !== null;
            $status = $online ? '§a● Online' : '§c○ Offline';
            
            $buttons[] = [
                'text' => "§a{$playerName}\n§e{$rank} §8- §c{$kills} kills §b- {$status}",
                'image' => [
                    'type' => 'path',
                    'data' => $texture
                ]
            ];
        }
        
        $info = $this->getClanInfo();
        
        return [
            'type' => 'form',
            'title' => "§l§4" . $this->clan->getTag() . " §r§a- Social do Clã",
            'content' => $info,
            'buttons' => $buttons
        ];
    }

    private function getClanInfo(): string {
        $points = $this->clan->getPoints();
        $levelInfo = $this->getClanLevel($points);
        $levelName = $levelInfo['name'];
        $progress = $levelInfo['progress'];
        $bar = $this->createProgressBar($progress, 20);
        
        return "§fNome: §a{$this->clan->getName()}\n" .
               "§fLíder: §6{$this->clan->getLeader()}\n" .
               "§fPontos: §a{$points} §e| §fNível: {$levelName}\n" .
               "§fProgresso: §a{$bar} §f({$progress}%)\n" .
               "§fMembros: §a" . count($this->clan->getMembers());
    }

    private function getClanLevel(int $points): array {
        if ($points < 100) return ['name' => '§7Bronze I', 'progress' => ($points / 100) * 100];
        if ($points < 250) return ['name' => '§7Bronze II', 'progress' => (($points - 100) / 150) * 100];
        if ($points < 500) return ['name' => '§7Bronze III', 'progress' => (($points - 250) / 250) * 100];
        if ($points < 1000) return ['name' => '§fPrata I', 'progress' => (($points - 500) / 500) * 100];
        if ($points < 2000) return ['name' => '§fPrata II', 'progress' => (($points - 1000) / 1000) * 100];
        if ($points < 3500) return ['name' => '§fPrata III', 'progress' => (($points - 2000) / 1500) * 100];
        if ($points < 5500) return ['name' => '§6Ouro I', 'progress' => (($points - 3500) / 2000) * 100];
        if ($points < 8000) return ['name' => '§6Ouro II', 'progress' => (($points - 5500) / 2500) * 100];
        if ($points < 11000) return ['name' => '§6Ouro III', 'progress' => (($points - 8000) / 3000) * 100];
        return ['name' => '§5Diamante', 'progress' => min(100, ($points - 11000) / 4000 * 100)];
    }

    private function createProgressBar(float $percent, int $width = 20): string {
        $filled = (int) round(($percent / 100) * $width);
        $empty = $width - $filled;
        return "§a" . str_repeat("█", $filled) . "§7" . str_repeat("█", $empty);
    }
    public function addClanMessage(int $clanId, string $sender, string $message): void {
    $stmt = $this->db->prepare("INSERT INTO clan_messages (clan_id, sender, message, timestamp) VALUES (:clan_id, :sender, :message, :time)");
    $stmt->bindValue(":clan_id", $clanId);
    $stmt->bindValue(":sender", $sender);
    $stmt->bindValue(":message", $message);
    $stmt->bindValue(":time", time());
    $stmt->execute();
}

public function getClanMessages(int $clanId, int $limit = 50): array {
    $stmt = $this->db->prepare("SELECT sender, message, timestamp FROM clan_messages WHERE clan_id = :clan_id ORDER BY timestamp DESC LIMIT :limit");
    $stmt->bindValue(":clan_id", $clanId);
    $stmt->bindValue(":limit", $limit, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $messages = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $messages[] = $row;
    }
    return array_reverse($messages); // Mais recentes por último
}
}