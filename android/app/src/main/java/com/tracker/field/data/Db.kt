package com.tracker.field.data

import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.Index
import androidx.room.Insert
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.RoomDatabase
import kotlinx.coroutines.flow.Flow

@Entity(tableName = "points", indices = [Index("employeeId", "recordedAt")])
data class LocationPoint(
    @PrimaryKey(autoGenerate = true) val id: Long = 0,
    val employeeId: Long,          // only uploaded while this employee is logged in (8.9a #12)
    val lat: Double,
    val lng: Double,
    val accuracy: Float,
    val speed: Float?,
    val bearing: Float?,
    val activity: String,
    val battery: Int?,
    val isMock: Boolean,
    val recordedAt: Long,          // fix time, epoch ms: server-anchored from elapsedRealtimeNanos (9.7)
    val isHeartbeat: Boolean = false, // stationary keep-alive, not a move (9.9)
) {
    fun toDto() = PointDto(lat, lng, accuracy, speed, bearing, activity, battery, isMock, recordedAt, isHeartbeat)
}

@Dao
interface PointDao {
    @Insert suspend fun insertAll(points: List<LocationPoint>)

    @Query("SELECT * FROM points WHERE employeeId = :employeeId ORDER BY recordedAt LIMIT :limit")
    suspend fun oldest(employeeId: Long, limit: Int): List<LocationPoint>

    @Query("DELETE FROM points WHERE id IN (:ids)")
    suspend fun delete(ids: List<Long>)

    /** Server refuses points older than max_backlog_days (Step 5) → don't keep them forever. */
    @Query("DELETE FROM points WHERE recordedAt < :before")
    suspend fun deleteOlderThan(before: Long)

    /** Other employees' points wait for their login (8.9a #12); keep only the newest [keep]. */
    @Query("""DELETE FROM points WHERE employeeId != :employeeId AND id NOT IN
              (SELECT id FROM points WHERE employeeId != :employeeId ORDER BY recordedAt DESC LIMIT :keep)""")
    suspend fun capOthers(employeeId: Long, keep: Int)

    @Query("SELECT COUNT(*) FROM points WHERE employeeId = :employeeId")
    fun pendingCount(employeeId: Long): Flow<Int>

    @Query("SELECT COUNT(*) FROM points")
    suspend fun pendingTotal(): Int
}

@Database(entities = [LocationPoint::class], version = 1, exportSchema = true) // schema JSON → app/schemas (9.2)
abstract class AppDb : RoomDatabase() {
    abstract fun points(): PointDao
}
