package com.tracker.field.data

import org.junit.Assert.assertEquals
import org.junit.Test
import java.time.LocalDateTime
import java.time.LocalTime

class DutyDeadlineTest {
    private val end = LocalTime.of(19, 0)

    @Test fun startedDuringDutyStopsAtDutyEnd() {
        assertEquals(LocalDateTime.of(2026, 12, 7, 19, 0), dutyDeadline(LocalDateTime.of(2026, 12, 7, 9, 12), end))
    }

    @Test fun startedAfterDutyEndRunsUntilMidnight() { // "Still working? Tap to start duty again"
        assertEquals(LocalDateTime.of(2026, 12, 8, 0, 0), dutyDeadline(LocalDateTime.of(2026, 12, 7, 19, 30), end))
    }
}
