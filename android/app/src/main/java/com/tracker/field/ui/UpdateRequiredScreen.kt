package com.tracker.field.ui

import android.content.Intent
import androidx.activity.compose.BackHandler
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.platform.LocalContext
import androidx.core.net.toUri

/** 426 / min_app_version (9.15): blocks everything, no back. */
@Composable
fun UpdateRequiredScreen(apkUrl: String) {
    val context = LocalContext.current
    BackHandler {} // no way around it
    Page {
        Text("Update required", style = MaterialTheme.typography.headlineMedium)
        Text("A new version of Tracker is required.", style = MaterialTheme.typography.bodyLarge)
        if (apkUrl.isBlank()) {
            Text("Ask your admin for the new app.", style = MaterialTheme.typography.bodyLarge)
        } else {
            Text(
                "Your saved data stays on the phone and uploads from the new version.",
                style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            PrimaryButton("Download update") {
                context.startActivity(Intent(Intent.ACTION_VIEW, apkUrl.toUri()))
            }
        }
    }
}
