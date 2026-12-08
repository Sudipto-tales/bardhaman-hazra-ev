package com.tracker.field

import android.app.Application
import android.app.NotificationChannel
import android.app.NotificationManager
import android.content.Context
import androidx.core.content.edit
import androidx.room.Room
import com.tracker.field.data.AppDb
import com.tracker.field.data.Profile
import com.tracker.field.data.Session
import com.tracker.field.data.StatusStore
import com.tracker.field.data.TimeKeeper
import com.tracker.field.data.createApi
import com.tracker.field.tracking.TrackingService
import com.tracker.field.tracking.UploadWorker
import kotlinx.coroutines.flow.MutableStateFlow

class AppContainer(private val context: Context) {
    val session = Session(context)
    val timeKeeper = TimeKeeper(context)
    val status = StatusStore(context)          // Home card: duty since, last fix, last sync
    val db = Room.databaseBuilder(context, AppDb::class.java, "tracker.db").build()

    // Set by the HTTP interceptor (9.5); MainActivity shows a blocking screen (9.15)
    val updateApkUrl = MutableStateFlow<String?>(null)   // non-null after 426 / min_app_version
    val mustChangePassword = MutableStateFlow(false)     // 403 password_change_required
    val api = createApi(session, timeKeeper, updateApkUrl, mustChangePassword)

    // Last activity survives process death (OS restart, app update) so the interval is right from the first fix
    private val activityPrefs = context.getSharedPreferences("activity", Context.MODE_PRIVATE)
    val activity = MutableStateFlow(activityPrefs.getString("last", null) ?: "unknown") // still | walking | vehicle | unknown
    fun setActivity(value: String) {
        activity.value = value
        activityPrefs.edit { putString("last", value) }
    }

    /** Every `employee` from `/login` and `/me`: profile + tracking config, consent versions, forced update. */
    suspend fun applyProfile(p: Profile) {
        session.saveProfile(p)
        session.saveConsent(agreed = p.consentVersion, current = p.privacyVersion)
        if (BuildConfig.VERSION_CODE < p.minAppVersion) updateApkUrl.value = p.apkUrl.orEmpty()
    }

    /** On app open (9.15): new duty hours, tracking config, consent version, min_app_version. 401 → login. */
    suspend fun refreshProfile() {
        if (session.token == null) return
        val res = runCatching { api.me() }.getOrNull() ?: return // offline: keep the cached profile
        when {
            res.isSuccessful -> res.body()?.employee?.let { applyProfile(it) }
            res.code() == 401 -> { session.clearToken(); TrackingService.stop(context) }
        }
    }
}

class App : Application() {
    lateinit var container: AppContainer
        private set

    override fun onCreate() {
        super.onCreate()
        container = AppContainer(this)

        getSystemService(NotificationManager::class.java).createNotificationChannels(
            listOf(
                NotificationChannel(CHANNEL_TRACKING, "Location tracking", NotificationManager.IMPORTANCE_LOW)
                    .apply { description = "Shown while you are on duty" },
                NotificationChannel(CHANNEL_DUTY, "Duty reminders", NotificationManager.IMPORTANCE_DEFAULT),
            )
        )

        UploadWorker.schedulePeriodic(this)
    }

    companion object {
        const val CHANNEL_TRACKING = "tracking"
        const val CHANNEL_DUTY = "duty"
    }
}

val Context.container: AppContainer get() = (applicationContext as App).container
