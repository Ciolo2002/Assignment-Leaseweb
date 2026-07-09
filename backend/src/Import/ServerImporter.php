<?php

namespace App\Import;

use App\Entity\City;
use App\Entity\Currency;
use App\Entity\Datacenter;
use App\Entity\Disk;
use App\Entity\Manufacturer;
use App\Entity\Ram;
use App\Entity\Server;
use App\Entity\ServerDisk;
use App\Entity\ServerModel;
use Doctrine\ORM\EntityManagerInterface;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Reads a servers spreadsheet and persists one Server (with its disks) per row.
 * Reference rows (manufacturer, model, ram type, disk type, datacenter) are
 * resolved through in-memory caches so each distinct value is stored only once.
 * A row that cannot be parsed is skipped and reported; the rest still import.
 */
final class ServerImporter implements ServerImporterInterface
{
    /** @var array<string, Manufacturer> */
    private array $manufacturers = [];
    /** @var array<string, ServerModel> */
    private array $models = [];
    /** @var array<string, Ram> */
    private array $rams = [];
    /** @var array<string, Disk> */
    private array $disks = [];
    /** @var array<string, Datacenter> */
    private array $datacenters = [];
    /** @var array<string, Currency> */
    private array $currencies = [];
    /** @var array<string, City> */
    private array $cities = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ServerRowParser $parser,
    ) {
    }

    public function import(string $path): ImportResult
    {
        $this->preloadCaches();

        $result = new ImportResult();
        $reader = new Reader();
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rowNumber = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    ++$rowNumber;
                    $cells = $row->toArray();

                    if (1 === $rowNumber || $this->isEmptyRow($cells)) {
                        continue;
                    }

                    try {
                        $this->importRow($cells);
                        $result->recordImported();
                    } catch (\RuntimeException $exception) {
                        $result->recordError($rowNumber, $exception->getMessage());
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        $this->entityManager->flush();

        return $result;
    }

    /**
     * @param array<int, mixed> $cells
     */
    private function importRow(array $cells): void
    {
        $parsed = $this->parser->parse($cells);

        $currency = $this->currencies[$parsed->currencySymbol]
            ?? throw new \RuntimeException(sprintf('unknown currency "%s".', $parsed->currencySymbol));
        $city = $this->cities[$parsed->cityCode]
            ?? throw new \RuntimeException(sprintf('unknown city code "%s".', $parsed->cityCode));

        $manufacturer = $this->resolveManufacturer($parsed->manufacturerName);

        $server = new Server();
        $server->setModel($this->resolveModel($manufacturer, $parsed->modelName, $parsed->modelCode));
        $server->setRamCapacity($parsed->ramCapacityGb);
        $server->setRam($this->resolveRam($parsed->ramType));
        $server->setDatacenter($this->resolveDatacenter($city, $parsed->datacenterCode));
        $server->setCurrency($currency);
        $server->setPrice($parsed->price);

        foreach ($parsed->disks as $parsedDisk) {
            $serverDisk = new ServerDisk();
            $serverDisk->setDisk($this->resolveDisk($parsedDisk->type));
            $serverDisk->setQuantity($parsedDisk->quantity);
            $serverDisk->setCapacity($parsedDisk->capacityGb);
            $server->addDisk($serverDisk);
            $this->entityManager->persist($serverDisk);
        }

        $this->entityManager->persist($server);
    }

    private function resolveManufacturer(string $name): Manufacturer
    {
        if (!isset($this->manufacturers[$name])) {
            $manufacturer = (new Manufacturer())->setName($name);
            $this->entityManager->persist($manufacturer);
            $this->manufacturers[$name] = $manufacturer;
        }

        return $this->manufacturers[$name];
    }

    private function resolveModel(Manufacturer $manufacturer, string $name, string $code): ServerModel
    {
        $key = $manufacturer->getName().'|'.$code;

        if (!isset($this->models[$key])) {
            $model = new ServerModel();
            $model->setManufacturer($manufacturer);
            $model->setName($name);
            $model->setCode($code);
            $this->entityManager->persist($model);
            $this->models[$key] = $model;
        }

        return $this->models[$key];
    }

    private function resolveRam(string $type): Ram
    {
        if (!isset($this->rams[$type])) {
            $ram = (new Ram())->setName($type);
            $this->entityManager->persist($ram);
            $this->rams[$type] = $ram;
        }

        return $this->rams[$type];
    }

    private function resolveDisk(string $type): Disk
    {
        if (!isset($this->disks[$type])) {
            $disk = (new Disk())->setName($type);
            $this->entityManager->persist($disk);
            $this->disks[$type] = $disk;
        }

        return $this->disks[$type];
    }

    private function resolveDatacenter(City $city, int $code): Datacenter
    {
        $key = $city->getCode().'|'.$code;

        if (!isset($this->datacenters[$key])) {
            $datacenter = new Datacenter();
            $datacenter->setCity($city);
            $datacenter->setCode($code);
            $this->entityManager->persist($datacenter);
            $this->datacenters[$key] = $datacenter;
        }

        return $this->datacenters[$key];
    }

    private function preloadCaches(): void
    {
        foreach ($this->entityManager->getRepository(Currency::class)->findAll() as $currency) {
            $this->currencies[(string) $currency->getSymbol()] = $currency;
        }
        foreach ($this->entityManager->getRepository(City::class)->findAll() as $city) {
            $this->cities[(string) $city->getCode()] = $city;
        }
        foreach ($this->entityManager->getRepository(Manufacturer::class)->findAll() as $manufacturer) {
            $this->manufacturers[(string) $manufacturer->getName()] = $manufacturer;
        }
        foreach ($this->entityManager->getRepository(Ram::class)->findAll() as $ram) {
            $this->rams[(string) $ram->getName()] = $ram;
        }
        foreach ($this->entityManager->getRepository(Disk::class)->findAll() as $disk) {
            $this->disks[(string) $disk->getName()] = $disk;
        }
        foreach ($this->entityManager->getRepository(ServerModel::class)->findAll() as $model) {
            $this->models[$model->getManufacturer()->getName().'|'.$model->getCode()] = $model;
        }
        foreach ($this->entityManager->getRepository(Datacenter::class)->findAll() as $datacenter) {
            $this->datacenters[$datacenter->getCity()->getCode().'|'.$datacenter->getCode()] = $datacenter;
        }
    }

    /**
     * @param array<int, mixed> $cells
     */
    private function isEmptyRow(array $cells): bool
    {
        for ($i = 0; $i < 5; ++$i) {
            if (isset($cells[$i]) && '' !== trim((string) $cells[$i])) {
                return false;
            }
        }

        return true;
    }
}
