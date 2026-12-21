package com.tracker.field.ui

import android.content.Context
import android.content.Intent
import android.net.ConnectivityManager
import android.net.Network
import android.net.NetworkCapabilities
import android.provider.Settings
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.produceState
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.graphics.toColorInt
import androidx.core.net.toUri
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.dutyDeadline
import com.tracker.field.tracking.TrackingService
import com.tracker.field.tracking.UploadWorker
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.StatType
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import java.time.Duration
import java.time.Instant
import java.time.LocalDateTime
import java.time.LocalTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter

suspend fun startDuty(context: Context) {
    val c = context.container
    c.session.setOnDuty(true)
    c.status.setDutySince(System.currentTimeMillis())
    TrackingService.start(context)   // user tap → app in foreground → allowed
}

suspend fun endDuty(context: Context) {
    val c = context.container
    c.session.setOnDuty(false)
    c.status.setDutySince(null)
    TrackingService.stop(context)    // onDestroy flushes uploads
}

suspend fun signOut(context: Context): String? {
    val c = context.container
    if (c.db.points().pendingTotal() > 0) {
        UploadWorker.enqueue(context)
        return "Some data is not uploaded yet. Connect to the internet and try again."
    }
    endDuty(context)
    runCatching { c.api.logout() }
    c.session.clearToken()
    return null
}

private val hhmm = DateTimeFormatter.ofPattern("HH:mm")
private val dayFmt = DateTimeFormatter.ofPattern("EEE, d MMM")
private fun Long.clock() = Instant.ofEpochMilli(this).atZone(ZoneId.systemDefault()).format(hhmm)
private fun Long.local() = LocalDateTime.ofInstant(Instant.ofEpochMilli(this), ZoneId.systemDefault())

/** "3 h 36 m" / "18 m". */
internal fun Duration.hm(): Pair<Long, Long> = toHours() to (toMinutes() % 60)

/** Current time, ticking every 30 s (time on duty, "21 min ago"). */
@Composable
private fun rememberNow(): Long = produceState(System.currentTimeMillis()) {
    while (true) { delay(30_000); value = System.currentTimeMillis() }
}.value

/** Internet available, live (offline banner). */
@Composable
private fun rememberOnline(context: Context): Boolean {
    val cm = remember { context.getSystemService(ConnectivityManager::class.java) }
    fun now() = cm.getNetworkCapabilities(cm.activeNetwork)?.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET) == true
    var online by remember { mutableStateOf(now()) }
    DisposableEffect(cm) {
        val cb = object : ConnectivityManager.NetworkCallback() {
            override fun onAvailable(network: Network) { online = true }
            override fun onLost(network: Network) { online = now() }
        }
        cm.registerDefaultNetworkCallback(cb)
        onDispose { cm.unregisterNetworkCallback(cb) }
    }
    return online
}

/** Home (design "Home · off duty / on duty / problems"). Attendance check-in replaces Start duty in Step 11. */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen() {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val profile by c.session.profile.collectAsState(initial = null)
    val onDuty by c.session.onDutyFlow.collectAsState(initial = c.session.onDuty)
    val dutySince by c.status.dutySince.collectAsState()
    val lastFix by c.status.lastFix.collectAsState()
    val lastSync by c.status.lastSync.collectAsState()
    val employeeId = c.session.employeeId
    val pending by remember(employeeId) { employeeId?.let { c.db.points().pendingCount(it) } ?: flowOf(0) }
        .collectAsState(initial = 0)
    var message by remember { mutableStateOf<String?>(null) }
    var confirmEnd by remember { mutableStateOf(false) }
    val perms = rememberPermState()
    val online = rememberOnline(context)
    val now = rememberNow()
    val colors = TrackerTheme.colors
    val cs = MaterialTheme.colorScheme
    val dutyEnd = profile?.dutyEnd?.let { runCatching { LocalTime.parse(it) }.getOrNull() }
    val hours = profile?.let { "${it.dutyStart.take(5)}–${it.dutyEnd.take(5)}" }

    Page {
        // Top bar: avatar, greeting, date, sign out
        Heading(
            "Hi, ${profile?.name?.substringBefore(' ').orEmpty()}",
            LocalDateTime.now().format(dayFmt),
            leading = {
                val color = profile?.color?.let { runCatching { Color(it.toColorInt()) }.getOrNull() } ?: colors.identity[0]
                Box(Modifier.size(42.dp).background(color, CircleShape), contentAlignment = Alignment.Center) {
                    Text(
                        profile?.name.orEmpty().split(' ').filter { it.isNotBlank() }.take(2).joinToString("") { it.take(1).uppercase() },
                        color = Color.White, style = MaterialTheme.typography.labelLarge,
                    )
                }
            },
            trailing = {
                IconButton(
                    { scope.launch { message = signOut(context) } },
                    Modifier.size(42.dp).shadow(4.dp, CircleShape).background(cs.surface, CircleShape),
                ) { Ms(R.drawable.ic_logout, size = 20.dp) }
            },
        )

        // Problems first (design "Home · problems")
        if (!online) Banner(R.drawable.ic_cloud_off, "Offline", "Saved on the phone, will upload.", colors.offline.text, colors.offline.container)
        if (!perms.gpsOn) Banner(
            R.drawable.ic_location_disabled, "GPS is off", "Tracking can't see where you are.", colors.alert.text, colors.alert.container, "Turn on",
        ) { context.startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS)) }
        if (!perms.location) Banner(
            R.drawable.ic_location_disabled, "Location not allowed", "Allow location to track duty.", colors.alert.text, colors.alert.container, "Fix",
        ) { context.startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, "package:${context.packageName}".toUri())) }
        if (!perms.battery) Banner(
            R.drawable.ic_battery_alert, "Battery limits are on", "Tracking may stop when the screen is off.", colors.warning, colors.warningContainer, "Fix",
        ) {
            @Suppress("BatteryLife")
            context.startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, "package:${context.packageName}".toUri()))
        }

        if (!onDuty) {
            GradientCard(colors.sage, horizontalAlignment = Alignment.CenterHorizontally) {
                Badge("Off duty", colors.offDuty, R.drawable.ic_bedtime)
                Button(
                    { scope.launch { startDuty(context) } },
                    Modifier.padding(vertical = Space.s5).size(168.dp)
                        .background(cs.primary.copy(alpha = .07f), CircleShape).padding(0.dp),
                    shape = CircleShape,
                    colors = ButtonDefaults.buttonColors(containerColor = cs.secondary, contentColor = cs.onSecondary),
                ) {
                    Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(4.dp)) {
                        Ms(R.drawable.ic_play_arrow, size = 38.dp)
                        Text("Start duty", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.ExtraBold, fontSize = 19.sp))
                        hours?.let { Text("Duty hours $it", style = MaterialTheme.typography.bodySmall, color = cs.onSecondary.copy(alpha = .7f)) }
                    }
                }
                Text(
                    "Location is not collected when you are off duty.", textAlign = TextAlign.Center,
                    style = MaterialTheme.typography.bodySmall, color = colors.textTertiary,
                )
            }
        } else {
            val since = dutySince
            val gpsProblem = !perms.gpsOn || !perms.location
            GradientCard(colors.mint) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    if (gpsProblem) Badge("No GPS", colors.alert, R.drawable.ic_location_disabled)
                    else Badge("On duty", colors.moving, live = true)
                    Box(Modifier.weight(1f))
                    since?.let { Text("since ${it.clock()}", style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant) }
                }
                if (since != null) {
                    val (h, m) = Duration.ofMillis((now - since).coerceAtLeast(0)).hm()
                    Text(if (h > 0) "${h}h ${m}m" else "${m}m", Modifier.padding(top = Space.s2), style = StatType.hero)
                }
                val fix = lastFix
                Text(
                    buildList {
                        if (fix != null) add("Last fix ${fix.at.clock()} · ±${fix.accuracy.toInt()} m")
                        else add("Waiting for the first GPS fix")
                        if (fix != null && now - fix.at > 15 * 60_000) add("${(now - fix.at) / 60_000} min ago")
                        if (since != null && dutyEnd != null) add("ends at ${hhmm.format(dutyDeadline(since.local(), dutyEnd))}")
                    }.joinToString(" · "),
                    style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant,
                )
                if (since != null && dutyEnd != null) {
                    val end = dutyDeadline(since.local(), dutyEnd).atZone(ZoneId.systemDefault()).toInstant().toEpochMilli()
                    ProgressBar(((now - since).toFloat() / (end - since).coerceAtLeast(1)))
                }
                PrimaryButton("End duty", icon = R.drawable.ic_stop, modifier = Modifier.padding(top = Space.s2)) { confirmEnd = true }
            }
        }

        // Tiles: what the phone itself knows today (distance / visits come from the server in later steps)
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            val fix = lastFix?.takeIf { onDuty }
            Tile(Modifier.weight(1f), R.drawable.ic_schedule, fix?.at?.clock() ?: "—", "Last fix")
            Tile(Modifier.weight(1f), R.drawable.ic_my_location, fix?.let { "±${it.accuracy.toInt()}" } ?: "—", "Accuracy", if (fix != null) "m" else null)
            Tile(Modifier.weight(1f), R.drawable.ic_cloud_upload, "$pending", "Waiting")
        }

        // Upload state
        AppCard(border = true, padding = 12.dp) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                if (pending == 0) Ms(R.drawable.ic_cloud_done, tint = colors.moving.marker) else Ms(R.drawable.ic_cloud_upload, tint = colors.stopped.marker)
                Column(Modifier.weight(1f)) {
                    Text(
                        if (pending == 0) "All uploaded" else "$pending points waiting",
                        style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.Bold),
                    )
                    Text(
                        lastSync?.let { "Last sync ${it.clock()}" } ?: if (pending > 0) "Upload when back online" else "Nothing sent yet",
                        style = MaterialTheme.typography.bodySmall, color = colors.textTertiary,
                    )
                }
            }
        }
        ErrorText(message)
    }

    if (confirmEnd) ModalBottomSheet({ confirmEnd = false }, containerColor = cs.surface) {
        Column(
            Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp), horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            IconCircle(R.drawable.ic_stop_circle, cs.primaryContainer, cs.onPrimaryContainer, size = 64.dp, iconSize = 30.dp)
            Text("End duty for today?", style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold))
            Text(
                "Tracking stops now. You can start again if you are still working.",
                textAlign = TextAlign.Center, color = cs.onSurfaceVariant,
            )
            AppCard(border = true, padding = 14.dp) {
                Column {
                    dutySince?.let {
                        val (h, m) = Duration.ofMillis((now - it).coerceAtLeast(0)).hm()
                        KvRow("On duty", "$h h $m m")
                        HorizontalDivider(color = cs.outlineVariant)
                    }
                    KvRow("Waiting to upload", if (pending == 0) "Nothing" else "$pending points")
                }
            }
            PrimaryButton("End duty") { confirmEnd = false; scope.launch { endDuty(context) } }
            GhostButton("Keep working") { confirmEnd = false }
        }
    }
}

/** Small number tile (design .tile). */
@Composable
private fun Tile(modifier: Modifier, icon: Int, value: String, label: String, unit: String? = null) {
    Column(
        modifier.shadow(6.dp, RoundedCornerShape(16.dp), ambientColor = Color(0x2412281C), spotColor = Color(0x2412281C))
            .background(MaterialTheme.colorScheme.surface, RoundedCornerShape(16.dp)).padding(12.dp),
    ) {
        Ms(icon, tint = MaterialTheme.colorScheme.primary, size = 19.dp)
        Row(Modifier.padding(top = 6.dp), verticalAlignment = Alignment.Bottom) {
            Text(value, style = StatType.tile, maxLines = 1)
            unit?.let { Text(" $it", style = MaterialTheme.typography.labelMedium, color = TrackerTheme.colors.textTertiary) }
        }
        Text(label, style = MaterialTheme.typography.labelSmall, color = TrackerTheme.colors.textTertiary)
    }
}
