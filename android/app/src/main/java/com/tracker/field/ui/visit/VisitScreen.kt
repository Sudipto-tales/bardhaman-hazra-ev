package com.tracker.field.ui.visit

import com.tracker.field.ui.theme.Orange
import com.tracker.field.ui.theme.Flame
import com.tracker.field.ui.PrimaryButton
import com.tracker.field.ui.Banner
import com.tracker.field.R
import androidx.compose.ui.unit.sp
import androidx.compose.ui.unit.em
import androidx.compose.ui.draw.clip
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.background
import com.tracker.field.ui.SoftButton
import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.location.Geocoder
import androidx.activity.compose.BackHandler
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.selection.selectable
import androidx.compose.foundation.selection.selectableGroup
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Star
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.RadioButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.selected
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.tracker.field.container
import com.tracker.field.data.AppJson
import com.tracker.field.data.VisitOptions
import com.tracker.field.data.orNull
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.TrackerTheme
import com.tracker.field.visit.Photos
import com.tracker.field.visit.Status
import com.tracker.field.visit.VisitDraft
import com.tracker.field.visit.addPhoto
import com.tracker.field.visit.capture
import com.tracker.field.visit.draft
import com.tracker.field.visit.errors
import com.tracker.field.visit.firstInvalidStep
import com.tracker.field.visit.submitVisit
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.text.NumberFormat
import java.util.Locale

private val rupee = NumberFormat.getCurrencyInstance(Locale("en", "IN"))
internal fun money(v: Double): String = rupee.format(v)
internal fun String.amountOrZero() = trim().toDoubleOrNull() ?: 0.0

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun VisitScreen(uuid: String, onClose: () -> Unit) {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()
    val snackbar = remember { SnackbarHostState() }
    val profile by c.session.profile.collectAsState(initial = null)
    val options = profile?.visitOptions ?: VisitOptions()

    var draft by remember { mutableStateOf<VisitDraft?>(null) }
    var serverError by remember { mutableStateOf<String?>(null) }
    var errors by remember { mutableStateOf(emptyMap<String, String>()) }
    var busy by remember { mutableStateOf(false) }
    var storefrontShot by rememberSaveable { mutableStateOf(false) }
    val update: ((VisitDraft) -> VisitDraft) -> Unit = { f -> draft = draft?.let(f) }

    // Launchers must be registered on every composition → keep them above the early `return`.
    val takePicture = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { ok ->
        if (ok) scope.launch {
            // After process death this result can arrive before `draft` is loaded → read it from Room by uuid
            val d = draft ?: c.db.visits().get(uuid)?.let { orNull { it.draft() } } ?: return@launch
            val p = addPhoto(context, d, Photos.cameraUri(context), camera = true, storefront = storefrontShot)
            if (p == null) { snackbar.showSnackbar("Could not read the photo. Try again."); return@launch }
            if (draft != null) update { it.copy(photos = it.photos + p) }
            else c.db.visits().saveDraft(uuid, AppJson.encodeToString(VisitDraft.serializer(), d.copy(photos = d.photos + p)), d.storeName)
        }
    }
    val pickImage = rememberLauncherForActivityResult(ActivityResultContracts.PickVisualMedia()) { uri ->
        val d = draft ?: return@rememberLauncherForActivityResult
        if (uri != null) scope.launch {
            addPhoto(context, d, uri, camera = false)?.let { p -> update { it.copy(photos = it.photos + p) } }
        }
    }

    LaunchedEffect(uuid) {
        val row = c.db.visits().get(uuid)
        if (row == null || row.status !in setOf(Status.DRAFT, Status.NEEDS_FIX)) return@LaunchedEffect onClose()
        draft = orNull { row.draft() } ?: return@LaunchedEffect onClose()   // unreadable: Home offers Discard
        serverError = row.error
        if (draft?.start == null) capture(context, 20_000).fix?.let { fix -> update { it.copy(start = fix) } }
    }

    // Auto-save: each change restarts the effect → written 300 ms after the last edit
    LaunchedEffect(draft) {
        val d = draft ?: return@LaunchedEffect
        delay(300)
        c.db.visits().saveDraft(uuid, AppJson.encodeToString(VisitDraft.serializer(), d), d.storeName)
    }

    val d = draft ?: return  // loading (a few ms)

    BackHandler { if (d.step > 0) update { it.copy(step = it.step - 1) } else onClose() }

    fun next() {
        errors = d.errors(d.step, options.maxPhotos)
        if (errors.isEmpty()) update { it.copy(step = it.step + 1) }
    }

    fun submit() = scope.launch {
        d.firstInvalidStep(options.maxPhotos)?.let { bad ->
            errors = d.errors(bad, options.maxPhotos)
            update { it.copy(step = bad) }
            return@launch
        }
        busy = true
        val saved = submitVisit(context, d)
        busy = false
        if (saved == null) snackbar.showSnackbar("No location. Turn on location (GPS) and try again.")
        else onClose()   // store-review QR after submit: deferred to Step 16
    }

    val camera = { storefrontShot = false; takePicture.launch(Photos.cameraUri(context)) }
    val gallery = { pickImage.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            // .bar: round close (keeps the draft) + store name; .steps: 3 bars, done = ink, current = orange
            Column(Modifier.fillMaxWidth().statusBarsPadding().padding(start = 18.dp, end = 18.dp, top = 6.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Row(Modifier.heightIn(min = 48.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                    Box(
                        Modifier.size(44.dp).clip(CircleShape).background(TrackerTheme.colors.soft)
                            .clickable(onClickLabel = "Close, keep as draft", onClick = onClose),
                        contentAlignment = Alignment.Center,
                    ) { Icon(Icons.Filled.Close, "Close, keep as draft", Modifier.size(22.dp)) }
                    Text(
                        d.storeName.ifBlank { if (d.newStore != null) "New store" else "New visit" },
                        Modifier.weight(1f), style = MaterialTheme.typography.titleLarge, maxLines = 1,
                    )
                }
                StepBars(d.step)
            }
        },
        bottomBar = {
            Row(
                Modifier.fillMaxWidth().navigationBarsPadding().imePadding().padding(horizontal = 18.dp, vertical = 12.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp), verticalAlignment = Alignment.CenterVertically,
            ) {
                if (d.step > 0) SoftButton(onClick = { update { it.copy(step = it.step - 1) } }, Modifier.heightIn(min = 68.dp)) { Text("Back", style = MaterialTheme.typography.labelLarge) }
                val nextLabel = listOf("Next: deal", "Next: proof", "Next: review").getOrNull(d.step)
                if (nextLabel != null) PrimaryButton(nextLabel, modifier = Modifier.weight(1f), sub = d.storeName.ifBlank { null }.takeIf { d.step == 0 }) { next() }
                else PrimaryButton(
                    if (serverError != null) "Send again" else "Submit report", busy, modifier = Modifier.weight(1f),
                    sub = if (busy) "Getting location…" else "Saved on the phone first", icon = R.drawable.ic_cloud_upload,
                ) { submit() }
            }
        },
        snackbarHost = { SnackbarHost(snackbar) },
    ) { pad ->
        Column(Modifier.padding(pad).verticalScroll(rememberScrollState()).padding(horizontal = 18.dp, vertical = 14.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
            serverError?.let { NeedsFixBanner(it) }
            when (d.step) {
                0 -> StoreStep(d, errors, options, update,
                    onStorefrontPhoto = { storefrontShot = true; takePicture.launch(Photos.cameraUri(context)) })
                1 -> DealStep(d, errors, options, update)
                2 -> ProofStep(d, errors, options, update, onCamera = camera, onGallery = gallery,
                    onRemove = { photo -> scope.launch { withContext(Dispatchers.IO) { File(Photos.dir(context, d.uuid), photo.file).delete() } }
                        update { it.copy(photos = it.photos - photo) } })
                else -> ReviewStep(d, options, onEdit = { step -> update { it.copy(step = step) } })
            }
        }
    }
}

/** Step progress (.steps): 1. Store · 2. Deal · 3. Proof; review = all done. */
@Composable
private fun StepBars(step: Int) {
    val cs = MaterialTheme.colorScheme
    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        listOf("1. Store", "2. Deal", "3. Proof").forEachIndexed { i, label ->
            val color = when { i < step -> cs.secondary; i == step -> Orange; else -> cs.surfaceContainerHigh }
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Box(Modifier.fillMaxWidth().height(5.dp).background(color, CircleShape))
                Text(
                    label, style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold, fontSize = 11.5.sp, letterSpacing = 0.sp),
                    color = if (i <= step) cs.onSurface else TrackerTheme.colors.textTertiary,
                )
            }
        }
    }
}

@Composable
private fun NeedsFixBanner(message: String) {
    val colors = TrackerTheme.colors
    Banner(R.drawable.ic_error, "Needs a fix", message, colors.alert.text, colors.alert.container)
}

// ── small shared pieces

@Composable
internal fun SectionLabel(text: String) =
    Text(text.uppercase(), style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold, letterSpacing = .06.em), color = TrackerTheme.colors.textTertiary)

@Composable
internal fun FieldError(error: String?) {
    if (error != null) Text(error, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
internal fun FormField(
    label: String, value: String, onValueChange: (String) -> Unit,
    modifier: Modifier = Modifier, error: String? = null, placeholder: String? = null,
    singleLine: Boolean = true, prefix: String? = null,
    keyboardOptions: KeyboardOptions = KeyboardOptions.Default,
) {
    val cs = MaterialTheme.colorScheme
    Column(modifier, verticalArrangement = Arrangement.spacedBy(6.dp)) {
        Text(label, style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold, fontSize = 12.5.sp, letterSpacing = 0.sp), color = cs.onSurfaceVariant)
        OutlinedTextField(
            value, onValueChange, Modifier.fillMaxWidth(),
            singleLine = singleLine, isError = error != null, shape = RoundedCornerShape(Radius.md),
            placeholder = placeholder?.let { { Text(it, color = TrackerTheme.colors.textTertiary) } },
            prefix = prefix?.let { { Text(it) } },
            keyboardOptions = keyboardOptions,
            supportingText = error?.let { { Text(it, color = cs.error) } },
            colors = OutlinedTextFieldDefaults.colors(
                focusedContainerColor = cs.surface, unfocusedContainerColor = TrackerTheme.colors.soft, errorContainerColor = cs.surface,
                unfocusedBorderColor = Color.Transparent, focusedBorderColor = Orange, errorBorderColor = Flame, cursorColor = Orange,
            ),
        )
    }
}

/** Radio row inside a selectable card (outcome, contact, nearby store). */
@Composable
internal fun ChoiceRow(selected: Boolean, title: String, subtitle: String? = null, onClick: () -> Unit) {
    val cs = MaterialTheme.colorScheme
    Row(
        Modifier.fillMaxWidth()
            .selectable(selected, onClick = onClick)
            .padding(vertical = 4.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        RadioButton(selected, onClick = null)
        Column(Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.bodyLarge)
            subtitle?.let { Text(it, style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant) }
        }
    }
}

@Composable
internal fun StarRating(value: Int, onChange: (Int) -> Unit) {
    Row(Modifier.selectableGroup()) {
        for (i in 1..5) {
            IconButton(
                onClick = { onChange(i) },
                modifier = Modifier.semantics {
                    contentDescription = "$i star" + if (i > 1) "s" else ""
                    selected = i == value
                },
            ) {
                Icon(
                    Icons.Filled.Star, contentDescription = null, modifier = Modifier.size(36.dp),
                    tint = if (i <= value) Orange else MaterialTheme.colorScheme.surfaceContainerHigh,
                )
            }
        }
    }
}

/** Android Geocoder needs internet; returns null offline. */
internal suspend fun reverseGeocode(context: Context, lat: Double, lng: Double): android.location.Address? =
    withContext(Dispatchers.IO) {
        if (!Geocoder.isPresent()) return@withContext null
        orNull { @Suppress("DEPRECATION") Geocoder(context).getFromLocation(lat, lng, 1)?.firstOrNull() }
    }

/** 8.9a #5: download on first open, then from cache. Returns an error message or null. */
internal suspend fun openBrochure(context: Context, url: String): String? {
    val file = File(context.cacheDir, "brochures/${url.hashCode().toUInt()}.pdf")
    if (!file.exists()) {
        val ok = withContext(Dispatchers.IO) {
            orNull {
                file.parentFile!!.mkdirs()
                val part = File(file.path + ".part")
                java.net.URL(url).openConnection().apply { connectTimeout = 15_000; readTimeout = 30_000 }
                    .getInputStream().use { input -> part.outputStream().use { input.copyTo(it) } }
                part.renameTo(file)
            }
        }
        if (ok != true) return "Brochure not available offline."
    }
    val uri = androidx.core.content.FileProvider.getUriForFile(context, "${context.packageName}.files", file)
    return try {
        context.startActivity(Intent(Intent.ACTION_VIEW).setDataAndType(uri, "application/pdf")
            .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION))
        null
    } catch (e: ActivityNotFoundException) {
        "No PDF viewer installed."
    }
}
