package com.doko972.dokoworkout.ui.components

import android.os.Build
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import coil.compose.AsyncImage
import coil.decode.GifDecoder
import coil.decode.ImageDecoderDecoder
import coil.request.ImageRequest
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Image 16:9 venue du back-office (image_url). La zone grise de la maquette reste visible
// quand il n'y a pas d'image, pendant le chargement et si le téléchargement échoue.
// animated = true (images d'exercices) : un gif ou un webp animé est joué en boucle.
// Sinon, seule la première image s'affiche.
@Composable
fun DokoImage(url: String?, modifier: Modifier = Modifier, animated: Boolean = false) {
    Box(modifier = modifier.fillMaxWidth().aspectRatio(16f / 9f).background(DokoTheme.colors.placeholder)) {
        if (url != null) {
            AsyncImage(
                model = if (animated) animatedRequest(url) else url,
                contentDescription = null,          // image décorative : le nom est écrit dessous
                contentScale = ContentScale.Crop,   // remplit la zone, quitte à rogner les bords
                modifier = Modifier.fillMaxSize(),
            )
        }
    }
}

// Android 9 et plus : ImageDecoder lit le gif et le webp animés.
// Android 8 : GifDecoder ne lit que le gif ; un webp animé y reste fixe.
@Composable
private fun animatedRequest(url: String): ImageRequest =
    ImageRequest.Builder(LocalContext.current)
        .data(url)
        .decoderFactory(
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) ImageDecoderDecoder.Factory() else GifDecoder.Factory(),
        )
        .build()
