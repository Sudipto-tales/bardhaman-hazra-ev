package com.tracker.field.ui.theme

import androidx.compose.animation.core.CubicBezierEasing
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Immutable
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontVariation
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.em
import androidx.compose.ui.unit.sp
import com.tracker.field.R

// ---------- Colour schemes ----------

// Same palette as html/admin (admin.css tokens): sage green brand, ink buttons, pastel gradients.
val TrackerLightColors = lightColorScheme(
    primary = Color(0xFF2F7A4D), onPrimary = Color(0xFFFFFFFF),                 // --brand
    primaryContainer = Color(0xFFD5ECDC), onPrimaryContainer = Color(0xFF1F5C38), // --brand-soft / --brand-strong
    secondary = Color(0xFF121614), onSecondary = Color(0xFFFFFFFF),             // --ink (dark pill buttons)
    secondaryContainer = Color(0xFFE8F4EC), onSecondaryContainer = Color(0xFF1F5C38),
    tertiary = Color(0xFF4A3F9A), tertiaryContainer = Color(0xFFE4E2F4),         // --lilac
    background = Color(0xFFEEF1EE), onBackground = Color(0xFF121614),           // --bg / --text
    surface = Color(0xFFFFFFFF), onSurface = Color(0xFF121614),
    onSurfaceVariant = Color(0xFF4B5650),                                        // --text-2
    surfaceContainerLowest = Color(0xFFFFFFFF),
    surfaceContainerLow = Color(0xFFF3F5F3), surfaceContainer = Color(0xFFF3F5F3), // --surface-2
    surfaceContainerHigh = Color(0xFFE8ECE9), surfaceContainerHighest = Color(0xFFE8ECE9), // --surface-3
    inverseSurface = Color(0xFF121614), inverseOnSurface = Color(0xFFFFFFFF), inversePrimary = Color(0xFF5EC48A),
    outline = Color(0xFFC9D1CB), outlineVariant = Color(0xFFE3E8E4),             // --line-strong / --line
    error = Color(0xFFDC2626), onError = Color(0xFFFFFFFF),
    errorContainer = Color(0xFFFDE8E8), onErrorContainer = Color(0xFFC81E1E),
    scrim = Color(0xFF0A140F),
)

val TrackerDarkColors = darkColorScheme(
    primary = Color(0xFF5EC48A), onPrimary = Color(0xFF0D1210),
    primaryContainer = Color(0xFF1D3A2A), onPrimaryContainer = Color(0xFF86D9A8),
    secondary = Color(0xFFE9EFEB), onSecondary = Color(0xFF0D1210),
    secondaryContainer = Color(0xFF172A20), onSecondaryContainer = Color(0xFF86D9A8),
    tertiary = Color(0xFFB9B1F5), tertiaryContainer = Color(0xFF26243A),
    background = Color(0xFF0D1210), onBackground = Color(0xFFE9EFEB),
    surface = Color(0xFF151B18), onSurface = Color(0xFFE9EFEB),
    onSurfaceVariant = Color(0xFFB3BFB8),
    surfaceContainerLowest = Color(0xFF0D1210),
    surfaceContainerLow = Color(0xFF1C2420), surfaceContainer = Color(0xFF1C2420),
    surfaceContainerHigh = Color(0xFF243029), surfaceContainerHighest = Color(0xFF243029),
    inverseSurface = Color(0xFFE9EFEB), inverseOnSurface = Color(0xFF0D1210), inversePrimary = Color(0xFF2F7A4D),
    outline = Color(0xFF34433A), outlineVariant = Color(0xFF24302A),
    error = Color(0xFFF87171), onError = Color(0xFF0D1210),
    errorContainer = Color(0xFF3B1A1A), onErrorContainer = Color(0xFFF87171),
    scrim = Color(0xFF000000),
)

// ---------- Extended colours (status, identity; map + glass: Not in v1) ----------

@Immutable
data class StatusColors(val marker: Color, val glyph: Color, val text: Color, val container: Color)

@Immutable
data class TrackerColors(
    val moving: StatusColors,
    val stopped: StatusColors,
    val offline: StatusColors,
    val alert: StatusColors,
    val offDuty: StatusColors,
    val textTertiary: Color,
    val accentSoft: Color,
    val success: Color, val successContainer: Color,
    val warning: Color, val warningContainer: Color,
    val info: Color, val infoContainer: Color,
    val glassFill: Color, val glassBorder: Color,
    val routeCasing: Color, val routeGap: Color,
    /** Pastel card gradients (admin --g-mint / --g-sage / on-break), top-left → bottom-right. */
    val mint: List<Color> = listOf(Color(0xFFE6F3EA), Color(0xFFD3EBDC)),
    val sage: List<Color> = listOf(Color(0xFFEEF6F0), Color(0xFFDCEFE3), Color(0xFFE2E3F4)),
    val amber: List<Color> = listOf(Color(0xFFFBF1DF), Color(0xFFE6F3EA)),
    val identity: List<Color> = IdentityColors,
)

val IdentityColors = listOf(
    Color(0xFF2563EB), Color(0xFFDB2777), Color(0xFF0E7490),
    Color(0xFF4338CA), Color(0xFFA21CAF), Color(0xFF78350F),
)

val TrackerLightExtended = TrackerColors(
    moving = StatusColors(Color(0xFF16A36A), Color.White, Color(0xFF0F7A4F), Color(0xFFE3F5EC)),
    stopped = StatusColors(Color(0xFFD99A32), Color(0xFF3D2A06), Color(0xFF8A5A0F), Color(0xFFFBF1DF)),
    offline = StatusColors(Color(0xFF718096), Color.White, Color(0xFF4A5568), Color(0xFFEDF0F4)),
    alert = StatusColors(Color(0xFFDC2626), Color.White, Color(0xFFDC2626), Color(0xFFFDE8E8)),
    offDuty = StatusColors(Color(0xFF9CA3AF), Color.White, Color(0xFF4B5563), Color(0xFFF1F3F6)),
    textTertiary = Color(0xFF75807A),
    accentSoft = Color(0xFFA9D3B6),
    success = Color(0xFF0F7A4F), successContainer = Color(0xFFE3F5EC),
    warning = Color(0xFFC2410C), warningContainer = Color(0xFFFFF1E6),
    info = Color(0xFF2563EB), infoContainer = Color(0xFFE6EEFD),
    glassFill = Color(0xDBFFFFFF), glassBorder = Color(0xB3FFFFFF),
    routeCasing = Color.White, routeGap = Color(0xFF9CA3AF),
)

val TrackerDarkExtended = TrackerColors(
    moving = StatusColors(Color(0xFF34D399), Color(0xFF0F1115), Color(0xFF34D399), Color(0xFF12352A)),
    stopped = StatusColors(Color(0xFFF2B95A), Color(0xFF0F1115), Color(0xFFF2B95A), Color(0xFF3A2C12)),
    offline = StatusColors(Color(0xFFA0AEC0), Color(0xFF0F1115), Color(0xFFA0AEC0), Color(0xFF262B33)),
    alert = StatusColors(Color(0xFFF87171), Color(0xFF0F1115), Color(0xFFF87171), Color(0xFF3B1A1A)),
    offDuty = StatusColors(Color(0xFF6B7280), Color(0xFF0F1115), Color(0xFF9CA3AF), Color(0xFF20242C)),
    textTertiary = Color(0xFF8B978F),
    accentSoft = Color(0xFF2F5A41),
    success = Color(0xFF34D399), successContainer = Color(0xFF12352A),
    warning = Color(0xFFFB923C), warningContainer = Color(0xFF3A2412),
    info = Color(0xFF60A5FA), infoContainer = Color(0xFF172A46),
    glassFill = Color(0xD6181B21), glassBorder = Color(0x1AFFFFFF),
    routeCasing = Color(0xFF0F1115), routeGap = Color(0xFF6B7280),
    mint = listOf(Color(0xFF18291F), Color(0xFF1C3326)),
    sage = listOf(Color(0xFF18221D), Color(0xFF1B2E23), Color(0xFF201F33)),
    amber = listOf(Color(0xFF3A2C12), Color(0xFF18291F)),
)

val LocalTrackerColors = staticCompositionLocalOf { TrackerLightExtended }

// ---------- Typography ----------

// Google Fonts ships Manrope / Inter as variable TTFs (res/font): one file, weight picked per Font().
@OptIn(androidx.compose.ui.text.ExperimentalTextApi::class)
private fun variable(res: Int, weight: FontWeight) =
    Font(res, weight, variationSettings = FontVariation.Settings(FontVariation.weight(weight.weight)))

val Manrope = FontFamily(
    variable(R.font.manrope, FontWeight.SemiBold),
    variable(R.font.manrope, FontWeight.Bold),
    variable(R.font.manrope, FontWeight.ExtraBold),
)
val Inter = FontFamily(
    variable(R.font.inter, FontWeight.Normal),
    variable(R.font.inter, FontWeight.Medium),
    variable(R.font.inter, FontWeight.SemiBold),
    variable(R.font.inter, FontWeight.Bold),
)

private fun style(family: FontFamily, weight: FontWeight, size: Int, line: Int, tracking: Double, tnum: Boolean = false) =
    TextStyle(
        fontFamily = family, fontWeight = weight, fontSize = size.sp, lineHeight = line.sp,
        letterSpacing = tracking.em, fontFeatureSettings = if (tnum) "tnum" else null,
    )

val TrackerTypography = Typography(
    displaySmall = style(Manrope, FontWeight.Bold, 32, 40, -0.01),
    headlineMedium = style(Manrope, FontWeight.ExtraBold, 26, 32, -0.01),
    headlineSmall = style(Manrope, FontWeight.SemiBold, 20, 28, 0.0),
    titleLarge = style(Manrope, FontWeight.Bold, 18, 24, -0.01),
    titleMedium = style(Inter, FontWeight.SemiBold, 16, 24, 0.005),
    titleSmall = style(Inter, FontWeight.Medium, 14, 20, 0.007),
    bodyLarge = style(Inter, FontWeight.Normal, 16, 24, 0.0),
    bodyMedium = style(Inter, FontWeight.Normal, 14, 20, 0.01),
    bodySmall = style(Inter, FontWeight.Normal, 12, 16, 0.02),
    labelLarge = style(Inter, FontWeight.Bold, 15, 20, 0.0),
    labelMedium = style(Inter, FontWeight.Medium, 12, 16, 0.03),
    labelSmall = style(Inter, FontWeight.Medium, 11, 16, 0.04),
)

object StatType {
    /** Hero number (time on duty): Manrope 800, like .big-time in the design. */
    val hero = style(Manrope, FontWeight.ExtraBold, 44, 48, -0.03, tnum = true)
    val tile = style(Manrope, FontWeight.ExtraBold, 19, 24, 0.0, tnum = true)
    val large = style(Inter, FontWeight.SemiBold, 28, 34, -0.01, tnum = true)
    val medium = style(Inter, FontWeight.SemiBold, 20, 26, 0.0, tnum = true)
    val small = style(Inter, FontWeight.Medium, 14, 20, 0.0, tnum = true)
}

// ---------- Spacing, radius, motion ----------

object Space {
    val s1 = 2.dp; val s2 = 4.dp; val s3 = 8.dp; val s4 = 12.dp; val s5 = 16.dp
    val s6 = 20.dp; val s7 = 24.dp; val s8 = 32.dp; val s9 = 40.dp; val s10 = 48.dp
}

/** Admin radii (--r-xs … --r-xl). */
object Radius {
    val xs = 8.dp; val sm = 12.dp; val md = 16.dp; val lg = 22.dp; val xl = 26.dp
}

object Motion {
    const val SHORT2 = 100; const val SHORT4 = 200; const val MEDIUM2 = 300
    const val MEDIUM4 = 400; const val LONG2 = 500; const val MARKER_MOVE = 1000
    val Standard = CubicBezierEasing(0.2f, 0f, 0f, 1f)
    val EmphasizedDecelerate = CubicBezierEasing(0.05f, 0.7f, 0.1f, 1f)
    val EmphasizedAccelerate = CubicBezierEasing(0.3f, 0f, 0.8f, 0.15f)
}
