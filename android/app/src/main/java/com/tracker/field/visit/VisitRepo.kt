package com.tracker.field.visit

import android.content.Context
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.StoreEntity
import com.tracker.field.data.VisitEntity
import com.tracker.field.tracking.UploadWorker
import java.util.UUID

fun VisitEntity.draft(): VisitDraft = AppJson.decodeFromString(VisitDraft.serializer(), draftJson)

fun VisitDraft.toEntity(employeeId: Long, status: String) = VisitEntity(
    uuid = uuid, employeeId = employeeId, status = status, storeName = storeName, startedAt = startedAt,
    draftJson = AppJson.encodeToString(VisitDraft.serializer(), this), updatedAt = System.currentTimeMillis(),
)

/** Form opened = visit start (time now; GPS fix is added by the screen when it arrives). */
suspend fun newVisit(context: Context): String {
    val c = context.container
    val d = VisitDraft(
        uuid = UUID.randomUUID().toString(),
        startedAt = c.timeKeeper.now(),
        clockSuspect = c.timeKeeper.clockSuspect(),
    )
    c.db.visits().save(d.toEntity(c.session.employeeId!!, Status.DRAFT))
    return d.uuid
}

suspend fun discardVisit(context: Context, uuid: String) {
    context.container.db.visits().delete(uuid)
    Photos.dir(context, uuid).deleteRecursively()
}

/**
 * Locks the report and queues it. null = no GPS fix at all (location switched off).
 * A "Needs fix" re-submit keeps the original time and place: the visit happened then and there.
 */
suspend fun submitVisit(context: Context, d: VisitDraft): VisitDraft? {
    val c = context.container
    val employeeId = c.session.employeeId ?: return null
    val first = d.submittedAt == null

    val done = if (!first) d else {
        val cap = capture(context, waitMs = 20_000)
        val fix = cap.fix ?: return null
        d.copy(submittedAt = cap.now, end = fix, clockSuspect = d.clockSuspect || cap.clockSuspect)
    }

    // 8.9a #2–3: make a new store findable for the next visit before it syncs
    val s = done.newStore
    if (first && s != null && done.storeId == null) {
        val end = done.end!!
        c.db.stores().upsert(listOf(StoreEntity(
            id = -System.currentTimeMillis(), name = s.name.trim(), phone = s.phone.trim(),
            email = s.email.n(), address = s.address.n(), city = s.city.n(), area = s.area.n(),
            pincode = s.pincode.n(), storeType = s.storeType, lat = end.lat, lng = end.lng, contactsJson = "[]",
        )))
    }

    c.db.visits().save(done.toEntity(employeeId, Status.PENDING))
    UploadWorker.enqueue(context)
    return done
}
