<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\ApiKey;
use App\Entity\City;
use App\Entity\Continent;
use App\Entity\Currency;
use App\Entity\Datacenter;
use App\Entity\Disk;
use App\Entity\Manufacturer;
use App\Entity\Ram;
use App\Entity\Server;
use App\Entity\ServerDisk;
use App\Entity\ServerModel;
use App\Entity\State;
use App\Entity\User;

/**
 * Builds fully wired entity graphs for tests without touching the database.
 * Identifiers, which Doctrine would normally assign on flush, are set through
 * reflection so serialisation can be asserted.
 */
final class Fixtures
{
    public static function setId(object $entity, int $id): void
    {
        $property = new \ReflectionProperty($entity, 'id');
        $property->setValue($entity, $id);
    }

    public static function adminUser(string $email = 'admin@leaseweb.test', string $passwordHash = 'hashed-password'): User
    {
        $user = new User();
        $user->setEmail($email)
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword($passwordHash);

        self::setId($user, 1);

        return $user;
    }

    /**
     * A representative server with one disk group, priced in euros and hosted
     * in Amsterdam. Storage totals 2 x 2000 GB = 4000 GB.
     */
    public static function server(int $id = 1): Server
    {
        $server = new Server();
        $server->setModel(self::model())
            ->setRamCapacity(16)
            ->setRam(self::ram('DDR3'))
            ->setDatacenter(self::datacenter(10, 'AMS', 'Amsterdam', 1))
            ->setCurrency(self::currency('EUR', '€'))
            ->setPrice('89.99');

        $disk = new ServerDisk();
        $disk->setDisk(self::disk('SATA2'))
            ->setQuantity(2)
            ->setCapacity(2000);
        $server->addDisk($disk);

        self::setId($server, $id);

        return $server;
    }

    public static function datacenter(int $id, string $cityCode, string $cityName, int $code): Datacenter
    {
        $datacenter = new Datacenter();
        $datacenter->setCity(self::city($cityCode, $cityName))
            ->setCode($code);

        self::setId($datacenter, $id);

        return $datacenter;
    }

    public static function apiKey(int $id, string $name, string $prefix, \DateTimeImmutable $createdAt): ApiKey
    {
        $apiKey = new ApiKey($name, str_repeat('a', 64), $prefix, $createdAt);
        self::setId($apiKey, $id);

        return $apiKey;
    }

    private static function model(): ServerModel
    {
        $manufacturer = new Manufacturer();
        $manufacturer->setName('Dell');

        $model = new ServerModel();
        $model->setManufacturer($manufacturer)
            ->setName('PowerEdge')
            ->setCode('R210');

        return $model;
    }

    private static function ram(string $name): Ram
    {
        return (new Ram())->setName($name);
    }

    private static function disk(string $name): Disk
    {
        return (new Disk())->setName($name);
    }

    private static function currency(string $iso, string $symbol): Currency
    {
        return (new Currency())->setISO4217($iso)->setSymbol($symbol);
    }

    private static function city(string $code, string $name): City
    {
        $continent = new Continent();
        $continent->setName('Europe');

        $state = new State();
        $state->setContinent($continent)->setName('Netherlands');

        $city = new City();
        $city->setState($state)->setCode($code)->setName($name);

        return $city;
    }
}
