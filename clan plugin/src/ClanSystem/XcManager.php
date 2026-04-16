<?php

declare(strict_types=1);

namespace ClanSystem;

use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\scheduler\ClosureTask;
use ClanSystem\ClanSystem;
use ClanSystem\data\ClanDataManager;
use ClanSystem\entities\Clan;

class XcManager {
    private const STATE_WAITING = 0;
    private const STATE_PLAYING = 1;
    private const STATE_ROUND_END = 2;

    private ClanDataManager $dataManager;
    private ?Clan $team1Clan = null;
    private ?Clan $team2Clan = null;
    private array $team1Players = [];
    private array $team2Players = [];
    private array $spectators = [];

    private int $maxPlayersPerTeam = 1;
    private int $roundTime = 300;
    private int $totalRounds = 1;
    private int $currentRound = 0;
    private int $gameEndTime = 0;
    private array $roundWins = [1 => 0, 2 => 0];

    private int $state = self::STATE_WAITING;
    private ?int $taskId = null;

    private ?XcArena $arena = null;

    public function __construct(ClanDataManager $dataManager) {
        $this->dataManager = $dataManager;
    }

    public function createMatch(Clan $clan1, Clan $clan2, int $playersPerTeam, int $timeSeconds, int $rounds, XcArena $arena): bool {
        if ($this->state !== self::STATE_WAITING) return false;
        $this->team1Clan = $clan1;
        $this->team2Clan = $clan2;
        $this->maxPlayersPerTeam = $playersPerTeam;
        $this->roundTime = $timeSeconds;
        $this->totalRounds = $rounds;
        $this->currentRound = 0;
        $this->roundWins = [1 => 0, 2 => 0];
        $this->team1Players = [];
        $this->team2Players = [];
        $this->spectators = [];
        $this->arena = $arena;
        $this->state = self::STATE_WAITING;
        return true;
    }

    public function joinMatch(Player $player): bool {
        if ($this->state !== self::STATE_WAITING) {
            $player->sendMessage("§cA partida já está em andamento.");
            return false;
        }

        $playerClan = $this->dataManager->getClanByPlayer($player->getName());
        if (!$playerClan) {
            $player->sendMessage("§cVocê não está em um clã.");
            return false;
        }

        $team = null;
        if ($playerClan->getId() === $this->team1Clan?->getId()) {
            if (count($this->team1Players) >= $this->maxPlayersPerTeam) {
                $player->sendMessage("§cO time 1 já está cheio.");
                return false;
            }
            $team = 1;
        } elseif ($playerClan->getId() === $this->team2Clan?->getId()) {
            if (count($this->team2Players) >= $this->maxPlayersPerTeam) {
                $player->sendMessage("§cO time 2 já está cheio.");
                return false;
            }
            $team = 2;
        } else {
            $player->sendMessage("§cSeu clã não está participando desta partida.");
            return false;
        }

        if ($team === 1) {
            $this->team1Players[$player->getName()] = $player;
        } else {
            $this->team2Players[$player->getName()] = $player;
        }

        $player->sendMessage("§aVocê entrou na partida! Aguarde o início.");
        return true;
    }

    public function spectateMatch(Player $player): bool {
        if ($this->state === self::STATE_WAITING) {
            $player->sendMessage("§cA partida ainda não começou.");
            return false;
        }

        if (!$this->arena || !$this->arena->getSpawnSpec()) {
            $player->sendMessage("§cSpawn de espectadores não configurado.");
            return false;
        }

        $this->spectators[$player->getName()] = $player;
        $player->teleport($this->arena->getSpawnSpec());
        $player->sendMessage("§aVocê está espectando a partida.");
        return true;
    }

    public function startMatch(): bool {
        if ($this->state !== self::STATE_WAITING) return false;
        if (count($this->team1Players) === 0 || count($this->team2Players) === 0) {
            Server::getInstance()->broadcastMessage("§cNão há jogadores suficientes para iniciar.");
            return false;
        }
        if (!$this->arena || !$this->arena->isReady()) {
            Server::getInstance()->broadcastMessage("§cArena não configurada corretamente.");
            return false;
        }

        $this->state = self::STATE_PLAYING;
        $this->currentRound = 1;
        $this->gameEndTime = time() + $this->roundTime;
        $this->startRound();
        return true;
    }

    private function startRound(): void {
        if (!$this->arena) return;
        $team1Spawns = $this->arena->getTeamSpawns(1);
        $team2Spawns = $this->arena->getTeamSpawns(2);

        $i = 0;
        foreach ($this->team1Players as $player) {
            if ($player->isOnline() && isset($team1Spawns[$i])) {
                $player->teleport($team1Spawns[$i]);
                $player->setGamemode(Player::SURVIVAL);
                $player->setHealth(20);
                $player->getHungerManager()->setFood(20);
            }
            $i++;
        }
        $i = 0;
        foreach ($this->team2Players as $player) {
            if ($player->isOnline() && isset($team2Spawns[$i])) {
                $player->teleport($team2Spawns[$i]);
                $player->setGamemode(Player::SURVIVAL);
                $player->setHealth(20);
                $player->getHungerManager()->setFood(20);
            }
            $i++;
        }

        $this->gameEndTime = time() + $this->roundTime;

        $this->taskId = ClanSystem::getInstance()->getScheduler()->scheduleRepeatingTask(
            new ClosureTask(function() {
                $this->tick();
            }),
            20
        )->getTaskId();
    }

    private function tick(): void {
        if ($this->state !== self::STATE_PLAYING) return;
        if (time() >= $this->gameEndTime) {
            $this->endRound();
            return;
        }

        $team1Alive = 0;
        foreach ($this->team1Players as $player) {
            if ($player->isOnline() && !$player->isSpectator()) $team1Alive++;
        }
        $team2Alive = 0;
        foreach ($this->team2Players as $player) {
            if ($player->isOnline() && !$player->isSpectator()) $team2Alive++;
        }
        if ($team1Alive === 0 || $team2Alive === 0) {
            $this->endRound();
        }
    }

    private function endRound(): void {
        $team1Alive = 0;
        foreach ($this->team1Players as $player) {
            if ($player->isOnline() && !$player->isSpectator()) $team1Alive++;
        }
        $team2Alive = 0;
        foreach ($this->team2Players as $player) {
            if ($player->isOnline() && !$player->isSpectator()) $team2Alive++;
        }

        $winner = 0;
        if ($team1Alive > 0 && $team2Alive === 0) $winner = 1;
        elseif ($team2Alive > 0 && $team1Alive === 0) $winner = 2;

        if ($winner === 1) $this->roundWins[1]++;
        elseif ($winner === 2) $this->roundWins[2]++;

        Server::getInstance()->broadcastMessage("§6Round " . $this->currentRound . " finalizado! " . ($winner ? "Time $winner venceu!" : "Empate!"));

        if ($this->currentRound >= $this->totalRounds || max($this->roundWins) > $this->totalRounds / 2) {
            $this->endMatch();
            return;
        }

        $this->currentRound++;
        $this->state = self::STATE_ROUND_END;

        foreach (array_merge($this->team1Players, $this->team2Players) as $player) {
            if ($player->isOnline() && $this->arena && $this->arena->getSpawnSpec()) {
                $player->teleport($this->arena->getSpawnSpec());
                $player->setGamemode(Player::SPECTATOR);
            }
        }

        ClanSystem::getInstance()->getScheduler()->scheduleDelayedTask(
            new ClosureTask(function() {
                $this->state = self::STATE_PLAYING;
                $this->startRound();
            }),
            200
        );
    }

    private function endMatch(): void {
        if ($this->taskId) ClanSystem::getInstance()->getScheduler()->cancelTask($this->taskId);

        $winnerClan = null;
        if ($this->roundWins[1] > $this->roundWins[2]) {
            $winnerClan = $this->team1Clan;
            if ($winnerClan) $this->dataManager->addClanPoints($winnerClan->getId(), 10);
        } elseif ($this->roundWins[2] > $this->roundWins[1]) {
            $winnerClan = $this->team2Clan;
            if ($winnerClan) $this->dataManager->addClanPoints($winnerClan->getId(), 10);
        }

        Server::getInstance()->broadcastMessage("§6Partida finalizada! " . ($winnerClan ? "Vencedor: " . $winnerClan->getTag() : "Empate!"));

        foreach (array_merge($this->team1Players, $this->team2Players, $this->spectators) as $player) {
            if ($player->isOnline()) {
                $player->teleport(Server::getInstance()->getWorldManager()->getDefaultWorld()->getSpawnLocation());
                $player->setGamemode(Player::SURVIVAL);
            }
        }
        $this->reset();
    }

    public function reset(): void {
        $this->team1Clan = null;
        $this->team2Clan = null;
        $this->team1Players = [];
        $this->team2Players = [];
        $this->spectators = [];
        $this->state = self::STATE_WAITING;
        $this->arena = null;
    }

    public function handleDeath(Player $player, ?Player $killer): void {
        if ($this->state !== self::STATE_PLAYING) return;

        $team = null;
        if (isset($this->team1Players[$player->getName()])) $team = 1;
        elseif (isset($this->team2Players[$player->getName()])) $team = 2;
        else return;

        if ($killer !== null) {
            $killerTeam = null;
            if (isset($this->team1Players[$killer->getName()])) $killerTeam = 1;
            elseif (isset($this->team2Players[$killer->getName()])) $killerTeam = 2;

            if ($killerTeam !== null && $killerTeam !== $team) {
                $clan = $this->dataManager->getClanByPlayer($killer->getName());
                if ($clan) $this->dataManager->addKill($killer->getName(), $clan->getId());
            }
        }

        $player->setGamemode(Player::SPECTATOR);
        if ($this->arena && $this->arena->getSpawnSpec()) {
            $player->teleport($this->arena->getSpawnSpec());
        }
    }

    public function isMatchActive(): bool {
        return $this->state !== self::STATE_WAITING;
    }

    public function getTeam1Clan(): ?Clan { return $this->team1Clan; }
    public function getTeam2Clan(): ?Clan { return $this->team2Clan; }
    public function getTeam1Players(): array { return $this->team1Players; }
    public function getTeam2Players(): array { return $this->team2Players; }
    public function getMaxPlayersPerTeam(): int { return $this->maxPlayersPerTeam; }
    public function getArena(): ?XcArena { return $this->arena; }
}