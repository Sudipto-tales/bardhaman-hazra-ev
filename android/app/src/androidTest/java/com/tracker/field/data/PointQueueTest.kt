package com.tracker.field.data

import androidx.room.Room
import androidx.test.core.app.ApplicationProvider
import androidx.test.ext.junit.runners.AndroidJUnit4
import kotlinx.coroutines.runBlocking
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Test
import org.junit.runner.RunWith

@RunWith(AndroidJUnit4::class)
class PointQueueTest {
    private val db = Room.inMemoryDatabaseBuilder(ApplicationProvider.getApplicationContext(), AppDb::class.java).build()
    private fun p(employee: Long, at: Long) = LocationPoint(
        employeeId = employee, lat = 0.0, lng = 0.0, accuracy = 5f, speed = null, bearing = null,
        activity = "still", battery = null, isMock = false, recordedAt = at,
    )

    @After fun close() = db.close()

    @Test fun trimDropsOldPointsAndCapsOtherEmployees() = runBlocking {
        val dao = db.points()
        dao.insertAll(listOf(p(1, 100), p(1, 5_000)) + (1..5L).map { p(2, 1_000 + it) })

        dao.deleteOlderThan(1_000)
        dao.capOthers(employeeId = 1, keep = 3)

        assertEquals(listOf(5_000L), dao.oldest(1, 10).map { it.recordedAt })
        assertEquals(listOf(1_003L, 1_004L, 1_005L), dao.oldest(2, 10).map { it.recordedAt })
    }
}
