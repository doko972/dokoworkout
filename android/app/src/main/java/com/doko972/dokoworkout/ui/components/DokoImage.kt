package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.layout.ContentScale
import coil.compose.AsyncImage
import com.doko972.dokoworkout.ui.theme.Placeholder

// Image 16:9 venue du back-office (image_url). La zone grise de la maquette reste visible
// quand il n'y a pas d'image, pendant le chargement et si le téléchargement échoue.
@Composable
fun DokoImage(url: String?, modifier: Modifier = Modifier) {
    Box(modifier = modifier.fillMaxWidth().aspectRatio(16f / 9f).background(Placeholder)) {
        if (url != null) {
            AsyncImage(
                model = url,
                contentDescription = null,          // image décorative : le nom est écrit dessous
                contentScale = ContentScale.Crop,   // remplit la zone, quitte à rogner les bords
                modifier = Modifier.fillMaxSize(),
            )
        }
    }
}
