package com.tracker.field.tracking

import android.content.Context
import androidx.work.BackoffPolicy
import androidx.work.Constraints
import androidx.work.CoroutineWorker
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.ExistingWorkPolicy
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import com.tracker.field.AppContainer
import com.tracker.field.attendance.uploadAttendance
import com.tracker.field.container
import com.tracker.field.data.LocationBatch
import com.tracker.field.visit.uploadVisits
import kotlinx.coroutines.flow.first
import java.io.IOException
import java.util.concurrent.TimeUnit

class UploadWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {

    override suspend fun doWork(): Result {
        val c = applicationContext.container
        val employeeId = c.session.employeeId ?: return Result.success()
        var retry = false

        // Points first (live map). Each upload runs even if an earlier one failed; a 401 clears the token,
        // which skips the rest. Logged out / revoked: data is kept for the same employee.
        if (c.session.token != null) retry = uploadPoints(c, employeeId) || retry
        if (c.session.token != null) retry = uploadAttendance(applicationContext, employeeId) || retry // Step 11
        if (c.session.token != null) retry = uploadVisits(applicationContext, employeeId) || retry   // Step 10
        if (c.session.token != null && c.catalog.syncDue()) c.catalog.syncStores()

        return if (retry) Result.retry() else Result.success()
    }

    /** true = try again later (network / 408 / 429 / 5xx). */
    private suspend fun uploadPoints(c: AppContainer, employeeId: Long): Boolean {
        val dao = c.db.points()
        dao.deleteOlderThan(c.timeKeeper.now() - c.session.tracking.first().maxBacklogDays * 86_400_000L)
        dao.capOthers(employeeId, OTHERS_MAX)

        while (true) {
            val batch = dao.oldest(employeeId, BATCH)
            if (batch.isEmpty()) return false

            val response = try {
                c.api.uploadLocations(LocationBatch(batch.map { it.toDto() }))
            } catch (e: IOException) {
                return true
            }

            when (response.code()) {
                in 200..299 -> {
                    dao.delete(batch.map { it.id })
                    response.body()?.tracking?.let { c.session.saveTracking(it) }
                    c.status.onSync(System.currentTimeMillis())
                }
                422 -> dao.delete(batch.map { it.id }) // malformed, never succeeds (Step 5)
                401 -> {
                    c.session.clearToken()
                    TrackingService.stop(applicationContext)
                    return false
                }
                403, 426 -> return false // password change / app update first (9.5); points stay queued
                else -> return true      // 408 / 429 / 5xx
            }
        }
    }

    companion object {
        private const val BATCH = 500
        private const val OTHERS_MAX = 20_000 // ~2 duty days of another employee's points
        private const val WORK = "upload"
        private val NETWORK = Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build()

        /** The only way to run an upload: one unique work name → never two uploads at once. */
        fun enqueue(context: Context) {
            WorkManager.getInstance(context).enqueueUniqueWork(
                WORK,
                ExistingWorkPolicy.KEEP, // a running upload loops until the queue is empty
                OneTimeWorkRequestBuilder<UploadWorker>()
                    .setConstraints(NETWORK)
                    // Linear: retries stay ≤ a few minutes apart for the live map (exponential reaches hours).
                    // Offline time doesn't count: the network constraint just waits.
                    .setBackoffCriteria(BackoffPolicy.LINEAR, 60, TimeUnit.SECONDS)
                    .build(),
            )
        }

        fun schedulePeriodic(context: Context) {
            WorkManager.getInstance(context).enqueueUniquePeriodicWork(
                "upload-kick",
                ExistingPeriodicWorkPolicy.KEEP,
                PeriodicWorkRequestBuilder<UploadKickWorker>(15, TimeUnit.MINUTES).build(),
            )
        }
    }
}

/** 15-min safety net (off duty, service killed). Uploads nothing itself: it only enqueues [UploadWorker]. */
class UploadKickWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        UploadWorker.enqueue(applicationContext)
        return Result.success()
    }
}
