<?php
namespace com\icemalta\kahuna\model;

require_once 'com/icemalta/kahuna/model/DBConnect.php';

use \PDO;
use \JsonSerializable;
use com\icemalta\kahuna\model\DBConnect;

class Product implements JsonSerializable
{
    private static $db;
    private int|string $id = 0;
    private string $serial;
    private string $name;
    private int $warranty = 0;

    public function __construct(string $serial, string $name , int $warranty,int|string $id = 0)
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $this->serial = $serial;
        $this->name = $name;
        $this->id = $id;
        $this->warranty = $warranty;
    }

    public function getId(): int
    {
        return $this->id;
    }
    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }
    public function getSerial(): string
    {
        return $this->serial;
    }
    public function setSerial(string $serial): self
    {
        $this->serial = $serial;
        return $this;
    }
    public function getName(): string
    {
        return $this->name;
    }
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }
    public function getWarranty(): int
    {
        return $this->warranty;
    }
    public function setWarranty(int $warranty): self
    {
        $this->warranty = $warranty;
        return $this;
    }

   
public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }

    public static function save(product $product): Product
    {
        if ($product->getId() === 0) {
            //new product
            $sql = 'INSERT INTO Product (serial, name, warranty) VALUES (:serial, :name, :warranty)';
            $sth = self::$db->prepare($sql);
        } else {
            //updates existing product
            $sql = 'UPDATE Product SET serial = :serial, name = :name, warranty = :warranty WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue(':id', $product->getId());
        }
        $sth->bindValue(':serial', $product->getSerial());
        $sth->bindValue(':name', $product->getName());
        $sth->bindValue(':warranty', $product->getWarranty());
        $sth->execute();

        if ($sth->rowCount() > 0 && $product->getId() === 0) {
            $product->setId(self::$db->lastInsertId());
        }
        return $product;

    }

    // public static function load(): array
    // {
    //     self::$db = DBConnect::getInstance()->getConnection();
    //     $sql = 'SELECT * FROM Product';
    //     $sth = self::$db->prepare($sql);
    //     $sth->execute();
    //     $products = $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Product(...$fields));
    //     return $products;
    // }

    public static function load(): array
{
    self::$db = DBConnect::getInstance()->getConnection();
    $sql = 'SELECT * FROM Product';
    $sth = self::$db->prepare($sql);
    $sth->execute();
    $products = $sth->fetchAll(PDO::FETCH_ASSOC);

    return array_map(function($row) {
        return new Product(
            $row['serial'],
            $row['name'],
            (int) $row['warranty'],  
            (int) $row['id']         
        );
    }, $products);
}
}