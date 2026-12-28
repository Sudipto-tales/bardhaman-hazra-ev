package com.tracker.field.visit

import android.annotation.SuppressLint
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import com.tracker.field.App
import com.tracker.field.MainActivity
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.orNull
import com.tracker.field.tracking.TrackingService
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.Response
import java.io.File
import java.io.IOException

/** Uploads this employee's pending visits, oldest first. true = try again later (network / 408 / 429 / 5xx). */
suspend fun uploadVisits(context: Context, employeeId: Long): Boolean {
    val c = context.container
    val dao = c.db.visits()
    dao.pruneUploaded(System.currentTimeMillis() - 30L * 24 * 3600_000)
    val shrunk = mutableSetOf<String>()   // uuids already re-compressed after a 413 in this run

    while (true) {
        val visit = dao.nextPending(employeeId) ?: return false
        // Stored JSON from an older app version / corrupt row: never let it stall the worker (10.6)
        val draft = orNull { visit.draft() }
        val payload = draft?.let { orNull { it.toPayload() } }
        if (draft == null || payload == null) {
            dao.save(visit.copy(status = Status.NEEDS_FIX, error = "This report could not be read. Discard it and enter it again."))
            continue
        }
        val files = draft.photos.map { File(Photos.dir(context, draft.uuid), it.file) }

        if (files.any { !it.exists() }) { // app data partly cleared: never uploadable as is
            dao.save(visit.copy(status = Status.NEEDS_FIX, error = "A photo is missing. Remove it and take it again."))
            continue
        }

        val data = AppJson.encodeToString(VisitPayload.serializer(), payload)
            .toRequestBody("text/plain".toMediaType())
        val parts = files.map {
            MultipartBody.Part.createFormData("photo_files[]", it.name, it.asRequestBody("image/jpeg".toMediaType()))
        }

        val res = try {
            c.api.submitVisit(data, parts)
        } catch (e: IOException) {
            return true
        }

        when {
            res.isSuccessful -> { // 201 new, 200 already saved (same uuid) → both are success
                dao.save(visit.copy(status = Status.UPLOADED, serverId = res.body()?.id, error = null,
                    updatedAt = System.currentTimeMillis()))
                Photos.dir(context, draft.uuid).deleteRecursively()
                if (draft.newStore != null) c.catalog.syncStores() // get the new store's server id (8.9a #2)
            }
            res.code() == 401 -> {
                c.session.clearToken()
                TrackingService.stop(context)
                return false
            }
            res.code() == 403 || res.code() == 426 -> return false // password change / app update first (Step 9.5); stays pending
            res.code() == 413 && visit.uuid !in shrunk -> { // a photo > 1024 KB: re-compress once, same visit comes next
                shrunk += visit.uuid
                files.forEach { Photos.shrink(it) }
            }
            res.code() == 408 || res.code() == 429 || res.code() >= 500 -> return true
            else -> { // 422, 413 after shrinking …: never accepted as is → employee fixes it (8.9a #10, never deleted)
                dao.save(visit.copy(status = Status.NEEDS_FIX, error = errorText(res), updatedAt = System.currentTimeMillis()))
                notifyNeedsFix(context, visit.storeName)
            }
        }
    }
}

/** Laravel 422 body: {"message": "...", "errors": {"field": ["msg", ...]}} */
private fun errorText(res: Response<*>): String {
    val body = orNull { res.errorBody()?.string() }.orEmpty()
    return orNull {
        AppJson.parseToJsonElement(body).jsonObject["errors"]!!.jsonObject.values
            .flatMap { it.jsonArray.map { m -> m.jsonPrimitive.content } }
            .joinToString("\n")
    } ?: "The server rejected this report (HTTP ${res.code()}). Contact your admin."
}

@SuppressLint("MissingPermission") // POST_NOTIFICATIONS requested in onboarding
private fun notifyNeedsFix(context: Context, storeName: String) {
    NotificationManagerCompat.from(context).notify(
        storeName.hashCode(),
        NotificationCompat.Builder(context, App.CHANNEL_DUTY)
            .setSmallIcon(R.drawable.ic_stat_tracking)
            .setContentTitle("Visit report needs a fix")
            .setColor(com.tracker.field.tracking.NotifyColor.NEEDS_YOU)
            .setContentText("$storeName — open the app to correct and resend it.")
            .setAutoCancel(true)
            .setContentIntent(PendingIntent.getActivity(context, 0, Intent(context, MainActivity::class.java), PendingIntent.FLAG_IMMUTABLE))
            .build(),
    )
}
