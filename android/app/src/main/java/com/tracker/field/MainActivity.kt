package com.tracker.field

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.lifecycle.lifecycleScope
import com.tracker.field.tracking.TrackingService
import com.tracker.field.ui.ChangePasswordScreen
import com.tracker.field.ui.ConsentScreen
import com.tracker.field.ui.HomeScreen
import com.tracker.field.ui.LoginScreen
import com.tracker.field.ui.PermissionsScreen
import com.tracker.field.ui.UpdateRequiredScreen
import com.tracker.field.ui.rememberPermissionsOk
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.launch

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()

        val c = container
        val session = c.session
        // Resume tracking if on duty ("Tap to resume" after reboot / app update / OS kill). App is visible → allowed.
        if (session.onDuty && session.token != null && session.consentOk) {
            TrackingService.start(this)   // no-op without location permission
        }
        lifecycleScope.launch { c.refreshProfile() }

        setContent {
            TrackerTheme {
                val updateUrl by c.updateApkUrl.collectAsState()
                val mustChange by c.mustChangePassword.collectAsState()
                val loggedIn by session.loggedIn.collectAsState(initial = session.token != null)
                val profile by session.profile.collectAsState(initial = null)
                val consentOk by session.consentOkFlow.collectAsState(initial = session.consentOk)
                val permissionsOk = rememberPermissionsOk()

                when {
                    updateUrl != null -> UpdateRequiredScreen(updateUrl!!)   // 426: blocks everything
                    !loggedIn -> LoginScreen()
                    profile?.mustChangePassword == true || mustChange -> ChangePasswordScreen()
                    !consentOk -> ConsentScreen()                             // 9.14; tracking blocked until agreed
                    !permissionsOk -> PermissionsScreen()
                    else -> HomeScreen()
                }
            }
        }
    }
}
