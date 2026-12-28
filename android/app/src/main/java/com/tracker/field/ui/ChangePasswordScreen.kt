package com.tracker.field.ui

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.ui.Alignment
import androidx.compose.ui.unit.dp
import com.tracker.field.R
import com.tracker.field.ui.theme.TrackerTheme
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.autofill.ContentType
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.contentType
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.input.KeyboardType
import com.tracker.field.container
import com.tracker.field.data.ChangePasswordRequest
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch
import java.io.IOException

/**
 * First login / admin reset / 403 password_change_required (9.15). Tracking can't start until done.
 * [onDone] set = opened from Me (by choice): back / close returns, success returns too.
 */
@Composable
fun ChangePasswordScreen(onDone: (() -> Unit)? = null) {
    val c = LocalContext.current.container
    val scope = rememberCoroutineScope()
    var current by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var confirm by remember { mutableStateOf("") }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun submit() = scope.launch {
        error = when {
            password.length < 8 -> "New password must be at least 8 characters."
            password != confirm -> "Passwords don't match."
            else -> null
        }
        if (error != null) return@launch
        loading = true
        error = try {
            val res = c.api.changePassword(ChangePasswordRequest(current, password, confirm))
            if (res.isSuccessful) {
                c.session.saveToken(res.body()!!.token)
                c.mustChangePassword.value = false
                // Refresh the profile; offline → clear the flag locally so the employee isn't stuck here
                val me = runCatching { c.api.me().body()?.employee }.getOrNull()
                if (me != null) c.applyProfile(me)
                else c.session.profile.first()?.let { c.session.saveProfile(it.copy(mustChangePassword = false)) }
                null
            } else {
                res.validationMessage() ?: "Could not change the password."
            }
        } catch (e: IOException) { "No internet connection." }
        loading = false
        if (error == null) onDone?.invoke()
    }
    if (onDone != null) BackHandler(onBack = onDone)

    Page(bottom = {
        InkButton("Save password", loading = loading, enabled = current.isNotEmpty() && password.length >= 8 && password == confirm) { submit() }
    }) {
        if (onDone != null) RoundIconButton(R.drawable.ic_close, onClick = onDone) else Spacer(Modifier.height(22.dp))
        BigTitle(if (onDone != null) "Change\npassword" else "Set your\npassword")
        Text("Replace the temporary password from your manager.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        Field("Temporary password", current, { current = it }, R.drawable.ic_key,
            Modifier.semantics { contentType = ContentType.Password }, password = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password))
        Field("New password", password, { password = it }, R.drawable.ic_lock,
            Modifier.semantics { contentType = ContentType.NewPassword }, password = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password))
        Field("Type it again", confirm, { confirm = it }, R.drawable.ic_lock,
            Modifier.semantics { contentType = ContentType.NewPassword }, password = true, placeholder = "Same password",
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password))
        GradientCard(TrackerTheme.colors.sage, padding = 13.dp) {
            Rule("At least 8 characters", password.length >= 8)
            Rule("Both passwords match", password.isNotEmpty() && password == confirm)
        }
        ErrorText(error)
    }
}

/** Password rule that ticks off as you type (design .rule). */
@Composable
private fun Rule(text: String, ok: Boolean) {
    val color = if (ok) TrackerTheme.colors.moving.text else TrackerTheme.colors.textTertiary
    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        Ms(if (ok) R.drawable.ic_check_circle else R.drawable.ic_radio_button_unchecked, tint = color, size = 16.dp)
        Text(text, color = color, style = MaterialTheme.typography.bodySmall.copy(fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold))
    }
}
