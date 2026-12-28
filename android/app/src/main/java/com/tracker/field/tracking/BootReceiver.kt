package com.tracker.field.tracking

import android.annotation.SuppressLint
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import com.tracker.field.App
import com.tracker.field.MainActivity
import com.tracker.field.R
import com.tracker.field.container

/**
 * Reboot, OEM quick boot, or a new APK installed (MY_PACKAGE_REPLACED). Without background location a
 * location FGS can't be started from here (Android 14+ throws; 11–13 get no location) → ask the employee.
 */
class BootReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val session = context.container.session
        if (session.onDuty && session.token != null) notifyResume(context)
    }

    companion object {
        @SuppressLint("MissingPermission") // POST_NOTIFICATIONS is optional (9.14); no-op if denied
        fun notifyResume(context: Context) {
            NotificationManagerCompat.from(context).notify(
                3,
                NotificationCompat.Builder(context, App.CHANNEL_DUTY)
                    .setSmallIcon(R.drawable.ic_stat_tracking)
                    .setContentTitle("Tracking paused")
                    .setColor(com.tracker.field.tracking.NotifyColor.NEEDS_YOU)
                    .setContentText("Tap to resume tracking.")
                    .setAutoCancel(true)
                    .setContentIntent(PendingIntent.getActivity(
                        context, 0, Intent(context, MainActivity::class.java), PendingIntent.FLAG_IMMUTABLE))
                    .build(),
            )
        }
    }
}
