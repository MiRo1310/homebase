<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261218141623 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE os_version_support (id INT AUTO_INCREMENT NOT NULL, os_id VARCHAR(50) NOT NULL, name VARCHAR(50) NOT NULL, code_name VARCHAR(50) DEFAULT NULL, eol_from DATE DEFAULT NULL, release_date DATE NOT NULL, is_lts TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_AC2C94CA3DCA04D15E237E06 (os_id, name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE os_version_support');
    }
}
