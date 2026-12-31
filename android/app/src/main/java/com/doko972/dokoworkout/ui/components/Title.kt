package com.doko972.dokoworkout.ui.components

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Titre d'un écran ou d'une séance, en majuscules si le thème le demande (Elenath)
@Composable
fun Title(text: String, modifier: Modifier = Modifier, color: Color = Color.Unspecified) {
    Text(
        if (DokoTheme.uppercaseTitles) text.uppercase() else text,
        style = MaterialTheme.typography.titleLarge,
        color = color,
        modifier = modifier,
    )
}
