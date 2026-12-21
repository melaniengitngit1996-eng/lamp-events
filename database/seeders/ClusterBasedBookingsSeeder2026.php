<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClusterBasedBookingsSeeder2026 extends Seeder
{
    public function run(): void
    {
        $registrations = DB::table('registrations')
            ->where('custom_fields->venue', 'Cluster Based Satellite')
            ->where('registration_type', 'Member')
            ->get();

        $total = 0;
        $member_count = 0;

        $this->command->info('Starting Cluster Based Satellite Member Bookings Seeder...');
        $this->command->info("Found {$registrations->count()} registrations.");

        foreach ($registrations as $registration) {
            $slot_ids = [31, 32, 33, 34];

            $bookings = [];

            foreach ($slot_ids as $slot_id) {
                $bookings[] = [
                    'event_id' => 12,
                    'registration_id' => $registration->id,
                    'venue' => 'Cluster Based Satellite',
                    'slot_id' => $slot_id,
                    'local_church' => $registration->local_church,
                    'status' => $registration->booking_status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('bookings')->insert($bookings);

            $total += count($bookings);
            $member_count++;

            $this->command->line(
                "Processed Registration ID: {$registration->id} | UUID: {$registration->uuid} | Name: {$registration->fullname} ({$registration->registration_type})"
            );
        }

        $this->command->newLine();
        $this->command->info('Cluster Based Satellite Guest Bookings Seeder Completed!');
        $this->command->table(
            ['Description', 'Count'],
            [
                ['Total Registrations', $registrations->count()],
                ['Member Registrations', $member_count],
                ['Total Bookings Inserted', $total],
            ]
        );
    }
}
