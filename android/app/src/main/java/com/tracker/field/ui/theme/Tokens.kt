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

// Hazra field-app palette = html/app/assets/app.css (:root + [data-theme="dark"]).
// White paper screens, deep-ink cards/buttons, orange main action (dark text on orange), flame alerts.
val Orange = Color(0xFFF7941D)
val Flame = Color(0xFFF0532B)
val Violet = Color(0xFF7B2FF7)
val InkCard = Color(0xFF180F2C)       // --card-ink (light); dark theme uses #261d3d via TrackerColors.cardInk
val OnInk = Color(0xFFFFFFFF)
val OnInk2 = Color(0x9EFFFFFF)        // --on-ink-2 rgba(255,255,255,.62)

val TrackerLightColors = lightColorScheme(
    primary = Orange, onPrimary = Color(0xFF180F2C),                            // --orange, text #180f2c
    primaryContainer = Color(0xFFFFF1E0), onPrimaryContainer = Color(0xFF9A4F00), // --orange-soft / --orange-ink
    secondary = Color(0xFF180F2C), onSecondary = Color(0xFFFFFFFF),             // --ink (.btn.ink)
    secondaryContainer = Color(0xFFF5F3F8), onSecondaryContainer = Color(0xFF180F2C), // --soft (.btn.soft)
    tertiary = Violet, onTertiary = Color.White, tertiaryContainer = Color(0xFFF1E9FE), onTertiaryContainer = Color(0xFF5A1FB8), // --violet-soft
    background = Color(0xFFFFFFFF), onBackground = Color(0xFF180F2C),           // --paper / --ink
    surface = Color(0xFFFFFFFF), onSurface = Color(0xFF180F2C),
    onSurfaceVariant = Color(0xFF4A4360),                                        // --ink-2
    surfaceContainerLowest = Color(0xFFFFFFFF),
    surfaceContainerLow = Color(0xFFF5F3F8), surfaceContainer = Color(0xFFF5F3F8), // --soft
    surfaceContainerHigh = Color(0xFFECE8F2), surfaceContainerHighest = Color(0xFFECE8F2), // --soft-2
    inverseSurface = Color(0xFF180F2C), inverseOnSurface = Color(0xFFFFFFFF), inversePrimary = Orange,
    outline = Color(0xFFD9D3E2), outlineVariant = Color(0xFFEBE7F0),             // --line
    error = Flame, onError = Color(0xFFFFFFFF),
    errorContainer = Color(0xFFFDE9E3), onErrorContainer = Color(0xFFC2360F),   // --bad-c / --bad-t
    scrim = Color(0xFF0B0812),
)

val TrackerDarkColors = darkColorScheme(
    primary = Orange, onPrimary = Color(0xFF180F2C),
    primaryContainer = Color(0xFF3A2610), onPrimaryContainer = Color(0xFFFFB660),
    secondary = Color(0xFFF6F3FB), onSecondary = Color(0xFF120E1C),
    secondaryContainer = Color(0xFF1D1729), onSecondaryContainer = Color(0xFFF6F3FB),
    tertiary = Color(0xFFB794FF), onTertiary = Color(0xFF120E1C), tertiaryContainer = Color(0xFF2A1F47), onTertiaryContainer = Color(0xFFD9C6FF),
    background = Color(0xFF120E1C), onBackground = Color(0xFFF6F3FB),
    surface = Color(0xFF120E1C), onSurface = Color(0xFFF6F3FB),
    onSurfaceVariant = Color(0xFFC4BDD3),
    surfaceContainerLowest = Color(0xFF120E1C),
    surfaceContainerLow = Color(0xFF1D1729), surfaceContainer = Color(0xFF1D1729),
    surfaceContainerHigh = Color(0xFF2A2339), surfaceContainerHighest = Color(0xFF2A2339),
    inverseSurface = Color(0xFFF6F3FB), inverseOnSurface = Color(0xFF120E1C), inversePrimary = Orange,
    outline = Color(0xFF3A3150), outlineVariant = Color(0xFF2A2339),
    error = Color(0xFFFF8A6B), onError = Color(0xFF120E1C),
    errorContainer = Color(0xFF3D1A12), onErrorContainer = Color(0xFFFF8A6B),
    scrim = Color(0xFF000000),
)

// ---------- Extended colours (status, identity; map + glass: Not in v1) ----------

@Immutable
data class StatusColors(val marker: Color, val glyph: Color, val text: Color, val container: Color)

@Immutable
data class TrackerColors(
    val moving: StatusColors,     // --ok
    val stopped: StatusColors,    // --warn
    val offline: StatusColors,    // --off
    val alert: StatusColors,      // --bad
    val offDuty: StatusColors,    // --off
    val textTertiary: Color,      // --ink-3
    val accentSoft: Color,
    val success: Color, val successContainer: Color,
    val warning: Color, val warningContainer: Color,
    val info: Color, val infoContainer: Color,
    val glassFill: Color, val glassBorder: Color,
    val routeCasing: Color, val routeGap: Color,
    /** Dark hero card (.dark): --card-ink. Text on it = [OnInk] / [OnInk2]. */
    val cardInk: Color = InkCard,
    /** Soft card / input fill (.card.soft, .input): --soft. */
    val soft: Color = Color(0xFFF5F3F8),
    /** Card shades kept for callers of [com.tracker.field.ui.GradientCard]: flat --soft / --orange-soft / --violet-soft. */
    val mint: List<Color> = listOf(Color(0xFFF5F3F8), Color(0xFFF5F3F8)),
    val sage: List<Color> = listOf(Color(0xFFF5F3F8), Color(0xFFF5F3F8)),
    val amber: List<Color> = listOf(Color(0xFFFFF1E0), Color(0xFFFFF1E0)),
    val identity: List<Color> = IdentityColors,
)

val IdentityColors = listOf(
    Violet, Color(0xFFA41FBF), Color(0xFF12A5E0),
    Color(0xFF3A1A6B), Flame, Color(0xFF0F7A4F),
)

val TrackerLightExtended = TrackerColors(
    moving = StatusColors(Color(0xFF16A36A), Color.White, Color(0xFF0F7A4F), Color(0xFFE3F5EC)),
    stopped = StatusColors(Orange, Color(0xFF180F2C), Color(0xFF9A4F00), Color(0xFFFFF1E0)),
    offline = StatusColors(Color(0xFF8A849B), Color.White, Color(0xFF4A4360), Color(0xFFF1EFF5)),
    alert = StatusColors(Flame, Color.White, Color(0xFFC2360F), Color(0xFFFDE9E3)),
    offDuty = StatusColors(Color(0xFF8A849B), Color.White, Color(0xFF4A4360), Color(0xFFF1EFF5)),
    textTertiary = Color(0xFF8A849B),
    accentSoft = Color(0xFFFFF1E0),
    success = Color(0xFF0F7A4F), successContainer = Color(0xFFE3F5EC),
    warning = Color(0xFF9A4F00), warningContainer = Color(0xFFFFF1E0),
    info = Color(0xFF0B6F99), infoContainer = Color(0xFFE3F4FB),
    glassFill = Color(0xDBFFFFFF), glassBorder = Color(0xB3FFFFFF),
    routeCasing = Color.White, routeGap = Color(0xFF8A849B),
)

val TrackerDarkExtended = TrackerColors(
    moving = StatusColors(Color(0xFF16A36A), Color(0xFF120E1C), Color(0xFF34D399), Color(0xFF12352A)),
    stopped = StatusColors(Orange, Color(0xFF180F2C), Color(0xFFFFB660), Color(0xFF3A2610)),
    offline = StatusColors(Color(0xFF8A849B), Color(0xFF120E1C), Color(0xFFC4BDD3), Color(0xFF241E31)),
    alert = StatusColors(Flame, Color(0xFF120E1C), Color(0xFFFF8A6B), Color(0xFF3D1A12)),
    offDuty = StatusColors(Color(0xFF8A849B), Color(0xFF120E1C), Color(0xFFC4BDD3), Color(0xFF241E31)),
    textTertiary = Color(0xFF9A93AD),
    accentSoft = Color(0xFF3A2610),
    success = Color(0xFF34D399), successContainer = Color(0xFF12352A),
    warning = Color(0xFFFFB660), warningContainer = Color(0xFF3A2610),
    info = Color(0xFF6CC8EF), infoContainer = Color(0xFF10303F),
    glassFill = Color(0xD61D1729), glassBorder = Color(0x1AFFFFFF),
    routeCasing = Color(0xFF120E1C), routeGap = Color(0xFF8A849B),
    cardInk = Color(0xFF261D3D),
    soft = Color(0xFF1D1729),
    mint = listOf(Color(0xFF1D1729), Color(0xFF1D1729)),
    sage = listOf(Color(0xFF1D1729), Color(0xFF1D1729)),
    amber = listOf(Color(0xFF3A2610), Color(0xFF3A2610)),
)

val LocalTrackerColors = staticCompositionLocalOf { TrackerLightExtended }

// ---------- Typography ----------

// Google Fonts ships Montserrat / Inter as variable TTFs (res/font): one file, weight picked per Font().
@OptIn(androidx.compose.ui.text.ExperimentalTextApi::class)
private fun variable(res: Int, weight: FontWeight) =
    Font(res, weight, variationSettings = FontVariation.Settings(FontVariation.weight(weight.weight)))

/** Headings + big numbers (--font-head). */
val Montserrat = FontFamily(
    variable(R.font.montserrat, FontWeight.SemiBold),
    variable(R.font.montserrat, FontWeight.Bold),
    variable(R.font.montserrat, FontWeight.ExtraBold),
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
    displayMedium = style(Montserrat, FontWeight.ExtraBold, 38, 39, -0.035),   // .hello
    displaySmall = style(Montserrat, FontWeight.ExtraBold, 32, 34, -0.03),     // .title
    headlineMedium = style(Montserrat, FontWeight.ExtraBold, 26, 28, -0.03),   // .mid
    headlineSmall = style(Montserrat, FontWeight.ExtraBold, 22, 28, -0.02),
    titleLarge = style(Montserrat, FontWeight.Bold, 17, 22, -0.01),            // .h3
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
    /** Hero number (time on duty): Montserrat 800, like .big in the design. */
    val hero = style(Montserrat, FontWeight.ExtraBold, 46, 48, -0.04, tnum = true)
    val tile = style(Montserrat, FontWeight.ExtraBold, 24, 28, -0.03, tnum = true)     // .stats .v
    val large = style(Inter, FontWeight.SemiBold, 28, 34, -0.01, tnum = true)
    val medium = style(Inter, FontWeight.SemiBold, 20, 26, 0.0, tnum = true)
    val small = style(Inter, FontWeight.Medium, 14, 20, 0.0, tnum = true)
}

// ---------- Spacing, radius, motion ----------

object Space {
    val s1 = 2.dp; val s2 = 4.dp; val s3 = 8.dp; val s4 = 12.dp; val s5 = 16.dp
    val s6 = 20.dp; val s7 = 24.dp; val s8 = 32.dp; val s9 = 40.dp; val s10 = 48.dp
}

/** App radii (app.css --r-sm … --r-xl). */
object Radius {
    val xs = 12.dp; val sm = 14.dp; val md = 18.dp; val lg = 24.dp; val xl = 28.dp
}

object Motion {
    const val SHORT2 = 100; const val SHORT4 = 200; const val MEDIUM2 = 300
    const val MEDIUM4 = 400; const val LONG2 = 500; const val MARKER_MOVE = 1000
    val Standard = CubicBezierEasing(0.2f, 0f, 0f, 1f)
    val EmphasizedDecelerate = CubicBezierEasing(0.05f, 0.7f, 0.1f, 1f)
    val EmphasizedAccelerate = CubicBezierEasing(0.3f, 0f, 0.8f, 0.15f)
}
