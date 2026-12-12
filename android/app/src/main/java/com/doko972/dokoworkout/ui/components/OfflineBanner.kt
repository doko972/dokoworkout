package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBars
import androidx.compose.foundation.layout.windowInsetsPadding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.formatSavedAt

// Bandeau en haut de l'écran quand les données viennent de la copie locale (back-office injoignable)
@Composable
fun OfflineBanner(offlineSince: Long?) {
    if (offlineSince == null) return
    Text(
        "Hors ligne · données du ${formatSavedAt(offlineSince)}",
        style = MaterialTheme.typography.bodyMedium,
        color = MaterialTheme.colorScheme.onSecondaryContainer,
        textAlign = TextAlign.Center,
        modifier = Modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.secondaryContainer)
            .windowInsetsPadding(WindowInsets.statusBars)   // sous la barre d'état, pas derrière
            .padding(vertical = 6.dp),
    )
}
