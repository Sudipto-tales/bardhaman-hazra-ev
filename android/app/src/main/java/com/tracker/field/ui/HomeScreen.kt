package com.tracker.field.ui

import android.content.Context
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.core.graphics.toColorInt
import com.tracker.field.container
import com.tracker.field.tracking.TrackingService
import com.tracker.field.tracking.UploadWorker
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.StatType
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import java.time.Instant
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
private fun Long.clock() = Instant.ofEpochMilli(this).atZone(ZoneId.systemDefault()).format(hhmm)

/** Temporary home until the attendance step (9.15). */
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
    val colors = TrackerTheme.colors

    Page {
        Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Text("Hi, ${profile?.name?.substringBefore(' ').orEmpty()}", Modifier.weight(1f), style = MaterialTheme.typography.headlineMedium)
            val color = profile?.color?.let { runCatching { Color(it.toColorInt()) }.getOrNull() } ?: MaterialTheme.colorScheme.primary
            Box(Modifier.size(40.dp).background(color, CircleShape), contentAlignment = Alignment.Center) {
                Text(
                    profile?.name.orEmpty().split(' ').filter { it.isNotBlank() }.take(2).joinToString("") { it.take(1).uppercase() },
                    color = Color.White, style = MaterialTheme.typography.labelLarge,
                )
            }
        }

        val status = when {
            !onDuty -> colors.offDuty
            lastFix?.moving == true -> colors.moving
            else -> colors.stopped
        }
        Card(Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = status.container)) {
            Column(Modifier.padding(Space.s5), verticalArrangement = Arrangement.spacedBy(Space.s2)) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(Space.s3)) {
                    Box(Modifier.size(10.dp).background(status.marker, CircleShape))
                    Text(
                        if (onDuty) "On duty" + (dutySince?.let { " since ${it.clock()}" } ?: "") else "Off duty",
                        style = MaterialTheme.typography.titleMedium, color = status.text,
                    )
                }
                lastFix?.takeIf { onDuty }?.let {
                    Text("Last fix ${it.at.clock()} · ±${it.accuracy.toInt()} m", style = StatType.small)
                }
            }
        }

        if (pending > 0) {
            Card(Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = colors.warningContainer)) {
                Text(
                    "⚠ $pending points waiting" + (lastSync?.let { " · last sync ${it.clock()}" } ?: ""),
                    Modifier.padding(Space.s5), color = colors.warning, style = MaterialTheme.typography.bodyMedium,
                )
            }
        }

        PrimaryButton(if (onDuty) "End duty" else "Start duty") {
            scope.launch { if (onDuty) endDuty(context) else startDuty(context) }
        }
        ErrorText(message)
        TextButton({ scope.launch { message = signOut(context) } }) { Text("Sign out") }
    }
}
