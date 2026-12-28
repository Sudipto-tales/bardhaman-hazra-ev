package com.tracker.field.ui

import android.content.Context
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.AttendanceHistory
import com.tracker.field.data.HistoryDay
import com.tracker.field.ui.theme.OnInk2
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.StatusColors
import com.tracker.field.ui.theme.TrackerColors
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.io.IOException
import java.time.LocalDate
import java.time.YearMonth
import java.time.format.DateTimeFormatter
import java.time.format.TextStyle
import java.util.Locale

/** How a calendar day is coloured (design .cal: p / l / a / v / s / t). */
internal enum class DayTone { PRESENT, LATE, ABSENT, LEAVE, OFF, TODAY, NONE }

internal fun dayTone(d: HistoryDay, today: String): DayTone = when {
    d.date == today -> DayTone.TODAY
    d.status == null || d.status == "not_yet" -> DayTone.NONE
    d.status == "absent" -> DayTone.ABSENT
    d.status == "leave" -> DayTone.LEAVE
    d.status == "off" -> DayTone.OFF
    d.lateMin != null || d.status == "half_day" -> DayTone.LATE
    else -> DayTone.PRESENT                     // present / working / on_break / auto_checkout / extra day
}

/** Short status text for a day ("Late · 41 min", "Absent", "Holiday · Diwali" …). */
internal fun dayLabel(d: HistoryDay): String = when (d.status) {
    null, "not_yet" -> "No record yet"
    "absent" -> "Absent"
    "leave" -> "Leave" + (d.offReason?.let { " · $it" } ?: "")
    "off" -> d.offReason ?: "Day off"
    "half_day" -> "Half day"
    "working" -> "Working"
    "on_break" -> "On break"
    "auto_checkout" -> "Closed at midnight"
    else -> when {
        d.extraDay -> "Extra day" + (d.offReason?.let { " · $it" } ?: "")
        d.lateMin != null -> "Late · ${d.lateMin} min"
        else -> "Present"
    }
}

private fun minutes(m: Int): String = if (m >= 60) "${m / 60} h ${m % 60} m" else "$m m"
private val dayTitle = DateTimeFormatter.ofPattern("EEE d MMM")

private fun cacheFile(context: Context, month: String) = File(context.cacheDir, "attendance/$month.json")

/** Last month view seen on this phone (shown offline, replaced on every successful load). */
private suspend fun readCache(context: Context, month: String): AttendanceHistory? = withContext(Dispatchers.IO) {
    runCatching { AppJson.decodeFromString(AttendanceHistory.serializer(), cacheFile(context, month).readText()) }.getOrNull()
}

private suspend fun writeCache(context: Context, h: AttendanceHistory) = withContext(Dispatchers.IO) {
    runCatching { cacheFile(context, h.month).apply { parentFile?.mkdirs() }.writeText(AppJson.encodeToString(AttendanceHistory.serializer(), h)) }
}

/** Attendance tab (design "Attendance"): month pills, calendar, counts, late / absent days; tap a day → details. */
@OptIn(ExperimentalLayoutApi::class, ExperimentalMaterial3Api::class)
@Composable
fun AttendanceScreen() {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val profile by c.session.profile.collectAsState(initial = null)
    val now = remember { YearMonth.now() }
    val months = remember(now) { (0..2).map { now.minusMonths(it.toLong()) } }
    var month by rememberSaveable { mutableStateOf(now.toString()) }
    var data by remember { mutableStateOf<AttendanceHistory?>(null) }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var openDay by remember { mutableStateOf<HistoryDay?>(null) }

    suspend fun load(m: String) {
        loading = true
        error = try {
            val res = c.api.attendanceHistory(m)
            if (res.isSuccessful) { res.body()!!.let { data = it; writeCache(context, it) }; null }
            else "Could not load attendance (${res.code()})."
        } catch (e: IOException) { if (data == null) "No internet. Connect to see your attendance." else "Offline · showing the last copy." }
        loading = false
    }
    LaunchedEffect(month) {
        data = readCache(context, month)
        load(month)
    }

    PullToRefreshBox(isRefreshing = loading && data != null, onRefresh = { scope.launch { load(month) } }) {
        Page {
            BigTitle("Attendance", Modifier.padding(top = 12.dp))
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                months.forEach { ym ->
                    PillChip(month == ym.toString(), { month = ym.toString() }, ym.month.getDisplayName(TextStyle.FULL, Locale.ENGLISH))
                }
            }
            val h = data?.takeIf { it.month == month }
            if (h == null) {
                if (loading) Box(Modifier.fillMaxWidth().height(160.dp), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
                ErrorText(error)
                return@Page
            }
            AppCard { Calendar(h) { openDay = it } }

            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                DarkCard(Modifier.weight(1f), padding = 14.dp) {
                    Text("${h.counts.present + h.counts.halfDay}", style = MaterialTheme.typography.headlineMedium)
                    Text("present", style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2)
                }
                NumberCard("${h.counts.late} · ${h.counts.absent} · ${h.counts.leave}", "late · absent · leave", Modifier.weight(1f))
            }

            // Days to know about: late, half day, absent, leave, extra days (newest first)
            val notable = h.days.filter {
                it.status in setOf("absent", "leave", "half_day") || it.lateMin != null || it.extraDay
            }.reversed()
            if (notable.isNotEmpty()) AppCard(padding = 0.dp) {
                Column {
                    notable.forEachIndexed { i, d ->
                        if (i > 0) HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)
                        DayRow(d) { openDay = d }
                    }
                }
            }
            ErrorText(error)
            Text(
                "Times are from the server. A check-in waiting to upload shows after it is sent.",
                style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary,
            )
        }
    }

    openDay?.let { d ->
        ModalBottomSheet({ openDay = null }, containerColor = MaterialTheme.colorScheme.surface) {
            DayDetails(d, profile?.attendance?.breakTypes.orEmpty())
        }
    }
}

private fun toneColors(t: DayTone, colors: TrackerColors): StatusColors? = when (t) {
    DayTone.PRESENT -> colors.moving
    DayTone.LATE -> colors.stopped
    DayTone.ABSENT -> colors.alert
    DayTone.LEAVE -> colors.offDuty
    else -> null
}

/** Month grid, Monday first (design .cal). */
@Composable
private fun Calendar(h: AttendanceHistory, onDay: (HistoryDay) -> Unit) {
    val colors = TrackerTheme.colors
    val cs = MaterialTheme.colorScheme
    val first = runCatching { LocalDate.parse(h.days.first().date) }.getOrNull() ?: return
    val lead = first.dayOfWeek.value - 1                 // Monday = 0 blanks
    val cells: List<HistoryDay?> = List(lead) { null } + h.days
    Column(verticalArrangement = Arrangement.spacedBy(5.dp)) {
        Row(horizontalArrangement = Arrangement.spacedBy(5.dp)) {
            listOf("M", "T", "W", "T", "F", "S", "S").forEach {
                Text(
                    it, Modifier.weight(1f), textAlign = androidx.compose.ui.text.style.TextAlign.Center, color = colors.textTertiary,
                    style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold, fontSize = 11.sp),
                )
            }
        }
        cells.chunked(7).forEach { week ->
            Row(horizontalArrangement = Arrangement.spacedBy(5.dp)) {
                for (i in 0 until 7) {
                    val d = week.getOrNull(i)
                    Box(Modifier.weight(1f).aspectRatio(1.1f)) {
                        if (d != null) {
                            val tone = dayTone(d, h.today)
                            val sc = toneColors(tone, colors)
                            val (bg, fg) = when {
                                tone == DayTone.TODAY -> cs.secondary to cs.onSecondary
                                sc != null -> sc.container to sc.text
                                tone == DayTone.OFF -> Color.Transparent to colors.textTertiary
                                else -> Color.Transparent to cs.onSurface
                            }
                            val tappable = d.status != null
                            Box(
                                Modifier.fillMaxSize().clip(RoundedCornerShape(12.dp)).background(bg)
                                    .then(if (tappable) Modifier.clickable { onDay(d) } else Modifier)
                                    .semantics { contentDescription = "${d.date}: ${dayLabel(d)}" },
                                contentAlignment = Alignment.Center,
                            ) {
                                Text(
                                    d.date.takeLast(2).trimStart('0'), color = fg,
                                    style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold, fontSize = 12.5.sp),
                                )
                            }
                        }
                    }
                }
            }
        }
        // Legend
        Row(Modifier.padding(top = 6.dp), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            listOf("Present" to colors.moving, "Late" to colors.stopped, "Absent" to colors.alert, "Leave" to colors.offDuty).forEach { (l, sc) ->
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                    Box(Modifier.size(10.dp).background(sc.container, RoundedCornerShape(3.dp)))
                    Text(l, style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.sp), color = colors.textTertiary)
                }
            }
        }
    }
}

/** One notable day in the list (.rw): day + times, status badge on the right. */
@Composable
private fun DayRow(d: HistoryDay, onClick: () -> Unit) {
    val colors = TrackerTheme.colors
    val date = runCatching { LocalDate.parse(d.date).format(dayTitle) }.getOrDefault(d.date)
    Row(
        Modifier.fillMaxWidth().clickable(onClick = onClick).heightIn(min = 58.dp).padding(horizontal = 16.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        Box(Modifier.size(38.dp).background(colors.soft, RoundedCornerShape(Radius.xs)), contentAlignment = Alignment.Center) {
            Ms(if (d.status == "absent" || d.status == "leave") R.drawable.ic_bedtime else R.drawable.ic_schedule, size = 20.dp)
        }
        Column(Modifier.weight(1f)) {
            Text(date, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
            Text(
                listOfNotNull(d.`in`?.let { "In ${it.clock()}" }, d.out?.let { "out ${it.clock()}" }).joinToString(" · ").ifBlank { dayLabel(d) },
                style = MaterialTheme.typography.bodySmall, color = colors.textTertiary,
            )
        }
        val sc = toneColors(dayTone(d, ""), colors) ?: colors.offDuty
        Badge(
            when {
                d.status == "absent" -> "Absent"
                d.status == "leave" -> "Leave"
                d.status == "half_day" -> "Half day"
                d.extraDay -> "Extra day"
                else -> "Late"
            },
            sc,
        )
    }
}

/** Day sheet (design "Attendance · a day"): status, times, km / visits / breaks, timeline. */
@Composable
private fun DayDetails(d: HistoryDay, breakTypes: Map<String, String>) {
    val colors = TrackerTheme.colors
    val cs = MaterialTheme.colorScheme
    val date = runCatching { LocalDate.parse(d.date).format(dayTitle) }.getOrDefault(d.date)
    Column(
        Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        Text(date, style = MaterialTheme.typography.displaySmall.copy(fontSize = 26.sp, lineHeight = 28.sp))
        Badge(dayLabel(d), toneColors(dayTone(d, ""), colors) ?: colors.offDuty)
        if (d.`in` != null) Column {
            Text(
                "${d.`in`.clock()} – ${d.out?.clock() ?: "now"}",
                style = MaterialTheme.typography.titleLarge,
            )
            d.workedMin?.let { Text("${minutes(it)} worked", style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = colors.textTertiary) }
        }
        if (d.`in` != null) DarkCard {
            StatsRow(
                (d.km?.let { "%.1f".format(Locale.ENGLISH, it) } ?: "—") to "km",
                "${d.visits}" to "visits",
                (if (d.breakMin > 0) "${d.breakMin}m" else "0") to "breaks",
            )
            if (d.orders > 0) Text("Orders ${inr(d.orders)}", style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = OnInk2)
        }
        // Timeline: each session's check-in / check-out, breaks in between, by time
        val rows = buildList {
            d.sessions.forEach { s ->
                add(Triple(s.`in`, R.drawable.ic_location_on, (if (d.sessions.size > 1) "Checked in · session ${s.no}" else "Checked in") to s.`in`.clock()))
                s.out?.let { add(Triple(it, R.drawable.ic_logout, "Checked out" to it.clock())) }
            }
            d.breaks.forEach { b ->
                val label = b.type?.let { breakTypes[it] ?: it.replaceFirstChar { c -> c.uppercase() } } ?: "Break"
                add(Triple(b.start, R.drawable.ic_bedtime, label to "${b.start.clock()} – ${b.end?.clock() ?: "open"} · ${b.min} min"))
            }
        }.sortedBy { it.first }
        if (rows.isNotEmpty()) AppCard(padding = 0.dp) {
            Column {
                rows.forEachIndexed { i, (_, icon, text) ->
                    if (i > 0) HorizontalDivider(color = cs.outlineVariant)
                    Row(
                        Modifier.fillMaxWidth().heightIn(min = 56.dp).padding(horizontal = 16.dp, vertical = 8.dp),
                        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        Box(Modifier.size(38.dp).background(colors.soft, RoundedCornerShape(Radius.xs)), contentAlignment = Alignment.Center) { Ms(icon, size = 20.dp) }
                        Column {
                            Text(text.first, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
                            Text(text.second, style = MaterialTheme.typography.bodySmall, color = colors.textTertiary)
                        }
                    }
                }
            }
        }
        d.earlyMin?.let { Text("Left $it min before duty end.", style = MaterialTheme.typography.bodySmall, color = colors.textTertiary) }
    }
}
