package com.khansmart.otpsender

import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.widget.Button
import android.widget.LinearLayout
import android.widget.ScrollView
import android.widget.TextView
import androidx.activity.ComponentActivity
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import okhttp3.MediaType.Companion.toMediaType
import org.json.JSONArray
import org.json.JSONObject
import java.net.URLEncoder
import java.nio.charset.StandardCharsets
import java.util.concurrent.TimeUnit

data class OtpRequest(val id: Long, val phone: String, val message: String, val expires: String)

class MainActivity : ComponentActivity() {
    private val client = OkHttpClient.Builder().callTimeout(15, TimeUnit.SECONDS).build()
    private lateinit var list: LinearLayout
    private lateinit var status: TextView
    private val seen = mutableSetOf<Long>()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val root = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(24, 28, 24, 24)
        }
        val title = TextView(this).apply {
            text = "WhatsApp OTP Sender"
            textSize = 24f
        }
        status = TextView(this).apply { text = "Connecting to server…" }
        list = LinearLayout(this).apply { orientation = LinearLayout.VERTICAL }
        val refresh = Button(this).apply {
            text = "Refresh requests"
            setOnClickListener { lifecycleScope.launch { loadRequests() } }
        }
        root.addView(title)
        root.addView(status)
        root.addView(refresh)
        val scroll = ScrollView(this).apply { addView(list) }
        root.addView(scroll, LinearLayout.LayoutParams(-1, 0, 1f))
        setContentView(root)

        lifecycleScope.launch {
            while (isActive) {
                loadRequests()
                delay(12000)
            }
        }
    }

    private suspend fun loadRequests() = withContext(Dispatchers.IO) {
        try {
            val req = Request.Builder()
                .url("${ApiConfig.BASE_URL}/admin-pending.php")
                .header("X-Admin-Token", ApiConfig.ADMIN_TOKEN)
                .get().build()
            client.newCall(req).execute().use { response ->
                val body = response.body?.string().orEmpty()
                if (!response.isSuccessful) throw IllegalStateException("HTTP ${response.code}")
                val json = JSONObject(body)
                val arr = json.optJSONArray("requests") ?: JSONArray()
                val requests = mutableListOf<OtpRequest>()
                for (i in 0 until arr.length()) {
                    val o = arr.getJSONObject(i)
                    requests += OtpRequest(
                        o.getLong("id"),
                        o.getString("phone"),
                        o.optString("message"),
                        o.optString("expires_at")
                    )
                }
                withContext(Dispatchers.Main) {
                    status.text = if (requests.isEmpty()) "No pending requests. Keep this app open." else "${requests.size} pending request(s)"
                    render(requests)
                }
            }
        } catch (e: Exception) {
            withContext(Dispatchers.Main) { status.text = "Connection error: ${e.message}" }
        }
    }

    private fun render(requests: List<OtpRequest>) {
        list.removeAllViews()
        for (item in requests) {
            val card = LinearLayout(this).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(12, 16, 12, 16)
            }
            card.addView(TextView(this).apply {
                text = "Request #${item.id}\n${item.phone}\nExpires: ${item.expires}"
                textSize = 17f
            })
            val open = Button(this).apply {
                text = "Open WhatsApp Business"
                setOnClickListener { openWhatsApp(item) }
            }
            val confirm = Button(this).apply {
                text = "Confirm sent"
                setOnClickListener { confirmSent(item.id) }
            }
            card.addView(open)
            card.addView(confirm)
            list.addView(card)
        }
    }

    private fun openWhatsApp(item: OtpRequest) {
        // The server should provide the actual OTP message only after secure handoff.
        // This placeholder is intentionally not a usable OTP.
        val text = item.message
        val encoded = URLEncoder.encode(text, StandardCharsets.UTF_8.toString())
        val uri = Uri.parse("https://wa.me/${item.phone.removePrefix("+")}?text=$encoded")
        val intent = Intent(Intent.ACTION_VIEW, uri).apply {
            setPackage("com.whatsapp.w4b") // WhatsApp Business; remove this line for chooser fallback.
        }
        try {
            startActivity(intent)
        } catch (_: Exception) {
            val fallback = Intent(Intent.ACTION_VIEW, uri)
            startActivity(fallback)
        }
    }

    private fun confirmSent(id: Long) {
        lifecycleScope.launch(Dispatchers.IO) {
            try {
                val json = JSONObject().put("request_id", id).toString()
                val body = json.toRequestBody("application/json".toMediaType())
                val req = Request.Builder()
                    .url("${ApiConfig.BASE_URL}/confirm-sent.php")
                    .header("X-Admin-Token", ApiConfig.ADMIN_TOKEN)
                    .post(body).build()
                client.newCall(req).execute().use { response ->
                    if (!response.isSuccessful) throw IllegalStateException("HTTP ${response.code}")
                }
                withContext(Dispatchers.Main) {
                    status.text = "Request #$id marked sent. Refreshing…"
                    loadRequests()
                }
            } catch (e: Exception) {
                withContext(Dispatchers.Main) { status.text = "Could not confirm: ${e.message}" }
            }
        }
    }
}
