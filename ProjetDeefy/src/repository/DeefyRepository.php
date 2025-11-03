<?php
declare(strict_types=1);

namespace iutnc\deefy\repository;

use PDO;
use iutnc\deefy\audio\lists\Playlist;

class DeefyRepository {
    
    private PDO $pdo;
    private static ?DeefyRepository $instance = null;
    private static array $config = [];

    private function __construct(array $conf) {
        $dsn = "{$conf['driver']}:host={$conf['host']};dbname={$conf['database']};charset={$conf['charset']}";
        $this->pdo = new PDO($dsn, $conf['username'], $conf['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }

    public static function setConfig(string $file): void {
        if (!file_exists($file)) {
            throw new \Exception("Configuration file not found: {$file}");
        }
        self::$config = parse_ini_file($file);
    }

    public static function getInstance(): DeefyRepository {
        if (is_null(self::$instance)) {
            if (empty(self::$config)) {
                throw new \Exception("Configuration not set. Call setConfig() first.");
            }
            self::$instance = new DeefyRepository(self::$config);
        }
        return self::$instance;
    }

    public function getUserPlaylists(int $userId): array {
        $sql = "SELECT p.id, p.nom 
                FROM playlist p 
                INNER JOIN user2playlist u2p ON p.id = u2p.id_pl 
                WHERE u2p.id_user = :uid 
                ORDER BY p.nom ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function findPlaylistById(int $playlistId): Playlist {
        $sql = "SELECT nom FROM playlist WHERE id = :pid";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['pid' => $playlistId]);
        $data = $stmt->fetch();
        
        if (!$data) {
            throw new \Exception("Playlist not found with ID: {$playlistId}");
        }
        
        $playlist = new Playlist($data['nom']);
        $playlist->setID($playlistId);
        
        return $playlist;
    }

    public function getPlaylistTracks(int $playlistId): array {
        $sql = "SELECT t.id, t.titre, t.duree, t.artiste_album as artist, t.filename
                FROM track t
                INNER JOIN playlist2track p2t ON t.id = p2t.id_track
                WHERE p2t.id_pl = :pid
                ORDER BY p2t.no_piste_dans_liste ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['pid' => $playlistId]);
        return $stmt->fetchAll();
    }

    public function saveEmptyPlaylist(Playlist $pl, int $userId): void {
        $this->pdo->beginTransaction();
        
        try {
            $sql = "INSERT INTO playlist (nom) VALUES (:nom)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['nom' => $pl->nom]);
            
            $newId = (int)$this->pdo->lastInsertId();
            $pl->setID($newId);
            
            $sql2 = "INSERT INTO user2playlist (id_user, id_pl) VALUES (:uid, :pid)";
            $stmt2 = $this->pdo->prepare($sql2);
            $stmt2->execute(['uid' => $userId, 'pid' => $newId]);
            
            $this->pdo->commit();
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function addTrackToPlaylist(int $playlistId, int $trackId): void {
        $sql = "SELECT COALESCE(MAX(no_piste_dans_liste), 0) + 1 as next_num 
                FROM playlist2track 
                WHERE id_pl = :pid";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['pid' => $playlistId]);
        $nextNumber = $stmt->fetch()['next_num'];
        
        $sql2 = "INSERT INTO playlist2track (id_pl, id_track, no_piste_dans_liste) 
                 VALUES (:pid, :tid, :num)";
        $stmt2 = $this->pdo->prepare($sql2);
        $stmt2->execute([
            'pid' => $playlistId,
            'tid' => $trackId,
            'num' => $nextNumber
        ]);
    }

    public function getAllTracks(): array {
        $sql = "SELECT id, titre, artiste_album as artist, duree, filename 
                FROM track 
                ORDER BY titre ASC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function getHashUser(string $email): ?string {
        $sql = "SELECT passwd FROM User WHERE email = :email";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();
        
        return $result ? $result['passwd'] : null;
    }

    public function getUserIdByEmail(string $email): ?int {
        $sql = "SELECT id FROM User WHERE email = :email";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();
        
        return $result ? (int)$result['id'] : null;
    }

    public function createUser(string $email, string $hashedPassword, int $role = 1): int {
        $sql = "INSERT INTO User (email, passwd, role) VALUES (:email, :passwd, :role)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'email' => $email,
            'passwd' => $hashedPassword,
            'role' => $role
        ]);
        
        return (int)$this->pdo->lastInsertId();
    }

    public function checkEmailExists(string $email): bool {
        $sql = "SELECT COUNT(*) as cnt FROM User WHERE email = :email";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();
        
        return $result['cnt'] > 0;
    }

    public function checkPlaylistOwner(int $playlistId, int $userId): bool {
        $sql = "SELECT COUNT(*) as cnt FROM user2playlist WHERE id_pl = :pid AND id_user = :uid";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['pid' => $playlistId, 'uid' => $userId]);
        $result = $stmt->fetch();
        
        return $result['cnt'] > 0;
    }
}