<?php

declare(strict_types=1);

namespace ClanSystem;

use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;
use ClanSystem\commands\ClanCommand;
use ClanSystem\data\ClanDataManager;
use ClanSystem\data\ClanMessageManager;
use ClanSystem\listeners\ClanTagListener;
use ClanSystem\XcManager;
use ClanSystem\commands\XcCommand;
use ClanSystem\listeners\XcDeathListener;

class ClanSystem extends PluginBase {
    use SingletonTrait;

    private ClanDataManager $dataManager;
    private XcManager $xcManager;

    protected function onLoad(): void {
        self::setInstance($this);
    }

    public function onEnable(): void {
        $this->dataManager = new ClanDataManager($this->getDataFolder() . "clans.db");
        $this->xcManager = new XcManager($this->dataManager);
    $this->messageManager = new ClanMessageManager(); // NOVO

        $this->getServer()->getCommandMap()->register("clan", new ClanCommand());
        $this->getServer()->getCommandMap()->register("xc", new XcCommand());

        $this->getServer()->getPluginManager()->registerEvents(new ClanTagListener(), $this);
        $this->getServer()->getPluginManager()->registerEvents(new XcDeathListener(), $this);

        $this->getLogger()->info("§aClanSystem ativado com módulo XC!");
    }
    public function getMessageManager(): ClanMessageManager {
    return $this->messageManager;
}

    protected function onDisable(): void {
        $this->dataManager->close();
    }

    public function getDataManager(): ClanDataManager {
        return $this->dataManager;
    }

    public function getXcManager(): XcManager {
        return $this->xcManager;
    }
}