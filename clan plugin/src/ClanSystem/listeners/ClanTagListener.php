<?php

declare(strict_types=1);

namespace ClanSystem\listeners;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use ClanSystem\ClanSystem;

class ClanTagListener implements Listener {
    
    public function onPlayerJoin(PlayerJoinEvent $event): void {
        $player = $event->getPlayer();
        $this->updatePlayerNameTag($player);
    }
    
    public function onPlayerChat(PlayerChatEvent $event): void {
        $player = $event->getPlayer();
        $message = $event->getMessage();
        
        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clan = $dataManager->getClanByPlayer($player->getName());
        
        if ($clan !== null) {
            // CORREÇÃO: Em vez de setFormat(), cancelamos o evento e enviamos manualmente
            $event->cancel();
            
            $tag = $clan->getTag();
            $formatted = $tag . " §r§f" . $player->getName() . "§7: §f" . $message;
            
            // Enviar para todos os jogadores online
            foreach ($player->getServer()->getOnlinePlayers() as $onlinePlayer) {
                $onlinePlayer->sendMessage($formatted);
            }
            
            // Também enviar para o console
            $player->getServer()->getLogger()->info($formatted);
        }
        // Se não tiver clã, o evento segue normalmente
    }
    
    /**
     * Atualiza a nametag de um jogador
     */
    public function updatePlayerNameTag(Player $player): void {
        $dataManager = ClanSystem::getInstance()->getDataManager();
        $clan = $dataManager->getClanByPlayer($player->getName());
        
        if ($clan !== null) {
            // Formato: [TAG] Nome
            $tag = $clan->getTag();
            $player->setNameTag($tag . " §r§f" . $player->getName());
            $player->setDisplayName($tag . " §r§f" . $player->getName());
        } else {
            // Se não tiver clã, volta ao normal
            $player->setNameTag($player->getName());
            $player->setDisplayName($player->getName());
        }
    }
    
    /**
     * Método para atualizar todos os jogadores online (útil quando alguém entra/sai do clã)
     */
    public function updateAllNameTags(): void {
        $server = ClanSystem::getInstance()->getServer();
        foreach ($server->getOnlinePlayers() as $player) {
            $this->updatePlayerNameTag($player);
        }
    }
}