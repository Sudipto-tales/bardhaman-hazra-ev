package com.tracker.field.ui

import com.tracker.field.ui.theme.StatType
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.SpanStyle
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.IntrinsicSize
import androidx.annotation.DrawableRes
import androidx.compose.foundation.ScrollState
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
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
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.drawBehind
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.em
import androidx.compose.ui.unit.sp
import com.tracker.field.R
import com.tracker.field.data.AppJson
import com.tracker.field.ui.theme.Flame
import com.tracker.field.ui.theme.InkCard
import com.tracker.field.ui.theme.OnInk
import com.tracker.field.ui.theme.OnInk2
import com.tracker.field.ui.theme.Orange
import com.tracker.field.ui.theme.Radius
import com.tracker.field.ui.theme.Violet
import com.tracker.field.ui.theme.Space
import com.tracker.field.ui.theme.StatusColors
import com.tracker.field.ui.theme.TrackerTheme
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import retrofit2.Response

// Components from the app design (html/app/index.html + assets/app.css): white paper screens,
// deep-ink cards, orange main action with dark text, Montserrat headings.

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
                Modifier.weight(1f).verticalScroll(scroll).padding(start = 18.dp, end = 18.dp, top = Space.s2, bottom = Space.s5),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                content = content,
            )
            if (bottom != null) Column(
                Modifier.fillMaxWidth().padding(start = 18.dp, end = 18.dp, bottom = Space.s5, top = Space.s2),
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

/**
 * Main action (.cta): orange block, Montserrat 800 title, optional [sub] line, round ink "go" circle
 * with [icon] (default arrow) on the right. Dark text on orange (white on orange is unreadable).
 */
@Composable
fun PrimaryButton(
    text: String, loading: Boolean = false, enabled: Boolean = true,
    @DrawableRes icon: Int? = null, modifier: Modifier = Modifier, sub: String? = null, ink: Boolean = false, onClick: () -> Unit,
) {
    val on = enabled && !loading
    // ink = .cta.inkc: deep-ink block, orange go circle (e.g. End break)
    val bg = if (ink) MaterialTheme.colorScheme.secondary else Orange
    val fg = if (ink) MaterialTheme.colorScheme.onSecondary else InkCard
    val goBg = if (ink) Orange else InkCard
    val goFg = if (ink) InkCard else Color.White
    Button(
        onClick, modifier.fillMaxWidth().heightIn(min = 68.dp), enabled = on,
        shape = RoundedCornerShape(Radius.lg), contentPadding = PaddingValues(start = 20.dp, end = 14.dp, top = 12.dp, bottom = 12.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = bg, contentColor = fg,
            disabledContainerColor = bg.copy(alpha = .4f), disabledContentColor = fg.copy(alpha = .6f),
        ),
    ) {
        Column(Modifier.weight(1f)) {
            Text(text, style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.ExtraBold, fontSize = 18.sp, letterSpacing = (-0.02).em), maxLines = 2)
            sub?.let { Text(it, style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold), modifier = Modifier.alpha(.7f)) }
        }
        Box(Modifier.size(42.dp).background(goBg.copy(alpha = if (on) 1f else .5f), CircleShape), contentAlignment = Alignment.Center) {
            if (loading) CircularProgressIndicator(Modifier.size(20.dp), color = goFg, strokeWidth = 2.dp)
            else Ms(icon ?: R.drawable.ic_arrow_forward, tint = goFg, size = 22.dp)
        }
    }
}

/** 54 dp pill (.btn): [ink] = deep ink with white text (.btn.ink), else soft grey (.btn.soft). */
@Composable
private fun PillButton(
    text: String, ink: Boolean, modifier: Modifier, enabled: Boolean, loading: Boolean, @DrawableRes icon: Int?, onClick: () -> Unit,
) {
    val cs = MaterialTheme.colorScheme
    val bg = if (ink) cs.secondary else cs.secondaryContainer
    val fg = if (ink) cs.onSecondary else cs.onSecondaryContainer
    Button(
        onClick, modifier.fillMaxWidth().heightIn(min = 54.dp), enabled = enabled && !loading, shape = CircleShape,
        contentPadding = PaddingValues(horizontal = 22.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = bg, contentColor = fg,
            disabledContainerColor = bg.copy(alpha = .4f), disabledContentColor = fg.copy(alpha = .6f),
        ),
    ) {
        if (loading) CircularProgressIndicator(Modifier.size(20.dp), color = fg, strokeWidth = 2.dp)
        else {
            icon?.let { Ms(it, Modifier.padding(end = Space.s3), size = 20.dp) }
            Text(text, style = MaterialTheme.typography.labelLarge, maxLines = 1)
        }
    }
}

/** Deep-ink pill (.btn.ink), e.g. Check out. */
@Composable
fun InkButton(text: String, modifier: Modifier = Modifier, enabled: Boolean = true, loading: Boolean = false, @DrawableRes icon: Int? = null, onClick: () -> Unit) =
    PillButton(text, true, modifier, enabled, loading, icon, onClick)

/** Soft grey pill (.btn.soft): second actions. */
@Composable
fun GhostButton(text: String, modifier: Modifier = Modifier, enabled: Boolean = true, @DrawableRes icon: Int? = null, onClick: () -> Unit) =
    PillButton(text, false, modifier, enabled, false, icon, onClick)

/** Soft pill with free content (.btn.soft); drop-in for OutlinedButton (orange text on white is unreadable). */
@Composable
fun SoftButton(onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true, content: @Composable RowScope.() -> Unit) {
    val cs = MaterialTheme.colorScheme
    Button(
        onClick, modifier.heightIn(min = 48.dp), enabled = enabled, shape = CircleShape,
        colors = ButtonDefaults.buttonColors(
            containerColor = cs.secondaryContainer, contentColor = cs.onSecondaryContainer,
            disabledContainerColor = cs.secondaryContainer.copy(alpha = .5f), disabledContentColor = cs.onSecondaryContainer.copy(alpha = .4f),
        ),
        content = content,
    )
}

/** Text button in orange ink (--orange-ink), readable on white; drop-in for TextButton. */
@Composable
fun LinkButton(onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true, content: @Composable RowScope.() -> Unit) =
    TextButton(onClick, modifier, enabled, colors = ButtonDefaults.textButtonColors(contentColor = MaterialTheme.colorScheme.onPrimaryContainer), content = content)

/** Filter / choice pill (.pill, chosen = .pill.on ink); 34 dp tall, wraps in a FlowRow. */
@Composable
fun PillChip(selected: Boolean, onClick: () -> Unit, label: String, modifier: Modifier = Modifier) {
    val cs = MaterialTheme.colorScheme
    Box(
        modifier.padding(vertical = 3.dp).height(34.dp).clip(CircleShape)
            .background(if (selected) cs.secondary else TrackerTheme.colors.soft)
            .clickable(onClick = onClick).padding(horizontal = 14.dp),
        contentAlignment = Alignment.Center,
    ) {
        Text(
            label, color = if (selected) cs.onSecondary else cs.onSurfaceVariant, maxLines = 1,
            style = MaterialTheme.typography.labelLarge.copy(fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold),
        )
    }
}

/** Small pill button for cards (.btn.xs): [ink] = dark, else soft. */
@Composable
fun SmallButton(text: String, ink: Boolean = true, onClick: () -> Unit) {
    val cs = MaterialTheme.colorScheme
    Button(
        onClick, Modifier.height(36.dp), shape = CircleShape, contentPadding = PaddingValues(horizontal = 14.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = if (ink) cs.secondary else cs.secondaryContainer,
            contentColor = if (ink) cs.onSecondary else cs.onSecondaryContainer,
        ),
    ) { Text(text, style = MaterialTheme.typography.labelLarge.copy(fontWeight = FontWeight.Bold), maxLines = 1) }
}

/** 56 dp soft field with a label above and a leading icon (.field / .input): orange ring on focus, flame on error. */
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
        Text(label, style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold, fontSize = 12.5.sp, letterSpacing = 0.sp), color = cs.onSurfaceVariant)
        OutlinedTextField(
            value, onValueChange, modifier.fillMaxWidth().heightIn(min = 56.dp),
            singleLine = true, isError = isError, shape = RoundedCornerShape(Radius.md),
            textStyle = MaterialTheme.typography.bodyLarge.copy(fontWeight = FontWeight.Medium),
            placeholder = placeholder?.let { { Text(it, color = TrackerTheme.colors.textTertiary) } },
            leadingIcon = { Ms(icon, tint = TrackerTheme.colors.textTertiary) },
            trailingIcon = if (password) { {
                IconButton({ show = !show }) { Ms(if (show) R.drawable.ic_visibility_off else R.drawable.ic_visibility, tint = TrackerTheme.colors.textTertiary) }
            } } else null,
            visualTransformation = if (password && !show) PasswordVisualTransformation() else VisualTransformation.None,
            keyboardOptions = keyboardOptions,
            colors = OutlinedTextFieldDefaults.colors(
                focusedContainerColor = cs.surface, unfocusedContainerColor = TrackerTheme.colors.soft, errorContainerColor = cs.surface,
                unfocusedBorderColor = Color.Transparent, focusedBorderColor = Orange, errorBorderColor = Flame,
                cursorColor = Orange,
            ),
        )
    }
}

@Composable
fun ErrorText(text: String?) {
    if (text != null) Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(5.dp)) {
        Ms(R.drawable.ic_error, tint = TrackerTheme.colors.alert.text, size = 16.dp)
        Text(text, color = TrackerTheme.colors.alert.text, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold))
    }
}

/** White card with the soft ink shadow (.card); [border] = flat card with a 1 dp line (.card.line); [highlight] = orange ring. */
@Composable
fun AppCard(
    modifier: Modifier = Modifier, border: Boolean = false, highlight: Boolean = false,
    padding: Dp = Space.s5, content: @Composable ColumnScope.() -> Unit,
) {
    val cs = MaterialTheme.colorScheme
    val shape = RoundedCornerShape(Radius.lg)
    Column(
        modifier.fillMaxWidth()
            .then(if (border) Modifier.border(1.dp, cs.outlineVariant, shape) else Modifier.shadow(if (highlight) 0.dp else 6.dp, shape, ambientColor = Color(0x38180F2C), spotColor = Color(0x38180F2C)))
            .then(if (highlight) Modifier.border(2.dp, Orange, shape) else Modifier)
            .background(cs.surface, shape).padding(padding),
        verticalArrangement = Arrangement.spacedBy(Space.s3),
        content = content,
    )
}

/** Soft card (.card.soft); [colors] picks the shade (TrackerTheme.colors.sage / mint = --soft, amber = --orange-soft). */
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

/**
 * Deep-ink hero card (.dark); [glow] = orange glow in the top-right corner (.dark.glow).
 * Content colour is white; use [OnInk2] for faint lines.
 */
@Composable
fun DarkCard(
    modifier: Modifier = Modifier, glow: Boolean = false, padding: Dp = 18.dp,
    horizontalAlignment: Alignment.Horizontal = Alignment.Start, content: @Composable ColumnScope.() -> Unit,
) {
    val ink = TrackerTheme.colors.cardInk
    val shape = RoundedCornerShape(Radius.xl)
    CompositionLocalProvider(LocalContentColor provides OnInk) {
        Column(
            modifier.fillMaxWidth().clip(shape).background(ink)
                .then(if (glow) Modifier.drawBehind {
                    val r = 100.dp.toPx()
                    val c = Offset(size.width + 60.dp.toPx() - r, -70.dp.toPx() + r)
                    drawCircle(Brush.radialGradient(listOf(Orange.copy(alpha = .35f), Color.Transparent), c, r * 1.3f), r * 1.3f, c)
                } else Modifier)
                .padding(padding),
            verticalArrangement = Arrangement.spacedBy(Space.s3), horizontalAlignment = horizontalAlignment, content = content,
        )
    }
}

/** Orange block (.orange-card): ink text, e.g. break time left, day done. */
@Composable
fun OrangeCard(modifier: Modifier = Modifier, content: @Composable ColumnScope.() -> Unit) {
    CompositionLocalProvider(LocalContentColor provides InkCard) {
        Column(
            modifier.fillMaxWidth().background(Orange, RoundedCornerShape(Radius.xl)).padding(18.dp),
            verticalArrangement = Arrangement.spacedBy(Space.s2), content = content,
        )
    }
}

/** Big duration "3h 42m" with small units (.big small). */
@Composable
fun BigTime(minutes: Long, modifier: Modifier = Modifier) {
    val unit = SpanStyle(fontSize = 22.sp, fontWeight = FontWeight.Bold)
    val h = minutes / 60; val m = minutes % 60
    Text(
        buildAnnotatedString {
            if (h > 0) { append("$h"); withStyle(unit.copy(color = LocalContentColor.current.copy(alpha = .7f))) { append("h ") } }
            append("$m"); withStyle(unit.copy(color = LocalContentColor.current.copy(alpha = .7f))) { append("m") }
        },
        modifier, style = StatType.hero,
    )
}

/** Numbers row on a dark card (.stats): value + label, thin dividers; [highlight] value in orange. */
@Composable
fun StatsRow(vararg items: Pair<String, String>, highlight: Int = -1) {
    Row(Modifier.fillMaxWidth().height(IntrinsicSize.Min)) {
        items.forEachIndexed { i, (v, l) ->
            if (i > 0) Box(Modifier.fillMaxHeight().width(1.dp).background(Color.White.copy(alpha = .14f)))
            Column(Modifier.weight(1f).padding(start = if (i > 0) 12.dp else 0.dp, end = 10.dp)) {
                Text(v, style = StatType.tile, color = if (i == highlight) Orange else Color.Unspecified, maxLines = 1)
                Text(l, style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = OnInk2, maxLines = 1)
            }
        }
    }
}

/** Soft number card (.card.soft + .mid): one value + faint label. */
@Composable
fun NumberCard(value: String, label: String, modifier: Modifier = Modifier) {
    Column(modifier.background(TrackerTheme.colors.soft, RoundedCornerShape(Radius.lg)).padding(16.dp)) {
        Text(value, style = MaterialTheme.typography.headlineMedium.copy(fontFeatureSettings = "tnum"), maxLines = 1)
        Text(label, style = MaterialTheme.typography.bodySmall.copy(fontSize = 11.5.sp), color = TrackerTheme.colors.textTertiary, maxLines = 1)
    }
}

/** Initials avatar with the orange ring (.av): violet fill unless [color] is given. */
@Composable
fun Avatar(initials: String, size: Dp = 46.dp, color: Color = Violet) {
    val ring = if (size >= 60.dp) 3.dp else 2.dp
    Box(
        Modifier.size(size + ring * 4).border(ring, Orange, CircleShape).padding(ring * 2).background(color, CircleShape),
        contentAlignment = Alignment.Center,
    ) {
        Text(initials, color = Color.White, style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.ExtraBold, fontSize = (size.value * .32f).sp))
    }
}

/** 44 dp round soft icon button (.ibtn); [dot] = flame dot (unread). */
@Composable
fun RoundIconButton(@DrawableRes icon: Int, dot: Boolean = false, onClick: () -> Unit) {
    Box(Modifier.size(44.dp).clip(CircleShape).background(TrackerTheme.colors.soft).clickable(onClick = onClick), contentAlignment = Alignment.Center) {
        Ms(icon, size = 22.dp)
        if (dot) Box(Modifier.align(Alignment.TopEnd).padding(top = 10.dp, end = 11.dp).size(9.dp).background(Flame, CircleShape))
    }
}

/** Small uppercase label (.label): orange ink by default. */
@Composable
fun SectionTag(text: String, color: Color = MaterialTheme.colorScheme.onPrimaryContainer) =
    Text(text.uppercase(), color = color, style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold, letterSpacing = .06.em))

/** Round icon holder (.icon-circle): soft green, dark, or tinted with a status colour. */
@Composable
fun IconCircle(@DrawableRes icon: Int, bg: Color, fg: Color, size: Dp = 40.dp, iconSize: Dp = 22.dp) {
    Box(Modifier.size(size).background(bg, CircleShape), contentAlignment = Alignment.Center) { Ms(icon, tint = fg, size = iconSize) }
}

/** Status pill (.badge); [onDark] = translucent white pill for dark cards (.badge.d). */
@Composable
fun Badge(text: String, colors: StatusColors, @DrawableRes icon: Int? = null, live: Boolean = false, onDark: Boolean = false) {
    val fg = if (onDark) Color.White else colors.text
    Row(
        Modifier.height(24.dp).background(if (onDark) Color.White.copy(alpha = .12f) else colors.container, CircleShape).padding(horizontal = 10.dp),
        verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(5.dp),
    ) {
        if (live) Box(Modifier.size(8.dp).background(if (onDark) Color(0xFF34D399) else colors.marker, CircleShape))
        icon?.let { Ms(it, tint = fg, size = 14.dp) }
        Text(text, color = fg, style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold, fontSize = 11.5.sp, letterSpacing = 0.sp), maxLines = 1)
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

/** Label / value row of a key-value list (.kv); [onDark] = on a [DarkCard]. */
@Composable
fun KvRow(label: String, value: String, onDark: Boolean = false) {
    Row(Modifier.fillMaxWidth().padding(vertical = 10.dp), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(label, Modifier.weight(1f), color = if (onDark) OnInk2 else TrackerTheme.colors.textTertiary, style = MaterialTheme.typography.bodyMedium.copy(fontSize = 13.5.sp))
        Text(value, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold, fontSize = 13.5.sp))
    }
}

/** Progress bar (.track); on a dark card pass `track = Color.White.copy(alpha = .14f)`. */
@Composable
fun ProgressBar(fraction: Float, color: Color = Orange, track: Color = MaterialTheme.colorScheme.surfaceContainerHigh) {
    Box(Modifier.fillMaxWidth().height(6.dp).background(track, CircleShape)) {
        Box(Modifier.fillMaxWidth(fraction.coerceIn(0f, 1f)).height(6.dp).background(color, CircleShape))
    }
}

/** Big Montserrat screen title (.title, 32 sp; [hello] = 38 sp greeting). Use "\n" for the design's line breaks. */
@Composable
fun BigTitle(text: String, modifier: Modifier = Modifier, hello: Boolean = false) =
    Text(text, modifier, style = if (hello) MaterialTheme.typography.displayMedium else MaterialTheme.typography.displaySmall)

/** Brand mark (.logo): 46 dp rounded square, Hazra gradient, bolt. */
@Composable
fun BrandLogo() {
    Box(
        Modifier.size(46.dp).background(Brush.linearGradient(listOf(Color(0xFF3A1A6B), Violet, Color(0xFFA41FBF), Flame, Orange)), RoundedCornerShape(14.dp)),
        contentAlignment = Alignment.Center,
    ) { Ms(R.drawable.ic_bolt, tint = Color.White, size = 24.dp) }
}

/** Screen heading with optional sub line (.appbar). */
@Composable
fun Heading(title: String, sub: String? = null, modifier: Modifier = Modifier, leading: (@Composable () -> Unit)? = null, trailing: (@Composable RowScope.() -> Unit)? = null) {
    Row(modifier.fillMaxWidth().heightIn(min = 52.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
        leading?.invoke()
        Column(Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.headlineSmall)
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
