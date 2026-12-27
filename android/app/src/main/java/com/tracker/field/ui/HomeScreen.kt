package com.tracker.field.ui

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
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import com.tracker.field.attendance.AfterCheckout
import com.tracker.field.attendance.afterCheckout
import com.tracker.field.attendance.requestCheckin
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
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
private val dayFmt = DateTimeFormatter.ofPattern("EEE, d MMM")
private fun Long.clock() = Instant.ofEpochMilli(this).atZone(ZoneId.systemDefault()).format(hhmm)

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
fun HomeScreen(onOpenVisit: (String) -> Unit) {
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
                GradientCard(colors.sage) {
                    Badge("On break · $label", colors.offDuty, R.drawable.ic_bedtime)
                    val mins = ((now - since).coerceAtLeast(0)) / 60_000
                    Text(
                        "Since ${since.clock()} · $mins min · Tracking paused",
                        Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium, color = cs.onSurfaceVariant,
                    )
                }
                PrimaryButton("End break", busy, icon = R.drawable.ic_play_arrow) { startPunch("break_end") }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("New visit") { breakVisit = true } }
                    Box(Modifier.weight(1f)) { GhostButton("Check out") { confirmOut = true } }
                }
            }
            checkedIn && trackingOn -> {
                CheckedInCard(colors, cs, checkedInAt!!, lastFix, now, c.session.remindAt, c.session.trackUntil, tracking = true)
                PrimaryButton("New visit", icon = R.drawable.ic_storefront) { newVisitAction() }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("Start break", icon = R.drawable.ic_bedtime) { breakSheet = true } }
                    Box(Modifier.weight(1f)) { GhostButton("Check out") { confirmOut = true } }
                }
            }
            checkedIn -> {   // checked in but tracking off (reboot, update, OS kill) → Resume
                CheckedInCard(colors, cs, checkedInAt!!, lastFix, now, c.session.remindAt, c.session.trackUntil, tracking = false)
                PrimaryButton("Resume tracking", busy, icon = R.drawable.ic_play_arrow) { resumeTracking() }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Box(Modifier.weight(1f)) { GhostButton("New visit") { newVisitAction() } }
                    Box(Modifier.weight(1f)) { GhostButton("Check out") { confirmOut = true } }
                }
            }
            // ── Checked out today: check in again only with approval ─────
            after is AfterCheckout.Approved -> {
                GradientCard(colors.mint, horizontalAlignment = Alignment.CenterHorizontally) {
                    Badge("Approved", colors.moving, R.drawable.ic_check_circle)
                    Text("You can check in again today.", Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium, color = cs.onSurfaceVariant)
                    profile?.attendanceToday?.request?.note?.let {
                        Text("“$it”", Modifier.padding(top = Space.s1), style = MaterialTheme.typography.bodySmall, color = colors.textTertiary, textAlign = TextAlign.Center)
                    }
                }
                PrimaryButton("Check in · session ${after.session}", busy, icon = R.drawable.ic_location_on) {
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
                GradientCard(colors.sage, horizontalAlignment = Alignment.CenterHorizontally) {
                    Badge("Request rejected", colors.alert, R.drawable.ic_error)
                    Text("No more check-in today.", Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium, color = cs.onSurfaceVariant)
                    after.note?.let {
                        Text("“$it”", Modifier.padding(top = Space.s1), style = MaterialTheme.typography.bodySmall, color = colors.textTertiary, textAlign = TextAlign.Center)
                    }
                }
                GhostButton("New visit") { newVisitAction() }
            }
            after is AfterCheckout.Waiting || after is AfterCheckout.CanAsk -> {
                val (outAt, worked) = when (after) {
                    is AfterCheckout.Waiting -> after.outAt to after.workedMin
                    is AfterCheckout.CanAsk -> after.outAt to after.workedMin
                    else -> null to null
                }
                GradientCard(colors.sage, horizontalAlignment = Alignment.CenterHorizontally) {
                    if (waiting) Badge("Waiting for approval", colors.stopped, R.drawable.ic_schedule)
                    else Badge("Checked out", colors.offDuty, R.drawable.ic_logout)
                    Text(
                        listOfNotNull(outAt?.let { "Checked out at ${it.clock()}" }, worked?.let { "Worked ${it / 60} h ${it % 60} m" }).joinToString(" · "),
                        Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium, color = cs.onSurfaceVariant, textAlign = TextAlign.Center,
                    )
                    Text(
                        if (waiting) "Your admin will approve or reject. This updates by itself." else "To work again today, ask your admin.",
                        Modifier.padding(top = Space.s2), textAlign = TextAlign.Center,
                        style = MaterialTheme.typography.bodySmall, color = colors.textTertiary,
                    )
                }
                if (!waiting) PrimaryButton("Request to start again", busy, icon = R.drawable.ic_play_arrow) { recheckSheet = true }
                GhostButton("New visit") { newVisitAction() }
            }
            // ── Not checked in ───────────────────────────────────────────
            else -> {
                GradientCard(colors.sage, horizontalAlignment = Alignment.CenterHorizontally) {
                    if (offReason != null) {
                        Badge("Today is off", colors.offDuty, R.drawable.ic_bedtime)
                        Text(offReason, Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium, color = cs.onSurfaceVariant)
                    } else {
                        Badge("Not checked in", colors.offDuty, R.drawable.ic_radio_button_unchecked)
                        hours?.let {
                            Text("Duty $it", Modifier.padding(top = Space.s2), style = MaterialTheme.typography.bodyMedium, color = cs.onSurfaceVariant)
                        }
                    }
                    Text(
                        "Location is not collected until you check in.", textAlign = TextAlign.Center,
                        modifier = Modifier.padding(top = Space.s2),
                        style = MaterialTheme.typography.bodySmall, color = colors.textTertiary,
                    )
                }
                PrimaryButton("Check in", busy, icon = R.drawable.ic_location_on) { startPunch("in") }
                GhostButton("New visit") { newVisitAction() }
            }
        }

        // Tiles: what the phone itself knows today (distance / visits come from the server in later steps)
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            val fix = lastFix?.takeIf { trackingOn }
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

        // Today's visits (10.11): Waiting / Uploaded / Needs fix
        if (recentVisits.isNotEmpty()) {
            Text("Today's visits", style = MaterialTheme.typography.titleMedium)
            recentVisits.forEach { v ->
                VisitRow(v, now) {
                    if (v.status == Status.NEEDS_FIX) scope.launch {
                        if (orNull { v.draft() } != null) onOpenVisit(v.uuid) else discardTarget = v
                    }
                }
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
            confirmButton = { TextButton({ val u = open.uuid; resumeDialog = null; onOpenVisit(u) }) { Text("Resume") } },
            dismissButton = { TextButton({ resumeDialog = null; scope.launch { discardVisit(context, open.uuid) } }) { Text("Discard") } },
        )
    }

    discardTarget?.let { target ->
        androidx.compose.material3.AlertDialog(
            onDismissRequest = { discardTarget = null },
            title = { Text("Discard report?") },
            text = { Text("This report can't be opened. Discard it and enter it again.") },
            confirmButton = { TextButton({ val u = target.uuid; discardTarget = null; scope.launch { discardVisit(context, u) } }) { Text("Discard") } },
            dismissButton = { TextButton({ discardTarget = null }) { Text("Keep") } },
        )
    }

    // New visit while on break: close the break first, then open the report
    if (breakVisit) androidx.compose.material3.AlertDialog(
        onDismissRequest = { breakVisit = false },
        title = { Text("End break and start visit?") },
        text = { Text("Starting a visit ends your break and resumes tracking.") },
        confirmButton = {
            TextButton({
                breakVisit = false
                scope.launch { busy = true; punch(context, "break_end")?.let { message = it }; busy = false; newVisitAction() }
            }) { Text("End break") }
        },
        dismissButton = { TextButton({ breakVisit = false }) { Text("Cancel") } },
    )

    if (confirmOut) ModalBottomSheet({ confirmOut = false }, containerColor = cs.surface) {
        Column(
            Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp), horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            IconCircle(R.drawable.ic_stop_circle, cs.primaryContainer, cs.onPrimaryContainer, size = 64.dp, iconSize = 30.dp)
            Text("Check out and stop tracking?", style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold))
            Text(
                "Tracking stops now. You can check in again if you are still working.",
                textAlign = TextAlign.Center, color = cs.onSurfaceVariant,
            )
            AppCard(border = true, padding = 14.dp) {
                Column {
                    checkedInAt?.let {
                        val (h, m) = Duration.ofMillis((now - it).coerceAtLeast(0)).hm()
                        KvRow("Checked in", it.clock())
                        HorizontalDivider(color = cs.outlineVariant)
                        KvRow("On duty", "$h h $m m")
                        HorizontalDivider(color = cs.outlineVariant)
                    }
                    KvRow("Waiting to upload", if (pending == 0) "Nothing" else "$pending points")
                }
            }
            PrimaryButton("Check out") { confirmOut = false; startPunch("out") }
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
            Text("Request to start again", style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold))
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
            Text("Start break", style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold))
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                types.forEach { (key, label) ->
                    FilterChip(selected = type == key, onClick = { type = key }, label = { Text(label) })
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
            PrimaryButton("Start break", busy, enabled = type != null && (type != "other" || note.isNotBlank())) {
                val t = type ?: return@PrimaryButton
                breakSheet = false
                startPunch("break_start", t, note)
            }
        }
    }
}

/** Checked-in status card (tracking on = mint, tracking off = warning + Resume). */
@Composable
private fun CheckedInCard(
    colors: com.tracker.field.ui.theme.TrackerColors,
    cs: androidx.compose.material3.ColorScheme,
    since: Long, lastFix: com.tracker.field.data.LastFix?, now: Long,
    remindAt: Long, trackUntil: Long, tracking: Boolean,
) {
    GradientCard(if (tracking) colors.mint else colors.sage) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            if (tracking) Badge("On duty", colors.moving, live = true)
            else Badge("Tracking off", colors.alert, R.drawable.ic_location_disabled)
            Box(Modifier.weight(1f))
            Text("checked in ${since.clock()}", style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant)
        }
        val (h, m) = Duration.ofMillis((now - since).coerceAtLeast(0)).hm()
        Text(if (h > 0) "${h}h ${m}m" else "${m}m", Modifier.padding(top = Space.s2), style = StatType.hero)
        Text(
            buildList {
                if (!tracking) add("Tracking stopped — tap Resume")
                else if (lastFix != null) {
                    add("Last fix ${lastFix.at.clock()} · ±${lastFix.accuracy.toInt()} m")
                    if (now - lastFix.at > 15 * 60_000) add("${(now - lastFix.at) / 60_000} min ago")
                } else add("Waiting for the first GPS fix")
            }.joinToString(" · "),
            style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant,
        )
        val end = remindAt.takeIf { it != Long.MAX_VALUE } ?: trackUntil
        if (tracking && end > since) ProgressBar(((now - since).toFloat() / (end - since).coerceAtLeast(1)))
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

/** One recent-visit row with a status chip (10.11). */
@Composable
private fun VisitRow(v: VisitEntity, now: Long, onClick: () -> Unit) {
    val colors = TrackerTheme.colors
    val summary = remember(v.draftJson) {
        orNull { v.draft() }?.let { d ->
            when (d.outcome) {
                "order" -> "Order" + (d.lines.sumOf { it.deal.trim().toDoubleOrNull() ?: 0.0 }.takeIf { it > 0 }?.let { " · ${inr.format(it)}" }.orEmpty())
                "follow_up" -> "Follow-up"
                "not_interested" -> "Not interested"
                "closed" -> "Shop closed"
                else -> "Draft"
            }
        } ?: "Report"
    }
    val (chipText, chipColors) = when (v.status) {
        Status.PENDING -> "Waiting" to colors.stopped
        Status.UPLOADED -> "Uploaded" to colors.moving
        Status.NEEDS_FIX -> "Needs fix" to colors.alert
        else -> "Draft" to colors.offDuty
    }
    AppCard(modifier = Modifier.clickable(onClick = onClick), border = true, padding = 12.dp) {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Column(Modifier.weight(1f)) {
                Text(v.storeName.ifBlank { "New store" }, style = MaterialTheme.typography.titleSmall, maxLines = 1)
                Text(summary, style = MaterialTheme.typography.bodySmall, color = colors.textTertiary)
            }
            Text(v.startedAt.clock(), style = MaterialTheme.typography.labelSmall, color = colors.textTertiary)
            Badge(chipText, chipColors)
        }
    }
}
