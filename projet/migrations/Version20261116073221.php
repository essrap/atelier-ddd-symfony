<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261116073221 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Listings, stored as records of the infrastructure (episode 18)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE listing (id UUID NOT NULL, title TEXT NOT NULL, daily_price_minor_amount INT NOT NULL, daily_price_currency VARCHAR(3) NOT NULL, deposit_minor_amount INT NOT NULL, deposit_currency VARCHAR(3) NOT NULL, status VARCHAR(16) NOT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE listing');
    }
}
