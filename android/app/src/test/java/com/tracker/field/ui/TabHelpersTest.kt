package com.tracker.field.ui

import com.tracker.field.visit.Line
import com.tracker.field.visit.VisitDraft
import org.junit.Assert.assertEquals
import org.junit.Test

/** Helpers behind the Visits / Me tabs (amounts on the cards, avatar initials). */
class TabHelpersTest {
    private fun draft(outcome: String?, vararg deals: String) = VisitDraft(
        uuid = "u", startedAt = 0, outcome = outcome,
        lines = deals.mapIndexed { i, d -> Line(i.toLong(), "P$i", quantity = "1", deal = d) },
    )

    @Test fun orderTotalSumsAgreedAmounts() = assertEquals(1840.0, draft("order", "1200", " 640 ").orderTotal(), 0.0)

    @Test fun orderTotalSkipsBlankOrBadAmounts() = assertEquals(500.0, draft("order", "500", "", "abc").orderTotal(), 0.0)

    @Test fun orderTotalIsZeroForOtherOutcomes() {
        assertEquals(0.0, draft("follow_up", "900").orderTotal(), 0.0)
        assertEquals(0.0, draft(null, "900").orderTotal(), 0.0)
    }

    @Test fun initialsTakeFirstTwoWords() {
        assertEquals("RK", initials("Ritesh Kadam"))
        assertEquals("RK", initials("  ritesh   kadam  patil "))
        assertEquals("S", initials("Sudha"))
        assertEquals("", initials(null))
    }
}
