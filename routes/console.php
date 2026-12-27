<?php

use App\Enums\BookingStatus;
use App\Models\Registration;
use App\Enums\AttendingOption;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationType;
use App\Notifications\Registered;
use App\Notifications\Reminder;
use App\Notifications\Rebooked;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

/* run `php artisan send-out-event-reminder 7` */

Artisan::command('send-out-event-reminder {event_id?}', function () {
    $this->comment('---------------------------------- ' . \Carbon\Carbon::today() . ' ---------------------------------');
    $eventId = $this->argument('event_id');

    $registrations = Registration::where('event_id', $eventId)->whereIn('attending_option', [
        AttendingOption::Hybrid,
        AttendingOption::Physical
    ])->get();

    foreach ($registrations as $registration) {
        $email = trim((string) $registration->email);

        // Skip if empty or doesn't contain @
        if ($email === '' || strpos($email, '@') === false) {
            $this->comment("{$registration->id} - reminder not sent for {$registration->fullname} - [invalid email] {$email}");
            continue;
        }

        // Validate format properly
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->comment("{$registration->id} - reminder not sent for {$registration->fullname} - [invalid format] {$email}");
            continue;
        }

        try {
            Notification::route('mail', [$email => $registration->fullname])
                ->notify(new Reminder($registration));

            $this->comment("{$registration->id} - sent reminder to {$registration->fullname} - {$email}");
        } catch (\Throwable $e) {
            $this->comment("{$registration->id} - failed to send reminder to {$registration->fullname} - {$email}");
        }
    }
    $this->comment('---------------------------------- end ---------------------------------');
});

/* run `php artisan send-out-payment-reminder 7` */
/* run `php artisan send-out-payment-reminder 7 321` */
Artisan::command('send-out-payment-reminder {event_id?} {last_id?}', function () {
    $this->comment(
        '---------------------------------- ' . \Carbon\Carbon::today() . ' ---------------------------------'
    );

    $eventId = $this->argument('event_id');
    $lastId = $this->argument('last_id');

    $query = Registration::with('bookings', 'bookings.slot')
        ->withSum('payments', 'amount')
        ->where('event_id', $eventId)
        ->whereIn('payment_status', [
            PaymentStatus::Unsettled,
            PaymentStatus::Partial
        ]);

    // If last_id is provided, only get registrations
    // with an ID greater than the last sent ID.
    if ($lastId !== null) {
        $query->where('id', '>', $lastId);
    }

    $registrations = $query
        ->orderBy('id')
        ->get();

    foreach ($registrations as $registration) {
        $email = trim((string) $registration->email);

        // Skip if empty or doesn't contain @
        if ($email === '' || strpos($email, '@') === false) {
            $this->comment(
                "{$registration->id} - reminder not sent for {$registration->fullname} - [invalid email] {$email}"
            );
            continue;
        }

        // Validate format properly
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->comment(
                "{$registration->id} - reminder not sent for {$registration->fullname} - [invalid format] {$email}"
            );
            continue;
        }

        try {
            Notification::route('mail', [$email => $registration->fullname])
                ->notify(new Registered($registration));

            $this->comment(
                "{$registration->id} - sent reminder to {$registration->fullname} - {$email}"
            );
        } catch (\Throwable $e) {
            $this->comment(
                "{$registration->id} - failed to send reminder to {$registration->fullname} - {$email}"
            );

            $this->comment("Message: " . $e->getMessage());
            $this->comment("File: " . $e->getFile());
            $this->comment("Line: " . $e->getLine());
        }
    }

    $this->comment('---------------------------------- end ---------------------------------');
});

/* run `php artisan send-out-event-reminder-online 7` */
Artisan::command('send-out-event-reminder-online {event_id?} {registration_id?}', function () {
    $this->comment('---------------------------------- ' . \Carbon\Carbon::today() . ' ---------------------------------');
    $eventId = $this->argument('event_id');
    $registrationId = $this->argument('registration_id');
    if ($registrationId) {
        $registration = Registration::where('id', $registrationId)->first();


        try {
            Notification::route('mail', [
                $registration->email => $registration->fullname,
            ])->notify(new Reminder($registration));

            $this->comment("{$registration->id} - sent reminder to {$registration->fullname} - {$registration->email}");
        } catch (\Throwable $e) {
            $this->comment("{$registration->id} - failed to send reminder to {$registration->fullname} - {$email}");
        }
    } else {
        $registrations = Registration::where('event_id', $eventId)->where('attending_option', AttendingOption::Online)->get();

        foreach ($registrations as $registration) {
            $email = trim((string) $registration->email);

            // Skip if empty or doesn't contain @
            if ($email === '' || strpos($email, '@') === false) {
                $this->comment("{$registration->id} - reminder not sent for {$registration->fullname} - [invalid email] {$email}");
                continue;
            }

            // Validate format properly
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->comment("{$registration->id} - reminder not sent for {$registration->fullname} - [invalid format] {$email}");
                continue;
            }

            try {
                Notification::route('mail', [$email => $registration->fullname])
                    ->notify(new Reminder($registration));

                $this->comment("{$registration->id} - sent reminder to {$registration->fullname} - {$email}");
            } catch (\Throwable $e) {
                $this->comment("{$registration->id} - failed to send reminder to {$registration->fullname} - {$email}");
            }
        }
    }

    $this->comment('---------------------------------- end ---------------------------------');
});

/* run `php artisan cancel-bookings 1` */
Artisan::command('cancel-bookings {event_id?}', function () {
    $eventId = $this->argument('event_id');
    $date = \Carbon\Carbon::today()->subDays(7);
    $this->comment('---------------------------------- ' . $date . ' ---------------------------------');
    \Log::info('---------------------------------- ' . $date . ' ---------------------------------');

    // get all registrations that have not been paid for more than seven days since they were booked
    $registrations = Registration::withSum('payments', 'amount')->where('event_id', $eventId)->where('booked_date', '<=', $date)->where('booking_status', BookingStatus::Pending)->get();

    foreach ($registrations as $registration) {
        if (floatval($registration->can_book_rate) > floatval($registration->payments_sum_amount)) {
            $registration->bookings()->update([
                'status' => BookingStatus::Cancelled
            ]);

            $registration->update([
                'booking_status' => BookingStatus::Cancelled
            ]);

            $registration = Registration::with('bookings', 'bookings.slot')->withSum('payments', 'amount')->find($registration->id);

            if ($registration->email) {
                Notification::route('mail', [
                    $registration->email => $registration->fullname,
                ])->notify(new Registered($registration));
            }

            $registration->updateBookingActivities($registration, $registration->booking_activities, array('<b>System:</b> Booking cancelled due to unsettled payment.'));

            \Log::info('[' . $registration->uuid . '] ' . $registration->fullname . '\'s booking is now cancelled. Date Booked: ' . $registration->booked_date);
            $this->comment('[' . $registration->uuid . '] ' . $registration->fullname . '\'s booking is now cancelled. Date Booked: ' . $registration->booked_date);
        }
    }

    if (count($registrations) === 0) {
        $this->comment('No expired booking found.');
        \Log::info('No expired booking found.');
    }
})->purpose('Booking cancellation for unsettled registrations');

/* run `php artisan rebook-to-online-unsettled-bookings 1` */
Artisan::command('rebook-to-online-unsettled-bookings {event_id?}', function () {
    $eventId = $this->argument('event_id');

    $registrations = Registration::with('bookings')->where('event_id', $eventId)->where('payment_status', PaymentStatus::Partial)->where('attending_option', AttendingOption::Physical)->where('rate', 900)->get();

    // $registrations = Registration::with('bookings')->where('event_id', $eventId)->where('id', 4)->get();

    foreach ($registrations as $registration) {
        $registration->bookings()->delete();

        $registration->update([
            'rate' => 100,
            'can_book_rate' => 100,
            'attending_option' => AttendingOption::Online
        ]);

        $registration->updateActivities($registration, $registration->activities, array(
            'Tagged to online due to unsettled balance'
        ));

        $customFields = $registration->custom_fields;
        $customFields['venue'] = null;
        $registration->custom_fields = $customFields;
        $registration->save();

        $email = $registration->email;

        try {
            Notification::route('mail', [$registration->email => $registration->fullname])
                ->notify(new Rebooked($registration));

            $this->comment("{$registration->id} - sent reminder to {$registration->fullname} - {$email}");
        } catch (\Throwable $e) {
            $this->comment("{$registration->id} - failed to send reminder to {$registration->fullname} - {$email}");
        }

        \Log::info('[' . $registration->uuid . '] ' . $registration->fullname . '\'s booking is not yet settled. Date Booked: ' . $registration->booked_date);
        $this->comment('[' . $registration->uuid . '] ' . $registration->fullname . '\'s booking is not yet settled. Date Booked: ' . $registration->booked_date);
    }

    if (count($registrations) === 0) {
        $this->comment('No expired booking found.');
        \Log::info('No expired booking found.');
    }
});

/* run `php artisan book-online-attendees 1` */
Artisan::command('book-online-attendees {event_id}', function () {
    $eventId = $this->argument('event_id');

    $registrations = Registration::where('attending_option', AttendingOption::Online)
        ->where('registration_type', RegistrationType::Member)
        ->get();

    $slots = [28, 29, 30];

    $bookingCount = 0;

    foreach ($registrations as $registration) {
        DB::transaction(function () use ($registration, $slots, $eventId, &$bookingCount) {

            // Create new bookings
            foreach ($slots as $slotId) {
                $registration->bookings()->create([
                    'slot_id' => $slotId,
                    'event_id' => $eventId,
                    'local_church' => $registration->local_church,
                    'status' => BookingStatus::Confirmed,
                    'venue' => AttendingOption::Online,
                ]);

                $bookingCount++;
            }

            // Update activity log
            $registration->updateActivities(
                $registration,
                $registration->activities,
                [
                    'Added the ability for attendees with online bookings to check in.'
                ]
            );

            // Update custom fields
            $customFields = $registration->custom_fields ?? [];
            $customFields['venue'] = 'Online';

            $registration->custom_fields = $customFields;
            $registration->save();
        });
    }

    $this->info("Successfully created {$bookingCount} bookings for {$registrations->count()} registrations.");
});

/* run `php artisan book-online-attendees 1` */
Artisan::command('book-online-attendees-guests {event_id}', function () {
    $eventId = $this->argument('event_id');

    $registrations = Registration::where('attending_option', AttendingOption::Online)
        ->where('registration_type', RegistrationType::Guest)
        ->whereNotIn('id', [5, 199, 200, 732, 982, 1588])
        ->get();

    $slots = [32, 33, 34];

    $bookingCount = 0;

    foreach ($registrations as $registration) {
        DB::transaction(function () use ($registration, $slots, $eventId, &$bookingCount) {

            // Create new bookings
            foreach ($slots as $slotId) {
                $registration->bookings()->create([
                    'slot_id' => $slotId,
                    'event_id' => $eventId,
                    'local_church' => $registration->local_church,
                    'status' => BookingStatus::Confirmed,
                    'venue' => AttendingOption::Online,
                ]);

                $bookingCount++;
            }

            // Update activity log
            $registration->updateActivities(
                $registration,
                $registration->activities,
                [
                    'Added the ability for attendees with online bookings to check in.'
                ]
            );

            // Update custom fields
            $customFields = $registration->custom_fields ?? [];
            $customFields['venue'] = 'Online';

            $registration->custom_fields = $customFields;
            $registration->save();
        });
    }

    $this->info("Successfully created {$bookingCount} bookings for {$registrations->count()} registrations.");
});

Artisan::command('rebook-to-sattelite-unsettled-bookings {event_id?}', function () {
    $eventId = $this->argument('event_id');

    $registrations = Registration::with('bookings')
        ->whereIn('id', [
            213,
            214,
            360,
            361,
            362,
            426,
            532,
            533,
            553,
            571,
            605,
            606,
            664,
            673,
            676,
            731,
            786,
            812,
            849,
            856,
            951,
            955,
            983,
            984,
            992,
            993,
            1023,
            1026,
            1027,
            1124,
            1125,
            1208,
            1590,
            1747,
        ])
        ->get();

    // $registrations = Registration::with('bookings')->where('event_id', $eventId)->where('id', 4)->get();

    foreach ($registrations as $registration) {
        $registration->bookings()->delete();

        $registration->update([
            'rate' => 100,
            'can_book_rate' => 100,
            'attending_option' => AttendingOption::Physical
        ]);

        $registration->updateActivities($registration, $registration->activities, array(
            'Tagged to sattelite due to unsettled balance'
        ));

        $customFields = $registration->custom_fields;
        $customFields['venue'] = 'Local Church';
        $registration->custom_fields = $customFields;
        $registration->save();

        $email = $registration->email;

        try {
            Notification::route('mail', [$registration->email => $registration->fullname])
                ->notify(new Rebooked($registration));

            $this->comment("{$registration->id} - sent reminder to {$registration->fullname} - {$email}");
        } catch (\Throwable $e) {
            $this->comment("{$registration->id} - failed to send reminder to {$registration->fullname} - {$email}");
        }

        \Log::info('[' . $registration->uuid . '] ' . $registration->fullname . '\'s booking is not yet settled. Date Booked: ' . $registration->booked_date);
        $this->comment('[' . $registration->uuid . '] ' . $registration->fullname . '\'s booking is not yet settled. Date Booked: ' . $registration->booked_date);
    }

    if (count($registrations) === 0) {
        $this->comment('No expired booking found.');
        \Log::info('No expired booking found.');
    }
});

Artisan::command('visayas-online-to-satellite {event_id?}', function () {
    $eventId = $this->argument('event_id');

    $registrations = Registration::with(['bookings', 'payments'])
        ->where('event_id', $eventId)
        ->whereIn('local_church', ['Hinigaran', 'Bacolod', 'Granada'])
        ->where('attending_option', AttendingOption::Online)
        ->get();

    foreach ($registrations as $registration) {
        $registration->bookings()->delete();

        $registration->update([
            'attending_option' => AttendingOption::Physical,
        ]);

        $registration->updateActivities(
            $registration,
            $registration->activities,
            [
                'Visayas brethren tagging from online to satellite',
            ]
        );

        $customFields = $registration->custom_fields;
        $customFields['venue'] = 'Local Church';
        $registration->custom_fields = $customFields;

        $balance = (float) $registration->rate;
        $totalAmountPaid = (float) $registration->payments->sum('amount');
        $hasPayments = $registration->payments->isNotEmpty();

        $balance -= $totalAmountPaid;

        if ($balance <= 0.0 && $hasPayments) {
            $registration->payment_status = PaymentStatus::Paid;

            $this->comment(
                '[' . $registration->uuid . '] ' .
                    $registration->fullname .
                    '\'s booking is marked as paid. ' .
                    $registration->booked_date
            );
        }

        $registration->save();

        $this->comment(
            '[' . $registration->uuid . '] ' .
                $registration->fullname .
                '\'s booking is set to satellite. Date Booked: ' .
                $registration->booked_date
        );
    }
});
