package com.tracker.field.attendance

import android.content.Context
import com.tracker.field.AppContainer
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.AttendanceEntity
import com.tracker.field.data.AttendanceOptions
import com.tracker.field.data.AttendancePayload
import com.tracker.field.data.Profile
import com.tracker.field.data.Session
import com.tracker.field.tracking.DutyWindow
import com.tracker.field.tracking.Heartbeat
import com.tracker.field.tracking.PointFilter
import com.tracker.field.tracking.TrackingService
import com.tracker.field.tracking.UploadWorker
import com.tracker.field.visit.Fix
import com.tracker.field.visit.capture
import kotlinx.coroutines.flow.first
import java.time.LocalTime
import java.time.ZoneId
import java.util.Locale
import java.util.UUID

/** Office rule for check-in. Accuracy counts in the employee's favour. */
fun officeError(o: AttendanceOptions, fix: Fix): String? {
    val office = o.office?.takeIf { o.officeRequired } ?: return null
    val d = PointFilter.distanceM(office.lat, office.lng, fix.lat, fix.lng)
    return if (d > office.radiusM + fix.accuracy) {
        "You are %.1f km from the office. Check-in is allowed only at the office.".format(Locale.US, d / 1000)
    } else null
}

/** Checked in, and the day hasn't ended yet (12 midnight, company time zone). */
fun isCheckedIn(session: Session, now: Long): Boolean = session.checkedInAt != null && now < session.trackUntil

/**
 * Restore check-in state from the server at login (Step 9.15). Shown as checked in; tracking stays off
 * until "Resume tracking" (the phone may hold a check-out the server hasn't received yet). Only at login.
 */
suspend fun restoreCheckInState(c: AppContainer, employee: Profile) {
    val today = employee.attendanceToday
    val since = today.since?.takeIf { today.checkedIn } ?: return
    val (remindAt, until) = DutyWindow.compute(since, LocalTime.parse(employee.dutyEnd), ZoneId.of(employee.attendance.timezone))
    c.session.setCheckedIn(since, remindAt, until)
    today.onBreakSince?.let { c.session.setBreak(it, today.breakType) }
}

/**
 * Saves a check-in / check-out / break start / break end (offline OK) and starts, pauses or stops tracking.
 * GPS only — no selfie (2026-12-23). Returns an error message, or null on success.
 */
suspend fun punch(context: Context, type: String, breakType: String? = null, note: String? = null): String? {
    val c = context.container
    val employeeId = c.session.employeeId ?: return "Not logged in."
    val profile = c.session.profile.first() ?: return "Not logged in."
    if (!c.session.consentOk) return "Agree to the privacy notice first."   // TrackingService refuses without it (Step 9)

    val cap = capture(context, waitMs = if (type.startsWith("break")) 10_000 else 20_000)
    val fix = cap.fix ?: return "No location. Turn on location (GPS) and try again."
    if (type == "in") officeError(profile.attendance, fix)?.let { return it }

    suspend fun record(id: String, t: String, bt: String?, n: String?) {
        val payload = AttendancePayload(id, t, bt, n, cap.now, fix.lat, fix.lng, fix.accuracy, fix.isMock, fix.time, cap.clockSuspect)
        c.db.attendance().save(AttendanceEntity(
            uuid = id, employeeId = employeeId, type = t, at = cap.now, status = "pending",
            payloadJson = AppJson.encodeToString(AttendancePayload.serializer(), payload),
        ))
    }

    // Check-out during a break: close the break first (same time; server orders break_end before out)
    if (type == "out" && c.session.breakSince != null) record(UUID.randomUUID().toString(), "break_end", null, null)
    record(UUID.randomUUID().toString(), type, breakType, note?.trim()?.ifBlank { null })

    when (type) {
        "in" -> {
            val (remindAt, until) = DutyWindow.compute(cap.now, LocalTime.parse(profile.dutyEnd), ZoneId.of(profile.attendance.timezone))
            c.session.setCheckedIn(cap.now, remindAt, until)
            c.session.setOnDuty(true)
            TrackingService.start(context)       // user tap → app in foreground → allowed (Step 9)
        }
        "break_start" -> {
            c.session.setBreak(cap.now, breakType)
            c.session.setOnDuty(false)
            TrackingService.stop(context)        // paused: no location points during the break
        }
        "break_end" -> {
            c.session.setBreak(null, null)
            c.session.setOnDuty(true)
            TrackingService.start(context)       // user tap → allowed
        }
        "out" -> {
            c.session.setBreak(null, null)
            c.session.setCheckedIn(null)
            c.session.setCheckedOut(cap.now)     // checking in again today needs an admin's approval (2026-12-27)
            c.session.setOnDuty(false)
            TrackingService.stop(context)        // onDestroy flushes uploads
        }
    }
    Heartbeat.send(context)                      // state changed → admin alerts resolve at once (Step 12)
    UploadWorker.enqueue(context)
    return null
}
