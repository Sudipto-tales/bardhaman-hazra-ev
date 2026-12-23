package com.tracker.field.tracking

import org.junit.Assert.assertEquals
import org.junit.Test
import java.time.LocalTime
import java.time.ZoneId
import java.time.ZonedDateTime

class DutyWindowTest {
    private val zone = ZoneId.of("Asia/Kolkata")
    private fun at(h: Int, m: Int) = ZonedDateTime.of(2026, 12, 4, h, m, 0, 0, zone).toInstant().toEpochMilli()
    private val midnight = ZonedDateTime.of(2026, 12, 5, 0, 0, 0, 0, zone).toInstant().toEpochMilli()

    @Test fun normalDay() {
        assertEquals(at(19, 0) to midnight, DutyWindow.compute(at(9, 12), LocalTime.of(19, 0), zone))
    }

    @Test fun checkInAfterDutyEndHasNoReminder() {
        assertEquals(midnight to midnight, DutyWindow.compute(at(20, 0), LocalTime.of(19, 0), zone))
    }
}
