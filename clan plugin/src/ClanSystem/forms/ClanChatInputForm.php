<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class ClanChatInputForm implements Form {
    private Player $player;
    private $clan;

    public function __construct(Player $player, $clan) {
        $this->player = $player;
        $this->clan = $clan;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            // Fechou o formulário - volta para o social
            $player->sendForm(new ClanSocialSimpleForm($player));
            return;
        }

        // No CustomForm, $data é um array onde a chave é o índice do elemento
        // Como temos apenas um input, o índice 0 contém a mensagem
        if (isset($data[0]) && is_string($data[0]) && !empty(trim($data[0]))) {
            $message = trim($data[0]);
            
            // Enviar mensagem para todos membros online
            $formatted = "§7[Clã] §f{$player->getName()}: §a" . $message;
            foreach ($player->getServer()->getOnlinePlayers() as $p) {
                $pClan = ClanSystem::getInstance()->getDataManager()->getClanByPlayer($p->getName());
                if ($pClan && $pClan->getId() === $this->clan->getId()) {
                    $p->sendMessage($formatted);
                }
            }
        } else {
            $player->sendMessage("§cMensagem vazia.");
        }

        // Voltar para o social
        $player->sendForm(new ClanSocialSimpleForm($player));
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'custom_form',
            'title' => '§aChat do Clã',
            'content' => [
                [
                    'type' => 'input',
                    'text' => 'Digite sua mensagem:',
                    'placeholder' => 'Digite aqui...',
                    'default' => ''
                ]
            ]
        ];
    }
}