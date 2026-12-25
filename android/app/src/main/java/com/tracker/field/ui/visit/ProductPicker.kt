package com.tracker.field.ui.visit

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Info
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import com.tracker.field.container
import com.tracker.field.data.ColorDto
import com.tracker.field.data.ProductDto
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.coroutines.launch
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.jsonPrimitive

@OptIn(ExperimentalMaterial3Api::class, androidx.compose.foundation.layout.ExperimentalLayoutApi::class)
@Composable
internal fun ProductPickerSheet(onDismiss: () -> Unit, onPick: (ProductDto) -> Unit) {
    val context = LocalContext.current
    val c = context.container
    val scope = rememberCoroutineScope()

    var products by remember { mutableStateOf<List<ProductDto>?>(null) }
    var query by remember { mutableStateOf("") }
    var category by remember { mutableStateOf<String?>(null) }
    var detail by remember { mutableStateOf<ProductDto?>(null) }

    LaunchedEffect(Unit) { products = c.catalog.products() }

    ModalBottomSheet(onDismiss, containerColor = MaterialTheme.colorScheme.surface) {
        Column(Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(bottom = 16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Text("Add product", style = MaterialTheme.typography.titleLarge)
            val list = products
            when {
                list == null -> Text("Loading…", style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary)
                list.isEmpty() -> Text(
                    "Products not downloaded yet. Connect to the internet and pull to refresh on Home.",
                    style = MaterialTheme.typography.bodyMedium, color = TrackerTheme.colors.textTertiary,
                )
                else -> {
                    FormField("Search product", query, { query = it })
                    val categories = list.mapNotNull { it.category }.distinct()
                    if (categories.isNotEmpty()) androidx.compose.foundation.layout.FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        categories.forEach { cat ->
                            FilterChip(selected = category == cat, onClick = { category = if (category == cat) null else cat }, label = { Text(cat) })
                        }
                    }
                    val filtered = list.filter {
                        (category == null || it.category == category) &&
                            (query.isBlank() || it.name.contains(query.trim(), ignoreCase = true) || it.sku?.contains(query.trim(), ignoreCase = true) == true)
                    }
                    LazyColumn(Modifier.heightIn(max = 420.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                        items(filtered, key = { it.id }) { p -> ProductRow(p, onPick = { onPick(p) }, onInfo = { detail = p }) }
                    }
                }
            }
        }
    }

    detail?.let { p ->
        ProductDetailSheet(p, onDismiss = { detail = null }, onAdd = { onPick(p); detail = null })
    }
}

@Composable
private fun ProductRow(p: ProductDto, onPick: () -> Unit, onInfo: () -> Unit) {
    val cs = MaterialTheme.colorScheme
    Row(
        Modifier.fillMaxWidth().padding(vertical = 6.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp),
    ) {
        Box(
            Modifier.size(56.dp).clip(RoundedCornerShape(Radius.sm)).background(cs.surfaceVariant),
            contentAlignment = Alignment.Center,
        ) {
            p.images.firstOrNull()?.let { AsyncImage(it, null, Modifier.fillMaxSize().padding(3.dp), contentScale = ContentScale.Fit) }
        }
        Column(Modifier.weight(1f).padding(end = 4.dp)) {
            Text(p.name, style = MaterialTheme.typography.titleSmall, maxLines = 1)
            listOfNotNull(p.category, p.shortDescription).joinToString(" · ").takeIf { it.isNotBlank() }?.let {
                Text(it, style = MaterialTheme.typography.bodySmall, color = cs.onSurfaceVariant, maxLines = 2)
            }
        }
        IconButton(onInfo) { Icon(Icons.Filled.Info, "Details", Modifier.size(20.dp)) }
        Button(onPick, contentPadding = androidx.compose.foundation.layout.PaddingValues(horizontal = 14.dp)) {
            Icon(Icons.Filled.Add, null, Modifier.size(16.dp)); Spacer(Modifier.width(4.dp)); Text("Add")
        }
    }
}

/** "#RRGGBB" → Color; falls back to grey for a missing/bad value. */
private fun hexColor(hex: String?): Color =
    runCatching { Color(android.graphics.Color.parseColor(hex)) }.getOrDefault(Color(0xFF9CA3AF))

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun ProductDetailSheet(p: ProductDto, onDismiss: () -> Unit, onAdd: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val cs = MaterialTheme.colorScheme
    var error by remember { mutableStateOf<String?>(null) }
    var selected by remember(p.id) { mutableStateOf(p.colors.firstOrNull()) }
    val mainImage = selected?.image ?: p.images.firstOrNull()

    ModalBottomSheet(onDismiss, containerColor = MaterialTheme.colorScheme.surface) {
        Column(Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(bottom = 16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(p.name, style = MaterialTheme.typography.titleLarge)
            // Full photo, never cropped (object-contain), on a neutral card.
            Box(
                Modifier.fillMaxWidth().height(200.dp).clip(RoundedCornerShape(Radius.lg)).background(cs.surfaceVariant),
                contentAlignment = Alignment.Center,
            ) {
                mainImage?.let { AsyncImage(it, p.name, Modifier.fillMaxSize().padding(12.dp), contentScale = ContentScale.Fit) }
            }
            if (p.colors.isNotEmpty()) {
                selected?.name?.let { Text("Colour: $it", style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary) }
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    p.colors.forEach { col ->
                        val isSel = col.name == selected?.name
                        Box(
                            Modifier.size(32.dp).clip(CircleShape).background(hexColor(col.hex))
                                .border(if (isSel) 2.dp else 1.dp, if (isSel) cs.primary else cs.outlineVariant, CircleShape)
                                .clickable { selected = col },
                        )
                    }
                }
            } else if (p.images.size > 1) {
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    p.images.take(4).forEach {
                        Box(Modifier.size(72.dp).clip(RoundedCornerShape(Radius.sm)).background(cs.surfaceVariant), contentAlignment = Alignment.Center) {
                            AsyncImage(it, null, Modifier.fillMaxSize().padding(4.dp), contentScale = ContentScale.Fit)
                        }
                    }
                }
            }
            p.shortDescription?.let { Text(it, style = MaterialTheme.typography.bodyMedium) }
            (p.specs as? JsonObject)?.let { specs ->
                specs.forEach { (k, v) ->
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text(k, Modifier.weight(1f), style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary)
                        Text(runCatching { v.jsonPrimitive.content }.getOrDefault(v.toString()), style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold))
                    }
                }
            }
            error?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall) }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                p.brochureUrl?.let { url ->
                    androidx.compose.material3.OutlinedButton({ scope.launch { error = openBrochure(context, url) } }, Modifier.weight(1f)) { Text("Brochure") }
                }
                Button(onAdd, Modifier.weight(1f)) { Text("Add") }
            }
        }
    }
}
