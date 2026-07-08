<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;


/**
 * Seeds the reference geography: continents, currencies, states and cities,
 * wiring the state -> continent and city -> state foreign keys.
 */
final class Version20260708150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Seed continents, currencies, states and cities';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO continent (name) VALUES ('Africa'), ('Antarctica'), ('Asia'), ('Europe'), ('North America'), ('Oceania'), ('South America')");

        $this->addSql("INSERT INTO currency (iso_4217, symbol) VALUES ('EUR', '€'), ('USD', '$'), ('SGD', 'S$')");

        $this->addSql(<<<'SQL'
            INSERT INTO state (name, continent_id) VALUES
                ('United States', (SELECT id FROM continent WHERE name = 'North America')),
                ('Netherlands', (SELECT id FROM continent WHERE name = 'Europe')),
                ('Germany', (SELECT id FROM continent WHERE name = 'Europe')),
                ('Singapore', (SELECT id FROM continent WHERE name = 'Asia')),
                ('Hong Kong', (SELECT id FROM continent WHERE name = 'Asia'))
            SQL);

        $this->addSql(<<<'SQL'
            INSERT INTO city (name, code, state_id) VALUES
                ('Washington D.C.', 'WDC', (SELECT id FROM state WHERE name = 'United States')),
                ('San Francisco', 'SFO', (SELECT id FROM state WHERE name = 'United States')),
                ('Dallas', 'DAL', (SELECT id FROM state WHERE name = 'United States')),
                ('Amsterdam', 'AMS', (SELECT id FROM state WHERE name = 'Netherlands')),
                ('Frankfurt', 'FRA', (SELECT id FROM state WHERE name = 'Germany')),
                ('Singapore', 'SIN', (SELECT id FROM state WHERE name = 'Singapore')),
                ('Hong Kong', 'HKG', (SELECT id FROM state WHERE name = 'Hong Kong'))
            SQL);
    }


    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM city WHERE code IN ('WDC', 'SFO', 'DAL', 'AMS', 'FRA', 'SIN', 'HKG')");
        $this->addSql("DELETE FROM state WHERE name IN ('United States', 'Netherlands', 'Germany', 'Singapore', 'Hong Kong')");
        $this->addSql("DELETE FROM currency WHERE iso_4217 IN ('EUR', 'USD', 'SGD')");
        $this->addSql("DELETE FROM continent WHERE name IN ('Africa', 'Antarctica', 'Asia', 'Europe', 'North America', 'Oceania', 'South America')");
    }
}