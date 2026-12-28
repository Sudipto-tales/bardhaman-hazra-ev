package com.tracker.field.ui

import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.tracker.field.R
import com.tracker.field.ui.theme.TrackerTheme

/** Why the server signed this phone out (401 code=signed_out) → title + what to do. */
internal fun signedOutText(reason: String): Pair<String, String> = when (reason) {
    "account_off" -> "Your account was switched off" to "Ask your manager. Data waiting on this phone stays here."
    "password_reset" -> "Your manager reset your password" to "Sign in with the new one they gave you."
    "password_changed" -> "Your password was changed" to "Sign in with the new password."
    "other_phone" -> "You signed in on another phone" to "One phone per account. Sign in here to use this phone again."
    "admin" -> "Your manager signed this phone out" to "Sign in again to keep working."
    else -> "Your session ended" to "Sign in again to keep working."
}

/** "You were signed out" (design "Signed out"): says why, one button → the sign-in screen. */
@Composable
fun SignedOutScreen(reason: String, onContinue: () -> Unit) {
    val (title, text) = signedOutText(reason)
    val colors = TrackerTheme.colors
    Page(bottom = { PrimaryButton("Sign in again", onClick = onContinue) }) {
        Spacer(Modifier.height(40.dp))
        BigTitle("You were\nsigned out")
        Banner(R.drawable.ic_logout, title, text, colors.alert.text, colors.alert.container)
        Text(
            "Visits and locations not yet sent stay on the phone and upload after you sign in.",
            style = MaterialTheme.typography.bodySmall, color = colors.textTertiary,
        )
    }
}
