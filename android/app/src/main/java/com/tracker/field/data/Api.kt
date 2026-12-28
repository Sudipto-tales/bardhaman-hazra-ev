package com.tracker.field.data

import com.tracker.field.BuildConfig
import kotlinx.serialization.ExperimentalSerializationApi
import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonElement
import kotlinx.serialization.json.JsonNamingStrategy
import kotlinx.coroutines.flow.MutableStateFlow
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.RequestBody
import retrofit2.Response
import retrofit2.Retrofit
import retrofit2.converter.kotlinx.serialization.asConverterFactory
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Part
import retrofit2.http.Query
import java.util.concurrent.TimeUnit

@OptIn(ExperimentalSerializationApi::class)
val AppJson = Json {
    ignoreUnknownKeys = true
    explicitNulls = false
    namingStrategy = JsonNamingStrategy.SnakeCase // intervalMovingSec <-> interval_moving_sec
}

@Serializable
data class TrackingConfig(
    val intervalMovingSec: Int = 10,
    val intervalStillSec: Int = 60,
    val minDistanceM: Int = 10,
    val maxAccuracyM: Int = 30,
    val maxSpeedKmh: Int = 150,
    val uploadEveryMin: Int = 3,
    val stopRadiusM: Int = 75,
    val stopMinMinutes: Int = 5,
    val maxBacklogDays: Int = 7,
)

@Serializable
data class Profile(
    val id: Long,
    val name: String,
    val phone: String,
    val color: String,
    val dutyStart: String,   // "09:00:00" local time
    val dutyEnd: String,
    val photoUrl: String? = null,
    val mustChangePassword: Boolean = false,
    val tracking: TrackingConfig = TrackingConfig(),
    val attendance: AttendanceOptions = AttendanceOptions(),
    val attendanceToday: AttendanceToday = AttendanceToday(),
    val visitOptions: VisitOptions = VisitOptions(),   // Step 8 config/visits.php; map order = display order
    val minAppVersion: Int = 0,             // forced update (9.15)
    val latestAppVersion: Int = 0,          // newest APK; above the phone's → optional "Update available" (2026-12-27)
    val apkUrl: String? = null,
    val consentVersion: String? = null,     // privacy version this employee agreed to (null = never)
    val privacyVersion: String? = null,     // current privacy notice version, e.g. "2026-12-05"
)

@Serializable data class LoginRequest(val phone: String, val password: String, val deviceName: String)
@Serializable data class LoginResponse(val token: String, val employee: Profile)
@Serializable data class MeResponse(val employee: Profile)
@Serializable data class ConsentRequest(val version: String)
@Serializable data class ChangePasswordRequest(val currentPassword: String, val password: String, val passwordConfirmation: String)
@Serializable data class TokenResponse(val token: String)
/** Error bodies the app acts on: 426 {message, min_version, apk_url}, 403 {message, code}. */
@Serializable data class ErrorBody(
    val message: String = "", val code: String? = null, val minVersion: Int? = null, val apkUrl: String? = null,
    val reason: String? = null,             // 401 code=signed_out: account_off | password_reset | password_changed | admin | other_phone
)

@Serializable
data class PointDto(
    val lat: Double, val lng: Double, val accuracy: Float,
    val speed: Float?, val bearing: Float?, val activity: String,
    val battery: Int?, val isMock: Boolean, val recordedAt: Long,
    val isHeartbeat: Boolean,          // stationary keep-alive (9.9): server excludes it from distance
)

@Serializable data class LocationBatch(val points: List<PointDto>)
@Serializable data class BatchResponse(val received: Int, val stored: Int, val serverTime: Long, val tracking: TrackingConfig)

// ── Step 10: catalog + visit (Step 8.4 / 8.5)

@Serializable
data class VisitOptions(                       // config/visits.php (Step 8.4); map order = display order
    val outcomes: Map<String, String> = emptyMap(),
    val notInterestedReasons: Map<String, String> = emptyMap(),
    val storeTypes: Map<String, String> = emptyMap(),
    val designations: Map<String, String> = emptyMap(),
    val paymentModes: Map<String, String> = emptyMap(),
    val maxPhotos: Int = 10,
)

@Serializable
data class ContactDto(val id: Long, val name: String, val phone: String, val email: String? = null, val designation: String? = null)

@Serializable
data class StoreDto(
    val id: Long, val name: String, val phone: String,
    val email: String? = null, val address: String? = null, val city: String? = null,
    val area: String? = null, val pincode: String? = null, val storeType: String? = null,
    val lat: Double? = null, val lng: Double? = null,
    val isActive: Boolean = true,
    val contacts: List<ContactDto> = emptyList(),
)

@Serializable data class SyncResponse(val serverTime: Long, val customers: List<StoreDto>)

@Serializable
data class ProductDto(
    val id: Long, val name: String,
    val sku: String? = null, val category: String? = null, val shortDescription: String? = null,
    val specs: JsonElement? = null,            // {"Weight": "2 kg"}; PHP sends [] when empty
    val images: List<String> = emptyList(),
    val colors: List<ColorDto> = emptyList(), // per-colour photos; empty = no colour picker (only Storm has them)
    val brochureUrl: String? = null,
)

@Serializable data class ColorDto(val name: String, val hex: String? = null, val image: String? = null)

@Serializable data class ProductsResponse(val products: List<ProductDto>)
@Serializable data class VisitResult(val id: Long)

// ── Step 11: attendance (GPS only — no selfie, 2026-12-23)

@Serializable data class Office(val lat: Double, val lng: Double, val radiusM: Int)

@Serializable
data class AttendanceOptions(
    val office: Office? = null,
    val officeRequired: Boolean = false,
    val breakTypes: Map<String, String> = mapOf(
        "lunch" to "Lunch", "tea" to "Tea", "prayer" to "Prayer", "personal" to "Personal", "other" to "Other",
    ),
    val breakReminderMin: Int = 30,
    val checkinReminderMin: Int = 10,
    val timezone: String = "Asia/Kolkata",   // company time zone: the day ends at 12 midnight here
)

@Serializable
data class AttendanceToday(
    val date: String? = null,            // server's local date, "2026-12-04" (stale if not today)
    val checkedIn: Boolean = false,
    val since: Long? = null,
    val onBreakSince: Long? = null,
    val breakType: String? = null,
    val offReason: String? = null,
    // Check in again after a check-out (2026-12-27)
    val checkedOut: Boolean = false,
    val checkedOutAt: Long? = null,
    val workedMin: Int? = null,
    val session: Int = 1,
    val request: CheckinRequestDto? = null,
)

/** status: pending | approved | rejected | used | expired */
@Serializable data class CheckinRequestDto(val id: Long, val status: String, val note: String? = null)
@Serializable data class CheckinRequestBody(val reason: String)
@Serializable data class CheckinRequestResult(val request: CheckinRequestDto)

// Stored as JSON in Room (AttendanceEntity.payloadJson): fields added later get a default (Step 9 stored-JSON rule)
@Serializable
data class AttendancePayload(
    val uuid: String, val type: String, val breakType: String?, val note: String?, val at: Long,
    val lat: Double, val lng: Double, val accuracy: Float,
    val isMock: Boolean, val locationAt: Long, val clockSuspect: Boolean,
)

@Serializable data class IdResponse(val id: Long)

// ── Step 12: heartbeat (phone state for admin alerts)

@Serializable
data class HeartbeatDto(
    val at: Long,
    val gpsOn: Boolean,
    val permission: String,          // granted | denied (no background-location permission exists in the app)
    val precise: Boolean,
    val tracking: Boolean,
    val checkedIn: Boolean,
    val onBreak: Boolean,
    val battery: Int?,
    val charging: Boolean,
    val powerSave: Boolean,
    val batteryOptimized: Boolean,
    val pendingPoints: Int,
    val pendingVisits: Int,
    val notifications: Boolean,      // POST_NOTIFICATIONS (optional, Step 9.14): off → no "Tap to resume" prompts
    val device: String,              // phone make/model; app version goes in the X-App-Version header (Step 9)
)

interface Api {
    @POST("login") suspend fun login(@Body body: LoginRequest): Response<LoginResponse>
    @GET("me") suspend fun me(): Response<MeResponse>
    @POST("logout") suspend fun logout(): Response<Unit>
    @PUT("password") suspend fun changePassword(@Body body: ChangePasswordRequest): Response<TokenResponse>
    @POST("consent") suspend fun consent(@Body body: ConsentRequest): Response<Unit>
    @POST("locations/batch") suspend fun uploadLocations(@Body body: LocationBatch): Response<BatchResponse>

    @GET("customers/sync") suspend fun syncStores(@Query("since") since: Long?): Response<SyncResponse>
    @GET("products") suspend fun products(): Response<ProductsResponse>

    @Multipart @POST("visits")
    suspend fun submitVisit(
        @Part("data") data: RequestBody,
        @Part photos: List<MultipartBody.Part>,
    ): Response<VisitResult>

    // Attendance is GPS only: just the JSON payload, no selfie part (2026-12-23).
    @Multipart @POST("attendance")
    suspend fun submitAttendance(@Part("data") data: RequestBody): Response<IdResponse>

    @POST("attendance/requests") suspend fun requestCheckin(@Body body: CheckinRequestBody): Response<CheckinRequestResult>

    @POST("heartbeat") suspend fun heartbeat(@Body body: HeartbeatDto): Response<Unit>

    /** App bell: follow-ups due, long breaks, check-in answers, update (built by the server, newest first). */
    @GET("notifications") suspend fun notifications(): Response<NotificationsResponse>

    /** App Attendance tab: one month (Y-m, company time zone; null = this month). */
    @GET("attendance/history") suspend fun attendanceHistory(@Query("month") month: String?): Response<AttendanceHistory>
}

// ── Bell (2026-12-27): kind = follow_up | long_break | request | update (+ needs_fix added on the phone)
@Serializable data class NotificationItem(val id: String, val kind: String, val at: Long, val title: String, val text: String = "")
@Serializable data class NotificationsResponse(val items: List<NotificationItem> = emptyList())

// ── Attendance tab (2026-12-27): GET /attendance/history, same day summaries as the admin Daily page

@Serializable
data class AttendanceHistory(
    val month: String,                    // "2026-12"
    val today: String,                    // company's local date
    val dutyStart: String = "09:00",
    val dutyEnd: String = "19:00",
    val counts: AttendanceCounts = AttendanceCounts(),
    val days: List<HistoryDay> = emptyList(),
)

@Serializable
data class AttendanceCounts(
    val present: Int = 0, val late: Int = 0, val absent: Int = 0,
    val halfDay: Int = 0, val off: Int = 0, val leave: Int = 0,
)

@Serializable
data class HistoryDay(
    val date: String,                     // "2026-12-08"
    /** working | on_break | present | half_day | auto_checkout | absent | not_yet | off | leave; null = before joining / future */
    val status: String? = null,
    val offReason: String? = null,
    val extraDay: Boolean = false,        // checked in on an off day
    val `in`: Long? = null,               // first check-in, epoch ms
    val out: Long? = null,                // last check-out
    val workedMin: Int? = null,
    val lateMin: Int? = null,
    val earlyMin: Int? = null,
    val breakMin: Int = 0,
    val breaks: List<HistoryBreak> = emptyList(),
    val sessions: List<HistorySession> = emptyList(),
    val km: Double? = null,
    val visits: Int = 0,
    val orders: Double = 0.0,
)

@Serializable data class HistoryBreak(val type: String? = null, val start: Long, val end: Long? = null, val min: Int = 0)

@Serializable data class HistorySession(val no: Int, val `in`: Long, val out: Long? = null, val workedMin: Int? = null)

/** Auth + app version on every call. Reads server time, 426 (update required) and 403 password_change_required. */
fun apiInterceptor(
    token: () -> String?,
    onServerTime: (Long) -> Unit,
    updateApkUrl: MutableStateFlow<String?>,
    mustChangePassword: MutableStateFlow<Boolean>,
    onSignedOut: (String) -> Unit = {},
) = Interceptor { chain ->
    val request = chain.request().newBuilder()
        .header("Accept", "application/json")
        .header("X-App-Version", BuildConfig.VERSION_CODE.toString())
        .apply { token()?.let { header("Authorization", "Bearer $it") } }
        .build()
    chain.proceed(request).also { response ->
        response.headers.getDate("Date")?.let { onServerTime(it.time) }
        if (response.code == 401 && token() != null) {   // our token was revoked: keep why for the Signed out screen
            runCatching { AppJson.decodeFromString(ErrorBody.serializer(), response.peekBody(65_536).string()) }.getOrNull()
                ?.takeIf { it.code == "signed_out" }?.reason?.let(onSignedOut)
        }
        if (response.code == 426 || response.code == 403) {
            val err = runCatching { AppJson.decodeFromString(ErrorBody.serializer(), response.peekBody(65_536).string()) }.getOrNull()
            when {
                response.code == 426 -> updateApkUrl.value = err?.apkUrl.orEmpty()
                err?.code == "password_change_required" -> mustChangePassword.value = true
            }
        }
    }
}

fun createApi(
    session: Session,
    timeKeeper: TimeKeeper,
    updateApkUrl: MutableStateFlow<String?>,
    mustChangePassword: MutableStateFlow<Boolean>,
    onSignedOut: (String) -> Unit = {},
): Api {
    val client = OkHttpClient.Builder()
        .addInterceptor(apiInterceptor({ session.token }, timeKeeper::onServerTime, updateApkUrl, mustChangePassword, onSignedOut))
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(30, TimeUnit.SECONDS)
        .writeTimeout(60, TimeUnit.SECONDS)   // photo uploads on slow networks
        .build()

    return Retrofit.Builder()
        .baseUrl(BuildConfig.API_URL)
        .client(client)
        .addConverterFactory(AppJson.asConverterFactory("application/json".toMediaType()))
        .build()
        .create(Api::class.java)
}
