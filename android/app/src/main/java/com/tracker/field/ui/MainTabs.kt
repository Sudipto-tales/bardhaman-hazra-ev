package com.tracker.field.ui

import kotlinx.coroutines.flow.flowOf
import com.tracker.field.container
import com.tracker.field.BuildConfig
import androidx.core.net.toUri
import androidx.compose.ui.platform.LocalContext
import androidx.compose.runtime.remember
import androidx.compose.runtime.collectAsState
import android.content.Intent
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.consumeWindowInsets
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBars
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.painter.Painter
import androidx.compose.ui.graphics.vector.rememberVectorPainter
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.role
import androidx.compose.ui.semantics.selected
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tracker.field.R
import com.tracker.field.ui.theme.Orange
import com.tracker.field.ui.theme.TrackerTheme

/** Bottom-bar tabs (design .nav): Home · Visits · + · Attendance · Me. */
enum class Tab { HOME, VISITS, ATTENDANCE, ME }

/**
 * Signed-in app shell: the current tab above the bottom bar. The round + opens a new visit through Home
 * (same draft / break checks as Home's New visit button). [tab] is held by MainActivity so closing a
 * visit report comes back to the same tab.
 */
@Composable
fun MainTabs(tab: Tab, onTab: (Tab) -> Unit, onOpenVisit: (String) -> Unit) {
    var newVisit by rememberSaveable { mutableStateOf(false) }
    var changePassword by rememberSaveable { mutableStateOf(false) }
    var bell by rememberSaveable { mutableStateOf(false) }
    val context = LocalContext.current
    val c = context.container
    val profile by c.session.profile.collectAsState(initial = null)
    val server by c.notifications.collectAsState()
    val seenAt by c.bellSeenAt.collectAsState()
    val employeeId = c.session.employeeId
    val visits by remember(employeeId) { employeeId?.let { c.db.visits().all(it) } ?: flowOf(emptyList()) }
        .collectAsState(initial = emptyList())
    val bellDot = unseenCount(bellItems(server, visits), seenAt) > 0
    // Optional update (2026-12-27): newer APK than this one → banner + bell item; opens the download like the forced one
    val apk = profile?.apkUrl?.takeIf { it.isNotBlank() && (profile?.latestAppVersion ?: 0) > BuildConfig.VERSION_CODE }
    val openUpdate: (() -> Unit)? = apk?.let { url -> { context.startActivity(Intent(Intent.ACTION_VIEW, url.toUri())) } }

    if (changePassword) return ChangePasswordScreen(onDone = { changePassword = false })
    if (bell) return NotificationsScreen(onBack = { bell = false }, onOpenVisit = { bell = false; onOpenVisit(it) }, onUpdate = openUpdate)

    Surface(Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) {
        Column(Modifier.fillMaxSize()) {
            // Page pads for system bars itself; the bar below already takes the navigation bar
            Box(Modifier.weight(1f).consumeWindowInsets(WindowInsets.navigationBars)) {
                when (tab) {
                    Tab.HOME -> HomeScreen(
                        onOpenVisit, newVisitRequest = newVisit, onNewVisitHandled = { newVisit = false },
                        bellDot = bellDot, onBell = { bell = true }, onUpdate = openUpdate,
                    )
                    Tab.VISITS -> VisitsScreen(onOpenVisit)
                    Tab.ATTENDANCE -> AttendanceScreen()
                    Tab.ME -> MeScreen(onChangePassword = { changePassword = true }, bellDot = bellDot, onBell = { bell = true })
                }
            }
            BottomBar(tab, onSelect = onTab, onPlus = { onTab(Tab.HOME); newVisit = true })
        }
    }
}

@Composable
private fun BottomBar(tab: Tab, onSelect: (Tab) -> Unit, onPlus: () -> Unit) {
    val cs = MaterialTheme.colorScheme
    Column(Modifier.fillMaxWidth().background(cs.background)) {
        HorizontalDivider(color = cs.outlineVariant)
        Row(
            Modifier.fillMaxWidth().navigationBarsPadding().padding(start = 10.dp, end = 10.dp, top = 10.dp, bottom = 6.dp),
            horizontalArrangement = Arrangement.SpaceAround, verticalAlignment = Alignment.CenterVertically,
        ) {
            NavItem("Home", rememberVectorPainter(Icons.Filled.Home), tab == Tab.HOME) { onSelect(Tab.HOME) }
            NavItem("Visits", painterResource(R.drawable.ic_storefront), tab == Tab.VISITS) { onSelect(Tab.VISITS) }
            // .nav .plus: ink circle, lifted a little
            Box(
                Modifier.offset(y = (-4).dp).size(52.dp)
                    .shadow(10.dp, CircleShape, ambientColor = Color(0x80180F2C), spotColor = Color(0x80180F2C))
                    .clip(CircleShape).background(cs.secondary).clickable(onClick = onPlus)
                    .semantics { contentDescription = "New visit"; role = Role.Button },
                contentAlignment = Alignment.Center,
            ) { Icon(Icons.Filled.Add, null, Modifier.size(28.dp), tint = cs.onSecondary) }
            NavItem("Attendance", rememberVectorPainter(Icons.Filled.DateRange), tab == Tab.ATTENDANCE) { onSelect(Tab.ATTENDANCE) }
            NavItem("Me", rememberVectorPainter(Icons.Filled.Person), tab == Tab.ME) { onSelect(Tab.ME) }
        }
    }
}

/** One tab: icon over a small label; active = ink label, orange icon. */
@Composable
private fun NavItem(label: String, icon: Painter, active: Boolean, onClick: () -> Unit) {
    val faint = TrackerTheme.colors.textTertiary
    Column(
        Modifier.width(64.dp).clip(MaterialTheme.shapes.small).clickable(onClick = onClick)
            .semantics { selected = active; role = Role.Tab }.padding(vertical = 2.dp),
        horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(3.dp),
    ) {
        Icon(icon, null, Modifier.size(24.dp), tint = if (active) Orange else faint)
        Text(
            label, maxLines = 1, color = if (active) MaterialTheme.colorScheme.onSurface else faint,
            style = MaterialTheme.typography.labelSmall.copy(fontSize = 11.sp, fontWeight = FontWeight.SemiBold, letterSpacing = 0.sp),
        )
    }
}
