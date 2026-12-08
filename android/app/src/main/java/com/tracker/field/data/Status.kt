package com.tracker.field.data

import android.content.Context
import androidx.core.content.edit
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import java.time.LocalDate
import java.time.LocalDateTime
import java.time.LocalTime

/** Last fix shown on Home (epoch ms, metres). */
data class LastFix(val at: Long, val accuracy: Float, val moving: Boolean)

/**
 * Home screen status (9.15): duty start, last fix, last sync. SharedPreferences-backed StateFlows:
 * service, worker and UI share one process, and values survive process death.
 */
class StatusStore(context: Context) {
    private val prefs = context.getSharedPreferences("status", Context.MODE_PRIVATE)

    private val _dutySince = MutableStateFlow(prefs.getLong("duty_since", 0).takeIf { it > 0 })
    val dutySince: StateFlow<Long?> = _dutySince

    private val _lastFix = MutableStateFlow(
        prefs.getLong("fix_at", 0).takeIf { it > 0 }?.let {
            LastFix(it, prefs.getFloat("fix_acc", 0f), prefs.getBoolean("fix_moving", false))
        }
    )
    val lastFix: StateFlow<LastFix?> = _lastFix

    private val _lastSync = MutableStateFlow(prefs.getLong("sync_at", 0).takeIf { it > 0 })
    val lastSync: StateFlow<Long?> = _lastSync

    fun setDutySince(ms: Long?) {
        _dutySince.value = ms
        prefs.edit { if (ms != null) putLong("duty_since", ms) else remove("duty_since") }
    }

    fun onFix(fix: LastFix) {
        _lastFix.value = fix
        prefs.edit { putLong("fix_at", fix.at); putFloat("fix_acc", fix.accuracy); putBoolean("fix_moving", fix.moving) }
    }

    fun onSync(ms: Long) {
        _lastSync.value = ms
        prefs.edit { putLong("sync_at", ms) }
    }
}

/**
 * When tracking stops by itself (pure, unit-tested). Started before duty end → at duty end.
 * Started after it ("Still working? Tap to start duty again", 9.11) → at midnight, so a forgotten
 * duty never runs into the next day.
 */
fun dutyDeadline(startedAt: LocalDateTime, dutyEnd: LocalTime): LocalDateTime {
    val today = startedAt.toLocalDate().atTime(dutyEnd)
    return if (startedAt.isBefore(today)) today else LocalDate.from(startedAt).plusDays(1).atStartOfDay()
}
