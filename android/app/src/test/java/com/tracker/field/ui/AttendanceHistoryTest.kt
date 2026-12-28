package com.tracker.field.ui

import com.tracker.field.data.AppJson
import com.tracker.field.data.AttendanceHistory
import com.tracker.field.data.HistoryDay
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

/** GET /attendance/history JSON → DTOs, and how the calendar colours / names a day. */
class AttendanceHistoryTest {
    private val json = """
        {"month":"2026-12","today":"2026-12-10","duty_start":"09:00","duty_end":"19:00",
         "counts":{"present":1,"late":1,"absent":2,"half_day":0,"off":1,"leave":0},
         "days":[
           {"date":"2026-12-07","status":"off","off_reason":"Festival","extra_day":false,"in":null,"out":null,
            "worked_min":null,"late_min":null,"early_min":null,"break_min":0,"breaks":[],"sessions":[],"km":null,"visits":0,"orders":0},
           {"date":"2026-12-08","status":"present","off_reason":null,"extra_day":false,"in":1765167000000,"out":1765201500000,
            "worked_min":535,"late_min":40,"early_min":null,"break_min":30,
            "breaks":[{"type":"lunch","start":1765179000000,"end":1765180800000,"min":30}],
            "sessions":[{"no":1,"in":1765167000000,"out":1765201500000,"worked_min":535}],
            "km":12.5,"visits":1,"orders":1840.0,"unknown_field":true},
           {"date":"2026-12-11","status":null}
         ]}
    """.trimIndent()

    private fun parse() = AppJson.decodeFromString(AttendanceHistory.serializer(), json)

    @Test fun parsesDaysIncludingInOutAndBreaks() {
        val h = parse()
        assertEquals("2026-12", h.month)
        assertEquals(2, h.counts.absent)
        val tue = h.days[1]
        assertEquals(1765167000000, tue.`in`)
        assertEquals(1765201500000, tue.out)
        assertEquals(40, tue.lateMin)
        assertEquals("lunch", tue.breaks.single().type)
        assertEquals(535, tue.sessions.single().workedMin)
        assertEquals(12.5, tue.km!!, 0.0)
        assertNull(h.days[2].status)
    }

    @Test fun tonesFollowStatusLateAndToday() {
        val h = parse()
        assertEquals(DayTone.OFF, dayTone(h.days[0], h.today))
        assertEquals(DayTone.LATE, dayTone(h.days[1], h.today))
        assertEquals(DayTone.NONE, dayTone(h.days[2], h.today))
        assertEquals(DayTone.TODAY, dayTone(HistoryDay("2026-12-10", status = "working"), h.today))
        assertEquals(DayTone.PRESENT, dayTone(HistoryDay("2026-12-03", status = "present"), h.today))
        assertEquals(DayTone.ABSENT, dayTone(HistoryDay("2026-12-02", status = "absent"), h.today))
        assertEquals(DayTone.LEAVE, dayTone(HistoryDay("2026-12-01", status = "leave"), h.today))
    }

    @Test fun labels() {
        assertEquals("Late · 40 min", dayLabel(parse().days[1]))
        assertEquals("Festival", dayLabel(parse().days[0]))
        assertEquals("Extra day · Diwali", dayLabel(HistoryDay("d", status = "present", offReason = "Diwali", extraDay = true)))
        assertEquals("Leave · Sick", dayLabel(HistoryDay("d", status = "leave", offReason = "Sick")))
        assertEquals("No record yet", dayLabel(HistoryDay("d")))
    }
}
