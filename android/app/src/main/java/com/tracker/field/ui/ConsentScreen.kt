package com.tracker.field.ui

import android.content.Intent
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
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

    Page {
        Text("Location tracking during duty hours", style = MaterialTheme.typography.headlineSmall)
        Text(
            buildAnnotatedString {
                append("Tracker collects your ")
                withStyle(SpanStyle(fontWeight = FontWeight.SemiBold)) { append("precise location, also while the app is closed or not in use") }
                append(", ")
                withStyle(SpanStyle(fontWeight = FontWeight.SemiBold)) { append("only while you are on duty") }
                append(" (between Start duty and End duty, or your duty hours $hours). It is used to record your travel " +
                    "route, distance, stops and customer visits for your employer, and is shared with your company's managers.")
            },
            style = MaterialTheme.typography.bodyLarge,
        )
        Text(
            "Location is not collected when you are off duty. A notification is shown while tracking is active.",
            style = MaterialTheme.typography.bodyLarge,
        )
        TextButton({ context.startActivity(Intent(Intent.ACTION_VIEW, (BuildConfig.WEB_URL + "privacy").toUri())) }) {
            Text("Privacy policy")
        }
        ErrorText(error)
        PrimaryButton("I agree", loading) { agree() }
        OutlinedButton({ error = "Tracking stays off until you agree." }, Modifier.fillMaxWidth()) { Text("Not now") }
    }
}
