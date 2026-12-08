package com.tracker.field.ui

import android.Manifest
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.LocationManager
import android.os.Build
import android.os.PowerManager
import android.provider.Settings
import androidx.activity.compose.LocalActivity
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.Card
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.core.content.ContextCompat
import androidx.core.net.toUri
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LifecycleEventEffect
import com.tracker.field.container
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.launch

private fun granted(context: Context, permission: String) =
    ContextCompat.checkSelfPermission(context, permission) == PackageManager.PERMISSION_GRANTED

/** One snapshot of everything 9.14 checks. */
private data class PermState(
    val location: Boolean,       // precise ("While using the app" is enough)
    val gpsOn: Boolean,
    val notifications: Boolean,  // 13+
    val activity: Boolean,       // 10+
    val battery: Boolean,        // ignoring battery optimizations
) {
    val required get() = location && gpsOn

    companion object {
        fun read(context: Context) = PermState(
            location = granted(context, Manifest.permission.ACCESS_FINE_LOCATION),
            gpsOn = context.getSystemService(LocationManager::class.java).let {
                if (Build.VERSION.SDK_INT >= 28) it.isLocationEnabled else it.isProviderEnabled(LocationManager.GPS_PROVIDER)
            },
            notifications = Build.VERSION.SDK_INT < 33 || granted(context, Manifest.permission.POST_NOTIFICATIONS),
            activity = Build.VERSION.SDK_INT < 29 || granted(context, Manifest.permission.ACTIVITY_RECOGNITION),
            battery = context.getSystemService(PowerManager::class.java).isIgnoringBatteryOptimizations(context.packageName),
        )
    }
}

/** Re-read on every ON_RESUME: the employee may change permissions in Settings. */
@Composable
private fun rememberPermState(): PermState {
    val context = LocalContext.current
    var tick by remember { mutableIntStateOf(0) }
    LifecycleEventEffect(Lifecycle.Event.ON_RESUME) { tick++ }
    return remember(tick) { PermState.read(context) }
}

/** Home is allowed once required permissions are granted and the optional ones were offered once. */
@Composable
fun rememberPermissionsOk(): Boolean {
    val c = LocalContext.current.container
    val onboarded by c.session.onboarded.collectAsState(initial = false)
    val state = rememberPermState()
    return state.required && onboarded
}

@Composable
fun PermissionsScreen() {
    val context = LocalContext.current
    val activity = LocalActivity.current
    val c = context.container
    val scope = rememberCoroutineScope()
    var tick by remember { mutableIntStateOf(0) }
    LifecycleEventEffect(Lifecycle.Event.ON_RESUME) { tick++ }
    val state = remember(tick) { PermState.read(context) }
    val asked by c.session.askedPermissions.collectAsState(initial = emptySet())

    val foreground = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { tick++ }
    val single = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { tick++ }
    val pkg = "package:${context.packageName}".toUri()
    val appSettings = { context.startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, pkg)) }

    /** Asked before and the system won't show the dialog again → only Settings can grant it. */
    fun blocked(permission: String) = permission in asked &&
        activity?.let { !it.shouldShowRequestPermissionRationale(permission) } == true

    fun request(permission: String, launch: () -> Unit, settings: () -> Unit) {
        if (blocked(permission)) settings() else scope.launch { c.session.markAsked(permission); launch() }
    }

    Page {
        Text("Before you start", style = MaterialTheme.typography.headlineMedium)

        Step(
            "Location (required)", state.location,
            "Allow location and choose Precise. \"While using the app\" is enough.",
            if (blocked(Manifest.permission.ACCESS_FINE_LOCATION)) "Open settings" else "Allow location",
        ) {
            request(Manifest.permission.ACCESS_FINE_LOCATION, {
                foreground.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
            }, appSettings)
        }

        Step("Location services (required)", state.gpsOn, "Turn on location (GPS) for the phone.", "Turn on") {
            context.startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS))
        }

        if (Build.VERSION.SDK_INT >= 33) Step(
            "Notifications", state.notifications,
            "Shows \"Tap to resume tracking\" and \"Duty ended\" reminders.",
            if (blocked(Manifest.permission.POST_NOTIFICATIONS)) "Open settings" else "Allow",
        ) {
            request(Manifest.permission.POST_NOTIFICATIONS, { single.launch(Manifest.permission.POST_NOTIFICATIONS) }) {
                context.startActivity(Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, context.packageName))
            }
        }

        if (Build.VERSION.SDK_INT >= 29) Step(
            "Physical activity", state.activity,
            "Saves battery: GPS slows down while you are not moving.",
            if (blocked(Manifest.permission.ACTIVITY_RECOGNITION)) "Open settings" else "Allow",
        ) {
            request(Manifest.permission.ACTIVITY_RECOGNITION, { single.launch(Manifest.permission.ACTIVITY_RECOGNITION) }, appSettings)
        }

        Step(
            "Run in background", state.battery,
            "Lets tracking continue when the screen is off.", "Allow",
        ) {
            @Suppress("BatteryLife") // sideloaded APK (9.3)
            context.startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, pkg))
        }

        manufacturerHint()?.let { (text, brand) ->
            Card(Modifier.fillMaxWidth()) {
                Column(Modifier.padding(Space.s5), verticalArrangement = Arrangement.spacedBy(Space.s3)) {
                    Text("${Build.MANUFACTURER} phones", style = MaterialTheme.typography.titleMedium)
                    Text(text, style = MaterialTheme.typography.bodyMedium)
                    OutlinedButton({ context.startActivity(Intent(Intent.ACTION_VIEW, "https://dontkillmyapp.com/$brand".toUri())) }) {
                        Text("Step-by-step guide")
                    }
                }
            }
        }

        if (!state.location) Text("Location is needed to start duty.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        PrimaryButton("Continue", enabled = state.required) { scope.launch { c.session.setOnboarded() } }
    }
}

@Composable
private fun Step(title: String, done: Boolean, text: String, action: String, onClick: () -> Unit) {
    Card(Modifier.fillMaxWidth()) {
        Column(Modifier.padding(Space.s5), verticalArrangement = Arrangement.spacedBy(Space.s3)) {
            Text(title, style = MaterialTheme.typography.titleMedium)
            Text(text, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            if (done) Text("✓ Done", style = MaterialTheme.typography.labelLarge, color = TrackerTheme.colors.success)
            else OutlinedButton(onClick) { Text(action) }
        }
    }
}

/** OEM battery killers (9.14 #6): text + dontkillmyapp.com slug, null for other brands. */
private fun manufacturerHint(): Pair<String, String>? = when (Build.MANUFACTURER.lowercase()) {
    "samsung" -> "Settings → Battery → Background usage limits → Never sleeping apps → add Tracker." to "samsung"
    "xiaomi", "redmi", "poco" -> "Settings → Apps → Tracker → Autostart: on, Battery saver: No restrictions." to "xiaomi"
    "oppo" -> "Settings → Battery → Tracker → Allow background activity and Auto launch." to "oppo"
    "realme" -> "Settings → Battery → Tracker → Allow background activity and Auto launch." to "realme"
    "vivo" -> "Settings → Battery → Background power consumption → Tracker: allow; enable Autostart." to "vivo"
    "oneplus" -> "Settings → Battery → Battery optimization → Tracker → Don't optimize." to "oneplus"
    else -> null
}
