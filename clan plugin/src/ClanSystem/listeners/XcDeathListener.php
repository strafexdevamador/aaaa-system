<?php

declare(strict_types=1);

namespace ClanSystem\listeners;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\player\Player;
use ClanSystem\ClanSystem;

class XcDeathListener implements Listener {

    public function onPlayerDeath(PlayerDeathEvent $event): void {
        $player = $event->getPlayer();
        
        // CORREÇÃO: Obter o killer de forma diferente
        $cause = $event->getDeathMessage(); // Não é isso, mas vamos usar outro método
        
        // Método correto para obter o último causador de dano
        $lastDamageCause = $player->getLastDamageCause();
        $killer = null;
        
        if ($lastDamageCause instanceof \pocketmine\event\entity\EntityDamageByEntityEvent) {
            $damager = $lastDamageCause->getDamager();
            if ($damager instanceof Player) {
                $killer = $damager;
            }
        }

        if ($killer !== null) {
            $manager = ClanSystem::getInstance()->getXcManager();
            $manager->handleDeath($player, $killer);
        }
    }
}