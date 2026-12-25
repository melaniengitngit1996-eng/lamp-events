<?php

namespace App\Http\Controllers;

use App\Enums\AttendingOption;
use App\Enums\AttendanceType;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Attendance;
use App\Models\Booking;
use App\Models\Registration;
use App\Models\Event;
use App\Models\Slots;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\ExportAttendance;
use PhpParser\Node\Expr\Cast\Object_;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth', ['except' => ['index', 'show', 'store']]);
    }

    public function all(Event $event, Request $request)
    {
        $search = json_decode($request->search);

        $attendances = Attendance::with('registration', 'slot', 'booking')->where('event_id', $event->id);

        if ($search->registration_type) {
            $attendances = $attendances->whereRelation('registration', 'registration_type', '=', $search->registration_type);
        }

        if ($search->local_church) {
            $attendances = $attendances->whereRelation('registration', 'local_church', '=', $search->local_church);
        }

        if ($search->keyword) {
            $attendances = $attendances->whereRelation('registration', 'fullname', 'LIKE', "%$search->keyword%")
                ->orWhereRelation('registration', 'uuid', 'LIKE', "%$search->keyword%");
        }

        return $attendances->paginate(10);
    }

    public function index(Event $event, Request $request)
    {
        $local_churches = explode(',', env('LOCAL_CHURCHES'));

        $allowed = $event->allowed_for_attendance_default;

        if ($request->allowed) {
            $allowed = $request->allowed;
        }

        $allowed = array_filter(explode(',', $allowed), fn($v) => $v !== '');

        if (count($allowed) == 0) {
            die('A problem occured, please contact the administration. (Error 404: Allowed attending option not found.)');
        }

        $venue = '';

        if ($request->venue) {
            $venue = $request->venue;
        }

        if (empty($venue)) {
            die('A problem occured, please contact the administration. (Error 404: Event venue not found.)');
        }

        if ($venue == 'NULL') {
            $venue = NULL;
        }

        $slot = Slots::where('registration_type', 'Member')
            ->where('id', $event->active_member_slot_id)
            ->first();

        $attendance_count = [];

        if ($slot) {
            $count = [];

            $member = Slots::where('id', $event->active_member_slot_id)
                ->where('registration_type', 'Member')
                ->first();

            $guest = Slots::where('id', $event->active_guest_slot_id)
                ->where('registration_type', 'Guest')
                ->first();

            foreach ($local_churches as $local_church) {
                $getBookedCount = function ($slotId) use ($local_church, $venue) {
                    $query = DB::table('bookings')
                        ->where('local_church', $local_church)
                        ->where('slot_id', $slotId)
                        ->where('status', BookingStatus::Confirmed);

                    if ($venue === null) {
                        $query->whereNull('venue');
                    } else {
                        $query->where('venue', $venue);
                    }

                    return $query->count();
                };

                $getAttendanceCount = function ($slotId, $crossVenue = false) use (
                    $local_church,
                    $venue,
                    $event
                ) {
                    $query = DB::table('attendances as a')
                        ->join('bookings as b', 'b.id', '=', 'a.booking_id')
                        ->where('a.event_id', $event->id)
                        ->where('a.local_church', $local_church)
                        ->where('a.slot_id', $slotId)
                        ->where('b.status', BookingStatus::Confirmed);

                    // Actual attendance venue
                    if ($venue === null) {
                        $query->whereNull('a.venue');
                    } else {
                        $query->where('a.venue', $venue);
                    }

                    // Original booking venue
                    if ($crossVenue) {
                        $query->where(function ($q) use ($venue) {
                            if ($venue === null) {
                                $q->whereNotNull('b.venue');
                            } else {
                                $q->whereNull('b.venue')
                                    ->orWhere('b.venue', '!=', $venue);
                            }
                        });
                    } else {
                        if ($venue === null) {
                            $query->whereNull('b.venue');
                        } else {
                            $query->where('b.venue', $venue);
                        }
                    }

                    return $query->distinct()->count('a.id');
                };

                $memberAttended = $member
                    ? $getAttendanceCount($member->id)
                    : 0;

                $guestAttended = $guest
                    ? $getAttendanceCount($guest->id)
                    : 0;

                $memberCrossVenue = $member
                    ? $getAttendanceCount($member->id, true)
                    : 0;

                $guestCrossVenue = $guest
                    ? $getAttendanceCount($guest->id, true)
                    : 0;

                $array = [
                    'local_church' => $local_church,

                    'count' => [
                        'member' => [
                            'total' => $member ? $getBookedCount($member->id) : 0,
                            'attended' => $memberAttended,
                            'cross_venue_attended' => $memberCrossVenue,
                        ],

                        'guest' => [
                            'total' => $guest ? $getBookedCount($guest->id) : 0,
                            'attended' => $guestAttended,
                            'cross_venue_attended' => $guestCrossVenue,
                        ],
                    ],
                ];

                array_push($count, $array);
            }

            $slot['count'] = $count;
            $slot['event_date'] = date_format($slot['event_date'], 'F d');

            array_push($attendance_count, $slot);
        }

        return view('attendance.index', [
            'count' => json_encode($attendance_count),
            'guest_current_date' => Slots::where('id', $event->active_guest_slot_id)->first()->event_date,
            'member_current_date' => Slots::where('id', $event->active_member_slot_id)->first()->event_date,
            'event' => $event,
            'allowed' => implode(',', $allowed),
            'venue' => $venue
        ]);
    }

    public function show(Event $event, $uuid, Request $request)
    {
        if (!$uuid) {
            return response()->json(['error' => 'Please enter LAMP ID/Guest number.'], 500);
        }

        $registration = Registration::where('uuid', $uuid)->where('event_id', $event->id)->first();

        if (!$registration) {
            return response()->json(['error' => 'Not found. Please check the number and try again.'], 500);
        }

        $slot_id = $registration->registration_type === 'Member' ? $event->active_member_slot_id : $event->active_guest_slot_id;

        $booking = $registration->bookings()->where('slot_id', $slot_id)->first();

        if (!$booking) {
            return response()->json(['error' => 'This delegate is not booked for today.'], 500);
        }

        $allowed = array_filter(explode(',', $request->allowed), fn($v) => $v !== '');

        if (!in_array($registration->attending_option, $allowed)) {
            return response()->json(['error' => 'This delegate is not registered for ' . $request->allowed . '.'], 500);
        }

        if (!$request->venue) {
            return response()->json(['error' => 'Attendance link is invalid, please reach out to the administrator.'], 500);
        }

        if ($booking->venue != $request->venue && !$request->boolean('confirm_venue_mismatch')) {
            return response()->json([
                'confirmation_required' => true,
                'message' => "This delegate is booked for {$booking->venue} today. Are you sure you want to proceed? The link is for {$request->venue} only."
            ]);
        }

        if ($registration->payment_status != PaymentStatus::Paid && $registration->payment_status != PaymentStatus::Free) {
            return response()->json(['error' => 'This delegate has remaining balance. Please reach out to your local coordinator.'], 500);
        }

        $dates = $registration->bookings()->with(['slot'])->get()->pluck('slot');

        $booked_dates = array_column($dates->toArray(), 'event_date');

        return [
            'delegate' => $registration,
            'booking_today' => $booking,
            'bookings' => $registration->bookings()->with(['slot'])->get(),
            'booked_dates' => $booked_dates,
            'attended' => !empty($registration->attendances()->where('slot_id', $slot_id)->first())
        ];
    }

    public function store(Event $event, Request $request)
    {
        $registration = Registration::where('uuid', $request->details['uuid'])->where('event_id', $event->id)->first();

        $slot_id = $registration->registration_type === 'Member' ? $event->active_member_slot_id : $event->active_guest_slot_id;

        $booking = $registration->bookings()->where('slot_id', $slot_id)->first();

        return $registration->attendances()->firstOrCreate(
            [
                'event_id' => $event->id,
                'slot_id' => $slot_id,
                'booking_id' => $booking->id
            ],
            [
                'registration_type' => $registration->registration_type,
                'local_church' => $request->details['local_church'],
                'notes' => AttendanceType::Physical,
                'venue' => $request->venue,
            ]
        );
    }

    public function export(Event $event)
    {
        return Excel::download(new ExportAttendance($event), 'attendance_' . TIME() . '.csv');
    }
}
