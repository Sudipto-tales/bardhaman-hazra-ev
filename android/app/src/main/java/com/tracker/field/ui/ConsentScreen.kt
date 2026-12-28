package com.tracker.field.ui

import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import com.tracker.field.ui.theme.Orange
import android.content.Intent
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import com.tracker.field.R
import com.tracker.field.ui.theme.Space
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.text.SpanStyle
import androidx.core.net.toUri
import com.tracker.field.BuildConfig
import com.tracker.field.container
import com.tracker.field.data.ConsentRequest
import kotlinx.coroutines.launch
import java.io.IOException

/** Prominent disclosure (9.14): before any permission request; tracking blocked until agreed. */
@Composable
fun ConsentScreen() {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val profile by c.session.profile.collectAsState(initial = null)
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    val hours = profile?.let { "${it.dutyStart.take(5)}–${it.dutyEnd.take(5)}" } ?: "your duty hours"

    fun agree() = scope.launch {
        loading = true
        error = try {
            // privacy_version unknown (no /me since login) → fetch it first
            val version = c.session.privacyVersion()
                ?: c.api.me().body()?.employee?.also { c.applyProfile(it) }?.privacyVersion
            val res = version?.let { c.api.consent(ConsentRequest(it)) }
            if (res?.isSuccessful == true) { c.session.saveConsent(agreed = version, current = version); null }
            else "Could not save. Try again."
        } catch (e: IOException) { "No internet connection. Try again." }
        loading = false
    }

    val scroll = rememberScrollState()
    val readToEnd = !scroll.canScrollForward   // must scroll to the end before agreeing (design 05)
    Page(scroll = scroll, bottom = {
        ErrorText(error)
        InkButton(if (readToEnd) "I agree" else "Scroll to read all", loading = loading, enabled = readToEnd) { agree() }
        GhostButton("Sign out") { scope.launch { error = signOut(context) } }
    }) {
        Spacer(Modifier.height(12.dp))
        BigTitle("Before\nyou start")
        DarkCard(glow = true) {
            SectionTag("Location tracking", Orange)
            Text("Only while you are on duty", style = MaterialTheme.typography.titleLarge)
            Column {
                val line = Color.White.copy(alpha = .12f)
                KvRow("When", "Duty hours · $hours", onDark = true)
                HorizontalDivider(color = line)
                KvRow("What", "GPS, speed, battery", onDark = true)
                HorizontalDivider(color = line)
                KvRow("Why", "Route, distance, visits", onDark = true)
                HorizontalDivider(color = line)
                KvRow("Who sees it", "Your managers", onDark = true)
            }
        }
        AppCard(border = true) {
            Text(
                buildAnnotatedString {
                    append("Tracker collects your ")
                    withStyle(SpanStyle(fontWeight = FontWeight.SemiBold)) { append("precise location, also while the app is closed or not in use") }
                    append(", ")
                    withStyle(SpanStyle(fontWeight = FontWeight.SemiBold)) { append("only while you are on duty") }
                    append(" (between check-in and check-out, at the latest 12 midnight). It is used to record your travel " +
                        "route, distance, stops and customer visits for your employer, and is shared with your company's managers.")
                },
                style = MaterialTheme.typography.bodyLarge,
            )
            Text(
                "Location is not collected when you are off duty. A notification is shown while tracking is active. " +
                    "Location is not collected during breaks, except one point when a break starts and ends.",
                style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Text(
                "The app also shares whether location is on, battery level and app status with your employer while you " +
                    "are on duty, so problems with tracking can be fixed.",
                style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Text(
                "Read the full privacy policy", Modifier.clickable {
                    context.startActivity(Intent(Intent.ACTION_VIEW, (BuildConfig.WEB_URL + "privacy").toUri()))
                }.padding(vertical = Space.s2),
                color = MaterialTheme.colorScheme.onPrimaryContainer, style = MaterialTheme.typography.labelLarge,
            )
        }
    }
}
