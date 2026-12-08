package com.tracker.field.data

import org.junit.Assert.assertEquals
import org.junit.Test

class TimeKeeperTest {
    @Test fun fixTimeComesFromTheServerAnchorNotThePhoneClock() {
        val server = 1_765_000_000_000L          // server Date at anchor
        val anchorElapsed = 50_000L              // uptime when that response arrived
        assertEquals(server - 5_000, anchored(server, anchorElapsed, elapsedMs = 45_000))   // fix 5 s before
        assertEquals(server + 60_000, anchored(server, anchorElapsed, elapsedMs = 110_000)) // fix 1 min after
    }
}
