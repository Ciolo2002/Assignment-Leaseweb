<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the api_keys table.
 */
final class Version20260708140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create api_keys table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE api_keys (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, token_hash VARCHAR(64) NOT NULL, token_prefix VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', UNIQUE INDEX uniq_api_keys_token_hash (token_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE api_keys');
    }
}
