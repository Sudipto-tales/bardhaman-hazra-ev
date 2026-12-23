package com.tracker.field.visit

import com.tracker.field.data.AppJson
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class VisitDraftTest {
    private fun order() = VisitDraft(
        uuid = "u1", startedAt = 1_000,
        storeId = 5, storeName = "City Mart",
        outcome = "order",
        lines = listOf(Line(4, "Widget", quantity = "10", deal = "10000", paid = "4000")),
        paymentMode = "cash",
        contact = ContactInput(name = "Ravi", phone = "9822222222"),
        photos = listOf(Photo("1.jpg", "camera", 2_000, 22.5, 88.3)),
        rating = 4,
        submittedAt = 3_000, end = Fix(22.5, 88.3, 8f, 2_900, isMock = false),
    )

    private fun VisitDraft.all() = (0..2).flatMap { errors(it, 10).keys }

    @Test fun validOrderHasNoErrors() {
        assertEquals(emptyList<String>(), order().all())
    }

    @Test fun paidAboveDealAndMissingPaymentMode() {
        val e = order().copy(lines = listOf(Line(4, "W", deal = "100", paid = "200")), paymentMode = null).errors(1, 10)
        assertTrue("lines.0.paid" in e)
        assertTrue("paymentMode" in e)
    }

    @Test fun outcomeRules() {
        assertTrue("followUpOn" in order().copy(outcome = "follow_up").errors(1, 10))
        assertTrue("notInterestedReason" in order().copy(outcome = "not_interested").errors(1, 10))
        val closed = order().copy(outcome = "closed", rating = 0, contact = ContactInput(), lines = emptyList())
        assertEquals(emptyList<String>(), closed.all())
    }

    @Test fun needsACameraPhoto() {
        val galleryOnly = order().copy(photos = listOf(Photo("1.jpg", "gallery", null, null, null)))
        assertTrue("photos" in galleryOnly.errors(2, 10))
    }

    @Test fun followUpPayloadDropsAmountsAndSendsNewStore() {
        val p = order().copy(
            outcome = "follow_up", followUpOn = "2026-12-10",
            storeId = null, newStore = NewStore(name = "New Shop", phone = "9811111111", email = " "),
        ).toPayload()

        assertNull(p.items.single().dealAmount)
        assertNull(p.paymentMode)
        assertNull(p.customerId)
        assertNull(p.customer!!.email)

        val json = AppJson.encodeToString(VisitPayload.serializer(), p)
        assertTrue("\"follow_up_on\":\"2026-12-10\"" in json)
        assertTrue("\"uuid\":\"u1\"" in json)
        assertFalse("customer_id" in json)
    }

    @Test fun oldDraftJsonWithoutNewerFieldsStillDecodes() {   // 10.6: new fields need defaults
        val d = AppJson.decodeFromString(VisitDraft.serializer(), """{"uuid":"u1","started_at":1000,"some_removed_field":1}""")
        assertEquals(0, d.step)
        assertTrue(d.photos.isEmpty())
    }

    @Test fun closedPayloadHasNoRatingContactOrItems() {
        val p = order().copy(outcome = "closed").toPayload()
        assertNull(p.rating)
        assertNull(p.contact)
        assertTrue(p.items.isEmpty())
    }
}
