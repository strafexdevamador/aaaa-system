<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;

class ConfirmForm implements Form {
    private string $title;
    private string $content;
    private \Closure $onConfirm;

    public function __construct(string $title, string $content, \Closure $onConfirm) {
        $this->title = $title;
        $this->content = $content;
        $this->onConfirm = $onConfirm;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;
        if ($data === true) {
            ($this->onConfirm)($player);
        }
    }

    public function jsonSerialize(): array {
        return [
            'type' => 'modal',
            'title' => $this->title,
            'content' => $this->content,
            'button1' => '§aSim',
            'button2' => '§cNão'
        ];
    }
}