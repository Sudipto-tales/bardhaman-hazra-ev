package com.tracker.field.ui

import android.content.Intent
import androidx.activity.compose.BackHandler
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.MaterialTheme
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.tracker.field.BuildConfig
import com.tracker.field.R
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.TrackerTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.platform.LocalContext
import androidx.core.net.toUri

/** 426 / min_app_version (9.15): blocks everything, no back. */
@Composable
fun UpdateRequiredScreen(apkUrl: String) {
    val context = LocalContext.current
    BackHandler {} // no way around it
    Page(bottom = {
        if (apkUrl.isNotBlank()) PrimaryButton("Download update", icon = R.drawable.ic_download) {
            context.startActivity(Intent(Intent.ACTION_VIEW, apkUrl.toUri()))
        }
        Text(
            "Version ${BuildConfig.VERSION_NAME}" + if (apkUrl.isBlank()) " · ask your admin for the new app" else " · ask your admin if the download fails",
            style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary, textAlign = TextAlign.Center,
        )
    }) {
        Spacer(Modifier.height(48.dp))
        GradientCard(TrackerTheme.colors.sage, padding = 30.dp, horizontalAlignment = Alignment.CenterHorizontally) {
            IconCircle(R.drawable.ic_system_update, MaterialTheme.colorScheme.secondary, MaterialTheme.colorScheme.onSecondary, size = 64.dp, iconSize = 30.dp)
            Text("Update required", Modifier.padding(top = Space.s3), style = MaterialTheme.typography.headlineMedium)
            Text("A new version of Tracker is required.", color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center)
        }
        AppCard(border = true, padding = 14.dp) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                Ms(R.drawable.ic_verified_user, tint = TrackerTheme.colors.moving.marker)
                Text(
                    "Your saved data stays on the phone and uploads from the new version.",
                    style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            }
        }
    }
}
