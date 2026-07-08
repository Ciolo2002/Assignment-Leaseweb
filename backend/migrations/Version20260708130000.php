<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the users table and seeds the first admin account.
 */
final class Version20260708130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users table and seed the initial admin account';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX uniq_users_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');

        // Password hash for "leaseweb_admin1234567" (bcrypt, cost 12).
        $this->addSql(<<<'SQL'
            INSERT INTO users (email, roles, password)
            VALUES (
                'leaseweb_admin@test.com',
                '["ROLE_ADMIN"]',
                '$2y$12$GtAwUhKBHWPP.ttg946KC.GQUiBYbzUkOdsZZ2zw0PRbZPdHrrzQq'
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE users');
    }
}
