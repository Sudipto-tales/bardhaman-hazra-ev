package com.tracker.field.ui

import androidx.annotation.DrawableRes
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.ScrollState
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.RowScope
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.LocalContentColor
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.tracker.field.R
import com.tracker.field.data.AppJson
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.StatusColors
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import retrofit2.Response

// Components from the app design (html/app/index.html), same look as the admin (html/admin).

/**
 * Screen: scrollable content inside system bars, plus an optional [bottom] area pinned under it
 * (primary buttons sit at the bottom where the thumb reaches, design "Sign in").
 */
@Composable
fun Page(
    bottom: (@Composable ColumnScope.() -> Unit)? = null,
    scroll: ScrollState = rememberScrollState(),
    content: @Composable ColumnScope.() -> Unit,
) {
    Surface(Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) {
        Column(Modifier.safeDrawingPadding().imePadding()) {
            Column(
                Modifier.weight(1f).verticalScroll(scroll).padding(horizontal = Space.s5, vertical = Space.s3),
                verticalArrangement = Arrangement.spacedBy(Space.s4),
                content = content,
            )
            if (bottom != null) Column(
                Modifier.fillMaxWidth().padding(start = Space.s5, end = Space.s5, bottom = Space.s5, top = Space.s2),
                verticalArrangement = Arrangement.spacedBy(Space.s3),
                horizontalAlignment = Alignment.CenterHorizontally,
                content = bottom,
            )
        }
    }
}

@Composable
fun Ms(@DrawableRes icon: Int, modifier: Modifier = Modifier, tint: Color = Color.Unspecified, size: Dp = 22.dp) =
    Icon(painterResource(icon), null, modifier.size(size), tint = if (tint == Color.Unspecified) LocalContentColor.current else tint)

/** Dark pill button (admin .btn-ink), 56 dp. */
@Composable
fun PrimaryButton(
    text: String, loading: Boolean = false, enabled: Boolean = true,
    @DrawableRes icon: Int? = null, modifier: Modifier = Modifier, onClick: () -> Unit,
) {
    Button(
        onClick, modifier.fillMaxWidth().heightIn(min = 56.dp), enabled = enabled && !loading,
        shape = CircleShape, contentPadding = PaddingValues(horizontal = Space.s6),
        colors = ButtonDefaults.buttonColors(
            containerColor = MaterialTheme.colorScheme.secondary, contentColor = MaterialTheme.colorScheme.onSecondary,
            disabledContainerColor = MaterialTheme.colorScheme.secondary.copy(alpha = .35f),
            disabledContentColor = MaterialTheme.colorScheme.onSecondary.copy(alpha = .8f),
        ),
    ) {
        if (loading) CircularProgressIndicator(Modifier.size(22.dp), color = MaterialTheme.colorScheme.onSecondary, strokeWidth = 2.dp)
        else {
            icon?.let { Ms(it, Modifier.padding(end = Space.s3), size = 20.dp) }
            Text(text, style = MaterialTheme.typography.labelLarge.copy(fontSize = 16.sp))
        }
    }
}

/** White outlined pill (admin .btn-ghost), 48 dp. */
@Composable
fun GhostButton(text: String, modifier: Modifier = Modifier, enabled: Boolean = true, @DrawableRes icon: Int? = null, onClick: () -> Unit) {
    OutlinedButton(
        onClick, modifier.fillMaxWidth().heightIn(min = 48.dp), enabled = enabled, shape = CircleShape,
        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant),
        colors = ButtonDefaults.outlinedButtonColors(containerColor = MaterialTheme.colorScheme.surface, contentColor = MaterialTheme.colorScheme.onSurface),
    ) {
        icon?.let { Ms(it, Modifier.padding(end = Space.s3), size = 20.dp) }
        Text(text, style = MaterialTheme.typography.labelLarge)
    }
}

/** Small pill button for cards (Allow / Open settings). [ink] = dark, else soft green. */
@Composable
fun SmallButton(text: String, ink: Boolean = true, onClick: () -> Unit) {
    val cs = MaterialTheme.colorScheme
    Button(
        onClick, Modifier.height(36.dp), shape = CircleShape, contentPadding = PaddingValues(horizontal = 14.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = if (ink) cs.secondary else cs.primaryContainer,
            contentColor = if (ink) cs.onSecondary else cs.onPrimaryContainer,
        ),
    ) { Text(text, style = MaterialTheme.typography.labelLarge.copy(fontWeight = FontWeight.Bold), maxLines = 1) }
}

/** 56 dp field with a label above and a leading icon (design .field / .input). */
@Composable
fun Field(
    label: String, value: String, onValueChange: (String) -> Unit,
    @DrawableRes icon: Int, modifier: Modifier = Modifier,
    password: Boolean = false, placeholder: String? = null, isError: Boolean = false,
    keyboardOptions: KeyboardOptions = KeyboardOptions.Default,
) {
    var show by remember { mutableStateOf(false) }
    val cs = MaterialTheme.colorScheme
    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
        Text(label, style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.SemiBold), color = cs.onSurfaceVariant)
        OutlinedTextField(
            value, onValueChange, modifier.fillMaxWidth().heightIn(min = 56.dp),
            singleLine = true, isError = isError, shape = RoundedCornerShape(Radius.md),
            textStyle = MaterialTheme.typography.bodyLarge,
            placeholder = placeholder?.let { { Text(it, color = TrackerTheme.colors.textTertiary) } },
            leadingIcon = { Ms(icon, tint = TrackerTheme.colors.textTertiary) },
            trailingIcon = if (password) { {
                IconButton({ show = !show }) { Ms(if (show) R.drawable.ic_visibility_off else R.drawable.ic_visibility, tint = TrackerTheme.colors.textTertiary) }
            } } else null,
            visualTransformation = if (password && !show) PasswordVisualTransformation() else VisualTransformation.None,
            keyboardOptions = keyboardOptions,
            colors = OutlinedTextFieldDefaults.colors(
                focusedContainerColor = cs.surface, unfocusedContainerColor = cs.surface, errorContainerColor = cs.surface,
                unfocusedBorderColor = cs.outlineVariant, focusedBorderColor = cs.primary,
            ),
        )
    }
}

@Composable
fun ErrorText(text: String?) {
    if (text != null) Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(5.dp)) {
        Ms(R.drawable.ic_error, tint = TrackerTheme.colors.alert.text, size = 16.dp)
        Text(text, color = TrackerTheme.colors.alert.text, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp))
    }
}

/** White card with the soft admin shadow (.card); [border] = flat card with a 1 dp line. */
@Composable
fun AppCard(
    modifier: Modifier = Modifier, border: Boolean = false, highlight: Boolean = false,
    padding: Dp = Space.s5, content: @Composable ColumnScope.() -> Unit,
) {
    val cs = MaterialTheme.colorScheme
    val shape = RoundedCornerShape(Radius.lg)
    Column(
        modifier.fillMaxWidth()
            .then(if (border) Modifier.border(1.dp, cs.outlineVariant, shape) else Modifier.shadow(if (highlight) 0.dp else 6.dp, shape, ambientColor = Color(0x2412281C), spotColor = Color(0x2412281C)))
            .then(if (highlight) Modifier.border(2.dp, cs.primary, shape) else Modifier)
            .background(cs.surface, shape).padding(padding),
        verticalArrangement = Arrangement.spacedBy(Space.s3),
        content = content,
    )
}

/** Pastel gradient card (.hero / .card.mint / .card.sage). */
@Composable
fun GradientCard(
    colors: List<Color>, modifier: Modifier = Modifier, padding: Dp = 18.dp,
    horizontalAlignment: Alignment.Horizontal = Alignment.Start, content: @Composable ColumnScope.() -> Unit,
) {
    Column(
        modifier.fillMaxWidth().background(Brush.linearGradient(colors), RoundedCornerShape(Radius.xl)).padding(padding),
        verticalArrangement = Arrangement.spacedBy(Space.s3), horizontalAlignment = horizontalAlignment, content = content,
    )
}

/** Round icon holder (.icon-circle): soft green, dark, or tinted with a status colour. */
@Composable
fun IconCircle(@DrawableRes icon: Int, bg: Color, fg: Color, size: Dp = 40.dp, iconSize: Dp = 22.dp) {
    Box(Modifier.size(size).background(bg, CircleShape), contentAlignment = Alignment.Center) { Ms(icon, tint = fg, size = iconSize) }
}

/** Status pill (.badge). */
@Composable
fun Badge(text: String, colors: StatusColors, @DrawableRes icon: Int? = null, live: Boolean = false) {
    Row(
        Modifier.height(26.dp).background(colors.container, CircleShape).padding(horizontal = 10.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(5.dp),
    ) {
        if (live) Box(Modifier.size(8.dp).background(colors.marker, CircleShape))
        icon?.let { Ms(it, tint = colors.text, size = 15.dp) }
        Text(text, color = colors.text, style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.SemiBold))
    }
}

/** Problem banner with a fix button (.banner offline / alert / warn). */
@Composable
fun Banner(@DrawableRes icon: Int, title: String, text: String, fg: Color, bg: Color, action: String? = null, onAction: () -> Unit = {}) {
    Row(
        Modifier.fillMaxWidth().background(bg, RoundedCornerShape(Radius.md)).padding(horizontal = 12.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp),
    ) {
        Ms(icon, tint = fg, size = 20.dp)
        Column(Modifier.weight(1f)) {
            Text(title, color = fg, style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.Bold, fontSize = 13.sp))
            Text(text, color = fg, style = MaterialTheme.typography.bodySmall.copy(fontSize = 13.sp))
        }
        if (action != null) Button(
            onAction, Modifier.height(32.dp), shape = CircleShape, contentPadding = PaddingValues(horizontal = 12.dp),
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.surface, contentColor = MaterialTheme.colorScheme.onSurface),
        ) { Text(action, style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold)) }
    }
}

/** Label / value row of a key-value list (.kv). */
@Composable
fun KvRow(label: String, value: String) {
    Row(Modifier.fillMaxWidth().padding(vertical = 9.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(label, Modifier.weight(1f), color = TrackerTheme.colors.textTertiary, style = MaterialTheme.typography.bodyMedium)
        Text(value, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.SemiBold))
    }
}

/** Progress bar (.progress). */
@Composable
fun ProgressBar(fraction: Float, color: Color = MaterialTheme.colorScheme.primary) {
    Box(Modifier.fillMaxWidth().height(8.dp).background(MaterialTheme.colorScheme.onSurface.copy(alpha = .08f), CircleShape)) {
        Box(Modifier.fillMaxWidth(fraction.coerceIn(0f, 1f)).height(8.dp).background(color, CircleShape))
    }
}

/** Screen heading with optional sub line (.appbar). */
@Composable
fun Heading(title: String, sub: String? = null, modifier: Modifier = Modifier, leading: (@Composable () -> Unit)? = null, trailing: (@Composable RowScope.() -> Unit)? = null) {
    Row(modifier.fillMaxWidth().heightIn(min = 52.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
        leading?.invoke()
        Column(Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold))
            sub?.let { Text(it, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp), color = TrackerTheme.colors.textTertiary) }
        }
        trailing?.invoke(this)
    }
}

/** First Laravel validation message (`errors.<field>[0]`, else `message`) of a 422 response. */
fun Response<*>.validationMessage(field: String? = null): String? = runCatching {
    val body = AppJson.parseToJsonElement(errorBody()!!.string()).jsonObject
    val errors = body["errors"]?.jsonObject
    (field?.let { errors?.get(it) } ?: errors?.values?.firstOrNull())?.jsonArray?.get(0)?.jsonPrimitive?.content
        ?: body["message"]?.jsonPrimitive?.content
}.getOrNull()
