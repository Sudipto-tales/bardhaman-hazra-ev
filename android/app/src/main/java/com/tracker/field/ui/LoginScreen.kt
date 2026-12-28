package com.tracker.field.ui

import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import android.os.Build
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
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.autofill.ContentType
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.contentType
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import com.tracker.field.attendance.restoreCheckInState
import com.tracker.field.container
import com.tracker.field.data.LoginRequest
import kotlinx.coroutines.launch
import java.io.IOException

@Composable
fun LoginScreen() {
    val c = LocalContext.current.container
    val scope = rememberCoroutineScope()
    var phone by rememberSaveable { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun submit() = scope.launch {
        loading = true
        error = try {
            val res = c.api.login(LoginRequest(phone.trim(), password, "${Build.MANUFACTURER} ${Build.MODEL}"))
            when {
                res.isSuccessful -> {
                    res.body()!!.let { c.session.signIn(it.token, it.employee); c.setSignedOutReason(null); c.applyProfile(it.employee); restoreCheckInState(c, it.employee) }
                    null
                }
                res.code() == 429 -> "Too many attempts. Try again in a minute."
                res.code() == 426 -> null // interceptor shows Update required (9.5)
                else -> res.validationMessage("phone") ?: "Invalid phone or password."
            }
        } catch (e: IOException) { "No internet connection." }
        loading = false
    }

    Page(bottom = {
        PrimaryButton("Sign in", loading, enabled = phone.isNotBlank() && password.isNotEmpty(), sub = "Needs internet") { submit() }
        Text("Forgot it? Ask your manager to reset it.", style = MaterialTheme.typography.bodySmall, color = TrackerTheme.colors.textTertiary)
    }) {
        Spacer(Modifier.height(22.dp))
        BrandLogo()
        BigTitle("Welcome\nback")
        Text("Sign in with the phone number and password from your manager.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        Field(
            "Phone", phone, { phone = it }, R.drawable.ic_call,
            Modifier.semantics { contentType = ContentType.Username }, placeholder = "10-digit mobile",
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone, imeAction = ImeAction.Next),
        )
        Field(
            "Password", password, { password = it }, R.drawable.ic_lock,
            Modifier.semantics { contentType = ContentType.Password }, password = true, isError = error != null,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password, imeAction = ImeAction.Done),
        )
        ErrorText(error)
    }
}
