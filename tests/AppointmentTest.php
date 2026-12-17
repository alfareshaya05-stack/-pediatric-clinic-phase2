<?php
use PHPUnit\Framework\TestCase;

final class AppointmentTest extends TestCase
{
    public function testMissingBookingFieldsAreReportedTogether(): void
    {
        self::assertSame([
            'Please select a child.',
            'Please select a department.',
            'Please select a doctor.',
            'Please select an appointment date.',
            'Please select an appointment time slot.',
        ], appointmentInputErrors(0, 0, 0, '', '', 0, ''));
    }

    public function testReasonRequiredOnlyForUrgentBookings(): void
    {
        self::assertSame([], appointmentInputErrors(1, 2, 3, '2028-02-29', '09:00', 0, ''));
        self::assertSame(['Provide a reason for the urgent appointment.'],
            appointmentInputErrors(1, 2, 3, '2028-02-29', '09:00', 1, sanitize(" \t ")));
        self::assertSame([], appointmentInputErrors(1, 2, 3, '2028-02-29', '09:00', 1, 'Follow-up requested'));
    }

    public function testSlotLookupRejectsMissingDoctorAndMalformedDates(): void
    {
        self::assertSame(['slots' => []], slotRequestRejection(0, '2028-03-01', '2028-02-29'));
        foreach (['', '2028-3-01', '01/03/2028', '2028-03-01 09:00'] as $date) {
            self::assertSame(['slots' => []], slotRequestRejection(3, $date, '2028-02-29'), $date);
        }
    }

    public function testSlotLookupAllowsTodayAndFutureButRejectsYesterday(): void
    {
        self::assertSame(['slots' => [], 'message' => 'Cannot book past dates.'],
            slotRequestRejection(3, '2028-02-28', '2028-02-29'));
        self::assertNull(slotRequestRejection(3, '2028-02-29', '2028-02-29'));
        self::assertNull(slotRequestRejection(3, '2028-03-01', '2028-02-29'));
    }

    public function testBookedSlotRemainsVisibleAndLastSlotEndsAtClosing(): void
    {
        $schedule = ['start_time' => '11:40:00', 'end_time' => '12:40:00', 'slot_duration' => '20'];
        self::assertSame([
            ['time' => '11:40:00', 'available' => true],
            ['time' => '12:00:00', 'available' => false],
            ['time' => '12:20:00', 'available' => true],
        ], buildAppointmentSlots($schedule, ['12:00:00']));
    }

    public function testIncompleteSlotsAreOmitted(): void
    {
        $schedule = ['start_time' => '09:00:00', 'end_time' => '09:59:00', 'slot_duration' => 30];
        self::assertSame([['time' => '09:00:00', 'available' => true]], buildAppointmentSlots($schedule, []));
        $schedule['end_time'] = '09:29:00';
        self::assertSame([], buildAppointmentSlots($schedule, []));
    }

    public function testAppointmentDisplayAtMidnightAndNoon(): void
    {
        self::assertSame('12:00 AM', formatTime('00:00:00'));
        self::assertSame('12:00 PM', formatTime('12:00:00'));
        self::assertSame('February 29, 2028', formatDate('2028-02-29'));
        self::assertSame('Feb 29, 2028 1:05 PM', formatDateTime('2028-02-29 13:05:00'));
    }
}
