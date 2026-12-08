package com.tracker.field.tracking

import android.Manifest
import android.annotation.SuppressLint
import android.app.Notification
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.content.pm.ServiceInfo
import android.location.Location
import android.os.BatteryManager
import android.os.Build
import android.os.Looper
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.app.ServiceCompat
import androidx.core.content.ContextCompat
import com.google.android.gms.location.LocationCallback
import com.google.android.gms.location.LocationRequest
import com.google.android.gms.location.LocationResult
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.tracker.field.App
import com.tracker.field.MainActivity
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.LocationPoint
import com.tracker.field.data.LastFix
import com.tracker.field.data.TrackingConfig
import com.tracker.field.data.dutyDeadline
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.cancel
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.drop
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import java.time.LocalDateTime
import java.time.LocalTime

class TrackingService : Service() {
    private val c by lazy { container }
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)
    private val fused by lazy { LocationServices.getFusedLocationProviderClient(this) }
    private var filter: PointFilter? = null
    private var config = TrackingConfig()
    private var still = false
    private var useActivity = false   // ACTIVITY_RECOGNITION granted

    override fun onBind(intent: Intent?) = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        val s = c.session
        val onDuty = s.employeeId != null && s.token != null && s.onDuty && s.consentOk

        // Android 14+ throws if a location FGS starts without the permission → check first, never crash-loop.
        if (!hasLocationPermission(this)) return stopAndAskResume(onDuty)
        try {
            // Must call startForeground() promptly on every start, even if we stop right after.
            ServiceCompat.startForeground(this, NOTIFICATION_ID, notification(), FOREGROUND_TYPE)
        } catch (e: Exception) { // SecurityException / ForegroundServiceStartNotAllowedException: started from background
            return stopAndAskResume(onDuty)
        }

        // intent == null: the OS restarted us after killing the process (START_STICKY). Started from the
        // background without ACCESS_BACKGROUND_LOCATION we get no location → ask the employee to tap instead.
        if (!onDuty || intent == null) return stopAndAskResume(onDuty && intent == null)

        if (filter == null) start()
        return START_STICKY // only so an OS kill ends in the "tap to resume" notification above
    }

    private fun stopAndAskResume(ask: Boolean): Int {
        if (ask) BootReceiver.notifyResume(this)
        stopSelf()
        return START_NOT_STICKY
    }

    private fun start() = scope.launch {
        startedAt = LocalDateTime.now()
        config = c.session.tracking.first()
        filter = PointFilter(config)
        useActivity = ActivityReceiver.hasPermission(this@TrackingService)
        requestUpdates()
        ActivityReceiver.register(this@TrackingService)

        // Still ↔ moving → change GPS interval (no permission → fallback in the location callback)
        if (useActivity) launch {
            c.activity.collect { setStill(it == "still") }
        }

        // Server changed tracking settings (from /me or upload response)
        launch {
            c.session.tracking.drop(1).collect {
                config = it; filter?.config = it; requestUpdates()
            }
        }

        // Uploads + duty end, checked every minute
        launch {
            var minutes = 0
            while (isActive) {
                delay(60_000)
                minutes++
                if (minutes % config.uploadEveryMin.coerceAtLeast(1) == 0) UploadWorker.enqueue(this@TrackingService)
                if (LocalDateTime.now() >= deadline()) {
                    c.session.setOnDuty(false)
                    notifyDutyEnded()
                    stopSelf()
                }
            }
        }
    }

    /** Duty end crossed while running; started after duty end → midnight (dutyDeadline). */
    private var startedAt = LocalDateTime.now()
    private suspend fun deadline(): LocalDateTime {
        val end = c.session.profile.first()?.dutyEnd ?: return LocalDateTime.MAX
        return dutyDeadline(startedAt, LocalTime.parse(end))
    }

    private fun setStill(value: Boolean) {
        if (value != still) { still = value; requestUpdates() }
    }

    @SuppressLint("MissingPermission")
    private fun requestUpdates() {
        val intervalMs = (if (still) config.intervalStillSec else config.intervalMovingSec) * 1000L
        // Balanced (Wi-Fi/cell) only when activity recognition says still: it wakes us on movement.
        // The fallback needs GPS fixes to notice movement, so it keeps high accuracy at the still interval.
        val priority = if (still && useActivity) Priority.PRIORITY_BALANCED_POWER_ACCURACY else Priority.PRIORITY_HIGH_ACCURACY
        val request = LocationRequest.Builder(priority, intervalMs)
            .setMinUpdateIntervalMillis(intervalMs / 2)
            .setMinUpdateDistanceMeters(0f)     // PointFilter decides (needs fixes for the heartbeat)
            .setWaitForAccurateLocation(true)
            .setMaxUpdateDelayMillis(intervalMs * 3) // batch delivery saves battery
            .build()
        fused.removeLocationUpdates(callback)
        fused.requestLocationUpdates(request, callback, Looper.getMainLooper())
    }

    private val callback = object : LocationCallback() {
        override fun onLocationResult(result: LocationResult) {
            val employeeId = c.session.employeeId ?: return
            val f = filter ?: return
            val battery = batteryPercent()
            val activity = c.activity.value

            val points = result.locations.mapNotNull { loc ->
                val v = f.accept(loc.latitude, loc.longitude, loc.accuracy, loc.elapsedMs())
                if (v == Verdict.DROP) null else loc.toPoint(employeeId, activity, battery, heartbeat = v == Verdict.HEARTBEAT)
            }

            if (points.isNotEmpty()) scope.launch { c.db.points().insertAll(points) }
            points.lastOrNull()?.let { c.status.onFix(LastFix(it.recordedAt, it.accuracy, !it.isHeartbeat)) }

            // No ACTIVITY_RECOGNITION: no real move for STILL_AFTER_MS → still interval; next move → moving again
            if (!useActivity) result.lastLocation?.let { setStill(f.msSinceMove(it.elapsedMs()) >= STILL_AFTER_MS) }
        }
    }

    /** Uptime-clock fix time (monotonic). `Location.time` is the phone's wall clock, not GPS time (9.7). */
    private fun Location.elapsedMs() = elapsedRealtimeNanos / 1_000_000

    private fun Location.toPoint(employeeId: Long, activity: String, battery: Int?, heartbeat: Boolean) = LocationPoint(
        employeeId = employeeId,
        lat = latitude,
        lng = longitude,
        accuracy = accuracy,
        speed = if (hasSpeed()) speed else null,
        bearing = if (hasBearing()) bearing else null,
        activity = activity,
        battery = battery,
        isMock = if (Build.VERSION.SDK_INT >= 31) isMock else @Suppress("DEPRECATION") isFromMockProvider,
        recordedAt = c.timeKeeper.trustedAt(elapsedMs()) ?: time, // phone clock only without a server anchor
        isHeartbeat = heartbeat,
    )

    private fun batteryPercent(): Int? =
        getSystemService(BatteryManager::class.java)
            ?.getIntProperty(BatteryManager.BATTERY_PROPERTY_CAPACITY)
            ?.takeIf { it in 0..100 }

    private fun openAppIntent() = PendingIntent.getActivity(
        this, 0, Intent(this, MainActivity::class.java), PendingIntent.FLAG_IMMUTABLE,
    )

    private fun notification(): Notification =
        NotificationCompat.Builder(this, App.CHANNEL_TRACKING)
            .setSmallIcon(R.drawable.ic_stat_tracking)
            .setContentTitle("On duty")
            .setContentText("Your location is shared with your company until duty ends.")
            .setOngoing(true)
            .setForegroundServiceBehavior(NotificationCompat.FOREGROUND_SERVICE_IMMEDIATE)
            .setContentIntent(openAppIntent())
            .build()

    @SuppressLint("MissingPermission") // POST_NOTIFICATIONS requested in onboarding; no-op if denied
    private fun notifyDutyEnded() {
        NotificationManagerCompat.from(this).notify(
            DUTY_END_ID,
            NotificationCompat.Builder(this, App.CHANNEL_DUTY)
                .setSmallIcon(R.drawable.ic_stat_tracking)
                .setContentTitle("Duty ended — tracking stopped")
                .setContentText("Still working? Tap to start duty again.")
                .setAutoCancel(true)
                .setContentIntent(openAppIntent())
                .build(),
        )
    }

    override fun onDestroy() {
        fused.removeLocationUpdates(callback)
        ActivityReceiver.unregister(this)
        UploadWorker.enqueue(this) // flush what's left
        scope.cancel()
        super.onDestroy()
    }

    companion object {
        private const val NOTIFICATION_ID = 1
        private const val DUTY_END_ID = 2
        private const val STILL_AFTER_MS = 3 * 60_000L
        private val FOREGROUND_TYPE =
            if (Build.VERSION.SDK_INT >= 29) ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION else 0

        fun hasLocationPermission(context: Context) =
            ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) ==
                PackageManager.PERMISSION_GRANTED

        /** Call from a user action (app in foreground) only. No permission → don't start (9.14 asks first). */
        fun start(context: Context) {
            if (hasLocationPermission(context)) {
                ContextCompat.startForegroundService(context, Intent(context, TrackingService::class.java))
            }
        }

        fun stop(context: Context) = context.stopService(Intent(context, TrackingService::class.java))
    }
}
