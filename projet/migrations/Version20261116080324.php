<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116080324 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A version number on each booking calendar, for optimistic locking (episode 19)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking_calendar ADD version INT DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking_calendar DROP version');
    }
}
