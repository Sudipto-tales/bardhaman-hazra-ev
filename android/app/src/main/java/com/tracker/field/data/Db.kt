package com.tracker.field.data

import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.Index
import androidx.room.Insert
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.RoomDatabase
import androidx.room.Transaction
import androidx.room.Upsert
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

// ── Step 10: store copy, product cache, visit drafts/queue

@Entity(tableName = "stores", indices = [Index("phone"), Index("lat", "lng")])
data class StoreEntity(
    @PrimaryKey val id: Long,          // server id; < 0 = store created on this phone, not synced yet
    val name: String,
    val phone: String,
    val email: String?,
    val address: String?,
    val city: String?,
    val area: String?,
    val pincode: String?,
    val storeType: String?,
    val lat: Double?,
    val lng: Double?,
    val contactsJson: String,          // List<ContactDto>
)

@Dao
abstract class StoreDao {
    @Upsert abstract suspend fun upsert(stores: List<StoreEntity>)
    @Query("DELETE FROM stores WHERE id IN (:ids)") abstract suspend fun delete(ids: List<Long>)
    @Query("DELETE FROM stores WHERE id < 0 AND phone IN (:phones)") abstract suspend fun deleteLocal(phones: List<String>)
    @Query("DELETE FROM stores WHERE id > 0") abstract suspend fun deleteServer()
    @Query("DELETE FROM stores") abstract suspend fun deleteAll()

    @Query("SELECT * FROM stores WHERE lat BETWEEN :minLat AND :maxLat AND lng BETWEEN :minLng AND :maxLng")
    abstract suspend fun inBox(minLat: Double, maxLat: Double, minLng: Double, maxLng: Double): List<StoreEntity>

    @Query("SELECT * FROM stores WHERE name LIKE '%' || :q || '%' OR phone LIKE '%' || :q || '%' ORDER BY name LIMIT 50")
    abstract suspend fun search(q: String): List<StoreEntity>

    @Query("SELECT * FROM stores WHERE phone = :phone LIMIT 1")
    abstract suspend fun byPhone(phone: String): StoreEntity?

    @Query("SELECT * FROM stores WHERE id = :id LIMIT 1")
    abstract suspend fun byId(id: Long): StoreEntity?

    /** One sync response. Chunks keep IN (...) under SQLite's 999-variable limit on old phones. */
    @Transaction
    open suspend fun applySync(full: Boolean, changed: List<StoreEntity>, removed: List<Long>) {
        if (full) deleteServer()
        changed.chunked(500).forEach { chunk ->
            deleteLocal(chunk.map { it.phone })  // phone-made store now exists on the server
            upsert(chunk)
        }
        removed.chunked(500).forEach { delete(it) }
    }
}

@Entity(tableName = "products")
data class ProductEntity(@PrimaryKey val id: Long, val sort: Int, val json: String) // json = ProductDto

@Dao
abstract class ProductDao {
    @Query("SELECT * FROM products ORDER BY sort") abstract suspend fun all(): List<ProductEntity>
    @Insert abstract suspend fun insertAll(products: List<ProductEntity>)
    @Query("DELETE FROM products") abstract suspend fun deleteAll()

    @Transaction
    open suspend fun replace(products: List<ProductEntity>) { deleteAll(); insertAll(products) }
}

@Entity(tableName = "visits", indices = [Index("employeeId", "status")])
data class VisitEntity(
    @PrimaryKey val uuid: String,
    val employeeId: Long,              // uploaded only while this employee is logged in (8.9a #12)
    val status: String,                // Status.*
    val storeName: String,
    val startedAt: Long,
    val draftJson: String,             // VisitDraft
    val error: String? = null,         // server message when "Needs fix"
    val serverId: Long? = null,
    val updatedAt: Long,
)

@Dao
interface VisitDao {
    @Upsert suspend fun save(visit: VisitEntity)
    @Query("SELECT * FROM visits WHERE uuid = :uuid") suspend fun get(uuid: String): VisitEntity?

    /** Auto-save. Never touches a report that was already submitted. */
    @Query("UPDATE visits SET draftJson = :json, storeName = :storeName WHERE uuid = :uuid AND status IN ('draft', 'needs_fix')")
    suspend fun saveDraft(uuid: String, json: String, storeName: String)

    @Query("SELECT * FROM visits WHERE employeeId = :employeeId AND status = 'draft' LIMIT 1")
    suspend fun draft(employeeId: Long): VisitEntity?

    @Query("SELECT * FROM visits WHERE employeeId = :employeeId AND status = 'pending' ORDER BY startedAt LIMIT 1")
    suspend fun nextPending(employeeId: Long): VisitEntity?

    @Query("SELECT * FROM visits WHERE employeeId = :employeeId AND status != 'draft' ORDER BY startedAt DESC LIMIT 30")
    fun recent(employeeId: Long): Flow<List<VisitEntity>>

    /** Visits tab: everything on the phone, newest first (uploaded ones are pruned after 30 days). */
    @Query("SELECT * FROM visits WHERE employeeId = :employeeId ORDER BY startedAt DESC LIMIT 300")
    fun all(employeeId: Long): Flow<List<VisitEntity>>

    @Query("SELECT COUNT(*) FROM visits WHERE employeeId = :employeeId AND status = 'pending'")
    fun pendingCount(employeeId: Long): Flow<Int>

    @Query("SELECT COUNT(*) FROM visits WHERE status IN ('draft', 'pending', 'needs_fix')")
    suspend fun unfinishedTotal(): Int

    @Query("DELETE FROM visits WHERE uuid = :uuid") suspend fun delete(uuid: String)
    @Query("DELETE FROM visits WHERE status = 'uploaded' AND updatedAt < :before") suspend fun pruneUploaded(before: Long)
    @Query("DELETE FROM visits") suspend fun deleteAll()
}

// ── Step 11: attendance queue (check-in / check-out / break, offline; GPS only — no selfie)

@Entity(tableName = "attendance")
data class AttendanceEntity(
    @PrimaryKey val uuid: String,
    val employeeId: Long,
    val type: String,            // in | out | break_start | break_end
    val at: Long,
    val status: String,          // pending | rejected (uploaded rows are deleted)
    val payloadJson: String,     // AttendancePayload
    val error: String? = null,
)

@Dao
interface AttendanceDao {
    @Upsert suspend fun save(a: AttendanceEntity)

    @Query("SELECT * FROM attendance WHERE employeeId = :employeeId AND status = 'pending' ORDER BY at, rowid LIMIT 1")
    suspend fun nextPending(employeeId: Long): AttendanceEntity?

    @Query("SELECT COUNT(*) FROM attendance WHERE status = 'pending'")
    suspend fun pendingTotal(): Int

    @Query("SELECT * FROM attendance WHERE employeeId = :employeeId AND status = 'rejected' ORDER BY at DESC")
    fun rejected(employeeId: Long): Flow<List<AttendanceEntity>>

    @Query("DELETE FROM attendance WHERE uuid = :uuid") suspend fun delete(uuid: String)
    @Query("DELETE FROM attendance") suspend fun deleteAll()
}

@Database(
    entities = [LocationPoint::class, StoreEntity::class, ProductEntity::class, VisitEntity::class, AttendanceEntity::class],
    version = 1,
    exportSchema = true,   // schema JSON → app/schemas (9.2); commit it
)
abstract class AppDb : RoomDatabase() {
    abstract fun points(): PointDao
    abstract fun stores(): StoreDao
    abstract fun products(): ProductDao
    abstract fun visits(): VisitDao
    abstract fun attendance(): AttendanceDao
}
