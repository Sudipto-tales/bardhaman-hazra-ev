package com.tracker.field.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.SpanStyle
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.VisitEntity
import com.tracker.field.data.orNull
import com.tracker.field.ui.theme.Flame
import com.tracker.field.ui.theme.Montserrat
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.TrackerTheme
import com.tracker.field.visit.Status
import com.tracker.field.visit.VisitDraft
import com.tracker.field.visit.discardVisit
import com.tracker.field.visit.draft
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import java.text.NumberFormat
import java.time.Instant
import java.time.LocalDate
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

private val inr = NumberFormat.getCurrencyInstance(Locale("en", "IN")).apply { maximumFractionDigits = 0 }
private val dayMonth = DateTimeFormatter.ofPattern("d MMM")
private val weekday = DateTimeFormatter.ofPattern("EEE d MMM")

private enum class VisitFilter(val label: String) { TODAY("Today"), YESTERDAY("Yesterday"), WEEK("This week"), FIX("Needs fix") }

private fun Long.day(): LocalDate = Instant.ofEpochMilli(this).atZone(ZoneId.systemDefault()).toLocalDate()

/** Order total of a draft (sum of the agreed line amounts), 0 when not an order. */
internal fun VisitDraft.orderTotal(): Double =
    if (outcome == "order") lines.sumOf { it.deal.trim().toDoubleOrNull() ?: 0.0 } else 0.0

internal fun inr(amount: Double): String = inr.format(amount)

/** Visits tab (design "Visits"): draft to resume on top, Needs fix pinned, then "My trips" cards. */
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun VisitsScreen(onOpenVisit: (String) -> Unit) {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val employeeId = c.session.employeeId
    val visits by remember(employeeId) { employeeId?.let { c.db.visits().all(it) } ?: flowOf(emptyList()) }
        .collectAsState(initial = emptyList())
    var filter by rememberSaveable { mutableStateOf(VisitFilter.TODAY) }
    var discardTarget by remember { mutableStateOf<VisitEntity?>(null) }

    val drafts = remember(visits) { visits.associate { it.uuid to orNull { it.draft() } } }
    val today = LocalDate.now()
    val open = visits.firstOrNull { it.status == Status.DRAFT }
    val fix = visits.filter { it.status == Status.NEEDS_FIX }
    val sent = visits.filter { it.status != Status.DRAFT && it.status != Status.NEEDS_FIX }
    val shown = when (filter) {
        VisitFilter.TODAY -> sent.filter { it.startedAt.day() == today }
        VisitFilter.YESTERDAY -> sent.filter { it.startedAt.day() == today.minusDays(1) }
        VisitFilter.WEEK -> sent.filter { !it.startedAt.day().isBefore(today.minusDays(6)) }
        VisitFilter.FIX -> emptyList()
    }
    val todays = visits.filter { it.status != Status.DRAFT && it.startedAt.day() == today }
    val todayTotal = todays.sumOf { drafts[it.uuid]?.orderTotal() ?: 0.0 }

    fun openOrDiscard(v: VisitEntity) {
        if (drafts[v.uuid] != null) onOpenVisit(v.uuid) else discardTarget = v
    }

    Page {
        BigTitle("My visits", Modifier.padding(top = 12.dp))
        Text(
            "${todays.size} today" + (if (todayTotal > 0) " · ${inr(todayTotal)}" else ""),
            Modifier.padding(top = 0.dp), style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = TrackerTheme.colors.textTertiary,
        )
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            VisitFilter.entries.forEach { f ->
                PillChip(filter == f, { filter = f }, if (f == VisitFilter.FIX && fix.isNotEmpty()) "${f.label} · ${fix.size}" else f.label)
            }
        }

        open?.let { d ->
            val draft = drafts[d.uuid]
            val colors = TrackerTheme.colors
            Banner(
                R.drawable.ic_storefront, "${d.storeName.ifBlank { if (draft?.newStore != null) "New store" else "New visit" }} · draft",
                "Step ${((draft?.step ?: 0) + 1).coerceAtMost(3)} of 3 · ${d.startedAt.clock()}",
                colors.stopped.text, colors.stopped.container, "Resume",
            ) { openOrDiscard(d) }
        }

        // Needs fix stays pinned whatever the filter: it blocks sign-out until resent
        fix.forEach { v -> VisitCard(v, drafts[v.uuid], showDay = filter != VisitFilter.TODAY) { openOrDiscard(v) } }

        shown.forEach { v -> VisitCard(v, drafts[v.uuid], showDay = filter == VisitFilter.WEEK, onClick = null) }

        if (shown.isEmpty() && fix.isEmpty() && open == null) AppCard(border = true) {
            Text(
                when (filter) {
                    VisitFilter.FIX -> "Nothing to fix."
                    VisitFilter.TODAY -> "No visits yet today. Tap + to start one."
                    else -> "No visits."
                },
                style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
        if (filter == VisitFilter.WEEK && shown.isNotEmpty()) Text(
            "Sent visits stay on the phone for 30 days.",
            style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary,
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
}

/**
 * One visit (.trip): coloured outcome label, store name, amount / follow-up date on the right,
 * time + upload state below. Needs fix = flame ring and the server's message.
 */
@Composable
internal fun VisitCard(v: VisitEntity, d: VisitDraft?, showDay: Boolean = false, onClick: (() -> Unit)?) {
    val colors = TrackerTheme.colors
    val cs = MaterialTheme.colorScheme
    val needsFix = v.status == Status.NEEDS_FIX
    val (label, labelColor) = when {
        needsFix -> "Needs fix" to colors.alert.text
        d == null -> "Report" to colors.textTertiary
        d.outcome == "order" -> "Order" to cs.onPrimaryContainer
        d.outcome == "follow_up" -> "Follow up" to cs.tertiary
        d.outcome == "not_interested" -> "Not interested" to colors.textTertiary
        d.outcome == "closed" -> "Shop closed" to colors.textTertiary
        else -> "Draft" to colors.textTertiary
    }
    val right = when {
        needsFix -> null
        d?.outcome == "order" -> d.orderTotal().takeIf { it > 0 }?.let { inr(it) }
        d?.outcome == "follow_up" -> d.followUpOn?.let { runCatching { LocalDate.parse(it).format(dayMonth) }.getOrNull() }
        else -> null
    }
    val shape = RoundedCornerShape(Radius.md)
    Column(
        Modifier.fillMaxWidth().shadow(6.dp, shape, ambientColor = Color(0x38180F2C), spotColor = Color(0x38180F2C))
            .then(if (needsFix) Modifier.border(2.dp, Flame, shape) else Modifier)
            .background(cs.surface, shape)
            .then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier)
            .padding(horizontal = 16.dp, vertical = 14.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp),
    ) {
        SectionTag(label, labelColor)
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(
                v.storeName.ifBlank { "New store" }, Modifier.weight(1f), maxLines = 1,
                style = MaterialTheme.typography.bodyLarge.copy(fontWeight = FontWeight.Bold, fontSize = 15.sp),
            )
            if (needsFix) Ms(R.drawable.ic_error, tint = Flame, size = 20.dp)
            else right?.let {
                Text(
                    it, color = if (d?.outcome == "follow_up") colors.textTertiary else Color.Unspecified,
                    style = MaterialTheme.typography.bodyLarge.copy(fontFamily = Montserrat, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp),
                )
            }
        }
        val time = if (showDay) Instant.ofEpochMilli(v.startedAt).atZone(ZoneId.systemDefault()).format(weekday) + " · " + v.startedAt.clock()
        else v.startedAt.clock()
        Text(
            buildAnnotatedString {
                if (needsFix) append(listOfNotNull(v.error?.takeIf { it.isNotBlank() }, time).joinToString(" · "))
                else {
                    append("$time · ")
                    when (v.status) {
                        Status.UPLOADED -> withStyle(SpanStyle(color = colors.moving.text, fontWeight = FontWeight.Bold)) { append("Sent") }
                        Status.PENDING -> withStyle(SpanStyle(color = cs.onSurface, fontWeight = FontWeight.Bold)) { append("Waiting to send") }
                        else -> withStyle(SpanStyle(fontWeight = FontWeight.Bold)) { append("Draft") }
                    }
                }
            },
            style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = colors.textTertiary, maxLines = 2,
        )
    }
}
