package com.tracker.field.tracking

import android.Manifest
import android.content.Context
import android.content.pm.PackageManager
import android.location.LocationManager
import android.os.BatteryManager
import android.os.Build
import android.os.PowerManager
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import androidx.core.location.LocationManagerCompat
import com.tracker.field.attendance.isCheckedIn
import com.tracker.field.container
import com.tracker.field.data.HeartbeatDto
import com.tracker.field.data.orNull

object Heartbeat {
    /** Phone state for admin alerts. Best effort: offline → skipped (the server's "offline" alert covers it). */
    suspend fun send(context: Context) {
        val c = context.container
        if (c.session.token == null) return

        fun granted(p: String) = ContextCompat.checkSelfPermission(context, p) == PackageManager.PERMISSION_GRANTED
        val fine = granted(Manifest.permission.ACCESS_FINE_LOCATION)
        val any = fine || granted(Manifest.permission.ACCESS_COARSE_LOCATION)
        val battery = context.getSystemService(BatteryManager::class.java)
        val power = context.getSystemService(PowerManager::class.java)
        val now = c.timeKeeper.now()

        val body = HeartbeatDto(
            at = now,
            gpsOn = LocationManagerCompat.isLocationEnabled(context.getSystemService(LocationManager::class.java)),
            permission = if (any) "granted" else "denied",
            precise = fine,
            tracking = TrackingService.isRunning,
            checkedIn = isCheckedIn(c.session, now),
            onBreak = c.session.breakSince != null,
            battery = battery.getIntProperty(BatteryManager.BATTERY_PROPERTY_CAPACITY).takeIf { it in 0..100 },
            charging = battery.isCharging,
            powerSave = power.isPowerSaveMode,
            batteryOptimized = !power.isIgnoringBatteryOptimizations(context.packageName),
            pendingPoints = c.db.points().pendingTotal(),
            pendingVisits = c.db.visits().unfinishedTotal(),
            notifications = NotificationManagerCompat.from(context).areNotificationsEnabled(),
            device = "${Build.MANUFACTURER} ${Build.MODEL} · Android ${Build.VERSION.RELEASE}".take(100),
        )
        orNull { c.api.heartbeat(body) }
    }
}
