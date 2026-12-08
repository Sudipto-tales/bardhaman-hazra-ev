package com.tracker.field.data

import com.tracker.field.BuildConfig
import kotlinx.serialization.ExperimentalSerializationApi
import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonNamingStrategy
import kotlinx.serialization.json.JsonObject
import kotlinx.coroutines.flow.MutableStateFlow
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import retrofit2.Response
import retrofit2.Retrofit
import retrofit2.converter.kotlinx.serialization.asConverterFactory
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.PUT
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
    val visitOptions: JsonObject? = null,   // Step 8, used in Step 10
    val minAppVersion: Int = 0,             // forced update (9.15)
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
@Serializable data class ErrorBody(val message: String = "", val code: String? = null, val minVersion: Int? = null, val apkUrl: String? = null)

@Serializable
data class PointDto(
    val lat: Double, val lng: Double, val accuracy: Float,
    val speed: Float?, val bearing: Float?, val activity: String,
    val battery: Int?, val isMock: Boolean, val recordedAt: Long,
    val isHeartbeat: Boolean,          // stationary keep-alive (9.9): server excludes it from distance
)

@Serializable data class LocationBatch(val points: List<PointDto>)
@Serializable data class BatchResponse(val received: Int, val stored: Int, val serverTime: Long, val tracking: TrackingConfig)

interface Api {
    @POST("login") suspend fun login(@Body body: LoginRequest): Response<LoginResponse>
    @GET("me") suspend fun me(): Response<MeResponse>
    @POST("logout") suspend fun logout(): Response<Unit>
    @PUT("password") suspend fun changePassword(@Body body: ChangePasswordRequest): Response<TokenResponse>
    @POST("consent") suspend fun consent(@Body body: ConsentRequest): Response<Unit>
    @POST("locations/batch") suspend fun uploadLocations(@Body body: LocationBatch): Response<BatchResponse>
}

/** Auth + app version on every call. Reads server time, 426 (update required) and 403 password_change_required. */
fun apiInterceptor(
    token: () -> String?,
    onServerTime: (Long) -> Unit,
    updateApkUrl: MutableStateFlow<String?>,
    mustChangePassword: MutableStateFlow<Boolean>,
) = Interceptor { chain ->
    val request = chain.request().newBuilder()
        .header("Accept", "application/json")
        .header("X-App-Version", BuildConfig.VERSION_CODE.toString())
        .apply { token()?.let { header("Authorization", "Bearer $it") } }
        .build()
    chain.proceed(request).also { response ->
        response.headers.getDate("Date")?.let { onServerTime(it.time) }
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
): Api {
    val client = OkHttpClient.Builder()
        .addInterceptor(apiInterceptor({ session.token }, timeKeeper::onServerTime, updateApkUrl, mustChangePassword))
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(30, TimeUnit.SECONDS)
        .build()

    return Retrofit.Builder()
        .baseUrl(BuildConfig.API_URL)
        .client(client)
        .addConverterFactory(AppJson.asConverterFactory("application/json".toMediaType()))
        .build()
        .create(Api::class.java)
}
