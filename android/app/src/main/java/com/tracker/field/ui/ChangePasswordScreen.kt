package com.tracker.field.ui

import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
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
import androidx.compose.ui.text.input.PasswordVisualTransformation
import com.tracker.field.container
import com.tracker.field.data.ChangePasswordRequest
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch
import java.io.IOException

/** First login / admin reset / 403 password_change_required (9.15). Tracking can't start until done. */
@Composable
fun ChangePasswordScreen() {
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
    }

    Page {
        Text("Set your password", style = MaterialTheme.typography.headlineMedium)
        Text("Replace the temporary password from your manager.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        listOf(
            Triple("Current (temporary) password", current) { v: String -> current = v },
            Triple("New password (min 8)", password) { v: String -> password = v },
            Triple("Confirm new password", confirm) { v: String -> confirm = v },
        ).forEachIndexed { i, (label, value, set) ->
            OutlinedTextField(
                value, set,
                Modifier.fillMaxWidth().semantics { contentType = if (i == 0) ContentType.Password else ContentType.NewPassword },
                label = { Text(label) }, singleLine = true,
                visualTransformation = PasswordVisualTransformation(),
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
            )
        }
        ErrorText(error)
        PrimaryButton("Save password", loading, enabled = current.isNotEmpty() && password.isNotEmpty()) { submit() }
    }
}
