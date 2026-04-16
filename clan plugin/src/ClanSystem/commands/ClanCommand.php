<?php

declare(strict_types=1);

namespace ClanSystem\commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;
use pocketmine\plugin\PluginOwnedTrait;
use ClanSystem\ClanSystem;
use ClanSystem\forms\ClanMainUI;
use ClanSystem\forms\ClanCreateForm;
use ClanSystem\forms\ClanListForm;
use ClanSystem\forms\ConfirmForm;

class ClanCommand extends Command implements PluginOwned {
    use PluginOwnedTrait;

    public function __construct() {
        parent::__construct("clan", "Comando principal do sistema de clãs");
        $this->setPermission("clan.command"); // ← LINHA ADICIONADA!
        $this->owningPlugin = ClanSystem::getInstance();
    }


    public function execute(CommandSender $sender, string $commandLabel, array $args): void {
        $sender->sendMessage("§a✅ Comando /clan funcionou!");

        $sub = $args[0] ?? '';

        switch ($sub) {
            case 'criar':
                $sender->sendForm(new ClanCreateForm($sender));
                break;

            case 'lista':
                $sender->sendForm(new ClanListForm($sender));
                break;

            case 'sair':
                $clan = ClanSystem::getInstance()->getDataManager()->getClanByPlayer($sender->getName());
                if (!$clan) {
                    $sender->sendMessage("§cVocê não está em um clã.");
                    return;
                }
                if ($clan->isLeader($sender->getName())) {
                    $sender->sendMessage("§cO líder não pode sair do clã. Transfira a liderança primeiro.");
                    return;
                }
                $sender->sendForm(new ConfirmForm(
                    "Sair do clã",
                    "§cTem certeza que deseja sair do clã?",
                    function(Player $player) use ($clan) {
                        ClanSystem::getInstance()->getDataManager()->removeMember($player->getName());
                        $player->sendMessage("§aVocê saiu do clã.");
                    }
                ));
                break;

            case 'social':
                $sender->sendForm(new ClanMainUI($sender));
                break;

            case 'topclan':
                $top = ClanSystem::getInstance()->getDataManager()->getTopClans(10);
                $msg = "§6=== TOP CLÃS ===\n";
                foreach ($top as $i => $clan) {
                    $msg .= ($i+1) . ". {$clan['tag']} §7{$clan['name']} §e- {$clan['points']} pontos\n";
                }
                $sender->sendMessage($msg);
                break;

            case 'topkills':
                $top = ClanSystem::getInstance()->getDataManager()->getTopPlayers(10);
                $msg = "§6=== TOP KILLS (JOGADORES) ===\n";
                foreach ($top as $i => $player) {
                    $msg .= ($i+1) . ". §e{$player['player_name']} §7- §c{$player['kills']} kills\n";
                }
                $sender->sendMessage($msg);
                break;

            case 'convidar':
                if (count($args) < 2) {
                    $sender->sendMessage("§cUse: /clan convidar <jogador>");
                    return;
                }
                $this->handleInvite($sender, $args[1]);
                break;

            case 'aceitar':
                $this->handleAccept($sender);
                break;

            case 'recusar':
                $this->handleDeny($sender);
                break;

            case 'subircargo':
                if (count($args) < 2) {
                    $sender->sendMessage("§cUse: /clan subircargo <jogador>");
                    return;
                }
                $this->handlePromote($sender, $args[1]);
                break;

            case 'expulsar':
                $this->handleKick($sender);
                break;

            default:
                $sender->sendMessage("§e=== AJUDA CLÃ ===\n/clan criar\n/clan lista\n/clan sair\n/clan social\n/clan topclan\n/clan topkills\n/clan convidar <player>\n/clan aceitar\n/clan recusar\n/clan subircargo <player>\n/clan expulsar");
        }
    }

    private function handleInvite(Player $sender, string $targetName): void {
        $data = ClanSystem::getInstance()->getDataManager();
        $clan = $data->getClanByPlayer($sender->getName());
        if (!$clan) {
            $sender->sendMessage("§cVocê não está em um clã.");
            return;
        }

        $rank = $data->getMemberRank($sender->getName());
        if ($rank !== 'Lider' && $rank !== 'Sublider') {
            $sender->sendMessage("§cVocê não tem permissão para convidar.");
            return;
        }

        $target = $sender->getServer()->getPlayerByPrefix($targetName);
        if (!$target) {
            $sender->sendMessage("§cJogador offline.");
            return;
        }

        if ($data->getClanByPlayer($targetName)) {
            $sender->sendMessage("§cEsse jogador já está em um clã.");
            return;
        }

        $data->addInvite($targetName, $clan->getId());
        $target->sendMessage("§aVocê recebeu um convite para entrar no clã {$clan->getTag()} §a! Use /clan aceitar ou /clan recusar.");
        $sender->sendMessage("§aConvite enviado para $targetName.");
    }

    private function handleAccept(Player $sender): void {
        $data = ClanSystem::getInstance()->getDataManager();
        $invites = $data->getInvites($sender->getName());
        if (empty($invites)) {
            $sender->sendMessage("§cVocê não tem convites pendentes.");
            return;
        }

        $invite = $invites[0];
        $clan = $invite->getClan();
        $data->addMember($clan->getId(), $sender->getName(), "Membro");
        $data->removeInvite($sender->getName(), $clan->getId());
        $sender->sendMessage("§aVocê entrou no clã {$clan->getTag()}!");

        foreach ($sender->getServer()->getOnlinePlayers() as $p) {
            $pClan = $data->getClanByPlayer($p->getName());
            if ($pClan && $pClan->getId() === $clan->getId()) {
                $p->sendMessage("§e{$sender->getName()} entrou no clã!");
            }
        }
    }

    private function handleDeny(Player $sender): void {
        $data = ClanSystem::getInstance()->getDataManager();
        $invites = $data->getInvites($sender->getName());
        if (empty($invites)) {
            $sender->sendMessage("§cVocê não tem convites pendentes.");
            return;
        }

        foreach ($invites as $invite) {
            $data->removeInvite($sender->getName(), $invite->getClan()->getId());
        }
        $sender->sendMessage("§cConvites recusados.");
    }

    private function handlePromote(Player $sender, string $targetName): void {
        $data = ClanSystem::getInstance()->getDataManager();
        $clan = $data->getClanByPlayer($sender->getName());
        if (!$clan) {
            $sender->sendMessage("§cVocê não está em um clã.");
            return;
        }

        $rank = $data->getMemberRank($sender->getName());
        if ($rank !== 'Lider' && $rank !== 'Sublider') {
            $sender->sendMessage("§cVocê não tem permissão para promover.");
            return;
        }

        $targetRank = $data->getMemberRank($targetName);
        if (!$targetRank) {
            $sender->sendMessage("§cEsse jogador não está no seu clã.");
            return;
        }

        if ($targetRank === 'Membro') {
            $data->updateMemberRank($targetName, 'Sublider');
            $sender->sendMessage("§a$targetName agora é Sublider.");
        } elseif ($targetRank === 'Sublider' && $rank === 'Lider') {
            $data->updateMemberRank($targetName, 'Lider');
            $data->updateMemberRank($clan->getLeader(), 'Sublider');
            $data->updateLeader($clan->getId(), $targetName);
            $sender->sendMessage("§a$targetName agora é Líder.");
        } else {
            $sender->sendMessage("§cNão é possível promover.");
        }
    }

    private function handleKick(Player $sender): void {
        $data = ClanSystem::getInstance()->getDataManager();
        $clan = $data->getClanByPlayer($sender->getName());
        if (!$clan) {
            $sender->sendMessage("§cVocê não está em um clã.");
            return;
        }

        $rank = $data->getMemberRank($sender->getName());
        if ($rank !== 'Lider' && $rank !== 'Sublider') {
            $sender->sendMessage("§cVocê não tem permissão para expulsar.");
            return;
        }

        $members = $data->getMembers($clan->getId());
        $options = [];
        foreach ($members as $member) {
            if ($member->getPlayerName() !== $sender->getName()) {
                $options[] = $member->getPlayerName() . " §7(" . $member->getRank() . ")";
            }
        }

        if (empty($options)) {
            $sender->sendMessage("§cNão há outros membros no clã.");
            return;
        }

        // Aqui você abriria um formulário de seleção (simplificado, você pode implementar)
        $sender->sendMessage("§eFunção de expulsar: implementar formulário de seleção.");
    }
}