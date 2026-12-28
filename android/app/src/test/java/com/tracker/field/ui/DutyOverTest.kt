package com.tracker.field.ui

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class DutyOverTest {
    private val end = 1_000_000L

    @Test fun showsOnlyAfterDutyEndWhileCheckedIn() {
        assertFalse(dutyOver(checkedInAt = 1, remindAt = end, now = end - 1, keptWorking = false))
        assertTrue(dutyOver(checkedInAt = 1, remindAt = end, now = end, keptWorking = false))
        assertFalse(dutyOver(checkedInAt = null, remindAt = end, now = end + 5, keptWorking = false))
    }

    @Test fun keepWorkingAndNoReminderHideIt() {
        assertFalse(dutyOver(checkedInAt = 1, remindAt = end, now = end + 5, keptWorking = true))
        assertFalse(dutyOver(checkedInAt = 1, remindAt = Long.MAX_VALUE, now = end + 5, keptWorking = false))
    }
}
