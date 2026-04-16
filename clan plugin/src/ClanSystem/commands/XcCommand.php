<?php

declare(strict_types=1);

namespace ClanSystem\commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;
use pocketmine\plugin\PluginOwnedTrait;
use ClanSystem\ClanSystem;
use ClanSystem\forms\XcMainForm;
use ClanSystem\forms\XcAdminForm;

class XcCommand extends Command implements PluginOwned {
    use PluginOwnedTrait;

    public function __construct() {
        parent::__construct("xc", "Comando do sistema X1 entre clans");
        $this->setPermission("xc.command");
        $this->owningPlugin = ClanSystem::getInstance();
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void {
        if (!$sender instanceof Player) {
            $sender->sendMessage("Comando apenas in-game.");
            return;
        }

        if (!isset($args[0])) {
            // Abrir menu principal
            $sender->sendForm(new XcMainForm($sender));
            return;
        }

        switch ($args[0]) {
            case 'admin':
                if (!$sender->hasPermission("xc.admin")) {
                    $sender->sendMessage("§cVocê não tem permissão.");
                    return;
                }
                $sender->sendForm(new XcAdminForm($sender));
                break;

            case 'setspawn':
                if (!$sender->hasPermission("xc.admin")) {
                    $sender->sendMessage("§cVocê não tem permissão.");
                    return;
                }
                $this->handleSetSpawn($sender, $args);
                break;

            default:
                $sender->sendMessage("§eUse: /xc [admin|setspawn]");
        }
    }

    private function handleSetSpawn(Player $player, array $args): void {
        if (count($args) < 2) {
            $player->sendMessage("§cUse: /xc setspawn <team1|team2|spec|queue> [posição]");
            $player->sendMessage("§cEx: /xc setspawn team1 1  (para spawn 1 do time 1)");
            return;
        }

        $type = $args[1];
        $index = $args[2] ?? null;

        $manager = ClanSystem::getInstance()->getXcManager();
        $arena = $manager->getArena();

        switch ($type) {
            case 'team1':
                if ($index === null || !is_numeric($index) || $index < 1 || $index > 4) {
                    $player->sendMessage("§cUse um índice de 1 a 4 para o time 1.");
                    return;
                }
                $arena->setSpawn((int)$index, $player->getPosition());
                $player->sendMessage("§aSpawn $index do time 1 definido na sua posição.");
                break;

            case 'team2':
                if ($index === null || !is_numeric($index) || $index < 5 || $index > 8) {
                    $player->sendMessage("§cUse um índice de 5 a 8 para o time 2.");
                    return;
                }
                $arena->setSpawn((int)$index, $player->getPosition());
                $player->sendMessage("§aSpawn $index do time 2 definido na sua posição.");
                break;

            case 'spec':
                $arena->setSpawnSpec($player->getPosition());
                $player->sendMessage("§aSpawn de espectadores definido.");
                break;

            case 'queue':
                $arena->setSpawnQueue($player->getPosition());
                $player->sendMessage("§aSpawn da fila definido.");
                break;

            default:
                $player->sendMessage("§cTipo inválido. Use team1, team2, spec ou queue.");
        }
    }
}