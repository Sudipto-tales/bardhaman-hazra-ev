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

    init {
        // ponytail: one small blocking read at app start; move to async init if startup profiling complains
        runBlocking {
            val p = context.store.data.first()
            token = p[K.TOKEN]; employeeId = p[K.EMPLOYEE]; onDuty = p[K.ON_DUTY] ?: false
            consentOk = hasConsent(p[K.CONSENT], p[K.PRIVACY])
        }
    }

    val profile: Flow<Profile?> = context.store.data.map { p ->
        p[K.PROFILE]?.let { AppJson.decodeFromString(Profile.serializer(), it) }
    }
    val tracking: Flow<TrackingConfig> = profile.map { it?.tracking ?: TrackingConfig() }
    val loggedIn: Flow<Boolean> = context.store.data.map { it[K.TOKEN] != null }
    val onDutyFlow: Flow<Boolean> = context.store.data.map { it[K.ON_DUTY] ?: false }
    val consentOkFlow: Flow<Boolean> = context.store.data.map { hasConsent(it[K.CONSENT], it[K.PRIVACY]) }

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

    /** Token revoked (401) or logout: drop the token, keep employee id + pending data (Step 8.9a #11). */
    suspend fun clearToken() {
        token = null; onDuty = false
        context.store.edit { it.remove(K.TOKEN); it[K.ON_DUTY] = false }
    }
}
