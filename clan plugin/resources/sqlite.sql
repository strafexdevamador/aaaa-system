-- #! sqlite

-- #{ clans
-- #    { init
CREATE TABLE IF NOT EXISTS clans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    tag TEXT NOT NULL,
    description TEXT DEFAULT '',
    points INTEGER DEFAULT 0,
    leader TEXT NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS members (
    player_name TEXT PRIMARY KEY,
    clan_id INTEGER NOT NULL,
    rank TEXT NOT NULL,
    kills INTEGER DEFAULT 0,
    FOREIGN KEY(clan_id) REFERENCES clans(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS invites (
    player_name TEXT NOT NULL,
    clan_id INTEGER NOT NULL,
    PRIMARY KEY(player_name, clan_id),
    FOREIGN KEY(clan_id) REFERENCES clans(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS clan_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    clan_id INTEGER NOT NULL,
    sender TEXT NOT NULL,
    message TEXT NOT NULL,
    timestamp INTEGER NOT NULL,
    FOREIGN KEY(clan_id) REFERENCES clans(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS xc_arenas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL
);
CREATE TABLE IF NOT EXISTS xc_spawns (
    arena_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    x REAL NOT NULL,
    y REAL NOT NULL,
    z REAL NOT NULL,
    world TEXT NOT NULL,
    PRIMARY KEY (arena_id, type),
    FOREIGN KEY(arena_id) REFERENCES xc_arenas(id) ON DELETE CASCADE
);
-- #    }

-- #    { create
-- #        :name string
-- #        :tag string
-- #        :leader string
-- #        :time int
INSERT INTO clans (name, tag, leader, created_at) VALUES (:name, :tag, :leader, :time);
-- #    }

-- #    { exists
-- #        :name string
SELECT id FROM clans WHERE name = :name;
-- #    }

-- #    { getByName
-- #        :name string
SELECT * FROM clans WHERE name = :name;
-- #    }

-- #    { getById
-- #        :id int
SELECT * FROM clans WHERE id = :id;
-- #    }

-- #    { getByPlayer
-- #        :player_name string
SELECT c.* FROM clans c
INNER JOIN members m ON c.id = m.clan_id
WHERE m.player_name = :player_name;
-- #    }

-- #    { getAll
SELECT * FROM clans ORDER BY points DESC;
-- #    }

-- #    { addPoints
-- #        :clan_id int
-- #        :points int
UPDATE clans SET points = points + :points WHERE id = :clan_id;
-- #    }

-- #    { getTop
-- #        :limit int
SELECT name, tag, points FROM clans ORDER BY points DESC LIMIT :limit;
-- #    }

-- #    { updateLeader
-- #        :leader string
-- #        :id int
UPDATE clans SET leader = :leader WHERE id = :id;
-- #    }
-- #}

-- #{ members
-- #    { add
-- #        :player_name string
-- #        :clan_id int
-- #        :rank string
INSERT INTO members (player_name, clan_id, rank) VALUES (:player_name, :clan_id, :rank);
-- #    }

-- #    { remove
-- #        :player_name string
DELETE FROM members WHERE player_name = :player_name;
-- #    }

-- #    { updateRank
-- #        :player_name string
-- #        :rank string
UPDATE members SET rank = :rank WHERE player_name = :player_name;
-- #    }

-- #    { getByClan
-- #        :clan_id int
SELECT * FROM members WHERE clan_id = :clan_id;
-- #    }

-- #    { getRank
-- #        :player_name string
SELECT rank FROM members WHERE player_name = :player_name;
-- #    }

-- #    { addKill
-- #        :player_name string
UPDATE members SET kills = kills + 1 WHERE player_name = :player_name;
-- #    }
-- #}

-- #{ invites
-- #    { add
-- #        :player_name string
-- #        :clan_id int
INSERT OR IGNORE INTO invites (player_name, clan_id) VALUES (:player_name, :clan_id);
-- #    }

-- #    { remove
-- #        :player_name string
-- #        :clan_id int
DELETE FROM invites WHERE player_name = :player_name AND clan_id = :clan_id;
-- #    }

-- #    { getByPlayer
-- #        :player_name string
SELECT clan_id FROM invites WHERE player_name = :player_name;
-- #    }
-- #}

-- #{ players
-- #    { getTop
-- #        :limit int
SELECT player_name, kills FROM members ORDER BY kills DESC LIMIT :limit;
-- #    }
-- #}

-- #{ messages
-- #    { add
-- #        :clan_id int
-- #        :sender string
-- #        :message string
-- #        :time int
INSERT INTO clan_messages (clan_id, sender, message, timestamp) VALUES (:clan_id, :sender, :message, :time);
-- #    }

-- #    { get
-- #        :clan_id int
-- #        :limit int
SELECT sender, message, timestamp FROM clan_messages WHERE clan_id = :clan_id ORDER BY timestamp DESC LIMIT :limit;
-- #    }
-- #}

-- #{ xc
-- #    { createArena
-- #        :name string
INSERT INTO xc_arenas (name) VALUES (:name);
-- #    }

-- #    { getArenaByName
-- #        :name string
SELECT id, name FROM xc_arenas WHERE name = :name;
-- #    }

-- #    { getArenaById
-- #        :id int
SELECT id, name FROM xc_arenas WHERE id = :id;
-- #    }

-- #    { getAllArenas
SELECT id, name FROM xc_arenas ORDER BY name;
-- #    }

-- #    { deleteArena
-- #        :id int
DELETE FROM xc_arenas WHERE id = :id;
-- #    }

-- #    { setSpawn
-- #        :arena_id int
-- #        :type string
-- #        :x float
-- #        :y float
-- #        :z float
-- #        :world string
REPLACE INTO xc_spawns (arena_id, type, x, y, z, world) VALUES (:arena_id, :type, :x, :y, :z, :world);
-- #    }

-- #    { getSpawn
-- #        :arena_id int
-- #        :type string
SELECT x, y, z, world FROM xc_spawns WHERE arena_id = :arena_id AND type = :type;
-- #    }

-- #    { getSpawns
-- #        :arena_id int
SELECT type, x, y, z, world FROM xc_spawns WHERE arena_id = :arena_id;
-- #    }
-- #}