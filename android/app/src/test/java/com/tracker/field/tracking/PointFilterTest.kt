package com.tracker.field.tracking

import com.tracker.field.data.TrackingConfig
import com.tracker.field.tracking.Verdict.DROP
import com.tracker.field.tracking.Verdict.HEARTBEAT
import com.tracker.field.tracking.Verdict.MOVE
import org.junit.Assert.assertEquals
import org.junit.Test

class PointFilterTest {
    private val lat = 22.57
    private fun east(m: Double) = 88.36 + m / (111_195 * Math.cos(Math.toRadians(lat))) // 111,195 m/° = Earth radius used in distanceM
    private fun filter() = PointFilter(TrackingConfig())

    @Test fun dropsInaccurateFix() {
        assertEquals(DROP, filter().accept(lat, 88.36, accuracy = 80f, elapsedMs = 0))
    }

    @Test fun dropsJumpThenRecoversAfterThreeInARow() {
        val f = filter()
        assertEquals(MOVE, f.accept(lat, east(0.0), 5f, 0))
        assertEquals(DROP, f.accept(lat, east(5_000.0), 5f, 10_000))   // 1,800 km/h
        assertEquals(DROP, f.accept(lat, east(5_030.0), 5f, 20_000))
        assertEquals(MOVE, f.accept(lat, east(5_060.0), 5f, 30_000))   // 3rd in a row → re-anchor
        assertEquals(MOVE, f.accept(lat, east(5_100.0), 5f, 40_000))   // normal again
    }

    @Test fun dropsTinyMovesButKeepsHeartbeat() {
        val f = filter()
        assertEquals(MOVE, f.accept(lat, east(0.0), 5f, 0))
        assertEquals(DROP, f.accept(lat, east(3.0), 5f, 60_000))       // 3 m, 1 min
        assertEquals(HEARTBEAT, f.accept(lat, east(3.0), 60f, 121_000)) // 2 min keep-alive; looser accuracy OK
        assertEquals(DROP, f.accept(lat, east(8.0), 5f, 130_000))      // heartbeat did not move the anchor
        assertEquals(125_000L, f.msSinceMove(125_000))
    }

    @Test fun moveMustBeatBothAccuracyCircles() {
        val f = filter()
        assertEquals(MOVE, f.accept(lat, east(0.0), 25f, 0))
        assertEquals(DROP, f.accept(lat, east(30.0), 25f, 10_000))     // 30 m < 25 + 25
        assertEquals(MOVE, f.accept(lat, east(60.0), 25f, 20_000))
    }

    @Test fun keepsNormalDriving() {
        val f = filter()
        assertEquals(MOVE, f.accept(lat, east(0.0), 5f, 0))
        assertEquals(MOVE, f.accept(lat, east(100.0), 5f, 10_000))     // 36 km/h
    }

    @Test fun distanceIsAccurate() {
        assertEquals(1000.0, PointFilter.distanceM(lat, east(0.0), lat, east(1000.0)), 1.0)
    }
}
