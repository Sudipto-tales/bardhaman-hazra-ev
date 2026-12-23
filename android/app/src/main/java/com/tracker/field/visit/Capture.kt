package com.tracker.field.visit

import android.annotation.SuppressLint
import android.content.Context
import android.location.Location
import android.os.Build
import com.google.android.gms.location.CurrentLocationRequest
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.google.android.gms.tasks.CancellationTokenSource
import com.tracker.field.container
import com.tracker.field.data.orNull
import kotlinx.coroutines.tasks.await

data class Capture(val fix: Fix?, val now: Long, val clockSuspect: Boolean)

/**
 * Best fix within [waitMs], else the last known fix with its real time (8.9a #6).
 * `now` = server-anchored time (Step 9.7), else the phone clock (then `clockSuspect` is true).
 * Fix time: `Location.time` is the phone's wall clock, not GPS time → map `elapsedRealtimeNanos` onto the
 * server anchor (`trustedAt`); `Location.time` only when there is no anchor since boot.
 */
@SuppressLint("MissingPermission") // location permission is required before the app reaches Home (Step 9.14)
suspend fun capture(context: Context, waitMs: Long): Capture {
    val fused = LocationServices.getFusedLocationProviderClient(context)
    val request = CurrentLocationRequest.Builder()
        .setPriority(Priority.PRIORITY_HIGH_ACCURACY)
        .setDurationMillis(waitMs)
        .setMaxUpdateAgeMillis(30_000)            // fix from the last 30 s (e.g. tracking service) is fine
        .build()
    val cts = CancellationTokenSource()
    val loc = orNull { fused.getCurrentLocation(request, cts.token).await(cts) }
        ?: orNull { fused.lastLocation.await() }

    val tk = context.container.timeKeeper
    return Capture(
        fix = loc?.let {
            val time = tk.trustedAt(it.elapsedRealtimeNanos / 1_000_000) ?: it.time
            Fix(it.latitude, it.longitude, it.accuracy, time, it.mock())
        },
        now = tk.now(),
        clockSuspect = tk.clockSuspect(),
    )
}

fun Location.mock(): Boolean = if (Build.VERSION.SDK_INT >= 31) isMock else @Suppress("DEPRECATION") isFromMockProvider
