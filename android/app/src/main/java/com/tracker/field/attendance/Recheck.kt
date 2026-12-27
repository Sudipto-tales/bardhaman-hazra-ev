package com.tracker.field.attendance

import android.content.Context
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.AttendanceToday
import com.tracker.field.data.CheckinRequestBody
import com.tracker.field.data.orNull
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import java.io.IOException
import java.time.Instant
import java.time.ZoneId

/**
 * Check in again after a check-out (2026-12-27): the employee asks, an admin approves or rejects, for that day only.
 * Home shows one of these instead of the plain "Check in" button.
 */
sealed interface AfterCheckout {
    /** Not checked out today → normal check-in. */
    data object None : AfterCheckout
    data class CanAsk(val outAt: Long?, val workedMin: Int?) : AfterCheckout
    data class Waiting(val outAt: Long?, val workedMin: Int?) : AfterCheckout
    data class Approved(val requestId: Long, val session: Int) : AfterCheckout
    data class Rejected(val note: String?) : AfterCheckout
}

/**
 * [localOutAt] = the phone's own last check-out (works offline), [usedRequest] = approved request already used here,
 * [server] = /me attendance_today (may be stale: refreshed on open, pull and every minute while waiting).
 */
fun afterCheckout(now: Long, zone: ZoneId, localOutAt: Long?, usedRequest: Long?, server: AttendanceToday?): AfterCheckout {
    val today = Instant.ofEpochMilli(now).atZone(zone).toLocalDate().toString()
    val localToday = localOutAt?.takeIf { Instant.ofEpochMilli(it).atZone(zone).toLocalDate().toString() == today }
    val srv = server?.takeIf { it.date == today }
    val serverOut = srv?.checkedOutAt?.takeIf { srv.checkedOut }
    if (localToday == null && serverOut == null) return AfterCheckout.None

    val outAt = listOfNotNull(localToday, serverOut).maxOrNull()
    val worked = srv?.workedMin?.takeIf { serverOut != null && serverOut >= (localToday ?: 0) }   // stale once the phone checked out again
    val req = srv?.request
    return when {
        req?.status == "rejected" -> AfterCheckout.Rejected(req.note)
        req?.status == "pending" -> AfterCheckout.Waiting(outAt, worked)
        req?.status == "approved" && req.id != usedRequest -> AfterCheckout.Approved(req.id, srv.session + 1)
        else -> AfterCheckout.CanAsk(outAt, worked)   // none yet, used for the last session, or expired
    }
}

/** Sends the request (online only), then refreshes /me. Returns an error message, or null on success. */
suspend fun requestCheckin(context: Context, reason: String): String? {
    val c = context.container
    if (reason.isBlank()) return "Write why you need to check in again."
    val res = try {
        c.api.requestCheckin(CheckinRequestBody(reason.trim()))
    } catch (e: IOException) {
        return "Connect to the internet to send the request."
    }
    if (!res.isSuccessful) {
        val body = orNull { res.errorBody()?.string() }.orEmpty()
        return orNull { AppJson.parseToJsonElement(body).jsonObject["message"]!!.jsonPrimitive.content }
            ?: "Could not send the request (HTTP ${res.code()})."
    }
    c.refreshProfile()
    return null
}
