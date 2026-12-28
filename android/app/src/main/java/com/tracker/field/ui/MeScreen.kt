package com.tracker.field.ui

import android.content.Intent
import android.provider.Settings
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.Info
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.rememberVectorPainter
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.net.toUri
import com.tracker.field.BuildConfig
import com.tracker.field.R
import com.tracker.field.container
import com.tracker.field.data.orNull
import com.tracker.field.tracking.UploadWorker
import com.tracker.field.ui.theme.OnInk2
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.TrackerTheme
import com.tracker.field.visit.Status
import com.tracker.field.visit.draft
import kotlinx.coroutines.flow.flowOf
import kotlinx.coroutines.launch
import java.time.Instant
import java.time.LocalDate
import java.time.ZoneId
import java.time.format.TextStyle
import java.util.Locale

/** What is still on the phone when signing out (design "Me · sign out" → Upload first). */
private data class Unsent(val visits: Int, val points: Int, val attendance: Int) {
    val any get() = visits + points + attendance > 0
}

/** Me tab (design "Me"): profile, this month on the phone, settings rows, sign out. */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MeScreen(onChangePassword: () -> Unit, bellDot: Boolean = false, onBell: () -> Unit = {}) {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val profile by c.session.profile.collectAsState(initial = null)
    val lastSync by c.status.lastSync.collectAsState()
    val employeeId = c.session.employeeId
    val visits by remember(employeeId) { employeeId?.let { c.db.visits().all(it) } ?: flowOf(emptyList()) }
        .collectAsState(initial = emptyList())
    val pendingPoints by remember(employeeId) { employeeId?.let { c.db.points().pendingCount(it) } ?: flowOf(0) }
        .collectAsState(initial = 0)
    val perms = rememberPermState()
    var signOutSheet by remember { mutableStateOf<Unsent?>(null) }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }

    // This month, from what is on the phone (sent visits are kept 30 days)
    val today = LocalDate.now()
    val month = visits.filter {
        it.status != Status.DRAFT && Instant.ofEpochMilli(it.startedAt).atZone(ZoneId.systemDefault()).toLocalDate().let { d ->
            d.year == today.year && d.month == today.month
        }
    }
    val monthOrders = remember(month) { month.sumOf { orNull { it.draft() }?.orderTotal() ?: 0.0 } }
    val pendingVisits = visits.count { it.status == Status.PENDING }
    val dayFraction = today.dayOfMonth / today.lengthOfMonth().toFloat()

    Page {
        Row(Modifier.padding(top = 10.dp), verticalAlignment = Alignment.CenterVertically) {
            Avatar(initials(profile?.name), size = 76.dp, color = identityColor(profile?.color))
            Box(Modifier.weight(1f))
            RoundIconButton(R.drawable.ic_notifications, dot = bellDot, onClick = onBell)
        }
        Column {
            Text(profile?.name.orEmpty(), style = MaterialTheme.typography.displaySmall.copy(fontSize = 28.sp, lineHeight = 30.sp))
            profile?.phone?.let {
                Text("+91 $it", style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = TrackerTheme.colors.textTertiary)
            }
        }
        DarkCard {
            StatsRow(
                "${month.size}" to "visits",
                (if (monthOrders > 0) inr(monthOrders) else "₹0") to "orders",
                "${pendingVisits + pendingPoints}" to "waiting",
                highlight = 1,
            )
            Box(Modifier.padding(top = 8.dp)) { ProgressBar(dayFraction, track = androidx.compose.ui.graphics.Color.White.copy(alpha = .14f)) }
            Text(
                "${today.month.getDisplayName(TextStyle.FULL, Locale.ENGLISH)} · ${(dayFraction * 100).toInt()}% of the month · on this phone",
                style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2,
            )
        }

        SectionTag("Settings", TrackerTheme.colors.textTertiary)
        Rows {
            SettingRow(R.drawable.ic_schedule, "Duty hours", profile?.let { "${it.dutyStart.take(5)}–${it.dutyEnd.take(5)}" })
            Divider()
            SettingRow(
                R.drawable.ic_cloud_done, "Uploads",
                listOfNotNull(
                    lastSync?.clock(),
                    if (pendingVisits + pendingPoints == 0) "nothing waiting"
                    else listOfNotNull(
                        pendingVisits.takeIf { it > 0 }?.let { "$it visit" + if (it > 1) "s" else "" },
                        pendingPoints.takeIf { it > 0 }?.let { "$it locations" },
                    ).joinToString(" · ") + " waiting",
                ).joinToString(" · "),
                end = if (pendingVisits + pendingPoints > 0) "Send" else null,
            ) { UploadWorker.enqueue(context) }
            Divider()
            val allOk = perms.location && perms.gpsOn && perms.notifications && perms.activity && perms.battery
            SettingRow(R.drawable.ic_verified_user, "Permissions", if (allOk) "All allowed" else "Something needs a fix", chevron = true) {
                context.startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, "package:${context.packageName}".toUri()))
            }
            Divider()
            SettingRow(R.drawable.ic_key, "Change password", null, chevron = true, onClick = onChangePassword)
            Divider()
            SettingRow(R.drawable.ic_shield_person, "Privacy policy", null, chevron = true) {
                context.startActivity(Intent(Intent.ACTION_VIEW, (BuildConfig.WEB_URL + "privacy").toUri()))
            }
        }
        Rows {
            SettingRow(null, "App version", "${BuildConfig.VERSION_NAME} (${BuildConfig.VERSION_CODE})")
            Divider()
            SettingRow(R.drawable.ic_logout, "Sign out", null) {
                scope.launch {
                    signOutSheet = Unsent(
                        visits = c.db.visits().unfinishedTotal(),
                        points = c.db.points().pendingTotal(),
                        attendance = c.db.attendance().pendingTotal(),
                    )
                }
            }
        }
        ErrorText(message)
    }

    signOutSheet?.let { unsent ->
        val colors = TrackerTheme.colors
        ModalBottomSheet({ signOutSheet = null }, containerColor = MaterialTheme.colorScheme.surface) {
            Column(
                Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = 26.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                if (unsent.any) {
                    Text("Upload first", style = MaterialTheme.typography.displaySmall.copy(fontSize = 26.sp, lineHeight = 28.sp))
                    Banner(
                        R.drawable.ic_cloud_upload,
                        listOfNotNull(
                            unsent.visits.takeIf { it > 0 }?.let { "$it visit" + if (it > 1) "s" else "" },
                            unsent.attendance.takeIf { it > 0 }?.let { "$it attendance" },
                            unsent.points.takeIf { it > 0 }?.let { "$it locations" },
                        ).joinToString(" · "),
                        "are still on this phone.", colors.stopped.text, colors.stopped.container,
                    )
                    Text(
                        "Connect to the internet and wait for the upload. Finish or discard a draft, and resend reports " +
                            "marked Needs fix. Then sign out. Nothing is lost.",
                        style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    PrimaryButton("Upload now", icon = R.drawable.ic_cloud_upload) { UploadWorker.enqueue(context); signOutSheet = null }
                    GhostButton("Cancel") { signOutSheet = null }
                } else {
                    Text("Sign out?", style = MaterialTheme.typography.displaySmall.copy(fontSize = 26.sp, lineHeight = 28.sp))
                    Text(
                        "Everything is uploaded. Signing out stops tracking and clears company data from this phone. " +
                            "It does not check you out.",
                        style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                    PrimaryButton("Sign out", busy, icon = R.drawable.ic_logout) {
                        scope.launch { busy = true; message = signOut(context); busy = false; signOutSheet = null }
                    }
                    GhostButton("Cancel") { signOutSheet = null }
                }
            }
        }
    }
}

/** White rounded list (.rows). */
@Composable
private fun Rows(content: @Composable () -> Unit) = AppCard(padding = 0.dp) { Column { content() } }

@Composable
private fun Divider() = HorizontalDivider(color = MaterialTheme.colorScheme.outlineVariant)

/** One settings row (.rw): soft square icon, title + sub line, optional end text / chevron. */
@Composable
private fun SettingRow(
    icon: Int?, title: String, sub: String?, end: String? = null, chevron: Boolean = false, onClick: (() -> Unit)? = null,
) {
    val faint = TrackerTheme.colors.textTertiary
    Row(
        Modifier.fillMaxWidth().then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier)
            .heightIn(min = 58.dp).padding(horizontal = 16.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        Box(Modifier.size(38.dp).background(TrackerTheme.colors.soft, RoundedCornerShape(Radius.xs)), contentAlignment = Alignment.Center) {
            Icon(if (icon != null) painterResource(icon) else rememberVectorPainter(Icons.Filled.Info), null, Modifier.size(20.dp))
        }
        Column(Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
            sub?.let { Text(it, style = MaterialTheme.typography.bodySmall, color = faint) }
        }
        end?.let { Text(it, style = MaterialTheme.typography.labelLarge, color = MaterialTheme.colorScheme.onPrimaryContainer) }
        if (chevron) Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, null, tint = faint)
    }
}
