<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocalChurchBookingsSeeder2026 extends Seeder
{
    public function run(): void
    {
        $registrations = DB::table('registrations')
            ->where('custom_fields->venue', 'Local Church')
            ->where('registration_type', 'Member')
            ->get();

        $total = 0;
        $member_count = 0;
        $guest_count = 0;

        $this->command->info('Starting Local Church Bookings Seeder...');
        $this->command->info("Found {$registrations->count()} registrations.");

        foreach ($registrations as $registration) {
            $slot_ids = $registration->registration_type === 'Member'
                ? [27, 28, 29, 30]
                : [31, 32, 33, 34];

            $bookings = [];

            foreach ($slot_ids as $slot_id) {
                $bookings[] = [
                    'event_id' => 12,
                    'registration_id' => $registration->id,
                    'venue' => 'Local Church',
                    'slot_id' => $slot_id,
                    'local_church' => $registration->local_church,
                    'status' => $registration->booking_status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('bookings')->insert($bookings);

            $total += count($bookings);

            if ($registration->registration_type === 'Member') {
                $member_count++;
            } else {
                $guest_count++;
            }

            $this->command->line(
                "Processed Registration ID: {$registration->id} | UUID: {$registration->uuid} | Name: {$registration->fullname} ({$registration->registration_type})"
            );
        }

        $this->command->newLine();
        $this->command->info('Local Church Bookings Seeder Completed!');
        $this->command->table(
            ['Description', 'Count'],
            [
                ['Total Registrations', $registrations->count()],
                ['Member Registrations', $member_count],
                ['Guest Registrations', $guest_count],
                ['Total Bookings Inserted', $total],
            ]
        );
    }
}
