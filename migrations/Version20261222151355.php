<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222151355 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE log ADD count INT NOT NULL, ADD last_seen_at DATETIME DEFAULT NULL');
        $this->addSql('UPDATE log SET last_seen_at = created_at');
        $this->addSql('ALTER TABLE log MODIFY last_seen_at DATETIME NOT NULL');
        $this->addSql('CREATE INDEX idx_log_last_seen_at ON log (last_seen_at)');
        $this->addSql('UPDATE log SET count = 1');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_log_last_seen_at ON log');
        $this->addSql('ALTER TABLE log DROP count, DROP last_seen_at');
    }
}
