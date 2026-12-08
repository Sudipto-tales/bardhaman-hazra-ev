package com.tracker.field.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.ReadOnlyComposable

val TrackerShapes = Shapes(
    extraSmall = RoundedCornerShape(Radius.xs),
    small = RoundedCornerShape(Radius.sm),
    medium = RoundedCornerShape(Radius.md),
    large = RoundedCornerShape(Radius.lg),
    extraLarge = RoundedCornerShape(Radius.xl),
)

@Composable
fun TrackerTheme(dark: Boolean = isSystemInDarkTheme(), content: @Composable () -> Unit) {
    CompositionLocalProvider(LocalTrackerColors provides if (dark) TrackerDarkExtended else TrackerLightExtended) {
        MaterialTheme(
            colorScheme = if (dark) TrackerDarkColors else TrackerLightColors,
            typography = TrackerTypography,
            shapes = TrackerShapes,
            content = content,
        )
    }
}

/** Extended colours (status, identity): `TrackerTheme.colors.moving.marker`. */
object TrackerTheme {
    val colors: TrackerColors
        @Composable @ReadOnlyComposable get() = LocalTrackerColors.current
}
