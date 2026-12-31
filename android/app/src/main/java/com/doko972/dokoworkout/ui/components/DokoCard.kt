package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Carte arrondie avec une ombre légère, comme .card dans la maquette (et une bordure si le thème en a une).
// withImage = true : image 16:9 bord à bord en haut de la carte (zone grise si imageUrl est null)
// animatedImage = true : image animée jouée (images d'exercices, voir DokoImage)
@Composable
fun DokoCard(
    modifier: Modifier = Modifier,
    withImage: Boolean = false,
    imageUrl: String? = null,
    animatedImage: Boolean = false,
    content: @Composable ColumnScope.() -> Unit,
) {
    Card(
        modifier = modifier.fillMaxWidth(),
        shape = MaterialTheme.shapes.large,
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 4.dp),
        border = DokoTheme.colors.cardBorder?.let { BorderStroke(1.dp, it) },
    ) {
        if (withImage) DokoImage(imageUrl, animated = animatedImage)   // la forme arrondie de la carte rogne ses coins
        Column(modifier = Modifier.padding(24.dp), content = content)
    }
}
