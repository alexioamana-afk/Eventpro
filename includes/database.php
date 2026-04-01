<?php
/**
 * EventPro — Database Layer
 * SQLite via PDO — no MySQL required
 */

define('DB_FILE', __DIR__ . '/../database/eventpro.db');

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dir = dirname(DB_FILE);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;');

    _migrate($pdo);
    return $pdo;
}

function _migrate(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name   TEXT    NOT NULL,
            email       TEXT    UNIQUE NOT NULL,
            password    TEXT    NOT NULL,
            role        TEXT    NOT NULL DEFAULT 'organizer',
            phone       TEXT,
            department  TEXT,
            bio         TEXT,
            theme_color TEXT    DEFAULT '#C85A2A',
            created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS events (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            title         TEXT    NOT NULL,
            slug          TEXT,
            description   TEXT,
            category      TEXT    DEFAULT 'General',
            venue         TEXT,
            city          TEXT,
            start_dt      DATETIME NOT NULL,
            end_dt        DATETIME,
            capacity      INTEGER  DEFAULT 0,
            ticket_price  REAL     DEFAULT 0,
            status        TEXT     DEFAULT 'upcoming',
            accent_color  TEXT     DEFAULT '#C85A2A',
            cover_emoji   TEXT     DEFAULT '🎯',
            tags          TEXT,
            created_by    INTEGER  REFERENCES users(id),
            created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS attendees (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            event_id     INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
            full_name    TEXT    NOT NULL,
            email        TEXT    NOT NULL,
            phone        TEXT,
            organization TEXT,
            ticket_type  TEXT    DEFAULT 'standard',
            status       TEXT    DEFAULT 'pending',
            checked_in   INTEGER DEFAULT 0,
            notes        TEXT,
            registered_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Seed only once
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count > 0) return;

    // Admin user
    $hash = password_hash('larson2026', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (full_name,email,password,role,phone,department,bio,theme_color)
        VALUES (
            'Tiokou Njomou Yakin Larson',
            'larson@aimscam.edu',
            '$hash',
            'administrator',
            '+237 699 000 111',
            'Computer Science',
            'Event coordinator and system administrator at AIMS Cameroon. Passionate about technology and community events.',
            '#C85A2A'
        )");

    // Events seed
    $events = [
        ['Tech Summit Cameroon 2026','conference','Palais des Congrès','Yaoundé','2026-04-15 09:00','2026-04-15 18:00',500,0,'upcoming','#2D6A4F','🏛️','Annual technology leadership conference'],
        ['AI & Machine Learning Workshop','workshop','AIMS Cameroon Campus','Limbe','2026-04-22 08:30','2026-04-22 17:00',80,5000,'upcoming','#C85A2A','🤖','Hands-on ML workshop for students'],
        ['Digital Africa Hackathon','hackathon','Douala Tech Hub','Douala','2026-05-03 08:00','2026-05-05 20:00',200,0,'upcoming','#6B3FA0','💻','48-hour hackathon solving African challenges'],
        ['Cybersecurity Seminar','seminar','IRIC Amphitheatre','Yaoundé','2026-03-20 14:00','2026-03-20 17:30',120,2500,'completed','#1A5276','🛡️','Network security for professionals'],
        ['Campus Cultural Festival','festival','AIMS Main Grounds','Buea','2026-05-20 10:00','2026-05-20 22:00',1000,0,'upcoming','#B7410E','🎭','Annual multicultural celebration'],
        ['Data Science Bootcamp','workshop','Online & On-site','Nationwide','2026-04-08 09:00','2026-04-12 17:00',60,15000,'ongoing','#117A65','📊','Intensive 5-day data science training'],
        ['Entrepreneurship Forum','forum','Hôtel Mont Fébé','Yaoundé','2026-05-12 08:00','2026-05-13 18:00',300,10000,'upcoming','#7D6608','🚀','Connecting startups with investors'],
        ['Photography Masterclass','workshop','Art Gallery Yaoundé','Yaoundé','2026-03-10 10:00','2026-03-10 16:00',30,8000,'completed','#943126','📷','Professional photography techniques'],
    ];

    $stmt = $pdo->prepare("INSERT INTO events (title,category,venue,city,start_dt,end_dt,capacity,ticket_price,status,accent_color,cover_emoji,description,created_by)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)");
    foreach ($events as $e) {
        $stmt->execute($e);
    }

    // Attendees seed
    $names = [
        'Amina Oumarou','Bertrand Nkeng','Clarisse Mbianda','David Fotso','Esther Abena',
        'François Tchouate','Grace Manga','Henri Boulou','Irène Djomkap','Jonas Nzo',
        'Karine Elong','Luc Mbida','Marie Nsangou','Nathan Biya','Olivia Tah',
        'Pascal Ondoa','Quinta Mba','Roland Ateba','Sandra Ngono','Thomas Wambo',
    ];
    $orgs  = ['AIMS Cameroon','University of Yaoundé I','Université de Douala','ENSP','SUP\'PTIC','FNE Cameroun','GIZ','Orange Cameroun','MTN Cameroon',''];
    $types = ['standard','vip','student'];
    $stats = ['pending','confirmed','cancelled'];

    $sa = $pdo->prepare("INSERT INTO attendees (event_id,full_name,email,phone,organization,ticket_type,status,checked_in)
        VALUES (?,?,?,?,?,?,?,?)");

    for ($ev = 1; $ev <= 8; $ev++) {
        $cnt = rand(6, 18);
        shuffle($names);
        for ($i = 0; $i < $cnt; $i++) {
            $name  = $names[$i % count($names)];
            $email = strtolower(str_replace([' ',"'"],['.','.'],$name)) . ($ev*10+$i) . '@mail.cm';
            $phone = '+237 6' . rand(50,99) . ' ' . rand(100,999) . ' ' . rand(100,999);
            $org   = $orgs[array_rand($orgs)];
            $type  = $types[array_rand($types)];
            $stat  = $stats[array_rand($stats)];
            $ci    = ($stat === 'confirmed' && rand(0,1)) ? 1 : 0;
            $sa->execute([$ev,$name,$email,$phone,$org,$type,$stat,$ci]);
        }
    }
}
