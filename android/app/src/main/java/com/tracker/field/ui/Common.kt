package com.tracker.field.ui

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.tracker.field.data.AppJson
import com.tracker.field.ui.theme.Space
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import retrofit2.Response

/** Scrollable page with the standard screen padding, inside system bars (edge-to-edge). */
@Composable
fun Page(content: @Composable ColumnScope.() -> Unit) {
    Surface(Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) {
        Column(
            Modifier.safeDrawingPadding().verticalScroll(rememberScrollState()).padding(Space.s5),
            verticalArrangement = Arrangement.spacedBy(Space.s4),
            content = content,
        )
    }
}

@Composable
fun PrimaryButton(text: String, loading: Boolean = false, enabled: Boolean = true, onClick: () -> Unit) {
    Button(onClick, Modifier.fillMaxWidth().heightIn(min = 48.dp), enabled = enabled && !loading) {
        if (loading) CircularProgressIndicator(Modifier.padding(2.dp), strokeWidth = 2.dp) else Text(text)
    }
}

@Composable
fun ErrorText(text: String?) {
    if (text != null) Text(text, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium)
}

/** First Laravel validation message (`errors.<field>[0]`, else `message`) of a 422 response. */
fun Response<*>.validationMessage(field: String? = null): String? = runCatching {
    val body = AppJson.parseToJsonElement(errorBody()!!.string()).jsonObject
    val errors = body["errors"]?.jsonObject
    (field?.let { errors?.get(it) } ?: errors?.values?.firstOrNull())?.jsonArray?.get(0)?.jsonPrimitive?.content
        ?: body["message"]?.jsonPrimitive?.content
}.getOrNull()
