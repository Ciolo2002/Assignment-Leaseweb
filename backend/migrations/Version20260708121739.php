<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260708121739 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE city (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(3) NOT NULL, name VARCHAR(255) NOT NULL, state_id INT NOT NULL, UNIQUE INDEX UNIQ_2D5B023477153098 (code), INDEX IDX_2D5B02345D83CC1 (state_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE continent (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE currency (id INT AUTO_INCREMENT NOT NULL, iso_4217 VARCHAR(3) NOT NULL, symbol VARCHAR(10) NOT NULL, UNIQUE INDEX UNIQ_6956883F12A1B76F (iso_4217), UNIQUE INDEX UNIQ_6956883FECC836F9 (symbol), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE datacenter (id INT AUTO_INCREMENT NOT NULL, code SMALLINT NOT NULL, city_id INT NOT NULL, INDEX IDX_8477CB278BAC62AF (city_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE disk (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_C74DD025E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE manufacturer (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_3D0AE6DC5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ram (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_E7D1222F5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE server (id INT AUTO_INCREMENT NOT NULL, ram_capacity SMALLINT NOT NULL, price NUMERIC(10, 2) NOT NULL, model_id INT NOT NULL, ram_id INT NOT NULL, datacenter_id INT NOT NULL, currency_id INT NOT NULL, INDEX IDX_5A6DD5F67975B7E7 (model_id), INDEX IDX_5A6DD5F63366068 (ram_id), INDEX IDX_5A6DD5F6BD2C7FCB (datacenter_id), INDEX IDX_5A6DD5F638248176 (currency_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE server_disk (id INT AUTO_INCREMENT NOT NULL, quantity SMALLINT NOT NULL, capacity SMALLINT NOT NULL, server_id INT NOT NULL, disk_id INT NOT NULL, INDEX IDX_87F4ACE21844E6B7 (server_id), INDEX IDX_87F4ACE263B1F25 (disk_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE server_model (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(50) NOT NULL, manufacturer_id INT NOT NULL, INDEX IDX_771410D0A23B42D (manufacturer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE state (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, continent_id INT NOT NULL, UNIQUE INDEX UNIQ_A393D2FB5E237E06 (name), INDEX IDX_A393D2FB921F4C77 (continent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE city ADD CONSTRAINT FK_2D5B02345D83CC1 FOREIGN KEY (state_id) REFERENCES state (id)');
        $this->addSql('ALTER TABLE datacenter ADD CONSTRAINT FK_8477CB278BAC62AF FOREIGN KEY (city_id) REFERENCES city (id)');
        $this->addSql('ALTER TABLE server ADD CONSTRAINT FK_5A6DD5F67975B7E7 FOREIGN KEY (model_id) REFERENCES server_model (id)');
        $this->addSql('ALTER TABLE server ADD CONSTRAINT FK_5A6DD5F63366068 FOREIGN KEY (ram_id) REFERENCES ram (id)');
        $this->addSql('ALTER TABLE server ADD CONSTRAINT FK_5A6DD5F6BD2C7FCB FOREIGN KEY (datacenter_id) REFERENCES datacenter (id)');
        $this->addSql('ALTER TABLE server ADD CONSTRAINT FK_5A6DD5F638248176 FOREIGN KEY (currency_id) REFERENCES currency (id)');
        $this->addSql('ALTER TABLE server_disk ADD CONSTRAINT FK_87F4ACE21844E6B7 FOREIGN KEY (server_id) REFERENCES server (id)');
        $this->addSql('ALTER TABLE server_disk ADD CONSTRAINT FK_87F4ACE263B1F25 FOREIGN KEY (disk_id) REFERENCES disk (id)');
        $this->addSql('ALTER TABLE server_model ADD CONSTRAINT FK_771410D0A23B42D FOREIGN KEY (manufacturer_id) REFERENCES manufacturer (id)');
        $this->addSql('ALTER TABLE state ADD CONSTRAINT FK_A393D2FB921F4C77 FOREIGN KEY (continent_id) REFERENCES continent (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE city DROP FOREIGN KEY FK_2D5B02345D83CC1');
        $this->addSql('ALTER TABLE datacenter DROP FOREIGN KEY FK_8477CB278BAC62AF');
        $this->addSql('ALTER TABLE server DROP FOREIGN KEY FK_5A6DD5F67975B7E7');
        $this->addSql('ALTER TABLE server DROP FOREIGN KEY FK_5A6DD5F63366068');
        $this->addSql('ALTER TABLE server DROP FOREIGN KEY FK_5A6DD5F6BD2C7FCB');
        $this->addSql('ALTER TABLE server DROP FOREIGN KEY FK_5A6DD5F638248176');
        $this->addSql('ALTER TABLE server_disk DROP FOREIGN KEY FK_87F4ACE21844E6B7');
        $this->addSql('ALTER TABLE server_disk DROP FOREIGN KEY FK_87F4ACE263B1F25');
        $this->addSql('ALTER TABLE server_model DROP FOREIGN KEY FK_771410D0A23B42D');
        $this->addSql('ALTER TABLE state DROP FOREIGN KEY FK_A393D2FB921F4C77');
        $this->addSql('DROP TABLE city');
        $this->addSql('DROP TABLE continent');
        $this->addSql('DROP TABLE currency');
        $this->addSql('DROP TABLE datacenter');
        $this->addSql('DROP TABLE disk');
        $this->addSql('DROP TABLE manufacturer');
        $this->addSql('DROP TABLE ram');
        $this->addSql('DROP TABLE server');
        $this->addSql('DROP TABLE server_disk');
        $this->addSql('DROP TABLE server_model');
        $this->addSql('DROP TABLE state');
    }
}
