<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\Clan;

class ClanMessagesUI implements Form {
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
            $player->sendForm(new ClanMessageSendForm($player, $this->clan));
        } elseif ($data === 1) {
            $player->sendForm(new ClanMessagesUI($player, $this->clan)); // Atualiza
        } elseif ($data === 2) {
            $player->sendForm(new ClanMainUI($player));
        }
    }

    public function jsonSerialize(): array {
        $messages = ClanSystem::getInstance()->getMessageManager()->getMessages($this->clan->getId(), 10);
        $messageText = "";
        foreach ($messages as $msg) {
            $date = date("H:i", $msg['timestamp']);
            $sender = $msg['sender'];
            $message = $msg['message'];
            $messageText .= "§7[§f{$date}§7] §e{$sender}§7: §f{$message}\n\n";
        }

        if (empty($messageText)) {
            $messageText = "§7Nenhuma mensagem ainda.\nSeja o primeiro a escrever!";
        }

        return [
            'type' => 'form',
            'title' => '§l§aMensagens do Clã',
            'content' => $messageText . "\n§e═══════════════════════",
            'buttons' => [
                ['text' => "§aNova mensagem"],
                ['text' => "§eAtualizar"],
                ['text' => "§cVoltar"]
            ]
        ];
    }
}