<?php

declare(strict_types=1);

namespace ClanSystem\forms;

use pocketmine\player\Player;
use pocketmine\form\Form;
use ClanSystem\ClanSystem;
use ClanSystem\XcArena;

class XcCreateForm implements Form {
    private Player $player;

    public function __construct(Player $player) {
        $this->player = $player;
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) return;

        $clan1Index = (int) $data[0];
        $clan2Index = (int) $data[1];
        $arenaIndex = (int) $data[2];
        $playersPerTeam = (int) $data[3];
        $timeMinutes = (int) $data[4];
        $rounds = (int) $data[5];

        if ($clan1Index === $clan2Index) {
            $player->sendMessage("§cEscolha dois clans diferentes.");
            return;
        }

        $dataManager = ClanSystem::getInstance()->getDataManager();

        $clans = $dataManager->getAllClans();
        if (!isset($clans[$clan1Index]) || !isset($clans[$clan2Index])) {
            $player->sendMessage("§cClã inválido.");
            return;
        }

        $arenasData = $dataManager->getAllXcArenas();
        if (!isset($arenasData[$arenaIndex])) {
            $player->sendMessage("§cArena inválida.");
            return;
        }

        $clan1 = $clans[$clan1Index];
        $clan2 = $clans[$clan2Index];
        $arenaData = $arenasData[$arenaIndex];
        $arena = new XcArena($arenaData['id'], $arenaData['name']);

        $manager = ClanSystem::getInstance()->getXcManager();
        $success = $manager->createMatch($clan1, $clan2, $playersPerTeam, $timeMinutes * 60, $rounds, $arena);

        if ($success) {
            $player->sendMessage("§aPartida criada na arena '{$arenaData['name']}'!");
        } else {
            $player->sendMessage("§cErro ao criar partida. Talvez já exista uma ativa.");
        }
    }

    public function jsonSerialize(): array {
        $dataManager = ClanSystem::getInstance()->getDataManager();

        $clans = $dataManager->getAllClans();
        $clanOptions = [];
        foreach ($clans as $clan) {
            $clanOptions[] = $clan->getTag() . " §7" . $clan->getName();
        }

        $arenasData = $dataManager->getAllXcArenas();
        $arenaOptions = [];
        foreach ($arenasData as $arena) {
            $arenaOptions[] = $arena['name'];
        }

        return [
            'type' => 'custom_form',
            'title' => '§l§6Criar Partida XC',
            'content' => [
                [
                    'type' => 'dropdown',
                    'text' => 'Clã do Time 1',
                    'options' => $clanOptions
                ],
                [
                    'type' => 'dropdown',
                    'text' => 'Clã do Time 2',
                    'options' => $clanOptions
                ],
                [
                    'type' => 'dropdown',
                    'text' => 'Arena',
                    'options' => $arenaOptions
                ],
                [
                    'type' => 'slider',
                    'text' => 'Jogadores por time',
                    'min' => 2,
                    'max' => 4,
                    'step' => 2,
                    'default' => 2
                ],
                [
                    'type' => 'slider',
                    'text' => 'Tempo por round (minutos)',
                    'min' => 2,
                    'max' => 15,
                    'step' => 1,
                    'default' => 3
                ],
                [
                    'type' => 'slider',
                    'text' => 'Número de rounds',
                    'min' => 1,
                    'max' => 5,
                    'step' => 1,
                    'default' => 3
                ]
            ]
        ];
    }
}