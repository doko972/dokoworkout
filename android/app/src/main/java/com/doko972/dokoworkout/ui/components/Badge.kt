package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Pastille arrondie colorée (.badge de la maquette), ex. "Niv. 2", "+2 kg", "S1 : 8 × 80 kg"
@Composable
fun Badge(text: String, color: Color) {
    Text(
        text,
        style = MaterialTheme.typography.bodyMedium,
        color = DokoTheme.colors.onBadge,
        modifier = Modifier.background(color, CircleShape).padding(horizontal = 12.dp, vertical = 4.dp),
    )
}
