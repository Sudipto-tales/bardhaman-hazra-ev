package com.tracker.field.ui

import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.material3.LocalContentColor
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.heightIn
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.unit.sp
import com.tracker.field.ui.theme.Flame
import com.tracker.field.ui.theme.InkCard
import com.tracker.field.ui.theme.OnInk2
import com.tracker.field.ui.theme.Radius
import android.content.Context
import android.content.Intent
import android.net.ConnectivityManager
import android.net.Network
import android.net.NetworkCapabilities
import android.provider.Settings
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import com.tracker.field.attendance.AfterCheckout
import com.tracker.field.attendance.afterCheckout
import com.tracker.field.attendance.requestCheckin
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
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
import androidx.core.graphics.toColorInt
import androidx.core.net.toUri
import com.tracker.field.R
import com.tracker.field.attendance.punch
import com.tracker.field.container
import com.tracker.field.data.VisitEntity
import com.tracker.field.data.orNull
import com.tracker.field.tracking.TrackingService
import com.tracker.field.tracking.UploadWorker
import com.tracker.field.visit.Photos
import com.tracker.field.visit.Status
import com.tracker.field.visit.discardVisit
import com.tracker.field.visit.draft
import com.tracker.field.visit.newVisit
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.StatType
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import java.time.Duration
import java.time.Instant
import java.time.LocalDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.text.NumberFormat
import java.util.Locale

private val inr = NumberFormat.getCurrencyInstance(Locale("en", "IN"))

/** Stop tracking + leave duty without checking out (used by sign out). The server closes the day at midnight. */
suspend fun endDuty(context: Context) {
    val c = context.container
    c.session.setOnDuty(false)
    c.status.setDutySince(null)
    TrackingService.stop(context)    // onDestroy flushes uploads
}

suspend fun signOut(context: Context): String? {
    val c = context.container
    if (c.db.points().pendingTotal() > 0 || c.db.visits().unfinishedTotal() > 0 || c.db.attendance().pendingTotal() > 0) {
        UploadWorker.enqueue(context)
        return "Some visits, attendance or location points are not uploaded yet. Connect to the internet, " +
            "finish or discard any draft, and fix reports marked “Needs fix”."
    }
    endDuty(context)
    runCatching { c.api.logout() }
    c.session.clearToken()
    // Company data leaves the phone (Step 8.5): store copy, products, visit history, photos, attendance queue
    c.db.visits().deleteAll()
    c.db.attendance().deleteAll()
    c.session.setBreak(null, null)
    c.session.setCheckedIn(null)       // signing out does not check out; the day closes at 12 midnight
    c.catalog.clear()
    Photos.root(context).deleteRecursively()
    return null
}

private val hhmm = DateTimeFormatter.ofPattern("HH:mm")
private val dayFmt = DateTimeFormatter.ofPattern("EEE d MMM")

/** "Good morning" / afternoon / evening by the phone's clock (design .hello). */
private fun greeting(): String = when (LocalDateTime.now().hour) {
    in 0..11 -> "Good morning"
    in 12..16 -> "Good afternoon"
    else -> "Good evening"
}
/** Two initials for the avatar ("Ritesh Kadam" → "RK"). */
internal fun initials(name: String?) =
    name.orEmpty().split(' ').filter { it.isNotBlank() }.take(2).joinToString("") { it.take(1).uppercase() }

/** Employee's colour from the admin (#rrggbb), else the first identity colour. */
@Composable
internal fun identityColor(hex: String?): Color =
    hex?.let { runCatching { Color(it.toColorInt()) }.getOrNull() } ?: TrackerTheme.colors.identity[0]

/**
 * Home "Still working?": checked in, past the duty-end reminder time and not yet told "Keep working".
 * remindAt = duty end, or 12 midnight when checked in after duty end (DutyWindow) → never before midnight.
 */
internal fun dutyOver(checkedInAt: Long?, remindAt: Long, now: Long, keptWorking: Boolean) =
    checkedInAt != null && remindAt != Long.MAX_VALUE && now >= remindAt && !keptWorking

internal fun isToday(ms: Long) =
    Instant.ofEpochMilli(ms).atZone(ZoneId.systemDefault()).toLocalDate() == java.time.LocalDate.now()

internal fun Long.clock() = Instant.ofEpochMilli(this).atZone(ZoneId.systemDefault()).format(hhmm)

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

/** Home (design "Home"). Attendance check-in / breaks / check-out (Step 11) start and stop tracking. */
@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
/**
 * [newVisitRequest] = the bottom bar's + was tapped: same path as the New visit button (resume an open
 * draft first; on a break, end the break first). Home calls [onNewVisitHandled] so it runs once.
 */
fun HomeScreen(
    onOpenVisit: (String) -> Unit, newVisitRequest: Boolean = false, onNewVisitHandled: () -> Unit = {},
    bellDot: Boolean = false, onBell: () -> Unit = {}, onUpdate: (() -> Unit)? = null,
) {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val profile by c.session.profile.collectAsState(initial = null)
    val checkedInAt by c.session.checkedInFlow.collectAsState(initial = c.session.checkedInAt)
    val breakState by c.session.breakFlow.collectAsState(initial = c.session.breakSince?.let { it to null as String? })
    val onDuty by c.session.onDutyFlow.collectAsState(initial = c.session.onDuty)
    val lastFix by c.status.lastFix.collectAsState()
    val lastSync by c.status.lastSync.collectAsState()
    val employeeId = c.session.employeeId
    val pending by remember(employeeId) { employeeId?.let { c.db.points().pendingCount(it) } ?: flowOf(0) }
        .collectAsState(initial = 0)
    val recentVisits by remember(employeeId) { employeeId?.let { c.db.visits().recent(it) } ?: flowOf(emptyList()) }
        .collectAsState(initial = emptyList())
    val rejected by remember(employeeId) { employeeId?.let { c.db.attendance().rejected(it) } ?: flowOf(emptyList()) }
        .collectAsState(initial = emptyList())
    var message by remember { mutableStateOf<String?>(null) }
    var busy by remember { mutableStateOf(false) }
    var confirmOut by remember { mutableStateOf(false) }
    var breakSheet by remember { mutableStateOf(false) }
    var breakVisit by remember { mutableStateOf(false) }
    var resumeDialog by remember { mutableStateOf<VisitEntity?>(null) }
    var discardTarget by remember { mutableStateOf<VisitEntity?>(null) }
    var refreshing by remember { mutableStateOf(false) }
    var recheckSheet by remember { mutableStateOf(false) }
    var keptWorking by rememberSaveable(checkedInAt) { mutableStateOf(false) }
    val checkout by c.session.checkoutFlow.collectAsState(initial = null to null)
    val perms = rememberPermState()
    val online = rememberOnline(context)
    val now = rememberNow()
    val colors = TrackerTheme.colors
    val cs = MaterialTheme.colorScheme
    val hours = profile?.let { "${it.dutyStart.take(5)}–${it.dutyEnd.take(5)}" }

    val checkedIn = checkedInAt != null && now < c.session.trackUntil
    val onBreak = breakState != null
    val trackingOn = remember(now, onDuty, checkedIn, onBreak) { TrackingService.isRunning }
    val tz = profile?.attendance?.timezone?.let { runCatching { ZoneId.of(it) }.getOrNull() } ?: ZoneId.systemDefault()
    val companyToday = Instant.ofEpochMilli(now).atZone(tz).toLocalDate().toString()
    val offReason = profile?.attendanceToday?.takeIf { it.date == companyToday && it.offReason != null }?.offReason
    // Check in again after a check-out (2026-12-27): ask → admin approves / rejects, that day only
    val after = afterCheckout(now, tz, checkout.first, checkout.second, profile?.attendanceToday)
    val waiting = after is AfterCheckout.Waiting
    LaunchedEffect(waiting) {   // no push on shared hosting: check /me every minute while waiting
        while (waiting) { delay(60_000); c.refreshProfile() }
    }

    // Day ended at 12 midnight: the server wrote the automatic check-out → clear the phone's state.
    LaunchedEffect(checkedInAt, now) {
        if (c.session.checkedInAt != null && now >= c.session.trackUntil) {
            c.session.setBreak(null, null)
            c.session.setCheckedIn(null)
        }
    }

    fun newVisitAction() = scope.launch {
        val id = employeeId ?: return@launch
        val open = c.db.visits().draft(id)
        if (open != null) resumeDialog = open else onOpenVisit(newVisit(context))
    }

    LaunchedEffect(newVisitRequest) {
        if (newVisitRequest) { onNewVisitHandled(); if (breakState != null) breakVisit = true else newVisitAction() }
    }

    fun startPunch(type: String, breakType: String? = null, note: String? = null) = scope.launch {
        busy = true
        message = punch(context, type, breakType, note)
        busy = false
    }

    fun resumeTracking() = scope.launch {
        c.session.setOnDuty(true)
        TrackingService.start(context)   // user tap → app in foreground → allowed (11.1)
    }

    PullToRefreshBox(isRefreshing = refreshing, onRefresh = {
        scope.launch { refreshing = true; c.refreshAll(); UploadWorker.enqueue(context); refreshing = false }
    }) {
    Page {
        // Top bar (.bar): avatar with the orange ring … bell (sign out lives on the Me tab)
        Row(Modifier.fillMaxWidth().heightIn(min = 48.dp), verticalAlignment = Alignment.CenterVertically) {
            Avatar(initials(profile?.name), color = identityColor(profile?.color))
            Box(Modifier.weight(1f))
            RoundIconButton(R.drawable.ic_notifications, dot = bellDot, onClick = onBell)
        }
        // Optional update (design "Update available"): violet, can wait; forced updates use the blocking screen
        if (onUpdate != null) Banner(
            R.drawable.ic_system_update, "A new version is ready", "Update when you have a minute.",
            cs.tertiary, cs.tertiaryContainer, "Update", onUpdate,
        )
        val firstName = profile?.name?.substringBefore(' ').orEmpty()
        val today = LocalDateTime.now().format(dayFmt)
        @Composable
        fun StateLine(title: String, sub: String, badge: @Composable () -> Unit) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text(sub, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = colors.textTertiary)
                    Text(title, style = MaterialTheme.typography.headlineSmall.copy(fontSize = 24.sp))
                }
                badge()
            }
        }
        val visitsToday = recentVisits.count { isToday(it.startedAt) }
        val ordersToday = remember(recentVisits) {
            recentVisits.filter { isToday(it.startedAt) }.sumOf { orNull { it.draft() }?.orderTotal() ?: 0.0 }
        }
        // Past duty end while still checked in (the phone keeps tracking until 12 midnight, Step 11);
        // "Keep working" hides the prompt for this session
        val dutyOver = dutyOver(checkedInAt, c.session.remindAt, now, keptWorking)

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

        // A rejected attendance record (rare): never silent
        rejected.firstOrNull()?.let { r ->
            Banner(
                R.drawable.ic_error, "Attendance not accepted",
                "${r.type.replace('_', ' ').replaceFirstChar { it.uppercase() }} at ${r.at.clock()}: ${r.error.orEmpty()}",
                colors.alert.text, colors.alert.container, "Dismiss",
            ) { scope.launch { c.db.attendance().delete(r.uuid) } }
        }

        when {
            // ── Checked in ───────────────────────────────────────────────
            checkedIn && onBreak -> {
                val since = breakState!!.first
                val type = breakState!!.second
                val label = profile?.attendance?.breakTypes?.get(type) ?: type?.replaceFirstChar { it.uppercase() } ?: "Break"
                val mins = ((now - since).coerceAtLeast(0)) / 60_000
                val allowed = (profile?.attendance?.breakReminderMin ?: 30).toLong().coerceAtLeast(1)
                StateLine("On ${label.lowercase()}", "Since ${since.clock()}") { Badge("Paused", colors.stopped, R.drawable.ic_bedtime) }
                if (mins > allowed) {
                    // Break over time (design): flame banner + flame-ringed dark card; the manager sees "long break"
                    Banner(
                        R.drawable.ic_schedule, "${mins - allowed} minutes over", "End the break when you are back.",
                        colors.alert.text, colors.alert.container,
                    )
                    DarkCard(Modifier.border(2.dp, Flame, RoundedCornerShape(Radius.xl))) {
                        Text("$label · $allowed min allowed", style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2)
                        CompositionLocalProvider(LocalContentColor provides Color(0xFFFF8A6B)) { BigTime(mins) }
                    }
                    PrimaryButton("End break", busy, icon = R.drawable.ic_play_arrow, sub = "Back to work") { startPunch("break_end") }
                } else {
                    OrangeCard {
                        Text("Time left", style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.Bold), modifier = Modifier.alpha(.7f))
                        BigTime(allowed - mins)
                        ProgressBar(mins / allowed.toFloat(), color = InkCard, track = InkCard.copy(alpha = .15f))
                        Text("$allowed min allowed · tracking paused", style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.Bold), modifier = Modifier.alpha(.7f))
                    }
                    PrimaryButton("End break", busy, icon = R.drawable.ic_play_arrow, sub = "Back to work", ink = true) { startPunch("break_end") }
                }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("New visit") { breakVisit = true } }
                    Box(Modifier.weight(1f)) { GhostButton("Check out", icon = R.drawable.ic_logout) { confirmOut = true } }
                }
            }
            checkedIn && trackingOn && dutyOver -> {
                BigTitle("Still\nworking?", hello = true)
                Text(
                    "Your duty hours ended at ${c.session.remindAt.clock()}. Tracking goes on until 12 midnight unless you check out.",
                    color = cs.onSurfaceVariant,
                )
                DarkCard {
                    StatsRow(
                        (((now - checkedInAt!!).coerceAtLeast(0) / 60_000).let { "${it / 60}h ${"%02d".format(it % 60)}m" }) to "on duty",
                        "$visitsToday" to "visits",
                        "$pending" to "points waiting",
                    )
                }
                PrimaryButton("Check out", busy, icon = R.drawable.ic_logout, sub = "Tracking stops") { confirmOut = true }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("Keep working", icon = R.drawable.ic_play_arrow) { keptWorking = true } }
                    Box(Modifier.weight(1f)) { GhostButton("New visit") { newVisitAction() } }
                }
            }
            checkedIn && trackingOn -> {
                StateLine("On duty", today) { Badge("Tracking", colors.moving, live = true) }
                CheckedInCard(checkedInAt!!, lastFix, now, c.session.remindAt, c.session.trackUntil, tracking = true, visits = visitsToday, pending = pending)
                PrimaryButton("New visit", icon = R.drawable.ic_storefront, sub = "Store, deal, photo") { newVisitAction() }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("Break", icon = R.drawable.ic_bedtime) { breakSheet = true } }
                    Box(Modifier.weight(1f)) { InkButton("Check out", icon = R.drawable.ic_logout) { confirmOut = true } }
                }
            }
            checkedIn -> {   // checked in but tracking off (reboot, update, OS kill) → Resume
                StateLine("On duty", today) { Badge("Tracking off", colors.alert, R.drawable.ic_location_disabled) }
                CheckedInCard(checkedInAt!!, lastFix, now, c.session.remindAt, c.session.trackUntil, tracking = false, visits = visitsToday, pending = pending)
                PrimaryButton("Resume tracking", busy, icon = R.drawable.ic_play_arrow, sub = "Tracking stopped on this phone") { resumeTracking() }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("New visit") { newVisitAction() } }
                    Box(Modifier.weight(1f)) { InkButton("Check out", icon = R.drawable.ic_logout) { confirmOut = true } }
                }
            }
            // ── Checked out today: check in again only with approval ─────
            after is AfterCheckout.Approved -> {
                BigTitle("Back to\nwork, $firstName", hello = true)
                DarkCard {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Badge("Approved", colors.moving, R.drawable.ic_check_circle, onDark = true)
                        Box(Modifier.weight(1f))
                        Text(today, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = OnInk2)
                    }
                    Text("You can check in again today.", Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium)
                    profile?.attendanceToday?.request?.note?.let {
                        Text("“$it”", style = MaterialTheme.typography.bodySmall, color = OnInk2)
                    }
                }
                PrimaryButton("Check in · session ${after.session}", busy, icon = R.drawable.ic_location_on, sub = "Location · starts tracking") {
                    scope.launch {
                        busy = true
                        message = punch(context, "in")
                        if (message == null) c.session.setUsedRequest(after.requestId)
                        busy = false
                    }
                }
                GhostButton("New visit") { newVisitAction() }
            }
            after is AfterCheckout.Rejected -> {
                BigTitle("Day\nis over", hello = true)
                DarkCard {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Badge("Request rejected", colors.alert, R.drawable.ic_error, onDark = true)
                        Box(Modifier.weight(1f))
                        Text(today, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = OnInk2)
                    }
                    Text("No more check-in today.", Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium)
                    after.note?.let { Text("“$it”", style = MaterialTheme.typography.bodySmall, color = OnInk2) }
                }
                GhostButton("New visit") { newVisitAction() }
            }
            after is AfterCheckout.Waiting || after is AfterCheckout.CanAsk -> {
                val (outAt, worked) = when (after) {
                    is AfterCheckout.Waiting -> after.outAt to after.workedMin
                    is AfterCheckout.CanAsk -> after.outAt to after.workedMin
                    else -> null to null
                }
                BigTitle(if (waiting) "Waiting for\napproval" else "Good\nwork today", hello = true)
                OrangeCard {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Column(Modifier.weight(1f)) {
                            Text(
                                outAt?.let { "Checked out ${it.clock()}" } ?: "Checked out",
                                style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.Bold), modifier = Modifier.alpha(.7f),
                            )
                            worked?.let { BigTime(it.toLong(), Modifier.padding(top = 4.dp)) }
                        }
                        Ms(if (waiting) R.drawable.ic_schedule else R.drawable.ic_check_circle, size = 44.dp)
                    }
                }
                Text(
                    if (waiting) "Your admin will approve or reject. This updates by itself." else "To work again today, ask your admin.",
                    style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = colors.textTertiary,
                )
                if (!waiting) PrimaryButton("Request to start again", busy, icon = R.drawable.ic_play_arrow, sub = "Your admin decides") { recheckSheet = true }
                GhostButton("New visit") { newVisitAction() }
            }
            // ── Not checked in ───────────────────────────────────────────
            offReason != null -> {
                // Holiday / weekly off / leave (design "Holiday"): check-in still works and counts as an extra day
                BigTitle("No duty\ntoday", hello = true)
                Banner(
                    R.drawable.ic_bedtime, offReason, "Check in only if your manager asked you to work.",
                    cs.tertiary, cs.tertiaryContainer,
                )
                PrimaryButton("Check in anyway", busy, sub = "Counts as an extra day", ink = true) { startPunch("in") }
                GhostButton("New visit") { newVisitAction() }
            }
            else -> {
                BigTitle("${greeting()},\n$firstName", hello = true)
                DarkCard {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Badge("Off duty", colors.offDuty, R.drawable.ic_bedtime, onDark = true)
                        Box(Modifier.weight(1f))
                        Text(today, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = OnInk2)
                    }
                    hours?.let {
                        Column(Modifier.padding(top = 6.dp)) {
                            Text("Duty hours", style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2)
                            Text(it, style = MaterialTheme.typography.headlineMedium)
                        }
                    }
                    Text("Location is not collected until you check in.", style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2)
                }
                PrimaryButton("Check in", busy, icon = R.drawable.ic_arrow_forward, sub = "Location · starts tracking") { startPunch("in") }
                GhostButton("New visit") { newVisitAction() }
            }
        }

        // Tiles: what the phone itself knows today (distance / visits come from the server in later steps)
        if (!checkedIn) Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            NumberCard("$visitsToday", "visits today", Modifier.weight(1f))
            NumberCard(if (ordersToday > 0) inr(ordersToday) else "₹0", "orders today", Modifier.weight(1f))
        }

        // Upload state
        AppCard(padding = 14.dp) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                if (pending == 0) IconCircle(R.drawable.ic_cloud_done, colors.moving.container, colors.moving.text, size = 38.dp, iconSize = 20.dp)
                else IconCircle(R.drawable.ic_cloud_upload, colors.stopped.container, colors.stopped.text, size = 38.dp, iconSize = 20.dp)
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

        // Today's visits (10.11): Waiting / Uploaded / Needs fix
        val todays = recentVisits.filter { isToday(it.startedAt) }
        if (todays.isNotEmpty()) {
            Text("Today's visits", style = MaterialTheme.typography.titleLarge)
            todays.forEach { v ->
                val d = remember(v.draftJson) { orNull { v.draft() } }
                VisitCard(v, d, onClick = if (v.status == Status.NEEDS_FIX) ({ if (d != null) onOpenVisit(v.uuid) else discardTarget = v }) else null)
            }
        }

        ErrorText(message)
    }
    }  // PullToRefreshBox

    resumeDialog?.let { open ->
        val label = (orNull { open.draft() }?.let { if (it.newStore != null) "new store" else open.storeName.ifBlank { "this store" } }) ?: "this store"
        androidx.compose.material3.AlertDialog(
            onDismissRequest = { resumeDialog = null },
            title = { Text("Resume visit?") },
            text = { Text("You have an unfinished visit to $label.") },
            confirmButton = { LinkButton({ val u = open.uuid; resumeDialog = null; onOpenVisit(u) }) { Text("Resume") } },
            dismissButton = { LinkButton({ resumeDialog = null; scope.launch { discardVisit(context, open.uuid) } }) { Text("Discard") } },
        )
    }

    discardTarget?.let { target ->
        androidx.compose.material3.AlertDialog(
            onDismissRequest = { discardTarget = null },
            title = { Text("Discard report?") },
            text = { Text("This report can't be opened. Discard it and enter it again.") },
            confirmButton = { LinkButton({ val u = target.uuid; discardTarget = null; scope.launch { discardVisit(context, u) } }) { Text("Discard") } },
            dismissButton = { LinkButton({ discardTarget = null }) { Text("Keep") } },
        )
    }

    // New visit while on break: close the break first, then open the report
    if (breakVisit) androidx.compose.material3.AlertDialog(
        onDismissRequest = { breakVisit = false },
        title = { Text("End break and start visit?") },
        text = { Text("Starting a visit ends your break and resumes tracking.") },
        confirmButton = {
            LinkButton({
                breakVisit = false
                scope.launch { busy = true; punch(context, "break_end")?.let { message = it }; busy = false; newVisitAction() }
            }) { Text("End break") }
        },
        dismissButton = { LinkButton({ breakVisit = false }) { Text("Cancel") } },
    )

    if (confirmOut) ModalBottomSheet({ confirmOut = false }, containerColor = cs.surface) {
        Column(
            Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp), horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Text("Check out\nfor today?", Modifier.fillMaxWidth(), style = MaterialTheme.typography.displaySmall.copy(fontSize = 26.sp, lineHeight = 28.sp))
            Text(
                "Tracking stops now. Checking in again today needs your admin's OK.",
                Modifier.fillMaxWidth(), color = cs.onSurfaceVariant, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp),
            )
            checkedInAt?.let { DarkCard { BigTime((now - it).coerceAtLeast(0) / 60_000); StatsRow("${recentVisits.count { isToday(it.startedAt) }}" to "visits", "$pending" to "points waiting") } }
            Column(Modifier.fillMaxWidth()) {
                checkedInAt?.let {
                    KvRow("Checked in", it.clock())
                    HorizontalDivider(color = cs.outlineVariant)
                }
                KvRow("Waiting to upload", if (pending == 0) "Nothing" else "$pending points")
            }
            PrimaryButton("Check out", icon = R.drawable.ic_logout, sub = "Tracking stops") { confirmOut = false; startPunch("out") }
            GhostButton("Keep working") { confirmOut = false }
        }
    }

    if (recheckSheet) ModalBottomSheet({ recheckSheet = false }, containerColor = cs.surface) {
        var reason by remember { mutableStateOf("") }
        var error by remember { mutableStateOf<String?>(null) }
        Column(
            Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Text("Request to\nstart again", style = MaterialTheme.typography.displaySmall.copy(fontSize = 26.sp, lineHeight = 28.sp))
            Text("You already checked out today. Your admin decides; if approved, a new session starts.",
                style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant)
            OutlinedTextField(reason, { reason = it.take(255) }, Modifier.fillMaxWidth(), label = { Text("Why?") }, minLines = 2)
            error?.let { Text(it, style = MaterialTheme.typography.bodySmall, color = colors.alert.text) }
            PrimaryButton("Send request", busy, enabled = reason.isNotBlank()) {
                scope.launch {
                    busy = true
                    error = requestCheckin(context, reason)
                    busy = false
                    if (error == null) recheckSheet = false
                }
            }
        }
    }

    if (breakSheet) ModalBottomSheet({ breakSheet = false }, containerColor = cs.surface) {
        var type by remember { mutableStateOf<String?>(null) }
        var note by remember { mutableStateOf("") }
        val types = profile?.attendance?.breakTypes.orEmpty()
        Column(
            Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Text("Take a break", style = MaterialTheme.typography.displaySmall.copy(fontSize = 26.sp, lineHeight = 28.sp))
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                types.forEach { (key, label) ->
                    PillChip(type == key, { type = key }, label)
                }
            }
            if (type == "other") OutlinedTextField(
                note, { note = it }, Modifier.fillMaxWidth(),
                label = { Text("Note") }, singleLine = true,
            )
            Text(
                "Tracking pauses until you end the break.",
                style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant,
            )
            PrimaryButton("Start break", busy, icon = R.drawable.ic_bedtime, enabled = type != null && (type != "other" || note.isNotBlank())) {
                val t = type ?: return@PrimaryButton
                breakSheet = false
                startPunch("break_start", t, note)
            }
        }
    }
}

/** Checked-in hero card (.dark.glow): time on duty, duty progress, today's numbers. */
@Composable
private fun CheckedInCard(
    since: Long, lastFix: com.tracker.field.data.LastFix?, now: Long,
    remindAt: Long, trackUntil: Long, tracking: Boolean, visits: Int, pending: Int,
) {
    val end = remindAt.takeIf { it != Long.MAX_VALUE } ?: trackUntil
    DarkCard(glow = tracking) {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Text(
                "In at ${since.clock()}" + (if (end > since && end != Long.MAX_VALUE) " · ends ${end.clock()}" else ""),
                Modifier.weight(1f), style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2,
            )
            Text(
                when {
                    !tracking -> "Tracking stopped"
                    lastFix == null -> "Waiting for GPS"
                    now - lastFix.at > 15 * 60_000 -> "Last fix ${(now - lastFix.at) / 60_000} min ago"
                    else -> "Last fix ${lastFix.at.clock()} · ±${lastFix.accuracy.toInt()} m"
                },
                style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2,
            )
        }
        BigTime((now - since).coerceAtLeast(0) / 60_000, Modifier.padding(top = 4.dp))
        if (end > since) Box(Modifier.padding(vertical = 6.dp)) {
            ProgressBar((now - since).toFloat() / (end - since).coerceAtLeast(1), track = Color.White.copy(alpha = .14f))
        }
        StatsRow(
            "$visits" to "visits today",
            (lastFix?.takeIf { tracking }?.let { "±${it.accuracy.toInt()}" } ?: "—") to "accuracy m",
            "$pending" to "points waiting",
            highlight = 0,
        )
    }
}
