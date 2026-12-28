package com.tracker.field.attendance

import android.annotation.SuppressLint
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.edit
import androidx.work.CoroutineWorker
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import com.tracker.field.App
import com.tracker.field.MainActivity
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.orNull
import com.tracker.field.tracking.Heartbeat
import kotlinx.coroutines.flow.first
import java.time.Instant
import java.time.LocalTime
import java.time.ZoneId
import java.util.concurrent.TimeUnit

class ReminderWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {

    override suspend fun doWork(): Result {
        val c = applicationContext.container
        if (c.session.token == null) return Result.success()
        Heartbeat.send(applicationContext)   // Step 12: covers a killed service (tracking stopped / offline alerts)
        var profile = c.session.profile.first() ?: return Result.success()
        val prefs = applicationContext.getSharedPreferences("reminders", Context.MODE_PRIVATE)
        val now = c.timeKeeper.now()
        val local = Instant.ofEpochMilli(now).atZone(ZoneId.of(profile.attendance.timezone))

        // Day ended at 12 midnight: clear phone state (the server writes the automatic records)
        if (c.session.checkedInAt != null && !isCheckedIn(c.session, now)) {
            c.session.setBreak(null, null)
            c.session.setCheckedIn(null)
            return Result.success()
        }

        // "Still on break?" every breakReminderMin (first one breakReminderMin after the start)
        c.session.breakSince?.let { since ->
            val last = prefs.getLong("break_reminded_at", 0).coerceAtLeast(since)
            if (now - last >= profile.attendance.breakReminderMin * 60_000L) {
                notify(BREAK_ID, "Still on break?", "On break for ${(now - since) / 60_000} min. Tracking is paused. Tap to end the break.")
                prefs.edit { putLong("break_reminded_at", now) }
            }
            return Result.success()
        }

        // "Not checked in yet": once a day, duty start + N min … duty end, not an off day
        val today = local.toLocalDate().toString()
        val from = LocalTime.parse(profile.dutyStart).plusMinutes(profile.attendance.checkinReminderMin.toLong())
        if (c.session.checkedInAt == null && prefs.getString("checkin_reminded", null) != today &&
            local.toLocalTime() in from..LocalTime.parse(profile.dutyEnd)
        ) {
            if (profile.attendanceToday.date != today) {   // refresh today's off-day info (offline → keep cached)
                orNull { c.api.me().body() }?.employee?.let { c.applyProfile(it); profile = it }
            }
            val t = profile.attendanceToday
            if (!(t.date == today && (t.offReason != null || t.checkedIn))) {
                notify(CHECKIN_ID, "Not checked in yet", "Your duty started at ${profile.dutyStart.take(5)}. Open the app to check in.")
            }
            prefs.edit { putString("checkin_reminded", today) }
        }
        return Result.success()
    }

    @SuppressLint("MissingPermission")
    private fun notify(id: Int, title: String, text: String) {
        NotificationManagerCompat.from(applicationContext).notify(id,
            NotificationCompat.Builder(applicationContext, App.CHANNEL_DUTY)
                .setSmallIcon(R.drawable.ic_stat_tracking)
                .setContentTitle(title)
                .setColor(com.tracker.field.tracking.NotifyColor.NEEDS_YOU)   // reminders = it needs you
                .setContentText(text)
                .setAutoCancel(true)
                .setContentIntent(PendingIntent.getActivity(applicationContext, 0,
                    Intent(applicationContext, MainActivity::class.java), PendingIntent.FLAG_IMMUTABLE))
                .build())
    }

    companion object {
        private const val CHECKIN_ID = 5
        private const val BREAK_ID = 6

        /** App.onCreate(), next to UploadWorker.schedulePeriodic(). No network needed. */
        fun schedule(context: Context) {
            WorkManager.getInstance(context).enqueueUniquePeriodicWork(
                "reminders", ExistingPeriodicWorkPolicy.KEEP,
                PeriodicWorkRequestBuilder<ReminderWorker>(15, TimeUnit.MINUTES).build(),
            )
        }
    }
}
