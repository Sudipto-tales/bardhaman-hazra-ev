package com.tracker.field.visit

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Matrix
import android.graphics.Paint
import android.net.Uri
import androidx.core.content.FileProvider
import androidx.exifinterface.media.ExifInterface
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.io.File
import java.io.FileOutputStream
import java.time.Instant
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale
import kotlin.math.max
import kotlin.math.min
import kotlin.math.roundToInt

object Photos {
    private const val MAX_PX = 1600
    private const val MAX_BYTES = 1000 * 1024  // server limit 1024 KB per photo (413 above it), small margin

    fun root(context: Context) = File(context.filesDir, "visits")
    fun dir(context: Context, uuid: String) = File(root(context), uuid).apply { mkdirs() }

    /** The system camera writes the full-size photo here (one at a time). */
    private fun cameraFile(context: Context) = File(context.cacheDir, "camera/capture.jpg").apply { parentFile?.mkdirs() }
    fun cameraUri(context: Context): Uri =
        FileProvider.getUriForFile(context, "${context.packageName}.files", cameraFile(context))

    /** Decode → upright → ≤ 1600 px → stamp (camera only) → JPEG 80 % (~300 KB, always ≤ MAX_BYTES). Drops EXIF (incl. GPS). */
    suspend fun save(context: Context, source: Uri, out: File, stamp: List<String>?) = withContext(Dispatchers.IO) {
        val cr = context.contentResolver
        val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
        cr.openInputStream(source)!!.use { BitmapFactory.decodeStream(it, null, bounds) }

        var sample = 1 // power-of-2 downsampling while decoding keeps memory low on 50 MP cameras
        while (max(bounds.outWidth, bounds.outHeight) / (sample * 2) >= MAX_PX) sample *= 2

        val raw = cr.openInputStream(source)!!.use {
            BitmapFactory.decodeStream(it, null, BitmapFactory.Options().apply { inSampleSize = sample })
        } ?: error("Not an image")
        val degrees = cr.openInputStream(source)!!.use { ExifInterface(it).rotationDegrees }

        val scale = min(1f, MAX_PX.toFloat() / max(raw.width, raw.height))
        val matrix = Matrix().apply { postScale(scale, scale); postRotate(degrees.toFloat()) }
        val upright = Bitmap.createBitmap(raw, 0, 0, raw.width, raw.height, matrix, true)
        val bmp = if (upright.isMutable) upright else upright.copy(Bitmap.Config.ARGB_8888, true)

        stamp?.let { draw(bmp, it) }
        var quality = 80
        do {
            FileOutputStream(out).use { bmp.compress(Bitmap.CompressFormat.JPEG, quality, it) }
            quality -= 15
        } while (out.length() > MAX_BYTES && quality >= 35)
    }

    /** Server said 413: re-encode an already stamped photo smaller (≤ 1200 px, JPEG 60 %). Temp file + rename = never half-written. */
    suspend fun shrink(file: File) = withContext(Dispatchers.IO) {
        val src = BitmapFactory.decodeFile(file.path) ?: return@withContext
        val scale = min(1f, 1200f / max(src.width, src.height))
        val bmp = Bitmap.createScaledBitmap(src, (src.width * scale).roundToInt(), (src.height * scale).roundToInt(), true)
        val tmp = File(file.path + ".tmp")
        FileOutputStream(tmp).use { bmp.compress(Bitmap.CompressFormat.JPEG, 60, it) }
        tmp.renameTo(file)
    }

    fun stampLines(storeName: String, now: Long, fix: Fix?): List<String> = listOfNotNull(
        DateTimeFormatter.ofPattern("dd MMM yyyy, HH:mm", Locale.ENGLISH)
            .withZone(ZoneId.systemDefault()).format(Instant.ofEpochMilli(now)),
        fix?.let { "%.5f, %.5f  ±%d m".format(Locale.US, it.lat, it.lng, it.accuracy.roundToInt()) },
        storeName.ifBlank { null },
    )

    private fun draw(bmp: Bitmap, lines: List<String>) {
        val canvas = Canvas(bmp)
        val size = bmp.width / 32f
        val lineH = size * 1.35f
        val top = bmp.height - lineH * lines.size - size * 0.8f
        canvas.drawRect(0f, top, bmp.width.toFloat(), bmp.height.toFloat(), Paint().apply { color = 0x99000000.toInt() })
        val text = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = Color.WHITE; textSize = size }
        lines.forEachIndexed { i, s -> canvas.drawText(s, size * 0.6f, top + lineH * (i + 1), text) }
    }
}

/** Processes a camera / gallery image into the visit folder. null = unreadable image. */
suspend fun addPhoto(context: Context, d: VisitDraft, uri: Uri, camera: Boolean, storefront: Boolean = false): Photo? {
    val cap = if (camera) capture(context, waitMs = 5_000) else null
    val name = "${java.util.UUID.randomUUID()}.jpg"
    val out = File(Photos.dir(context, d.uuid), name)
    return com.tracker.field.data.orNull {
        Photos.save(context, uri, out, stamp = cap?.let { Photos.stampLines(d.storeName, it.now, it.fix) })
        Photo(name, if (camera) "camera" else "gallery", cap?.now, cap?.fix?.lat, cap?.fix?.lng, storefront)
    }
}
