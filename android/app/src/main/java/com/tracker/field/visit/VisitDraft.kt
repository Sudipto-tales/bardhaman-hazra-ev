package com.tracker.field.visit

import kotlinx.serialization.Serializable

object Status {
    const val DRAFT = "draft"
    const val PENDING = "pending"        // submitted, waiting for upload
    const val NEEDS_FIX = "needs_fix"    // server said 422 → employee edits and resends
    const val UPLOADED = "uploaded"
}

@Serializable data class Fix(val lat: Double, val lng: Double, val accuracy: Float, val time: Long, val isMock: Boolean)

@Serializable
data class NewStore(
    val name: String = "", val phone: String = "", val email: String = "",
    val address: String = "", val city: String = "", val area: String = "", val pincode: String = "",
    val storeType: String? = null, val ownerName: String = "", val gstNumber: String = "",
)

@Serializable
data class ContactInput(val name: String = "", val phone: String = "", val email: String = "", val designation: String? = null)

/** Amount fields stay as typed text until upload, so "12." mid-typing is not lost. */
@Serializable
data class Line(val productId: Long, val productName: String, val quantity: String = "", val deal: String = "", val paid: String = "")

@Serializable
data class Photo(val file: String, val source: String, val takenAt: Long?, val lat: Double?, val lng: Double?, val storefront: Boolean = false)

@Serializable
data class VisitDraft(
    val uuid: String,
    val step: Int = 0,                      // 0 store · 1 deal · 2 proof · 3 review
    // Step 1 — store
    val storeId: Long? = null,              // picked store (> 0 server, < 0 made on this phone)
    val storeName: String = "",
    val newStore: NewStore? = null,         // non-null → sent as `customer` (new or not yet synced)
    val storeRemarks: String = "",
    // Step 2 — deal
    val outcome: String? = null,
    val lines: List<Line> = emptyList(),
    val paymentMode: String? = null,
    val followUpOn: String? = null,         // yyyy-MM-dd
    val notInterestedReason: String? = null,
    val contactId: Long? = null,            // existing contact of the picked store
    val contact: ContactInput = ContactInput(),
    // Step 3 — proof
    val photos: List<Photo> = emptyList(),
    val notes: String = "",
    val rating: Int = 0,
    // automatic
    val startedAt: Long,
    val start: Fix? = null,
    val submittedAt: Long? = null,
    val end: Fix? = null,
    val clockSuspect: Boolean = false,
)

private val PHONE = Regex("^\\d{10,15}$")
private val EMAIL = Regex("^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$")
internal fun String.n() = trim().ifBlank { null }
private fun String.amount() = trim().toDoubleOrNull()

/** Same rules as the server (Step 8.3 / VisitController). Keys = field names shown under inputs. */
fun VisitDraft.errors(step: Int, maxPhotos: Int): Map<String, String> = buildMap {
    when (step) {
        0 -> {
            val s = newStore
            if (storeId == null && s == null) put("store", "Pick a store or add a new one.")
            if (s != null) {
                if (s.name.isBlank()) put("store.name", "Store name is required.")
                if (!PHONE.matches(s.phone.trim())) put("store.phone", "Enter a 10–15 digit phone number.")
                if (s.email.isNotBlank() && !EMAIL.matches(s.email.trim())) put("store.email", "Invalid email.")
                if (s.gstNumber.isNotBlank() && s.gstNumber.trim().length != 15) put("store.gstNumber", "GST number has 15 characters.")
            }
            if (storeRemarks.length > 2000) put("storeRemarks", "Max 2,000 characters.")
        }
        1 -> {
            when (outcome) {
                null -> put("outcome", "Select the visit outcome.")
                "order" -> {
                    if (lines.isEmpty()) put("lines", "Add at least one product.")
                    lines.forEachIndexed { i, l ->
                        val deal = l.deal.amount()
                        val paid = l.paid.amount()
                        if (deal == null || deal <= 0) put("lines.$i.deal", "Enter the deal amount.")
                        if (paid == null || paid < 0) put("lines.$i.paid", "Enter the paid amount (0 if nothing).")
                        else if (deal != null && paid > deal) put("lines.$i.paid", "Paid cannot be more than the deal.")
                    }
                    if (lines.sumOf { it.paid.amount() ?: 0.0 } > 0 && paymentMode == null) put("paymentMode", "Select cash or online.")
                }
                "follow_up" -> if (followUpOn == null) put("followUpOn", "Pick a follow-up date.")
                "not_interested" -> if (notInterestedReason == null) put("notInterestedReason", "Select a reason.")
            }
            // Contact: required for order / follow-up; optional for not interested; none for closed
            val c = contact
            val typed = c.name.isNotBlank() || c.phone.isNotBlank()
            if (outcome != "closed" && contactId == null && (outcome == "order" || outcome == "follow_up" || typed)) {
                if (c.name.isBlank()) put("contact.name", "Contact name is required.")
                if (!PHONE.matches(c.phone.trim())) put("contact.phone", "Enter a 10–15 digit phone number.")
                if (c.email.isNotBlank() && !EMAIL.matches(c.email.trim())) put("contact.email", "Invalid email.")
            }
        }
        2 -> {
            if (photos.none { it.source == "camera" }) put("photos", "Take at least one photo with the camera.")
            if (photos.size > maxPhotos) put("photos", "Max $maxPhotos photos.")
            if (outcome != "closed" && rating !in 1..5) put("rating", "Give a rating.")
            if (notes.length > 2000) put("notes", "Max 2,000 characters.")
        }
    }
}

fun VisitDraft.firstInvalidStep(maxPhotos: Int): Int? = (0..2).firstOrNull { errors(it, maxPhotos).isNotEmpty() }

// ── Upload payload (Step 8.5). No defaults → every field is encoded; nulls are dropped (explicitNulls = false).

@Serializable data class StorePayload(
    val name: String, val phone: String, val email: String?, val address: String?, val city: String?,
    val area: String?, val pincode: String?, val storeType: String?, val ownerName: String?, val gstNumber: String?,
)
@Serializable data class ContactPayload(val name: String, val phone: String, val email: String?, val designation: String?)
@Serializable data class ItemPayload(val productId: Long, val quantity: Double?, val dealAmount: Double?, val paidAmount: Double?)
@Serializable data class FixPayload(val lat: Double, val lng: Double, val accuracy: Float, val locationAt: Long)
@Serializable data class PhotoPayload(val source: String, val takenAt: Long?, val lat: Double?, val lng: Double?)

@Serializable
data class VisitPayload(
    val uuid: String,
    val customerId: Long?,
    val customer: StorePayload?,
    val storeRemarks: String?,
    val storePhoto: Int?,
    val outcome: String,
    val notInterestedReason: String?,
    val followUpOn: String?,
    val contactId: Long?,
    val contact: ContactPayload?,
    val items: List<ItemPayload>,
    val paymentMode: String?,
    val notes: String?,
    val rating: Int?,
    val startedAt: Long,
    val start: FixPayload?,
    val submittedAt: Long,
    val lat: Double,
    val lng: Double,
    val accuracy: Float,
    val isMock: Boolean,
    val locationAt: Long,
    val clockSuspect: Boolean,
    val photos: List<PhotoPayload>,
)

/** Only fields that belong to the chosen outcome are sent (switching outcome keeps typed data in the draft). */
fun VisitDraft.toPayload(): VisitPayload {
    val end = checkNotNull(end) { "set on submit" }
    val order = outcome == "order"
    val items = if (order || outcome == "follow_up") lines.map {
        ItemPayload(
            productId = it.productId,
            quantity = it.quantity.amount(),
            dealAmount = if (order) it.deal.amount() else null,
            paidAmount = if (order) it.paid.amount() ?: 0.0 else null,
        )
    } else emptyList()
    val paid = items.sumOf { it.paidAmount ?: 0.0 }
    val sendContact = outcome != "closed" && contactId == null && contact.name.isNotBlank()

    return VisitPayload(
        uuid = uuid,
        customerId = if (newStore == null) storeId else null,
        customer = newStore?.let {
            StorePayload(it.name.trim(), it.phone.trim(), it.email.n(), it.address.n(), it.city.n(),
                it.area.n(), it.pincode.n(), it.storeType, it.ownerName.n(), it.gstNumber.n())
        },
        storeRemarks = storeRemarks.n(),
        storePhoto = if (newStore != null) photos.indexOfFirst { it.storefront }.takeIf { it >= 0 } else null,
        outcome = checkNotNull(outcome),
        notInterestedReason = notInterestedReason.takeIf { outcome == "not_interested" },
        followUpOn = followUpOn.takeIf { outcome == "follow_up" },
        contactId = contactId.takeIf { outcome != "closed" },
        contact = if (sendContact) ContactPayload(contact.name.trim(), contact.phone.trim(), contact.email.n(), contact.designation) else null,
        items = items,
        paymentMode = paymentMode.takeIf { order && paid > 0 },
        notes = notes.n(),
        rating = rating.takeIf { outcome != "closed" },
        startedAt = startedAt,
        start = start?.let { FixPayload(it.lat, it.lng, it.accuracy, it.time) },
        submittedAt = checkNotNull(submittedAt),
        lat = end.lat,
        lng = end.lng,
        accuracy = end.accuracy,
        isMock = end.isMock || start?.isMock == true,
        locationAt = end.time,
        clockSuspect = clockSuspect,
        photos = photos.map { PhotoPayload(it.source, it.takenAt, it.lat, it.lng) },
    )
}
