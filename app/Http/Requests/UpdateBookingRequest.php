<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('booking'));
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'exists:rooms,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'title' => ['required', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:1000'],
            'attendees' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $booking = $this->route('booking');
            $roomId = $this->input('room_id');
            $room = Room::find($roomId);

            if (! $room) {
                return;
            }

            if ($room->status !== 'available') {
                $validator->errors()->add('room_id', 'This room is not currently available for booking.');
                return;
            }

            $attendees = (int) $this->input('attendees');
            if ($attendees > $room->capacity) {
                $validator->errors()->add('attendees', "This room can accommodate a maximum of {$room->capacity} attendees.");
            }

            $start = $this->input('start_time');
            $end = $this->input('end_time');
            $date = $this->input('booking_date');

            if ($room && $start && $end && $date) {
                // Exclude the booking being edited from its own conflict check.
                $conflict = Booking::conflictingBooking($roomId, $date, $start, $end, $booking->id);

                if ($conflict) {
                    $from = date('g:i A', strtotime($conflict->start_time));
                    $until = date('g:i A', strtotime($conflict->end_time));
                    $validator->errors()->add('start_time', "This room is already booked from {$from} to {$until}.");
                }
            }
        });
    }
}