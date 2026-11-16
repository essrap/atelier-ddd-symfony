<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The schedule of each listing, a read model projected from the booking events (episode 24)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE listing_schedule_entry (booking_id UUID NOT NULL, listing_id UUID NOT NULL, starts_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, ends_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, status VARCHAR(16) NOT NULL, booked_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, cancelled_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, PRIMARY KEY (booking_id))');
        $this->addSql('CREATE INDEX listing_schedule_entry_listing ON listing_schedule_entry (listing_id, starts_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE listing_schedule_entry');
    }
}
