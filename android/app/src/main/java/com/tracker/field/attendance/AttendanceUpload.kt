package com.tracker.field.attendance

import android.content.Context
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.AttendancePayload
import com.tracker.field.data.orNull
import com.tracker.field.tracking.TrackingService
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.RequestBody.Companion.toRequestBody
import java.io.IOException

/** Uploads this employee's pending records, oldest first. true = try again later (network / 408 / 429 / 5xx). */
suspend fun uploadAttendance(context: Context, employeeId: Long): Boolean {
    val c = context.container
    val dao = c.db.attendance()

    while (true) {
        val row = dao.nextPending(employeeId) ?: return false
        // Stored JSON from an older app version / corrupt row: never stall the worker (Step 9 stored-JSON rule)
        if (orNull { AppJson.decodeFromString(AttendancePayload.serializer(), row.payloadJson) } == null) {
            dao.save(row.copy(status = "rejected", error = "This record could not be read. Tell your manager the time."))
            continue
        }

        val res = try {
            c.api.submitAttendance(row.payloadJson.toRequestBody("text/plain".toMediaType()))
        } catch (e: IOException) {
            return true
        }

        when {
            res.isSuccessful -> dao.delete(row.uuid)        // 201 new, 200 same uuid already saved → both success
            res.code() == 401 -> {
                c.session.clearToken()
                TrackingService.stop(context)
                return false
            }
            res.code() == 403 || res.code() == 426 -> return false   // password change / app update first (Step 9.5); stays pending
            res.code() == 408 || res.code() == 429 || res.code() >= 500 -> return true
            else -> dao.save(row.copy(status = "rejected", error = "HTTP ${res.code()}")) // shown on Home; never silent
        }
    }
}
