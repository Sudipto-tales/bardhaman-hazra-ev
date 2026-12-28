package com.tracker.field

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.launch
import com.tracker.field.attendance.isCheckedIn
import com.tracker.field.tracking.Heartbeat
import com.tracker.field.tracking.TrackingService
import com.tracker.field.ui.ChangePasswordScreen
import com.tracker.field.ui.ConsentScreen
import com.tracker.field.ui.MainTabs
import com.tracker.field.ui.SignedOutScreen
import com.tracker.field.ui.Tab
import com.tracker.field.ui.LoginScreen
import com.tracker.field.ui.PermissionsScreen
import com.tracker.field.ui.UpdateRequiredScreen
import com.tracker.field.ui.rememberPermissionsOk
import com.tracker.field.ui.theme.TrackerTheme
import com.tracker.field.ui.visit.VisitScreen

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()

        val c = container
        val session = c.session
        // Resume tracking if checked in + on duty ("Tap to resume" after reboot / app update / OS kill).
        // App is visible → allowed. The day having ended at midnight (isCheckedIn false) never restarts it.
        if (session.onDuty && session.token != null && session.consentOk && isCheckedIn(session, c.timeKeeper.now())) {
            TrackingService.start(this)   // no-op without location permission
        }

        setContent {
            TrackerTheme {
                val updateUrl by c.updateApkUrl.collectAsState()
                val mustChange by c.mustChangePassword.collectAsState()
                val loggedIn by session.loggedIn.collectAsState(initial = session.token != null)
                val profile by session.profile.collectAsState(initial = null)
                val consentOk by session.consentOkFlow.collectAsState(initial = session.consentOk)
                val permissionsOk = rememberPermissionsOk()
                val signedOut by c.signedOutReason.collectAsState()
                var openVisit by rememberSaveable { mutableStateOf<String?>(null) }
                var tab by rememberSaveable { mutableStateOf(Tab.HOME) }

                LaunchedEffect(loggedIn) { if (loggedIn) c.refreshAll() }   // login + app open + 401 handling (10.7)

                when {
                    updateUrl != null -> UpdateRequiredScreen(updateUrl!!)   // 426: blocks everything
                    !loggedIn && signedOut != null -> SignedOutScreen(signedOut!!) { c.setSignedOutReason(null) }
                    !loggedIn -> LoginScreen()
                    profile?.mustChangePassword == true || mustChange -> ChangePasswordScreen()
                    !consentOk -> ConsentScreen()                             // 9.14; tracking blocked until agreed
                    !permissionsOk -> PermissionsScreen()
                    openVisit != null -> VisitScreen(openVisit!!, onClose = { openVisit = null })
                    else -> MainTabs(tab, { tab = it }, onOpenVisit = { openVisit = it })   // bottom bar: Home · Visits · + · Attendance · Me
                }
            }
        }
    }

    /** Permission / GPS / battery may have changed in Settings while away → report the phone state (Step 12). */
    override fun onResume() {
        super.onResume()
        if (container.session.token != null) lifecycleScope.launch { Heartbeat.send(this@MainActivity) }
    }
}
