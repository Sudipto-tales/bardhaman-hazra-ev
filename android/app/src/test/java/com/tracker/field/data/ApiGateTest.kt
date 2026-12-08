package com.tracker.field.data

import com.tracker.field.BuildConfig
import kotlinx.coroutines.flow.MutableStateFlow
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.mockwebserver.MockResponse
import okhttp3.mockwebserver.MockWebServer
import okhttp3.mockwebserver.RecordedRequest
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ApiGateTest {
    private val server = MockWebServer()
    private val update = MutableStateFlow<String?>(null)
    private val mustChange = MutableStateFlow(false)
    private val client = OkHttpClient.Builder().addInterceptor(apiInterceptor({ "tok" }, {}, update, mustChange)).build()

    private fun call(code: Int, body: String): RecordedRequest {
        server.enqueue(MockResponse().setResponseCode(code).setBody(body))
        client.newCall(Request.Builder().url(server.url("/me")).build()).execute().close()
        return server.takeRequest()
    }

    @Test fun sendsAppVersionAndToken() {
        val req = call(200, "{}")
        assertEquals(BuildConfig.VERSION_CODE.toString(), req.getHeader("X-App-Version"))
        assertEquals("Bearer tok", req.getHeader("Authorization"))
        assertNull(update.value)
    }

    @Test fun upgradeRequiredOpensUpdateScreen() {
        call(426, """{"message":"Update the app","min_version":5,"apk_url":"https://x.test/tracker.apk"}""")
        assertEquals("https://x.test/tracker.apk", update.value)
    }

    @Test fun onlyPasswordChange403RoutesToChangePassword() {
        call(403, """{"message":"Forbidden"}""")
        assertFalse(mustChange.value)
        call(403, """{"message":"Change your password","code":"password_change_required"}""")
        assertTrue(mustChange.value)
    }

    @Test fun consentGate() {
        assertFalse(hasConsent(agreed = null, current = null))  // no /me yet
        assertFalse(hasConsent(agreed = null, current = "2026-12-05"))
        assertFalse(hasConsent(agreed = "2026-01-01", current = "2026-12-05"))   // policy changed
        assertTrue(hasConsent(agreed = "2026-12-05", current = "2026-12-05"))
    }
}
