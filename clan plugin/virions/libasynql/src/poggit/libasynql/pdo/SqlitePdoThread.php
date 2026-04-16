<?php

declare(strict_types=1);

namespace poggit\libasynql\pdo;

use pocketmine\thread\Thread;
use poggit\libasynql\base\QueryRecvQueue;
use poggit\libasynql\base\QuerySendQueue;
use PDO;
use PDOException;

class SqlitePdoThread extends Thread {
    private $sendQueue;
    private $recvQueue;
    private $dbPath;
    private $pdo;
    private $connError = null;

    public static function createFactory(string $dbPath): callable {
        return function() use ($dbPath) {
            return new SqlitePdoThread($dbPath);
        };
    }

    public function __construct(string $dbPath) {
        $this->dbPath = $dbPath;
        $this->sendQueue = new QuerySendQueue();
        $this->recvQueue = new QueryRecvQueue();
    }

    public function onRun(): void {
        try {
            $this->pdo = new PDO("sqlite:" . $this->dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            $this->connError = $e->getMessage();
            return;
        }

        while (!$this->isKilled) {
            $queries = $this->sendQueue->fetchQuery();
            if ($queries === null) {
                // No queries, wait a bit
                $this->sleep(100000); // 0.1 seconds
                continue;
            }

            foreach ($queries as $queryData) {
                [$queryId, $sql, $args] = $queryData;

                try {
                    $stmt = $this->pdo->prepare($sql);
                    $stmt->execute($args);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $this->recvQueue->publishResult($queryId, $rows);
                } catch (PDOException $e) {
                    $this->recvQueue->publishError($queryId, $e->getMessage());
                }
            }
        }
    }

    public function stop(): void {
        $this->isKilled = true;
        $this->sendQueue->invalidate();
        $this->recvQueue->invalidate();
    }

    public function getSendQueue(): QuerySendQueue {
        return $this->sendQueue;
    }

    public function getRecvQueue(): QueryRecvQueue {
        return $this->recvQueue;
    }

    public function connCreated(): bool {
        return $this->pdo !== null;
    }

    public function hasConnError(): bool {
        return $this->connError !== null;
    }

    public function getConnError(): ?string {
        return $this->connError;
    }
}