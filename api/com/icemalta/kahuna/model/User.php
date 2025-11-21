<?php
namespace com\icemalta\kahuna\model;

require_once 'com/icemalta/kahuna/model/DBConnect.php';

use \PDO;
use \JsonSerializable;
use com\icemalta\kahuna\model\DBConnect;

class User implements JsonSerializable
{
    private static $db;
    private int $id;
    private string $email;
    private string $password;
    private string $role = 'client'; // default

    public function __construct(string $email, string $password, ?string $role = 'client', ?int $id = 0)
    {
        $this->email = $email;
        $this->password = $password;
        $this->role = $role;
        $this->id = $id;
        self::$db = DBConnect::getInstance()->getConnection();
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'role' => $this->role
        ];
    }

    public static function save(User $user): User
    {
        $hashed = password_hash($user->password, PASSWORD_DEFAULT);

        if ($user->getId() === 0) {
            // New User
            $sql = 'INSERT INTO users (email, password, role) VALUES (:email, :password, :role)';
            $sth = self::$db->prepare($sql);
        } else {
            // Updating an existing user
            $sql = 'UPDATE users SET email = :email, password = :password, role = :role WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue('id', $user->getId());
        }

        $sth->bindValue('email', $user->getEmail());
        $sth->bindValue('password', $hashed);
        $sth->bindValue('role', $user->getRole());
        $sth->execute();

        if ($sth->rowCount() > 0 && $user->getId() === 0) {
            $user->setId(self::$db->lastInsertId());
        }

        return $user;
    }

    public static function authenticate(string $email, string $password): ?User
    {
        self::$db = DBConnect::getInstance()->getConnection();
    
        $sql = 'SELECT * FROM users WHERE email = :email';
        $sth = self::$db->prepare($sql);
        $sth->bindValue(':email', $email);
        $sth->execute();
    
        $result = $sth->fetch(PDO::FETCH_OBJ);
    
        if ($result && password_verify($password, $result->password)) {
            return new User(
                $result->email,
                $password,  
                $result->role,
                $result->id
            );
        }
    
        return null;
    }

    public static function delete(User $user): bool
    {
        $sql = 'DELETE FROM users WHERE id = :id';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('id', $user->getId());
        $sth->execute();
        return $sth->rowCount() > 0;
    }

    // ---------- Getters & Setters ----------
    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;
        return $this;
    }
}