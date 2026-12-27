package com.tracker.field.data

import android.content.Context
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.core.stringSetPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.runBlocking

private val Context.store by preferencesDataStore("session")

/** Consent gate (pure, unit-tested): unknown current version (no `/me` yet) counts as "not agreed". */
fun hasConsent(agreed: String?, current: String?) = current != null && agreed == current

class Session(private val context: Context) {
    private object K {
        val TOKEN = stringPreferencesKey("token")
        val EMPLOYEE = longPreferencesKey("employee_id")
        val PROFILE = stringPreferencesKey("profile")
        val ON_DUTY = booleanPreferencesKey("on_duty")
        val CONSENT = stringPreferencesKey("consent_version")   // agreed version (from /me or POST /consent)
        val PRIVACY = stringPreferencesKey("privacy_version")   // current version (from /me)
        val ASKED = stringSetPreferencesKey("asked_permissions") // permissions requested at least once (9.14)
        val ONBOARDED = booleanPreferencesKey("onboarded")       // permissions screen finished once (9.14)
        val CHECKED_IN_AT = longPreferencesKey("checked_in_at")  // Step 11 attendance
        val REMIND_AT = longPreferencesKey("remind_at")
        val TRACK_UNTIL = longPreferencesKey("track_until")
        val BREAK_SINCE = longPreferencesKey("break_since")
        val BREAK_TYPE = stringPreferencesKey("break_type")
        val CHECKED_OUT_AT = longPreferencesKey("checked_out_at")      // 2026-12-27: own last check-out (re-check-in needs approval)
        val USED_REQUEST = longPreferencesKey("used_checkin_request")  // approved request already used for a check-in
    }

    // Cached for synchronous readers (OkHttp interceptor, receivers, location callback)
    @Volatile var token: String? = null
        private set
    @Volatile var employeeId: Long? = null
        private set
    @Volatile var onDuty: Boolean = false
        private set
    @Volatile var consentOk: Boolean = false
        private set
    @Volatile var checkedInAt: Long? = null
        private set
    @Volatile var remindAt: Long = Long.MAX_VALUE
        private set
    @Volatile var trackUntil: Long = Long.MAX_VALUE
        private set
    @Volatile var breakSince: Long? = null      // non-null = on break (tracking paused)
        private set

    init {
        // ponytail: one small blocking read at app start; move to async init if startup profiling complains
        runBlocking {
            val p = context.store.data.first()
            token = p[K.TOKEN]; employeeId = p[K.EMPLOYEE]; onDuty = p[K.ON_DUTY] ?: false
            consentOk = hasConsent(p[K.CONSENT], p[K.PRIVACY])
            checkedInAt = p[K.CHECKED_IN_AT]
            remindAt = p[K.REMIND_AT] ?: Long.MAX_VALUE
            trackUntil = p[K.TRACK_UNTIL] ?: Long.MAX_VALUE
            breakSince = p[K.BREAK_SINCE]
        }
    }

    val profile: Flow<Profile?> = context.store.data.map { p ->
        p[K.PROFILE]?.let { AppJson.decodeFromString(Profile.serializer(), it) }
    }
    val tracking: Flow<TrackingConfig> = profile.map { it?.tracking ?: TrackingConfig() }
    val loggedIn: Flow<Boolean> = context.store.data.map { it[K.TOKEN] != null }
    val onDutyFlow: Flow<Boolean> = context.store.data.map { it[K.ON_DUTY] ?: false }
    val consentOkFlow: Flow<Boolean> = context.store.data.map { hasConsent(it[K.CONSENT], it[K.PRIVACY]) }

    val checkedInFlow: Flow<Long?> = context.store.data.map { it[K.CHECKED_IN_AT] }
    val breakFlow: Flow<Pair<Long, String?>?> = context.store.data.map { p -> p[K.BREAK_SINCE]?.let { it to p[K.BREAK_TYPE] } }

    /** Asked once + no rationale → permanently denied → "Open settings" (9.14). */
    val askedPermissions: Flow<Set<String>> = context.store.data.map { it[K.ASKED].orEmpty() }
    suspend fun markAsked(permission: String) = context.store.edit { it[K.ASKED] = it[K.ASKED].orEmpty() + permission }

    /** Optional permissions (notifications, activity, battery) are offered once; afterwards only required ones gate Home. */
    val onboarded: Flow<Boolean> = context.store.data.map { it[K.ONBOARDED] ?: false }
    suspend fun setOnboarded() = context.store.edit { it[K.ONBOARDED] = true }

    suspend fun privacyVersion(): String? = context.store.data.first()[K.PRIVACY]

    suspend fun saveConsent(agreed: String?, current: String?) {
        consentOk = hasConsent(agreed, current)
        context.store.edit { p ->
            if (agreed != null) p[K.CONSENT] = agreed else p.remove(K.CONSENT)
            if (current != null) p[K.PRIVACY] = current else p.remove(K.PRIVACY)
        }
    }

    suspend fun signIn(token: String, profile: Profile) {
        this.token = token; employeeId = profile.id
        context.store.edit {
            it[K.TOKEN] = token
            it[K.EMPLOYEE] = profile.id
            it[K.PROFILE] = AppJson.encodeToString(Profile.serializer(), profile)
        }
    }

    suspend fun saveToken(token: String) {
        this.token = token
        context.store.edit { it[K.TOKEN] = token }
    }

    suspend fun saveProfile(profile: Profile) =
        context.store.edit { it[K.PROFILE] = AppJson.encodeToString(Profile.serializer(), profile) }

    suspend fun saveTracking(config: TrackingConfig) {
        val current = profile.first() ?: return
        if (current.tracking != config) saveProfile(current.copy(tracking = config))
    }

    suspend fun setOnDuty(value: Boolean) {
        onDuty = value
        context.store.edit { it[K.ON_DUTY] = value }
    }

    /** null = not on break. */
    suspend fun setBreak(since: Long?, type: String?) {
        breakSince = since
        context.store.edit {
            if (since == null) { it.remove(K.BREAK_SINCE); it.remove(K.BREAK_TYPE) }
            else { it[K.BREAK_SINCE] = since; type?.let { t -> it[K.BREAK_TYPE] = t } }
        }
    }

    /** Last own check-out + the approved request already used (2026-12-27): drives Home's "check in again" flow. */
    val checkoutFlow: Flow<Pair<Long?, Long?>> = context.store.data.map { it[K.CHECKED_OUT_AT] to it[K.USED_REQUEST] }

    suspend fun setCheckedOut(at: Long) = context.store.edit { it[K.CHECKED_OUT_AT] = at }

    suspend fun setUsedRequest(id: Long) = context.store.edit { it[K.USED_REQUEST] = id }

    /** null = checked out. */
    suspend fun setCheckedIn(at: Long?, remindAt: Long = Long.MAX_VALUE, trackUntil: Long = Long.MAX_VALUE) {
        checkedInAt = at; this.remindAt = remindAt; this.trackUntil = trackUntil
        context.store.edit {
            if (at == null) it.remove(K.CHECKED_IN_AT) else it[K.CHECKED_IN_AT] = at
            it[K.REMIND_AT] = remindAt
            it[K.TRACK_UNTIL] = trackUntil
        }
    }

    /** Token revoked (401) or logout: drop the token, keep employee id + pending data (Step 8.9a #11). */
    suspend fun clearToken() {
        token = null; onDuty = false
        context.store.edit { it.remove(K.TOKEN); it[K.ON_DUTY] = false }
    }
}
