package com.tracker.field.data

import android.content.Context
import androidx.core.content.edit
import coil.imageLoader
import coil.request.ImageRequest
import com.tracker.field.tracking.PointFilter
import kotlinx.coroutines.CancellationException
import kotlinx.serialization.builtins.ListSerializer
import kotlin.math.cos

/** null on network / HTTP / parse failure. Never swallows coroutine cancellation. */
inline fun <T> orNull(block: () -> T): T? =
    try { block() } catch (e: CancellationException) { throw e } catch (e: Exception) { null }

class Catalog(private val context: Context, private val api: Api, private val db: AppDb) {
    private val prefs = context.getSharedPreferences("catalog", Context.MODE_PRIVATE)

    /** 8.9a #1: full copy the first time, then only changes. false = offline / failed. */
    suspend fun syncStores(): Boolean {
        val since = prefs.getLong("since", 0).takeIf { it > 0 }
        val body = orNull { api.syncStores(since).body() } ?: return false
        val (active, inactive) = body.customers.partition { it.isActive }

        db.stores().applySync(full = since == null, changed = active.map { it.toEntity() }, removed = inactive.map { it.id })
        prefs.edit { putLong("since", body.serverTime); putLong("synced_at", System.currentTimeMillis()) }
        return true
    }

    fun syncDue() = System.currentTimeMillis() - prefs.getLong("synced_at", 0) > 30 * 60_000

    /** Replaces the cached product list and pre-downloads the first image of each (8.9a #5). */
    suspend fun refreshProducts(): Boolean {
        val products = orNull { api.products().body() }?.products ?: return false
        db.products().replace(products.mapIndexed { i, p ->
            ProductEntity(p.id, i, AppJson.encodeToString(ProductDto.serializer(), p))
        })
        (products.mapNotNull { it.images.firstOrNull() } + products.flatMap { it.colors }.mapNotNull { it.image }).forEach {
            context.imageLoader.enqueue(ImageRequest.Builder(context).data(it).build())
        }
        return true
    }

    suspend fun products(): List<ProductDto> =
        db.products().all().mapNotNull { orNull { AppJson.decodeFromString(ProductDto.serializer(), it.json) } } // bad row → skipped, next refresh replaces it

    /** Stores within [radiusM] of a point, nearest first. Stores without a location only show up in search. */
    suspend fun nearby(lat: Double, lng: Double, radiusM: Double = 300.0): List<Pair<StoreEntity, Double>> {
        val dLat = radiusM / 111_195
        val dLng = dLat / cos(Math.toRadians(lat))
        return db.stores().inBox(lat - dLat, lat + dLat, lng - dLng, lng + dLng)
            .filter { it.lat != null && it.lng != null }
            .map { it to PointFilter.distanceM(lat, lng, it.lat!!, it.lng!!) }
            .filter { it.second <= radiusM }
            .sortedBy { it.second }
    }

    /** Logout: company data leaves the phone (Step 8.5 note). */
    suspend fun clear() {
        db.stores().deleteAll()
        db.products().deleteAll()
        prefs.edit { clear() }
    }

    private fun StoreDto.toEntity() = StoreEntity(
        id, name, phone, email, address, city, area, pincode, storeType, lat, lng,
        contactsJson = AppJson.encodeToString(ListSerializer(ContactDto.serializer()), contacts),
    )
}

fun StoreEntity.contacts(): List<ContactDto> =
    orNull { AppJson.decodeFromString(ListSerializer(ContactDto.serializer()), contactsJson) } ?: emptyList()
