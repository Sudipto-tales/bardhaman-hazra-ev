package com.tracker.field.attendance

import com.tracker.field.data.AttendanceToday
import com.tracker.field.data.CheckinRequestDto
import org.junit.Assert.assertEquals
import org.junit.Test
import java.time.ZoneId
import java.time.ZonedDateTime

class AfterCheckoutTest {
    private val zone = ZoneId.of("Asia/Kolkata")
    private fun at(d: Int, h: Int, m: Int) = ZonedDateTime.of(2026, 12, d, h, m, 0, 0, zone).toInstant().toEpochMilli()
    private val now = at(28, 13, 0)
    private fun server(out: Long? = at(28, 12, 0), request: CheckinRequestDto? = null, session: Int = 1, worked: Int? = 180) =
        AttendanceToday(date = "2026-12-28", checkedOut = out != null, checkedOutAt = out, workedMin = worked, session = session, request = request)

    @Test fun not_checked_out_today_is_a_normal_check_in() {
        assertEquals(AfterCheckout.None, afterCheckout(now, zone, null, null, AttendanceToday(date = "2026-12-28")))
        assertEquals(AfterCheckout.None, afterCheckout(now, zone, at(27, 18, 0), null, null))   // yesterday's check-out
    }

    @Test fun checked_out_offline_can_ask() {
        assertEquals(AfterCheckout.CanAsk(at(28, 12, 0), null), afterCheckout(now, zone, at(28, 12, 0), null, null))
    }

    @Test fun server_check_out_after_reinstall_can_ask_with_worked_time() {
        assertEquals(AfterCheckout.CanAsk(at(28, 12, 0), 180), afterCheckout(now, zone, null, null, server()))
    }

    @Test fun pending_approved_rejected() {
        assertEquals(AfterCheckout.Waiting(at(28, 12, 0), 180),
            afterCheckout(now, zone, at(28, 12, 0), null, server(request = CheckinRequestDto(5, "pending"))))
        assertEquals(AfterCheckout.Approved(5, 2),
            afterCheckout(now, zone, at(28, 12, 0), null, server(request = CheckinRequestDto(5, "approved"))))
        assertEquals(AfterCheckout.Rejected("Not today"),
            afterCheckout(now, zone, at(28, 12, 0), null, server(request = CheckinRequestDto(5, "rejected", "Not today"))))
    }

    @Test fun approval_used_here_then_checked_out_again_asks_again() {
        // The server hasn't seen session 2 yet (still says approved), but this phone used that approval
        assertEquals(AfterCheckout.CanAsk(at(28, 15, 0), null),
            afterCheckout(at(28, 15, 5), zone, at(28, 15, 0), 5L, server(request = CheckinRequestDto(5, "approved"))))
        assertEquals(AfterCheckout.CanAsk(at(28, 15, 0), 260),
            afterCheckout(at(28, 15, 5), zone, null, null, server(out = at(28, 15, 0), worked = 260, session = 2, request = CheckinRequestDto(5, "used"))))
    }

    @Test fun stale_server_day_is_ignored() {
        val yesterday = server(request = CheckinRequestDto(5, "rejected")).copy(date = "2026-12-27")
        assertEquals(AfterCheckout.None, afterCheckout(now, zone, null, null, yesterday))
    }
}
