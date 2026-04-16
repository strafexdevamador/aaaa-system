<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\entities\Clan;

class ClanMessageSendForm implements Form {
    private Player $player;
    private Clan $clan;

    public function __construct(Player $player, Clan $clan) {
        $this->player = $player;
        $this->clan = $clan;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            $player->sendForm(new ClanMessagesUI($player, $this->clan));
            return;
        }

        $message = trim($data[0] ?? '');
        if (empty($message)) {
            $player->sendMessage("§cMensagem vazia.");
            $player->sendForm(new ClanMessagesUI($player, $this->clan));
            return;
        }

        $dataManager = ClanSystem::getInstance()->getDataManager();
        $dataManager->ClanSystem::getInstance()->getMessageManager()->addMessage($this->clan->getId(), $player->getName(), $message)

        // Notificar membros online
        foreach ($player->getServer()->getOnlinePlayers() as $p) {
            $pClan = $dataManager->getClanByPlayer($p->getName());
            if ($pClan && $pClan->getId() === $this->clan->getId() && $p->getName() !== $player->getName()) {
                $p->sendMessage("§a[Clã] Nova mensagem de {$player->getName()}!");
            }
        }

        $player->sendMessage("§aMensagem enviada!");
        $player->sendForm(new ClanMessagesUI($player, $this->clan));
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'custom_form',
            'title' => '§l§a✏️ Nova Mensagem',
            'content' => [
                [
                    'type' => 'input',
                    'text' => 'Digite sua mensagem:',
                    'placeholder' => 'Olá, pessoal!',
                    'default' => ''
                ]
            ]
        ];
    }
}