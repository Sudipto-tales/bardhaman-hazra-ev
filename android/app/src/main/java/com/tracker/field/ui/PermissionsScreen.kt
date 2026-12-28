package com.tracker.field.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.SpanStyle
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.unit.sp
import com.tracker.field.ui.theme.InkCard
import com.tracker.field.ui.theme.OnInk2
import com.tracker.field.ui.theme.Orange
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
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.Row
import androidx.compose.material3.MaterialTheme
import androidx.compose.ui.Alignment
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.tracker.field.R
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
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.launch

private fun granted(context: Context, permission: String) =
    ContextCompat.checkSelfPermission(context, permission) == PackageManager.PERMISSION_GRANTED

/** One snapshot of everything 9.14 checks. */
internal data class PermState(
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
internal fun rememberPermState(): PermState {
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

    // Steps shown on this phone, in order; the first one not done yet is outlined (design "Permissions")
    val steps = buildList {
        add(state.location); add(state.gpsOn)
        if (Build.VERSION.SDK_INT >= 33) add(state.notifications)
        if (Build.VERSION.SDK_INT >= 29) add(state.activity)
        add(state.battery)
    }
    val doneCount = steps.count { it }
    val next = steps.indexOfFirst { !it }
    var index = 0
    @Composable
    fun step(title: String, done: Boolean, icon: Int, text: String, action: String, required: Boolean = false, onClick: () -> Unit) {
        Step(title, done, icon, text, action, required, highlight = index++ == next, onClick)
    }

    Page(bottom = {
        if (!state.required) Text(
            "Location is needed to start duty.", style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary,
        )
        PrimaryButton("Continue", enabled = state.required) { scope.launch { c.session.setOnboarded() } }
    }) {
        Row(Modifier.padding(top = 12.dp), verticalAlignment = Alignment.CenterVertically) {
            BigTitle("Allow\naccess", Modifier.weight(1f))
            Text(
                buildAnnotatedString {
                    append("$doneCount")
                    withStyle(SpanStyle(color = TrackerTheme.colors.textTertiary, fontSize = 16.sp)) { append("/${steps.size}") }
                },
                color = Orange, style = MaterialTheme.typography.headlineMedium,
            )
        }

        step(
            "Location", state.location, R.drawable.ic_my_location,
            "Allow location and choose Precise. \"While using the app\" is enough.",
            if (blocked(Manifest.permission.ACCESS_FINE_LOCATION)) "Open settings" else "Allow location", required = true,
        ) {
            request(Manifest.permission.ACCESS_FINE_LOCATION, {
                foreground.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
            }, appSettings)
        }

        step("Location services", state.gpsOn, R.drawable.ic_location_on, "Turn on location (GPS) for the phone.", "Turn on", required = true) {
            context.startActivity(Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS))
        }

        if (Build.VERSION.SDK_INT >= 33) step(
            "Notifications", state.notifications, R.drawable.ic_notifications,
            "Shows \"Tap to resume tracking\" and \"Duty ended\" reminders.",
            if (blocked(Manifest.permission.POST_NOTIFICATIONS)) "Open settings" else "Allow",
        ) {
            request(Manifest.permission.POST_NOTIFICATIONS, { single.launch(Manifest.permission.POST_NOTIFICATIONS) }) {
                context.startActivity(Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, context.packageName))
            }
        }

        if (Build.VERSION.SDK_INT >= 29) step(
            "Physical activity", state.activity, R.drawable.ic_directions_walk,
            "Saves battery: GPS slows down while you are not moving.",
            if (blocked(Manifest.permission.ACTIVITY_RECOGNITION)) "Open settings" else "Allow",
        ) {
            request(Manifest.permission.ACTIVITY_RECOGNITION, { single.launch(Manifest.permission.ACTIVITY_RECOGNITION) }, appSettings)
        }

        step("Run in background", state.battery, R.drawable.ic_battery_saver, "Lets tracking continue when the screen is off.", "Allow") {
            @Suppress("BatteryLife") // sideloaded APK (9.3)
            context.startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, pkg))
        }

        manufacturerHint()?.let { (text, brand) ->
            GradientCard(TrackerTheme.colors.sage) {
                Text("${Build.MANUFACTURER.replaceFirstChar { it.uppercase() }} phones", style = MaterialTheme.typography.titleMedium)
                Text(text, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                SmallButton("Step-by-step guide", ink = true) {
                    context.startActivity(Intent(Intent.ACTION_VIEW, "https://dontkillmyapp.com/$brand".toUri()))
                }
            }
        }
    }
}

/** One permission (.rw row); the next one to do is the dark card with the orange action (design "Permissions"). */
@Composable
private fun Step(
    title: String, done: Boolean, icon: Int, text: String, action: String,
    required: Boolean, highlight: Boolean, onClick: () -> Unit,
) {
    val cs = MaterialTheme.colorScheme
    if (highlight) DarkCard {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            IconCircle(icon, Color.White.copy(alpha = .1f), Color.White, size = 44.dp)
            Column(Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text(title, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
                    if (required) Badge("Required", TrackerTheme.colors.alert, onDark = true)
                }
                Text(text, color = OnInk2, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp))
            }
        }
        Button(
            onClick, Modifier.padding(top = 4.dp).fillMaxWidth().height(42.dp), shape = CircleShape,
            colors = ButtonDefaults.buttonColors(containerColor = Orange, contentColor = InkCard),
        ) { Text(action, style = MaterialTheme.typography.labelLarge.copy(fontSize = 13.5.sp)) }
    } else AppCard(padding = 0.dp) {
        Row(
            Modifier.fillMaxWidth().heightIn(min = 58.dp).padding(horizontal = 16.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Box(Modifier.size(38.dp).background(TrackerTheme.colors.soft, RoundedCornerShape(12.dp)), contentAlignment = Alignment.Center) {
                Ms(icon, size = 20.dp)
            }
            Column(Modifier.weight(1f)) {
                Text(title, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
                Text(if (done) (if (required) "Required" else "Allowed") else text, style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary)
            }
            if (done) Badge("Done", TrackerTheme.colors.moving, R.drawable.ic_check_circle)
            else SmallButton(action, ink = false, onClick = onClick)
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
