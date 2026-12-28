package com.tracker.field.ui

import com.tracker.field.data.AppJson
import com.tracker.field.data.ErrorBody
import com.tracker.field.data.NotificationItem
import com.tracker.field.data.NotificationsResponse
import com.tracker.field.data.VisitEntity
import com.tracker.field.visit.Status
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test
import java.time.LocalDate
import java.time.ZoneId

class BellAndSignedOutTest {
    private fun visit(uuid: String, status: String, updatedAt: Long) =
        VisitEntity(uuid, 1, status, "Ganesh Hardware", 0, "{}", error = "Photo missing", updatedAt = updatedAt)

    @Test fun bellMergesNeedsFixNewestFirstAndCountsUnseen() {
        val server = listOf(NotificationItem("follow_up-1", "follow_up", 100, "Follow up: Sharma"), NotificationItem("update-15", "update", 300, "Update"))
        val items = bellItems(server, listOf(visit("a", Status.NEEDS_FIX, 200), visit("b", Status.UPLOADED, 400)))
        assertEquals(listOf("update-15", "fix-a", "follow_up-1"), items.map { it.id })
        assertEquals("Photo missing", items[1].text)
        assertEquals(2, unseenCount(items, seenAt = 150))
        assertEquals(0, unseenCount(items, seenAt = 300))
    }

    @Test fun whenLabelIsTimeTodayThenYesterdayWeekdayDate() {
        val today = LocalDate.of(2026, 12, 10)   // Thursday
        fun at(d: LocalDate, h: Int = 9) = d.atTime(h, 0).atZone(ZoneId.systemDefault()).toInstant().toEpochMilli()
        assertEquals("09:00", whenLabel(at(today), today))
        assertEquals("Yesterday", whenLabel(at(today.minusDays(1)), today))
        assertEquals("Mon", whenLabel(at(today.minusDays(3)), today))
        assertEquals("1 Dec", whenLabel(at(today.minusDays(9)), today))
    }

    @Test fun signedOutReasonsReadFromThe401() {
        val err = AppJson.decodeFromString(ErrorBody.serializer(), """{"message":"Unauthenticated.","code":"signed_out","reason":"password_reset"}""")
        assertEquals("password_reset", err.reason)
        assertEquals("Your manager reset your password", signedOutText(err.reason!!).first)
        assertTrue(signedOutText("account_off").first.contains("switched off"))
        assertEquals("Your session ended", signedOutText("something_new").first)
    }

    @Test fun parsesServerList() {
        val r = AppJson.decodeFromString(NotificationsResponse.serializer(),
            """{"items":[{"id":"alert-3","kind":"long_break","at":5,"title":"Long break","text":"Break of 95 min."}]}""")
        assertEquals("long_break", r.items.single().kind)
    }
}
