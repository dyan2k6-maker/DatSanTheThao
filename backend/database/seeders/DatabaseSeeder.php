<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            VoucherSeeder::class,
            CourtSeeder::class,
            BookingSeeder::class,
            BlockedSlotSeeder::class,
            ReviewSeeder::class,
            TournamentSeeder::class,
            UserNotificationSeeder::class,
            ComplaintSeeder::class,
            SettlementSeeder::class,
            AnnouncementSeeder::class,
        ]);
    }
}
