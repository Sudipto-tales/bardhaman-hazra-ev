package com.tracker.field.ui

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.NotificationItem
import com.tracker.field.data.VisitEntity
import com.tracker.field.ui.theme.Flame
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.TrackerTheme
import com.tracker.field.visit.Status
import java.time.Instant
import java.time.LocalDate
import java.time.ZoneId
import java.time.format.DateTimeFormatter

/** Server items + this phone's "Needs fix" reports, newest first. */
internal fun bellItems(server: List<NotificationItem>, visits: List<VisitEntity>): List<NotificationItem> =
    (server + visits.filter { it.status == Status.NEEDS_FIX }.map {
        NotificationItem("fix-${it.uuid}", "needs_fix", it.updatedAt, it.storeName.ifBlank { "Visit report" }, it.error.orEmpty())
    }).sortedByDescending { it.at }

internal fun unseenCount(items: List<NotificationItem>, seenAt: Long) = items.count { it.at > seenAt }

private val weekdayFmt = DateTimeFormatter.ofPattern("EEE")

/** "09:00" today, "Yesterday", "Fri", "3 Dec". */
internal fun whenLabel(at: Long, today: LocalDate = LocalDate.now()): String {
    val t = Instant.ofEpochMilli(at).atZone(ZoneId.systemDefault())
    val d = t.toLocalDate()
    return when {
        d == today -> t.toLocalTime().toString().take(5)
        d == today.minusDays(1) -> "Yesterday"
        d.isAfter(today.minusDays(7)) && d.isBefore(today) -> t.format(weekdayFmt)
        else -> t.format(DateTimeFormatter.ofPattern("d MMM"))
    }
}

/**
 * Notifications (design "Notifications"): bell on Home and Me. Opening it marks everything seen.
 * Needs fix opens the report; the update item opens the download.
 */
@Composable
fun NotificationsScreen(onBack: () -> Unit, onOpenVisit: (String) -> Unit, onUpdate: (() -> Unit)?) {
    val c = LocalContext.current.container
    val server by c.notifications.collectAsState()
    val seenAt by remember { c.bellSeenAt }.collectAsState()
    val employeeId = c.session.employeeId
    val visits by remember(employeeId) { employeeId?.let { c.db.visits().all(it) } ?: kotlinx.coroutines.flow.flowOf(emptyList()) }
        .collectAsState(initial = emptyList())
    val items = bellItems(server, visits)
    val firstSeen = remember { seenAt }          // "new" = newer than when the screen opened
    LaunchedEffect(Unit) { c.refreshNotifications() }
    LaunchedEffect(items.firstOrNull()?.at) { items.firstOrNull()?.let { c.markBellSeen(it.at) } }
    BackHandler(onBack = onBack)

    val colors = TrackerTheme.colors
    val cs = MaterialTheme.colorScheme
    Page {
        Row(Modifier.heightIn(min = 48.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            RoundIconButton(R.drawable.ic_close, onClick = onBack)
            Text("Notifications", Modifier.weight(1f), style = MaterialTheme.typography.titleLarge)
            val new = unseenCount(items, firstSeen)
            if (new > 0) Badge("$new new", colors.stopped)
        }
        if (items.isEmpty()) AppCard(border = true) {
            Text("Nothing new. Follow-ups due, reports to fix and updates show here.", color = cs.onSurfaceVariant, style = MaterialTheme.typography.bodyMedium)
        }
        items.forEach { n ->
            val (label, labelColor) = when (n.kind) {
                "follow_up" -> "Follow up" to cs.onPrimaryContainer
                "needs_fix" -> "Needs fix" to colors.alert.text
                "update" -> "Update" to cs.tertiary
                "long_break" -> "Break" to colors.textTertiary
                "request" -> "Check in again" to colors.moving.text
                else -> n.kind to colors.textTertiary
            }
            val onClick: (() -> Unit)? = when (n.kind) {
                "needs_fix" -> ({ onOpenVisit(n.id.removePrefix("fix-")) })
                "update" -> onUpdate
                else -> null
            }
            val shape = RoundedCornerShape(Radius.md)
            Column(
                Modifier.fillMaxWidth().shadow(6.dp, shape, ambientColor = Color(0x38180F2C), spotColor = Color(0x38180F2C))
                    .then(if (n.kind == "needs_fix") Modifier.border(2.dp, Flame, shape) else Modifier)
                    .background(if (n.kind == "follow_up") cs.primaryContainer else cs.surface, shape)
                    .then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier)
                    .padding(horizontal = 16.dp, vertical = 14.dp),
                verticalArrangement = Arrangement.spacedBy(4.dp),
            ) {
                SectionTag(label, labelColor)
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text(n.title, Modifier.weight(1f), maxLines = 2, style = MaterialTheme.typography.bodyLarge.copy(fontWeight = FontWeight.Bold, fontSize = 15.sp))
                    Text(whenLabel(n.at), style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = colors.textTertiary)
                }
                if (n.text.isNotBlank()) Text(n.text, style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = colors.textTertiary)
            }
        }
        Box(Modifier.heightIn(min = 8.dp))
    }
}
