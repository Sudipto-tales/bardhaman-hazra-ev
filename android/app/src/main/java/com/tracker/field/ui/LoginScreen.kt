package com.tracker.field.ui

import android.os.Build
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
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
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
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
    var show by remember { mutableStateOf(false) }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }

    fun submit() = scope.launch {
        loading = true
        error = try {
            val res = c.api.login(LoginRequest(phone.trim(), password, "${Build.MANUFACTURER} ${Build.MODEL}"))
            when {
                res.isSuccessful -> { res.body()!!.let { c.session.signIn(it.token, it.employee); c.applyProfile(it.employee) }; null }
                res.code() == 429 -> "Too many attempts. Try again in a minute."
                res.code() == 426 -> null // interceptor shows Update required (9.5)
                else -> res.validationMessage("phone") ?: "Invalid phone or password."
            }
        } catch (e: IOException) { "No internet connection." }
        loading = false
    }

    Page {
        Text("Sign in", style = MaterialTheme.typography.headlineMedium)
        Text("Use the phone number and password from your manager.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        OutlinedTextField(
            phone, { phone = it }, Modifier.fillMaxWidth().semantics { contentType = ContentType.Username },
            label = { Text("Phone") }, singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone, imeAction = ImeAction.Next),
        )
        OutlinedTextField(
            password, { password = it }, Modifier.fillMaxWidth().semantics { contentType = ContentType.Password },
            label = { Text("Password") }, singleLine = true,
            visualTransformation = if (show) VisualTransformation.None else PasswordVisualTransformation(),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password, imeAction = ImeAction.Done),
            trailingIcon = { TextButton({ show = !show }) { Text(if (show) "Hide" else "Show") } },
        )
        ErrorText(error)
        PrimaryButton("Sign in", loading, enabled = phone.isNotBlank() && password.isNotEmpty()) { submit() }
    }
}
