package com.tracker.field.data

import android.content.Context
import android.os.SystemClock
import android.provider.Settings
import androidx.core.content.edit
import kotlin.math.abs

class TimeKeeper(private val context: Context) {
    private val prefs = context.getSharedPreferences("time", Context.MODE_PRIVATE)

    private fun bootCount() = Settings.Global.getInt(context.contentResolver, Settings.Global.BOOT_COUNT, -1)

    fun onServerTime(serverMs: Long) = prefs.edit {
        putLong("server", serverMs)
        putLong("elapsed", SystemClock.elapsedRealtime())
        putInt("boot", bootCount())
    }

    /**
     * Server-anchored wall time of an `elapsedRealtime` timestamp (e.g. `Location.elapsedRealtimeNanos / 1e6`),
     * or null if no server contact since the last reboot.
     */
    fun trustedAt(elapsedMs: Long): Long? {
        if (prefs.getInt("boot", -2) != bootCount()) return null
        return anchored(prefs.getLong("server", 0), prefs.getLong("elapsed", 0), elapsedMs)
    }

    /** Server-anchored now, or null if no server contact since the last reboot. */
    fun trustedNow(): Long? = trustedAt(SystemClock.elapsedRealtime())

    /** Phone clock differs > 2 min from server-anchored time, or no anchor since reboot. */
    fun clockSuspect(): Boolean =
        trustedNow()?.let { abs(System.currentTimeMillis() - it) > 2 * 60_000 } ?: true

    /** Best available "now": server-anchored if possible, else the phone clock. */
    fun now(): Long = trustedNow() ?: System.currentTimeMillis()
}

/** Pure (unit-tested): both elapsed values are on the uptime clock, so phone clock changes don't matter. */
internal fun anchored(serverMs: Long, anchorElapsedMs: Long, elapsedMs: Long) = serverMs + (elapsedMs - anchorElapsedMs)
