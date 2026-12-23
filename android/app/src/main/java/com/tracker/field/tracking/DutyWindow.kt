package com.tracker.field.tracking

import java.time.Instant
import java.time.LocalTime
import java.time.ZoneId

object DutyWindow {
    /**
     * remindAt = duty end on the check-in date (checked in after duty end → no reminder).
     * trackUntil = 12 midnight after check-in in the company time zone (`attendance.timezone`, Asia/Kolkata):
     * the day ends there and the server writes the automatic check-out (11.7).
     */
    fun compute(checkInAt: Long, dutyEnd: LocalTime, zone: ZoneId): Pair<Long, Long> {
        val checkIn = Instant.ofEpochMilli(checkInAt).atZone(zone)
        val midnight = checkIn.toLocalDate().plusDays(1).atStartOfDay(zone)
        val end = checkIn.with(dutyEnd)
        val remind = if (end.isAfter(checkIn)) end else midnight
        return remind.toInstant().toEpochMilli() to midnight.toInstant().toEpochMilli()
    }
}
