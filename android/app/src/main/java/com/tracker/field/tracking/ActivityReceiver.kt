package com.tracker.field.tracking

import android.Manifest
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.content.ContextCompat
import com.google.android.gms.location.ActivityRecognition
import com.google.android.gms.location.ActivityTransition
import com.google.android.gms.location.ActivityTransitionRequest
import com.google.android.gms.location.ActivityTransitionResult
import com.google.android.gms.location.DetectedActivity
import com.tracker.field.container

class ActivityReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val event = ActivityTransitionResult.extractResult(intent)?.transitionEvents
            ?.lastOrNull { it.transitionType == ActivityTransition.ACTIVITY_TRANSITION_ENTER } ?: return

        context.container.setActivity( // persisted: survives process death (9.4)
            when (event.activityType) {
                DetectedActivity.STILL -> "still"
                DetectedActivity.WALKING, DetectedActivity.RUNNING -> "walking"
                DetectedActivity.IN_VEHICLE, DetectedActivity.ON_BICYCLE -> "vehicle"
                else -> "unknown"
            }
        )
    }

    companion object {
        private val TYPES = listOf(
            DetectedActivity.STILL, DetectedActivity.WALKING, DetectedActivity.RUNNING,
            DetectedActivity.IN_VEHICLE, DetectedActivity.ON_BICYCLE,
        )

        private fun pendingIntent(context: Context) = PendingIntent.getBroadcast(
            context, 0, Intent(context, ActivityReceiver::class.java),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_MUTABLE, // system adds the result extras
        )

        fun hasPermission(context: Context) = Build.VERSION.SDK_INT < 29 ||
            ContextCompat.checkSelfPermission(context, Manifest.permission.ACTIVITY_RECOGNITION) == PackageManager.PERMISSION_GRANTED

        @Suppress("MissingPermission")
        fun register(context: Context) {
            if (!hasPermission(context)) return // tracking falls back to "no move for 3 min → still" (9.11)
            val transitions = TYPES.map {
                ActivityTransition.Builder()
                    .setActivityType(it)
                    .setActivityTransition(ActivityTransition.ACTIVITY_TRANSITION_ENTER)
                    .build()
            }
            ActivityRecognition.getClient(context)
                .requestActivityTransitionUpdates(ActivityTransitionRequest(transitions), pendingIntent(context))
        }

        @Suppress("MissingPermission")
        fun unregister(context: Context) {
            if (hasPermission(context)) {
                ActivityRecognition.getClient(context).removeActivityTransitionUpdates(pendingIntent(context))
            }
        }
    }
}
