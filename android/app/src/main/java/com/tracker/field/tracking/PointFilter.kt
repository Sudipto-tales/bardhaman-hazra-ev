package com.tracker.field.tracking

import com.tracker.field.data.TrackingConfig
import kotlin.math.asin
import kotlin.math.cos
import kotlin.math.pow
import kotlin.math.sin
import kotlin.math.sqrt

/**
 * Decides which GPS fixes are stored. No Android dependencies → plain JUnit tests.
 * Server re-checks accuracy and does full jump filtering per day (Steps 5–6); this only keeps junk off the phone.
 */
enum class Verdict { DROP, MOVE, HEARTBEAT }

class PointFilter(@Volatile var config: TrackingConfig) {
    private var lastLat = 0.0       // anchor = last accepted move
    private var lastLng = 0.0
    private var lastAcc = 0f
    private var lastMoveMs = 0L
    private var lastSavedMs = 0L    // last stored point (move or heartbeat)
    private var hasLast = false
    private var rejectStreak = 0

    /** [elapsedMs] = `Location.elapsedRealtimeNanos / 1_000_000`: monotonic, immune to phone clock changes. */
    fun accept(lat: Double, lng: Double, accuracy: Float, elapsedMs: Long): Verdict {
        if (!hasLast) return if (accuracy > config.maxAccuracyM) Verdict.DROP else move(lat, lng, accuracy, elapsedMs)
        if (elapsedMs <= lastSavedMs) return Verdict.DROP

        if (accuracy <= config.maxAccuracyM) {
            val d = distanceM(lastLat, lastLng, lat, lng)
            val dtSec = (elapsedMs - lastMoveMs) / 1000.0
            if (d / dtSec * 3.6 > config.maxSpeedKmh) {
                // 3 jumps in a row: the anchor was the bad one → re-anchor here
                return if (++rejectStreak >= 3) move(lat, lng, accuracy, elapsedMs) else Verdict.DROP
            }
            if (d > maxOf(config.minDistanceM.toFloat(), lastAcc + accuracy)) return move(lat, lng, accuracy, elapsedMs)
        }

        // Barely moved: one keep-alive point every HEARTBEAT_SEC. Looser accuracy is fine (no distance from it),
        // and needed: when still, the service uses balanced power (Wi-Fi / cell fixes, 9.11).
        if (elapsedMs - lastSavedMs >= HEARTBEAT_SEC * 1000L && accuracy <= maxOf(config.maxAccuracyM, HEARTBEAT_MAX_ACCURACY_M)) {
            lastSavedMs = elapsedMs
            return Verdict.HEARTBEAT
        }
        return Verdict.DROP
    }

    /** For the no-activity-recognition fallback (9.11): time since the last real move. */
    fun msSinceMove(elapsedMs: Long): Long = if (hasLast) elapsedMs - lastMoveMs else 0L

    private fun move(lat: Double, lng: Double, accuracy: Float, elapsedMs: Long): Verdict {
        lastLat = lat; lastLng = lng; lastAcc = accuracy
        lastMoveMs = elapsedMs; lastSavedMs = elapsedMs; hasLast = true; rejectStreak = 0
        return Verdict.MOVE
    }

    companion object {
        const val HEARTBEAT_SEC = 120
        const val HEARTBEAT_MAX_ACCURACY_M = 100

        fun distanceM(lat1: Double, lng1: Double, lat2: Double, lng2: Double): Double {
            val dLat = Math.toRadians(lat2 - lat1)
            val dLng = Math.toRadians(lng2 - lng1)
            val h = sin(dLat / 2).pow(2) +
                cos(Math.toRadians(lat1)) * cos(Math.toRadians(lat2)) * sin(dLng / 2).pow(2)
            return 2 * 6_371_000 * asin(sqrt(h))
        }
    }
}
