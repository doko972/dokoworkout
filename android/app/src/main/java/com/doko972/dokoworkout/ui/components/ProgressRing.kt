package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.size
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.theme.Gold
import com.doko972.dokoworkout.ui.theme.Placeholder

// Anneau de progression avec le pourcentage au centre (.progress-ring de la maquette)
@Composable
fun ProgressRing(percent: Int, modifier: Modifier = Modifier) {
    Box(modifier = modifier.size(56.dp), contentAlignment = Alignment.Center) {
        CircularProgressIndicator(
            progress = { percent / 100f },
            modifier = Modifier.size(56.dp),
            color = Gold,
            trackColor = Placeholder.copy(alpha = 0.3f),
            strokeWidth = 5.dp,
        )
        Text("$percent %", style = MaterialTheme.typography.bodyMedium)
    }
}
