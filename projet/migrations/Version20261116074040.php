<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116074040 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Booking calendars and their bookings, stored as records of the infrastructure (episode 18)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE booking_calendar (listing_id UUID NOT NULL, PRIMARY KEY (listing_id))');
        $this->addSql('CREATE TABLE booking (id UUID NOT NULL, listing_id UUID NOT NULL, starts_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, ends_at TIMESTAMP(0) WITH TIME ZONE NOT NULL, status VARCHAR(16) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_E00CEDDED4619D1A ON booking (listing_id)');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDED4619D1A FOREIGN KEY (listing_id) REFERENCES booking_calendar (listing_id) NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE booking');
        $this->addSql('DROP TABLE booking_calendar');
    }
}
