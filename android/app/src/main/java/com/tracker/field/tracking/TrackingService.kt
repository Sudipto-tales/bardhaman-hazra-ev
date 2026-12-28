package com.tracker.field.tracking

import android.Manifest
import android.annotation.SuppressLint
import android.app.Notification
import android.app.PendingIntent
import android.app.Service
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.content.pm.PackageManager
import android.content.pm.ServiceInfo
import android.location.Location
import android.location.LocationManager
import android.os.BatteryManager
import android.os.Build
import android.os.Looper
import android.provider.Settings
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.app.ServiceCompat
import androidx.core.content.ContextCompat
import androidx.core.location.LocationManagerCompat
import com.google.android.gms.location.LocationCallback
import com.google.android.gms.location.LocationRequest
import com.google.android.gms.location.LocationResult
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.tracker.field.App
import com.tracker.field.MainActivity
import com.tracker.field.R
import com.tracker.field.attendance.isCheckedIn
import com.tracker.field.container
import com.tracker.field.data.LocationPoint
import com.tracker.field.data.LastFix
import com.tracker.field.data.TrackingConfig
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.cancel
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.drop
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch

/** Notification accent (design "Notification shade"): orange while tracking, flame when it needs you, grey when done. */
object NotifyColor {
    const val TRACKING = 0xFFF7941D.toInt()
    const val NEEDS_YOU = 0xFFF0532B.toInt()
    const val DONE = 0xFF8A849B.toInt()
}

class TrackingService : Service() {
    private val c by lazy { container }
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)
    private val fused by lazy { LocationServices.getFusedLocationProviderClient(this) }
    private var filter: PointFilter? = null
    private var config = TrackingConfig()
    private var still = false
    private var useActivity = false   // ACTIVITY_RECOGNITION granted

    override fun onBind(intent: Intent?) = null

    // Location switched on/off while tracking (Step 12): warn the employee and report the state at once.
    private val gpsReceiver = object : BroadcastReceiver() {
        override fun onReceive(context: Context, intent: Intent) {
            val on = LocationManagerCompat.isLocationEnabled(getSystemService(LocationManager::class.java))
            if (on) NotificationManagerCompat.from(this@TrackingService).cancel(GPS_OFF_ID) else notifyGpsOff()
            scope.launch { Heartbeat.send(this@TrackingService) }
        }
    }

    override fun onCreate() {
        super.onCreate()
        isRunning = true
        ContextCompat.registerReceiver(this, gpsReceiver,
            IntentFilter(LocationManager.PROVIDERS_CHANGED_ACTION), ContextCompat.RECEIVER_NOT_EXPORTED)
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        val s = c.session
        val onDuty = s.employeeId != null && s.token != null && s.onDuty && s.consentOk && isCheckedIn(s, c.timeKeeper.now())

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
        config = c.session.tracking.first()
        filter = PointFilter(config)
        useActivity = ActivityReceiver.hasPermission(this@TrackingService)
        requestUpdates()
        ActivityReceiver.register(this@TrackingService)
        Heartbeat.send(this@TrackingService)   // Step 12: tracking started → resolve "tracking stopped"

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

        // Uploads, heartbeats, duty-end reminder + midnight auto check-out, checked every minute (Step 11)
        launch {
            var minutes = 0
            var reminded = false
            while (isActive) {
                delay(60_000)
                minutes++
                if (minutes % config.uploadEveryMin.coerceAtLeast(1) == 0) UploadWorker.enqueue(this@TrackingService)
                if (minutes % 15 == 0) Heartbeat.send(this@TrackingService)

                val now = c.timeKeeper.now()
                if (!reminded && now >= c.session.remindAt && now < c.session.trackUntil) {
                    reminded = true
                    notifyCheckOutReminder()
                }
                if (now >= c.session.trackUntil) {           // 12 midnight: the day is over
                    c.session.setOnDuty(false)
                    c.session.setCheckedIn(null)
                    notifyDutyEnded()
                    stopSelf()
                }
            }
        }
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
            .setColor(NotifyColor.TRACKING)
            .setContentText("Your location is shared with your company until duty ends.")
            .setOngoing(true)
            .setForegroundServiceBehavior(NotificationCompat.FOREGROUND_SERVICE_IMMEDIATE)
            .setContentIntent(openAppIntent())
            .build()

    @SuppressLint("MissingPermission") // POST_NOTIFICATIONS requested in onboarding; no-op if denied
    private fun notifyCheckOutReminder() {
        NotificationManagerCompat.from(this).notify(
            REMIND_ID,
            NotificationCompat.Builder(this, App.CHANNEL_DUTY)
                .setSmallIcon(R.drawable.ic_stat_tracking)
                .setContentTitle("Duty time is over")
                .setColor(NotifyColor.NEEDS_YOU)
                .setContentText("Check out in the app when you finish work.")
                .setAutoCancel(true)
                .setContentIntent(openAppIntent())
                .build(),
        )
    }

    @SuppressLint("MissingPermission") // POST_NOTIFICATIONS requested in onboarding; no-op if denied
    private fun notifyDutyEnded() {
        NotificationManagerCompat.from(this).notify(
            DUTY_END_ID,
            NotificationCompat.Builder(this, App.CHANNEL_DUTY)
                .setSmallIcon(R.drawable.ic_stat_tracking)
                .setContentTitle("Day ended — checked out automatically")
                .setColor(NotifyColor.DONE)
                .setContentText("You didn't check out, so the day was closed at 12 midnight and tracking stopped.")
                .setAutoCancel(true)
                .setContentIntent(openAppIntent())
                .build(),
        )
    }

    @SuppressLint("MissingPermission") // POST_NOTIFICATIONS requested in onboarding; no-op if denied
    private fun notifyGpsOff() {
        NotificationManagerCompat.from(this).notify(
            GPS_OFF_ID,
            NotificationCompat.Builder(this, App.CHANNEL_DUTY)
                .setSmallIcon(R.drawable.ic_stat_tracking)
                .setContentTitle("Location is off")
                .setColor(NotifyColor.NEEDS_YOU)
                .setContentText("You're on duty. Turn location on so your route is recorded.")
                .setPriority(NotificationCompat.PRIORITY_HIGH)
                .setAutoCancel(true)
                .setContentIntent(PendingIntent.getActivity(this, 1,
                    Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS), PendingIntent.FLAG_IMMUTABLE))
                .build(),
        )
    }

    override fun onDestroy() {
        fused.removeLocationUpdates(callback)
        ActivityReceiver.unregister(this)
        unregisterReceiver(gpsReceiver)
        isRunning = false
        UploadWorker.enqueue(this) // flush what's left
        scope.cancel()
        super.onDestroy()
    }

    companion object {
        @Volatile var isRunning = false
            private set

        private const val NOTIFICATION_ID = 1
        private const val DUTY_END_ID = 2
        private const val REMIND_ID = 4
        private const val GPS_OFF_ID = 7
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
