package com.tracker.field.ui.visit

import android.app.DatePickerDialog
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material3.AssistChip
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import com.tracker.field.container
import com.tracker.field.data.ContactDto
import com.tracker.field.data.VisitOptions
import com.tracker.field.data.contacts
import com.tracker.field.ui.AppCard
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.TrackerTheme
import com.tracker.field.visit.ContactInput
import com.tracker.field.visit.Line
import com.tracker.field.visit.NewStore
import com.tracker.field.visit.Photo
import com.tracker.field.visit.Photos
import com.tracker.field.visit.VisitDraft
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import java.io.File
import java.time.LocalDate

private typealias Update = (((VisitDraft) -> VisitDraft) -> Unit)

// ─────────────────────────────── Step 1 — Store ───────────────────────────────

@Composable
internal fun StoreStep(d: VisitDraft, errors: Map<String, String>, options: VisitOptions, update: Update, onStorefrontPhoto: () -> Unit) {
    val context = LocalContext.current
    val c = context.container
    val cs = MaterialTheme.colorScheme

    when {
        d.newStore != null -> NewStoreForm(d, errors, options, update, onStorefrontPhoto)
        d.storeId != null -> {
            AppCard {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text(d.storeName, style = MaterialTheme.typography.titleMedium)
                        Text("Selected store", style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant)
                    }
                    TextButton(onClick = { update { it.copy(storeId = null, storeName = "", contactId = null, contact = ContactInput()) } }) { Text("Change") }
                }
            }
        }
        else -> StorePicker(d, errors, update)
    }

    FormField(
        "Remarks about store", d.storeRemarks, { v -> update { it.copy(storeRemarks = v) } },
        error = errors["storeRemarks"], placeholder = "Optional", singleLine = false,
    )
}

@Composable
private fun StorePicker(d: VisitDraft, errors: Map<String, String>, update: Update) {
    val context = LocalContext.current
    val c = context.container
    var query by remember { mutableStateOf("") }
    var results by remember { mutableStateOf<List<Pair<com.tracker.field.data.StoreEntity, Double?>>>(emptyList()) }

    // Search (2+ chars, 200 ms debounce) else Nearby from the start fix.
    LaunchedEffect(query, d.start) {
        if (query.trim().length >= 2) {
            delay(200)
            results = c.db.stores().search(query.trim()).map { it to null }
        } else {
            val s = d.start
            results = if (s != null) c.catalog.nearby(s.lat, s.lng) else emptyList()
        }
    }

    FormField("Search name or phone", query, { query = it }, placeholder = "Store name or phone")
    FieldError(errors["store"])

    SectionLabel(if (query.trim().length >= 2) "RESULTS" else "NEARBY")
    if (query.isBlank() && d.start == null) Text("Finding your location…", style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary)

    AppCard(border = true, padding = 8.dp) {
        results.take(12).forEach { (store, dist) ->
            ChoiceRow(
                selected = false,
                title = store.name,
                subtitle = listOfNotNull(dist?.let { "${it.toInt()} m" }, store.address, store.phone).joinToString(" · ").ifBlank { null },
            ) {
                update {
                    if (store.id < 0) it.copy(
                        storeId = store.id, storeName = store.name, contactId = null,
                        newStore = NewStore(store.name, store.phone, store.email.orEmpty(), store.address.orEmpty(),
                            store.city.orEmpty(), store.area.orEmpty(), store.pincode.orEmpty(), store.storeType),
                    ) else it.copy(storeId = store.id, storeName = store.name, contactId = null, newStore = null)
                }
            }
        }
        if (results.isEmpty()) Text(
            if (query.isBlank()) "No stores nearby. Search by name or add a new store." else "No match. Add a new store.",
            Modifier.padding(8.dp), style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary,
        )
    }
    OutlinedButton({ update { it.copy(newStore = NewStore(), storeId = null, storeName = "") } }, Modifier.fillMaxWidth()) {
        Icon(Icons.Filled.Add, null, Modifier.size(18.dp)); Spacer(Modifier.width(6.dp)); Text("New store")
    }
}

@Composable
private fun NewStoreForm(d: VisitDraft, errors: Map<String, String>, options: VisitOptions, update: Update, onStorefrontPhoto: () -> Unit) {
    val context = LocalContext.current
    val c = context.container
    val s = d.newStore!!
    fun set(f: (NewStore) -> NewStore) = update { it.copy(newStore = it.newStore?.let(f)) }

    // Address prefill once, offline leaves it empty (8.9a #4)
    LaunchedEffect(d.start) {
        val fix = d.start
        if (fix != null && s.address.isBlank() && s.city.isBlank()) {
            reverseGeocode(context, fix.lat, fix.lng)?.let { a ->
                set { it.copy(
                    address = a.getAddressLine(0) ?: it.address,
                    city = (a.locality ?: a.subAdminArea).orEmpty().ifBlank { it.city },
                    area = a.subLocality.orEmpty().ifBlank { it.area },
                    pincode = a.postalCode.orEmpty().ifBlank { it.pincode },
                ) }
            }
        }
    }

    // Phone duplicate check
    var dup by remember { mutableStateOf<com.tracker.field.data.StoreEntity?>(null) }
    LaunchedEffect(s.phone) {
        dup = if (s.phone.trim().length >= 10) c.db.stores().byPhone(s.phone.trim()) else null
    }

    Row(verticalAlignment = Alignment.CenterVertically) {
        Text("New store", Modifier.weight(1f), style = MaterialTheme.typography.titleMedium)
        TextButton({ update { it.copy(newStore = null) } }) { Text("Back to search") }
    }

    dup?.let { store ->
        AppCard(highlight = true) {
            Text("This number belongs to ${store.name}" + (store.area?.let { " ($it)" } ?: "") + ". Use this store?",
                style = MaterialTheme.typography.bodyMedium)
            Button({ update { it.copy(newStore = null, storeId = store.id, storeName = store.name) } }) { Text("Use store") }
        }
    }

    FormField("Store name", s.name, { v -> set { it.copy(name = v) } }, error = errors["store.name"])
    FormField("Phone", s.phone, { v -> set { it.copy(phone = v) } }, error = errors["store.phone"], keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone))
    FormField("Owner name", s.ownerName, { v -> set { it.copy(ownerName = v) } }, placeholder = "Optional")
    FormField("Email", s.email, { v -> set { it.copy(email = v) } }, error = errors["store.email"], placeholder = "Optional", keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email))
    FormField("GST number", s.gstNumber, { v -> set { it.copy(gstNumber = v) } }, error = errors["store.gstNumber"], placeholder = "Optional")
    FormField("Address", s.address, { v -> set { it.copy(address = v) } }, placeholder = "Optional", singleLine = false)
    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        FormField("City", s.city, { v -> set { it.copy(city = v) } }, Modifier.weight(1f), placeholder = "Optional")
        FormField("Area", s.area, { v -> set { it.copy(area = v) } }, Modifier.weight(1f), placeholder = "Optional")
    }
    FormField("Pincode", s.pincode, { v -> set { it.copy(pincode = v) } }, placeholder = "Optional", keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number))

    ChipDropdown("Store type", options.storeTypes, s.storeType) { set { st -> st.copy(storeType = it) } }

    val hasStorefront = d.photos.any { it.storefront }
    OutlinedButton(onStorefrontPhoto, Modifier.fillMaxWidth()) {
        com.tracker.field.ui.Ms(com.tracker.field.R.drawable.ic_storefront, size = 18.dp)
        Spacer(Modifier.width(6.dp)); Text(if (hasStorefront) "Retake storefront photo" else "Storefront photo (optional)")
    }
}

// ─────────────────────────────── Step 2 — Deal ───────────────────────────────

@Composable
internal fun DealStep(d: VisitDraft, errors: Map<String, String>, options: VisitOptions, update: Update) {
    val cs = MaterialTheme.colorScheme
    var pickerOpen by remember { mutableStateOf(false) }

    SectionLabel("OUTCOME")
    AppCard(border = true, padding = 8.dp) {
        options.outcomes.forEach { (key, label) ->
            ChoiceRow(selected = d.outcome == key, title = label) { update { it.copy(outcome = key) } }
        }
    }
    FieldError(errors["outcome"])

    when (d.outcome) {
        "order" -> {
            ProductLines(d, errors, order = true, update, onAdd = { pickerOpen = true })
            if (d.lines.sumOf { it.paid.amountOrZero() } > 0) {
                SectionLabel("PAYMENT")
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    options.paymentModes.forEach { (key, label) ->
                        FilterChip(selected = d.paymentMode == key, onClick = { update { it.copy(paymentMode = key) } }, label = { Text(label) })
                    }
                }
                FieldError(errors["paymentMode"])
            }
            ContactSection(d, errors, options, update)
        }
        "follow_up" -> {
            ProductLines(d, errors, order = false, update, onAdd = { pickerOpen = true })
            FollowUpDate(d, errors, update)
            ContactSection(d, errors, options, update)
        }
        "not_interested" -> {
            SectionLabel("REASON")
            AppCard(border = true, padding = 8.dp) {
                options.notInterestedReasons.forEach { (key, label) ->
                    ChoiceRow(selected = d.notInterestedReason == key, title = label) { update { it.copy(notInterestedReason = key) } }
                }
            }
            FieldError(errors["notInterestedReason"])
            ContactSection(d, errors, options, update)
        }
    }

    if (pickerOpen) ProductPickerSheet(onDismiss = { pickerOpen = false }, onPick = { p ->
        update { it.copy(lines = it.lines + Line(p.id, p.name)) }
        pickerOpen = false
    })
}

@Composable
private fun ProductLines(d: VisitDraft, errors: Map<String, String>, order: Boolean, update: Update, onAdd: () -> Unit) {
    SectionLabel("PRODUCTS")
    d.lines.forEachIndexed { i, line ->
        AppCard(border = true, padding = 12.dp) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(line.productName, Modifier.weight(1f), style = MaterialTheme.typography.titleSmall)
                IconButton({ update { it.copy(lines = it.lines.toMutableList().also { l -> l.removeAt(i) }) } }) {
                    Icon(Icons.Filled.Close, "Remove", Modifier.size(18.dp))
                }
            }
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FormField("Qty", line.quantity, { v -> update { it.copy(lines = it.lines.set(i) { l -> l.copy(quantity = v) }) } },
                    Modifier.weight(1f), keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal))
                if (order) FormField("Deal", line.deal, { v -> update { it.copy(lines = it.lines.set(i) { l -> l.copy(deal = v) }) } },
                    Modifier.weight(1f), error = errors["lines.$i.deal"], prefix = "₹", keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal))
            }
            if (order) Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.Bottom) {
                FormField("Paid", line.paid, { v -> update { it.copy(lines = it.lines.set(i) { l -> l.copy(paid = v) }) } },
                    Modifier.weight(1f), error = errors["lines.$i.paid"], prefix = "₹", keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal))
                val pending = (line.deal.amountOrZero() - line.paid.amountOrZero()).coerceAtLeast(0.0)
                Column(Modifier.weight(1f).padding(bottom = 8.dp)) {
                    Text("Pending", style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Text(money(pending), style = MaterialTheme.typography.titleMedium)
                }
            }
        }
    }
    FieldError(errors["lines"])
    OutlinedButton(onAdd, Modifier.fillMaxWidth()) { Icon(Icons.Filled.Add, null, Modifier.size(18.dp)); Spacer(Modifier.width(6.dp)); Text("Add product") }

    if (order && d.lines.isNotEmpty()) {
        val total = d.lines.sumOf { it.deal.amountOrZero() }
        val paid = d.lines.sumOf { it.paid.amountOrZero() }
        Text("Total ${money(total)} · Paid ${money(paid)}", style = MaterialTheme.typography.titleSmall)
    }
}

private inline fun List<Line>.set(i: Int, f: (Line) -> Line): List<Line> =
    toMutableList().also { it[i] = f(it[i]) }

@Composable
private fun FollowUpDate(d: VisitDraft, errors: Map<String, String>, update: Update) {
    val context = LocalContext.current
    SectionLabel("FOLLOW-UP DATE")
    OutlinedButton({
        val today = LocalDate.now()
        DatePickerDialog(context, { _, y, m, day ->
            update { it.copy(followUpOn = "%04d-%02d-%02d".format(y, m + 1, day)) }
        }, today.year, today.monthValue - 1, today.dayOfMonth).apply {
            datePicker.minDate = System.currentTimeMillis() - 1000
        }.show()
    }, Modifier.fillMaxWidth()) {
        Icon(Icons.Filled.DateRange, null, Modifier.size(18.dp)); Spacer(Modifier.width(6.dp))
        Text(d.followUpOn ?: "Pick a follow-up date")
    }
    FieldError(errors["followUpOn"])
}

@Composable
private fun ContactSection(d: VisitDraft, errors: Map<String, String>, options: VisitOptions, update: Update) {
    val context = LocalContext.current
    val c = context.container
    var saved by remember { mutableStateOf<List<ContactDto>>(emptyList()) }
    LaunchedEffect(d.storeId) {
        saved = d.storeId?.takeIf { it > 0 }?.let { c.db.stores().byId(it)?.contacts() } ?: emptyList()
    }

    SectionLabel("CONTACT PERSON")
    AppCard(border = true, padding = 8.dp) {
        saved.forEach { ct ->
            ChoiceRow(selected = d.contactId == ct.id, title = ct.name, subtitle = listOfNotNull(ct.designation, ct.phone).joinToString(" · ").ifBlank { null }) {
                update { it.copy(contactId = ct.id, contact = ContactInput()) }
            }
        }
        ChoiceRow(selected = d.contactId == null && (saved.isEmpty() || d.contact.name.isNotBlank() || d.contact.phone.isNotBlank()), title = "New person") {
            update { it.copy(contactId = null) }
        }
    }
    if (d.contactId == null) {
        fun set(f: (ContactInput) -> ContactInput) = update { it.copy(contact = f(it.contact)) }
        FormField("Contact name", d.contact.name, { v -> set { it.copy(name = v) } }, error = errors["contact.name"])
        FormField("Contact phone", d.contact.phone, { v -> set { it.copy(phone = v) } }, error = errors["contact.phone"], keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone))
        FormField("Contact email", d.contact.email, { v -> set { it.copy(email = v) } }, error = errors["contact.email"], placeholder = "Optional", keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email))
        ChipDropdown("Designation", options.designations, d.contact.designation) { set { ct -> ct.copy(designation = it) } }
    }
}

// ─────────────────────────────── Step 3 — Proof ───────────────────────────────

@Composable
internal fun ProofStep(d: VisitDraft, errors: Map<String, String>, options: VisitOptions, update: Update, onCamera: () -> Unit, onGallery: () -> Unit, onRemove: (Photo) -> Unit) {
    val context = LocalContext.current
    val cs = MaterialTheme.colorScheme
    val full = d.photos.size >= options.maxPhotos

    SectionLabel("PHOTOS  ${d.photos.size}/${options.maxPhotos}")
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        // simple 3-column grid via chunking
    }
    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        d.photos.chunked(3).forEach { rowPhotos ->
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                rowPhotos.forEach { photo ->
                    Box(Modifier.weight(1f)) {
                        AsyncImage(
                            model = File(Photos.dir(context, d.uuid), photo.file),
                            contentDescription = null,
                            modifier = Modifier.fillMaxWidth().height(96.dp).padding(0.dp),
                        )
                        IconButton({ onRemove(photo) }, Modifier.align(Alignment.TopEnd).size(28.dp)) {
                            Icon(Icons.Filled.Close, "Remove photo", Modifier.size(16.dp), tint = Color.White)
                        }
                        val badge = when { photo.storefront -> "Storefront"; photo.source == "gallery" -> "Gallery"; else -> null }
                        badge?.let {
                            Text(it, Modifier.align(Alignment.BottomStart).padding(2.dp), color = Color.White, style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }
                repeat(3 - rowPhotos.size) { Spacer(Modifier.weight(1f)) }
            }
        }
    }
    FieldError(errors["photos"])

    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Button(onCamera, Modifier.weight(1f), enabled = !full) {
            com.tracker.field.ui.Ms(com.tracker.field.R.drawable.ic_photo_camera, size = 18.dp); Spacer(Modifier.width(6.dp)); Text("Camera")
        }
        OutlinedButton(onGallery, Modifier.weight(1f), enabled = !full) {
            com.tracker.field.ui.Ms(com.tracker.field.R.drawable.ic_photo_library, size = 18.dp); Spacer(Modifier.width(6.dp)); Text("Gallery")
        }
    }

    FormField("Notes", d.notes, { v -> update { it.copy(notes = v) } }, error = errors["notes"], placeholder = "Optional", singleLine = false)

    if (d.outcome != "closed") {
        SectionLabel("RATING")
        StarRating(d.rating) { v -> update { it.copy(rating = v) } }
        FieldError(errors["rating"])
    }
}

// ─────────────────────────────── Review ───────────────────────────────

@Composable
internal fun ReviewStep(d: VisitDraft, options: VisitOptions, onEdit: (Int) -> Unit) {
    val context = LocalContext.current
    ReviewCard("Store", onEdit = { onEdit(0) }) {
        Text(d.storeName.ifBlank { d.newStore?.name.orEmpty() }, style = MaterialTheme.typography.titleMedium)
        d.newStore?.let { Text("New store · ${it.phone}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant) }
        if (d.storeRemarks.isNotBlank()) Text(d.storeRemarks, style = MaterialTheme.typography.bodySmall)
    }
    ReviewCard("Deal", onEdit = { onEdit(1) }) {
        Text(options.outcomes[d.outcome] ?: d.outcome.orEmpty(), style = MaterialTheme.typography.titleSmall)
        if (d.outcome == "order" || d.outcome == "follow_up") d.lines.forEach { l ->
            Text("${l.productName} · qty ${l.quantity.ifBlank { "—" }}" + if (d.outcome == "order") "  ${money(l.deal.amountOrZero())} (paid ${money(l.paid.amountOrZero())})" else "",
                style = MaterialTheme.typography.bodySmall)
        }
        when (d.outcome) {
            "order" -> d.paymentMode?.let { Text("Payment: ${options.paymentModes[it] ?: it}", style = MaterialTheme.typography.bodySmall) }
            "follow_up" -> d.followUpOn?.let { Text("Follow up on $it", style = MaterialTheme.typography.bodySmall) }
            "not_interested" -> d.notInterestedReason?.let { Text("Reason: ${options.notInterestedReasons[it] ?: it}", style = MaterialTheme.typography.bodySmall) }
        }
        val contactLabel = if (d.contactId != null) "Saved contact" else d.contact.name.ifBlank { null }
        contactLabel?.let { Text("Contact: $it", style = MaterialTheme.typography.bodySmall) }
    }
    ReviewCard("Proof", onEdit = { onEdit(2) }) {
        Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
            d.photos.take(4).forEach { photo ->
                AsyncImage(File(Photos.dir(context, d.uuid), photo.file), null, Modifier.size(56.dp))
            }
        }
        if (d.notes.isNotBlank()) Text(d.notes, style = MaterialTheme.typography.bodySmall)
        if (d.outcome != "closed") Text("Rating: ${"★".repeat(d.rating)}${"☆".repeat(5 - d.rating)}", style = MaterialTheme.typography.bodyMedium)
    }
}

@Composable
private fun ReviewCard(title: String, onEdit: () -> Unit, content: @Composable () -> Unit) {
    AppCard {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text(title, Modifier.weight(1f), style = MaterialTheme.typography.titleMedium)
            TextButton(onEdit) { Icon(Icons.Filled.Edit, null, Modifier.size(16.dp)); Spacer(Modifier.width(4.dp)); Text("Edit") }
        }
        content()
    }
}

// ─────────────────────────────── shared small widgets ───────────────────────────────

/** A row of filter chips acting as a single-select dropdown (store type, designation). */
@OptIn(androidx.compose.foundation.layout.ExperimentalLayoutApi::class)
@Composable
internal fun ChipDropdown(label: String, options: Map<String, String>, selected: String?, onSelect: (String?) -> Unit) {
    if (options.isEmpty()) return
    SectionLabel(label.uppercase())
    androidx.compose.foundation.layout.FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        options.forEach { (key, text) ->
            FilterChip(selected = selected == key, onClick = { onSelect(if (selected == key) null else key) }, label = { Text(text) })
        }
    }
}
