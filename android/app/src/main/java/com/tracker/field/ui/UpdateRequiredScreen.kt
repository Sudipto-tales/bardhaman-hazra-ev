package com.tracker.field.ui

import androidx.compose.foundation.layout.Column
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp
import com.tracker.field.ui.theme.InkCard
import com.tracker.field.ui.theme.OnInk2
import com.tracker.field.ui.theme.Orange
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
        if (apkUrl.isNotBlank()) PrimaryButton("Download update", icon = R.drawable.ic_download, sub = "Opens the installer") {
            context.startActivity(Intent(Intent.ACTION_VIEW, apkUrl.toUri()))
        }
        Text(
            "Version ${BuildConfig.VERSION_NAME}" + if (apkUrl.isBlank()) " · ask your admin for the new app" else " · ask your admin if the download fails",
            style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary, textAlign = TextAlign.Center,
        )
    }) {
        Spacer(Modifier.height(40.dp))
        BigTitle("Update\nneeded")
        Text("This version of Hazra Tracker is too old. Install the new one to keep working.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        DarkCard(glow = true) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                IconCircle(R.drawable.ic_system_update, Orange, InkCard, size = 44.dp)
                Column {
                    Text("New version", style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
                    Text("You have ${BuildConfig.VERSION_NAME}", color = OnInk2, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp))
                }
            }
            Text(
                "Your saved visits and locations stay on the phone and upload from the new version.",
                Modifier.padding(top = 4.dp), color = OnInk2, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp),
            )
        }
    }
}
