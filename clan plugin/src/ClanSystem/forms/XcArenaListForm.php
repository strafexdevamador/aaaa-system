<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;

class XcArenaListForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            $player->sendForm(new XcArenaManageForm($player));
            return;
        }

        $arenasData = ClanSystem::getInstance()->getDataManager()->getAllXcArenas();
        if (!isset($arenasData[$data])) {
            $player->sendForm(new XcArenaManageForm($player));
            return;
        }

        $arenaData = $arenasData[$data];
        $player->sendForm(new XcArenaSpawnForm($player, $arenaData['id'], $arenaData['name']));
    }

    public function jsonSerialize(): array {
        $arenasData = ClanSystem::getInstance()->getDataManager()->getAllXcArenas();

        $buttons = [];
        foreach ($arenasData as $arena) {
            $buttons[] = ['text' => $arena['name']];
        }

        if (empty($buttons)) {
            $buttons[] = ['text' => '§cNenhuma arena criada'];
        }

        return [
            'type' => 'form',
            'title' => '§l§6Selecionar Arena',
            'content' => 'Escolha uma arena para configurar spawns:',
            'buttons' => $buttons
        ];
    }
}