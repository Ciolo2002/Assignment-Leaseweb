<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Indexes server.ram_capacity so the RAM filter can be resolved without a full
 * table scan.
 */
final class Version20260709120000 extends AbstractMigration
{

    public function getDescription(): string
    {
        return 'Add index on server.ram_capacity';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_server_ram_capacity ON server (ram_capacity)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_server_ram_capacity ON server');
    }
}